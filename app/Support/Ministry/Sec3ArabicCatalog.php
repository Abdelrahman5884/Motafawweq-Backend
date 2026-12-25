<?php

namespace App\Support\Ministry;

use App\Support\Ministry\Sec3Arabic\Unit1NahwPart1Data;
use App\Support\Ministry\Sec3Arabic\Unit2NahwPart2Data;
use App\Support\Ministry\Sec3Arabic\Unit3BalaghaData;
use App\Support\Ministry\Sec3Arabic\Unit4AdabPoetryData;
use App\Support\Ministry\Sec3Arabic\Unit5AdabProseData;
use App\Support\Ministry\Sec3Arabic\Unit6ReadingExpressionData;
use App\Support\Ministry\Sec3Arabic\Unit7QissaAlAyyamData;
use App\Support\MinistryCurriculumCatalog;

/**
 * Official Egyptian Ministry of Education Curriculum — New System (النظام الجديد — تقسيم كتاب الامتحان):
 * 3rd Secondary (الصف الثالث الثانوي — الثانوية العامة) — Full Year — Arabic Language (اللغة العربية).
 *
 * Includes 7 Units, 26 Comprehensive Lessons covering all branches of Thanawya Amma Arabic:
 *  - Unit 1 & 2: Grammar (النحو — الوحدات السبع كاملة)
 *  - Unit 3: Rhetoric & Poetic Experience (البلاغة والتجربة الشعرية)
 *  - Unit 4: Literature & Unseen Poetry (الأدب والنصوص المتحررة — المدارس الشعرية الست)
 *  - Unit 5: Literature & Unseen Prose (الأدب والنصوص المتحررة — فنون النثر الحديث)
 *  - Unit 6: Unseen Reading & New-System Expression (القراءة المتحررة والتعبير)
 *  - Unit 7: Al-Ayyam Novel by Taha Hussein (قصة الأيام — الجزء الأول والثاني)
 *
 * Every lesson includes:
 *  - Verified specialized Egyptian Thanawya Amma YouTube explanation video
 *  - Comprehensive structured Arabic study guide (كتاب الامتحان style)
 *  - Multi-level interactive Concept Map (NotebookMindMapCanvas compatible)
 *  - Dedicated 20-question New-System Exam: 17 MCQ + 3 Essay (مقالي) with rubric auto-grading & model answers
 */
final class Sec3ArabicCatalog
{
    public const CURRICULUM_CODE = 'moe-sec3-ar';

    public const COMPREHENSIVE_EXAM_CODE = 'moe-exam-sec3-ar';

    public const GRADE_AR = 'الصف الثالث الثانوي';

    public const SUBJECT_AR = 'اللغة العربية';

    public const SUBJECT_EN = 'Arabic Language';

    public const TRACKS = ['علمي علوم', 'علمي رياضة', 'أدبي', 'علمي علوم لغات', 'علمي رياضة لغات', 'أزهر'];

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
     * Helper: build a New-System MCQ question entry.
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
     * Helper: build a New-System Essay (مقالي) question entry with model answer & rubric criteria.
     *
     * @param  list<array{label: string, keywords: list<string>}|string>  $rubricPointsAr
     * @return array<string, mixed>
     */
    public static function essay(
        string $id,
        int $number,
        string $questionAr,
        string $modelAnswerAr,
        array $rubricPointsAr,
        string $explanationAr,
        string $difficulty = 'hard',
        int $points = 2
    ): array {
        return [
            'id' => $id,
            'questionNumber' => $number,
            'type' => 'essay',
            'points' => $points,
            'difficulty' => $difficulty,
            'questionAr' => $questionAr,
            'modelAnswerAr' => $modelAnswerAr,
            'rubricPointsAr' => array_values($rubricPointsAr),
            'explanationAr' => $explanationAr,
        ];
    }

