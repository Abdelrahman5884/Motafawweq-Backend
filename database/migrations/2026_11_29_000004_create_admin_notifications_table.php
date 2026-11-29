<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_notifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('admin_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('type', 64);
            $table->string('category', 32);
            $table->string('priority', 16)->default('normal'); // normal | urgent | alarm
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

            $table->index(['admin_id', 'read_at', 'created_at'], 'adm_notif_unread_idx');
            $table->index(['admin_id', 'category', 'created_at'], 'adm_notif_cat_idx');
            $table->index(['admin_id', 'priority', 'read_at'], 'adm_notif_prio_idx');
        });

        Schema::create('admin_notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->json('preferences')->nullable();
            $table->boolean('subscription_alarm_enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notification_preferences');
        Schema::dropIfExists('admin_notifications');
    }
};
