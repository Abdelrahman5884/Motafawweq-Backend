<?php

namespace App\Support\Ministry;

use App\Support\Ministry\Prep3Term2Arabic\Unit1Data;
use App\Support\Ministry\Prep3Term2Arabic\Unit2Data;
use App\Support\Ministry\Prep3Term2Arabic\Unit3Data;
use App\Support\Ministry\Prep3Term2Arabic\Unit4NahwPart1Data;
use App\Support\Ministry\Prep3Term2Arabic\Unit4NahwPart2Data;
use App\Support\Ministry\Prep3Term2Arabic\Unit5QissaPart1Data;
use App\Support\Ministry\Prep3Term2Arabic\Unit5QissaPart2Data;
use App\Support\MinistryCurriculumCatalog;

/**
 * Official Egyptian Ministry of Education Curriculum:
 * 3rd Preparatory (الصف الثالث الإعدادي — الشهادة الإعدادية) — Term 2 (الترم الثاني) — Arabic Language (اللغة العربية).
 *
 * Includes 5 Units, 23 Lessons (القراءة والنصوص + النحو + قصة طموح جارية), each equipped with:
 *  - Verified specialized YouTube explanation video
 *  - Comprehensive structured Arabic lesson explanation
 *  - Interactive multi-level Concept Map (NotebookMindMapCanvas compatible)
 *  - Dedicated 30-question auto-graded exam with full Arabic explanations
 */
final class Prep3Term2ArabicCatalog
{
    public const CURRICULUM_CODE = 'moe-prep3-t2-ar';

    public const COMPREHENSIVE_EXAM_CODE = 'moe-exam-prep3-t2-ar';

    public const GRADE_AR = 'الصف الثالث الإعدادي';

    public const SUBJECT_AR = 'اللغة العربية';

    public const SUBJECT_EN = 'Arabic Language';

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
     * Produce a concise, scannable Arabic lesson title (strips redundant branch/author/series boilerplate).
     */
    protected static function cleanShortTitle(string $rawTitle): string
    {
        $title = trim($rawTitle);
        $title = (string) preg_replace('/^(?:نص|قراءة|نحو|قصة طموح جارية)\s*:\s*/u', '', $title);
        $title = (string) preg_replace('/\s*\([^)]*\)\s*$/u', '', $title);

        $chapterMap = [
            'الفصل التاسع' => 'الفصل 9',
            'الفصل العاشر' => 'الفصل 10',
            'الفصل الحادي عشر' => 'الفصل 11',
            'الفصل الثاني عشر' => 'الفصل 12',
            'الفصل الثالث عشر' => 'الفصل 13',
            'الفصل الرابع عشر' => 'الفصل 14',
            'الفصل الخامس عشر' => 'الفصل 15',
        ];
        $title = str_replace(array_keys($chapterMap), array_values($chapterMap), $title);

        return trim($title);
    }