    /**
     * Helper: build a canonical Lesson array + linked New-System Exam (17 MCQ + 3 Essay = 20 Qs).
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

        return [
            'lesson' => [
                'id' => $lessonId,
                'titleAr' => trim($titleAr),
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
                'term' => 'full_year',
                'titleAr' => "اختبار (MCQ + مقالي): {$titleAr}",
                'titleEn' => "New-System Exam (MCQ + Essay): {$titleAr}",
                'subjectAr' => self::SUBJECT_AR,
                'subjectEn' => self::SUBJECT_EN,
                'gradeAr' => self::GRADE_AR,
                'stage' => 'stage-thanawya',
                'tracks' => self::TRACKS,
                'durationMinutes' => 35,
                'passPercentage' => 50,
                'isBubbleSheet' => false,
                'questions' => array_values($questions),
            ],
        ];
    }

    /**
     * Collect all 7 Thanawya Amma Arabic unit definitions (cached per request).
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
                'titleAr' => 'الوحدة الأولى — النحو (1): الإملاء والأبنية والنواسخ',
                'titleEn' => 'Unit 1: Grammar (Units 1–3: Spelling, Morphology & Copulas)',
                'summaryAr' => 'الوحدات النحوية الأولى والثانية والثالثة وفق تقسيم كتاب الامتحان: النطق والإملاء (الهمزات والواوات والتاء)، الأبنية والمشتقات والمصادر والمقصور والمنقوص والممدود، والجملة الاسمية والنواسخ والجمل التي لها محل من الإعراب.',
                'topics' => [
                    'الوحدة الأولى نحو: النطق والإملاء (الهمزات وأنواع الواو)',
                    'الوحدة الثانية نحو: الأبنية والمشتقات وإعمالها والمصادر',
                    'الوحدة الثالثة نحو: الجملة الاسمية والنواسخ ومحل الجمل',
                ],
                'bundles' => Unit1NahwPart1Data::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الثانية — النحو (2): المنصوبات والأفعال والأدوات والممنوع من الصرف',
                'titleEn' => 'Unit 2: Grammar (Units 4–7: Accusatives, Verbs, Particles & Diptotes)',
                'summaryAr' => 'الوحدات النحوية الرابعة والخامسة والسادسة والسابعة من كتاب الامتحان: المنصوبات والمكملات والتوابع، بناء الفعل وإعراب المضارع واقتران جواب الشرط بالفاء والتوكيد بالنون، الأدوات والأساليب النحوية، والممنوع من الصرف.',
                'topics' => [
                    'الوحدة الرابعة نحو: المنصوبات والمكملات (المفاعيل، الحال، الاستثناء، التمييز، المنادى، التوابع)',
                    'الوحدة الخامسة نحو: إعراب الفعل وبناؤه وجواب الشرط وتوكيد الفعل بالنون',
                    'الوحدة السادسة نحو: الأدوات وحروف الجر الزائدة والأساليب النحوية',
                    'الوحدة السابعة نحو: الممنوع من الصرف والإعراب التقديري والفرعي',
                ],
                'bundles' => Unit2NahwPart2Data::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الثالثة — البلاغة والتجربة الشعرية',
                'titleEn' => 'Unit 3: Rhetoric & Poetic Experience',
                'summaryAr' => 'تغطية شاملة لمفاتيح البلاغة في النظام الجديد: الصور الخيالية المركبة والممتدة والكلية، المحسنات البديعية وأساليب القصر والإيجاز والإطناب، ومنهج التجربة الشعرية والوحدة الفنية.',
                'topics' => [
                    'علم البيان والصور المركبة والممتدة والكلية',
                    'علم البديع وعلم المعاني (القصر والإيجاز والإطناب)',
                    'التجربة الشعرية والوحدة الفنية والموسيقا الشعرية',
                ],
                'bundles' => Unit3BalaghaData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الرابعة — الأدب والنصوص المتحررة (المدارس الشعرية الست)',
                'titleEn' => 'Unit 4: Literature & Unseen Poetry (6 Modern Schools)',
                'summaryAr' => 'المدارس الشعرية الست المقررة على الثانوية العامة مع ربط كل مدرسة بنصها النموذجي وتدريبات نصوص متحررة محاكية لكتاب الامتحان: الإحياء والبعث، الاتجاه الوجداني، الديوان، أبوللو، المهاجر، والواقعية.',
                'topics' => [
                    'الإحياء والبعث وجيل التطوير + نص «غربة وحنين» لشوقي',
                    'الاتجاه الوجداني (خليل مطران) + نص «المساء»',
                    'مدرسة الديوان + نص «في رثاء ميّ» للعقاد',
                    'مدرسة أبوللو + نص «أهواك يا وطني»',
                    'مدرسة المهاجر + نص «من أنت يا نفسي»',
                    'المدرسة الواقعية والشعر الجديد + نص «النسور»',
                ],
                'bundles' => Unit4AdabPoetryData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة الخامسة — الأدب والنصوص المتحررة (فنون النثر الحديث)',
                'titleEn' => 'Unit 5: Literature & Unseen Prose (Modern Prose Genres)',
                'summaryAr' => 'فنون النثر الحديثة الأربعة وفق تقسيم كتاب الامتحان مع النصوص النثرية التطبيقية والمتحررة: المقال («التكافل الاجتماعي في الإسلام»)، الرواية، القصة القصيرة («الكنيسة نوّرت»)، والمسرحية.',
                'topics' => [
                    'فن المقال + نص «التكافل الاجتماعي في الإسلام» للزيات',
                    'فن الرواية (المفهوم، العناصر، والريادة العربية)',
                    'القصة القصيرة + نص «الكنيسة نوّرت» لإبراهيم أصلان',
                    'فن المسرحية (الهيكل والأسس الفنية وتطور المسرح العربي)',
                ],
                'bundles' => Unit5AdabProseData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة السادسة — القراءة المتحررة والتعبير (النظام الجديد)',
                'titleEn' => 'Unit 6: Unseen Reading & New-System Writing',
                'summaryAr' => 'استراتيجيات كتاب الامتحان لحل القراءة المتحررة العلمية والأدبية واستنتاج العلاقات الضمنية والموازنات، مع إتقان أنماط التعبير الاختياري والمقالي وفق مواصفات ورقة امتحان الثانوية العامة.',
                'topics' => [
                    'القراءة المتحررة العلمية والمعلوماتية (العلاقات والمغزى والربط بإرادة التغيير والبيروني)',
                    'القراءة المتحررة الأدبية والسير الذاتية (الموازنات والموضوعية والدليل)',
                    'التعبير بالنظام الجديد (الزعم والتفنيد، علامات الترقيم، والفقرة المقالية)',
                ],
                'bundles' => Unit6ReadingExpressionData::bundles(),
            ],
            [
                'titleAr' => 'الوحدة السابعة — قصة «الأيام» للدكتور طه حسين',
                'titleEn' => 'Unit 7: Al-Ayyam Novel (Parts 1 & 2)',
                'summaryAr' => 'دراسة تحليلية ونقدية لقصة «الأيام» (الجزء الأول والثاني) بأسئلة الفهم والاستنباط والموازنات مع نصوص القراءة المتحررة وفق أحدث مواصفات امتحان الثانوية العامة.',
                'topics' => [
                    'الجزء الأول (الفصول 1–6): الطفولة، السياج، القناة، والكتّاب',
                    'الجزء الأول (الفصول 7–11): العلم بين مكانتين، سهام القدر، والرحيل إلى القاهرة',
                    'الجزء الثاني (الفصول 1–11): الغرفة، الأزهر، الوحدة، والموازنات الأدبية',
                ],
                'bundles' => Unit7QissaAlAyyamData::bundles(),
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
            'titleEn' => 'Arabic Language — 3rd Secondary (Thanawya Amma)',
            'subjectAr' => self::SUBJECT_AR,
            'subjectEn' => self::SUBJECT_EN,
            'gradeAr' => self::GRADE_AR,
            'gradeSubtitleAr' => 'الثانوية العامة (كافة الشعب) — النظام الجديد وفق تقسيم كتاب الامتحان',
            'gradeSubtitleEn' => 'Thanawya Amma (All Tracks) — New System (Al-Emtehan Structure)',
            'stage' => 'stage-thanawya',
            'term' => 'full_year',
            'tracks' => self::TRACKS,
            'descriptionAr' => 'المنهج الكامل للغة العربية للصف الثالث الثانوي وفق تقسيم كتاب الامتحان والنظام الجديد: 7 وحدات و26 حصة تغطي الوحدات النحوية السبع، البلاغة والتجربة الشعرية، المدارس الأدبية والنصوص المتحررة، فنون النثر، القراءة المتحررة والتعبير، وقصة «الأيام»؛ مع فيديو شرح، ملخص منظم، خريطة مفاهيم، وامتحان نظام جديد (17 سؤال MCQ + 3 أسئلة مقالية بنموذج تصحيح) لكل حصة.',
            'descriptionEn' => 'Complete 3rd Secondary (Thanawya Amma) New-System Arabic curriculum structured like Al-Emtehan: 7 units, 26 lessons with explanation videos, study guides, concept maps, and 20-question (17 MCQ + 3 Essay) exams per lesson.',
            'examCode' => self::COMPREHENSIVE_EXAM_CODE,
            'textbookUrl' => MinistryCurriculumCatalog::officialBooksUrlForStage('stage-thanawya'),
            'externalBooks' => MinistryCurriculumCatalog::externalBooksForCurriculum(self::CURRICULUM_CODE),
            'sortOrder' => 40,
            'units' => $units,
        ];
    }

    /**
     * Build all exams for 3rd Secondary Arabic:
     * 1 comprehensive 35-question New-System exam (30 MCQ + 5 Essay) + 26 dedicated 20-question lesson exams (17 MCQ + 3 Essay each).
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
        $compMcq = [];
        $compEssay = [];

        foreach (self::rawUnits() as $unitIdx => $rawUnit) {
            foreach ($rawUnit['bundles'] as $bundleIdx => $bundle) {
                $exam = $bundle['exam'];
                $lessonExams[] = $exam;

                $qs = $exam['questions'] ?? [];
                $mcqs = array_values(array_filter($qs, fn (array $q) => ($q['type'] ?? 'mcq') !== 'essay'));
                $essays = array_values(array_filter($qs, fn (array $q) => ($q['type'] ?? 'mcq') === 'essay'));

                // Take 1 MCQ from every lesson (26) + 4 extra from key units = 30 MCQs
                if (isset($mcqs[0]) && count($compMcq) < 30) {
                    $compMcq[] = $mcqs[0];
                }
                if (in_array($unitIdx, [0, 1, 2, 5], true) && $bundleIdx === 0 && isset($mcqs[10]) && count($compMcq) < 30) {
                    $compMcq[] = $mcqs[10];
                }

                // Take 5 representative Essay (مقالي) questions across Nahw, Balagha/Adab, Reading, Expression, and Qissa
                if (in_array($unitIdx, [0, 3, 4, 5, 6], true) && $bundleIdx === 0 && isset($essays[0]) && count($compEssay) < 5) {
                    $compEssay[] = $essays[0];
                }
            }
        }

        $comprehensiveQuestions = [];
        $qNum = 1;
        foreach (array_merge($compMcq, $compEssay) as $picked) {
            $picked['id'] = sprintf('s3ar-comp-q%02d', $qNum);
            $picked['questionNumber'] = $qNum;
            $comprehensiveQuestions[] = $picked;
            $qNum++;
        }

        $comprehensiveExam = [
            'code' => self::COMPREHENSIVE_EXAM_CODE,
            'curriculumCode' => self::CURRICULUM_CODE,
            'isLessonExam' => false,
            'term' => 'full_year',
            'titleAr' => 'النموذج الشامل (النظام الجديد: MCQ + مقالي) — اللغة العربية',
            'titleEn' => 'Comprehensive New-System Exam (MCQ + Essay) — 3rd Secondary Arabic',
            'subjectAr' => self::SUBJECT_AR,
            'subjectEn' => self::SUBJECT_EN,
            'gradeAr' => self::GRADE_AR,
            'stage' => 'stage-thanawya',
            'tracks' => self::TRACKS,
            'durationMinutes' => 60,
            'passPercentage' => 50,
            'isBubbleSheet' => false,
            'questions' => $comprehensiveQuestions,
        ];

        $cache = array_merge([$comprehensiveExam], $lessonExams);

        return $cache;
    }
}
