<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->foreignId('study_group_id')
                ->nullable()
                ->after('course_id')
                ->constrained('study_groups')
                ->nullOnDelete();

            $table->foreignId('center_id')
                ->nullable()
                ->after('study_group_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['center_id', 'status', 'created_at'], 'idx_exams_center_status_created');
            $table->index(['study_group_id', 'status', 'created_at'], 'idx_exams_group_status_created');
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropIndex('idx_exams_center_status_created');
            $table->dropIndex('idx_exams_group_status_created');
            $table->dropConstrainedForeignId('center_id');
            $table->dropConstrainedForeignId('study_group_id');
        });
    }
};
