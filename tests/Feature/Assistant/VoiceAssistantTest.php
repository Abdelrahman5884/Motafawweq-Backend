<?php

namespace Tests\Feature\Assistant;

use App\Enums\BillingPeriod;
use App\Enums\TeacherPlanTier;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Lesson;
use App\Models\TeacherSubscription;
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

    public function test_live_session_returns_ephemeral_token_and_role_scoped_declarations(): void
    {
        $teacher = $this->createVerifiedUser(UserRole::TEACHER, 'أستاذ شريف');
        Sanctum::actingAs($teacher, ['access']);

        $mockAi = Mockery::mock(AiMicroserviceClient::class);
        $mockAi->shouldReceive('createLiveSessionToken')->once()->andReturn([
            'token' => 'auth_tokens/test-ephemeral-token-123',
            'ws_url' => 'wss://generativelanguage.googleapis.com/ws/google.ai.generativelanguage.v1alpha.GenerativeService.BidiGenerateContentConstrained',
            'model' => 'models/gemini-3.1-flash-live-preview',
            'fallback_model' => 'models/gemini-2.5-flash-native-audio-latest',
            'expires_in_seconds' => 1800,
        ]);
        $this->app->instance(AiMicroserviceClient::class, $mockAi);

        $res = $this->postJson('/api/v1/assistant/live-session', [
            'language' => 'ar',
            'current_route' => '/teacher/dashboard',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token', 'auth_tokens/test-ephemeral-token-123')
            ->assertJsonPath('data.model', 'models/gemini-3.1-flash-live-preview')
            ->assertJsonPath('data.role', 'teacher')
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'ws_url',
                    'model',
                    'fallback_model',
                    'system_instruction',
                    'function_declarations',
                    'routes',
                ],
            ]);

        $toolNames = collect($res->json('data.function_declarations'))->pluck('name')->all();
        $this->assertContains('teacher_create_course_with_lessons', $toolNames);
        $this->assertContains('teacher_create_full_exam', $toolNames);
        $this->assertNotContains('admin_create_announcement', $toolNames);
    }

    public function test_execute_direct_tool_creates_course_with_lessons_and_full_exam_with_rbac_and_quotas(): void
    {
        $teacher = $this->createVerifiedUser(UserRole::TEACHER, 'أستاذ خالد');
        Sanctum::actingAs($teacher, ['access']);

        // 1. Free teacher creates course + 5 planned lessons -> capped cleanly at Free tier lesson quota (3)
        $resCourse = $this->postJson('/api/v1/assistant/execute-tool', [
            'tool' => 'teacher_create_course_with_lessons',
            'arguments' => [
                'title_ar' => 'مقرر الأحياء الشامل',
                'subject_ar' => 'الأحياء',
                'grade_ar' => 'الصف الثالث الثانوي',
                'stage_id' => 'sec',
                'price_egp' => 150,
                'lessons' => [
                    ['title_ar' => 'الحصة 1: الدعامة في النبات'],
                    ['title_ar' => 'الحصة 2: الدعامة في الإنسان'],
                    ['title_ar' => 'الحصة 3: الحركة في الكائنات الحية'],
                    ['title_ar' => 'الحصة 4: التنسيق الهرموني'],
                    ['title_ar' => 'الحصة 5: التكاثر'],
                ],
            ],
        ]);

        $resCourse->assertStatus(200)
            ->assertJsonPath('data.ok', true)
            ->assertJsonPath('data.tool', 'teacher_create_course_with_lessons')
            ->assertJsonPath('data.data.lessons_created', 3);

        $this->assertSame(1, Course::where('teacher_id', $teacher->id)->count());
        $this->assertSame(3, Lesson::where('teacher_id', $teacher->id)->count());

        $course = Course::where('teacher_id', $teacher->id)->firstOrFail();

        // 2. Free teacher attempting full exam -> blocked cleanly by plan quota
        $examPayload = [
            'tool' => 'teacher_create_full_exam',
            'arguments' => [
                'title_ar' => 'امتحان الفصل الأول أحياء',
                'course_uuid' => $course->uuid,
                'duration_minutes' => 25,
                'questions' => [
                    [
                        'question_ar' => 'ما نوع الدعامة المعتمدة على امتلاء الفجوة العصارية بالماء؟',
                        'options_ar' => ['دعامة فسيولوجية', 'دعامة تركيبية', 'دعامة غضروفية', 'دعامة عظمية'],
                        'correct_index' => 0,
                        'points' => 2,
                    ],
                    [
                        'question_ar' => 'كم عدد عظام الهيكل العظمي في الإنسان البالغ؟',
                        'options_ar' => ['200', '206', '210', '196'],
                        'correct_index' => 1,
                        'points' => 2,
                    ],
                ],
            ],
        ];

        $resBlocked = $this->postJson('/api/v1/assistant/execute-tool', $examPayload);
        $resBlocked->assertStatus(200)
            ->assertJsonPath('data.ok', false)
            ->assertJsonPath('data.action_url', '/teacher/billing');

        // 3. Upgrade teacher to active Plus subscription -> full exam creation succeeds with 2 MCQ questions
        TeacherSubscription::create([
            'teacher_id' => $teacher->id,
            'plan_tier' => TeacherPlanTier::PLUS,
            'plan_name_ar' => 'باقة بلس',
            'plan_name_en' => 'Plus Plan',
            'billing_period' => BillingPeriod::MONTHLY,
            'amount_egp' => 299,
            'base_amount_egp' => 299,
            'discount_amount_egp' => 0,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'renews_at' => now()->addMonth(),
        ]);

        $resExam = $this->postJson('/api/v1/assistant/execute-tool', $examPayload);
        $resExam->assertStatus(200)
            ->assertJsonPath('data.ok', true)
            ->assertJsonPath('data.tool', 'teacher_create_full_exam')
            ->assertJsonPath('data.data.questions_count', 2);

        $this->assertSame(1, Exam::where('teacher_id', $teacher->id)->count());
        $exam = Exam::where('teacher_id', $teacher->id)->firstOrFail();
        $this->assertSame(2, ExamQuestion::where('exam_id', $exam->id)->count());

        // 4. Destructive tool via execute-tool MUST pause for server confirmation token
        $resDelete = $this->postJson('/api/v1/assistant/execute-tool', [
            'tool' => 'teacher_delete_course',
            'arguments' => ['course_uuid' => $course->uuid],
        ]);
        $resDelete->assertStatus(200)
            ->assertJsonPath('data.requires_confirmation', true)
            ->assertJsonStructure(['data' => ['pending_confirmation' => ['token', 'tool']]]);
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'deleted_at' => null]);

        // 5. Cross-role RBAC: Student attempting teacher tool via execute-tool MUST be rejected
        $student = $this->createVerifiedUser(UserRole::STUDENT, 'طالب اختبار');
        Sanctum::actingAs($student, ['access']);

        $resForbidden = $this->postJson('/api/v1/assistant/execute-tool', [
            'tool' => 'teacher_create_course_with_lessons',
            'arguments' => ['title_ar' => 'Unauthorized Course'],
        ]);
        $resForbidden->assertStatus(200)
            ->assertJsonPath('data.ok', false);
        $this->assertDatabaseMissing('courses', ['title_ar' => 'Unauthorized Course']);
    }

    public function test_student_full_platform_tools_schedule_crud_exams_homeworks_attendance_and_notifications(): void
    {
        $student = $this->createVerifiedUser(UserRole::STUDENT, 'يوسف محمود');
        Sanctum::actingAs($student, ['access']);

        // 1. Create study session using colloquial Egyptian relative day ("بكرة")
        $resCreate = $this->postJson('/api/v1/assistant/execute-tool', [
            'tool' => 'student_create_study_session',
            'arguments' => [
                'day_of_week' => 'بكرة',
                'subject_ar' => 'الفيزياء',
                'title_ar' => 'مراجعة الفصل الثاني',
                'start_time' => '19:00',
                'end_time' => '20:30',
            ],
        ]);
        $resCreate->assertStatus(200)->assertJsonPath('data.ok', true);
        $sessionUuid = $resCreate->json('data.data.uuid');
        $this->assertNotEmpty($sessionUuid);

        // 2. Create schedule note using colloquial day ("يوم الحد")
        $resNote = $this->postJson('/api/v1/assistant/execute-tool', [
            'tool' => 'student_create_schedule_note',
            'arguments' => [
                'day_of_week' => 'الحد',
                'text' => 'حل 20 سؤال كيمياء',
            ],
        ]);
        $resNote->assertStatus(200)->assertJsonPath('data.ok', true);

        // 3. Get weekly schedule -> MUST return accurate non-zero counts & real items (regression test for old key bug!)
        $resSched = $this->postJson('/api/v1/assistant/execute-tool', [
            'tool' => 'student_get_schedule',
            'arguments' => [],
        ]);
        $resSched->assertStatus(200)
            ->assertJsonPath('data.ok', true)
            ->assertJsonPath('data.data.study_sessions_count', 1)
            ->assertJsonPath('data.data.notes_count', 1);

        // 4. Toggle & delete study session + note by title/text match
        $this->postJson('/api/v1/assistant/execute-tool', [
            'tool' => 'student_toggle_study_session',
            'arguments' => ['session_uuid' => 'مراجعة الفصل الثاني'],
        ])->assertStatus(200)->assertJsonPath('data.ok', true)->assertJsonPath('data.data.is_completed', true);

        $this->postJson('/api/v1/assistant/execute-tool', [
            'tool' => 'student_delete_study_session',
            'arguments' => ['session_uuid' => $sessionUuid],
        ])->assertStatus(200)->assertJsonPath('data.ok', true);

        $this->postJson('/api/v1/assistant/execute-tool', [
            'tool' => 'student_toggle_schedule_note',
            'arguments' => ['note_uuid' => 'كيمياء'],
        ])->assertStatus(200)->assertJsonPath('data.ok', true)->assertJsonPath('data.data.isDone', true);

        $this->postJson('/api/v1/assistant/execute-tool', [
            'tool' => 'student_delete_schedule_note',
            'arguments' => ['note_uuid' => 'كيمياء'],
        ])->assertStatus(200)->assertJsonPath('data.ok', true);

        // 5. Verify all new student read & platform tools execute cleanly without error
        foreach ([
            'student_list_exams',
            'student_list_homeworks',
            'student_get_attendance',
            'student_list_ministry_curricula',
            'student_list_ai_courses',
            'student_get_gamification_and_leagues',
            'student_get_certificates',
            'student_get_billing_and_credits',
            'list_notifications',
            'browse_marketplace',
        ] as $toolName) {
            $this->postJson('/api/v1/assistant/execute-tool', [
                'tool' => $toolName,
                'arguments' => [],
            ])->assertStatus(200)->assertJsonPath('data.ok', true);
        }
    }

    public function test_public_guest_live_session_exposes_only_safe_registration_and_guide_tools(): void
    {
        $mockAi = Mockery::mock(AiMicroserviceClient::class);
        $mockAi->shouldReceive('createLiveSessionToken')->once()->andReturn([
            'token' => 'auth_tokens/guest-ephemeral-456',
            'ws_url' => 'wss://generativelanguage.googleapis.com/ws/google.ai.generativelanguage.v1alpha.GenerativeService.BidiGenerateContentConstrained',
            'model' => 'models/gemini-3.1-flash-live-preview',
            'fallback_model' => 'models/gemini-2.5-flash-native-audio-latest',
            'expires_in_seconds' => 1800,
        ]);
        $this->app->instance(AiMicroserviceClient::class, $mockAi);

        $res = $this->postJson('/api/v1/public/assistant/live-session', [
            'language' => 'ar',
            'current_route' => '/register',
            'register_context' => [
                'step' => 1,
                'role' => 'student',
                'has_name' => false,
                'has_contact' => false,
            ],
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'guest')
            ->assertJsonPath('data.token', 'auth_tokens/guest-ephemeral-456');

        $toolNames = collect($res->json('data.function_declarations'))->pluck('name')->all();
        $this->assertContains('fill_registration_form', $toolNames);
        $this->assertContains('get_platform_info', $toolNames);
        $this->assertContains('navigate_to', $toolNames);
        $this->assertNotContains('teacher_create_course', $toolNames);
        $this->assertNotContains('admin_create_announcement', $toolNames);
    }

    public function test_platform_explanation_and_pricing_queries_use_zero_tokens(): void
    {
        $student = $this->createVerifiedUser(UserRole::STUDENT, 'منى علي');
        Sanctum::actingAs($student, ['access']);

        $mockAi = Mockery::mock(AiMicroserviceClient::class);
        $mockAi->shouldNotReceive('planAssistantTurn');
        $this->app->instance(AiMicroserviceClient::class, $mockAi);

        $res1 = $this->postJson('/api/v1/assistant/message', [
            'message' => 'اشرحلي المنصة',
            'language' => 'ar',
            'speak' => false,
        ]);
        $res1->assertStatus(200)
            ->assertJsonPath('data.provider', 'zero-token');
        $this->assertStringContainsString('الطالب', (string) $res1->json('data.reply'));

        // Teacher asking "اشرحلي المنصة" receives teacher-tailored zero-token tour
        $teacher = $this->createVerifiedUser(UserRole::TEACHER, 'أستاذ طارق');
        Sanctum::actingAs($teacher, ['access']);
        $resTeacher = $this->postJson('/api/v1/assistant/message', [
            'message' => 'اشرحلي المنصة',
            'language' => 'ar',
            'speak' => false,
        ]);
        $resTeacher->assertStatus(200)
            ->assertJsonPath('data.provider', 'zero-token');
        $this->assertStringContainsString('المعلم', (string) $resTeacher->json('data.reply'));

        // Center asking "اشرحلي المنصة" receives center-tailored zero-token tour
        $center = $this->createVerifiedUser(UserRole::CENTER, 'سنتر النور');
        Sanctum::actingAs($center, ['access']);
        $resCenter = $this->postJson('/api/v1/assistant/message', [
            'message' => 'اشرحلي المنصة',
            'language' => 'ar',
            'speak' => false,
        ]);
        $resCenter->assertStatus(200)
            ->assertJsonPath('data.provider', 'zero-token');
        $this->assertStringContainsString('السنتر', (string) $resCenter->json('data.reply'));

        $res2 = $this->postJson('/api/v1/assistant/message', [
            'message' => 'الباقات والأسعار',
            'language' => 'ar',
            'speak' => false,
        ]);
        $res2->assertStatus(200)
            ->assertJsonPath('data.provider', 'zero-token');
    }
}
