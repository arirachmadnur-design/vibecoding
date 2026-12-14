<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($validated['identifier']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'identifier' => ['Terlalu banyak percobaan login. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.'],
            ]);
        }

        $field = filter_var($validated['identifier'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $credentials = [
            $field => $validated['identifier'],
            'password' => $validated['password'],
        ];

        try {
            $authenticated = Auth::attempt($credentials, $request->boolean('remember'));
        } catch (\RuntimeException $e) {
            // Hash di database tidak dikenali (mis. data lama non-bcrypt).
            // Jangan tampilkan error 500; perlakukan sebagai kredensial salah.
            Log::warning('Login gagal: hash password tidak valid.', [
                'identifier' => $validated['identifier'],
            ]);

            $authenticated = false;
        }

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'identifier' => ['Username atau password salah.'],
            ]);
        }

        if (! Auth::user()->is_active) {
            // Batalkan sesi yang baru dibuat, tetapi jangan invalidate seluruh session
            // agar pesan error tetap ter-flash ke halaman login.
            Auth::logout();

            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'identifier' => ['Akun Anda dinonaktifkan. Hubungi admin koperasi.'],
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah logout.');
    }
}
