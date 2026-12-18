<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function showLoginForm()
    {
        if (Auth::guard('web')->check() && Auth::guard('web')->user()?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return view('dashboard.login');
    }

    public function login(AdminLoginRequest $request)
    {
        if (Auth::guard('web')->check() && Auth::guard('web')->user()?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors([
                    'email' => "تم تجاوز عدد محاولات الدخول المسموحة. يرجى المحاولة بعد {$seconds} ثانية.",
                ])
                ->onlyInput('email', 'remember');
        }

        $credentials = [
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'role' => 'admin',
        ];

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withErrors([
                    'email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة',
                ])
                ->onlyInput('email', 'remember');
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        return redirect()
            ->intended(route('admin.dashboard'))
            ->with('success', 'مرحباً بك في لوحة التحكم');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('success', 'تم تسجيل الخروج بنجاح');
    }

    private function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower((string) $request->input('email')).'|'.$request->ip());
    }
}
