<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\CatalogItem;
use App\Models\DonationEntry;
use App\Models\InventoryItem;
use App\Models\Posko;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoSessionService
{
    public const ROLE_DONOR = 'DONOR';
    public const ROLE_VOLUNTEER = 'VOLUNTEER';
    public const ROLE_COORDINATOR = 'COORDINATOR';

    public function resolveCampaign(Request $request): Campaign
    {
        $this->lazyCleanup();

        $cookieName = config('salur.demo.cookie_name', 'salur_demo_session');
        $sessionId = $request->cookie($cookieName) ?: $request->session()->get('demo_session_id');

        if ($sessionId && Str::isUuid($sessionId)) {
            $campaign = Campaign::where('demo_session_id', $sessionId)->first();
            if ($campaign) {
                $campaign->update(['last_active_at' => now()]);
                $request->session()->put('demo_session_id', $sessionId);
                return $campaign;
            }
        }

        // Rate-limit creation of brand new seeded workspaces per IP to prevent DB flooding
        $ipKey = 'salur:demo_new:' . sha1((string) $request->ip());
        $count = (int) Cache::get($ipKey, 0);
        $max = (int) config('salur.demo.max_sessions_per_ip_per_hour', 20);
        if ($count >= $max && ! app()->runningUnitTests()) {
            abort(429, 'Batas pembuatan sesi demo baru tercapai. Coba lagi nanti.');
        }
        Cache::put($ipKey, $count + 1, now()->addHour());

        $newId = (string) Str::uuid();
        $campaign = $this->seedCampaignForSession($newId);

        $request->session()->put('demo_session_id', $newId);
        if (! $request->session()->has('demo_role')) {
            $request->session()->put('demo_role', self::ROLE_COORDINATOR);
        }

        Cookie::queue(cookie(
            $cookieName,
            $newId,
            (int) config('salur.demo.ttl_hours', 24) * 60,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'Lax'
        ));

        return $campaign;
    }

    public function activeRole(Request $request): string
    {
        $role = strtoupper((string) $request->session()->get('demo_role', self::ROLE_COORDINATOR));
        return in_array($role, [self::ROLE_DONOR, self::ROLE_VOLUNTEER, self::ROLE_COORDINATOR], true)
            ? $role
            : self::ROLE_DONOR;
    }

    public function resetCampaign(Campaign $campaign): Campaign
    {
        $sessionId = $campaign->demo_session_id;
        return DB::transaction(function () use ($campaign, $sessionId) {
            $campaign->delete();
            return $this->seedCampaignForSession($sessionId);
        });
    }

    public function seedCampaignForSession(string $sessionId): Campaign
    {
        return DB::transaction(function () use ($sessionId) {
            $campaign = Campaign::create([
                'demo_session_id' => $sessionId,
                'title' => 'Tanggap Darurat Banjir Komunitas',
                'location' => 'Cilegon & Sekitarnya (Area Simulasi)',
                'status' => 'ACTIVE',
                'cash_balance' => 2_000_000,
                'reserved_cash' => 0,
                'cash_revision' => 1,
                'critical_threshold' => config('salur.demo.default_critical_threshold', 0.40),
                'surplus_threshold' => config('salur.demo.default_surplus_threshold', 1.20),
                'is_demo' => true,
                'last_active_at' => now(),
            ]);

            DonationEntry::create([
                'campaign_id' => $campaign->id,
                'donor_name' => 'Kolektif Warga Demo',
                'type' => 'CASH',
                'qty_or_amount' => 2_000_000,
                'physical_checked' => true,
                'status' => 'VERIFIED',
                'source_text' => 'Seed data kas awal PADECO 2026',
                'received_at' => now()->subHours(5),
                'verified_at' => now()->subHours(5),
            ]);

            $catalogDefs = [
                ['Beras', 'Pangan', 'kg', true, 15_000, ['beras', 'beras medium']],
                ['Air Mineral', 'Minuman', 'dus', true, 25_000, ['air', 'air mineral', 'aqua']],
                ['Popok Bayi M', 'Bayi & Balita', 'pak', true, 55_000, ['popok', 'pampers', 'diapers', 'popok bayi']],
                ['Obat Dasar', 'Kesehatan', 'paket', true, 75_000, ['obat', 'p3k', 'obat-obatan', 'obat dasar']],
                ['Selimut', 'Hunian', 'pcs', true, 60_000, ['selimut', 'blanket']],
                ['Pembalut', 'Higienitas', 'pak', true, 20_000, ['pembalut', 'sanitary']],
                ['Pakaian Dewasa', 'Sandang', 'pcs', false, 35_000, ['baju', 'pakaian', 'baju dewasa', 'pakaian dewasa']],
            ];

            $catalog = [];
            foreach ($catalogDefs as [$name, $cat, $unit, $essential, $price, $aliases]) {
                $catalog[$name] = CatalogItem::create([
                    'campaign_id' => $campaign->id,
                    'name' => $name,
                    'category' => $cat,
                    'base_unit' => $unit,
                    'is_essential' => $essential,
                    'default_est_price' => $price,
                    'aliases_json' => $aliases,
                ]);
            }

            // Verified coordinates inside Kota Cilegon, Banten (BPS bounds: -5.873..-6.068 S, 105.901..106.086 E)
            $sukamaju = Posko::create([
                'campaign_id' => $campaign->id,
                'name' => 'Posko Sukamaju',
                'address_label' => 'Kec. Citangkil, Kota Cilegon (Simulasi)',
                'latitude' => -6.0405,
                'longitude' => 106.0150,
                'headcount_kk' => 45,
                'vulnerable_groups' => '12 Balita, 6 Lansia',
            ]);

            $induk = Posko::create([
                'campaign_id' => $campaign->id,
                'name' => 'Posko Induk Cendana',
                'address_label' => 'Area Alun-Alun / Kec. Purwakarta, Kota Cilegon (Simulasi)',
                'latitude' => -6.0101,
                'longitude' => 106.0399,
                'headcount_kk' => 30,
                'vulnerable_groups' => '4 Balita, 5 Lansia',
            ]);

            $harapan = Posko::create([
                'campaign_id' => $campaign->id,
                'name' => 'Posko Harapan',
                'address_label' => 'Kec. Cibeber, Kota Cilegon (Simulasi)',
                'latitude' => -6.0371,
                'longitude' => 106.0636,
                'headcount_kk' => 20,
                'vulnerable_groups' => '2 Balita',
            ]);

            $now = now()->subMinutes(50);
            $invDefs = [
                // Posko Sukamaju (Defisit Kritis)
                [$sukamaju, 'Popok Bayi M', 30, 0],
                [$sukamaju, 'Obat Dasar', 15, 2],
                [$sukamaju, 'Selimut', 25, 5],
                [$sukamaju, 'Pakaian Dewasa', 20, 40],
                // Posko Induk Cendana (Defisit biasa)
                [$induk, 'Beras', 90, 100],
                [$induk, 'Air Mineral', 30, 30],
                [$induk, 'Pembalut', 20, 15],
                // Posko Harapan (Surplus, sumber redistribusi)
                [$harapan, 'Selimut', 15, 35],
                [$harapan, 'Air Mineral', 25, 40],
                [$harapan, 'Popok Bayi M', 10, 10],
            ];

            foreach ($invDefs as [$posko, $itemName, $target, $verified]) {
                InventoryItem::create([
                    'posko_id' => $posko->id,
                    'catalog_item_id' => $catalog[$itemName]->id,
                    'target_qty' => $target,
                    'verified_qty' => $verified,
                    'damaged_qty' => 0,
                    'expired_qty' => 0,
                    'reserved_qty' => 0,
                    'pending_verify_qty' => 0,
                    'est_unit_price' => $catalog[$itemName]->default_est_price,
                    'item_revision' => 1,
                    'last_verified_at' => $now,
                    'last_verified_by' => 'Relawan Demo',
                ]);
            }

            AuditLog::create([
                'campaign_id' => $campaign->id,
                'actor_role' => 'SYSTEM',
                'actor_id' => 'seed',
                'action_type' => 'DEMO_SEEDED',
                'entity_id' => (string) $campaign->id,
                'summary' => 'Skenario simulasi Tanggap Darurat Banjir Komunitas disiapkan (3 posko, 7 item katalog, kas Rp 2.000.000).',
                'created_at' => now(),
            ]);

            return $campaign;
        });
    }

    private function lazyCleanup(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        $ttlHours = (int) config('salur.demo.ttl_hours', 24);
        // Probabilistic cleanup keeps normal requests fast
        if (random_int(1, 25) === 1) {
            Campaign::where('is_demo', true)
                ->where('last_active_at', '<', now()->subHours($ttlHours))
                ->delete();
        }
    }
}
