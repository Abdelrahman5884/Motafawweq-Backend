<?php

namespace App\Support\Ministry;

use App\Support\Ministry\Sec3Arabic\Exams\OfficialExpected2026ExamData;
use App\Support\Ministry\Sec3Arabic\Exams\OfficialPast2021ExamData;
use App\Support\Ministry\Sec3Arabic\Exams\OfficialPast2022ExamData;
use App\Support\Ministry\Sec3Arabic\Exams\OfficialPast2023ExamData;
use App\Support\Ministry\Sec3Arabic\Exams\OfficialPast2024ExamData;
use App\Support\Ministry\Sec3Arabic\Exams\OfficialPast2025ExamData;
use App\Support\Ministry\Sec3Arabic\Sec3ArabicPastSupplementData;
use App\Support\Ministry\Sec3Arabic\Unit1NahwExpandedData;
use App\Support\Ministry\Sec3Arabic\Unit1NahwPart1Data;
use App\Support\Ministry\Sec3Arabic\Unit2NahwNawasikhData;
use App\Support\Ministry\Sec3Arabic\Unit2NahwPart2Data;
use App\Support\Ministry\Sec3Arabic\Unit3BalaghaData;
use App\Support\Ministry\Sec3Arabic\Unit3NahwMansubatData;
use App\Support\Ministry\Sec3Arabic\Unit4AdabPoetryData;
use App\Support\Ministry\Sec3Arabic\Unit4NahwVerbsToolsData;
use App\Support\Ministry\Sec3Arabic\Unit5AdabProseData;
use App\Support\Ministry\Sec3Arabic\Unit5BalaghaExpandedData;
use App\Support\Ministry\Sec3Arabic\Unit6PoetryTextsData;
use App\Support\Ministry\Sec3Arabic\Unit6ReadingExpressionData;
use App\Support\Ministry\Sec3Arabic\Unit7ProseReadingExpandedData;
use App\Support\Ministry\Sec3Arabic\Unit7QissaAlAyyamData;
use App\Support\Ministry\Sec3Arabic\Unit8ExpressionQissaRevisionData;
use App\Support\MinistryCurriculumCatalog;

/**
 * Official Egyptian Ministry of Education Curriculum — Complete Unabridged Edition (النظام الجديد — شمول كل الكتب):
 * 3rd Secondary (الصف الثالث الثانوي — الثانوية العامة) — Full Year — Arabic Language (اللغة العربية).
 *
 * Includes 10 Comprehensive Units, 66 Full Lessons covering EVERY rule, sub-rule, poem, prose text,
 * prescribed & unseen reading skill, writing format, all 22 chapters of Al-Ayyam, and 2021–2025 official exam analysis:
 *  - Unit 1: النحو (1): النطق والإملاء والأبنية والمشتقات والمصادر (8 lessons)
 *  - Unit 2: النحو (2): الجملة الاسمية والنواسخ والضمائر ومحل الجمل (5 lessons)
 *  - Unit 3: النحو (3): المنصوبات والمكملات والتوابع (6 lessons)
 *  - Unit 4: النحو (4): الأفعال والأدوات والأساليب والممنوع من الصرف والمعجم (9 lessons)
 *  - Unit 5: البلاغة الكاملة والتجربة الشعرية (5 lessons)
 *  - Unit 6: الأدب الشعري والنصوص الشعرية المقررة والمتحررة (12 lessons)
 *  - Unit 7: الأدب النثري والنصوص النثرية المقررة والمتحررة (6 lessons)
 *  - Unit 8: القراءة (المقررة والمتحررة) والتعبير (الاختياري والمقالي) (7 lessons)
 *  - Unit 9: قصة «الأيام» للدكتور طه حسين — الجزآن الأول والثاني كاملان والموازنات (5 lessons)
 *  - Unit 10: المراجعة النهائية وتحليل امتحانات الثانوية العامة (2021–2025) وتوقعات 2026 (3 lessons)
 *
 * Exams Suite (73 Total Exams — 2,035+ Questions):
 *  - 7 Full Official-Spec 55-Question / 80-Mark / 180-Min Exams (51 MCQ = 70 pts + 4 Essay = 10 pts):
 *      * Expected 2026 Exam per MOE specs (moe-exam-sec3-ar-expected-2026)
 *      * Comprehensive Master Bank from 2021–2025 & 2026 (moe-exam-sec3-ar)
 *      * Official Past First-Session Exams: 2025, 2024, 2023, 2022, 2021
 *  - 66 Dedicated 25-Question Lesson Exams (21 MCQ + 4 Essay each, tagged with past Thanaweya Amma items)
 */
