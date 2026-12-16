<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TeacherVoipToken extends Model
{
    protected $fillable = [
        'teacher_id',
        'user_id',
        'token',
        'platform',
        'environment',
        'bundle_id',
        'device_id',
        'last_used_at',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Remove all stored VoIP tokens belonging to the given user (and their teacher profile, if any)
     * without mutating the user's loaded Eloquent relations.
     */
    public static function clearForUser(User $user): int
    {
        if (! Schema::hasTable('teacher_voip_tokens')) {
            return 0;
        }

        $teacherId = null;
        if ($user->relationLoaded('teacherProfile') && $user->teacherProfile) {
            $teacherId = $user->teacherProfile->id;
        } elseif ($user->relationLoaded('teacher') && $user->teacher) {
            $teacherId = $user->teacher->id;
        } elseif (Schema::hasTable('teachers')) {
            $teacherId = Teacher::withTrashed()
                ->where('user_id', $user->id)
                ->value('id');
        }

        return self::where(function ($query) use ($user, $teacherId) {
            $query->where('user_id', $user->id);

            if ($teacherId !== null) {
                $query->orWhere('teacher_id', $teacherId);
            }
        })->delete();
    }

    /**
     * Register a single exclusive VoIP token for a teacher, removing any previous device tokens
     * owned by this teacher/user and reassigning the physical token if another account held it.
     */
    public static function registerExclusive(
        Teacher $teacher,
        User $user,
        string $normalizedToken,
        array $attributes = []
    ): self {
        return DB::transaction(function () use ($teacher, $user, $normalizedToken, $attributes) {
            self::where(function ($query) use ($teacher, $user) {
                $query->where('teacher_id', $teacher->id)
                    ->orWhere('user_id', $user->id);
            })
                ->where('token', '!=', $normalizedToken)
                ->delete();

            return self::updateOrCreate(
                ['token' => $normalizedToken],
                array_merge($attributes, [
                    'teacher_id' => $teacher->id,
                    'user_id' => $user->id,
                ])
            );
        });
    }
}
