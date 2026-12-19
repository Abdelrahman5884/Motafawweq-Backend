<?php

namespace App\Support\Ministry;

use App\Support\Ministry\Prep3Term2Math\Unit1EquationsData;
use App\Support\Ministry\Prep3Term2Math\Unit2FractionsData;
use App\Support\Ministry\Prep3Term2Math\Unit3ProbabilityData;
use App\Support\Ministry\Prep3Term2Math\Unit4CircleData;
use App\Support\Ministry\Prep3Term2Math\Unit5AnglesPart1Data;
use App\Support\Ministry\Prep3Term2Math\Unit5AnglesPart2Data;
use App\Support\MinistryCurriculumCatalog;

/**
 * Official Egyptian Ministry of Education Curriculum:
 * 3rd Preparatory (الصف الثالث الإعدادي — الشهادة الإعدادية) — Term 2 (الترم الثاني) — Mathematics (الرياضيات).
 *
 * Includes 5 Official Units (Algebra, Probability & Geometry), 18 Lessons, each equipped with:
 *  - Verified specialized YouTube explanation video
 *  - Comprehensive structured Arabic lesson explanation (laws, proofs, worked examples, exam tips)
 *  - Interactive multi-level Concept Map (NotebookMindMapCanvas compatible)
 *  - Dedicated 30-question auto-graded exam with full Arabic explanations
 */
final class Prep3Term2MathCatalog
{
    public const CURRICULUM_CODE = 'moe-prep3-t2-math';

    public const COMPREHENSIVE_EXAM_CODE = 'moe-exam-prep3-t2-math';

    public const GRADE_AR = 'الصف الثالث الإعدادي';

    public const SUBJECT_AR = 'الرياضيات';

    public const SUBJECT_EN = 'Mathematics';

    /**
     * Helper: build a MindMap node compatible with NotebookMindMapCanvas.jsx.
     *
     * @param  list<array<string, mixed>>  $children
     * @return array<string, mixed>
     */
    public static function node(string $id, string $labelAr, string $summaryAr, array $children = []): array
    {
        $out = [
            'id' => $id,
            'labelAr' => $labelAr,
            'summaryAr' => $summaryAr,
        ];

        if ($children !== []) {
            $out['children'] = array_values($children);
        }

        return $out;
    }

    /**
     * Helper: build an MCQ question entry.
     *
     * @param  list<string>  $optionsAr
     * @return array<string, mixed>
     */
    public static function mcq(
        string $id,
        int $number,
        string $questionAr,
        array $optionsAr,
        int $correctIndex,
        string $explanationAr,
        string $difficulty = 'medium',
        int $points = 1
    ): array {
        return [
            'id' => $id,
            'questionNumber' => $number,
            'type' => 'mcq',
            'points' => $points,
            'difficulty' => $difficulty,
            'questionAr' => $questionAr,
            'optionsAr' => array_values($optionsAr),
            'correctIndex' => $correctIndex,
            'explanationAr' => $explanationAr,
        ];
    }

    /**
     * Helper: build a True/False question entry.
     *
     * @return array<string, mixed>
     */
    public static function tf(
        string $id,
        int $number,
        string $questionAr,
        bool $correctBool,
        string $explanationAr,
        string $difficulty = 'easy',
        int $points = 1
    ): array {
        return [
            'id' => $id,
            'questionNumber' => $number,
            'type' => 'true_false',
            'points' => $points,
            'difficulty' => $difficulty,
            'questionAr' => $questionAr,
            'correctBool' => $correctBool,
            'explanationAr' => $explanationAr,
        ];
    }

