<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\DirectPaymentStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\JoinMethod;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\CenterTeacher;
use App\Models\Course;
use App\Models\CourseLeague;
use App\Models\DiscountCoupon;
use App\Models\GroupEnrollment;
use App\Models\LeagueParticipant;
use App\Models\StudentDirectPayment;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\V1\LeagueRulesService;
use App\Services\V1\Student\StudentAccessService;
use App\Services\V1\Teacher\TeacherFinancialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(UserRole $role, array $overrides = []): User
    {
        return User::unguarded(fn () => User::create(array_merge([
            'name' => $role->value.' '.Str::random(5),
            'email' => Str::lower(Str::random(8)).'@example.com',
            'phone' => '010'.random_int(10000000, 99999999),
            'password' => Hash::make('StrongPass@2026!'),
            'role' => $role,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
            'student_code' => $role === UserRole::STUDENT ? 'STD-'.random_int(100000, 999999) : null,
        ], $overrides)));
    }

    public function test_center_cannot_bypass_teacher_approval_via_suspended_state_and_paywall_is_enforced(): void
    {
        $center = $this->makeUser(UserRole::CENTER);
        $teacher = $this->makeUser(UserRole::TEACHER);
        $student = $this->makeUser(UserRole::STUDENT);

        $paidCourse = Course::create([
            'uuid' => (string) Str::uuid(),
            'teacher_id' => $teacher->id,
            'title_ar' => 'كورس مدفوع سري',
            'title_en' => 'Paid Secret Course',
            'subject_ar' => 'فيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 500,
            'status' => CourseStatus::PUBLISHED,
        ]);

        $ct = CenterTeacher::create([
            'uuid' => (string) Str::uuid(),
            'center_id' => $center->id,
            'teacher_user_id' => $teacher->id,
            'name_ar' => $teacher->name,
            'subject_ar' => 'فيزياء',
            'phone' => $teacher->phone,
            'email' => $teacher->email,
            'status' => 'invited',
            'activated_at' => null,
        ]);

        Sanctum::actingAs($center, ['access', 'role:center']);

        // Attempt to bypass invited -> active via invited -> suspended
        $this->putJson("/api/v1/center/teachers/{$ct->uuid}", ['status' => 'suspended'])
            ->assertStatus(422);

        $this->putJson("/api/v1/center/teachers/{$ct->uuid}", ['status' => 'active'])
            ->assertStatus(422);

        // Even if a center creates a center-owned study group for an approved teacher,
        // enrolling a student in that center cohort must NEVER unlock the teacher's standalone paid online courses.
        $centerGroup = StudyGroup::create([
            'uuid' => (string) Str::uuid(),
            'center_id' => $center->id,
            'teacher_id' => $teacher->id,
            'course_id' => null,
            'name_ar' => 'مجموعة سنتر',
            'center_name' => 'سنتر النور',
            'subject_ar' => 'فيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'join_code' => 'CTR-'.random_int(1000, 9999),
            'status' => 'active',
        ]);

        GroupEnrollment::create([
            'uuid' => (string) Str::uuid(),
            'study_group_id' => $centerGroup->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::ENROLLED,
            'join_method' => JoinMethod::JOIN_CODE,
            'enrolled_at' => now(),
        ]);

        $access = app(StudentAccessService::class);
        $access->clearCache($student);
        $this->assertFalse($access->canAccessCourse($student, $paidCourse));
    }

    public function test_teacher_cannot_mutate_or_delete_center_owned_study_groups(): void
    {
        $center = $this->makeUser(UserRole::CENTER);
        $teacher = $this->makeUser(UserRole::TEACHER);

        $centerGroup = StudyGroup::create([
            'uuid' => (string) Str::uuid(),
            'center_id' => $center->id,
            'teacher_id' => $teacher->id,
            'name_ar' => 'مجموعة مملوكة للسنتر',
            'center_name' => 'سنتر النور',
            'subject_ar' => 'كيمياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'join_code' => 'CTR-'.random_int(1000, 9999),
            'status' => 'active',
        ]);

        Sanctum::actingAs($teacher, ['access', 'role:teacher']);

        $this->deleteJson("/api/v1/teacher/groups/{$centerGroup->uuid}")
            ->assertForbidden();

        $this->assertDatabaseHas('study_groups', [
            'id' => $centerGroup->id,
            'deleted_at' => null,
        ]);
    }

    public function test_unilateral_teacher_invite_masks_student_code_and_email(): void
    {
        $teacher = $this->makeUser(UserRole::TEACHER);
        $student = $this->makeUser(UserRole::STUDENT);

        $group = StudyGroup::create([
            'uuid' => (string) Str::uuid(),
            'teacher_id' => $teacher->id,
            'name_ar' => 'مجموعة الفيزياء',
            'center_name' => 'أونلاين',
            'subject_ar' => 'فيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'join_code' => 'PHY-'.random_int(1000, 9999),
            'status' => 'active',
        ]);

        Sanctum::actingAs($teacher, ['access', 'role:teacher']);

        $res = $this->postJson("/api/v1/teacher/groups/{$group->uuid}/invite", [
            'student_id' => $student->id,
        ])->assertCreated();

        $this->assertNull($res->json('data.studentCode'));
        $this->assertSame('', (string) $res->json('data.email'));
    }

    public function test_league_streak_sync_is_monotonic_and_blocks_timezone_oscillation_xp_farming(): void
    {
        $teacher = $this->makeUser(UserRole::TEACHER);
        $student = $this->makeUser(UserRole::STUDENT);

        $course = Course::create([
            'uuid' => (string) Str::uuid(),
            'teacher_id' => $teacher->id,
            'title_ar' => 'فيزياء 3ث',
            'subject_ar' => 'فيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 0,
            'status' => CourseStatus::PUBLISHED,
        ]);

        $league = CourseLeague::create([
            'uuid' => (string) Str::uuid(),
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'title_ar' => 'دوري الفيزياء',
            'is_active' => true,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->addDays(10),
        ]);

        $participant = LeagueParticipant::create([
            'course_league_id' => $league->id,
            'student_id' => $student->id,
            'xp_points' => 10,
            'streak_days' => 2,
            'rank' => 1,
        ]);

        $rules = app(LeagueRulesService::class);

        // Increase 2 -> 3 awards +3 XP once (total 13)
        $rules->syncStudentStreakToActiveLeagues($student->id, 3);
        $this->assertSame(13, (int) $participant->fresh()->xp_points);

        // Oscillate down 3 -> 2 -> 3 must NOT award additional XP
        $rules->syncStudentStreakToActiveLeagues($student->id, 2);
        $rules->syncStudentStreakToActiveLeagues($student->id, 3);
        $this->assertSame(13, (int) $participant->fresh()->xp_points);
    }

    public function test_direct_payment_cannot_be_rejected_after_confirmation(): void
    {
        $teacher = $this->makeUser(UserRole::TEACHER);
        $student = $this->makeUser(UserRole::STUDENT);

        $payment = StudentDirectPayment::create([
            'uuid' => (string) Str::uuid(),
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
            'student_name_ar' => $student->name,
            'course_name_ar' => 'فيزياء 3ث',
            'amount_egp' => 300,
            'reference_num' => 'REF-'.Str::random(8),
            'status' => DirectPaymentStatus::CONFIRMED,
            'paid_at' => now(),
            'confirmed_at' => now(),
        ]);

        $this->expectException(ValidationException::class);
        app(TeacherFinancialService::class)
            ->rejectDirectPayment($teacher, $payment->uuid, 'trying to erase commission');
    }

    public function test_teacher_hardcoded_coupon_is_rejected_without_db_row(): void
    {
        $teacher = $this->makeUser(UserRole::TEACHER);
        Sanctum::actingAs($teacher, ['access', 'role:teacher']);

        $this->postJson('/api/v1/teacher/billing/validate-coupon', [
            'code' => 'TEACHER2026',
            'order_amount' => 400,
        ])->assertStatus(422);

        // Once created in DB, it works legitimately
        DiscountCoupon::create([
            'uuid' => (string) Str::uuid(),
            'code' => 'VALIDDB25',
            'discount_percent' => 25,
            'is_active' => true,
            'max_uses' => 5,
            'used_count' => 0,
        ]);

        $this->postJson('/api/v1/teacher/billing/validate-coupon', [
            'code' => 'VALIDDB25',
            'order_amount' => 400,
        ])->assertOk()->assertJsonPath('data.discountAmount', 100);
    }

    public function test_auth_profile_blocks_foreign_local_avatar_path_write(): void
    {
        $user = $this->makeUser(UserRole::STUDENT);
        Sanctum::actingAs($user, ['access', 'role:student']);

        $this->putJson('/api/v1/auth/profile', [
            'avatar' => '/storage/avatars/teachers/'.Str::uuid().'.jpg',
        ])->assertStatus(422);
    }
}
