<?php

namespace Tests\Feature\Student;

use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MinistryCurriculum;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\Ministry\Sec3ArabicCatalog;
use App\Support\MinistryCurriculumCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Sec3ArabicCurriculumTest extends TestCase
{
    use RefreshDatabase;

    protected function createSec3Student(): User
    {
        $student = User::factory()->create([
            'name' => 'يوسف طارق',
            'email' => 'sec3.arabic.'.random_int(1000, 9999).'@motafawweq.me',
            'phone' => '010'.random_int(10000000, 99999999),
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
            'student_code' => 'S3-'.random_int(100000, 999999),
        ]);

        StudentProfile::create([
            'student_id' => $student->id,
            'stage' => 'stage-thanawya',
            'grade_ar' => 'الصف الثالث الثانوي',
            'track_ar' => 'علمي علوم',
        ]);

        return $student;
    }

    public function test_sec3_arabic_catalog_has_7_units_26_lessons_mindmaps_and_mcq_plus_essay_exams(): void
    {
        $curriculum = Sec3ArabicCatalog::curriculum();

        $this->assertSame('moe-sec3-ar', $curriculum['code']);
        $this->assertSame('اللغة العربية', $curriculum['titleAr']);
        $this->assertSame('الصف الثالث الثانوي', $curriculum['gradeAr']);
        $this->assertSame('full_year', $curriculum['term']);
        $this->assertSame('https://ellibrary.moe.gov.eg/books/Books-sec/', $curriculum['textbookUrl']);
        $this->assertNotEmpty($curriculum['externalBooks'] ?? []);
        $this->assertCount(7, $curriculum['units']);

        $allLessons = [];
        foreach ($curriculum['units'] as $unit) {
            foreach ($unit['lessons'] as $lesson) {
                $allLessons[] = $lesson;
            }
        }

        $this->assertCount(26, $allLessons, 'Expected all 26 Thanawya Amma Arabic lessons.');

        $seenLessonIds = [];
        $seenExamCodes = [];
        $seenYoutubeIds = [];

        foreach ($allLessons as $lesson) {
            $id = (string) $lesson['id'];
            $examCode = (string) $lesson['examCode'];
            $ytId = (string) $lesson['youtubeId'];

            $this->assertNotContains($id, $seenLessonIds, "Duplicate lesson id: {$id}");
            $seenLessonIds[] = $id;

            $this->assertMatchesRegularExpression('/^[a-z0-9\-]+$/', $examCode, "Invalid exam code format: {$examCode}");
            $this->assertNotContains($examCode, $seenExamCodes, "Duplicate exam code: {$examCode}");
            $seenExamCodes[] = $examCode;

            $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{11}$/', $ytId, "Invalid YouTube ID for {$id}: {$ytId}");
            $this->assertNotContains($ytId, $seenYoutubeIds, "Duplicate YouTube ID: {$ytId}");
            $seenYoutubeIds[] = $ytId;

            $this->assertGreaterThanOrEqual(800, mb_strlen((string) $lesson['contentAr']), "Explanation too short for {$id}");

            // MindMap structure check
            $mindmap = $lesson['mindmap'] ?? null;
            $this->assertIsArray($mindmap, "Missing mindmap for {$id}");
            $this->assertNotEmpty($mindmap['id'] ?? '');
            $this->assertNotEmpty($mindmap['labelAr'] ?? '');
            $this->assertNotEmpty($mindmap['summaryAr'] ?? '');
            $this->assertGreaterThanOrEqual(4, count($mindmap['children'] ?? []), "Mindmap needs >= 4 branches for {$id}");

            $nodeCount = 1;
            $seenNodeIds = [$mindmap['id']];
            $countNodes = function (array $children) use (&$nodeCount, &$seenNodeIds, &$countNodes, $id): void {
                foreach ($children as $child) {
                    $nodeCount++;
                    $this->assertNotEmpty($child['id'] ?? '', "Empty mindmap node id in {$id}");
                    $this->assertNotContains($child['id'], $seenNodeIds, "Duplicate mindmap node id {$child['id']} in {$id}");
                    $seenNodeIds[] = $child['id'];
                    $this->assertNotEmpty($child['labelAr'] ?? '', "Empty mindmap label in {$id}");
                    $this->assertNotEmpty($child['summaryAr'] ?? '', "Empty mindmap summary in {$id}");
                    if (! empty($child['children'])) {
                        $countNodes($child['children']);
                    }
                }
            };
            $countNodes($mindmap['children']);
            $this->assertGreaterThanOrEqual(12, $nodeCount, "Mindmap for {$id} should have >= 12 nodes.");

            // Linked 20-question New-System exam validation (17 MCQ + 3 Essay)
            $exam = MinistryCurriculumCatalog::findExam($examCode);
            $this->assertNotNull($exam, "Exam {$examCode} not registered in MinistryCurriculumCatalog.");
            $questions = $exam['questions'] ?? [];
            $this->assertCount(20, $questions, "Lesson exam {$examCode} must have exactly 20 questions.");

            $mcqCount = 0;
            $essayCount = 0;
            $seenQuestionIds = [];
            $seenQuestionTexts = [];

            foreach ($questions as $idx => $q) {
                $this->assertSame($idx + 1, (int) $q['questionNumber'], "Question numbering mismatch in {$examCode}");
                $this->assertNotContains($q['id'], $seenQuestionIds, "Duplicate question id {$q['id']}");
                $seenQuestionIds[] = $q['id'];

                $normText = mb_strtolower(trim((string) $q['questionAr']));
                $this->assertNotContains($normText, $seenQuestionTexts, "Duplicate question text in {$examCode}: {$q['questionAr']}");
                $seenQuestionTexts[] = $normText;

                $this->assertNotEmpty($q['explanationAr'] ?? '', "Missing explanationAr on {$q['id']}");

                $type = (string) ($q['type'] ?? 'mcq');
                if ($type === 'essay') {
                    $essayCount++;
                    $this->assertNotEmpty($q['modelAnswerAr'] ?? '', "Missing modelAnswerAr on essay {$q['id']}");
                    $this->assertNotEmpty($q['rubricPointsAr'] ?? [], "Missing rubricPointsAr on essay {$q['id']}");
                } else {
                    $mcqCount++;
                    $options = $q['optionsAr'] ?? [];
                    $this->assertCount(4, $options, "MCQ {$q['id']} must have 4 options.");
                    $this->assertCount(4, array_unique($options), "MCQ {$q['id']} has duplicate options.");
                    $this->assertGreaterThanOrEqual(0, (int) $q['correctIndex']);
                    $this->assertLessThan(4, (int) $q['correctIndex']);
                }
            }

            $this->assertSame(17, $mcqCount, "Lesson exam {$examCode} must have 17 MCQ questions.");
            $this->assertSame(3, $essayCount, "Lesson exam {$examCode} must have 3 Essay questions.");
        }

        // Comprehensive exam exists with 35 questions (30 MCQ + 5 Essay)
        $compExam = MinistryCurriculumCatalog::findExam(Sec3ArabicCatalog::COMPREHENSIVE_EXAM_CODE);
        $this->assertNotNull($compExam);
        $this->assertCount(35, $compExam['questions']);
        $compEssays = array_filter($compExam['questions'], fn (array $q) => ($q['type'] ?? 'mcq') === 'essay');
        $this->assertCount(5, $compEssays);
    }

    public function test_sec3_student_can_browse_arabic_curriculum_and_submit_mcq_plus_essay_lesson_exam(): void
    {
        $student = $this->createSec3Student();
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        // 1. Fetch 3rd Secondary curricula
        $res = $this->getJson('/api/v1/student/ministry/curricula')
            ->assertOk()
            ->assertJsonPath('data.selectedGradeAr', 'الصف الثالث الثانوي');

        $arabic = collect($res->json('data.items'))->firstWhere('code', 'moe-sec3-ar');
        $this->assertNotNull($arabic);
        $this->assertSame(7, $arabic['unitsCount']);
        $this->assertSame(26, $arabic['lessonsCount']);
        $this->assertSame(26, $arabic['mindmapsCount']);
        $this->assertSame(26, $arabic['lessonExamsCount']);

        $firstLesson = $arabic['units'][0]['lessons'][0];
        $this->assertSame('moe-s3-ar-l01', $firstLesson['examCode']);
        $this->assertSame(20, $firstLesson['examQuestionsCount']);
        $this->assertSame(17, $firstLesson['examMcqCount']);
        $this->assertSame(3, $firstLesson['examEssayCount']);

        // 2. Start Lesson 1's exam -> no correct answers or model answers leaked
        $startRes = $this->postJson('/api/v1/student/ministry/exams/moe-s3-ar-l01/start')
            ->assertOk()
            ->assertJsonPath('data.examId', 'moe-s3-ar-l01')
            ->assertJsonCount(20, 'data.questions');

        $this->assertArrayNotHasKey('correctIndex', $startRes->json('data.questions.0'));
        $this->assertArrayNotHasKey('modelAnswerAr', $startRes->json('data.questions.19'));
        $this->assertArrayNotHasKey('explanationAr', $startRes->json('data.questions.19'));

        // 3. Submit all 17 MCQ + 3 Essay answers (using model answers for essays to verify full rubric evaluation)
        $examDef = MinistryCurriculumCatalog::findExam('moe-s3-ar-l01');
        $answersPayload = array_map(function (array $q): array {
            if (($q['type'] ?? 'mcq') === 'essay') {
                return [
                    'questionUuid' => $q['id'],
                    'essayAnswerText' => (string) $q['modelAnswerAr'],
                ];
            }

            return [
                'questionUuid' => $q['id'],
                'selectedIndex' => (int) $q['correctIndex'],
            ];
        }, $examDef['questions']);

        $submitRes = $this->postJson('/api/v1/student/ministry/exams/moe-s3-ar-l01/submit', [
            'tabSwitchesCount' => 0,
            'answers' => $answersPayload,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'graded')
            ->assertJsonPath('data.isPendingManualGrading', false)
            ->assertJsonPath('data.essayCount', 3)
            ->assertJsonPath('data.isPassed', true)
            ->assertJsonPath('data.isFullMark', true)
            ->assertJsonCount(20, 'data.review');

        // Verify essay review includes student text, modelAnswerAr, rubricPointsAr & auto-evaluation comment
        $essayReview = $submitRes->json('data.review.19');
        $this->assertSame('essay', $essayReview['type']);
        $this->assertNotEmpty($essayReview['essayAnswerText']);
        $this->assertNotEmpty($essayReview['modelAnswerAr']);
        $this->assertNotEmpty($essayReview['rubricPointsAr']);
        $this->assertNotEmpty($essayReview['teacherComment']);
        $this->assertTrue($essayReview['isCorrect']);
    }

    public function test_sync_ministry_catalog_command_upserts_sec3_arabic_idempotently(): void
    {
        $this->artisan('ministry:sync-catalog', ['--code' => 'moe-sec3-ar'])
            ->assertSuccessful();

        $this->assertDatabaseHas('ministry_curricula', [
            'code' => 'moe-sec3-ar',
            'grade_ar' => 'الصف الثالث الثانوي',
            'is_published' => true,
        ]);

        $this->artisan('ministry:sync-catalog', ['--code' => 'moe-sec3-ar'])
            ->assertSuccessful();

        $this->assertSame(1, MinistryCurriculum::where('code', 'moe-sec3-ar')->count());
    }
}
