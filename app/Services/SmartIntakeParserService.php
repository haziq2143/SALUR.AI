<?php

namespace App\Services;

use App\Models\Campaign;
use Illuminate\Support\Facades\Http;

class SmartIntakeParserService
{
    public function parse(Campaign $campaign, string $rawText): array
    {
        $rawText = trim($rawText);
        if ($rawText === '') {
            return [
                'mode' => 'RULE_BASED_FALLBACK',
                'posko_name' => null,
                'beneficiary_profile' => ['headcount_kk' => null, 'vulnerable_groups' => null],
                'items' => [],
                'cash_in' => 0,
                'uncertain_notes' => ['Teks laporan masih kosong.'],
            ];
        }

        $catalog = $campaign->catalogItems()->get();
        $poskos = $campaign->poskos()->get();

        $llmResult = $this->parseWithGemini($rawText, $catalog, $poskos);
        if ($llmResult !== null) {
            return $llmResult;
        }

        return $this->parseWithRegexFallback($rawText, $catalog, $poskos);
    }

    private function parseWithGemini(string $rawText, $catalog, $poskos): ?array
    {
        $apiKey = (string) config('salur.gemini.api_key');
        if ($apiKey === '') {
            return null;
        }

        try {
            $catalogCtx = $catalog->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'base_unit' => $c->base_unit,
                'aliases' => $c->aliases_json ?? [],
            ])->values()->all();

            $poskoNames = $poskos->pluck('name')->values()->all();

            $prompt = "Ekstrak laporan lapangan bantuan bencana menjadi JSON dengan skema: "
                . "{posko_name: string|null, beneficiary_profile: {headcount_kk: int|null, vulnerable_groups: string|null}, "
                . "items: [{catalog_item_id: int|null, raw_name: string, operation: 'ADD_DELTA'|'SET_TOTAL'|'SET_TARGET', qty: int, unit: string, unit_matched: bool}], "
                . "cash_in: int, uncertain_notes: string[]}. "
                . "Aturan: hanya ekstrak fakta di teks; jangan konversi satuan otomatis; jika satuan beda dari base_unit atau desimal atau barang baru maka masukkan catatan ke uncertain_notes. "
                . "Kata kunci masuk/terima/donasi -> ADD_DELTA; stok/sisa/total/habis/numpuk -> SET_TOTAL; butuh/kurang/target -> SET_TARGET. "
                . "Katalog: " . json_encode($catalogCtx, JSON_UNESCAPED_UNICODE)
                . " Posko aktif: " . json_encode($poskoNames, JSON_UNESCAPED_UNICODE)
                . " Teks: " . $rawText;

