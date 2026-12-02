<?php

namespace Tests\Feature\Student;

use App\Enums\StudentPlanTier;
use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\StudentAiCourse;
use App\Models\StudentConvertedLecture;
use App\Models\StudentSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentAiCoursesTest extends TestCase
{
    use RefreshDatabase;

    private function makeProStudent(string $email): User
    {
        $student = User::factory()->create([
            'email' => $email,
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);

        StudentSubscription::create([
            'uuid' => (string) Str::uuid(),
            'student_id' => $student->id,
            'plan_tier' => StudentPlanTier::PRO->value,
            'plan_name_ar' => 'متفوق برو',
            'plan_name_en' => 'Motafawweq Pro',
            'billing_period' => 'monthly',
            'amount_egp' => 120,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);

        return $student;
    }

    public function test_pro_student_can_create_courses_organize_converted_lectures_and_delete_course_safely(): void
    {
        $student = $this->makeProStudent('pro.courses@motafawweq.test');
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        // 0. Creating a converted lecture without selecting an AI course is strictly rejected (422)
        $this->postJson('/api/v1/student/converted-lectures', [
            'title_ar' => 'محاضرة بدون مقرر',
            'file_name' => 'no-course.mp3',
            'outputs' => ['transcript'],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['ai_course_uuid']);

        // 1. Create a personal AI course before adding any lecture
        $courseRes = $this->postJson('/api/v1/student/ai-courses', [
            'title_ar' => 'الفيزياء - الفصل الأول',
            'subject_ar' => 'الفيزياء',
            'description_ar' => 'محاضرات التيار الكهربي وقانون أوم',
            'color' => '#7C3AED',
        ])->assertCreated()
            ->assertJsonPath('data.titleAr', 'الفيزياء - الفصل الأول')
            ->assertJsonPath('data.color', '#7C3AED')
            ->assertJsonPath('data.lecturesCount', 0);

        $courseUuid = (string) $courseRes->json('data.id');
        $this->assertNotEmpty($courseUuid);

        // 2. Create a second course
        $course2Res = $this->postJson('/api/v1/student/ai-courses', [
            'title_ar' => 'الكيمياء العضوية',
            'color' => '#059669',
        ])->assertCreated();
        $course2Uuid = (string) $course2Res->json('data.id');

        // 3. Create a converted lecture directly inside course 1 (metadata-only payload)
        $lectureRes = $this->postJson('/api/v1/student/converted-lectures', [
            'title_ar' => 'محاضرة قانون أوم',
            'ai_course_uuid' => $courseUuid,
            'file_name' => 'ohm.mp3',
            'outputs' => ['transcript', 'quiz'],
        ])->assertCreated()
            ->assertJsonPath('data.aiCourseId', $courseUuid)
            ->assertJsonPath('data.aiCourseTitleAr', 'الفيزياء - الفصل الأول')
            ->assertJsonPath('data.subjectAr', 'الفيزياء');

        $lectureUuid = (string) $lectureRes->json('data.id');

        // 4. List courses shows accurate lecturesCount
        $coursesList = $this->getJson('/api/v1/student/ai-courses')
            ->assertOk()
            ->json('data');
        $byId = collect($coursesList)->keyBy('id');
        $this->assertSame(1, $byId[$courseUuid]['lecturesCount']);
        $this->assertSame(0, $byId[$course2Uuid]['lecturesCount']);

        // 5. Filter converted lectures by course UUID
        $this->getJson("/api/v1/student/converted-lectures?ai_course_uuid={$courseUuid}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $lectureUuid);

        $this->getJson("/api/v1/student/converted-lectures?ai_course_uuid={$course2Uuid}")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // 6. Move lecture to course 2
        $this->patchJson("/api/v1/student/converted-lectures/{$lectureUuid}/course", [
            'ai_course_uuid' => $course2Uuid,
        ])->assertOk()
            ->assertJsonPath('data.aiCourseId', $course2Uuid)
            ->assertJsonPath('data.aiCourseTitleAr', 'الكيمياء العضوية');

        // 7. Update course 2 title
        $this->putJson("/api/v1/student/ai-courses/{$course2Uuid}", [
            'title_ar' => 'الكيمياء العضوية المتقدمة',
            'color' => '#0D9488',
        ])->assertOk()
            ->assertJsonPath('data.titleAr', 'الكيمياء العضوية المتقدمة')
            ->assertJsonPath('data.color', '#0D9488');

        // 8. Delete course 2 -> lecture remains intact as uncategorized
        $this->deleteJson("/api/v1/student/ai-courses/{$course2Uuid}")
            ->assertOk();

        $this->assertDatabaseMissing('student_ai_courses', ['uuid' => $course2Uuid]);
        $this->assertDatabaseHas('student_converted_lectures', [
            'uuid' => $lectureUuid,
            'ai_course_id' => null,
        ]);

        $this->getJson('/api/v1/student/converted-lectures?ai_course_uuid=uncategorized')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $lectureUuid);
    }

    public function test_cross_student_idor_on_ai_courses_is_strictly_blocked(): void
    {
        $studentA = $this->makeProStudent('student.a.ai@motafawweq.test');
        $studentB = $this->makeProStudent('student.b.ai@motafawweq.test');

        $courseA = StudentAiCourse::create([
            'student_id' => $studentA->id,
            'title_ar' => 'مقرر الطالب أ',
            'color' => '#0284C7',
        ]);

        $lectureB = StudentConvertedLecture::create([
            'student_id' => $studentB->id,
            'title_ar' => 'محاضرة الطالب ب',
            'outputs' => ['transcript'],
        ]);

        Sanctum::actingAs($studentB, [TokenType::ACCESS->value]);

        // Student B cannot update, delete, filter, or assign lectures to Student A's AI course
        $this->putJson("/api/v1/student/ai-courses/{$courseA->uuid}", ['title_ar' => 'Hacked'])
            ->assertForbidden();
        $this->deleteJson("/api/v1/student/ai-courses/{$courseA->uuid}")
            ->assertForbidden();
        $this->getJson("/api/v1/student/converted-lectures?ai_course_uuid={$courseA->uuid}")
            ->assertForbidden();
        $this->patchJson("/api/v1/student/converted-lectures/{$lectureB->uuid}/course", [
            'ai_course_uuid' => $courseA->uuid,
        ])->assertForbidden();
        $this->postJson('/api/v1/student/converted-lectures', [
            'title_ar' => 'IDOR Lecture',
            'ai_course_uuid' => $courseA->uuid,
            'file_name' => 'x.mp3',
        ])->assertForbidden();
    }

    public function test_free_student_is_blocked_from_ai_courses_endpoints(): void
    {
        $freeStudent = User::factory()->create([
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($freeStudent, [TokenType::ACCESS->value]);

        $this->getJson('/api/v1/student/ai-courses')->assertForbidden();
        $this->postJson('/api/v1/student/ai-courses', ['title_ar' => 'فيزياء'])->assertForbidden();
    }
}
