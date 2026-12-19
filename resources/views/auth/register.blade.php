@extends('auth.layout')

@section('title', 'Daftar Akun')

@section('auth_content')
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#111816]">Buat akun baru</h2>
        <p class="mt-1.5 text-sm text-[#5F6E69]">Daftar gratis untuk mulai memantau posko dan berkoordinasi di SALUR.AI.</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" data-auth-form class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="name" class="mb-1.5 block text-xs font-bold uppercase tracking-[.1em] text-[#4e473f]">Nama Lengkap</label>
            <input id="name"
                   name="name"
                   type="text"
                   value="{{ old('name') }}"
                   autocomplete="name"
                   required
                   autofocus
                   placeholder="Contoh: Budi Santoso"
                   class="auth-input @error('name') has-error @enderror">
            @error('name')
                <p class="mt-1.5 text-xs font-semibold text-[#dc2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-[.1em] text-[#4e473f]">Email</label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email') }}"
                   autocomplete="email"
                   required
                   placeholder="nama@email.com"
                   class="auth-input @error('email') has-error @enderror">
            @error('email')
                <p class="mt-1.5 text-xs font-semibold text-[#dc2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <span class="mb-1.5 block text-xs font-bold uppercase tracking-[.1em] text-[#46544F]">Peran Utama (Mode Demo)</span>
            <div class="grid grid-cols-3 gap-2">
                @php $selectedRole = old('role', 'COORDINATOR'); @endphp
                <label class="auth-role-card text-center">
                    <input type="radio" name="role" value="COORDINATOR" class="sr-only" {{ $selectedRole === 'COORDINATOR' ? 'checked' : '' }}>
                    <span class="block text-xs font-bold text-[#111816]">Koordinator</span>
                    <span class="block text-[10px] text-[#5F6E69]">Akses penuh</span>
                </label>
                <label class="auth-role-card text-center">
                    <input type="radio" name="role" value="VOLUNTEER" class="sr-only" {{ $selectedRole === 'VOLUNTEER' ? 'checked' : '' }}>
                    <span class="block text-xs font-bold text-[#111816]">Relawan</span>
                    <span class="block text-[10px] text-[#5F6E69]">Stok &amp; cek</span>
                </label>
                <label class="auth-role-card text-center">
                    <input type="radio" name="role" value="DONOR" class="sr-only" {{ $selectedRole === 'DONOR' ? 'checked' : '' }}>
                    <span class="block text-xs font-bold text-[#111816]">Donatur</span>
                    <span class="block text-[10px] text-[#5F6E69]">Pantau peta</span>
                </label>
            </div>
            @error('role')
                <p class="mt-1.5 text-xs font-semibold text-[#dc2626]">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-3">
            <div>
                <label for="password" class="mb-1.5 block text-xs font-bold uppercase tracking-[.1em] text-[#46544F]">Kata Sandi</label>
                <div class="relative">
                    <input id="password"
                           name="password"
                           type="password"
                           autocomplete="new-password"
                           required
                           placeholder="Min. 8 karakter"
                           class="auth-input pr-14 @error('password') has-error @enderror">
                    <button type="button"
                            data-toggle-password="password"
                            aria-label="Lihat kata sandi"
                            class="absolute right-2 top-1/2 -translate-y-1/2 rounded-[6px] px-2 py-1 text-[10px] font-bold text-[#0F4C45] hover:bg-[#ECF6F4]">
                        Lihat
                    </button>
                </div>
            </div>

            <div>
                <label for="password_confirmation" class="mb-1.5 block text-xs font-bold uppercase tracking-[.1em] text-[#46544F]">Ulangi Sandi</label>
                <input id="password_confirmation"
                       name="password_confirmation"
                       type="password"
                       autocomplete="new-password"
                       required
                       placeholder="Ketik ulang sandi"
                       class="auth-input @error('password') has-error @enderror">
            </div>
        </div>
        @error('password')
            <p class="-mt-2 text-xs font-semibold text-[#dc2626]">{{ $message }}</p>
        @enderror

        <button type="submit"
                data-loading-text="Mendaftarkan..."
                class="mt-2 w-full inline-flex items-center justify-center gap-2 rounded-[8px] bg-[#0F4C45] px-6 py-3.5 text-sm font-bold text-white shadow-md hover:bg-[#0B3934] transition-colors">
            <span>Daftar &amp; Mulai</span>
            <span aria-hidden="true">→</span>
        </button>
    </form>

    <p class="mt-6 text-center text-xs text-[#5F6E69]">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-bold text-[#0F4C45] hover:underline">Masuk di sini</a>
    </p>
@endsection
