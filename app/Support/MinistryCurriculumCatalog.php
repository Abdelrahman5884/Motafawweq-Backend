<?php

namespace App\Support;

use App\Support\Ministry\Prep3Term2ArabicCatalog;

/**
 * Canonical Egyptian Ministry of Education (وزارة التربية والتعليم والتعليم الفني)
 * official curricula & guided practice exams catalog.
 */
final class MinistryCurriculumCatalog
{
    public const SOURCE_AR = 'وزارة التربية والتعليم والتعليم الفني';

    public const SOURCE_EN = 'Egyptian Ministry of Education';

    public const OFFICIAL_PORTAL_URL = 'https://ellibrary.moe.gov.eg/books/';

    /**
     * Live official Egyptian MOE Electronic Library URL scoped by educational stage.
     */
    public static function officialBooksUrlForStage(?string $stage): string
    {
        return match ($stage) {
            'stage-primary' => 'https://ellibrary.moe.gov.eg/books/Books-Primary/',
            'stage-prep' => 'https://ellibrary.moe.gov.eg/books/Books-Preparatory/',
            'stage-secondary', 'stage-thanawya' => 'https://ellibrary.moe.gov.eg/books/Books-sec/',
            default => self::OFFICIAL_PORTAL_URL,
        };
    }

    /**
     * Upgrade blank or legacy dead MOE portal URLs (elearning1.moe.gov.eg) to the working official MOE library.
     */
    public static function sanitizeTextbookUrl(?string $url, ?string $stage = null): string
    {
        $clean = trim((string) $url);
        if ($clean === '' || str_contains(strtolower($clean), 'elearning1.moe.gov.eg')) {
            return self::officialBooksUrlForStage($stage);
        }

        return $clean;
    }

    /**
     * Verified external companion study books (كتب خارجية ومذكرات) linked to specific curricula.
     *
     * @return list<array{id: string, titleAr: string, titleEn: string, publisherAr: string, type: string, url: string}>
     */
    public static function externalBooksForCurriculum(string $code): array
    {
        return match ($code) {
            'moe-prep3-t2-ar' => [
                [
                    'id' => 'ext-p3-t2-ar-emtehan',
                    'titleAr' => 'كتاب الامتحان — اللغة العربية (الترم الثاني)',
                    'titleEn' => 'Al-Emtehan Book — Arabic (Term 2)',
                    'publisherAr' => 'كتاب الامتحان (خارجي)',
                    'type' => 'external_book',
                    'url' => 'https://www.zakrolyup.com/2022/02/ar3-emthan.html',
                ],
                [
                    'id' => 'ext-p3-t2-ar-adwaa',
                    'titleAr' => 'كتاب الأضواء — اللغة العربية (الترم الثاني)',
                    'titleEn' => 'Al-Adwaa Book — Arabic (Term 2)',
                    'publisherAr' => 'كتاب الأضواء (خارجي)',
                    'type' => 'external_book',
                    'url' => 'https://www.zakrooly.com/2023/02/ar3-adwaa.html',
                ],
                [
                    'id' => 'ext-p3-t2-ar-mofakra',
                    'titleAr' => 'مفكرة الامتحان والمراجعة — اللغة العربية (الترم الثاني)',
                    'titleEn' => 'Al-Emtehan Revision Booklet — Arabic (Term 2)',
                    'publisherAr' => 'ملحق المراجعة والامتحانات',
                    'type' => 'summary',
                    'url' => 'https://www.altfwok.com/2025/01/2025-pdf_407.html',
                ],
            ],
            default => [],
        };
    }

    /**
     * Ordered list of all 12 Egyptian grades supported in the Ministry catalog
     * (from 1st Primary through 3rd Secondary).
     *
     * @return list<string>
     */
    public static function availableGrades(): array
    {
        return [
            'الصف الثالث الثانوي',
            'الصف الثاني الثانوي',
            'الصف الأول الثانوي',
            'الصف الثالث الإعدادي',
            'الصف الثاني الإعدادي',
            'الصف الأول الإعدادي',
            'الصف السادس الابتدائي',
            'الصف الخامس الابتدائي',
            'الصف الرابع الابتدائي',
            'الصف الثالث الابتدائي',
            'الصف الثاني الابتدائي',
            'الصف الأول الابتدائي',
        ];
    }

    /**
     * Structured 12-grade metadata catalog ordered ascending (1st Primary -> 3rd Secondary) for CMS UI selectors.
     *
     * @return list<array{gradeAr: string, gradeEn: string, stage: string, stageLabelAr: string, stageLabelEn: string, shortCode: string}>
     */
    public static function gradeCatalog(): array
    {
        return [
            ['gradeAr' => 'الصف الأول الابتدائي', 'gradeEn' => '1st Primary', 'stage' => 'stage-primary', 'stageLabelAr' => 'المرحلة الابتدائية', 'stageLabelEn' => 'Primary Stage', 'shortCode' => 'pri1'],
            ['gradeAr' => 'الصف الثاني الابتدائي', 'gradeEn' => '2nd Primary', 'stage' => 'stage-primary', 'stageLabelAr' => 'المرحلة الابتدائية', 'stageLabelEn' => 'Primary Stage', 'shortCode' => 'pri2'],
            ['gradeAr' => 'الصف الثالث الابتدائي', 'gradeEn' => '3rd Primary', 'stage' => 'stage-primary', 'stageLabelAr' => 'المرحلة الابتدائية', 'stageLabelEn' => 'Primary Stage', 'shortCode' => 'pri3'],
            ['gradeAr' => 'الصف الرابع الابتدائي', 'gradeEn' => '4th Primary', 'stage' => 'stage-primary', 'stageLabelAr' => 'المرحلة الابتدائية', 'stageLabelEn' => 'Primary Stage', 'shortCode' => 'pri4'],
            ['gradeAr' => 'الصف الخامس الابتدائي', 'gradeEn' => '5th Primary', 'stage' => 'stage-primary', 'stageLabelAr' => 'المرحلة الابتدائية', 'stageLabelEn' => 'Primary Stage', 'shortCode' => 'pri5'],
            ['gradeAr' => 'الصف السادس الابتدائي', 'gradeEn' => '6th Primary', 'stage' => 'stage-primary', 'stageLabelAr' => 'المرحلة الابتدائية', 'stageLabelEn' => 'Primary Stage', 'shortCode' => 'pri6'],
            ['gradeAr' => 'الصف الأول الإعدادي', 'gradeEn' => '1st Preparatory', 'stage' => 'stage-prep', 'stageLabelAr' => 'المرحلة الإعدادية', 'stageLabelEn' => 'Preparatory Stage', 'shortCode' => 'prep1'],
            ['gradeAr' => 'الصف الثاني الإعدادي', 'gradeEn' => '2nd Preparatory', 'stage' => 'stage-prep', 'stageLabelAr' => 'المرحلة الإعدادية', 'stageLabelEn' => 'Preparatory Stage', 'shortCode' => 'prep2'],
            ['gradeAr' => 'الصف الثالث الإعدادي', 'gradeEn' => '3rd Preparatory', 'stage' => 'stage-prep', 'stageLabelAr' => 'المرحلة الإعدادية', 'stageLabelEn' => 'Preparatory Stage', 'shortCode' => 'prep3'],
            ['gradeAr' => 'الصف الأول الثانوي', 'gradeEn' => '1st Secondary', 'stage' => 'stage-secondary', 'stageLabelAr' => 'المرحلة الثانوية', 'stageLabelEn' => 'Secondary Stage', 'shortCode' => 'sec1'],
            ['gradeAr' => 'الصف الثاني الثانوي', 'gradeEn' => '2nd Secondary', 'stage' => 'stage-secondary', 'stageLabelAr' => 'المرحلة الثانوية', 'stageLabelEn' => 'Secondary Stage', 'shortCode' => 'sec2'],
            ['gradeAr' => 'الصف الثالث الثانوي', 'gradeEn' => '3rd Secondary', 'stage' => 'stage-thanawya', 'stageLabelAr' => 'الثانوية العامة', 'stageLabelEn' => 'Thanawya Amma', 'shortCode' => 'sec3'],
        ];
    }

    public static function isValidGrade(?string $gradeAr): bool
    {
        return in_array(trim((string) $gradeAr), self::availableGrades(), true);
    }

    public static function stageForGrade(string $gradeAr): string
    {
        foreach (self::gradeCatalog() as $meta) {
            if ($meta['gradeAr'] === $gradeAr) {
                return $meta['stage'];
            }
        }

        return 'stage-secondary';
    }

    public static function shortCodeForGrade(string $gradeAr): string
    {
        foreach (self::gradeCatalog() as $meta) {
            if ($meta['gradeAr'] === $gradeAr) {
                return $meta['shortCode'];
            }
        }

        return 'grade';
    }

    /**
     * Normalize Arabic & Latin text for forgiving search & grade comparisons
     * (strips diacritics, unifies alef/yaa/taa-marbuta forms, lowercases, collapses whitespace).
     */
    public static function normalizeArabicForSearch(string $text): string
    {
        $clean = mb_strtolower(trim($text), 'UTF-8');
        if ($clean === '') {
            return '';
        }

        // Remove Arabic diacritics (tashkeel) and tatweel
        $clean = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $clean);

        $clean = str_replace(
            ['أ', 'إ', 'آ', 'ٱ', 'ى', 'ة'],
            ['ا', 'ا', 'ا', 'ا', 'ي', 'ه'],
            $clean
        );

