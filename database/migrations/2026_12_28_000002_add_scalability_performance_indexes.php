<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add verified missing composite & foreign-key indexes identified in the
     * platform scalability audit to prevent full table scans under high load.
     */
    public function up(): void
    {
        $addIndex = static function (string $tableName, array $columns, string $indexName): void {
            if (! Schema::hasTable($tableName)) {
                return;
            }
            foreach ($columns as $col) {
                if (! Schema::hasColumn($tableName, $col)) {
                    return;
                }
            }
            try {
                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName): void {
                    $table->index($columns, $indexName);
                });
            } catch (Throwable) {
                // Index already exists on this driver
            }
        };

        // 1. Public & Student course catalog queries without teacher_id filter
        $addIndex('courses', ['status', 'deleted_at', 'created_at'], 'idx_courses_status_deleted_created');
        $addIndex('courses', ['status', 'grade_ar'], 'idx_courses_status_grade');

        // 2. Active AI jobs concurrency check in AiCreditService::assertCanStartAi()
        $addIndex('ai_processing_jobs', ['user_id', 'status', 'created_at'], 'idx_ai_jobs_user_status_created');

        // 3. AI credit wallet & ledger FKs created after the initial FK index migration
        $addIndex('ai_credit_transactions', ['wallet_id'], 'idx_ai_credit_tx_wallet_id');
        $addIndex('ai_credit_purchases', ['reviewed_by'], 'idx_ai_credit_purchases_reviewed_by');
        $addIndex('user_ai_credit_wallets', ['plan_tier'], 'idx_ai_credit_wallets_plan_tier');

        // 4. Upcoming deadline & smart reminder scans on exams and homeworks
        $addIndex('exams', ['status', 'due_date'], 'idx_exams_status_due_date');
        $addIndex('homeworks', ['due_date'], 'idx_homeworks_due_date');

        // 5. Active course league lookup during exam submission & streak sync
        $addIndex('course_leagues', ['course_id', 'is_active', 'crowned_at'], 'idx_course_leagues_course_active_crowned');

        // 6. Admin attendance time-range reporting
        $addIndex('group_attendance_records', ['created_at'], 'idx_group_att_records_created_at');

        // 7. Center & Teacher barcode/passcode/phone gate scanner lookups
        $addIndex('group_enrollments', ['study_group_id', 'student_passcode'], 'idx_group_enrollments_group_passcode');
        $addIndex('group_enrollments', ['study_group_id', 'student_phone_override'], 'idx_group_enrollments_group_phone');

        // 8. Student XP ledger lookup by student + source + recency
        $addIndex('student_xp_ledgers', ['student_id', 'source_type', 'created_at'], 'idx_student_xp_student_source_created');
    }

    public function down(): void
    {
        $dropIndex = static function (string $tableName, string $indexName): void {
            if (! Schema::hasTable($tableName)) {
                return;
            }
            try {
                Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                    $table->dropIndex($indexName);
                });
            } catch (Throwable) {
                // Already dropped
            }
        };

        $dropIndex('courses', 'idx_courses_status_deleted_created');
        $dropIndex('courses', 'idx_courses_status_grade');
        $dropIndex('ai_processing_jobs', 'idx_ai_jobs_user_status_created');
        $dropIndex('ai_credit_transactions', 'idx_ai_credit_tx_wallet_id');
        $dropIndex('ai_credit_purchases', 'idx_ai_credit_purchases_reviewed_by');
        $dropIndex('user_ai_credit_wallets', 'idx_ai_credit_wallets_plan_tier');
        $dropIndex('exams', 'idx_exams_status_due_date');
        $dropIndex('homeworks', 'idx_homeworks_due_date');
        $dropIndex('course_leagues', 'idx_course_leagues_course_active_crowned');
        $dropIndex('group_attendance_records', 'idx_group_att_records_created_at');
        $dropIndex('group_enrollments', 'idx_group_enrollments_group_passcode');
        $dropIndex('group_enrollments', 'idx_group_enrollments_group_phone');
        $dropIndex('student_xp_ledgers', 'idx_student_xp_student_source_created');
    }
};
