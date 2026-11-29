<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_notifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('parent_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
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

            $table->index(['parent_id', 'read_at', 'created_at'], 'par_notif_unread_idx');
            $table->index(['parent_id', 'category', 'created_at'], 'par_notif_cat_idx');
            $table->index(['parent_id', 'student_id', 'created_at'], 'par_notif_child_idx');
        });

        Schema::create('parent_notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->json('preferences')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_notification_preferences');
        Schema::dropIfExists('parent_notifications');
    }
};
