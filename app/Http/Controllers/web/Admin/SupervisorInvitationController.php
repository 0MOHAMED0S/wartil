<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supervisor;
use App\Models\SupervisorInvitation;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SupervisorInvitationController extends Controller
{
    public function show(string $token)
    {
        $resolved = $this->resolveUsableInvitation($token);

        return view('auth.supervisor_invite', [
            'valid' => $resolved['valid'],
            'reason' => $resolved['reason'],
            'invitation' => $resolved['invitation'],
            'supervisor' => $resolved['supervisor'],
            'token' => $token,
        ]);
    }

    public function activate(Request $request, string $token)
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 8 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
        ]);

        $tokenHash = hash('sha256', trim($token));

        $result = DB::transaction(function () use ($tokenHash, $validated) {
            $invitation = SupervisorInvitation::query()
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            $check = $this->validateInvitationRecord($invitation);
            if (! $check['valid']) {
                return $check;
            }

            /** @var Supervisor $supervisor */
            $supervisor = Supervisor::with('user')
                ->whereKey($invitation->supervisor_id)
                ->lockForUpdate()
                ->first();

            if (! $supervisor || ! $supervisor->user || $supervisor->status !== Supervisor::STATUS_INVITED) {
                return [
                    'valid' => false,
                    'reason' => 'حساب المشرف غير مؤهل للتفعيل حالياً، يرجى التواصل مع الإدارة.',
                ];
            }

            $supervisor->user->update([
                'password' => Hash::make($validated['password']),
            ]);

            $supervisor->update([
                'status' => Supervisor::STATUS_ACTIVE,
            ]);

            $invitation->update([
                'accepted_at' => now(),
            ]);

            // Revoke any other open invitations for this supervisor
            SupervisorInvitation::query()
                ->where('supervisor_id', $supervisor->id)
                ->where('id', '!=', $invitation->id)
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            return ['valid' => true, 'reason' => null, 'supervisor' => $supervisor];
        });

        if (! $result['valid']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $result['reason'],
                ], 422);
            }

            return redirect()
                ->route('admin.supervisors.invite.show', ['token' => $token])
                ->withErrors(['token' => $result['reason']]);
        }

        /** @var Supervisor|null $activatedSupervisor */
        $activatedSupervisor = $result['supervisor'] ?? null;
        if ($activatedSupervisor && $activatedSupervisor->user) {
            AuditLogService::record(
                'supervisors',
                'invite_accepted',
                "قبول الدعوة وتفعيل حساب المشرف: {$activatedSupervisor->user->name}",
                $activatedSupervisor,
                "المشرف: {$activatedSupervisor->user->name}",
                ['status' => Supervisor::STATUS_INVITED],
                ['status' => Supervisor::STATUS_ACTIVE],
                $activatedSupervisor->user
            );
        }

        return redirect()
            ->route('admin.login')
            ->with('success', 'تم تفعيل حسابك بنجاح، يمكنك تسجيل الدخول الآن.');
    }

    /**
     * @return array{valid: bool, reason: ?string, invitation: ?SupervisorInvitation, supervisor: ?Supervisor}
     */
    private function resolveUsableInvitation(string $token): array
    {
        $tokenHash = hash('sha256', trim($token));

        $invitation = SupervisorInvitation::query()
            ->with(['supervisor.user', 'supervisor.department', 'supervisor.roles'])
            ->where('token_hash', $tokenHash)
            ->first();

        $check = $this->validateInvitationRecord($invitation);

        return [
            'valid' => $check['valid'],
            'reason' => $check['reason'],
            'invitation' => $invitation,
            'supervisor' => $invitation?->supervisor,
        ];
    }

    /**
     * @return array{valid: bool, reason: ?string}
     */
    private function validateInvitationRecord(?SupervisorInvitation $invitation): array
    {
        if (! $invitation) {
            return [
                'valid' => false,
                'reason' => 'رابط الدعوة غير صالح أو غير موجود.',
            ];
        }

        if ($invitation->accepted_at !== null) {
            return [
                'valid' => false,
                'reason' => 'تم استخدام رابط التفعيل هذا مسبقاً، يمكنك تسجيل الدخول مباشرة.',
            ];
        }

        if ($invitation->revoked_at !== null) {
            return [
                'valid' => false,
                'reason' => 'تم إلغاء رابط الدعوة هذا وإصدار رابط جديد، يرجى استخدام أحدث رابط.',
            ];
        }

        if ($invitation->expires_at === null || $invitation->expires_at->isPast()) {
            return [
                'valid' => false,
                'reason' => 'انتهت صلاحية رابط التفعيل، يرجى طلب إعادة إرسال الدعوة من الإدارة.',
            ];
        }

        $supervisor = $invitation->supervisor;
        if (! $supervisor || ! $supervisor->user) {
            return [
                'valid' => false,
                'reason' => 'تعذر العثور على حساب المشرف المرتبط بهذه الدعوة.',
            ];
        }

        if (in_array($supervisor->status, [Supervisor::STATUS_SUSPENDED, Supervisor::STATUS_ARCHIVED], true)) {
            return [
                'valid' => false,
                'reason' => 'تم إيقاف أو أرشفة هذا الحساب، يرجى التواصل مع الإدارة.',
            ];
        }

        if ($supervisor->status !== Supervisor::STATUS_INVITED) {
            return [
                'valid' => false,
                'reason' => 'تم تفعيل هذا الحساب مسبقاً، يمكنك تسجيل الدخول مباشرة.',
            ];
        }

        return ['valid' => true, 'reason' => null];
    }
}
