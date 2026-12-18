<?php

namespace App\Http\Controllers\web\User;

use App\Events\NewTeacherApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreTeacherApplicationRequest;
use App\Models\Setting;
use App\Models\Teacher_application;
use App\Models\Track;
use App\Models\User;
use App\Notifications\DynamicNotification;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

class TeacherApplicationController extends Controller
{
    private const SUCCESS_MESSAGE = 'تم إرسال طلبك بنجاح، وسيتم مراجعة بياناتك والتواصل معك قريباً.';

    private const DUPLICATE_MESSAGE = 'تم استلام طلب انضمام مسبق بهذا البريد الإلكتروني أو رقم الهاتف وهو قيد المراجعة حالياً.';

    private const MAX_ATTEMPTS_PER_WINDOW = 5;

    private const RATE_LIMIT_DECAY_SECONDS = 600; // 10 minutes

    private const IDEMPOTENCY_TTL_MINUTES = 15;

    public function index()
    {
        $setting = Setting::first();

        if ($setting && $setting->teacher_application_status === 'open') {
            $tracks = Track::query()
                ->where('status', 'active')
                ->latest()
                ->get();

            return view('main.teacher', compact('tracks'));
        }

        return view('main.close');
    }

    public function store(StoreTeacherApplicationRequest $request)
    {
        // Defensive guard in case request reaches store while registration is closed
        $setting = Setting::first();
        if (! $setting || $setting->teacher_application_status !== 'open') {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'عذراً، باب التقديم للانضمام كمعلم مغلق حالياً.',
                ], 403);
            }

            return response()->view('main.close', [], 403);
        }

        $data = $request->validated();
        $normalizedEmail = strtolower(trim((string) $data['email']));
        $normalizedPhone = trim((string) $data['phone']);
        $submissionToken = trim((string) ($data['submission_token'] ?? ''));
        $idempotencyKey = $submissionToken !== ''
            ? 'teacher_app_idempotency:'.hash('sha256', $submissionToken)
            : null;

        // Layer 1: Idempotency token replay check (prevents duplicate rows on double-clicks / retries)
        if ($idempotencyKey !== null && Cache::has($idempotencyKey)) {
            $cached = Cache::get($idempotencyKey);

            return $this->alreadySubmittedResponse($request, (int) ($cached['application_id'] ?? 0));
        }

        // Layer 2: IP-based Rate Limiting (max 5 submissions per 10 minutes)
        $rateLimitKey = 'teacher-application-submit:'.($request->ip() ?: 'unknown');
        if (RateLimiter::tooManyAttempts($rateLimitKey, self::MAX_ATTEMPTS_PER_WINDOW)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $message = "لقد تجاوزت الحد المسموح لإرسال الطلبات. يرجى المحاولة مرة أخرى بعد {$seconds} ثانية.";

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $message,
                    'retry_after' => $seconds,
                ], 429);
            }

            return back()->withErrors(['error' => $message])->withInput();
        }

        RateLimiter::hit($rateLimitKey, self::RATE_LIMIT_DECAY_SECONDS);

        // Layer 3: Atomic Concurrency Lock per normalized email
        $lock = Cache::lock('teacher_app_submit:'.md5($normalizedEmail), 15);
        $uploadedFiles = [];

        try {
            $lock->block(5);

            // Re-check idempotency token inside the lock to close split-second races
            if ($idempotencyKey !== null && Cache::has($idempotencyKey)) {
                $cached = Cache::get($idempotencyKey);

                return $this->alreadySubmittedResponse($request, (int) ($cached['application_id'] ?? 0));
            }

            // Layer 4: Duplicate pending / recent (24h) application guard by email or phone
            $duplicateExists = Teacher_application::query()
                ->where(function ($query) use ($normalizedEmail, $normalizedPhone) {
                    $query->where('email', $normalizedEmail)
                        ->orWhere('phone', $normalizedPhone);
                })
                ->where(function ($query) {
                    $query->where('status', 'pending')
                        ->orWhere('created_at', '>=', now()->subHours(24));
                })
                ->exists();

            if ($duplicateExists) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => self::DUPLICATE_MESSAGE,
                        'errors' => [
                            'email' => [self::DUPLICATE_MESSAGE],
                        ],
                    ], 422);
                }

                return back()->withErrors(['email' => self::DUPLICATE_MESSAGE])->withInput();
            }

            $tracks = $data['tracks'] ?? [];

            DB::beginTransaction();

            try {
                if ($request->hasFile('profile_photo')) {
                    $photoPath = $request
                        ->file('profile_photo')
                        ->store('teacher-applications/photos', 'public');
                    $data['profile_photo_path'] = $photoPath;
                    $uploadedFiles[] = $photoPath;
                }

                if ($request->hasFile('cv_pdf')) {
                    $cvPath = $request
                        ->file('cv_pdf')
                        ->store('teacher-applications/cvs', 'public');
                    $data['cv_pdf_path'] = $cvPath;
                    $uploadedFiles[] = $cvPath;
                }

                $data['email'] = $normalizedEmail;
                $data['phone'] = $normalizedPhone;
                $data['status'] = 'pending';

                unset(
                    $data['tracks'],
                    $data['profile_photo'],
                    $data['cv_pdf'],
                    $data['submission_token']
                );

                $teacherApplication = Teacher_application::create($data);

                if (! empty($tracks)) {
                    $teacherApplication->tracks()->attach($tracks);
                }

                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                $this->cleanupUploadedFiles($uploadedFiles);

                throw $e;
            }

            if ($idempotencyKey !== null) {
                Cache::put($idempotencyKey, [
                    'application_id' => $teacherApplication->id,
                    'message' => self::SUCCESS_MESSAGE,
                ], now()->addMinutes(self::IDEMPOTENCY_TTL_MINUTES));
            }

            $this->notifyAdmins($teacherApplication);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => self::SUCCESS_MESSAGE,
                    'application_id' => $teacherApplication->id,
                    'redirect_url' => route('welcome'),
                ], 201);
            }

            return redirect()
                ->route('teacher.index')
                ->with('application_submitted', [
                    'id' => $teacherApplication->id,
                    'message' => self::SUCCESS_MESSAGE,
                ]);
        } catch (LockTimeoutException $e) {
            Log::warning('Teacher application concurrency lock timeout', [
                'email' => $normalizedEmail,
                'ip' => $request->ip(),
            ]);

            $busyMessage = 'جاري معالجة طلبك حالياً، يرجى الانتظار لحظة وعدم تكرار الإرسال.';

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $busyMessage,
                ], 429);
            }

            return back()->withErrors(['error' => $busyMessage])->withInput();
        } catch (\Throwable $e) {
            $this->cleanupUploadedFiles($uploadedFiles);

            Log::error('Teacher application submission failed', [
                'email' => $normalizedEmail,
                'error' => $e->getMessage(),
            ]);

            $genericError = 'حدث خطأ تقني أثناء إرسال الطلب، يرجى المحاولة مرة أخرى.';

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $genericError,
                ], 500);
            }

            return back()->withErrors(['error' => $genericError])->withInput();
        } finally {
            optional($lock)->release();
        }
    }

    private function alreadySubmittedResponse(StoreTeacherApplicationRequest $request, int $applicationId)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'already_submitted' => true,
                'message' => self::SUCCESS_MESSAGE,
                'application_id' => $applicationId,
                'redirect_url' => route('welcome'),
            ], 200);
        }

        return redirect()
            ->route('teacher.index')
            ->with('application_submitted', [
                'id' => $applicationId,
                'message' => self::SUCCESS_MESSAGE,
            ]);
    }

    private function notifyAdmins(Teacher_application $teacherApplication): void
    {
        try {
            $admins = User::where('role', 'admin')->get();

            if ($admins->isEmpty()) {
                return;
            }

            $fullName = $teacherApplication->getRawOriginal('full_name') ?? $teacherApplication->full_name;

            $notificationData = [
                'application_id' => $teacherApplication->id,
                'full_name' => $fullName,
                'email' => $teacherApplication->email,
            ];

            Notification::send($admins, new DynamicNotification(
                'طلب انضمام معلم 📝',
                "قدم/ت {$fullName} طلب انضمام كمعلم للتو. يرجى مراجعة السيرة الذاتية.",
                'new_teacher_application',
                $notificationData
            ));

            foreach ($admins as $admin) {
                broadcast(new NewTeacherApplication($admin->id, $notificationData));
            }
        } catch (\Throwable $e) {
            Log::error('Admin Teacher App Notification Error: '.$e->getMessage());
        }
    }

    private function cleanupUploadedFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_string($path) && $path !== '') {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
