# SALUR.AI (PADECO 2026)

**AI Koordinator Donasi & Anti-Salah Sasaran** untuk Cabang Vibe Coding **PADECO 2026** (Tema 01: Produktivitas & Bisnis Sosial).

> Catatan Data: Aplikasi berjalan pada **MODE SIMULASI / DATA DEMO**. Seluruh posko, stok, donasi, dan snapshot laporan pada sesi browser terisolasi menggunakan data sintetis dan bukan data bencana nyata.

## Identitas Tim (Silakan Lengkapi)
- Nama Tim: `[ISI NAMA TIM]`
- Ketua & Anggota: `[ISI NAMA ANGGOTA]`
- Institusi: `[ISI INSTITUSI]`

## Arsitektur Inti
SALUR.AI memisahkan **kalkulasi deterministik** dari **sintesis bahasa oleh LLM**:
1. **Smart Intake Parser (`SmartIntakeParserService`)**: Ekstraksi laporan teks bebas ke operasi `ADD_DELTA`, `SET_TOTAL`, atau `SET_TARGET` (plus `cash_in`, `headcount_kk`, dan `uncertain_notes[]`). Memakai Gemini API dengan timeout 4 detik; jika `GEMINI_API_KEY` kosong atau layanan gagal, otomatis jatuh ke parser regex deterministik (`RULE_BASED_FALLBACK`).
2. **Agentic Allocation Orchestrator (`AllocationOrchestratorService`)**: Orkestrasi dua tahap:
   - Tahap 1 (`find_surplus_sources`): Redistribusi surplus antar-posko (Rp 0) diurutkan berdasarkan surplus terbesar, jarak Haversine terdekat, lalu ID sumber terkecil.
   - Tahap 2 (`simulate_budget_allocation`): Belanja tunai sesuai saldo bebas reservasi (greedy). Kekurangan di luar saldo diarahkan ke `DONOR_REDIRECT` / `UNFUNDED`.
   - Tidak ada mutasi stok atau kas terjadi sebelum Koordinator melakukan **Approve** dan **Mark as Executed** (Human-in-the-Loop).
3. **Deterministic Ledger & Integrity (`LogisticsCalculator`, `TransparencyReportService`)**:
   - Invarian ketat: `damaged + expired <= verified`, `actual_cost <= maxActualCost`, `executed_qty <= approved_qty`.
   - `STALE` berbasis kelayakan (tidak false-stale) dan `CONFLICT` guard saat stok sumber rusak/berkurang setelah disetujui.
   - Snapshot transparansi kumulatif dengan versioning (`SUPERSEDED`) dan hash integritas kanonis SHA-256.
4. **Role & Session Isolation (`DemoSessionService`, `EnsureDemoRole`)**:
   - Cookie `HttpOnly` `salur_demo_session` terisolasi per browser dengan rate-limit 20 sesi baru/IP/jam.
   - Pembatasan peran server-side (`DONOR`, `VOLUNTEER`, `COORDINATOR`) dengan HTTP `403` dan proteksi double-click HTTP `409`.
5. **Offline Intake & Bukti Serah Terima**:
   - Form intake terstruktur menyimpan catatan ke antrean IndexedDB saat koneksi terputus dan menyinkronkannya saat online. ID permintaan UUID mencegah retry menggandakan stok atau kas; antrean hanya dikirim ke sesi demo asal.
   - Halaman intake perlu sudah terbuka sebelum perangkat offline. Ekstraksi teks bebas tetap memerlukan internet. Data antrean tersimpan di browser perangkat sampai berhasil disinkronkan.
   - Setelah alokasi ditandai `EXECUTED`, QR membuka verifikasi publik berisi barang, jumlah, asal/tujuan, dan waktu pencatatan. Nama donatur dan kelompok rentan tidak ditampilkan; catatan digital ini bukan tanda tangan penerima.

## Tech Stack & Deklarasi Library / AI
- **Backend**: Laravel 13 (PHP 8.3+), PostgreSQL (`pgsql`) untuk runtime lokal/produksi, SQLite `:memory:` untuk PHPUnit otomatis.
- **Frontend**: Blade, Tailwind CSS v4, Vite v8, Vanilla JS, `qrcode` untuk QR, Leaflet + OpenStreetMap (dengan fallback **Mode Daftar Posko**).
- **Tipografi**: `Plus Jakarta Sans` & `JetBrains Mono` (Google Fonts dengan fallback system-ui/monospace).
- **AI Opsional**: Google Gemini API (`gemini-2.5-flash` via REST, timeout 4 detik). Aplikasi tetap berfungsi penuh tanpa `GEMINI_API_KEY`.
- **Sumber Acuan**: PRD `C:\Lomba\Disaster\v2_1_PRD_AI_Koordinator_Donasi.md` dan Design System Figma `SALUR.AI — Design System (PADECO 2026)`.

## 10 Halaman Utama (P0)
1. `/` - Portal Panduan Donatur (`DONOR_REDIRECT`, peringatan surplus anti-penumpukan)
2. `/peta` - Peta Sebaran Posko (Leaflet + Mode Daftar fallback, inspektor posko, garis relasi redistribusi)
3. `/dashboard` - Dashboard (KPI posko kritis, surplus, kas bebas reservasi, jejak audit)
4. `/intake` - Input & Smart Parsing (teks bebas, form konfirmasi, antrean offline, `+ Tambah ke Katalog`)
5. `/inventaris` - Inventaris Matriks Surplus-Defisit (edit target & harga estimasi oleh Koordinator)
6. `/alokasi` - Saran AI Alokasi & Redistribusi + panel `System & Agent Execution Trace`
7. `/verifikasi` - Verifikasi Barang Masuk (`pending_verify_qty`) & Opname Gudang
8. `/approval` - HITL Approval & Eksekusi (`Approve`, `Edit`, `Override`, `Reject`, `Recalculate STALE`, `Cancel`, `Mark as Executed`, QR bukti serah terima)
9. `/laporan/draft` - Draf Laporan Kumulatif & Checklist Prasyarat Publikasi
10. `/laporan` - Laporan Transparansi Publik (segel `DISETUJUI KOORDINATOR · DATA DEMO`, hash SHA-256, switcher versi `SUPERSEDED`)

## Panduan Setup Lokal (PostgreSQL)
1. Masuk ke folder proyek:
   ```powershell
   cd C:\Lomba\Disaster\salur-ai
   ```
2. Pastikan ekstensi PHP `pdo_pgsql` dan `pgsql` aktif di `php.ini`.
3. Buat database PostgreSQL bernama `salur_ai`:
   ```sql
   CREATE DATABASE salur_ai;
   ```
4. Buka `.env` dan isi `DB_PASSWORD` sesuai instalasi PostgreSQL Anda (opsional: isi `GEMINI_API_KEY` jika ingin mencoba mode LLM Gemini):
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=salur_ai
   DB_USERNAME=postgres
   DB_PASSWORD=ISI_PASSWORD_POSTGRES_ANDA
   GEMINI_API_KEY=
   ```
5. Jalankan migrasi & build aset:
   ```powershell
   php artisan migrate
   npm run build
   ```
6. Jalankan server lokal:
   ```powershell
   php artisan serve
   ```
7. Jalankan pengujian otomatis (SQLite in-memory, tidak memerlukan password Postgres):
   ```powershell
   php artisan test
   ```