    /**
     * Helper: build a canonical Math Lesson array + its linked 30-question exam payload.
     *
     * @param  array<string, mixed>  $mindmap
     * @param  list<array<string, mixed>>  $questions
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    public static function lessonBundle(
        string $lessonId,
        string $examCode,
        string $titleAr,
        string $branchAr,
        string $unitTitleAr,
        string $youtubeId,
        int $durationMinutes,
        string $teacherNameAr,
        string $contentAr,
        array $mindmap,
        array $questions
    ): array {
        $youtubeUrl = "https://www.youtube.com/watch?v={$youtubeId}";
        $embedUrl = "https://www.youtube.com/embed/{$youtubeId}?rel=0";
        $thumbnailUrl = "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg";
        $shortTitle = trim($titleAr);

        return [
            'lesson' => [
                'id' => $lessonId,
                'titleAr' => $shortTitle,
                'branchAr' => $branchAr,
                'teacherNameAr' => $teacherNameAr,
                'youtubeId' => $youtubeId,
                'youtubeUrl' => $youtubeUrl,
                'embedUrl' => $embedUrl,
                'thumbnailUrl' => $thumbnailUrl,
                'durationMinutes' => $durationMinutes,
                'contentAr' => $contentAr,
                'notesAr' => $contentAr,
                'mindmap' => $mindmap,
                'examCode' => $examCode,
                'attachments' => [],
            ],
            'exam' => [
                'code' => $examCode,
                'curriculumCode' => self::CURRICULUM_CODE,
                'isLessonExam' => true,
                'lessonId' => $lessonId,
                'unitTitleAr' => $unitTitleAr,
                'term' => 'second',
                'titleAr' => "اختبار: {$shortTitle}",
                'titleEn' => "Quiz: {$shortTitle}",
                'subjectAr' => self::SUBJECT_AR,
                'subjectEn' => self::SUBJECT_EN,
                'gradeAr' => self::GRADE_AR,
                'stage' => 'stage-prep',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'durationMinutes' => 30,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => array_values($questions),
            ],
        ];
    }

    /**
     * Collect all 5 official units with their bundles (cached per request).
     *
     * @return list<array<string, mixed>>
     */
    protected static function rawUnits(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $cache = [
            [
                'titleAr' => 'الوحدة الأولى — الجبر: المعادلات',
                'titleEn' => 'Unit 1: Algebra — Equations',
                'summaryAr' => 'حل معادلتين من الدرجة الأولى بيانياً وجبرياً، وحل معادلة الدرجة الثانية بالقانون العام والمميز، وحل معادلتين إحداهما درجة أولى والأخرى درجة ثانية مع التطبيقات اللفظية.',
                'topics' => [
                    'حل معادلتين من الدرجة الأولى في متغيرين',
                    'حل معادلة الدرجة الثانية بالقانون العام',
                    'حل معادلتين (درجة أولى ودرجة ثانية)',
                ],
                'bundles' => Unit1EquationsData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الثانية — الجبر: الدوال الكسرية',
                'titleEn' => 'Unit 2: Algebra — Rational Functions',
                'summaryAr' => 'أصفار الدالة كثيرة الحدود، ومجال الدالة الكسرية والمجال المشترك واختزال الكسر الجبري، وتساوي كسرين، وجميع العمليات على الكسور الجبرية (الجمع والطرح والضرب والقسمة).',
                'topics' => [
                    'مجموعة أصفار الدالة كثيرة الحدود',
                    'الدالة الكسرية والمجال والمجال المشترك',
                    'تساوي كسرين وجمع وطرح الكسور الجبرية',
                    'ضرب وقسمة الكسور الجبرية',
                ],
                'bundles' => Unit2FractionsData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الثالثة — الإحصاء والاحتمال',
                'titleEn' => 'Unit 3: Probability & Events',
                'summaryAr' => 'العمليات على الأحداث (التقاطع والاتحاد والأحداث المتنافية والاحتواء)، والحدث المكمل، والفرق بين حدثين مع جميع المسائل اللفظية والرسومات.',
                'topics' => [
                    'العمليات على الأحداث (الاتحاد والتقاطع)',
                    'الحدث المكمل والفرق بين حدثين',
                ],
                'bundles' => Unit3ProbabilityData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الرابعة — الهندسة: الدائرة',
                'titleEn' => 'Unit 4: Geometry — The Circle',
                'summaryAr' => 'المفاهيم الأساسية للدائرة ونتائج الأوتار، وأوضاع نقطة ومستقيم ودائرة بالنسبة لدائرة أخرى، وتعيين الدائرة، ونظرية وعكس نظرية علاقة الأوتار بمركز الدائرة.',
                'topics' => [
                    'تعاريف ومفاهيم أساسية على الدائرة',
                    'أوضاع نقطة ومستقيم ودائرة بالنسبة لدائرة',
                    'تعيين الدائرة',
                    'علاقة أوتار الدائرة بمركزها',
                ],
                'bundles' => Unit4CircleData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الخامسة — الهندسة: الزوايا والرباعي الدائري',
                'titleEn' => 'Unit 5: Geometry — Angles, Cyclic Quads & Tangents',
                'summaryAr' => 'الزاوية المركزية والأقواس، والعلاقة بين المحيطية والمركزية، والزوايا المحيطية، والشكل الرباعي الدائري وخواصه وحالات إثباته، والعلاقة بين المماسات، والزاوية المماسية.',
                'topics' => [
                    'الزاوية المركزية وقياس الأقواس',
                    'الزاوية المحيطية وعلاقتها بالمركزية',
                    'الشكل الرباعي الدائري وخواصه',
                    'العلاقة بين مماسات الدائرة',
                    'الزاوية المماسية',
                ],
                'bundles' => array_merge(Unit5AnglesPart1Data::bundles(), Unit5AnglesPart2Data::bundles()),
            ],
        ];

        return $cache;
    }