        return trim((string) preg_replace('/\s+/u', ' ', $clean));
    }

    /**
     * Attempt to normalize a grade string to its canonical Arabic grade label.
     * Returns null when the input is blank or unrecognized (never guesses a fallback grade).
     */
    public static function tryNormalizeGrade(?string $raw): ?string
    {
        $clean = trim((string) $raw);
        if ($clean === '') {
            return null;
        }

        if (in_array($clean, self::availableGrades(), true)) {
            return $clean;
        }

        $normalized = self::normalizeArabicForSearch($clean);

        static $aliasMap = null;
        if ($aliasMap === null) {
            $rawAliases = [
                // 3rd Secondary
                'الصف الثالث الثانوي' => 'الصف الثالث الثانوي',
                'الصف الثالث الثانوي (الثانوية العامة)' => 'الصف الثالث الثانوي',
                'ثالثة ثانوي' => 'الصف الثالث الثانوي',
                'تالتة ثانوي' => 'الصف الثالث الثانوي',
                'الثالث الثانوي' => 'الصف الثالث الثانوي',
                'ثانوية عامة' => 'الصف الثالث الثانوي',
                '3 ثانوي' => 'الصف الثالث الثانوي',
                '3rd Secondary (Thanawya Amma)' => 'الصف الثالث الثانوي',
                '3rd Secondary' => 'الصف الثالث الثانوي',

                // 2nd Secondary
                'الصف الثاني الثانوي' => 'الصف الثاني الثانوي',
                'ثانية ثانوي' => 'الصف الثاني الثانوي',
                'تانية ثانوي' => 'الصف الثاني الثانوي',
                'الثاني الثانوي' => 'الصف الثاني الثانوي',
                '2 ثانوي' => 'الصف الثاني الثانوي',
                '2nd Secondary' => 'الصف الثاني الثانوي',

                // 1st Secondary
                'الصف الأول الثانوي' => 'الصف الأول الثانوي',
                'أولى ثانوي' => 'الصف الأول الثانوي',
                'الأول الثانوي' => 'الصف الأول الثانوي',
                '1 ثانوي' => 'الصف الأول الثانوي',
                '1st Secondary' => 'الصف الأول الثانوي',

                // 3rd Preparatory
                'الصف الثالث الإعدادي' => 'الصف الثالث الإعدادي',
                'الصف الثالث الإعدادي (الشهادة الإعدادية)' => 'الصف الثالث الإعدادي',
                'ثالثة إعدادي' => 'الصف الثالث الإعدادي',
                'تالتة إعدادي' => 'الصف الثالث الإعدادي',
                'الثالث الإعدادي' => 'الصف الثالث الإعدادي',
                'الشهادة الإعدادية' => 'الصف الثالث الإعدادي',
                '3 إعدادي' => 'الصف الثالث الإعدادي',
                '3rd Preparatory (Certificate)' => 'الصف الثالث الإعدادي',
                '3rd Preparatory' => 'الصف الثالث الإعدادي',

                // 2nd Preparatory
                'الصف الثاني الإعدادي' => 'الصف الثاني الإعدادي',
                'ثانية إعدادي' => 'الصف الثاني الإعدادي',
                'تانية إعدادي' => 'الصف الثاني الإعدادي',
                'الثاني الإعدادي' => 'الصف الثاني الإعدادي',
                '2 إعدادي' => 'الصف الثاني الإعدادي',
                '2nd Preparatory' => 'الصف الثاني الإعدادي',

                // 1st Preparatory
                'الصف الأول الإعدادي' => 'الصف الأول الإعدادي',
                'أولى إعدادي' => 'الصف الأول الإعدادي',
                'الأول الإعدادي' => 'الصف الأول الإعدادي',
                '1 إعدادي' => 'الصف الأول الإعدادي',
                '1st Preparatory' => 'الصف الأول الإعدادي',

                // Primary 6 -> 1
                'الصف السادس الابتدائي' => 'الصف السادس الابتدائي',
                'سادسة ابتدائي' => 'الصف السادس الابتدائي',
                '6 ابتدائي' => 'الصف السادس الابتدائي',
                '6th Primary' => 'الصف السادس الابتدائي',

                'الصف الخامس الابتدائي' => 'الصف الخامس الابتدائي',
                'خامسة ابتدائي' => 'الصف الخامس الابتدائي',
                '5 ابتدائي' => 'الصف الخامس الابتدائي',
                '5th Primary' => 'الصف الخامس الابتدائي',

                'الصف الرابع الابتدائي' => 'الصف الرابع الابتدائي',
                'رابعة ابتدائي' => 'الصف الرابع الابتدائي',
                '4 ابتدائي' => 'الصف الرابع الابتدائي',
                '4th Primary' => 'الصف الرابع الابتدائي',

                'الصف الثالث الابتدائي' => 'الصف الثالث الابتدائي',
                'ثالثة ابتدائي' => 'الصف الثالث الابتدائي',
                'تالتة ابتدائي' => 'الصف الثالث الابتدائي',
                '3 ابتدائي' => 'الصف الثالث الابتدائي',
                '3rd Primary' => 'الصف الثالث الابتدائي',

                'الصف الثاني الابتدائي' => 'الصف الثاني الابتدائي',
                'ثانية ابتدائي' => 'الصف الثاني الابتدائي',
                'تانية ابتدائي' => 'الصف الثاني الابتدائي',
                '2 ابتدائي' => 'الصف الثاني الابتدائي',
                '2nd Primary' => 'الصف الثاني الابتدائي',

                'الصف الأول الابتدائي' => 'الصف الأول الابتدائي',
                'أولى ابتدائي' => 'الصف الأول الابتدائي',
                '1 ابتدائي' => 'الصف الأول الابتدائي',
                '1st Primary' => 'الصف الأول الابتدائي',
            ];

            $aliasMap = [];
            foreach ($rawAliases as $key => $canonical) {
                $aliasMap[self::normalizeArabicForSearch($key)] = $canonical;
            }
        }

        return $aliasMap[$normalized] ?? null;
    }

    /**
     * Normalize any grade string (including English or decorated Arabic labels) to canonical Arabic.
     */
    public static function normalizeGrade(?string $raw): string
    {
        return self::tryNormalizeGrade($raw) ?? 'الصف الثالث الثانوي';
    }

    /**
     * Extra colloquial & English aliases for a canonical grade so cross-grade searches
     * like "فيزياء اولى ثانوي" or "3rd prep" match smoothly.
     */
    public static function gradeSearchAliases(?string $canonicalGrade): string
    {
        return match ($canonicalGrade) {
            'الصف الثالث الثانوي' => 'ثالثة ثانوي تالتة ثانوي ثانوية عامة 3 ثانوي 3rd secondary thanawya',
            'الصف الثاني الثانوي' => 'ثانية ثانوي تانية ثانوي 2 ثانوي 2nd secondary',
            'الصف الأول الثانوي' => 'أولى ثانوي اولي ثانوي 1 ثانوي 1st secondary',
            'الصف الثالث الإعدادي' => 'ثالثة إعدادي تالتة إعدادي الشهادة الإعدادية 3 إعدادي 3rd preparatory prep',
            'الصف الثاني الإعدادي' => 'ثانية إعدادي تانية إعدادي 2 إعدادي 2nd preparatory prep',
            'الصف الأول الإعدادي' => 'أولى إعدادي اولي إعدادي 1 إعدادي 1st preparatory prep',
            'الصف السادس الابتدائي' => 'سادسة ابتدائي 6 ابتدائي 6th primary',
            'الصف الخامس الابتدائي' => 'خامسة ابتدائي 5 ابتدائي 5th primary',
            'الصف الرابع الابتدائي' => 'رابعة ابتدائي 4 ابتدائي 4th primary',
            'الصف الثالث الابتدائي' => 'ثالثة ابتدائي تالتة ابتدائي 3 ابتدائي 3rd primary',
            'الصف الثاني الابتدائي' => 'ثانية ابتدائي تانية ابتدائي 2 ابتدائي 2nd primary',
            'الصف الأول الابتدائي' => 'أولى ابتدائي اولي ابتدائي 1 ابتدائي 1st primary',
            default => '',
        };
    }

    /**
     * Token-aware Arabic/English search matcher against a list of text fields.
     *
     * @param  list<string|null>  $fields
     */
    public static function matchesSearchQuery(string $search, array $fields): bool
    {
        $normalizedQuery = self::normalizeArabicForSearch($search);
        if ($normalizedQuery === '') {
            return true;
        }

        $tokens = array_slice(
            array_values(array_filter(explode(' ', $normalizedQuery), fn (string $t) => $t !== '')),
            0,
            6
        );
        if (empty($tokens)) {
            return true;
        }

        $haystack = self::normalizeArabicForSearch(implode(' ', array_filter($fields, fn ($f) => is_string($f) && $f !== '')));
        if ($haystack === '') {
            return false;
        }

        foreach ($tokens as $token) {
            if (! str_contains($haystack, $token)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Return all official Ministry curricula definitions.
     *
     * @return list<array<string, mixed>>
     */
    public static function curricula(): array
    {
        return [
            // ══════════════════════ الصف الثالث الثانوي (الثانوية العامة) ══════════════════════
            [
                'code' => 'moe-sec3-bio',
                'titleAr' => 'الأحياء',
                'titleEn' => 'Biology — 3rd Secondary (Thanawya Amma)',
                'subjectAr' => 'الأحياء',
                'subjectEn' => 'Biology',
                'gradeAr' => 'الصف الثالث الثانوي',
                'gradeSubtitleAr' => 'الثانوية العامة (شعبة علمي علوم)',
                'gradeSubtitleEn' => 'Thanawya Amma (Scientific Biology)',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي علوم', 'علمي علوم لغات', 'أزهر'],
                'examCode' => 'moe-exam-sec3-bio',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'الفصل الأول: الدعامة والحركة في الكائنات الحية',
                        'titleEn' => 'Ch. 1: Support and Movement in Living Organisms',
                        'chaptersCount' => 2,
                        'topics' => ['الدعامة الفسيولوجية والتركيبية في النبات', 'الهيكل العظمي المحوري والطرفي في الإنسان', 'الحركة في النبات والانقباض العضلي'],
                    ],
                    [
                        'titleAr' => 'الفصل الثاني: التنسيق الهرموني في الكائنات الحية',
                        'titleEn' => 'Ch. 2: Hormonal Coordination',
                        'chaptersCount' => 2,
                        'topics' => ['الأوكسينات والهرمونات النباتية', 'الغدة النخامية والدرقية والكظرية', 'البنكرياس وتنظيم مستوى السكر في الدم'],
                    ],
                    [
                        'titleAr' => 'الفصل الثالث: التكاثر في الكائنات الحية',
                        'titleEn' => 'Ch. 3: Reproduction in Living Organisms',
                        'chaptersCount' => 5,
                        'topics' => ['التكاثر اللاجنسي والجنسي وتعاقب الأجيال', 'التكاثر في النباتات الزهرية', 'التكاثر في الإنسان ودورة الطمث'],
                    ],
                    [
                        'titleAr' => 'الفصل الرابع: المناعة في الكائنات الحية',
                        'titleEn' => 'Ch. 4: Immunity in Living Organisms',
                        'chaptersCount' => 3,
                        'topics' => ['المناعة التركيبية والبيوكيميائية في النبات', 'المناعة الفطرية والمكتسبة في الإنسان', 'الأجسام المضادة والخلايا التائية'],
                    ],
                    [
                        'titleAr' => 'البيولوجيا الجزيئية: DNA و RNA وتخليق البروتين',
                        'titleEn' => 'Molecular Biology: DNA, RNA & Protein Synthesis',
                        'chaptersCount' => 4,
                        'topics' => ['تركيب DNA وتضاعفه والطفرات', 'الأحماض النووية الريبوزية وتخليق البروتين', 'الهندسة الوراثية والتكنولوجيا الجزيئية'],
                    ],
                ],
            ],
            [
                'code' => 'moe-sec3-phy',
                'titleAr' => 'الفيزياء',
                'titleEn' => 'Physics — 3rd Secondary (Thanawya Amma)',
                'subjectAr' => 'الفيزياء',
                'subjectEn' => 'Physics',
                'gradeAr' => 'الصف الثالث الثانوي',
                'gradeSubtitleAr' => 'الثانوية العامة (علمي علوم وعلمي رياضة)',
                'gradeSubtitleEn' => 'Thanawya Amma (Scientific Tracks)',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي علوم', 'علمي رياضة', 'علمي علوم لغات', 'علمي رياضة لغات', 'أزهر'],
                'examCode' => 'moe-exam-sec3-phy',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'الفصل الأول: التيار الكهربي وقانون أوم وقوانين كيرشوف',
                        'titleEn' => 'Ch. 1: Electric Current, Ohm & Kirchhoff Laws',
                        'chaptersCount' => 4,
                        'topics' => ['شدة التيار وفرق الجهد والمقاومة النوعية', 'توصيل المقاومات على التوالي والتوازي', 'قانون أوم للدائرة المغلقة وقوانين كيرشوف'],
                    ],
                    [
                        'titleAr' => 'الفصل الثاني: التأثير المغناطيسي وأجهزة القياس الكهربي',
                        'titleEn' => 'Ch. 2: Magnetic Effect & Measuring Instruments',
                        'chaptersCount' => 4,
                        'topics' => ['الفيض المغناطيسي لسلك مستقيم وملف دائري ولولبي', 'القوة المغناطيسية وعزم الازدواج', 'الجلفانومتر والأميتر والفولتميتر والأوميتر'],
                    ],
                    [
                        'titleAr' => 'الفصل الثالث: الحث الكهرومغناطيسي',
                        'titleEn' => 'Ch. 3: Electromagnetic Induction',
                        'chaptersCount' => 4,
                        'topics' => ['قانون فاراداي وقاعدة لنز', 'الحث المتبادل والذاتي', 'المولد الكهربي (الدينامو) والمحول والمحرك'],
                    ],
                    [
                        'titleAr' => 'الفصل الرابع: دوائر التيار المتردد',
                        'titleEn' => 'Ch. 4: Alternating Current Circuits',
                        'chaptersCount' => 3,
                        'topics' => ['المفاعلة الحثية والسعوية والمعاوقة', 'الدائرة المهتزة ودائرة الرنين'],
                    ],
                    [
                        'titleAr' => 'الوحدة الثانية: مقدمة في الفيزياء الحديثة',
                        'titleEn' => 'Unit 2: Introduction to Modern Physics',
                        'chaptersCount' => 4,
                        'topics' => ['ازدواجية الموجة والجسيم وظاهرة كومتون', 'الأطياف الذرية وأشعة إكس', 'الليزر وتطبيقاته والإلكترونيات الحديثة'],
                    ],
                ],
            ],
            [
                'code' => 'moe-sec3-chem',
                'titleAr' => 'الكيمياء',
                'titleEn' => 'Chemistry — 3rd Secondary (Thanawya Amma)',
                'subjectAr' => 'الكيمياء',
                'subjectEn' => 'Chemistry',
                'gradeAr' => 'الصف الثالث الثانوي',
                'gradeSubtitleAr' => 'الثانوية العامة (علمي علوم وعلمي رياضة)',
                'gradeSubtitleEn' => 'Thanawya Amma (Scientific Tracks)',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي علوم', 'علمي رياضة', 'علمي علوم لغات', 'علمي رياضة لغات', 'أزهر'],
                'examCode' => 'moe-exam-sec3-chem',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'الباب الأول: العناصر الانتقالية',
                        'titleEn' => 'Ch. 1: Transition Elements',
                        'chaptersCount' => 4,
                        'topics' => ['السلسلة الانتقالية الأولى وخواصها العامة', 'استخلاص الحديد والسبائك', 'أكاسيد الحديد وتفاعلاته'],
                    ],
                    [
                        'titleAr' => 'الباب الثاني: التحليل الكيميائي',
                        'titleEn' => 'Ch. 2: Chemical Analysis',
                        'chaptersCount' => 3,
                        'topics' => ['الكشف عن الأنيونات والكاتيونات', 'التحليل الكمي الحجمي (المعايرة)', 'التحليل الكتلي والترسيب'],
                    ],
                    [
                        'titleAr' => 'الباب الثالث: الاتزان الكيميائي',
                        'titleEn' => 'Ch. 3: Chemical Equilibrium',
                        'chaptersCount' => 4,
                        'topics' => ['العوامل المؤثرة على معدل التفاعل وقاعدة لوشاتيليه', 'الاتزان الأيوني وتأين الماء والأس الهيدروجيني pH', 'التميؤ وحاصل الإذابة Ksp'],
                    ],
                    [
                        'titleAr' => 'الباب الرابع: الكيمياء الكهربية',
                        'titleEn' => 'Ch. 4: Electrochemistry',
                        'chaptersCount' => 4,
                        'topics' => ['الخلايا الجلفانية وسلسلة الجهود الكهربية', 'تآكل المعادن وطرق الحماية', 'الخلايا التحليلية وقوانين فاراداي'],
                    ],
                    [
                        'titleAr' => 'الباب الخامس: الكيمياء العضوية',
                        'titleEn' => 'Ch. 5: Organic Chemistry',
                        'chaptersCount' => 6,
                        'topics' => ['الهيدروكربونات الأليفاتية والأروماتية', 'الكحولات والفينولات', 'الأحماض الكربوكسيلية والإسترات'],
                    ],
                ],
            ],
            [
                'code' => 'moe-sec3-ar',
                'titleAr' => 'اللغة العربية',
                'titleEn' => 'Arabic Language — 3rd Secondary',
                'subjectAr' => 'اللغة العربية',
                'subjectEn' => 'Arabic Language',
                'gradeAr' => 'الصف الثالث الثانوي',
                'gradeSubtitleAr' => 'الثانوية العامة (كافة الشعب)',
                'gradeSubtitleEn' => 'Thanawya Amma (All Tracks)',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي علوم', 'علمي رياضة', 'أدبي', 'علمي علوم لغات', 'علمي رياضة لغات', 'أزهر'],
                'examCode' => 'moe-exam-sec3-ar',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'النحو: الوحدات السبع المقررة',
                        'titleEn' => 'Grammar: Core 7 Units',
                        'chaptersCount' => 7,
                        'topics' => ['النطق والإملاء والأبنية والمشتقات', 'النواسخ وإعراب الجمل', 'المنصوبات والممنوع من الصرف'],
                    ],
                    [
                        'titleAr' => 'البلاغة والتجربة الشعرية',
                        'titleEn' => 'Rhetoric & Poetic Experience',
                        'chaptersCount' => 4,
                        'topics' => ['التشبيه والاستعارة والكناية والمجاز المرسل', 'المحسنات البديعية وعلم المعاني', 'الوحدة الفنية وعناصر التجربة الشعرية'],
                    ],
                    [
                        'titleAr' => 'الأدب والمدارس الشعرية والنثر',
                        'titleEn' => 'Literature: Poetic Schools & Prose',
                        'chaptersCount' => 6,
                        'topics' => ['الإحياء والبعث والاتجاه الوجداني والديوان وأبوللو والمهاجر والواقعية', 'المقال والرواية والقصة القصيرة والمسرحية'],
                    ],
                    [
                        'titleAr' => 'النصوص والقراءة المتحررة والتعبير',
                        'titleEn' => 'Unseen Texts, Reading & Expression',
                        'chaptersCount' => 5,
                        'topics' => ['تحليل النصوص الشعرية والنثرية المتحررة', 'استنتاج الفكر والعلاقات الضمنية في القراءة المتحررة', 'قصة الأيام لطه حسين وفنون التعبير الوظيفي'],
                    ],
                ],
            ],
            [
                'code' => 'moe-sec3-en',
                'titleAr' => 'اللغة الإنجليزية',
                'titleEn' => 'English Language — 3rd Secondary',
                'subjectAr' => 'اللغة الإنجليزية',
                'subjectEn' => 'English',
                'gradeAr' => 'الصف الثالث الثانوي',
                'gradeSubtitleAr' => 'الثانوية العامة (كافة الشعب)',
                'gradeSubtitleEn' => 'Thanawya Amma (All Tracks)',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي علوم', 'علمي رياضة', 'أدبي', 'علمي علوم لغات', 'علمي رياضة لغات', 'أزهر'],
                'examCode' => 'moe-exam-sec3-en',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'Units 1–4: Tenses, Relative Clauses & Future Forms',
                        'titleEn' => 'Units 1–4: Tenses, Relative Clauses & Future Forms',
                        'chaptersCount' => 4,
                        'topics' => ['Past Simple, Past Continuous & Present Perfect', 'Adjectives, Adverbs & Making Suggestions', 'Future Tenses & Modal Verbs'],
                    ],
                    [
                        'titleAr' => 'Units 5–8: Causative, Passive & Reported Speech',
                        'titleEn' => 'Units 5–8: Causative, Passive & Reported Speech',
                        'chaptersCount' => 4,
                        'topics' => ['Phrasal Verbs & Verb Patterns', 'Causative Have/Get & Passive Voice', 'Adjectives & Comparatives'],
                    ],
                    [
                        'titleAr' => 'Units 9–12: Quantifiers, Deduction & Conditionals',
                        'titleEn' => 'Units 9–12: Quantifiers, Deduction & Conditionals',
                        'chaptersCount' => 4,
                        'topics' => ['Quantifiers & Past Deduction (must/can\'t have)', 'Compound Adjectives & Relative Pronouns', 'Direct & Indirect Speech'],
                    ],
                    [
                        'titleAr' => 'Novel (Great Expectations), Translation & Essay Skills',
                        'titleEn' => 'Novel (Great Expectations), Translation & Essay Skills',
                        'chaptersCount' => 4,
                        'topics' => ['Great Expectations Chapters 1–12 Critical Thinking', 'Academic Essay Structure & Punctuation', 'English-Arabic & Arabic-English Translation'],
                    ],
                ],
            ],
            [
                'code' => 'moe-sec3-math',
                'titleAr' => 'الرياضيات البحتة والتطبيقية',
                'titleEn' => 'Pure & Applied Mathematics — 3rd Secondary',
                'subjectAr' => 'الرياضيات',
                'subjectEn' => 'Mathematics',
                'gradeAr' => 'الصف الثالث الثانوي',
                'gradeSubtitleAr' => 'الثانوية العامة (شعبة علمي رياضة)',
                'gradeSubtitleEn' => 'Thanawya Amma (Scientific Math)',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي رياضة', 'علمي رياضة لغات', 'أزهر'],
                'examCode' => 'moe-exam-sec3-math',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'الجبر والهندسة الفراغية',
                        'titleEn' => 'Algebra & Solid Geometry',
                        'chaptersCount' => 4,
                        'topics' => ['التباديل والتوافيق ونظرية ذات الحدين', 'الأعداد المركبة ونظرية ديموافر', 'المتجهات ومعادلة المستقيم والمستوى في الفراغ'],
                    ],
                    [
                        'titleAr' => 'التفاضل والتكامل',
                        'titleEn' => 'Calculus (Differentiation & Integration)',
                        'chaptersCount' => 4,
                        'topics' => ['الاشتقاق الضمني والبارامتري والمعدلات الزمنية', 'سلوك الدالة والقيم العظمى والصغرى', 'التكامل المحدد وغير المحدد والمساحات والحجوم'],
                    ],
                    [
                        'titleAr' => 'الاستاتيكا والديناميكا (الرياضيات التطبيقية)',
                        'titleEn' => 'Statics & Dynamics (Applied Math)',
                        'chaptersCount' => 4,
                        'topics' => ['الاحتكاك والعزوم والازدواجات ومركز الثقل', 'قوانين نيوتن للحركة والدفع والتصادم', 'الشغل والطاقة والقدرة'],
                    ],
                ],
            ],
            [
                'code' => 'moe-sec3-hist',
                'titleAr' => 'التاريخ',
                'titleEn' => 'History — 3rd Secondary',
                'subjectAr' => 'التاريخ',
                'subjectEn' => 'History',
                'gradeAr' => 'الصف الثالث الثانوي',
                'gradeSubtitleAr' => 'الثانوية العامة (الشعبة الأدبية)',
                'gradeSubtitleEn' => 'Thanawya Amma (Literary Track)',
                'stage' => 'stage-thanawya',
                'tracks' => ['أدبي', 'أزهر'],
                'examCode' => 'moe-exam-sec3-hist',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'الحملة الفرنسية وبناء الدولة الحديثة في عهد محمد علي',
                        'titleEn' => 'French Expedition & Modern State of Muhammad Ali',
                        'chaptersCount' => 3,
                        'topics' => ['أحوال مصر قبل الحملة الفرنسية وآثارها', 'نظام الاحتكار والتوسع الخارجي لمحمد علي'],
                    ],
                    [
                        'titleAr' => 'مصر منذ الثورة العرابية وحتى ثورة 1952',
                        'titleEn' => 'From Orabi Revolution to July 1952',
                        'chaptersCount' => 3,
                        'topics' => ['الاحتلال البريطاني والحركة الوطنية وثورة 1919', 'ثورة 23 يوليو 1952 وإنجازاتها العربية والأفريقية'],
                    ],
                    [
                        'titleAr' => 'مصر والقضايا العربية المعاصرة وحرب أكتوبر 1973',
                        'titleEn' => 'Arab Contemporary Issues & October 1973 War',
                        'chaptersCount' => 2,
                        'topics' => ['التوسع الاستعماري في البلاد العربية', 'حرب أكتوبر 1973 وثورتا 25 يناير و30 يونيو'],
                    ],
                ],
            ],
            [
                'code' => 'moe-sec3-geo',
                'titleAr' => 'الجغرافيا السياسية',
                'titleEn' => 'Political Geography — 3rd Secondary',
                'subjectAr' => 'الجغرافيا',
                'subjectEn' => 'Geography',
                'gradeAr' => 'الصف الثالث الثانوي',
                'gradeSubtitleAr' => 'الثانوية العامة (الشعبة الأدبية)',
                'gradeSubtitleEn' => 'Thanawya Amma (Literary Track)',
                'stage' => 'stage-thanawya',
                'tracks' => ['أدبي', 'أزهر'],
                'examCode' => 'moe-exam-sec3-geo',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'الوحدة الأولى: الدولة في الجغرافيا السياسية',
                        'titleEn' => 'Unit 1: The State in Political Geography',
                        'chaptersCount' => 4,
                        'topics' => ['المقومات الطبيعية والبشرية لقوة الدولة', 'النظام السياسي والانتخابي بالدولة'],
                    ],
                    [
                        'titleAr' => 'الوحدة الثانية: الحدود السياسية والمشكلات السياسية',
                        'titleEn' => 'Unit 2: Political Borders & Conflicts',
                        'chaptersCount' => 4,
                        'topics' => ['أنواع الحدود السياسية ووظائفها', 'المشكلات الاقتصادية والاجتماعية ذات البعد السياسي'],
                    ],
                    [
                        'titleAr' => 'الوحدة الثالثة والرابعة: التكتلات الاقتصادية والأحلاف والنظام العالمي',
                        'titleEn' => 'Units 3 & 4: Economic Blocs & Global Order',
                        'chaptersCount' => 4,
                        'topics' => ['الاتحاد الأوروبي ومجلس التعاون الخليجي والكوميسا', 'العلاقات الدولية والنظام العالمي الجديد'],
                    ],
                ],
            ],

            // ══════════════════════ الصف الثاني الثانوي ══════════════════════
            [
                'code' => 'moe-sec2-phy',
                'titleAr' => 'الفيزياء',
                'titleEn' => 'Physics — 2nd Secondary',
                'subjectAr' => 'الفيزياء',
                'subjectEn' => 'Physics',
                'gradeAr' => 'الصف الثاني الثانوي',
                'gradeSubtitleAr' => 'الصف الثاني الثانوي (الشعبة العلمية)',
                'gradeSubtitleEn' => '2nd Secondary (Scientific)',
                'stage' => 'stage-secondary',
                'tracks' => ['علمي', 'علمي لغات', 'أزهر'],
                'examCode' => 'moe-exam-sec2-phy',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'الحركة الموجية والضوء',
                        'titleEn' => 'Wave Motion & Light',
                        'chaptersCount' => 4,
                        'topics' => ['الحركة الاهتزازية والموجية', 'انعكاس وانكسار وتداخل وحيود الضوء', 'المنشور الثلاثي والانعكاس الكلي'],
                    ],
                    [
                        'titleAr' => 'خواص الموائع المتحركة والساكنة',
                        'titleEn' => 'Fluid Mechanics (Dynamics & Statics)',
                        'chaptersCount' => 4,
                        'topics' => ['السريان الهادئ واللزوجة', 'الكثافة والضغط وقاعدة باسكال والبارومتر'],
                    ],
                    [
                        'titleAr' => 'قوانين الغازات',
                        'titleEn' => 'Gas Laws',
                        'chaptersCount' => 3,
                        'topics' => ['قانون بويل وقانون شارل وقانون الضغط', 'القانون العام للغازات'],
                    ],
                ],
            ],
            [
                'code' => 'moe-sec2-chem',
                'titleAr' => 'الكيمياء',
                'titleEn' => 'Chemistry — 2nd Secondary',
                'subjectAr' => 'الكيمياء',
                'subjectEn' => 'Chemistry',
                'gradeAr' => 'الصف الثاني الثانوي',
                'gradeSubtitleAr' => 'الصف الثاني الثانوي (الشعبة العلمية)',
                'gradeSubtitleEn' => '2nd Secondary (Scientific)',
                'stage' => 'stage-secondary',
                'tracks' => ['علمي', 'علمي لغات', 'أزهر'],
                'examCode' => 'moe-exam-sec2-chem',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'بنية الذرة والجدول الدوري الحديث',
                        'titleEn' => 'Atomic Structure & Modern Periodic Table',
                        'chaptersCount' => 4,
                        'topics' => ['نموذج بور والنظرية الذرية الحديثة وأعداد الكم', 'تدرج الخواص في الجدول الدوري'],
                    ],
                    [
                        'titleAr' => 'الروابط الكيميائية وأشكال الجزيئات',
                        'titleEn' => 'Chemical Bonding & Molecular Shapes',
                        'chaptersCount' => 4,
                        'topics' => ['الرابطة الأيونية والتساهمية والتناسقية والهيدروجينية', 'نظرية التهجين وأشكال الجزيئات'],
                    ],
                    [
                        'titleAr' => 'عناصر الفئتين s و p',
                        'titleEn' => 's-Block & p-Block Elements',
                        'chaptersCount' => 3,
                        'topics' => ['عناصر الأقلاء 1A وخواصها', 'عناصر المجموعة 5A (النيتروجين والأمونيا)'],
                    ],
                ],
            ],
            [
                'code' => 'moe-sec2-ar',
                'titleAr' => 'اللغة العربية',
                'titleEn' => 'Arabic Language — 2nd Secondary',
                'subjectAr' => 'اللغة العربية',
                'subjectEn' => 'Arabic Language',
                'gradeAr' => 'الصف الثاني الثانوي',
                'gradeSubtitleAr' => 'الصف الثاني الثانوي (علمي وأدبي)',
                'gradeSubtitleEn' => '2nd Secondary (All Tracks)',
                'stage' => 'stage-secondary',
                'tracks' => ['علمي', 'أدبي', 'علمي لغات', 'أدبي لغات', 'أزهر'],
                'examCode' => 'moe-exam-sec2-ar',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'النحو: إعراب الفعل والمصادر وأساليب اللغة',
                        'titleEn' => 'Grammar: Verb Inflection & Styles',
                        'chaptersCount' => 5,
                        'topics' => ['نصب وجزم الفعل المضارع واقتران جواب الشرط بالفاء', 'أساليب التعجب والاختصاص وأسماء الأفعال'],
                    ],
                    [
                        'titleAr' => 'البلاغة والأدب في العصور الإسلامية والعباسية',
                        'titleEn' => 'Rhetoric & Classical Arabic Literature',
                        'chaptersCount' => 4,
                        'topics' => ['المحسنات البديعية والإيجاز والإطناب', 'الأدب في العصر الجاهلي والإسلامي والعباسي والأندلسي'],
                    ],
                ],
            ],

            // ══════════════════════ الصف الأول الثانوي (النظام المطور) ══════════════════════
            [
                'code' => 'moe-sec1-sci',
                'titleAr' => 'العلوم المتكاملة',
                'titleEn' => 'Integrated Sciences — 1st Secondary',
                'subjectAr' => 'العلوم المتكاملة',
                'subjectEn' => 'Integrated Sciences',
                'gradeAr' => 'الصف الأول الثانوي',
                'gradeSubtitleAr' => 'الصف الأول الثانوي — المنهج الوزاري المطور',
                'gradeSubtitleEn' => '1st Secondary — Modern MOE Curriculum',
                'stage' => 'stage-secondary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => 'moe-exam-sec1-sci',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'المحور الأول: النظام البيئي المائي',
                        'titleEn' => 'Theme 1: Aquatic Ecosystem',
                        'chaptersCount' => 4,
                        'topics' => ['الخواص الكيميائية والفيزيائية للماء', 'التكيف البيولوجي في البيئة المائية', 'التوازن البيئي واستدامة الموارد المائية'],
                    ],
                    [
                        'titleAr' => 'المحور الثاني: الغلاف الجوي والتربة',
                        'titleEn' => 'Theme 2: Atmosphere & Soil',
                        'chaptersCount' => 4,
                        'topics' => ['طبقات الغلاف الجوي والتفاعلات الكيميائية', 'تركيب التربة والتغير المناخي'],
                    ],
                    [
                        'titleAr' => 'المحور الثالث: الطاقة والموارد المستدامة',
                        'titleEn' => 'Theme 3: Energy & Sustainable Resources',
                        'chaptersCount' => 3,
                        'topics' => ['تحولات الطاقة وكفاءتها', 'الطاقة المتجددة والتطبيقات النانوية'],
                    ],
                ],
            ],
            [
                'code' => 'moe-sec1-math',
                'titleAr' => 'الرياضيات',
                'titleEn' => 'Mathematics — 1st Secondary',
                'subjectAr' => 'الرياضيات',
                'subjectEn' => 'Mathematics',
                'gradeAr' => 'الصف الأول الثانوي',
                'gradeSubtitleAr' => 'الصف الأول الثانوي (الجبر وحساب المثلثات والهندسة)',
                'gradeSubtitleEn' => '1st Secondary (Algebra, Trig & Geometry)',
                'stage' => 'stage-secondary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => 'moe-exam-sec1-math',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'الجبر: المعادلات التربيعية والمصفوفات',
                        'titleEn' => 'Algebra: Quadratics & Matrices',
                        'chaptersCount' => 4,
                        'topics' => ['الأعداد المركبة والمميز والعلاقة بين جذري المعادلة', 'المصفوفات والمحددات والبرمجة الخطية'],
                    ],
                    [
                        'titleAr' => 'حساب المثلثات والهندسة التحليلية',
                        'titleEn' => 'Trigonometry & Analytic Geometry',
                        'chaptersCount' => 4,
                        'topics' => ['القياس الدائري والستيني والمتطابقات المثلثية', 'التشابه والمتجهات ومعادلة الخط المستقيم'],
                    ],
                ],
            ],

            // ══════════════════════ المرحلة الإعدادية ══════════════════════
            Prep3Term2ArabicCatalog::curriculum(),
            [
                'code' => 'moe-prep3-sci',
                'titleAr' => 'العلوم',
                'titleEn' => 'Science — 3rd Preparatory',
                'subjectAr' => 'العلوم',
                'subjectEn' => 'Science',
                'gradeAr' => 'الصف الثالث الإعدادي',
                'gradeSubtitleAr' => 'الشهادة الإعدادية — وزارة التربية والتعليم',
                'gradeSubtitleEn' => '3rd Preparatory Certificate',
                'stage' => 'stage-prep',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => 'moe-exam-prep3-sci',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'الوحدة الأولى: القوى والحركة والتفاعلات الكيميائية',
                        'titleEn' => 'Unit 1: Force, Motion & Chemical Reactions',
                        'chaptersCount' => 4,
                        'topics' => ['السرعة والعجلة والكميات القياسية والمتجهة', 'أنواع التفاعلات الكيميائية وسرعة التفاعل'],
                    ],
                    [
                        'titleAr' => 'الوحدة الثانية: الطاقة الضوئية والكهربية',
                        'titleEn' => 'Unit 2: Light & Electrical Energy',
                        'chaptersCount' => 4,
                        'topics' => ['المرايا والعدسات', 'الخصائص الفيزيائية للتيار الكهربي وقانون أوم'],
                    ],
                    [
                        'titleAr' => 'الوحدة الثالثة: الكون والانقسام الخلوي والوراثة',
                        'titleEn' => 'Unit 3: Universe, Cell Division & Genetics',
                        'chaptersCount' => 4,
                        'topics' => ['الانقسام الميتوزي والميوزي', 'المبادئ الأساسية للوراثة وقوانين مندل'],
                    ],
                ],
            ],
            [
                'code' => 'moe-prep3-math',
                'titleAr' => 'الرياضيات',
                'titleEn' => 'Mathematics — 3rd Preparatory',
                'subjectAr' => 'الرياضيات',
                'subjectEn' => 'Mathematics',
                'gradeAr' => 'الصف الثالث الإعدادي',
                'gradeSubtitleAr' => 'الشهادة الإعدادية (الجبر والهندسة)',
                'gradeSubtitleEn' => '3rd Preparatory (Algebra & Geometry)',
                'stage' => 'stage-prep',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => 'moe-exam-prep3-math',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'الجبر والإحصاء والاحتمال',
                        'titleEn' => 'Algebra, Statistics & Probability',
                        'chaptersCount' => 4,
                        'topics' => ['العلاقات والدوال والنسبة والتناسب', 'حل معادلتين من الدرجة الأولى والكسور الجبرية'],
                    ],
                    [
                        'titleAr' => 'حساب المثلثات والهندسة التحليلية والدائرة',
                        'titleEn' => 'Trigonometry, Coordinate Geometry & Circle',
                        'chaptersCount' => 4,
                        'topics' => ['النسب المثلثية للزاوية الحادة ومعادلة الخط المستقيم', 'الأوضاع النسبية للدائرة والزوايا المحيطية والمركزية'],
                    ],
                ],
            ],
            [
                'code' => 'moe-prep2-sci',
                'titleAr' => 'العلوم',
                'titleEn' => 'Science — 2nd Preparatory',
                'subjectAr' => 'العلوم',
                'subjectEn' => 'Science',
                'gradeAr' => 'الصف الثاني الإعدادي',
                'gradeSubtitleAr' => 'المرحلة الإعدادية — وزارة التربية والتعليم',
                'gradeSubtitleEn' => '2nd Preparatory',
                'stage' => 'stage-prep',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => 'moe-exam-prep2-sci',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'دورية العناصر وخواصها والغلاف الجوي',
                        'titleEn' => 'Periodicity of Elements & Atmosphere',
                        'chaptersCount' => 4,
                        'topics' => ['الجدول الدوري الحديث والماء', 'طبقات الغلاف الجوي وتآكل الأوزون'],
                    ],
                    [
                        'titleAr' => 'الحركة الدورية والصوت والضوء',
                        'titleEn' => 'Periodic Motion, Sound & Light',
                        'chaptersCount' => 4,
                        'topics' => ['الحركة الاهتزازية والموجية', 'خصائص الموجات الصوتية والضوئية'],
                    ],
                ],
            ],
            [
                'code' => 'moe-prep1-sci',
                'titleAr' => 'العلوم المطورة',
                'titleEn' => 'Science — 1st Preparatory',
                'subjectAr' => 'العلوم',
                'subjectEn' => 'Science',
                'gradeAr' => 'الصف الأول الإعدادي',
                'gradeSubtitleAr' => 'المرحلة الإعدادية — المنهج المطور',
                'gradeSubtitleEn' => '1st Preparatory — Modern MOE',
                'stage' => 'stage-prep',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => 'moe-exam-prep1-sci',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'المادة وتركيب الذرة والطاقة',
                        'titleEn' => 'Matter, Atomic Structure & Energy',
                        'chaptersCount' => 4,
                        'topics' => ['تركيب الذرة والروابط الكيميائية', 'القوى الفيزيائية والطاقة الميكانيكية'],
                    ],
                    [
                        'titleAr' => 'الخلية والتكيف والفضاء',
                        'titleEn' => 'Cells, Adaptation & Space',
                        'chaptersCount' => 3,
                        'topics' => ['تركيب الخلية وتنوع الكائنات الحية', 'المجموعة الشمسية وحركة الأرض'],
                    ],
                ],
            ],

            // ══════════════════════ المرحلة الابتدائية المطورة ══════════════════════
            [
                'code' => 'moe-pri6-sci',
                'titleAr' => 'العلوم المطورة',
                'titleEn' => 'Science — 6th Primary',
                'subjectAr' => 'العلوم',
                'subjectEn' => 'Science',
                'gradeAr' => 'الصف السادس الابتدائي',
                'gradeSubtitleAr' => 'المرحلة الابتدائية — المنهج المطور',
                'gradeSubtitleEn' => '6th Primary — Modern MOE',
                'stage' => 'stage-primary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => 'moe-exam-pri6-sci',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'المحور الأول: الخلية كنظام والجسم كنظام',
                        'titleEn' => 'Theme 1: Cell & Body Systems',
                        'chaptersCount' => 3,
                        'topics' => ['تركيب الخلية النباتية والحيوانية', 'تكامل أجهزة الجسم والطاقة الكهربائية'],
                    ],
                    [
                        'titleAr' => 'المحور الثاني: الحصول على الطاقة وانتقال الحرارة',
                        'titleEn' => 'Theme 2: Energy & Thermal Transfer',
                        'chaptersCount' => 3,
                        'topics' => ['انتقال الحرارة بالتوصيل والحمل والإشعاع', 'دورة الماء والطقس والمناخ'],
                    ],
                ],
            ],
            [
                'code' => 'moe-pri5-math',
                'titleAr' => 'الرياضيات المطورة',
                'titleEn' => 'Mathematics — 5th Primary',
                'subjectAr' => 'الرياضيات',
                'subjectEn' => 'Mathematics',
                'gradeAr' => 'الصف الخامس الابتدائي',
                'gradeSubtitleAr' => 'المرحلة الابتدائية — المنهج المطور',
                'gradeSubtitleEn' => '5th Primary — Modern MOE',
                'stage' => 'stage-primary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => 'moe-exam-pri5-math',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'القيمة المكانية والكسور العشرية والعمليات الحسابية',
                        'titleEn' => 'Place Value, Decimals & Operations',
                        'chaptersCount' => 4,
                        'topics' => ['الكسور العشرية حتى الجزء من ألف', 'ضرب وقسمة الكسور والأعداد العشرية'],
                    ],
                    [
                        'titleAr' => 'الهندسة والحجم والمستوى الإحداثي',
                        'titleEn' => 'Geometry, Volume & Coordinate Plane',
                        'chaptersCount' => 3,
                        'topics' => ['حساب المساحات وحجم متوازي المستطيلات', 'التمثيل البياني والمستوى الإحداثي'],
                    ],
                ],
            ],
            [
                'code' => 'moe-pri4-ict',
                'titleAr' => 'العلوم و ICT',
                'titleEn' => 'Science & ICT — 4th Primary',
                'subjectAr' => 'العلوم و ICT',
                'subjectEn' => 'Science & ICT',
                'gradeAr' => 'الصف الرابع الابتدائي',
                'gradeSubtitleAr' => 'المرحلة الابتدائية — المنهج المطور',
                'gradeSubtitleEn' => '4th Primary — Modern MOE',
                'stage' => 'stage-primary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => 'moe-exam-pri4-ict',
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'التكيف والبقاء وكيف تعمل الحواس',
                        'titleEn' => 'Adaptation, Survival & Senses',
                        'chaptersCount' => 3,
                        'topics' => ['التكيف التركيبي والسلوكي', 'الجهاز الهضمي والتنفسي والحواس'],
                    ],
                    [
                        'titleAr' => 'الحركة والطاقة والمواطنة الرقمية',
                        'titleEn' => 'Motion, Energy & Digital Citizenship',
                        'chaptersCount' => 3,
                        'topics' => ['الطاقة والتصادم والوقود المتجدد', 'الأمان الرقمي ومصادر التعلم الإلكترونية'],
                    ],
                ],
            ],
            [
                'code' => 'moe-pri3-math',
                'titleAr' => 'الرياضيات المطورة',
                'titleEn' => 'Mathematics — 3rd Primary',
                'subjectAr' => 'الرياضيات',
                'subjectEn' => 'Mathematics',
                'gradeAr' => 'الصف الثالث الابتدائي',
                'gradeSubtitleAr' => 'المرحلة الابتدائية — التأسيس المطور',
                'gradeSubtitleEn' => '3rd Primary — Modern MOE',
                'stage' => 'stage-primary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => null,
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'المحور الأول: الأنماط والضرب والقيمة المكانية',
                        'titleEn' => 'Theme 1: Patterns, Multiplication & Place Value',
                        'chaptersCount' => 3,
                        'topics' => ['الأنماط العددية والتمثيل البياني بالأعمدة', 'القيمة المكانية حتى مئات الألوف وجداول الضرب'],
                    ],
                    [
                        'titleAr' => 'المحور الثاني: المساحة والمحيط والكسور البسيطة',
                        'titleEn' => 'Theme 2: Area, Perimeter & Basic Fractions',
                        'chaptersCount' => 3,
                        'topics' => ['المضلعات وحساب المحيط والمساحة', 'الوقت والكسور والعلاقة بين الضرب والقسمة'],
                    ],
                ],
            ],
            [
                'code' => 'moe-pri2-arabic',
                'titleAr' => 'اللغة العربية (تواصل)',
                'titleEn' => 'Arabic Language — 2nd Primary',
                'subjectAr' => 'اللغة العربية',
                'subjectEn' => 'Arabic Language',
                'gradeAr' => 'الصف الثاني الابتدائي',
                'gradeSubtitleAr' => 'المرحلة الابتدائية — منهج تواصل',
                'gradeSubtitleEn' => '2nd Primary — Tawasul Curriculum',
                'stage' => 'stage-primary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => null,
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'المحور الأول: من أكون؟ (يوم في حياتي وأهتم بنفسي)',
                        'titleEn' => 'Theme 1: Who Am I?',
                        'chaptersCount' => 3,
                        'topics' => ['قصص الاستماع والمفردات اللغوية', 'الأساليب والتراكيب: ضمائر المتكلم والمخاطب وأسلوب النهي'],
                    ],
                    [
                        'titleAr' => 'المحور الثاني: العالم من حولي (السماء ليلاً والتواصل)',
                        'titleEn' => 'Theme 2: The World Around Me',
                        'chaptersCount' => 3,
                        'topics' => ['القراءة المتحررة والفهم القرائي', 'كتابة لافتة ووصف مكان وقصة قصيرة'],
                    ],
                ],
            ],
            [
                'code' => 'moe-pri1-arabic',
                'titleAr' => 'اللغة العربية (تواصل)',
                'titleEn' => 'Arabic Language — 1st Primary',
                'subjectAr' => 'اللغة العربية',
                'subjectEn' => 'Arabic Language',
                'gradeAr' => 'الصف الأول الابتدائي',
                'gradeSubtitleAr' => 'المرحلة الابتدائية — التأسيس المبكر',
                'gradeSubtitleEn' => '1st Primary — Early Foundations',
                'stage' => 'stage-primary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'examCode' => null,
                'textbookUrl' => self::OFFICIAL_PORTAL_URL,
                'units' => [
                    [
                        'titleAr' => 'المحور الأول: من أكون؟ (أنا مميز وأسرتي)',
                        'titleEn' => 'Theme 1: Who Am I? (I Am Special & My Family)',
                        'chaptersCount' => 2,
                        'topics' => ['أصوات الحروف بالحركات القصيرة (الفتحة والضمة والكسرة)', 'تكوين الكلمات البسيطة وقصة الاستماع'],
                    ],
                    [
                        'titleAr' => 'المحور الثاني: العالم من حولي (عالمي الصغير والكبير)',
                        'titleEn' => 'Theme 2: The World Around Me',
                        'chaptersCount' => 2,
                        'topics' => ['السكون والمدود (المد بالألف والياء والواو)', 'أسماء الإشارة (هذا وهذه) وتكوين جمل مفيدة'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Return all official Ministry of Education guided practice exams with full auto-gradable question banks.
     *
     * @return list<array<string, mixed>>
     */
    public static function exams(): array
    {
        $baseExams = [
            // ── 3rd Secondary: Biology ──
            [
                'code' => 'moe-exam-sec3-bio',
                'curriculumCode' => 'moe-sec3-bio',
                'titleAr' => 'نموذج استرشادي — الأحياء',
                'titleEn' => 'Official MOE Guided Exam — Biology (3rd Secondary)',
                'subjectAr' => 'الأحياء',
                'subjectEn' => 'Biology',
                'gradeAr' => 'الصف الثالث الثانوي',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي علوم', 'علمي علوم لغات', 'أزهر'],
                'durationMinutes' => 25,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'bio3-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'أي التراكيب التالية مسؤول بشكل مباشر عن الدعامة الفسيولوجية المؤقتة في الخلية النباتية؟',
                        'optionsAr' => ['الجدار الخلوي المغلظ باللجنين', 'الفجوة العصارية وامتصاص الماء بالخاصية الأسموزية', 'طبقة الكيوتين الخارجية', 'الأنسجة الإسكلرنشيمية'],
                        'correctIndex' => 1,
                        'explanationAr' => 'تعتمد الدعامة الفسيولوجية على دخول الماء إلى الفجوة العصارية بالخاصية الأسموزية فينتفخ البروتوبلازم ويضغط على الجدار الخلوي.',
                    ],
                    [
                        'id' => 'bio3-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'ما عدد الفقرات الملتحمة في العمود الفقري للإنسان البالغ؟',
                        'optionsAr' => ['5 فقرات', '9 فقرات', '12 فقرة', '24 فقرة'],
                        'correctIndex' => 1,
                        'explanationAr' => 'الفقرات الملتحمة هي 5 عجزية + 4 عصعصية = 9 فقرات ملتحمة، بينما 24 فقرة متمفصلة.',
                    ],
                    [
                        'id' => 'bio3-q3',
                        'questionNumber' => 3,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'hard',
                        'questionAr' => 'أي الهرمونات التالية يُفرز من الفص الأمامي للغدة النخامية وينبّه قشرة الغدة الكظرية؟',
                        'optionsAr' => ['هرمون TSH', 'هرمون ADH', 'هرمون ACTH', 'هرمون الأوكسيتوسين'],
                        'correctIndex' => 2,
                        'explanationAr' => 'هرمون ACTH هو الهرمون المنبه لقشرة الغدة الكظرية ويُفرز من الجزء الغدي (الفص الأمامي) للغدة النخامية.',
                    ],
                    [
                        'id' => 'bio3-q4',
                        'questionNumber' => 4,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'تعمل خلايا البلازما (الناتجة عن تمايز الخلايا البائية) على إنتاج وإفراز الأجسام المضادة في المناعة الخلطية.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — تنقسم الخلايا البائية المنشطة إلى خلايا بائية بلازمية تفرز الأجسام المضادة، وخلايا بائية ذاكرة.',
                    ],
                    [
                        'id' => 'bio3-q5',
                        'questionNumber' => 5,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'hard',
                        'questionAr' => 'أثناء تضاعف جزيء DNA، يعمل إنزيم بلمرة DNA في اتجاه البناء:',
                        'optionsAr' => ['من 3′ إلى 5′ فقط على الشريط الجديد', 'من 5′ إلى 3′ فقط على الشريط الجديد', 'في كلا الاتجاهين معاً على نفس الشريط', 'بدون الحاجة لفصل الشريطين بإنزيم اللولب'],
                        'correctIndex' => 1,
                        'explanationAr' => 'إنزيم بلمرة DNA يضيف النيوكليوتيدات الجديدة دائماً في الاتجاه 5′ إلى 3′ فقط، ولذلك يُبنى أحد الشريطين على هيئة قطع أوكازاكي.',
                    ],
                    [
                        'id' => 'bio3-q6',
                        'questionNumber' => 6,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'ما الكودون الذي يبدأ به تخليق أي سلسلة عديد ببتيد على شريط mRNA؟',
                        'optionsAr' => ['UAA', 'UAG', 'AUG', 'UGA'],
                        'correctIndex' => 2,
                        'explanationAr' => 'كودون البدء هو AUG ويمثل الحمض الأميني الميثيونين، بينما UAA و UAG و UGA هي كودونات وقف.',
                    ],
                ],
            ],

            // ── 3rd Secondary: Physics ──
            [
                'code' => 'moe-exam-sec3-phy',
                'curriculumCode' => 'moe-sec3-phy',
                'titleAr' => 'نموذج استرشادي — الفيزياء',
                'titleEn' => 'Official MOE Guided Exam — Physics (3rd Secondary)',
                'subjectAr' => 'الفيزياء',
                'subjectEn' => 'Physics',
                'gradeAr' => 'الصف الثالث الثانوي',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي علوم', 'علمي رياضة', 'علمي علوم لغات', 'علمي رياضة لغات', 'أزهر'],
                'durationMinutes' => 25,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'phy3-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'سلكان من نفس المادة لهما نفس الطول، ونصف قطر الأول ضعف نصف قطر الثاني. فإن النسبة بين مقاومة الأول إلى مقاومة الثاني (R₁ / R₂) تساوي:',
                        'optionsAr' => ['1 / 4', '1 / 2', '2 / 1', '4 / 1'],
                        'correctIndex' => 0,
                        'explanationAr' => 'المقاومة تتناسب عكسياً مع مربع نصف القطر (R ∝ 1/r²). بما أن r₁ = 2r₂ فإن R₁/R₂ = 1/4.',
                    ],
                    [
                        'id' => 'phy3-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'يمثّل قانون كيرشوف الأول (ΣI = 0 عند نقطة تفرع) تطبيقاً مباشراً لقانون:',
                        'optionsAr' => ['حفظ الطاقة', 'حفظ الشحنة الكهربية', 'حفظ كمية التحرك', 'قانون فاراداي'],
                        'correctIndex' => 1,
                        'explanationAr' => 'قانون كيرشوف الأول يعبر عن قانون حفظ الشحنة، بينما قانون كيرشوف الثاني يعبر عن قانون حفظ الطاقة.',
                    ],
                    [
                        'id' => 'phy3-q3',
                        'questionNumber' => 3,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'لتحويل الجلفانومتر ذي الملف المتحرك إلى أميتر يقيس تيارات أكبر يتم توصيل ملفه بمقاومة:',
                        'optionsAr' => ['كبيرة على التوالي', 'صغيرة جداً على التوازي (مجزئ التيار)', 'كبيرة على التوازي', 'صغيرة على التوالي'],
                        'correctIndex' => 1,
                        'explanationAr' => 'مجزئ التيار Rs مقاومة صغيرة جداً توصل على التوازي مع ملف الجلفانومتر لتقليل المقاومة الكلية وزيادة مدى القياس.',
                    ],
                    [
                        'id' => 'phy3-q4',
                        'questionNumber' => 4,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'في دائرة تيار متردد تحتوي على ملف ومكثف ومقاومة في حالة رنين، تكون المعاوقة الكلية للدائرة أقل ما يمكن وتساوي قيمة المقاومة الأومية R.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — عند الرنين تكون XL = XC فتلغيان بعضهما وتصبح Z = R ويمر أقصى تيار في الدائرة.',
                    ],
                    [
                        'id' => 'phy3-q5',
                        'questionNumber' => 5,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'hard',
                        'questionAr' => 'في التأثير الكهروضوئي، تتوقف طاقة الحركة العظمى للإلكترونات المنبعثة من سطح فلز على:',
                        'optionsAr' => ['شدة الضوء الساقط فقط', 'تردد الضوء الساقط ودالة الشغل للفلز', 'زمن سقوط الضوء على السطح', 'مساحة سطح الكاثود'],
                        'correctIndex' => 1,
                        'explanationAr' => 'طبقاً لمعادلة أينشتاين KEmax = hν - Ew، تعتمد طاقة الحركة العظمى على تردد الفوتون ودالة الشغل للفلز وليس شدة الضوء.',
                    ],
                    [
                        'id' => 'phy3-q6',
                        'questionNumber' => 6,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'الوحدة المكافئة للهنري (وحدة معامل الحث الذاتي) هي:',
                        'optionsAr' => ['فولت . ثانية / أمبير', 'أوم / ثانية', 'ويبر . أمبير', 'جول / فولت'],
                        'correctIndex' => 0,
                        'explanationAr' => 'من قانون emf = -L (ΔI/Δt)، تكون وحدة L هي V·s/A = Ω·s = Wb/A.',
                    ],
                ],
            ],

            // ── 3rd Secondary: Chemistry ──
            [
                'code' => 'moe-exam-sec3-chem',
                'curriculumCode' => 'moe-sec3-chem',
                'titleAr' => 'نموذج استرشادي — الكيمياء',
                'titleEn' => 'Official MOE Guided Exam — Chemistry (3rd Secondary)',
                'subjectAr' => 'الكيمياء',
                'subjectEn' => 'Chemistry',
                'gradeAr' => 'الصف الثالث الثانوي',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي علوم', 'علمي رياضة', 'علمي علوم لغات', 'علمي رياضة لغات', 'أزهر'],
                'durationMinutes' => 25,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'chem3-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'أي الأيونات التالية غير ملون ودايامغناطيسي في جميع مركباته؟',
                        'optionsAr' => ['Fe²⁺', 'Cr³⁺', 'Sc³⁺', 'Cu²⁺'],
                        'correctIndex' => 2,
                        'explanationAr' => 'أيون السكانديوم Sc³⁺ توزيعه [Ar] 3d⁰ فلا يحتوي على إلكترونات مفردة في المستوى الفرعي 3d ولذلك فهو دايامغناطيسي وغير ملون.',
                    ],
                    [
                        'id' => 'chem3-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'يُستخدم حمض الهيدروكلوريك المخفف (HCl) ككاشف أساسي لمجموعة أنيونات تضم:',
                        'optionsAr' => ['الكبريتات والفوسفات', 'الكربونات والبيكربونات والنيتريت', 'الكلوريد والبروميد واليوديد', 'النترات والكبريتات'],
                        'correctIndex' => 1,
                        'explanationAr' => 'حمض HCl المخفف أكثر ثباتاً من أحماض مجموعة أنيونات الكربونات والبيكربونات والكبريتيت والكبريتيد والثيوكبريتات والنيتريت.',
                    ],
                    [
                        'id' => 'chem3-q3',
                        'questionNumber' => 3,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'hard',
                        'questionAr' => 'في التفاعل المتزن الطارد للحرارة: N₂(g) + 3H₂(g) ⇌ 2NH₃(g) + Heat، يزداد إنتاج النشادر (NH₃) عند:',
                        'optionsAr' => ['رفع درجة الحرارة وخفض الضغط', 'خفض درجة الحرارة وزيادة الضغط', 'إضافة عامل حفاز فقط لزيادة الناتج', 'سحب غاز الهيدروجين من الإناء'],
                        'correctIndex' => 1,
                        'explanationAr' => 'طبقاً لقاعدة لوشاتيليه، خفض الحرارة ينشط التفاعل الطارد طردياً، وزيادة الضغط تنشط الاتجاه الأقل في عدد المولات (من 4 إلى 2 مول).',
                    ],
                    [
                        'id' => 'chem3-q4',
                        'questionNumber' => 4,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'في الخلية الجلفانية، تحدث عملية الأكسدة دائماً عند الأنود (القطب السالب) وتحدث عملية الاختزال عند الكاثود (القطب الموجب).',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — الأنود هو مصدر الإلكترونات (قطب سالب تحدث عنده أكسدة) وتنتقل الإلكترونات منه إلى الكاثود (اختزال).',
                    ],
                    [
                        'id' => 'chem3-q5',
                        'questionNumber' => 5,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'الصيغة العامة للألكينات ذات الرابطة المزدوجة الواحدة هي:',
                        'optionsAr' => ['CₙH₂ₙ₊₂', 'CₙH₂ₙ', 'CₙH₂ₙ₋₂', 'CₙH₂ₙ₊₁OH'],
                        'correctIndex' => 1,
                        'explanationAr' => 'الألكينات هيدروكربونات غير مشبعة تحتوي على رابطة مزدوجة وصيغتها العامة CₙH₂ₙ.',
                    ],
                ],
            ],

            // ── 3rd Secondary: Arabic ──
            [
                'code' => 'moe-exam-sec3-ar',
                'curriculumCode' => 'moe-sec3-ar',
                'titleAr' => 'نموذج استرشادي — اللغة العربية',
                'titleEn' => 'Official MOE Guided Exam — Arabic (3rd Secondary)',
                'subjectAr' => 'اللغة العربية',
                'subjectEn' => 'Arabic Language',
                'gradeAr' => 'الصف الثالث الثانوي',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي علوم', 'علمي رياضة', 'أدبي', 'علمي علوم لغات', 'علمي رياضة لغات', 'أزهر'],
                'durationMinutes' => 25,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'ar3-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'ما الإعراب الصحيح لكلمة «علمُه» في قولنا: «المعلمُ محمودٌ علمُه»؟',
                        'optionsAr' => ['فاعل مرفوع بالضمة', 'نائب فاعل مرفوع بالضمة', 'مفعول به منصوب', 'خبر ثانٍ مرفوع'],
                        'correctIndex' => 1,
                        'explanationAr' => '«محمود» اسم مفعول عامل اعتمد على مبتدأ، ولذلك يرفع ما بعده نائب فاعل (علمُه).',
                    ],
                    [
                        'id' => 'ar3-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'في قولنا: «إنْ تسعَ في الخيرِ فسوفَ تنالُ رضا الله»، سبب اقتران جواب الشرط بالفاء هو أنه جملة:',
                        'optionsAr' => ['اسمية', 'طلبية', 'فعلية مسبوقة بـ «سوف»', 'فعلية فعلها جامد'],
                        'correctIndex' => 2,
                        'explanationAr' => 'يقترن جواب الشرط بالفاء إذا كان جملة فعلية مسبوقة بالسين أو سوف (اسمية طلبية وبجامد وبما ولن وقد وبالتسويف).',
                    ],
                    [
                        'id' => 'ar3-q3',
                        'questionNumber' => 3,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'نوع الصورة البيانية في قول الشاعر: «ابتسمَ الأملُ في وجوهِ المجتهدين»:',
                        'optionsAr' => ['تشبيه بليغ', 'استعارة مكنية', 'استعارة تصريحية', 'مجاز مرسل'],
                        'correctIndex' => 1,
                        'explanationAr' => 'شبّه الأمل بإنسان يبتسم، وحذف المشبه به وأتى بشيء من لوازمه (ابتسم) فهي استعارة مكنية سر جمالها التشخيص.',
                    ],
                    [
                        'id' => 'ar3-q4',
                        'questionNumber' => 4,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'تُعدّ «كاد وأوشك» من أفعال المقاربة التي تعمل عمل «كان» بشرط أن يكون خبرها جملة فعلية فعلها مضارع.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — أفعال المقاربة والرجاء والشروع ترفع الاسم وتنصب الخبر بشرط أن يكون خبرها جملة فعلية فعلها مضارع.',
                    ],
                    [
                        'id' => 'ar3-q5',
                        'questionNumber' => 5,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'hard',
                        'questionAr' => 'أي الكلمات التالية مصدر لفعل رباعي على وزن «إفعال»؟',
                        'optionsAr' => ['استقرار', 'إتقان', 'تقدّم', 'انطلاق'],
                        'correctIndex' => 1,
                        'explanationAr' => '«إتقان» مصدر الفعل الرباعي «أتقنَ» على وزن إفعال، بينما تقدّم وانطلاق خماسيان واستقرار سداسي.',
                    ],
                ],
            ],

            // ── 3rd Secondary: English ──
            [
                'code' => 'moe-exam-sec3-en',
                'curriculumCode' => 'moe-sec3-en',
                'titleAr' => 'نموذج استرشادي — اللغة الإنجليزية',
                'titleEn' => 'Official MOE Guided Exam — English (3rd Secondary)',
                'subjectAr' => 'اللغة الإنجليزية',
                'subjectEn' => 'English',
                'gradeAr' => 'الصف الثالث الثانوي',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي علوم', 'علمي رياضة', 'أدبي', 'علمي علوم لغات', 'علمي رياضة لغات', 'أزهر'],
                'durationMinutes' => 20,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'en3-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'Choose the correct answer: "By the time we arrived at the station, the train ______."',
                        'optionsAr' => ['has left', 'had already left', 'is leaving', 'leaves'],
                        'correctIndex' => 1,
                        'explanationAr' => 'نستخدم الماضي التام (had + P.P.) للتعبير عن حدث تم قبل حدث آخر في الماضي (arrived).',
                    ],
                    [
                        'id' => 'en3-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'Choose the correct answer: "She ______ her car serviced at the garage yesterday."',
                        'optionsAr' => ['had', 'has', 'made', 'let'],
                        'correctIndex' => 0,
                        'explanationAr' => 'التركيب السببي (Causative) في الماضي: had + object + past participle (had her car serviced).',
                    ],
                    [
                        'id' => 'en3-q3',
                        'questionNumber' => 3,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'hard',
                        'questionAr' => 'Choose the correct answer: "He looks completely exhausted; he ______ been working all night."',
                        'optionsAr' => ['can\'t have', 'must have', 'shouldn\'t have', 'needn\'t have'],
                        'correctIndex' => 1,
                        'explanationAr' => 'نستخدم must have + P.P. للاستنتاج القوي المؤكد في الماضي بناءً على دليل واضح.',
                    ],
                    [
                        'id' => 'en3-q4',
                        'questionNumber' => 4,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'In "Great Expectations", Magwitch (the convict Pip helped in the marshes) turned out to be Pip\'s secret benefactor.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — السجين الهارب ماجويتش هو الذي أرسل ثروته لبيب عرفاناً بمساعدته له في طفولته.',
                    ],
                ],
            ],

            // ── 3rd Secondary: Mathematics ──
            [
                'code' => 'moe-exam-sec3-math',
                'curriculumCode' => 'moe-sec3-math',
                'titleAr' => 'نموذج استرشادي — الرياضيات',
                'titleEn' => 'Official MOE Guided Exam — Mathematics (3rd Secondary)',
                'subjectAr' => 'الرياضيات',
                'subjectEn' => 'Mathematics',
                'gradeAr' => 'الصف الثالث الثانوي',
                'stage' => 'stage-thanawya',
                'tracks' => ['علمي رياضة', 'علمي رياضة لغات', 'أزهر'],
                'durationMinutes' => 30,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'math3-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'إذا كانت د(س) = س³ - 3س² + 5، فإن للدالة قيمة صغرى محلية عند س تساوي:',
                        'optionsAr' => ['0', '1', '2', '3'],
                        'correctIndex' => 2,
                        'explanationAr' => 'د′(س) = 3س² - 6س = 0 ⇒ س = 0 أو س = 2. وبالمشتقة الثانية د″(س) = 6س - 6: عند س = 2 تكون د″(2) = 6 > 0 إذن قيمة صغرى محلية.',
                    ],
                    [
                        'id' => 'math3-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'قيمة التكامل المحدد ∫ من 0 إلى 2 للدالة (3س² + 2س) دس تساوي:',
                        'optionsAr' => ['8', '10', '12', '16'],
                        'correctIndex' => 2,
                        'explanationAr' => 'التكامل = [س³ + س²] من 0 إلى 2 = (8 + 4) - 0 = 12.',
                    ],
                    [
                        'id' => 'math3-q3',
                        'questionNumber' => 3,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'إذا كان المتجهان أ = (2، -1، ك) و ب = (3، 4، 1) متعامدين، فإن قيمة ك تساوي:',
                        'optionsAr' => ['-2', '2', '-10', '10'],
                        'correctIndex' => 0,
                        'explanationAr' => 'شرط التعامد أ · ب = 0 ⇒ (2×3) + (-1×4) + ك = 0 ⇒ 6 - 4 + ك = 0 ⇒ ك = -2.',
                    ],
                    [
                        'id' => 'math3-q4',
                        'questionNumber' => 4,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'التغير في طاقة الحركة لجسم يتحرك تحت تأثير قوة يساوي الشغل المبذول من محصلة القوى المؤثرة عليه.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — هذا هو مبدأ الشغل والطاقة في الديناميكا (ط - ط₀ = ش).',
                    ],
                ],
            ],

            // ── 3rd Secondary: History ──
            [
                'code' => 'moe-exam-sec3-hist',
                'curriculumCode' => 'moe-sec3-hist',
                'titleAr' => 'نموذج استرشادي — التاريخ',
                'titleEn' => 'Official MOE Guided Exam — History (3rd Secondary)',
                'subjectAr' => 'التاريخ',
                'subjectEn' => 'History',
                'gradeAr' => 'الصف الثالث الثانوي',
                'stage' => 'stage-thanawya',
                'tracks' => ['أدبي', 'أزهر'],
                'durationMinutes' => 20,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'hist3-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'الهدف الأساسي من تطبيق محمد علي لنظام الاحتكار في الاقتصاد المصري كان:',
                        'optionsAr' => ['زيادة الضرائب على الأجانب فقط', 'ضمان الدخول في سوق التجارة الدولية منافساً لغيره وبناء قوة ذاتية', 'إلغاء الملكية الزراعية نهائياً لصالح المماليك', 'تخفيض الإنتاج الصناعي المحلي'],
                        'correctIndex' => 1,
                        'explanationAr' => 'طبّق محمد علي نظام الاحتكار لتوجيه الاقتصاد وبناء دولة قوية قادرة على المنافسة في سوق التجارة الدولية.',
                    ],
                    [
                        'id' => 'hist3-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'تم توقيع معاهدة الصداقة والتحالف بين مصر وبريطانيا (معاهدة 1936) في عهد وزارة:',
                        'optionsAr' => ['سعد زغلول', 'مصطفى النحاس', 'إسماعيل صدقي', 'أحمد ماهر'],
                        'correctIndex' => 1,
                        'explanationAr' => 'وُقّعت معاهدة 1936 في عهد حكومة الوفد برئاسة مصطفى النحاس باشا بمشاركة جميع الأحزاب المصرية عدا الحزب الوطني.',
                    ],
                    [
                        'id' => 'hist3-q3',
                        'questionNumber' => 3,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'أدت معركة أبي قير البحرية عام 1798م إلى تحطيم الأسطول الفرنسي وقطع الإمدادات بين فرنسا والحملة في مصر.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — أغرق الأسطول الإنجليزي بقيادة نلسون الأسطول الفرنسي في خليج أبي قير، فحُوصرت الحملة في مصر.',
                    ],
                ],
            ],

            // ── 3rd Secondary: Geography ──
            [
                'code' => 'moe-exam-sec3-geo',
                'curriculumCode' => 'moe-sec3-geo',
                'titleAr' => 'نموذج استرشادي — الجغرافيا السياسية',
                'titleEn' => 'Official MOE Guided Exam — Political Geography (3rd Secondary)',
                'subjectAr' => 'الجغرافيا',
                'subjectEn' => 'Geography',
                'gradeAr' => 'الصف الثالث الثانوي',
                'stage' => 'stage-thanawya',
                'tracks' => ['أدبي', 'أزهر'],
                'durationMinutes' => 20,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'geo3-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'تُصنَّف دولة مصر من حيث الشكل الجغرافي ضمن الدول ذات الشكل:',
                        'optionsAr' => ['الشريطي المستطيل', 'المندمج (المنتظم)', 'المجزأ البحري', 'المحتوى (الجيبي)'],
                        'correctIndex' => 1,
                        'explanationAr' => 'مصر وفرنسا وبلجيكا من أمثلة الدول ذات الشكل المندمج الذي يسهّل الإدارة الداخلية ويقلل طول الحدود.',
                    ],
                    [
                        'id' => 'geo3-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'من أمثلة التكتلات الاقتصادية التي انضمت إليها مصر في القارة الأفريقية:',
                        'optionsAr' => ['تجمع الآسيان', 'تجمع الكوميسا (COMESA)', 'اتحاد المغرب العربي', 'اتفاقية النافتا'],
                        'correctIndex' => 1,
                        'explanationAr' => 'مصر عضو فاعل في السوق المشتركة لشرق وجنوب أفريقيا (الكوميسا).',
                    ],
                    [
                        'id' => 'geo3-q3',
                        'questionNumber' => 3,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'تُعدّ نظم المعلومات الجغرافية (GIS) والاستشعار عن بُعد من أبرز التقنيات الحديثة الداعمة للجغرافيا السياسية.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — توفر هذه التقنيات خرائط دقيقة وبيانات لحظية للحدود والموارد والممرات الملاحية.',
                    ],
                ],
            ],

            // ── 2nd Secondary Exams ──
            [
                'code' => 'moe-exam-sec2-phy',
                'curriculumCode' => 'moe-sec2-phy',
                'titleAr' => 'نموذج استرشادي — الفيزياء',
                'titleEn' => 'MOE Guided Exam — Physics (2nd Secondary)',
                'subjectAr' => 'الفيزياء',
                'subjectEn' => 'Physics',
                'gradeAr' => 'الصف الثاني الثانوي',
                'stage' => 'stage-secondary',
                'tracks' => ['علمي', 'علمي لغات', 'أزهر'],
                'durationMinutes' => 20,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'phy2-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'عندما ينتقل شعاع ضوئي من وسط أكبر كثافة ضوئية إلى وسط أقل كثافة ضوئية بزاوية سقوط أكبر من الزاوية الحرجة فإنه:',
                        'optionsAr' => ['ينكسر مقترباً من العمود', 'ينعكس انعكاساً كلياً داخلياً', 'ينفذ دون انحراف', 'يتشتت إلى ألوان الطيف'],
                        'correctIndex' => 1,
                        'explanationAr' => 'يحدث الانعكاس الكلي الداخلي عندما يسقط الضوء من الوسط الأكبر كثافة بزاوية أكبر من الزاوية الحرجة φc.',
                    ],
                    [
                        'id' => 'phy2-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'الضغط عند نقطة في باطن سائل ساكن متجانس يتناسب طردياً مع:',
                        'optionsAr' => ['مساحة قاعدة الإناء فقط', 'عمق النقطة وكثافة السائل', 'شكل الإناء الحاوي للسائل', 'كتلة الإناء الفارغ'],
                        'correctIndex' => 1,
                        'explanationAr' => 'من العلاقة P = ρgh، يعتمد الضغط في باطن سائل على كثافة السائل وعمق النقطة وعجلة الجاذبية.',
                    ],
                    [
                        'id' => 'phy2-q3',
                        'questionNumber' => 3,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'ينص قانون بويل على أن حجم كمية معينة من غاز يتناسب عكسياً مع ضغطه عند ثبوت درجة الحرارة.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — P₁V₁ = P₂V₂ عند ثبوت درجة الحرارة.',
                    ],
                ],
            ],
            [
                'code' => 'moe-exam-sec2-chem',
                'curriculumCode' => 'moe-sec2-chem',
                'titleAr' => 'نموذج استرشادي — الكيمياء',
                'titleEn' => 'MOE Guided Exam — Chemistry (2nd Secondary)',
                'subjectAr' => 'الكيمياء',
                'subjectEn' => 'Chemistry',
                'gradeAr' => 'الصف الثاني الثانوي',
                'stage' => 'stage-secondary',
                'tracks' => ['علمي', 'علمي لغات', 'أزهر'],
                'durationMinutes' => 20,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'chem2-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'عدد الكم الذي يحدد عدد الأوربيتالات واتجاهاتها الفراغية في المستوى الفرعي هو:',
                        'optionsAr' => ['عدد الكم الرئيسي n', 'عدد الكم الثانوي l', 'عدد الكم المغناطيسي mₗ', 'عدد الكم المغزلي mₛ'],
                        'correctIndex' => 2,
                        'explanationAr' => 'عدد الكم المغناطيسي mₗ يأخذ قيماً من -l إلى +l ويحدد عدد الأوربيتالات واتجاهاتها في الفراغ.',
                    ],
                    [
                        'id' => 'chem2-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'نوع التهجين في ذرة الكربون في جزيء الميثان (CH₄) هو:',
                        'optionsAr' => ['sp', 'sp²', 'sp³', 'sp³d'],
                        'correctIndex' => 2,
                        'explanationAr' => 'جزيء الميثان رباعي الأوجه منتظم وزاوية الرابطة 109.5° ونوع التهجين فيه sp³.',
                    ],
                    [
                        'id' => 'chem2-q3',
                        'questionNumber' => 3,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'يزداد نصف القطر الذري للعناصر كلما اتجهنا من أعلى إلى أسفل في المجموعة الواحدة بالجدول الدوري.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — بسبب زيادة عدد مستويات الطاقة الرئيسية الممتلئة وزيادة قوة التنافر وحجب شحنة النواة.',
                    ],
                ],
            ],
            [
                'code' => 'moe-exam-sec2-ar',
                'curriculumCode' => 'moe-sec2-ar',
                'titleAr' => 'نموذج استرشادي — اللغة العربية',
                'titleEn' => 'MOE Guided Exam — Arabic (2nd Secondary)',
                'subjectAr' => 'اللغة العربية',
                'subjectEn' => 'Arabic Language',
                'gradeAr' => 'الصف الثاني الثانوي',
                'stage' => 'stage-secondary',
                'tracks' => ['علمي', 'أدبي', 'علمي لغات', 'أدبي لغات', 'أزهر'],
                'durationMinutes' => 20,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'ar2-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'إعراب «المصريين» في أسلوب الاختصاص: «نحن — المصريين — نحب الوطن»:',
                        'optionsAr' => ['مبتدأ ثانٍ مرفوع', 'مفعول به منصوب لفعل محذوف وجوباً تقديره أخصّ', 'نعت مرفوع', 'خبر مرفوع'],
                        'correctIndex' => 1,
                        'explanationAr' => 'الاسم المختص يُعرب مفعولاً به منصوباً على الاختصاص لفعل محذوف وجوباً تقديره أخصّ أو أعني.',
                    ],
                    [
                        'id' => 'ar2-q2',
                        'questionNumber' => 2,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'فاء السببية تنصب الفعل المضارع بشرط أن تُسبق بنفي أو طلب.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — يشترط لنصب المضارع بفاء السببية أن يسبقها نفي أو طلب (أمر، نهي، استفهام، تمنٍّ، رجاء).',
                    ],
                ],
            ],

            // ── 1st Secondary Exams ──
            [
                'code' => 'moe-exam-sec1-sci',
                'curriculumCode' => 'moe-sec1-sci',
                'titleAr' => 'نموذج استرشادي — العلوم المتكاملة',
                'titleEn' => 'Official MOE Guided Exam — Integrated Sciences (1st Secondary)',
                'subjectAr' => 'العلوم المتكاملة',
                'subjectEn' => 'Integrated Sciences',
                'gradeAr' => 'الصف الأول الثانوي',
                'stage' => 'stage-secondary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'durationMinutes' => 20,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'sci1-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'يطفو الجليد فوق سطح الماء السائل في المناطق القطبية لأن:',
                        'optionsAr' => ['كثافة الجليد أكبر من كثافة الماء السائل', 'كثافة الجليد أقل من كثافة الماء السائل نتيجة الروابط الهيدروجينية', 'الماء لا يتجمد عند صفر مئوية', 'الجليد لا يحتوي على هيدروجين'],
                        'correctIndex' => 1,
                        'explanationAr' => 'عند التجمد تتكون بلورات سداسية ذات فراغات بفعل الروابط الهيدروجينية فتقل الكثافة ويطفو الجليد حافظاً الحياة المائية تحته.',
                    ],
                    [
                        'id' => 'sci1-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'تقع طبقة الأوزون التي تحمي الأرض من الأشعة فوق البنفسجية الضارة داخل طبقة:',
                        'optionsAr' => ['التروبوسفير', 'الستراتوسفير', 'الميزوسفير', 'الثرموسفير'],
                        'correctIndex' => 1,
                        'explanationAr' => 'تتركز طبقة الأوزون (O₃) على ارتفاع 20 إلى 40 كم ضمن طبقة الستراتوسفير.',
                    ],
                    [
                        'id' => 'sci1-q3',
                        'questionNumber' => 3,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'تتميز الحرارة النوعية المرتفعة للماء بدور مهم في اعتدال مناخ المناطق الساحلية.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — يمتص الماء كميات كبيرة من الحرارة دون تغير كبير في درجة حرارته مما يحافظ على توازن المناخ.',
                    ],
                ],
            ],
            [
                'code' => 'moe-exam-sec1-math',
                'curriculumCode' => 'moe-sec1-math',
                'titleAr' => 'نموذج استرشادي — الرياضيات',
                'titleEn' => 'Official MOE Guided Exam — Mathematics (1st Secondary)',
                'subjectAr' => 'الرياضيات',
                'subjectEn' => 'Mathematics',
                'gradeAr' => 'الصف الأول الثانوي',
                'stage' => 'stage-secondary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'durationMinutes' => 20,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'math1-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'إذا كان مميز المعادلة التربيعية (ب² - 4أج) يساوي صفراً، فإن جذري المعادلة يكونان:',
                        'optionsAr' => ['حقيقيين مختلفين', 'حقيقيين متساويين', 'مركبين غير حقيقيين', 'لا يوجد حل'],
                        'correctIndex' => 1,
                        'explanationAr' => 'عندما يكون المميز = 0 يكون للمعادلة جذران حقيقيان متساويان.',
                    ],
                    [
                        'id' => 'math1-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'قيمة المقدار (جا²θ + جتا²θ) لأي زاوية θ تساوي:',
                        'optionsAr' => ['0', '1', '2', '-1'],
                        'correctIndex' => 1,
                        'explanationAr' => 'من المتطابقة المثلثية الأساسية لدائرة الوحدة: جا²θ + جتا²θ = 1 دائماً.',
                    ],
                ],
            ],

            // ── Preparatory Exams ──
            [
                'code' => 'moe-exam-prep3-sci',
                'curriculumCode' => 'moe-prep3-sci',
                'titleAr' => 'نموذج استرشادي — العلوم',
                'titleEn' => 'MOE Guided Exam — Science (3rd Preparatory)',
                'subjectAr' => 'العلوم',
                'subjectEn' => 'Science',
                'gradeAr' => 'الصف الثالث الإعدادي',
                'stage' => 'stage-prep',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'durationMinutes' => 20,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'p3sci-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'وحدة قياس العجلة في النظام الدولي هي:',
                        'optionsAr' => ['متر / ثانية', 'متر / ثانية²', 'نيوتن', 'جول'],
                        'correctIndex' => 1,
                        'explanationAr' => 'العجلة هي مقدار التغير في السرعة خلال وحدة الزمن، ووحدتها م/ث².',
                    ],
                    [
                        'id' => 'p3sci-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'يُستخدم لتصحيح قصر النظر عدسة:',
                        'optionsAr' => ['محدبة', 'مقعرة', 'مستوية', 'اسطوانية'],
                        'correctIndex' => 1,
                        'explanationAr' => 'العدسة المقعرة تفرق الأشعة قبل دخولها العين فتتكون الصورة واضحة على الشبكية.',
                    ],
                    [
                        'id' => 'p3sci-q3',
                        'questionNumber' => 3,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'تزداد سرعة التفاعل الكيميائي بزيادة مساحة سطح المتفاعلات المعرضة للتفاعل.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — زيادة مساحة السطح تزيد عدد التصادمات الفعالة بين الجزيئات فتزداد سرعة التفاعل.',
                    ],
                ],
            ],
            [
                'code' => 'moe-exam-prep3-math',
                'curriculumCode' => 'moe-prep3-math',
                'titleAr' => 'نموذج استرشادي — الرياضيات',
                'titleEn' => 'MOE Guided Exam — Mathematics (3rd Preparatory)',
                'subjectAr' => 'الرياضيات',
                'subjectEn' => 'Mathematics',
                'gradeAr' => 'الصف الثالث الإعدادي',
                'stage' => 'stage-prep',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'durationMinutes' => 20,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'p3math-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'قياس الزاوية المحيطية يساوي ....... قياس الزاوية المركزية المشتركة معها في نفس القوس.',
                        'optionsAr' => ['ضعف', 'نصف', 'مساوٍ لـ', 'ربع'],
                        'correctIndex' => 1,
                        'explanationAr' => 'نظرية الدائرة: قياس الزاوية المحيطية يساوي نصف قياس الزاوية المركزية المشتركة معها في القوس.',
                    ],
                    [
                        'id' => 'p3math-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'medium',
                        'questionAr' => 'قيمة جا 30° + جتا 60° تساوي:',
                        'optionsAr' => ['0.5', '1', '1.5', '2'],
                        'correctIndex' => 1,
                        'explanationAr' => 'جا 30° = 0.5 و جتا 60° = 0.5، ومجموعهما يساوي 1.',
                    ],
                ],
            ],
            [
                'code' => 'moe-exam-prep2-sci',
                'curriculumCode' => 'moe-prep2-sci',
                'titleAr' => 'نموذج استرشادي — العلوم',
                'titleEn' => 'MOE Guided Exam — Science (2nd Preparatory)',
                'subjectAr' => 'العلوم',
                'subjectEn' => 'Science',
                'gradeAr' => 'الصف الثاني الإعدادي',
                'stage' => 'stage-prep',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'durationMinutes' => 15,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'p2sci-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'يتكون الجدول الدوري الحديث من:',
                        'optionsAr' => ['7 دورات و 18 مجموعة', '18 دورة و 7 مجموعات', '8 دورات و 16 مجموعة', '6 دورات و 14 مجموعة'],
                        'correctIndex' => 0,
                        'explanationAr' => 'يتكون الجدول الدوري الحديث من 7 دورات أفقية و 18 مجموعة رأسية.',
                    ],
                    [
                        'id' => 'p2sci-q2',
                        'questionNumber' => 2,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'موجات الصوت موجات ميكانيكية طولية لا تنتقل في الفراغ.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — الصوت يحتاج إلى وسط مادي للانتقال ولا ينتشر في الفراغ.',
                    ],
                ],
            ],
            [
                'code' => 'moe-exam-prep1-sci',
                'curriculumCode' => 'moe-prep1-sci',
                'titleAr' => 'نموذج استرشادي — العلوم المطورة',
                'titleEn' => 'MOE Guided Exam — Science (1st Preparatory)',
                'subjectAr' => 'العلوم',
                'subjectEn' => 'Science',
                'gradeAr' => 'الصف الأول الإعدادي',
                'stage' => 'stage-prep',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'durationMinutes' => 15,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'p1sci-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'الجسيمات ذات الشحنة الموجبة داخل نواة الذرة تُسمّى:',
                        'optionsAr' => ['الإلكترونات', 'البروتونات', 'النيوترونات', 'الأيونات'],
                        'correctIndex' => 1,
                        'explanationAr' => 'البروتونات موجبة الشحنة داخل النواة، والنيوترونات متعادلة، والإلكترونات سالبة تدور حول النواة.',
                    ],
                    [
                        'id' => 'p1sci-q2',
                        'questionNumber' => 2,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'تُعدّ الخلية هي وحدة البناء والوظيفة في جميع الكائنات الحية.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — جميع الكائنات الحية تتكون من خلية واحدة أو أكثر.',
                    ],
                ],
            ],

            // ── Primary Exams ──
            [
                'code' => 'moe-exam-pri6-sci',
                'curriculumCode' => 'moe-pri6-sci',
                'titleAr' => 'نموذج استرشادي — العلوم المطورة',
                'titleEn' => 'MOE Guided Exam — Science (6th Primary)',
                'subjectAr' => 'العلوم',
                'subjectEn' => 'Science',
                'gradeAr' => 'الصف السادس الابتدائي',
                'stage' => 'stage-primary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'durationMinutes' => 15,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'pri6-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'العضية المسؤولة عن إنتاج الطاقة داخل الخلية هي:',
                        'optionsAr' => ['الميتوكوندريا', 'الجدار الخلوي', 'السيتوبلازم', 'الفجوة العصارية'],
                        'correctIndex' => 0,
                        'explanationAr' => 'الميتوكوندريا هي مركز إنتاج الطاقة في الخلية من خلال عملية التنفس الخلوي.',
                    ],
                    [
                        'id' => 'pri6-q2',
                        'questionNumber' => 2,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'تنتقل الحرارة من الجسم الأعلى في درجة الحرارة إلى الجسم الأقل في درجة الحرارة.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — تنتقل الطاقة الحرارية دائماً من الأعلى إلى الأقل حرارة حتى يحدث الاتزان الحراري.',
                    ],
                ],
            ],
            [
                'code' => 'moe-exam-pri5-math',
                'curriculumCode' => 'moe-pri5-math',
                'titleAr' => 'نموذج استرشادي — الرياضيات المطورة',
                'titleEn' => 'MOE Guided Exam — Mathematics (5th Primary)',
                'subjectAr' => 'الرياضيات',
                'subjectEn' => 'Mathematics',
                'gradeAr' => 'الصف الخامس الابتدائي',
                'stage' => 'stage-primary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'durationMinutes' => 15,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'pri5-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'قيمة الرقم 7 في العدد العشري 3.475 هي:',
                        'optionsAr' => ['0.7', '0.07', '0.007', '7'],
                        'correctIndex' => 1,
                        'explanationAr' => 'الرقم 7 يقع في خانة الجزء من مائة فتكون قيمته 0.07.',
                    ],
                    [
                        'id' => 'pri5-q2',
                        'questionNumber' => 2,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'حجم متوازي مستطيلات أبعاده 4 سم، 3 سم، 5 سم يساوي:',
                        'optionsAr' => ['12 سم³', '20 سم³', '60 سم³', '45 سم³'],
                        'correctIndex' => 2,
                        'explanationAr' => 'الحجم = الطول × العرض × الارتفاع = 4 × 3 × 5 = 60 سم³.',
                    ],
                ],
            ],
            [
                'code' => 'moe-exam-pri4-ict',
                'curriculumCode' => 'moe-pri4-ict',
                'titleAr' => 'نموذج استرشادي — العلوم و ICT',
                'titleEn' => 'MOE Guided Exam — Science & ICT (4th Primary)',
                'subjectAr' => 'العلوم و ICT',
                'subjectEn' => 'Science & ICT',
                'gradeAr' => 'الصف الرابع الابتدائي',
                'stage' => 'stage-primary',
                'tracks' => ['عام', 'لغات', 'أزهر'],
                'durationMinutes' => 15,
                'passPercentage' => 50,
                'isBubbleSheet' => true,
                'questions' => [
                    [
                        'id' => 'pri4-q1',
                        'questionNumber' => 1,
                        'type' => 'mcq',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'يُعدّ فراء الدب القطبي الأبيض الكثيف مثالاً على:',
                        'optionsAr' => ['التكيف السلوكي', 'التكيف التركيبي', 'الهجرة الموسمية', 'البيات الشتوي'],
                        'correctIndex' => 1,
                        'explanationAr' => 'التكيف التركيبي هو تغيّر في تركيب جسم الكائن الحي مثل لون الفراء وسمكه.',
                    ],
                    [
                        'id' => 'pri4-q2',
                        'questionNumber' => 2,
                        'type' => 'true_false',
                        'points' => 2,
                        'difficulty' => 'easy',
                        'questionAr' => 'بنك المعرفة المصري (EKB) مصدر رقمي موثوق للبحث العلمي والمذاكرة.',
                        'correctBool' => true,
                        'explanationAr' => 'صحيح — بنك المعرفة المصري من أكبر المكتبات الرقمية الموثوقة والمعتمدة لطلاب مصر.',
                    ],
                ],
            ],
        ];

        return array_merge($baseExams, Prep3Term2ArabicCatalog::exams());
    }

    public static function findCurriculum(string $code): ?array
    {
        foreach (self::curricula() as $item) {
            if ($item['code'] === $code) {
                return $item;
            }
        }

        return null;
    }

    public static function findExam(string $code): ?array
    {
        static $index = null;
        if ($index === null) {
            $index = [];
            foreach (self::exams() as $item) {
                $index[$item['code']] = $item;
            }
        }

        return $index[$code] ?? null;
    }
}
