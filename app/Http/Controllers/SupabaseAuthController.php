<?php

namespace App\Http\Controllers;

use App\Services\SupabaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class SupabaseAuthController extends Controller
{
    public function __construct(protected SupabaseService $supabase) {}

    public function showLogin(Request $request): View|RedirectResponse
    {
        if (filled($request->session()->get('supabase_access_token'))) {
            return redirect()->route('admin.registrations.index');
        }

        return view('auth.login', [
            'supabaseConfigured' => $this->supabase->isConfigured(),
        ]);
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (filled($request->session()->get('supabase_access_token'))) {
            return redirect()->route('admin.registrations.index');
        }

        return view('auth.register', [
            'supabaseConfigured' => $this->supabase->isConfigured(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        try {
            $result = $this->supabase->signInWithPassword(
                $validated['email'],
                $validated['password'],
            );
        } catch (RuntimeException $exception) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $exception->getMessage()]);
        }

        $request->session()->regenerate();
        $request->session()->put('supabase_access_token', $result['access_token']);
        $request->session()->put('supabase_refresh_token', $result['refresh_token']);
        $request->session()->put('supabase_user', [
            'id' => $result['user']['id'] ?? null,
            'email' => $result['user']['email'] ?? $validated['email'],
            'full_name' => $result['user']['user_metadata']['full_name'] ?? '',
        ]);

        return redirect()
            ->route('admin.registrations.index')
            ->with('status', 'Selamat datang di Admin Portal! Login Supabase berhasil.');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        try {
            $result = $this->supabase->signUp(
                $validated['email'],
                $validated['password'],
                $validated['full_name'],
            );
        } catch (RuntimeException $exception) {
            return back()
                ->withInput($request->only('full_name', 'email'))
                ->withErrors(['email' => $exception->getMessage()]);
        }

        if (filled($result['access_token'])) {
            $request->session()->regenerate();
            $request->session()->put('supabase_access_token', $result['access_token']);
            $request->session()->put('supabase_user', [
                'id' => $result['user']['id'] ?? null,
                'email' => $result['user']['email'] ?? $validated['email'],
                'full_name' => $result['user']['user_metadata']['full_name'] ?? $validated['full_name'],
            ]);

            return redirect()
                ->route('admin.registrations.index')
                ->with('status', 'Akun Admin Supabase berhasil dibuat dan otomatis login!');
        }

        return redirect()
            ->route('auth.login')
            ->with('status', 'Akun berhasil didaftarkan! Silakan cek email verifikasi (jika Confirm Email aktif di Supabase) lalu login.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $token = (string) $request->session()->get('supabase_access_token', '');

        try {
            $this->supabase->signOut($token);
        } catch (RuntimeException) {
            // Proceed with local session cleanup even if remote sign-out fails.
        }

        $request->session()->forget([
            'supabase_access_token',
            'supabase_refresh_token',
            'supabase_user',
        ]);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('auth.login')
            ->with('status', 'Kamu telah logout dari Admin Portal.');
    }
}
