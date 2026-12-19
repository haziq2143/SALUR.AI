@extends('auth.layout')

@section('title', 'Masuk')

@section('auth_content')
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#111816]">Selamat datang kembali</h2>
        <p class="mt-1.5 text-sm text-[#5F6E69]">Masuk untuk mengakses peta posko, dasbor, input donasi, dan alokasi AI.</p>
    </div>

    @if (!empty($needsAuthNotice))
        <div role="status" class="mt-5 flex items-start gap-3 rounded-[10px] border border-[#1B7A6E]/30 bg-[#ECF6F4] px-4 py-3 text-xs font-medium text-[#0F4C45]">
            <img src="{{ asset('3d/status-info-only.svg') }}" alt="" class="h-6 w-6 shrink-0 mt-0.5">
            <span>Silakan <strong>masuk</strong> atau <strong>daftar akun</strong> terlebih dahulu untuk membuka fitur utama SALUR.AI.</span>
        </div>
    @endif

    @if (session('auth_success'))
        <div role="status" class="mt-5 flex items-start gap-3 rounded-[10px] border border-[#6EE7B7] bg-[#ECFDF5] px-4 py-3 text-xs font-medium text-[#065F46]">
            <img src="{{ asset('3d/status-executed.svg') }}" alt="" class="h-6 w-6 shrink-0 mt-0.5">
            <span>{{ session('auth_success') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" data-auth-form class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-xs font-semibold text-[#46544F]">Email</label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email') }}"
                   autocomplete="email"
                   required
                   autofocus
                   placeholder="nama@email.com"
                   class="auth-input @error('email') has-error @enderror">
            @error('email')
                <p class="mt-1.5 text-xs font-semibold text-[#dc2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="block text-xs font-semibold text-[#46544F]">Kata Sandi</label>
            </div>
            <div class="relative">
                <input id="password"
                       name="password"
                       type="password"
                       autocomplete="current-password"
                       required
                       placeholder="Masukkan kata sandi"
                       class="auth-input pr-16 @error('password') has-error @enderror">
                <button type="button"
                        data-toggle-password="password"
                        aria-label="Lihat kata sandi"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-[8px] px-2.5 py-1 text-[11px] font-semibold text-[#0F4C45] hover:bg-[#ECF6F4] transition-colors">
                    Lihat
                </button>
            </div>
            @error('password')
                <p class="mt-1.5 text-xs font-semibold text-[#dc2626]">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between pt-1">
            <label for="remember" class="inline-flex items-center gap-2 text-xs font-medium text-[#5F6E69] cursor-pointer">
                <input id="remember"
                       name="remember"
                       type="checkbox"
                       value="1"
                       {{ old('remember') ? 'checked' : '' }}
                       class="h-4 w-4 rounded border-[#C9D2CF] text-[#0F4C45] focus:ring-[#0F4C45]">
                <span>Ingat saya di perangkat ini</span>
            </label>
        </div>

        <button type="submit"
                data-loading-text="Memproses..."
                class="mt-2 w-full inline-flex items-center justify-center gap-2 rounded-[8px] bg-[#0F4C45] px-6 py-3.5 text-sm font-semibold text-white shadow-[0_10px_24px_-12px_rgba(15,76,69,0.45)] hover:bg-[#0B3934] transition-colors">
            <span>Masuk ke SALUR.AI</span>
            <span aria-hidden="true">→</span>
        </button>
    </form>

    <p class="mt-6 text-center text-xs text-[#5F6E69]">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-bold text-[#0F4C45] hover:underline">Daftar sekarang</a>
    </p>
@endsection
