<?php

namespace App\Enums;

enum TeacherNotificationType: string
{
    // 1. Students & Study Groups (الطلاب والمجموعات)
    case STUDENT_JOIN_REQUEST = 'student_join_request';               // T1
    case INVITATION_RESPONSE = 'invitation_response';                 // T2
    case STUDENT_LEFT_GROUP = 'student_left_group';                   // T3
    case GROUP_CAPACITY_ALERT = 'group_capacity_alert';               // T4

    // 2. Exams & Grading (الامتحانات والتصحيح)
    case EXAM_ESSAY_SUBMITTED = 'exam_essay_submitted';               // T5
    case EXAM_SUBMITTED_AUTO = 'exam_submitted_auto';                 // T6
    case PENDING_EXAM_GRADING_REMINDER = 'pending_exam_grading_reminder'; // T7

    // 3. Homeworks (الواجبات المنزلية)
    case HOMEWORK_SUBMITTED = 'homework_submitted';                   // T8
    case PENDING_HOMEWORK_GRADING_REMINDER = 'pending_homework_grading_reminder'; // T9

    // 4. Studio, AI & Content (الاستوديو والذكاء الاصطناعي والمحتوى)
    case LESSON_AI_PROCESSED = 'lesson_ai_processed';                 // T10
    case COURSE_MODERATION_UPDATED = 'course_moderation_updated';     // T11

    // 5. Educational Centers (السناتر التعليمية)
    case CENTER_INVITATION_RECEIVED = 'center_invitation_received';   // T12
    case CENTER_SCHEDULE_UPDATED = 'center_schedule_updated';         // T13
    case CENTER_SETTLEMENT_APPROVED = 'center_settlement_approved';   // T14

    // 6. Financials & Subscriptions (الماليات والاشتراكات)
    case DIRECT_PAYMENT_RECEIVED = 'direct_payment_received';         // T15
    case PAYOUT_STATUS_UPDATED = 'payout_status_updated';             // T16
    case SUBSCRIPTION_STATUS_UPDATED = 'subscription_status_updated'; // T17
    case SUBSCRIPTION_EXPIRING = 'subscription_expiring';             // T18
    case PLAN_QUOTA_NEAR_LIMIT = 'plan_quota_near_limit';             // T19

    // 7. Parents & Student Risk Radar (أولياء الأمور ورادار الطلاب)
    case PARENT_INQUIRY_RECEIVED = 'parent_inquiry_received';         // T20
    case AT_RISK_STUDENT_ALERT = 'at_risk_student_alert';             // T21

    // 8. Leagues & Certificates (الدوريات والشهادات)
    case LEAGUE_ENDING_OR_READY_TO_CROWN = 'league_ending_or_ready_to_crown'; // T22
    case COURSE_CERTIFICATE_CLAIMED = 'course_certificate_claimed';           // T23

    // 9. Verification, Platform & Security (التوثيق والإدارة والأمان)
    case KYC_VERIFICATION_STATUS = 'kyc_verification_status';         // T24
    case PLATFORM_ANNOUNCEMENT = 'platform_announcement';             // T25
    case SECURITY_ALERT = 'security_alert';                           // T26

    public function category(): string
    {
        return match ($this) {
            self::STUDENT_JOIN_REQUEST,
            self::INVITATION_RESPONSE,
            self::STUDENT_LEFT_GROUP,
            self::GROUP_CAPACITY_ALERT => 'students',

            self::EXAM_ESSAY_SUBMITTED,
            self::EXAM_SUBMITTED_AUTO,
            self::PENDING_EXAM_GRADING_REMINDER => 'exams',

            self::HOMEWORK_SUBMITTED,
            self::PENDING_HOMEWORK_GRADING_REMINDER => 'homeworks',

            self::LESSON_AI_PROCESSED,
            self::COURSE_MODERATION_UPDATED => 'studio',

            self::CENTER_INVITATION_RECEIVED,
            self::CENTER_SCHEDULE_UPDATED,
            self::CENTER_SETTLEMENT_APPROVED => 'centers',

            self::DIRECT_PAYMENT_RECEIVED,
            self::PAYOUT_STATUS_UPDATED,
            self::SUBSCRIPTION_STATUS_UPDATED,
            self::SUBSCRIPTION_EXPIRING,
            self::PLAN_QUOTA_NEAR_LIMIT => 'financials',

            self::PARENT_INQUIRY_RECEIVED,
            self::AT_RISK_STUDENT_ALERT => 'alerts',

            self::LEAGUE_ENDING_OR_READY_TO_CROWN,
            self::COURSE_CERTIFICATE_CLAIMED => 'leagues',

            self::KYC_VERIFICATION_STATUS,
            self::PLATFORM_ANNOUNCEMENT,
            self::SECURITY_ALERT => 'system',
        };
    }

    public function defaultPriority(): string
    {
        return match ($this) {
            self::EXAM_ESSAY_SUBMITTED,
            self::CENTER_INVITATION_RECEIVED,
            self::DIRECT_PAYMENT_RECEIVED,
            self::PAYOUT_STATUS_UPDATED,
            self::SUBSCRIPTION_STATUS_UPDATED,
            self::SUBSCRIPTION_EXPIRING,
            self::AT_RISK_STUDENT_ALERT,
            self::KYC_VERIFICATION_STATUS,
            self::SECURITY_ALERT => 'urgent',
            default => 'normal',
        };
    }

    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return [
            'students',
            'exams',
            'homeworks',
            'studio',
            'centers',
            'financials',
            'alerts',
            'leagues',
            'system',
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