    /**
     * Build the full curriculum entry for MinistryCurriculumCatalog & ministry_curricula table.
     *
     * @return array<string, mixed>
     */
    public static function curriculum(): array
    {
        $units = [];

        foreach (self::rawUnits() as $rawUnit) {
            $lessons = [];
            $videos = [];

            foreach ($rawUnit['bundles'] as $bundle) {
                $les = $bundle['lesson'];
                $lessons[] = $les;
                if (! empty($les['youtubeId'])) {
                    $videos[] = [
                        'id' => $les['id'],
                        'titleAr' => $les['titleAr'],
                        'youtubeId' => $les['youtubeId'],
                        'youtubeUrl' => $les['youtubeUrl'],
                        'embedUrl' => $les['embedUrl'],
                        'thumbnailUrl' => $les['thumbnailUrl'],
                        'durationMinutes' => $les['durationMinutes'],
                        'notesAr' => $les['contentAr'] ?? '',
                    ];
                }
            }

            $units[] = [
                'titleAr' => $rawUnit['titleAr'],
                'titleEn' => $rawUnit['titleEn'],
                'summaryAr' => $rawUnit['summaryAr'],
                'chaptersCount' => count($lessons),
                'topics' => $rawUnit['topics'],
                'lessons' => $lessons,
                'videos' => $videos,
                'resources' => [],
            ];
        }

        return [
            'code' => self::CURRICULUM_CODE,
            'titleAr' => 'الرياضيات',
            'titleEn' => 'Mathematics',
            'subjectAr' => self::SUBJECT_AR,
            'subjectEn' => self::SUBJECT_EN,
            'gradeAr' => self::GRADE_AR,
            'gradeSubtitleAr' => 'الصف الثالث الإعدادي — الشهادة الإعدادية',
            'gradeSubtitleEn' => '3rd Preparatory Certificate',
            'stage' => 'stage-prep',
            'term' => 'second',
            'tracks' => ['عام', 'لغات', 'أزهر'],
            'descriptionAr' => 'المنهج الكامل للرياضيات (الترم الثاني — الجبر والإحصاء والهندسة): 5 وحدات و18 حصة شاملة القوانين والنظريات والبراهين والمسائل المحلولة، مع فيديو شرح، خريطة مفاهيم، وامتحان 30 سؤالاً لكل حصة.',
            'descriptionEn' => 'Complete 3rd Prep Term 2 Mathematics curriculum (Algebra, Probability & Geometry): 5 units, 18 lessons with videos, study notes, concept maps, and 30-question exams per lesson.',
            'examCode' => self::COMPREHENSIVE_EXAM_CODE,
            'textbookUrl' => MinistryCurriculumCatalog::officialBooksUrlForStage('stage-prep'),
            'externalBooks' => MinistryCurriculumCatalog::externalBooksForCurriculum(self::CURRICULUM_CODE),
            'sortOrder' => 137,
            'units' => $units,
        ];
    }

    /**
     * Build all exams for Prep 3 Term 2 Math:
     * 1 comprehensive 30-question Term 2 exam + 18 dedicated 30-question lesson exams (19 exams, 570 questions).
     *
     * @return list<array<string, mixed>>
     */
    public static function exams(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $lessonExams = [];
        $comprehensiveQuestions = [];
        $compNum = 1;

        foreach (self::rawUnits() as $unitIdx => $rawUnit) {
            foreach ($rawUnit['bundles'] as $bundleIdx => $bundle) {
                $exam = $bundle['exam'];
                $lessonExams[] = $exam;

                $qs = $exam['questions'] ?? [];
                // U0 (3): 2 each = 6 | U1 (4): 2,2,1,1 = 6 | U2 (2): 2 each = 4 | U3 (4): 2,2,1,1 = 6 | U4 (5): 2,2,2,1,1 = 8 -> Total = 30
                $pickTwo = match ($unitIdx) {
                    0, 2 => true,
                    1, 3 => $bundleIdx < 2,
                    4 => $bundleIdx < 3,
                    default => false,
                };
                $pickIndices = $pickTwo ? [0, 14] : [0];

                foreach ($pickIndices as $qIdx) {
                    if ($compNum <= 30 && isset($qs[$qIdx])) {
                        $picked = $qs[$qIdx];
                        $picked['id'] = sprintf('p3t2math-comp-q%02d', $compNum);
                        $picked['questionNumber'] = $compNum;
                        $comprehensiveQuestions[] = $picked;
                        $compNum++;
                    }
                }
            }
        }

        $comprehensiveExam = [
            'code' => self::COMPREHENSIVE_EXAM_CODE,
            'curriculumCode' => self::CURRICULUM_CODE,
            'isLessonExam' => false,
            'term' => 'second',
            'titleAr' => 'الاختبار الشامل — الرياضيات',
            'titleEn' => 'Comprehensive Exam — Mathematics (Term 2)',
            'subjectAr' => self::SUBJECT_AR,
            'subjectEn' => self::SUBJECT_EN,
            'gradeAr' => self::GRADE_AR,
            'stage' => 'stage-prep',
            'tracks' => ['عام', 'لغات', 'أزهر'],
            'durationMinutes' => 60,
            'passPercentage' => 50,
            'isBubbleSheet' => true,
            'questions' => $comprehensiveQuestions,
        ];

        $cache = array_merge([$comprehensiveExam], $lessonExams);

        return $cache;
    }
}
