<?php

namespace App\Services;

use App\Models\Campaign;
use Illuminate\Support\Facades\Http;

class AskAiAdvisorService
{
    public function __construct(private LogisticsCalculator $calc) {}

    public function ask(Campaign $campaign, string $question, ?int $poskoId = null): array
    {
        $apiKey = (string) config('salur.gemini.api_key');
        if ($apiKey === '') {
            throw new \RuntimeException('GEMINI_API_KEY belum dikonfigurasi.');
        }

        $campaign->refresh();
        $snapshot = $this->buildSnapshot($campaign, $poskoId);
        $contextNote = $snapshot['context_posko']
            ? 'Konteks percakapan dibatasi pada posko ' . $snapshot['context_posko']['name'] . '. '
            : 'Gunakan konteks kampanye secara keseluruhan. ';
        $prompt = "Kamu adalah asisten analisis logistik untuk aplikasi bencana demo. "
            . $contextNote
            . "Jawab hanya berdasarkan JSON SNAPSHOT berikut. Jangan mengarang posko, item, angka, atau stok. "
            . "Jika data tidak cukup, katakan tidak dapat disimpulkan. "
            . "Pisahkan fakta dari rekomendasi. Jangan menyarankan mutasi database atau eksekusi langsung; "
            . "alokasi yang kamu jelaskan tetap memerlukan approval manusia. "
            . "Cantumkan referensi angka singkat dalam teks, misalnya '(Posko Sukamaju: 45 KK, gap Obat Dasar 13)' "
            . "hanya menggunakan angka yang ada di snapshot. "
            . "Kembalikan JSON dengan tiga field string: \"fakta\", \"rekomendasi\", dan \"batasan\". "
            . "Jawab ringkas dalam Bahasa Indonesia.\n"
            . "SNAPSHOT=" . json_encode($snapshot, JSON_UNESCAPED_UNICODE)
            . "\nPERTANYAAN=" . $question;

        $model = config('salur.gemini.model', 'gemini-3.5-flash-lite');
        $resp = Http::connectTimeout(5)
            ->timeout((int) config('salur.gemini.ask_timeout_seconds', 20))
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'fakta' => ['type' => 'string'],
                            'rekomendasi' => ['type' => 'string'],
                            'batasan' => ['type' => 'string'],
                        ],
                        'required' => ['fakta', 'rekomendasi', 'batasan'],
                    ],
                    'temperature' => 0.2,
                ],
            ]);

        if (! $resp->successful()) {
            throw new \RuntimeException('Gemini tidak dapat dihubungi (' . $resp->status() . ').');
        }

        $text = data_get($resp->json(), 'candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            throw new \RuntimeException('Gemini mengembalikan jawaban kosong.');
        }

        $cleanText = trim($text);
        $cleanText = preg_replace('/^```(?:json)?\s*/i', '', $cleanText) ?? $cleanText;
        $cleanText = preg_replace('/\s*```$/', '', $cleanText) ?? $cleanText;
        $decoded = json_decode(trim($cleanText), true);
        if (is_array($decoded) && isset($decoded['fakta'], $decoded['rekomendasi'], $decoded['batasan'])) {
            $answer = 'Fakta: ' . (is_string($decoded['fakta']) ? $decoded['fakta'] : json_encode($decoded['fakta'], JSON_UNESCAPED_UNICODE))
                . "\n\nRekomendasi: " . (is_string($decoded['rekomendasi']) ? $decoded['rekomendasi'] : json_encode($decoded['rekomendasi'], JSON_UNESCAPED_UNICODE))
                . "\n\nBatasan: " . (is_string($decoded['batasan']) ? $decoded['batasan'] : json_encode($decoded['batasan'], JSON_UNESCAPED_UNICODE));
        } elseif (is_array($decoded) && is_string($decoded['answer'] ?? null)) {
            $answer = trim((string) $decoded['answer']);
        } else {
            $answer = trim($cleanText);
        }

        return [
            'answer' => $answer,
            'mode' => 'LLM_GEMINI',
            'snapshot_at' => $snapshot['snapshot_at'],
        ];
    }

    private function buildSnapshot(Campaign $campaign, ?int $poskoId = null): array
    {
        $poskoQuery = $campaign->poskos()
            ->with('inventoryItems.catalogItem')
            ->orderBy('id');
        if ($poskoId !== null) {
            $poskoQuery->whereKey($poskoId);
        }
        $poskos = $poskoQuery
            ->get()
            ->map(function ($posko) use ($campaign) {
                $items = $posko->inventoryItems->map(function ($inv) use ($campaign) {
                    $metrics = $this->calc->computeItemMetrics($inv, $campaign->critical_threshold, $campaign->surplus_threshold);
                    return [
                        'item' => $inv->catalogItem->name,
                        'verified_qty' => $inv->verified_qty,
                        'target_qty' => $inv->target_qty,
                        'status' => $metrics['status'],
                        'gap' => $metrics['gap'],
                        'surplus_transferable' => $metrics['max_transferable'],
                    ];
                })->values()->all();
                return [
                    'name' => $posko->name,
                    'headcount_kk' => $posko->headcount_kk,
                    'items' => $items,
                ];
            })->values()->all();
        $contextPosko = count($poskos) === 1
            ? ['name' => $poskos[0]['name']]
            : null;

        $latestPlan = $campaign->allocationPlans()->latest('id')->with(['items.sourcePosko', 'items.targetPosko', 'items.catalogItem'])->first();
        $planItems = $latestPlan ? $latestPlan->items->map(fn ($item) => [
            'type' => $item->allocation_type,
            'item' => $item->catalogItem?->name,
            'source' => $item->sourcePosko?->name,
            'target' => $item->targetPosko?->name,
            'suggested_qty' => $item->suggested_qty,
            'suggested_cost' => $item->suggested_cost,
            'decision' => $item->decision,
        ])->values()->all() : [];

        return [
            'campaign' => $campaign->title,
            'snapshot_at' => now()->toIso8601String(),
            'cash_balance' => $campaign->cash_balance,
            'reserved_cash' => $campaign->reserved_cash,
            'available_cash' => max(0, $campaign->cash_balance - $campaign->reserved_cash),
            'context_posko' => $contextPosko,
            'poskos' => $poskos,
            'latest_plan' => [
                'code' => $latestPlan?->code,
                'engine_mode' => $latestPlan?->engine_mode,
                'status' => $latestPlan?->status,
                'items' => $planItems,
            ],
        ];
    }
}
