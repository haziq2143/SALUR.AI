<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\InventoryItem;
use App\Models\Posko;

class MapSnapshotService
{
    public function __construct(
        private LogisticsCalculator $calc,
    ) {}

    public function enrichedPoskos(Campaign $campaign, bool $stripSensitive = false): array
    {
        $crit = $campaign->critical_threshold;
        $surp = $campaign->surplus_threshold;
        $redirectMap = $this->activeDonorRedirectMap($campaign);

        return $campaign->poskos()
            ->with('inventoryItems.catalogItem')
            ->orderBy('id')
            ->get()
            ->map(function (Posko $p) use ($crit, $surp, $redirectMap, $stripSensitive) {
                $items = $p->inventoryItems
                    ->sortBy(fn ($i) => $i->catalogItem->name)
                    ->map(function (InventoryItem $inv) use ($crit, $surp, $redirectMap, $p) {
                        $m = $this->calc->computeItemMetrics($inv, $crit, $surp);
                        $key = $p->id . ':' . $inv->catalog_item_id;

                        return array_merge($m, [
                            'id' => $inv->id,
                            'catalog_item_id' => $inv->catalog_item_id,
                            'item_name' => $inv->catalogItem->name,
                            'category' => $inv->catalogItem->category,
                            'base_unit' => $inv->catalogItem->base_unit,
                            'is_essential' => $inv->catalogItem->is_essential,
                            'target_qty' => $inv->target_qty,
                            'verified_qty' => $inv->verified_qty,
                            'damaged_qty' => $inv->damaged_qty,
                            'expired_qty' => $inv->expired_qty,
                            'reserved_qty' => $inv->reserved_qty,
                            'pending_verify_qty' => $inv->pending_verify_qty,
                            'est_unit_price' => $inv->est_unit_price ?? $inv->catalogItem->default_est_price,
                            'last_verified_at_wib' => $inv->last_verified_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                            'last_verified_by' => $inv->last_verified_by,
                            'donor_redirect_qty' => ($redirectMap[$key] ?? 0) > 0 && $m['gap'] > 0 ? $m['gap'] : 0,
                        ]);
                    })
                    ->values()
                    ->all();

                $totalTarget = array_sum(array_column($items, 'target_qty'));
                $totalTersediaCapped = 0;
                foreach ($items as $it) {
                    if ($it['target_qty'] > 0) {
                        $totalTersediaCapped += min($it['stok_tersedia'], $it['target_qty']);
                    }
                }
                $coveragePct = $totalTarget > 0 ? (int) round(($totalTersediaCapped / $totalTarget) * 100) : null;

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'address_label' => $p->address_label,
                    'latitude' => $p->latitude,
                    'longitude' => $p->longitude,
                    'headcount_kk' => $p->headcount_kk,
                    'vulnerable_groups' => $stripSensitive ? null : $p->vulnerable_groups,
                    'status' => $this->calc->computePoskoStatus($p->inventoryItems, $crit, $surp),
                    'coverage_pct' => $coveragePct,
                    'items' => $items,
                ];
            })
            ->all();
    }

    public function activeTransfers(Campaign $campaign): array
    {
        $latestPlan = $campaign->allocationPlans()
            ->with(['items.sourcePosko', 'items.targetPosko', 'items.catalogItem'])
            ->latest('id')
            ->first();

        if (! $latestPlan) {
            return [];
        }

        $transfers = [];
        foreach ($latestPlan->items->where('allocation_type', 'REDISTRIBUTION')->whereIn('decision', ['PENDING', 'APPROVED', 'EXECUTED']) as $t) {
            if ($t->sourcePosko?->latitude !== null && $t->targetPosko?->latitude !== null) {
                $distKm = $this->calc->haversineKm(
                    $t->sourcePosko->latitude,
                    $t->sourcePosko->longitude,
                    $t->targetPosko->latitude,
                    $t->targetPosko->longitude
                );

                $transfers[] = [
                    'catalog_item_id' => $t->catalog_item_id,
                    'from_lat' => $t->sourcePosko->latitude,
                    'from_lng' => $t->sourcePosko->longitude,
                    'from_name' => $t->sourcePosko->name,
                    'to_lat' => $t->targetPosko->latitude,
                    'to_lng' => $t->targetPosko->longitude,
                    'to_name' => $t->targetPosko->name,
                    'item' => $t->catalogItem->name,
                    'unit' => $t->catalogItem->base_unit,
                    'qty' => $t->approved_qty ?? $t->suggested_qty,
                    'decision' => $t->decision,
                    'distance_km' => is_finite($distKm) ? round($distKm, 1) : null,
                ];
            }
        }

        return $transfers;
    }

    public function buildLivePayload(Campaign $campaign, string $role): array
    {
        $this->calc->refreshFeasibilityAndConflicts($campaign);

        return [
            'poskos' => $this->enrichedPoskos($campaign, $role === 'DONOR'),
            'transfers' => $this->activeTransfers($campaign),
            'updated_at_wib' => now()->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB',
        ];
    }

    public function activeDonorRedirectMap(Campaign $campaign): array
    {
        $latestPlan = $campaign->allocationPlans()->latest('id')->first();
        if (! $latestPlan) {
            return [];
        }

        $map = [];
        foreach ($latestPlan->items()->where('allocation_type', 'DONOR_REDIRECT')->get() as $it) {
            $map[$it->target_posko_id . ':' . $it->catalog_item_id] = $it->suggested_qty;
        }

        return $map;
    }
}
