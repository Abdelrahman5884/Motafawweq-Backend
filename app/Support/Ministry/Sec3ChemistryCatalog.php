<?php

namespace App\Support\Ministry;

use App\Support\Ministry\Sec3Chemistry\Exams\OfficialExpected2026ExamData;
use App\Support\Ministry\Sec3Chemistry\Exams\OfficialPast2021ExamData;
use App\Support\Ministry\Sec3Chemistry\Exams\OfficialPast2022ExamData;
use App\Support\Ministry\Sec3Chemistry\Exams\OfficialPast2023ExamData;
use App\Support\Ministry\Sec3Chemistry\Exams\OfficialPast2024ExamData;
use App\Support\Ministry\Sec3Chemistry\Exams\OfficialPast2025ExamData;
use App\Support\Ministry\Sec3Chemistry\Unit1TransitionElementsData;
use App\Support\Ministry\Sec3Chemistry\Unit2ChemicalAnalysisData;
use App\Support\Ministry\Sec3Chemistry\Unit3ChemicalEquilibriumData;
use App\Support\Ministry\Sec3Chemistry\Unit4ElectrochemistryData;
use App\Support\Ministry\Sec3Chemistry\Unit5OrganicHydrocarbonsData;
use App\Support\Ministry\Sec3Chemistry\Unit6OrganicDerivativesRevisionData;
use App\Support\MinistryCurriculumCatalog;

/**
 * Official Egyptian Ministry of Education Curriculum — Complete Unabridged Edition (النظام الجديد — شمول كل الكتب):
 * 3rd Secondary (الصف الثالث الثانوي — الثانوية العامة) — Full Year — Chemistry (الكيمياء).
 *
 * Includes 6 Comprehensive Units, 36 Full Lessons covering EVERY concept, balanced equation, calculation,
 * precipitate/color test, electrochemical cell, organic family, conversion scheme, and 2021–2025 exam analysis:
 *  - Unit 1 (Ch. 1): العناصر الانتقالية والحديد وأكاسيده والسبائك (6 lessons)
 *  - Unit 2 (Ch. 2): التحليل الكيميائي الوصفي والكمي — المعايرة والتطاير والترسيب (6 lessons)
 *  - Unit 3 (Ch. 3): الاتزان الكيميائي والأيوني — لوشاتيليه و pH والتميؤ و Ksp (6 lessons)
 *  - Unit 4 (Ch. 4): الكيمياء الكهربية — الخلايا الجلفانية والإلكتروليتية وقوانين فاراداي (6 lessons)
 *  - Unit 5 (Ch. 5 Part 1): الكيمياء العضوية — الهيدروكربونات الأليفاتية والأروماتية (6 lessons)
 *  - Unit 6 (Ch. 5 Part 2 + Revision): مشتقات الهيدروكربونات والمراجعة النهائية وتحليل امتحانات (2021–2025) (6 lessons)
 *
 * Exams Suite (43 Total Exams — 1,222 Questions):
 *  - 7 Full Official-Spec 46-Question / 60-Mark / 180-Min Exams (44 MCQ = 32×1 + 12×2 = 56 pts + 2 Essay = 2×2 = 4 pts):
 *      * Expected 2026 Exam per MOE specs (moe-exam-sec3-chem-expected-2026)
 *      * Comprehensive Master Bank from 2021–2025 (moe-exam-sec3-chem)
 *      * Official Past First-Session Exams: 2025, 2024, 2023, 2022, 2021
 *  - 36 Dedicated 25-Question Lesson Exams (21 MCQ + 4 Essay each)
 */
final class Sec3ChemistryCatalog
{
    public const CURRICULUM_CODE = 'moe-sec3-chem';

    public const COMPREHENSIVE_EXAM_CODE = 'moe-exam-sec3-chem';

    public const EXPECTED_2026_EXAM_CODE = 'moe-exam-sec3-chem-expected-2026';

    public const GRADE_AR = 'الصف الثالث الثانوي';

    public const SUBJECT_AR = 'الكيمياء';

    public const SUBJECT_EN = 'Chemistry';

