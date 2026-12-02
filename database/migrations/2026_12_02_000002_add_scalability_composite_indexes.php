<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add composite indexes on hot query paths across Student, Teacher, Center, Parent & Admin portals
     * to prevent full table scans and lock contention under high concurrency.
     */
    public function up(): void
    {
        $definitions = [
            'student_direct_payments' => [
                ['cols' => ['student_id', 'status'], 'name' => 'idx_sdp_student_status'],
                ['cols' => ['teacher_id', 'course_id', 'status'], 'name' => 'idx_sdp_teacher_course_status'],
                ['cols' => ['teacher_id', 'status', 'paid_at'], 'name' => 'idx_sdp_teacher_status_paid'],
            ],
            'exam_submission_answers' => [
                ['cols' => ['exam_question_id', 'is_correct'], 'name' => 'idx_esa_question_correct'],
                ['cols' => ['exam_submission_id', 'is_correct', 'exam_question_id'], 'name' => 'idx_esa_sub_correct_q'],
            ],
            'exam_submissions' => [
                ['cols' => ['status', 'submitted_at', 'student_id'], 'name' => 'idx_es_status_submitted_std'],
                ['cols' => ['student_id', 'submitted_at'], 'name' => 'idx_es_student_submitted'],
                ['cols' => ['exam_id', 'status', 'score'], 'name' => 'idx_es_exam_status_score'],
            ],
            'group_attendance_records' => [
                ['cols' => ['student_id', 'scanned_at'], 'name' => 'idx_gar_student_scanned'],
                ['cols' => ['student_id', 'status'], 'name' => 'idx_gar_student_status'],
            ],
            'parent_student' => [
                ['cols' => ['student_id'], 'name' => 'idx_ps_student'],
            ],
            'lessons' => [
                ['cols' => ['course_id', 'status'], 'name' => 'idx_lessons_course_status'],
            ],
            'student_lesson_progresses' => [
                ['cols' => ['lesson_id', 'last_heartbeat_at'], 'name' => 'idx_slp_lesson_hb'],
                ['cols' => ['student_id', 'is_completed', 'completed_at'], 'name' => 'idx_slp_std_comp_at'],
            ],
            'student_daily_activities' => [
                ['cols' => ['activity_date'], 'name' => 'idx_sda_activity_date'],
                ['cols' => ['first_seen_at', 'student_id'], 'name' => 'idx_sda_first_seen_std'],
            ],
            'login_histories' => [
                ['cols' => ['status', 'created_at', 'user_id'], 'name' => 'idx_lh_status_created_user'],
            ],
            'personal_access_tokens' => [
                ['cols' => ['tokenable_type', 'last_used_at'], 'name' => 'idx_pat_type_last_used'],
                ['cols' => ['created_at'], 'name' => 'idx_pat_created_at'],
            ],
            'users' => [
                ['cols' => ['role', 'status'], 'name' => 'idx_users_role_status'],
                ['cols' => ['last_login_at'], 'name' => 'idx_users_last_login'],
            ],
            'student_profiles' => [
                ['cols' => ['grade_ar'], 'name' => 'idx_sp_grade_ar'],
                ['cols' => ['current_streak_days', 'last_active_date'], 'name' => 'idx_sp_streak_last_active'],
            ],
            'student_xp_ledgers' => [
                ['cols' => ['created_at', 'student_id', 'points'], 'name' => 'idx_sxl_created_std_pts'],
                ['cols' => ['student_id', 'points'], 'name' => 'idx_sxl_std_pts'],
            ],
            'course_certificates' => [
                ['cols' => ['student_id', 'status', 'issuer_type'], 'name' => 'idx_cc_std_status_issuer'],
            ],
            'homework_submissions' => [
                ['cols' => ['student_id', 'submitted_at'], 'name' => 'idx_hs_std_submitted'],
            ],
            'teacher_invoices' => [
                ['cols' => ['status', 'paid_at'], 'name' => 'idx_ti_status_paid'],
            ],
            'student_invoices' => [
                ['cols' => ['status', 'paid_at'], 'name' => 'idx_si_status_paid'],
            ],
            'center_invoices' => [
                ['cols' => ['status', 'paid_at'], 'name' => 'idx_ci_status_paid'],
            ],
            'student_subscriptions' => [
                ['cols' => ['status', 'renews_at', 'plan_tier'], 'name' => 'idx_ss_status_renews_tier'],
            ],
            'teacher_subscriptions' => [
                ['cols' => ['status', 'renews_at', 'plan_tier'], 'name' => 'idx_ts_status_renews_tier'],
            ],
            'center_subscriptions' => [
                ['cols' => ['status', 'renews_at', 'plan_tier'], 'name' => 'idx_cs_status_renews_tier'],
            ],
            'student_notifications' => [
                ['cols' => ['student_id', 'read_at', 'priority'], 'name' => 'idx_sn_std_read_prio'],
            ],
            'teacher_notifications' => [
                ['cols' => ['teacher_id', 'read_at', 'priority'], 'name' => 'idx_tn_tch_read_prio'],
            ],
            'center_notifications' => [
                ['cols' => ['center_id', 'read_at', 'priority'], 'name' => 'idx_cn_ctr_read_prio'],
            ],
            'parent_notifications' => [
                ['cols' => ['parent_id', 'read_at', 'priority'], 'name' => 'idx_pn_par_read_prio'],
            ],
            'security_audit_logs' => [
                ['cols' => ['level', 'created_at'], 'name' => 'idx_sal_level_created'],
                ['cols' => ['event', 'created_at'], 'name' => 'idx_sal_event_created'],
            ],
        ];

        foreach ($definitions as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($indexes): void {
                foreach ($indexes as $idx) {
                    $table->index($idx['cols'], $idx['name']);
                }
            });
        }
    }

    public function down(): void
    {
        $namesByTable = [
            'student_direct_payments' => ['idx_sdp_student_status', 'idx_sdp_teacher_course_status', 'idx_sdp_teacher_status_paid'],
            'exam_submission_answers' => ['idx_esa_question_correct', 'idx_esa_sub_correct_q'],
            'exam_submissions' => ['idx_es_status_submitted_std', 'idx_es_student_submitted', 'idx_es_exam_status_score'],
            'group_attendance_records' => ['idx_gar_student_scanned', 'idx_gar_student_status'],
            'parent_student' => ['idx_ps_student'],
            'lessons' => ['idx_lessons_course_status'],
            'student_lesson_progresses' => ['idx_slp_lesson_hb', 'idx_slp_std_comp_at'],
            'student_daily_activities' => ['idx_sda_activity_date', 'idx_sda_first_seen_std'],
            'login_histories' => ['idx_lh_status_created_user'],
            'personal_access_tokens' => ['idx_pat_type_last_used', 'idx_pat_created_at'],
            'users' => ['idx_users_role_status', 'idx_users_last_login'],
            'student_profiles' => ['idx_sp_grade_ar', 'idx_sp_streak_last_active'],
            'student_xp_ledgers' => ['idx_sxl_created_std_pts', 'idx_sxl_std_pts'],
            'course_certificates' => ['idx_cc_std_status_issuer'],
            'homework_submissions' => ['idx_hs_std_submitted'],
            'teacher_invoices' => ['idx_ti_status_paid'],
            'student_invoices' => ['idx_si_status_paid'],
            'center_invoices' => ['idx_ci_status_paid'],
            'student_subscriptions' => ['idx_ss_status_renews_tier'],
            'teacher_subscriptions' => ['idx_ts_status_renews_tier'],
            'center_subscriptions' => ['idx_cs_status_renews_tier'],
            'student_notifications' => ['idx_sn_std_read_prio'],
            'teacher_notifications' => ['idx_tn_tch_read_prio'],
            'center_notifications' => ['idx_cn_ctr_read_prio'],
            'parent_notifications' => ['idx_pn_par_read_prio'],
            'security_audit_logs' => ['idx_sal_level_created', 'idx_sal_event_created'],
        ];

        foreach ($namesByTable as $tableName => $names) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($names): void {
                foreach ($names as $name) {
                    $table->dropIndex($name);
                }
            });
        }
    }
};
