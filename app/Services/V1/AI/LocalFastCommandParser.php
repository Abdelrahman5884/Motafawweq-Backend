<?php

namespace App\Services\V1\AI;

use App\Models\User;

/**
 * Zero-Token, Sub-100ms Deterministic Command Parser for Motafawweq Voice & Text Assistant.
 *
 * Parses direct platform commands in Egyptian Arabic, Modern Standard Arabic, and English
 * directly inside PHP without invoking any external LLM or consuming tokens:
 *  - Confirmation / cancellation ("أيوه / نعم / تمام / لأ / الغي")
 *  - Navigation to every authorized page for the user's role
 *  - Theme & language switching
 *  - Teacher: create/delete/list courses, groups, lessons, homework, schedule notes, financials, dashboard
 *  - Student: create study sessions, schedule notes, join/leave group, list courses/groups/schedule/summary
 *  - Center: create/delete branches, create/list rooms, create tasks/announcements, summary
 *  - Parent: children overview, child report
 *  - Admin: platform summary, publish/delete announcement
 *
 * Returns null ONLY for open-ended/conversational utterances that genuinely need LLM reasoning.
 */
class LocalFastCommandParser
{
    private const CONFIRM_SET = [
        'نعم', 'ايوه', 'ايوة', 'اه', 'اكيد', 'موافق', 'تمام', 'نفذ', 'تاكيد', 'اكد', 'ماشي', 'حاضر',
        'yes', 'yeah', 'yep', 'confirm', 'ok', 'okay', 'proceed', 'do it', 'go ahead',
    ];

    private const CANCEL_SET = [
        'لا', 'لاء', 'الغي', 'الغاء', 'بلاش', 'تراجع', 'وقف', 'مش عايز', 'كفايه',
        'no', 'nope', 'cancel', 'stop', 'abort', 'nevermind', 'never mind',
    ];

    private const SUBJECT_MAP = [
        'احياء' => 'الأحياء', 'biology' => 'الأحياء',
        'فيزياء' => 'الفيزياء', 'فزياء' => 'الفيزياء', 'physics' => 'الفيزياء',
        'كيمياء' => 'الكيمياء', 'كمياء' => 'الكيمياء', 'chemistry' => 'الكيمياء',
        'رياضيات' => 'الرياضيات', 'رياضه' => 'الرياضيات', 'جبر' => 'الرياضيات', 'هندسه' => 'الرياضيات',
        'تفاضل' => 'الرياضيات', 'استاتيكا' => 'الرياضيات', 'ديناميكا' => 'الرياضيات', 'math' => 'الرياضيات', 'mathematics' => 'الرياضيات',
        'لغه عربيه' => 'اللغة العربية', 'عربي' => 'اللغة العربية', 'نحو' => 'اللغة العربية', 'بلاغه' => 'اللغة العربية', 'arabic' => 'اللغة العربية',
        'لغه انجليزيه' => 'اللغة الإنجليزية', 'انجليزي' => 'اللغة الإنجليزية', 'english' => 'اللغة الإنجليزية',
        'فرنساوي' => 'اللغة الفرنسية', 'فرنسي' => 'اللغة الفرنسية', 'french' => 'اللغة الفرنسية',
        'الماني' => 'اللغة الألمانية', 'german' => 'اللغة الألمانية',
        'ايطالي' => 'اللغة الإيطالية', 'italian' => 'اللغة الإيطالية',
        'تاريخ' => 'التاريخ', 'history' => 'التاريخ',
        'جغرافيا' => 'الجغرافيا', 'geography' => 'الجغرافيا',
        'فلسفه' => 'الفلسفة والمنطق', 'منطق' => 'الفلسفة والمنطق', 'philosophy' => 'الفلسفة والمنطق',
        'علم نفس' => 'علم النفس والاجتماع', 'اجتماع' => 'علم النفس والاجتماع',
        'جيولوجيا' => 'الجيولوجيا', 'geology' => 'الجيولوجيا',
        'دراسات' => 'الدراسات الاجتماعية',
        'علوم' => 'العلوم', 'science' => 'العلوم',
        'حاسب' => 'الحاسب الآلي', 'برمجه' => 'البرمجة', 'تكنولوجيا' => 'تكنولوجيا المعلومات', 'ict' => 'تكنولوجيا المعلومات',
    ];

    public function __construct(
        protected AssistantToolCatalog $catalog
    ) {}

    /**
     * Attempt to deterministically plan a user command in <2ms with 0 AI tokens.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>|null
     */
    public function parse(
        User $user,
        string $rawMessage,
        string $language,
        array $snapshot = [],
        bool $hasPendingConfirmation = false
    ): ?array {
        $original = trim($rawMessage);
        if ($original === '') {
            return null;
        }

        $norm = $this->normalize($original);
        $role = $this->catalog->resolveRole($user);
        $isAr = $language !== 'en';

        // 1. Instant confirmation / cancellation when a destructive action is pending
        if ($hasPendingConfirmation) {
            if (in_array($norm, self::CONFIRM_SET, true)) {
                return $this->plan(
                    $isAr ? 'تمام، جاري تنفيذ العملية الآن.' : 'Confirmed, executing now.',
                    [],
                    'confirm'
                );
            }
            if (in_array($norm, self::CANCEL_SET, true)) {
                return $this->plan(
                    $isAr ? 'حاضر، لغيت العملية.' : 'Cancelled.',
                    [],
                    'cancel'
                );
            }
        }

        // 2. Shared UI Controls (Theme, Language & Notifications)
        if ($res = $this->matchThemeOrLanguage($norm, $isAr)) {
            return $res;
        }

        if ($this->hasAny($norm, ['اقرا كل الاشعارات', 'علم الاشعارات', 'امسح الاشعارات', 'صفر الاشعارات', 'تصفير الاشعارات', 'mark all notifications', 'clear notifications'])) {
            return $this->plan(
                $isAr ? 'تم تعليم كل الإشعارات كمقروءة.' : 'Marking all notifications read.',
                [['tool' => 'mark_all_notifications_read', 'arguments' => []]]
            );
        }

        // 3. Role-Specific Action Commands (Write / Create / Delete / Read BEFORE generic navigation!)
        $roleResult = match ($role) {
            'teacher' => $this->matchTeacher($original, $norm, $isAr, $snapshot),
            'student' => $this->matchStudent($original, $norm, $isAr, $snapshot),
            'center' => $this->matchCenter($original, $norm, $isAr, $snapshot),
            'parent' => $this->matchParent($original, $norm, $isAr, $snapshot),
            'admin' => $this->matchAdmin($original, $norm, $isAr, $snapshot),
            default => null,
        };
        if ($roleResult !== null) {
            return $roleResult;
        }

        // 4. Direct Page Navigation ("افتح صفحة الامتحانات" / "وديني المقررات" / "الواجبات")
        if ($nav = $this->matchNavigation($role, $norm, $isAr)) {
            return $nav;
        }

        // 4B. Zero-Token Memorized Platform Knowledge (Role-Aware, 0 AI tokens!)
        if ($info = $this->matchPlatformKnowledge($role, $norm, $isAr)) {
            return $info;
        }

        // 5. Simple Greetings (0 tokens!)
        if (preg_match('/^(السلام عليكم|اهلا|مرحبا|ازيك|عامل ايه|صباح الخير|مساء الخير|هلو|هاي|hello|hi|hey)$/u', $norm)) {
            $first = explode(' ', trim((string) $user->name))[0] ?: ($isAr ? 'بطل' : 'there');
            $reply = $isAr
                ? "أهلاً يا {$first}! قولي عايز أعملك إيه في المنصة وهنفذهولك في ثانية."
                : "Hi {$first}! Tell me what you want to do and I'll handle it right away.";

            return $this->plan($reply, [], 'none', $this->catalog->capabilitiesForUser($user, $language)['starters'] ?? []);
        }

        return null;
    }

