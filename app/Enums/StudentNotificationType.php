<?php

namespace App\Enums;

enum StudentNotificationType: string
{
    // 1. Groups & Announcements (N1, N2, N3)
    case GROUP_INVITE = 'group_invite';
    case GROUP_ENROLLMENT_STATUS = 'group_enrollment_status';
    case GROUP_ANNOUNCEMENT = 'group_announcement';

    // 2. Lessons & AI Lectures (N5, N7)
    case NEW_LESSON = 'new_lesson';
    case SMART_LECTURE_READY = 'smart_lecture_ready';

    // 3. Exams & Results (N8, N9, N10)
    case EXAM_PUBLISHED = 'exam_published';
    case EXAM_RESULT_READY = 'exam_result_ready';
    case EXAM_DEADLINE_REMINDER = 'exam_deadline_reminder';

    // 4. Homeworks (N11, N12, N13)
    case HOMEWORK_ASSIGNED = 'homework_assigned';
    case HOMEWORK_GRADED = 'homework_graded';
    case HOMEWORK_DEADLINE_REMINDER = 'homework_deadline_reminder';

    // 5. Attendance & Schedule (N14, N15)
    case ATTENDANCE_ALERT = 'attendance_alert';
    case SCHEDULE_UPDATED = 'schedule_updated';

    // 6. Gamification, Leagues & Certificates (N17, N18, N19, N20)
    case LEAGUE_XP_AWARDED = 'league_xp_awarded';
    case CERTIFICATE_ISSUED = 'certificate_issued';
    case STREAK_AT_RISK = 'streak_at_risk';
    case CHAMPION_HONORED = 'champion_honored';

    // 7. Billing & Subscriptions (N22, N24)
    case SUBSCRIPTION_STATUS = 'subscription_status';
    case SUBSCRIPTION_EXPIRING = 'subscription_expiring';

    // 8. Security & System (N25)
    case SECURITY_ALERT = 'security_alert';

    public function category(): string
    {
        return match ($this) {
            self::GROUP_INVITE, self::GROUP_ENROLLMENT_STATUS, self::GROUP_ANNOUNCEMENT => 'groups',
            self::NEW_LESSON, self::SMART_LECTURE_READY => 'lessons',
            self::EXAM_PUBLISHED, self::EXAM_RESULT_READY, self::EXAM_DEADLINE_REMINDER => 'exams',
            self::HOMEWORK_ASSIGNED, self::HOMEWORK_GRADED, self::HOMEWORK_DEADLINE_REMINDER => 'homeworks',
            self::ATTENDANCE_ALERT, self::SCHEDULE_UPDATED => 'schedule',
            self::LEAGUE_XP_AWARDED, self::CERTIFICATE_ISSUED, self::STREAK_AT_RISK, self::CHAMPION_HONORED => 'gamification',
            self::SUBSCRIPTION_STATUS, self::SUBSCRIPTION_EXPIRING => 'billing',
            self::SECURITY_ALERT => 'system',
        };
    }

    public function defaultPriority(): string
    {
        return match ($this) {
            self::EXAM_PUBLISHED,
            self::EXAM_DEADLINE_REMINDER,
            self::HOMEWORK_DEADLINE_REMINDER,
            self::ATTENDANCE_ALERT,
            self::SECURITY_ALERT => 'urgent',

            self::GROUP_INVITE,
            self::GROUP_ENROLLMENT_STATUS,
            self::GROUP_ANNOUNCEMENT,
            self::SMART_LECTURE_READY,
            self::EXAM_RESULT_READY,
            self::HOMEWORK_ASSIGNED,
            self::HOMEWORK_GRADED,
            self::SCHEDULE_UPDATED,
            self::CERTIFICATE_ISSUED,
            self::CHAMPION_HONORED,
            self::SUBSCRIPTION_STATUS => 'high',

            default => 'normal',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function categories(): array
    {
        return ['groups', 'lessons', 'exams', 'homeworks', 'schedule', 'gamification', 'billing', 'system'];
    }
}
