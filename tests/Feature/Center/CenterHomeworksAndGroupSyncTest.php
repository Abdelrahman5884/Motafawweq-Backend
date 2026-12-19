<?php

namespace Tests\Feature\Center;

use App\Enums\CenterPlanTier;
use App\Enums\CenterStaffRole;
use App\Enums\EnrollmentStatus;
use App\Enums\TeacherPlanTier;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\CenterProfile;
use App\Models\CenterSubscription;
use App\Models\GroupEnrollment;
use App\Models\Homework;
use App\Models\StudyGroup;
use App\Models\TeacherProfile;
use App\Models\TeacherSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CenterHomeworksAndGroupSyncTest extends TestCase
{
    use RefreshDatabase;

    private function createCenter(string $nameAr = 'سنتر النخبة', CenterPlanTier $tier = CenterPlanTier::PRO): User
    {
        $center = User::factory()->center()->create([
            'name' => $nameAr,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);

        $profile = CenterProfile::create([
            'user_id' => $center->id,
            'name_ar' => $nameAr,
            'late_margin_minutes' => 15,
        ]);
        $profile->forceFill(['plan_tier' => $tier])->save();

        CenterSubscription::create([
            'center_id' => $center->id,
            'plan_tier' => $tier,
            'plan_name_ar' => $tier->labelAr(),
            'billing_period' => 'monthly',
            'amount_egp' => 400,
            'starts_at' => now(),
            'renews_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        return $center;
    }

    private function createPlusTeacher(string $name = 'أحمد محمود'): User
    {
        $teacher = User::factory()->create([
            'role' => UserRole::TEACHER,
            'name' => $name,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);

        $profile = TeacherProfile::create([
            'user_id' => $teacher->id,
            'name_ar' => $name,
            'subject_ar' => 'الفيزياء',
        ]);
        $profile->forceFill(['plan_tier' => TeacherPlanTier::PLUS->value])->save();

        TeacherSubscription::create([
            'teacher_id' => $teacher->id,
            'plan_tier' => TeacherPlanTier::PLUS->value,
            'plan_name_ar' => TeacherPlanTier::PLUS->labelAr(),
            'billing_period' => 'monthly',
            'amount_egp' => 150,
            'starts_at' => now(),
            'renews_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        return $teacher;
    }

    private function createStudent(string $name = 'طالب متفوق'): User
    {
        return User::factory()->create([
            'role' => UserRole::STUDENT,
            'name' => $name,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);
    }

    public function test_unified_teacher_center_group_homework_sync_and_assistant_grading(): void
    {
        $centerA = $this->createCenter('سنتر التفوق');
        $centerB = $this->createCenter('سنتر منافس');
        $teacherA = $this->createPlusTeacher('د. طارق حسن');
        $teacherB = $this->createPlusTeacher('د. وليد آخر');
        $studentEnrolled = $this->createStudent('يوسف علي');
        $studentOutsider = $this->createStudent('طالب خارجي');

        // 1. Center A creates an Assistant staff member and invites Teacher A
        Sanctum::actingAs($centerA, ['access']);
        $this->postJson('/api/v1/center/staff', [
            'name_ar' => 'أ/ كريم الأسيستنت',
            'role' => CenterStaffRole::ASSISTANT->value,
            'phone' => '01012345678',
        ])->assertCreated()
            ->assertJsonPath('data.role', 'assistant');

        $ctRes = $this->postJson('/api/v1/center/teachers', [
            'name_ar' => $teacherA->name,
            'email' => $teacherA->email,
            'subject_ar' => 'الفيزياء',
            'settlement_rate' => 0.75,
        ])->assertCreated();
        $centerTeacherUuid = $ctRes->json('data.id');

        Sanctum::actingAs($teacherA, ['access']);
        $this->postJson("/api/v1/teacher/center-invitations/{$centerTeacherUuid}/accept")->assertOk();

        // Center A creates StudyGroup assigned to Teacher A
        Sanctum::actingAs($centerA, ['access']);
        $groupRes = $this->postJson('/api/v1/center/groups', [
            'name_ar' => 'مجموعة فيزياء 3 ثانوي — الأحد',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_teacher_id' => $centerTeacherUuid,
            'max_students' => 50,
            'price_egp' => 300,
        ])->assertCreated();
        $groupUuid = $groupRes->json('data.id');
        $groupModel = StudyGroup::where('uuid', $groupUuid)->firstOrFail();

        GroupEnrollment::create([
            'study_group_id' => $groupModel->id,
            'student_id' => $studentEnrolled->id,
            'status' => EnrollmentStatus::ENROLLED,
            'enrolled_at' => now(),
        ]);

        // 2. Teacher A sees Center group INSIDE unified GET /api/v1/teacher/groups (and personal quota remains 0)
        Sanctum::actingAs($teacherA, ['access']);
        $groupsRes = $this->getJson('/api/v1/teacher/groups')->assertOk();
        $groupsRes->assertJsonCount(1, 'data');
        $groupsRes->assertJsonPath('data.0.id', $groupUuid);
        $groupsRes->assertJsonPath('data.0.isCenterGroup', true);
        $groupsRes->assertJsonPath('data.0.readOnly', true);
        $groupsRes->assertJsonPath('meta.activeGroupsCount', 0);

        // Teacher A can read group, roster, send announcements & toggle attendance, but STILL cannot mutate/delete
        $this->getJson("/api/v1/teacher/groups/{$groupUuid}")->assertOk();
        $this->getJson("/api/v1/teacher/groups/{$groupUuid}/roster")
            ->assertOk()
            ->assertJsonCount(1, 'data.enrolled');
        $this->postJson("/api/v1/teacher/groups/{$groupUuid}/announcements", [
            'type' => 'announcement',
            'message' => 'يرجى تسليم الواجب قبل حصة الأحد القادم.',
        ])->assertCreated();
        $this->postJson("/api/v1/teacher/groups/{$groupUuid}/attendance/toggle", [
            'student_id' => $studentEnrolled->id,
            'status' => 'present',
        ])->assertOk();

        $this->putJson("/api/v1/teacher/groups/{$groupUuid}", ['name_ar' => 'تعديل غير مصرح'])->assertForbidden();
        $this->deleteJson("/api/v1/teacher/groups/{$groupUuid}")->assertForbidden();

        // 3. Teacher A creates homework targeting the Center group (spoofed center_id = centerB must be ignored!)
        $hwRes = $this->postJson('/api/v1/teacher/homeworks', [
            'title_ar' => 'واجب الفصل الأول — قانون أوم',
            'study_group_id' => $groupUuid,
            'center_id' => $centerB->id,
            'type' => 'text',
            'text_content' => 'حل مسائل 1 إلى 10 من كتاب الامتحان.',
            'max_grade' => 20,
            'due_date' => now()->addDays(4)->toDateString(),
        ])->assertCreated();

        $hwUuid = $hwRes->json('data.id');
        $hwModel = Homework::where('uuid', $hwUuid)->firstOrFail();

        $this->assertSame($groupModel->id, (int) $hwModel->study_group_id);
        $this->assertSame($centerA->id, (int) $hwModel->center_id);
        $this->assertNotSame($centerB->id, (int) $hwModel->center_id);
        $hwRes->assertJsonPath('data.isCenterHomework', true);
        $hwRes->assertJsonPath('data.studyGroupId', $groupUuid);
        $hwRes->assertJsonPath('data.totalAssigned', 1);

        // Unauthorized Teacher B cannot target Center A's group assigned to Teacher A
        Sanctum::actingAs($teacherB, ['access']);
        $this->postJson('/api/v1/teacher/homeworks', [
            'title_ar' => 'واجب متسلل',
            'study_group_id' => $groupUuid,
            'type' => 'text',
            'text_content' => 'محاولة اختراق',
            'max_grade' => 10,
        ])->assertForbidden();

        // 4. Enrolled student sees & submits homework; outsider cannot see or submit
        Sanctum::actingAs($studentOutsider, ['access']);
        $this->getJson('/api/v1/student/homeworks')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/student/homeworks/{$hwUuid}/submit", [
            'solution_text' => 'محاولة تسليم غير مصرح بها',
        ])->assertForbidden();

        Sanctum::actingAs($studentEnrolled, ['access']);
        $studentHwList = $this->getJson('/api/v1/student/homeworks')->assertOk();
        $studentHwList->assertJsonCount(1, 'data');
        $studentHwList->assertJsonPath('data.0.id', $hwUuid);

        $submitRes = $this->postJson("/api/v1/student/homeworks/{$hwUuid}/submit", [
            'solution_text' => 'تم حل جميع المسائل بالخطوات الكاملة والوحدات.',
        ])->assertCreated();
        $submissionUuid = $submitRes->json('data.submission.id') ?? $submitRes->json('data.id');
        $this->assertNotEmpty($submissionUuid);

        // 5. Center A (and its Assistant) lists homeworks, sees assistant facet, views submission & grades it
        Sanctum::actingAs($centerA, ['access']);
        $centerListRes = $this->getJson('/api/v1/center/homeworks')->assertOk();
        $centerListRes->assertJsonCount(1, 'data');
        $centerListRes->assertJsonPath('data.0.id', $hwUuid);
        $centerListRes->assertJsonPath('meta.assistants.0.nameAr', 'أ/ كريم الأسيستنت');

        $this->getJson("/api/v1/center/groups/{$groupUuid}/homeworks")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/v1/center/homeworks/{$hwUuid}/submissions")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.pendingGrading', 1);

        $gradeRes = $this->patchJson("/api/v1/center/homeworks/{$hwUuid}/submissions/{$submissionUuid}/grade", [
            'status' => 'graded',
            'score' => 18,
            'feedback_ar' => 'إجابة ممتازة ومنظمة — أحسنت يا يوسف!',
            'assistant_name' => 'أ/ كريم الأسيستنت',
        ])->assertOk();

        $gradeRes->assertJsonPath('data.status', 'graded');
        $gradeRes->assertJsonPath('data.score', 18);
        $gradeRes->assertJsonPath('meta.gradedCount', 1);
        $gradeRes->assertJsonPath('meta.pendingGrading', 0);

        // 6. Cross-tenant Center B is strictly blocked (403) from viewing or grading Center A's homework
        Sanctum::actingAs($centerB, ['access']);
        $this->getJson('/api/v1/center/homeworks')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/center/homeworks/{$hwUuid}")->assertForbidden();
        $this->getJson("/api/v1/center/homeworks/{$hwUuid}/submissions")->assertForbidden();
        $this->patchJson("/api/v1/center/homeworks/{$hwUuid}/submissions/{$submissionUuid}/grade", [
            'status' => 'graded',
            'score' => 1,
        ])->assertForbidden();

        // 7. Teacher A & Enrolled Student immediately see the Assistant-graded score
        Sanctum::actingAs($teacherA, ['access']);
        $this->getJson("/api/v1/teacher/homeworks/{$hwUuid}/submissions")
            ->assertOk()
            ->assertJsonPath('data.0.status', 'graded')
            ->assertJsonPath('data.0.score', 18)
            ->assertJsonPath('meta.gradedCount', 1);

        Sanctum::actingAs($studentEnrolled, ['access']);
        $this->getJson('/api/v1/student/homeworks')
            ->assertOk()
            ->assertJsonPath('data.0.submissionStatus', 'graded')
            ->assertJsonPath('data.0.score', 18);

        // 8. Center Assistant can also reject a submission with feedback
        Sanctum::actingAs($centerA, ['access']);
        $this->patchJson("/api/v1/center/homeworks/{$hwUuid}/submissions/{$submissionUuid}/grade", [
            'status' => 'rejected',
            'score' => 0,
            'feedback_ar' => 'يرجى استكمال المسألة رقم 9 وإعادة الرفع.',
            'assistant_name' => 'أ/ كريم الأسيستنت',
        ])->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.score', 0);

        Sanctum::actingAs($studentEnrolled, ['access']);
        $this->getJson('/api/v1/student/homeworks')
            ->assertOk()
            ->assertJsonPath('data.0.submissionStatus', 'rejected')
            ->assertJsonPath('data.0.feedbackAr', 'يرجى استكمال المسألة رقم 9 وإعادة الرفع.');
    }
}
