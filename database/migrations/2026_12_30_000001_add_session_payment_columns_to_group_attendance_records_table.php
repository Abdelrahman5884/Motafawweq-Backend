<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_attendance_records', function (Blueprint $table) {
            if (! Schema::hasColumn('group_attendance_records', 'payment_status')) {
                $table->string('payment_status', 20)->default('unpaid')->after('status');
            }
            if (! Schema::hasColumn('group_attendance_records', 'paid_amount_egp')) {
                $table->decimal('paid_amount_egp', 10, 2)->default(0)->after('payment_status');
            }
            if (! Schema::hasColumn('group_attendance_records', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('paid_amount_egp');
            }
        });

        Schema::table('group_attendance_records', function (Blueprint $table) {
            $table->index(['attendance_session_id', 'payment_status'], 'gar_session_payment_idx');
        });
    }

    public function down(): void
    {
        Schema::table('group_attendance_records', function (Blueprint $table) {
            $table->dropIndex('gar_session_payment_idx');
            $columns = array_values(array_filter(
                ['paid_at', 'paid_amount_egp', 'payment_status'],
                fn (string $col) => Schema::hasColumn('group_attendance_records', $col)
            ));
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
