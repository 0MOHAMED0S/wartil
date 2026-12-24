<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\SlotBooking;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherSlot;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use App\Services\NotificationCenterService;
use App\Services\StudentTeacherFilterService;
use App\Support\TeacherPhotoResolver;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class StudentTeacherController extends Controller
{
    public function __construct(
        private readonly StudentTeacherFilterService $teacherFilterService
    ) {}

    /**
     * Batch-load student/call/slot/session stats for a page of teachers in O(1) SQL queries (zero N+1).
     *
     * @param  list<int>  $teacherIds
     * @return array<int, array{students_count: int, calls_count: int, slots_count: int, sessions_count: int}>
     */
    private function getTeacherStatsBatch(array $teacherIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $teacherIds), fn ($id) => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $stats = [];
        $uniqueStudents = [];
        foreach ($ids as $id) {
            $stats[$id] = [
                'students_count' => 0,
                'calls_count' => 0,
                'slots_count' => 0,
                'sessions_count' => 0,
            ];
            $uniqueStudents[$id] = [];
        }

        try {
            if (Schema::hasTable('call_sessions')) {
                $callRows = DB::table('call_sessions')
                    ->whereIn('teacher_id', $ids)
                    ->where('status', 'ended')
                    ->get(['teacher_id', 'student_id']);

                foreach ($callRows as $row) {
                    $tid = (int) $row->teacher_id;
                    $stats[$tid]['calls_count']++;
                    if ($row->student_id !== null) {
                        $uniqueStudents[$tid][$row->student_id] = true;
                    }
                }
            }
        } catch (Exception $e) {
            Log::error('Batch Call Stats Error: '.$e->getMessage());
        }

        try {
            if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
                $slotRows = DB::table('slot_bookings')
                    ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
                    ->whereIn('teacher_slots.teacher_id', $ids)
                    ->where('slot_bookings.status', '!=', 'cancelled')
                    ->get(['teacher_slots.teacher_id as teacher_id', 'slot_bookings.user_id as user_id']);

                foreach ($slotRows as $row) {
                    $tid = (int) $row->teacher_id;
                    $stats[$tid]['slots_count']++;
                    if ($row->user_id !== null) {
                        $uniqueStudents[$tid][$row->user_id] = true;
                    }
                }
            }
        } catch (Exception $e) {
            Log::error('Batch Slot Stats Error: '.$e->getMessage());
        }

        try {
            if (Schema::hasTable('session_students') && Schema::hasTable('recitation_sessions')) {
                $sessionRows = DB::table('session_students')
                    ->join('recitation_sessions', 'session_students.recitation_session_id', '=', 'recitation_sessions.id')
                    ->whereIn('recitation_sessions.teacher_id', $ids)
                    ->get(['recitation_sessions.teacher_id as teacher_id', 'session_students.user_id as user_id']);

                foreach ($sessionRows as $row) {
                    $tid = (int) $row->teacher_id;
                    $stats[$tid]['sessions_count']++;
                    if ($row->user_id !== null) {
                        $uniqueStudents[$tid][$row->user_id] = true;
                    }
                }
            }
        } catch (Exception $e) {
            Log::error('Batch Session Stats Error: '.$e->getMessage());
        }

        foreach ($ids as $id) {
            $stats[$id]['students_count'] = count($uniqueStudents[$id]);
        }

        return $stats;
    }

    private function getTeacherStats($teacherId)
    {
        $stats = [
            'students_count' => 0,
            'calls_count' => 0,
            'slots_count' => 0,
            'sessions_count' => 0,
        ];

        if (! $teacherId) {
            return $stats;
        }

        try {
            $callStudents = DB::table('call_sessions')
                ->where('teacher_id', $teacherId)
                ->where('status', 'ended')
                ->pluck('student_id')
                ->toArray();

            $stats['calls_count'] = count($callStudents);

            $slotStudents = DB::table('slot_bookings')
                ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
                ->where('teacher_slots.teacher_id', $teacherId)
                ->where('slot_bookings.status', '!=', 'cancelled')
                ->pluck('slot_bookings.user_id')
                ->toArray();

            $stats['slots_count'] = count($slotStudents);
            $sessionStudents = [];
            try {
                if (Schema::hasTable('session_students') && Schema::hasTable('recitation_sessions')) {
                    $sessionStudents = DB::table('session_students')
                        ->join('recitation_sessions', 'session_students.recitation_session_id', '=', 'recitation_sessions.id')
                        ->where('recitation_sessions.teacher_id', $teacherId)
                        ->pluck('session_students.user_id')
                        ->toArray();
                }

                $stats['sessions_count'] = count($sessionStudents);
            } catch (Exception $e) {
                $stats['sessions_count'] = 0;
            }

            $allUniqueStudents = array_unique(array_merge($callStudents, $slotStudents, $sessionStudents));
            $stats['students_count'] = count($allUniqueStudents);
        } catch (Exception $e) {
            Log::error("Stats Error for Teacher {$teacherId}: ".$e->getMessage());
        }

        return $stats;
    }

    private function applyStudentGenderFilter($query, $student): void
    {
        if (! $student) {
            return;
        }

        $age = (int) ($student->age_group ?? $student->age ?? 0);
        if ($age > 0 && $age <= 10) {
            // Children 10 and under can see both male and female teachers
            return;
        }

        $studentGender = strtolower((string) ($student->gender ?? ''));
        if ($studentGender === 'female' || $studentGender === 'girl') {
            $query->where('gender', 'female');
        } elseif ($studentGender === 'male' || $studentGender === 'boy') {
            $query->where('gender', 'male');
        }
    }

    private function resolveTeacherPhotoUrl($profile, Teacher_application $application, string $name): string
    {
        return (string) TeacherPhotoResolver::resolve($profile, $name, true, $application);
    }

    /**
     * Batch-fetch the authenticated student's favorited `teacher_applications.id` values in 1 O(1) SQL query.
     *
     * @param  list<int>  $applicationIds
     * @return array<int, true>
     */
    private function getStudentFavoriteApplicationIds($student, array $applicationIds = []): array
    {
        if (! $student || ! Schema::hasTable('favorites')) {
            return [];
        }

        $query = DB::table('favorites')->where('student_id', $student->id);

        if ($applicationIds !== []) {
            $query->whereIn('teacher_id', array_values(array_unique(array_map('intval', $applicationIds))));
        }

        return $query
            ->pluck('teacher_id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])
            ->all();
    }

    private function eligibleTeachersQuery($student)
    {
        $query = Teacher_application::where('status', 'approved')
            ->whereHas('profile', function ($profileQuery) {
                $profileQuery->whereHas('user');
            });

        $this->applyStudentGenderFilter($query, $student);

        return $query;
    }

    public function index(Request $request)
    {
        try {
            $perPage = $this->teacherFilterService->resolvePerPage($request, 10);
            $user = auth()->user();
            $student = $user ? ($user->student ?? $user->studentProfile) : null;

            $query = $this->eligibleTeachersQuery($student);
            $this->teacherFilterService->applyFilters($query, $request, $student);
            $this->teacherFilterService->applyOnlineFirstOrdering($query);

            $teachersPaginator = $query->with([
                'profile' => function ($query) {
                    $query->withAvg('ratings', 'rating')
                        ->withCount('ratings')
                        ->with('ratings.user');
                },
                'profile.user',
                'tracks',
            ])
                ->paginate($perPage);

            $validApplications = $teachersPaginator->getCollection()
                ->filter(fn ($application) => $application->profile !== null)
                ->values();

            $statsByTeacher = $this->getTeacherStatsBatch(
                $validApplications->pluck('profile.id')->filter()->values()->all()
            );

            $favoriteAppIds = $this->getStudentFavoriteApplicationIds(
                $student,
                $validApplications->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
            );

            $transformedCollection = $validApplications
                ->map(function ($application) use ($statsByTeacher, $favoriteAppIds) {
                    $profile = $application->profile;
                    $user = optional($profile)->user;
                    $teacherId = $profile->id ?? null;

                    $name = $user->name ?? $application->full_name;
                    $photoUrl = $this->resolveTeacherPhotoUrl($profile, $application, $name);

                    $stats = $teacherId !== null && isset($statsByTeacher[$teacherId])
                        ? $statsByTeacher[$teacherId]
                        : [
                            'students_count' => 0,
                            'calls_count' => 0,
                            'slots_count' => 0,
                            'sessions_count' => 0,
                        ];

                    return [
                        'id' => $teacherId,
                        'application_id' => $application->id,
                        'name' => $name,
                        'photo_url' => $photoUrl,
                        'is_online' => (bool) ($profile->is_online ?? false),
                        'is_favorite' => isset($favoriteAppIds[(int) $application->id]),

                        'rating' => (float) number_format(optional($profile)->ratings_avg_rating ?? 0, 1, '.', ''),
                        'reviews_count' => (int) (optional($profile)->ratings_count ?? 0),

                        'students_count' => $stats['students_count'] ?? 0,
                        'calls_count' => $stats['calls_count'] ?? 0,
                        'slots_count' => $stats['slots_count'] ?? 0,
                        'sessions_count' => $stats['sessions_count'] ?? 0,

                        'qualification' => $application->qualification,
                        'country' => $application->origin_country,
                        'languages' => $application->languages,
                        'experience_years' => (int) $application->experience_years,
                        'specialties' => $application->tracks->unique('id')->map(fn ($t) => [
                            'id' => $t->id,
                            'name' => $t->name,
                        ])->values(),
                        'about' => $application->ijazas_text,

                        'reviews_details' => optional($profile)->ratings ? $profile->ratings->map(function ($rate) {
                            return [
                                'id' => $rate->id,
                                'student_name' => optional($rate->user)->name ?? 'طالب مجهول',
                                'rating' => (float) $rate->rating,
                                'comment' => $rate->comment,
                                'date' => $rate->created_at ? $rate->created_at->format('Y-m-d') : null,
                            ];
                        })->sortByDesc('id')->values() : [],

                        'user_data' => $user,
                        'profile_data' => $profile,
                    ];
                });

            // Attach the transformed collection back onto the paginator
            $teachersPaginator->setCollection($transformedCollection);

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع قائمة المعلمين بنجاح.',
                'data' => [
                    'teachers' => $teachersPaginator->items(),
                    'pagination' => [
                        'total' => $teachersPaginator->total(),
                        'per_page' => (int) $teachersPaginator->perPage(),
                        'current_page' => $teachersPaginator->currentPage(),
                        'total_pages' => $teachersPaginator->lastPage(),
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Index Teachers Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Error fetching teachers.',
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $teacher = Teacher::with(['user', 'application.tracks', 'ratings.user'])
                ->withAvg('ratings', 'rating')
                ->withCount('ratings')
                ->find($id);

            if (! $teacher) {
                return response()->json(['status' => false, 'message' => 'Teacher not found.'], 404);
            }

            $application = $teacher->application;
            $stats = $this->getTeacherStats($teacher->id);
            $authUser = auth()->user();
            $student = $authUser ? ($authUser->student ?? $authUser->studentProfile) : null;
            $isFavorite = ($student && $teacher->teacher_application_id && Schema::hasTable('favorites'))
                ? DB::table('favorites')
                    ->where('student_id', $student->id)
                    ->where('teacher_id', (int) $teacher->teacher_application_id)
                    ->exists()
                : false;

            return response()->json([
                'status' => true,
                'message' => 'Teacher profile retrieved successfully.',
                'data' => [
                    'id' => $teacher->id,
                    'application_id' => $teacher->teacher_application_id,
                    'name' => optional($teacher->user)->name ?? optional($application)->full_name,
                    'photo_url' => TeacherPhotoResolver::resolve($teacher, null, false, $application),
                    'is_online' => (bool) $teacher->is_online,
                    'is_favorite' => (bool) $isFavorite,
                    'rating' => (float) number_format($teacher->ratings_avg_rating ?? 5.0, 1, '.', ''),
                    'reviews_count' => (int) ($teacher->ratings_count ?? 0),

                    'students_count' => $stats['students_count'],
                    'calls_count' => $stats['calls_count'],
                    'slots_count' => $stats['slots_count'],
                    'sessions_count' => $stats['sessions_count'],

                    'qualification' => $application->qualification ?? null,
                    'country' => $application->origin_country ?? null,
                    'languages' => $application->languages ?? [],
                    'experience_years' => $application->experience_years ?? 0,

                    'gender' => $application->gender ?? null,
                    'email' => $application->email ?? null,
                    'phone' => $application->phone ?? null,
                    'residence_location' => $application->residence_location ?? null,
                    'work_hours' => $application->work_hours ?? null,
                    'online_experience' => $application->online_experience ?? null,
                    'internet_quality' => $application->internet_quality ?? null,
                    'tech_skills' => $application->tech_skills ?? null,
                    'cv_pdf_url' => optional($application)->cv_pdf_path
                        ? (filter_var($application->cv_pdf_path, FILTER_VALIDATE_URL)
                            ? $application->cv_pdf_path
                            : asset('storage/'.ltrim($application->cv_pdf_path, '/')))
                        : null,
                    'application_status' => $application->status ?? null,
                    'ijazas_text' => $application->ijazas_text ?? null,

                    'specialties' => collect(optional($application)->tracks ?? [])->unique('id')->map(fn ($t) => [
                        'id' => $t->id,
                        'name' => $t->name,
                    ])->values(),
                    'about' => $application->ijazas_text ?? null,

                    'reviews_details' => $teacher->ratings->map(fn ($rate) => [
                        'id' => $rate->id,
                        'student_name' => optional($rate->user)->name ?? 'طالب مجهول',
                        'rating' => (int) $rate->rating,
                        'comment' => $rate->comment,
                        'date' => $rate->created_at ? $rate->created_at->format('Y-m-d') : null,
                    ])->sortByDesc('id')->values(),

                    'user_data' => $teacher->user,
                    'profile_data' => $teacher->makeHidden(['application', 'user', 'ratings']),
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Show Teacher Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'Error fetching profile.'], 500);
        }
    }

    public function getTeacherAvailableSlots(Request $request, $teacherId)
    {
        try {
            $perPage = $request->get('per_page', 20);

            $paginator = TeacherSlot::where('teacher_id', $teacherId)
                ->where('is_booked', false)
                ->where(function ($query) {
                    $query->where('date', '>', now()->toDateString())
                        ->orWhere(function ($q) {
                            $q->where('date', now()->toDateString())
                                ->where('start_time', '>', now()->format('H:i:s'));
                        });
                })
                ->orderBy('date', 'asc')
                ->orderBy('start_time', 'asc')
                ->paginate($perPage);

            return response()->json([
                'status' => true,
                'data' => [
                    'calendar' => $paginator->getCollection()->groupBy('date'),
                    'pagination' => [
                        'total' => $paginator->total(),
                        'current_page' => $paginator->currentPage(),
                    ],
                ],
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'Error fetching slots.'], 500);
        }
    }

    public function bookSlot(Request $request)
    {
        $request->validate([
            'slot_id' => 'required|exists:teacher_slots,id',
        ], [
            'slot_id.required' => 'يجب اختيار موعد للحجز.',
            'slot_id.exists' => 'الموعد المختار غير موجود.',
        ]);

        $user = auth()->user();

        try {
            $result = DB::transaction(function () use ($request, $user) {
                $slot = TeacherSlot::where('id', $request->slot_id)->lockForUpdate()->first();

                if (! $slot || $slot->is_booked) {
                    return ['outcome' => 'already_booked'];
                }

                $hasExistingActiveBooking = SlotBooking::where('teacher_slot_id', $slot->id)
                    ->whereIn('status', ['scheduled', 'ongoing'])
                    ->exists();

                if ($hasExistingActiveBooking) {
                    return ['outcome' => 'already_booked'];
                }

                $slotStart = $slot->startDateTime();
                $slotEnd = $slot->endDateTime();

                if ($slotStart->isPast()) {
                    return ['outcome' => 'past_slot'];
                }

                $duration = max(1, (int) $slotStart->diffInMinutes($slotEnd));

                $ownerId = $user->accountOwner()->id;
                $userIds = array_unique([$user->id, $ownerId]);

                $activePackages = UserPackage::whereIn('user_id', $userIds)
                    ->whereIn('status', ['active', 'Active'])
                    ->where('remaining_minutes', '>', 0)
                    ->where(fn ($q) => $q->where('expires_at', '>', now())->orWhereNull('expires_at'))
                    ->orderByRaw('CASE WHEN user_id = ? THEN 1 ELSE 2 END', [$user->id])
                    ->orderByRaw('expires_at IS NULL ASC, expires_at ASC')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                if ($activePackages->sum('remaining_minutes') < $duration) {
                    return ['outcome' => 'insufficient_minutes'];
                }

                $remainingToDeduct = $duration;
                foreach ($activePackages as $package) {
                    if ($remainingToDeduct <= 0) {
                        break;
                    }

                    $deduction = min($package->remaining_minutes, $remainingToDeduct);
                    $package->remaining_minutes -= $deduction;
                    $remainingToDeduct -= $deduction;

                    if ($package->remaining_minutes <= 0) {
                        $package->remaining_minutes = 0;
                        $package->status = 'exhausted';
                    }
                    $package->save();
                }

                $slot->update(['is_booked' => true]);
                $channelName = 'scheduled_'.$user->id.'_'.now()->timestamp.'_'.bin2hex(random_bytes(3));

                $booking = SlotBooking::create([
                    'user_id' => $user->id,
                    'teacher_slot_id' => $slot->id,
                    'deducted_minutes' => $duration,
                    'status' => 'scheduled',
                    'channel_name' => $channelName,
                    'started_at' => $slotStart,
                ]);

                return [
                    'outcome' => 'booked',
                    'slot' => $slot,
                    'booking' => $booking,
                    'duration' => $duration,
                    'channel_name' => $channelName,
                    'slot_start' => $slotStart,
                ];
            });

            if ($result['outcome'] === 'already_booked') {
                return response()->json(['status' => false, 'message' => 'عذراً، هذا الموعد تم حجزه بالفعل.'], 400);
            }

            if ($result['outcome'] === 'past_slot') {
                return response()->json(['status' => false, 'message' => 'لا يمكن حجز مواعد قديمة.'], 400);
            }

            if ($result['outcome'] === 'insufficient_minutes') {
                return response()->json(['status' => false, 'message' => 'رصيد دقائقك غير كافٍ لحجز هذا الموعد.'], 400);
            }

            $slot = $result['slot'];
            $booking = $result['booking'];
            $duration = $result['duration'];
            $channelName = $result['channel_name'];
            $slotStart = $result['slot_start'];

            try {
                $teacher = $slot->teacher;
                $timeFormatted = \Carbon\Carbon::parse($slot->start_time)->format('h:i A');
                $teacherName = $teacher && $teacher->user ? $teacher->user->name : 'المعلم';
                $notificationCenter = app(NotificationCenterService::class);

                $notificationData = [
                    'target_id' => (string) $booking->id,
                    'booking_id' => $booking->id,
                    'slot_id' => $slot->id,
                    'student_name' => $user->name,
                    'teacher_name' => $teacherName,
                    'date' => $slot->date,
                    'start_time' => $slot->start_time,
                    'duration' => $duration,
                ];

                // Unified In-App + FCM Push for Student
                $notificationCenter->notifyUser(
                    $user,
                    'booking_confirmed',
                    'تم تأكيد حجزك بنجاح 📅',
                    "تم تأكيد حجز جلستك مع المعلم {$teacherName} يوم {$slot->date} الساعة {$timeFormatted} ({$duration} دقيقة).",
                    $notificationData,
                    [
                        'channel_id' => 'wartil_bookings',
                        'app_type' => UserDeviceToken::APP_STUDENT,
                    ]
                );

                if ($teacher && $teacher->user) {
                    // Unified In-App + FCM Push for Teacher
                    $notificationCenter->notifyUser(
                        $teacher->user,
                        'booking_confirmed',
                        'حجز موعد جديد 📅',
                        "قام الطالب {$user->name} بحجز موعد يوم {$slot->date} الساعة {$timeFormatted}.",
                        $notificationData,
                        [
                            'channel_id' => 'wartil_bookings',
                            'app_type' => UserDeviceToken::APP_TEACHER,
                        ]
                    );

                    broadcast(new \App\Events\NewSlotBooked($teacher->id, $notificationData));

                    $teacher->user->notify(new \App\Notifications\DynamicNotification(
                        'حجز موعد جديد 📅',
                        "قام الطالب {$user->name} بحجز موعد يوم {$slot->date} الساعة {$timeFormatted}.",
                        'new_booking',
                        array_merge($notificationData, ['_skip_database' => true])
                    ));
                }
            } catch (\Throwable $e) {
                Log::error('Teacher Booking Notification Error: '.$e->getMessage());
            }

            $callMock = [
                'id' => $booking->id,
                'student_id' => $user->id,
                'teacher_id' => $slot->teacher_id,
                'channel_name' => $channelName,
                'status' => 'initiated',
                'started_at' => $slotStart,
            ];

            return response()->json([
                'status' => true,
                'message' => "تم الحجز بنجاح. تم خصم $duration دقيقة من رصيدك.",
                'data' => ['booking' => $booking, 'call' => $callMock],
            ]);
        } catch (\Throwable $e) {
            Log::error('Booking Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'فشلت عملية الحجز، يرجى المحاولة مرة أخرى.'], 500);
        }
    }

    public function cancelBookingByStudent(Request $request)
    {
        $request->validate([
            'slot_id' => 'required|exists:teacher_slots,id',
        ], [
            'slot_id.required' => 'يجب تحديد الموعد المراد إلغاؤه.',
            'slot_id.exists' => 'الموعد المحدد غير موجود في سجلاتنا.',
        ]);

        $studentId = auth()->id();
        $studentName = auth()->user()->name;
        $now = Carbon::now();

        try {
            $result = DB::transaction(function () use ($request, $studentId, $now) {
                $booking = SlotBooking::where('teacher_slot_id', $request->slot_id)
                    ->where('user_id', $studentId)
                    ->where('status', 'scheduled')
                    ->lockForUpdate()
                    ->first();

                if (! $booking) {
                    return ['outcome' => 'not_found'];
                }

                $slot = TeacherSlot::where('id', $request->slot_id)->lockForUpdate()->first();
                $slotStartDateTime = Carbon::parse($slot->date.' '.$slot->start_time);
                $diffInMinutes = $now->diffInMinutes($slotStartDateTime, false);

                if ($diffInMinutes < 90) {
                    return ['outcome' => 'too_late'];
                }

                $refundMinutes = (int) ($booking->deducted_minutes ?? 0);
                if ($refundMinutes > 0) {
                    $studentUser = \App\Models\User::find($studentId);
                    $ownerId = $studentUser ? $studentUser->accountOwner()->id : $studentId;
                    $userIds = array_unique([$studentId, $ownerId]);

                    $packageToRefund = UserPackage::whereIn('user_id', $userIds)
                        ->whereIn('status', ['active', 'Active'])
                        ->where(function ($q) use ($now) {
                            $q->where('expires_at', '>', $now)->orWhereNull('expires_at');
                        })
                        ->orderByRaw('CASE WHEN user_id = ? THEN 1 ELSE 2 END', [$studentId])
                        ->orderBy('id', 'desc')
                        ->lockForUpdate()
                        ->first();

                    if ($packageToRefund) {
                        $packageToRefund->increment('remaining_minutes', $refundMinutes);
                    } else {
                        $exhaustedPackage = UserPackage::whereIn('user_id', $userIds)
                            ->whereIn('status', ['exhausted', 'Exhausted', 'active', 'Active'])
                            ->where(function ($q) use ($now) {
                                $q->where('expires_at', '>', $now)->orWhereNull('expires_at');
                            })
                            ->orderByRaw('CASE WHEN user_id = ? THEN 1 ELSE 2 END', [$studentId])
                            ->orderBy('id', 'desc')
                            ->lockForUpdate()
                            ->first();

                        if (! $exhaustedPackage) {
                            $exhaustedPackage = UserPackage::whereIn('user_id', $userIds)
                                ->orderByRaw('CASE WHEN user_id = ? THEN 1 ELSE 2 END', [$studentId])
                                ->latest('id')
                                ->lockForUpdate()
                                ->first();
                        }

                        if ($exhaustedPackage) {
                            $exhaustedPackage->update([
                                'remaining_minutes' => $exhaustedPackage->remaining_minutes + $refundMinutes,
                                'status' => 'active',
                            ]);
                        }
                    }
                }

                $booking->update(['status' => 'cancelled']);
                $slot->update(['is_booked' => false]);

                return [
                    'outcome' => 'cancelled',
                    'slot' => $slot,
                    'booking_id' => $booking->id,
                    'refund_minutes' => $refundMinutes,
                ];
            });

            if ($result['outcome'] === 'not_found') {
                return response()->json(['status' => false, 'message' => 'عذراً، هذا الحجز غير موجود أو تم إلغاؤه مسبقاً.'], 404);
            }

            if ($result['outcome'] === 'too_late') {
                return response()->json([
                    'status' => false,
                    'message' => 'عذراً، لا يمكن إلغاء الموعد قبل بدايته بأقل من ساعة ونصف حسب سياسة المنصة.',
                ], 400);
            }

            $slot = $result['slot'];
            $bookingId = $result['booking_id'] ?? null;
            $refundMinutes = (int) ($result['refund_minutes'] ?? 0);

            try {
                $teacher = $slot->teacher;
                $timeFormatted = Carbon::parse($slot->start_time)->format('h:i A');
                $notificationCenter = app(NotificationCenterService::class);
                $studentUser = auth()->user();

                $notificationData = [
                    'target_id' => (string) ($bookingId ?? $slot->id),
                    'booking_id' => $bookingId,
                    'slot_id' => $slot->id,
                    'student_name' => $studentName,
                    'date' => $slot->date,
                    'start_time' => $slot->start_time,
                    'refund_minutes' => $refundMinutes,
                    'cancelled_by' => 'student',
                ];

                if ($studentUser) {
                    $notificationCenter->notifyUser(
                        $studentUser,
                        'booking_cancelled',
                        'تم إلغاء الحجز واسترداد الدقائق ✅',
                        "تم إلغاء موعدك يوم {$slot->date} الساعة {$timeFormatted} بنجاح وإعادة {$refundMinutes} دقيقة إلى رصيدك.",
                        $notificationData,
                        [
                            'channel_id' => 'wartil_bookings',
                            'app_type' => UserDeviceToken::APP_STUDENT,
                        ]
                    );
                }

                if ($teacher && $teacher->user) {
                    $notificationCenter->notifyUser(
                        $teacher->user,
                        'booking_cancelled',
                        'إلغاء حجز من قبل طالب ❌',
                        "قام الطالب {$studentName} بإلغاء موعده ليوم {$slot->date} الساعة {$timeFormatted}.",
                        $notificationData,
                        [
                            'channel_id' => 'wartil_bookings',
                            'app_type' => UserDeviceToken::APP_TEACHER,
                        ]
                    );

                    broadcast(new \App\Events\SlotBookingCancelled($teacher->id, $notificationData));

                    $teacher->user->notify(new \App\Notifications\DynamicNotification(
                        'إلغاء حجز من قبل طالب ❌',
                        "قام الطالب {$studentName} بإلغاء موعده ليوم {$slot->date} الساعة {$timeFormatted}.",
                        'booking_cancelled',
                        array_merge($notificationData, ['_skip_database' => true])
                    ));
                }
            } catch (\Throwable $e) {
                Log::error('Teacher Cancel Booking Notification Error: '.$e->getMessage());
            }

            return response()->json([
                'status' => true,
                'message' => 'تم إلغاء الموعد بنجاح، وتمت إعادة الدقائق إلى رصيدك.',
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Student Cancel Booking Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'حدث خطأ تقني أثناء محاولة إلغاء الحجز، يرجى المحاولة لاحقاً.'], 500);
        }
    }

    public function featuredTeachers(Request $request)
    {
        try {
            $perPage = $this->teacherFilterService->resolvePerPage($request, 5);
            $user = auth()->user();
            $student = $user ? ($user->student ?? $user->studentProfile) : null;

            $teachersQuery = $this->eligibleTeachersQuery($student);
            $this->teacherFilterService->applyFilters($teachersQuery, $request, $student);
            $this->teacherFilterService->applyOnlineFirstOrdering($teachersQuery);

            $teachersPaginator = $teachersQuery
                ->with([
                    'profile' => function ($query) {
                        $query->withAvg('ratings', 'rating')
                            ->withCount('ratings')
                            ->with('ratings.user');
                    },
                    'profile.user',
                    'tracks',
                ])
                ->paginate($perPage);

            $paginatedItems = $teachersPaginator->getCollection()
                ->filter(fn ($application) => $application->profile !== null)
                ->values();

            $statsByTeacher = $this->getTeacherStatsBatch(
                $paginatedItems->pluck('profile.id')->filter()->values()->all()
            );

            $favoriteAppIds = $this->getStudentFavoriteApplicationIds(
                $student,
                $paginatedItems->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
            );

            $formattedTeachers = $paginatedItems->map(function ($application) use ($statsByTeacher, $favoriteAppIds) {
                $profile = $application->profile;
                $user = optional($profile)->user;
                $teacherId = optional($profile)->id;

                $name = optional($user)->name ?? $application->full_name;
                $photoUrl = $this->resolveTeacherPhotoUrl($profile, $application, $name);

                $stats = $teacherId !== null && isset($statsByTeacher[$teacherId])
                    ? $statsByTeacher[$teacherId]
                    : [
                        'students_count' => 0,
                        'calls_count' => 0,
                        'slots_count' => 0,
                        'sessions_count' => 0,
                    ];

                $rating = optional($profile)->ratings_avg_rating !== null
                    ? (float) number_format($profile->ratings_avg_rating, 1, '.', '')
                    : 0.0;

                return [
                    'id' => $teacherId,
                    'application_id' => $application->id,
                    'name' => $name,
                    'photo_url' => $photoUrl,
                    'is_online' => (bool) optional($profile)->is_online,
                    'is_favorite' => isset($favoriteAppIds[(int) $application->id]),

                    'rating' => $rating,
                    'reviews_count' => (int) (optional($profile)->ratings_count ?? 0),

                    'students_count' => $stats['students_count'],
                    'calls_count' => $stats['calls_count'],
                    'slots_count' => $stats['slots_count'],
                    'sessions_count' => $stats['sessions_count'],

                    'qualification' => $application->qualification,
                    'country' => $application->origin_country,
                    'languages' => $application->languages,
                    'experience_years' => $application->experience_years,
                    'specialties' => $application->tracks->unique('id')->map(function ($track) {
                        return [
                            'id' => $track->id,
                            'name' => $track->name,
                        ];
                    })->values(),
                    'about' => $application->ijazas_text,
                    'reviews_details' => optional($profile)->ratings ? $profile->ratings->map(function ($rate) {
                        return [
                            'id' => $rate->id,
                            'student_name' => optional($rate->user)->name ?? 'طالب مجهول',
                            'rating' => (float) $rate->rating,
                            'comment' => $rate->comment,
                            'date' => $rate->created_at ? $rate->created_at->format('Y-m-d') : null,
                        ];
                    })->sortByDesc('id')->take(3)->values() : [],

                    'user_data' => $user,
                    'profile_data' => $profile ? array_merge($profile->toArray(), [
                        'average_rating' => $rating,
                    ]) : null,
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع قائمة المعلمين بنجاح.',
                'data' => [
                    'teachers' => $formattedTeachers,
                    'pagination' => [
                        'total' => $teachersPaginator->total(),
                        'per_page' => (int) $teachersPaginator->perPage(),
                        'current_page' => $teachersPaginator->currentPage(),
                        'total_pages' => $teachersPaginator->lastPage(),
                    ],
                ],
            ], 200);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Featured Teachers Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ تقني أثناء استرجاع بيانات المعلمين المتميزين، يرجى المحاولة لاحقاً.',
            ], 500);
        }
    }

    public function getTeachersByTrack(Request $request, $trackId)
    {
        try {
            $trackId = (int) $trackId;
            $perPage = max(1, (int) $request->query('per_page', 10));
            $currentPage = max(1, (int) (\Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1));
            $user = auth()->user();
            $student = $user ? ($user->student ?? $user->studentProfile) : null;

            $teachersQuery = $this->eligibleTeachersQuery($student)
                ->whereHas('tracks', function ($query) use ($trackId) {
                    $query->where('tracks.id', $trackId);
                });

            $allTeachers = $teachersQuery->with([
                'profile' => function ($query) {
                    $query->withAvg('ratings', 'rating')
                        ->withCount('ratings');
                },
                'profile.user:id,name',
                'tracks:id,name',
            ])
                ->get()
                ->unique('id')
                // Deterministic ranking: rating desc, reviews count desc, experience desc, id desc
                ->sort(function ($a, $b) {
                    $ratingCmp = ((float) (optional($b->profile)->ratings_avg_rating ?? 0))
                        <=> ((float) (optional($a->profile)->ratings_avg_rating ?? 0));
                    if ($ratingCmp !== 0) {
                        return $ratingCmp;
                    }

                    $reviewsCmp = ((int) (optional($b->profile)->ratings_count ?? 0))
                        <=> ((int) (optional($a->profile)->ratings_count ?? 0));
                    if ($reviewsCmp !== 0) {
                        return $reviewsCmp;
                    }

                    $expCmp = ((int) ($b->experience_years ?? 0))
                        <=> ((int) ($a->experience_years ?? 0));
                    if ($expCmp !== 0) {
                        return $expCmp;
                    }

                    return ((int) $b->id) <=> ((int) $a->id);
                })
                ->values();

            $total = $allTeachers->count();
            $paginatedItems = $allTeachers->slice(($currentPage - 1) * $perPage, $perPage)->values();
            $formattedTeachers = $paginatedItems->map(function ($application) {
                $profile = $application->profile;
                $user = optional($profile)->user;
                $teacherId = optional($profile)->id;
                $name = optional($user)->name ?? $application->full_name;
                $rating = optional($profile)->ratings_avg_rating !== null
                    ? (float) number_format($profile->ratings_avg_rating, 1, '.', '')
                    : 0.0;

                return [
                    'id' => $teacherId,
                    'name' => $name,
                    'photo_url' => $this->resolveTeacherPhotoUrl($profile, $application, $name),
                    'is_online' => (bool) optional($profile)->is_online,
                    'rating' => $rating,
                    'reviews_count' => (int) (optional($profile)->ratings_count ?? 0),
                    'country' => $application->origin_country,
                    'experience_years' => $application->experience_years,
                    'specialties' => $application->tracks
                        ->unique('id')
                        ->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])
                        ->values(),
                ];
            })->values();

            return response()->json([
                'status' => true,
                'message' => 'تم جلب المعلمين في هذا المسار بنجاح.',
                'data' => [
                    'teachers' => $formattedTeachers,
                    'pagination' => [
                        'total' => $total,
                        'per_page' => (int) $perPage,
                        'current_page' => $currentPage,
                        'total_pages' => (int) ceil($total / $perPage) ?: 1,
                    ],
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Filter Teachers by Track Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تصفية المعلمين حسب المسار.',
            ], 500);
        }
    }
}
