<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exam_submissions')) {
            Schema::table('exam_submissions', function (Blueprint $table): void {
                $table->index(['student_id', 'created_at'], 'idx_es_student_created');
            });
        }

        if (Schema::hasTable('homework_submissions')) {
            Schema::table('homework_submissions', function (Blueprint $table): void {
                $table->index(['student_id', 'created_at'], 'idx_hs_student_created');
            });
        }

        if (Schema::hasTable('lessons')) {
            Schema::table('lessons', function (Blueprint $table): void {
                $table->index(['course_id', 'created_at'], 'idx_lessons_course_created');
            });
        }

        if (Schema::hasTable('exams')) {
            Schema::table('exams', function (Blueprint $table): void {
                $table->index(['course_id', 'status', 'created_at'], 'idx_exams_course_status_created');
            });
        }

        if (Schema::hasTable('league_participants')) {
            Schema::table('league_participants', function (Blueprint $table): void {
                $table->index(['course_league_id', 'xp_points', 'streak_days'], 'idx_lp_league_xp_streak');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('exam_submissions')) {
            Schema::table('exam_submissions', function (Blueprint $table): void {
                $table->dropIndex('idx_es_student_created');
            });
        }

        if (Schema::hasTable('homework_submissions')) {
            Schema::table('homework_submissions', function (Blueprint $table): void {
                $table->dropIndex('idx_hs_student_created');
            });
        }

        if (Schema::hasTable('lessons')) {
            Schema::table('lessons', function (Blueprint $table): void {
                $table->dropIndex('idx_lessons_course_created');
            });
        }

        if (Schema::hasTable('exams')) {
            Schema::table('exams', function (Blueprint $table): void {
                $table->dropIndex('idx_exams_course_status_created');
            });
        }

        if (Schema::hasTable('league_participants')) {
            Schema::table('league_participants', function (Blueprint $table): void {
                $table->dropIndex('idx_lp_league_xp_streak');
            });
        }
    }
};
