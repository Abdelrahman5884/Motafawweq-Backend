<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Covering indexes for foreign keys identified by Postgres performance advisors.
     *
     * @var array<string, list<string>>
     */
    private const FOREIGN_KEY_INDEXES = [
        'center_absence_alerts' => ['group_enrollment_id', 'sent_by', 'student_id'],
        'center_announcements' => ['branch_id'],
        'center_backups' => ['triggered_by'],
        'center_connected_users' => ['branch_id', 'connected_by', 'user_id'],
        'center_expenses' => ['branch_id', 'recorded_by'],
        'center_invoices' => ['subscription_id'],
        'center_queue_completions' => ['completed_by', 'schedule_slot_id', 'study_group_id'],
        'center_rooms' => ['branch_id'],
        'center_staff' => ['branch_id', 'user_id'],
        'center_subscriptions' => ['reviewed_by'],
        'center_tasks' => ['assigned_staff_id', 'branch_id'],
        'center_teacher_settlements' => ['approved_by', 'center_teacher_id'],
        'center_teachers' => ['branch_id', 'teacher_user_id'],
        'course_certificates' => ['course_id'],
        'courses' => ['moderated_by'],
        'exam_submissions' => ['graded_by'],
        'group_attendance_records' => ['recorded_by'],
        'group_attendance_sessions' => ['center_room_id', 'schedule_slot_id'],
        'homework_submissions' => ['graded_by'],
        'lesson_attachments' => ['uploaded_by_user_id'],
        'ministry_curricula' => ['created_by', 'updated_by'],
        'parent_inquiries' => ['teacher_id'],
        'parent_notifications' => ['student_id'],
        'platform_announcements' => ['created_by'],
        'platform_champions' => ['approved_by', 'created_by', 'republic_league_id'],
        'platform_expenses' => ['created_by', 'updated_by'],
        'platform_payout_requests' => ['processed_by'],
        'platform_settings' => ['updated_by'],
        'platform_subscription_plans' => ['updated_by'],
        'republic_leagues' => ['started_by'],
        'student_converted_lectures' => ['ai_course_id', 'lesson_id'],
        'student_direct_payments' => ['course_id', 'payout_account_id', 'study_group_id'],
        'student_invoices' => ['subscription_id'],
        'student_lesson_notes' => ['lesson_id'],
        'student_lesson_progresses' => ['course_id'],
        'student_risk_signals' => ['study_group_id'],
        'student_subscriptions' => ['reviewed_by'],
        'study_groups' => ['center_branch_id', 'center_room_id', 'center_teacher_id', 'course_id'],
        'teacher_invoices' => ['subscription_id'],
        'teacher_profiles' => ['verified_by'],
        'teacher_subscriptions' => ['reviewed_by'],
    ];

    private function indexName(string $table, string $column): string
    {
        return 'idx_fk_' . substr(md5($table . '_' . $column), 0, 12) . '_' . substr($column, 0, 32);
    }

    public function up(): void
    {
        foreach (self::FOREIGN_KEY_INDEXES as $tableName => $columns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $columns): void {
                foreach ($columns as $column) {
                    if (! Schema::hasColumn($tableName, $column)) {
                        continue;
                    }

                    $idx = $this->indexName($tableName, $column);
                    if (! Schema::hasIndex($tableName, $idx)) {
                        $table->index($column, $idx);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::FOREIGN_KEY_INDEXES as $tableName => $columns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $columns): void {
                foreach ($columns as $column) {
                    $idx = $this->indexName($tableName, $column);
                    if (Schema::hasIndex($tableName, $idx)) {
                        $table->dropIndex($idx);
                    }
                }
            });
        }
    }
};
