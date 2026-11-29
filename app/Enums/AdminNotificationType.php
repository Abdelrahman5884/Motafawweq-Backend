<?php

namespace App\Enums;

enum AdminNotificationType: string
{
    // 1. Subscriptions (طلبات الاشتراك — مزوّدة بمنبه مستمر)
    case SUBSCRIPTION_REQUEST_RECEIVED = 'subscription_request_received'; // A1 (ALARM)
    case SUBSCRIPTION_CANCELLED = 'subscription_cancelled';               // A2
    case PENDING_SUBSCRIPTIONS_REMINDER = 'pending_subscriptions_reminder'; // A3 (ALARM)

    // 2. Financials & Payouts (الماليات والسحب)
    case PAYOUT_REQUEST_RECEIVED = 'payout_request_received';             // A4
    case PENDING_PAYOUTS_REMINDER = 'pending_payouts_reminder';           // A5

    // 3. Users & KYC Verification (المستخدمون والتوثيق)
    case NEW_USER_REGISTERED = 'new_user_registered';                     // A6
    case KYC_QUEUE_PENDING = 'kyc_queue_pending';                         // A7

    // 4. Content & Competitions (المقررات ودوري الجمهورية)
    case NEW_COURSE_SUBMITTED = 'new_course_submitted';                   // A8
    case REPUBLIC_LEAGUE_CLOSING = 'republic_league_closing';             // A9

    // 5. Security & System (الأمان والنظام — غير قابل للكتم)
    case ADMIN_SECURITY_ALERT = 'admin_security_alert';                   // A10
    case SUSPICIOUS_ACTIVITY_ALERT = 'suspicious_activity_alert';         // A11
    case SYSTEM_ALERT = 'system_alert';                                   // A12

    public function category(): string
    {
        return match ($this) {
            self::SUBSCRIPTION_REQUEST_RECEIVED,
            self::SUBSCRIPTION_CANCELLED,
            self::PENDING_SUBSCRIPTIONS_REMINDER => 'subscriptions',

            self::PAYOUT_REQUEST_RECEIVED,
            self::PENDING_PAYOUTS_REMINDER => 'financials',

            self::NEW_USER_REGISTERED,
            self::KYC_QUEUE_PENDING => 'users',

            self::NEW_COURSE_SUBMITTED,
            self::REPUBLIC_LEAGUE_CLOSING => 'content',

            self::ADMIN_SECURITY_ALERT,
            self::SUSPICIOUS_ACTIVITY_ALERT,
            self::SYSTEM_ALERT => 'security',
        };
    }

    public function defaultPriority(): string
    {
        return match ($this) {
            self::SUBSCRIPTION_REQUEST_RECEIVED,
            self::PENDING_SUBSCRIPTIONS_REMINDER => 'alarm',

            self::PAYOUT_REQUEST_RECEIVED,
            self::PENDING_PAYOUTS_REMINDER,
            self::NEW_USER_REGISTERED,
            self::REPUBLIC_LEAGUE_CLOSING,
            self::ADMIN_SECURITY_ALERT,
            self::SUSPICIOUS_ACTIVITY_ALERT,
            self::SYSTEM_ALERT => 'urgent',

            default => 'normal',
        };
    }

    public function triggersAlarm(): bool
    {
        return in_array($this, [
            self::SUBSCRIPTION_REQUEST_RECEIVED,
            self::PENDING_SUBSCRIPTIONS_REMINDER,
        ], true);
    }

    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return [
            'subscriptions',
            'financials',
            'users',
            'content',
            'security',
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
