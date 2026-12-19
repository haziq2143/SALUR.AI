<?php

namespace App\Services;

use App\Models\AllocationItem;
use App\Models\AllocationPlan;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\InventoryItem;
use App\Models\Posko;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AllocationOrchestratorService
{
    public function __construct(
        private LogisticsCalculator $calc
    ) {}

    public function run(Campaign $campaign, string $actorRole = 'COORDINATOR', string $actorId = 'koordinator-demo'): AllocationPlan
    {
        return DB::transaction(function () use ($campaign, $actorRole, $actorId) {
            $campaign->refresh();
            $trace = [];

            // Cancel previous PENDING/STALE items while keeping APPROVED/CONFLICT reservations intact
            $oldPlanIds = $campaign->allocationPlans()->pluck('id');
            $cancelledOld = AllocationItem::whereIn('plan_id', $oldPlanIds)
                ->whereIn('allocation_type', ['REDISTRIBUTION', 'CASH_PURCHASE'])
                ->whereIn('decision', ['PENDING', 'STALE'])
                ->update([
                    'decision' => 'CANCELLED',
                    'decision_note' => 'Digantikan oleh rencana alokasi baru.',
                ]);

            if ($cancelledOld > 0) {
                $trace[] = [
                    'step' => 'Cleanup',
                    'label' => '[Housekeeping]',
                    'detail' => "{$cancelledOld} item PENDING/STALE dari rencana lama dibatalkan otomatis; item APPROVED/CONFLICT tetap dipertahankan.",
                ];
            }

            // Tool 1: scan_posko_deficits
            $deficits = $this->scanPoskoDeficits($campaign);
            $criticalCount = count(array_filter($deficits, fn ($d) => $d['status'] === LogisticsCalculator::STATUS_CRITICAL));
            $trace[] = [
                'step' => 'Tool 1',
                'label' => '[Tool: scan_posko_deficits]',
                'detail' => count($deficits) . " item defisit terdeteksi ({$criticalCount} Defisit Kritis), diurutkan deterministik (status, esensial, rasio, KK).",
            ];

            // Tool 2: find_surplus_sources (Stage 1 runs across ALL deficits BEFORE cash spend)
            $surplusPool = $this->buildSurplusPool($campaign);
            $stage1Result = $this->planRedistributions($deficits, $surplusPool);
            $trace[] = [
                'step' => 'Tool 2',
                'label' => '[Tool: find_surplus_sources]',
                'detail' => count($stage1Result['items']) . ' kandidat redistribusi antar-posko disusun (tie-breaker: surplus terbesar, jarak Haversine terdekat).',
            ];

            // Tool 3: simulate_budget_allocation (Stage 2 runs on remaining gaps)
            $availableCash = max(0, $campaign->cash_balance - $campaign->reserved_cash);
            $stage2Result = $this->simulateBudgetAllocation($stage1Result['remaining'], $availableCash);
            $totalSuggestedCost = array_sum(array_column($stage2Result['items'], 'suggested_cost'));
            $trace[] = [
                'step' => 'Tool 3',
                'label' => '[Tool: simulate_budget_allocation]',
                'detail' => 'Saldo tersedia ' . LogisticsCalculator::formatRupiah($availableCash)
                    . ' -> ' . LogisticsCalculator::formatRupiah($totalSuggestedCost)
                    . ' dialokasikan (' . count(array_filter($stage2Result['items'], fn ($i) => $i['allocation_type'] === 'CASH_PURCHASE'))
                    . ' item belanja, ' . count(array_filter($stage2Result['items'], fn ($i) => $i['allocation_type'] === 'DONOR_REDIRECT'))
                    . ' item DONOR_REDIRECT).',
            ];

            $allItems = array_merge($stage1Result['items'], $stage2Result['items']);

            // Optional LLM synthesis for natural-language rationale only (never mutates numbers)
            $engineMode = 'FALLBACK_DETERMINISTIC';
            $llmSummary = $this->synthesizeRationaleWithLlm($allItems, $trace);
            if ($llmSummary !== null) {
                $engineMode = 'LLM_ORCHESTRATED';
                foreach ($llmSummary as $idx => $reason) {
                    if (isset($allItems[$idx]) && is_string($reason) && trim($reason) !== '') {
                        $allItems[$idx]['rationale'] = mb_substr(trim($reason), 0, 500);
                    }
                }
                $trace[] = [
                    'step' => 'LLM Synthesis',
                    'label' => '[LLM Synthesis]',
                    'detail' => 'Alasan kontekstual disusun oleh Gemini dari angka tervalidasi backend (tanpa mengubah kuantitas atau saldo).',
                ];
            } else {
                $trace[] = [
                    'step' => 'Fallback',
                    'label' => '[Fallback: Rule-Based]',
                    'detail' => config('salur.gemini.api_key')
                        ? 'Layanan LLM tidak merespons tepat waktu; penjelasan deterministik backend digunakan.'
                        : 'GEMINI_API_KEY kosong; mesin kalkulasi & penjelasan deterministik berjalan langsung.',
                ];
            }

            $planNo = $campaign->allocationPlans()->count() + 1;
            $code = 'PL-' . now()->format('Y') . '-' . str_pad((string) $planNo, 2, '0', STR_PAD_LEFT);

            $trace[] = [
                'step' => 'HITL Pause',
                'label' => '[HITL Gate - PAUSE]',
                'detail' => "Plan {$code} disimpan untuk ditinjau manusia di Screen 08 (belum menahan stok/kas sampai di-Approve).",
            ];

            $plan = AllocationPlan::create([
                'campaign_id' => $campaign->id,
                'code' => $code,
                'total_suggested_cost' => $totalSuggestedCost,
                'trace_events_json' => $trace,
                'status' => 'PENDING_HITL',
                'engine_mode' => $engineMode,
            ]);

            foreach ($allItems as $row) {
                AllocationItem::create(array_merge($row, ['plan_id' => $plan->id]));
            }

            $this->calc->recalculatePlanStatus($plan);

            foreach ($campaign->allocationPlans()->where('id', '!=', $plan->id)->get() as $oldPlan) {
                $this->calc->recalculatePlanStatus($oldPlan);
            }

            AuditLog::create([
                'campaign_id' => $campaign->id,
                'actor_role' => $actorRole,
                'actor_id' => $actorId,
                'action_type' => 'ALLOCATION_PLAN_CREATED',
                'entity_id' => (string) $plan->id,
                'summary' => "Menjalankan alokasi {$code} ({$engineMode}): " . count($allItems) . ' item, estimasi ' . LogisticsCalculator::formatRupiah($totalSuggestedCost) . '.',
                'created_at' => now(),
            ]);

            return $plan->fresh(['items.targetPosko', 'items.sourcePosko', 'items.catalogItem']);
        });
    }

    public function scanPoskoDeficits(Campaign $campaign): array
    {
        $crit = $campaign->critical_threshold;
        $surp = $campaign->surplus_threshold;

        $inventories = InventoryItem::with(['posko', 'catalogItem'])
            ->whereHas('posko', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->get();

        $deficits = [];
        foreach ($inventories as $inv) {
            $m = $this->calc->computeItemMetrics($inv, $crit, $surp);
            if ($m['gap'] <= 0 || $inv->target_qty <= 0) {
                continue;
            }
            $deficits[] = [
                'inv' => $inv,
                'posko_id' => $inv->posko_id,
                'posko_name' => $inv->posko->name,
                'posko_lat' => $inv->posko->latitude,
                'posko_lng' => $inv->posko->longitude,
                'headcount_kk' => $inv->posko->headcount_kk,
                'vulnerable_groups' => $inv->posko->vulnerable_groups,
                'catalog_item_id' => $inv->catalog_item_id,
                'item_name' => $inv->catalogItem->name,
                'base_unit' => $inv->catalogItem->base_unit,
                'is_essential' => $inv->catalogItem->is_essential,
                'est_unit_price' => $inv->est_unit_price ?? $inv->catalogItem->default_est_price,
                'gap' => $m['gap'],
                'ratio' => $m['rasio_pemenuhan'],
                'persen_ui' => $m['persen_ui'],
                'status' => $m['status'],
                'stok_tersedia' => $m['stok_tersedia'],
                'target_qty' => $inv->target_qty,
            ];
        }

        usort($deficits, function (array $a, array $b) {
            $tierA = $a['status'] === LogisticsCalculator::STATUS_CRITICAL ? 0 : 1;
            $tierB = $b['status'] === LogisticsCalculator::STATUS_CRITICAL ? 0 : 1;
            if ($tierA !== $tierB) {
                return $tierA <=> $tierB;
            }
            if ($a['is_essential'] !== $b['is_essential']) {
                return $a['is_essential'] ? -1 : 1;
            }
            if ($a['ratio'] !== $b['ratio']) {
                return $a['ratio'] <=> $b['ratio'];
            }
            if ($a['headcount_kk'] !== $b['headcount_kk']) {
                return $b['headcount_kk'] <=> $a['headcount_kk'];
            }
            return [$a['posko_id'], $a['catalog_item_id']] <=> [$b['posko_id'], $b['catalog_item_id']];
        });

        return $deficits;
    }

    private function buildSurplusPool(Campaign $campaign): array
    {
        $crit = $campaign->critical_threshold;
        $surp = $campaign->surplus_threshold;
        $inventories = InventoryItem::with('posko')
            ->whereHas('posko', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->get();

        $pool = [];
        foreach ($inventories as $inv) {
            $m = $this->calc->computeItemMetrics($inv, $crit, $surp);
            if ($m['max_transferable'] <= 0) {
                continue;
            }
            $pool[$inv->catalog_item_id][] = [
                'posko_id' => $inv->posko_id,
                'posko_name' => $inv->posko->name,
                'latitude' => $inv->posko->latitude,
                'longitude' => $inv->posko->longitude,
                'max_transferable' => $m['max_transferable'],
            ];
        }
        return $pool;
    }

    private function planRedistributions(array $deficits, array $surplusPool): array
    {
        $items = [];
        $remaining = [];

        foreach ($deficits as $d) {
            $gap = $d['gap'];
            $catId = $d['catalog_item_id'];

            if (isset($surplusPool[$catId]) && ! empty($surplusPool[$catId])) {
                $sources = $surplusPool[$catId];
                usort($sources, function (array $a, array $b) use ($d) {
                    if ($a['max_transferable'] !== $b['max_transferable']) {
                        return $b['max_transferable'] <=> $a['max_transferable'];
                    }
                    $distA = $this->calc->haversineKm($a['latitude'], $a['longitude'], $d['posko_lat'], $d['posko_lng']);
                    $distB = $this->calc->haversineKm($b['latitude'], $b['longitude'], $d['posko_lat'], $d['posko_lng']);
                    if ($distA !== $distB) {
                        return $distA <=> $distB;
                    }
                    return $a['posko_id'] <=> $b['posko_id'];
                });

                foreach ($sources as &$src) {
                    if ($gap <= 0) {
                        break;
                    }
                    if ($src['posko_id'] === $d['posko_id'] || $src['max_transferable'] <= 0) {
                        continue;
                    }
                    $take = min($gap, $src['max_transferable']);
                    $dist = $this->calc->haversineKm($src['latitude'], $src['longitude'], $d['posko_lat'], $d['posko_lng']);
                    $distText = is_finite($dist) ? number_format($dist, 1, ',', '.') . ' km' : 'koordinat belum tersedia';

                    $items[] = [
                        'target_posko_id' => $d['posko_id'],
                        'catalog_item_id' => $catId,
                        'allocation_type' => 'REDISTRIBUTION',
                        'source_posko_id' => $src['posko_id'],
                        'suggested_qty' => $take,
                        'est_unit_price_snapshot' => 0,
                        'suggested_cost' => 0,
                        'reserved_cost' => 0,
                        'is_partial' => $take < $d['gap'],
                        'is_modified' => false,
                        'rationale' => "Transfer {$take} {$d['base_unit']} {$d['item_name']} dari {$src['posko_name']} ({$distText}) tanpa memotong kas tunai. Stok sumber tetap di atas atau tepat di target.",
                        'decision' => 'PENDING',
                    ];

                    $src['max_transferable'] -= $take;
                    $gap -= $take;
                }
                unset($src);
                $surplusPool[$catId] = $sources;
            }

            if ($gap > 0) {
                $d['remaining_gap'] = $gap;
                $remaining[] = $d;
            }
        }

        return ['items' => $items, 'remaining' => $remaining];
    }

    private function simulateBudgetAllocation(array $remainingDeficits, int $availableCash): array
    {
        $items = [];
        $runningCash = $availableCash;

        foreach ($remainingDeficits as $d) {
            $gap = $d['remaining_gap'];
            $price = $d['est_unit_price'];
            $groupNote = $d['vulnerable_groups'] ? " (kelompok rentan: {$d['vulnerable_groups']})" : '';

            if ($price === null || $price <= 0) {
                $items[] = [
                    'target_posko_id' => $d['posko_id'],
                    'catalog_item_id' => $d['catalog_item_id'],
                    'allocation_type' => 'UNFUNDED',
                    'source_posko_id' => null,
                    'suggested_qty' => $gap,
                    'est_unit_price_snapshot' => null,
                    'suggested_cost' => 0,
                    'reserved_cost' => 0,
                    'is_partial' => false,
                    'is_modified' => false,
                    'rationale' => "Perlu input harga estimasi untuk {$d['item_name']} sebelum dapat masuk kandidat belanja tunai.",
                    'decision' => 'INFO_ONLY',
                ];
                $items[] = $this->donorRedirectRow($d, $gap, 'Menunggu penetapan harga estimasi atau bantuan barang langsung dari donatur.');
                continue;
            }

            $affordable = intdiv($runningCash, $price);
            if ($affordable >= 1) {
                $qty = min($gap, $affordable);
                $cost = $qty * $price;
                $isPartial = $qty < $gap;
                $runningCash -= $cost;

                $items[] = [
                    'target_posko_id' => $d['posko_id'],
                    'catalog_item_id' => $d['catalog_item_id'],
                    'allocation_type' => 'CASH_PURCHASE',
                    'source_posko_id' => null,
                    'suggested_qty' => $qty,
                    'est_unit_price_snapshot' => $price,
                    'suggested_cost' => $cost,
                    'reserved_cost' => 0,
                    'is_partial' => $isPartial,
                    'is_modified' => false,
                    'rationale' => ($isPartial ? 'Pembelian parsial sesuai sisa saldo: ' : 'Belanja penuh: ')
                        . "{$qty} {$d['base_unit']} {$d['item_name']} (" . LogisticsCalculator::formatRupiah($cost)
                        . ") untuk {$d['posko_name']}{$groupNote}. Status saat ini {$d['status']} ({$d['persen_ui']}%).",
                    'decision' => 'PENDING',
                ];

                $uncovered = $gap - $qty;
                if ($uncovered > 0) {
                    $items[] = $this->donorRedirectRow($d, $uncovered, "Sisa {$uncovered} {$d['base_unit']} belum tertutup anggaran kas dan dialihkan ke prioritas donatur.");
                }
            } else {
                $items[] = [
                    'target_posko_id' => $d['posko_id'],
                    'catalog_item_id' => $d['catalog_item_id'],
                    'allocation_type' => 'UNFUNDED',
                    'source_posko_id' => null,
                    'suggested_qty' => $gap,
                    'est_unit_price_snapshot' => $price,
                    'suggested_cost' => 0,
                    'reserved_cost' => 0,
                    'is_partial' => false,
                    'is_modified' => false,
                    'rationale' => 'Saldo tersedia (' . LogisticsCalculator::formatRupiah($runningCash) . ') tidak cukup untuk membeli 1 ' . $d['base_unit'] . ' (' . LogisticsCalculator::formatRupiah($price) . ').',
                    'decision' => 'INFO_ONLY',
                ];
                $items[] = $this->donorRedirectRow($d, $gap, 'Dana kas tidak mencukupi; tampilkan sebagai kebutuhan utama bagi donatur barang/dana.');
            }
        }

        return ['items' => $items, 'remaining_cash' => $runningCash];
    }

    private function donorRedirectRow(array $d, int $qty, string $reason): array
    {
        return [
            'target_posko_id' => $d['posko_id'],
            'catalog_item_id' => $d['catalog_item_id'],
            'allocation_type' => 'DONOR_REDIRECT',
            'source_posko_id' => null,
            'suggested_qty' => $qty,
            'est_unit_price_snapshot' => null,
            'suggested_cost' => 0,
            'reserved_cost' => 0,
            'is_partial' => false,
            'is_modified' => false,
            'rationale' => $reason,
            'decision' => 'INFO_ONLY',
        ];
    }

    private function synthesizeRationaleWithLlm(array $items, array $trace): ?array
    {
        $apiKey = (string) config('salur.gemini.api_key');
        if ($apiKey === '' || empty($items)) {
            return null;
        }

        try {
            $compact = array_map(fn ($it, $idx) => [
                'idx' => $idx,
                'type' => $it['allocation_type'],
                'qty' => $it['suggested_qty'],
                'cost' => $it['suggested_cost'],
                'base_rationale' => $it['rationale'],
            ], $items, array_keys($items));

            $prompt = 'Ringkas penjelasan operasional singkat (maks 1 kalimat Bahasa Indonesia per item, tanpa mengubah angka) untuk setiap rekomendasi alokasi berikut. Kembalikan JSON array string sejajar dengan urutan input. Input: ' . json_encode($compact, JSON_UNESCAPED_UNICODE);

            $model = config('salur.gemini.model', 'gemini-2.5-flash');
            $resp = Http::timeout((int) config('salur.gemini.timeout_seconds', 4))
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0.2,
                    ],
                ]);

            if (! $resp->successful()) {
                return null;
            }
            $text = data_get($resp->json(), 'candidates.0.content.parts.0.text');
            $decoded = is_string($text) ? json_decode($text, true) : null;
            if (! is_array($decoded) || count($decoded) !== count($items)) {
                return null;
            }
            return $decoded;
        } catch (\Throwable) {
            return null;
        }
    }
}
