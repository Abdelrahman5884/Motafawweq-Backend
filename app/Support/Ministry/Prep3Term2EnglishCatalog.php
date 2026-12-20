<?php

namespace App\Support\Ministry;

use App\Support\Ministry\Prep3Term2English\Unit10AdaptationsData;
use App\Support\Ministry\Prep3Term2English\Unit11StoriesData;
use App\Support\Ministry\Prep3Term2English\Unit12LeadershipData;
use App\Support\Ministry\Prep3Term2English\Unit7SportsData;
use App\Support\Ministry\Prep3Term2English\Unit8CulturesData;
use App\Support\Ministry\Prep3Term2English\Unit9CourageData;
use App\Support\MinistryCurriculumCatalog;

/**
 * Official Egyptian Ministry of Education Curriculum (المنهج الجديد 2026):
 * 3rd Preparatory (الصف الثالث الإعدادي — الشهادة الإعدادية) — Term 2 (الترم الثاني) — English Language (اللغة الإنجليزية).
 *
 * Includes all 6 Official Term 2 Units (Units 7–12), 12 Focused Lessons (Vocabulary/Reading/Skills + Complete Grammar per unit),
 * each equipped with:
 *  - Verified specialized 2026 YouTube explanation video (oEmbed HTTP 200 checked)
 *  - Comprehensive bilingual (Arabic + English) structured study sheet (vocabulary tables, synonyms/antonyms, prefixes/suffixes, grammar rules, exam tips)
 *  - Interactive multi-level Concept Map (NotebookMindMapCanvas compatible)
 *  - Dedicated 30-question auto-graded exam with full Arabic explanations
 */
final class Prep3Term2EnglishCatalog
{
    public const CURRICULUM_CODE = 'moe-prep3-t2-en';

    public const COMPREHENSIVE_EXAM_CODE = 'moe-exam-prep3-t2-en';

    public const GRADE_AR = 'الصف الثالث الإعدادي';

    public const SUBJECT_AR = 'اللغة الإنجليزية';

