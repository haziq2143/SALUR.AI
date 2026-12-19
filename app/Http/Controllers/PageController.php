<?php

namespace App\Http\Controllers;

use App\Models\AllocationItem;
use App\Models\InventoryItem;
use App\Models\Posko;
use App\Services\DemoSessionService;
use App\Services\LogisticsCalculator;
use App\Services\TransparencyReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private DemoSessionService $demoSession,
        private LogisticsCalculator $calc,
        private TransparencyReportService $reporter,
    ) {}

    private function shared(Request $request, string $activeNav): array
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $this->calc->refreshFeasibilityAndConflicts($campaign);

        $planIds = $campaign->allocationPlans()->pluck('id');
        $pendingApprovalCount = AllocationItem::whereIn('plan_id', $planIds)
            ->whereIn('allocation_type', ['REDISTRIBUTION', 'CASH_PURCHASE'])
            ->whereIn('decision', ['PENDING', 'STALE', 'CONFLICT'])
            ->count();

        $pendingVerifyCount = $campaign->donationEntries()
            ->where('type', 'GOODS')
            ->where('status', 'RECEIVED')
            ->where('physical_checked', false)
            ->count();

        return [
            'campaign' => $campaign,
            'activeRole' => $this->demoSession->activeRole($request),
            'activeNav' => $activeNav,
            'reconciliation' => $this->calc->buildReconciliation($campaign),
            'pendingApprovalCount' => $pendingApprovalCount,
            'pendingVerifyCount' => $pendingVerifyCount,
            'presetLocations' => config('salur.demo.preset_locations', []),
        ];
    }

    private function enrichedPoskos($campaign): array
    {
        $crit = $campaign->critical_threshold;
        $surp = $campaign->surplus_threshold;

        $latestPlan = $campaign->allocationPlans()->latest('id')->first();
        $redirectMap = [];
        if ($latestPlan) {
            foreach ($latestPlan->items()->where('allocation_type', 'DONOR_REDIRECT')->get() as $it) {
                $redirectMap[$it->target_posko_id . ':' . $it->catalog_item_id] = $it->suggested_qty;
            }
        }

        return $campaign->poskos()
            ->with('inventoryItems.catalogItem')
            ->orderBy('id')
            ->get()
            ->map(function (Posko $p) use ($crit, $surp, $redirectMap) {
                $items = $p->inventoryItems->sortBy(fn ($i) => $i->catalogItem->name)->map(function (InventoryItem $inv) use ($crit, $surp, $redirectMap, $p) {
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
                })->values()->all();

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'address_label' => $p->address_label,
                    'latitude' => $p->latitude,
                    'longitude' => $p->longitude,
                    'headcount_kk' => $p->headcount_kk,
                    'vulnerable_groups' => $p->vulnerable_groups,
                    'status' => $this->calc->computePoskoStatus($p->inventoryItems, $crit, $surp),
                    'items' => $items,
                ];
            })->all();
    }

    public function portal(Request $request): View
    {
        $data = $this->shared($request, 'portal');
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

        return view('salur.portal', array_merge($data, [
            'poskos' => $poskos,
            'needs' => $needs,
            'surpluses' => $surpluses,
            'published' => $published,
        ]));
    }

    public function map(Request $request): View
    {
        $data = $this->shared($request, 'peta');
        $poskos = $this->enrichedPoskos($data['campaign']);
        $catalog = $data['campaign']->catalogItems()->orderBy('name')->get();
        $latestPlan = $data['campaign']->allocationPlans()->with(['items.sourcePosko', 'items.targetPosko', 'items.catalogItem'])->latest('id')->first();

        $transfers = [];
        if ($latestPlan) {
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
        }

        // Strip vulnerable_groups when viewing as public DONOR
        $publicSafePoskos = $data['activeRole'] === 'DONOR'
            ? array_map(fn ($p) => array_merge($p, ['vulnerable_groups' => null]), $poskos)
            : $poskos;

        return view('salur.map', array_merge($data, [
            'poskos' => $publicSafePoskos,
            'catalog' => $catalog,
            'transfers' => $transfers,
            'updatedAtWib' => now()->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB',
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
        $approvedReady = AllocationItem::whereIn('plan_id', $planIds)
            ->whereIn('allocation_type', ['REDISTRIBUTION', 'CASH_PURCHASE'])
            ->where('decision', 'APPROVED')
            ->count();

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

        return view('salur.alokasi', array_merge($data, [
            'latestPlan' => $latestPlan,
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
