<?php

namespace Tests\Feature\Student;

use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MinistryCurriculum;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\Ministry\Prep3Term2ArabicCatalog;
use App\Support\MinistryCurriculumCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Prep3Term2ArabicCurriculumTest extends TestCase
{
    use RefreshDatabase;

    protected function createPrep3Student(): User
    {
        $student = User::factory()->create([
            'name' => 'أحمد محمود',
            'email' => 'prep3.arabic.'.random_int(1000, 9999).'@motafawweq.me',
            'phone' => '010'.random_int(10000000, 99999999),
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
            'student_code' => 'P3-'.random_int(100000, 999999),
        ]);

        StudentProfile::create([
            'student_id' => $student->id,
            'stage' => 'stage-prep',
            'grade_ar' => 'الصف الثالث الإعدادي',
            'track_ar' => 'عام',
        ]);

        return $student;
    }

    public function test_prep3_term2_arabic_catalog_has_all_23_lessons_with_verified_videos_mindmaps_and_30_questions_each(): void
    {
        $curriculum = Prep3Term2ArabicCatalog::curriculum();

        $this->assertSame('moe-prep3-t2-ar', $curriculum['code']);
        $this->assertSame('اللغة العربية', $curriculum['titleAr']);
        $this->assertSame('الصف الثالث الإعدادي', $curriculum['gradeAr']);
        $this->assertSame('second', $curriculum['term']);
        $this->assertSame('https://ellibrary.moe.gov.eg/books/Books-Preparatory/', $curriculum['textbookUrl']);
        $this->assertNotEmpty($curriculum['externalBooks'] ?? []);
        $this->assertCount(5, $curriculum['units']);

        $allLessons = [];
        foreach ($curriculum['units'] as $unit) {
            foreach ($unit['lessons'] as $lesson) {
                $allLessons[] = $lesson;
            }
        }

        $this->assertCount(23, $allLessons, 'Expected all 23 official Term 2 Arabic lessons.');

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

            $this->assertGreaterThanOrEqual(600, mb_strlen((string) $lesson['contentAr']), "Explanation too short for {$id}");

            // MindMap structure check (NotebookMindMapCanvas compatible)
            $mindmap = $lesson['mindmap'] ?? null;
            $this->assertIsArray($mindmap, "Missing mindmap for {$id}");
            $this->assertNotEmpty($mindmap['id'] ?? '');
            $this->assertNotEmpty($mindmap['labelAr'] ?? '');
            $this->assertNotEmpty($mindmap['summaryAr'] ?? '');
            $this->assertGreaterThanOrEqual(4, count($mindmap['children'] ?? []), "Mindmap needs at least 4 main branches for {$id}");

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
            $this->assertGreaterThanOrEqual(12, $nodeCount, "Mindmap for {$id} should have at least 12 nodes.");

            // Linked 30-question exam validation
            $exam = MinistryCurriculumCatalog::findExam($examCode);
            $this->assertNotNull($exam, "Exam {$examCode} not registered in MinistryCurriculumCatalog.");
            $questions = $exam['questions'] ?? [];
            $this->assertCount(30, $questions, "Lesson exam {$examCode} must have exactly 30 questions.");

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

                if (($q['type'] ?? 'mcq') === 'true_false') {
                    $this->assertIsBool($q['correctBool'] ?? null, "Missing boolean correctBool on {$q['id']}");
                } else {
                    $options = $q['optionsAr'] ?? [];
                    $this->assertCount(4, $options, "MCQ {$q['id']} must have 4 options.");
                    $this->assertCount(4, array_unique($options), "MCQ {$q['id']} has duplicate options.");
                    $this->assertGreaterThanOrEqual(0, (int) $q['correctIndex']);
                    $this->assertLessThan(4, (int) $q['correctIndex']);
                }
            }
        }

        // Comprehensive Term 2 exam also exists with 30 questions
        $compExam = MinistryCurriculumCatalog::findExam(Prep3Term2ArabicCatalog::COMPREHENSIVE_EXAM_CODE);
        $this->assertNotNull($compExam);
        $this->assertCount(30, $compExam['questions']);
    }

    public function test_prep3_student_can_browse_term2_arabic_curriculum_and_take_any_30_question_lesson_exam(): void
    {
        $student = $this->createPrep3Student();
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        // 1. Fetch Prep 3 curricula
        $res = $this->getJson('/api/v1/student/ministry/curricula')
            ->assertOk()
            ->assertJsonPath('data.selectedGradeAr', 'الصف الثالث الإعدادي');

        $arabic = collect($res->json('data.items'))->firstWhere('code', 'moe-prep3-t2-ar');
        $this->assertNotNull($arabic);
        $this->assertSame('second', $arabic['term']);
        $this->assertSame(5, $arabic['unitsCount']);
        $this->assertSame(23, $arabic['lessonsCount']);
        $this->assertSame(23, $arabic['mindmapsCount']);
        $this->assertSame(23, $arabic['lessonExamsCount']);

        $firstLesson = $arabic['units'][0]['lessons'][0];
        $this->assertSame('moe-p3-t2-ar-l01', $firstLesson['examCode']);
        $this->assertSame(30, $firstLesson['examQuestionsCount']);
        $this->assertIsArray($firstLesson['mindmap']);

        // 2. Start Lesson 1's 30-question exam -> no answer leakage
        $startRes = $this->postJson('/api/v1/student/ministry/exams/moe-p3-t2-ar-l01/start')
            ->assertOk()
            ->assertJsonPath('data.examId', 'moe-p3-t2-ar-l01')
            ->assertJsonCount(30, 'data.questions');

        $this->assertArrayNotHasKey('correctIndex', $startRes->json('data.questions.0'));
        $this->assertArrayNotHasKey('explanationAr', $startRes->json('data.questions.0'));

        // 3. Submit all 30 correct answers dynamically
        $examDef = MinistryCurriculumCatalog::findExam('moe-p3-t2-ar-l01');
        $answersPayload = array_map(function (array $q): array {
            if (($q['type'] ?? 'mcq') === 'true_false') {
                return ['questionUuid' => $q['id'], 'selectedBool' => (bool) $q['correctBool']];
            }

            return ['questionUuid' => $q['id'], 'selectedIndex' => (int) $q['correctIndex']];
        }, $examDef['questions']);

        $this->postJson('/api/v1/student/ministry/exams/moe-p3-t2-ar-l01/submit', [
            'tabSwitchesCount' => 0,
            'answers' => $answersPayload,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'graded')
            ->assertJsonPath('data.score', 30)
            ->assertJsonPath('data.fullMark', 30)
            ->assertJsonPath('data.percentage', 100)
            ->assertJsonPath('data.isPassed', true)
            ->assertJsonPath('data.isFullMark', true)
            ->assertJsonCount(30, 'data.review');

        // 4. Reload curricula -> lesson 1 now shows examBestPercentage = 100 & examPassed = true
        $afterRes = $this->getJson('/api/v1/student/ministry/curricula')->assertOk();
        $arabicAfter = collect($afterRes->json('data.items'))->firstWhere('code', 'moe-prep3-t2-ar');
        $lessonAfter = $arabicAfter['units'][0]['lessons'][0];
        $this->assertSame(100, (int) $lessonAfter['examBestPercentage']);
        $this->assertTrue($lessonAfter['examPassed']);
    }

    public function test_sync_ministry_catalog_command_upserts_prep3_arabic_idempotently(): void
    {
        // Pre-seed another row so ensureCatalogSeeded() wouldn't run
        MinistryCurriculum::create([
            'code' => 'moe-prep3-sci',
            'title_ar' => 'العلوم — الصف الثالث الإعدادي',
            'subject_ar' => 'العلوم',
            'grade_ar' => 'الصف الثالث الإعدادي',
            'stage' => 'stage-prep',
            'term' => 'full_year',
            'tracks' => ['عام'],
            'units' => [],
            'is_published' => true,
            'sort_order' => 140,
        ]);

        $this->artisan('ministry:sync-catalog', ['--code' => 'moe-prep3-t2-ar'])
            ->assertSuccessful();

        $this->assertDatabaseHas('ministry_curricula', [
            'code' => 'moe-prep3-t2-ar',
            'grade_ar' => 'الصف الثالث الإعدادي',
            'term' => 'second',
            'is_published' => true,
        ]);

        // Re-running updates idempotently without duplicating rows
        $this->artisan('ministry:sync-catalog', ['--code' => 'moe-prep3-t2-ar'])
            ->assertSuccessful();

        $this->assertSame(1, MinistryCurriculum::where('code', 'moe-prep3-t2-ar')->count());
    }
}
