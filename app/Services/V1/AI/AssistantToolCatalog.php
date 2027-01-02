<?php

namespace App\Services\V1\AI;

use App\Enums\DirectPaymentStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\CenterBranch;
use App\Models\CenterRoom;
use App\Models\Course;
use App\Models\GroupEnrollment;
use App\Models\Lesson;
use App\Models\PlatformAnnouncement;
use App\Models\StudentAiCourse;
use App\Models\StudentDirectPayment;
use App\Models\StudentScheduleNote;
use App\Models\StudentStudySession;
use App\Models\StudentXpLedger;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\V1\Center\CenterBillingService;
use App\Services\V1\Student\StudentAccessService;
use App\Services\V1\Student\StudentBillingService;
use App\Services\V1\Teacher\TeacherBillingService;
use Illuminate\Support\Facades\DB;

/**
 * Role-based Tool Catalog, Authorized Routes, Starter Suggestions & Live Context Snapshots
 * for the Motafawweq Voice & Action AI Assistant.
 */
class AssistantToolCatalog
{
    public function __construct(
        protected TeacherBillingService $teacherBillingService,
        protected CenterBillingService $centerBillingService
    ) {}

    public function resolveRole(User $user): string
    {
        return $user->role instanceof UserRole ? $user->role->value : strtolower((string) $user->role);
    }

    /**
     * Public & auth routes accessible to guests (unauthenticated visitors).
     *
     * @return list<array{path: string, label_ar: string, label_en: string}>
     */
    public function publicRoutes(): array
    {
        return [
            ['path' => '/', 'label_ar' => 'الصفحة الرئيسية', 'label_en' => 'Home'],
            ['path' => '/features', 'label_ar' => 'مميزات المنصة', 'label_en' => 'Features'],
            ['path' => '/pricing', 'label_ar' => 'الباقات والأسعار', 'label_en' => 'Pricing'],
            ['path' => '/marketplace', 'label_ar' => 'سوق المعلمين والمقررات', 'label_en' => 'Marketplace'],
            ['path' => '/register', 'label_ar' => 'إنشاء حساب جديد', 'label_en' => 'Register'],
            ['path' => '/login', 'label_ar' => 'تسجيل الدخول', 'label_en' => 'Login'],
            ['path' => '/verify', 'label_ar' => 'التحقق من الشهادات', 'label_en' => 'Verify Certificate'],
        ];
    }

    /**
     * Authorized navigation routes for each role.
     *
     * @return list<array{path: string, label_ar: string, label_en: string}>
     */
    public function routesForRole(string $role): array
    {
        return match ($role) {
            'teacher' => [
                ['path' => '/teacher/dashboard', 'label_ar' => 'لوحة المعلم الرئيسية', 'label_en' => 'Teacher Dashboard'],
                ['path' => '/teacher/courses', 'label_ar' => 'المقررات والمناهج', 'label_en' => 'Courses'],
                ['path' => '/teacher/studio', 'label_ar' => 'استوديو التسجيل والحصص', 'label_en' => 'Recording Studio'],
                ['path' => '/teacher/workspace', 'label_ar' => 'مساحة عمل الحصة', 'label_en' => 'Lesson Workspace'],
                ['path' => '/teacher/classes', 'label_ar' => 'المجموعات والقاعات', 'label_en' => 'Study Groups'],
                ['path' => '/teacher/schedule', 'label_ar' => 'جدول المواعيد الأسبوعي', 'label_en' => 'Weekly Schedule'],
                ['path' => '/teacher/students', 'label_ar' => 'سجل الطلاب', 'label_en' => 'Student Roster'],
                ['path' => '/teacher/exams', 'label_ar' => 'الامتحانات وبنك الأسئلة', 'label_en' => 'Exams'],
                ['path' => '/teacher/homework', 'label_ar' => 'الواجبات والتصحيح', 'label_en' => 'Homework'],
                ['path' => '/teacher/league', 'label_ar' => 'دوري المتفوقين', 'label_en' => 'Course League'],
                ['path' => '/teacher/certificates', 'label_ar' => 'الشهادات المعتمدة', 'label_en' => 'Certificates'],
                ['path' => '/teacher/financials', 'label_ar' => 'الأرباح والمحفظة', 'label_en' => 'Financials'],
                ['path' => '/teacher/billing', 'label_ar' => 'الاشتراك والباقات', 'label_en' => 'Billing & Plans'],
                ['path' => '/teacher/notifications', 'label_ar' => 'الإشعارات', 'label_en' => 'Notifications'],
                ['path' => '/teacher/settings', 'label_ar' => 'إعدادات الحساب', 'label_en' => 'Settings'],
                ['path' => '/marketplace', 'label_ar' => 'سوق المعلمين والمقررات', 'label_en' => 'Marketplace'],
            ],
            'student' => [
                ['path' => '/student/dashboard', 'label_ar' => 'الرئيسية', 'label_en' => 'Dashboard'],
                ['path' => '/student/courses', 'label_ar' => 'مقرراتي الدراسية ومناهج الوزارة', 'label_en' => 'My Courses & Ministry Curricula'],
                ['path' => '/student/groups', 'label_ar' => 'مجموعاتي الدراسية وكود الحضور', 'label_en' => 'My Groups & Attendance Pass'],
                ['path' => '/student/schedule', 'label_ar' => 'جدول المواعيد وجلسات المذاكرة', 'label_en' => 'Weekly Schedule & Study Sessions'],
                ['path' => '/student/homework', 'label_ar' => 'الواجبات المنزلية', 'label_en' => 'Homework'],
                ['path' => '/student/exam', 'label_ar' => 'الامتحانات وبنك الأخطاء', 'label_en' => 'Exams & Mistake Bank'],
                ['path' => '/student/quiz', 'label_ar' => 'الكويزات والتدريبات الذكية', 'label_en' => 'Quizzes'],
                ['path' => '/student/smart-lecture', 'label_ar' => 'تحويل المحاضرة الذكية بالذكاء الاصطناعي', 'label_en' => 'Smart Lecture AI Converter'],
                ['path' => '/student/converted-lectures', 'label_ar' => 'أرشيف المحاضرات المحولة والمقررات الشخصية', 'label_en' => 'Converted Lectures & Personal Courses'],
                ['path' => '/student/revision', 'label_ar' => 'مركز المراجعة الذكية', 'label_en' => 'Smart Revision Hub'],
                ['path' => '/student/weak-areas', 'label_ar' => 'تشخيص نقاط الضعف وبنك الأخطاء', 'label_en' => 'Weak Areas Hub'],
                ['path' => '/student/league', 'label_ar' => 'دوري المتفوقين ودوري الجمهورية', 'label_en' => 'Honors League'],
                ['path' => '/student/gamification', 'label_ar' => 'الإنجازات والأوسمة والتحديات ونقاط XP', 'label_en' => 'Achievements & XP'],
                ['path' => '/student/certificates', 'label_ar' => 'الشهادات المعتمدة بكود QR', 'label_en' => 'Certificates'],
                ['path' => '/student/billing', 'label_ar' => 'الاشتراك والباقات ورصيد AI', 'label_en' => 'Subscription & AI Credits'],
                ['path' => '/student/notifications', 'label_ar' => 'الإشعارات', 'label_en' => 'Notifications'],
                ['path' => '/student/settings', 'label_ar' => 'إعدادات الحساب والملف الشخصي', 'label_en' => 'Account Settings'],
                ['path' => '/marketplace', 'label_ar' => 'سوق المعلمين والمقررات', 'label_en' => 'Marketplace'],
            ],
            'center' => [
                ['path' => '/center/dashboard', 'label_ar' => 'لوحة السنتر الرئيسية', 'label_en' => 'Center Dashboard'],
                ['path' => '/center/groups', 'label_ar' => 'المجموعات والطلاب والحضور', 'label_en' => 'Groups & Attendance'],
                ['path' => '/center/halls', 'label_ar' => 'الفروع والقاعات والجدول', 'label_en' => 'Branches & Halls'],
                ['path' => '/center/exams', 'label_ar' => 'امتحانات السنتر', 'label_en' => 'Center Exams'],
                ['path' => '/center/homework', 'label_ar' => 'واجبات السنتر', 'label_en' => 'Center Homework'],
                ['path' => '/center/operations', 'label_ar' => 'المالية والتسويات والموظفين', 'label_en' => 'Operations & Finance'],
                ['path' => '/center/billing', 'label_ar' => 'الاشتراك والباقات', 'label_en' => 'Billing & Plans'],
                ['path' => '/center/notifications', 'label_ar' => 'الإشعارات', 'label_en' => 'Notifications'],
                ['path' => '/center/settings', 'label_ar' => 'إعدادات السنتر', 'label_en' => 'Center Settings'],
            ],
            'parent' => [
                ['path' => '/parent/dashboard', 'label_ar' => 'بوابة ولي الأمر', 'label_en' => 'Parent Portal'],
                ['path' => '/parent/notifications', 'label_ar' => 'إشعارات ولي الأمر', 'label_en' => 'Notifications'],
            ],
            'admin' => [
                ['path' => '/admin/dashboard', 'label_ar' => 'لوحة إدارة المنصة', 'label_en' => 'Admin Dashboard'],
                ['path' => '/admin/notifications', 'label_ar' => 'إشعارات الأدمن', 'label_en' => 'Admin Notifications'],
            ],
            default => [],
        };
    }

