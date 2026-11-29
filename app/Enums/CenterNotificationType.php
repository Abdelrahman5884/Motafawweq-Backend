<?php

namespace App\Enums;

enum CenterNotificationType: string
{
    // 1. Students & Cohorts (الطلاب والمجموعات)
    case STUDENT_JOIN_REQUEST = 'student_join_request';               // C1
    case STUDENT_INVITATION_RESPONSE = 'student_invitation_response'; // C2
    case STUDENT_LEFT_GROUP = 'student_left_group';                   // C3
    case GROUP_CAPACITY_ALERT = 'group_capacity_alert';               // C4

    // 2. Affiliated Teachers (المعلمون والدعوات)
    case TEACHER_INVITATION_RESPONSE = 'teacher_invitation_response'; // C5
    case TEACHER_INVITE_STALE = 'teacher_invite_stale';               // C6

    // 3. Attendance & Operations Tasks (الحضور والمهام التشغيلية)
    case ABSENCE_SPIKE_ALERT = 'absence_spike_alert';                 // C7
    case TASK_OVERDUE_ALERT = 'task_overdue_alert';                   // C8

    // 4. Parents & Inquiries (أولياء الأمور والتواصل)
    case PARENT_INQUIRY_RECEIVED = 'parent_inquiry_received';         // C9

    // 5. Financials & Tuition Dues (الماليات والمستحقات)
    case STUDENT_PAYMENT_RECEIVED = 'student_payment_received';       // C10
    case OUTSTANDING_DUES_REMINDER = 'outstanding_dues_reminder';     // C11
    case PAYOUT_STATUS_UPDATED = 'payout_status_updated';             // C12

    // 6. Subscriptions & Plan Quotas (الاشتراكات والباقة)
    case SUBSCRIPTION_STATUS_UPDATED = 'subscription_status_updated'; // C13
    case SUBSCRIPTION_EXPIRING = 'subscription_expiring';             // C14
    case PLAN_QUOTA_NEAR_LIMIT = 'plan_quota_near_limit';             // C15

    // 7. Verification, Announcements & Security (التوثيق والإدارة والأمان)
    case CENTER_VERIFICATION_STATUS = 'center_verification_status';   // C16
    case PLATFORM_ANNOUNCEMENT = 'platform_announcement';             // C17
    case SECURITY_ALERT = 'security_alert';                           // C18

    public function category(): string
    {
        return match ($this) {
            self::STUDENT_JOIN_REQUEST,
            self::STUDENT_INVITATION_RESPONSE,
            self::STUDENT_LEFT_GROUP,
            self::GROUP_CAPACITY_ALERT => 'students',

            self::TEACHER_INVITATION_RESPONSE,
            self::TEACHER_INVITE_STALE => 'teachers',

            self::ABSENCE_SPIKE_ALERT,
            self::TASK_OVERDUE_ALERT => 'attendance',

            self::PARENT_INQUIRY_RECEIVED => 'parents',

            self::STUDENT_PAYMENT_RECEIVED,
            self::OUTSTANDING_DUES_REMINDER,
            self::PAYOUT_STATUS_UPDATED => 'financials',

            self::SUBSCRIPTION_STATUS_UPDATED,
            self::SUBSCRIPTION_EXPIRING,
            self::PLAN_QUOTA_NEAR_LIMIT => 'billing',

            self::CENTER_VERIFICATION_STATUS,
            self::PLATFORM_ANNOUNCEMENT,
            self::SECURITY_ALERT => 'system',
        };
    }

    public function defaultPriority(): string
    {
        return match ($this) {
            self::TEACHER_INVITATION_RESPONSE,
            self::ABSENCE_SPIKE_ALERT,
            self::PARENT_INQUIRY_RECEIVED,
            self::STUDENT_PAYMENT_RECEIVED,
            self::PAYOUT_STATUS_UPDATED,
            self::SUBSCRIPTION_STATUS_UPDATED,
            self::SUBSCRIPTION_EXPIRING,
            self::CENTER_VERIFICATION_STATUS,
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
            'teachers',
            'attendance',
            'parents',
            'financials',
            'billing',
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