    public const SUBJECT_EN = 'English Language';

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
     * Helper: build a canonical English Lesson array + its linked 30-question exam payload.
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
     * Collect all 6 official 2026 units (Units 7–12) with their bundles (cached per request).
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
                'titleAr' => 'Unit 7: Sports — الرياضة',
                'titleEn' => 'Unit 7: Sports',
                'summaryAr' => 'مفردات وتاريخ الرياضة والبطولات والألعاب الأولمبية والبادئات واللاحقات، مع شرح كامل لقاعدة عادات الماضي (used to / didn\'t use to / Did ... use to) والفرق بينها وبين be/get used to.',
                'topics' => [
                    'مفردات ونصوص الرياضة وتاريخها (Vocabulary & Reading)',
                    'قواعد عادات الماضي: used to / didn\'t use to',
                ],
                'bundles' => Unit7SportsData::bundles(),
            ],
            [
                'titleAr' => 'Unit 8: Cultures and Traditions — الثقافات والتقاليد',
                'titleEn' => 'Unit 8: Cultures and Traditions',
                'summaryAr' => 'مفردات ونصوص الثقافات والمهرجانات والتقاليد والتراث العالمي، مع شرح كامل لقواعد ضمائر الوصل (Relative Clauses: who, which, that, where, when, whose).',
                'topics' => [
                    'مفردات ونصوص الثقافات والتقاليد (Vocabulary & Reading)',
                    'قواعد ضمائر الوصل: Relative Clauses',
                ],
                'bundles' => Unit8CulturesData::bundles(),
            ],
            [
                'titleAr' => 'Unit 9: Courage and Survival — الشجاعة والبقاء',
                'titleEn' => 'Unit 9: Courage and Survival',
                'summaryAr' => 'مفردات ونصوص قصص الشجاعة والبقاء وتحدي المخاطر والإنقاذ، مع شرح كامل لقاعدة الأفعال المتبوعة بـ (to + inf.) والأفعال المتبوعة بـ (V-ing) والفروق الدقيقة بينها.',
                'topics' => [
                    'مفردات ونصوص الشجاعة والبقاء (Vocabulary & Reading)',
                    'قواعد الأفعال: Gerunds (V-ing) & Infinitives (to + inf.)',
                ],
                'bundles' => Unit9CourageData::bundles(),
            ],
            [
                'titleAr' => 'Unit 10: Animal Adaptations — تكيف الحيوانات',
                'titleEn' => 'Unit 10: Animal Adaptations',
                'summaryAr' => 'مفردات ونصوص تكيف الحيوانات مع البيئات القاسية (القطبية والصحراوية والبحرية) والتمويه، مع شرح كامل للسؤال في الكلام غير المباشر (Reported Questions: if/whether & Wh-).',
                'topics' => [
                    'مفردات ونصوص تكيف الحيوانات (Vocabulary & Reading)',
                    'قواعد السؤال المنقول: Reported Questions',
                ],
                'bundles' => Unit10AdaptationsData::bundles(),
            ],
            [
                'titleAr' => 'Unit 11: Stories on the Move — قصص متحركة وأدب الرحلات',
                'titleEn' => 'Unit 11: Stories on the Move (Travel Tales)',
                'summaryAr' => 'مفردات ونصوص أدب الرحلات والمغامرات والقصص المشوقة، مع شرح كامل لزمن الماضي التام (Past Perfect: had + p.p.) والروابط الزمنية (after / as soon as / before / by the time / until).',
                'topics' => [
                    'مفردات ونصوص أدب الرحلات والقصص (Vocabulary & Reading)',
                    'قواعد الماضي التام والروابط: Past Perfect & Linkers',
                ],
                'bundles' => Unit11StoriesData::bundles(),
            ],
            [
                'titleAr' => 'Unit 12: Leadership and Teamwork — القيادة والعمل الجماعي',
                'titleEn' => 'Unit 12: Leadership and Teamwork',
                'summaryAr' => 'مفردات ونصوص القادة المصريين والعمل الجماعي وصفات القائد الناجح، مع شرح كامل للكلام المنقول في الجمل الخبرية والأمرية والطلب والنصيحة (Reported Statements & Imperatives).',
                'topics' => [
                    'مفردات ونصوص القيادة والعمل الجماعي (Vocabulary & Reading)',
                    'قواعد الكلام المنقول (الخبري والأمري): Reported Speech',
                ],
                'bundles' => Unit12LeadershipData::bundles(),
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
            'titleAr' => 'اللغة الإنجليزية',
            'titleEn' => 'English Language',
            'subjectAr' => self::SUBJECT_AR,
            'subjectEn' => self::SUBJECT_EN,
            'gradeAr' => self::GRADE_AR,
            'gradeSubtitleAr' => 'الصف الثالث الإعدادي — الشهادة الإعدادية',
            'gradeSubtitleEn' => '3rd Preparatory Certificate',
            'stage' => 'stage-prep',
            'term' => 'second',
            'tracks' => ['عام', 'لغات', 'أزهر'],
            'descriptionAr' => 'المنهج الجديد الكامل للغة الإنجليزية 2026 (الترم الثاني — Units 7–12): 6 وحدات و12 حصة مركزة تجمع المفردات والنصوص والمهارات والقواعد الكاملة، مع فيديو شرح، خريطة مفاهيم، وامتحان 30 سؤالاً لكل حصة.',
            'descriptionEn' => 'Complete 2026 3rd Prep Term 2 English curriculum (Units 7–12): 6 units, 12 lessons with videos, bilingual study notes, concept maps, and 30-question exams per lesson.',
            'examCode' => self::COMPREHENSIVE_EXAM_CODE,
            'textbookUrl' => MinistryCurriculumCatalog::officialBooksUrlForStage('stage-prep'),
            'externalBooks' => MinistryCurriculumCatalog::externalBooksForCurriculum(self::CURRICULUM_CODE),
            'sortOrder' => 139,
            'units' => $units,
        ];
    }

    /**
     * Build all exams for Prep 3 Term 2 English:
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
                // 6 units × 5 questions each = 30 total (alternating 3/2 and 2/3 -> 15 Vocab/Skills + 15 Grammar)
                $pickThree = ($unitIdx % 2 === 0) ? ($bundleIdx === 0) : ($bundleIdx === 1);
                $pickIndices = $pickThree ? [0, 14, 24] : [0, 14];

                foreach ($pickIndices as $qIdx) {
                    if ($compNum <= 30 && isset($qs[$qIdx])) {
                        $picked = $qs[$qIdx];
                        $picked['id'] = sprintf('p3t2en-comp-q%02d', $compNum);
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
            'titleAr' => 'الاختبار الشامل — اللغة الإنجليزية',
            'titleEn' => 'Comprehensive Exam — English (Term 2)',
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
