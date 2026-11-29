<?php

namespace Tests\Feature\Teacher;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\ExamQuestionType;
use App\Enums\ExamStatus;
use App\Enums\ExamSubmissionStatus;
use App\Enums\HomeworkSubmissionStatus;
use App\Enums\HomeworkType;
use App\Enums\JoinMethod;
use App\Enums\LeagueDuration;
use App\Enums\PayoutRequestStatus;
use App\Enums\RiskLevel;
use App\Enums\RiskSignalStatus;
use App\Enums\TeacherNotificationType;
use App\Enums\TeacherPlanTier;
use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Course;
use App\Models\CourseLeague;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\ExamSubmission;
use App\Models\GroupEnrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\PlatformPayoutRequest;
use App\Models\StudentRiskSignal;
use App\Models\StudyGroup;
use App\Models\TeacherNotification;
use App\Models\TeacherProfile;
use App\Models\TeacherSubscription;
use App\Models\User;
use App\Services\V1\Admin\AdminAnnouncementService;
use App\Services\V1\Admin\AdminCourseService;
use App\Services\V1\Admin\AdminFinancialService;
use App\Services\V1\Admin\AdminUserService;
use App\Services\V1\Auth\AuthService;
use App\Services\V1\Center\CenterTeacherService;
use App\Services\V1\Parent\ParentPortalService;
use App\Services\V1\Student\StudentBillingService;
use App\Services\V1\Student\StudentExamTakingService;
use App\Services\V1\Student\StudentGroupScheduleService;
use App\Services\V1\Student\StudentHomeworkService;
use App\Services\V1\Teacher\TeacherNotificationService;
use App\Services\V1\Teacher\TeacherRosterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherNotificationsTest extends TestCase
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

    public function test_teacher_inbox_crud_filtering_deduplication_and_urgent_cache(): void
    {
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.inbox@motafawweq.me', 'أ/ محمود سعيد');
        $service = app(TeacherNotificationService::class);

        // Dedupe check: inserting twice with same dedupe_key MUST store only once
        $first = $service->notify($teacher->id, TeacherNotificationType::HOMEWORK_SUBMITTED, [
            'title_ar' => 'تسليم واجب منزلي جديد',
            'title_en' => 'New Homework Submission',
            'body_ar' => 'سلّم الطالب أحمد حل الواجب الأول.',
            'body_en' => 'Ahmed submitted homework #1.',
            'action_url' => '/teacher/homework',
            'dedupe_key' => 'test:hw:sub:1',
        ]);
        $duplicate = $service->notify($teacher->id, TeacherNotificationType::HOMEWORK_SUBMITTED, [
            'title_ar' => 'تسليم واجب منزلي جديد',
            'title_en' => 'New Homework Submission',
            'body_ar' => 'سلّم الطالب أحمد حل الواجب الأول.',
            'body_en' => 'Ahmed submitted homework #1.',
            'action_url' => '/teacher/homework',
            'dedupe_key' => 'test:hw:sub:1',
        ]);

        $this->assertTrue($first);
        $this->assertFalse($duplicate);

        // Insert an urgent notification (T5)
        $service->notify($teacher->id, TeacherNotificationType::EXAM_ESSAY_SUBMITTED, [
            'title_ar' => 'تسليم امتحان مقالي',
            'title_en' => 'Essay Exam Submitted',
            'body_ar' => 'يحتاج للتصحيح اليدوي.',
            'body_en' => 'Awaiting manual grading.',
            'action_url' => '/teacher/exams',
        ]);

        Sanctum::actingAs($teacher, [TokenType::ACCESS->value]);

        // Unread count + hasUrgentUnread
        $this->getJson('/api/v1/teacher/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 2)
            ->assertJsonPath('data.hasUrgentUnread', true);

        // Inbox list + unreadByCategory
        $listRes = $this->getJson('/api/v1/teacher/notifications?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 2)
            ->assertJsonPath('data.unreadByCategory.homeworks', 1)
            ->assertJsonPath('data.unreadByCategory.exams', 1)
            ->assertJsonCount(2, 'data.items');

        // Category + string boolean unread_only=true filter
        $this->getJson('/api/v1/teacher/notifications?category=exams&unread_only=true')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.type', TeacherNotificationType::EXAM_ESSAY_SUBMITTED->value)
            ->assertJsonPath('data.items.0.priority', 'urgent');

        // Mark urgent exam item read -> unreadCount drops to 1 and hasUrgentUnread becomes false
        $items = $listRes->json('data.items');
        $urgentItem = collect($items)->firstWhere('priority', 'urgent');
        $normalItem = collect($items)->firstWhere('priority', 'normal');

        $this->patchJson("/api/v1/teacher/notifications/{$urgentItem['id']}/read")
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 1);

        $this->getJson('/api/v1/teacher/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 1)
            ->assertJsonPath('data.hasUrgentUnread', false);

        // Mark all read
        $this->patchJson('/api/v1/teacher/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.markedCount', 1)
            ->assertJsonPath('data.unreadCount', 0);

        // Delete one, clear remaining read
        $this->deleteJson("/api/v1/teacher/notifications/{$normalItem['id']}")
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->deleteJson('/api/v1/teacher/notifications/clear-read')
            ->assertOk()
            ->assertJsonPath('data.deletedCount', 1);

        $this->assertSame(0, TeacherNotification::forTeacher($teacher)->count());
    }

    public function test_multi_tenant_isolation_and_role_enforcement(): void
    {
        $teacherA = $this->createUser(UserRole::TEACHER, 'tchr.iso.a@motafawweq.me', 'معلم أ');
        $teacherB = $this->createUser(UserRole::TEACHER, 'tchr.iso.b@motafawweq.me', 'معلم ب');
        $student = $this->createUser(UserRole::STUDENT, 'stud.iso@motafawweq.me', 'طالب');

        $service = app(TeacherNotificationService::class);
        $service->notify($teacherA->id, TeacherNotificationType::DIRECT_PAYMENT_RECEIVED, [
            'title_ar' => 'إيصال سري',
            'title_en' => 'Private Receipt',
            'body_ar' => 'يخص المعلم أ فقط.',
            'body_en' => 'Belongs to teacher A only.',
        ]);

        // notify() must ignore non-teacher user IDs
        $ignored = $service->notify($student->id, TeacherNotificationType::DIRECT_PAYMENT_RECEIVED, [
            'title_ar' => 'لا يُرسل للطالب',
            'title_en' => 'Should not send to student',
            'body_ar' => 'اختبار.',
            'body_en' => 'Test.',
        ]);
        $this->assertFalse($ignored);

        $notifA = TeacherNotification::forTeacher($teacherA)->firstOrFail();

        // Teacher B cannot read, mark-read, or delete Teacher A's notification
        Sanctum::actingAs($teacherB, [TokenType::ACCESS->value]);
        $this->getJson('/api/v1/teacher/notifications')
            ->assertOk()
            ->assertJsonCount(0, 'data.items');

        $this->patchJson("/api/v1/teacher/notifications/{$notifA->uuid}/read")->assertNotFound();
        $this->deleteJson("/api/v1/teacher/notifications/{$notifA->uuid}")->assertNotFound();

        // Student cannot access teacher notification routes
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);
        $this->getJson('/api/v1/teacher/notifications')->assertForbidden();
    }

    public function test_preferences_mute_categories_but_never_mute_system_security(): void
    {
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.prefs@motafawweq.me', 'أ/ حسام');
        Sanctum::actingAs($teacher, [TokenType::ACCESS->value]);

        // Mute 'exams' and attempt to mute 'system' (must remain forced true)
        $this->putJson('/api/v1/teacher/notifications/preferences', [
            'exams' => false,
            'system' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.preferences.exams', false)
            ->assertJsonPath('data.preferences.system', true);

        $service = app(TeacherNotificationService::class);

        // Muted exams category -> skipped
        $examDelivered = $service->notify($teacher->id, TeacherNotificationType::EXAM_SUBMITTED_AUTO, [
            'title_ar' => 'امتحان مكتمل',
            'title_en' => 'Exam Completed',
            'body_ar' => 'يجب كتمه.',
            'body_en' => 'Should be muted.',
        ]);
        $this->assertFalse($examDelivered);

        // System security alert -> ALWAYS delivered
        $secDelivered = $service->notify($teacher->id, TeacherNotificationType::SECURITY_ALERT, [
            'title_ar' => 'تنبيه أمني',
            'title_en' => 'Security Alert',
            'body_ar' => 'يجب وصوله دائماً.',
            'body_en' => 'Must always deliver.',
        ]);
        $this->assertTrue($secDelivered);
    }

    public function test_dynamic_smart_reminders_generate_once_without_duplication(): void
    {
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.dyn@motafawweq.me', 'أ/ وائل الديناميكي');
        TeacherProfile::create([
            'user_id' => $teacher->id,
            'name_ar' => $teacher->name,
            'name_en' => 'Mr Wael',
        ]);
        $student = $this->createUser(UserRole::STUDENT, 'stud.dyn@motafawweq.me', 'طالب ديناميكي');

        // T4 (Group Capacity >= 90%) + T19 (Free plan 1/1 group & 1/1 course quota = 100%)
        $course = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'كورس الفيزياء الكامل',
            'title_en' => 'Full Physics Course',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'status' => CourseStatus::PUBLISHED,
            'price_egp' => 200,
        ]);
        $group = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'name_ar' => 'مجموعة السبت',
            'name_en' => 'Saturday Group',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_name' => 'أونلاين',
            'max_students' => 1,
            'price_egp' => 200,
            'join_code' => 'DYN001',
            'status' => 'active',
        ]);
        GroupEnrollment::create([
            'study_group_id' => $group->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::ENROLLED,
            'join_method' => JoinMethod::TEACHER_INVITE,
            'enrolled_at' => now(),
        ]);

        // T7: ExamSubmission awaiting manual grading (status = SUBMITTED)
        $exam = Exam::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'title_ar' => 'امتحان مقالي',
            'title_en' => 'Essay Exam',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'duration_minutes' => 30,
            'full_mark' => 20,
            'pass_score' => 10,
            'status' => ExamStatus::ACTIVE,
        ]);
        ExamSubmission::create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'started_at' => now()->subMinutes(15),
            'submitted_at' => now(),
            'full_mark' => 20,
            'status' => ExamSubmissionStatus::SUBMITTED,
        ]);

        // T9: HomeworkSubmission pending teacher grading
        $homework = Homework::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'title_ar' => 'واجب الفصل الأول',
            'title_en' => 'Chapter 1 Homework',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'type' => HomeworkType::FILE,
            'max_grade' => 10,
            'due_at' => now()->addDays(2),
            'is_active' => true,
        ]);
        HomeworkSubmission::create([
            'homework_id' => $homework->id,
            'student_id' => $student->id,
            'submission_type' => 'text',
            'solution_text' => 'الإجابة المقترحة',
            'status' => HomeworkSubmissionStatus::PENDING,
            'max_score' => 10,
            'submitted_at' => now(),
        ]);

        // T18: Active Plus subscription expiring in 2 days
        TeacherSubscription::create([
            'teacher_id' => $teacher->id,
            'plan_tier' => TeacherPlanTier::PLUS,
            'plan_name_ar' => 'باقة المعلم بلس',
            'plan_name_en' => 'Teacher Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 120,
            'starts_at' => now()->subDays(28),
            'renews_at' => now()->addDays(2),
            'status' => 'active',
        ]);

        // T21: Unresolved StudentRiskSignal (status = DETECTED)
        StudentRiskSignal::create([
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
            'study_group_id' => $group->id,
            'risk_level' => RiskLevel::HIGH,
            'risk_reasons_ar' => 'انخفاض ملحوظ في الحضور',
            'status' => RiskSignalStatus::DETECTED,
        ]);

        // T22: CourseLeague ended and ready to crown
        CourseLeague::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'study_group_id' => $group->id,
            'title_ar' => 'دوري أبطال الفيزياء',
            'course_name_ar' => $course->title_ar,
            'duration_type' => LeagueDuration::WEEKLY,
            'duration_days' => 7,
            'is_active' => true,
            'starts_at' => now()->subDays(8),
            'ends_at' => now()->subHours(2),
            'crowned_at' => null,
        ]);

        Cache::flush();
        $service = app(TeacherNotificationService::class);
        $service->syncDynamicReminders($teacher, true);

        $types = TeacherNotification::forTeacher($teacher)
            ->pluck('type')
            ->map(fn ($t) => $t instanceof TeacherNotificationType ? $t->value : (string) $t)
            ->all();

        $this->assertContains(TeacherNotificationType::GROUP_CAPACITY_ALERT->value, $types);
        $this->assertContains(TeacherNotificationType::PENDING_EXAM_GRADING_REMINDER->value, $types);
        $this->assertContains(TeacherNotificationType::PENDING_HOMEWORK_GRADING_REMINDER->value, $types);
        $this->assertContains(TeacherNotificationType::SUBSCRIPTION_EXPIRING->value, $types);
        $this->assertContains(TeacherNotificationType::AT_RISK_STUDENT_ALERT->value, $types);
        $this->assertContains(TeacherNotificationType::LEAGUE_ENDING_OR_READY_TO_CROWN->value, $types);

        // Also verify T19 on a Free teacher hitting 1/1 course limit
        $freeTeacher = $this->createUser(UserRole::TEACHER, 'tchr.free@motafawweq.me', 'أ/ مجاني');
        Course::create([
            'teacher_id' => $freeTeacher->id,
            'title_ar' => 'كورس واحد',
            'title_en' => 'Single Course',
            'subject_ar' => 'الرياضيات',
            'grade_ar' => 'الصف الثالث الثانوي',
            'status' => CourseStatus::PUBLISHED,
            'price_egp' => 100,
        ]);
        $service->syncDynamicReminders($freeTeacher, true);
        $freeTypes = TeacherNotification::forTeacher($freeTeacher)
            ->pluck('type')
            ->map(fn ($t) => $t instanceof TeacherNotificationType ? $t->value : (string) $t)
            ->all();
        $this->assertContains(TeacherNotificationType::PLAN_QUOTA_NEAR_LIMIT->value, $freeTypes);

        // Re-running force sync on the same day MUST NOT duplicate any reminder
        $countBefore = TeacherNotification::forTeacher($teacher)->count();
        $service->syncDynamicReminders($teacher, true);
        $this->assertSame($countBefore, TeacherNotification::forTeacher($teacher)->count());
    }

    public function test_real_time_service_hooks_deliver_notifications_to_teacher(): void
    {
        $admin = $this->createUser(UserRole::ADMIN, 'admin.tchrnotif@motafawweq.me', 'المدير العام');
        $center = $this->createUser(UserRole::CENTER, 'center.tchrnotif@motafawweq.me', 'سنتر النخبة');
        $teacher = $this->createUser(UserRole::TEACHER, 'tchr.hooks@motafawweq.me', 'أ/ طارق كامل');
        $student = $this->createUser(UserRole::STUDENT, 'stud.hooks@motafawweq.me', 'يوسف سامي');
        $parent = $this->createUser(UserRole::PARENT, 'parent.hooks@motafawweq.me', 'ولي أمر يوسف');

        // Give teacher Pro profile so plan quotas don't block multi-group/exam hooks
        $profile = TeacherProfile::create([
            'user_id' => $teacher->id,
            'name_ar' => $teacher->name,
            'name_en' => 'Mr Tarek',
        ]);
        $profile->forceFill(['plan_tier' => TeacherPlanTier::PRO])->save();
        TeacherSubscription::create([
            'teacher_id' => $teacher->id,
            'plan_tier' => TeacherPlanTier::PRO,
            'plan_name_ar' => 'باقة برو',
            'plan_name_en' => 'Teacher Pro',
            'billing_period' => 'annual',
            'amount_egp' => 1125,
            'starts_at' => now()->subDays(5),
            'renews_at' => now()->addDays(360),
            'status' => 'active',
        ]);

        // Link parent to student
        $parent->children()->attach($student->id);

        $course = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'كورس الأحياء',
            'title_en' => 'Biology Course',
            'subject_ar' => 'الأحياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'status' => CourseStatus::DRAFT,
            'price_egp' => 250,
        ]);

        // T11: Admin publishes teacher's course
        app(AdminCourseService::class)->togglePublish($admin, $course->uuid);

        $group = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'name_ar' => 'مجموعة الأحياء 1',
            'name_en' => 'Biology Group 1',
            'subject_ar' => 'الأحياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_name' => 'أونلاين',
            'max_students' => 50,
            'price_egp' => 250,
            'join_code' => 'BIO999',
            'status' => 'active',
        ]);

        // T1: Student requests to join via code
        $enrollment = app(TeacherRosterService::class)->studentJoinByCode($student, 'BIO999');
        $enrollment->update([
            'status' => EnrollmentStatus::ENROLLED,
            'enrolled_at' => now(),
        ]);

        // T5 + T21 (real-time anti-cheat): Student submits exam with essay question & 6 tab switches
        $exam = Exam::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'title_ar' => 'امتحان الوراثة',
            'title_en' => 'Genetics Exam',
            'subject_ar' => 'الأحياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'duration_minutes' => 30,
            'full_mark' => 10,
            'pass_score' => 5,
            'status' => ExamStatus::ACTIVE,
        ]);
        $essayQ = ExamQuestion::create([
            'exam_id' => $exam->id,
            'question_number' => 1,
            'type' => ExamQuestionType::ESSAY,
            'question_ar' => 'اشرح قانون مندل الأول.',
            'points' => 10,
        ]);
        app(StudentExamTakingService::class)->submitExam($student, $exam->uuid, [
            'started_at' => now()->subMinutes(5)->toIso8601String(),
            'tab_switches_count' => 6,
            'answers' => [
                ['question_uuid' => $essayQ->uuid, 'essay_answer' => 'إجابة مقالية كاملة'],
            ],
        ]);

        // T8: Student submits homework
        $hw = Homework::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'title_ar' => 'واجب الوراثة',
            'title_en' => 'Genetics Homework',
            'subject_ar' => 'الأحياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'type' => HomeworkType::TEXT,
            'max_grade' => 10,
            'due_at' => now()->addDays(3),
            'is_active' => true,
        ]);
        app(StudentHomeworkService::class)->submitHomework($student, $hw->uuid, [
            'solution_text' => 'حل الواجب بالكامل',
        ]);

        // T12: Educational Center invites platform teacher
        app(CenterTeacherService::class)->createTeacher($center, [
            'name_ar' => $teacher->name,
            'email' => $teacher->email,
            'subject_ar' => 'الأحياء',
            'settlement_rate' => 70,
        ]);

        // T15: Student submits direct payment to teacher
        $student2 = $this->createUser(UserRole::STUDENT, 'stud2.hooks@motafawweq.me', 'سارة هاني');
        app(StudentBillingService::class)->createDirectPayment($student2, [
            'course_uuid' => $course->uuid,
            'payment_method' => 'vodafone_cash',
        ]);

        // T16: Admin approves teacher payout request
        $payout = PlatformPayoutRequest::create([
            'recipient_user_id' => $teacher->id,
            'recipient_type' => 'teacher',
            'recipient_name_ar' => $teacher->name,
            'recipient_name_en' => 'Mr Tarek',
            'amount_egp' => 1500,
            'payout_method' => 'vodafone_cash',
            'method_label_ar' => 'فودافون كاش',
            'method_label_en' => 'Vodafone Cash',
            'payout_destination_encrypted' => '01012345678',
            'payout_destination_masked' => '010****678',
            'requested_at' => now(),
        ]);
        $payout->forceFill(['status' => PayoutRequestStatus::PENDING])->save();
        app(AdminFinancialService::class)->approvePayout($admin, $payout->uuid);

        // T17: Admin approves pending teacher subscription upgrade
        $pendingSub = TeacherSubscription::create([
            'teacher_id' => $teacher->id,
            'plan_tier' => TeacherPlanTier::PRO,
            'plan_name_ar' => 'باقة المعلم برو',
            'plan_name_en' => 'Teacher Pro',
            'billing_period' => 'monthly',
            'amount_egp' => 150,
            'starts_at' => now(),
            'status' => 'pending_review',
        ]);
        app(AdminFinancialService::class)->approveSubscriptionRequest($admin, 'teacher', $pendingSub->uuid);

        // T20: Parent sends inquiry to teacher
        app(ParentPortalService::class)->createInquiry($parent, [
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'recipient_type' => 'teacher',
            'subject' => 'متابعة مستوى يوسف',
            'message' => 'نرجو إفادتنا بتقييم مستوى يوسف هذا الشهر.',
        ]);

        // T3: Student leaves teacher's study group
        app(StudentGroupScheduleService::class)->leaveGroup($student, $group->uuid);

        // T24: Admin verifies teacher KYC accreditation
        app(AdminUserService::class)->approveVerification($admin, $teacher->id);

        // T25: Admin publishes active announcement targeting teachers
        app(AdminAnnouncementService::class)->create($admin, [
            'title_ar' => 'تحديث هام للمعلمين',
            'title_en' => 'Important Teacher Update',
            'content_ar' => 'تم إطلاق ميزات جديدة في استوديو التسجيل.',
            'content_en' => 'New recording studio features launched.',
            'audience' => AnnouncementAudience::TEACHERS->value,
            'priority' => AnnouncementPriority::URGENT->value,
            'is_active' => true,
        ]);

        // T26: Teacher changes password -> mandatory security alert
        app(AuthService::class)->changePassword($teacher, 'Pass@2026!', 'NewStrongPass@2026!', '127.0.0.1');

        $receivedTypes = TeacherNotification::forTeacher($teacher)
            ->pluck('type')
            ->map(fn ($t) => $t instanceof TeacherNotificationType ? $t->value : (string) $t)
            ->unique()
            ->values()
            ->all();

        $expectedTypes = [
            TeacherNotificationType::STUDENT_JOIN_REQUEST->value,
            TeacherNotificationType::STUDENT_LEFT_GROUP->value,
            TeacherNotificationType::EXAM_ESSAY_SUBMITTED->value,
            TeacherNotificationType::AT_RISK_STUDENT_ALERT->value,
            TeacherNotificationType::HOMEWORK_SUBMITTED->value,
            TeacherNotificationType::COURSE_MODERATION_UPDATED->value,
            TeacherNotificationType::CENTER_INVITATION_RECEIVED->value,
            TeacherNotificationType::DIRECT_PAYMENT_RECEIVED->value,
            TeacherNotificationType::PAYOUT_STATUS_UPDATED->value,
            TeacherNotificationType::SUBSCRIPTION_STATUS_UPDATED->value,
            TeacherNotificationType::PARENT_INQUIRY_RECEIVED->value,
            TeacherNotificationType::KYC_VERIFICATION_STATUS->value,
            TeacherNotificationType::PLATFORM_ANNOUNCEMENT->value,
            TeacherNotificationType::SECURITY_ALERT->value,
        ];

        foreach ($expectedTypes as $expected) {
            $this->assertContains($expected, $receivedTypes, "Expected real-time teacher notification [{$expected}] to be delivered.");
        }
    }
}