    public const TRACKS = ['علمي علوم', 'علمي رياضة', 'علمي علوم لغات', 'علمي رياضة لغات', 'أزهر'];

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
     * Helper: build a canonical Chemistry Lesson array + linked New-System Exam (21 MCQ + 4 Essay = 25 Qs).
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
                'titleEn' => "New-System Chemistry Exam (MCQ + Essay): {$titleAr}",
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
     * Collect all 6 comprehensive Thanawya Amma Chemistry units (36 lessons total, cached per request).
     *
     * @return list<array<string, mixed>>
     */
    protected static function rawUnits(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $u1Title = 'الباب الأول: العناصر الانتقالية والحديد وأكاسيده والسبائك';
        $u2Title = 'الباب الثاني: التحليل الكيميائي (الوصفي والكمي)';
        $u3Title = 'الباب الثالث: الاتزان الكيميائي والاتزان الأيوني';
        $u4Title = 'الباب الرابع: الكيمياء الكهربية وتطبيقاتها الصناعية';
        $u5Title = 'الباب الخامس (١): الكيمياء العضوية — الهيدروكربونات الأليفاتية والأروماتية';
        $u6Title = 'الباب الخامس (٢): مشتقات الهيدروكربونات والمراجعة النهائية (2021–2026)';

        $stampUnit = static function (array $bundles, string $unitTitleAr): array {
            return array_map(static function (array $bundle) use ($unitTitleAr): array {
                $bundle['exam']['unitTitleAr'] = $unitTitleAr;

                return $bundle;
            }, $bundles);
        };

        $cache = [
            [
                'titleAr' => $u1Title,
                'titleEn' => 'Chapter 1: Transition Elements, Iron Extraction, Alloys & Iron Oxides',
                'summaryAr' => 'تغطية شاملة وتفصيلية للباب الأول وفق كتاب الوزارة والامتحان ومندليف والأيزو: موقع السلسلة الانتقالية الأولى وأهميتها الاقتصادية، التركيب الإلكتروني الشاذ وحالات التأكسد، الخواص العامة (الكتلة الذرية، نصف القطر، المغناطيسية، الحفز، الألوان)، خامات الحديد واستخلاصه في الفرن العالي وفرن مدركس، أنواع السبائك، وتفاعلات الحديد وأكاسيده الثلاثة ومخطط تحويلاتها.',
                'topics' => [
                    'السلسلة الانتقالية الأولى (Sc₂₁ → Zn₃₀) والأهمية الاقتصادية والسبائك',
                    'التركيب الإلكتروني وحالات التأكسد والعنصر الانتقالي وغير الانتقالي',
                    'الخواص العامة: الكتلة الذرية، نصف القطر، العزم المغناطيسي، النشاط الحفزي، والأيونات الملونة',
                    'خامات الحديد والتجهيز (التحميص) والاختزال (الفرن العالي ومدركس) وإنتاج الصلب',
                    'السبائك (البينية، الاستبدالية، البينفلزية) وتفاعلات الحديد وظاهرة الخمول',
                    'أكاسيد الحديد الثلاثة (FeO و Fe₂O₃ و Fe₃O₄) ومخطط الأكسدة والاختزال الحراري',
                ],
                'bundles' => $stampUnit(Unit1TransitionElementsData::bundles(), $u1Title),
            ],
            [
                'titleAr' => $u2Title,
                'titleEn' => 'Chapter 2: Chemical Analysis (Qualitative Anions/Cations & Quantitative Titration/Gravimetric)',
                'summaryAr' => 'شرح موسوعي كامل للباب الثاني بالتجارب الأساسية والتأكيدية ومعادلاتها وألوان الرواسب: الكشف عن أنيونات مجموعات HCl المخفف و H₂SO₄ المركز و BaCl₂، الكشف عن الكاتيونات والمجموعات التحليلية، قوانين المول والمعايرة والأدلة الأربعة، مسائل المخاليط والنسبة المئوية والمادة المحددة، ومسائل التحليل الكتلي بالتطاير والترسيب.',
                'topics' => [
                    'الكشف عن أنيونات مجموعة HCl المخفف (CO₃²⁻، HCO₃⁻، SO₃²⁻، S²⁻، S₂O₃²⁻، NO₂⁻)',
                    'الكشف عن أنيونات مجموعة H₂SO₄ المركز (Cl⁻، Br⁻، I⁻، NO₃⁻) ومجموعة BaCl₂ (PO₄³⁻، SO₄²⁻)',
                    'الكشف عن الكاتيونات والمجموعات التحليلية (الأولى، الثانية، الثالثة Al³⁺/Fe²⁺/Fe³⁺، الخامسة Ca²⁺)',
                    'قوانين المول وأساسيات التحليل الحجمي (المعايرة) والأدلة الكيميائية الأربعة',
                    'مسائل المعايرة المتقدمة: المخاليط، الشوائب، المادة المحددة والفائض، والمعايرة العكسية',
                    'التحليل الكمي الكتلي: التطاير (ماء التبلور) ومسائل الترسيب الكمي',
                ],
                'bundles' => $stampUnit(Unit2ChemicalAnalysisData::bundles(), $u2Title),
            ],
            [
                'titleAr' => $u3Title,
                'titleEn' => 'Chapter 3: Chemical & Ionic Equilibrium (Kc, Kp, Le Chatelier, pH, Hydrolysis & Ksp)',
                'summaryAr' => 'تغطية تفصيلية للباب الثالث بالمنحنيات البيانية والمسائل المحلولة: التفاعلات التامة والانعكاسية ومعدل التفاعل، قانون فعل الكتلة وحساب Kc و Kp وجداول الاتزان، قاعدة لوشاتيليه وتأثير الضغط والحرارة والعامل الحفاز، الاتزان الأيوني وقانون استفالد للتخفيف، تأين الماء وحسابات pH و pOH والتميؤ، وحاصل الإذابة Ksp والأيون المشترك.',
                'topics' => [
                    'التفاعلات التامة والانعكاسية ومعدل التفاعل والعوامل الستة المؤثرة عليه',
                    'قانون فعل الكتلة وثابت الاتزان Kc و Kp وخواصهما وحسابات الاتزان',
                    'قاعدة لوشاتيليه والمنحنيات البيانية وتأثير الحرارة والضغط والتركيز والحفاز',
                    'الاتزان الأيوني والإلكتروليتات الضعيفة وقانون استفالد للتخفيف (α و Ka و Kb)',
                    'الحاصل الأيوني للماء (Kw) والأس الهيدروجيني (pH و pOH) وتميؤ الأملاح',
                    'حاصل الإذابة (Ksp) ودرجة الذوبانية ومسائل الترسيب وتأثير الأيون المشترك',
                ],
                'bundles' => $stampUnit(Unit3ChemicalEquilibriumData::bundles(), $u3Title),
            ],
            [
                'titleAr' => $u4Title,
                'titleEn' => 'Chapter 4: Electrochemistry (Galvanic Cells, EMF Series, Corrosion, Electrolysis & Faraday Laws)',
                'summaryAr' => 'شرح كامل ومنظم للباب الرابع: الأكسدة والاختزال وخلية دانيال والقنطرة الملحية والرمز الاصطلاحي، قطب الهيدروجين القياسي ومتسلسلة الجهود الكهربية وتطبيقاتها، الخلايا الجلفانية الأولية والثانوية (الزئبق، الوقود، الرصاص، الليثيوم)، تآكل المعادن والغطاء الأنودي والكاثودي، الخلايا الإلكتروليتية وقوانين فاراداي، والتطبيقات الصناعية (الطلاء، استخلاص الألومنيوم، تنقية النحاس).',
                'topics' => [
                    'خلية دانيال والقنطرة الملحية والرمز الاصطلاحي وحساب القوة الدافعة الكهربية (EMF)',
                    'قطب الهيدروجين القياسي (SHE) ومتسلسلة الجهود الكهربية وتوقع تلقائية التفاعلات',
                    'الخلايا الأولية (الزئبق والوقود) والثانوية (بطارية الرصاص الحامضية وأيون الليثيوم)',
                    'ميكانيكية صدأ الحديد وطرق الحماية (الغطاء الكاثودي والغطاء الأنودي والقطب المضحي)',
                    'الخلايا الإلكتروليتية والتحليل الكهربي للمصاهير والمحاليل وقوانين فاراداي',
                    'التطبيقات الصناعية للتحليل الكهربي: الطلاء، استخلاص الألومنيوم، وتنقية النحاس',
                ],
                'bundles' => $stampUnit(Unit4ElectrochemistryData::bundles(), $u4Title),
            ],
            [
                'titleAr' => $u5Title,
                'titleEn' => 'Chapter 5 (Part 1): Organic Chemistry — Aliphatic & Aromatic Hydrocarbons',
                'summaryAr' => 'النصف الأول من الكيمياء العضوية كاملاً بلا اختصار: نظرية القوة الحيوية وتجربة فوهلر والأيزومريزم، تسمية وتحضيرات وتفاعلات الألكانات والتكسير الحراري الحفزي، الألكينات وقاعدة ماركونيكوف وتفاعل باير والبلمرة بالإضافة، الألكاينات والهيدرة الحفزية والألكانات الحلقية، والبنزين العطري (تركيب كيكولي، التسمية، التحضير، الاستبدال والإضافة، والمنظف الصناعي).',
                'topics' => [
                    'مقدمة العضوية وتجربة فوهلر والكشف عن الكربون والهيدروجين والمشابهة الجزيئية (الأيزومريزم)',
                    'الألكانات (تسمية IUPAC، تحضير الميثان، الهلجنة بالاستبدال، والتكسير الحراري الحفزي)',
                    'الألكينات (الإيثين، قاعدة ماركونيكوف، تفاعل باير، والبلمرة بالإضافة)',
                    'الألكاينات (الأسيتيلين، الهيدرة الحفزية) والألكانات الحلقية ونشاطها',
                    'البنزين العطري: تركيب كيكولي، المجموعات الموجهة، وطرق التحضير الخمس',
                    'تفاعلات البنزين (الإضافة والاستبدال والنيترة والسلفنة) والمنظف الصناعي ومخطط الهيدروكربونات',
                ],
                'bundles' => $stampUnit(Unit5OrganicHydrocarbonsData::bundles(), $u5Title),
            ],
            [
                'titleAr' => $u6Title,
                'titleEn' => 'Chapter 5 (Part 2) & Final Revision: Hydrocarbon Derivatives & Past Exams Analysis (2021–2026)',
                'summaryAr' => 'النصف الثاني من الكيمياء العضوية والمراجعة النهائية الشاملة: الكحولات (التصنيف والتسمية والتحضير والأكسدة والكحولات عديدة الهيدروكسيل)، الفينولات وحمض البكريك والباكليت، الأحماض الكربوكسيلية الأليفاتية والأروماتية وأهم الأحماض الحيوية، الإسترات والتحلل المائي والنشادري والأسبرين وزيت المروخ والداكرون، والمراجعة النهائية الموسوعية وتحليل أفكار امتحانات الثانوية العامة (2021–2025) وتوقعات 2026.',
                'topics' => [
                    'الكحولات: التصنيف والتسمية وطرق تحضير الإيثانول والخواص الفيزيائية',
                    'تفاعلات الكحولات والأكسدة والكحولات عديدة الهيدروكسيل (الإيثيلين جليكول والجليسرول والسوربيتول)',
                    'الفينولات (حمض الكربوليك، البكريك، الباكليت) والمقارنة الشاملة بين الكحول والفينول والحمض',
                    'الأحماض الكربوكسيلية الأليفاتية والأروماتية (الفورميك، الأسيتيك، البنزويك، الساليسيليك، الستريك، اللاكتيك)',
                    'الإسترات (الأسترة، التحلل المائي والنشادري، الزيوت والدهون، الأسبرين، زيت المروخ، والداكرون)',
                    'المراجعة النهائية: مخططات التحويلات، جدول الألوان والرواسب، وتحليل امتحانات (2021–2025) ومواصفات 2026',
                ],
                'bundles' => $stampUnit(Unit6OrganicDerivativesRevisionData::bundles(), $u6Title),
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
            'titleAr' => 'الكيمياء',
            'titleEn' => 'Chemistry — 3rd Secondary (Thanawya Amma)',
            'subjectAr' => self::SUBJECT_AR,
            'subjectEn' => self::SUBJECT_EN,
            'gradeAr' => self::GRADE_AR,
            'gradeSubtitleAr' => 'الثانوية العامة (علمي علوم وعلمي رياضة) — المنهج الموسوعي الكامل + امتحانات السنين السابقة (2021–2025) والمتوقع 2026',
            'gradeSubtitleEn' => 'Thanawya Amma (Scientific Tracks) — Unabridged 36-Lesson Curriculum + Official Past Exams (2021–2025) & Expected 2026',
            'stage' => 'stage-thanawya',
            'term' => 'full_year',
            'tracks' => self::TRACKS,
            'descriptionAr' => 'المنهج الموسوعي الكامل للكيمياء للصف الثالث الثانوي بلا اختصار (وفق كتاب الوزارة، الامتحان، مندليف، الأيزو، والتفوق): 6 وحدات تغطي الأبواب الخمسة كاملة في 36 حصة تفصيلية (العناصر الانتقالية والحديد، التحليل الكيميائي الوصفي والكمي، الاتزان الكيميائي والأيوني، الكيمياء الكهربية وقوانين فاراداي، والكيمياء العضوية — الهيدروكربونات ومشتقاتها، والمراجعة النهائية وتحليل امتحانات 2021–2025)؛ مع فيديو شرح موثّق، ملخص تفصيلي بالمعادلات والجداول، خريطة مفاهيم تفاعلية، واختبار 25 سؤالاً (21 MCQ + 4 مقالي) لكل حصة، بالإضافة إلى 7 امتحانات ثانوية عامة كاملة بمواصفات الوزارة الرسمية (46 سؤالاً — 60 درجة: امتحانات 2021–2025 الرسمية + الامتحان المتوقع 2026 + البنك الشامل المجمع).',
            'descriptionEn' => 'Complete unabridged 3rd Secondary (Thanawya Amma) Chemistry curriculum: 6 units, 36 detailed lessons with verified YouTube videos, structured study guides with balanced equations, interactive concept maps, and 25-question (21 MCQ + 4 Essay) exams per lesson, plus 7 full 46-question / 60-mark official-spec exams (Past 2021–2025 First Session + Expected 2026 + Master Bank).',
            'examCode' => self::COMPREHENSIVE_EXAM_CODE,
            'textbookUrl' => MinistryCurriculumCatalog::officialBooksUrlForStage('stage-thanawya'),
            'externalBooks' => MinistryCurriculumCatalog::externalBooksForCurriculum(self::CURRICULUM_CODE),
            'sortOrder' => 30,
            'units' => $units,
        ];
    }

    /**
     * Build the Comprehensive Master Bank Exam (`moe-exam-sec3-chem`) adhering strictly to official MOE specs:
     * 46 questions / 60 marks / 180 minutes (44 MCQ = 32×1 + 12×2 = 56 pts + 2 Essay = 2×2 = 4 pts),
     * curating authentic questions across ALL 5 official past Thanaweya Amma Chemistry exams (2021–2025).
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

        // Canonical MOE slot layout shared by all 5 official past exams:
        // Q01–Q05: Ch1 (1pt) | Q06–Q11: Ch2 (1pt) | Q12–Q17: Ch3 (1pt) | Q18–Q22: Ch4 (1pt) | Q23–Q32: Ch5 (1pt)
        // Q33–Q34: Ch1 (2pt) | Q35–Q36: Ch2 (2pt) | Q37–Q38: Ch3 (2pt) | Q39–Q40: Ch4 (2pt) | Q41–Q44: Ch5 (2pt)
        // Q45: Inorganic/Physical Essay (2pt) | Q46: Organic Essay (2pt)
        $yearsCycle = ['2025', '2024', '2023', '2022', '2021'];
        $picked = [];

        for ($slot = 1; $slot <= 44; $slot++) {
            $yr = $yearsCycle[($slot - 1) % 5];
            $picked[] = $qByYear[$yr][$slot];
        }

        // Q45 & Q46: authentic essays from 2025 and 2024
        $picked[] = $qByYear['2025'][45];
        $picked[] = $qByYear['2024'][46];

        $questions = [];
        $qNum = 1;
        foreach ($picked as $q) {
            $q['id'] = sprintf('s3chem-comp-q%02d', $qNum);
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
            'titleAr' => 'النموذج الشامل المجمع — بنك أسئلة امتحانات الثانوية العامة في الكيمياء (2021–2025) (46 سؤالاً / 60 درجة)',
            'titleEn' => 'Comprehensive Master Bank Exam — Chemistry (Past Thanawya Amma 2021–2025) — 46 Qs / 60 Marks',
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
     * Build all 43 exams for 3rd Secondary Chemistry:
     * - 1 Expected 2026 Exam (46 Qs / 60 Marks / 180 min) per MOE decisions
     * - 1 Comprehensive Master Bank Exam (46 Qs / 60 Marks / 180 min) from past 2021–2025 exams
     * - 5 Official Past First-Session Thanawya Amma Exams (2025, 2024, 2023, 2022, 2021 — 46 Qs / 60 Marks each)
     * - 36 Dedicated 25-Question Lesson Exams (21 MCQ + 4 Essay each)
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
