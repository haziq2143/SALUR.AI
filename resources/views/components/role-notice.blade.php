@props([
    'allowed' => ['COORDINATOR'],
    'activeRole' => 'DONOR',
    'actionLabel' => 'melakukan perubahan pada halaman ini',
])

@if (!in_array($activeRole, $allowed, true))
    <div class="mb-5 rounded-[10px] border border-[#FDBA74] bg-[#FFF4ED] px-4 py-3 text-sm text-[#9A3412] flex items-start gap-3" role="note">
        <x-icon name="lock" class="w-4 h-4 mt-0.5 shrink-0 text-[#C2410C]" />
        <div>
            <p class="font-semibold">Mode Baca untuk Peran {{ $activeRole }}</p>
            <p class="text-xs mt-0.5">
                Server membatasi aksi {{ $actionLabel }} hanya untuk peran: <strong>{{ implode(' / ', $allowed) }}</strong> (HTTP 403 bila dikirim paksa).
                Untuk mencoba alur ini pada data demo, ganti pilihan <strong>Peran</strong> pada banner simulasi di bagian atas.
            </p>
        </div>
    </div>
@endif
