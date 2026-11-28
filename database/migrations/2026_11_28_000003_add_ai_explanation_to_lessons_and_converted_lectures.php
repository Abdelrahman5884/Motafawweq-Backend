<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lessons') && ! Schema::hasColumn('lessons', 'ai_explanation')) {
            Schema::table('lessons', function (Blueprint $table) {
                $table->json('ai_explanation')->nullable()->after('ai_features_requested');
            });
        }

        if (Schema::hasTable('student_converted_lectures') && ! Schema::hasColumn('student_converted_lectures', 'ai_explanation')) {
            Schema::table('student_converted_lectures', function (Blueprint $table) {
                $table->json('ai_explanation')->nullable()->after('summary_ar');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lessons') && Schema::hasColumn('lessons', 'ai_explanation')) {
            Schema::table('lessons', function (Blueprint $table) {
                $table->dropColumn('ai_explanation');
            });
        }

        if (Schema::hasTable('student_converted_lectures') && Schema::hasColumn('student_converted_lectures', 'ai_explanation')) {
            Schema::table('student_converted_lectures', function (Blueprint $table) {
                $table->dropColumn('ai_explanation');
            });
        }
    }
};