    protected function matchPlatformKnowledge(string $role, string $norm, bool $isAr): ?array
    {
        if ($this->hasAny($norm, ['اشرحلي المنصه', 'اشرح المنصه', 'عن المنصه', 'ايه هي متفوق', 'مميزات المنصه', 'جوله في المنصه', 'explain motafawweq', 'what is motafawweq', 'about motafawweq', 'explain the platform'])) {
            $reply = match ($role) {
                'student' => $isAr
                    ? 'بوابة الطالب على متفوّق فيها كل أدوات التفوق: مقررات المعلمين ومناهج الوزارة بالوحدات، امتحانات بابل شيت بتصحيح فوري وبنك أخطاء، واجبات وجدول مذاكرة أسبوعي، مجموعات بباركود حضور QR، تحويل المحاضرات (صوت/فيديو/PDF) بالذكاء الاصطناعي لخرائط ذهنية وملخصات وكويزات، ودوري المتفوقين ونقاط XP وشهادات معتمدة.'
                    : 'Your Motafawweq Student Portal brings everything together: organized teacher courses and Ministry curricula by unit, instant bubble-sheet exams & Mistake Bank, homework & weekly study schedule, QR attendance groups, AI Smart Lecture conversion to summaries/mind maps/quizzes, Honors Leagues, XP badges, and QR-verified certificates.',
                'teacher' => $isAr
                    ? 'بوابة المعلم على متفوّق مصممة لتسهيل شغلك بالكامل: إنشاء المقررات ورفع أو تسجيل الحصص من الاستوديو مع توليد فصول وخرائط ذهنية، امتحانات إلكترونية بأسئلة وتصحيح تلقائي وواجبات، إدارة مجموعات السنتر والأونلاين بأكواد انضمام وحضور بالباركود، رادار الطلاب المتعثرين، ومتابعة الأرباح والمدفوعات المباشرة من شاشة واحدة.'
                    : 'Your Motafawweq Teacher Portal streamlines teaching end-to-end: courses and studio lessons with AI chapters & mind maps, auto-graded online exams & homework, center & online study groups with join codes & QR attendance, at-risk student radar, certificates, and direct payment/revenue tracking.',
                'center' => $isAr
                    ? 'بوابة السنتر التعليمي على متفوّق بتدير كل عمليات السنتر رقمياً: تنظيم الفروع والقاعات بدون تعارض مواعيد، تسجيل حضور الطلاب بالباركود على البوابات مع إشعار فوري لولي الأمر، إدارة المدرسين والمساعدين والمجموعات والامتحانات والواجبات، وحساب تلقائي لنسب الأرباح وتسوية الخزينة اليومية.'
                    : 'Your Motafawweq Learning Center Portal digitizes center operations: multi-branch & hall scheduling with clash prevention, fast QR/Barcode gate attendance with instant parent alerts, teacher/assistant/group management, and automated commission splits & treasury reconciliation.',
                'parent' => $isAr
                    ? 'بوابة ولي الأمر مجانية بالكامل! من خلالها تقدر تتابع حضور وغياب أبنائك لحظة بلحظة، تشوف درجات الامتحانات والواجبات ومستوى التحسن لكل ابن مربوط بكود الطالب، وتبعت استفسارات مباشرة للمعلمين والسنتر من مكان واحد.'
                    : 'Your Motafawweq Parent Portal is 100% free: monitor live attendance & absence alerts, track exam scores and homework progress for all linked children, and message teachers or centers directly.',
                'admin' => $isAr
                    ? 'لوحة إدارة منصة متفوّق بتديك تحكم شامل في المستخدمين وطلبات التوثيق، مراجعة المقررات، مناهج الوزارة، الباقات والماليات، أبطال ودوري الجمهورية، الإعلانات العامة، وحضور البوابات وسجلات الأمان.'
                    : 'The Motafawweq Admin Executive Portal gives full oversight over users & verifications, courses moderation, Ministry curricula, financials & plans, Republic League champions, announcements, gate attendance, and security audits.',
                default => $isAr
                    ? 'منصة متفوّق هي منصة تعليمية شاملة لكل المراحل في مصر (ابتدائي، إعدادي، وثانوي) تعمل من المتصفح على الموبايل وتابلت الوزارة والكمبيوتر، وتجمع بوابات الطالب والمعلم وولي الأمر والسنتر في مكان واحد.'
                    : 'Motafawweq is an all-in-one Egyptian EdTech platform for Primary, Preparatory, and Secondary stages running directly in your browser with Student, Teacher, Parent, and Learning Center portals.',
            };

            return $this->plan($reply, [], 'none');
        }

        if ($this->hasAny($norm, ['الباقات والاسعار', 'اسعار الباقات', 'اسعار المنصه', 'بكام الاشتراك', 'pricing', 'plans and pricing'])) {
            $reply = $isAr
                ? 'كل الأدوار تبدأ بباقة مجانية دائمة! الطالب: مجاني / بلس 75 ج / برو 149 ج شهرياً. المعلم: مجاني / بلس 199 ج / برو 299 ج. السنتر: مجاني / بلس 200 ج / برو 400 ج. وولي الأمر مجاني بالكامل! ومتاح الدفع بإنستاباي والمحافظ الإلكترونية وفوري والكروت.'
                : 'Every role starts Free forever! Student: Free / Plus 75 EGP / Pro 149 EGP/mo. Teacher: Free / Plus 199 EGP / Pro 299 EGP. Center: Free / Plus 200 EGP / Pro 400 EGP. Parents: 100% Free! Pay via InstaPay, mobile wallets, Fawry, or cards.';

            return $this->plan($reply, [], 'none');
        }

        if ($this->hasAny($norm, ['طرق الدفع', 'انستاباي', 'فودافون كاش', 'فوري', 'payment methods'])) {
            $reply = $isAr
                ? 'بنقبل الدفع بإنستاباي (InstaPay)، المحافظ الإلكترونية زي فودافون كاش وأورانج كاش، فوري، والبطاقات البنكية وكروت ميزة.'
                : 'We support InstaPay, Egyptian mobile wallets (Vodafone/Orange/Etisalat Cash), Fawry, and bank/Meeza cards.';

            return $this->plan($reply, [], 'none');
        }

        return null;
    }

    /* ----------------------------------------------------------------- */
    /* Shared Theme, Language & Navigation */
    /* ----------------------------------------------------------------- */

