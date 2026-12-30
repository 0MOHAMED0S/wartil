<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(TeacherCategory::class, 'category_id');
    }

    public function slots()
    {
        return $this->hasMany(TeacherSlot::class);
    }

    public function tracks()
    {
        // هنا نقول لارفل: اجلب المسارات المرتبطة بالطلب (application) التابع لهذا المعلم
        return $this->belongsToMany(
            Track::class,
            'teacher_application_tracks',
            'teacher_application_id',
            'track_id',
            'teacher_application_id',
            'id'
        );
    }

    // Belongs to an Application (Form info)
    public function application()
    {
        // Make sure 'teacher_application_id' exists in your 'teachers' table
        return $this->belongsTo(Teacher_application::class, 'teacher_application_id');
    }

    public function withdrawalRequests()
    {
        return $this->hasMany(WithdrawalRequest::class);
    }

    public function voipTokens()
    {
        return $this->hasMany(TeacherVoipToken::class, 'teacher_id');
    }

    public function callSessions()
    {
        return $this->hasMany(CallSession::class, 'teacher_id');
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    public function onlineLogs()
    {
        return $this->hasMany(TeacherOnlineLog::class, 'teacher_id');
    }

    public function getAverageRatingAttribute()
    {
        if (array_key_exists('ratings_avg_rating', $this->attributes)) {
            return round((float) ($this->attributes['ratings_avg_rating'] ?? 0), 1) ?: 0;
        }

        return round((float) ($this->ratings()->avg('rating') ?? 0), 1) ?: 0;
    }

    // Add this to your $appends array to include it in API responses automatically
    protected $appends = ['average_rating'];
}
