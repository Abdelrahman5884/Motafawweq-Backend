<?php

namespace Tests\Feature\Student;

use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\Ministry\Prep3Term2ScienceCatalog;
use App\Support\MinistryCurriculumCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Prep3Term2ScienceCurriculumTest extends TestCase
{
    use RefreshDatabase;

    protected function createPrep3Student(): User
    {
        $student = User::factory()->create([
            'name' => 'مريم خالد',
            'email' => 'prep3.science.'.random_int(1000, 9999).'@motafawweq.me',
            'phone' => '011'.random_int(10000000, 99999999),
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
            'student_code' => 'P3S-'.random_int(100000, 999999),
        ]);

        StudentProfile::create([
            'student_id' => $student->id,
            'stage' => 'stage-prep',
            'grade_ar' => 'الصف الثالث الإعدادي',
            'track_ar' => 'عام',
        ]);

        return $student;
    }

    public function test_prep3_term2_science_catalog_has_all_12_lessons_with_verified_videos_mindmaps_and_30_questions_each(): void
    {
        $curriculum = Prep3Term2ScienceCatalog::curriculum();

        $this->assertSame('moe-prep3-t2-sci', $curriculum['code']);
        $this->assertSame('العلوم', $curriculum['titleAr']);
        $this->assertSame('الصف الثالث الإعدادي', $curriculum['gradeAr']);
        $this->assertSame('second', $curriculum['term']);
        $this->assertSame('https://ellibrary.moe.gov.eg/books/Books-Preparatory/', $curriculum['textbookUrl']);
        $this->assertNotEmpty($curriculum['externalBooks'] ?? []);
        $this->assertCount(4, $curriculum['units']);

        $allLessons = [];
        foreach ($curriculum['units'] as $unit) {
            foreach ($unit['lessons'] as $lesson) {
                $allLessons[] = $lesson;
            }
        }

        $this->assertCount(12, $allLessons, 'Expected all 12 official Term 2 Science lessons.');

        $seenLessonIds = [];
        $seenExamCodes = [];
        $seenYoutubeIds = [];

        foreach ($allLessons as $lesson) {
            $id = (string) $lesson['id'];
            $examCode = (string) $lesson['examCode'];
            $ytId = (string) $lesson['youtubeId'];

            $this->assertNotContains($id, $seenLessonIds, "Duplicate lesson id: {$id}");
            $seenLessonIds[] = $id;

            $this->assertMatchesRegularExpression('/^[a-z0-9\-]+$/', $examCode, "Invalid exam code: {$examCode}");
            $this->assertNotContains($examCode, $seenExamCodes, "Duplicate exam code: {$examCode}");
            $seenExamCodes[] = $examCode;

            $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{11}$/', $ytId, "Invalid YouTube ID for {$id}: {$ytId}");
            $this->assertNotContains($ytId, $seenYoutubeIds, "Duplicate YouTube ID: {$ytId}");
            $seenYoutubeIds[] = $ytId;

            $this->assertGreaterThanOrEqual(1000, mb_strlen((string) $lesson['contentAr']), "Explanation too short for {$id}");

            $mindmap = $lesson['mindmap'] ?? null;
            $this->assertIsArray($mindmap, "Missing mindmap for {$id}");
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
            $this->assertGreaterThanOrEqual(14, $nodeCount, "Mindmap for {$id} should have >= 14 nodes.");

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
                $this->assertNotContains($normText, $seenQuestionTexts, "Duplicate question text in {$examCode}");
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

        $compExam = MinistryCurriculumCatalog::findExam(Prep3Term2ScienceCatalog::COMPREHENSIVE_EXAM_CODE);
        $this->assertNotNull($compExam);
        $this->assertCount(30, $compExam['questions']);
    }

    public function test_prep3_student_can_browse_term2_science_and_complete_30_question_lesson_exam(): void
    {
        $student = $this->createPrep3Student();
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        $res = $this->getJson('/api/v1/student/ministry/curricula')
            ->assertOk()
            ->assertJsonPath('data.selectedGradeAr', 'الصف الثالث الإعدادي');

        $science = collect($res->json('data.items'))->firstWhere('code', 'moe-prep3-t2-sci');
        $this->assertNotNull($science);
        $this->assertSame('العلوم', $science['titleAr']);
        $this->assertSame('second', $science['term']);
        $this->assertSame(4, $science['unitsCount']);
        $this->assertSame(12, $science['lessonsCount']);
        $this->assertSame(12, $science['mindmapsCount']);
        $this->assertSame(12, $science['lessonExamsCount']);
        $this->assertNotEmpty($science['externalBooks']);

        // Start lesson 1 exam
        $this->postJson('/api/v1/student/ministry/exams/moe-p3-t2-sci-s01/start')
            ->assertOk()
            ->assertJsonPath('data.examId', 'moe-p3-t2-sci-s01')
            ->assertJsonCount(30, 'data.questions');

        $examDef = MinistryCurriculumCatalog::findExam('moe-p3-t2-sci-s01');
        $answersPayload = array_map(function (array $q): array {
            if (($q['type'] ?? 'mcq') === 'true_false') {
                return ['questionUuid' => $q['id'], 'selectedBool' => (bool) $q['correctBool']];
            }

            return ['questionUuid' => $q['id'], 'selectedIndex' => (int) $q['correctIndex']];
        }, $examDef['questions']);

        $this->postJson('/api/v1/student/ministry/exams/moe-p3-t2-sci-s01/submit', [
            'tabSwitchesCount' => 0,
            'answers' => $answersPayload,
        ])->assertCreated()
            ->assertJsonPath('data.score', 30)
            ->assertJsonPath('data.fullMark', 30)
            ->assertJsonPath('data.percentage', 100)
            ->assertJsonPath('data.isFullMark', true);
    }
}