    protected function matchThemeOrLanguage(string $norm, bool $isAr): ?array
    {
        if ($this->hasAny($norm, ['الوضع الليلي', 'وضع ليلي', 'الوضع الداكن', 'وضع داكن', 'دارك مود', 'دارك', 'ضلمه', 'dark mode', 'switch to dark', 'enable dark'])) {
            return $this->plan(
                $isAr ? 'تم تفعيل الوضع الداكن.' : 'Switched to dark mode.',
                [['tool' => 'toggle_theme', 'arguments' => ['mode' => 'dark']]]
            );
        }

        if ($this->hasAny($norm, ['الوضع النهاري', 'وضع نهاري', 'الوضع الفاتح', 'وضع فاتح', 'لايت مود', 'light mode', 'switch to light', 'enable light'])) {
            return $this->plan(
                $isAr ? 'تم تفعيل الوضع الفاتح.' : 'Switched to light mode.',
                [['tool' => 'toggle_theme', 'arguments' => ['mode' => 'light']]]
            );
        }

        if ($this->hasAny($norm, ['حول للانجليزي', 'غير اللغه للانجليزي', 'لغه انجليزيه', 'انجليزي', 'switch to english', 'change language to english']) && $this->hasAny($norm, ['لغه', 'حول', 'غير', 'switch', 'change', 'english'])) {
            return $this->plan(
                'Switched interface language to English.',
                [['tool' => 'switch_language', 'arguments' => ['lang' => 'en']]]
            );
        }

        if ($this->hasAny($norm, ['حول للعربي', 'غير اللغه للعربي', 'لغه عربيه', 'switch to arabic', 'change language to arabic']) && $this->hasAny($norm, ['لغه', 'حول', 'غير', 'switch', 'change', 'arabic'])) {
            return $this->plan(
                'تم تحويل واجهة المنصة إلى العربية.',
                [['tool' => 'switch_language', 'arguments' => ['lang' => 'ar']]]
            );
        }

        return null;
    }

