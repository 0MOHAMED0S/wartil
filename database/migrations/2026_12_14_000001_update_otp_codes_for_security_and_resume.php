<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('otp_codes', function (Blueprint $table) {
            $table->string('purpose', 32)->default('registration')->after('email');
            $table->string('otp_hash')->nullable()->after('otp');
            $table->timestamp('last_sent_at')->nullable()->after('otp_hash');
            $table->unsignedSmallInteger('verification_attempts')->default(0)->after('is_verified');
            $table->timestamp('verified_at')->nullable()->after('verification_attempts');
            $table->string('registration_token_hash', 64)->nullable()->after('verified_at');
            $table->timestamp('registration_expires_at')->nullable()->after('registration_token_hash');
            $table->timestamp('registration_completed_at')->nullable()->after('registration_expires_at');
        });

        // Normalize existing emails and remove duplicates before enforcing unique (email, purpose)
        $seen = [];
        $rows = DB::table('otp_codes')->orderByDesc('id')->get();
        foreach ($rows as $row) {
            $normalized = mb_strtolower(trim((string) $row->email), 'UTF-8');
            $purpose = $row->purpose ?: 'registration';
            $key = $normalized.'|'.$purpose;

            if (isset($seen[$key])) {
                DB::table('otp_codes')->where('id', $row->id)->delete();

                continue;
            }

            $seen[$key] = true;
            $updates = [];
            if ($normalized !== $row->email) {
                $updates['email'] = $normalized;
            }
            if ($row->last_sent_at === null && $row->created_at !== null) {
                $updates['last_sent_at'] = $row->created_at;
            }
            if (! empty($updates)) {
                DB::table('otp_codes')->where('id', $row->id)->update($updates);
            }
        }

        Schema::table('otp_codes', function (Blueprint $table) {
            $table->unique(['email', 'purpose'], 'otp_codes_email_purpose_unique');
            $table->index('registration_token_hash', 'otp_codes_registration_token_hash_index');
        });
    }

    public function down(): void
    {
        Schema::table('otp_codes', function (Blueprint $table) {
            $table->dropUnique('otp_codes_email_purpose_unique');
            $table->dropIndex('otp_codes_registration_token_hash_index');
            $table->dropColumn([
                'purpose',
                'otp_hash',
                'last_sent_at',
                'verification_attempts',
                'verified_at',
                'registration_token_hash',
                'registration_expires_at',
                'registration_completed_at',
            ]);
        });
    }
};
