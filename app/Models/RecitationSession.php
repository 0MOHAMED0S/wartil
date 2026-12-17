<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecitationSession extends Model
{
    protected $fillable = [
        'title',
        'description',
        'teacher_id',
        'start_at',
        'end_at',
        'duration_minutes',
        'max_participants',
        'created_by',
        'channel_name',
        'status',
        'actual_started_at',
        'is_teacher_joined',
        'is_recorded',
        'agora_resource_id',
        'agora_sid',
        'recording_url',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'actual_started_at' => 'datetime',
        'is_recorded' => 'boolean',
        'is_teacher_joined' => 'boolean',
        'duration_minutes' => 'integer',
        'max_participants' => 'integer',
    ];

    const STATUS_SCHEDULED = 'scheduled';

    const STATUS_LIVE = 'live';

    const STATUS_ENDED = 'ended';

    // public function teacher()
    // {
    //     return $this->belongsTo(Teacher::class);
    // }
    public function attendees()
    {
        // الربط مع موديل حضور الطلاب باستخدام المفتاح الأجنبي الصحيح
        return $this->hasMany(Session_student::class, 'recitation_session_id');
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function students()
    {
        return $this->hasMany(Session_student::class, 'recitation_session_id');
    }
}