    /**
     * Helper: build a canonical Lesson array (plus its linked 30-question exam payload).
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
        $shortTitle = self::cleanShortTitle($titleAr);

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
     * Collect all 5 unit definitions with their bundles (cached per request).
     *
     * @return list<array<string, mixed>>
     */
    protected static function rawUnits(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $unit1Bundles = Unit1Data::bundles();
        $unit2Bundles = Unit2Data::bundles();
        $unit3Bundles = Unit3Data::bundles();
        $unit4Bundles = array_merge(Unit4NahwPart1Data::bundles(), Unit4NahwPart2Data::bundles());
        $unit5Bundles = array_merge(Unit5QissaPart1Data::bundles(), Unit5QissaPart2Data::bundles());

        $cache = [
            [
                'titleAr' => 'الوحدة الأولى — قراءة ونصوص',
                'titleEn' => 'Unit 1: Reading & Literature',
                'summaryAr' => 'تتناول الوحدة الأولى نص «سفينة نوح عليه السلام» من سورة هود، وموضوع القراءة «الحياة دقائق وثوانٍ» حول قيمة الوقت والتفكر، ونص «خلال كريمة» للشاعر حافظ إبراهيم عن مكارم الأخلاق والعلم.',
                'topics' => [
                    'نص: سفينة نوح عليه السلام (قرآن كريم — حفظ)',
                    'قراءة: الحياة دقائق وثوانٍ',
                    'نص: خلال كريمة (حافظ إبراهيم — دراسة)',
                ],
                'bundles' => $unit1Bundles,
            ],
            [
                'titleAr' => 'الوحدة الثانية — قراءة ونصوص',
                'titleEn' => 'Unit 2: Contemplation & Heritage',
                'summaryAr' => 'تضم الوحدة الثانية موضوع «فالق الحب والنوى» للدكتور زكي نجيب محمود، والنص النثري «رسالة إلى ابني» للدكتور فاخر عاقل، والنشيد الوطني «وادي الكنانة» للشاعر محمد الهراوي.',
                'topics' => [
                    'قراءة: فالق الحب والنوى',
                    'نص: رسالة إلى ابني (نثر — دراسة)',
                    'نص: وادي الكنانة (محمد الهراوي — حفظ)',
                ],
                'bundles' => $unit2Bundles,
            ],
            [
                'titleAr' => 'الوحدة الثالثة — قراءة ونصوص',
                'titleEn' => 'Unit 3: Cooperation & Patriotism',
                'summaryAr' => 'تركز الوحدة الثالثة على قيمة التعاون في «الحمامة المطوقة»، وأهمية الاقتصاد والعمل في «المشروعات الصغيرة»، والتوكل على الله في الحديث الشريف «استعن بالله»، والانتماء في نص «حب الوطن» للرافعي.',
                'topics' => [
                    'قراءة: الحمامة المطوقة (كليلة ودمنة)',
                    'قراءة: المشروعات الصغيرة',
                    'نص: استعن بالله (حديث شريف — حفظ)',
                    'نص: حب الوطن (مصطفى صادق الرافعي — دراسة)',
                ],
                'bundles' => $unit3Bundles,
            ],
            [
                'titleAr' => 'الوحدة الرابعة — النحو (المشتقات)',
                'titleEn' => 'Unit 4: Arabic Grammar',
                'summaryAr' => 'شرح كامل وتطبيقي لجميع دروس المشتقات المقررة على الشهادة الإعدادية في الفصل الدراسي الثاني: اسم الفاعل، صيغ المبالغة، اسم المفعول، اسما الزمان والمكان، اسم الآلة، واسم التفضيل.',
                'topics' => [
                    'اسم الفاعل (من الثلاثي وغير الثلاثي)',
                    'صيغ المبالغة وأوزانها القياسية الخمسة',
                    'اسم المفعول (الصحيح والمعتل وغير الثلاثي)',
                    'اسما الزمان والمكان والتفريق بينهما وبين اسم المفعول',
                    'اسم الآلة (القياسي المشتق والجامد السماعي)',
                    'اسم التفضيل وشروط صياغته المباشرة وغير المباشرة',
                ],
                'bundles' => $unit4Bundles,
            ],
            [
                'titleAr' => 'الوحدة الخامسة — قصة طموح جارية',
                'titleEn' => 'Unit 5: Tumuh Jariya (Ch. 9–15)',
                'summaryAr' => 'أحداث الفصل الدراسي الثاني كاملة من قصة «طموح جارية» (شجرة الدر ونجم الدين) من الفصل التاسع (الوحدة طريق النصر) حتى الفصل الخامس عشر (صاحبة الستر الرفيع) وانتصار المصريين في المنصورة وفارسكور.',
                'topics' => [
                    'الفصل 9: الوحدة طريق النصر',
                    'الفصل 10: أحلام الأشرار',
                    'الفصل 11: استعداد للقتال',
                    'الفصل 12: المنقذة',
                    'الفصل 13: المصيدة',
                    'الفصل 14: النصر',
                    'الفصل 15: صاحبة الستر الرفيع',
                ],
                'bundles' => $unit5Bundles,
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
            'titleAr' => 'اللغة العربية',
            'titleEn' => 'Arabic Language',
            'subjectAr' => self::SUBJECT_AR,
            'subjectEn' => self::SUBJECT_EN,
            'gradeAr' => self::GRADE_AR,
            'gradeSubtitleAr' => 'الصف الثالث الإعدادي — الشهادة الإعدادية',
            'gradeSubtitleEn' => '3rd Preparatory Certificate',
            'stage' => 'stage-prep',
            'term' => 'second',
            'tracks' => ['عام', 'لغات', 'أزهر'],
            'descriptionAr' => 'المنهج الكامل للغة العربية (الترم الثاني): 5 وحدات و23 حصة شاملة القراءة والنصوص والنحو وقصة «طموح جارية»، مع فيديو شرح، ملخص، خريطة مفاهيم، وامتحان 30 سؤالاً لكل حصة.',
            'descriptionEn' => 'Complete 3rd Prep Term 2 Arabic curriculum: 5 units, 23 lessons with videos, study notes, concept maps, and 30-question exams per lesson.',
            'examCode' => self::COMPREHENSIVE_EXAM_CODE,
            'textbookUrl' => MinistryCurriculumCatalog::officialBooksUrlForStage('stage-prep'),
            'externalBooks' => MinistryCurriculumCatalog::externalBooksForCurriculum(self::CURRICULUM_CODE),
            'sortOrder' => 135,
            'units' => $units,
        ];
    }

    /**
     * Build all exams for Prep 3 Term 2 Arabic:
     * 1 comprehensive 30-question Term 2 exam + 23 dedicated 30-question lesson exams (24 exams, 720 questions).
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

                // Pick 1–2 representative high-value questions from each lesson to form a balanced 30-Q comprehensive exam
                $qs = $exam['questions'] ?? [];
                $pickIndices = ($unitIdx < 3 && $bundleIdx < 2) || ($unitIdx === 3 && $bundleIdx === 0)
                    ? [0, 14]
                    : [0];

                foreach ($pickIndices as $qIdx) {
                    if ($compNum <= 30 && isset($qs[$qIdx])) {
                        $picked = $qs[$qIdx];
                        $picked['id'] = sprintf('p3t2ar-comp-q%02d', $compNum);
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
            'titleAr' => 'الاختبار الشامل — اللغة العربية',
            'titleEn' => 'Comprehensive Exam — Arabic (Term 2)',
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
