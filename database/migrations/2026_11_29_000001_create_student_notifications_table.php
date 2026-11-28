<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_notifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 64);
            $table->string('category', 32);
            $table->string('priority', 16)->default('normal'); // low, normal, high, urgent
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

            // Composite indexes for O(log N) unread badge, category filtering, and chronological pagination
            $table->index(['student_id', 'read_at', 'created_at'], 'std_notif_unread_idx');
            $table->index(['student_id', 'category', 'created_at'], 'std_notif_cat_idx');
            $table->index(['student_id', 'created_at'], 'std_notif_chron_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_notifications');
    }
};
