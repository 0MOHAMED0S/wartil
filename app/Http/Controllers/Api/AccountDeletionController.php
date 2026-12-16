<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * AccountDeletionController
 *
 * Handles the "delete my account" endpoint for both students and teachers.
 */
class AccountDeletionController extends Controller
{
    /**
     * Delete the authenticated user (student or teacher).
     */
    public function destroy(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        DB::beginTransaction();
        try {
            $deletedEmail = 'deleted_'.$user->id.'_'.time().'_'.$user->email;
            $originalEmail = $user->email;

            // ---------- 1. Student cleanup ----------
            $student = Student::withTrashed()->where('user_id', $user->id)->first();
            if ($student) {
                // Remove student favorites
                DB::table('favorites')
                    ->where('student_id', $student->id)
                    ->delete();

                // Make student phone NULL and soft-delete (preserves historical call_sessions FK integrity)
                DB::table('students')
                    ->where('id', $student->id)
                    ->update([
                        'phone' => null,
                        'deleted_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            // Ratings & Slot bookings belong to the user via `user_id`
            DB::table('ratings')->where('user_id', $user->id)->delete();
            DB::table('slot_bookings')->where('user_id', $user->id)->delete();

            // ---------- 2. Teacher & Teacher_application cleanup ----------
            $teacher = Teacher::withTrashed()->where('user_id', $user->id)->first();
            $applicationId = null;

            if ($teacher) {
                $applicationId = $teacher->teacher_application_id;

                // Detach teacher favorites (favorites.teacher_id references teacher_applications.id) & tracks
                if ($applicationId) {
                    DB::table('favorites')
                        ->where('teacher_id', $applicationId)
                        ->delete();

                    if (Schema::hasTable('teacher_application_tracks')) {
                        $teacher->tracks()->detach();
                    }
                }

                // Remove VoIP push tokens so the deleted teacher never receives incoming call pushes
                if (Schema::hasTable('teacher_voip_tokens')) {
                    DB::table('teacher_voip_tokens')
                        ->where('teacher_id', $teacher->id)
                        ->delete();
                }

                // Clear optional phone column and mark teacher offline before soft-deleting
                $teacherUpdates = ['updated_at' => now()];
                if (Schema::hasColumn('teachers', 'phone')) {
                    $teacherUpdates['phone'] = null;
                }
                if (Schema::hasColumn('teachers', 'is_online')) {
                    $teacherUpdates['is_online'] = false;
                }
                DB::table('teachers')
                    ->where('id', $teacher->id)
                    ->update($teacherUpdates);

                // Soft-delete the teacher profile (preserves historical call_sessions & ratings FK integrity)
                if (! $teacher->trashed()) {
                    $teacher->delete();
                }
            }

            // Find the Teacher_application by teacher_application_id OR by the user's email
            $applicationQuery = DB::table('teacher_applications');
            if ($applicationId) {
                $applicationQuery->where('id', $applicationId)->orWhere('email', $originalEmail);
            } else {
                $applicationQuery->where('email', $originalEmail);
            }

            // Update email to deleted and phone to null in teacher_applications
            $applicationQuery->update([
                'email' => $deletedEmail,
                'phone' => null,
                'updated_at' => now(),
            ]);

            // ---------- 3. User email update & soft-delete ----------
            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'email' => $deletedEmail,
                    'deleted_at' => now(),
                    'updated_at' => now(),
                ]);

            // Revoke active API tokens (if using Sanctum/Passport)
            if (method_exists($user, 'tokens')) {
                $user->tokens()->delete();
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Account deleted successfully.',
            ], Response::HTTP_OK);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Account deletion error (user_id='.$user->id.'): '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Failed to delete account.',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
