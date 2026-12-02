<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_attachments', function (Blueprint $table) {
            if (! Schema::hasColumn('lesson_attachments', 'uploaded_by_user_id')) {
                $table->foreignId('uploaded_by_user_id')
                    ->nullable()
                    ->after('teacher_id')
                    ->constrained('users')
                    ->nullOnDelete();

                $table->index(['lesson_id', 'uploaded_by_user_id']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('lesson_attachments', function (Blueprint $table) {
            if (Schema::hasColumn('lesson_attachments', 'uploaded_by_user_id')) {
                $table->dropConstrainedForeignId('uploaded_by_user_id');
            }
        });
    }
};
