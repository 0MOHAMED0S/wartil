<?php

namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class OtpService
{
    /**
     * Issue an OTP with atomic locking, dedicated cooldown checks, rate limiting, and post-commit email delivery.
     *
     * @param  callable(string): Mailable  $buildMailable
     */
    public function issueOtp(
        string $rawEmail,
        string $purpose,
        string $ip,
        callable $buildMailable,
        array $options = []
    ): array {
        $email = OtpCode::normalizeEmail($rawEmail);
        $cooldownSeconds = (int) config('otp.resend_cooldown_seconds', 60);
        $expiryMinutes = (int) config('otp.expiry_minutes', 10);
        $maxHourly = (int) config('otp.max_hourly_requests', 5);
        $maxHourlyIp = (int) config('otp.max_hourly_ip_requests', 30);
        $lockSeconds = (int) config('otp.lock_seconds', 15);

        $registrationToken = $options['registration_token'] ?? null;
        $forceResend = (bool) ($options['force_resend'] ?? false);

        $lock = Cache::lock($this->sendLockKey($purpose, $email), $lockSeconds);

        if (! $lock->get()) {
            $existing = OtpCode::where('email', $email)->where('purpose', $purpose)->first();
            $remaining = $existing ? $existing->remainingCooldownSeconds(Carbon::now(), $cooldownSeconds) : 0;

            return [
                'outcome' => 'cooldown',
                'http_status' => 429,
                'message' => 'طلب إرسال رمز التحقق قيد التنفيذ حالياً. يرجى الانتظار قليلاً.',
                'remaining_seconds' => $remaining > 0 ? $remaining : $cooldownSeconds,
            ];
        }

        try {
            // Normalize to second precision to match MySQL/SQLite TIMESTAMP column storage
            $now = Carbon::now()->startOfSecond();
            $emailKey = $this->hourlyEmailKey($purpose, $email);
            $ipEmailKey = $this->hourlyIpEmailKey($purpose, $ip, $email);
            $ipKey = $this->hourlyIpKey($purpose, $ip);

            $txResult = DB::transaction(function () use (
                $email,
                $purpose,
                $now,
                $cooldownSeconds,
                $expiryMinutes,
                $maxHourly,
                $maxHourlyIp,
                $emailKey,
                $ipEmailKey,
                $ipKey,
                $registrationToken,
                $forceResend
            ) {
                $record = OtpCode::where('email', $email)
                    ->where('purpose', $purpose)
                    ->lockForUpdate()
                    ->first();

                $previousSnapshot = $record ? $record->getAttributes() : null;

                // If email already holds an active, unconsumed registration verification session,
                // let the user resume directly without issuing or emailing another OTP.
                if ($purpose === OtpCode::PURPOSE_REGISTRATION && ! $forceResend && $record && $record->hasActiveRegistrationSession($now)) {
                    if ($registrationToken !== null && ! $record->matchesRegistrationToken($registrationToken)) {
                        return [
                            'outcome' => 'invalid_registration_token',
                            'http_status' => 403,
                            'message' => 'رمز استكمال التسجيل غير صالح أو لا يطابق هذا البريد الإلكتروني.',
                            'requires_otp' => true,
                        ];
                    }

                    return [
                        'outcome' => 'already_verified',
                        'http_status' => 200,
                        'message' => 'تم التحقق من البريد الإلكتروني مسبقاً. يمكنك متابعة التسجيل دون طلب رمز جديد.',
                        'already_verified' => true,
                        'can_resume' => true,
                        'otp_sent' => false,
                        'requires_registration_token' => $registrationToken === null,
                        'registration_expires_at' => $record->registration_expires_at?->toIso8601String(),
                        'remaining_seconds' => $record->remainingRegistrationSessionSeconds($now),
                    ];
                }

                if ($record) {
                    $remainingCooldown = $record->remainingCooldownSeconds($now, $cooldownSeconds);
                    if ($remainingCooldown > 0) {
                        return [
                            'outcome' => 'cooldown',
                            'http_status' => 429,
                            'message' => "يرجى الانتظار لمدة {$remainingCooldown} ثانية قبل طلب رمز جديد.",
                            'remaining_seconds' => $remainingCooldown,
                        ];
                    }
                }

                if (RateLimiter::tooManyAttempts($emailKey, $maxHourly)) {
                    $seconds = max(1, RateLimiter::availableIn($emailKey));

                    return [
                        'outcome' => 'rate_limited',
                        'http_status' => 429,
                        'message' => 'لقد تجاوزت الحد الأقصى للطلبات (5 طلبات في الساعة). يرجى المحاولة بعد '.ceil($seconds / 60).' دقيقة.',
                        'remaining_seconds' => $seconds,
                    ];
                }

                if (RateLimiter::tooManyAttempts($ipEmailKey, $maxHourly)) {
                    $seconds = max(1, RateLimiter::availableIn($ipEmailKey));

                    return [
                        'outcome' => 'rate_limited',
                        'http_status' => 429,
                        'message' => 'لقد تجاوزت الحد الأقصى للطلبات. يرجى المحاولة بعد '.ceil($seconds / 60).' دقيقة.',
                        'remaining_seconds' => $seconds,
                    ];
                }

                if (RateLimiter::tooManyAttempts($ipKey, $maxHourlyIp)) {
                    $seconds = max(1, RateLimiter::availableIn($ipKey));

                    return [
                        'outcome' => 'rate_limited',
                        'http_status' => 429,
                        'message' => 'لقد تجاوزت الحد الأقصى لعدد الطلبات من هذا العنوان. يرجى المحاولة لاحقاً.',
                        'remaining_seconds' => $seconds,
                    ];
                }

                $plainOtp = (string) random_int(1000, 9999);
                $expiresAt = $now->copy()->addMinutes($expiryMinutes);

                $payload = [
                    'email' => $email,
                    'purpose' => $purpose,
                    'otp' => null,
                    'otp_hash' => Hash::make($plainOtp),
                    'last_sent_at' => $now,
                    'expires_at' => $expiresAt,
                    'is_verified' => false,
                    'verification_attempts' => 0,
                    'verified_at' => null,
                    'registration_token_hash' => null,
                    'registration_expires_at' => null,
                    'registration_completed_at' => null,
                ];

                if ($record) {
                    $record->update($payload);
                } else {
                    $record = OtpCode::create($payload);
                }

                return [
                    'outcome' => 'ready_to_send',
                    'plain_otp' => $plainOtp,
                    'expires_at' => $expiresAt,
                    'previous_snapshot' => $previousSnapshot,
                ];
            });

            if ($txResult['outcome'] !== 'ready_to_send') {
                return $txResult;
            }

            // Deliver email strictly OUTSIDE the open database transaction
            try {
                $mailable = $buildMailable($txResult['plain_otp']);
                if (config('otp.queue_mail', false)) {
                    Mail::to($email)->queue($mailable);
                } else {
                    Mail::to($email)->send($mailable);
                }
            } catch (\Throwable $mailException) {
                $this->restoreAfterFailedDelivery($email, $purpose, $now, $txResult['previous_snapshot']);

                // Count repeated email failures against hourly caps to prevent SMTP abuse
                RateLimiter::hit($emailKey, 3600);
                RateLimiter::hit($ipEmailKey, 3600);
                RateLimiter::hit($ipKey, 3600);

                Log::error('Send OTP Mail Delivery Error', [
                    'email' => $email,
                    'purpose' => $purpose,
                    'ip' => $ip,
                    'error' => $mailException->getMessage(),
                ]);

                return [
                    'outcome' => 'delivery_failed',
                    'http_status' => 500,
                    'message' => 'فشل في إرسال رمز التحقق. حاول مرة أخرى لاحقاً.',
                ];
            }

            RateLimiter::hit($emailKey, 3600);
            RateLimiter::hit($ipEmailKey, 3600);
            RateLimiter::hit($ipKey, 3600);

            return [
                'outcome' => 'sent',
                'http_status' => 200,
                'message' => $purpose === OtpCode::PURPOSE_PASSWORD_RESET
                    ? 'تم إرسال رمز التحقق لإعادة تعيين كلمة المرور.'
                    : 'تم إرسال رمز التحقق بنجاح.',
                'expires_at' => $txResult['expires_at']->toIso8601String(),
                'cooldown_seconds' => $cooldownSeconds,
                'expiry_minutes' => $expiryMinutes,
            ];
        } catch (UniqueConstraintViolationException $e) {
            return [
                'outcome' => 'cooldown',
                'http_status' => 429,
                'message' => 'طلب إرسال رمز التحقق قيد التنفيذ حالياً. يرجى الانتظار قليلاً.',
                'remaining_seconds' => $cooldownSeconds,
            ];
        } finally {
            $lock->release();
        }
    }

    /**
     * Verify an OTP against its hashed value and issue a cryptographically random session token if valid.
     */
    public function verifyOtp(string $rawEmail, string $rawOtp, string $purpose, string $ip): array
    {
        $email = OtpCode::normalizeEmail($rawEmail);
        $otp = trim($rawOtp);
        $maxAttempts = (int) config('otp.max_verify_attempts', 5);
        $sessionTtlMinutes = $purpose === OtpCode::PURPOSE_PASSWORD_RESET
            ? (int) config('otp.password_reset_session_ttl_minutes', 30)
            : (int) config('otp.registration_session_ttl_minutes', 45);

        $ipVerifyKey = $this->verifyIpKey($purpose, $ip, $email);
        $lock = Cache::lock($this->verifyLockKey($purpose, $email), 10);

        if (! $lock->get()) {
            return [
                'outcome' => 'rate_limited',
                'http_status' => 429,
                'message' => 'جاري التحقق من الرمز حالياً. يرجى المحاولة بعد لحظات.',
                'remaining_seconds' => 1,
            ];
        }

        try {
            return DB::transaction(function () use ($email, $otp, $purpose, $maxAttempts, $sessionTtlMinutes, $ipVerifyKey) {
                $now = Carbon::now();

                if (RateLimiter::tooManyAttempts($ipVerifyKey, $maxAttempts)) {
                    $seconds = max(1, RateLimiter::availableIn($ipVerifyKey));

                    return [
                        'outcome' => 'rate_limited',
                        'http_status' => 429,
                        'message' => 'محاولات خاطئة كثيرة. يرجى المحاولة بعد '.ceil($seconds / 60).' دقيقة.',
                        'remaining_seconds' => $seconds,
                    ];
                }

                $record = OtpCode::where('email', $email)
                    ->where('purpose', $purpose)
                    ->lockForUpdate()
                    ->first();

                if (! $record || $record->is_verified) {
                    RateLimiter::hit($ipVerifyKey, 600);

                    return [
                        'outcome' => 'invalid',
                        'http_status' => 400,
                        'message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية.',
                    ];
                }

                if ($record->verification_attempts >= $maxAttempts) {
                    $seconds = max(60, RateLimiter::availableIn($ipVerifyKey) ?: 600);

                    return [
                        'outcome' => 'rate_limited',
                        'http_status' => 429,
                        'message' => 'محاولات خاطئة كثيرة. يرجى طلب رمز تحقق جديد.',
                        'remaining_seconds' => $seconds,
                    ];
                }

                if ($record->isOtpExpired($now)) {
                    RateLimiter::hit($ipVerifyKey, 600);
                    $record->update([
                        'otp' => null,
                        'otp_hash' => null,
                        'verification_attempts' => $record->verification_attempts + 1,
                    ]);

                    return [
                        'outcome' => 'expired',
                        'http_status' => 400,
                        'message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية.',
                    ];
                }

                $matches = $this->otpMatchesRecord($record, $otp);
                if (! $matches) {
                    RateLimiter::hit($ipVerifyKey, 600);
                    $record->increment('verification_attempts');

                    return [
                        'outcome' => 'invalid',
                        'http_status' => 400,
                        'message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية.',
                    ];
                }

                RateLimiter::clear($ipVerifyKey);

                $plainToken = bin2hex(random_bytes(32));
                $registrationExpiresAt = $now->copy()->addMinutes($sessionTtlMinutes);

                $record->update([
                    'otp' => null,
                    'otp_hash' => null,
                    'is_verified' => true,
                    'verification_attempts' => 0,
                    'verified_at' => $now,
                    'registration_token_hash' => hash('sha256', $plainToken),
                    'registration_expires_at' => $registrationExpiresAt,
                    'registration_completed_at' => null,
                ]);

                return [
                    'outcome' => 'verified',
                    'http_status' => 200,
                    'message' => 'تم التحقق من رمز التأكيد بنجاح.',
                    'email' => $email,
                    'registration_token' => $plainToken,
                    'registration_expires_at' => $registrationExpiresAt->toIso8601String(),
                    'registration_expires_in_seconds' => $sessionTtlMinutes * 60,
                ];
            });
        } finally {
            $lock->release();
        }
    }

    /**
     * Validate a stored registration token so incomplete registration can resume without resending OTP.
     */
    public function resumeRegistration(string $rawEmail, string $plainToken, string $ip): array
    {
        $email = OtpCode::normalizeEmail($rawEmail);
        $maxAttempts = (int) config('otp.max_complete_attempts', 10);
        $resumeKey = $this->completeKey($ip, $email);
        $resumeEmailKey = $this->completeEmailKey($email);

        if (RateLimiter::tooManyAttempts($resumeKey, $maxAttempts) || RateLimiter::tooManyAttempts($resumeEmailKey, $maxAttempts)) {
            $seconds = max(RateLimiter::availableIn($resumeKey), RateLimiter::availableIn($resumeEmailKey), 1);

            return [
                'outcome' => 'rate_limited',
                'http_status' => 429,
                'message' => 'محاولات كثيرة غير صالحة. يرجى المحاولة لاحقاً.',
                'remaining_seconds' => $seconds,
            ];
        }

        if (User::where('email', $email)->exists()) {
            return [
                'outcome' => 'already_registered',
                'http_status' => 409,
                'message' => 'هذا البريد الإلكتروني مسجل بالفعل. يرجى تسجيل الدخول.',
                'already_registered' => true,
                'action' => 'login',
            ];
        }

        $now = Carbon::now();
        $record = OtpCode::where('email', $email)
            ->where('purpose', OtpCode::PURPOSE_REGISTRATION)
            ->first();

        if (! $record || ! $record->hasActiveRegistrationSession($now) || ! $record->matchesRegistrationToken($plainToken)) {
            RateLimiter::hit($resumeKey, 900);
            RateLimiter::hit($resumeEmailKey, 900);

            return [
                'outcome' => 'invalid',
                'http_status' => 403,
                'message' => 'جلسة التحقق غير صالحة أو منتهية الصلاحية. يرجى إعادة التحقق بالرمز.',
                'requires_otp' => true,
            ];
        }

        RateLimiter::clear($resumeKey);
        RateLimiter::clear($resumeEmailKey);

        return [
            'outcome' => 'resumable',
            'http_status' => 200,
            'message' => 'تم تأكيد البريد الإلكتروني مسبقاً. يمكنك متابعة التسجيل.',
            'email' => $email,
            'can_resume' => true,
            'already_verified' => true,
            'registration_expires_at' => $record->registration_expires_at?->toIso8601String(),
            'remaining_seconds' => $record->remainingRegistrationSessionSeconds($now),
        ];
    }

    /**
     * Validate and atomically consume the registration session inside an enclosing DB transaction.
     */
    public function consumeRegistrationSession(string $rawEmail, ?string $plainToken, string $ip, string $purpose = OtpCode::PURPOSE_REGISTRATION): array
    {
        $email = OtpCode::normalizeEmail($rawEmail);
        $maxAttempts = (int) config('otp.max_complete_attempts', 10);
        $completeKey = $this->completeKey($ip, $email);
        $completeEmailKey = $this->completeEmailKey($email);

        if (RateLimiter::tooManyAttempts($completeKey, $maxAttempts) || RateLimiter::tooManyAttempts($completeEmailKey, $maxAttempts)) {
            $seconds = max(RateLimiter::availableIn($completeKey), RateLimiter::availableIn($completeEmailKey), 1);

            return [
                'ok' => false,
                'http_status' => 429,
                'message' => 'محاولات كثيرة غير صالحة. يرجى المحاولة لاحقاً.',
                'remaining_seconds' => $seconds,
            ];
        }

        $now = Carbon::now();
        $record = OtpCode::where('email', $email)
            ->where('purpose', $purpose)
            ->lockForUpdate()
            ->first();

        if ($purpose === OtpCode::PURPOSE_REGISTRATION) {
            $isValid = $record
                && $record->hasActiveRegistrationSession($now)
                && $record->matchesRegistrationToken($plainToken);
        } else {
            // Dependent registration allows verified unconsumed sessions within TTL
            $isValid = $record
                && $record->is_verified
                && $record->registration_completed_at === null
                && ($record->registration_expires_at === null || $record->registration_expires_at->greaterThan($now))
                && ($plainToken === null || $record->matchesRegistrationToken($plainToken));
        }

        if (! $isValid) {
            RateLimiter::hit($completeKey, 900);
            RateLimiter::hit($completeEmailKey, 900);

            return [
                'ok' => false,
                'http_status' => 403,
                'requires_otp' => true,
                'message' => 'لم يتم تأكيد البريد الإلكتروني أو انتهت صلاحية جلسة التحقق. يرجى إدخال رمز التحقق أولاً.',
            ];
        }

        RateLimiter::clear($completeKey);
        RateLimiter::clear($completeEmailKey);

        $record->update([
            'otp' => null,
            'otp_hash' => null,
            'registration_token_hash' => null,
            'registration_completed_at' => $now,
        ]);

        return [
            'ok' => true,
            'record' => $record,
        ];
    }

    private function otpMatchesRecord(OtpCode $record, string $otp): bool
    {
        if ($record->otp_hash !== null) {
            return Hash::check($otp, $record->otp_hash);
        }

        return $record->otp !== null && hash_equals((string) $record->otp, $otp);
    }

    private function restoreAfterFailedDelivery(string $email, string $purpose, Carbon $issuedAt, ?array $previousSnapshot): void
    {
        DB::transaction(function () use ($email, $purpose, $issuedAt, $previousSnapshot) {
            $current = OtpCode::where('email', $email)
                ->where('purpose', $purpose)
                ->lockForUpdate()
                ->first();

            if (! $current) {
                return;
            }

            // Only roll back the row written by this failed attempt
            if ($current->last_sent_at && $current->last_sent_at->timestamp !== $issuedAt->timestamp) {
                return;
            }

            if ($previousSnapshot === null) {
                $current->delete();

                return;
            }

            DB::table('otp_codes')
                ->where('id', $current->id)
                ->update([
                    'otp' => $previousSnapshot['otp'] ?? null,
                    'otp_hash' => $previousSnapshot['otp_hash'] ?? null,
                    'last_sent_at' => $previousSnapshot['last_sent_at'] ?? null,
                    'expires_at' => $previousSnapshot['expires_at'] ?? $current->expires_at,
                    'is_verified' => $previousSnapshot['is_verified'] ?? false,
                    'verification_attempts' => $previousSnapshot['verification_attempts'] ?? 0,
                    'verified_at' => $previousSnapshot['verified_at'] ?? null,
                    'registration_token_hash' => $previousSnapshot['registration_token_hash'] ?? null,
                    'registration_expires_at' => $previousSnapshot['registration_expires_at'] ?? null,
                    'registration_completed_at' => $previousSnapshot['registration_completed_at'] ?? null,
                    'updated_at' => $previousSnapshot['updated_at'] ?? now(),
                ]);
        });
    }

    private function sendLockKey(string $purpose, string $email): string
    {
        return "otp_send_lock:{$purpose}:".sha1($email);
    }

    private function verifyLockKey(string $purpose, string $email): string
    {
        return "otp_verify_lock:{$purpose}:".sha1($email);
    }

    private function hourlyEmailKey(string $purpose, string $email): string
    {
        return "otp_hourly_email:{$purpose}:".sha1($email);
    }

    private function hourlyIpEmailKey(string $purpose, string $ip, string $email): string
    {
        return "otp_hourly_ip_email:{$purpose}:".sha1($ip.'|'.$email);
    }

    private function hourlyIpKey(string $purpose, string $ip): string
    {
        return "otp_hourly_ip:{$purpose}:".sha1($ip);
    }

    private function verifyIpKey(string $purpose, string $ip, string $email): string
    {
        return "otp_check_attempts:{$purpose}:".sha1($ip.'|'.$email);
    }

    private function completeKey(string $ip, string $email): string
    {
        return 'otp_complete_attempts:'.sha1($ip.'|'.$email);
    }

    private function completeEmailKey(string $email): string
    {
        return 'otp_complete_email_attempts:'.sha1($email);
    }
}