            $model = config('salur.gemini.model', 'gemini-2.5-flash');
            $resp = Http::timeout((int) config('salur.gemini.timeout_seconds', 4))
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0.1,
                    ],
                ]);

            if (! $resp->successful()) {
                return null;
            }
            $text = data_get($resp->json(), 'candidates.0.content.parts.0.text');
            $data = is_string($text) ? json_decode($text, true) : null;
            if (! is_array($data) || ! isset($data['items']) || ! is_array($data['items'])) {
                return null;
            }

            $data['mode'] = 'LLM_GEMINI';
            $data['cash_in'] = max(0, (int) ($data['cash_in'] ?? 0));
            $data['uncertain_notes'] = array_values(array_map('strval', $data['uncertain_notes'] ?? []));
            $data['beneficiary_profile'] = [
                'headcount_kk' => isset($data['beneficiary_profile']['headcount_kk']) ? (int) $data['beneficiary_profile']['headcount_kk'] : null,
                'vulnerable_groups' => $data['beneficiary_profile']['vulnerable_groups'] ?? null,
            ];
            return $data;
        } catch (\Throwable) {
            return null;
        }
    }

    public function parseWithRegexFallback(string $rawText, $catalog, $poskos): array
    {
        $lower = mb_strtolower($rawText);
        $notes = [];
        $items = [];
        $poskoName = null;

        foreach ($poskos as $p) {
            $short = mb_strtolower(preg_replace('/^posko\s+/i', '', $p->name));
            if (str_contains($lower, mb_strtolower($p->name)) || ($short !== '' && str_contains($lower, $short))) {
                $poskoName = $p->name;
                break;
            }
        }
        if ($poskoName === null && preg_match('/posko\s+([a-z0-9\s]{3,28}?)(?=[,.;:\n]|ada\b|masuk\b|stok\b|butuh\b|$)/iu', $rawText, $m)) {
            $poskoName = 'Posko ' . trim($m[1]);
            $notes[] = "Posko '{$poskoName}' belum terdaftar. Pilih titik koordinat preset atau pin-drop sebelum menyimpan.";
        }

        // Beneficiary profile extraction
        $headcountKk = null;
        if (preg_match('/(\d+)\s*kk\b/iu', $rawText, $m)) {
            $headcountKk = (int) $m[1];
        }
        $vulnParts = [];
        if (preg_match('/(\d+)\s*balita\b/iu', $rawText, $m)) {
            $vulnParts[] = "{$m[1]} Balita";
        }
        if (preg_match('/(\d+)\s*lansia\b/iu', $rawText, $m)) {
            $vulnParts[] = "{$m[1]} Lansia";
        }

        // Cash donation extraction (e.g. "kas 500000", "dana Rp 500.000", "donasi uang 1.500.000")
        $cashIn = 0;
        if (preg_match('/(?:dana|kas|uang|tunai)\s*(?:masuk|donasi)?\s*(?:rp\.?\s*)?([\d.]+)/iu', $rawText, $m)) {
            $cashIn = (int) str_replace('.', '', $m[1]);
        }

        // Split clauses by punctuation/conjunctions to isolate operation keywords
        $clauses = preg_split('/[,.;\n]+|\btapi\b|\bnamun\b|\bdan\b/iu', $rawText) ?: [$rawText];
        $knownUnits = ['dus', 'kg', 'pcs', 'pak', 'paket', 'liter', 'botol', 'karung', 'buah', 'box', 'kotak'];

        foreach ($clauses as $clause) {
            $cTrim = trim($clause);
            if ($cTrim === '') {
                continue;
            }
            $cLow = mb_strtolower($cTrim);

            if (preg_match('/\b(kk|balita|lansia)\b/iu', $cLow) && ! preg_match('/\b(masuk|butuh|stok|sisa|total|habis)\b/iu', $cLow)) {
                continue;
            }

            $operation = 'ADD_DELTA';
            if (preg_match('/\b(butuh|kurang|target|perlu)\b/iu', $cLow)) {
                $operation = 'SET_TARGET';
            } elseif (preg_match('/\b(stok|sisa|total|numpuk|tersisa|habis|kosong)\b/iu', $cLow)) {
                $operation = 'SET_TOTAL';
            }

            $matchedCat = null;
            foreach ($catalog as $cat) {
                $aliases = array_merge([mb_strtolower($cat->name)], array_map('mb_strtolower', $cat->aliases_json ?? []));
                usort($aliases, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
                foreach ($aliases as $alias) {
                    if ($alias !== '' && str_contains($cLow, $alias)) {
                        $matchedCat = $cat;
                        break 2;
                    }
                }
            }

            if ($matchedCat) {
                $isDecimal = (bool) preg_match('/(\d+[.,]\d+)/', $cLow, $dm);
                if (preg_match('/\b(habis|kosong)\b/iu', $cLow) && ! preg_match('/\d+/', $cLow)) {
                    $qty = 0;
                    $operation = 'SET_TOTAL';
                    $unit = $matchedCat->base_unit;
                } elseif (preg_match('/(\d+)\s*(' . implode('|', $knownUnits) . ')?/iu', $cLow, $qm)) {
                    $qty = (int) $qm[1];
                    $unit = isset($qm[2]) && $qm[2] !== '' ? mb_strtolower($qm[2]) : $matchedCat->base_unit;
                } else {
                    $notes[] = "Kuantitas untuk '{$matchedCat->name}' pada kalimat '{$cTrim}' tidak jelas.";
                    continue;
                }

                if ($isDecimal) {
                    $notes[] = "Angka desimal '{$dm[1]}' untuk '{$matchedCat->name}' terdeteksi; bulatkan menjadi bilangan bulat sebelum menyimpan.";
                }

                $unitMatched = mb_strtolower($unit) === mb_strtolower($matchedCat->base_unit)
                    || ($unit === 'buah' && $matchedCat->base_unit === 'pcs');
                if (! $unitMatched) {
                    $notes[] = "Satuan '{$unit}' berbeda dari satuan baku '{$matchedCat->base_unit}' untuk {$matchedCat->name}; masukkan jumlah setara '{$matchedCat->base_unit}' secara manual.";
                }

                $items[] = [
                    'catalog_item_id' => $matchedCat->id,
                    'raw_name' => $matchedCat->name,
                    'operation' => $operation,
                    'qty' => $qty,
                    'unit' => $unitMatched ? $matchedCat->base_unit : $unit,
                    'unit_matched' => $unitMatched,
                ];
            } elseif (preg_match('/(\d+)\s*(' . implode('|', $knownUnits) . ')\s+([a-z][a-z0-9\s]{2,24})/iu', $cTrim, $um)) {
                $qty = (int) $um[1];
                $unit = mb_strtolower($um[2]);
                $rawName = trim($um[3]);
                $notes[] = "Barang '{$rawName}' belum ada di Katalog. Gunakan tombol '+ Tambah ke Katalog' di pratinjau.";
                $items[] = [
                    'catalog_item_id' => null,
                    'raw_name' => $rawName,
                    'operation' => $operation,
                    'qty' => $qty,
                    'unit' => $unit,
                    'unit_matched' => false,
                ];
            }
        }

        return [
            'mode' => 'RULE_BASED_FALLBACK',
            'posko_name' => $poskoName,
            'beneficiary_profile' => [
                'headcount_kk' => $headcountKk,
                'vulnerable_groups' => empty($vulnParts) ? null : implode(', ', $vulnParts),
            ],
            'items' => $items,
            'cash_in' => $cashIn,
            'uncertain_notes' => array_values(array_unique($notes)),
        ];
    }
}
