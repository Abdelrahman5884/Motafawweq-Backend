<?php

namespace Tests\Feature\Student;

use App\Enums\TokenType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MinistryCurriculum;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\Ministry\Sec3ChemistryCatalog;
use App\Support\MinistryCurriculumCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Sec3ChemistryCurriculumTest extends TestCase
{
    use RefreshDatabase;

    protected function createSec3ScienceStudent(): User
    {
        $student = User::factory()->create([
            'name' => 'أحمد حسام',
            'email' => 'sec3.chem.'.random_int(1000, 9999).'@motafawweq.me',
            'phone' => '010'.random_int(10000000, 99999999),
            'role' => UserRole::STUDENT,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
            'student_code' => 'S3C-'.random_int(100000, 999999),
        ]);

        StudentProfile::create([
            'student_id' => $student->id,
            'stage' => 'stage-thanawya',
            'grade_ar' => 'الصف الثالث الثانوي',
            'track_ar' => 'علمي علوم',
        ]);

        return $student;
    }

    public function test_sec3_chemistry_catalog_has_6_units_36_lessons_mindmaps_25q_lesson_exams_and_7_official_60mark_exams(): void
    {
        $curriculum = Sec3ChemistryCatalog::curriculum();

        $this->assertSame('moe-sec3-chem', $curriculum['code']);
        $this->assertSame('الكيمياء', $curriculum['titleAr']);
        $this->assertSame('الصف الثالث الثانوي', $curriculum['gradeAr']);
        $this->assertSame('full_year', $curriculum['term']);
        $this->assertSame('https://ellibrary.moe.gov.eg/books/Books-sec/', $curriculum['textbookUrl']);
        $this->assertGreaterThanOrEqual(5, count($curriculum['externalBooks'] ?? []));
        $this->assertCount(6, $curriculum['units']);

        $allLessons = [];
        foreach ($curriculum['units'] as $unit) {
            foreach ($unit['lessons'] as $lesson) {
                $allLessons[] = $lesson;
            }
        }

        $this->assertCount(36, $allLessons, 'Expected all 36 unabridged Thanawya Amma Chemistry lessons.');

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

            $this->assertGreaterThanOrEqual(1000, mb_strlen((string) $lesson['contentAr']), "Explanation too short for {$id}");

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

            // Linked 25-question New-System exam validation (21 MCQ + 4 Essay)
            $exam = MinistryCurriculumCatalog::findExam($examCode);
            $this->assertNotNull($exam, "Exam {$examCode} not registered in MinistryCurriculumCatalog.");
            $questions = $exam['questions'] ?? [];
            $this->assertCount(25, $questions, "Lesson exam {$examCode} must have exactly 25 questions.");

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

            $this->assertSame(21, $mcqCount, "Lesson exam {$examCode} must have 21 MCQ questions.");
            $this->assertSame(4, $essayCount, "Lesson exam {$examCode} must have 4 Essay questions.");
        }

        // Validate ALL 7 Full Official-Spec 46-Question / 60-Mark Thanawya Amma Chemistry Exams
        $officialCodes = [
            Sec3ChemistryCatalog::EXPECTED_2026_EXAM_CODE,
            Sec3ChemistryCatalog::COMPREHENSIVE_EXAM_CODE,
            'moe-exam-sec3-chem-2025-first',
            'moe-exam-sec3-chem-2024-first',
            'moe-exam-sec3-chem-2023-first',
            'moe-exam-sec3-chem-2022-first',
            'moe-exam-sec3-chem-2021-first',
        ];

        foreach ($officialCodes as $code) {
            $officialExam = MinistryCurriculumCatalog::findExam($code);
            $this->assertNotNull($officialExam, "Official exam {$code} missing from MinistryCurriculumCatalog.");
            $this->assertSame(180, (int) $officialExam['durationMinutes'], "{$code} must be 180 minutes.");
            $this->assertSame(50, (int) $officialExam['passPercentage'], "{$code} pass percentage must be 50%.");

            $qs = $officialExam['questions'] ?? [];
            $this->assertCount(46, $qs, "{$code} must have exactly 46 questions per MOE Chemistry specs.");

            $mcq1 = 0;
            $mcq2 = 0;
            $essay2 = 0;
            $totalMarks = 0;
            $seenIds = [];
            $seenTexts = [];

            foreach ($qs as $idx => $q) {
                $this->assertSame($idx + 1, (int) $q['questionNumber'], "Question numbering mismatch in {$code}");
                $this->assertNotContains($q['id'], $seenIds, "Duplicate question id {$q['id']} in {$code}");
                $seenIds[] = $q['id'];

                $norm = mb_strtolower(trim((string) $q['questionAr']));
                $this->assertNotContains($norm, $seenTexts, "Duplicate question text in {$code}: {$q['id']}");
                $seenTexts[] = $norm;

                $this->assertNotEmpty($q['explanationAr'] ?? '', "Missing explanationAr on {$q['id']} in {$code}");

                $pts = (int) ($q['points'] ?? 1);
                $totalMarks += $pts;

                if (($q['type'] ?? 'mcq') === 'essay') {
                    $this->assertSame(2, $pts, "Essay {$q['id']} in {$code} must be worth 2 marks.");
                    $essay2++;
                    $this->assertNotEmpty($q['modelAnswerAr'] ?? '');
                    $this->assertNotEmpty($q['rubricPointsAr'] ?? []);
                } else {
                    if ($pts === 2) {
                        $mcq2++;
                    } else {
                        $this->assertSame(1, $pts, "MCQ {$q['id']} in {$code} must be 1 or 2 marks.");
                        $mcq1++;
                    }
                    $opts = $q['optionsAr'] ?? [];
                    $this->assertCount(4, $opts, "MCQ {$q['id']} in {$code} must have 4 options.");
                    $this->assertCount(4, array_unique($opts), "MCQ {$q['id']} in {$code} has duplicate options.");
                    $this->assertGreaterThanOrEqual(0, (int) $q['correctIndex']);
                    $this->assertLessThan(4, (int) $q['correctIndex']);
                }
            }

            $this->assertSame(32, $mcq1, "{$code} must have 32 one-mark MCQs.");
            $this->assertSame(12, $mcq2, "{$code} must have 12 two-mark MCQs.");
            $this->assertSame(2, $essay2, "{$code} must have 2 two-mark essays.");
            $this->assertSame(60, $totalMarks, "{$code} total marks must equal exactly 60.");
        }
    }

    public function test_sec3_student_can_browse_chemistry_curriculum_and_submit_lesson_and_expected_2026_exams(): void
    {
        $student = $this->createSec3ScienceStudent();
        Sanctum::actingAs($student, [TokenType::ACCESS->value]);

        // 1. Fetch 3rd Secondary curricula
        $res = $this->getJson('/api/v1/student/ministry/curricula')
            ->assertOk()
            ->assertJsonPath('data.selectedGradeAr', 'الصف الثالث الثانوي');

        $chem = collect($res->json('data.items'))->firstWhere('code', 'moe-sec3-chem');
        $this->assertNotNull($chem);
        $this->assertSame(6, $chem['unitsCount']);
        $this->assertSame(36, $chem['lessonsCount']);
        $this->assertSame(36, $chem['mindmapsCount']);
        $this->assertSame(36, $chem['lessonExamsCount']);
        $this->assertCount(7, $chem['officialExams']);
        $this->assertSame(Sec3ChemistryCatalog::EXPECTED_2026_EXAM_CODE, $chem['officialExams'][0]['code']);

        $firstLesson = $chem['units'][0]['lessons'][0];
        $this->assertSame('moe-s3-chem-l01', $firstLesson['examCode']);
        $this->assertSame(25, $firstLesson['examQuestionsCount']);
        $this->assertSame(21, $firstLesson['examMcqCount']);
        $this->assertSame(4, $firstLesson['examEssayCount']);

        // 2. Start Lesson 1's exam -> no correct answers or model answers leaked
        $startRes = $this->postJson('/api/v1/student/ministry/exams/moe-s3-chem-l01/start')
            ->assertOk()
            ->assertJsonPath('data.examId', 'moe-s3-chem-l01')
            ->assertJsonCount(25, 'data.questions');

        $this->assertArrayNotHasKey('correctIndex', $startRes->json('data.questions.0'));
        $this->assertArrayNotHasKey('modelAnswerAr', $startRes->json('data.questions.24'));
        $this->assertArrayNotHasKey('explanationAr', $startRes->json('data.questions.24'));

        // 3. Submit all 21 MCQ + 4 Essay answers for Lesson 1
        $examDef = MinistryCurriculumCatalog::findExam('moe-s3-chem-l01');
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

        $submitRes = $this->postJson('/api/v1/student/ministry/exams/moe-s3-chem-l01/submit', [
            'tabSwitchesCount' => 0,
            'answers' => $answersPayload,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'graded')
            ->assertJsonPath('data.isPendingManualGrading', false)
            ->assertJsonPath('data.essayCount', 4)
            ->assertJsonPath('data.isPassed', true)
            ->assertJsonPath('data.isFullMark', true)
            ->assertJsonCount(25, 'data.review');

        $essayReview = $submitRes->json('data.review.24');
        $this->assertSame('essay', $essayReview['type']);
        $this->assertNotEmpty($essayReview['essayAnswerText']);
        $this->assertNotEmpty($essayReview['modelAnswerAr']);
        $this->assertNotEmpty($essayReview['rubricPointsAr']);
        $this->assertNotEmpty($essayReview['teacherComment']);
        $this->assertTrue($essayReview['isCorrect']);

        // 4. Verify Expected 2026 Exam (46 Qs / 60 Marks) appears in Ministry Exams & grades cleanly to 60/60
        $examsListRes = $this->getJson('/api/v1/student/ministry/exams')->assertOk();
        $expectedItem = collect($examsListRes->json('data.items'))->firstWhere('code', Sec3ChemistryCatalog::EXPECTED_2026_EXAM_CODE);
        $this->assertNotNull($expectedItem);
        $this->assertSame('expected', $expectedItem['examCategory']);
        $this->assertSame(2026, $expectedItem['examYear']);
        $this->assertSame(46, $expectedItem['questionsCount']);
        $this->assertSame(60, $expectedItem['fullMark']);
        $this->assertSame(30, $expectedItem['passScore']);
        $this->assertSame(2, $expectedItem['essayCount']);

        $expStart = $this->postJson('/api/v1/student/ministry/exams/'.Sec3ChemistryCatalog::EXPECTED_2026_EXAM_CODE.'/start')
            ->assertOk()
            ->assertJsonPath('data.fullMark', 60)
            ->assertJsonCount(46, 'data.questions');
        $this->assertArrayNotHasKey('modelAnswerAr', $expStart->json('data.questions.45'));

        $expDef = MinistryCurriculumCatalog::findExam(Sec3ChemistryCatalog::EXPECTED_2026_EXAM_CODE);
        $expAnswers = array_map(fn (array $q): array => ($q['type'] ?? 'mcq') === 'essay'
            ? ['questionUuid' => $q['id'], 'essayAnswerText' => (string) $q['modelAnswerAr']]
            : ['questionUuid' => $q['id'], 'selectedIndex' => (int) $q['correctIndex']], $expDef['questions']);

        $this->postJson('/api/v1/student/ministry/exams/'.Sec3ChemistryCatalog::EXPECTED_2026_EXAM_CODE.'/submit', [
            'tabSwitchesCount' => 0,
            'answers' => $expAnswers,
        ])->assertCreated()
            ->assertJsonPath('data.score', 60)
            ->assertJsonPath('data.fullMark', 60)
            ->assertJsonPath('data.isPassed', true)
            ->assertJsonPath('data.isFullMark', true)
            ->assertJsonPath('data.essayCount', 2);
    }

    public function test_sync_ministry_catalog_command_upserts_sec3_chemistry_idempotently(): void
    {
        $this->artisan('ministry:sync-catalog', ['--code' => 'moe-sec3-chem'])
            ->assertSuccessful();

        $record = MinistryCurriculum::where('code', 'moe-sec3-chem')->first();
        $this->assertNotNull($record);
        $this->assertSame('الصف الثالث الثانوي', $record->grade_ar);
        $this->assertTrue((bool) $record->is_published);
        $this->assertCount(6, $record->units);

        $this->artisan('ministry:sync-catalog', ['--code' => 'moe-sec3-chem'])
            ->assertSuccessful();

        $this->assertSame(1, MinistryCurriculum::where('code', 'moe-sec3-chem')->count());
    }
}
