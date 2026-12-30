<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'privacy_agree',
        'parent_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /* =======================
        Role Helpers (Clean)
    ======================== */

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isSupervisor(): bool
    {
        return $this->role === 'supervisor';
    }

    public function supervisorProfile()
    {
        return $this->hasOne(Supervisor::class, 'user_id');
    }

    public function teacherProfile()
    {
        return $this->hasOne(Teacher::class, 'user_id');
    }

    public function studentProfile()
    {
        return $this->hasOne(Student::class);
    }

    public function teacherApplication()
    {
        return $this->hasOneThrough(Teacher_application::class, Teacher::class, 'user_id', 'id', 'id', 'teacher_application_id');
    }

    public function packages()
    {
        return $this->hasMany(UserPackage::class);
    }

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function dependents()
    {
        return $this->hasMany(User::class, 'parent_id');
    }

    public function accountOwner()
    {
        return $this->parent_id ? (User::find($this->parent_id) ?? $this) : $this;
    }

    public function student()
    {
        return $this->hasOne(Student::class);
    }

    public function teacher()
    {
        return $this->hasOne(Teacher::class, 'user_id');
    }

    public function country()
    {
        return $this->hasOneThrough(
            Country::class,
            Student::class,
            'user_id',    // Foreign key on Student table
            'id',         // Foreign key on Country table
            'id',         // Local key on User table
            'country_id'  // Local key on Student table
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'privacy_agree' => 'boolean',
        ];
    }

    public function callSessions()
    {
        return $this->hasMany(CallSession::class, 'student_id');
    }

    public function slotBookings()
    {
        return $this->hasMany(SlotBooking::class, 'user_id');
    }

    public function deviceTokens()
    {
        return $this->hasMany(UserDeviceToken::class, 'user_id');
    }

    public function routeNotificationForOneSignal()
    {
        return ['include_external_user_ids' => [(string) $this->id]];
    }

    /**
     * Revoke all Sanctum API tokens and clear/deactivate any stored push & VoIP tokens for this user.
     */
    public function revokeActiveSessionsAndPushTokens(): void
    {
        DB::transaction(function () {
            $this->tokens()->delete();
            TeacherVoipToken::clearForUser($this);

            if (Schema::hasTable('user_device_tokens')) {
                UserDeviceToken::query()
                    ->where('user_id', $this->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }
        });
    }

    /**
     * Enforce single-device ("Last Login Wins") authentication by revoking all prior
     * API tokens and stored VoIP tokens before issuing a fresh Sanctum access token.
     */
    public function issueSingleDeviceToken(string $tokenName): string
    {
        return DB::transaction(function () use ($tokenName) {
            $this->revokeActiveSessionsAndPushTokens();

            return $this->createToken($tokenName)->plainTextToken;
        });
    }
}
