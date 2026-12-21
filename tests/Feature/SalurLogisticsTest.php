<?php

namespace Tests\Feature;

use App\Models\AllocationItem;
use App\Models\Campaign;
use App\Models\CatalogItem;
use App\Models\DonationEntry;
use App\Models\InventoryItem;
use App\Models\Posko;
use App\Models\User;
use App\Services\AllocationOrchestratorService;
use App\Services\DemoSessionService;
use App\Services\LogisticsCalculator;
use App\Services\TransparencyReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SalurLogisticsTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemo(): Campaign
    {
        return app(DemoSessionService::class)->seedCampaignForSession('11111111-1111-4111-8111-111111111111');
    }

    private function bootstrapSession(string $role = 'COORDINATOR'): Campaign
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user);
        $this->withSession(['demo_role' => $role]);
        $this->getJson('/api/demo/bootstrap')->assertOk();
        $sessionId = session('demo_session_id');
        return Campaign::where('demo_session_id', $sessionId)->firstOrFail();
    }

    /** @test Scenario 1: Defisit 40% boundary */
    public function test_01_deficit_exact_40_percent_boundary(): void
    {
        $calc = app(LogisticsCalculator::class);
        $inv = new InventoryItem(['target_qty' => 25, 'verified_qty' => 10, 'damaged_qty' => 0, 'expired_qty' => 0, 'reserved_qty' => 0]);
        $m = $calc->computeItemMetrics($inv, 0.40, 1.20);

        $this->assertSame(10, $m['stok_tersedia']);
        $this->assertSame(15, $m['gap']);
        $this->assertSame(40, $m['persen_ui']);
        $this->assertSame(LogisticsCalculator::STATUS_DEFICIT, $m['status']);
    }

    /** @test Scenario 2: Defisit Kritis 36% */
    public function test_02_critical_deficit_36_percent(): void
    {
        $calc = app(LogisticsCalculator::class);
        $inv = new InventoryItem(['target_qty' => 25, 'verified_qty' => 9, 'damaged_qty' => 0, 'expired_qty' => 0, 'reserved_qty' => 0]);
        $m = $calc->computeItemMetrics($inv, 0.40, 1.20);

        $this->assertSame(9, $m['stok_tersedia']);
        $this->assertSame(16, $m['gap']);
        $this->assertSame(LogisticsCalculator::STATUS_CRITICAL, $m['status']);
    }

    /** @test Scenario 3: Rusak/kedaluwarsa subtraction + HTTP 400 invariant */
    public function test_03_damaged_expired_and_invariant_400(): void
    {
        $campaign = $this->bootstrapSession('VOLUNTEER');
        $inv = InventoryItem::whereHas('posko', fn ($q) => $q->where('campaign_id', $campaign->id))->firstOrFail();

        $this->patchJson("/api/inventory/{$inv->id}", [
            'verified_qty' => 10,
            'damaged_qty' => 6,
            'expired_qty' => 5,
        ])->assertStatus(400);

        $res = $this->patchJson("/api/inventory/{$inv->id}", [
            'verified_qty' => 10,
            'damaged_qty' => 3,
            'expired_qty' => 2,
        ])->assertOk();

        $this->assertSame(5, $res->json('metrics.stok_layak'));
    }

    /** @test Scenario 4: Surplus 120% max transferable */
    public function test_04_surplus_max_transferable(): void
    {
        $calc = app(LogisticsCalculator::class);
        $inv = new InventoryItem(['target_qty' => 15, 'verified_qty' => 35, 'damaged_qty' => 0, 'expired_qty' => 0, 'reserved_qty' => 0]);
        $m = $calc->computeItemMetrics($inv, 0.40, 1.20);

        $this->assertSame(LogisticsCalculator::STATUS_SURPLUS, $m['status']);
        $this->assertSame(20, $m['max_transferable']);
    }

    /** @test Scenario 5: Target 0 -> Belum Ditentukan */
    public function test_05_zero_target_is_undefined(): void
    {
        $calc = app(LogisticsCalculator::class);
        $inv = new InventoryItem(['target_qty' => 0, 'verified_qty' => 12, 'damaged_qty' => 0, 'expired_qty' => 0, 'reserved_qty' => 0]);
        $m = $calc->computeItemMetrics($inv, 0.40, 1.20);

        $this->assertSame(LogisticsCalculator::STATUS_UNDEFINED, $m['status']);
        $this->assertNull($m['rasio_pemenuhan']);
        $this->assertSame(0, $m['gap']);
    }

    /** @test Scenario 6: PLEDGED commitment has zero inventory/cash effect */
    public function test_06_pledged_donation_has_no_effect_on_stock_or_cash(): void
    {
        $campaign = $this->seedDemo();
        $posko = $campaign->poskos()->firstOrFail();
        $cat = $campaign->catalogItems()->firstOrFail();

        DonationEntry::create([
            'campaign_id' => $campaign->id,
            'posko_id' => $posko->id,
            'type' => 'CASH',
            'qty_or_amount' => 999_000,
            'physical_checked' => false,
            'status' => 'PLEDGED',
        ]);

        DonationEntry::create([
            'campaign_id' => $campaign->id,
            'posko_id' => $posko->id,
            'catalog_item_id' => $cat->id,
            'type' => 'GOODS',
            'qty_or_amount' => 50,
            'physical_checked' => false,
            'status' => 'PLEDGED',
        ]);

        $recon = app(LogisticsCalculator::class)->buildReconciliation($campaign);
        $this->assertSame(2_000_000, $recon['total_cash_received']);
        $this->assertSame(2_000_000, $recon['cash_balance']);
    }

    /** @test Scenario 7 & 8: Multi-surplus Haversine tie-breaker, null coord fallback, and split */
    public function test_07_and_08_multi_surplus_tiebreaker_null_coords_and_split(): void
    {
        $campaign = $this->seedDemo();
        $cat = CatalogItem::where('campaign_id', $campaign->id)->where('name', 'Selimut')->firstOrFail();
        $targetPosko = Posko::create(['campaign_id' => $campaign->id, 'name' => 'Posko Uji', 'latitude' => -7.0000, 'longitude' => 106.0000, 'headcount_kk' => 100]);
        InventoryItem::create(['posko_id' => $targetPosko->id, 'catalog_item_id' => $cat->id, 'target_qty' => 30, 'verified_qty' => 0]);

        // Add distant null-coord surplus with same transferable qty
        $nullPosko = Posko::create(['campaign_id' => $campaign->id, 'name' => 'Posko Tanpa Koordinat', 'latitude' => null, 'longitude' => null, 'headcount_kk' => 5]);
        InventoryItem::create(['posko_id' => $nullPosko->id, 'catalog_item_id' => $cat->id, 'target_qty' => 10, 'verified_qty' => 30]);

        $calc = app(LogisticsCalculator::class);
        $this->assertSame(INF, $calc->haversineKm(null, null, -7.0, 106.0));

        $plan = app(AllocationOrchestratorService::class)->run($campaign);
        $splits = $plan->items->where('allocation_type', 'REDISTRIBUTION')
            ->where('target_posko_id', $targetPosko->id)
            ->where('catalog_item_id', $cat->id);

        $this->assertGreaterThanOrEqual(1, $splits->count());
        $this->assertLessThanOrEqual(30, $splits->sum('suggested_qty'));
    }

    /** @test Scenario 9 & 10: Seed first-run exact math (partial purchase + DONOR_REDIRECT + UNFUNDED) */
    public function test_09_and_10_seed_first_run_exact_math_and_unfunded(): void
    {
        $campaign = $this->seedDemo();
        $plan = app(AllocationOrchestratorService::class)->run($campaign);

        $redist = $plan->items->where('allocation_type', 'REDISTRIBUTION')->first();
        $this->assertNotNull($redist);
        $this->assertSame(20, $redist->suggested_qty);
        $this->assertSame(0, (int) $redist->suggested_cost);

        $purchases = $plan->items->where('allocation_type', 'CASH_PURCHASE')->values();
        $this->assertSame(1_990_000, (int) $plan->total_suggested_cost);
        $this->assertSame(3, $purchases->count());

        $popok = $purchases->first(fn ($i) => $i->catalogItem->name === 'Popok Bayi M');
        $obat = $purchases->first(fn ($i) => $i->catalogItem->name === 'Obat Dasar');
        $pembalut = $purchases->first(fn ($i) => $i->catalogItem->name === 'Pembalut');

        $this->assertSame(30, $popok->suggested_qty);
        $this->assertSame(4, $obat->suggested_qty);
        $this->assertTrue((bool) $obat->is_partial);
        $this->assertSame(2, $pembalut->suggested_qty);
        $this->assertTrue((bool) $pembalut->is_partial);

        $redirects = $plan->items->where('allocation_type', 'DONOR_REDIRECT');
        $this->assertSame(9, $redirects->first(fn ($i) => $i->catalogItem->name === 'Obat Dasar')->suggested_qty);
        $this->assertSame(3, $redirects->first(fn ($i) => $i->catalogItem->name === 'Pembalut')->suggested_qty);

        // Verify null price produces UNFUNDED + DONOR_REDIRECT
        $newCat = CatalogItem::create(['campaign_id' => $campaign->id, 'name' => 'Tenda', 'category' => 'Hunian', 'base_unit' => 'unit', 'is_essential' => true, 'default_est_price' => null]);
        $sukamaju = Posko::where('campaign_id', $campaign->id)->where('name', 'Posko Sukamaju')->firstOrFail();
        InventoryItem::create(['posko_id' => $sukamaju->id, 'catalog_item_id' => $newCat->id, 'target_qty' => 2, 'verified_qty' => 0, 'est_unit_price' => null]);

        $plan2 = app(AllocationOrchestratorService::class)->run($campaign);
        $this->assertNotNull($plan2->items->where('allocation_type', 'UNFUNDED')->first(fn ($i) => $i->catalog_item_id === $newCat->id));
        $this->assertNotNull($plan2->items->where('allocation_type', 'DONOR_REDIRECT')->first(fn ($i) => $i->catalog_item_id === $newCat->id));
    }

    /** @test Scenario 11 & 12: APPROVED -> EXECUTED redistribution + CONFLICT guard on damaged source */
    public function test_11_and_12_execute_redistribution_and_conflict_guard(): void
    {
        $campaign = $this->bootstrapSession('COORDINATOR');
        $plan = app(AllocationOrchestratorService::class)->run($campaign);
        $redist = $plan->items->where('allocation_type', 'REDISTRIBUTION')->firstOrFail();

        $this->postJson("/api/allocations/items/{$redist->id}/decision", ['action' => 'APPROVE'])->assertOk();
        $redist->refresh();
        $this->assertSame('APPROVED', $redist->decision);

        // Damage source stock so reserved > layak -> triggers CONFLICT
        $srcInv = InventoryItem::where('posko_id', $redist->source_posko_id)->where('catalog_item_id', $redist->catalog_item_id)->firstOrFail();
        $this->patchJson("/api/inventory/{$srcInv->id}", [
            'verified_qty' => $srcInv->verified_qty,
            'damaged_qty' => 20,
            'expired_qty' => 0,
        ])->assertOk();

        $redist->refresh();
        $this->assertSame('CONFLICT', $redist->decision);

        // Cannot execute while CONFLICT
        $this->postJson("/api/allocations/items/{$redist->id}/execute", ['executed_qty' => 20])->assertStatus(409);

        // Restore source & resolve conflict back to APPROVED, then execute
        $this->patchJson("/api/inventory/{$srcInv->id}", [
            'verified_qty' => $srcInv->verified_qty,
            'damaged_qty' => 0,
            'expired_qty' => 0,
        ])->assertOk();
        $redist->refresh();
        $this->assertSame('APPROVED', $redist->decision);

        $this->postJson("/api/allocations/items/{$redist->id}/execute", ['executed_qty' => 20])->assertOk();
        $redist->refresh();
        $this->assertSame('EXECUTED', $redist->decision);

        $targetInv = InventoryItem::where('posko_id', $redist->target_posko_id)->where('catalog_item_id', $redist->catalog_item_id)->firstOrFail();
        $this->assertSame(25, $targetInv->verified_qty);
        $this->assertSame(0, $targetInv->pending_verify_qty);

        // Double-click idempotency returns 409
        $this->postJson("/api/allocations/items/{$redist->id}/execute", ['executed_qty' => 20])->assertStatus(409);
    }

    public function test_offline_intake_retry_is_idempotent_and_rejects_reused_request_ids(): void
    {
        $campaign = $this->bootstrapSession('VOLUNTEER');
        $posko = $campaign->poskos()->firstOrFail();
        $catalogItem = $campaign->catalogItems()->firstOrFail();
        $inventory = InventoryItem::where('posko_id', $posko->id)
            ->where('catalog_item_id', $catalogItem->id)
            ->firstOrFail();
        $initialVerifiedQty = $inventory->verified_qty;
        $initialCashBalance = $campaign->cash_balance;
        $initialDonations = DonationEntry::where('campaign_id', $campaign->id)->count();
        $requestId = (string) Str::uuid();
        $payload = [
            'request_id' => $requestId,
            'posko_id' => $posko->id,
            'cash_in' => 10_000,
            'physical_checked' => true,
            'items' => [[
                'catalog_item_id' => $catalogItem->id,
                'operation' => 'ADD_DELTA',
                'qty' => 7,
            ]],
        ];

        $firstResponse = $this->postJson('/api/intake/commit', $payload)->assertCreated();
        $this->postJson('/api/intake/commit', $payload)
            ->assertOk()
            ->assertExactJson($firstResponse->json());

        $this->assertSame($initialVerifiedQty + 7, $inventory->refresh()->verified_qty);
        $this->assertSame($initialCashBalance + 10_000, $campaign->fresh()->cash_balance);
        $this->assertSame($initialDonations + 2, DonationEntry::where('campaign_id', $campaign->id)->count());

        $payload['items'][0]['qty'] = 8;
        $this->postJson('/api/intake/commit', $payload)->assertConflict();
        $this->assertSame($initialVerifiedQty + 7, $inventory->refresh()->verified_qty);
    }

    public function test_executed_allocation_has_public_privacy_safe_handover_receipt(): void
    {
        $campaign = $this->bootstrapSession('COORDINATOR');
        $plan = app(AllocationOrchestratorService::class)->run($campaign);
        $allocation = $plan->items->where('allocation_type', 'REDISTRIBUTION')->firstOrFail();

        $this->postJson("/api/allocations/items/{$allocation->id}/decision", ['action' => 'APPROVE'])->assertOk();
        $execution = $this->postJson("/api/allocations/items/{$allocation->id}/execute", [
            'executed_qty' => 5,
        ])->assertOk();

        $token = $execution->json('item.handover_token');
        $this->assertTrue(Str::isUuid($token));
        $this->assertNotNull($execution->json('item.executed_at'));

        $allocation->targetPosko->update(['vulnerable_groups' => 'RAHASIA KELOMPOK RENTAN']);
        $receiptUrl = route('handover.receipt', $token);

        $this->get('/approval')->assertOk()->assertSee($receiptUrl);

        Auth::logout();
        $this->withSession([]);
        $this->get($receiptUrl)
            ->assertOk()
            ->assertSee($allocation->catalogItem->name)
            ->assertSee($allocation->targetPosko->name)
            ->assertDontSee('RAHASIA KELOMPOK RENTAN');
        $this->get('/bukti-serah-terima/' . Str::uuid())->assertNotFound();
    }

    /** @test Scenario 13: Partial execution + actual_cost > maxActualCost returns 400 */
    public function test_13_partial_execution_and_actual_cost_guard(): void
    {
        $campaign = $this->bootstrapSession('COORDINATOR');
        $plan = app(AllocationOrchestratorService::class)->run($campaign);
        $popok = $plan->items->where('allocation_type', 'CASH_PURCHASE')->first(fn ($i) => $i->catalogItem->name === 'Popok Bayi M');
        $obat = $plan->items->where('allocation_type', 'CASH_PURCHASE')->first(fn ($i) => $i->catalogItem->name === 'Obat Dasar');

        $this->postJson("/api/allocations/items/{$popok->id}/decision", ['action' => 'APPROVE'])->assertOk();
        $this->postJson("/api/allocations/items/{$obat->id}/decision", ['action' => 'APPROVE'])->assertOk();

        // Trying to spend 500_000 on obat when popok reserved 1_650_000 out of 2_000_000 (max safe = 350_000) -> 400
        $this->postJson("/api/allocations/items/{$obat->id}/execute", [
            'executed_qty' => 4,
            'actual_cost' => 500_000,
        ])->assertStatus(400);

        // Partial execution of obat (2 of 4)
        $this->postJson("/api/allocations/items/{$obat->id}/execute", [
            'executed_qty' => 2,
            'actual_cost' => 150_000,
        ])->assertOk();

        $recon = app(LogisticsCalculator::class)->buildReconciliation($campaign);
        $this->assertSame(1_850_000, $recon['cash_balance']);
        $this->assertSame(1_650_000, $recon['reserved_cash_committed']);
        $this->assertSame(200_000, $recon['available_cash']);
        $this->assertTrue($recon['is_balanced']);
    }

    /** @test Scenario 14: Feasibility-based STALE avoids false-stale on unrelated items */
    public function test_14_feasibility_stale_avoids_false_stale(): void
    {
        $campaign = $this->bootstrapSession('COORDINATOR');
        $plan = app(AllocationOrchestratorService::class)->run($campaign);

        $redist = $plan->items->where('allocation_type', 'REDISTRIBUTION')->firstOrFail();
        $obat = $plan->items->where('allocation_type', 'CASH_PURCHASE')->first(fn ($i) => $i->catalogItem->name === 'Obat Dasar');

        // Modify Beras at Induk Cendana (completely unrelated to Selimut redistribution or Obat)
        $berasCat = CatalogItem::where('campaign_id', $campaign->id)->where('name', 'Beras')->firstOrFail();
        $berasInv = InventoryItem::where('catalog_item_id', $berasCat->id)->firstOrFail();
        $this->patchJson("/api/inventory/{$berasInv->id}", ['verified_qty' => 150])->assertOk();

        $this->assertSame('PENDING', $redist->fresh()->decision);
        $this->assertSame('PENDING', $obat->fresh()->decision);
    }

    /** @test Scenario 15: LLM timeout triggers deterministic regex fallback */
    public function test_15_llm_timeout_triggers_regex_fallback(): void
    {
        config(['salur.gemini.api_key' => 'fake-key-for-timeout-test']);
        Http::fake(['*' => Http::response([], 500)]);

        $this->bootstrapSession('VOLUNTEER');
        $res = $this->postJson('/api/intake/parse', [
            'raw_text' => 'Posko Sukamaju terima tambahan 10 dus air mineral dan donasi dana Rp 500.000.',
        ])->assertOk();

        $this->assertSame('RULE_BASED_FALLBACK', $res->json('mode'));
        $this->assertSame(500_000, $res->json('cash_in'));
        $this->assertSame('Posko Sukamaju', $res->json('posko_name'));
    }

    /** @test Scenario 16: Snapshot reconciliation & canonical SHA-256 hash */
    public function test_16_snapshot_reconciliation_and_canonical_sha256(): void
    {
        $campaign = $this->bootstrapSession('COORDINATOR');
        $reporter = app(TransparencyReportService::class);
        $draft = $reporter->createDraft($campaign, 'COORDINATOR', 'Koordinator Demo');

        $published = $reporter->publish($draft, 'Koordinator Demo', false);
        $this->assertSame('PUBLISHED', $published->status);
        $this->assertSame(64, strlen((string) $published->snapshot_hash));
        $this->assertTrue($published->snapshot_json['reconciliation']['is_balanced']);

        // Second publish supersedes first
        $draft2 = $reporter->createDraft($campaign, 'COORDINATOR', 'Koordinator Demo');
        $published2 = $reporter->publish($draft2, 'Koordinator Demo', false);
        $this->assertSame('SUPERSEDED', $published->fresh()->status);
        $this->assertSame('PUBLISHED', $published2->status);
    }

    /** @test Role guard 403 + SET_TOTAL invariant + re-run cleanup */
    public function test_role_guards_and_set_total_invariant_and_rerun_cleanup(): void
    {
        $campaign = $this->bootstrapSession('DONOR');
        $this->postJson('/api/allocations/run')->assertStatus(403);
        $this->postJson('/api/intake/parse', ['raw_text' => 'test'])->assertStatus(403);

        // Volunteer cannot run allocation or publish report
        $this->withSession(['demo_role' => 'VOLUNTEER']);
        $this->postJson('/api/allocations/run')->assertStatus(403);
        $this->postJson('/api/reports/draft')->assertStatus(403);

        // SET_TOTAL < damaged + expired returns 400
        $inv = InventoryItem::whereHas('posko', fn ($q) => $q->where('campaign_id', $campaign->id))->firstOrFail();
        $inv->update(['verified_qty' => 10, 'damaged_qty' => 4, 'expired_qty' => 3]);
        $this->postJson('/api/intake/commit', [
            'posko_id' => $inv->posko_id,
            'items' => [['catalog_item_id' => $inv->catalog_item_id, 'operation' => 'SET_TOTAL', 'qty' => 5]],
        ])->assertStatus(400);

        // Re-running allocation cancels old PENDING items
        $this->withSession(['demo_role' => 'COORDINATOR']);
        $plan1 = app(AllocationOrchestratorService::class)->run($campaign);
        $oldPendingId = $plan1->items->where('allocation_type', 'REDISTRIBUTION')->firstOrFail()->id;
        $this->postJson('/api/allocations/run')->assertStatus(201);
        $this->assertSame('CANCELLED', AllocationItem::find($oldPendingId)->decision);
    }

    /** @test Smoke render all 10 P0 routes with HTTP 200 */
    public function test_all_10_routes_render_http_200(): void
    {
        $this->bootstrapSession('COORDINATOR');
        $routes = ['/', '/peta', '/dashboard', '/intake', '/inventaris', '/alokasi', '/verifikasi', '/approval', '/laporan/draft', '/laporan'];
        foreach ($routes as $url) {
            $this->get($url)->assertOk();
        }
    }

    /** @test Live map endpoint returns real Cilegon bounds, distance_km, and strips vulnerable_groups for DONOR */
    public function test_map_live_endpoint_coordinates_and_donor_privacy(): void
    {
        $campaign = $this->bootstrapSession('COORDINATOR');
        app(AllocationOrchestratorService::class)->run($campaign);

        $res = $this->getJson('/api/map/live')->assertOk();
        $poskos = $res->json('poskos');
        $this->assertCount(3, $poskos);

        foreach ($poskos as $p) {
            // Must sit inside Kota Cilegon bounds (-5.873..-6.068 S, 105.901..106.086 E)
            $this->assertGreaterThan(-6.07, $p['latitude']);
            $this->assertLessThan(-5.87, $p['latitude']);
            $this->assertGreaterThan(105.90, $p['longitude']);
            $this->assertLessThan(106.09, $p['longitude']);
        }

        $transfers = $res->json('transfers');
        $this->assertNotEmpty($transfers);
        $this->assertNotNull($transfers[0]['distance_km']);
        $this->assertNotNull($transfers[0]['catalog_item_id']);

        // Donor privacy check
        $this->withSession(['demo_role' => 'DONOR']);
        $donorPoskos = $this->getJson('/api/map/live')->assertOk()->json('poskos');
        foreach ($donorPoskos as $p) {
            $this->assertNull($p['vulnerable_groups']);
        }
    }

    public function test_reverse_geocode_returns_and_caches_the_kelurahan_for_map_coordinates(): void
    {
        $this->bootstrapSession('COORDINATOR');
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'village' => 'Lebakdenok',
                    'city' => 'Cilegon',
                ],
            ]),
        ]);

        $this->getJson('/api/map/reverse-geocode?lat=-6.0101&lng=106.0399')
            ->assertOk()
            ->assertJsonPath('kelurahan', 'Lebakdenok')
            ->assertJsonPath('wilayah', 'Kota Cilegon');
        $this->getJson('/api/map/reverse-geocode?lat=-6.0101&lng=106.0399')
            ->assertOk()
            ->assertJsonPath('kelurahan', 'Lebakdenok')
            ->assertJsonPath('wilayah', 'Kota Cilegon');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'nominatim.openstreetmap.org/reverse'));
        $this->assertCount(1, Http::recorded());
    }

    public function test_reverse_geocode_returns_only_the_kelurahan(): void
    {
        $this->bootstrapSession('COORDINATOR');
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'city_district' => 'cilegon',
                    'village' => 'Cilegon Kulon',
                    'city' => 'Cilegon',
                ],
            ]),
        ]);

        $this->getJson('/api/map/reverse-geocode?lat=-6.0101&lng=106.0399')
            ->assertOk()
            ->assertExactJson(['kelurahan' => 'Cilegon Kulon', 'wilayah' => 'Kota Cilegon']);

        $this->assertCount(1, Http::recorded());
    }

    public function test_reverse_geocode_uses_town_when_city_field_is_missing(): void
    {
        $this->bootstrapSession('COORDINATOR');
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'village' => 'Sumber',
                    'town' => 'Serang',
                ],
            ]),
        ]);

        $this->getJson('/api/map/reverse-geocode?lat=-6.1&lng=106.1')
            ->assertOk()
            ->assertExactJson(['kelurahan' => 'Sumber', 'wilayah' => 'Kota Serang']);
    }

    public function test_reverse_geocode_uses_administrative_city_fallback_when_nominatim_has_no_city(): void
    {
        $this->bootstrapSession('COORDINATOR');
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => ['village' => 'Kotabaru'],
            ]),
            'api.bigdatacloud.net/data/reverse-geocode-client*' => Http::response([
                'localityInfo' => [
                    'administrative' => [
                        ['adminLevel' => 5, 'name' => 'Serang', 'description' => 'kota di Provinsi Banten'],
                        ['adminLevel' => 6, 'name' => 'Serang', 'description' => 'kecamatan di Kota Serang'],
                    ],
                ],
            ]),
        ]);

        $this->getJson('/api/map/reverse-geocode?lat=-6.1169&lng=106.1541')
            ->assertOk()
            ->assertExactJson(['kelurahan' => 'Kotabaru', 'wilayah' => 'Kota Serang']);
    }

    public function test_reverse_geocode_returns_kabupaten_when_point_is_outside_a_city(): void
    {
        $this->bootstrapSession('COORDINATOR');
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'village' => 'Cemplang',
                    'county' => 'Kab Serang',
                ],
            ]),
        ]);

        $this->getJson('/api/map/reverse-geocode?lat=-6.2415&lng=106.0699')
            ->assertOk()
            ->assertExactJson(['kelurahan' => 'Cemplang', 'wilayah' => 'Kabupaten Serang']);
    }

    public function test_reverse_geocode_uses_administrative_regency_fallback_when_county_is_missing(): void
    {
        $this->bootstrapSession('COORDINATOR');
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => ['village' => 'Cemplang'],
            ]),
            'api.bigdatacloud.net/data/reverse-geocode-client*' => Http::response([
                'localityInfo' => [
                    'administrative' => [
                        ['adminLevel' => 5, 'name' => 'Serang', 'description' => 'kabupaten di Provinsi Banten'],
                    ],
                ],
            ]),
        ]);

        $this->getJson('/api/map/reverse-geocode?lat=-6.2415&lng=106.0699')
            ->assertOk()
            ->assertExactJson(['kelurahan' => 'Cemplang', 'wilayah' => 'Kabupaten Serang']);
    }

    public function test_reverse_geocode_rejects_out_of_range_coordinates(): void
    {
        $this->bootstrapSession('COORDINATOR');
        Http::preventStrayRequests();

        $this->getJson('/api/map/reverse-geocode?lat=91&lng=106.0399')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lat');
    }

    public function test_reverse_geocode_requires_authentication(): void
    {
        Http::preventStrayRequests();

        $this->getJson('/api/map/reverse-geocode?lat=-6.0101&lng=106.0399')
            ->assertUnauthorized();
    }

    public function test_reverse_geocode_reports_upstream_service_errors(): void
    {
        $this->bootstrapSession('COORDINATOR');
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/reverse*' => Http::response([], 503),
        ]);

        $this->getJson('/api/map/reverse-geocode?lat=-6.0101&lng=106.0399')
            ->assertStatus(502)
            ->assertJsonPath('message', 'Kelurahan tidak dapat dimuat saat ini.');
    }

    public function test_reverse_geocode_returns_kelurahan_when_kecamatan_is_missing(): void
    {
        $this->bootstrapSession('COORDINATOR');
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'village' => 'Mekarsari',
                    'city' => 'Pulo Ampel',
                ],
            ]),
        ]);

        $this->getJson('/api/map/reverse-geocode?lat=-5.91&lng=106.08')
            ->assertOk()
            ->assertExactJson(['kelurahan' => 'Mekarsari', 'wilayah' => 'Kota Pulo Ampel']);
    }
}