    protected function matchNavigation(string $role, string $norm, bool $isAr): ?array
    {
        $isNavIntent = $this->hasAny($norm, [
            'افتح', 'وديني', 'ودني', 'روح', 'انتقل', 'اذهب', 'هات', 'اعرض', 'وريني', 'صفحه', 'شاشه', 'قسم',
            'open', 'go to', 'navigate', 'show me', 'take me',
        ]);

        // Also allow ultra-short direct page names (1-3 words, e.g. "الامتحانات", "المقررات", "الجدول")
        $wordCount = count(preg_split('/\s+/u', $norm, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        if (! $isNavIntent && $wordCount > 3) {
            return null;
        }

        $synonyms = match ($role) {
            'teacher' => [
                '/teacher/courses' => ['مقررات', 'كورسات', 'مناهج', 'courses'],
                '/teacher/studio' => ['استوديو', 'تسجيل', 'حصص', 'فيديوهات', 'studio', 'lessons'],
                '/teacher/workspace' => ['مساحه العمل', 'خريطه الحصه', 'workspace'],
                '/teacher/classes' => ['مجموعات', 'جروبات', 'قاعات', 'classes', 'groups'],
                '/teacher/schedule' => ['جدول', 'مواعيد', 'schedule'],
                '/teacher/students' => ['طلاب', 'سجل الطلاب', 'students', 'roster'],
                '/teacher/exams' => ['امتحانات', 'اختبارات', 'بنك الاسئله', 'exams'],
                '/teacher/homework' => ['واجبات', 'تصحيح', 'homework'],
                '/teacher/league' => ['دوري', 'متصدرين', 'league'],
                '/teacher/certificates' => ['شهادات', 'certificates'],
                '/teacher/financials' => ['ارباح', 'محفظه', 'ماليات', 'فلوس', 'financials'],
                '/teacher/billing' => ['اشتراك', 'باقات', 'فواتير', 'billing', 'plans'],
                '/teacher/notifications' => ['اشعارات', 'تنبيهات', 'notifications'],
                '/teacher/settings' => ['اعدادات', 'حساب', 'بروفايل', 'settings'],
                '/teacher/dashboard' => ['رئيسيه', 'لوحه التحكم', 'لوحه المعلم', 'dashboard', 'home'],
            ],
            'student' => [
                '/student/courses' => ['مقررات', 'كورسات', 'مواد', 'courses'],
                '/student/groups' => ['مجموعات', 'جروبات', 'groups', 'classes'],
                '/student/schedule' => ['جدول', 'مواعيد', 'schedule'],
                '/student/homework' => ['واجبات', 'واجب', 'homework'],
                '/student/exam' => ['امتحانات', 'اختبارات', 'امتحان', 'exams', 'exam'],
                '/student/quiz' => ['كويز', 'تدريبات', 'quiz', 'quizzes'],
                '/student/smart-lecture' => ['محاضره ذكيه', 'تحويل محاضره', 'smart lecture'],
                '/student/converted-lectures' => ['محاضرات محوله', 'ارشيف', 'converted'],
                '/student/revision' => ['مراجعه', 'revision'],
                '/student/weak-areas' => ['نقاط الضعف', 'اخطائي', 'ضعف', 'weak'],
                '/student/league' => ['دوري', 'متصدرين', 'league'],
                '/student/gamification' => ['انجازات', 'جوائز', 'نقاط', 'gamification', 'achievements'],
                '/student/certificates' => ['شهادات', 'certificates'],
                '/student/billing' => ['اشتراك', 'باقات', 'billing'],
                '/student/notifications' => ['اشعارات', 'تنبيهات', 'notifications'],
                '/student/settings' => ['اعدادات', 'حساب', 'settings'],
                '/student/dashboard' => ['رئيسيه', 'لوحه التحكم', 'dashboard', 'home'],
            ],
            'center' => [
                '/center/groups' => ['مجموعات', 'طلاب', 'حضور', 'groups', 'attendance'],
                '/center/halls' => ['فروع', 'قاعات', 'جدول', 'halls', 'rooms', 'branches'],
                '/center/exams' => ['امتحانات', 'exams'],
                '/center/homework' => ['واجبات', 'homework'],
                '/center/operations' => ['عمليات', 'ماليه', 'موظفين', 'تسويات', 'operations', 'financials'],
                '/center/billing' => ['اشتراك', 'باقات', 'billing'],
                '/center/notifications' => ['اشعارات', 'notifications'],
                '/center/settings' => ['اعدادات', 'مهام', 'settings'],
                '/center/dashboard' => ['رئيسيه', 'لوحه السنتر', 'dashboard'],
            ],
            'parent' => [
                '/parent/notifications' => ['اشعارات', 'تنبيهات', 'notifications'],
                '/parent/dashboard' => ['رئيسيه', 'ابنائي', 'اولادي', 'بوابه', 'dashboard'],
            ],
            'admin' => [
                '/admin/notifications' => ['اشعارات', 'تنبيهات', 'notifications'],
                '/admin/dashboard' => ['رئيسيه', 'اداره', 'لوحه الادمن', 'dashboard'],
            ],
            default => [],
        };

        foreach ($synonyms as $path => $keywords) {
            if ($this->hasAny($norm, $keywords)) {
                return $this->plan(
                    $isAr ? 'حاضر، بفتحلك الصفحة حالاً.' : 'Opening the page now.',
                    [['tool' => 'navigate_to', 'arguments' => ['path' => $path]]]
                );
            }
        }

        return null;
    }

    /* ----------------------------------------------------------------- */
    /* Teacher Zero-Token Parser */
    /* ----------------------------------------------------------------- */

    protected function matchTeacher(string $original, string $norm, bool $isAr, array $snapshot): ?array
    {
        $isCreate = $this->hasAny($norm, ['انشئ', 'انشا', 'انشاء', 'اعمل', 'ضيف', 'اضف', 'سجل', 'كريت', 'create', 'add', 'new', 'make']);
        $isDelete = $this->hasAny($norm, ['امسح', 'احذف', 'حذف', 'شيل', 'delete', 'remove']);
        $isList = $this->hasAny($norm, ['اعرض', 'وريني', 'قولي', 'عندي كام', 'كم', 'قائمه', 'مقرراتي', 'مجموعاتي', 'ايه', 'list', 'show', 'how many']);

        // 0. Update Teacher Profile ("غير اسمي لـ ..." / "غير مادتي لـ ...")
        if ($this->hasAny($norm, ['غير اسمي', 'عدل اسمي', 'غير مادتي', 'عدل مادتي', 'change my name'])) {
            $args = [];
            if ($this->hasAny($norm, ['اسمي', 'name'])) {
                $newName = $this->extractTargetAfterKeyword($original, ['اسمي إلى', 'اسمي الى', 'اسمي لـ', 'اسمي ل', 'اسمي', 'my name to']);
                $newName = preg_replace('/^ل(?=[\x{0621}-\x{064A}])/u', '', $newName) ?? $newName;
                if ($newName !== '') {
                    $args['name_ar'] = trim($newName);
                }
            }
            if ($this->hasAny($norm, ['مادتي', 'subject'])) {
                $subj = $this->extractSubject($norm);
                if ($subj !== null) {
                    $args['subject_ar'] = $subj;
                }
            }
            if (! empty($args)) {
                return $this->plan($isAr ? 'جاري تحديث بياناتك.' : 'Updating profile.', [['tool' => 'teacher_update_profile', 'arguments' => $args]]);
            }
        }

        // 1. Create Course ("أنشئ لي مقرر أحياء تالتة ثانوي ب 250 جنيه")
        if ($isCreate && $this->hasAny($norm, ['مقرر', 'كورس', 'منهج', 'course'])) {
            $subject = $this->extractSubject($norm);
            [$gradeAr, $stageId] = $this->extractGradeAndStage($norm);
            $price = $this->extractPrice($norm);
            $customTitle = $this->extractNamedValue($original, ['اسمه', 'باسم', 'بعنوان', 'عنوانه', 'named', 'called', 'titled']);

            if ($customTitle === '' && $subject === null) {
                $defaultSubj = trim((string) ($snapshot['default_subject_ar'] ?? ''));
                // If user gave NO subject and NO custom title (e.g. just "انشئ مقرر"), ask quickly (0 tokens!)
                if (! $this->hasAny($norm, ['ثانوي', 'اعدادي', 'ابتدائي', 'جنيه', 'مجاني', 'ببلاش'])) {
                    return $this->plan(
                        $isAr
                            ? 'أكيد! قولي اسم المقرر أو المادة والصف الدراسي (مثلاً: أنشئ مقرر أحياء تالتة ثانوي بـ 200 جنيه).'
                            : 'Sure! Tell me the course title or subject and grade (e.g. Create a Biology course for 3rd Secondary).',
                        [],
                        'none',
                        $isAr
                            ? ['أنشئ مقرر أحياء تالتة ثانوي بـ 200 جنيه', 'أنشئ مقرر فيزياء أولى ثانوي مجاني']
                            : ['Create a Biology course for 3rd Secondary']
                    );
                }
                $subject = $defaultSubj !== '' ? $defaultSubj : 'الأحياء';
            }

            $resolvedSubject = $subject ?? ($this->extractSubject($this->normalize($customTitle)) ?: ($snapshot['default_subject_ar'] ?? 'الأحياء'));
            $titleAr = $customTitle !== '' ? $customTitle : "مقرر {$resolvedSubject} — {$gradeAr}";

            return $this->plan(
                $isAr ? "حاضر، جاري إنشاء {$titleAr}." : "Creating {$titleAr} now.",
                [[
                    'tool' => 'teacher_create_course',
                    'arguments' => [
                        'title_ar' => $titleAr,
                        'subject_ar' => $resolvedSubject,
                        'grade_ar' => $gradeAr,
                        'stage_id' => $stageId,
                        'price_egp' => $price,
                        'status' => 'published',
                    ],
                ]]
            );
        }

        // 2. Delete Course (hits server-side confirmation gate)
        if ($isDelete && $this->hasAny($norm, ['مقرر', 'كورس', 'course'])) {
            $target = $this->extractTargetAfterKeyword($original, ['مقرر', 'كورس', 'المقرر', 'الكورس', 'course']);
            $matchedUuid = $this->matchItemUuid($snapshot['courses'] ?? [], 'title_ar', $target) ?: $target;
            if ($matchedUuid !== '') {
                return $this->plan(
                    $isAr ? 'جاري تجهيز تأكيد حذف المقرر.' : 'Preparing course deletion confirmation.',
                    [['tool' => 'teacher_delete_course', 'arguments' => ['course_uuid' => $matchedUuid]]]
                );
            }
        }

        // 3. Create Study Group ("اعملي مجموعة جديدة اسمها مجموعة السبت أحياء")
        if ($isCreate && $this->hasAny($norm, ['مجموعه', 'جروب', 'group'])) {
            $subject = $this->extractSubject($norm) ?? ($snapshot['default_subject_ar'] ?? 'المادة الدراسية');
            [$gradeAr] = $this->extractGradeAndStage($norm);
            $price = $this->extractPrice($norm);
            $customName = $this->extractNamedValue($original, ['اسمها', 'باسم', 'اسمه', 'بعنوان', 'named', 'called']);
            $dayLabel = $this->extractArabicDayLabel($norm);
            $nameAr = $customName !== ''
                ? $customName
                : ($dayLabel ? "مجموعة {$dayLabel} — {$subject}" : "مجموعة {$subject} ({$gradeAr})");

            return $this->plan(
                $isAr ? "حاضر، جاري إنشاء {$nameAr}." : "Creating group {$nameAr}.",
                [[
                    'tool' => 'teacher_create_group',
                    'arguments' => [
                        'name_ar' => $nameAr,
                        'subject_ar' => $subject,
                        'grade_ar' => $gradeAr,
                        'schedule_ar' => $dayLabel ? "يوم {$dayLabel}" : 'حسب الجدول الأسبوعي',
                        'price_egp' => $price,
                    ],
                ]]
            );
        }

        // 4. Delete Group
        if ($isDelete && $this->hasAny($norm, ['مجموعه', 'جروب', 'group'])) {
            $target = $this->extractTargetAfterKeyword($original, ['مجموعة', 'مجموعه', 'المجموعة', 'جروب', 'group']);
            $matchedUuid = $this->matchItemUuid($snapshot['groups'] ?? [], 'name_ar', $target) ?: $target;
            if ($matchedUuid !== '') {
                return $this->plan(
                    $isAr ? 'جاري تجهيز تأكيد حذف المجموعة.' : 'Preparing group deletion confirmation.',
                    [['tool' => 'teacher_delete_group', 'arguments' => ['group_uuid' => $matchedUuid]]]
                );
            }
        }

        // 5. Create Lesson
        if ($isCreate && $this->hasAny($norm, ['حصه', 'درس', 'محاضره', 'lesson'])) {
            $titleAr = $this->extractNamedValue($original, ['اسمها', 'اسمه', 'بعنوان', 'عنوانها', 'named', 'called', 'titled']);
            if ($titleAr === '') {
                $titleAr = $this->extractTargetAfterKeyword($original, ['حصة جديدة', 'حصه جديده', 'حصة', 'حصه', 'درس جديد', 'درس', 'محاضرة', 'محاضره', 'lesson']);
            }
            if ($titleAr !== '') {
                $courseUuid = $this->matchCourseMention($snapshot['courses'] ?? [], $norm);

                return $this->plan(
                    $isAr ? "جاري إنشاء حصة {$titleAr}." : "Creating lesson {$titleAr}.",
                    [[
                        'tool' => 'teacher_create_lesson',
                        'arguments' => array_filter([
                            'title_ar' => $titleAr,
                            'course_uuid' => $courseUuid,
                        ], fn ($v) => $v !== null && $v !== ''),
                    ]]
                );
            }
        }

        // 6. Create Homework
        if ($isCreate && $this->hasAny($norm, ['واجب', 'homework'])) {
            $titleAr = $this->extractNamedValue($original, ['اسمه', 'بعنوان', 'عنوانه', 'named', 'called']);
            if ($titleAr === '') {
                $titleAr = $this->extractTargetAfterKeyword($original, ['واجب منزلي', 'واجب جديد', 'واجب', 'homework']);
            }
            if ($titleAr !== '') {
                return $this->plan(
                    $isAr ? "جاري إنشاء واجب {$titleAr}." : "Creating homework {$titleAr}.",
                    [[
                        'tool' => 'teacher_create_homework',
                        'arguments' => ['title_ar' => $titleAr, 'description_ar' => $titleAr],
                    ]]
                );
            }
        }

        // 7. Create Schedule Note
        if ($isCreate && $this->hasAny($norm, ['ملاحظه', 'ملحوظه', 'تذكير', 'نوت', 'note', 'reminder'])) {
            $day = $this->extractDayOfWeek($norm);
            $text = $this->extractTargetAfterKeyword($original, ['ملاحظة', 'ملاحظه', 'ملحوظة', 'ملحوظه', 'تذكير', 'note', 'reminder']);
            if ($text !== '') {
                return $this->plan(
                    $isAr ? 'تمت إضافة الملاحظة للجدول.' : 'Adding schedule note.',
                    [['tool' => 'teacher_create_schedule_note', 'arguments' => ['day_of_week' => $day, 'text' => $text]]]
                );
            }
        }

        // 8. Instant Read Queries (0 tokens!)
        if ($this->hasAny($norm, ['طلبات التسجيل', 'طلبات الانضمام', 'الطلبات المعلقه', 'enrollment requests'])) {
            return $this->plan($isAr ? 'جاري جلب طلبات التسجيل.' : 'Fetching enrollment requests.', [['tool' => 'teacher_list_enrollment_requests', 'arguments' => []]]);
        }

        if ($this->hasAny($norm, ['ارباحي', 'فلوسي', 'ايراداتي', 'المحفظه كام', 'كسبت كام', 'financials', 'revenue'])) {
            return $this->plan($isAr ? 'جاري جلب ملخص الأرباح.' : 'Fetching your financial overview.', [['tool' => 'teacher_get_financials', 'arguments' => []]]);
        }

        if ($isList && $this->hasAny($norm, ['مقررات', 'كورسات', 'مقرر', 'courses'])) {
            return $this->plan($isAr ? 'جاري عرض مقرراتك.' : 'Listing your courses.', [['tool' => 'teacher_list_courses', 'arguments' => []]]);
        }

        if ($isList && $this->hasAny($norm, ['مجموعات', 'جروبات', 'اكواد', 'groups'])) {
            return $this->plan($isAr ? 'جاري عرض مجموعاتك.' : 'Listing your groups.', [['tool' => 'teacher_list_groups', 'arguments' => []]]);
        }

        if ($this->hasAny($norm, ['احصائيات', 'ملخص', 'عندي كام طالب', 'عدد الطلاب', 'dashboard summary', 'my stats'])) {
            return $this->plan($isAr ? 'جاري جلب ملخص إحصائياتك.' : 'Fetching your dashboard summary.', [['tool' => 'teacher_get_dashboard_summary', 'arguments' => []]]);
        }

        return null;
    }

    /* ----------------------------------------------------------------- */
    /* Student Zero-Token Parser */
    /* ----------------------------------------------------------------- */

    protected function matchStudent(string $original, string $norm, bool $isAr, array $snapshot): ?array
    {
        $isCreate = $this->hasAny($norm, ['انشئ', 'انشا', 'انشاء', 'اعمل', 'ضيف', 'اضف', 'سجل', 'جدول', 'حط', 'عايز اعمل', 'عاوز اعمل', 'create', 'add', 'new', 'schedule', 'make']);
        $isList = $this->hasAny($norm, ['اعرض', 'وريني', 'قولي', 'عندي كام', 'ايه', 'ملخص', 'تقدمي', 'مستواي', 'list', 'show', 'summary']);

        // 0. Create Personal Study Course ("أنشئ لي مقرر فيزياء" / "اعملي كورس أحياء")
        if ($isCreate && $this->hasAny($norm, ['مقرر', 'كورس', 'ماده', 'منهج', 'course'])) {
            $subject = $this->extractSubject($norm);
            $customTitle = $this->extractNamedValue($original, ['اسمه', 'باسم', 'بعنوان', 'عنوانه', 'named', 'called']);
            if ($customTitle === '' && $subject === null) {
                $after = $this->extractTargetAfterKeyword($original, ['مقرر جديد', 'مقرر', 'كورس جديد', 'كورس', 'مادة', 'ماده', 'course']);
                $after = preg_replace('/^(?:لي|لى|لنا|جديد|جديده|جديدة)\s+/iu', '', $after) ?? $after;
                $customTitle = trim($after);
            }
            $titleAr = $customTitle !== '' ? $customTitle : ($subject ? "مقرر {$subject}" : '');
            if ($titleAr !== '') {
                return $this->plan(
                    $isAr ? "تم إنشاء {$titleAr}." : "Creating {$titleAr}.",
                    [[
                        'tool' => 'student_create_ai_course',
                        'arguments' => [
                            'title_ar' => $titleAr,
                            'subject_ar' => $subject ?? $titleAr,
                        ],
                    ]]
                );
            }

            return $this->plan(
                $isAr ? 'قولي اسم المادة أو المقرر عشان أنشئهولك فوراً (مثلاً: أنشئ مقرر فيزياء).' : 'Tell me the subject or course name (e.g. Create Physics course).',
                [],
                'none',
                $isAr ? ['أنشئ مقرر فيزياء', 'أنشئ مقرر أحياء'] : ['Create Physics course']
            );
        }

        // 0B. Update Student Profile ("غير اسمي لأحمد", "خلي الصف الثاني الثانوي", "غير هدفي ل 3 ساعات")
        if ($this->hasAny($norm, ['غير اسمي', 'عدل اسمي', 'خلي اسمي', 'غير الصف', 'عدل الصف', 'خلي الصف', 'غير هدفي', 'عدل هدفي', 'هدف المذاكره', 'غير تليفوني', 'غير رقمي', 'change my name', 'update my name'])) {
            $args = [];
            if ($this->hasAny($norm, ['اسمي', 'name'])) {
                $newName = $this->extractTargetAfterKeyword($original, ['اسمي إلى', 'اسمي الى', 'اسمي لـ', 'اسمي ل', 'اسمي', 'my name to']);
                $newName = preg_replace('/^ل(?=[\x{0621}-\x{064A}])/u', '', $newName) ?? $newName;
                if ($newName !== '') {
                    $args['name'] = trim($newName);
                }
            }
            if ($this->hasAny($norm, ['الصف', 'ثانوي', 'اعدادي', 'ابتدائي'])) {
                [$gradeAr] = $this->extractGradeAndStage($norm);
                $args['grade_ar'] = $gradeAr;
            }
            if ($this->hasAny($norm, ['هدفي', 'هدف', 'ساعات', 'دقيقه', 'دقائق'])) {
                if (preg_match('/(\d{1,3})\s*(?:ساعه|ساعات|hour)/u', $norm, $m)) {
                    $args['daily_study_goal_minutes'] = ((int) $m[1]) * 60;
                } elseif (preg_match('/(\d{2,3})\s*(?:دقيقه|دقائق|min)/u', $norm, $m)) {
                    $args['daily_study_goal_minutes'] = (int) $m[1];
                }
            }
            if ($this->hasAny($norm, ['تليفون', 'رقم', 'موبايل', 'هاتف', 'phone'])) {
                if (preg_match('/(01\d{9}|\+?\d{10,14})/', $norm, $m)) {
                    $args['phone'] = $m[1];
                }
            }
            if (! empty($args)) {
                return $this->plan(
                    $isAr ? 'جاري تحديث بياناتك.' : 'Updating your profile.',
                    [['tool' => 'student_update_profile', 'arguments' => $args]]
                );
            }
        }

        // 1. Create Study Session ("ضيفلي جلسة مذاكرة فيزياء يوم السبت من 6 ل 8")
        if ($isCreate && $this->hasAny($norm, ['جلسه', 'مذاكره', 'study session'])) {
            $subject = $this->extractSubject($norm) ?? 'مذاكرة عامة';
            $day = $this->extractDayOfWeek($norm);
            [$startTime, $endTime] = $this->extractTimeRange($norm);
            $title = "مذاكرة {$subject}";

            return $this->plan(
                $isAr ? "جاري إضافة جلسة {$title}." : "Scheduling {$title}.",
                [[
                    'tool' => 'student_create_study_session',
                    'arguments' => [
                        'day_of_week' => $day,
                        'subject_ar' => $subject,
                        'title_ar' => $title,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                    ],
                ]]
            );
        }

        // 2. Create Schedule Note
        if ($isCreate && $this->hasAny($norm, ['ملاحظه', 'ملحوظه', 'تذكير', 'نوت', 'note', 'reminder'])) {
            $day = $this->extractDayOfWeek($norm);
            $text = $this->extractTargetAfterKeyword($original, ['ملحوظة', 'ملحوظه', 'ملاحظة', 'ملاحظه', 'تذكير', 'note', 'reminder']);
            if ($text !== '') {
                return $this->plan(
                    $isAr ? 'جاري إضافة الملحوظة للجدول.' : 'Adding schedule note.',
                    [['tool' => 'student_create_schedule_note', 'arguments' => ['day_of_week' => $day, 'text' => $text]]]
                );
            }
        }

        // 3. Join Group by Code
        if ($this->hasAny($norm, ['انضم', 'ادخل', 'join']) && $this->hasAny($norm, ['كود', 'مجموعه', 'code', 'group'])) {
            if (preg_match('/\b([A-Za-z0-9]{3,12}(?:-[A-Za-z0-9]{2,8})?)\b/', $original, $m)) {
                $code = strtoupper($m[1]);
                if (! in_array($code, ['JOIN', 'CODE', 'GROUP'], true)) {
                    return $this->plan(
                        $isAr ? "جاري إرسال طلب الانضمام بالكود {$code}." : "Joining group {$code}.",
                        [['tool' => 'student_join_group_by_code', 'arguments' => ['join_code' => $code]]]
                    );
                }
            }
        }

        // 4. Instant Reads (0 tokens!)
        if ($isList && $this->hasAny($norm, ['جدول', 'مواعيد', 'schedule'])) {
            return $this->plan($isAr ? 'جاري جلب جدولك الأسبوعي.' : 'Fetching your weekly schedule.', [['tool' => 'student_get_schedule', 'arguments' => []]]);
        }

        if ($isList && $this->hasAny($norm, ['مقررات', 'كورسات', 'مواد', 'courses'])) {
            return $this->plan($isAr ? 'جاري عرض مقرراتك.' : 'Listing your courses.', [['tool' => 'student_list_courses', 'arguments' => []]]);
        }

        if ($isList && $this->hasAny($norm, ['مجموعات', 'جروبات', 'groups'])) {
            return $this->plan($isAr ? 'جاري عرض مجموعاتك.' : 'Listing your study groups.', [['tool' => 'student_list_groups', 'arguments' => []]]);
        }

        if ($this->hasAny($norm, ['ملخص', 'تقدمي', 'مستواي', 'نقاطي', 'احصائيات', 'progress', 'summary', 'how am i doing'])) {
            return $this->plan($isAr ? 'جاري جلب ملخص مستواك.' : 'Fetching your study summary.', [['tool' => 'student_get_dashboard_summary', 'arguments' => []]]);
        }

        return null;
    }

    /* ----------------------------------------------------------------- */
    /* Center / Parent / Admin Zero-Token Parsers */
    /* ----------------------------------------------------------------- */

    protected function matchCenter(string $original, string $norm, bool $isAr, array $snapshot): ?array
    {
        $isCreate = $this->hasAny($norm, ['انشئ', 'انشا', 'اعمل', 'ضيف', 'اضف', 'create', 'add', 'new']);
        $isDelete = $this->hasAny($norm, ['امسح', 'احذف', 'حذف', 'delete', 'remove']);
        $isList = $this->hasAny($norm, ['اعرض', 'قولي', 'عندي كام', 'ملخص', 'احصائيات', 'list', 'show', 'summary']);

        if ($isCreate && $this->hasAny($norm, ['قاعه', 'فصل', 'room', 'hall'])) {
            $name = $this->extractNamedValue($original, ['اسمها', 'باسم', 'اسمه', 'named', 'called'])
                ?: $this->extractTargetAfterKeyword($original, ['قاعة جديدة', 'قاعه جديده', 'قاعة', 'قاعه', 'hall', 'room']);
            $name = preg_replace('/\s*(?:بسعه|بسعة|سعه|سعة|طالب|مقعد|seats?|capacity).*$/iu', '', $name) ?: 'قاعة جديدة';
            $capacity = 40;
            if (preg_match('/(\d{1,4})\s*(?:طالب|مقعد|كرسي|seats?|students?)?/u', $norm, $m)) {
                $val = (int) $m[1];
                if ($val >= 5 && $val <= 1000) {
                    $capacity = $val;
                }
            }

            return $this->plan(
                $isAr ? "جاري إنشاء {$name}." : "Creating {$name}.",
                [['tool' => 'center_create_room', 'arguments' => ['name_ar' => trim($name), 'capacity' => $capacity]]]
            );
        }

        if ($isCreate && $this->hasAny($norm, ['فرع', 'branch'])) {
            $name = $this->extractNamedValue($original, ['اسمه', 'باسم', 'named', 'called'])
                ?: $this->extractTargetAfterKeyword($original, ['فرع جديد', 'فرع', 'branch']);

            return $this->plan(
                $isAr ? 'جاري إنشاء الفرع.' : 'Creating branch.',
                [['tool' => 'center_create_branch', 'arguments' => ['name_ar' => trim($name) ?: 'فرع جديد']]]
            );
        }

        if ($isDelete && $this->hasAny($norm, ['فرع', 'branch'])) {
            $target = $this->extractTargetAfterKeyword($original, ['فرع', 'الفرع', 'branch']);
            $uuid = $this->matchItemUuid($snapshot['branches'] ?? [], 'name_ar', $target) ?: $target;
            if ($uuid !== '') {
                return $this->plan(
                    $isAr ? 'جاري تجهيز تأكيد حذف الفرع.' : 'Preparing branch deletion confirmation.',
                    [['tool' => 'center_delete_branch', 'arguments' => ['branch_uuid' => $uuid]]]
                );
            }
        }

        if ($isCreate && $this->hasAny($norm, ['مهمه', 'تاسك', 'task'])) {
            $title = $this->extractTargetAfterKeyword($original, ['مهمة إدارية', 'مهمه اداريه', 'مهمة جديدة', 'مهمه جديده', 'مهمة', 'مهمه', 'task']);
            if ($title !== '') {
                return $this->plan(
                    $isAr ? 'جاري إضافة المهمة.' : 'Adding task.',
                    [['tool' => 'center_create_task', 'arguments' => ['title_ar' => $title]]]
                );
            }
        }

        if ($isList && $this->hasAny($norm, ['فروع', 'branches'])) {
            return $this->plan($isAr ? 'جاري عرض فروع السنتر.' : 'Listing branches.', [['tool' => 'center_list_branches', 'arguments' => []]]);
        }

        if ($isList && $this->hasAny($norm, ['قاعات', 'rooms', 'halls'])) {
            return $this->plan($isAr ? 'جاري عرض قاعات السنتر.' : 'Listing halls.', [['tool' => 'center_list_rooms', 'arguments' => []]]);
        }

        if ($this->hasAny($norm, ['ملخص', 'احصائيات', 'summary', 'dashboard'])) {
            return $this->plan($isAr ? 'جاري جلب ملخص السنتر.' : 'Fetching center summary.', [['tool' => 'center_get_dashboard_summary', 'arguments' => []]]);
        }

        return null;
    }

    protected function matchParent(string $original, string $norm, bool $isAr, array $snapshot): ?array
    {
        if ($this->hasAny($norm, ['تقرير', 'حضور', 'امتحانات', 'درجات', 'مستوى', 'report', 'attendance', 'grades'])) {
            $childId = null;
            foreach ($snapshot['children'] ?? [] as $c) {
                $cname = $this->normalize((string) ($c['name'] ?? ''));
                $first = explode(' ', $cname)[0] ?? '';
                if ($first !== '' && str_contains($norm, $first)) {
                    $childId = $c['id'];
                    break;
                }
            }

            return $this->plan(
                $isAr ? 'جاري جلب تقرير ابنك.' : 'Fetching child report.',
                [['tool' => 'parent_get_child_report', 'arguments' => $childId ? ['student_id' => $childId] : []]]
            );
        }

        if ($this->hasAny($norm, ['ابنائي', 'اولادي', 'ملخص', 'children', 'overview'])) {
            return $this->plan($isAr ? 'جاري جلب ملخص الأبناء.' : 'Fetching children overview.', [['tool' => 'parent_get_overview', 'arguments' => []]]);
        }

        return null;
    }

    protected function matchAdmin(string $original, string $norm, bool $isAr, array $snapshot): ?array
    {
        if ($this->hasAny($norm, ['انشر اعلان', 'اعمل اعلان', 'ضيف اعلان', 'publish announcement', 'create announcement'])) {
            $content = $this->extractTargetAfterKeyword($original, ['إعلان عام', 'اعلان عام', 'إعلان', 'اعلان', 'announcement']);
            if ($content !== '') {
                return $this->plan(
                    $isAr ? 'جاري نشر الإعلان العام.' : 'Publishing platform announcement.',
                    [['tool' => 'admin_create_announcement', 'arguments' => ['title_ar' => mb_substr($content, 0, 70), 'content_ar' => $content]]]
                );
            }
        }

        if ($this->hasAny($norm, ['ملخص', 'احصائيات', 'عدد المستخدمين', 'summary', 'kpis'])) {
            return $this->plan($isAr ? 'جاري جلب ملخص المنصة.' : 'Fetching platform summary.', [['tool' => 'admin_get_dashboard_summary', 'arguments' => []]]);
        }

        return null;
    }

    /* ----------------------------------------------------------------- */
    /* Arabic / Egyptian NLP Extraction Helpers */
    /* ----------------------------------------------------------------- */

    protected function normalize(string $text): string
    {
        // Strip Arabic diacritics & tatweel
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text) ?? $text;
        // Convert Arabic-Indic digits to ASCII
        $s = strtr($s, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        // Normalize Alef, Teh Marbuta, Alef Maksura
        $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', '؟' => ' ', '?' => ' ', '!' => ' ', '،' => ' ', ',' => ' ', '.' => ' ']);
        $s = mb_strtolower($s);

        return trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
    }

    /**
     * @param  list<string>  $needles
     */
    protected function hasAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $n) {
            if ($n !== '' && str_contains($haystack, $n)) {
                return true;
            }
        }

        return false;
    }

