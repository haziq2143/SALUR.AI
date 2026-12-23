<?php

namespace App\Http\Controllers;

use App\Models\AllocationItem;
use App\Services\DemoSessionService;
use App\Services\LogisticsCalculator;
use App\Services\MapSnapshotService;
use App\Services\TransparencyReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PageController extends Controller
{
    public function __construct(
        private DemoSessionService $demoSession,
        private LogisticsCalculator $calc,
        private MapSnapshotService $mapSnapshot,
        private TransparencyReportService $reporter,
    ) {}

    private function shared(Request $request, string $activeNav): array
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $this->calc->refreshFeasibilityAndConflicts($campaign);

        $planIds = $campaign->allocationPlans()->pluck('id');
        $activeRole = $this->demoSession->activeRole($request);
        $pendingApprovalCount = match ($activeRole) {
            DemoSessionService::ROLE_COORDINATOR => AllocationItem::whereIn('plan_id', $planIds)
                ->whereIn('allocation_type', ['REDISTRIBUTION', 'CASH_PURCHASE'])
                ->whereIn('decision', ['PENDING', 'STALE', 'CONFLICT'])
                ->count(),
            DemoSessionService::ROLE_VOLUNTEER => AllocationItem::whereIn('plan_id', $planIds)
                ->where('allocation_type', 'REDISTRIBUTION')
                ->where('decision', 'APPROVED')
                ->count(),
            default => 0,
        };

        $pendingVerifyCount = $campaign->donationEntries()
            ->where('type', 'GOODS')
            ->where('status', 'RECEIVED')
            ->where('physical_checked', false)
            ->count();

        return [
            'campaign' => $campaign,
            'activeRole' => $activeRole,
            'activeNav' => $activeNav,
            'reconciliation' => $this->calc->buildReconciliation($campaign),
            'pendingApprovalCount' => $pendingApprovalCount,
            'pendingVerifyCount' => $pendingVerifyCount,
            'presetLocations' => config('salur.demo.preset_locations', []),
        ];
    }

    private function enrichedPoskos($campaign, bool $stripSensitive = false): array
    {
        return $this->mapSnapshot->enrichedPoskos($campaign, $stripSensitive);
    }

    private function donorPortalData(Request $request, string $activeNav): array
    {
        $data = $this->shared($request, $activeNav);
        $poskos = $this->enrichedPoskos($data['campaign']);
        $published = $data['campaign']->transparencyReports()->where('status', 'PUBLISHED')->first();

        $needs = [];
        $surpluses = [];
        foreach ($poskos as $p) {
            foreach ($p['items'] as $it) {
                if ($it['gap'] > 0) {
                    $needs[] = array_merge($it, ['posko_name' => $p['name'], 'posko_id' => $p['id']]);
                } elseif ($it['status'] === LogisticsCalculator::STATUS_SURPLUS) {
                    $surpluses[] = array_merge($it, ['posko_name' => $p['name'], 'posko_id' => $p['id']]);
                }
            }
        }
        usort($needs, fn ($a, $b) => ($a['rasio_pemenuhan'] ?? 99) <=> ($b['rasio_pemenuhan'] ?? 99));

        return array_merge($data, [
            'poskos' => $poskos,
            'needs' => $needs,
            'surpluses' => $surpluses,
            'published' => $published,
        ]);
    }

    public function landing(Request $request): View
    {
        return view('salur.landing', $this->donorPortalData($request, 'landing'));
    }

    public function portal(Request $request): View
    {
        return view('salur.portal', $this->donorPortalData($request, 'portal'));
    }

    public function map(Request $request): View
    {
        $data = $this->shared($request, 'peta');
        $live = $this->mapSnapshot->buildLivePayload($data['campaign'], $data['activeRole']);
        $catalog = $data['campaign']->catalogItems()->orderBy('name')->get();

        return view('salur.map', array_merge($data, [
            'poskos' => $live['poskos'],
            'catalog' => $catalog,
            'transfers' => $live['transfers'],
            'updatedAtWib' => $live['updated_at_wib'],
        ]));
    }

    public function dashboard(Request $request): View
    {
        $data = $this->shared($request, 'dashboard');
        $poskos = $this->enrichedPoskos($data['campaign']);
        $criticalPoskos = array_filter($poskos, fn ($p) => $p['status'] === LogisticsCalculator::STATUS_CRITICAL);
        $surplusUnits = 0;
        $criticalItems = 0;
        foreach ($poskos as $p) {
            foreach ($p['items'] as $it) {
                $surplusUnits += $it['max_transferable'];
                if ($it['status'] === LogisticsCalculator::STATUS_CRITICAL) {
                    $criticalItems++;
                }
            }
        }

        $planIds = $data['campaign']->allocationPlans()->pluck('id');
        $approvedReadyQuery = AllocationItem::whereIn('plan_id', $planIds)
            ->whereIn('allocation_type', ['REDISTRIBUTION', 'CASH_PURCHASE'])
            ->where('decision', 'APPROVED');
        if ($data['activeRole'] === DemoSessionService::ROLE_VOLUNTEER) {
            $approvedReadyQuery->where('allocation_type', 'REDISTRIBUTION');
        }
        $approvedReady = $data['activeRole'] === DemoSessionService::ROLE_DONOR
            ? 0
            : $approvedReadyQuery->count();

        $recentLogs = $data['campaign']->auditLogs()->latest('id')->limit(6)->get();

        return view('salur.dashboard', array_merge($data, [
            'poskos' => $poskos,
            'criticalPoskosCount' => count($criticalPoskos),
            'criticalItemsCount' => $criticalItems,
            'surplusUnits' => $surplusUnits,
            'approvedReadyCount' => $approvedReady,
            'recentLogs' => $recentLogs,
        ]));
    }

    public function intake(Request $request): View
    {
        $data = $this->shared($request, 'intake');

        return view('salur.intake', array_merge($data, [
            'poskos' => $data['campaign']->poskos()->orderBy('name')->get(),
            'catalog' => $data['campaign']->catalogItems()->orderBy('name')->get(),
        ]));
    }

    public function inventaris(Request $request): View
    {
        $data = $this->shared($request, 'inventaris');

        return view('salur.inventaris', array_merge($data, [
            'poskos' => $this->enrichedPoskos($data['campaign']),
            'catalog' => $data['campaign']->catalogItems()->orderBy('name')->get(),
        ]));
    }

    public function exportInventoryCsv(Request $request): StreamedResponse
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $poskos = $this->mapSnapshot->enrichedPoskos($campaign, true);

        $safeCsvCell = static function (string|int|float|null $val): string {
            $str = (string) ($val ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'".$str;
            }

            return $str;
        };

        $filename = 'salur-ai-inventaris-'.now()->timezone('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($poskos, $safeCsvCell) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Posko', 'Wilayah', 'KK', 'Item', 'Satuan', 'Pending Cek Fisik', 'Verified', 'Rusak', 'Kedaluwarsa', 'Reserved', 'Tersedia', 'Target', 'Gap', 'Surplus Transferable', 'Est Harga (Rp)', 'Status', 'Persen']);
            foreach ($poskos as $p) {
                foreach ($p['items'] as $it) {
                    fputcsv($out, [
                        $safeCsvCell($p['name']),
                        $safeCsvCell($p['address_label']),
                        $p['headcount_kk'],
                        $safeCsvCell($it['item_name']),
                        $safeCsvCell($it['base_unit']),
                        $it['pending_verify_qty'],
                        $it['verified_qty'],
                        $it['damaged_qty'],
                        $it['expired_qty'],
                        $it['reserved_qty'],
                        $it['stok_tersedia'],
                        $it['target_qty'],
                        $it['gap'],
                        $it['max_transferable'],
                        $it['est_unit_price'] ?? '',
                        $safeCsvCell($it['status']),
                        $it['persen_ui'] === null ? '' : $it['persen_ui'].'%',
                    ]);
                }
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function alokasi(Request $request): View
    {
        $data = $this->shared($request, 'alokasi');
        $latestPlan = $data['campaign']->allocationPlans()
            ->with(['items.targetPosko', 'items.sourcePosko', 'items.catalogItem'])
            ->latest('id')
            ->first();
        $poskoContext = null;
        if ($request->filled('posko_id')) {
            $poskoContext = $data['campaign']->poskos()
                ->whereKey((int) $request->query('posko_id'))
                ->first();
        }

        $savedByRedistribution = 0;
        if ($latestPlan) {
            foreach ($latestPlan->items->where('allocation_type', 'REDISTRIBUTION') as $r) {
                $qty = (int) ($r->executed_qty ?? $r->approved_qty ?? $r->suggested_qty);
                $unitEst = (int) ($r->catalogItem?->default_est_price ?? 0);
                $savedByRedistribution += $qty * $unitEst;
            }
        }

        return view('salur.alokasi', array_merge($data, [
            'latestPlan' => $latestPlan,
            'savedByRedistribution' => $savedByRedistribution,
            'poskoContext' => $poskoContext,
        ]));
    }

    public function verifikasi(Request $request): View
    {
        $data = $this->shared($request, 'verifikasi');
        $pendingIncoming = $data['campaign']->donationEntries()
            ->with(['posko', 'catalogItem'])
            ->where('type', 'GOODS')
            ->where('status', 'RECEIVED')
            ->where('physical_checked', false)
            ->latest('id')
            ->get();

        return view('salur.verifikasi', array_merge($data, [
            'poskos' => $this->enrichedPoskos($data['campaign']),
            'pendingIncoming' => $pendingIncoming,
        ]));
    }

    public function approval(Request $request): View
    {
        $data = $this->shared($request, 'approval');
        $plans = $data['campaign']->allocationPlans()
            ->with(['items.targetPosko', 'items.sourcePosko', 'items.catalogItem'])
            ->latest('id')
            ->get();

        $activeItems = $plans->flatMap(fn ($p) => $p->items)
            ->filter(fn ($i) => $i->isActionable() && in_array($i->decision, ['PENDING', 'STALE', 'CONFLICT', 'APPROVED'], true))
            ->values();

        $completedItems = $plans->flatMap(fn ($p) => $p->items)
            ->filter(fn ($i) => $i->isActionable() && in_array($i->decision, ['EXECUTED', 'REJECTED', 'CANCELLED'], true))
            ->sortByDesc('updated_at')
            ->take(12)
            ->values();

        return view('salur.approval', array_merge($data, [
            'latestPlan' => $plans->first(),
            'activeItems' => $activeItems,
            'completedItems' => $completedItems,
        ]));
    }

    public function reportDraft(Request $request): View
    {
        $data = $this->shared($request, 'laporan-draft');
        $draft = $data['campaign']->transparencyReports()->where('status', 'DRAFT')->latest('id')->first();
        $prereq = $this->reporter->prerequisites($data['campaign']);

        return view('salur.report-draft', array_merge($data, [
            'draft' => $draft,
            'prereq' => $prereq,
        ]));
    }

    public function reportPublic(Request $request): View
    {
        $data = $this->shared($request, 'laporan');
        $versions = $data['campaign']->transparencyReports()
            ->whereIn('status', ['PUBLISHED', 'SUPERSEDED'])
            ->orderByDesc('version_no')
            ->get();

        $requestedVersion = $request->query('version');
        $report = $requestedVersion
            ? $versions->firstWhere('version_no', (int) $requestedVersion)
            : $versions->firstWhere('status', 'PUBLISHED');

        $logs = $data['campaign']->auditLogs()->latest('id')->limit(30)->get();

        return view('salur.report-public', array_merge($data, [
            'report' => $report,
            'versions' => $versions,
            'logs' => $logs,
        ]));
    }
}
