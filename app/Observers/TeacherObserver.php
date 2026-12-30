<?php

namespace App\Observers;

use App\Models\Teacher;
use App\Models\TeacherOnlineLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class TeacherObserver
{
    public function created(Teacher $teacher): void
    {
        if (! $teacher->is_online) {
            return;
        }

        $this->openOnlineLog($teacher);
    }

    public function updated(Teacher $teacher): void
    {
        if (! $teacher->wasChanged('is_online')) {
            return;
        }

        if ((bool) $teacher->is_online) {
            $this->openOnlineLog($teacher);
        } else {
            $this->closeOpenLogs($teacher);
        }
    }

    public function deleted(Teacher $teacher): void
    {
        $this->closeOpenLogs($teacher);
    }

    private function openOnlineLog(Teacher $teacher): void
    {
        try {
            if (! Schema::hasTable('teacher_online_logs')) {
                return;
            }

            $now = Carbon::now();

            // Close any stray open log before starting a new availability session
            $this->closeOpenLogs($teacher, $now);

            TeacherOnlineLog::create([
                'teacher_id' => $teacher->id,
                'started_at' => $now,
                'ended_at' => null,
                'duration_seconds' => 0,
            ]);
        } catch (\Throwable $e) {
            Log::warning('TeacherObserver failed to open online log: '.$e->getMessage(), [
                'teacher_id' => $teacher->id,
            ]);
        }
    }

    private function closeOpenLogs(Teacher $teacher, ?Carbon $closedAt = null): void
    {
        try {
            if (! Schema::hasTable('teacher_online_logs')) {
                return;
            }

            $now = $closedAt ?? Carbon::now();

            $openLogs = TeacherOnlineLog::query()
                ->where('teacher_id', $teacher->id)
                ->whereNull('ended_at')
                ->get();

            foreach ($openLogs as $log) {
                $seconds = $log->started_at
                    ? max(0, (int) $log->started_at->diffInSeconds($now, false))
                    : 0;

                $log->update([
                    'ended_at' => $now,
                    'duration_seconds' => $seconds,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('TeacherObserver failed to close online log: '.$e->getMessage(), [
                'teacher_id' => $teacher->id,
            ]);
        }
    }
}

