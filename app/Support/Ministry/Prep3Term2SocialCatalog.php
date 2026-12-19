<?php

namespace App\Support\Ministry;

use App\Support\Ministry\Prep3Term2Social\Unit1EconomicGeographyData;
use App\Support\Ministry\Prep3Term2Social\Unit2CountriesPart1Data;
use App\Support\Ministry\Prep3Term2Social\Unit2CountriesPart2Data;
use App\Support\Ministry\Prep3Term2Social\Unit3ModernHistoryPart1Data;
use App\Support\Ministry\Prep3Term2Social\Unit3ModernHistoryPart2Data;
use App\Support\Ministry\Prep3Term2Social\Unit4PoliticalLifeData;
use App\Support\MinistryCurriculumCatalog;

/**
 * Official Egyptian Ministry of Education Curriculum:
 * 3rd Preparatory (الصف الثالث الإعدادي — الشهادة الإعدادية) — Term 2 (الترم الثاني) — Social Studies (الدراسات الاجتماعية).
 *
 * Includes 4 Official Units (Geography & Modern Egyptian History), 16 Lessons (including all 5 Unit 2 countries so
 * students across every Egyptian governorate have 100% coverage), each equipped with:
 *  - Verified specialized YouTube explanation video (مستر عطا زكى شحتو)
 *  - Comprehensive structured Arabic lesson explanation (maps/tables, definitions, causes & results, comparisons, exam tips)
 *  - Interactive multi-level Concept Map (NotebookMindMapCanvas compatible)
 *  - Dedicated 30-question auto-graded exam with full Arabic explanations
 */
final class Prep3Term2SocialCatalog
{
    public const CURRICULUM_CODE = 'moe-prep3-t2-soc';

    public const COMPREHENSIVE_EXAM_CODE = 'moe-exam-prep3-t2-soc';

    public const GRADE_AR = 'الصف الثالث الإعدادي';

    public const SUBJECT_AR = 'الدراسات الاجتماعية';

