<?php

namespace App\Http\Controllers;

use App\Models\AllocationItem;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\CatalogItem;
use App\Models\DonationEntry;
use App\Models\InventoryItem;
use App\Models\OfflineIntakeSubmission;
use App\Models\Posko;
use App\Models\TransparencyReport;
use App\Services\AllocationOrchestratorService;
use App\Services\AskAiAdvisorService;
use App\Services\DemoSessionService;
use App\Services\LogisticsCalculator;
use App\Services\SmartIntakeParserService;
use App\Services\TransparencyReportService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ApiController extends Controller
{
    public function __construct(
        private DemoSessionService $demoSession,
        private LogisticsCalculator $calc,
        private SmartIntakeParserService $parser,
        private AllocationOrchestratorService $orchestrator,
        private TransparencyReportService $reporter,
        private AskAiAdvisorService $aiAdvisor,
    ) {}

    public function bootstrap(Request $request): JsonResponse
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $this->calc->refreshFeasibilityAndConflicts($campaign);

        return response()->json([
            'demo_session_id' => $campaign->demo_session_id,
            'active_role' => $this->demoSession->activeRole($request),
            'campaign' => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'location' => $campaign->location,
                'is_demo' => $campaign->is_demo,
            ],
            'reconciliation' => $this->calc->buildReconciliation($campaign),
        ]);
    }

    public function resetDemo(Request $request): JsonResponse
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $fresh = $this->demoSession->resetCampaign($campaign);

        return response()->json([
            'status' => 'reset_ok',
            'campaign_id' => $fresh->id,
            'reconciliation' => $this->calc->buildReconciliation($fresh),
        ]);
    }

    public function switchRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'role' => 'required|string|in:DONOR,VOLUNTEER,COORDINATOR',
        ]);

        $request->session()->put('demo_role', $validated['role']);
        return response()->json(['active_role' => $validated['role']]);
    }

    /**
     * Public-safe overview strictly omitting donor_name and vulnerable_groups.
     */
    public function publicOverview(Request $request): JsonResponse
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $crit = $campaign->critical_threshold;
        $surp = $campaign->surplus_threshold;

        $poskos = $campaign->poskos()->with('inventoryItems.catalogItem')->orderBy('id')->get();
        $activeRedirectIds = $this->activeDonorRedirectKeys($campaign);

        $poskoData = $poskos->map(function (Posko $p) use ($crit, $surp, $activeRedirectIds) {
            $items = $p->inventoryItems->map(function (InventoryItem $inv) use ($crit, $surp, $activeRedirectIds, $p) {
                $m = $this->calc->computeItemMetrics($inv, $crit, $surp);
                return [
                    'catalog_item_id' => $inv->catalog_item_id,
                    'item_name' => $inv->catalogItem->name,
                    'base_unit' => $inv->catalogItem->base_unit,
                    'target_qty' => $inv->target_qty,
                    'stok_tersedia' => $m['stok_tersedia'],
                    'gap' => $m['gap'],
                    'persen_ui' => $m['persen_ui'],
                    'status' => $m['status'],
                    'is_donor_redirect' => isset($activeRedirectIds[$p->id . ':' . $inv->catalog_item_id]) && $m['gap'] > 0,
                    'last_verified_at_wib' => $inv->last_verified_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                ];
            })->values();

            return [
                'id' => $p->id,
                'name' => $p->name,
                'address_label' => $p->address_label,
                'latitude' => $p->latitude,
                'longitude' => $p->longitude,
                'headcount_kk' => $p->headcount_kk,
                'status' => $this->calc->computePoskoStatus($p->inventoryItems, $crit, $surp),
                'items' => $items,
            ];
        })->values();

        $version = $request->query('version');
        $reportQuery = $campaign->transparencyReports()->whereIn('status', ['PUBLISHED', 'SUPERSEDED']);
        $report = $version
            ? (clone $reportQuery)->where('version_no', (int) $version)->first()
            : (clone $reportQuery)->where('status', 'PUBLISHED')->first();

        return response()->json([
            'is_demo' => true,
            'campaign' => [
                'title' => $campaign->title,
                'location' => $campaign->location,
            ],
            'poskos' => $poskoData,
            'catalog' => $campaign->catalogItems()->orderBy('name')->get(['id', 'name', 'category', 'base_unit', 'is_essential']),
            'snapshot' => $report ? [
                'version_no' => $report->version_no,
                'status' => $report->status,
                'approved_by' => $report->approved_by,
                'published_at_wib' => $report->published_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                'snapshot_hash' => $report->snapshot_hash,
                'snapshot_json' => $report->snapshot_json,
                'narrative_md' => $report->narrative_md,
            ] : null,
            'snapshot_versions' => $reportQuery->orderByDesc('version_no')->get(['version_no', 'status', 'published_at']),
        ]);
    }

    /**
     * Live polling payload for /peta (respects role privacy by stripping vulnerable_groups for DONOR).
     */
    public function mapLive(Request $request): JsonResponse
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $this->calc->refreshFeasibilityAndConflicts($campaign);

        $role = $this->demoSession->activeRole($request);
        $crit = $campaign->critical_threshold;
        $surp = $campaign->surplus_threshold;
        $activeRedirectIds = $this->activeDonorRedirectKeys($campaign);

        $poskos = $campaign->poskos()
            ->with('inventoryItems.catalogItem')
            ->orderBy('id')
            ->get()
            ->map(function (Posko $p) use ($crit, $surp, $activeRedirectIds, $role) {
                $items = $p->inventoryItems->sortBy(fn ($i) => $i->catalogItem->name)->map(function (InventoryItem $inv) use ($crit, $surp, $activeRedirectIds, $p) {
                    $m = $this->calc->computeItemMetrics($inv, $crit, $surp);
                    $key = $p->id . ':' . $inv->catalog_item_id;
                    return array_merge($m, [
                        'id' => $inv->id,
                        'catalog_item_id' => $inv->catalog_item_id,
                        'item_name' => $inv->catalogItem->name,
                        'category' => $inv->catalogItem->category,
                        'base_unit' => $inv->catalogItem->base_unit,
                        'target_qty' => $inv->target_qty,
                        'stok_tersedia' => $m['stok_tersedia'],
                        'donor_redirect_qty' => isset($activeRedirectIds[$key]) && $m['gap'] > 0 ? $m['gap'] : 0,
                    ]);
                })->values()->all();

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'address_label' => $p->address_label,
                    'latitude' => $p->latitude,
                    'longitude' => $p->longitude,
                    'headcount_kk' => $p->headcount_kk,
                    'vulnerable_groups' => $role === 'DONOR' ? null : $p->vulnerable_groups,
                    'status' => $this->calc->computePoskoStatus($p->inventoryItems, $crit, $surp),
                    'items' => $items,
                ];
            })->all();

        $latestPlan = $campaign->allocationPlans()
            ->with(['items.sourcePosko', 'items.targetPosko', 'items.catalogItem'])
            ->latest('id')
            ->first();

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

        return response()->json([
            'poskos' => $poskos,
            'transfers' => $transfers,
            'updated_at_wib' => now()->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB',
        ]);
    }

    public function reverseGeocode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $latitude = (float) $validated['lat'];
        $longitude = (float) $validated['lng'];
        $cacheKey = 'map.reverse-geocode.v8.' . number_format($latitude, 5, '.', '') . '.' . number_format($longitude, 5, '.', '');

        try {
            $result = Cache::remember($cacheKey, now()->addDays(30), function () use ($latitude, $longitude) {
                return $this->locationFromNominatim($latitude, $longitude);
            });
        } catch (ConnectionException $exception) {
            Log::warning('Map reverse geocoding service is unavailable.', ['exception' => $exception::class]);

            return response()->json(['message' => 'Layanan pencarian kelurahan sedang tidak tersedia.'], 503);
        } catch (RequestException $exception) {
            Log::warning('Map reverse geocoding service returned an error.', ['status' => $exception->response->status()]);

            return response()->json(['message' => 'Kelurahan tidak dapat dimuat saat ini.'], 502);
        }

        return response()->json($result);
    }

    private function locationFromNominatim(float $latitude, float $longitude): array
    {
        $address = Http::acceptJson()
            ->withUserAgent('SALUR.AI/1.0')
            ->connectTimeout(3)
            ->timeout(5)
            ->get('https://nominatim.openstreetmap.org/reverse', [
                'format' => 'jsonv2',
                'lat' => $latitude,
                'lon' => $longitude,
                'zoom' => 14,
                'addressdetails' => 1,
            ])
            ->throw()
            ->json('address', []);

        if (! is_array($address)) {
            return ['kelurahan' => null, 'wilayah' => null];
        }

        $kelurahan = null;
        foreach (['village', 'suburb'] as $key) {
            if (isset($address[$key]) && is_string($address[$key]) && trim($address[$key]) !== '') {
                $kelurahan = trim($address[$key]);
                break;
            }
        }

        $wilayah = null;
        foreach (['city', 'town', 'municipality'] as $key) {
            if (isset($address[$key]) && is_string($address[$key]) && trim($address[$key]) !== '') {
                $wilayah = 'Kota ' . trim($address[$key]);
                break;
            }
        }

        if ($wilayah === null && isset($address['county']) && is_string($address['county']) && trim($address['county']) !== '') {
            $county = preg_replace('/^Kab(?:upaten)?\s+/i', '', trim($address['county']));
            $wilayah = 'Kabupaten ' . $county;
        }

        if ($wilayah === null) {
            try {
                $wilayah = $this->administrativeAreaFromBigDataCloud($latitude, $longitude);
            } catch (ConnectionException|RequestException $exception) {
                Log::notice('Alternate administrative area lookup did not return a result.', ['exception' => $exception::class]);
            }
        }

        return ['kelurahan' => $kelurahan, 'wilayah' => $wilayah];
    }

    private function administrativeAreaFromBigDataCloud(float $latitude, float $longitude): ?string
    {
        $administrativeAreas = Http::acceptJson()
            ->withUserAgent('SALUR.AI/1.0')
            ->connectTimeout(3)
            ->timeout(5)
            ->get('https://api.bigdatacloud.net/data/reverse-geocode-client', [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'localityLanguage' => 'id',
            ])
            ->throw()
            ->json('localityInfo.administrative', []);

        if (! is_array($administrativeAreas)) {
            return null;
        }

        foreach ($administrativeAreas as $area) {
            $description = strtolower((string) ($area['description'] ?? ''));
            if ((int) ($area['adminLevel'] ?? 0) !== 5 || ! is_string($area['name'] ?? null)) {
                continue;
            }

            if (str_contains($description, 'kota di') || str_contains($description, 'city in')) {
                return 'Kota ' . trim($area['name']);
            }

            if (str_contains($description, 'kabupaten di') || str_contains($description, 'regency in')) {
                return 'Kabupaten ' . trim($area['name']);
            }
        }

        return null;
    }

    public function internalState(Request $request): JsonResponse
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $this->calc->refreshFeasibilityAndConflicts($campaign);

        $latestPlan = $campaign->allocationPlans()
            ->with(['items.targetPosko', 'items.sourcePosko', 'items.catalogItem'])
            ->latest('id')
            ->first();

        return response()->json([
            'active_role' => $this->demoSession->activeRole($request),
            'campaign' => $campaign,
            'reconciliation' => $this->calc->buildReconciliation($campaign),
            'catalog' => $campaign->catalogItems()->orderBy('name')->get(),
            'poskos' => $campaign->poskos()->with('inventoryItems.catalogItem')->orderBy('id')->get(),
            'pending_donations' => $campaign->donationEntries()
                ->with(['posko', 'catalogItem'])
                ->where('type', 'GOODS')
                ->where('status', 'RECEIVED')
                ->where('physical_checked', false)
                ->latest('id')
                ->get(),
            'latest_plan' => $latestPlan,
            'audit_logs' => $campaign->auditLogs()->latest('id')->limit(40)->get(),
        ]);
    }

    public function parseIntake(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'raw_text' => 'required|string|max:3000',
        ]);

        $campaign = $this->demoSession->resolveCampaign($request);
        $parsed = $this->parser->parse($campaign, $validated['raw_text']);

        return response()->json($parsed);
    }

    public function commitIntake(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'request_id' => 'nullable|uuid',
            'posko_id' => 'nullable|integer',
            'new_posko_name' => 'nullable|string|max:120',
            'new_posko_address' => 'nullable|string|max:160',
            'new_posko_lat' => 'nullable|numeric|between:-90,90',
            'new_posko_lng' => 'nullable|numeric|between:-180,180',
            'headcount_kk' => 'nullable|integer|min:0|max:100000',
            'vulnerable_groups' => 'nullable|string|max:200',
            'donor_name' => 'nullable|string|max:120',
            'cash_in' => 'nullable|integer|min:0|max:10000000000',
            'physical_checked' => 'nullable|boolean',
            'source_text' => 'nullable|string|max:3000',
            'items' => 'nullable|array|max:50',
            'items.*.catalog_item_id' => 'required|integer',
            'items.*.operation' => 'required|string|in:ADD_DELTA,SET_TOTAL,SET_TARGET',
            'items.*.qty' => 'required|integer|min:0|max:1000000',
        ]);

        $campaign = $this->demoSession->resolveCampaign($request);
        $role = $this->demoSession->activeRole($request);
        $actor = $role === 'COORDINATOR' ? 'Koordinator Demo' : 'Relawan Demo';
        $requestId = $validated['request_id'] ?? null;
        $payloadHash = null;

        if ($requestId !== null) {
            $payload = Arr::sortRecursive(Arr::except($validated, ['request_id']));
            $payloadHash = hash('sha256', json_encode(
                $payload,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ));

            $existing = OfflineIntakeSubmission::find($requestId);
            if ($existing) {
                return $this->intakeRetryResponse($existing, $campaign, $payloadHash);
            }
        }

        $intakeOperation = function () use ($campaign, $validated, $role, $actor, $requestId, $payloadHash) {
            $posko = null;
            if (! empty($validated['posko_id'])) {
                $posko = Posko::where('campaign_id', $campaign->id)->findOrFail($validated['posko_id']);
            } elseif (! empty($validated['new_posko_name'])) {
                if (! isset($validated['new_posko_lat'], $validated['new_posko_lng'])) {
                    abort(422, 'Posko baru wajib memiliki titik koordinat (pilih preset wilayah atau klik di peta).');
                }
                $posko = Posko::firstOrCreate(
                    ['campaign_id' => $campaign->id, 'name' => trim($validated['new_posko_name'])],
                    [
                        'address_label' => $validated['new_posko_address'] ?? 'Area Simulasi',
                        'latitude' => (float) $validated['new_posko_lat'],
                        'longitude' => (float) $validated['new_posko_lng'],
                        'headcount_kk' => (int) ($validated['headcount_kk'] ?? 0),
                        'vulnerable_groups' => $validated['vulnerable_groups'] ?? null,
                    ]
                );
            }

            if ($posko) {
                $updates = [];
                if (isset($validated['headcount_kk'])) {
                    $updates['headcount_kk'] = (int) $validated['headcount_kk'];
                }
                if (array_key_exists('vulnerable_groups', $validated) && $validated['vulnerable_groups'] !== null && $validated['vulnerable_groups'] !== '') {
                    $updates['vulnerable_groups'] = $validated['vulnerable_groups'];
                }
                if ($updates) {
                    $posko->update($updates);
                }
            }

            $cashIn = (int) ($validated['cash_in'] ?? 0);
            if ($cashIn > 0) {
                DonationEntry::create([
                    'campaign_id' => $campaign->id,
                    'posko_id' => $posko?->id,
                    'donor_name' => $validated['donor_name'] ?? null,
                    'type' => 'CASH',
                    'qty_or_amount' => $cashIn,
                    'physical_checked' => true,
                    'status' => 'RECEIVED',
                    'source_text' => $validated['source_text'] ?? null,
                    'received_at' => now(),
                ]);
                $campaign->increment('cash_balance', $cashIn);
                $campaign->increment('cash_revision');

                AuditLog::create([
                    'campaign_id' => $campaign->id,
                    'actor_role' => $role,
                    'actor_id' => $actor,
                    'action_type' => 'CASH_DONATION_RECEIVED',
                    'entity_id' => (string) $campaign->id,
                    'summary' => 'Mencatat donasi kas masuk ' . LogisticsCalculator::formatRupiah($cashIn) . '.',
                    'created_at' => now(),
                ]);
            }

            $savedItems = 0;
            $physicalChecked = (bool) ($validated['physical_checked'] ?? true);

            foreach ($validated['items'] ?? [] as $row) {
                if (! $posko) {
                    abort(422, 'Pilih posko tujuan atau isi nama posko baru untuk menyimpan item barang.');
                }

                $cat = CatalogItem::where('campaign_id', $campaign->id)->findOrFail($row['catalog_item_id']);
                $inv = InventoryItem::firstOrCreate(
                    ['posko_id' => $posko->id, 'catalog_item_id' => $cat->id],
                    [
                        'target_qty' => 0,
                        'verified_qty' => 0,
                        'damaged_qty' => 0,
                        'expired_qty' => 0,
                        'reserved_qty' => 0,
                        'pending_verify_qty' => 0,
                        'est_unit_price' => $cat->default_est_price,
                        'item_revision' => 1,
                    ]
                );

                $qty = (int) $row['qty'];
                $op = $row['operation'];

                if ($op === 'ADD_DELTA') {
                    if ($physicalChecked) {
                        DonationEntry::create([
                            'campaign_id' => $campaign->id,
                            'posko_id' => $posko->id,
                            'donor_name' => $validated['donor_name'] ?? null,
                            'type' => 'GOODS',
                            'catalog_item_id' => $cat->id,
                            'qty_or_amount' => $qty,
                            'actual_received_qty' => $qty,
                            'damaged_on_arrival_qty' => 0,
                            'physical_checked' => true,
                            'status' => 'VERIFIED',
                            'source_text' => $validated['source_text'] ?? null,
                            'received_at' => now(),
                            'verified_at' => now(),
                        ]);
                        $inv->verified_qty += $qty;
                        $inv->last_verified_at = now();
                        $inv->last_verified_by = $actor;
                    } else {
                        DonationEntry::create([
                            'campaign_id' => $campaign->id,
                            'posko_id' => $posko->id,
                            'donor_name' => $validated['donor_name'] ?? null,
                            'type' => 'GOODS',
                            'catalog_item_id' => $cat->id,
                            'qty_or_amount' => $qty,
                            'physical_checked' => false,
                            'status' => 'RECEIVED',
                            'source_text' => $validated['source_text'] ?? null,
                            'received_at' => now(),
                        ]);
                        $inv->pending_verify_qty += $qty;
                    }
                    $inv->item_revision += 1;
                    $inv->save();
                    $summary = "ADD_DELTA +{$qty} {$cat->base_unit} {$cat->name} di {$posko->name} (" . ($physicalChecked ? 'cek fisik selesai' : 'masuk antrean cek fisik') . ').';
                } elseif ($op === 'SET_TOTAL') {
                    if ($qty < ($inv->damaged_qty + $inv->expired_qty)) {
                        abort(400, "Ditolak: SET_TOTAL ({$qty}) untuk {$cat->name} lebih kecil dari damaged + expired (" . ($inv->damaged_qty + $inv->expired_qty) . '). Sesuaikan di Screen 07 terlebih dahulu.');
                    }
                    $old = $inv->verified_qty;
                    $inv->verified_qty = $qty;
                    $inv->last_verified_at = now();
                    $inv->last_verified_by = $actor;
                    $inv->item_revision += 1;
                    $inv->save();
                    $summary = "SET_TOTAL {$cat->name} di {$posko->name}: {$old} -> {$qty} {$cat->base_unit}.";
                } else {
                    $old = $inv->target_qty;
                    $inv->target_qty = $qty;
                    $inv->item_revision += 1;
                    $inv->save();
                    $summary = "SET_TARGET {$cat->name} di {$posko->name}: {$old} -> {$qty} {$cat->base_unit}.";
                }

                AuditLog::create([
                    'campaign_id' => $campaign->id,
                    'actor_role' => $role,
                    'actor_id' => $actor,
                    'action_type' => 'INTAKE_' . $op,
                    'entity_id' => (string) $inv->id,
                    'summary' => $summary,
                    'created_at' => now(),
                ]);
                $savedItems++;
            }

            $changes = $this->calc->refreshFeasibilityAndConflicts($campaign);

            $result = ['posko_id' => $posko?->id, 'saved_items' => $savedItems, 'cash_in' => $cashIn, 'feasibility_changes' => $changes];
            if ($requestId !== null) {
                OfflineIntakeSubmission::create([
                    'request_id' => $requestId,
                    'campaign_id' => $campaign->id,
                    'payload_hash' => $payloadHash,
                    'response_json' => $result,
                ]);
            }

            return $result;
        };

        try {
            $result = DB::transaction($intakeOperation);
        } catch (QueryException $exception) {
            if ($requestId !== null) {
                $existing = OfflineIntakeSubmission::find($requestId);
                if ($existing) {
                    return $this->intakeRetryResponse($existing, $campaign, $payloadHash);
                }
            }

            throw $exception;
        }

        return response()->json($result, 201);
    }

    private function intakeRetryResponse(
        OfflineIntakeSubmission $submission,
        Campaign $campaign,
        string $payloadHash,
    ): JsonResponse {
        if ((int) $submission->campaign_id !== (int) $campaign->id) {
            abort(409, 'ID permintaan sudah digunakan.');
        }
        if (! hash_equals($submission->payload_hash, $payloadHash)) {
            abort(409, 'ID permintaan sudah digunakan dengan data berbeda.');
        }

        return response()->json($submission->response_json);
    }

    public function storeCatalog(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'category' => 'required|string|max:60',
            'base_unit' => 'required|string|max:30',
            'is_essential' => 'nullable|boolean',
            'default_est_price' => 'nullable|integer|min:0|max:100000000',
            'aliases' => 'nullable|string|max:250',
        ]);

        $campaign = $this->demoSession->resolveCampaign($request);
        $role = $this->demoSession->activeRole($request);

        $aliases = array_values(array_filter(array_map(
            fn ($a) => mb_strtolower(trim($a)),
            explode(',', (string) ($validated['aliases'] ?? $validated['name']))
        )));

        $cat = CatalogItem::firstOrCreate(
            ['campaign_id' => $campaign->id, 'name' => trim($validated['name'])],
            [
                'category' => trim($validated['category']),
                'base_unit' => mb_strtolower(trim($validated['base_unit'])),
                'is_essential' => $role === 'COORDINATOR' ? (bool) ($validated['is_essential'] ?? true) : true,
                'default_est_price' => $validated['default_est_price'] ?? null,
                'aliases_json' => $aliases,
            ]
        );

        AuditLog::create([
            'campaign_id' => $campaign->id,
            'actor_role' => $role,
            'actor_id' => $role === 'COORDINATOR' ? 'Koordinator Demo' : 'Relawan Demo',
            'action_type' => 'CATALOG_ITEM_CREATED',
            'entity_id' => (string) $cat->id,
            'summary' => "Menambahkan item katalog '{$cat->name}' ({$cat->base_unit}).",
            'created_at' => now(),
        ]);

        return response()->json(['item' => $cat], 201);
    }

    public function verifyIncoming(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'donation_entry_id' => 'required|integer',
            'actual_received_qty' => 'required|integer|min:0|max:1000000',
            'damaged_on_arrival_qty' => 'nullable|integer|min:0|max:1000000',
        ]);

        $campaign = $this->demoSession->resolveCampaign($request);
        $role = $this->demoSession->activeRole($request);
        $actor = $role === 'COORDINATOR' ? 'Koordinator Demo' : 'Relawan Demo';
        $damaged = (int) ($validated['damaged_on_arrival_qty'] ?? 0);
        $actual = (int) $validated['actual_received_qty'];

        if ($damaged > $actual) {
            return response()->json(['error' => 'Jumlah rusak saat terima tidak boleh melebihi jumlah fisik diterima.'], 400);
        }

        $res = DB::transaction(function () use ($campaign, $validated, $damaged, $actual, $role, $actor) {
            $entry = DonationEntry::where('campaign_id', $campaign->id)
                ->where('type', 'GOODS')
                ->findOrFail($validated['donation_entry_id']);

            $updated = DonationEntry::where('id', $entry->id)
                ->where('status', 'RECEIVED')
                ->where('physical_checked', false)
                ->update([
                    'actual_received_qty' => $actual,
                    'damaged_on_arrival_qty' => $damaged,
                    'physical_checked' => true,
                    'status' => 'VERIFIED',
                    'verified_at' => now(),
                ]);

            if ($updated === 0) {
                abort(409, 'Entri donasi sudah diverifikasi atau dibatalkan sebelumnya.');
            }

            $inv = InventoryItem::where('posko_id', $entry->posko_id)
                ->where('catalog_item_id', $entry->catalog_item_id)
                ->lockForUpdate()
                ->firstOrFail();

            $inv->pending_verify_qty = max(0, $inv->pending_verify_qty - (int) $entry->qty_or_amount);
            $inv->verified_qty += $actual;
            $inv->damaged_qty += $damaged;
            $inv->item_revision += 1;
            $inv->last_verified_at = now();
            $inv->last_verified_by = $actor;
            $inv->save();

            AuditLog::create([
                'campaign_id' => $campaign->id,
                'actor_role' => $role,
                'actor_id' => $actor,
                'action_type' => 'INCOMING_VERIFIED',
                'entity_id' => (string) $entry->id,
                'summary' => "Verifikasi barang masuk #{$entry->id}: diterima {$actual} (rusak {$damaged}).",
                'created_at' => now(),
            ]);

            $changes = $this->calc->refreshFeasibilityAndConflicts($campaign);
            return ['inventory' => $inv->fresh(), 'feasibility_changes' => $changes];
        });

        return response()->json($res);
    }

    public function cancelDonation(Request $request, int $id): JsonResponse
    {
        $campaign = $this->demoSession->resolveCampaign($request);

        DB::transaction(function () use ($campaign, $id) {
            $entry = DonationEntry::where('campaign_id', $campaign->id)->findOrFail($id);
            if (! in_array($entry->status, ['PLEDGED', 'RECEIVED'], true)) {
                abort(409, 'Hanya donasi PLEDGED atau RECEIVED (belum terverifikasi) yang dapat dibatalkan.');
            }

            if ($entry->status === 'RECEIVED') {
                if ($entry->type === 'GOODS' && ! $entry->physical_checked) {
                    $inv = InventoryItem::where('posko_id', $entry->posko_id)
                        ->where('catalog_item_id', $entry->catalog_item_id)
                        ->lockForUpdate()
                        ->first();
                    if ($inv) {
                        $inv->pending_verify_qty = max(0, $inv->pending_verify_qty - (int) $entry->qty_or_amount);
                        $inv->save();
                    }
                } elseif ($entry->type === 'CASH') {
                    if ($campaign->cash_balance - (int) $entry->qty_or_amount < $campaign->reserved_cash) {
                        abort(400, 'Tidak dapat membatalkan donasi kas karena dana sudah direservasi oleh alokasi aktif.');
                    }
                    $campaign->decrement('cash_balance', (int) $entry->qty_or_amount);
                    $campaign->increment('cash_revision');
                }
            }

            $entry->update(['status' => 'CANCELLED']);
            $this->calc->refreshFeasibilityAndConflicts($campaign);

            AuditLog::create([
                'campaign_id' => $campaign->id,
                'actor_role' => 'COORDINATOR',
                'actor_id' => 'Koordinator Demo',
                'action_type' => 'DONATION_CANCELLED',
                'entity_id' => (string) $entry->id,
                'summary' => "Membatalkan entri donasi #{$entry->id} ({$entry->type}).",
                'created_at' => now(),
            ]);
        });

        return response()->json(['status' => 'cancelled']);
    }

    public function updateInventory(Request $request, int $id): JsonResponse
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $role = $this->demoSession->activeRole($request);
        $actor = $role === 'COORDINATOR' ? 'Koordinator Demo' : 'Relawan Demo';

        $validated = $request->validate([
            'verified_qty' => 'nullable|integer|min:0|max:1000000',
            'damaged_qty' => 'nullable|integer|min:0|max:1000000',
            'expired_qty' => 'nullable|integer|min:0|max:1000000',
            'target_qty' => 'nullable|integer|min:0|max:1000000',
            'est_unit_price' => 'nullable|integer|min:0|max:100000000',
            'purge_damaged' => 'nullable|boolean',
            'note' => 'nullable|string|max:240',
        ]);

        if ((array_key_exists('target_qty', $validated) || array_key_exists('est_unit_price', $validated)) && $role !== 'COORDINATOR') {
            return response()->json(['error' => 'Hanya COORDINATOR yang dapat mengubah target_qty atau est_unit_price.'], 403);
        }

        $res = DB::transaction(function () use ($campaign, $id, $validated, $role, $actor) {
            $inv = InventoryItem::with(['posko', 'catalogItem'])
                ->whereHas('posko', fn ($q) => $q->where('campaign_id', $campaign->id))
                ->lockForUpdate()
                ->findOrFail($id);

            if (! empty($validated['purge_damaged'])) {
                $removed = $inv->damaged_qty + $inv->expired_qty;
                $inv->verified_qty = max(0, $inv->verified_qty - $removed);
                $inv->damaged_qty = 0;
                $inv->expired_qty = 0;
                $summary = "Memusnahkan/mengeluarkan {$removed} {$inv->catalogItem->base_unit} barang rusak/kedaluwarsa {$inv->catalogItem->name} di {$inv->posko->name}.";
            } else {
                $newVerified = array_key_exists('verified_qty', $validated) ? (int) $validated['verified_qty'] : $inv->verified_qty;
                $newDamaged = array_key_exists('damaged_qty', $validated) ? (int) $validated['damaged_qty'] : $inv->damaged_qty;
                $newExpired = array_key_exists('expired_qty', $validated) ? (int) $validated['expired_qty'] : $inv->expired_qty;

                if ($newDamaged + $newExpired > $newVerified) {
                    abort(400, "Ditolak (400): damaged_qty ({$newDamaged}) + expired_qty ({$newExpired}) tidak boleh melebihi verified_qty ({$newVerified}).");
                }

                $inv->verified_qty = $newVerified;
                $inv->damaged_qty = $newDamaged;
                $inv->expired_qty = $newExpired;
                if (array_key_exists('target_qty', $validated)) {
                    $inv->target_qty = (int) $validated['target_qty'];
                }
                if (array_key_exists('est_unit_price', $validated)) {
                    $inv->est_unit_price = $validated['est_unit_price'];
                }
                $note = ! empty($validated['note']) ? " ({$validated['note']})" : '';
                $summary = "Opname {$inv->catalogItem->name} di {$inv->posko->name}: verified={$inv->verified_qty}, damaged={$inv->damaged_qty}, expired={$inv->expired_qty}, target={$inv->target_qty}{$note}.";
            }

            $inv->item_revision += 1;
            $inv->last_verified_at = now();
            $inv->last_verified_by = $actor;
            $inv->save();

            AuditLog::create([
                'campaign_id' => $campaign->id,
                'actor_role' => $role,
                'actor_id' => $actor,
                'action_type' => 'INVENTORY_UPDATED',
                'entity_id' => (string) $inv->id,
                'summary' => $summary,
                'created_at' => now(),
            ]);

            $changes = $this->calc->refreshFeasibilityAndConflicts($campaign);
            $metrics = $this->calc->computeItemMetrics($inv, $campaign->critical_threshold, $campaign->surplus_threshold);

            return ['inventory' => $inv, 'metrics' => $metrics, 'feasibility_changes' => $changes];
        });

        return response()->json($res);
    }

    public function runAllocation(Request $request): JsonResponse
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $plan = $this->orchestrator->run($campaign, 'COORDINATOR', 'Koordinator Demo');

        return response()->json(['plan' => $plan], 201);
    }

    public function askAiAdvisor(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|min:3|max:1000',
            'posko_id' => 'nullable|integer',
        ]);

        $campaign = $this->demoSession->resolveCampaign($request);

        try {
            $result = $this->aiAdvisor->ask($campaign, $validated['question'], $validated['posko_id'] ?? null);
            return response()->json($result);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }

    public function decideAllocation(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|string|in:APPROVE,REJECT,CANCEL,RECALCULATE_STALE',
            'approved_qty' => 'nullable|integer|min:1|max:1000000',
            'approved_unit_price' => 'nullable|integer|min:1|max:100000000',
            'override_source_target' => 'nullable|boolean',
            'decision_note' => 'nullable|string|max:300',
        ]);

        $campaign = $this->demoSession->resolveCampaign($request);

        $item = DB::transaction(function () use ($campaign, $id, $validated) {
            $alloc = AllocationItem::with(['plan', 'targetPosko', 'sourcePosko', 'catalogItem'])
                ->whereHas('plan', fn ($q) => $q->where('campaign_id', $campaign->id))
                ->lockForUpdate()
                ->findOrFail($id);

            if (! $alloc->isActionable()) {
                abort(400, 'Item INFO_ONLY tidak memerlukan keputusan approval.');
            }

            $this->calc->refreshFeasibilityAndConflicts($campaign);
            $alloc->refresh();
            $action = $validated['action'];

            if ($action === 'RECALCULATE_STALE') {
                if ($alloc->decision !== 'STALE') {
                    abort(409, 'Hanya item berstatus STALE yang dapat dihitung ulang.');
                }
                $targetInv = InventoryItem::where('posko_id', $alloc->target_posko_id)
                    ->where('catalog_item_id', $alloc->catalog_item_id)
                    ->first();
                $targetGap = $targetInv ? $this->calc->computeItemMetrics($targetInv, $campaign->critical_threshold, $campaign->surplus_threshold)['gap'] : 0;

                if ($alloc->allocation_type === 'REDISTRIBUTION') {
                    $srcInv = InventoryItem::where('posko_id', $alloc->source_posko_id)
                        ->where('catalog_item_id', $alloc->catalog_item_id)
                        ->first();
                    $maxTrans = $srcInv ? $this->calc->computeItemMetrics($srcInv, $campaign->critical_threshold, $campaign->surplus_threshold)['max_transferable'] : 0;
                    $newQty = min($targetGap, $maxTrans);
                    if ($newQty <= 0) {
                        $alloc->update(['decision' => 'CANCELLED', 'decision_note' => 'Gap terpenuhi atau surplus sumber habis saat hitung ulang.']);
                    } else {
                        $alloc->update(['suggested_qty' => $newQty, 'decision' => 'PENDING', 'decision_note' => "Dihitung ulang ke {$newQty} {$alloc->catalogItem->base_unit}."]);
                    }
                } else {
                    $price = (int) ($alloc->est_unit_price_snapshot ?? $alloc->catalogItem->default_est_price ?? 0);
                    $avail = max(0, $campaign->cash_balance - $campaign->reserved_cash);
                    $affordable = $price > 0 ? intdiv($avail, $price) : 0;
                    $newQty = min($targetGap, $affordable);
                    if ($newQty <= 0) {
                        $alloc->update(['decision' => 'CANCELLED', 'decision_note' => 'Gap terpenuhi atau saldo tidak cukup untuk 1 unit saat hitung ulang.']);
                    } else {
                        $alloc->update([
                            'suggested_qty' => $newQty,
                            'suggested_cost' => $newQty * $price,
                            'is_partial' => $newQty < $targetGap,
                            'decision' => 'PENDING',
                            'decision_note' => "Dihitung ulang ke {$newQty} {$alloc->catalogItem->base_unit}.",
                        ]);
                    }
                }

                AuditLog::create([
                    'campaign_id' => $campaign->id,
                    'actor_role' => 'COORDINATOR',
                    'actor_id' => 'Koordinator Demo',
                    'action_type' => 'ALLOCATION_STALE_RECALCULATED',
                    'entity_id' => (string) $alloc->id,
                    'summary' => "Menghitung ulang item STALE #{$alloc->id} ({$alloc->catalogItem->name}) -> {$alloc->decision}.",
                    'created_at' => now(),
                ]);
                $this->calc->recalculatePlanStatus($alloc->plan);
                return $alloc->fresh();
            }

            if ($action === 'REJECT') {
                if (! in_array($alloc->decision, ['PENDING', 'STALE'], true)) {
                    abort(409, 'Hanya item PENDING/STALE yang dapat ditolak.');
                }
                $alloc->update(['decision' => 'REJECTED', 'decision_note' => $validated['decision_note'] ?? 'Ditolak oleh koordinator.']);
                AuditLog::create([
                    'campaign_id' => $campaign->id,
                    'actor_role' => 'COORDINATOR',
                    'actor_id' => 'Koordinator Demo',
                    'action_type' => 'ALLOCATION_REJECTED',
                    'entity_id' => (string) $alloc->id,
                    'summary' => "Menolak alokasi #{$alloc->id} ({$alloc->catalogItem->name}).",
                    'created_at' => now(),
                ]);
                $this->calc->recalculatePlanStatus($alloc->plan);
                return $alloc->fresh();
            }

            if ($action === 'CANCEL') {
                if (! in_array($alloc->decision, ['APPROVED', 'CONFLICT'], true)) {
                    abort(409, 'Hanya item APPROVED/CONFLICT yang dapat dibatalkan reservasinya.');
                }
                if ($alloc->allocation_type === 'REDISTRIBUTION') {
                    $srcInv = InventoryItem::where('posko_id', $alloc->source_posko_id)
                        ->where('catalog_item_id', $alloc->catalog_item_id)
                        ->lockForUpdate()
                        ->first();
                    if ($srcInv) {
                        $srcInv->reserved_qty = max(0, $srcInv->reserved_qty - (int) $alloc->approved_qty);
                        $srcInv->item_revision += 1;
                        $srcInv->save();
                    }
                } else {
                    $campaign->reserved_cash = max(0, $campaign->reserved_cash - (int) $alloc->reserved_cost);
                    $campaign->cash_revision += 1;
                    $campaign->save();
                }

                $alloc->update(['decision' => 'CANCELLED', 'decision_note' => $validated['decision_note'] ?? 'Reservasi dibatalkan oleh koordinator.']);
                AuditLog::create([
                    'campaign_id' => $campaign->id,
                    'actor_role' => 'COORDINATOR',
                    'actor_id' => 'Koordinator Demo',
                    'action_type' => 'ALLOCATION_CANCELLED',
                    'entity_id' => (string) $alloc->id,
                    'summary' => "Membatalkan reservasi alokasi #{$alloc->id} ({$alloc->catalogItem->name}).",
                    'created_at' => now(),
                ]);
                $this->calc->refreshFeasibilityAndConflicts($campaign);
                return $alloc->fresh();
            }

            // APPROVE (from PENDING, or revision from CONFLICT / APPROVED)
            if (! in_array($alloc->decision, ['PENDING', 'CONFLICT'], true)) {
                abort(409, "Item dengan status {$alloc->decision} tidak dapat di-Approve.");
            }

            $oldReservedQty = $alloc->decision === 'CONFLICT' && $alloc->allocation_type === 'REDISTRIBUTION' ? (int) $alloc->approved_qty : 0;
            $oldReservedCost = $alloc->decision === 'CONFLICT' && $alloc->allocation_type === 'CASH_PURCHASE' ? (int) $alloc->reserved_cost : 0;
            $newQty = (int) ($validated['approved_qty'] ?? $alloc->suggested_qty);
            $isModified = $newQty !== $alloc->suggested_qty;

            if ($alloc->allocation_type === 'REDISTRIBUTION') {
                $srcInv = InventoryItem::where('posko_id', $alloc->source_posko_id)
                    ->where('catalog_item_id', $alloc->catalog_item_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $stokLayak = max(0, $srcInv->verified_qty - $srcInv->damaged_qty - $srcInv->expired_qty);
                $otherReserved = max(0, $srcInv->reserved_qty - $oldReservedQty);
                $maxPhysical = max(0, $stokLayak - $otherReserved);
                $maxWithoutTargetDip = max(0, $maxPhysical - $srcInv->target_qty);

                if ($newQty > $maxPhysical) {
                    abort(400, "Jumlah {$newQty} melebihi stok layak sumber tersedia ({$maxPhysical} {$alloc->catalogItem->base_unit}).");
                }
                if ($newQty > $maxWithoutTargetDip) {
                    if (empty($validated['override_source_target']) || empty($validated['decision_note'])) {
                        abort(422, 'Jumlah mengambil stok di bawah target sumber. Centang konfirmasi override dan isi alasan.');
                    }
                }

                $srcInv->reserved_qty = $otherReserved + $newQty;
                $srcInv->item_revision += 1;
                $srcInv->save();

                $alloc->update([
                    'approved_qty' => $newQty,
                    'is_modified' => $isModified || $alloc->is_modified,
                    'decision' => 'APPROVED',
                    'decision_note' => $validated['decision_note'] ?? $alloc->decision_note,
                ]);
            } else {
                $unitPrice = (int) ($validated['approved_unit_price'] ?? $alloc->est_unit_price_snapshot ?? $alloc->catalogItem->default_est_price ?? 0);
                if ($unitPrice <= 0) {
                    abort(422, 'Harga satuan estimasi wajib diisi dan > 0.');
                }
                $newCost = $newQty * $unitPrice;
                $otherReservedCash = max(0, $campaign->reserved_cash - $oldReservedCost);
                $availForItem = $campaign->cash_balance - $otherReservedCash;
                if ($newCost > $availForItem) {
                    abort(400, 'Biaya ' . LogisticsCalculator::formatRupiah($newCost) . ' melebihi saldo tersedia (' . LogisticsCalculator::formatRupiah($availForItem) . ').');
                }
                if ($unitPrice !== (int) $alloc->est_unit_price_snapshot) {
                    $isModified = true;
                }

                $campaign->reserved_cash = $otherReservedCash + $newCost;
                $campaign->cash_revision += 1;
                $campaign->save();

                $alloc->update([
                    'approved_qty' => $newQty,
                    'approved_unit_price' => $unitPrice,
                    'reserved_cost' => $newCost,
                    'is_modified' => $isModified || $alloc->is_modified,
                    'decision' => 'APPROVED',
                    'decision_note' => $validated['decision_note'] ?? $alloc->decision_note,
                ]);
            }

            AuditLog::create([
                'campaign_id' => $campaign->id,
                'actor_role' => 'COORDINATOR',
                'actor_id' => 'Koordinator Demo',
                'action_type' => $isModified ? 'ALLOCATION_MODIFIED_APPROVED' : 'ALLOCATION_APPROVED',
                'entity_id' => (string) $alloc->id,
                'summary' => "Menyetujui alokasi #{$alloc->id}: {$newQty} {$alloc->catalogItem->base_unit} {$alloc->catalogItem->name} -> {$alloc->targetPosko->name}" . ($alloc->allocation_type === 'CASH_PURCHASE' ? ' (reserved ' . LogisticsCalculator::formatRupiah((int) $alloc->reserved_cost) . ')' : '') . '.',
                'created_at' => now(),
            ]);

            $this->calc->refreshFeasibilityAndConflicts($campaign);
            return $alloc->fresh();
        });

        return response()->json(['item' => $item, 'reconciliation' => $this->calc->buildReconciliation($campaign)]);
    }

    public function executeAllocation(Request $request, int $id): JsonResponse
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $role = $this->demoSession->activeRole($request);
        $actor = $role === 'COORDINATOR' ? 'Koordinator Demo' : 'Relawan Demo';

        $validated = $request->validate([
            'executed_qty' => 'required|integer|min:1|max:1000000',
            'actual_cost' => 'nullable|integer|min:0|max:10000000000',
            'decision_note' => 'nullable|string|max:300',
        ]);

        $item = DB::transaction(function () use ($campaign, $id, $validated, $role, $actor) {
            $alloc = AllocationItem::with(['plan', 'targetPosko', 'sourcePosko', 'catalogItem'])
                ->whereHas('plan', fn ($q) => $q->where('campaign_id', $campaign->id))
                ->lockForUpdate()
                ->findOrFail($id);

            if ($alloc->allocation_type === 'CASH_PURCHASE' && $role !== 'COORDINATOR') {
                abort(403, 'Hanya COORDINATOR yang dapat mengonfirmasi eksekusi belanja tunai.');
            }

            if ($alloc->decision === 'CONFLICT') {
                abort(409, 'Eksekusi dikunci karena status CONFLICT. Revisi jumlah atau batalkan alokasi terlebih dahulu.');
            }
            if ($alloc->decision !== 'APPROVED') {
                abort(409, "Item tidak dapat dieksekusi dari status {$alloc->decision} (double-click ditahan).");
            }

            $executedQty = (int) $validated['executed_qty'];
            if ($executedQty > (int) $alloc->approved_qty) {
                abort(400, "executed_qty ({$executedQty}) tidak boleh melebihi approved_qty ({$alloc->approved_qty}).");
            }

            $targetInv = InventoryItem::firstOrCreate(
                ['posko_id' => $alloc->target_posko_id, 'catalog_item_id' => $alloc->catalog_item_id],
                ['target_qty' => 0, 'verified_qty' => 0, 'damaged_qty' => 0, 'expired_qty' => 0, 'reserved_qty' => 0, 'pending_verify_qty' => 0, 'est_unit_price' => $alloc->catalogItem->default_est_price, 'item_revision' => 1]
            );

            $claimed = AllocationItem::where('id', $alloc->id)
                ->where('decision', 'APPROVED')
                ->update(['decision' => 'EXECUTED']);
            if ($claimed === 0) {
                abort(409, 'Item sudah dieksekusi sebelumnya.');
            }

            $alloc->handover_token = (string) Str::uuid();
            $alloc->executed_at = now();

            if ($alloc->allocation_type === 'REDISTRIBUTION') {
                $srcInv = InventoryItem::where('posko_id', $alloc->source_posko_id)
                    ->where('catalog_item_id', $alloc->catalog_item_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $srcLayak = max(0, $srcInv->verified_qty - $srcInv->damaged_qty - $srcInv->expired_qty);
                if ($executedQty > $srcLayak) {
                    abort(409, "Stok layak posko sumber ({$srcLayak}) tidak cukup untuk mengirim {$executedQty}.");
                }

                $srcInv->reserved_qty = max(0, $srcInv->reserved_qty - (int) $alloc->approved_qty);
                $srcInv->verified_qty = max(0, $srcInv->verified_qty - $executedQty);
                $srcInv->item_revision += 1;
                $srcInv->save();

                $targetInv->verified_qty += $executedQty;
                $targetInv->item_revision += 1;
                $targetInv->last_verified_at = now();
                $targetInv->last_verified_by = $actor;
                $targetInv->save();

                $alloc->executed_qty = $executedQty;
                $alloc->actual_cost = 0;
                $alloc->decision = 'EXECUTED';
                $alloc->decision_note = $validated['decision_note'] ?? $alloc->decision_note;
                $alloc->save();

                $shortfall = (int) $alloc->approved_qty - $executedQty;
                $shortNote = $shortfall > 0 ? " (selisih kurang {$shortfall} kembali terbuka di gap)" : '';
                $summary = "Eksekusi redistribusi #{$alloc->id}: {$executedQty} {$alloc->catalogItem->base_unit} {$alloc->catalogItem->name} ({$alloc->sourcePosko->name} -> {$alloc->targetPosko->name}){$shortNote}.";
            } else {
                $actualCost = array_key_exists('actual_cost', $validated) && $validated['actual_cost'] !== null
                    ? (int) $validated['actual_cost']
                    : (int) $alloc->reserved_cost;

                $otherReservedCash = max(0, $campaign->reserved_cash - (int) $alloc->reserved_cost);
                $maxActualCost = $campaign->cash_balance - $otherReservedCash;
                if ($actualCost > $maxActualCost) {
                    abort(400, 'Biaya aktual (' . LogisticsCalculator::formatRupiah($actualCost) . ') melebihi batas kas aman (' . LogisticsCalculator::formatRupiah($maxActualCost) . ') karena akan memotong reservasi item APPROVED lain atau membuat saldo negatif.');
                }

                $campaign->reserved_cash = $otherReservedCash;
                $campaign->cash_balance = $campaign->cash_balance - $actualCost;
                $campaign->cash_revision += 1;
                $campaign->save();

                $targetInv->verified_qty += $executedQty;
                $targetInv->item_revision += 1;
                $targetInv->last_verified_at = now();
                $targetInv->last_verified_by = $actor;
                $targetInv->save();

                $alloc->executed_qty = $executedQty;
                $alloc->actual_cost = $actualCost;
                $alloc->decision = 'EXECUTED';
                $alloc->decision_note = $validated['decision_note'] ?? $alloc->decision_note;
                $alloc->save();

                $summary = "Eksekusi belanja #{$alloc->id}: {$executedQty} {$alloc->catalogItem->base_unit} {$alloc->catalogItem->name} dengan biaya aktual " . LogisticsCalculator::formatRupiah($actualCost) . " (reservasi " . LogisticsCalculator::formatRupiah((int) $alloc->reserved_cost) . ' dilepas).';
            }

            AuditLog::create([
                'campaign_id' => $campaign->id,
                'actor_role' => $role,
                'actor_id' => $actor,
                'action_type' => 'ALLOCATION_EXECUTED',
                'entity_id' => (string) $alloc->id,
                'summary' => $summary,
                'created_at' => now(),
            ]);

            $this->calc->refreshFeasibilityAndConflicts($campaign);
            return $alloc->fresh();
        });

        return response()->json(['item' => $item, 'reconciliation' => $this->calc->buildReconciliation($campaign)]);
    }

    public function createReportDraft(Request $request): JsonResponse
    {
        $campaign = $this->demoSession->resolveCampaign($request);
        $report = $this->reporter->createDraft($campaign, 'COORDINATOR', 'Koordinator Demo');

        return response()->json([
            'report' => $report,
            'prerequisites' => $this->reporter->prerequisites($campaign),
        ], 201);
    }

    public function publishReport(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'approver_name' => 'nullable|string|max:120',
            'ack_pending' => 'nullable|boolean',
        ]);

        $campaign = $this->demoSession->resolveCampaign($request);
        $report = TransparencyReport::where('campaign_id', $campaign->id)->findOrFail($id);
        $published = $this->reporter->publish(
            $report,
            trim($validated['approver_name'] ?? 'Koordinator Demo'),
            (bool) ($validated['ack_pending'] ?? false)
        );

        return response()->json(['report' => $published]);
    }

    private function activeDonorRedirectKeys(Campaign $campaign): array
    {
        $latestPlan = $campaign->allocationPlans()->latest('id')->first();
        if (! $latestPlan) {
            return [];
        }
        $keys = [];
        foreach ($latestPlan->items()->where('allocation_type', 'DONOR_REDIRECT')->get() as $it) {
            $keys[$it->target_posko_id . ':' . $it->catalog_item_id] = true;
        }
        return $keys;
    }
}
