<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_attendance_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('group_attendance_sessions', 'started_at')) {
                $table->timestamp('started_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('group_attendance_sessions', 'ended_at')) {
                $table->timestamp('ended_at')->nullable()->after('started_at');
            }
            if (! Schema::hasColumn('group_attendance_sessions', 'started_by')) {
                $table->foreignId('started_by')
                    ->nullable()
                    ->after('ended_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('group_attendance_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('group_attendance_sessions', 'started_by')) {
                $table->dropConstrainedForeignId('started_by');
            }
            $columns = array_values(array_filter(
                ['ended_at', 'started_at'],
                fn (string $col) => Schema::hasColumn('group_attendance_sessions', $col)
            ));
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
