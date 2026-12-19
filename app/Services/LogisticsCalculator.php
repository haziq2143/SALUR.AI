<?php

namespace App\Services;

use App\Models\AllocationItem;
use App\Models\AllocationPlan;
use App\Models\Campaign;
use App\Models\DonationEntry;
use App\Models\InventoryItem;
use Illuminate\Support\Collection;

class LogisticsCalculator
{
    public const STATUS_CRITICAL = 'Defisit Kritis';
    public const STATUS_DEFICIT = 'Defisit';
    public const STATUS_SAFE = 'Aman';
    public const STATUS_SURPLUS = 'Surplus';
    public const STATUS_UNDEFINED = 'Belum Ditentukan';

    public function computeItemMetrics(InventoryItem $item, float $critThreshold = 0.40, float $surpThreshold = 1.20): array
    {
        $stokLayak = max(0, $item->verified_qty - $item->damaged_qty - $item->expired_qty);
        $hasConflict = $item->reserved_qty > $stokLayak;
        $stokTersedia = max(0, $stokLayak - $item->reserved_qty);
        $gap = max(0, $item->target_qty - $stokTersedia);
        $maxTransferable = max(0, $stokTersedia - $item->target_qty);

        if ($item->target_qty <= 0) {
            $ratio = null;
            $status = self::STATUS_UNDEFINED;
        } else {
            // Keep full precision for threshold comparisons before rounding for UI display
            $ratio = $stokTersedia / $item->target_qty;
            if ($ratio < $critThreshold) {
                $status = self::STATUS_CRITICAL;
            } elseif ($ratio < 1.0) {
                $status = self::STATUS_DEFICIT;
            } elseif ($ratio < $surpThreshold) {
                $status = self::STATUS_SAFE;
            } else {
                $status = self::STATUS_SURPLUS;
            }
        }

        return [
            'stok_layak' => $stokLayak,
            'stok_tersedia' => $stokTersedia,
            'gap' => $gap,
            'max_transferable' => $maxTransferable,
            'rasio_pemenuhan' => $ratio,
            'persen_ui' => $ratio === null ? null : (int) round($ratio * 100),
            'status' => $status,
            'has_conflict' => $hasConflict,
        ];
    }

    public function computePoskoStatus(Collection $items, float $critThreshold = 0.40, float $surpThreshold = 1.20): string
    {
        $statuses = $items
            ->filter(fn (InventoryItem $i) => $i->target_qty > 0)
            ->map(fn (InventoryItem $i) => $this->computeItemMetrics($i, $critThreshold, $surpThreshold)['status'])
            ->values();

        if ($statuses->isEmpty()) {
            return self::STATUS_UNDEFINED;
        }
        if ($statuses->contains(self::STATUS_CRITICAL)) {
            return self::STATUS_CRITICAL;
        }
        if ($statuses->contains(self::STATUS_DEFICIT)) {
            return self::STATUS_DEFICIT;
        }
        if ($statuses->contains(self::STATUS_SURPLUS)) {
            return self::STATUS_SURPLUS;
        }
        return self::STATUS_SAFE;
    }

    public function haversineKm(?float $lat1, ?float $lon1, ?float $lat2, ?float $lon2): float
    {
        if ($lat1 === null || $lon1 === null || $lat2 === null || $lon2 === null) {
            return INF;
        }
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }

