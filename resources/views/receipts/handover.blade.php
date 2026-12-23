<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Bukti Serah Terima | SALUR.AI</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#F7F8F7] px-4 py-8 text-[#111816]">
    <main class="mx-auto max-w-xl">
        <a href="{{ route('home') }}" class="mb-6 inline-flex items-center gap-2">
            <img src="{{ asset('brand/salur-logo.svg') }}" alt="SALUR.AI" class="h-9 w-auto">
        </a>

        <section class="surface-card overflow-hidden">
            <div class="border-b border-[#D1FAE5] bg-[#ECFDF5] px-5 py-5">
                <p class="text-xs font-bold uppercase tracking-wide text-[#047857]">Catatan Eksekusi Terverifikasi</p>
                <h1 class="mt-1 text-xl font-bold text-[#111816]">Bukti Serah Terima</h1>
                <p class="mt-1 text-sm text-[#46544F]">Catatan ini diterbitkan oleh SALUR.AI setelah alokasi ditandai selesai.</p>
            </div>

            <dl class="space-y-4 p-5 text-sm">
                <div>
                    <dt class="text-xs font-medium text-[#5F6E69]">Barang</dt>
                    <dd class="mt-0.5 font-bold">{{ $allocation->catalogItem->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-[#5F6E69]">Jumlah tercatat</dt>
                    <dd class="mt-0.5 font-bold">{{ number_format((int) $allocation->executed_qty, 0, ',', '.') }} {{ $allocation->catalogItem->base_unit }}</dd>
                </div>
                @if ($allocation->sourcePosko)
                    <div>
                        <dt class="text-xs font-medium text-[#5F6E69]">Asal</dt>
                        <dd class="mt-0.5 font-semibold">{{ $allocation->sourcePosko->name }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-xs font-medium text-[#5F6E69]">Tujuan</dt>
                    <dd class="mt-0.5 font-semibold">{{ $allocation->targetPosko->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-[#5F6E69]">Waktu dicatat</dt>
                    <dd class="mt-0.5 font-semibold">{{ $allocation->executed_at?->format('d/m/Y H:i') ?? 'Tidak tersedia' }}</dd>
                </div>
            </dl>

            <div class="border-t border-[#E2E7E5] bg-[#F7F8F7] px-5 py-4 text-xs leading-relaxed text-[#5F6E69]">
                Halaman ini memverifikasi catatan digital eksekusi alokasi. Ini bukan tanda tangan penerima.
            </div>
        </section>
    </main>
</body>
</html>
