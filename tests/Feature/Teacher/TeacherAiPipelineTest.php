<?php

namespace Tests\Feature\Teacher;

use App\Enums\BillingPeriod;
use App\Enums\LessonMediaMode;
use App\Enums\LessonStatus;
use App\Enums\StudentPlanTier;
use App\Enums\TeacherPlanTier;
use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Lesson;
use App\Models\LessonTranscript;
use App\Models\StudentConvertedLecture;
use App\Models\StudentProfile;
use App\Models\StudentSubscription;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherAiPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected function createTeacher(TeacherPlanTier $plan = TeacherPlanTier::PRO): User
    {
        $teacher = User::factory()->create([
            'name' => 'أ. محمد سامي',
            'role' => UserRole::TEACHER,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);

        TeacherProfile::create([
            'user_id' => $teacher->id,
            'name_ar' => $teacher->name,
        ])->forceFill(['plan_tier' => $plan])->save();

        return $teacher;
    }

    protected function createProStudent(): User
    {
        $student = User::factory()->create([
            'name' => 'طالب متفوق',
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
        ]);

        StudentProfile::create([
            'student_id' => $student->id,
        ]);

        StudentSubscription::create([
            'student_id' => $student->id,
            'plan_tier' => StudentPlanTier::PRO,
            'plan_name_ar' => 'باقة الطالب برو',
            'plan_name_en' => 'Student Pro',
            'billing_period' => BillingPeriod::MONTHLY,
            'amount_egp' => 80,
            'base_amount_egp' => 80,
            'discount_amount_egp' => 0,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'renews_at' => now()->addMonth(),
        ]);

        return $student;
    }

    public function test_teacher_full_chained_pipeline_persists_transcript_chapters_and_concept_graph(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lessons/sample.mp3', 'fake-audio-binary');

        $teacher = $this->createTeacher(TeacherPlanTier::PRO);
        $lesson = Lesson::create([
            'uuid' => (string) Str::uuid(),
            'teacher_id' => $teacher->id,
            'title_ar' => 'البناء الضوئي',
            'subject_ar' => 'الأحياء',
            'grade_ar' => 'الصف الثالث الثانوي',
            'media_mode' => LessonMediaMode::AUDIO->value,
            'media_disk' => 'local',
            'media_path' => 'lessons/sample.mp3',
            'media_original_name' => 'sample.mp3',
            'duration_seconds' => 180,
            'status' => LessonStatus::PUBLISHED->value,
        ]);

        Http::fake([
            '*/api/v1/stt/jobs' => Http::response([
                'job_id' => 'stt-chain-1',
                'status' => 'queued',
                'progress' => 5,
                'stage' => 'queued',
                'model' => 'mohammedaly22/QwenCleo-ASR',
            ], 202),
            '*/api/v1/stt/jobs/stt-chain-1' => Http::response([
                'job_id' => 'stt-chain-1',
                'status' => 'completed',
                'progress' => 100,
                'stage' => 'completed',
                'result' => [
                    'model' => 'QwenCleo-ASR',
                    'device' => 'cuda',
                    'compute_type' => 'bfloat16',
                    'detected_language' => 'ar',
                    'detected_language_name_ar' => 'العربية (مصري + EN)',
                    'detected_language_name_en' => 'Arabic (Egyptian + EN)',
                    'language_probability' => 0.99,
                    'duration_seconds' => 180,
                    'processing_seconds' => 4.2,
                    'full_text' => 'أهلاً بكم النهاردة هنشرح البناء الضوئي في الـ Chloroplast.',
                    'segments' => [
                        [
                            'start_seconds' => 0,
                            'end_seconds' => 45,
                            'timestamp' => '00:00',
                            'speaker' => $teacher->name,
                            'text' => 'أهلاً بكم النهاردة هنشرح Photosynthesis البناء الضوئي.',
                        ],
                        [
                            'start_seconds' => 50,
                            'end_seconds' => 140,
                            'timestamp' => '00:50',
                            'speaker' => $teacher->name,
                            'text' => 'التفاعلات الضوئية في الثايلاكويد تنتج ATP و NADPH.',
                        ],
                    ],
                ],
            ], 200),
            '*/api/v1/analysis/jobs' => Http::response([
                'job_id' => 'llm-chain-1',
                'status' => 'queued',
                'progress' => 6,
                'stage' => 'queued',
                'model' => 'Qwen/Qwen2.5-3B-Instruct',
                'tasks' => ['chapters', 'concept_graph'],
            ], 202),
            '*/api/v1/analysis/jobs/llm-chain-1' => Http::response([
                'job_id' => 'llm-chain-1',
                'status' => 'completed',
                'progress' => 100,
                'stage' => 'completed',
                'result' => [
                    'model' => 'Qwen/Qwen2.5-3B-Instruct',
                    'device' => 'cuda',
                    'quantization' => 'nf4-4bit',
                    'language' => 'ar',
                    'processing_seconds' => 6.1,
                    'chapters' => [
                        ['id' => 'ch-1', 'title_ar' => 'مقدمة البناء الضوئي', 'title_en' => 'Photosynthesis Intro', 'start_seconds' => 0, 'timestamp' => '00:00'],
                        ['id' => 'ch-2', 'title_ar' => 'التفاعلات الضوئية ATP', 'title_en' => 'Light Reactions', 'start_seconds' => 50, 'timestamp' => '00:50'],
                    ],
                    'concept_graph' => [
                        'id' => 'root-1',
                        'label' => 'البناء الضوئي',
                        'labelAr' => 'البناء الضوئي',
                        'labelEn' => 'Photosynthesis',
                        'summaryAr' => 'تحويل الطاقة الضوئية إلى طاقة كيميائية',
                        'startSeconds' => 0,
                        'timestamp' => '00:00',
                        'children' => [
                            [
                                'id' => 'node-2',
                                'label' => 'التفاعلات الضوئية',
                                'labelAr' => 'التفاعلات الضوئية',
                                'labelEn' => 'Light Reactions',
                                'summaryAr' => 'إنتاج ATP و NADPH داخل الثايلاكويد',
                                'startSeconds' => 50,
                                'timestamp' => '00:50',
                                'children' => [],
                            ],
                        ],
                    ],
                    'concepts_count' => 2,
                    'quiz_questions' => [],
                ],
            ], 200),
            '*' => Http::response([], 204),
        ]);

        Sanctum::actingAs($teacher, [TokenType::ACCESS->value]);

        // Step 1: Launch unified pipeline with ALL 3 features selected
        $startRes = $this->postJson("/api/v1/teacher/workspace/lessons/{$lesson->uuid}/ai/process", [
            'features' => [
                'speechToText' => true,
                'chapterIndexing' => true,
                'conceptGraph' => true,
            ],
            'language' => 'auto',
            'force' => true,
        ]);

        $startRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.overallStatus', 'completed')
            ->assertJsonPath('data.overallProgress', 100)
            ->assertJsonPath('data.transcriptCount', 2)
            ->assertJsonPath('data.chaptersCount', 2)
            ->assertJsonPath('data.conceptsCount', 2)
            ->assertJsonPath('data.notebookMindMap.labelAr', 'البناء الضوئي');

        $this->assertDatabaseHas('lesson_chapters', [
            'lesson_id' => $lesson->id,
            'title_ar' => 'التفاعلات الضوئية ATP',
            'start_seconds' => 50,
        ]);

        $this->assertDatabaseHas('lesson_concept_graphs', [
            'lesson_id' => $lesson->id,
            'source' => 'ai',
        ]);
    }

    public function test_teacher_standalone_chapters_and_concept_graph_endpoints(): void
    {
        $teacher = $this->createTeacher(TeacherPlanTier::PRO);
        $lesson = Lesson::create([
            'uuid' => (string) Str::uuid(),
            'teacher_id' => $teacher->id,
            'title_ar' => 'قوانين نيوتن',
            'media_mode' => LessonMediaMode::AUDIO->value,
            'media_disk' => 'local',
            'status' => LessonStatus::PUBLISHED->value,
        ]);

        LessonTranscript::create([
            'lesson_id' => $lesson->id,
            'teacher_id' => $teacher->id,
            'speaker' => $teacher->name,
            'start_seconds' => 0,
            'timestamp_label' => '00:00',
            'text_ar' => 'القانون الأول لنيوتن يصف القصور الذاتي.',
            'text_en' => 'Newton first law describes inertia.',
            'display_order' => 1,
        ]);

        Http::fake([
            '*/api/v1/analysis/jobs' => Http::response([
                'job_id' => 'llm-solo-1',
                'status' => 'queued',
                'progress' => 8,
                'stage' => 'queued',
                'model' => 'Qwen/Qwen2.5-3B-Instruct',
                'tasks' => ['chapters'],
            ], 202),
            '*/api/v1/analysis/jobs/llm-solo-1' => Http::response([
                'job_id' => 'llm-solo-1',
                'status' => 'processing',
                'progress' => 45,
                'stage' => 'generating_chapters',
                'tasks' => ['chapters'],
            ], 200),
        ]);

        Sanctum::actingAs($teacher, [TokenType::ACCESS->value]);

        $res = $this->postJson("/api/v1/teacher/workspace/lessons/{$lesson->uuid}/ai/chapters");
        $res->assertStatus(202)
            ->assertJsonPath('data.activePhase', 'analysis')
            ->assertJsonPath('data.analysisJob.status', 'processing');
    }

    public function test_free_teacher_cannot_access_ai_pipeline_endpoints(): void
    {
        $freeTeacher = $this->createTeacher(TeacherPlanTier::FREE);
        $lesson = Lesson::create([
            'uuid' => (string) Str::uuid(),
            'teacher_id' => $freeTeacher->id,
            'title_ar' => 'حصة مجانية',
            'media_mode' => LessonMediaMode::AUDIO->value,
            'media_disk' => 'local',
            'status' => LessonStatus::PUBLISHED->value,
        ]);

        Sanctum::actingAs($freeTeacher, [TokenType::ACCESS->value]);

        $this->postJson("/api/v1/teacher/workspace/lessons/{$lesson->uuid}/ai/process", [
            'features' => ['chapterIndexing' => true],
        ])->assertStatus(403);

        $this->postJson("/api/v1/teacher/workspace/lessons/{$lesson->uuid}/ai/chapters")
            ->assertStatus(403);

        $this->postJson("/api/v1/teacher/workspace/lessons/{$lesson->uuid}/ai/concept-graph")
            ->assertStatus(403);
    }

    public function test_student_smart_lecture_chains_stt_into_mindmap_topics_and_quiz(): void
    {
        $student = $this->createProStudent();

        Http::fake([
            '*/api/v1/stt/jobs' => Http::response([
                'job_id' => 'std-stt-1',
                'status' => 'queued',
                'progress' => 10,
                'stage' => 'queued',
                'model' => 'QwenCleo-ASR',
            ], 202),
            '*/api/v1/stt/jobs/std-stt-1' => Http::response([
                'job_id' => 'std-stt-1',
                'status' => 'completed',
                'progress' => 100,
                'stage' => 'completed',
                'result' => [
                    'model' => 'QwenCleo-ASR',
                    'device' => 'cuda',
                    'compute_type' => 'bfloat16',
                    'detected_language' => 'ar',
                    'detected_language_name_ar' => 'العربية (مصري + EN)',
                    'detected_language_name_en' => 'Arabic (Egyptian + EN)',
                    'language_probability' => 0.98,
                    'duration_seconds' => 120,
                    'processing_seconds' => 3.5,
                    'full_text' => 'النهاردة بنراجع الكيمياء العضوية والـ Hydrocarbons.',
                    'segments' => [
                        [
                            'start_seconds' => 0,
                            'end_seconds' => 60,
                            'timestamp' => '00:00',
                            'speaker' => 'المحاضر',
                            'text' => 'النهاردة بنراجع الكيمياء العضوية والـ Hydrocarbons.',
                        ],
                    ],
                ],
            ], 200),
            '*/api/v1/analysis/jobs' => Http::response([
                'job_id' => 'std-llm-1',
                'status' => 'queued',
                'progress' => 10,
                'stage' => 'queued',
                'model' => 'Qwen/Qwen2.5-3B-Instruct',
                'tasks' => ['chapters', 'concept_graph', 'quiz', 'summary'],
            ], 202),
            '*/api/v1/analysis/jobs/std-llm-1' => Http::response([
                'job_id' => 'std-llm-1',
                'status' => 'completed',
                'progress' => 100,
                'stage' => 'completed',
                'result' => [
                    'model' => 'Qwen/Qwen2.5-3B-Instruct',
                    'device' => 'cuda',
                    'quantization' => 'nf4-4bit',
                    'language' => 'ar',
                    'processing_seconds' => 5.0,
                    'summary_ar' => 'مراجعة شاملة للكيمياء العضوية والهيدروكربونات.',
                    'chapters' => [
                        ['id' => 'ch-1', 'title_ar' => 'مقدمة الكيمياء العضوية', 'title_en' => 'Organic Chem Intro', 'start_seconds' => 0, 'timestamp' => '00:00'],
                    ],
                    'concept_graph' => [
                        'id' => 'root-1',
                        'label' => 'الكيمياء العضوية',
                        'labelAr' => 'الكيمياء العضوية',
                        'labelEn' => 'Organic Chemistry',
                        'startSeconds' => 0,
                        'timestamp' => '00:00',
                        'children' => [
                            ['id' => 'node-2', 'label' => 'Hydrocarbons', 'labelAr' => 'الهيدروكربونات', 'labelEn' => 'Hydrocarbons', 'startSeconds' => 0, 'timestamp' => '00:00', 'children' => []],
                        ],
                    ],
                    'concepts_count' => 2,
                    'quiz_questions' => [
                        [
                            'id' => 'ai-q-1',
                            'questionAr' => 'ما العناصر الأساسية في الهيدروكربونات؟',
                            'questionEn' => 'What are the core elements in Hydrocarbons?',
                            'optionsAr' => ['الكربون والهيدروجين', 'الحديد والأكسجين', 'الصوديوم والكلور', 'النيتروجين والهيليوم'],
                            'optionsEn' => ['Carbon and Hydrogen', 'Iron and Oxygen', 'Sodium and Chlorine', 'Nitrogen and Helium'],
                            'correctIndex' => 0,
                            'explanationAr' => 'الهيدروكربونات تتكون أساساً من الكربون والهيدروجين.',
                            'explanationEn' => 'Hydrocarbons consist primarily of Carbon and Hydrogen.',
                        ],
                    ],
                ],
            ], 200),
            '*' => Http::response([], 204),
        ]);

        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        $aiCourse = \App\Models\StudentAiCourse::create([
            'student_id' => $student->id,
            'title_ar' => 'الكيمياء العضوية',
        ]);

        $audio = UploadedFile::fake()->create('organic.mp3', 200, 'audio/mpeg');
        $createRes = $this->post('/api/v1/student/converted-lectures', [
            'title_ar' => 'الكيمياء العضوية',
            'ai_course_uuid' => $aiCourse->uuid,
            'outputs' => ['graph', 'transcript', 'topics', 'quiz'],
            'file' => $audio,
        ], ['Accept' => 'application/json', 'Idempotency-Key' => 'std-ai-pipe-1']);

        $createRes->assertStatus(201);
        $uuid = $createRes->json('data.id');
        $this->assertNotEmpty($uuid);

        // Poll status -> completes STT, chains LLM Analysis, persists all 4 outputs!
        $statusRes = $this->getJson("/api/v1/student/converted-lectures/{$uuid}/status");
        $statusRes->assertStatus(200)
            ->assertJsonPath('data.overallStatus', 'completed')
            ->assertJsonPath('data.conceptsCount', 2)
            ->assertJsonPath('data.questionsCount', 1)
            ->assertJsonPath('data.mindmap.labelAr', 'الكيمياء العضوية')
            ->assertJsonPath('data.topics.0.titleAr', 'مقدمة الكيمياء العضوية')
            ->assertJsonPath('data.quizQuestions.0.correctIndex', 0);

        // On-demand AI Quiz regeneration
        $quizRes = $this->postJson("/api/v1/student/converted-lectures/{$uuid}/quiz", [
            'quiz_count' => 5,
        ]);
        $quizRes->assertStatus(202)
            ->assertJsonPath('success', true);
    }

    public function test_teacher_and_student_ai_explanation_and_arabic_proofreading_endpoints(): void
    {
        $teacher = $this->createTeacher(TeacherPlanTier::PRO);
        $lesson = Lesson::create([
            'uuid' => (string) Str::uuid(),
            'teacher_id' => $teacher->id,
            'title_ar' => 'البناء الضوئي',
            'subject_ar' => 'الأحياء',
            'media_mode' => LessonMediaMode::AUDIO->value,
            'media_disk' => 'local',
            'status' => LessonStatus::PUBLISHED->value,
        ]);

        LessonTranscript::create([
            'lesson_id' => $lesson->id,
            'teacher_id' => $teacher->id,
            'speaker' => $teacher->name,
            'start_seconds' => 0,
            'timestamp_label' => '00:00',
            'text_ar' => 'اهلا بيكم النهارده هنشرح البلاستيده الخضرا وانتاج اي تي بي',
            'text_en' => 'اهلا بيكم النهارده هنشرح البلاستيده الخضرا وانتاج اي تي بي',
            'display_order' => 1,
        ]);

        Http::fake([
            '*/api/v1/analysis/jobs' => Http::response([
                'job_id' => 'exp-job-1',
                'status' => 'queued',
                'progress' => 10,
                'stage' => 'queued',
                'model' => 'unsloth/Qwen3-4B-Instruct-2507-bnb-4bit',
                'tasks' => ['polish_transcript', 'explanation'],
            ], 202),
            '*/api/v1/analysis/jobs/exp-job-1' => Http::response([
                'job_id' => 'exp-job-1',
                'status' => 'completed',
                'progress' => 100,
                'stage' => 'completed',
                'result' => [
                    'model' => 'unsloth/Qwen3-4B-Instruct-2507-bnb-4bit',
                    'device' => 'cuda',
                    'quantization' => 'nf4-4bit',
                    'language' => 'ar',
                    'processing_seconds' => 4.2,
                    'polished_segments' => [
                        [
                            'start_seconds' => 0,
                            'end_seconds' => 25,
                            'timestamp' => '00:00',
                            'speaker' => $teacher->name,
                            'text' => 'أهلاً بكم، النهاردة هنشرح البلاستيدة الخضراء وإنتاج ATP.',
                        ],
                    ],
                    'explanation' => [
                        'overviewAr' => 'شرح كامل لآلية عمل البلاستيدة الخضراء وإنتاج الطاقة.',
                        'overviewEn' => 'Complete explanation of chloroplasts and ATP production.',
                        'sections' => [
                            [
                                'id' => 'exp-sec-1',
                                'titleAr' => 'تركيب البلاستيدة الخضراء',
                                'titleEn' => 'Chloroplast Structure',
                                'startSeconds' => 0,
                                'timestamp' => '00:00',
                                'explanationAr' => 'تقوم البلاستيدة الخضراء بامتصاص الضوء وتحويله إلى طاقة كيميائية ATP.',
                                'explanationEn' => 'Chloroplasts absorb light and convert it into ATP chemical energy.',
                                'keyPointsAr' => ['تمتص الضوء عبر الكلوروفيل', 'تنتج جزيئات الطاقة ATP'],
                                'keyPointsEn' => ['Absorbs light via chlorophyll'],
                                'exampleOrAnalogyAr' => 'تشبه محطة طاقة شمسية داخل الخلية النباتية.',
                            ],
                        ],
                        'keyTerms' => [
                            [
                                'termAr' => 'البلاستيدة الخضراء',
                                'termEn' => 'Chloroplast',
                                'meaningAr' => 'العضية المسؤولة عن عملية البناء الضوئي في النبات.',
                            ],
                        ],
                        'examTipsAr' => ['احفظ نواتج التفاعلات الضوئية بدقة: ATP و NADPH والأكسجين.'],
                        'takeawaySummaryAr' => 'البلاستيدة تحول الطاقة الضوئية إلى طاقة كيميائية مخزنة.',
                    ],
                ],
            ], 200),
            '*' => Http::response([], 204),
        ]);

        Sanctum::actingAs($teacher, [TokenType::ACCESS->value]);

        // Trigger Teacher AI Explanation + Arabic Proofreading
        $explainRes = $this->postJson("/api/v1/teacher/workspace/lessons/{$lesson->uuid}/ai/explain", [
            'polish_transcript' => true,
        ]);
        $explainRes->assertStatus(202)
            ->assertJsonPath('data.overallStatus', 'completed')
            ->assertJsonPath('data.transcript.0.textAr', 'أهلاً بكم، النهاردة هنشرح البلاستيدة الخضراء وإنتاج ATP.')
            ->assertJsonPath('data.aiExplanation.overviewAr', 'شرح كامل لآلية عمل البلاستيدة الخضراء وإنتاج الطاقة.')
            ->assertJsonPath('data.aiExplanation.sections.0.titleAr', 'تركيب البلاستيدة الخضراء')
            ->assertJsonPath('data.aiExplanation.keyTerms.0.termEn', 'Chloroplast');

        // Also verify persisted on lesson model
        $lesson->refresh();
        $this->assertNotNull($lesson->ai_explanation);
        $this->assertSame('تركيب البلاستيدة الخضراء', $lesson->ai_explanation['sections'][0]['titleAr']);

        // Student converted lecture on-demand explain endpoint
        $student = $this->createProStudent();
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        $lecture = StudentConvertedLecture::create([
            'student_id' => $student->id,
            'title_ar' => 'البناء الضوئي للطالب',
            'outputs' => ['transcript'],
            'transcript' => [
                [
                    'id' => (string) Str::uuid(),
                    'speaker' => 'المحاضر',
                    'startSeconds' => 0,
                    'endSeconds' => 25,
                    'timestamp' => '00:00',
                    'text' => 'اهلا بيكم النهارده هنشرح البلاستيده الخضرا وانتاج اي تي بي',
                    'textAr' => 'اهلا بيكم النهارده هنشرح البلاستيده الخضرا وانتاج اي تي بي',
                ],
            ],
        ]);

        $stdExplain = $this->postJson("/api/v1/student/converted-lectures/{$lecture->uuid}/explain");
        $stdExplain->assertStatus(202);

        $stdStatus = $this->getJson("/api/v1/student/converted-lectures/{$lecture->uuid}/status");
        $stdStatus->assertOk()
            ->assertJsonPath('data.transcript.0.textAr', 'أهلاً بكم، النهاردة هنشرح البلاستيدة الخضراء وإنتاج ATP.')
            ->assertJsonPath('data.aiExplanation.sections.0.titleAr', 'تركيب البلاستيدة الخضراء');
    }

    public function test_explanation_language_modes_ar_mix_en_end_to_end(): void
    {
        $student = $this->createProStudent();
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        $lecture = StudentConvertedLecture::create([
            'student_id' => $student->id,
            'title_ar' => 'شرح قواعد اللغة الإنجليزية',
            'outputs' => ['transcript'],
            'transcript' => [
                [
                    'id' => (string) Str::uuid(),
                    'speaker' => 'المحاضر',
                    'startSeconds' => 0,
                    'endSeconds' => 30,
                    'timestamp' => '00:00',
                    'text' => 'النهاردة هنشرح قاعدة Present Perfect مع have و has والـ Past Participle.',
                    'textAr' => 'النهاردة هنشرح قاعدة Present Perfect مع have و has والـ Past Participle.',
                ],
            ],
        ]);

        $capturedModes = [];
        Http::fake([
            '*/api/v1/analysis/jobs' => function (Request $request) use (&$capturedModes) {
                $mode = $request['explanation_language'] ?? 'missing';
                $capturedModes[] = $mode;

                return Http::response([
                    'job_id' => 'lang-job-'.$mode,
                    'status' => 'queued',
                    'progress' => 10,
                    'stage' => 'queued',
                    'model' => 'Gemini',
                    'tasks' => ['explanation'],
                ], 202);
            },
            '*/api/v1/analysis/jobs/lang-job-ar' => Http::response([
                'job_id' => 'lang-job-ar',
                'status' => 'completed',
                'progress' => 100,
                'stage' => 'completed',
                'result' => [
                    'model' => 'Gemini',
                    'device' => 'cloud',
                    'quantization' => 'free-cloud-router',
                    'language' => 'ar',
                    'language_mode' => 'ar',
                    'processing_seconds' => 1.0,
                    'explanation' => [
                        'languageMode' => 'ar',
                        'overviewAr' => 'شرح كامل بالعربية الخالصة لزمن المضارع التام.',
                        'overviewEn' => 'شرح كامل بالعربية الخالصة لزمن المضارع التام.',
                        'sections' => [
                            [
                                'id' => 'exp-sec-1',
                                'titleAr' => 'تكوين المضارع التام',
                                'titleEn' => 'تكوين المضارع التام',
                                'startSeconds' => 0,
                                'timestamp' => '00:00',
                                'explanationAr' => 'يتكون الزمن من الفعل المساعد والتصريف الثالث.',
                                'explanationEn' => 'يتكون الزمن من الفعل المساعد والتصريف الثالث.',
                                'keyPointsAr' => ['يربط الماضي بالحاضر'],
                                'keyPointsEn' => ['يربط الماضي بالحاضر'],
                            ],
                        ],
                        'keyTerms' => [
                            ['termAr' => 'المضارع التام', 'termEn' => 'Present Perfect', 'meaningAr' => 'زمن يربط الماضي بالحاضر'],
                        ],
                    ],
                ],
            ], 200),
            '*/api/v1/analysis/jobs/lang-job-en' => Http::response([
                'job_id' => 'lang-job-en',
                'status' => 'completed',
                'progress' => 100,
                'stage' => 'completed',
                'result' => [
                    'model' => 'Gemini',
                    'device' => 'cloud',
                    'quantization' => 'free-cloud-router',
                    'language' => 'en',
                    'language_mode' => 'en',
                    'processing_seconds' => 1.0,
                    'summary_en' => 'Complete English explanation of Present Perfect.',
                    'explanation' => [
                        'languageMode' => 'en',
                        'overviewEn' => 'Complete English explanation of Present Perfect.',
                        'sections' => [
                            [
                                'id' => 'exp-sec-1',
                                'titleEn' => 'Present Perfect Structure',
                                'startSeconds' => 0,
                                'timestamp' => '00:00',
                                'explanationEn' => 'Use have/has plus the past participle.',
                                'keyPointsEn' => ['Subject + have/has + V3'],
                            ],
                        ],
                        'keyTerms' => [
                            ['termEn' => 'Present Perfect', 'meaningEn' => 'Connects past actions to the present.'],
                        ],
                    ],
                ],
            ], 200),
            '*' => Http::response(null, 204),
        ]);

        // 1. Switch to Pure Arabic ('ar') -> verifies termEn is stripped & languageMode='ar'
        $this->postJson("/api/v1/student/converted-lectures/{$lecture->uuid}/explain", [
            'language_mode' => 'ar',
            'polish_transcript' => false,
        ])->assertStatus(202);

        $this->getJson("/api/v1/student/converted-lectures/{$lecture->uuid}/status")
            ->assertOk()
            ->assertJsonPath('data.aiExplanation.languageMode', 'ar')
            ->assertJsonPath('data.aiExplanation.keyTerms.0.termAr', 'المضارع التام')
            ->assertJsonPath('data.aiExplanation.keyTerms.0.termEn', null);

        // 2. Switch to Pure English ('en') -> verifies English-only payload persists cleanly
        $this->postJson("/api/v1/student/converted-lectures/{$lecture->uuid}/explain", [
            'language_mode' => 'en',
            'polish_transcript' => false,
        ])->assertStatus(202);

        $this->getJson("/api/v1/student/converted-lectures/{$lecture->uuid}/status")
            ->assertOk()
            ->assertJsonPath('data.aiExplanation.languageMode', 'en')
            ->assertJsonPath('data.aiExplanation.overviewEn', 'Complete English explanation of Present Perfect.')
            ->assertJsonPath('data.aiExplanation.sections.0.titleEn', 'Present Perfect Structure')
            ->assertJsonPath('data.summaryAr', 'Complete English explanation of Present Perfect.');

        $this->assertSame(['ar', 'en'], $capturedModes);
    }
}
