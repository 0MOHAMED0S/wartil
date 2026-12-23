<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Track extends Model
{
    protected $fillable = [
        'name',
        'target_group',
        'marketing_value',
        'description',
        'status',
        'icon',
    ];

    public function teacherApplications()
    {
        return $this->belongsToMany(
            Teacher_application::class,
            'teacher_application_tracks',
            'track_id',
            'teacher_application_id',
            'id',
            'id'
        );
    }

    // 🔥 هذه هي العلاقة المصححة والاحترافية
    public function teachers()
    {
        return $this->belongsToMany(
            Teacher::class,
            'teacher_application_tracks', // الجدول الوسيط (Pivot Table)
            'track_id',                   // المفتاح الأجنبي للمسار في الجدول الوسيط
            'teacher_application_id',     // المفتاح الأجنبي في الجدول الوسيط الذي يربط بالمعلم
            'id',                         // المفتاح المحلي في جدول المسارات (tracks)
            'teacher_application_id'      // المفتاح المحلي في جدول المعلمين (teachers) الذي يطابق الجدول الوسيط
        );
    }

    /**
     * Eligible student-facing teachers assigned to this track:
     * non-soft-deleted Teacher profile, active User, and approved Teacher_application.
     */
    public function approvedTeachers()
    {
        return $this->teachers()
            ->whereHas('user')
            ->whereHas('application', function ($query) {
                $query->where('status', 'approved');
            });
    }
}
