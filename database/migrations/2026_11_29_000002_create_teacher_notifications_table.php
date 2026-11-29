<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_notifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('teacher_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('type', 64);
            $table->string('category', 32);
            $table->string('priority', 16)->default('normal'); // normal | urgent
            $table->string('title_ar', 220);
            $table->string('title_en', 220);
            $table->text('body_ar');
            $table->text('body_en');
            $table->string('action_url', 320)->nullable();
            $table->string('actor_name', 120)->nullable();
            $table->json('metadata')->nullable();
            $table->string('dedupe_key', 180)->nullable()->unique();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['teacher_id', 'read_at', 'created_at'], 'tchr_notif_unread_idx');
            $table->index(['teacher_id', 'category', 'created_at'], 'tchr_notif_cat_idx');
            $table->index(['teacher_id', 'created_at'], 'tchr_notif_chron_idx');
        });

        if (Schema::hasTable('teacher_profiles') && ! Schema::hasColumn('teacher_profiles', 'notifications')) {
            Schema::table('teacher_profiles', function (Blueprint $table) {
                $table->json('notifications')->nullable()->after('notify_exam_submission');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_notifications');

        if (Schema::hasTable('teacher_profiles') && Schema::hasColumn('teacher_profiles', 'notifications')) {
            Schema::table('teacher_profiles', function (Blueprint $table) {
                $table->dropColumn('notifications');
            });
        }
    }
};
