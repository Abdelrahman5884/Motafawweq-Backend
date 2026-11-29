<?php

namespace Tests\Feature\Student;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\ExamStatus;
use App\Enums\HomeworkSubmissionStatus;
use App\Enums\HomeworkType;
use App\Enums\JoinMethod;
use App\Enums\StudentNotificationType;
use App\Enums\StudentPlanTier;
use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Course;
use App\Models\Exam;
use App\Models\GroupEnrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\StudentNotification;
use App\Models\StudentProfile;
use App\Models\StudentSubscription;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\V1\Admin\AdminChampionService;
use App\Services\V1\Admin\AdminFinancialService;
use App\Services\V1\Auth\AuthService;
use App\Services\V1\Student\StudentNotificationService;
use App\Services\V1\Teacher\TeacherAttendanceService;
use App\Services\V1\Teacher\TeacherCertificateService;
use App\Services\V1\Teacher\TeacherExamService;
use App\Services\V1\Teacher\TeacherHomeworkService;
use App\Services\V1\Teacher\TeacherLeagueService;
use App\Services\V1\Teacher\TeacherRosterService;
use App\Services\V1\Teacher\TeacherStudioService;
use App\Services\V1\Teacher\TeacherStudyGroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(string $email = 'student.notif@motafawweq.me', string $name = 'أحمد محمد علي'): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'Pass@2026!',
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);
    }

    private function createTeacher(string $email = 'teacher.notif@motafawweq.me', string $name = 'أ/ محمود سعيد'): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'Pass@2026!',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);
    }

    public function test_student_inbox_crud_filtering_deduplication_and_unread_cache(): void
    {
        $student = $this->createStudent();
        $service = app(StudentNotificationService::class);

        // Dispatch with dedupe_key twice -> MUST insert only once
        $first = $service->notify($student->id, StudentNotificationType::EXAM_PUBLISHED, [
            'title_ar' => 'امتحان الفيزياء الشهري',
            'title_en' => 'Monthly Physics Exam',
            'body_ar' => 'امتحان جديد متاح الآن',
            'body_en' => 'New exam is live now',
            'action_url' => '/student/exam',
            'dedupe_key' => 'test:exam:101',
        ]);
        $duplicate = $service->notify($student->id, StudentNotificationType::EXAM_PUBLISHED, [
            'title_ar' => 'امتحان الفيزياء الشهري',
            'title_en' => 'Monthly Physics Exam',
            'body_ar' => 'امتحان جديد متاح الآن',
            'body_en' => 'New exam is live now',
            'action_url' => '/student/exam',
            'dedupe_key' => 'test:exam:101',
        ]);

        $this->assertTrue($first);
        $this->assertFalse($duplicate);

        $service->notify($student->id, StudentNotificationType::HOMEWORK_ASSIGNED, [
            'title_ar' => 'واجب الكيمياء العضوية',
            'title_en' => 'Organic Chemistry Homework',
            'body_ar' => 'تم إضافة واجب جديد',
            'body_en' => 'New homework assigned',
            'action_url' => '/student/homework',
        ]);

        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        // Unread count endpoint
        $this->getJson('/api/v1/student/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 2);

        // Full inbox + category breakdown
        $listRes = $this->getJson('/api/v1/student/notifications?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 2)
            ->assertJsonPath('data.unreadByCategory.exams', 1)
            ->assertJsonPath('data.unreadByCategory.homeworks', 1)
            ->assertJsonCount(2, 'data.items');

        // Category filter + unread_only string boolean ("true")
        $this->getJson('/api/v1/student/notifications?category=exams&unread_only=true')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.type', StudentNotificationType::EXAM_PUBLISHED->value);

        $firstUuid = $listRes->json('data.items.0.id');

        // Mark single as read -> cache invalidates immediately
        $this->patchJson("/api/v1/student/notifications/{$firstUuid}/read")
            ->assertOk()
            ->assertJsonPath('data.notification.isRead', true)
            ->assertJsonPath('data.unreadCount', 1);

        $this->getJson('/api/v1/student/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 1);

        // Mark all as read
        $this->postJson('/api/v1/student/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.markedCount', 1)
            ->assertJsonPath('data.unreadCount', 0);

        // Clear read notifications
        $this->deleteJson('/api/v1/student/notifications/clear-read')
            ->assertOk()
            ->assertJsonPath('data.deletedCount', 2)
            ->assertJsonPath('data.unreadCount', 0);

        $this->assertSame(0, StudentNotification::where('student_id', $student->id)->count());
    }

    public function test_strict_multi_tenant_isolation_prevents_idor(): void
    {
        $studentA = $this->createStudent('a.notif@motafawweq.me', 'طالب أ');
        $studentB = $this->createStudent('b.notif@motafawweq.me', 'طالب ب');
        $teacher = $this->createTeacher();

        $service = app(StudentNotificationService::class);
        $service->notify($studentA->id, StudentNotificationType::GROUP_ANNOUNCEMENT, [
            'title_ar' => 'إعلان خاص بطالب أ',
            'title_en' => 'Private Notice A',
            'body_ar' => 'رسالة سرية للمجموعة',
            'body_en' => 'Group message',
        ]);

        $notifA = StudentNotification::where('student_id', $studentA->id)->firstOrFail();

        // Student B cannot see, mark read, or delete Student A's notification
        Sanctum::actingAs($studentB, [TokenType::ACCESS->value]);

        $this->getJson('/api/v1/student/notifications')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 0)
            ->assertJsonCount(0, 'data.items');

        $this->patchJson("/api/v1/student/notifications/{$notifA->uuid}/read")
            ->assertNotFound();

        $this->deleteJson("/api/v1/student/notifications/{$notifA->uuid}")
            ->assertNotFound();

        // Teacher role cannot access student notification endpoints
        Sanctum::actingAs($teacher, [TokenType::ACCESS->value]);
        $this->getJson('/api/v1/student/notifications')->assertForbidden();
    }

    public function test_preferences_mute_mutable_categories_but_never_mute_security_alerts(): void
    {
        $student = $this->createStudent();
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        // Mute gamification and attempt to mute system (system MUST stay forced true)
        $this->putJson('/api/v1/student/notifications/preferences', [
            'gamification' => false,
            'system' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.preferences.gamification', false)
            ->assertJsonPath('data.preferences.system', true);

        $service = app(StudentNotificationService::class);

        // Gamification notification must be skipped
        $sentGamification = $service->notify($student->id, StudentNotificationType::LEAGUE_XP_AWARDED, [
            'title_ar' => 'نقاط دوري',
            'title_en' => 'League XP',
            'body_ar' => '+50 XP',
            'body_en' => '+50 XP',
        ]);
        $this->assertFalse($sentGamification);

        // Security alert (system) MUST still be delivered
        $sentSecurity = $service->notify($student->id, StudentNotificationType::SECURITY_ALERT, [
            'title_ar' => 'تنبيه أمني',
            'title_en' => 'Security Alert',
            'body_ar' => 'تم تغيير كلمة المرور',
            'body_en' => 'Password changed',
        ]);
        $this->assertTrue($sentSecurity);
        $this->assertSame(1, StudentNotification::where('student_id', $student->id)->count());
    }

    public function test_dynamic_smart_reminders_generate_n10_n13_n19_n24_without_duplicates(): void
    {
        $student = $this->createStudent();
        $teacher = $this->createTeacher();

        $course = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'كورس الأحياء الشامل',
            'title_en' => 'Complete Biology',
            'subject_ar' => 'الأحياء',
            'grade_ar' => 'الصف الثالث الثانوي',
        ]);

        $group = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'name_ar' => 'مجموعة السبت 4م',
            'subject_ar' => 'الأحياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_name' => 'سنتر النخبة',
            'hall_name' => 'قاعة 1',
            'join_code' => 'BIO-TEST-99',
            'status' => 'active',
        ]);

        GroupEnrollment::create([
            'study_group_id' => $group->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::ENROLLED,
            'join_method' => JoinMethod::JOIN_CODE,
            'enrolled_at' => now(),
        ]);

        // N10: Active exam due tomorrow, unsubmitted
        Exam::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'course_title_ar' => $course->title_ar,
            'title_ar' => 'امتحان الفصل الأول',
            'title_en' => 'Chapter 1 Exam',
            'stage' => 'sec',
            'grade_ar' => 'الصف الثالث الثانوي',
            'duration_minutes' => 45,
            'pass_score' => 20,
            'full_mark' => 40,
            'status' => ExamStatus::ACTIVE,
            'due_date' => now()->addDay()->toDateString(),
        ]);

        // N13: Homework due today, unsubmitted
        Homework::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'course_title_ar' => $course->title_ar,
            'title_ar' => 'واجب الدعامة والحركة',
            'type' => HomeworkType::TEXT,
            'due_date' => now()->toDateString(),
            'due_time' => '23:59',
            'max_grade' => 20,
        ]);

        // N19: Streak >= 2, last active yesterday
        StudentProfile::updateOrCreate(
            ['student_id' => $student->id],
            [
                'current_streak_days' => 5,
                'last_active_date' => now()->subDay()->toDateString(),
            ]
        );

        // N24: Active Plus subscription expiring in 2 days
        StudentSubscription::create([
            'student_id' => $student->id,
            'plan_tier' => StudentPlanTier::PLUS->value,
            'plan_name_ar' => 'باقة الطالب بلس',
            'plan_name_en' => 'Student Plus',
            'billing_period' => 'monthly',
            'amount_egp' => 50,
            'status' => 'active',
            'starts_at' => now()->subDays(28),
            'renews_at' => now()->addDays(2),
        ]);

        $service = app(StudentNotificationService::class);
        $service->syncDynamicReminders($student, true);
        // Running a second time (forced) MUST NOT create duplicate reminders
        Cache::flush();
        $service->syncDynamicReminders($student, true);

        $types = StudentNotification::where('student_id', $student->id)
            ->pluck('type')
            ->map(fn ($t) => $t instanceof StudentNotificationType ? $t->value : (string) $t)
            ->all();

        $this->assertCount(4, $types);
        $this->assertContains(StudentNotificationType::EXAM_DEADLINE_REMINDER->value, $types);
        $this->assertContains(StudentNotificationType::HOMEWORK_DEADLINE_REMINDER->value, $types);
        $this->assertContains(StudentNotificationType::STREAK_AT_RISK->value, $types);
        $this->assertContains(StudentNotificationType::SUBSCRIPTION_EXPIRING->value, $types);
    }

    public function test_real_time_business_service_hooks_dispatch_student_notifications(): void
    {
        $teacher = $this->createTeacher();
        $student = $this->createStudent();

        $course = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'فيزياء الثانوية العامة',
            'title_en' => 'High School Physics',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
        ]);

        $group = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'name_ar' => 'مجموعة الأوائل',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_name' => 'سنتر النخبة',
            'hall_name' => 'قاعة 2',
            'join_code' => 'PHY-GRP-1',
            'max_students' => 50,
            'status' => 'active',
        ]);

        // N1: Teacher invites student
        app(TeacherRosterService::class)->inviteStudent($teacher, $group->uuid, [
            'student_id' => $student->id,
        ]);
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::GROUP_INVITE->value,
        ]);

        // Switch enrollment to enrolled so group broadcasts & attendance reach student
        $enrollment = GroupEnrollment::where('study_group_id', $group->id)
            ->where('student_id', $student->id)
            ->firstOrFail();
        $enrollment->update(['status' => EnrollmentStatus::ENROLLED, 'enrolled_at' => now()]);

        // N3: Teacher sends group announcement (reschedule = urgent)
        app(TeacherStudyGroupService::class)->sendAnnouncement($teacher, $group->uuid, [
            'type' => 'reschedule',
            'message' => 'تأجيل حصة اليوم ساعة واحدة',
        ]);
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::GROUP_ANNOUNCEMENT->value,
            'priority' => 'urgent',
        ]);

        // N15: Teacher updates group schedule
        app(TeacherStudyGroupService::class)->updateGroup($teacher, $group->uuid, [
            'schedule_ar' => 'السبت والثلاثاء 6:00 مساءً',
        ]);
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::SCHEDULE_UPDATED->value,
        ]);

        // N11 & N12: Teacher assigns homework & grades submission
        $hw = app(TeacherHomeworkService::class)->createHomework($teacher, [
            'course_id' => $course->uuid,
            'title_ar' => 'واجب قانون أوم',
            'due_date' => now()->addDays(3)->toDateString(),
            'max_grade' => 20,
        ]);
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::HOMEWORK_ASSIGNED->value,
        ]);

        $sub = HomeworkSubmission::create([
            'homework_id' => $hw->id,
            'student_id' => $student->id,
            'status' => HomeworkSubmissionStatus::PENDING,
            'submitted_at' => now(),
        ]);

        app(TeacherHomeworkService::class)->gradeSubmission($teacher, $hw->uuid, $sub->uuid, [
            'status' => 'graded',
            'score' => 19,
            'feedback_ar' => 'ممتاز يا بطل!',
        ]);
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::HOMEWORK_GRADED->value,
        ]);

        // N14: Teacher marks student absent
        app(TeacherAttendanceService::class)->toggleAttendance(
            $teacher,
            $group->uuid,
            $enrollment->uuid,
            AttendanceStatus::ABSENT->value
        );
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::ATTENDANCE_ALERT->value,
        ]);

        // N25: Student changes password -> Security alert
        app(AuthService::class)->changePassword($student, 'Pass@2026!', 'NewStrongPass@2026!', '127.0.0.1');
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::SECURITY_ALERT->value,
            'priority' => 'urgent',
        ]);

        // N5: Teacher publishes a new lesson
        app(TeacherStudioService::class)->createLesson($teacher, [
            'course_uuid' => $course->uuid,
            'title_ar' => 'شرح قانون كيرشوف',
            'status' => 'published',
        ]);
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::NEW_LESSON->value,
        ]);

        // N8: Teacher publishes an active exam
        app(TeacherExamService::class)->createExam($teacher, [
            'course_id' => $course->uuid,
            'title_ar' => 'امتحان التيار الكهربي',
            'status' => 'active',
            'questions' => [
                [
                    'type' => 'mcq',
                    'points' => 5,
                    'question_ar' => 'وحدة قياس شدة التيار؟',
                    'options_ar' => ['أمبير', 'فولت', 'أوم', 'وات'],
                    'correct_index' => 0,
                ],
            ],
        ]);
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::EXAM_PUBLISHED->value,
        ]);

        // N17: Teacher awards bonus XP in league
        $league = app(TeacherLeagueService::class)->createLeague($teacher, [
            'course_id' => $course->uuid,
            'title_ar' => 'دوري الفيزياء الشهري',
        ]);
        app(TeacherLeagueService::class)->awardXp($teacher, $league->uuid, [
            'student_id' => $student->id,
            'xp_amount' => 75,
            'reason_ar' => 'مشاركة متميزة',
        ]);
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::LEAGUE_XP_AWARDED->value,
        ]);

        // N18: Teacher issues a verified certificate
        app(TeacherCertificateService::class)->issueCertificate($teacher, [
            'student_id' => $student->id,
            'course_id' => $course->uuid,
            'student_name_ar' => $student->name,
            'grade_percent' => 100,
        ]);
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::CERTIFICATE_ISSUED->value,
        ]);

        // N20 & N22: Admin honors champion & approves student subscription
        $admin = User::factory()->create([
            'name' => 'أدمن المنصة',
            'email' => 'admin.notif@motafawweq.me',
            'password' => 'Admin@2026!',
            'role' => UserRole::ADMIN,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);

        app(AdminChampionService::class)->create($admin, [
            'student_id' => $student->id,
            'name_ar' => $student->name,
            'grade_ar' => 'الصف الثالث الثانوي',
            'badge_ar' => 'بطل الفيزياء',
        ]);
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::CHAMPION_HONORED->value,
        ]);

        $pendingSub = StudentSubscription::create([
            'student_id' => $student->id,
            'plan_tier' => StudentPlanTier::PRO->value,
            'plan_name_ar' => 'باقة الطالب برو',
            'plan_name_en' => 'Student Pro',
            'billing_period' => 'monthly',
            'amount_egp' => 80,
            'status' => 'pending_review',
            'starts_at' => now(),
        ]);
        app(AdminFinancialService::class)->approveSubscriptionRequest($admin, 'student', $pendingSub->uuid);
        $this->assertDatabaseHas('student_notifications', [
            'student_id' => $student->id,
            'type' => StudentNotificationType::SUBSCRIPTION_STATUS->value,
        ]);
    }

    public function test_student_notifications_strip_emojis_and_support_numbered_pagination(): void
    {
        $student = $this->createStudent('paged.notif@motafawweq.me', 'طالب الترقيم');
        $service = app(StudentNotificationService::class);

        for ($i = 1; $i <= 14; $i++) {
            $service->notify($student->id, StudentNotificationType::NEW_LESSON, [
                'title_ar' => "حصة رقم {$i} 🏆🔥✨",
                'title_en' => "Lesson #{$i} 🏆🔥✨",
                'body_ar' => "شرح الدرس رقم {$i} جاهز الآن 🎓",
                'body_en' => "Lesson #{$i} is ready now 🎓",
                'action_url' => '/student/lesson',
            ]);
        }

        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        $page1 = $this->getJson('/api/v1/student/notifications?per_page=10&page=1')
            ->assertOk()
            ->assertJsonCount(10, 'data.items')
            ->assertJsonPath('data.pagination.currentPage', 1)
            ->assertJsonPath('data.pagination.lastPage', 2)
            ->assertJsonPath('data.pagination.perPage', 10)
            ->assertJsonPath('data.pagination.total', 14)
            ->assertJsonPath('data.pagination.hasMore', true);

        $firstTitle = (string) $page1->json('data.items.0.titleAr');
        $firstBody = (string) $page1->json('data.items.0.bodyAr');
        $this->assertDoesNotMatchRegularExpression('/[\p{Extended_Pictographic}]/u', $firstTitle);
        $this->assertDoesNotMatchRegularExpression('/[\p{Extended_Pictographic}]/u', $firstBody);

        $page2 = $this->getJson('/api/v1/student/notifications?per_page=10&page=2')
            ->assertOk()
            ->assertJsonCount(4, 'data.items')
            ->assertJsonPath('data.pagination.currentPage', 2)
            ->assertJsonPath('data.pagination.lastPage', 2)
            ->assertJsonPath('data.pagination.hasMore', false);

        $page1Ids = collect($page1->json('data.items'))->pluck('id')->all();
        $page2Ids = collect($page2->json('data.items'))->pluck('id')->all();
        $this->assertEmpty(array_intersect($page1Ids, $page2Ids));
    }
}
