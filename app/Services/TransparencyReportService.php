<?php

namespace App\Services;

use App\Models\AllocationItem;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\InventoryItem;
use App\Models\TransparencyReport;
use Illuminate\Support\Facades\DB;

class TransparencyReportService
{
    public function __construct(
        private LogisticsCalculator $calc
    ) {}

    public function prerequisites(Campaign $campaign): array
    {
        $this->calc->refreshFeasibilityAndConflicts($campaign);
        $planIds = $campaign->allocationPlans()->pluck('id');

        $blocking = AllocationItem::whereIn('plan_id', $planIds)
            ->whereIn('allocation_type', ['REDISTRIBUTION', 'CASH_PURCHASE'])
            ->whereIn('decision', ['PENDING', 'STALE', 'CONFLICT'])
            ->count();

        $approvedNotExecuted = AllocationItem::whereIn('plan_id', $planIds)
            ->whereIn('allocation_type', ['REDISTRIBUTION', 'CASH_PURCHASE'])
            ->where('decision', 'APPROVED')
            ->count();

        $pendingVerify = (int) InventoryItem::whereHas('posko', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->sum('pending_verify_qty');

        $recon = $this->calc->buildReconciliation($campaign);

        return [
            'can_publish' => $blocking === 0 && $recon['is_balanced'],
            'blocking_items' => $blocking,
            'approved_not_executed' => $approvedNotExecuted,
            'pending_verify_incoming' => $pendingVerify,
            'requires_ack' => $approvedNotExecuted > 0 || $pendingVerify > 0,
            'reconciliation' => $recon,
        ];
    }

    public function buildSnapshotData(Campaign $campaign): array
    {
        $recon = $this->calc->buildReconciliation($campaign);
        $crit = $campaign->critical_threshold;
        $surp = $campaign->surplus_threshold;

        $poskos = $campaign->poskos()->with('inventoryItems.catalogItem')->orderBy('id')->get();
        $poskoSummary = [];
        foreach ($poskos as $posko) {
            $items = [];
            foreach ($posko->inventoryItems->sortBy('catalog_item_id') as $inv) {
                $m = $this->calc->computeItemMetrics($inv, $crit, $surp);
                $items[] = [
                    'item_name' => $inv->catalogItem->name,
                    'base_unit' => $inv->catalogItem->base_unit,
                    'target_qty' => $inv->target_qty,
                    'verified_qty' => $inv->verified_qty,
                    'damaged_qty' => $inv->damaged_qty,
                    'expired_qty' => $inv->expired_qty,
                    'reserved_qty' => $inv->reserved_qty,
                    'pending_verify_qty' => $inv->pending_verify_qty,
                    'stok_tersedia' => $m['stok_tersedia'],
                    'status' => $m['status'],
                ];
            }
            $poskoSummary[] = [
                'posko_name' => $posko->name,
                'headcount_kk' => $posko->headcount_kk,
                'status' => $this->calc->computePoskoStatus($posko->inventoryItems, $crit, $surp),
                'items' => $items,
            ];
        }

        $executedTransfers = AllocationItem::with(['sourcePosko', 'targetPosko', 'catalogItem'])
            ->whereHas('plan', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->where('allocation_type', 'REDISTRIBUTION')
            ->where('decision', 'EXECUTED')
            ->orderBy('id')
            ->get()
            ->map(fn ($i) => [
                'from' => $i->sourcePosko?->name,
                'to' => $i->targetPosko?->name,
                'item' => $i->catalogItem?->name,
                'unit' => $i->catalogItem?->base_unit,
                'executed_qty' => $i->executed_qty,
            ])->all();

        $executedPurchases = AllocationItem::with(['targetPosko', 'catalogItem'])
            ->whereHas('plan', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->where('allocation_type', 'CASH_PURCHASE')
            ->where('decision', 'EXECUTED')
            ->orderBy('id')
            ->get()
            ->map(fn ($i) => [
                'to' => $i->targetPosko?->name,
                'item' => $i->catalogItem?->name,
                'unit' => $i->catalogItem?->base_unit,
                'executed_qty' => $i->executed_qty,
                'actual_cost' => $i->actual_cost,
            ])->all();

        return [
            'reconciliation' => $recon,
            'poskos' => $poskoSummary,
            'executed_transfers' => $executedTransfers,
            'executed_purchases' => $executedPurchases,
        ];
    }

    public function createDraft(Campaign $campaign, string $actorRole, string $actorId): TransparencyReport
    {
        $snapshot = $this->buildSnapshotData($campaign);
        $r = $snapshot['reconciliation'];
        $nextVersion = ((int) $campaign->transparencyReports()->max('version_no')) + 1;

        $lines = [
            "Ringkasan Kumulatif Kampanye: {$campaign->title} (Versi {$nextVersion})",
            'Total donasi kas diterima: ' . LogisticsCalculator::formatRupiah($r['total_cash_received']),
            'Belanja selesai dieksekusi (EXECUTED): ' . LogisticsCalculator::formatRupiah($r['executed_cash_spent']),
            'Saldo kas tercatat: ' . LogisticsCalculator::formatRupiah($r['cash_balance']),
            'Dana terpesan (APPROVED belum eksekusi): ' . LogisticsCalculator::formatRupiah($r['reserved_cash_committed']),
            'Saldo tersedia (available_cash): ' . LogisticsCalculator::formatRupiah($r['available_cash']),
            "Antrean barang masuk belum cek fisik: {$r['pending_verify_incoming']} unit.",
            'Transfer antar-posko selesai: ' . count($snapshot['executed_transfers']) . ' transaksi.',
            'Belanja tunai selesai: ' . count($snapshot['executed_purchases']) . ' transaksi.',
            'Disclaimer: Laporan ini merupakan snapshot yang disetujui koordinator pada data demo PADECO 2026, bukan hasil audit independen.',
        ];

        $report = TransparencyReport::create([
            'campaign_id' => $campaign->id,
            'version_no' => $nextVersion,
            'narrative_md' => implode("\n", $lines),
            'snapshot_json' => $snapshot,
            'status' => 'DRAFT',
        ]);

        AuditLog::create([
            'campaign_id' => $campaign->id,
            'actor_role' => $actorRole,
            'actor_id' => $actorId,
            'action_type' => 'REPORT_DRAFT_CREATED',
            'entity_id' => (string) $report->id,
            'summary' => "Membuat draf laporan kumulatif v{$nextVersion}.",
            'created_at' => now(),
        ]);

        return $report;
    }

    public function publish(TransparencyReport $report, string $approverName, bool $ackPending = false): TransparencyReport
    {
        return DB::transaction(function () use ($report, $approverName, $ackPending) {
            if ($report->status !== 'DRAFT') {
                abort(409, 'Hanya laporan berstatus DRAFT yang dapat dipublikasikan.');
            }

            $campaign = $report->campaign;
            $prereq = $this->prerequisites($campaign);

            if (! $prereq['can_publish']) {
                abort(422, 'Publikasi ditolak: masih ada item PENDING/STALE/CONFLICT atau rekonsiliasi kas tidak seimbang.');
            }
            if ($prereq['requires_ack'] && ! $ackPending) {
                abort(422, 'Centang konfirmasi keterbukaan karena masih ada alokasi APPROVED atau barang belum cek fisik.');
            }

            $snapshot = $this->buildSnapshotData($campaign);
            $publishedAt = now()->utc()->toIso8601String();

            $prevPublished = $campaign->transparencyReports()
                ->where('status', 'PUBLISHED')
                ->first();
            if ($prevPublished) {
                $prevPublished->update(['status' => 'SUPERSEDED']);
            }

            $hashPayload = [
                'campaign_id' => $campaign->id,
                'version_no' => $report->version_no,
                'published_at' => $publishedAt,
                'approved_by' => $approverName,
                'snapshot_json' => $snapshot,
            ];
            $hash = $this->calc->canonicalHash($hashPayload);

            $report->update([
                'snapshot_json' => $snapshot,
                'snapshot_hash' => $hash,
                'status' => 'PUBLISHED',
                'approved_by' => $approverName,
                'published_at' => $publishedAt,
                'supersedes_report_id' => $prevPublished?->id,
            ]);

            AuditLog::create([
                'campaign_id' => $campaign->id,
                'actor_role' => 'COORDINATOR',
                'actor_id' => $approverName,
                'action_type' => 'REPORT_PUBLISHED',
                'entity_id' => (string) $report->id,
                'summary' => "Mempublikasikan snapshot demo v{$report->version_no} (SHA-256: " . substr($hash, 0, 12) . '...).',
                'created_at' => now(),
            ]);

            return $report->fresh();
        });
    }
}
