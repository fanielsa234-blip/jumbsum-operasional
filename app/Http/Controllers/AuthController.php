<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class AuthController extends Controller
{
    /**
     * Display the login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Handle an authentication attempt with rate limiting and active-account checks.
     */
    public function login(Request $request): RedirectResponse
    {
        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $minutes = intdiv($seconds, 60);
            $remainingSeconds = $seconds % 60;

            return back()
                ->withInput($request->only('login'))
                ->withErrors([
                    'login' => "Terlalu banyak percobaan login yang gagal. Akun diblokir sementara selama {$minutes} menit {$remainingSeconds} detik.",
                ]);
        }

        $loginInput = trim((string) $request->input('login', ''));
        $isEmail = str_contains($loginInput, '@');

        $validated = $request->validate(
            [
                'login' => $isEmail
                    ? ['required', 'string', 'email']
                    : ['required', 'string', 'regex:/^[a-z0-9]+$/'],
                'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
            ],
            [
                'login.required' => 'Email atau username wajib diisi.',
                'login.email' => 'Format email tidak valid.',
                'login.regex' => 'Username hanya boleh berisi huruf kecil dan angka tanpa spasi.',
                'password.required' => 'Kata sandi wajib diisi.',
                'password.min' => 'Kata sandi minimal 8 karakter.',
                'password.regex' => 'Kata sandi harus merupakan kombinasi huruf dan angka.',
            ]
        );

        $identifier = Str::lower(trim($validated['login']));
        $field = str_contains($identifier, '@') ? 'email' : 'username';

        $user = User::where($field, $identifier)->first();

        if ($user && password_get_info($user->password)['algoName'] !== 'bcrypt') {
            return back()
                ->withInput($request->only('login'))
                ->withErrors([
                    'login' => 'Format password di database belum menggunakan hash Bcrypt. Jalankan hash ulang password atau hubungi Admin.',
                ]);
        }

        $passwordMatches = false;

        if ($user) {
            try {
                $passwordMatches = Hash::check($validated['password'], $user->password);
            } catch (RuntimeException) {
                $passwordMatches = false;
            }
        }

        if (! $user || ! $passwordMatches) {
            RateLimiter::hit($throttleKey, 15 * 60);

            if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
                return back()
                    ->withInput($request->only('login'))
                    ->withErrors([
                        'login' => 'Login gagal 5 kali berturut-turut. Silakan coba lagi setelah 15 menit.',
                    ]);
            }

            return back()
                ->withInput($request->only('login'))
                ->withErrors([
                    'login' => 'Email/username atau kata sandi yang Anda masukkan salah.',
                ]);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors([
                    'login' => 'Akun Anda sedang nonaktif. Silakan hubungi Admin untuk mengaktifkan kembali.',
                ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()
            ->intended(route('dashboard'))
            ->with('success', 'Login berhasil. Selamat datang, '.$user->name.'!');
    }

    /**
     * Log the user out and invalidate the current session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah keluar dari sistem.');
    }

    /**
     * Build a unique rate limiter key for the login attempt.
     */
    protected function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower(trim((string) $request->input('login'))).'|'.$request->ip());
    }
}
