<?php

namespace Tests\Feature\QA;

use App\Enums\VerificationCodeType;
use App\Models\StudentProfile;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Notifications\Auth\VerifyEmailOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentAndTeacherFullJourneyQaTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_new_teacher_and_student_registration_and_full_portal_journey(): void
    {
        Notification::fake();
        Storage::fake('public');
        Storage::fake('local');

        // 0. Security: self-registering as admin is strictly rejected
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Fake Admin',
            'email' => 'fake.admin@motafawweq.test',
            'password' => 'QaTest@123456',
            'password_confirmation' => 'QaTest@123456',
            'role' => 'admin',
        ])->assertStatus(422);

        // =========================================================================
        // 1. TEACHER REGISTRATION (with spaced phone + subject + center name)
        // =========================================================================
        $teacherReg = $this->postJson('/api/v1/auth/register', [
            'name' => 'أحمد اختبار معلم',
            'email' => 'qa.teacher@motafawweq.test',
            'phone' => '010 9988 7761',
            'password' => 'QaTest@123456',
            'password_confirmation' => 'QaTest@123456',
            'role' => 'teacher',
            'subject' => 'Physics',
            'center_name' => 'سنتر الرواد',
        ])->assertCreated();

        $teacherToken = $teacherReg->json('data.tokens.access_token');
        $teacherId = $teacherReg->json('data.user.id');
        $teacher = User::findOrFail($teacherId);

        $this->assertSame('01099887761', $teacher->phone);
        $teacherProfile = TeacherProfile::where('user_id', $teacher->id)->first();
        $this->assertNotNull($teacherProfile);
        $this->assertSame('الفيزياء', $teacherProfile->subject_ar);
        $this->assertSame('Physics', $teacherProfile->subject_en);

        // Unverified teacher is strictly blocked from teacher portal endpoints
        $this->withToken($teacherToken)
            ->getJson('/api/v1/teacher/dashboard')
            ->assertForbidden();

        // Extract real OTP from notification and verify teacher email
        $teacherOtp = null;
        Notification::assertSentTo($teacher, VerifyEmailOtpNotification::class, function (VerifyEmailOtpNotification $n) use (&$teacherOtp) {
            $teacherOtp = $n->code;
            return true;
        });
        $this->assertNotNull($teacherOtp);

        $this->withToken($teacherToken)
            ->postJson('/api/v1/auth/email/verify', ['code' => $teacherOtp])
            ->assertOk()
            ->assertJsonPath('data.email_verified', true);

        // Verified teacher can load all core pages cleanly on Free tier
        $this->withToken($teacherToken)->getJson('/api/v1/teacher/dashboard')->assertOk();
        $this->withToken($teacherToken)->getJson('/api/v1/teacher/settings')->assertOk()
            ->assertJsonPath('data.subjectAr', 'الفيزياء');
        $this->withToken($teacherToken)->getJson('/api/v1/teacher/courses')->assertOk();
        $this->withToken($teacherToken)->getJson('/api/v1/teacher/groups')->assertOk();
        $this->withToken($teacherToken)->getJson('/api/v1/teacher/lessons')->assertOk();
        $this->withToken($teacherToken)->getJson('/api/v1/teacher/notifications')->assertOk();
        $this->withToken($teacherToken)->getJson('/api/v1/teacher/notifications/unread-count')->assertOk();
        $this->withToken($teacherToken)->getJson('/api/v1/teacher/billing')->assertOk();

        // Security: teacher cannot access student or admin portals
        $this->withToken($teacherToken)->getJson('/api/v1/student/dashboard')->assertForbidden();
        $this->withToken($teacherToken)->getJson('/api/v1/admin/dashboard')->assertForbidden();

        // Security: teacher cannot store javascript: URL as avatar
        $this->withToken($teacherToken)
            ->putJson('/api/v1/teacher/settings', ['avatar' => 'javascript:alert(1)'])
            ->assertStatus(422);

        // Teacher creates a Course
        $courseRes = $this->withToken($teacherToken)->postJson('/api/v1/teacher/courses', [
            'title_ar' => 'فيزياء الصف الثاني الثانوي',
            'title_en' => '2nd Secondary Physics',
            'stage' => 'secondary',
            'grade_ar' => 'الصف الثاني الثانوي',
            'subject_ar' => 'الفيزياء',
            'price' => 0,
            'status' => 'published',
        ])->assertCreated();
        $courseUuid = $courseRes->json('data.id');
        $this->assertNotEmpty($courseUuid);

        // Teacher creates a Study Group linked to that Course
        $groupRes = $this->withToken($teacherToken)->postJson('/api/v1/teacher/groups', [
            'name_ar' => 'مجموعة الفيزياء المسائية',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثاني الثانوي',
            'center_name' => 'سنتر الرواد',
            'max_students' => 30,
            'course_id' => $courseUuid,
            'schedule_slots' => [
                ['day' => 'saturday', 'start_time' => '16:00', 'end_time' => '18:00', 'hall' => 'قاعة أ'],
            ],
        ])->assertCreated();
        $groupUuid = $groupRes->json('data.id');
        $joinCode = $groupRes->json('data.joinCode');
        $this->assertNotEmpty($groupUuid);
        $this->assertNotEmpty($joinCode);

        // Teacher creates a Published Lesson inside that Course
        $lessonRes = $this->withToken($teacherToken)->postJson('/api/v1/teacher/lessons', [
            'course_id' => $courseUuid,
            'title_ar' => 'الدرس الأول: الحركة الموجية',
            'status' => 'published',
        ])->assertCreated();
        $lessonUuid = $lessonRes->json('data.id');
        $this->assertNotEmpty($lessonUuid);

        // =========================================================================
        // 2. STUDENT REGISTRATION (with spaced phones + grade + track + governorate)
        // =========================================================================
        $this->app['auth']->forgetGuards();

        $studentReg = $this->postJson('/api/v1/auth/register', [
            'name' => 'يوسف اختبار طالب',
            'email' => 'qa.student@motafawweq.test',
            'phone' => '011 8877 6655',
            'password' => 'QaTest@123456',
            'password_confirmation' => 'QaTest@123456',
            'role' => 'student',
            'grade' => '2nd Secondary',
            'track' => 'علمي',
            'governorate' => 'الإسكندرية',
            'parent_phone' => '012 3344 5566',
        ])->assertCreated();

        $studentToken = $studentReg->json('data.tokens.access_token');
        $studentId = $studentReg->json('data.user.id');
        $student = User::findOrFail($studentId);

        $this->assertSame('01188776655', $student->phone);
        $studentProfile = StudentProfile::where('student_id', $student->id)->first();
        $this->assertNotNull($studentProfile);
        $this->assertSame('الصف الثاني الثانوي', $studentProfile->grade_ar);
        $this->assertSame('stage-secondary', $studentProfile->stage);
        $this->assertSame('علمي', $studentProfile->track_ar);
        $this->assertSame('الإسكندرية', $studentProfile->governorate);
        $this->assertSame('01233445566', $studentProfile->parent_phone);

        // Unverified student is strictly blocked
        $this->withToken($studentToken)
            ->getJson('/api/v1/student/dashboard')
            ->assertForbidden();

        // Extract OTP and verify student email
        $studentOtp = null;
        Notification::assertSentTo($student, VerifyEmailOtpNotification::class, function (VerifyEmailOtpNotification $n) use (&$studentOtp) {
            $studentOtp = $n->code;
            return true;
        });
        $this->assertNotNull($studentOtp);

        $this->app['auth']->forgetGuards();
        $verifyStudentRes = $this->withToken($studentToken)
            ->postJson('/api/v1/auth/email/verify', ['code' => $studentOtp]);
        $verifyStudentRes->assertOk()
            ->assertJsonPath('data.email_verified', true);

        // Verified student can load all core pages cleanly on Free tier
        $this->withToken($studentToken)->getJson('/api/v1/student/dashboard')->assertOk();
        $this->withToken($studentToken)->getJson('/api/v1/student/profile')->assertOk()
            ->assertJsonPath('data.gradeAr', 'الصف الثاني الثانوي')
            ->assertJsonPath('data.trackAr', 'علمي')
            ->assertJsonPath('data.governorate', 'الإسكندرية');
        $this->withToken($studentToken)->getJson('/api/v1/student/groups')->assertOk();
        $this->withToken($studentToken)->getJson('/api/v1/student/schedule')->assertOk();
        $this->withToken($studentToken)->getJson('/api/v1/student/attendance')->assertOk();
        $this->withToken($studentToken)->getJson('/api/v1/student/courses')->assertOk();
        $this->withToken($studentToken)->getJson('/api/v1/student/exams')->assertOk();
        $this->withToken($studentToken)->getJson('/api/v1/student/homeworks')->assertOk();
        $this->withToken($studentToken)->getJson('/api/v1/student/ministry/curricula')->assertOk();
        $this->withToken($studentToken)->getJson('/api/v1/student/billing')->assertOk();
        $this->withToken($studentToken)->getJson('/api/v1/student/notifications')->assertOk();

        // Security: student cannot access teacher or admin portals
        $this->withToken($studentToken)->getJson('/api/v1/teacher/dashboard')->assertForbidden();
        $this->withToken($studentToken)->getJson('/api/v1/admin/dashboard')->assertForbidden();

        // Security: student cannot store javascript: URL as avatar
        $this->withToken($studentToken)
            ->putJson('/api/v1/student/profile', ['avatar' => 'javascript:alert(1)'])
            ->assertStatus(422);

        // Security: unenrolled student CANNOT view the teacher's private lesson
        $this->withToken($studentToken)
            ->getJson("/api/v1/student/lessons/{$lessonUuid}")
            ->assertForbidden();

        // Student joins teacher's group by join code
        $joinRes = $this->withToken($studentToken)
            ->postJson('/api/v1/student/groups/join', ['code' => $joinCode])
            ->assertCreated();
        $enrollmentUuid = $joinRes->json('data.id');
        $this->assertNotEmpty($enrollmentUuid);

        // Teacher accepts student enrollment
        $this->app['auth']->forgetGuards();
        $this->withToken($teacherToken)
            ->postJson("/api/v1/teacher/groups/{$groupUuid}/enrollments/{$enrollmentUuid}/accept")
            ->assertOk();

        // Student sees group WITHOUT attendance PIN (studentPasscode) leak
        $this->app['auth']->forgetGuards();
        $groupsPayload = $this->withToken($studentToken)
            ->getJson('/api/v1/student/groups')
            ->assertOk()
            ->json('data');
        $this->assertCount(1, $groupsPayload);
        $this->assertArrayNotHasKey('studentPasscode', $groupsPayload[0]);

        // Student can now access the linked course & lesson, toggle complete, and share an image
        $this->withToken($studentToken)
            ->getJson("/api/v1/student/lessons/{$lessonUuid}")
            ->assertOk()
            ->assertJsonPath('data.id', $lessonUuid);

        $this->withToken($studentToken)
            ->postJson("/api/v1/student/lessons/{$lessonUuid}/toggle-complete", ['is_completed' => true])
            ->assertOk()
            ->assertJsonPath('data.isCompleted', true);

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2dIAAAAASUVORK5CYII=');
        $imgFile = UploadedFile::fake()->createWithContent('summary.png', $pngBinary);
        $uploadRes = $this->withToken($studentToken)
            ->post("/api/v1/student/lessons/{$lessonUuid}/attachments", [
                'file' => $imgFile,
                'title' => 'ملخص السبورة',
            ])
            ->assertCreated();
        $this->assertNotEmpty($uploadRes->json('data'));

        // Security: teacher changing email invalidates email_verified_at
        $this->app['auth']->forgetGuards();
        $this->withToken($teacherToken)
            ->putJson('/api/v1/teacher/settings', ['email' => 'qa.teacher.new@motafawweq.test'])
            ->assertOk();
        $this->assertNull($teacher->fresh()->email_verified_at);
    }

    public function test_security_boundaries_prevent_paywall_bypass_ssrf_and_idor(): void
    {
        Notification::fake();
        Storage::fake('public');

        $teacher = User::factory()->create([
            'role' => \App\Enums\UserRole::TEACHER,
            'status' => \App\Enums\UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);
        \App\Models\TeacherProfile::forceCreate([
            'user_id' => $teacher->id,
            'name_ar' => $teacher->name,
            'plan_tier' => \App\Enums\TeacherPlanTier::PRO,
        ]);

        $student = User::factory()->create([
            'role' => \App\Enums\UserRole::STUDENT,
            'status' => \App\Enums\UserStatus::ACTIVE,
            'email_verified_at' => now(),
            'student_code' => 'SEC-ST-01',
        ]);

        $courseFree = \App\Models\Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'كورس مجاني',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price' => 0,
            'status' => \App\Enums\CourseStatus::PUBLISHED,
        ]);

        $coursePaid = \App\Models\Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'كورس مدفوع خاص',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price' => 500,
            'status' => \App\Enums\CourseStatus::PUBLISHED,
        ]);

        $paidLesson = \App\Models\Lesson::create([
            'teacher_id' => $teacher->id,
            'course_id' => $coursePaid->id,
            'title_ar' => 'حصة مدفوعة سرية',
            'status' => \App\Enums\LessonStatus::PUBLISHED,
        ]);

        // Student has a confirmed payment ONLY for the free course
        \App\Models\StudentDirectPayment::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'course_id' => $courseFree->id,
            'student_name_ar' => $student->name,
            'course_name_ar' => $courseFree->title_ar,
            'amount_egp' => 0,
            'payment_method' => \App\Enums\PaymentMethod::VODAFONE,
            'status' => \App\Enums\DirectPaymentStatus::CONFIRMED,
            'paid_at' => now(),
            'confirmed_at' => now(),
        ]);

        // H-1: Student MUST NOT bypass paywall on Teacher's other paid course/lesson
        \Laravel\Sanctum\Sanctum::actingAs($student, ['access']);
        $this->getJson("/api/v1/student/courses/{$coursePaid->uuid}")->assertForbidden();
        $this->getJson("/api/v1/student/lessons/{$paidLesson->uuid}")->assertForbidden();

        // M-1: Student CANNOT write another user's local /storage/avatars/ path
        $this->putJson('/api/v1/student/profile', [
            'avatar' => '/storage/avatars/students/victim-uuid.jpg',
        ])->assertStatus(422);

        // C-1: Unenrolled student CANNOT fetch signed download URL for paid lesson attachment
        $storedFile = \App\Models\StoredFile::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $teacher->id,
            'entity_type' => 'lesson_attachment',
            'entity_id' => $paidLesson->uuid,
            'original_filename' => 'paid-notes.pdf',
            'storage_disk' => 'supabase',
            'storage_path' => 'lessons/attachments/paid-notes.pdf',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => 1024,
            'storage_provider' => 'supabase',
            'upload_status' => 'completed',
        ]);
        $this->getJson("/api/v1/storage/download-url/{$storedFile->uuid}")->assertStatus(422);

        // H-5: Teacher CANNOT inject arbitrary/SSRF embed_url
        \Laravel\Sanctum\Sanctum::actingAs($teacher, ['access']);
        $this->postJson('/api/v1/teacher/lessons', [
            'course_id' => $coursePaid->uuid,
            'title_ar' => 'حصة اختبار رابط',
            'embed_url' => 'https://untrusted.example/watch?v=dQw4w9WgXcQ',
        ])->assertStatus(422);

        // H-3: Teacher CANNOT issue certificate to a student not enrolled with them
        $strangerStudent = User::factory()->create([
            'role' => \App\Enums\UserRole::STUDENT,
            'status' => \App\Enums\UserStatus::ACTIVE,
            'email_verified_at' => now(),
            'student_code' => 'STRANGER-99',
        ]);
        $this->postJson('/api/v1/teacher/certificates', [
            'student_id' => $strangerStudent->id,
            'student_name_ar' => 'طالب غريب',
            'course_id' => $courseFree->uuid,
            'grade_percent' => 95,
        ])->assertStatus(422);
    }
}