    protected function extractSubject(string $norm): ?string
    {
        foreach (self::SUBJECT_MAP as $needle => $canonical) {
            if (str_contains($norm, $needle)) {
                return $canonical;
            }
        }

        return null;
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function extractGradeAndStage(string $norm): array
    {
        $patterns = [
            [['ثالث ثانوي', 'تالته ثانوي', 'تالت ثانوي', 'ثانويه عامه', '3 ثانوي', '3rd secondary'], ['الصف الثالث الثانوي', 'sec']],
            [['ثاني ثانوي', 'تانيه ثانوي', 'تاني ثانوي', '2 ثانوي', '2nd secondary'], ['الصف الثاني الثانوي', 'sec']],
            [['اول ثانوي', 'اولي ثانوي', '1 ثانوي', '1st secondary'], ['الصف الأول الثانوي', 'sec']],
            [['ثالث اعدادي', 'تالته اعدادي', 'شهاده اعداديه', '3 اعدادي', '3rd prep'], ['الصف الثالث الإعدادي', 'prep']],
            [['ثاني اعدادي', 'تانيه اعدادي', '2 اعدادي'], ['الصف الثاني الإعدادي', 'prep']],
            [['اول اعدادي', 'اولي اعدادي', '1 اعدادي'], ['الصف الأول الإعدادي', 'prep']],
            [['سادس ابتدائي', 'ساته ابتدائي', '6 ابتدائي'], ['الصف السادس الابتدائي', 'prim']],
            [['خامس ابتدائي', 'خامسه ابتدائي', '5 ابتدائي'], ['الصف الخامس الابتدائي', 'prim']],
            [['رابع ابتدائي', 'رابعه ابتدائي', '4 ابتدائي'], ['الصف الرابع الابتدائي', 'prim']],
            [['اعدادي', 'prep'], ['الصف الثالث الإعدادي', 'prep']],
            [['ابتدائي', 'primary'], ['الصف السادس الابتدائي', 'prim']],
            [['جامع', 'كليه', 'university'], ['المرحلة الجامعية', 'uni']],
        ];

        foreach ($patterns as [$keys, $result]) {
            if ($this->hasAny($norm, $keys)) {
                return $result;
            }
        }

        return ['الصف الثالث الثانوي', 'sec'];
    }

    protected function extractPrice(string $norm): float
    {
        if ($this->hasAny($norm, ['مجاني', 'ببلاش', 'مجانا', 'free'])) {
            return 0.0;
        }
        if (preg_match('/(?:ب|بسعر|سعره|سعر|بمبلغ|for|price)?\s*(\d+(?:\.\d+)?)\s*(?:جنيه|ج|egp|le)\b/u', $norm, $m)) {
            return (float) $m[1];
        }
        if (preg_match('/(?:بسعر|سعره|سعر|بـ|ب)\s*(\d+(?:\.\d+)?)\b/u', $norm, $m)) {
            return (float) $m[1];
        }

        $spoken = [
            'ميتين وخمسين' => 250, 'ميتين' => 200, 'ميه وخمسين' => 150, 'مائه وخمسين' => 150,
            'تلتميه' => 300, 'ثلاثمائه' => 300, 'ربعميه' => 400, 'خمسميه' => 500,
            'ستميه' => 600, 'سبعميه' => 700, 'تمنميه' => 800, 'تسعميه' => 900,
            'الف' => 1000, 'ميه' => 100, 'مائه' => 100, 'خمسين' => 50,
        ];
        foreach ($spoken as $word => $val) {
            if (str_contains($norm, $word)) {
                return (float) $val;
            }
        }

        return 0.0;
    }

    /**
     * @param  list<string>  $markers
     */
    protected function extractNamedValue(string $original, array $markers): string
    {
        foreach ($markers as $m) {
            if (preg_match('/'.preg_quote($m, '/').'\s+(.+)$/iu', $original, $match)) {
                $val = trim($match[1]);
                // Trim trailing price/grade clauses if present
                $val = preg_replace('/\s+(?:بسعر|سعره|بـ|ب\s+\d+|للصف|تالتة|ثانية|أولى|مجاني|ببلاش).*$/iu', '', $val) ?? $val;

                return trim($val, " \"'«»");
            }
        }

        return '';
    }

    /**
     * @param  list<string>  $keywords
     */
    protected function extractTargetAfterKeyword(string $original, array $keywords): string
    {
        foreach ($keywords as $kw) {
            if (preg_match('/'.preg_quote($kw, '/').'\s+(.+)$/iu', $original, $m)) {
                $clean = trim($m[1]);
                $clean = preg_replace('/^(?:جديد|جديدة|اسمه|اسمها|بعنوان|في|عن|يوم\s+\S+)\s+/iu', '', $clean) ?? $clean;

                return trim($clean, " \"'«»");
            }
        }

        return '';
    }

    protected function extractDayOfWeek(string $norm): string
    {
        if ($this->hasAny($norm, ['بكره', 'غدا', 'tomorrow'])) {
            return strtolower(now()->addDay()->format('l'));
        }
        if ($this->hasAny($norm, ['النهارده', 'اليوم', 'today'])) {
            return strtolower(now()->format('l'));
        }

        $days = [
            'سبت' => 'saturday', 'saturday' => 'saturday',
            'احد' => 'sunday', 'sunday' => 'sunday',
            'اثنين' => 'monday', 'اتنين' => 'monday', 'monday' => 'monday',
            'ثلاثاء' => 'tuesday', 'تلات' => 'tuesday', 'tuesday' => 'tuesday',
            'اربعاء' => 'wednesday', 'اربع' => 'wednesday', 'wednesday' => 'wednesday',
            'خميس' => 'thursday', 'thursday' => 'thursday',
            'جمعه' => 'friday', 'friday' => 'friday',
        ];
        foreach ($days as $key => $day) {
            if (str_contains($norm, $key)) {
                return $day;
            }
        }

        return strtolower(now()->format('l'));
    }

    protected function extractArabicDayLabel(string $norm): ?string
    {
        $map = [
            'سبت' => 'السبت', 'احد' => 'الأحد', 'اثنين' => 'الاثنين', 'اتنين' => 'الاثنين',
            'ثلاثاء' => 'الثلاثاء', 'تلات' => 'الثلاثاء', 'اربعاء' => 'الأربعاء', 'اربع' => 'الأربعاء',
            'خميس' => 'الخميس', 'جمعه' => 'الجمعة',
        ];
        foreach ($map as $k => $v) {
            if (str_contains($norm, $k)) {
                return $v;
            }
        }

        return null;
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function extractTimeRange(string $norm): array
    {
        if (preg_match('/(?:من|الساعه)?\s*(\d{1,2})(?::(\d{2}))?\s*(?:الي|ل|حتي|-|to)\s*(\d{1,2})(?::(\d{2}))?/u', $norm, $m)) {
            $sh = (int) $m[1];
            $sm = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
            $eh = (int) $m[3];
            $em = isset($m[4]) && $m[4] !== '' ? (int) $m[4] : 0;
            if ($sh >= 1 && $sh <= 11 && ! str_contains($norm, 'صباح')) {
                $sh += 12;
            }
            if ($eh >= 1 && $eh <= 11 && ! str_contains($norm, 'صباح')) {
                $eh += 12;
            }
            if ($eh <= $sh) {
                $eh = min(23, $sh + 1);
            }

            return [sprintf('%02d:%02d', $sh, $sm), sprintf('%02d:%02d', $eh, $em)];
        }

        if (preg_match('/(?:الساعه|ساعه|at)\s*(\d{1,2})(?::(\d{2}))?/u', $norm, $m)) {
            $sh = (int) $m[1];
            $sm = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
            if ($sh >= 1 && $sh <= 11 && ! str_contains($norm, 'صباح')) {
                $sh += 12;
            }
            $eh = min(23, $sh + 1);

            return [sprintf('%02d:%02d', $sh, $sm), sprintf('%02d:%02d', $eh, $sm)];
        }

        return ['18:00', '19:30'];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    protected function matchItemUuid(array $items, string $field, string $query): ?string
    {
        $qNorm = $this->normalize($query);
        if ($qNorm === '') {
            return null;
        }
        foreach ($items as $item) {
            $val = $this->normalize((string) ($item[$field] ?? ''));
            if ($val !== '' && (str_contains($val, $qNorm) || str_contains($qNorm, $val))) {
                return (string) ($item['uuid'] ?? '');
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $courses
     */
    protected function matchCourseMention(array $courses, string $norm): ?string
    {
        foreach ($courses as $c) {
            $title = $this->normalize((string) ($c['title_ar'] ?? ''));
            $subj = $this->normalize((string) ($c['subject_ar'] ?? ''));
            if (($title !== '' && str_contains($norm, $title)) || ($subj !== '' && str_contains($norm, $subj))) {
                return (string) ($c['uuid'] ?? '');
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $actions
     * @param  list<string>  $suggestions
     * @return array<string, mixed>
     */
    protected function plan(
        string $reply,
        array $actions = [],
        string $confirmationDecision = 'none',
        array $suggestions = []
    ): array {
        return [
            'reply' => $reply,
            'spoken_reply' => $reply,
            'actions' => $actions,
            'confirmation_decision' => $confirmationDecision,
            'suggestions' => $suggestions,
            'model' => 'instant-local-engine',
            'provider' => 'zero-token',
        ];
    }
}