final class Sec3ArabicCatalog
{
    public const CURRICULUM_CODE = 'moe-sec3-ar';

    public const COMPREHENSIVE_EXAM_CODE = 'moe-exam-sec3-ar';

    public const EXPECTED_2026_EXAM_CODE = 'moe-exam-sec3-ar-expected-2026';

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
     * Helper: build a canonical Lesson array + linked New-System Exam (21 MCQ + 4 Essay = 25 Qs).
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
                'durationMinutes' => 45,
                'passPercentage' => 50,
                'isBubbleSheet' => false,
                'questions' => array_values($questions),
            ],
        ];
    }

    /**
     * Index all 66 lesson bundles from all 15 source classes and merge the Past-Exam supplement
     * onto the original 26 lessons so EVERY lesson has 25 questions (21 MCQ + 4 Essay).
     *
     * @return array<string, array{lesson: array<string, mixed>, exam: array<string, mixed>}>
     */
    protected static function indexedBundles(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $sources = array_merge(
            Unit1NahwPart1Data::bundles(),
            Unit1NahwExpandedData::bundles(),
            Unit2NahwNawasikhData::bundles(),
            Unit2NahwPart2Data::bundles(),
            Unit3NahwMansubatData::bundles(),
            Unit4NahwVerbsToolsData::bundles(),
            Unit3BalaghaData::bundles(),
            Unit5BalaghaExpandedData::bundles(),
            Unit4AdabPoetryData::bundles(),
            Unit6PoetryTextsData::bundles(),
            Unit5AdabProseData::bundles(),
            Unit7ProseReadingExpandedData::bundles(),
            Unit6ReadingExpressionData::bundles(),
            Unit7QissaAlAyyamData::bundles(),
            Unit8ExpressionQissaRevisionData::bundles()
        );

        $supplements = Sec3ArabicPastSupplementData::extraQuestionsByExamCode();
        $indexed = [];

        foreach ($sources as $bundle) {
            $lessonId = (string) $bundle['lesson']['id'];
            $examCode = (string) $bundle['exam']['code'];

            if (isset($supplements[$examCode])) {
                $existingQs = $bundle['exam']['questions'] ?? [];
                $extraQs = $supplements[$examCode];

                $mcqs = [];
                $essays = [];
                foreach (array_merge($existingQs, $extraQs) as $q) {
                    if (($q['type'] ?? 'mcq') === 'essay') {
                        $essays[] = $q;
                    } else {
                        $mcqs[] = $q;
                    }
                }

                $merged = [];
                $qNum = 1;
                foreach (array_merge($mcqs, $essays) as $q) {
                    $q['questionNumber'] = $qNum++;
                    $merged[] = $q;
                }

                $bundle['exam']['questions'] = $merged;
                $bundle['exam']['durationMinutes'] = 45;
            }

            $indexed[$lessonId] = $bundle;
        }

        $cache = $indexed;

        return $cache;
    }

    /**
     * Pick ordered bundles for a unit and stamp the canonical unit title onto each exam.
     *
     * @param  list<string>  $lessonIds
     * @return list<array{lesson: array<string, mixed>, exam: array<string, mixed>}>
     */
    protected static function pickBundles(array $lessonIds, string $unitTitleAr): array
    {
        $all = self::indexedBundles();
        $out = [];

        foreach ($lessonIds as $id) {
            if (! isset($all[$id])) {
                continue;
            }
            $bundle = $all[$id];
            $bundle['exam']['unitTitleAr'] = $unitTitleAr;
            $out[] = $bundle;
        }

        return $out;
    }

    /**
     * Collect all 10 comprehensive Thanawya Amma Arabic units (66 lessons total, cached per request).
     *
     * @return list<array<string, mixed>>
     */
    protected static function rawUnits(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $u1Title = 'الوحدة الأولى — النحو (1): النطق والإملاء والأبنية والمشتقات والمصادر';
        $u2Title = 'الوحدة الثانية — النحو (2): الجملة الاسمية والنواسخ والضمائر ومحل الجمل';
        $u3Title = 'الوحدة الثالثة — النحو (3): المنصوبات والمكملات والتوابع';
        $u4Title = 'الوحدة الرابعة — النحو (4): الأفعال والأدوات والأساليب والممنوع من الصرف والمعجم';
        $u5Title = 'الوحدة الخامسة — البلاغة الكاملة والتجربة الشعرية';
        $u6Title = 'الوحدة السادسة — الأدب الشعري والنصوص الشعرية المقررة والمتحررة';
        $u7Title = 'الوحدة السابعة — الأدب النثري والنصوص النثرية المقررة والمتحررة';
        $u8Title = 'الوحدة الثامنة — القراءة (المقررة والمتحررة) والتعبير (الاختياري والمقالي)';
        $u9Title = 'الوحدة التاسعة — قصة «الأيام» للدكتور طه حسين (الجزآن 1 و 2 كاملان والموازنات)';
        $u10Title = 'الوحدة العاشرة — المراجعة النهائية وتحليل امتحانات الثانوية العامة (2021–2025) وتوقعات 2026';

        $cache = [
            [
                'titleAr' => $u1Title,
                'titleEn' => 'Unit 1: Grammar (Units 1–2: Spelling, Morphology, Derivatives & Verbal Nouns)',
                'summaryAr' => 'تغطية شاملة وتفصيلية للوحدتين النحويتين الأولى والثانية من جميع الكتب المرجعية (الوزارة، الامتحان، كيان، الأضواء، الإبداع): النطق والإملاء والهمزات والواوات، إعمال اسم الفاعل وصيغ المبالغة واسم المفعول، اسم التفضيل والزمان والمكان والآلة، المصادر الصريحة والمؤولة والميمية والصناعية واسما المرة والهيئة، المقصور والمنقوص والممدود، والأفعال الملازمة للبناء للمجهول.',
                'topics' => [
                    'النطق والإملاء (القطع والوصل، الهمزة المتوسطة والمتطرفة، أنواع الواو، ألّا/إلّا، ثَمَّ/ثُمَّ)',
                    'اسم الفاعل وصيغ المبالغة واسم المفعول وإعمالهم بالتفصيل',
                    'اسم التفضيل وحالاته + اسما الزمان والمكان + اسم الآلة',
                    'المصادر الصريحة والمؤولة والميمية والصناعية واسما المرة والهيئة',
                    'المقصور والمنقوص والممدود والأفعال الملازمة للبناء للمجهول',
                ],
                'bundles' => self::pickBundles([
                    'sec3-ar-l01',
                    'sec3-ar-l27',
                    'sec3-ar-l28',
                    'sec3-ar-l29',
                    'sec3-ar-l30',
                    'sec3-ar-l31',
                    'sec3-ar-l32',
                    'sec3-ar-l02',
                ], $u1Title),
            ],
            [
                'titleAr' => $u2Title,
                'titleEn' => 'Unit 2: Grammar (Unit 3: Nominal Sentence, Copulas, Pronouns & Clause Positions)',
                'summaryAr' => 'الوحدة الثالثة نحو بالتفصيل الكامل: أحكام المبتدأ والخبر والتقديم والتأخير والحذف وجوباً وجوازاً، كان وأخواتها التامة والناقصة، كاد وأخواتها واقتران خبرها بأن، إنَّ وأخواتها ومواضع كسر وفتح الهمزة وما الكافة واللام المزحلقة، لا النافية للجنس ولا سيّما، والضمائر ومحل الجمل من الإعراب.',
                'topics' => [
                    'المبتدأ والخبر: الأنواع والتقديم والتأخير والحذف وجوباً وجوازاً',
                    'كان وأخواتها التامة والناقصة + كاد وأخواتها (المقاربة والرجاء والشروع)',
                    'إنَّ وأخواتها (كسر وفتح الهمزة، ما الكافة، اللام المزحلقة)',
                    'لا النافية للجنس ولا سيّما + الضمائر والجمل التي لها محل والتي لا محل لها',
                ],
                'bundles' => self::pickBundles([
                    'sec3-ar-l33',
                    'sec3-ar-l34',
                    'sec3-ar-l35',
                    'sec3-ar-l36',
                    'sec3-ar-l03',
                ], $u2Title),
            ],
            [
                'titleAr' => $u3Title,
                'titleEn' => 'Unit 3: Grammar (Unit 4: Accusatives, Complements, Numbers, Vocative & Appositives)',
                'summaryAr' => 'الوحدة الرابعة نحو كاملة بلا اختصار: المفاعيل الخمسة وصور النائب عن المفعول المطلق العشر، الحال وأنواعها والرابط، أسلوب الاستثناء بجميع أدواته، التمييز الملفوظ والملحوظ وتمييز العدد وكناياته (كم وكأي وكذا وبضع ونيّف)، أسلوب النداء والأسماء الخمسة والملحقات، والتوابع الأربعة.',
                'topics' => [
                    'المفاعيل الخمسة (به، المطلق ونائبه، لأجله، معه، فيه)',
                    'الحال وأنواعها + أسلوب الاستثناء (إلّا، غير وسوى، عدا وخلا وحاشا)',
                    'التمييز وتمييز العدد وكنايات العدد (كم، كأي، كذا، بضع، نيّف)',
                    'أسلوب النداء والأسماء الخمسة والملحقات + التوابع الأربعة (النعت، العطف، التوكيد، البدل)',
                ],
                'bundles' => self::pickBundles([
                    'sec3-ar-l37',
                    'sec3-ar-l38',
                    'sec3-ar-l39',
                    'sec3-ar-l40',
                    'sec3-ar-l41',
                    'sec3-ar-l04',
                ], $u3Title),
            ],
            [
                'titleAr' => $u4Title,
                'titleEn' => 'Unit 4: Grammar (Units 5–7: Verbs, Particles, Styles, Diptotes & Dictionary)',
                'summaryAr' => 'الوحدات النحوية الخامسة والسادسة والسابعة كاملة بالتكات الوزارية: بناء الأفعال ونصب وجزم المضارع وأسلوب الشرط واقتران الجواب بالفاء وجواب الطلب، توكيد الفعل بالنون وتأنيثه وإسناده للضمائر، الأدوات وحروف الجر الزائدة والشبيه بالزائد، الأساليب النحوية وأسماء الأفعال، الممنوع من الصرف، العلامات الأصلية والفرعية والمقدرة، والكشف في المعجم.',
                'topics' => [
                    'بناء الأفعال ورفع ونصب وجزم المضارع واقتران جواب الشرط بالفاء وجواب الطلب',
                    'توكيد الفعل بالنون وتأنيثه مع الفاعل وإسناد الأفعال للضمائر',
                    'الأدوات النحوية وحروف الجر الزائدة (من، الباء، الكاف) ورُبَّ',
                    'الأساليب المقررة (التعجب، الاختصاص، الإغراء والتحذير، المدح والذم، أسماء الأفعال)',
                    'الممنوع من الصرف + علامات الإعراب الأصلية والفرعية والمقدرة + الكشف في المعجم',
                ],
                'bundles' => self::pickBundles([
                    'sec3-ar-l42',
                    'sec3-ar-l43',
                    'sec3-ar-l44',
                    'sec3-ar-l05',
                    'sec3-ar-l45',
                    'sec3-ar-l46',
                    'sec3-ar-l06',
                    'sec3-ar-l07',
                    'sec3-ar-l47',
                ], $u4Title),
            ],
            [
                'titleAr' => $u5Title,
                'titleEn' => 'Unit 5: Complete Rhetoric, New-System Imagery & Poetic Experience',
                'summaryAr' => 'موسوعة البلاغة للثانوية العامة كاملة: علم البيان (التشبيه والاستعارة والكناية والمجاز المرسل)، الصور الشعرية الحديثة (الممتدة بالترشيح والتجريد، المركبة المتداخلة، المبتكرة، الكلية)، علم البديع، علم المعاني (الإيجاز والإطناب والقصر والتوكيد والخبر والإنشاء)، والتجربة الشعرية والوحدة الفنية والموازنات البلاغية.',
                'topics' => [
                    'علم البيان الكامل (التشبيه، الاستعارة، الكناية، المجاز المرسل)',
                    'الصورة الشعرية في النظام الجديد (الممتدة، المركبة، المبتكرة، الكلية)',
                    'علم البديع (المحسنات اللفظية والمعنوية في الشعر والنثر)',
                    'علم المعاني (الإيجاز والإطناب والقصر والتوكيد والخبر والإنشاء)',
                    'التجربة الشعرية والوحدة الفنية والموسيقا الشعرية والموازنات البلاغية',
                ],
                'bundles' => self::pickBundles([
                    'sec3-ar-l08',
                    'sec3-ar-l48',
                    'sec3-ar-l09',
                    'sec3-ar-l49',
                    'sec3-ar-l10',
                ], $u5Title),
            ],
            [
                'titleAr' => $u6Title,
                'titleEn' => 'Unit 6: Poetry Schools Literature & Full Prescribed + Unseen Poetry Analysis',
                'summaryAr' => 'المدارس الشعرية الست المقررة بجميع تفاصيلها في كتاب الوزارة والامتحان وكيان والأضواء، يلي كل مدرسة حصة مستقلة مخصصة للتحليل الشامل للنص الشعري النموذجي بيتاً بيتاً ومقطعاً مقطعاً مع تطبيقات نصوص شعرية متحررة لكل مدرسة.',
                'topics' => [
                    'الإحياء والبعث وجيل التطوير + التحليل الشامل لنص «غربة وحنين»',
                    'الاتجاه الوجداني (خليل مطران) + التحليل الشامل لنص «المساء»',
                    'مدرسة الديوان + التحليل الشامل لنص «في رثاء ميّ» للعقاد',
                    'مدرسة أبوللو + التحليل الشامل لنص «أهواك يا وطني»',
                    'مدرسة المهاجر + التحليل الشامل لنص «من أنت يا نفسي»',
                    'المدرسة الواقعية والشعر الجديد + التحليل الشامل لنص «النسور»',
                ],
                'bundles' => self::pickBundles([
                    'sec3-ar-l11',
                    'sec3-ar-l50',
                    'sec3-ar-l12',
                    'sec3-ar-l51',
                    'sec3-ar-l13',
                    'sec3-ar-l52',
                    'sec3-ar-l14',
                    'sec3-ar-l53',
                    'sec3-ar-l15',
                    'sec3-ar-l54',
                    'sec3-ar-l16',
                    'sec3-ar-l55',
                ], $u6Title),
            ],
            [
                'titleAr' => $u7Title,
                'titleEn' => 'Unit 7: Modern Prose Literature & Full Prescribed + Unseen Prose Analysis',
                'summaryAr' => 'فنون النثر الحديث الأربعة بالتفصيل الكامل (المقال، الرواية، القصة القصيرة، المسرحية) مع حصص تحليل مستقلة وشاملة لنصّي «التكافل الاجتماعي في الإسلام» للزيات و«الكنيسة نوّرت» لإبراهيم أصلان وتطبيقات نصوص نثرية وقصصية متحررة.',
                'topics' => [
                    'فن المقال ومذهب المحافظين + التحليل الشامل لنص «التكافل الاجتماعي في الإسلام»',
                    'فن الرواية وتطورها في الأدب العربي وريادة نجيب محفوظ',
                    'فن القصة القصيرة والفروق الجوهرية + التحليل الشامل لنص «الكنيسة نوّرت»',
                    'فن المسرحية (الهيكل والأسس الفنية والوحدة المسرحية وتطور المسرح العربي)',
                ],
                'bundles' => self::pickBundles([
                    'sec3-ar-l17',
                    'sec3-ar-l56',
                    'sec3-ar-l18',
                    'sec3-ar-l19',
                    'sec3-ar-l57',
                    'sec3-ar-l20',
                ], $u7Title),
            ],
            [
                'titleAr' => $u8Title,
                'titleEn' => 'Unit 8: Prescribed & Unseen Reading + New-System Expression (MCQ & Essay)',
                'summaryAr' => 'دروس القراءة المقررة الأربعة كمفاتيح للربط والاستنتاج (إرادة التغيير، أبو الريحان البيروني، القدس مدينة عربية إسلامية، العلم في الإسلام)، ثم استراتيجيات القراءة المتحررة العلمية والأدبية والموازنات، والتعبير الاختياري والمقالي الكامل وفق نموذج تصحيح الوزارة (4 درجات).',
                'topics' => [
                    'القراءة المقررة: «إرادة التغيير»، «أبو الريحان البيروني»، «القدس»، «العلم في الإسلام»',
                    'القراءة المتحررة العلمية والأدبية واستنتاج العلاقات والمغزى والموازنات',
                    'التعبير الاختياري: الأنماط التنظيمية، علامات الترقيم، الروابط، والكنايات',
                    'التعبير المقالي (4 درجات): الكلمة الافتتاحية والختامية والرسالة والمقال الإقناعي',
                ],
                'bundles' => self::pickBundles([
                    'sec3-ar-l58',
                    'sec3-ar-l59',
                    'sec3-ar-l21',
                    'sec3-ar-l22',
                    'sec3-ar-l23',
                    'sec3-ar-l60',
                    'sec3-ar-l61',
                ], $u8Title),
            ],
            [
                'titleAr' => $u9Title,
                'titleEn' => 'Unit 9: Al-Ayyam Novel by Taha Hussein (All 22 Chapters & Critical Comparisons)',
                'summaryAr' => 'تحليل تفصيلي وشامل لجميع فصول قصة «الأيام» (الجزء الأول: الفصول 1–11، والجزء الثاني: الفصول 1–11) بأسئلة الفهم والاستنباط النفسي والموازنات الأدبية والأسئلة المقالية الرسمية المطبقة في امتحانات الثانوية العامة.',
                'topics' => [
                    'الجزء الأول (الفصول 1–6): السياج، القناة، الأسرة، الكتّاب، والاحتياط في اللفظ',
                    'الجزء الأول (الفصول 7–11): الاستعداد للأزهر، العلم بين مكانتين، وسهام القدر',
                    'الجزء الثاني (الفصول 1–6): الأطوار الثلاثة، حب الأزهر، الوحدة، الحاج علي، ومحمد عبده',
                    'الجزء الثاني (الفصول 7–11): قدوم ابن خالته، التمرد، الشيخ المرصفي، وبنك الموازنات الشاملة',
                ],
                'bundles' => self::pickBundles([
                    'sec3-ar-l24',
                    'sec3-ar-l25',
                    'sec3-ar-l62',
                    'sec3-ar-l63',
                    'sec3-ar-l26',
                ], $u9Title),
            ],
            [
                'titleAr' => $u10Title,
                'titleEn' => 'Unit 10: Final Revision, Official Past Exams Analysis (2021–2025) & 2026 MOE Specs',
                'summaryAr' => 'تحليل عملي ومفصّل لأفكار وتكات امتحانات الثانوية العامة الرسمية من 2021 حتى 2025 (الدور الأول)، مع خارطة مراجعة ليلة الامتحان ومواصفات وقرارات وزارة التربية والتعليم لورقة الامتحان الرسمية (55 سؤالاً — 80 درجة: 51 اختيار من متعدد + 4 أسئلة مقالية).',
                'topics' => [
                    'تحليل وحل أفكار امتحانات الثانوية العامة الرسمية (2021، 2022، 2023)',
                    'تحليل وحل أفكار امتحانات الثانوية العامة الرسمية (2024، 2025) والأسئلة المقالية',
                    'مراجعة ليلة الامتحان الشاملة وقرارات ومواصفات ورقة امتحان الثانوية العامة (55 سؤالاً / 80 درجة)',
                ],
                'bundles' => self::pickBundles([
                    'sec3-ar-l64',
                    'sec3-ar-l65',
                    'sec3-ar-l66',
                ], $u10Title),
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
            'gradeSubtitleAr' => 'الثانوية العامة (كافة الشعب) — المنهج الموسوعي الكامل + امتحانات السنين السابقة (2021–2025) والمتوقع 2026',
            'gradeSubtitleEn' => 'Thanawya Amma (All Tracks) — Unabridged 66-Lesson Curriculum + Official Past Exams (2021–2025) & Expected 2026',
            'stage' => 'stage-thanawya',
            'term' => 'full_year',
            'tracks' => self::TRACKS,
            'descriptionAr' => 'المنهج الموسوعي الكامل للغة العربية للصف الثالث الثانوي بلا اختصار (وفق كتاب الوزارة، الامتحان، كيان، الأضواء، الإبداع): 10 وحدات و66 حصة تفصيلية تغطي جميع دروس النحو للوحدات السبع، البلاغة والصور الحديثة والتجربة الشعرية، المدارس الأدبية الست والنصوص الشعرية والنثرية المقررة والمتحررة، دروس القراءة المقررة والمتحررة، التعبير الاختياري والمقالي، قصة «الأيام» كاملة (22 فصلاً)، وتحليل امتحانات الثانوية العامة (2021–2025)؛ مع فيديو شرح، ملخص تفصيلي، خريطة مفاهيم، واختبار 25 سؤالاً (21 MCQ + 4 مقالي) لكل حصة، بالإضافة إلى 7 امتحانات ثانوية عامة كاملة بمواصفات الوزارة (55 سؤالاً — 80 درجة: امتحانات 2021–2025 الرسمية + الامتحان المتوقع 2026 + البنك الشامل).',
            'descriptionEn' => 'Complete unabridged 3rd Secondary (Thanawya Amma) Arabic curriculum: 10 units, 66 detailed lessons with videos, study guides, concept maps, and 25-question (21 MCQ + 4 Essay) exams per lesson, plus 7 full 55-question / 80-mark official-spec exams (Past 2021–2025 First Session + Expected 2026 + Master Bank).',
            'examCode' => self::COMPREHENSIVE_EXAM_CODE,
            'textbookUrl' => MinistryCurriculumCatalog::officialBooksUrlForStage('stage-thanawya'),
            'externalBooks' => MinistryCurriculumCatalog::externalBooksForCurriculum(self::CURRICULUM_CODE),
            'sortOrder' => 40,
            'units' => $units,
        ];
    }

    /**
     * Build the Comprehensive Master Bank Exam (`moe-exam-sec3-ar`) adhering strictly to official MOE specs:
     * 55 questions / 80 marks / 180 minutes (51 MCQ = 32×1 + 19×2 = 70 pts + 4 Essay = 2+2+2+4 = 10 pts),
     * assembling real past Thanaweya Amma exam questions across 2021–2025 with intact reading/poetry/prose passages.
     *
     * @param  array<string, array<string, mixed>>  $officialByYear
     * @return array<string, mixed>
     */
    protected static function buildComprehensiveMasterExam(array $officialByYear): array
    {
        $qByYear = [];
        foreach ($officialByYear as $year => $ex) {
            $map = [];
            foreach ($ex['questions'] as $q) {
                $map[(int) $q['questionNumber']] = $q;
            }
            $qByYear[$year] = $map;
        }

        $picked = [];

        // Q01–Q06: Complete Information Reading passage + 6 Qs (4×1 + 2×2 = 8 pts) from 2025
        for ($n = 1; $n <= 6; $n++) {
            $picked[] = $qByYear['2025'][$n];
        }

        // Q07–Q12: Complete Literary Reading + Al-Ayyam comparison + 6 Qs (5×1 + 1×2 = 7 pts) from 2024
        for ($n = 7; $n <= 12; $n++) {
            $picked[] = $qByYear['2024'][$n];
        }

        // Q13–Q21: Complete Unseen Poetry 7-verse poem + Rhetoric/Adab + 9 Qs (3×1 + 6×2 = 15 pts) from 2023
        for ($n = 13; $n <= 21; $n++) {
            $picked[] = $qByYear['2023'][$n];
        }

        // Q22–Q24: Applied Literature (2×1 + 1×2 = 4 pts) from 2022 & 2021
        $picked[] = $qByYear['2022'][22];
        $picked[] = $qByYear['2021'][23];
        $picked[] = $qByYear['2025'][24];

        // Q25–Q30: Complete Unseen Prose passage + 6 Qs (2×1 + 4×2 = 10 pts) from 2022
        for ($n = 25; $n <= 30; $n++) {
            $picked[] = $qByYear['2022'][$n];
        }

        // Q31–Q47: 17 Iconic Official Nahw questions curated across ALL 5 years 2021–2025 (14×1 + 3×2 = 20 pts)
        $nahwPlan = [
            ['2024', 31], ['2024', 32], ['2024', 33], ['2024', 34],
            ['2023', 31], ['2023', 32], ['2023', 33],
            ['2025', 31], ['2025', 32], ['2025', 33],
            ['2022', 31], ['2022', 32],
            ['2021', 31], ['2021', 32],
            // 3 high-difficulty 2-point Nahw questions (Q45–Q47)
            ['2024', 45], ['2023', 46], ['2025', 47],
        ];
        foreach ($nahwPlan as [$yr, $num]) {
            $picked[] = $qByYear[$yr][$num];
        }

        // Q48–Q51: 4 Official Expression MCQs (2×1 + 2×2 = 6 pts) across 2021–2025
        $picked[] = $qByYear['2021'][48];
        $picked[] = $qByYear['2023'][49];
        $picked[] = $qByYear['2024'][50];
        $picked[] = $qByYear['2025'][51];

        // Q52–Q55: 4 Official Essay questions (2 + 2 + 2 + 4 = 10 pts) matching passages & past years
        $picked[] = $qByYear['2025'][52]; // Info reading essay matching Q01–Q06 passage (2 pts)
        $picked[] = $qByYear['2024'][53]; // Al-Ayyam essay (2 pts)
        $picked[] = $qByYear['2024'][54]; // Authentic 2024 Nahw essay (2 pts)
        $picked[] = $qByYear['2023'][55]; // Official 2023 Opening Speech essay (4 pts)

        $questions = [];
        $qNum = 1;
        foreach ($picked as $q) {
            $q['id'] = sprintf('s3ar-comp-q%02d', $qNum);
            $q['questionNumber'] = $qNum;
            $questions[] = $q;
            $qNum++;
        }

        return [
            'code' => self::COMPREHENSIVE_EXAM_CODE,
            'curriculumCode' => self::CURRICULUM_CODE,
            'isLessonExam' => false,
            'examCategory' => 'comprehensive',
            'examYear' => 2026,
            'term' => 'full_year',
            'titleAr' => 'النموذج الشامل المجمع — بنك أسئلة امتحانات الثانوية العامة (2021–2025) (55 سؤالاً / 80 درجة)',
            'titleEn' => 'Comprehensive Master Bank Exam (Past Thanawya Amma 2021–2025) — 55 Qs / 80 Marks',
            'subjectAr' => self::SUBJECT_AR,
            'subjectEn' => self::SUBJECT_EN,
            'gradeAr' => self::GRADE_AR,
            'stage' => 'stage-thanawya',
            'tracks' => self::TRACKS,
            'durationMinutes' => 180,
            'passPercentage' => 50,
            'isBubbleSheet' => false,
            'questions' => $questions,
        ];
    }

    /**
     * Build all 73 exams for 3rd Secondary Arabic:
     * - 1 Expected 2026 Exam (55 Qs / 80 Marks / 180 min) per MOE decisions
     * - 1 Comprehensive Master Bank Exam (55 Qs / 80 Marks / 180 min) from past 2021–2025 exams
     * - 5 Official Past First-Session Thanawya Amma Exams (2025, 2024, 2023, 2022, 2021 — 55 Qs / 80 Marks each)
     * - 66 Dedicated 25-Question Lesson Exams (21 MCQ + 4 Essay each)
     *
     * @return list<array<string, mixed>>
     */
    public static function exams(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $expected2026 = OfficialExpected2026ExamData::exam();
        $past2025 = OfficialPast2025ExamData::exam();
        $past2024 = OfficialPast2024ExamData::exam();
        $past2023 = OfficialPast2023ExamData::exam();
        $past2022 = OfficialPast2022ExamData::exam();
        $past2021 = OfficialPast2021ExamData::exam();

        $comprehensiveExam = self::buildComprehensiveMasterExam([
            '2025' => $past2025,
            '2024' => $past2024,
            '2023' => $past2023,
            '2022' => $past2022,
            '2021' => $past2021,
        ]);

        $lessonExams = [];
        foreach (self::rawUnits() as $rawUnit) {
            foreach ($rawUnit['bundles'] as $bundle) {
                $lessonExams[] = $bundle['exam'];
            }
        }

        $cache = array_merge(
            [
                $expected2026,
                $comprehensiveExam,
                $past2025,
                $past2024,
                $past2023,
                $past2022,
                $past2021,
            ],
            $lessonExams
        );

        return $cache;
    }
}
