<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class OtpCode extends Model
{
    public const PURPOSE_REGISTRATION = 'registration';

    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    public const PURPOSE_DEPENDENT_REGISTRATION = 'dependent_registration';

    protected $fillable = [
        'email',
        'purpose',
        'otp',
        'otp_hash',
        'last_sent_at',
        'expires_at',
        'is_verified',
        'verification_attempts',
        'verified_at',
        'registration_token_hash',
        'registration_expires_at',
        'registration_completed_at',
    ];

    protected $hidden = [
        'otp',
        'otp_hash',
        'registration_token_hash',
    ];

    protected $casts = [
        'last_sent_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_verified' => 'boolean',
        'verification_attempts' => 'integer',
        'verified_at' => 'datetime',
        'registration_expires_at' => 'datetime',
        'registration_completed_at' => 'datetime',
    ];

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null ? self::normalizeEmail($value) : null,
        );
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email), 'UTF-8');
    }

    public function remainingCooldownSeconds(?Carbon $now = null, int $cooldownSeconds = 60): int
    {
        if (! $this->last_sent_at) {
            return 0;
        }

        $now ??= Carbon::now();
        $cooldownEndsAt = $this->last_sent_at->copy()->addSeconds($cooldownSeconds);
        $remainingMs = $now->diffInMilliseconds($cooldownEndsAt, false);

        if ($remainingMs <= 0) {
            return 0;
        }

        return max(1, (int) ceil($remainingMs / 1000));
    }

    public function isOtpExpired(?Carbon $now = null): bool
    {
        if (! $this->expires_at) {
            return true;
        }

        return $this->expires_at->lessThanOrEqualTo($now ?? Carbon::now());
    }

    public function hasActiveRegistrationSession(?Carbon $now = null): bool
    {
        if (! $this->is_verified || $this->registration_completed_at !== null || $this->registration_token_hash === null) {
            return false;
        }

        if (! $this->registration_expires_at) {
            return false;
        }

        return $this->registration_expires_at->greaterThan($now ?? Carbon::now());
    }

    public function remainingRegistrationSessionSeconds(?Carbon $now = null): int
    {
        if (! $this->registration_expires_at) {
            return 0;
        }

        $now ??= Carbon::now();
        $remainingMs = $now->diffInMilliseconds($this->registration_expires_at, false);

        if ($remainingMs <= 0) {
            return 0;
        }

        return max(1, (int) ceil($remainingMs / 1000));
    }

    public function matchesRegistrationToken(?string $plainToken): bool
    {
        if (! is_string($plainToken) || $plainToken === '' || ! $this->registration_token_hash) {
            return false;
        }

        return hash_equals($this->registration_token_hash, hash('sha256', $plainToken));
    }
}
