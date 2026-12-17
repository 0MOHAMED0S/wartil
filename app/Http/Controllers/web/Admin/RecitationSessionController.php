<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\RecitationSession;
use App\Models\Teacher;
use App\Services\AgoraService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class RecitationSessionController extends Controller
{
    public function create() // يفضل تسميتها index لأنها تعرض الجدول
    {
        // 1. جلب جميع المعلمين مع بياناتهم لتعبئة الـ Select2 في المودال
        $teachers = Teacher::with(['user', 'tracks'])->get();

        // 2. جلب كل الجلسات مع بيانات المعلم (بما في ذلك المحذوفين ناعماً) والطلاب الحاضرين
        $sessions = RecitationSession::with([
            'teacher' => fn ($query) => $query->withTrashed()->with([
                'user' => fn ($userQuery) => $userQuery->withTrashed(),
            ]),
            'students.student' => fn ($userQuery) => $userQuery->withTrashed(),
        ])
            ->latest()
            ->get();

        // 3. إرجاع الواجهة
        return view('dashboard.sessions', compact('teachers', 'sessions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'teacher_id' => 'required|exists:teachers,id',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'max_participants' => 'required|integer|min:1',
            'is_recorded' => 'sometimes|boolean',
        ]);

        try {
            $start = Carbon::parse($validated['start_at']);
            $end = Carbon::parse($validated['end_at']);

            $validated['duration_minutes'] = (int) $start->diffInMinutes($end);
            $validated['created_by'] = auth()->id();
            $validated['status'] = RecitationSession::STATUS_SCHEDULED;
            $validated['is_recorded'] = array_key_exists('is_recorded', $validated)
                ? (bool) $validated['is_recorded']
                : true;
            $validated['channel_name'] = 'recitation_'.bin2hex(random_bytes(6));

            RecitationSession::create($validated);

            return back()->with('success', 'تم جدولة الجلسة بنجاح.');
        } catch (\Throwable $e) {
            Log::error('Failed to store recitation session: '.$e->getMessage());

            return back()->withInput()->with('error', 'حدث خطأ أثناء الحفظ، يرجى المحاولة مرة أخرى.');
        }
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'teacher_id' => 'required|exists:teachers,id',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'max_participants' => 'required|integer|min:1',
            'is_recorded' => 'sometimes|boolean',
        ]);

        try {
            $session = RecitationSession::findOrFail($id);

            if ($session->status === RecitationSession::STATUS_LIVE) {
                if ((int) $validated['teacher_id'] !== (int) $session->teacher_id) {
                    return back()->withInput()->with('error', 'لا يمكن تغيير المعلم أثناء تشغيل الجلسة المباشرة.');
                }

                unset($validated['is_recorded']);
            } elseif (array_key_exists('is_recorded', $validated)) {
                $validated['is_recorded'] = (bool) $validated['is_recorded'];
            }

            $start = Carbon::parse($validated['start_at']);
            $end = Carbon::parse($validated['end_at']);

            $validated['duration_minutes'] = (int) $start->diffInMinutes($end);

            if ($session->status !== RecitationSession::STATUS_LIVE && ! AgoraService::isValidChannelName($session->channel_name)) {
                $validated['channel_name'] = 'recitation_'.bin2hex(random_bytes(6));
            }

            $session->update($validated);

            return back()->with('success', 'تم تحديث بيانات الجلسة بنجاح.');
        } catch (\Throwable $e) {
            Log::error('Failed to update recitation session: '.$e->getMessage());

            return back()->withInput()->with('error', 'حدث خطأ أثناء التحديث.');
        }
    }

    public function destroy($id)
    {
        try {
            $session = RecitationSession::findOrFail($id);

            if ($session->status === RecitationSession::STATUS_LIVE) {
                return back()->with('error', 'لا يمكن حذف جلسة مباشرة قيد التشغيل حالياً. يرجى إنهاؤها أولاً.');
            }

            $session->delete();

            return back()->with('success', 'تم حذف الجلسة نهائياً.');
        } catch (\Throwable $e) {
            Log::error('Failed to delete recitation session: '.$e->getMessage());

            return back()->with('error', 'حدث خطأ أثناء محاولة الحذف.');
        }
    }
}
