<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DemoSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        return view('auth.login', [
            'needsAuthNotice' => $request->session()->has('url.intended'),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email', 'remember');
        }

        $request->session()->regenerate();

        $user = Auth::user();
        $role = in_array($user?->role, [
            DemoSessionService::ROLE_COORDINATOR,
            DemoSessionService::ROLE_VOLUNTEER,
            DemoSessionService::ROLE_DONOR,
        ], true) ? $user->role : DemoSessionService::ROLE_COORDINATOR;
        $request->session()->put('demo_role', $role);

        return redirect()
            ->intended(route('dashboard'))
            ->with('auth_success', "Selamat datang kembali, {$user->name}!");
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['nullable', 'string', Rule::in([
                DemoSessionService::ROLE_COORDINATOR,
                DemoSessionService::ROLE_VOLUNTEER,
                DemoSessionService::ROLE_DONOR,
            ])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $role = $validated['role'] ?? DemoSessionService::ROLE_COORDINATOR;

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $role,
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('demo_role', $user->role);

        return redirect()
            ->intended(route('dashboard'))
            ->with('auth_success', "Akun berhasil dibuat. Selamat datang di SALUR.AI, {$user->name}!");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('portal')
            ->with('auth_success', 'Kamu sudah keluar dari akun.');
    }
}
