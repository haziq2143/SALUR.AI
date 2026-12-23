# SALUR.AI (PADECO 2026)

**AI Koordinator Donasi & Anti-Salah Sasaran** untuk Cabang Vibe Coding **PADECO 2026**. Tema kegiatan: “Generasi Berkarakter, Wujudkan Semangat Lewat Karya Digital”.

> Catatan Data: Aplikasi berjalan pada **MODE SIMULASI / DATA DEMO**. Seluruh posko, stok, donasi, dan snapshot laporan pada sesi browser terisolasi menggunakan data sintetis dan bukan data bencana nyata.

SALUR.AI adalah web koordinasi logistik bantuan bencana. Sistem mencatat dan memverifikasi bantuan, membandingkan stok dengan kebutuhan posko, menyarankan redistribusi atau belanja, lalu mencatat persetujuan, eksekusi, dan laporan publik.

**Alur utama:** Input bantuan → verifikasi fisik → inventaris → saran alokasi → persetujuan Koordinator → eksekusi → laporan transparansi.

## Identitas Tim
- Nama Tim: **DISTAYMM**
- Anggota: **Muhammad Haziq Firdaus** dan **Fajar Nugroho**
- Institusi: **Universitas Sultan Ageng Tirtayasa**

## Alur Program
1. Relawan atau Koordinator mencatat laporan bantuan melalui Input Logistik; data yang belum dicek fisik masuk antrean verifikasi.
2. Relawan memverifikasi jumlah dan kondisi barang, lalu melakukan opname agar stok rusak/kedaluwarsa tidak dianggap tersedia.
3. Sistem membandingkan stok terverifikasi dengan target kebutuhan setiap posko.
4. Koordinator menjalankan analisis untuk mendapatkan saran redistribusi surplus, belanja sesuai kas, atau kebutuhan yang perlu diarahkan ke donatur.
5. Koordinator meninjau dan menyetujui, mengubah, menolak, atau membatalkan usulan. Saran tidak mengubah stok maupun kas.
6. Relawan mencatat redistribusi yang disetujui; Koordinator mencatat belanja tunai. Mutasi dilakukan setelah eksekusi dicatat.
7. Koordinator menerbitkan snapshot laporan kumulatif. Publik dapat memeriksa ringkasan, jejak audit, dan integritas laporan tanpa melihat data pribadi donatur.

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

## Hak Akses
| Peran | Fitur utama |
|---|---|
| **Koordinator** | Akses operasional penuh, menjalankan analisis, mengubah target/harga inventaris, menyetujui usulan, mengeksekusi belanja tunai, dan menerbitkan laporan. |
| **Relawan** | Mencatat bantuan, melakukan verifikasi dan opname, melihat inventaris, serta mengeksekusi redistribusi yang sudah disetujui. |
| **Donatur** | Memantau kebutuhan dan surplus, melihat peta posko, serta membaca laporan publik. Portal Donatur bersifat read-only. |

## Tech Stack & Deklarasi Library / AI
- **Backend**: Laravel 13 (PHP 8.3+), PostgreSQL (`pgsql`) untuk runtime lokal/produksi, SQLite `:memory:` untuk PHPUnit otomatis.
- **Frontend**: Blade, Tailwind CSS v4, Vite v8, Vanilla JS, `qrcode` untuk QR, Leaflet + OpenStreetMap (dengan fallback **Mode Daftar Posko**).
- **Tipografi**: `Plus Jakarta Sans` & `JetBrains Mono` (Google Fonts dengan fallback system-ui/monospace).
- **AI Opsional**: Smart Intake dan alokasi memakai Gemini dengan timeout 4 detik lalu fallback deterministik. Panel Tanya AI memerlukan `GEMINI_API_KEY` dan memiliki timeout default 20 detik, yang dapat diubah lewat `GEMINI_ASK_TIMEOUT_SECONDS`.

## Halaman Utama
1. `/` - Portal Panduan Donatur (`DONOR_REDIRECT`, peringatan surplus anti-penumpukan)
2. `/portal` - Kebutuhan mendesak dan barang surplus untuk Donatur
3. `/peta` - Peta posko, status kebutuhan, dan relasi redistribusi (dengan Mode Daftar)
4. `/dashboard` - KPI posko, surplus, kas, dan jejak audit
5. `/intake` - Input bantuan, Smart Parsing, dan antrean offline
6. `/inventaris` - Matriks surplus-defisit; target dan harga dapat diubah Koordinator
7. `/verifikasi` - Verifikasi barang masuk dan opname gudang
8. `/alokasi` - Analisis dan saran redistribusi/belanja
9. `/approval` - Persetujuan, revisi, penolakan, eksekusi, dan QR bukti serah terima
10. `/laporan/draft` - Draf kumulatif dan prasyarat publikasi (Koordinator)
11. `/laporan` - Laporan transparansi publik dengan hash SHA-256 dan riwayat versi

## Panduan Setup Lokal (PostgreSQL)
Jalankan perintah berikut dari PowerShell. Ganti jalur contoh dengan lokasi clone repo:
   ```powershell
   cd D:\path\to\SALUR.AI
   composer install
   npm install
   if (-not (Test-Path .env)) { Copy-Item .env.example .env }
   php artisan key:generate
   ```

Pastikan ekstensi PHP `pdo_pgsql` dan `pgsql` aktif. Buat database PostgreSQL bernama `salur_ai`:
   ```sql
   CREATE DATABASE salur_ai;
   ```
Edit `.env` untuk mengisi kredensial database. `GEMINI_API_KEY` opsional untuk fitur Tanya AI:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=salur_ai
   DB_USERNAME=postgres
   DB_PASSWORD=ISI_PASSWORD_POSTGRES_ANDA
   GEMINI_API_KEY=
   GEMINI_ASK_TIMEOUT_SECONDS=20
   ```
Jalankan migrasi, build aset, dan server:
   ```powershell
   php artisan migrate
   npm run build
   php artisan serve
   ```

Untuk mengubah `.env`, jalankan `php artisan config:clear`. Tes otomatis memakai SQLite in-memory:
   ```powershell
   php artisan test
   ```

Panduan demo berurutan tersedia di [DEMO_SCRIPT.md](./DEMO_SCRIPT.md).

## Berkas Pengumpulan PADECO
- **Repository source code:** [github.com/haziq2143/SALUR.AI](https://github.com/haziq2143/SALUR.AI) — pastikan akses repository publik atau dapat dibuka juri sebelum mengumpulkan.
- **Deployment aplikasi:** **Belum tersedia.** URL aplikasi live wajib ditambahkan setelah deployment agar juri dapat mencoba produk langsung.
- **Video demonstrasi:** [Tonton video demo SALUR.AI](https://youtu.be/CO-1cbM6Ank) — pastikan durasinya 3–5 menit sesuai petunjuk teknis.
- **README dan cara menjalankan:** dokumen ini.

Jika lolos ke babak final, siapkan pitch deck dan presentasi maksimal 10 menit. Jelaskan arsitektur, keputusan teknis, pemanfaatan AI/library, serta demonstrasikan aplikasi dan jawab pertanyaan tentang source code.

Untuk mengemas source code, jangan sertakan `.env`, `vendor/`, `node_modules/`, atau `public/build/`; semuanya adalah konfigurasi/artefak lokal dan sudah dikecualikan dari Git. Jangan menghapusnya dari workspace lokal karena dibutuhkan untuk pengembangan dan menjalankan aplikasi.
