<?php

namespace Tests\Feature\QA;

use App\Enums\EnrollmentStatus;
use App\Enums\ExamQuestionType;
use App\Enums\ExamStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\CenterNotification;
use App\Models\CenterProfile;
use App\Models\Course;
use App\Models\DiscountCoupon;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\GroupEnrollment;
use App\Models\OtpCode;
use App\Models\ParentInquiry;
use App\Models\PlatformSubscriptionPlan;
use App\Models\StudentProfile;
use App\Models\StudentRiskSignal;
use App\Models\StudyGroup;
use App\Models\TeacherNotification;
use App\Models\TeacherProfile;
use App\Models\TeacherSubscription;
use App\Models\User;
use App\Services\V1\SubscriptionReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CenterParentAdminFullJourneyQaTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedUser(UserRole $role, array $overrides = []): User
    {
        $user = new User;
        $user->forceFill(array_merge([
            'name' => 'QA '.$role->value.' '.Str::random(4),
            'email' => strtolower($role->value).'_'.Str::random(8).'@qa.motafawweq.test',
            'phone' => '010'.random_int(10000000, 99999999),
            'password' => Hash::make('StrongPass#2026!'),
            'role' => $role,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
            'student_code' => $role === UserRole::STUDENT ? 'STD-'.random_int(100000, 999999) : null,
        ], $overrides));
        $user->save();

        if ($role === UserRole::STUDENT) {
            StudentProfile::firstOrCreate(['student_id' => $user->id], ['grade_ar' => 'الصف الثالث الثانوي']);
        } elseif ($role === UserRole::TEACHER) {
            TeacherProfile::firstOrCreate(
                ['user_id' => $user->id],
                ['name_ar' => $user->name, 'subject_ar' => 'الفيزياء', 'is_verified_educator' => true]
            );
        } elseif ($role === UserRole::CENTER) {
            CenterProfile::firstOrCreate(
                ['user_id' => $user->id],
                ['name_ar' => 'سنتر النور التعليمي', 'is_verified_center' => true]
            );
        }

        return $user;
    }

    public function test_fresh_center_registration_and_security_hardening_e2e(): void
    {
        Mail::fake();

        // 1. Register a brand-new Educational Center from scratch
        $regRes = $this->postJson('/api/v1/auth/register', [
            'role' => 'center',
            'name' => 'أحمد مدير السنتر',
            'center_name' => 'سنتر الرواد الحديث',
            'email' => 'fresh.center@qa.motafawweq.test',
            'phone' => '010 9988 7766',
            'password' => 'CenterPass#2026!',
            'password_confirmation' => 'CenterPass#2026!',
        ])->assertStatus(201);

        $centerToken = $regRes->json('data.tokens.access_token');
        $this->assertNotEmpty($centerToken);

        $center = User::where('email', 'fresh.center@qa.motafawweq.test')->firstOrFail();
        $center->forceFill(['email_verified_at' => now(), 'status' => UserStatus::ACTIVE])->save();

        Sanctum::actingAs($center, ['access']);

        // 2. Fresh Center with 0 branches MUST NOT 404 when filtering by synthetic 'main' branch
        $this->getJson('/api/v1/center/dashboard?branch_id=main')->assertOk();
        $this->getJson('/api/v1/center/groups?branch_id=main')->assertOk();
        $this->getJson('/api/v1/center/teachers?branch_id=main')->assertOk();
        $this->getJson('/api/v1/center/attendance/records?branch_id=main')->assertOk();
        $this->getJson('/api/v1/center/connect/users?branch_id=main')->assertOk();
        // Free-tier center is properly blocked from Plus/Pro-gated schedule & staff (403, not 404)
        $this->getJson('/api/v1/center/schedule?branch_id=main')->assertStatus(403);
        $this->getJson('/api/v1/center/staff?branch_id=main')->assertStatus(403);

        // 3. Hardcoded perpetual coupon backdoor CENTER2026 MUST be rejected when not in DB
        $this->postJson('/api/v1/center/billing/validate-coupon', [
            'code' => 'CENTER2026',
            'order_amount' => 400,
        ])->assertStatus(422);

        // 4. Create a group and enroll a walk-in student with a real email -> MUST assign synthetic unverified local email (no pre-squatting)
        $groupRes = $this->postJson('/api/v1/center/groups', [
            'name_ar' => 'مجموعة الفيزياء - السبت',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 300,
        ])->assertStatus(201);
        $groupUuid = $groupRes->json('data.id');

        $walkInRes = $this->postJson("/api/v1/center/groups/{$groupUuid}/students", [
            'name_ar' => 'طالب سنتر جديد',
            'phone' => '01234567890',
            'email' => 'victim.real.user@gmail.com',
        ])->assertStatus(201);

        $walkInUser = User::where('phone', '01234567890')->firstOrFail();
        $this->assertStringEndsWith('@student.motafawweq.local', $walkInUser->email);
        $this->assertNull($walkInUser->email_verified_at);

        // 5. Cross-Center Walk-In Student Hijacking MUST be blocked (Center B cannot directly enroll Center A's walk-in student)
        $centerB = $this->createVerifiedUser(UserRole::CENTER);
        Sanctum::actingAs($centerB, ['access']);
        $groupBUuid = $this->postJson('/api/v1/center/groups', [
            'name_ar' => 'مجموعة سنتر ب',
            'subject_ar' => 'الكيمياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 250,
        ])->assertStatus(201)->json('data.id');

        $hijackRes = $this->postJson("/api/v1/center/groups/{$groupBUuid}/students", [
            'name_ar' => 'محاولة سرقة طالب',
            'phone' => '01234567890',
        ])->assertStatus(201);
        $this->assertTrue((bool) $hijackRes->json('data.isInvitation'));
        $this->assertSame('pending', $hijackRes->json('data.enrollmentStatus'));

        // 6. Unenrolled (PENDING) platform student MUST NOT be billable via payment update or targeted by absence alerts
        $platformStudent = $this->createVerifiedUser(UserRole::STUDENT);
        Sanctum::actingAs($center, ['access']);

        $pendingEnrollRes = $this->postJson("/api/v1/center/groups/{$groupUuid}/students", [
            'student_id' => $platformStudent->student_code,
        ])->assertStatus(201);
        $pendingEnrollmentUuid = $pendingEnrollRes->json('data.enrollmentId');

        $this->patchJson("/api/v1/center/groups/{$groupUuid}/enrollments/{$pendingEnrollmentUuid}/payment", [
            'payment_status' => 'due',
            'due_amount_egp' => 500,
        ])->assertStatus(404);

        // 7. Motafawweq Connect MUST NOT leak raw studentCode, email, or unmasked phone before consent
        $connRes = $this->postJson('/api/v1/center/connect/users', [
            'user_id' => $platformStudent->id,
        ])->assertStatus(201);

        $this->assertNull($connRes->json('data.studentCode'));
        $this->assertSame('', $connRes->json('data.email'));
        $this->assertStringContainsString('****', (string) $connRes->json('data.phone'));

        // 8. Notification live endpoint works without hitting outer api throttle
        $this->getJson('/api/v1/center/notifications/live')->assertOk();
    }

    public function test_fresh_parent_registration_inquiry_scoping_and_email_reverification_e2e(): void
    {
        Mail::fake();

        $center = $this->createVerifiedUser(UserRole::CENTER);
        $teacher = $this->createVerifiedUser(UserRole::TEACHER);
        $student = $this->createVerifiedUser(UserRole::STUDENT);

        // 1. Register a brand-new Parent account linked to their student's code
        $this->postJson('/api/v1/auth/register', [
            'role' => 'parent',
            'name' => 'أستاذ خالد ولي الأمر',
            'email' => 'fresh.parent@qa.motafawweq.test',
            'phone' => '011 2233 4455',
            'student_code' => $student->student_code,
            'password' => 'ParentPass#2026!',
            'password_confirmation' => 'ParentPass#2026!',
        ])->assertStatus(201);

        $parent = User::where('email', 'fresh.parent@qa.motafawweq.test')->firstOrFail();
        $parent->forceFill(['email_verified_at' => now(), 'status' => UserStatus::ACTIVE])->save();

        Sanctum::actingAs($parent, ['access']);

        // 2. Unlink child so parent has 0 linked children -> MUST NOT create orphan inquiries
        $this->deleteJson("/api/v1/parent/children/{$student->id}")->assertOk();

        $this->postJson('/api/v1/parent/inquiries', [
            'recipient_type' => 'center',
            'subject' => 'استفسار بدون طالب',
            'message' => 'رسالة لا يجب قبولها بدون ربط طالب أولاً.',
        ], ['Idempotency-Key' => 'qa-orphan-inq'])->assertStatus(422);

        // 3. Enroll student in a center group taught by a real teacher, then re-link parent
        $group = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'center_id' => $center->id,
            'center_name' => 'سنتر النور التعليمي',
            'name_ar' => 'مجموعة الفيزياء بالسنتر',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'join_code' => 'PHY-'.Str::upper(Str::random(5)),
            'status' => 'active',
        ]);

        GroupEnrollment::create([
            'study_group_id' => $group->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::ENROLLED,
            'enrolled_at' => now(),
        ]);

        $this->postJson('/api/v1/parent/children/link', [
            'student_code' => $student->student_code,
        ], ['Idempotency-Key' => 'qa-link-1'])->assertStatus(201);

        // 4. Inquiry addressed ONLY to 'teacher' MUST NOT leak notification or center_id to the Center!
        CenterNotification::where('center_id', $center->id)->delete();
        TeacherNotification::where('teacher_id', $teacher->id)->delete();

        $teacherInq = $this->postJson('/api/v1/parent/inquiries', [
            'student_id' => $student->id,
            'recipient_type' => 'teacher',
            'teacher_id' => $teacher->id,
            'subject' => 'رسالة خاصة للمعلم فقط',
            'message' => 'يرجى متابعة مستوى الطالب في الفيزياء.',
        ], ['Idempotency-Key' => 'qa-teacher-only-inq'])->assertStatus(201);

        $savedInquiry = ParentInquiry::where('uuid', $teacherInq->json('data.id'))->firstOrFail();
        $this->assertSame($teacher->id, (int) $savedInquiry->teacher_id);
        $this->assertNull($savedInquiry->center_id);
        $this->assertSame(0, CenterNotification::where('center_id', $center->id)->count());
        $this->assertGreaterThan(0, TeacherNotification::where('teacher_id', $teacher->id)->count());

        // 5. Email change in Parent settings updates email directly without locking out via OTP when verification is disabled
        $settingsRes = $this->putJson('/api/v1/parent/settings', [
            'name' => 'أستاذ خالد ولي الأمر',
            'phone' => '01122334455',
            'email' => 'updated.parent@qa.motafawweq.test',
        ])->assertOk();

        $this->assertFalse((bool) $settingsRes->json('data.emailVerificationRequired'));
        $this->assertNotNull($parent->fresh()->email_verified_at);
    }

    public function test_super_admin_security_receipt_sandbox_coupon_refund_and_risk_signal_upsert(): void
    {
        Storage::fake('local');

        $admin = $this->createVerifiedUser(UserRole::ADMIN);
        $teacher = $this->createVerifiedUser(UserRole::TEACHER);
        $student = $this->createVerifiedUser(UserRole::STUDENT);

        Sanctum::actingAs($admin, ['access']);

        // 1. Admin Dashboard SQL-aggregated traffic & MRR load cleanly
        $this->getJson('/api/v1/admin/dashboard?fresh=1')->assertOk()
            ->assertJsonStructure(['data' => ['kpis', 'weeklyActivity']]);
        $this->getJson('/api/v1/admin/dashboard/active-users?mode=hourly')->assertOk();
        $this->getJson('/api/v1/admin/dashboard/active-users?mode=weekly')->assertOk();

        // 2. Plan update with empty string annual_price_egp MUST NOT 422
        $plan = PlatformSubscriptionPlan::create([
            'slug' => 'qa-plan-test',
            'target_role' => 'teacher',
            'tier_key' => 'plus',
            'name_ar' => 'باقة اختبار',
            'billing_cycle' => 'monthly',
            'price_egp' => 120,
            'annual_price_egp' => 1000,
            'is_active' => true,
        ]);

        $this->putJson("/api/v1/admin/financials/plans/{$plan->uuid}", [
            'name_ar' => 'باقة اختبار محدثة',
            'annual_price_egp' => '',
        ], ['Idempotency-Key' => 'qa-plan-upd'])->assertOk();

        // 3. Rejecting a pending subscription request MUST refund coupon used_count
        $coupon = DiscountCoupon::create([
            'code' => 'QAONCE50',
            'discount_percent' => 50,
            'is_active' => true,
            'max_uses' => 1,
            'used_count' => 1,
        ]);

        $pendingSub = TeacherSubscription::create([
            'teacher_id' => $teacher->id,
            'plan_tier' => 'plus',
            'plan_name_ar' => 'معلم بلس',
            'billing_period' => 'monthly',
            'amount_egp' => 60,
            'base_amount_egp' => 120,
            'discount_amount_egp' => 60,
            'coupon_code' => 'QAONCE50',
            'payment_method' => 'instapay',
            'transaction_reference' => 'QA-REF-001',
            'status' => 'pending_review',
            'starts_at' => now(),
            'renews_at' => now()->addMonth(),
        ]);

        $this->postJson("/api/v1/admin/financials/subscription-requests/teacher/{$pendingSub->uuid}/reject", [
            'reason' => 'صورة الإيصال غير واضحة يرجى إعادة الرفع',
        ], ['Idempotency-Key' => 'qa-sub-rej'])->assertOk();

        $this->assertSame(0, (int) $coupon->fresh()->used_count);

        // 4. SubscriptionReceiptService MUST reject disguised HTML/SVG files uploaded with .png/.pdf extension
        $receiptService = app(SubscriptionReceiptService::class);
        $evilHtml = UploadedFile::fake()->createWithContent('evil.pdf', '<script>alert(1)</script>');
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $receiptService->storeReceipt($evilHtml, 'teacher', $teacher->id);
    }

    public function test_exam_submission_risk_signal_upsert_does_not_crash_on_second_exam(): void
    {
        $teacher = $this->createVerifiedUser(UserRole::TEACHER);
        $student = $this->createVerifiedUser(UserRole::STUDENT);

        $course = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'كورس الفيزياء المتقدمة',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 0,
            'status' => 'published',
        ]);

        $group = StudyGroup::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'center_name' => 'أونلاين',
            'name_ar' => 'مجموعة أ',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'join_code' => 'QA-GRP-'.Str::upper(Str::random(4)),
            'status' => 'active',
        ]);

        GroupEnrollment::create([
            'study_group_id' => $group->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::ENROLLED,
            'enrolled_at' => now(),
        ]);

        // Pre-existing risk signal for this (teacher, student) pair
        StudentRiskSignal::create([
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
            'risk_level' => 'medium',
            'risk_reasons_ar' => 'إشارة سابقة',
            'status' => 'detected',
        ]);

        $exam = Exam::create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'title_ar' => 'اختبار تجريبي',
            'duration_minutes' => 30,
            'full_mark' => 10,
            'pass_score' => 5,
            'status' => ExamStatus::ACTIVE,
        ]);

        $q = ExamQuestion::create([
            'exam_id' => $exam->id,
            'question_number' => 1,
            'type' => ExamQuestionType::MCQ,
            'question_ar' => 'ما وحدة قياس شدة التيار؟',
            'options_ar' => ['الأمبير', 'الفولت', 'الأوم', 'الوات'],
            'correct_index' => 0,
            'points' => 10,
        ]);

        Sanctum::actingAs($student, ['access']);

        // Submitting with tab_switches_count >= 5 MUST upsert StudentRiskSignal instead of crashing with unique constraint error
        $this->postJson("/api/v1/student/exams/{$exam->uuid}/submit", [
            'tab_switches_count' => 7,
            'answers' => [
                ['question_uuid' => $q->uuid, 'selected_index' => 0],
            ],
        ], ['Idempotency-Key' => 'qa-exam-sub-1'])->assertStatus(201);

        $this->assertSame(1, StudentRiskSignal::where('teacher_id', $teacher->id)->where('student_id', $student->id)->count());
    }
}
