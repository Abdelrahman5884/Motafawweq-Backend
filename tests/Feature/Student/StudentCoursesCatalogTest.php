<?php

namespace Tests\Feature\Student;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LessonStatus;
use App\Enums\PayoutAccountType;
use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Course;
use App\Models\DiscountCoupon;
use App\Models\GroupEnrollment;
use App\Models\Lesson;
use App\Models\StudentLessonProgress;
use App\Models\StudentProfile;
use App\Models\StudyGroup;
use App\Models\TeacherPayoutAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentCoursesCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function createTeacher(string $name = 'د. حسام الكيمياء'): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => 'course.teacher.'.random_int(1000, 9999).'@motafawweq.com',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);
    }

    protected function createStudent(string $name = 'آدم خالد'): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => 'course.student.'.random_int(1000, 9999).'@motafawweq.com',
            'phone' => '010'.random_int(10000000, 99999999),
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
            'student_code' => 'STD-'.random_int(100000, 999999),
        ]);
    }

    public function test_courses_catalog_returns_accurate_progress_next_lesson_payout_accounts_and_ordering(): void
    {
        $teacherA = $this->createTeacher('د. رانيا الفيزياء');
        $teacherB = $this->createTeacher('أ. طارق الرياضيات');
        $student = $this->createStudent();

        // Enrolled course with 2 published lessons + 1 draft lesson
        $enrolledCourse = Course::create([
            'teacher_id' => $teacherA->id,
            'title_ar' => 'الفيزياء الكهربية الشاملة',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 350,
            'status' => CourseStatus::PUBLISHED,
            'lessons_count' => 5, // intentionally stale to verify live published count wins
        ]);

        $lesson1 = Lesson::create([
            'course_id' => $enrolledCourse->id,
            'teacher_id' => $teacherA->id,
            'title_ar' => 'التيار الكهربي',
            'duration_seconds' => 1800,
            'status' => LessonStatus::PUBLISHED,
        ]);
        $lesson2 = Lesson::create([
            'course_id' => $enrolledCourse->id,
            'teacher_id' => $teacherA->id,
            'title_ar' => 'قانون كيرشوف',
            'duration_seconds' => 2400,
            'status' => LessonStatus::PUBLISHED,
        ]);
        Lesson::create([
            'course_id' => $enrolledCourse->id,
            'teacher_id' => $teacherA->id,
            'title_ar' => 'مسودة غير منشورة',
            'duration_seconds' => 900,
            'status' => LessonStatus::DRAFT,
        ]);

        // Enroll student in teacherA's course via active StudyGroup
        $group = StudyGroup::create([
            'teacher_id' => $teacherA->id,
            'course_id' => $enrolledCourse->id,
            'name_ar' => 'مجموعة الفيزياء',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_name' => 'سنتر الرواد',
            'hall_name' => 'قاعة 1',
            'price_egp' => 350,
            'join_code' => 'PHY-'.random_int(1000, 9999),
            'status' => 'active',
        ]);
        GroupEnrollment::create([
            'study_group_id' => $group->id,
            'teacher_id' => $teacherA->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::ENROLLED,
            'enrolled_at' => now(),
        ]);

        // Mark lesson 1 completed -> nextLessonId MUST point to lesson 2!
        StudentLessonProgress::create([
            'student_id' => $student->id,
            'lesson_id' => $lesson1->id,
            'course_id' => $enrolledCourse->id,
            'watched_seconds' => 1800,
            'duration_seconds' => 1800,
            'progress_percent' => 100,
            'is_completed' => true,
            'completed_at' => now(),
        ]);

        // Available paid course from teacherB (plus 1 draft course that MUST be hidden)
        $availableCourse = Course::create([
            'teacher_id' => $teacherB->id,
            'title_ar' => 'التفاضل والتكامل للثانوية العامة',
            'subject_ar' => 'الرياضيات',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 500,
            'status' => CourseStatus::PUBLISHED,
        ]);
        Course::create([
            'teacher_id' => $teacherB->id,
            'title_ar' => 'كورس مسودة مخفي',
            'subject_ar' => 'الرياضيات',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 200,
            'status' => CourseStatus::DRAFT,
        ]);

        // Active & inactive payout accounts for teacherB
        $activeAcc = TeacherPayoutAccount::create([
            'teacher_id' => $teacherB->id,
            'type' => PayoutAccountType::VODAFONE,
            'label_ar' => 'فودافون كاش',
            'label_en' => 'Vodafone Cash',
            'account_identifier' => '01099887766',
            'is_default' => true,
            'is_active' => true,
        ]);
        TeacherPayoutAccount::create([
            'teacher_id' => $teacherB->id,
            'type' => PayoutAccountType::INSTAPAY,
            'label_ar' => 'حساب موقوف',
            'label_en' => 'Disabled InstaPay',
            'account_identifier' => 'disabled@instapay',
            'is_default' => false,
            'is_active' => false,
        ]);

        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        $res = $this->getJson('/api/v1/student/courses')->assertOk();

        // Only 2 published courses (draft excluded), enrolled sorted first
        $res->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $enrolledCourse->uuid)
            ->assertJsonPath('data.0.isEnrolled', true)
            ->assertJsonPath('data.0.lessonsCount', 2)
            ->assertJsonPath('data.0.completedLessons', 1)
            ->assertJsonPath('data.0.progressPercent', 50)
            ->assertJsonPath('data.0.publishedDurationSeconds', 4200)
            ->assertJsonPath('data.0.nextLessonId', $lesson2->uuid)
            ->assertJsonPath('data.1.id', $availableCourse->uuid)
            ->assertJsonPath('data.1.isEnrolled', false)
            ->assertJsonPath('data.1.nextLessonId', null)
            ->assertJsonCount(1, 'data.1.payoutAccounts')
            ->assertJsonPath('data.1.payoutAccounts.0.id', $activeAcc->uuid)
            ->assertJsonPath('data.1.payoutAccounts.0.accountIdentifier', '01099887766');
    }

    public function test_course_enrollment_blocks_draft_and_duplicate_enrolled_and_supports_coupon_checkout(): void
    {
        $teacher = $this->createTeacher();
        $student = $this->createStudent();

        $draftCourse = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'كورس مسودة',
            'subject_ar' => 'الكيمياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 300,
            'status' => CourseStatus::DRAFT,
        ]);

        $paidCourse = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'الكيمياء العضوية الكاملة',
            'subject_ar' => 'الكيمياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 400,
            'status' => CourseStatus::PUBLISHED,
        ]);

        $payoutAcc = TeacherPayoutAccount::create([
            'teacher_id' => $teacher->id,
            'type' => PayoutAccountType::INSTAPAY,
            'label_ar' => 'إنستاباي المعلم',
            'label_en' => 'Teacher InstaPay',
            'account_identifier' => 'dr.hossam@instapay',
            'is_default' => true,
            'is_active' => true,
        ]);

        DiscountCoupon::create([
            'code' => 'CHEM25',
            'discount_percent' => 25,
            'min_order_egp' => 100,
            'is_active' => true,
            'max_uses' => 10,
        ]);

        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        // 1. Draft course rejected with 422
        $this->postJson('/api/v1/student/billing/payments', [
            'course_uuid' => $draftCourse->uuid,
            'payment_method' => 'instapay',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['course_uuid']);

        // 2. Validate coupon returns accurate 25% discount (400 -> 300 EGP)
        $this->postJson('/api/v1/student/billing/coupons/validate', [
            'code' => 'chem25',
            'amount_egp' => 400,
        ])->assertOk()
            ->assertJsonPath('data.discountEgp', 100)
            ->assertJsonPath('data.finalAmountEgp', 300);

        // 3. Submit enrollment payment with coupon & payout account
        $this->postJson('/api/v1/student/billing/payments', [
            'course_uuid' => $paidCourse->uuid,
            'payout_account_uuid' => $payoutAcc->uuid,
            'payment_method' => 'instapay',
            'coupon_code' => 'CHEM25',
            'notes' => 'تم التحويل من رقم 01012345678',
        ])->assertCreated()
            ->assertJsonPath('data.amountEgp', 300)
            ->assertJsonPath('data.status', 'pending');

        // 4. Course catalog now reports isPending = true
        $this->getJson('/api/v1/student/courses')
            ->assertOk()
            ->assertJsonPath('data.0.id', $paidCourse->uuid)
            ->assertJsonPath('data.0.isPending', true);

        // 5. Once enrolled, attempting to pay again for the same course_uuid is blocked with 422
        $group = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'course_id' => $paidCourse->id,
            'name_ar' => 'مجموعة العضوية',
            'subject_ar' => 'الكيمياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_name' => 'سنتر النخبة',
            'hall_name' => 'قاعة 2',
            'price_egp' => 400,
            'join_code' => 'CHM-'.random_int(1000, 9999),
            'status' => 'active',
        ]);
        GroupEnrollment::create([
            'study_group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::ENROLLED,
            'enrolled_at' => now(),
        ]);

        $this->postJson('/api/v1/student/billing/payments', [
            'course_uuid' => $paidCourse->uuid,
            'payment_method' => 'instapay',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['course_uuid']);
    }

    public function test_courses_catalog_scopes_strictly_to_student_grade_by_default_and_searches_across_all_grades(): void
    {
        $teacher = $this->createTeacher('د. كريم مصطفى');
        $student = $this->createStudent('ياسين أحمد');

        StudentProfile::create([
            'student_id' => $student->id,
            'stage' => 'stage-secondary',
            'grade_ar' => 'الصف الأول الثانوي',
            'track_ar' => 'عام',
        ]);

        // Same grade as student (must appear by default)
        $sameGradeCourse = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'الفيزياء الحديثة — أولى ثانوي',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الأول الثانوي',
            'price_egp' => 250,
            'status' => CourseStatus::PUBLISHED,
        ]);

        // Different grade, NOT enrolled (must be HIDDEN by default, FOUND on cross-grade search)
        $otherGradeCourse = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'الفيزياء الكهربية الشاملة',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 450,
            'status' => CourseStatus::PUBLISHED,
        ]);

        // Different grade, ALREADY enrolled (must remain visible by default)
        $enrolledOtherGrade = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'الكيمياء الحرارية المتميزة',
            'subject_ar' => 'الكيمياء',
            'grade_ar' => 'الصف الثاني الثانوي',
            'price_egp' => 300,
            'status' => CourseStatus::PUBLISHED,
        ]);

        $group = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'course_id' => $enrolledOtherGrade->id,
            'name_ar' => 'مجموعة الكيمياء',
            'subject_ar' => 'الكيمياء',
            'grade_ar' => 'الصف الثاني الثانوي',
            'center_name' => 'سنتر الرواد',
            'hall_name' => 'قاعة 3',
            'price_egp' => 300,
            'join_code' => 'CHM-'.random_int(1000, 9999),
            'status' => 'active',
        ]);
        GroupEnrollment::create([
            'study_group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::ENROLLED,
            'enrolled_at' => now(),
        ]);

        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        // 1. Default browse: strictly student's grade + already enrolled (excludes 3rd Secondary)
        $defaultRes = $this->getJson('/api/v1/student/courses')->assertOk();
        $defaultIds = collect($defaultRes->json('data'))->pluck('id')->all();

        $this->assertCount(2, $defaultIds);
        $this->assertContains($sameGradeCourse->uuid, $defaultIds);
        $this->assertContains($enrolledOtherGrade->uuid, $defaultIds);
        $this->assertNotContains($otherGradeCourse->uuid, $defaultIds);

        // 2. Cross-grade search by colloquial grade alias ("تالتة ثانوي") discovers 3rd Secondary course
        $gradeSearchRes = $this->getJson('/api/v1/student/courses?search='.urlencode('تالتة ثانوي'))
            ->assertOk();
        $gradeSearchRes->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $otherGradeCourse->uuid)
            ->assertJsonPath('data.0.isSameGrade', false);

        // 3. Cross-grade search by subject ("الفيزياء") returns BOTH grades with student's grade ranked first
        $subjectSearchRes = $this->getJson('/api/v1/student/courses?search='.urlencode('الفيزياء'))
            ->assertOk();
        $subjectSearchRes->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $sameGradeCourse->uuid)
            ->assertJsonPath('data.0.isSameGrade', true)
            ->assertJsonPath('data.1.id', $otherGradeCourse->uuid)
            ->assertJsonPath('data.1.isSameGrade', false);
    }

    public function test_non_enrolled_student_cannot_access_lesson_or_unsigned_media_stream(): void
    {
        $teacher = $this->createTeacher('د. وليد الأحياء');
        $outsider = $this->createStudent('طالب غير مسجل');

        $course = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'كورس خاص بالمسجلين فقط',
            'subject_ar' => 'الأحياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 300,
            'status' => CourseStatus::PUBLISHED,
        ]);

        $lesson = Lesson::create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title_ar' => 'حصة مدفوعة محمية',
            'duration_seconds' => 1200,
            'status' => LessonStatus::PUBLISHED,
        ]);

        Sanctum::actingAs($outsider, [TokenType::ACCESS->value]);

        // Non-enrolled student is strictly blocked (403) from course detail, lesson detail, and unsigned media stream
        $this->getJson("/api/v1/student/courses/{$course->uuid}")->assertForbidden();
        $this->getJson("/api/v1/student/lessons/{$lesson->uuid}")->assertForbidden();
        $this->getJson("/api/v1/media/student-lessons/{$lesson->uuid}/media/stream")->assertForbidden();
    }

    public function test_enrolled_students_can_upload_and_share_lesson_files_and_images_with_classmates(): void
    {
        Storage::fake('local');

        $teacher = $this->createTeacher('أ. محمد الفيزياء');
        $studentA = $this->createStudent('يوسف طارق');
        $studentB = $this->createStudent('نور حسام');
        $outsider = $this->createStudent('طالب خارجي');

        $course = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'الفيزياء الحديثة',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 0,
            'status' => CourseStatus::PUBLISHED,
        ]);

        $lesson = Lesson::create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title_ar' => 'الدرس الأول: التأثير الكهروضوئي',
            'duration_seconds' => 1200,
            'status' => LessonStatus::PUBLISHED,
        ]);

        $group = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'name_ar' => 'مجموعة الفيزياء',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_name' => 'سنتر النور',
            'hall_name' => 'قاعة 1',
            'join_code' => 'PHY-SH-01',
            'status' => 'active',
        ]);

        foreach ([$studentA, $studentB] as $st) {
            GroupEnrollment::create([
                'study_group_id' => $group->id,
                'teacher_id' => $teacher->id,
                'student_id' => $st->id,
                'status' => EnrollmentStatus::ENROLLED,
                'enrolled_at' => now(),
            ]);
        }

        // 1. Outsider cannot upload to lesson (403)
        Sanctum::actingAs($outsider, [TokenType::ACCESS->value]);
        $this->post("/api/v1/student/lessons/{$lesson->uuid}/attachments", [
            'file' => UploadedFile::fake()->create('notes.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertForbidden();

        // 2. Enrolled Student A uploads a PDF and an image
        Sanctum::actingAs($studentA, [TokenType::ACCESS->value]);
        $pdfRes = $this->post("/api/v1/student/lessons/{$lesson->uuid}/attachments", [
            'file' => UploadedFile::fake()->create('summary.pdf', 250, 'application/pdf'),
            'title' => 'ملخص الفصل الأول',
        ], ['Accept' => 'application/json']);

        $pdfRes->assertCreated()
            ->assertJsonPath('data.category', 'pdf')
            ->assertJsonPath('data.item.titleAr', 'ملخص الفصل الأول')
            ->assertJsonPath('data.item.isStudentUpload', true)
            ->assertJsonPath('data.item.uploadedByName', 'يوسف طارق')
            ->assertJsonPath('data.item.canDelete', true);

        $pdfUuid = $pdfRes->json('data.item.id');

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $imgRes = $this->post("/api/v1/student/lessons/{$lesson->uuid}/attachments", [
            'file' => UploadedFile::fake()->createWithContent('board-notes.png', $tinyPng),
            'title' => 'صورة السبورة كاملة',
            'caption' => 'القوانين المهمة',
        ], ['Accept' => 'application/json']);

        $imgRes->assertCreated()
            ->assertJsonPath('data.category', 'image')
            ->assertJsonPath('data.item.titleAr', 'صورة السبورة كاملة')
            ->assertJsonPath('data.item.isStudentUpload', true);

        // 3. Enrolled Student B sees BOTH shared attachments (with canDelete = false) and can stream them
        Sanctum::actingAs($studentB, [TokenType::ACCESS->value]);
        $lessonViewRes = $this->getJson("/api/v1/student/lessons/{$lesson->uuid}")->assertOk();
        $lessonViewRes->assertJsonCount(1, 'data.attachments')
            ->assertJsonPath('data.attachments.0.id', $pdfUuid)
            ->assertJsonPath('data.attachments.0.uploadedByName', 'يوسف طارق')
            ->assertJsonPath('data.attachments.0.canDelete', false)
            ->assertJsonCount(1, 'data.whiteboardImages')
            ->assertJsonPath('data.whiteboardImages.0.titleAr', 'صورة السبورة كاملة')
            ->assertJsonPath('data.whiteboardImages.0.canDelete', false);

        $signedPdfUrl = $lessonViewRes->json('data.attachments.0.url');
        $this->get($signedPdfUrl)->assertOk();

        // 4. Student B cannot delete Student A's upload (403)
        $this->deleteJson("/api/v1/student/lessons/{$lesson->uuid}/attachments/{$pdfUuid}")
            ->assertForbidden();

        // 5. Student A CAN delete their own upload (200)
        Sanctum::actingAs($studentA, [TokenType::ACCESS->value]);
        $this->deleteJson("/api/v1/student/lessons/{$lesson->uuid}/attachments/{$pdfUuid}")
            ->assertOk();

        $this->assertDatabaseMissing('lesson_attachments', ['uuid' => $pdfUuid]);
    }
}