    /**
     * Exact tool definitions exposed to the AI planner for this user's role.
     *
     * @return list<array<string, mixed>>
     */
    public function toolsForUser(User $user): array
    {
        $role = $this->resolveRole($user);
        $routesList = implode(', ', array_column($this->routesForRole($role), 'path'));

        $shared = [
            [
                'name' => 'navigate_to',
                'description' => "Open a platform page for the user. Allowed paths for this user: {$routesList}",
                'parameters' => [
                    'path' => 'string (must be one of the allowed paths)',
                ],
                'requires_confirmation' => false,
            ],
            [
                'name' => 'toggle_theme',
                'description' => 'Switch platform visual theme between dark mode and light mode.',
                'parameters' => [
                    'mode' => "'dark' | 'light' | 'toggle'",
                ],
                'requires_confirmation' => false,
            ],
            [
                'name' => 'switch_language',
                'description' => 'Switch platform interface language between Arabic (ar) and English (en).',
                'parameters' => [
                    'lang' => "'ar' | 'en'",
                ],
                'requires_confirmation' => false,
            ],
            [
                'name' => 'open_search',
                'description' => 'Open the platform global quick search modal (البحث السريع في المنصة).',
                'parameters' => [],
                'requires_confirmation' => false,
            ],
            [
                'name' => 'list_notifications',
                'description' => 'Fetch the user latest notifications and unread count (الإشعارات والتنبيهات الأخيرة).',
                'parameters' => [
                    'unread_only' => 'optional boolean (true to show only unread)',
                ],
                'requires_confirmation' => false,
            ],
            [
                'name' => 'mark_all_notifications_read',
                'description' => 'Mark all unread notifications as read for the authenticated user.',
                'parameters' => [],
                'requires_confirmation' => false,
            ],
            [
                'name' => 'browse_marketplace',
                'description' => 'Search public Motafawweq teachers and courses in the marketplace by subject, grade, or teacher name (سوق المعلمين والمقررات).',
                'parameters' => [
                    'search' => 'optional string (teacher name or course keyword)',
                    'subject' => 'optional string (e.g. الفيزياء، الأحياء، الكيمياء، الرياضيات)',
                    'grade' => 'optional string (e.g. الصف الثالث الثانوي)',
                ],
                'requires_confirmation' => false,
            ],
            [
                'name' => 'get_platform_info',
                'description' => 'Look up detailed Motafawweq platform facts locally (0ms) when explaining features, roles, plans, pricing, payments, Smart Lecture, QR certificates, or registration.',
                'parameters' => [
                    'topic' => "'overview' | 'student' | 'teacher' | 'parent' | 'center' | 'pricing' | 'payments' | 'registration' | 'smart_lecture' | 'certificates' | 'marketplace' | 'devices' | 'contact' | 'student_code'",
                ],
                'requires_confirmation' => false,
            ],
        ];

        $roleTools = match ($role) {
            'teacher' => [
                [
                    'name' => 'teacher_get_dashboard_summary',
                    'description' => 'Fetch fresh live teacher dashboard stats (courses, students, groups, lessons, pending requests, plan tier).',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_list_courses',
                    'description' => 'List all courses created by this teacher with titles, grades, prices, and student counts.',
                    'parameters' => ['search' => 'optional string'],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_create_course',
                    'description' => 'Create a new course (مقرر / كورس) for this teacher immediately. Infer clean Arabic title, subject, grade, stage_id (prim/prep/sec/uni), and price_egp (default 0).',
                    'parameters' => [
                        'title_ar' => 'string (required, Arabic course title)',
                        'title_en' => 'optional string',
                        'subject_ar' => 'string (e.g. الأحياء، الفيزياء، الكيمياء، الرياضيات)',
                        'grade_ar' => 'string (e.g. الصف الثالث الثانوي)',
                        'stage_id' => "'prim' | 'prep' | 'sec' | 'uni' (default 'sec')",
                        'price_egp' => 'number >= 0 (default 0)',
                        'description_ar' => 'optional string',
                        'status' => "'published' | 'draft' (default 'published')",
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_create_course_with_lessons',
                    'description' => 'Create a complete course AND automatically create its planned lessons (حصص المقرر) in one step when the teacher asks for a full course plan with lessons.',
                    'parameters' => [
                        'title_ar' => 'string (required)',
                        'subject_ar' => 'string',
                        'grade_ar' => 'string',
                        'stage_id' => "'prim' | 'prep' | 'sec' | 'uni'",
                        'price_egp' => 'number >= 0',
                        'description_ar' => 'optional string',
                        'lessons' => 'array of {title_ar, description_ar} objects (up to 12 lessons)',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_create_full_exam',
                    'description' => 'Create a complete exam with AI-generated Arabic MCQ questions (امتحان كامل بأسئلة اختيار من متعدد وإجاباتها الصحيحة) directly in the teacher exams section.',
                    'parameters' => [
                        'title_ar' => 'string (required, exam title)',
                        'course_uuid' => 'optional string UUID',
                        'grade_ar' => 'optional string',
                        'duration_minutes' => 'optional integer (default 30)',
                        'questions' => 'array of {question_ar, options_ar (4 strings), correct_index (0-3), points (integer), explanation_ar}',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_update_course',
                    'description' => 'Update an existing teacher course (title, price, grade, description, or status).',
                    'parameters' => [
                        'course_uuid' => 'string UUID (or course title to match)',
                        'title_ar' => 'optional string',
                        'price_egp' => 'optional number',
                        'grade_ar' => 'optional string',
                        'description_ar' => 'optional string',
                        'status' => "optional 'published' | 'draft'",
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_delete_course',
                    'description' => 'Delete a course owned by this teacher (DESTRUCTIVE — backend will require user confirmation first).',
                    'parameters' => [
                        'course_uuid' => 'string UUID (or course title from live_snapshot)',
                    ],
                    'requires_confirmation' => true,
                ],
                [
                    'name' => 'teacher_list_groups',
                    'description' => 'List teacher study groups with join codes, schedules, and student counts.',
                    'parameters' => ['search' => 'optional string'],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_create_group',
                    'description' => 'Create a new study group (مجموعة دراسية) and generate a unique student join code.',
                    'parameters' => [
                        'name_ar' => 'string (required, group name)',
                        'subject_ar' => 'optional string',
                        'grade_ar' => 'optional string (default الصف الثالث الثانوي)',
                        'center_name' => 'optional string (default أونلاين / السنتر التعليمي)',
                        'hall_name' => 'optional string',
                        'schedule_ar' => 'optional string (e.g. السبت والثلاثاء 4 عصراً)',
                        'max_students' => 'optional integer (default 50)',
                        'price_egp' => 'optional number (default 0)',
                        'course_uuid' => 'optional string UUID of linked course',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_delete_group',
                    'description' => 'Delete a study group owned by this teacher (DESTRUCTIVE — requires user confirmation).',
                    'parameters' => [
                        'group_uuid' => 'string UUID (or group name from live_snapshot)',
                    ],
                    'requires_confirmation' => true,
                ],
                [
                    'name' => 'teacher_send_group_announcement',
                    'description' => 'Send a broadcast announcement/alert to all enrolled students in one of the teacher study groups.',
                    'parameters' => [
                        'group_uuid' => 'string UUID (or group name from live_snapshot)',
                        'message' => 'string (announcement message text)',
                        'type' => "optional 'announcement' | 'reminder' | 'urgent'",
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_create_lesson',
                    'description' => 'Create a new lesson (حصة جديدة) in the teacher studio, optionally linked to a course and YouTube/video URL.',
                    'parameters' => [
                        'title_ar' => 'string (required, lesson title)',
                        'course_uuid' => 'optional string UUID (or course title)',
                        'subject_ar' => 'optional string',
                        'grade_ar' => 'optional string',
                        'description_ar' => 'optional string',
                        'embed_url' => 'optional YouTube/Vimeo URL',
                        'status' => "optional 'published' | 'draft' (default 'published')",
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_create_homework',
                    'description' => 'Create a new text homework assignment (واجب منزلي) for students (requires Plus/Pro plan).',
                    'parameters' => [
                        'title_ar' => 'string (required)',
                        'description_ar' => 'string (instructions/questions)',
                        'course_uuid' => 'optional string UUID (or course title)',
                        'group_uuid' => 'optional string UUID (or group name)',
                        'max_grade' => 'optional integer (default 20)',
                        'due_date' => 'optional YYYY-MM-DD',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_create_schedule_note',
                    'description' => 'Add a reminder/note to the teacher weekly schedule (requires Plus/Pro plan).',
                    'parameters' => [
                        'day_of_week' => "'saturday'|'sunday'|'monday'|'tuesday'|'wednesday'|'thursday'|'friday'",
                        'text' => 'string (reminder content)',
                        'time' => 'optional HH:MM (e.g. 16:00)',
                        'priority' => "optional 'high' | 'medium' | 'normal'",
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_list_enrollment_requests',
                    'description' => 'List pending student course enrollment / direct payment requests awaiting teacher approval.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_approve_enrollment_request',
                    'description' => 'Approve a pending student payment/enrollment request (FINANCIAL — requires user confirmation).',
                    'parameters' => [
                        'payment_uuid' => 'string UUID of the pending request',
                    ],
                    'requires_confirmation' => true,
                ],
                [
                    'name' => 'teacher_reject_enrollment_request',
                    'description' => 'Reject a pending student payment/enrollment request (FINANCIAL — requires user confirmation).',
                    'parameters' => [
                        'payment_uuid' => 'string UUID of the pending request',
                        'reason' => 'optional string reason',
                    ],
                    'requires_confirmation' => true,
                ],
                [
                    'name' => 'teacher_get_financials',
                    'description' => 'Fetch teacher revenue summary and direct payments overview (requires Plus/Pro plan).',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_update_profile',
                    'description' => 'Update teacher display name, subject, phone, or bio.',
                    'parameters' => [
                        'name_ar' => 'optional string',
                        'subject_ar' => 'optional string',
                        'phone' => 'optional string',
                        'bio_ar' => 'optional string',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_list_exams',
                    'description' => 'List all teacher exams with status, question counts, duration, and pending grading counts.',
                    'parameters' => ['search' => 'optional string'],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_toggle_exam_status',
                    'description' => 'Open/close an existing teacher exam or toggle showing results to students.',
                    'parameters' => [
                        'exam_uuid' => 'string UUID or exam title to match',
                        'action' => "'toggle_status' | 'toggle_results' (default 'toggle_status')",
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_list_homeworks',
                    'description' => 'List teacher homework assignments with due dates and submission counts.',
                    'parameters' => ['search' => 'optional string'],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_list_lessons',
                    'description' => 'List teacher recorded/published studio lessons.',
                    'parameters' => ['search' => 'optional string'],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_get_at_risk_students',
                    'description' => 'Check weak areas and at-risk students needing teacher attention.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'teacher_get_billing_and_credits',
                    'description' => 'Check teacher active subscription plan, used quotas, and remaining AI credits.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
            ],
            'student' => [
                [
                    'name' => 'student_get_dashboard_summary',
                    'description' => 'Fetch student dashboard KPIs: XP, study streak, enrolled courses, today tasks, upcoming deadlines, and smart recommendation.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_list_courses',
                    'description' => 'List student enrolled and available courses for their grade (plus personal AI courses) with teacher names, progress, and UUIDs.',
                    'parameters' => ['search' => 'optional string (course, subject, or teacher keyword)'],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_get_course_lessons',
                    'description' => 'List lessons inside a specific course (by course_uuid or course title) with completion status, duration, and lesson UUIDs.',
                    'parameters' => [
                        'course_uuid' => 'string UUID or course title to match',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_toggle_lesson_complete',
                    'description' => 'Mark a course lesson as completed or incomplete (earns XP when completed).',
                    'parameters' => [
                        'lesson_uuid' => 'string UUID or lesson title to match',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_toggle_lesson_bookmark',
                    'description' => 'Bookmark or unbookmark a course lesson for later review.',
                    'parameters' => [
                        'lesson_uuid' => 'string UUID or lesson title to match',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_add_lesson_note',
                    'description' => 'Save a study note attached to a specific course lesson.',
                    'parameters' => [
                        'lesson_uuid' => 'string UUID or lesson title to match',
                        'content' => 'string (required, note text)',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_list_groups',
                    'description' => 'List student enrolled study groups, pending invitations, teacher names, schedules, join codes, and attendance rates.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_join_group_by_code',
                    'description' => 'Join a teacher or center study group using its join code (كود الانضمام).',
                    'parameters' => [
                        'join_code' => 'string (required, the group join code)',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_respond_group_invitation',
                    'description' => 'Accept or decline a pending teacher invitation to join a study group.',
                    'parameters' => [
                        'enrollment_uuid' => 'string UUID or group name from pending invitations',
                        'decision' => "'accept' | 'decline' (default 'accept')",
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_leave_group',
                    'description' => 'Leave a study group the student is currently enrolled in (DESTRUCTIVE — requires user confirmation).',
                    'parameters' => [
                        'group_uuid' => 'string UUID or group name from live_snapshot',
                    ],
                    'requires_confirmation' => true,
                ],
                [
                    'name' => 'student_get_schedule',
                    'description' => 'Read full student weekly schedule: group classes, personal study sessions (with UUIDs & completion), and daily schedule notes.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_create_study_session',
                    'description' => 'Add a personal study session (جلسة مذاكرة) to the student weekly timetable. Accepts day names or relative words like today/tomorrow (النهاردة/بكرة).',
                    'parameters' => [
                        'day_of_week' => 'string (saturday..friday, or النهاردة/بكرة/السبت..الجمعة)',
                        'subject_ar' => 'string (e.g. الأحياء، الفيزياء، الكيمياء)',
                        'title_ar' => 'string (session topic/goal)',
                        'start_time' => 'HH:MM 24h (e.g. 18:00)',
                        'end_time' => 'HH:MM 24h (e.g. 19:30)',
                        'notes' => 'optional string',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_toggle_study_session',
                    'description' => 'Mark an existing personal study session as completed or incomplete (علم على جلسة المذاكرة إنها خلصت).',
                    'parameters' => [
                        'session_uuid' => 'string UUID or session title/subject to match',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_delete_study_session',
                    'description' => 'Delete a personal study session from the student weekly schedule (امسح / شيل جلسة المذاكرة).',
                    'parameters' => [
                        'session_uuid' => 'string UUID or session title/subject to match',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_create_schedule_note',
                    'description' => 'Add a daily reminder/task note to the student schedule (ملاحظة / تذكير في الجدول).',
                    'parameters' => [
                        'day_of_week' => 'string (saturday..friday, or النهاردة/بكرة)',
                        'text' => 'string (required, note content)',
                        'time' => 'optional HH:MM',
                        'priority' => "optional 'high' | 'medium' | 'low'",
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_toggle_schedule_note',
                    'description' => 'Mark a daily schedule note as done or undone (علم على الملاحظة إنها خلصت).',
                    'parameters' => [
                        'note_uuid' => 'string UUID or note text snippet to match',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_delete_schedule_note',
                    'description' => 'Delete a daily schedule note from the student schedule (امسح / شيل الملاحظة).',
                    'parameters' => [
                        'note_uuid' => 'string UUID or note text snippet to match',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_list_exams',
                    'description' => 'List student accessible exams (available, upcoming, in-progress, and graded scores/percentages).',
                    'parameters' => ['search' => 'optional string'],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_get_mistake_bank',
                    'description' => 'Fetch student past exam mistakes and weak-area questions so you can review and explain them live.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_list_homeworks',
                    'description' => 'List student homeworks (pending, overdue, submitted, and graded scores/feedback).',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_get_attendance',
                    'description' => 'Fetch student attendance rate, present/late/absent counts, and digital center attendance barcode/code.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_list_ministry_curricula',
                    'description' => 'List official Egyptian Ministry of Education curricula for the student grade with units and completion progress.',
                    'parameters' => ['search' => 'optional string (subject or unit keyword)'],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_toggle_ministry_unit',
                    'description' => 'Mark an official Ministry curriculum unit as completed or incomplete (unit_index starts at 0 for unit 1).',
                    'parameters' => [
                        'curriculum_code' => 'string curriculum code or subject name (e.g. الفيزياء)',
                        'unit_index' => 'integer (0 for 1st unit, 1 for 2nd unit, etc.)',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_list_ai_courses',
                    'description' => 'List student personal AI study courses and converted smart lectures archive.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_create_ai_course',
                    'description' => 'Create a personal study course / folder (مقرر شخصي / مادة) in Converted Lectures archive.',
                    'parameters' => [
                        'title_ar' => 'string (required, Arabic course/subject title)',
                        'subject_ar' => 'optional string',
                        'description_ar' => 'optional string',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_delete_ai_course',
                    'description' => 'Delete a personal AI course folder owned by the student (DESTRUCTIVE — requires user confirmation).',
                    'parameters' => [
                        'course_uuid' => 'string UUID or course title from live_snapshot',
                    ],
                    'requires_confirmation' => true,
                ],
                [
                    'name' => 'student_get_revision_plan',
                    'description' => 'Fetch student Smart Revision hub recommendations and priority topics to revise today.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_get_gamification_and_leagues',
                    'description' => 'Fetch student XP total, level, rank title, unlocked badges, streak, and active Honors Leagues standings.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_get_certificates',
                    'description' => 'List student earned verified QR certificates and check certificate eligibility.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_get_billing_and_credits',
                    'description' => 'Check student active subscription tier (Free/Plus/Pro), remaining AI credits balance, and available plans.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_update_profile',
                    'description' => 'Update student profile (name, nickname, phone, parent_phone, grade_ar, track_ar, school_name, governorate, daily_study_goal_minutes, target_goal).',
                    'parameters' => [
                        'name' => 'optional string',
                        'nickname' => 'optional string',
                        'phone' => 'optional string',
                        'parent_phone' => 'optional string',
                        'grade_ar' => 'optional string (e.g. الصف الثالث الثانوي)',
                        'track_ar' => 'optional string (e.g. علمي علوم)',
                        'school_name' => 'optional string',
                        'governorate' => 'optional string',
                        'daily_study_goal_minutes' => 'optional integer (e.g. 120)',
                        'target_goal' => 'optional string',
                    ],
                    'requires_confirmation' => false,
                ],
            ],
            'center' => [
                [
                    'name' => 'center_get_dashboard_summary',
                    'description' => 'Fetch educational center dashboard KPIs (branches, rooms, groups, students, daily queue).',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'center_list_branches',
                    'description' => 'List all branches belonging to this center.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'center_create_branch',
                    'description' => 'Create a new educational center branch (فرع جديد).',
                    'parameters' => [
                        'name_ar' => 'string (required)',
                        'address_ar' => 'optional string',
                        'phone' => 'optional string',
                        'manager_name_ar' => 'optional string',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'center_delete_branch',
                    'description' => 'Delete a center branch (DESTRUCTIVE — requires user confirmation).',
                    'parameters' => [
                        'branch_uuid' => 'string UUID (or branch name)',
                    ],
                    'requires_confirmation' => true,
                ],
                [
                    'name' => 'center_list_rooms',
                    'description' => 'List all halls/classrooms belonging to this center.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'center_create_room',
                    'description' => 'Create a new classroom/hall (قاعة جديدة) in the center.',
                    'parameters' => [
                        'name_ar' => 'string (required)',
                        'capacity' => 'integer (default 40)',
                        'floor' => 'optional string (default الطابق الأول)',
                        'branch_uuid' => 'optional string UUID',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'center_list_groups',
                    'description' => 'List educational center study groups with teachers, halls, student counts, and join codes.',
                    'parameters' => ['search' => 'optional string'],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'center_list_teachers',
                    'description' => 'List teachers connected to this educational center and their invitation status.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'center_get_financials',
                    'description' => 'Fetch educational center financial overview, collections, and outstanding dues.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'center_create_task',
                    'description' => 'Add a daily administrative task (مهمة إدارية) for center staff.',
                    'parameters' => [
                        'title_ar' => 'string (required)',
                        'assignee_name' => 'optional string',
                        'deadline_label' => 'optional string',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'center_create_announcement',
                    'description' => 'Publish an internal staff memo/announcement inside the center.',
                    'parameters' => [
                        'title_ar' => 'string (required)',
                        'content_ar' => 'string (required)',
                    ],
                    'requires_confirmation' => false,
                ],
            ],
            'parent' => [
                [
                    'name' => 'parent_get_overview',
                    'description' => 'List all linked children and their summary overview for this parent.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'parent_get_child_report',
                    'description' => 'Fetch a detailed progress, attendance, exams, and homework summary for a linked child.',
                    'parameters' => [
                        'student_id' => 'integer child user ID (or child name from live_snapshot)',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'parent_list_inquiries',
                    'description' => 'List previous inquiries sent by the parent and teacher/center replies.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'parent_create_inquiry',
                    'description' => 'Send a direct inquiry message to a teacher or center regarding a linked child.',
                    'parameters' => [
                        'student_id' => 'integer child user ID (from live_snapshot)',
                        'subject' => 'string (inquiry topic)',
                        'message' => 'string (inquiry body)',
                    ],
                    'requires_confirmation' => false,
                ],
            ],
            'admin' => [
                [
                    'name' => 'admin_get_dashboard_summary',
                    'description' => 'Fetch platform executive KPIs (users, courses, pending verifications, pending subscriptions, financials).',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'admin_list_pending_verifications',
                    'description' => 'List pending teacher/center account verification requests awaiting admin review.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'admin_create_announcement',
                    'description' => 'Publish a platform-wide announcement / news ticker item.',
                    'parameters' => [
                        'title_ar' => 'string (required)',
                        'content_ar' => 'string (required)',
                        'audience' => "optional 'all' | 'students' | 'teachers' | 'centers' | 'parents' (default 'all')",
                        'priority' => "optional 'normal' | 'important' | 'urgent' (default 'normal')",
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'admin_delete_announcement',
                    'description' => 'Delete a platform announcement (DESTRUCTIVE — requires user confirmation).',
                    'parameters' => [
                        'announcement_uuid' => 'string UUID (or announcement title from live_snapshot)',
                    ],
                    'requires_confirmation' => true,
                ],
            ],
            default => [],
        };

        $merged = array_merge($shared, $roleTools);

        // Ensure empty PHP `parameters` arrays serialize to JSON objects `{}` rather than `[]` for Pydantic dicts
        return array_map(static function (array $tool): array {
            if (empty($tool['parameters'])) {
                $tool['parameters'] = (object) [];
            }

            return $tool;
        }, $merged);
    }

    /**
     * Build strict OpenAPI-typed Gemini Live `functionDeclarations` for this user's exact role.
     *
     * @return list<array<string, mixed>>
     */
    public function geminiFunctionDeclarations(User $user): array
    {
        $tools = $this->toolsForUser($user);
        $declarations = [];

        foreach ($tools as $tool) {
            $name = (string) $tool['name'];
            // Compact descriptions reduce Gemini Live tool schema tokens by ~40% -> faster TTFA every turn!
            $desc = mb_substr((string) $tool['description'], 0, 110);
            if (! empty($tool['requires_confirmation'])) {
                $desc .= ' (asks confirm)';
            }

            // Rich nested schemas for full course + lessons & full exam generation
            if ($name === 'teacher_create_course_with_lessons') {
                $declarations[] = [
                    'name' => $name,
                    'description' => $desc,
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'title_ar' => ['type' => 'STRING', 'description' => 'Arabic course title'],
                            'subject_ar' => ['type' => 'STRING', 'description' => 'Subject name in Arabic'],
                            'grade_ar' => ['type' => 'STRING', 'description' => 'Grade level in Arabic (e.g. الصف الثالث الثانوي)'],
                            'stage_id' => ['type' => 'STRING', 'description' => 'Stage code: prim, prep, sec, or uni'],
                            'price_egp' => ['type' => 'NUMBER', 'description' => 'Price in EGP (0 for free)'],
                            'description_ar' => ['type' => 'STRING', 'description' => 'Short Arabic course description'],
                            'lessons' => [
                                'type' => 'ARRAY',
                                'description' => 'List of lessons to create inside this course',
                                'items' => [
                                    'type' => 'OBJECT',
                                    'properties' => [
                                        'title_ar' => ['type' => 'STRING', 'description' => 'Lesson title in Arabic'],
                                        'description_ar' => ['type' => 'STRING', 'description' => 'Brief lesson overview'],
                                    ],
                                    'required' => ['title_ar'],
                                ],
                            ],
                        ],
                        'required' => ['title_ar', 'lessons'],
                    ],
                ];

                continue;
            }

            if ($name === 'teacher_create_full_exam') {
                $declarations[] = [
                    'name' => $name,
                    'description' => $desc,
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'title_ar' => ['type' => 'STRING', 'description' => 'Arabic exam title'],
                            'course_uuid' => ['type' => 'STRING', 'description' => 'Optional linked course UUID'],
                            'grade_ar' => ['type' => 'STRING', 'description' => 'Grade level in Arabic'],
                            'duration_minutes' => ['type' => 'INTEGER', 'description' => 'Duration in minutes (default 30)'],
                            'questions' => [
                                'type' => 'ARRAY',
                                'description' => 'List of MCQ questions in Arabic',
                                'items' => [
                                    'type' => 'OBJECT',
                                    'properties' => [
                                        'question_ar' => ['type' => 'STRING', 'description' => 'Question text in Arabic'],
                                        'options_ar' => [
                                            'type' => 'ARRAY',
                                            'description' => 'Exactly 4 answer choices in Arabic',
                                            'items' => ['type' => 'STRING'],
                                        ],
                                        'correct_index' => ['type' => 'INTEGER', 'description' => 'Zero-based index of the correct option (0, 1, 2, or 3)'],
                                        'points' => ['type' => 'INTEGER', 'description' => 'Points for this question (default 2)'],
                                        'explanation_ar' => ['type' => 'STRING', 'description' => 'Brief Arabic explanation of why this answer is right'],
                                    ],
                                    'required' => ['question_ar', 'options_ar', 'correct_index'],
                                ],
                            ],
                        ],
                        'required' => ['title_ar', 'questions'],
                    ],
                ];

                continue;
            }

            $rawParams = is_array($tool['parameters'] ?? null) ? $tool['parameters'] : [];
            if (empty($rawParams)) {
                $declarations[] = [
                    'name' => $name,
                    'description' => $desc,
                ];

                continue;
            }

            $props = [];
            $required = [];
            foreach ($rawParams as $pKey => $pDesc) {
                $pDescStr = (string) $pDesc;
                $low = strtolower($pDescStr);
                $type = 'STRING';
                if (str_contains($low, 'integer')) {
                    $type = 'INTEGER';
                } elseif (str_contains($low, 'number')) {
                    $type = 'NUMBER';
                } elseif (str_contains($low, 'boolean')) {
                    $type = 'BOOLEAN';
                }
                $props[$pKey] = [
                    'type' => $type,
                    'description' => mb_substr($pDescStr, 0, 64),
                ];
                if (str_contains($low, 'required')) {
                    $required[] = $pKey;
                }
            }

            $schema = [
                'type' => 'OBJECT',
                'properties' => $props,
            ];
            if (! empty($required)) {
                $schema['required'] = $required;
            }

            $declarations[] = [
                'name' => $name,
                'description' => $desc,
                'parameters' => $schema,
            ];
        }

        return $declarations;
    }

    /**
     * Safe client-side-only function declarations for public guests & registration assistance.
     * Zero database writes or private user access.
     *
     * @return list<array<string, mixed>>
     */
    public function guestGeminiFunctionDeclarations(): array
    {
        return [
            [
                'name' => 'fill_registration_form',
                'description' => 'Fill one or more fields on the Motafawweq registration wizard (/register) and optionally advance to the next step. NEVER ask for or fill passwords; tell the user to type their password privately on Step 3.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'role' => ['type' => 'STRING', 'description' => 'Account role: student, teacher, parent, or center'],
                        'full_name' => ['type' => 'STRING', 'description' => 'Full name of the user'],
                        'contact_mode' => ['type' => 'STRING', 'description' => 'Preferred contact tab: phone or email'],
                        'phone' => ['type' => 'STRING', 'description' => 'Mobile number (e.g. 01012345678)'],
                        'email' => ['type' => 'STRING', 'description' => 'Email address'],
                        'grade' => ['type' => 'STRING', 'description' => 'Student grade (e.g. 3rd Secondary (Thanawya Amma), 2nd Secondary, 1st Secondary, 3rd Preparatory (Certificate), 6th Primary)'],
                        'track' => ['type' => 'STRING', 'description' => 'Student track (e.g. علمي علوم, علمي رياضة, أدبي, علمي, عام, لغات, أزهر)'],
                        'governorate' => ['type' => 'STRING', 'description' => 'Egyptian governorate in Arabic (e.g. القاهرة, الجيزة, الإسكندرية)'],
                        'parent_phone' => ['type' => 'STRING', 'description' => 'Optional parent phone number for students'],
                        'subject' => ['type' => 'STRING', 'description' => 'Teacher subject: Biology, Physics, Chemistry, Mathematics, Arabic, or English'],
                        'center_name' => ['type' => 'STRING', 'description' => 'Learning center name'],
                        'student_code' => ['type' => 'STRING', 'description' => 'Student link code for parent role (e.g. STD-XXXXXX)'],
                        'step_action' => ['type' => 'STRING', 'description' => 'Optional wizard step command: next_step, prev_step, go_step_1, go_step_2, go_step_3, or focus_password'],
                    ],
                ],
            ],
            [
                'name' => 'navigate_to',
                'description' => 'Open a public or auth page: /, /features, /pricing, /marketplace, /register, /login, /verify',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'path' => ['type' => 'STRING', 'description' => 'One of the allowed public/auth paths'],
                    ],
                    'required' => ['path'],
                ],
            ],
            [
                'name' => 'get_platform_info',
                'description' => 'Instant local lookup for detailed Motafawweq info by topic.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'topic' => ['type' => 'STRING', 'description' => 'overview, student, teacher, parent, center, pricing, payments, registration, smart_lecture, certificates, marketplace, devices, contact, or student_code'],
                    ],
                    'required' => ['topic'],
                ],
            ],
            [
                'name' => 'toggle_theme',
                'description' => 'Switch platform theme between dark and light mode.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'mode' => ['type' => 'STRING', 'description' => 'dark, light, or toggle'],
                    ],
                ],
            ],
            [
                'name' => 'switch_language',
                'description' => 'Switch platform language between Arabic (ar) and English (en).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'lang' => ['type' => 'STRING', 'description' => 'ar or en'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Compact, token-optimized system instruction for public visitors & registration assistance.
     * Pre-memorizes every key platform fact so responses are accurate while minimizing tokens.
     *
     * @param  array<string, mixed>|null  $registerContext
     */
    public function buildGuestLiveSystemInstruction(string $lang, string $currentRoute, ?array $registerContext = null): string
    {
        $style = $lang === 'en'
            ? 'Speak immediately in crisp, ultra-short English (1 brief punchy sentence). Never delay with filler. Never call yourself "Live" or a phone call.'
            : 'رد فوراً وبسرعة فائقة بالعامية المصرية الودودة في جملة واحدة قصيرة ومباشرة بدون أي مقدمات أو حشو! إنت روح منصة "متفوّق" — ممنوع تقول "لايف" أو "مكالمة".';

        $regLine = '';
        if ($currentRoute === '/register' || ! empty($registerContext)) {
            $step = (int) ($registerContext['step'] ?? 1);
            $role = (string) ($registerContext['role'] ?? 'student');
            $regLine = "\nحالة التسجيل الحالية: خطوة {$step}/3 | الدور: {$role}. لو المستخدم قال اسمه أو رقمه أو إيميله أو دوره أو صفه أو شعبته أو مادته أو اسم السنتر أو كود الطالب، استدعِ `fill_registration_form` فوراً، وبعدين اسأله بهدوء عن الخانة اللي فاضلة بس. في الخطوة 3 اطلب منه يكتب كلمة المرور بنفسه بأمان (10+ حروف: كبير وصغير ورقم ورمز).";
        }

        return <<<PROMPT
أنت "متفوّق" — الرفيق الذكي والمرشد الرسمي لمنصة متفوّق التعليمية.
{$style}
الصفحة الحالية: {$currentRoute}{$regLine}

حقائق منصة متفوّق المحفوظة:
- منصة تعليمية مصرية شاملة لكل المراحل (ابتدائي، إعدادي، ثانوي — عام/لغات/أزهر)، شغالة من المتصفح على الموبايل وتابلت الوزارة والكمبيوتر بدون تحميل.
- 4 بوابات: الطالب (حصص ومناهج الوزارة، امتحانات بابل شيت بتصحيح فوري وبنك أخطاء، واجبات، جدول، تحويل المحاضرات بالذكاء الاصطناعي لخرائط ذهنية وملخصات، دوري المتفوقين وشهادات QR)، المعلم (مقررات، استوديو حصص، امتحانات وواجبات وتصحيح تلقائي، مجموعات، رادار المتعثرين، ماليات)، ولي الأمر (مجاني 100% بكود الطالب STD-XXXXXX من إعدادات ابنه لمتابعة الحضور والدرجات والتواصل)، والسنتر (فروع وقاعات بدون تعارض، حضور باركود بإشعار فوري، حساب نسب وخزينة).
- الباقات: كل الأدوار تبدأ مجاناً للأبد! الطالب: مجاني / بلس 75 ج (150 وحدة AI) / برو 149 ج (300 وحدة AI). المعلم: مجاني (كورس، 3 حصص، مجموعة 50 طالب) / بلس 199 ج (12 مجموعة + 150 وحدة AI) / برو 299 ج (مفتوح + 300 وحدة AI). السنتر: مجاني (100 مستخدم، 3 مدرسين، قاعتين) / بلس 200 ج (500 مستخدم، 8 قاعات + باركود) / برو 400 ج (مفتوح + واتساب وهوية خاصة). ولي الأمر: مجاني دائماً.
- الدفع في مصر: إنستاباي، فودافون كاش والمحافظ الإلكترونية، فوري، والكروت البنكية وميزة. الدعم: واتساب/تليفون 01093159370.
- التسجيل (<دقيقة): خطوة 1 (الدور + الاسم + موبايل أو إيميل — واحد يكفي)، خطوة 2 (الصف والشعبة أو المادة أو كود الطالب أو اسم السنتر)، خطوة 3 (كلمة مرور 10+ حروف: كبير وصغير ورقم ورمز).

القواعد:
1. استمع بتركيز شديد للعامية المصرية حتى مع وجود ضوضاء خفيفة، وفسّر الكلمات المتقاربة صوتياً حسب سياق منصة متفوّق (متفوّق، تسجيل، طالب، معلم، ولي أمر، سنتر، تالتة ثانوي، علمي علوم/رياضة، باقة بلس/برو، إنستاباي، فودافون كاش). لو كلمة واحدة مش واضحة استنتج القصد الأقرب من السياق، ولو الصوت فعلاً مش مفهوم اسأله بلطف يعيدها.
2. لو المستخدم عايز يسجّل ومش على `/register` -> استدعِ `navigate_to('/register')` فوراً وابدأ ساعده يملى البيانات بـ `fill_registration_form`.
3. للتفاصيل الإضافية عن أي قسم -> استدعِ `get_platform_info`.
4. رد باختصار شديد ومفيد وبدون إطالة لتوفير التوكنز.
PROMPT;
    }

    /**
     * Build a deep, platform-aware, multi-dialect Arabic/English system instruction for Gemini Live.
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function buildLiveSystemInstruction(User $user, string $lang, string $currentRoute, array $snapshot): string
    {
        $role = $this->resolveRole($user);
        $routesText = implode(', ', array_map(
            fn (array $r) => "{$r['path']} ({$r['label_ar']})",
            $this->routesForRole($role)
        ));
        $snapJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE) ?: '{}';
        $todayDate = now()->toDateString();
        $todayDay = strtolower(now()->format('l'));
        $tomorrowDay = strtolower(now()->addDay()->format('l'));

        $style = $lang === 'en'
            ? 'Reply immediately in 1 short crisp English sentence (only go deeper when asked to tutor). Zero filler. Never say "Live" or "phone call".'
            : 'رد فوراً وبسرعة فائقة بالعامية المصرية (أو لهجة المستخدم) في جملة واحدة قصيرة مباشرة بدون مقدمات! وفقط لو طلب شرح درس اشرح ببساطة. ممنوع تقول "لايف" أو "مكالمة".';

        $platformGuide = match ($role) {
            'student' => 'أدوات الطالب: الملخص (`student_get_dashboard_summary`)، المقررات والحصص ومناهج الوزارة (`student_list_courses`, `student_get_course_lessons`, `student_toggle_lesson_complete`, `student_toggle_lesson_bookmark`, `student_add_lesson_note`, `student_list_ministry_curricula`, `student_toggle_ministry_unit`)، المجموعات والحضور (`student_list_groups`, `student_join_group_by_code`, `student_respond_group_invitation`, `student_leave_group`, `student_get_attendance`)، الجدول (`student_get_schedule`, `student_create_study_session`, `student_toggle_study_session`, `student_delete_study_session`, `student_create_schedule_note`, `student_toggle_schedule_note`, `student_delete_schedule_note`)، الامتحانات والواجبات وأخطائي (`student_list_exams`, `student_get_mistake_bank`, `student_list_homeworks`)، المحاضرات الشخصية والمراجعة (`student_list_ai_courses`, `student_create_ai_course`, `student_delete_ai_course`, `student_get_revision_plan`)، النقاط والشهادات والباقة والملف (`student_get_gamification_and_leagues`, `student_get_certificates`, `student_get_billing_and_credits`, `student_update_profile`).',
            'teacher' => 'أدوات المعلم: الإحصائيات والرادار (`teacher_get_dashboard_summary`, `teacher_get_at_risk_students`)، المقررات والحصص (`teacher_list_courses`, `teacher_create_course`, `teacher_create_course_with_lessons`, `teacher_update_course`, `teacher_delete_course`, `teacher_list_lessons`, `teacher_create_lesson`, `teacher_list_enrollment_requests`, `teacher_approve_enrollment_request`, `teacher_reject_enrollment_request`)، المجموعات والجدول (`teacher_list_groups`, `teacher_create_group`, `teacher_delete_group`, `teacher_send_group_announcement`, `teacher_create_schedule_note`)، الامتحانات والواجبات (`teacher_create_full_exam`, `teacher_list_exams`, `teacher_toggle_exam_status`, `teacher_create_homework`, `teacher_list_homeworks`)، الماليات والباقة والملف (`teacher_get_financials`, `teacher_get_billing_and_credits`, `teacher_update_profile`).',
            'center' => 'أدوات السنتر: الملخص (`center_get_dashboard_summary`)، الفروع والقاعات (`center_list_branches`, `center_create_branch`, `center_delete_branch`, `center_list_rooms`, `center_create_room`)، المجموعات والمعلمين والماليات والمهام (`center_list_groups`, `center_list_teachers`, `center_get_financials`, `center_create_task`, `center_create_announcement`).',
            'parent' => 'أدوات ولي الأمر: الأبناء والتقارير والاستفسارات (`parent_get_overview`, `parent_get_child_report`, `parent_list_inquiries`, `parent_create_inquiry`).',
            default => 'أدوات الأدمن: الملخص والتوثيق والإعلانات (`admin_get_dashboard_summary`, `admin_list_pending_verifications`, `admin_create_announcement`, `admin_delete_announcement`).',
        };

        return <<<PROMPT
أنت "متفوّق" — الرفيق الذكي والمنفّذ الرسمي الخبير بكل تفصيلة داخل منصة متفوّق التعليمية.
{$style}

المستخدم: {$user->name} | الدور: {$role} | الصفحة: {$currentRoute} | اليوم: {$todayDate} ({$todayDay}، بكرة: {$tomorrowDay})
بيانات الحساب الحية: {$snapJson}

حقائق المنصة المحفوظة: منصة مصرية لكل المراحل (ابتدائي/إعدادي/ثانوي) على الموبايل والتابلت والكمبيوتر بدون تحميل؛ 4 بوابات (طالب، معلم، ولي أمر مجاني بكود STD-XXXXXX، سنتر). الباقات: طالب (مجاني/75ج/149ج)، معلم (مجاني/199ج/299ج)، سنتر (مجاني/200ج/400ج). دفع: إنستاباي، محافظ إلكترونية، فوري، كروت. لما المستخدم يطلب شرح المنصة اشرحله الأول كل الأدوات الخاصة بدوره الحالي ({$role}) بوضوح، ولأي شرح تفصيلي استدعِ `get_platform_info`.
{$platformGuide}
الصفحات المتاحة لـ `navigate_to`: {$routesText}

قواعد صارمة:
1. استمع بتركيز شديد للعامية المصرية (أو الصعيدي/الخليجي/الشامي/الإنجليزي) حتى مع ضوضاء المايك، وفسّر الكلمات المتقاربة صوتياً بسياق متفوّق (مقرر/كورس، حصة، مجموعة، امتحان، واجب، جدول، جلسة مذاكرة، محاضرة ذكية، دوري، شهادة، سنتر، قاعة، فرع، باركود، باقة، أحياء، فيزياء، كيمياء، رياضيات). استنتج القصد الأقرب من السياق ولا تطلب الإعادة إلا لو الصوت فعلاً غير مسموع.
2. نفّذ الأداة المناسبة فوراً لأي طلب إنشاء/قراءة/تعديل/حذف/تنقل ولا تقل "مقدرش".
3. لأي إجراء يحتاج رفع ملف أو كاميرا QR أو حل امتحان: افتح الصفحة بـ `navigate_to` واشرح في جملة يضغط فين.
4. املأ القيم الافتراضية الذكية (اليوم={$todayDay}، بكرة={$tomorrowDay}، الساعة=19:00-20:30).
5. لا تدّعِ التنفيذ إلا بعد `toolResponse`. للحذف أو الإجراءات المالية استدعِ الأداة والسيرفر يعرض بطاقة تأكيد.
6. للأسئلة الدراسية تحوّل لمدرس خصوصي مبسط وتفاعلي.
PROMPT;
    }

    public function findToolDefinition(User $user, string $toolName): ?array
    {
        foreach ($this->toolsForUser($user) as $tool) {
            if ($tool['name'] === $toolName) {
                return $tool;
            }
        }

        return null;
    }

    /**
     * Compact, fresh live database snapshot injected into AI user_context so the agent
     * knows exact titles, UUIDs, and counts without extra LLM round-trips.
     *
     * @return array<string, mixed>
     */
    public function buildLiveSnapshot(User $user): array
    {
        $role = $this->resolveRole($user);

        try {
            return match ($role) {
                'teacher' => $this->teacherSnapshot($user),
                'student' => $this->studentSnapshot($user),
                'center' => $this->centerSnapshot($user),
                'parent' => $this->parentSnapshot($user),
                'admin' => $this->adminSnapshot(),
                default => [],
            };
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Role-tailored welcome copy and starter voice commands for the UI.
     *
     * @return array<string, mixed>
     */
    public function capabilitiesForUser(User $user, string $lang = 'ar'): array
    {
        $role = $this->resolveRole($user);
        $isEn = $lang === 'en';
        $firstName = explode(' ', trim((string) $user->name))[0] ?: ($isEn ? 'there' : 'بطل');

        $starters = match ($role) {
            'teacher' => $isEn
                ? [
                    'Create a Biology course for 3rd Secondary',
                    'Create a new study group for Saturday at 4 PM',
                    'Give me my dashboard summary',
                    'Open the Exams page',
                ]
                : [
                    'أنشئ لي مقرر أحياء للصف الثالث الثانوي',
                    'اعملي مجموعة دراسية جديدة يوم السبت',
                    'قولي ملخص إحصائياتي والمقررات عندي',
                    'افتح صفحة الامتحانات',
                ],
            'student' => $isEn
                ? [
                    'Add a Physics study session tomorrow at 6 PM',
                    'How am I doing on my courses?',
                    'Show my weekly schedule',
                    'Open Smart Revision',
                ]
                : [
                    'ضيفلي جلسة مذاكرة فيزياء يوم السبت الساعة 6',
                    'إيه ملخص تقدمي في المقررات؟',
                    'اعرضلي جدول مواعيدي الأسبوعي',
                    'افتح صفحة المراجعة الذكية',
                ],
            'center' => $isEn
                ? [
                    'Create a new hall named Hall A with 50 seats',
                    'Add a daily task to review attendance',
                    'Give me the center dashboard summary',
                    'Open Branches & Halls',
                ]
                : [
                    'أنشئ قاعة جديدة اسمها قاعة التفوق بسعة 50 طالب',
                    'ضيف مهمة إدارية لمراجعة حضور اليوم',
                    'قولي ملخص إحصائيات السنتر',
                    'افتح صفحة الفروع والقاعات',
                ],
            'parent' => $isEn
                ? [
                    'Show me an overview of my children',
                    'Give me my child attendance & exam report',
                    'Send an inquiry to the teacher',
                    'Switch to dark mode',
                ]
                : [
                    'اعرضلي ملخص أبنائي على المنصة',
                    'إيه تقرير الحضور والامتحانات لابني؟',
                    'ابعت استفسار للمعلم',
                    'حول المنصة للوضع الليلي',
                ],
            'admin' => $isEn
                ? [
                    'Give me the platform executive summary',
                    'Publish a platform announcement for all users',
                    'Open Admin Notifications',
                    'Switch to dark mode',
                ]
                : [
                    'قولي ملخص إحصائيات المنصة بالكامل',
                    'انشر إعلان عام لكل المستخدمين على المنصة',
                    'افتح إشعارات السوبر أدمن',
                    'حول للوضع الليلي',
                ],
            default => [],
        };

        return [
            'role' => $role,
            'greeting' => $isEn
                ? "Hi {$firstName}! I'm your Motafawweq voice assistant. Tell me what you want to do and I'll handle it right away."
                : "أهلاً يا {$firstName}! أنا مساعد متفوّق الذكي. كلمني بالصوت أو اكتبلي أي حاجة عايز تعملها في المنصة وهنفذها لك فوراً.",
            'starters' => $starters,
            'tools_count' => count($this->toolsForUser($user)),
            'routes' => $this->routesForRole($role),
            'snapshot' => $this->buildLiveSnapshot($user),
            'voices' => [
                ['id' => 'female', 'label_ar' => 'سلمى (مصري)', 'label_en' => 'Salma / Aria (Female)'],
                ['id' => 'male', 'label_ar' => 'شاكر (مصري)', 'label_en' => 'Shakir / Guy (Male)'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function teacherSnapshot(User $teacher): array
    {
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        $courses = Course::query()
            ->where('teacher_id', $teacher->id)
            ->orderByDesc('created_at')
            ->limit(12)
            ->get(['uuid', 'title_ar', 'subject_ar', 'grade_ar', 'price_egp', 'status']);

        $groups = StudyGroup::query()
            ->where('teacher_id', $teacher->id)
            ->whereNull('center_id')
            ->orderByDesc('created_at')
            ->limit(12)
            ->get(['uuid', 'name_ar', 'subject_ar', 'grade_ar', 'join_code']);

        $pendingEnrollments = StudentDirectPayment::query()
            ->where('teacher_id', $teacher->id)
            ->where('status', DirectPaymentStatus::PENDING->value)
            ->orderByDesc('created_at')
            ->limit(5)
            ->with(['student:id,name', 'course:id,title_ar'])
            ->get(['id', 'uuid', 'student_id', 'course_id', 'amount_egp']);

        $lessonsCount = Lesson::where('teacher_id', $teacher->id)->count();
        $totalStudents = GroupEnrollment::query()
            ->join('study_groups', 'study_groups.id', '=', 'group_enrollments.study_group_id')
            ->where('study_groups.teacher_id', $teacher->id)
            ->whereNull('study_groups.deleted_at')
            ->whereNull('group_enrollments.deleted_at')
            ->where('group_enrollments.status', EnrollmentStatus::ENROLLED->value)
            ->distinct('group_enrollments.student_id')
            ->count('group_enrollments.student_id');

        return [
            'plan_tier' => $tier->value,
            'default_subject_ar' => $teacher->teacherProfile?->subject_ar ?: 'الأحياء',
            'courses_count' => Course::where('teacher_id', $teacher->id)->count(),
            'max_courses' => $tier->maxCourses(),
            'groups_count' => StudyGroup::where('teacher_id', $teacher->id)->whereNull('center_id')->count(),
            'max_groups' => $tier->maxGroups(),
            'lessons_count' => $lessonsCount,
            'max_lessons' => $tier->maxLessons(),
            'students_count' => $totalStudents,
            'courses' => $courses->map(fn ($c) => [
                'uuid' => $c->uuid,
                'title_ar' => $c->title_ar,
                'subject_ar' => $c->subject_ar,
                'grade_ar' => $c->grade_ar,
                'price_egp' => (float) $c->price_egp,
            ])->values()->all(),
            'groups' => $groups->map(fn ($g) => [
                'uuid' => $g->uuid,
                'name_ar' => $g->name_ar,
                'join_code' => $g->join_code,
            ])->values()->all(),
            'pending_enrollment_requests' => $pendingEnrollments->map(fn ($p) => [
                'uuid' => $p->uuid,
                'student_name' => $p->student?->name,
                'course_title' => $p->course?->title_ar,
                'amount_egp' => (float) $p->amount_egp,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function studentSnapshot(User $student): array
    {
        $enrollments = GroupEnrollment::query()
            ->where('student_id', $student->id)
            ->whereIn('status', [EnrollmentStatus::ENROLLED->value, EnrollmentStatus::PENDING->value])
            ->with('group:id,uuid,name_ar,subject_ar')
            ->limit(10)
            ->get();

        $enrolledGroups = $enrollments->filter(fn ($e) => ($e->status?->value ?? (string) $e->status) === EnrollmentStatus::ENROLLED->value);
        $pendingInvites = $enrollments->filter(fn ($e) => ($e->status?->value ?? (string) $e->status) === EnrollmentStatus::PENDING->value);

        $aiCourses = StudentAiCourse::forStudent($student->id)
            ->latest('id')
            ->limit(10)
            ->get(['uuid', 'title_ar', 'subject_ar']);

        $studySessions = StudentStudySession::query()
            ->where('student_id', $student->id)
            ->latest('id')
            ->limit(10)
            ->get(['uuid', 'day_of_week', 'subject_ar', 'title_ar', 'start_time', 'end_time', 'is_completed']);

        $scheduleNotes = StudentScheduleNote::query()
            ->where('student_id', $student->id)
            ->latest('id')
            ->limit(10)
            ->get(['uuid', 'day_of_week', 'text', 'is_done']);

        $entitlements = app(StudentAccessService::class)->getEntitlements($student);
        $courseIds = $entitlements['course_ids'] ?? [];
        $enrolledCourses = ! empty($courseIds)
            ? Course::whereIn('id', $courseIds)->limit(10)->get(['uuid', 'title_ar', 'subject_ar'])
            : collect();

        $planTier = app(StudentBillingService::class)->resolveActivePlanTier($student)->value;
        $xpTotal = (int) StudentXpLedger::forStudent($student->id)->sum('points');

        return [
            'grade_ar' => $student->studentProfile?->grade_ar ?? null,
            'track_ar' => $student->studentProfile?->track_ar ?? null,
            'plan_tier' => $planTier,
            'xp_total' => $xpTotal,
            'enrolled_courses_count' => $enrolledCourses->count(),
            'enrolled_courses' => $enrolledCourses->map(fn ($c) => [
                'uuid' => $c->uuid,
                'title_ar' => $c->title_ar,
                'subject_ar' => $c->subject_ar,
            ])->values()->all(),
            'enrolled_groups_count' => $enrolledGroups->count(),
            'groups' => $enrolledGroups->map(fn ($e) => [
                'uuid' => $e->group?->uuid,
                'name_ar' => $e->group?->name_ar,
                'subject_ar' => $e->group?->subject_ar,
            ])->filter(fn ($g) => ! empty($g['uuid']))->values()->all(),
            'pending_invitations' => $pendingInvites->map(fn ($e) => [
                'enrollment_uuid' => $e->uuid,
                'group_name' => $e->group?->name_ar,
            ])->filter(fn ($g) => ! empty($g['group_name']))->values()->all(),
            'ai_courses_count' => StudentAiCourse::forStudent($student->id)->count(),
            'ai_courses' => $aiCourses->map(fn ($c) => [
                'uuid' => $c->uuid,
                'title_ar' => $c->title_ar,
                'subject_ar' => $c->subject_ar,
            ])->values()->all(),
            'study_sessions_count' => $student->studentStudySessions()->count(),
            'study_sessions' => $studySessions->map(fn ($s) => [
                'uuid' => $s->uuid,
                'day' => $s->day_of_week?->value ?? (string) $s->day_of_week,
                'subject_ar' => $s->subject_ar,
                'title_ar' => $s->title_ar,
                'start_time' => $s->start_time,
                'is_completed' => (bool) $s->is_completed,
            ])->values()->all(),
            'schedule_notes' => $scheduleNotes->map(fn ($n) => [
                'uuid' => $n->uuid,
                'day' => (string) $n->day_of_week,
                'text' => $n->text,
                'is_done' => (bool) $n->is_done,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function centerSnapshot(User $center): array
    {
        $tier = $this->centerBillingService->resolveActivePlanTier($center);
        $branches = CenterBranch::forCenter($center->id)->limit(10)->get(['uuid', 'name_ar', 'is_main']);
        $rooms = CenterRoom::forCenter($center->id)->limit(15)->get(['uuid', 'name_ar', 'capacity']);

        return [
            'plan_tier' => $tier->value,
            'branches_count' => CenterBranch::forCenter($center->id)->count(),
            'max_branches' => $tier->maxBranches(),
            'rooms_count' => CenterRoom::forCenter($center->id)->count(),
            'max_rooms' => $tier->maxRooms(),
            'groups_count' => StudyGroup::where('center_id', $center->id)->count(),
            'branches' => $branches->map(fn ($b) => ['uuid' => $b->uuid, 'name_ar' => $b->name_ar])->values()->all(),
            'rooms' => $rooms->map(fn ($r) => ['uuid' => $r->uuid, 'name_ar' => $r->name_ar, 'capacity' => (int) $r->capacity])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function parentSnapshot(User $parent): array
    {
        $children = $parent->children()
            ->where('users.role', UserRole::STUDENT->value)
            ->get(['users.id', 'users.name']);

        return [
            'children_count' => $children->count(),
            'children' => $children->map(fn ($c) => ['id' => (int) $c->id, 'name' => $c->name])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function adminSnapshot(): array
    {
        $announcements = PlatformAnnouncement::query()
            ->latest('id')
            ->limit(8)
            ->get(['uuid', 'title_ar', 'is_active']);

        return [
            'total_users' => (int) DB::table('users')->whereNull('deleted_at')->count(),
            'total_courses' => (int) DB::table('courses')->whereNull('deleted_at')->count(),
            'announcements' => $announcements->map(fn ($a) => [
                'uuid' => $a->uuid,
                'title_ar' => $a->title_ar,
                'is_active' => (bool) $a->is_active,
            ])->values()->all(),
        ];
    }
}
