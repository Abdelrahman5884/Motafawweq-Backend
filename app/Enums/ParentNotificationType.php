<?php

namespace App\Enums;

enum ParentNotificationType: string
{
    // 1. Attendance & Gate Arrival (الحضور والغياب)
    case CHILD_CHECKED_IN = 'child_checked_in';                     // P1
    case CHILD_ABSENCE_ALERT = 'child_absence_alert';               // P2 (urgent)
    case CHILD_LATE_ARRIVAL = 'child_late_arrival';                 // P3 (urgent)

    // 2. Academics: Exams, Homework & Risk Radar (الدرجات والواجبات)
    case CHILD_EXAM_RESULT = 'child_exam_result';                   // P4
    case CHILD_HOMEWORK_GRADED = 'child_homework_graded';           // P5
    case CHILD_HOMEWORK_OVERDUE_REMINDER = 'child_homework_overdue'; // P6 (urgent)
    case CHILD_RISK_ALERT = 'child_risk_alert';                     // P7 (urgent)

    // 3. Achievements & Verified Certificates (الإنجازات والشهادات)
    case CHILD_CERTIFICATE_ISSUED = 'child_certificate_issued';     // P8

    // 4. Tuition, Dues & Subscriptions (المصروفات والاشتراكات)
    case TUITION_DUE_REMINDER = 'tuition_due_reminder';             // P9 (urgent)
    case TUITION_PAID_CONFIRMED = 'tuition_paid_confirmed';         // P10
    case CHILD_SUBSCRIPTION_UPDATED = 'child_subscription_updated'; // P11

    // 5. System, Account Links & Security (الأمان والمنصة — غير قابل للكتم)
    case CHILD_LINK_UPDATED = 'child_link_updated';                 // P12
    case PLATFORM_ANNOUNCEMENT = 'platform_announcement';           // P13
    case SECURITY_ALERT = 'security_alert';                         // P14 (urgent)

    public function category(): string
    {
        return match ($this) {
            self::CHILD_CHECKED_IN,
            self::CHILD_ABSENCE_ALERT,
            self::CHILD_LATE_ARRIVAL => 'attendance',

            self::CHILD_EXAM_RESULT,
            self::CHILD_HOMEWORK_GRADED,
            self::CHILD_HOMEWORK_OVERDUE_REMINDER,
            self::CHILD_RISK_ALERT => 'academics',

            self::CHILD_CERTIFICATE_ISSUED => 'achievements',

            self::TUITION_DUE_REMINDER,
            self::TUITION_PAID_CONFIRMED,
            self::CHILD_SUBSCRIPTION_UPDATED => 'financials',

            self::CHILD_LINK_UPDATED,
            self::PLATFORM_ANNOUNCEMENT,
            self::SECURITY_ALERT => 'system',
        };
    }

    public function defaultPriority(): string
    {
        return match ($this) {
            self::CHILD_ABSENCE_ALERT,
            self::CHILD_LATE_ARRIVAL,
            self::CHILD_HOMEWORK_OVERDUE_REMINDER,
            self::CHILD_RISK_ALERT,
            self::TUITION_DUE_REMINDER,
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
            'attendance',
            'academics',
            'achievements',
            'financials',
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
