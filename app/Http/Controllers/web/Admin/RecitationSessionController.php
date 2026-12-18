<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\RecitationSession;
use App\Models\Session_student;
use App\Models\Teacher;
use App\Services\AgoraService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class RecitationSessionController extends Controller
{
    private const ALLOWED_STATUS_FILTERS = ['live', 'upcoming', 'ended'];

    private const ALLOWED_PER_PAGE = [10, 15, 25, 50];

    public function create(Request $request)
    {
        $now = Carbon::now();

        // 1. Active teachers for Select2 & filter dropdown (with real photo URLs, zero N+1)
        $teachers = Teacher::with([
            'user:id,name,email',
            'tracks:id,name',
            'application:id,full_name,email,profile_photo_path',
        ])
            ->orderBy('id', 'asc')
            ->get()
            ->each(function (Teacher $teacher) {
                $rawPhoto = $teacher->getRawOriginal('profile_photo_path')
                    ?: $teacher->application?->getRawOriginal('profile_photo_path');
                $teacher->resolved_photo_url = $this->formatProfilePhotoUrl($rawPhoto);
            });

        // 2. Accurate SQL KPI Stats (zero N+1)
        $totalSessions = RecitationSession::count();
        $endedQuery = RecitationSession::query();
        $this->applyStatusFilter($endedQuery, 'ended', $now);
        $endedSessions = $endedQuery->count();

        $liveQuery = RecitationSession::query();
        $this->applyStatusFilter($liveQuery, 'live', $now);
        $liveSessions = $liveQuery->count();

        $upcomingQuery = RecitationSession::query();
        $this->applyStatusFilter($upcomingQuery, 'upcoming', $now);
        $upcomingSessions = $upcomingQuery->count();

        $recordedSessions = RecitationSession::query()
            ->whereNotNull('recording_url')
            ->where('recording_url', '!=', '')
            ->count();

        $totalAttendances = Session_student::count();

        $stats = [
            'total_sessions' => $totalSessions,
            'live_sessions' => $liveSessions,
            'upcoming_sessions' => $upcomingSessions,
            'ended_sessions' => $endedSessions,
            'recorded_sessions' => $recordedSessions,
            'total_attendances' => $totalAttendances,
        ];

        // 3. Server-Side Filtered Query with Soft-Delete Safe Eager Loading
        $query = RecitationSession::query()
            ->with([
                'teacher' => fn ($q) => $q->withTrashed()->with([
                    'user' => fn ($uq) => $uq->withTrashed(),
                    'application:id,full_name,email,profile_photo_path',
                ]),
                'students' => fn ($sq) => $sq->orderBy('joined_at', 'asc')->with([
                    'student' => fn ($uq) => $uq->withTrashed()->with([
                        'student' => fn ($pq) => $pq->withTrashed(),
                    ]),
                ]),
            ]);

        // Status filter
        $statusFilter = (string) $request->input('status', 'all');
        if (in_array($statusFilter, self::ALLOWED_STATUS_FILTERS, true)) {
            $this->applyStatusFilter($query, $statusFilter, $now);
        }

        // Recording filter
        $recordingFilter = (string) $request->input('recording', 'all');
        if ($recordingFilter === 'has_recording') {
            $query->whereNotNull('recording_url')->where('recording_url', '!=', '');
        } elseif ($recordingFilter === 'recording_enabled_no_file') {
            $query->where('is_recorded', true)
                ->where(function (Builder $q) {
                    $q->whereNull('recording_url')->orWhere('recording_url', '');
                });
        } elseif ($recordingFilter === 'not_recorded') {
            $query->where(function (Builder $q) {
                $q->where('is_recorded', false)->orWhereNull('is_recorded');
            });
        }

        // Teacher filter
        if ($request->filled('teacher_id') && $request->input('teacher_id') !== 'all') {
            $teacherId = (int) $request->input('teacher_id');
            if ($teacherId > 0) {
                $query->where('teacher_id', $teacherId);
            }
        }

        // Date range filter (start_at)
        if ($request->filled('from_date')) {
            $fromDate = trim((string) $request->input('from_date'));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate) === 1) {
                $query->whereRaw('DATE(start_at) >= ?', [$fromDate]);
            }
        }

        if ($request->filled('to_date')) {
            $toDate = trim((string) $request->input('to_date'));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate) === 1) {
                $query->whereRaw('DATE(start_at) <= ?', [$toDate]);
            }
        }

        // Search filter (#ID/ID, title, channel_name, teacher name/email)
        if ($request->filled('search')) {
            $rawSearch = trim((string) $request->input('search'));
            if ($rawSearch !== '') {
                $strippedNumeric = ltrim($rawSearch, '#');
                $isNumericId = ctype_digit($strippedNumeric) && (int) $strippedNumeric > 0;

                $query->where(function (Builder $q) use ($rawSearch, $strippedNumeric, $isNumericId) {
                    if ($isNumericId) {
                        $q->orWhere('recitation_sessions.id', (int) $strippedNumeric);
                    }

                    $q->orWhere('recitation_sessions.title', 'like', '%'.$rawSearch.'%')
                        ->orWhere('recitation_sessions.channel_name', 'like', '%'.$rawSearch.'%')
                        ->orWhereHas('teacher', function (Builder $tq) use ($rawSearch) {
                            $tq->withTrashed()->whereHas('user', function (Builder $uq) use ($rawSearch) {
                                $uq->withTrashed()->where(function (Builder $sub) use ($rawSearch) {
                                    $sub->where('name', 'like', '%'.$rawSearch.'%')
                                        ->orWhere('email', 'like', '%'.$rawSearch.'%');
                                });
                            });
                        });
                });
            }
        }

        // Clamped pagination
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, self::ALLOWED_PER_PAGE, true) ? $requestedPerPage : 15;

        $sessions = $query
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        // 4. Structured XSS-safe payload for current page (Desktop, Mobile, Edit, Delete, Attendees, Player)
        $sessionsPayload = [];

        foreach ($sessions->getCollection() as $session) {
            $computedStatus = $this->resolveComputedStatus($session, $now);
            $startAt = $session->start_at ? Carbon::parse($session->start_at) : null;
            $endAt = $session->end_at ? Carbon::parse($session->end_at) : null;
            $duration = (int) ($session->duration_minutes ?: (($startAt && $endAt) ? max(1, (int) $startAt->diffInMinutes($endAt)) : 0));

            $teacherModel = $session->teacher;
            $teacherUser = $teacherModel?->user;
            $teacherDeleted = ! $teacherModel
                || (method_exists($teacherModel, 'trashed') && $teacherModel->trashed())
                || ! $teacherUser
                || (method_exists($teacherUser, 'trashed') && $teacherUser->trashed());
            $teacherName = $teacherUser?->name
                ?? $teacherModel?->application?->name
                ?? 'معلم محذوف';
            $teacherEmail = $teacherUser?->email ?? '';
            $teacherRawPhoto = $teacherModel?->getRawOriginal('profile_photo_path')
                ?: $teacherModel?->application?->getRawOriginal('profile_photo_path');
            $teacherPhotoUrl = $this->formatProfilePhotoUrl($teacherRawPhoto);

            $recordingUrl = is_string($session->recording_url) && trim($session->recording_url) !== ''
                ? trim($session->recording_url)
                : null;
            $isRecorded = (bool) $session->is_recorded;
            $recordingState = $recordingUrl
                ? 'available'
                : ($isRecorded ? 'enabled_no_file' : 'disabled');

            $attendees = $session->students->map(function (Session_student $att) use ($computedStatus) {
                $user = $att->student;
                $userDeleted = ! $user || (method_exists($user, 'trashed') && $user->trashed());
                $name = $user?->name ?? 'طالب محذوف';
                $email = $user?->email ?? '';
                $photoUrl = $this->formatProfilePhotoUrl($user?->student?->getRawOriginal('profile_photo_path'));
                $joinedAt = $att->joined_at ? Carbon::parse($att->joined_at) : null;
                $leftAt = $att->left_at ? Carbon::parse($att->left_at) : null;
                $isPresent = $leftAt === null && $computedStatus !== 'ended';

                return [
                    'id' => (int) $att->id,
                    'user_id' => (int) $att->user_id,
                    'name' => (string) $name,
                    'email' => (string) $email,
                    'photo_url' => $photoUrl,
                    'initials' => mb_substr((string) $name, 0, 1, 'UTF-8'),
                    'is_deleted' => $userDeleted,
                    'joined_at' => $joinedAt ? $joinedAt->format('h:i A') : '—',
                    'left_at' => $leftAt ? $leftAt->format('h:i A') : null,
                    'is_present' => $isPresent,
                ];
            })->values()->all();

            $attendeesCount = count($attendees);
            $maxParticipants = max(1, (int) ($session->max_participants ?? 1));
            $fillPercent = min(100, (int) round(($attendeesCount / $maxParticipants) * 100));

            $mapped = [
                'id' => (int) $session->id,
                'title' => (string) $session->title,
                'channel_name' => (string) $session->channel_name,
                'db_status' => (string) $session->status,
                'status' => $computedStatus,
                'is_db_live' => $session->status === RecitationSession::STATUS_LIVE,
                'start_date_label' => $startAt ? $startAt->format('Y-m-d') : '—',
                'start_time_label' => $startAt ? $startAt->format('h:i A') : '—',
                'end_time_label' => $endAt ? $endAt->format('h:i A') : '—',
                'start_at_input' => $startAt ? $startAt->format('Y-m-d\TH:i') : '',
                'end_at_input' => $endAt ? $endAt->format('Y-m-d\TH:i') : '',
                'duration_minutes' => $duration,
                'max_participants' => $maxParticipants,
                'attendees_count' => $attendeesCount,
                'fill_percent' => $fillPercent,
                'is_recorded' => $isRecorded,
                'recording_url' => $recordingUrl,
                'recording_type' => $recordingUrl ? $this->resolveRecordingType($recordingUrl) : null,
                'recording_state' => $recordingState,
                'teacher_id' => (int) $session->teacher_id,
                'teacher' => [
                    'id' => (int) $session->teacher_id,
                    'name' => (string) $teacherName,
                    'email' => (string) $teacherEmail,
                    'photo_url' => $teacherPhotoUrl,
                    'initials' => mb_substr((string) $teacherName, 0, 1, 'UTF-8'),
                    'is_deleted' => $teacherDeleted,
                ],
                'attendees' => $attendees,
            ];

            $session->display = (object) $mapped;
            $sessionsPayload[$session->id] = $mapped;
        }

        return view('dashboard.sessions', [
            'teachers' => $teachers,
            'sessions' => $sessions,
            'stats' => $stats,
            'sessionsPayload' => $sessionsPayload,
            'perPage' => $perPage,
            'allowedPerPage' => self::ALLOWED_PER_PAGE,
        ]);
    }

    public function store(Request $request)
    {
        if (is_string($request->input('title'))) {
            $request->merge(['title' => trim($request->input('title'))]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'teacher_id' => ['required', 'integer', Rule::exists('teachers', 'id')->whereNull('deleted_at')],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'max_participants' => ['required', 'integer', 'min:1', 'max:500'],
            'is_recorded' => ['sometimes', 'boolean'],
        ], $this->validationMessages());

        try {
            $start = Carbon::parse($validated['start_at']);
            $end = Carbon::parse($validated['end_at']);

            $validated['duration_minutes'] = max(1, (int) $start->diffInMinutes($end));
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
        if (is_string($request->input('title'))) {
            $request->merge(['title' => trim($request->input('title'))]);
        }

        $existing = RecitationSession::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('teachers', 'id')->where(function ($q) use ($existing) {
                    $q->whereNull('deleted_at')->orWhere('id', $existing->teacher_id);
                }),
            ],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'max_participants' => ['required', 'integer', 'min:1', 'max:500'],
            'is_recorded' => ['sometimes', 'boolean'],
        ], $this->validationMessages());

        try {
            $outcome = DB::transaction(function () use ($id, $validated) {
                $session = RecitationSession::whereKey($id)->lockForUpdate()->firstOrFail();

                if ($session->status === RecitationSession::STATUS_LIVE) {
                    if ((int) $validated['teacher_id'] !== (int) $session->teacher_id) {
                        return ['outcome' => 'live_teacher_locked'];
                    }

                    unset($validated['is_recorded']);
                } elseif (array_key_exists('is_recorded', $validated)) {
                    $validated['is_recorded'] = (bool) $validated['is_recorded'];
                }

                $start = Carbon::parse($validated['start_at']);
                $end = Carbon::parse($validated['end_at']);

                $validated['duration_minutes'] = max(1, (int) $start->diffInMinutes($end));

                if ($session->status !== RecitationSession::STATUS_LIVE && ! AgoraService::isValidChannelName($session->channel_name)) {
                    $validated['channel_name'] = 'recitation_'.bin2hex(random_bytes(6));
                }

                $session->update($validated);

                return ['outcome' => 'updated'];
            });

            if ($outcome['outcome'] === 'live_teacher_locked') {
                return back()->withInput()->with('error', 'لا يمكن تغيير المعلم أثناء تشغيل الجلسة المباشرة.');
            }

            return back()->with('success', 'تم تحديث بيانات الجلسة بنجاح.');
        } catch (ModelNotFoundException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Failed to update recitation session: '.$e->getMessage(), ['session_id' => $id]);

            return back()->withInput()->with('error', 'حدث خطأ أثناء التحديث.');
        }
    }

    public function destroy($id)
    {
        try {
            $outcome = DB::transaction(function () use ($id) {
                $session = RecitationSession::whereKey($id)->lockForUpdate()->firstOrFail();

                if ($session->status === RecitationSession::STATUS_LIVE) {
                    return ['outcome' => 'live_locked'];
                }

                $session->delete();

                return ['outcome' => 'deleted'];
            });

            if ($outcome['outcome'] === 'live_locked') {
                return back()->with('error', 'لا يمكن حذف جلسة مباشرة قيد التشغيل حالياً. يرجى إنهاؤها أولاً.');
            }

            return back()->with('success', 'تم حذف الجلسة نهائياً.');
        } catch (ModelNotFoundException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Failed to delete recitation session: '.$e->getMessage(), ['session_id' => $id]);

            return back()->with('error', 'حدث خطأ أثناء محاولة الحذف.');
        }
    }

    private function applyStatusFilter(Builder $query, string $status, Carbon $now): void
    {
        if ($status === 'ended') {
            $query->where(function (Builder $q) use ($now) {
                $q->where('status', RecitationSession::STATUS_ENDED)
                    ->orWhere(function (Builder $sub) use ($now) {
                        $sub->whereNotNull('end_at')
                            ->where('end_at', '<', $now);
                    });
            });
        } elseif ($status === 'live') {
            $query->where('status', '!=', RecitationSession::STATUS_ENDED)
                ->where(function (Builder $q) use ($now) {
                    $q->whereNull('end_at')
                        ->orWhere('end_at', '>=', $now);
                })
                ->where(function (Builder $q) use ($now) {
                    $q->where('status', RecitationSession::STATUS_LIVE)
                        ->orWhere(function (Builder $sub) use ($now) {
                            $sub->whereNotNull('start_at')
                                ->whereNotNull('end_at')
                                ->where('start_at', '<=', $now)
                                ->where('end_at', '>=', $now);
                        });
                });
        } elseif ($status === 'upcoming') {
            $query->where('status', '!=', RecitationSession::STATUS_ENDED)
                ->where('status', '!=', RecitationSession::STATUS_LIVE)
                ->where(function (Builder $q) use ($now) {
                    $q->whereNull('end_at')
                        ->orWhere('end_at', '>=', $now);
                })
                ->where(function (Builder $q) use ($now) {
                    $q->whereNull('start_at')
                        ->orWhere('start_at', '>', $now);
                });
        }
    }

    private function resolveComputedStatus(RecitationSession $session, Carbon $now): string
    {
        $dbStatus = strtolower((string) $session->status);
        $startAt = $session->start_at ? Carbon::parse($session->start_at) : null;
        $endAt = $session->end_at ? Carbon::parse($session->end_at) : null;

        if ($dbStatus === RecitationSession::STATUS_ENDED || ($endAt && $now->isAfter($endAt))) {
            return 'ended';
        }

        if ($dbStatus === RecitationSession::STATUS_LIVE || ($startAt && $endAt && $now->between($startAt, $endAt))) {
            return 'live';
        }

        return 'upcoming';
    }

    private function formatProfilePhotoUrl(?string $rawPath): ?string
    {
        if (! $rawPath) {
            return null;
        }

        if (filter_var($rawPath, FILTER_VALIDATE_URL)) {
            return $rawPath;
        }

        return asset('storage/'.ltrim($rawPath, '/'));
    }

    private function resolveRecordingType(string $url): string
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        if (str_ends_with($path, '.m3u8')) {
            return 'hls';
        }

        if (preg_match('/\.(mp3|wav|aac|m4a|oga)$/', $path) === 1) {
            return 'audio';
        }

        return 'video';
    }

    private function validationMessages(): array
    {
        return [
            'title.required' => 'عنوان الجلسة مطلوب.',
            'title.max' => 'عنوان الجلسة يجب ألا يتجاوز 255 حرفاً.',
            'teacher_id.required' => 'يرجى اختيار المعلم المسؤول.',
            'teacher_id.exists' => 'المعلم المختار غير متاح أو تم حذفه.',
            'start_at.required' => 'تاريخ ووقت البدء مطلوب.',
            'start_at.date' => 'تاريخ البدء غير صالح.',
            'end_at.required' => 'تاريخ ووقت الانتهاء مطلوب.',
            'end_at.date' => 'تاريخ الانتهاء غير صالح.',
            'end_at.after' => 'يجب أن يكون وقت الانتهاء بعد وقت البدء.',
            'max_participants.required' => 'أقصى عدد للطلاب مطلوب.',
            'max_participants.integer' => 'أقصى عدد للطلاب يجب أن يكون رقماً صحيحاً.',
            'max_participants.min' => 'أقصى عدد للطلاب يجب أن يكون 1 على الأقل.',
            'max_participants.max' => 'أقصى عدد للطلاب لا يمكن أن يتجاوز 500 طالب.',
        ];
    }
}
