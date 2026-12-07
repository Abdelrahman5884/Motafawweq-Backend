<?php

namespace Tests\Feature\Center;

use App\Enums\CenterPlanTier;
use App\Enums\EnrollmentStatus;
use App\Enums\TeacherPlanTier;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\CenterProfile;
use App\Models\CenterSubscription;
use App\Models\CenterTeacher;
use App\Models\Exam;
use App\Models\GroupEnrollment;
use App\Models\StudyGroup;
use App\Models\TeacherProfile;
use App\Models\TeacherSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CenterExamsAndGroupSyncTest extends TestCase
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

    public function test_full_center_teacher_group_sync_exam_creation_student_submission_grading_and_group_results(): void
    {
        $centerA = $this->createCenter('سنتر التفوق');
        $centerB = $this->createCenter('سنتر منافس');
        $teacherA = $this->createPlusTeacher('د. طارق حسن');
        $studentEnrolled = $this->createStudent('يوسف علي');
        $studentNotTaken = $this->createStudent('مريم خالد');
        $studentOutsider = $this->createStudent('طالب خارجي');

        // 1. Center A invites Teacher A -> Teacher A accepts -> Center A creates group assigned to Teacher A
        Sanctum::actingAs($centerA, ['access']);
        $ctRes = $this->postJson('/api/v1/center/teachers', [
            'name_ar' => $teacherA->name,
            'email' => $teacherA->email,
            'subject_ar' => 'الفيزياء',
            'settlement_rate' => 0.75,
        ])->assertCreated();
        $centerTeacherUuid = $ctRes->json('data.id');

        Sanctum::actingAs($teacherA, ['access']);
        $this->postJson("/api/v1/teacher/center-invitations/{$centerTeacherUuid}/accept")->assertOk();

        Sanctum::actingAs($centerA, ['access']);
        $groupRes = $this->postJson('/api/v1/center/groups', [
            'name_ar' => 'مجموعة فيزياء 3 ثانوي — السبت',
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'center_teacher_id' => $centerTeacherUuid,
            'max_students' => 50,
            'price_egp' => 300,
        ])->assertCreated();
        $groupUuid = $groupRes->json('data.id');
        $groupModel = StudyGroup::where('uuid', $groupUuid)->firstOrFail();

        // Enroll two students in the Center group
        GroupEnrollment::create([
            'study_group_id' => $groupModel->id,
            'student_id' => $studentEnrolled->id,
            'status' => EnrollmentStatus::ENROLLED,
            'enrolled_at' => now(),
        ]);
        GroupEnrollment::create([
            'study_group_id' => $groupModel->id,
            'student_id' => $studentNotTaken->id,
            'status' => EnrollmentStatus::ENROLLED,
            'enrolled_at' => now(),
        ]);

        // 2. Teacher A immediately sees the synced Center group under center-assigned (read-only)
        Sanctum::actingAs($teacherA, ['access']);
        $syncedRes = $this->getJson('/api/v1/teacher/groups/center-assigned')->assertOk();
        $syncedRes->assertJsonCount(1, 'data');
        $this->assertSame($groupUuid, $syncedRes->json('data.0.id'));
        $this->assertTrue((bool) $syncedRes->json('data.0.isCenterGroup'));

        // Teacher A STILL cannot mutate Center A's group settings directly (isolation preserved)
        $this->putJson("/api/v1/teacher/groups/{$groupUuid}", ['name_ar' => 'محاولة تعديل'])->assertForbidden();

        // 3. Teacher A creates an exam targeting the Center group (and tries to spoof center_id = centerB)
        $examRes = $this->postJson('/api/v1/teacher/exams', [
            'title_ar' => 'امتحان الفصل الأول — التيار الكهربي',
            'study_group_id' => $groupUuid,
            'center_id' => $centerB->id, // malicious spoof must be ignored!
            'duration_minutes' => 30,
            'pass_score' => 5,
            'show_results' => true,
            'questions' => [
                [
                    'type' => 'mcq',
                    'points' => 5,
                    'questionAr' => 'وحدة قياس شدة التيار الكهربي هي؟',
                    'optionsAr' => ['الأمبير', 'الفولت', 'الأوم', 'الوات'],
                    'correctIndex' => 0,
                ],
                [
                    'type' => 'essay',
                    'points' => 5,
                    'questionAr' => 'اشرح قانون أوم باختصار.',
                    'modelAnswerAr' => 'يتناسب شدة التيار طردياً مع فرق الجهد عند ثبوت درجة الحرارة.',
                ],
            ],
        ])->assertCreated();

        $examUuid = $examRes->json('data.id');
        $examModel = Exam::where('uuid', $examUuid)->firstOrFail();

        // Verify server derived center_id strictly from StudyGroup (ignored spoofed centerB)
        $this->assertSame($centerA->id, (int) $examModel->center_id);
        $this->assertSame($groupModel->id, (int) $examModel->study_group_id);
        $this->assertSame($groupUuid, $examRes->json('data.studyGroupId'));

        // Also create a standalone private exam by Teacher A (center_id = null)
        $privateExamRes = $this->postJson('/api/v1/teacher/exams', [
            'title_ar' => 'امتحان خاص للمعلم خارج السنتر',
            'duration_minutes' => 20,
            'pass_score' => 5,
            'questions' => [
                [
                    'type' => 'true_false',
                    'points' => 5,
                    'questionAr' => 'الأمبير وحدة قياس التيار.',
                    'correctBool' => true,
                ],
            ],
        ])->assertCreated();
        $privateExamUuid = $privateExamRes->json('data.id');

        // 4. Center A sees the group exam immediately in /center/exams, and NEVER sees Teacher A's private exam
        Sanctum::actingAs($centerA, ['access']);
        $centerExams = $this->getJson('/api/v1/center/exams')->assertOk();
        $centerExams->assertJsonCount(1, 'data');
        $this->assertSame($examUuid, $centerExams->json('data.0.id'));
        $this->getJson("/api/v1/center/exams/{$privateExamUuid}")->assertForbidden();

        // 5. Enrolled student sees & takes the Center group exam, but is 403-blocked from Teacher A's private exam
        Sanctum::actingAs($studentEnrolled, ['access']);
        $studentExams = $this->getJson('/api/v1/student/exams')->assertOk();
        $studentExams->assertJsonCount(1, 'data');
        $this->assertSame($examUuid, $studentExams->json('data.0.id'));
        $this->postJson("/api/v1/student/exams/{$privateExamUuid}/start")->assertForbidden();

        $startRes = $this->postJson("/api/v1/student/exams/{$examUuid}/start")->assertOk();
        $qMcqUuid = $startRes->json('data.questions.0.id');
        $qEssayUuid = $startRes->json('data.questions.1.id');

        $submitRes = $this->postJson("/api/v1/student/exams/{$examUuid}/submit", [
            'answers' => [
                ['question_uuid' => $qMcqUuid, 'selected_index' => 0],
                ['question_uuid' => $qEssayUuid, 'essay_text' => 'شدة التيار تتناسب طردياً مع فرق الجهد'],
            ],
        ])->assertCreated();
        $submissionUuid = $submitRes->json('data.id');
        $this->assertSame('submitted', $submitRes->json('data.status')); // awaiting essay grading

        // Non-enrolled outsider student cannot see or start the exam (strict 403)
        Sanctum::actingAs($studentOutsider, ['access']);
        $this->getJson('/api/v1/student/exams')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/student/exams/{$examUuid}/start")->assertForbidden();

        // 6. Center A reviews submission & grades the essay answer
        Sanctum::actingAs($centerA, ['access']);
        $subsRes = $this->getJson("/api/v1/center/exams/{$examUuid}/submissions")->assertOk();
        $subsRes->assertJsonCount(1, 'data');
        $this->assertSame($submissionUuid, $subsRes->json('data.0.id'));

        $this->getJson("/api/v1/center/exams/{$examUuid}/submissions/{$submissionUuid}")->assertOk();

        $gradeRes = $this->patchJson("/api/v1/center/exams/{$examUuid}/submissions/{$submissionUuid}/grade-essay", [
            'answers' => [
                [
                    'question_uuid' => $qEssayUuid,
                    'points_awarded' => 5,
                    'teacher_feedback' => 'إجابة ممتازة ومكتملة',
                ],
            ],
            'teacher_feedback' => 'أحسنت يا يوسف',
        ])->assertOk();

        $this->assertSame('graded', $gradeRes->json('data.status'));
        $this->assertEquals(10.0, (float) $gradeRes->json('data.score'));
        $this->assertTrue((bool) $gradeRes->json('data.isPassed'));

        // Toggle exam status & results visibility from Center portal
        $this->patchJson("/api/v1/center/exams/{$examUuid}/toggle-status")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');
        $this->patchJson("/api/v1/center/exams/{$examUuid}/toggle-results")
            ->assertOk()
            ->assertJsonPath('data.showResults', false);

        // 7. Center Group Exam Results Registry returns ranked student grades + not_taken students!
        $groupResultsRes = $this->getJson("/api/v1/center/groups/{$groupUuid}/exam-results?exam_id={$examUuid}")
            ->assertOk();

        $this->assertSame(1, $groupResultsRes->json('data.summary.examsCount'));
        $this->assertSame(1, $groupResultsRes->json('data.summary.totalSubmissions'));
        $this->assertSame(1, $groupResultsRes->json('data.summary.gradedCount'));
        $this->assertEquals(100.0, (float) $groupResultsRes->json('data.summary.averagePercentage'));

        $rows = collect($groupResultsRes->json('data.results'));
        $this->assertCount(2, $rows); // 1 graded + 1 enrolled not_taken
        $gradedRow = $rows->firstWhere('studentId', $studentEnrolled->id);
        $notTakenRow = $rows->firstWhere('studentId', $studentNotTaken->id);
        $this->assertSame(1, $gradedRow['rank']);
        $this->assertEquals(10.0, (float) $gradedRow['score']);
        $this->assertSame('not_taken', $notTakenRow['status']);
    }

    public function test_strict_idor_and_cross_tenant_isolation_for_center_exams_and_teacher_group_targeting(): void
    {
        $centerA = $this->createCenter('سنتر أ');
        $centerB = $this->createCenter('سنتر ب');
        $teacherA = $this->createPlusTeacher('معلم أ');
        $teacherB = $this->createPlusTeacher('معلم ب');

        // Link active Teacher A to Center A and create group G1
        $ctA = CenterTeacher::create([
            'center_id' => $centerA->id,
            'teacher_user_id' => $teacherA->id,
            'name_ar' => $teacherA->name,
            'email' => $teacherA->email,
            'subject_ar' => 'رياضيات',
            'status' => 'active',
            'activated_at' => now(),
        ]);
        $ctB = CenterTeacher::create([
            'center_id' => $centerA->id,
            'teacher_user_id' => $teacherB->id,
            'name_ar' => $teacherB->name,
            'email' => $teacherB->email,
            'subject_ar' => 'رياضيات',
            'status' => 'active',
            'activated_at' => now(),
        ]);

        Sanctum::actingAs($centerA, ['access']);
        $groupUuid = $this->postJson('/api/v1/center/groups', [
            'name_ar' => 'مجموعة الجبر — أ',
            'subject_ar' => 'رياضيات',
            'center_teacher_id' => $ctA->uuid,
        ])->assertCreated()->json('data.id');

        // Teacher B CANNOT target Teacher A's Center group (strict 403)
        Sanctum::actingAs($teacherB, ['access']);
        $this->getJson('/api/v1/teacher/groups/center-assigned')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/v1/teacher/exams', [
            'title_ar' => 'محاولة اختراق مجموعة معلم آخر',
            'study_group_id' => $groupUuid,
            'duration_minutes' => 20,
            'pass_score' => 5,
            'questions' => [
                ['type' => 'true_false', 'points' => 5, 'questionAr' => 'سؤال تجريبي', 'correctBool' => true],
            ],
        ])->assertForbidden();

        // Teacher A creates valid exam for G1
        Sanctum::actingAs($teacherA, ['access']);
        $examUuid = $this->postJson('/api/v1/teacher/exams', [
            'title_ar' => 'اختبار الجبر الأسبوعي',
            'study_group_id' => $groupUuid,
            'duration_minutes' => 20,
            'pass_score' => 5,
            'questions' => [
                ['type' => 'true_false', 'points' => 5, 'questionAr' => '2+2=4', 'correctBool' => true],
            ],
        ])->assertCreated()->json('data.id');

        // Center B is 100% blocked from Center A's exams & group exam results
        Sanctum::actingAs($centerB, ['access']);
        $this->getJson('/api/v1/center/exams')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/center/exams/{$examUuid}")->assertForbidden();
        $this->patchJson("/api/v1/center/exams/{$examUuid}/toggle-status")->assertForbidden();
        $this->patchJson("/api/v1/center/exams/{$examUuid}/toggle-results")->assertForbidden();
        $this->getJson("/api/v1/center/exams/{$examUuid}/submissions")->assertForbidden();
        $this->getJson("/api/v1/center/groups/{$groupUuid}/exam-results")->assertForbidden();

        // When Center A reassigns group G1 to Teacher B, teacher_id syncs immediately!
        Sanctum::actingAs($centerA, ['access']);
        $this->putJson("/api/v1/center/groups/{$groupUuid}", [
            'center_teacher_id' => $ctB->uuid,
        ])->assertOk();

        // Now Teacher B sees G1 and Teacher A no longer sees or can target G1!
        Sanctum::actingAs($teacherB, ['access']);
        $this->getJson('/api/v1/teacher/groups/center-assigned')->assertOk()->assertJsonCount(1, 'data');

        Sanctum::actingAs($teacherA, ['access']);
        $this->getJson('/api/v1/teacher/groups/center-assigned')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/v1/teacher/exams', [
            'title_ar' => 'اختبار بعد سحب المجموعة',
            'study_group_id' => $groupUuid,
            'duration_minutes' => 20,
            'pass_score' => 5,
            'questions' => [
                ['type' => 'true_false', 'points' => 5, 'questionAr' => 'سؤال', 'correctBool' => true],
            ],
        ])->assertForbidden();
    }
}
