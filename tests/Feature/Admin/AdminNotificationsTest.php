<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminNotificationType;
use App\Enums\CenterPlanTier;
use App\Enums\PayoutRequestStatus;
use App\Enums\StudentPlanTier;
use App\Enums\TeacherPlanTier;
use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AdminNotification;
use App\Models\PlatformPayoutRequest;
use App\Models\RepublicLeague;
use App\Models\StudentSubscription;
use App\Models\User;
use App\Services\V1\Admin\AdminFinancialService;
use App\Services\V1\Admin\AdminNotificationService;
use App\Services\V1\Auth\AuthService;
use App\Services\V1\Center\CenterBillingService;
use App\Services\V1\Student\StudentBillingService;
use App\Services\V1\Teacher\TeacherBillingService;
use App\Services\V1\Teacher\TeacherCourseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(UserRole $role, string $email, string $name, UserStatus $status = UserStatus::ACTIVE): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'Pass@2026!',
            'role' => $role,
            'status' => $status,
            'email_verified_at' => now(),
        ]);
    }

    public function test_admin_inbox_crud_filtering_deduplication_and_alarm_state(): void
    {
        $admin = $this->createUser(UserRole::ADMIN, 'adm.inbox@motafawweq.me', 'سوبر أدمن');
        $service = app(AdminNotificationService::class);

        $first = $service->notify($admin->id, AdminNotificationType::SUBSCRIPTION_REQUEST_RECEIVED, [
            'title_ar' => '🚨 طلب اشتراك جديد (طالب) — 80 ج.م',
            'title_en' => '🚨 New Subscription Request (Student) — 80 EGP',
            'body_ar' => 'أرسل الطالب أحمد طلب ترقية إلى باقة برو.',
            'body_en' => 'Student Ahmed requested Pro.',
            'action_url' => '/admin/dashboard?tab=financials&sub=approvals',
            'priority' => 'alarm',
            'dedupe_key' => 'test:adm:sub:1',
        ]);
        $duplicate = $service->notify($admin->id, AdminNotificationType::SUBSCRIPTION_REQUEST_RECEIVED, [
            'title_ar' => '🚨 طلب اشتراك جديد (طالب) — 80 ج.م',
            'title_en' => '🚨 New Subscription Request (Student) — 80 EGP',
            'body_ar' => 'أرسل الطالب أحمد طلب ترقية إلى باقة برو.',
            'body_en' => 'Student Ahmed requested Pro.',
            'action_url' => '/admin/dashboard?tab=financials&sub=approvals',
            'priority' => 'alarm',
            'dedupe_key' => 'test:adm:sub:1',
        ]);

        $this->assertTrue($first);
        $this->assertFalse($duplicate);

        $service->notify($admin->id, AdminNotificationType::NEW_COURSE_SUBMITTED, [
            'title_ar' => 'كورس جديد: فيزياء 3 ثانوي',
            'title_en' => 'New Course: Physics 3rd Sec',
            'body_ar' => 'أضاف المعلم كورساً جديداً.',
            'body_en' => 'Teacher added a course.',
            'action_url' => '/admin/dashboard?tab=courses',
        ]);

        Sanctum::actingAs($admin, [TokenType::ACCESS->value]);

        $this->getJson('/api/v1/admin/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 2)
            ->assertJsonPath('data.hasActiveAlarm', true)
            ->assertJsonPath('data.activeAlarmCount', 1)
            ->assertJsonPath('data.hasUrgentUnread', true)
            ->assertJsonPath('data.subscriptionAlarmEnabled', true);

        $listRes = $this->getJson('/api/v1/admin/notifications?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 2)
            ->assertJsonPath('data.hasActiveAlarm', true)
            ->assertJsonPath('data.unreadByCategory.subscriptions', 1)
            ->assertJsonPath('data.unreadByCategory.content', 1)
            ->assertJsonCount(2, 'data.items');

        $this->getJson('/api/v1/admin/notifications?category=subscriptions&unread_only=true')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.priority', 'alarm')
            ->assertJsonPath('data.items.0.isAlarm', true);

        $items = $listRes->json('data.items');
        $alarmItem = collect($items)->firstWhere('priority', 'alarm');
        $normalItem = collect($items)->firstWhere('priority', 'normal');

        // Acknowledge alarms silences alarm items cleanly
        $this->postJson('/api/v1/admin/notifications/acknowledge-alarms')
            ->assertOk()
            ->assertJsonPath('data.acknowledgedCount', 1)
            ->assertJsonPath('data.hasActiveAlarm', false)
            ->assertJsonPath('data.activeAlarmCount', 0)
            ->assertJsonPath('data.unreadCount', 1);

        // Mark remaining normal item read via read-all
        $this->postJson('/api/v1/admin/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.markedCount', 1)
            ->assertJsonPath('data.unreadCount', 0);

        $this->deleteJson("/api/v1/admin/notifications/{$normalItem['id']}")
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->deleteJson('/api/v1/admin/notifications/clear-read')
            ->assertOk()
            ->assertJsonPath('data.deletedCount', 1);

        $this->assertSame(0, AdminNotification::forAdmin($admin)->count());
        $this->assertNotNull($alarmItem);
    }

    public function test_subscription_request_triggers_realtime_alarm_and_auto_resolves_on_approve_reject_or_cancel(): void
    {
        Storage::fake('local');

        $admin1 = $this->createUser(UserRole::ADMIN, 'adm.alarm1@motafawweq.me', 'مشرف رئيسي 1');
        $admin2 = $this->createUser(UserRole::ADMIN, 'adm.alarm2@motafawweq.me', 'مشرف رئيسي 2');
        $student = $this->createUser(UserRole::STUDENT, 'stud.sub@motafawweq.me', 'أحمد الطالب');
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.sub@motafawweq.me', 'أ. محمود');
        $center = $this->createUser(UserRole::CENTER, 'ctr.sub@motafawweq.me', 'سنتر الأوائل');

        Sanctum::actingAs($admin1, [TokenType::ACCESS->value]);

        // Initial baseline live handshake (0 notifications yet)
        $init = $this->getJson('/api/v1/admin/notifications/live?after_id=0&rev=0')
            ->assertOk()
            ->assertJsonPath('data.hasActiveAlarm', false)
            ->assertJsonPath('data.unreadCount', 0);

        $rev0 = (int) $init->json('data.rev');

        // 1) Student submits paid Pro subscription request -> BOTH admins receive ALARM
        $studentReceipt = UploadedFile::fake()->create('student-receipt.pdf', 50, 'application/pdf');
        $studentRes = app(StudentBillingService::class)->subscribeOrUpgrade($student, [
            'plan_tier' => StudentPlanTier::PRO->value,
            'billing_period' => 'monthly',
            'payment_method' => 'vodafone_cash',
            'transaction_ref' => 'VF-STU-1001',
            'receipt_file' => $studentReceipt,
        ]);

        $this->assertTrue((bool) $studentRes['requiresApproval']);
        $studentSubUuid = (string) $studentRes['pendingRequest']['id'];

        // Admin 1 polls /live with after_id=0 & rev=$rev0 -> MUST receive first alarm immediately!
        $live1 = $this->getJson("/api/v1/admin/notifications/live?after_id=0&rev={$rev0}")
            ->assertOk()
            ->assertJsonPath('data.changed', true)
            ->assertJsonPath('data.hasActiveAlarm', true)
            ->assertJsonPath('data.activeAlarmCount', 1)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.type', AdminNotificationType::SUBSCRIPTION_REQUEST_RECEIVED->value)
            ->assertJsonPath('data.items.0.priority', 'alarm')
            ->assertJsonPath('data.items.0.isAlarm', true);

        $latestId1 = (int) $live1->json('data.latestId');
        $rev1 = (int) $live1->json('data.rev');

        // Admin 2 also received the alarm broadcast
        $this->assertSame(1, AdminNotification::forAdmin($admin2)->unread()->where('priority', 'alarm')->count());

        // Fast-path unchanged check returns changed:false without losing hasActiveAlarm:true
        $this->getJson("/api/v1/admin/notifications/live?after_id={$latestId1}&rev={$rev1}")
            ->assertOk()
            ->assertJsonPath('data.changed', false)
            ->assertJsonPath('data.hasActiveAlarm', true);

        // Admin 1 approves student subscription -> alarm auto-resolves across ALL admins!
        app(AdminFinancialService::class)->approveSubscriptionRequest($admin1, 'student', $studentSubUuid);

        $liveAfterApprove = $this->getJson("/api/v1/admin/notifications/live?after_id={$latestId1}&rev={$rev1}")
            ->assertOk()
            ->assertJsonPath('data.changed', true)
            ->assertJsonPath('data.hasActiveAlarm', false)
            ->assertJsonPath('data.activeAlarmCount', 0);

        $this->assertSame(0, AdminNotification::forAdmin($admin2)->unread()->where('priority', 'alarm')->count());

        $rev2 = (int) $liveAfterApprove->json('data.rev');

        // 2) Teacher submits paid Plus subscription request -> triggers alarm, then rejecting auto-resolves it
        $teacherReceipt = UploadedFile::fake()->create('teacher-receipt.pdf', 50, 'application/pdf');
        $teacherRes = app(TeacherBillingService::class)->subscribeOrUpgrade($teacher, [
            'plan_tier' => TeacherPlanTier::PLUS->value,
            'billing_period' => 'monthly',
            'payment_method' => 'instapay',
            'transaction_ref' => 'IP-TCH-2002',
            'receipt_file' => $teacherReceipt,
        ]);
        $teacherSubUuid = (string) $teacherRes['pendingRequest']['id'];

        $liveTeacher = $this->getJson("/api/v1/admin/notifications/live?after_id={$latestId1}&rev={$rev2}")
            ->assertOk()
            ->assertJsonPath('data.changed', true)
            ->assertJsonPath('data.hasActiveAlarm', true)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.metadata.role', 'teacher');

        app(AdminFinancialService::class)->rejectSubscriptionRequest($admin1, 'teacher', $teacherSubUuid, 'صورة الإيصال غير واضحة');

        $this->getJson('/api/v1/admin/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.hasActiveAlarm', false)
            ->assertJsonPath('data.activeAlarmCount', 0);

        // 3) Center submits paid Pro subscription request -> triggers alarm, then Center cancels -> alarm resolves & A2 cancellation notice arrives
        $centerReceipt = UploadedFile::fake()->create('center-receipt.pdf', 50, 'application/pdf');
        app(CenterBillingService::class)->subscribeOrUpgrade($center, [
            'plan_tier' => CenterPlanTier::PRO->value,
            'billing_period' => 'monthly',
            'payment_method' => 'vodafone_cash',
            'transaction_ref' => 'VF-CTR-3003',
            'receipt_file' => $centerReceipt,
        ]);

        $this->getJson('/api/v1/admin/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.hasActiveAlarm', true)
            ->assertJsonPath('data.activeAlarmCount', 1);

        app(CenterBillingService::class)->cancelSubscription($center);

        $this->getJson('/api/v1/admin/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.hasActiveAlarm', false)
            ->assertJsonPath('data.activeAlarmCount', 0);

        $this->assertTrue(
            AdminNotification::forAdmin($admin1)
                ->where('type', AdminNotificationType::SUBSCRIPTION_CANCELLED->value)
                ->exists()
        );
        $this->assertNotNull($liveTeacher);
    }

    public function test_role_isolation_and_cross_admin_idor_protection(): void
    {
        $adminA = $this->createUser(UserRole::ADMIN, 'adm.a@motafawweq.me', 'مشرف أ');
        $adminB = $this->createUser(UserRole::ADMIN, 'adm.b@motafawweq.me', 'مشرف ب');
        $student = $this->createUser(UserRole::STUDENT, 'stud.no@motafawweq.me', 'طالب');
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.no@motafawweq.me', 'معلم');
        $center = $this->createUser(UserRole::CENTER, 'ctr.no@motafawweq.me', 'سنتر');

        app(AdminNotificationService::class)->notify($adminA->id, AdminNotificationType::SYSTEM_ALERT, [
            'title_ar' => 'تنبيه خاص بمشرف أ',
            'title_en' => 'Admin A Alert',
            'body_ar' => 'محتوى خاص.',
            'body_en' => 'Private.',
        ]);
        $notifA = AdminNotification::forAdmin($adminA)->firstOrFail();

        // Non-admin roles strictly get 403
        foreach ([$student, $teacher, $center] as $nonAdmin) {
            Sanctum::actingAs($nonAdmin, [TokenType::ACCESS->value]);
            $this->getJson('/api/v1/admin/notifications')->assertForbidden();
            $this->getJson('/api/v1/admin/notifications/live')->assertForbidden();
            $this->postJson('/api/v1/admin/notifications/acknowledge-alarms')->assertForbidden();
        }

        // Admin B cannot read or delete Admin A's notification (404 anti-IDOR)
        Sanctum::actingAs($adminB, [TokenType::ACCESS->value]);
        $this->patchJson("/api/v1/admin/notifications/{$notifA->uuid}/read")->assertNotFound();
        $this->deleteJson("/api/v1/admin/notifications/{$notifA->uuid}")->assertNotFound();
    }

    public function test_preferences_persistence_alarm_toggle_and_security_never_muted(): void
    {
        $admin = $this->createUser(UserRole::ADMIN, 'adm.pref@motafawweq.me', 'مشرف إعدادات');
        $service = app(AdminNotificationService::class);

        Sanctum::actingAs($admin, [TokenType::ACCESS->value]);

        $this->putJson('/api/v1/admin/notifications/preferences', [
            'content' => false,
            'security' => false, // Must be forcefully kept true
            'subscriptionAlarmEnabled' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.preferences.content', false)
            ->assertJsonPath('data.preferences.security', true)
            ->assertJsonPath('data.subscriptionAlarmEnabled', false);

        // Muted category (content) is skipped
        $sentCourse = $service->notify($admin->id, AdminNotificationType::NEW_COURSE_SUBMITTED, [
            'title_ar' => 'كورس جديد',
            'title_en' => 'New Course',
            'body_ar' => 'تم إنشاء كورس.',
            'body_en' => 'Course created.',
        ]);
        $this->assertFalse($sentCourse);

        // Security alert is NEVER muted
        $sentSecurity = $service->notify($admin->id, AdminNotificationType::ADMIN_SECURITY_ALERT, [
            'title_ar' => 'تنبيه أمني حرج',
            'title_en' => 'Critical Security Alert',
            'body_ar' => 'محاولة دخول مشبوهة.',
            'body_en' => 'Suspicious login attempt.',
        ]);
        $this->assertTrue($sentSecurity);
    }

    public function test_realtime_hooks_for_registration_course_creation_and_admin_password_change(): void
    {
        $admin = $this->createUser(UserRole::ADMIN, 'adm.hooks@motafawweq.me', 'مشرف الأحداث');
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.hooks@motafawweq.me', 'أ. طارق');

        // A6: New Teacher registration
        app(AuthService::class)->register([
            'name' => 'أ. جديد بالمنصة',
            'email' => 'new.teacher.reg@motafawweq.me',
            'password' => 'StrongPass@2026!',
            'role' => 'teacher',
            'phone' => '01012345678',
            'subject' => 'الرياضيات',
        ], '127.0.0.1', 'PHPUnit');

        $this->assertTrue(
            AdminNotification::forAdmin($admin)
                ->where('type', AdminNotificationType::NEW_USER_REGISTERED->value)
                ->exists()
        );

        // A8: Teacher creates a new course
        app(TeacherCourseService::class)->createCourse($teacher, [
            'title_ar' => 'المراجعة النهائية للفيزياء',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 350,
        ]);

        $this->assertTrue(
            AdminNotification::forAdmin($admin)
                ->where('type', AdminNotificationType::NEW_COURSE_SUBMITTED->value)
                ->exists()
        );

        // A10: Super Admin changes password
        Sanctum::actingAs($admin, [TokenType::ACCESS->value]);
        app(AuthService::class)->changePassword($admin, 'Pass@2026!', 'NewStrong@2026!', '127.0.0.1');

        $this->assertTrue(
            AdminNotification::forAdmin($admin)
                ->where('type', AdminNotificationType::ADMIN_SECURITY_ALERT->value)
                ->exists()
        );
    }

    public function test_dynamic_smart_reminders_generate_once_without_duplication(): void
    {
        $admin = $this->createUser(UserRole::ADMIN, 'adm.rem@motafawweq.me', 'مشرف التذكيرات');
        $student = $this->createUser(UserRole::STUDENT, 'stud.rem@motafawweq.me', 'طالب منتظر');
        $pendingKycTeacher = User::factory()->create([
            'name' => 'أ. بانتظار التوثيق',
            'email' => 'kyc.wait@motafawweq.me',
            'password' => 'Pass@2026!',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::PENDING,
            'email_verified_at' => now(),
        ]);

        // Seed pending subscription for A3
        StudentSubscription::create([
            'student_id' => $student->id,
            'plan_tier' => StudentPlanTier::PLUS,
            'plan_name_ar' => 'باقة الطالب بلس',
            'plan_name_en' => 'Student Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 50,
            'base_amount_egp' => 50,
            'discount_amount_egp' => 0,
            'payment_method' => 'vodafone_cash',
            'starts_at' => now(),
            'renews_at' => now()->addDays(30),
            'status' => 'pending_review',
        ]);

        // Seed pending payout request for A5
        PlatformPayoutRequest::create([
            'recipient_user_id' => $pendingKycTeacher->id,
            'recipient_type' => 'teacher',
            'recipient_name_ar' => 'أ. بانتظار السحب',
            'recipient_name_en' => 'Pending Teacher',
            'amount_egp' => 1500,
            'payout_method' => 'vodafone_cash',
            'status' => PayoutRequestStatus::PENDING,
            'requested_at' => now()->subHours(2),
        ]);

        // Seed closing Republic League (ends in 12 hours) for A9
        RepublicLeague::create([
            'started_by' => $admin->id,
            'title_ar' => 'دوري أبطال الجمهورية — مارس',
            'grade_ar' => 'الصف الثالث الثانوي',
            'duration_type' => 'monthly',
            'duration_days' => 30,
            'is_active' => true,
            'starts_at' => now()->subDays(29),
            'ends_at' => now()->addHours(12),
        ]);

        Cache::flush();
        $service = app(AdminNotificationService::class);
        $service->syncDynamicReminders($admin, true);
        // Second forced call must NOT duplicate thanks to dedupe_key
        $service->syncDynamicReminders($admin, true);

        $types = AdminNotification::forAdmin($admin)
            ->pluck('type')
            ->map(fn ($t) => $t instanceof AdminNotificationType ? $t->value : (string) $t)
            ->all();
        $this->assertContains(AdminNotificationType::PENDING_SUBSCRIPTIONS_REMINDER->value, $types);
        $this->assertContains(AdminNotificationType::PENDING_PAYOUTS_REMINDER->value, $types);
        $this->assertContains(AdminNotificationType::KYC_QUEUE_PENDING->value, $types);
        $this->assertContains(AdminNotificationType::REPUBLIC_LEAGUE_CLOSING->value, $types);
        $this->assertCount(4, $types);
    }
}
