<?php

namespace Tests\Feature\Parent;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\ParentNotificationType;
use App\Enums\StudentPlanTier;
use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\GroupEnrollment;
use App\Models\Homework;
use App\Models\ParentNotification;
use App\Models\ParentProfile;
use App\Models\StudentSubscription;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\V1\Admin\AdminAnnouncementService;
use App\Services\V1\Auth\AuthService;
use App\Services\V1\Center\CenterAttendanceService;
use App\Services\V1\Center\CenterFinancialService;
use App\Services\V1\Parent\ParentNotificationService;
use App\Services\V1\Parent\ParentPortalService;
use App\Services\V1\Teacher\TeacherAttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(UserRole $role, string $email, string $name, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'name' => $name,
            'email' => $email,
            'password' => 'Pass@2026!',
            'role' => $role,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ], $extra));
    }

    public function test_parent_inbox_crud_child_filtering_deduplication_and_live_delta(): void
    {
        $parent = $this->createUser(UserRole::PARENT, 'par.inbox@motafawweq.me', 'ولي أمر أحمد');
        $child1 = $this->createUser(UserRole::STUDENT, 'c1.inbox@motafawweq.me', 'أحمد');
        $child2 = $this->createUser(UserRole::STUDENT, 'c2.inbox@motafawweq.me', 'سارة');
        $parent->children()->attach([$child1->id, $child2->id]);

        Sanctum::actingAs($parent, [TokenType::ACCESS->value]);

        // Initial baseline /live handshake (0 notifications yet)
        $init = $this->getJson('/api/v1/parent/notifications/live?after_id=0&rev=0')
            ->assertOk()
            ->assertJsonPath('data.changed', false)
            ->assertJsonPath('data.unreadCount', 0);

        $rev0 = (int) $init->json('data.rev');

        $service = app(ParentNotificationService::class);
        $sent1 = $service->notifyParentsOfStudent($child1->id, ParentNotificationType::CHILD_ABSENCE_ALERT, [
            'title_ar' => 'تنبيه غياب: أحمد',
            'title_en' => 'Absence Alert: Ahmed',
            'body_ar' => 'تغيب أحمد عن حصة اليوم.',
            'body_en' => 'Ahmed missed today class.',
            'action_url' => '/parent/dashboard?tab=attendance',
            'dedupe_key' => 'test:par:abs:1',
        ]);
        // Dedupe prevents duplicate delivery
        $dup = $service->notifyParentsOfStudent($child1->id, ParentNotificationType::CHILD_ABSENCE_ALERT, [
            'title_ar' => 'تنبيه غياب: أحمد',
            'title_en' => 'Absence Alert: Ahmed',
            'body_ar' => 'تغيب أحمد عن حصة اليوم.',
            'body_en' => 'Ahmed missed today class.',
            'action_url' => '/parent/dashboard?tab=attendance',
            'dedupe_key' => 'test:par:abs:1',
        ]);

        $this->assertSame(1, $sent1);
        $this->assertSame(0, $dup);

        // Live delta delivers very first notification cleanly even from after_id=0
        $live1 = $this->getJson("/api/v1/parent/notifications/live?after_id=0&rev={$rev0}")
            ->assertOk()
            ->assertJsonPath('data.changed', true)
            ->assertJsonPath('data.unreadCount', 1)
            ->assertJsonPath('data.hasUrgentUnread', true)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.studentId', $child1->id)
            ->assertJsonPath('data.items.0.childName', 'أحمد');

        $latestId = (int) $live1->json('data.latestId');
        $rev1 = (int) $live1->json('data.rev');

        // Fast-path unchanged check
        $this->getJson("/api/v1/parent/notifications/live?after_id={$latestId}&rev={$rev1}")
            ->assertOk()
            ->assertJsonPath('data.changed', false)
            ->assertJsonCount(0, 'data.items');

        // Second notification for child2
        $service->notifyParentsOfStudent($child2->id, ParentNotificationType::CHILD_CERTIFICATE_ISSUED, [
            'title_ar' => 'شهادة تفوق جديدة لسارة',
            'title_en' => 'New Certificate for Sara',
            'body_ar' => 'حصلت سارة على شهادة تقدير.',
            'body_en' => 'Sara received a certificate.',
            'action_url' => '/parent/dashboard?tab=overview',
        ]);

        // List with linkedChildren + child filter
        $listRes = $this->getJson('/api/v1/parent/notifications?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 2)
            ->assertJsonPath('data.unreadByCategory.attendance', 1)
            ->assertJsonPath('data.unreadByCategory.achievements', 1)
            ->assertJsonCount(2, 'data.linkedChildren')
            ->assertJsonCount(2, 'data.items');

        // Filter specifically for child2
        $this->getJson("/api/v1/parent/notifications?student_id={$child2->id}&unread_only=true")
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.studentId', $child2->id);

        $items = $listRes->json('data.items');
        $urgentItem = collect($items)->firstWhere('priority', 'urgent');
        $normalItem = collect($items)->firstWhere('priority', 'normal');

        $this->patchJson("/api/v1/parent/notifications/{$urgentItem['id']}/read")
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 1);

        $this->getJson('/api/v1/parent/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 1)
            ->assertJsonPath('data.hasUrgentUnread', false);

        $this->postJson('/api/v1/parent/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.markedCount', 1)
            ->assertJsonPath('data.unreadCount', 0);

        $this->deleteJson("/api/v1/parent/notifications/{$normalItem['id']}")
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->deleteJson('/api/v1/parent/notifications/clear-read')
            ->assertOk()
            ->assertJsonPath('data.deletedCount', 1);

        $this->assertSame(0, ParentNotification::forParent($parent)->count());
    }

    public function test_role_isolation_and_cross_parent_idor_protection(): void
    {
        $parentA = $this->createUser(UserRole::PARENT, 'par.a@motafawweq.me', 'ولي أمر أ');
        $parentB = $this->createUser(UserRole::PARENT, 'par.b@motafawweq.me', 'ولي أمر ب');
        $childA = $this->createUser(UserRole::STUDENT, 'child.a@motafawweq.me', 'طالب أ');
        $parentA->children()->attach($childA->id);

        $student = $this->createUser(UserRole::STUDENT, 'stud.no@motafawweq.me', 'طالب');
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.no@motafawweq.me', 'معلم');
        $center = $this->createUser(UserRole::CENTER, 'ctr.no@motafawweq.me', 'سنتر');
        $admin = $this->createUser(UserRole::ADMIN, 'adm.no@motafawweq.me', 'مشرف');

        // Child A notification ONLY goes to Parent A, never Parent B
        app(ParentNotificationService::class)->notifyParentsOfStudent($childA->id, ParentNotificationType::CHILD_CHECKED_IN, [
            'title_ar' => 'وصل طالب أ للسنتر',
            'title_en' => 'Child A Checked In',
            'body_ar' => 'تم تسجيل حضور طالب أ.',
            'body_en' => 'Child A arrived.',
        ]);

        $this->assertSame(1, ParentNotification::forParent($parentA)->count());
        $this->assertSame(0, ParentNotification::forParent($parentB)->count());

        $notifA = ParentNotification::forParent($parentA)->firstOrFail();

        // Non-parent roles strictly get 403
        foreach ([$student, $teacher, $center, $admin] as $other) {
            Sanctum::actingAs($other, [TokenType::ACCESS->value]);
            $this->getJson('/api/v1/parent/notifications')->assertForbidden();
            $this->getJson('/api/v1/parent/notifications/live')->assertForbidden();
        }

        // Parent B cannot read or delete Parent A's notification (404 anti-IDOR)
        Sanctum::actingAs($parentB, [TokenType::ACCESS->value]);
        $this->patchJson("/api/v1/parent/notifications/{$notifA->uuid}/read")->assertNotFound();
        $this->deleteJson("/api/v1/parent/notifications/{$notifA->uuid}")->assertNotFound();
    }

    public function test_preferences_persistence_profile_sync_and_system_never_muted(): void
    {
        $parent = $this->createUser(UserRole::PARENT, 'par.pref@motafawweq.me', 'ولي أمر إعدادات');
        $child = $this->createUser(UserRole::STUDENT, 'child.pref@motafawweq.me', 'طالب إعدادات');
        $parent->children()->attach($child->id);

        ParentProfile::create([
            'user_id' => $parent->id,
            'notify_tuition_renewal' => true,
            'notify_achievements_certificates' => true,
        ]);

        Sanctum::actingAs($parent, [TokenType::ACCESS->value]);

        $this->putJson('/api/v1/parent/notifications/preferences', [
            'achievements' => false,
            'system' => false, // Must stay true
        ])
            ->assertOk()
            ->assertJsonPath('data.preferences.achievements', false)
            ->assertJsonPath('data.preferences.system', true);

        // Legacy ParentProfile flag synced cleanly
        $this->assertFalse((bool) ParentProfile::where('user_id', $parent->id)->value('notify_achievements_certificates'));

        $service = app(ParentNotificationService::class);

        // Muted category skipped
        $sentAch = $service->notifyParentsOfStudent($child->id, ParentNotificationType::CHILD_CERTIFICATE_ISSUED, [
            'title_ar' => 'شهادة جديدة',
            'title_en' => 'New Certificate',
            'body_ar' => 'تم إصدار شهادة.',
            'body_en' => 'Certificate issued.',
        ]);
        $this->assertSame(0, $sentAch);

        // Security alert is NEVER muted
        $sentSec = $service->notify($parent->id, ParentNotificationType::SECURITY_ALERT, [
            'title_ar' => 'تنبيه أمني',
            'title_en' => 'Security Alert',
            'body_ar' => 'تم تسجيل الدخول من جهاز جديد.',
            'body_en' => 'New device login.',
        ]);
        $this->assertTrue($sentSec);
    }

    public function test_realtime_child_hooks_for_attendance_financials_links_announcements_and_security(): void
    {
        $admin = $this->createUser(UserRole::ADMIN, 'adm.parhooks@motafawweq.me', 'سوبر أدمن');
        $center = $this->createUser(UserRole::CENTER, 'ctr.parhooks@motafawweq.me', 'سنتر النخبة');
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.parhooks@motafawweq.me', 'أ. كريم');
        $parent = $this->createUser(UserRole::PARENT, 'par.hooks@motafawweq.me', 'والد يوسف');
        $student = $this->createUser(UserRole::STUDENT, 'stud.hooks@motafawweq.me', 'يوسف', [
            'student_code' => 'STU-9910',
        ]);

        // P12: Linking child notifies parent
        app(ParentPortalService::class)->linkChildByCode($parent, 'STU-9910');

        // Setup Center group & enrollment
        $centerGroup = StudyGroup::create([
            'teacher_id' => $center->id,
            'center_id' => $center->id,
            'center_name' => 'سنتر النخبة',
            'hall_name' => 'قاعة A',
            'name_ar' => 'مجموعة الفيزياء — سنتر النخبة',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 300,
            'max_capacity' => 40,
            'status' => 'active',
        ]);
        $centerEnr = GroupEnrollment::create([
            'study_group_id' => $centerGroup->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::ENROLLED,
            'payment_status' => 'unpaid',
            'due_amount_egp' => 300,
            'student_barcode' => 'CTR-BAR-9910',
        ]);

        // P1: Center QR check-in notifies parent safely
        app(CenterAttendanceService::class)->scanInGroup($center, $centerGroup->uuid, 'CTR-BAR-9910');

        // P2: Official center absence alert notifies parent urgently
        app(CenterAttendanceService::class)->sendAbsenceAlert($center, [
            'group_id' => $centerGroup->uuid,
            'enrollment_id' => $centerEnr->uuid,
            'session_date' => now()->toDateString(),
            'channel' => 'whatsapp',
        ]);

        // P9 & P10: Center tuition reminder & payment confirmation
        app(CenterFinancialService::class)->remindStudentDue($center, $centerEnr->uuid);
        app(CenterFinancialService::class)->markDuePaid($center, $centerEnr->uuid);

        // Teacher manual late toggle -> P3
        $teacherGroup = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'center_name' => 'سنتر الأوائل',
            'hall_name' => 'قاعة B',
            'name_ar' => 'مجموعة أ. كريم',
            'subject_ar' => 'الرياضيات',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 250,
            'max_capacity' => 30,
            'status' => 'active',
        ]);
        $teacherEnr = GroupEnrollment::create([
            'study_group_id' => $teacherGroup->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::ENROLLED,
        ]);
        app(TeacherAttendanceService::class)->toggleAttendance(
            $teacher,
            $teacherGroup->uuid,
            $teacherEnr->uuid,
            AttendanceStatus::LATE->value,
            now()->toDateString()
        );

        // P13: Admin announcement targeting parents
        app(AdminAnnouncementService::class)->create($admin, [
            'title_ar' => 'إعلان هام لأولياء الأمور',
            'content_ar' => 'تحديث جديد لتقارير المتابعة الأسبوعية.',
            'audience' => AnnouncementAudience::PARENTS->value,
            'priority' => AnnouncementPriority::URGENT->value,
            'is_active' => true,
        ]);

        // P14: Parent password change
        Sanctum::actingAs($parent, [TokenType::ACCESS->value]);
        app(AuthService::class)->changePassword($parent, 'Pass@2026!', 'NewParent@2026!', '127.0.0.1');

        $types = ParentNotification::forParent($parent)
            ->pluck('type')
            ->map(fn ($t) => $t instanceof ParentNotificationType ? $t->value : (string) $t)
            ->all();

        $this->assertContains(ParentNotificationType::CHILD_LINK_UPDATED->value, $types);
        $this->assertContains(ParentNotificationType::CHILD_CHECKED_IN->value, $types);
        $this->assertContains(ParentNotificationType::CHILD_ABSENCE_ALERT->value, $types);
        $this->assertContains(ParentNotificationType::CHILD_LATE_ARRIVAL->value, $types);
        $this->assertContains(ParentNotificationType::TUITION_DUE_REMINDER->value, $types);
        $this->assertContains(ParentNotificationType::TUITION_PAID_CONFIRMED->value, $types);
        $this->assertContains(ParentNotificationType::PLATFORM_ANNOUNCEMENT->value, $types);
        $this->assertContains(ParentNotificationType::SECURITY_ALERT->value, $types);
    }

    public function test_dynamic_smart_reminders_generate_once_without_duplication(): void
    {
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.parrem@motafawweq.me', 'أ. حسن');
        $parent = $this->createUser(UserRole::PARENT, 'par.rem@motafawweq.me', 'والد عمر');
        $child = $this->createUser(UserRole::STUDENT, 'stud.parrem@motafawweq.me', 'عمر');
        $parent->children()->attach($child->id);

        $group = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'center_name' => 'سنتر التميز',
            'hall_name' => 'قاعة 1',
            'name_ar' => 'مجموعة الكيمياء',
            'subject_ar' => 'الكيمياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 200,
            'max_capacity' => 30,
            'status' => 'active',
        ]);
        GroupEnrollment::create([
            'study_group_id' => $group->id,
            'student_id' => $child->id,
            'status' => EnrollmentStatus::ENROLLED,
            'payment_status' => 'unpaid',
            'due_amount_egp' => 200,
        ]);

        // P6: Overdue homework (due 2 days ago, not submitted)
        Homework::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'واجب الكيمياء العضوية',
            'course_title_ar' => 'الكيمياء',
            'due_date' => now()->subDays(2)->toDateString(),
            'max_grade' => 20,
        ]);

        // P11: Paid student subscription expiring in 2 days
        StudentSubscription::create([
            'student_id' => $child->id,
            'plan_tier' => StudentPlanTier::PRO,
            'plan_name_ar' => 'باقة الطالب برو',
            'plan_name_en' => 'Student Pro',
            'billing_period' => 'monthly',
            'amount_egp' => 80,
            'base_amount_egp' => 80,
            'discount_amount_egp' => 0,
            'payment_method' => 'vodafone_cash',
            'starts_at' => now()->subDays(28),
            'renews_at' => now()->addDays(2),
            'status' => 'active',
        ]);

        Cache::flush();
        $service = app(ParentNotificationService::class);
        $service->syncDynamicReminders($parent, true);
        // Second forced run must NOT duplicate
        $service->syncDynamicReminders($parent, true);

        $types = ParentNotification::forParent($parent)
            ->pluck('type')
            ->map(fn ($t) => $t instanceof ParentNotificationType ? $t->value : (string) $t)
            ->all();

        $this->assertContains(ParentNotificationType::CHILD_HOMEWORK_OVERDUE_REMINDER->value, $types);
        $this->assertContains(ParentNotificationType::TUITION_DUE_REMINDER->value, $types);
        $this->assertContains(ParentNotificationType::CHILD_SUBSCRIPTION_UPDATED->value, $types);
        $this->assertCount(3, $types);
    }
}
