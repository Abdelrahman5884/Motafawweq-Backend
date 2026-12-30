<?php

namespace Tests\Feature\Assistant;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Course;
use App\Models\User;
use App\Services\V1\AI\AiMicroserviceClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class VoiceAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    protected function createVerifiedUser(UserRole $role, string $name = 'أحمد محمود'): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'email_verified_at' => now(),
        ]);
        $user->forceFill([
            'role' => $role,
            'status' => UserStatus::ACTIVE,
        ])->save();

        return $user->fresh();
    }

    public function test_teacher_voice_assistant_creates_course_zero_token_and_enforces_quota(): void
    {
        $teacher = $this->createVerifiedUser(UserRole::TEACHER, 'أستاذ محمد');
        Sanctum::actingAs($teacher, ['access']);

        // ZERO LLM calls should happen for direct course creation!
        $mockAi = Mockery::mock(AiMicroserviceClient::class);
        $mockAi->shouldNotReceive('planAssistantTurn');
        $mockAi->shouldReceive('synthesizeSpeech')->never();
        $this->app->instance(AiMicroserviceClient::class, $mockAi);

        // 1st course succeeds on Free tier (quota = 1) with ZERO AI tokens!
        $res1 = $this->postJson('/api/v1/assistant/message', [
            'message' => 'أنشئ لي مقرر فيزياء تالتة ثانوي ب 250 جنيه',
            'language' => 'ar',
            'speak' => false,
        ]);

        $res1->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.provider', 'zero-token')
            ->assertJsonPath('data.actions.0.ok', true)
            ->assertJsonPath('data.actions.0.tool', 'teacher_create_course');

        $this->assertDatabaseHas('courses', [
            'teacher_id' => $teacher->id,
            'subject_ar' => 'الفيزياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'price_egp' => 250,
        ]);

        // 2nd course on Free tier MUST be blocked by plan quota enforcement (never bypassed!)
        $res2 = $this->postJson('/api/v1/assistant/message', [
            'message' => 'أنشئ لي مقرر أحياء تالتة ثانوي',
            'language' => 'ar',
            'speak' => false,
        ]);

        $res2->assertStatus(200)
            ->assertJsonPath('data.provider', 'zero-token')
            ->assertJsonPath('data.actions.0.ok', false)
            ->assertJsonPath('data.actions.0.action_url', '/teacher/billing');

        $this->assertSame(1, Course::where('teacher_id', $teacher->id)->count());
    }

    public function test_destructive_delete_course_requires_confirmation_then_executes(): void
    {
        $teacher = $this->createVerifiedUser(UserRole::TEACHER, 'أستاذ كريم');
        Sanctum::actingAs($teacher, ['access']);

        $course = Course::create([
            'teacher_id' => $teacher->id,
            'title_ar' => 'مقرر الكيمياء العضوية',
            'title_en' => 'Organic Chemistry',
            'stage_id' => 'sec',
            'stage_name_ar' => 'المرحلة الثانوية',
            'grade_ar' => 'الصف الثالث الثانوي',
            'subject_ar' => 'الكيمياء',
            'subject_en' => 'Chemistry',
            'price_egp' => 100,
            'status' => 'published',
        ]);

        // Zero-token fast parser handles delete request -> confirmation gate too!
        $mockAi = Mockery::mock(AiMicroserviceClient::class);
        $mockAi->shouldNotReceive('planAssistantTurn');
        $mockAi->shouldReceive('synthesizeSpeech')->twice()->andReturn(null);
        $this->app->instance(AiMicroserviceClient::class, $mockAi);

        // Step 1: Request deletion -> must pause and issue confirmation token (NOT delete yet)
        $res1 = $this->postJson('/api/v1/assistant/message', [
            'message' => 'امسح مقرر الكيمياء العضوية',
            'language' => 'ar',
        ]);

        $res1->assertStatus(200)
            ->assertJsonPath('data.provider', 'zero-token')
            ->assertJsonPath('data.actions', [])
            ->assertJsonStructure(['data' => ['pending_confirmation' => ['token', 'tool', 'summary_ar']]]);

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'deleted_at' => null,
        ]);

        $token = $res1->json('data.pending_confirmation.token');

        // Step 2: Confirm via endpoint -> now course is soft-deleted
        $res2 = $this->postJson('/api/v1/assistant/confirm', [
            'token' => $token,
            'decision' => 'confirm',
            'language' => 'ar',
        ]);

        $res2->assertStatus(200)
            ->assertJsonPath('data.actions.0.ok', true)
            ->assertJsonPath('data.actions.0.tool', 'teacher_delete_course');

        $this->assertSoftDeleted('courses', ['id' => $course->id]);
    }

    public function test_student_cannot_execute_teacher_tools_and_can_create_study_session(): void
    {
        $student = $this->createVerifiedUser(UserRole::STUDENT, 'سارة علي');
        Sanctum::actingAs($student, ['access']);

        $mockAi = Mockery::mock(AiMicroserviceClient::class);
        $mockAi->shouldReceive('planAssistantTurn')->once()->andReturn([
            'reply' => 'تمام، ضفتلك جلسة المذاكرة.',
            'spoken_reply' => 'تمام، ضفتلك جلسة مذاكرة الفيزياء.',
            'confirmation_decision' => 'none',
            'actions' => [
                // Even if an LLM hallucinated a teacher tool, backend must strictly ignore it!
                ['tool' => 'teacher_create_course', 'arguments' => ['title_ar' => 'Hack Course']],
                [
                    'tool' => 'student_create_study_session',
                    'arguments' => [
                        'day_of_week' => 'saturday',
                        'subject_ar' => 'الفيزياء',
                        'title_ar' => 'مراجعة الفصل الأول',
                        'start_time' => '18:00',
                        'end_time' => '19:30',
                    ],
                ],
            ],
            'suggestions' => [],
            'model' => 'Groq',
            'provider' => 'groq',
        ]);
        $mockAi->shouldReceive('synthesizeSpeech')->once()->andReturn(null);
        $this->app->instance(AiMicroserviceClient::class, $mockAi);

        // Open-ended phrasing exercises LLM fallback + RBAC filter
        $res = $this->postJson('/api/v1/assistant/message', [
            'message' => 'عايزك تنظملي وقتي للمذاكرة كويس الأسبوع ده',
            'language' => 'ar',
        ]);

        $res->assertStatus(200)
            ->assertJsonCount(1, 'data.actions')
            ->assertJsonPath('data.actions.0.tool', 'student_create_study_session')
            ->assertJsonPath('data.actions.0.ok', true);

        $this->assertDatabaseMissing('courses', ['title_ar' => 'Hack Course']);
        $this->assertDatabaseHas('student_study_sessions', [
            'student_id' => $student->id,
            'subject_ar' => 'الفيزياء',
            'title_ar' => 'مراجعة الفصل الأول',
        ]);
    }

    public function test_student_can_create_personal_course_and_update_profile_zero_token(): void
    {
        $student = $this->createVerifiedUser(UserRole::STUDENT, 'طالب قديم');
        Sanctum::actingAs($student, ['access']);

        $mockAi = Mockery::mock(AiMicroserviceClient::class);
        $mockAi->shouldNotReceive('planAssistantTurn');
        $this->app->instance(AiMicroserviceClient::class, $mockAi);

        // 1. Student creates a personal course ("أنشئ لي مقرر فيزياء") -> ZERO tokens!
        $res1 = $this->postJson('/api/v1/assistant/message', [
            'message' => 'أنشئ لي مقرر فيزياء',
            'language' => 'ar',
            'speak' => false,
        ]);
        $res1->assertStatus(200)
            ->assertJsonPath('data.provider', 'zero-token')
            ->assertJsonPath('data.actions.0.ok', true)
            ->assertJsonPath('data.actions.0.tool', 'student_create_ai_course');

        $this->assertDatabaseHas('student_ai_courses', [
            'student_id' => $student->id,
            'title_ar' => 'مقرر الفيزياء',
        ]);

        // 2. Student updates their name ("غير اسمي لأحمد سامي") -> ZERO tokens!
        $res2 = $this->postJson('/api/v1/assistant/message', [
            'message' => 'غير اسمي لأحمد سامي',
            'language' => 'ar',
            'speak' => false,
        ]);
        $res2->assertStatus(200)
            ->assertJsonPath('data.provider', 'zero-token')
            ->assertJsonPath('data.actions.0.ok', true)
            ->assertJsonPath('data.actions.0.tool', 'student_update_profile');

        $this->assertSame('أحمد سامي', $student->fresh()->name);
    }

    public function test_capabilities_returns_role_specific_starters(): void
    {
        $center = $this->createVerifiedUser(UserRole::CENTER, 'سنتر النجاح');
        Sanctum::actingAs($center, ['access']);

        $res = $this->getJson('/api/v1/assistant/capabilities?lang=ar');

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'center')
            ->assertJsonCount(4, 'data.starters');
    }
}