    /**
     * Feasibility-based STALE & CONFLICT check (never marks unrelated PENDING items stale).
     */
    public function refreshFeasibilityAndConflicts(Campaign $campaign): array
    {
        $campaign->refresh();
        $crit = $campaign->critical_threshold;
        $surp = $campaign->surplus_threshold;
        $availableCash = $campaign->cash_balance - $campaign->reserved_cash;

        $inventories = InventoryItem::whereHas('posko', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->get()
            ->keyBy(fn (InventoryItem $i) => $i->posko_id . ':' . $i->catalog_item_id);

        $planIds = $campaign->allocationPlans()->pluck('id');
        $items = AllocationItem::whereIn('plan_id', $planIds)
            ->whereIn('allocation_type', ['REDISTRIBUTION', 'CASH_PURCHASE'])
            ->whereIn('decision', ['PENDING', 'STALE', 'APPROVED', 'CONFLICT'])
            ->get();

        $changed = ['stale' => [], 'conflict' => [], 'resolved_conflict' => []];

        foreach ($items as $alloc) {
            $targetKey = $alloc->target_posko_id . ':' . $alloc->catalog_item_id;
            $targetInv = $inventories->get($targetKey);
            $targetMetrics = $targetInv ? $this->computeItemMetrics($targetInv, $crit, $surp) : null;

            if ($alloc->decision === 'APPROVED' || $alloc->decision === 'CONFLICT') {
                $isConflicted = false;
                if ($alloc->allocation_type === 'REDISTRIBUTION') {
                    $srcKey = $alloc->source_posko_id . ':' . $alloc->catalog_item_id;
                    $srcInv = $inventories->get($srcKey);
                    $srcLayak = $srcInv ? max(0, $srcInv->verified_qty - $srcInv->damaged_qty - $srcInv->expired_qty) : 0;
                    if (! $srcInv || $srcInv->reserved_qty > $srcLayak) {
                        $isConflicted = true;
                    }
                } elseif ($alloc->allocation_type === 'CASH_PURCHASE') {
                    if ($campaign->reserved_cash > $campaign->cash_balance) {
                        $isConflicted = true;
                    }
                }

                if ($isConflicted && $alloc->decision !== 'CONFLICT') {
                    $alloc->update(['decision' => 'CONFLICT']);
                    $changed['conflict'][] = $alloc->id;
                } elseif (! $isConflicted && $alloc->decision === 'CONFLICT') {
                    $alloc->update(['decision' => 'APPROVED']);
                    $changed['resolved_conflict'][] = $alloc->id;
                }
                continue;
            }

            if ($alloc->decision === 'PENDING') {
                $becomeStale = false;
                if (! $targetMetrics || $targetMetrics['gap'] < $alloc->suggested_qty) {
                    $becomeStale = true;
                } elseif ($alloc->allocation_type === 'REDISTRIBUTION') {
                    $srcKey = $alloc->source_posko_id . ':' . $alloc->catalog_item_id;
                    $srcInv = $inventories->get($srcKey);
                    $srcMetrics = $srcInv ? $this->computeItemMetrics($srcInv, $crit, $surp) : null;
                    if (! $srcMetrics || $srcMetrics['max_transferable'] < $alloc->suggested_qty) {
                        $becomeStale = true;
                    }
                } elseif ($alloc->allocation_type === 'CASH_PURCHASE') {
                    $cost = $alloc->suggested_qty * (int) ($alloc->est_unit_price_snapshot ?? 0);
                    if ($cost > $availableCash) {
                        $becomeStale = true;
                    }
                }

                if ($becomeStale) {
                    $alloc->update(['decision' => 'STALE']);
                    $changed['stale'][] = $alloc->id;
                }
            }
        }

        foreach ($campaign->allocationPlans as $plan) {
            $this->recalculatePlanStatus($plan);
        }

        return $changed;
    }

    public function recalculatePlanStatus(AllocationPlan $plan): string
    {
        $actionable = $plan->items()
            ->whereIn('allocation_type', ['REDISTRIBUTION', 'CASH_PURCHASE'])
            ->get();

        if ($actionable->isEmpty()) {
            $status = 'COMPLETED';
        } else {
            $terminal = ['EXECUTED', 'REJECTED', 'CANCELLED'];
            $decided = ['APPROVED', 'CONFLICT', 'EXECUTED', 'REJECTED', 'CANCELLED'];

            $allTerminal = $actionable->every(fn (AllocationItem $i) => in_array($i->decision, $terminal, true));
            $anyDecided = $actionable->contains(fn (AllocationItem $i) => in_array($i->decision, $decided, true));

            if ($allTerminal) {
                $status = 'COMPLETED';
            } elseif ($anyDecided) {
                $status = 'IN_PROGRESS';
            } else {
                $status = 'PENDING_HITL';
            }
        }

        if ($plan->status !== $status) {
            $plan->update(['status' => $status]);
        }
        return $status;
    }

    public function buildReconciliation(Campaign $campaign): array
    {
        $campaign->refresh();

        $totalCashReceived = (int) DonationEntry::where('campaign_id', $campaign->id)
            ->where('type', 'CASH')
            ->whereIn('status', ['RECEIVED', 'VERIFIED'])
            ->sum('qty_or_amount');

        $executedCashSpent = (int) AllocationItem::whereHas('plan', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->where('allocation_type', 'CASH_PURCHASE')
            ->where('decision', 'EXECUTED')
            ->sum('actual_cost');

        $reservedCashCommitted = (int) AllocationItem::whereHas('plan', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->where('allocation_type', 'CASH_PURCHASE')
            ->whereIn('decision', ['APPROVED', 'CONFLICT'])
            ->sum('reserved_cost');

        $cashBalance = (int) $campaign->cash_balance;
        $availableCash = $cashBalance - $reservedCashCommitted;

        $pendingVerifyIncoming = (int) InventoryItem::whereHas('posko', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->sum('pending_verify_qty');

        $isBalanced = ($totalCashReceived - $executedCashSpent === $cashBalance)
            && ($cashBalance === $reservedCashCommitted + $availableCash);

        return [
            'total_cash_received' => $totalCashReceived,
            'executed_cash_spent' => $executedCashSpent,
            'cash_balance' => $cashBalance,
            'reserved_cash_committed' => $reservedCashCommitted,
            'available_cash' => $availableCash,
            'pending_verify_incoming' => $pendingVerifyIncoming,
            'is_balanced' => $isBalanced,
        ];
    }

    public function canonicalJson(mixed $data): string
    {
        $normalized = $this->sortKeysRecursive($data);
        return json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function canonicalHash(array $payload): string
    {
        return hash('sha256', $this->canonicalJson($payload));
    }

    private function sortKeysRecursive(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map(fn ($v) => $this->sortKeysRecursive($v), $value);
        }
        ksort($value);
        foreach ($value as $k => $v) {
            $value[$k] = $this->sortKeysRecursive($v);
        }
        return $value;
    }

    public static function formatRupiah(int $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