    public const SUBJECT_EN = 'Social Studies';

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
     * Helper: build a canonical Social Studies Lesson array + its linked 30-question exam payload.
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
                'titleAr' => 'الوحدة الأولى — الجغرافيا: الموارد والأنشطة الاقتصادية',
                'titleEn' => 'Unit 1: Geography — Global Economic Resources & Activities',
                'summaryAr' => 'دراسة النشاط الزراعي وأنواعه ومحاصيله، والرعي والثروة الحيوانية والسمكية، والنشاط التعديني ومصادر الطاقة، والنشاط الصناعي وأهم الأقاليم الصناعية في العالم.',
                'topics' => [
                    'النشاط الزراعي وموارده في العالم',
                    'الرعي والثروة الحيوانية والسمكية',
                    'النشاط التعديني ومصادر الطاقة',
                    'النشاط الصناعي والأقاليم الصناعية',
                ],
                'bundles' => Unit1EconomicGeographyData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الثانية — الجغرافيا: نماذج الدول النامية والمتقدمة',
                'titleEn' => 'Unit 2: Geography — Developing & Developed Countries',
                'summaryAr' => 'دراسة جغرافية شاملة للدول الخمس المقررة على جميع المحافظات (الهند، البرازيل، نيجيريا، ألمانيا الاتحادية، والولايات المتحدة الأمريكية) من حيث الموقع والتضاريس والمناخ والسكان والاقتصاد والعلاقات مع مصر.',
                'topics' => [
                    'جمهورية الهند',
                    'جمهورية البرازيل الاتحادية',
                    'جمهورية نيجيريا الاتحادية',
                    'جمهورية ألمانيا الاتحادية',
                    'الولايات المتحدة الأمريكية',
                ],
                'bundles' => array_merge(Unit2CountriesPart1Data::bundles(), Unit2CountriesPart2Data::bundles()),
            ],
            [
                'titleAr' => 'الوحدة الثالثة — التاريخ: ثورة يوليو والصراع العربي الإسرائيلي',
                'titleEn' => 'Unit 3: History — July Revolution & Arab-Israeli Conflict',
                'summaryAr' => 'ثورة 23 يوليو 1952 وإنجازاتها، ومصر والقضية الفلسطينية وحروب 1948 و1956 و1967 والاستنزاف، وانتصار حرب أكتوبر 1973، ومفاوضات السلام واسترداد طابا، وثورتا 25 يناير 2011 و30 يونيو 2013.',
                'topics' => [
                    'ثورة 23 يوليو 1952',
                    'مصر والقضية الفلسطينية',
                    'حرب أكتوبر 1973',
                    'مصر والصراع العربي الإسرائيلي',
                    'ثورتا 25 يناير 2011 و30 يونيو 2013',
                ],
                'bundles' => array_merge(Unit3ModernHistoryPart1Data::bundles(), Unit3ModernHistoryPart2Data::bundles()),
            ],
            [
                'titleAr' => 'الوحدة الرابعة — التاريخ: الحياة السياسية وعلاقات مصر الدولية',
                'titleEn' => 'Unit 4: History — Political Life & International Organizations',
                'summaryAr' => 'تطور الحياة النيابية والحزبية ودستور 1971 ودور المرأة ومؤسسات المجتمع المدني في العمل الوطني، ودور مصر الرائد في المنظمات الإقليمية والدولية.',
                'topics' => [
                    'الحياة النيابية والحزبية ودور المرأة',
                    'مصر والمنظمات الإقليمية والدولية',
                ],
                'bundles' => Unit4PoliticalLifeData::bundles(),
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
            'titleAr' => 'الدراسات الاجتماعية',
            'titleEn' => 'Social Studies',
            'subjectAr' => self::SUBJECT_AR,
            'subjectEn' => self::SUBJECT_EN,
            'gradeAr' => self::GRADE_AR,
            'gradeSubtitleAr' => 'الصف الثالث الإعدادي — الشهادة الإعدادية',
            'gradeSubtitleEn' => '3rd Preparatory Certificate',
            'stage' => 'stage-prep',
            'term' => 'second',
            'tracks' => ['عام', 'لغات', 'أزهر'],
            'descriptionAr' => 'المنهج الكامل للدراسات الاجتماعية (الترم الثاني — الجغرافيا والتاريخ): 4 وحدات و16 حصة تشمل الدول الخمس لجميع المحافظات وتاريخ مصر المعاصر، مع فيديو شرح، خريطة مفاهيم، وامتحان 30 سؤالاً لكل حصة.',
            'descriptionEn' => 'Complete 3rd Prep Term 2 Social Studies curriculum (Geography & Modern History): 4 units, 16 lessons with videos, study notes, concept maps, and 30-question exams per lesson.',
            'examCode' => self::COMPREHENSIVE_EXAM_CODE,
            'textbookUrl' => MinistryCurriculumCatalog::officialBooksUrlForStage('stage-prep'),
            'externalBooks' => MinistryCurriculumCatalog::externalBooksForCurriculum(self::CURRICULUM_CODE),
            'sortOrder' => 138,
            'units' => $units,
        ];
    }

    /**
     * Build all exams for Prep 3 Term 2 Social Studies:
     * 1 comprehensive 30-question Term 2 exam + 16 dedicated 30-question lesson exams (17 exams, 510 questions).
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
                // U0 (4): 2 each = 8 | U1 (5): 2,2,2,1,1 = 8 | U2 (5): 2,2,2,2,1 = 9 | U3 (2): 3,2 = 5 -> Total = 30
                $pickIndices = match ($unitIdx) {
                    0 => [0, 14],
                    1 => $bundleIdx < 3 ? [0, 14] : [0],
                    2 => $bundleIdx < 4 ? [0, 14] : [0],
                    3 => $bundleIdx === 0 ? [0, 14, 24] : [0, 14],
                    default => [0],
                };

                foreach ($pickIndices as $qIdx) {
                    if ($compNum <= 30 && isset($qs[$qIdx])) {
                        $picked = $qs[$qIdx];
                        $picked['id'] = sprintf('p3t2soc-comp-q%02d', $compNum);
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
            'titleAr' => 'الاختبار الشامل — الدراسات الاجتماعية',
            'titleEn' => 'Comprehensive Exam — Social Studies (Term 2)',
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
