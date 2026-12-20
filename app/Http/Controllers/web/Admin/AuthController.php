<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLoginRequest;
use App\Models\User;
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
        if ($this->hasActiveDashboardSession()) {
            return redirect()->route('admin.dashboard');
        }

        return view('dashboard.login');
    }

    public function login(AdminLoginRequest $request)
    {
        if ($this->hasActiveDashboardSession()) {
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
        ];

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withErrors([
                    'email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة',
                ])
                ->onlyInput('email', 'remember');
        }

        /** @var User $user */
        $user = Auth::guard('web')->user();

        if ($user->role === 'admin') {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()
                ->intended(route('admin.dashboard'))
                ->with('success', 'مرحباً بك في لوحة التحكم');
        }

        if ($user->role === 'supervisor') {
            $supervisor = $user->supervisorProfile()->first();

            if (! $supervisor || ! $supervisor->isActive()) {
                Auth::guard('web')->logout();
                RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

                return back()
                    ->withErrors([
                        'email' => 'حسابك غير مفعّل أو تم إيقافه، يرجى التواصل مع الإدارة.',
                    ])
                    ->onlyInput('email', 'remember');
            }

            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            $supervisor->forceFill(['last_login_at' => now()])->save();

            return redirect()
                ->intended(route('admin.dashboard'))
                ->with('success', 'مرحباً بك في لوحة التحكم');
        }

        // Reject student/teacher or other non-dashboard accounts without leaking role info
        Auth::guard('web')->logout();
        RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

        return back()
            ->withErrors([
                'email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة',
            ])
            ->onlyInput('email', 'remember');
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

    private function hasActiveDashboardSession(): bool
    {
        if (! Auth::guard('web')->check()) {
            return false;
        }

        $user = Auth::guard('web')->user();

        if ($user?->role === 'admin') {
            return true;
        }

        if ($user?->role === 'supervisor') {
            $supervisor = $user->supervisorProfile()->first();

            return $supervisor !== null && $supervisor->isActive();
        }

        return false;
    }

    private function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower((string) $request->input('email')).'|'.$request->ip());
    }
}
