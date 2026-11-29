<?php

namespace Tests\Feature\Center;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\AttendanceStatus;
use App\Enums\CenterNotificationType;
use App\Enums\CenterPlanTier;
use App\Enums\EnrollmentStatus;
use App\Enums\JoinMethod;
use App\Enums\PayoutRequestStatus;
use App\Enums\StudentNotificationType;
use App\Enums\TeacherNotificationType;
use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\CenterNotification;
use App\Models\CenterProfile;
use App\Models\CenterSubscription;
use App\Models\CenterTask;
use App\Models\CenterTeacher;
use App\Models\GroupAttendanceRecord;
use App\Models\GroupAttendanceSession;
use App\Models\GroupEnrollment;
use App\Models\PlatformPayoutRequest;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\V1\Admin\AdminAnnouncementService;
use App\Services\V1\Admin\AdminFinancialService;
use App\Services\V1\Admin\AdminUserService;
use App\Services\V1\Auth\AuthService;
use App\Services\V1\Center\CenterNotificationService;
use App\Services\V1\Center\CenterTeacherService;
use App\Services\V1\Parent\ParentPortalService;
use App\Services\V1\Student\StudentBillingService;
use App\Services\V1\Student\StudentGroupScheduleService;
use App\Services\V1\Student\StudentNotificationService;
use App\Services\V1\Teacher\TeacherCenterInvitationService;
use App\Services\V1\Teacher\TeacherNotificationService;
use App\Services\V1\Teacher\TeacherRosterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CenterNotificationsTest extends TestCase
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

    public function test_center_inbox_crud_filtering_deduplication_and_urgent_cache(): void
    {
        $center = $this->createUser(UserRole::CENTER, 'ctr.inbox@motafawweq.me', 'سنتر النخبة');
        $service = app(CenterNotificationService::class);

        $first = $service->notify($center->id, CenterNotificationType::STUDENT_JOIN_REQUEST, [
            'title_ar' => 'طلب انضمام جديد',
            'title_en' => 'New Join Request',
            'body_ar' => 'طلب الطالب عمر الانضمام.',
            'body_en' => 'Omar requested to join.',
            'action_url' => '/center/groups',
            'dedupe_key' => 'test:ctr:join:1',
        ]);
        $duplicate = $service->notify($center->id, CenterNotificationType::STUDENT_JOIN_REQUEST, [
            'title_ar' => 'طلب انضمام جديد',
            'title_en' => 'New Join Request',
            'body_ar' => 'طلب الطالب عمر الانضمام.',
            'body_en' => 'Omar requested to join.',
            'action_url' => '/center/groups',
            'dedupe_key' => 'test:ctr:join:1',
        ]);

        $this->assertTrue($first);
        $this->assertFalse($duplicate);

        $service->notify($center->id, CenterNotificationType::TEACHER_INVITATION_RESPONSE, [
            'title_ar' => 'قبول معلم للدعوة',
            'title_en' => 'Teacher Accepted Invite',
            'body_ar' => 'وافق المعلم على الانضمام.',
            'body_en' => 'Teacher accepted.',
            'action_url' => '/center/operations',
        ]);

        Sanctum::actingAs($center, [TokenType::ACCESS->value]);

        $this->getJson('/api/v1/center/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 2)
            ->assertJsonPath('data.hasUrgentUnread', true);

        $listRes = $this->getJson('/api/v1/center/notifications?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 2)
            ->assertJsonPath('data.unreadByCategory.students', 1)
            ->assertJsonPath('data.unreadByCategory.teachers', 1)
            ->assertJsonCount(2, 'data.items');

        $this->getJson('/api/v1/center/notifications?category=teachers&unread_only=true')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.priority', 'urgent');

        $items = $listRes->json('data.items');
        $urgentItem = collect($items)->firstWhere('priority', 'urgent');
        $normalItem = collect($items)->firstWhere('priority', 'normal');

        $this->patchJson("/api/v1/center/notifications/{$urgentItem['id']}/read")
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 1);

        $this->getJson('/api/v1/center/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 1)
            ->assertJsonPath('data.hasUrgentUnread', false);

        $this->patchJson('/api/v1/center/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.markedCount', 1)
            ->assertJsonPath('data.unreadCount', 0);

        $this->deleteJson("/api/v1/center/notifications/{$normalItem['id']}")
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->deleteJson('/api/v1/center/notifications/clear-read')
            ->assertOk()
            ->assertJsonPath('data.deletedCount', 1);

        $this->assertSame(0, CenterNotification::forCenter($center)->count());
    }

    public function test_realtime_live_delta_endpoint_works_for_center_teacher_and_student(): void
    {
        $center = $this->createUser(UserRole::CENTER, 'ctr.live@motafawweq.me', 'سنتر لايف');
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.live@motafawweq.me', 'معلم لايف');
        $student = $this->createUser(UserRole::STUDENT, 'stud.live@motafawweq.me', 'طالب لايف');

        // 1. Center realtime live flow
        $ctrService = app(CenterNotificationService::class);
        $ctrService->notify($center->id, CenterNotificationType::STUDENT_JOIN_REQUEST, [
            'title_ar' => 'إشعار تاريخي',
            'title_en' => 'Historical Notice',
            'body_ar' => 'قبل الاتصال المباشر.',
            'body_en' => 'Before live connection.',
        ]);

        Sanctum::actingAs($center, [TokenType::ACCESS->value]);

        // Initial handshake establishes cursor (changed=false, items=[])
        $initCtr = $this->getJson('/api/v1/center/notifications/live')
            ->assertOk()
            ->assertJsonPath('data.changed', false)
            ->assertJsonPath('data.unreadCount', 1)
            ->assertJsonCount(0, 'data.items');

        $ctrAfterId = $initCtr->json('data.latestId');
        $ctrRev = $initCtr->json('data.rev');

        // Fast-path unchanged check
        $this->getJson("/api/v1/center/notifications/live?after_id={$ctrAfterId}&rev={$ctrRev}")
            ->assertOk()
            ->assertJsonPath('data.changed', false)
            ->assertJsonCount(0, 'data.items');

        // Push a brand-new urgent notification -> live endpoint returns it immediately!
        $ctrService->notify($center->id, CenterNotificationType::PARENT_INQUIRY_RECEIVED, [
            'title_ar' => 'استفسار فوري من ولي أمر',
            'title_en' => 'Instant Parent Inquiry',
            'body_ar' => 'رسالة عاجلة.',
            'body_en' => 'Urgent message.',
        ]);

        $deltaCtr = $this->getJson("/api/v1/center/notifications/live?after_id={$ctrAfterId}&rev={$ctrRev}")
            ->assertOk()
            ->assertJsonPath('data.changed', true)
            ->assertJsonPath('data.unreadCount', 2)
            ->assertJsonPath('data.hasUrgentUnread', true)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.type', CenterNotificationType::PARENT_INQUIRY_RECEIVED->value);

        $nextCtrAfterId = $deltaCtr->json('data.latestId');
        $nextCtrRev = $deltaCtr->json('data.rev');
        $this->assertGreaterThan($ctrAfterId, $nextCtrAfterId);

        // Next call with updated cursor -> fast-path unchanged
        $this->getJson("/api/v1/center/notifications/live?after_id={$nextCtrAfterId}&rev={$nextCtrRev}")
            ->assertOk()
            ->assertJsonPath('data.changed', false)
            ->assertJsonCount(0, 'data.items');

        // 2. Teacher realtime live flow
        $tchrService = app(TeacherNotificationService::class);
        Sanctum::actingAs($teacher, [TokenType::ACCESS->value]);
        $initTchr = $this->getJson('/api/v1/teacher/notifications/live')->assertOk();
        $tchrAfterId = $initTchr->json('data.latestId');
        $tchrRev = $initTchr->json('data.rev');

        $tchrService->notify($teacher->id, TeacherNotificationType::EXAM_ESSAY_SUBMITTED, [
            'title_ar' => 'امتحان مقالي لحظي',
            'title_en' => 'Live Essay Exam',
            'body_ar' => 'وصل للتو.',
            'body_en' => 'Just arrived.',
        ]);

        $this->getJson("/api/v1/teacher/notifications/live?after_id={$tchrAfterId}&rev={$tchrRev}")
            ->assertOk()
            ->assertJsonPath('data.changed', true)
            ->assertJsonPath('data.unreadCount', 1)
            ->assertJsonPath('data.hasUrgentUnread', true)
            ->assertJsonCount(1, 'data.items');

        // 3. Student realtime live flow
        $studService = app(StudentNotificationService::class);
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);
        $initStud = $this->getJson('/api/v1/student/notifications/live')->assertOk();
        $studAfterId = $initStud->json('data.latestId');
        $studRev = $initStud->json('data.rev');

        $studService->notify($student->id, StudentNotificationType::EXAM_PUBLISHED, [
            'title_ar' => 'امتحان لحظي جديد',
            'title_en' => 'Live New Exam',
            'body_ar' => 'متاح الآن فوراً.',
            'body_en' => 'Available immediately.',
        ]);

        $this->getJson("/api/v1/student/notifications/live?after_id={$studAfterId}&rev={$studRev}")
            ->assertOk()
            ->assertJsonPath('data.changed', true)
            ->assertJsonPath('data.unreadCount', 1)
            ->assertJsonCount(1, 'data.items');
    }

    public function test_center_multi_tenant_isolation_and_preferences_enforcement(): void
    {
        $centerA = $this->createUser(UserRole::CENTER, 'ctr.iso.a@motafawweq.me', 'سنتر أ');
        $centerB = $this->createUser(UserRole::CENTER, 'ctr.iso.b@motafawweq.me', 'سنتر ب');
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.iso.ctr@motafawweq.me', 'معلم');

        $service = app(CenterNotificationService::class);
        $service->notify($centerA->id, CenterNotificationType::PARENT_INQUIRY_RECEIVED, [
            'title_ar' => 'إشعار خاص بسنتر أ',
            'title_en' => 'Private to Center A',
            'body_ar' => 'بيانات سرية.',
            'body_en' => 'Confidential.',
        ]);

        // Must ignore non-center recipient IDs
        $this->assertFalse($service->notify($teacher->id, CenterNotificationType::PARENT_INQUIRY_RECEIVED, [
            'title_ar' => 'تجاهل',
            'title_en' => 'Ignore',
            'body_ar' => 'ليس سنتراً.',
            'body_en' => 'Not a center.',
        ]));

        $notifA = CenterNotification::forCenter($centerA)->firstOrFail();

        Sanctum::actingAs($centerB, [TokenType::ACCESS->value]);
        $this->getJson('/api/v1/center/notifications')->assertOk()->assertJsonCount(0, 'data.items');
        $this->patchJson("/api/v1/center/notifications/{$notifA->uuid}/read")->assertNotFound();
        $this->deleteJson("/api/v1/center/notifications/{$notifA->uuid}")->assertNotFound();

        Sanctum::actingAs($teacher, [TokenType::ACCESS->value]);
        $this->getJson('/api/v1/center/notifications')->assertForbidden();

        // Preferences mute 'teachers' but NEVER mute 'system'
        Sanctum::actingAs($centerA, [TokenType::ACCESS->value]);
        $this->putJson('/api/v1/center/notifications/preferences', [
            'teachers' => false,
            'system' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.preferences.teachers', false)
            ->assertJsonPath('data.preferences.system', true);

        $this->assertFalse($service->notify($centerA->id, CenterNotificationType::TEACHER_INVITATION_RESPONSE, [
            'title_ar' => 'مكتوم',
            'title_en' => 'Muted',
            'body_ar' => 'مكتوم.',
            'body_en' => 'Muted.',
        ]));

        $this->assertTrue($service->notify($centerA->id, CenterNotificationType::SECURITY_ALERT, [
            'title_ar' => 'أمان إلزامي',
            'title_en' => 'Mandatory Security',
            'body_ar' => 'يصل دائماً.',
            'body_en' => 'Always arrives.',
        ]));
    }

    public function test_center_dynamic_smart_reminders_generate_once_without_duplication(): void
    {
        $center = $this->createUser(UserRole::CENTER, 'ctr.dyn@motafawweq.me', 'سنتر الديناميكي');
        CenterProfile::create([
            'user_id' => $center->id,
            'name_ar' => $center->name,
            'name_en' => 'Dynamic Center',
        ]);

        // 3 students for daily absence spike (C7), capacity (C4), dues (C11)
        $s1 = $this->createUser(UserRole::STUDENT, 'cs1@motafawweq.me', 'طالب 1');
        $s2 = $this->createUser(UserRole::STUDENT, 'cs2@motafawweq.me', 'طالب 2');
        $s3 = $this->createUser(UserRole::STUDENT, 'cs3@motafawweq.me', 'طالب 3');

        $group = StudyGroup::create([
            'teacher_id' => $center->id,
            'center_id' => $center->id,
            'name_ar' => 'مجموعة الفيزياء سنتر',
            'name_en' => 'Center Physics Cohort',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_name' => $center->name,
            'max_students' => 3, // 3/3 = 100% -> C4
            'price_egp' => 300,
            'join_code' => 'CDYN01',
            'status' => 'active',
        ]);

        $enrollments = [];
        foreach ([$s1, $s2, $s3] as $idx => $s) {
            $enrollments[] = GroupEnrollment::create([
                'study_group_id' => $group->id,
                'student_id' => $s->id,
                'status' => EnrollmentStatus::ENROLLED,
                'join_method' => JoinMethod::TEACHER_INVITE,
                'due_amount_egp' => $idx === 0 ? 450 : 0, // C11
                'enrolled_at' => now(),
            ]);
        }

        // C6: Stale invited teacher (> 3 days old)
        CenterTeacher::create([
            'center_id' => $center->id,
            'name_ar' => 'أ/ منتظر الرد',
            'email' => 'stale.tchr@motafawweq.me',
            'subject_ar' => 'الفيزياء',
            'settlement_rate' => 70,
            'status' => 'invited',
            'invite_sent_at' => now()->subDays(5),
        ]);

        // C7: 3 absences today
        $session = GroupAttendanceSession::create([
            'study_group_id' => $group->id,
            'teacher_id' => $center->id,
            'session_date' => now()->toDateString(),
            'title_ar' => 'حصة اليوم',
        ]);
        foreach ($enrollments as $enr) {
            GroupAttendanceRecord::create([
                'attendance_session_id' => $session->id,
                'study_group_id' => $group->id,
                'group_enrollment_id' => $enr->id,
                'student_id' => $enr->student_id,
                'status' => AttendanceStatus::ABSENT,
            ]);
        }

        // C8: Overdue incomplete task
        CenterTask::create([
            'center_id' => $center->id,
            'title_ar' => 'مراجعة الخزينة اليومية',
            'due_at' => now()->subHours(5),
            'is_completed' => false,
        ]);

        // C14: Expiring Plus subscription within 2 days
        CenterSubscription::create([
            'center_id' => $center->id,
            'plan_tier' => CenterPlanTier::PLUS,
            'plan_name_ar' => 'باقة السنتر بلس',
            'plan_name_en' => 'Center Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 200,
            'starts_at' => now()->subDays(28),
            'renews_at' => now()->addDays(2),
            'status' => 'active',
        ]);

        Cache::flush();
        $service = app(CenterNotificationService::class);
        $service->syncDynamicReminders($center, true);

        $types = CenterNotification::forCenter($center)
            ->pluck('type')
            ->map(fn ($t) => $t instanceof CenterNotificationType ? $t->value : (string) $t)
            ->all();

        $this->assertContains(CenterNotificationType::GROUP_CAPACITY_ALERT->value, $types);
        $this->assertContains(CenterNotificationType::TEACHER_INVITE_STALE->value, $types);
        $this->assertContains(CenterNotificationType::ABSENCE_SPIKE_ALERT->value, $types);
        $this->assertContains(CenterNotificationType::TASK_OVERDUE_ALERT->value, $types);
        $this->assertContains(CenterNotificationType::OUTSTANDING_DUES_REMINDER->value, $types);
        $this->assertContains(CenterNotificationType::SUBSCRIPTION_EXPIRING->value, $types);

        // Also test C15 (Free plan hitting 2/2 groups = 100%)
        $freeCenter = $this->createUser(UserRole::CENTER, 'ctr.free@motafawweq.me', 'سنتر مجاني');
        foreach ([1, 2] as $i) {
            StudyGroup::create([
                'teacher_id' => $freeCenter->id,
                'center_id' => $freeCenter->id,
                'name_ar' => "مجموعة {$i}",
                'name_en' => "Group {$i}",
                'subject_ar' => 'الرياضيات',
                'grade_ar' => 'الصف الثالث الثانوي',
                'center_name' => $freeCenter->name,
                'max_students' => 20,
                'price_egp' => 100,
                'join_code' => "CFREE{$i}",
                'status' => 'active',
            ]);
        }
        $service->syncDynamicReminders($freeCenter, true);
        $freeTypes = CenterNotification::forCenter($freeCenter)
            ->pluck('type')
            ->map(fn ($t) => $t instanceof CenterNotificationType ? $t->value : (string) $t)
            ->all();
        $this->assertContains(CenterNotificationType::PLAN_QUOTA_NEAR_LIMIT->value, $freeTypes);

        // Second sync on same day MUST NOT duplicate
        $before = CenterNotification::forCenter($center)->count();
        $service->syncDynamicReminders($center, true);
        $this->assertSame($before, CenterNotification::forCenter($center)->count());
    }

    public function test_real_time_service_hooks_deliver_notifications_to_center(): void
    {
        $admin = $this->createUser(UserRole::ADMIN, 'admin.ctrnotif@motafawweq.me', 'المشرف');
        $center = $this->createUser(UserRole::CENTER, 'ctr.hooks@motafawweq.me', 'سنتر الرواد');
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.ctrhooks@motafawweq.me', 'أ/ كريم');
        $student = $this->createUser(UserRole::STUDENT, 'stud.ctrhooks@motafawweq.me', 'زياد');
        $parent = $this->createUser(UserRole::PARENT, 'par.ctrhooks@motafawweq.me', 'ولي أمر زياد');

        $profile = CenterProfile::create([
            'user_id' => $center->id,
            'name_ar' => $center->name,
            'name_en' => 'Al-Rowad Center',
        ]);
        $profile->forceFill(['plan_tier' => CenterPlanTier::PRO])->save();
        CenterSubscription::create([
            'center_id' => $center->id,
            'plan_tier' => CenterPlanTier::PRO,
            'plan_name_ar' => 'سنتر برو',
            'plan_name_en' => 'Center Pro',
            'billing_period' => 'annual',
            'amount_egp' => 3000,
            'starts_at' => now()->subDays(5),
            'renews_at' => now()->addDays(360),
            'status' => 'active',
        ]);

        $parent->children()->attach($student->id);

        $group = StudyGroup::create([
            'teacher_id' => $center->id,
            'center_id' => $center->id,
            'name_ar' => 'مجموعة الكيمياء سنتر',
            'name_en' => 'Chemistry Center Cohort',
            'subject_ar' => 'الكيمياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_name' => $center->name,
            'max_students' => 50,
            'price_egp' => 350,
            'join_code' => 'CTR777',
            'status' => 'active',
        ]);

        // C1: Student requests to join center group via code
        $enr = app(TeacherRosterService::class)->studentJoinByCode($student, 'CTR777');
        $enr->update(['status' => EnrollmentStatus::ENROLLED, 'enrolled_at' => now()]);

        // C5: Center invites platform teacher -> Teacher accepts invite
        $inviteRes = app(CenterTeacherService::class)->createTeacher($center, [
            'name_ar' => $teacher->name,
            'email' => $teacher->email,
            'subject_ar' => 'الكيمياء',
            'settlement_rate' => 75,
        ]);
        app(TeacherCenterInvitationService::class)->acceptInvitation($teacher, $inviteRes['id']);

        // C9: Parent sends inquiry to Center
        app(ParentPortalService::class)->createInquiry($parent, [
            'student_id' => $student->id,
            'center_id' => $center->id,
            'recipient_type' => 'center',
            'subject' => 'استفسار عن جدول الحضور',
            'message' => 'نرجو معرفة مواعيد المراجعة النهائية.',
        ]);

        // C10: Student submits direct payment for center group
        app(StudentBillingService::class)->createDirectPayment($student, [
            'group_uuid' => $group->uuid,
            'payment_method' => 'vodafone_cash',
        ]);

        // C3: Student leaves center group
        app(StudentGroupScheduleService::class)->leaveGroup($student, $group->uuid);

        // C12: Admin approves center payout
        $payout = PlatformPayoutRequest::create([
            'recipient_user_id' => $center->id,
            'recipient_type' => 'center',
            'recipient_name_ar' => $center->name,
            'recipient_name_en' => 'Al-Rowad Center',
            'amount_egp' => 4200,
            'payout_method' => 'bank_transfer',
            'method_label_ar' => 'تحويل بنكي',
            'method_label_en' => 'Bank Transfer',
            'payout_destination_encrypted' => 'EG1234567890',
            'payout_destination_masked' => 'EG****890',
            'requested_at' => now(),
        ]);
        $payout->forceFill(['status' => PayoutRequestStatus::PENDING])->save();
        app(AdminFinancialService::class)->approvePayout($admin, $payout->uuid);

        // C13: Admin approves center subscription upgrade
        $pendingSub = CenterSubscription::create([
            'center_id' => $center->id,
            'plan_tier' => CenterPlanTier::PRO,
            'plan_name_ar' => 'باقة السنتر برو',
            'plan_name_en' => 'Center Pro',
            'billing_period' => 'monthly',
            'amount_egp' => 400,
            'starts_at' => now(),
            'status' => 'pending_review',
        ]);
        app(AdminFinancialService::class)->approveSubscriptionRequest($admin, 'center', $pendingSub->uuid);

        // C16: Admin verifies center
        app(AdminUserService::class)->approveVerification($admin, $center->id);

        // C17: Admin publishes announcement targeting centers
        app(AdminAnnouncementService::class)->create($admin, [
            'title_ar' => 'إعلان هام للسناتر',
            'title_en' => 'Important Center Announcement',
            'content_ar' => 'تحديث جديد لبوابة السناتر والماسح الضوئي.',
            'content_en' => 'New scanner and center portal update.',
            'audience' => AnnouncementAudience::CENTERS->value,
            'priority' => AnnouncementPriority::URGENT->value,
            'is_active' => true,
        ]);

        // C18: Center changes password -> mandatory security alert
        app(AuthService::class)->changePassword($center, 'Pass@2026!', 'CenterStrong@2026!', '127.0.0.1');

        $received = CenterNotification::forCenter($center)
            ->pluck('type')
            ->map(fn ($t) => $t instanceof CenterNotificationType ? $t->value : (string) $t)
            ->unique()
            ->values()
            ->all();

        $expected = [
            CenterNotificationType::STUDENT_JOIN_REQUEST->value,
            CenterNotificationType::STUDENT_LEFT_GROUP->value,
            CenterNotificationType::TEACHER_INVITATION_RESPONSE->value,
            CenterNotificationType::PARENT_INQUIRY_RECEIVED->value,
            CenterNotificationType::STUDENT_PAYMENT_RECEIVED->value,
            CenterNotificationType::PAYOUT_STATUS_UPDATED->value,
            CenterNotificationType::SUBSCRIPTION_STATUS_UPDATED->value,
            CenterNotificationType::CENTER_VERIFICATION_STATUS->value,
            CenterNotificationType::PLATFORM_ANNOUNCEMENT->value,
            CenterNotificationType::SECURITY_ALERT->value,
        ];

        foreach ($expected as $type) {
            $this->assertContains($type, $received, "Expected center realtime notification [{$type}] to be delivered.");
        }
    }
}
