<?php

namespace App\Support\Ministry;

use App\Support\Ministry\Prep3Term2Science\Unit1ReactionsData;
use App\Support\Ministry\Prep3Term2Science\Unit2ElectricityData;
use App\Support\Ministry\Prep3Term2Science\Unit3GeneticsData;
use App\Support\Ministry\Prep3Term2Science\Unit4HormonesData;
use App\Support\MinistryCurriculumCatalog;

/**
 * Official Egyptian Ministry of Education Curriculum:
 * 3rd Preparatory (الصف الثالث الإعدادي — الشهادة الإعدادية) — Term 2 (الترم الثاني) — Science (العلوم).
 *
 * Includes 4 Official Units, 12 Focused Lessons, each equipped with:
 *  - Verified specialized YouTube explanation video
 *  - Comprehensive structured Arabic lesson explanation (equations, laws, solved problems, exam tips)
 *  - Interactive multi-level Concept Map (NotebookMindMapCanvas compatible)
 *  - Dedicated 30-question auto-graded exam with full Arabic explanations
 */
final class Prep3Term2ScienceCatalog
{
    public const CURRICULUM_CODE = 'moe-prep3-t2-sci';

    public const COMPREHENSIVE_EXAM_CODE = 'moe-exam-prep3-t2-sci';

    public const GRADE_AR = 'الصف الثالث الإعدادي';

    public const SUBJECT_AR = 'العلوم';

    public const SUBJECT_EN = 'Science';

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
     * Helper: build a canonical Science Lesson array + its linked 30-question exam payload.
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
     * Collect all 4 official units with their bundles (cached per request).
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
                'titleAr' => 'الوحدة الأولى — التفاعلات الكيميائية',
                'titleEn' => 'Unit 1: Chemical Reactions',
                'summaryAr' => 'دراسة أنواع التفاعلات الكيميائية (الانحلال الحراري، الإحلال البسيط والمزدوج، الأكسدة والاختزال بالمفهومين التقليدي والإلكتروني) والعوامل المؤثرة في سرعة التفاعل الكيميائي.',
                'topics' => [
                    'تفاعلات الانحلال الحراري والوسادة الهوائية',
                    'تفاعلات الإحلال البسيط والمزدوج ومتسلسلة النشاط',
                    'الأكسدة والاختزال (التقليدي والإلكتروني)',
                    'سرعة التفاعلات الكيميائية والعوامل الحفازة',
                ],
                'bundles' => Unit1ReactionsData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الثانية — الطاقة الكهربية والنشاط الإشعاعي',
                'titleEn' => 'Unit 2: Electric Energy & Radioactivity',
                'summaryAr' => 'الخصائص الفيزيائية للتيار الكهربي (شدة التيار، فرق الجهد، المقاومة وقانون أوم)، ومصادر التيار وطرق توصيل الأعمدة على التوالي والتوازي، وظاهرة النشاط الإشعاعي والطاقة النووية.',
                'topics' => [
                    'شدة التيار وفرق الجهد الكهربي',
                    'المقاومة الكهربية وقانون أوم',
                    'التيار الكهربي وتوصيل الأعمدة الكهربية',
                    'النشاط الإشعاعي والطاقة النووية',
                ],
                'bundles' => Unit2ElectricityData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الثالثة — الجينات والوراثة',
                'titleEn' => 'Unit 3: Genes & Genetics',
                'summaryAr' => 'تجارب مندل في نبات البازلاء وقانونا الوراثة الأول والثاني، والصفات السائدة والمتنحية في الإنسان، والتركيب الكيميائي للكروموسوم DNA وآلية عمل الجين (بيدل وتاتوم) والتكنولوجيا الحيوية.',
                'topics' => [
                    'تجارب مندل وقانونا انعزال العوامل والتوزيع الحر',
                    'السيادة التامة والتركيب الكيميائي للجينات DNA',
                ],
                'bundles' => Unit3GeneticsData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الرابعة — الهرمونات',
                'titleEn' => 'Unit 4: Hormones',
                'summaryAr' => 'التنظيم الهرموني في الإنسان وأهم الغدد الصماء (النخامية، الدرقية، البنكرياس، الكظريتان، الغدد التناسلية) ووظائف هرموناتها وأمراض الخلل الهرموني والهندسة الوراثية.',
                'topics' => [
                    'التنظيم الهرموني: النخامية والدرقية والبنكرياس',
                    'الغدتان الكظريتان والتناسلية وأمراض الخلل الهرموني',
                ],
                'bundles' => Unit4HormonesData::bundles(),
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
            'titleAr' => 'العلوم',
            'titleEn' => 'Science',
            'subjectAr' => self::SUBJECT_AR,
            'subjectEn' => self::SUBJECT_EN,
            'gradeAr' => self::GRADE_AR,
            'gradeSubtitleAr' => 'الصف الثالث الإعدادي — الشهادة الإعدادية',
            'gradeSubtitleEn' => '3rd Preparatory Certificate',
            'stage' => 'stage-prep',
            'term' => 'second',
            'tracks' => ['عام', 'لغات', 'أزهر'],
            'descriptionAr' => 'المنهج الكامل للعلوم (الترم الثاني): 4 وحدات و12 حصة شاملة الكيمياء والكهربية والإشعاع والوراثة والهرمونات، مع فيديو شرح، ملخص معادلات وقوانين، خريطة مفاهيم، وامتحان 30 سؤالاً لكل حصة.',
            'descriptionEn' => 'Complete 3rd Prep Term 2 Science curriculum: 4 units, 12 lessons with videos, study sheets, concept maps, and 30-question exams per lesson.',
            'examCode' => self::COMPREHENSIVE_EXAM_CODE,
            'textbookUrl' => MinistryCurriculumCatalog::officialBooksUrlForStage('stage-prep'),
            'externalBooks' => MinistryCurriculumCatalog::externalBooksForCurriculum(self::CURRICULUM_CODE),
            'sortOrder' => 136,
            'units' => $units,
        ];
    }

    /**
     * Build all exams for Prep 3 Term 2 Science:
     * 1 comprehensive 30-question Term 2 exam + 12 dedicated 30-question lesson exams (13 exams, 390 questions).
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
                // Unit 0 & 1 (4 lessons each): [0,10,20] on first 2, [0,14] on last 2 = 10 each (20)
                // Unit 2 & 3 (2 lessons each): [0,10,20] on first, [0,14] on second = 5 each (10) -> Total = 30
                $pickIndices = (($unitIdx <= 1 && $bundleIdx <= 1) || ($unitIdx >= 2 && $bundleIdx === 0))
                    ? [0, 10, 20]
                    : [0, 14];

                foreach ($pickIndices as $qIdx) {
                    if ($compNum <= 30 && isset($qs[$qIdx])) {
                        $picked = $qs[$qIdx];
                        $picked['id'] = sprintf('p3t2sci-comp-q%02d', $compNum);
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
            'titleAr' => 'الاختبار الشامل — العلوم',
            'titleEn' => 'Comprehensive Exam — Science (Term 2)',
            'subjectAr' => self::SUBJECT_AR,
            'subjectEn' => self::SUBJECT_EN,
            'gradeAr' => self::GRADE_AR,
            'stage' => 'stage-prep',
            'tracks' => ['عام', 'لغات', 'أزهر'],
            'durationMinutes' => 45,
            'passPercentage' => 50,
            'isBubbleSheet' => true,
            'questions' => $comprehensiveQuestions,
        ];

        $cache = array_merge([$comprehensiveExam], $lessonExams);

        return $cache;
    }
}
