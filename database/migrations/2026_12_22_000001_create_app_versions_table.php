<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_versions')) {
            Schema::create('app_versions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('app_type', 20);
                $table->string('platform', 20);
                $table->string('min_version', 30)->default('1.0.0');
                $table->unsignedInteger('min_build_number')->default(1);
                $table->string('latest_version', 30)->default('1.0.0');
                $table->unsignedInteger('latest_build_number')->default(1);
                $table->boolean('enforce_http_426')->default(false);
                $table->string('store_url', 500)->nullable();
                $table->string('title_ar', 150)->default('يتوفر تحديث جديد');
                $table->string('title_en', 150)->default('New Update Available');
                $table->text('message_ar');
                $table->text('message_en');
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();

                $table->unique(['app_type', 'platform']);
            });
        }

        $now = now();
        $defaultMessageAr = 'يتوفر إصدار جديد يتضمن تحسينات مهمة على الأداء والمكالمات. يرجى التحديث للمتابعة.';
        $defaultMessageEn = 'A new version with important improvements is available. Please update to continue.';

        $defaults = [
            [
                'app_type' => 'teacher',
                'platform' => 'android',
                'store_url' => 'https://play.google.com/store/apps/details?id=com.wartilteacher.app',
            ],
            [
                'app_type' => 'teacher',
                'platform' => 'ios',
                'store_url' => 'https://apps.apple.com/app/id6833252122',
            ],
            [
                'app_type' => 'student',
                'platform' => 'android',
                'store_url' => 'https://play.google.com/store/apps/details?id=com.wartil.app',
            ],
            [
                'app_type' => 'student',
                'platform' => 'ios',
                'store_url' => 'https://apps.apple.com/app/id6833256285',
            ],
        ];

        foreach ($defaults as $item) {
            DB::table('app_versions')->insertOrIgnore([
                'app_type' => $item['app_type'],
                'platform' => $item['platform'],
                'min_version' => '1.0.0',
                'min_build_number' => 1,
                'latest_version' => '1.0.0',
                'latest_build_number' => 1,
                'enforce_http_426' => false,
                'store_url' => $item['store_url'],
                'title_ar' => 'يتوفر تحديث جديد',
                'title_en' => 'New Update Available',
                'message_ar' => $defaultMessageAr,
                'message_en' => $defaultMessageEn,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_versions');
    }
};

