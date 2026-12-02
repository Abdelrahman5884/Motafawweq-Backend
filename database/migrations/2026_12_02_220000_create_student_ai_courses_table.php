<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_ai_courses', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('title_ar', 160);
            $table->string('subject_ar', 120)->nullable();
            $table->string('description_ar', 500)->nullable();
            $table->string('color', 24)->default('#0284C7');
            $table->timestamps();

            $table->index(['student_id', 'created_at']);
        });

        Schema::table('student_converted_lectures', function (Blueprint $table): void {
            $table->foreignId('ai_course_id')
                ->nullable()
                ->after('lesson_id')
                ->constrained('student_ai_courses')
                ->nullOnDelete();

            $table->index(['student_id', 'ai_course_id']);
        });
    }

    public function down(): void
    {
        Schema::table('student_converted_lectures', function (Blueprint $table): void {
            $table->dropIndex(['student_id', 'ai_course_id']);
            $table->dropConstrainedForeignId('ai_course_id');
        });

        Schema::dropIfExists('student_ai_courses');
    }
};
