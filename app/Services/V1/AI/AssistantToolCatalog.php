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
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\V1\Center\CenterBillingService;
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
            ],
            'student' => [
                ['path' => '/student/dashboard', 'label_ar' => 'الرئيسية', 'label_en' => 'Dashboard'],
                ['path' => '/student/courses', 'label_ar' => 'مقرراتي الدراسية', 'label_en' => 'My Courses'],
                ['path' => '/student/groups', 'label_ar' => 'مجموعاتي الدراسية', 'label_en' => 'My Groups'],
                ['path' => '/student/schedule', 'label_ar' => 'جدول المواعيد والمذاكرة', 'label_en' => 'Study Schedule'],
                ['path' => '/student/homework', 'label_ar' => 'الواجبات', 'label_en' => 'Homework'],
                ['path' => '/student/exam', 'label_ar' => 'الامتحانات', 'label_en' => 'Exams'],
                ['path' => '/student/quiz', 'label_ar' => 'الكويزات والتدريبات', 'label_en' => 'Quizzes'],
                ['path' => '/student/smart-lecture', 'label_ar' => 'تحويل المحاضرة الذكية', 'label_en' => 'Smart Lecture'],
                ['path' => '/student/converted-lectures', 'label_ar' => 'المحاضرات المحولة', 'label_en' => 'Converted Lectures'],
                ['path' => '/student/revision', 'label_ar' => 'المراجعة الذكية', 'label_en' => 'Smart Revision'],
                ['path' => '/student/weak-areas', 'label_ar' => 'نقاط الضعف', 'label_en' => 'Weak Areas'],
                ['path' => '/student/league', 'label_ar' => 'دوري المتفوقين', 'label_en' => 'League'],
                ['path' => '/student/gamification', 'label_ar' => 'الإنجازات والجوائز', 'label_en' => 'Achievements'],
                ['path' => '/student/certificates', 'label_ar' => 'الشهادات المعتمدة', 'label_en' => 'Certificates'],
                ['path' => '/student/billing', 'label_ar' => 'الاشتراك والباقات', 'label_en' => 'Subscription'],
                ['path' => '/student/notifications', 'label_ar' => 'الإشعارات', 'label_en' => 'Notifications'],
                ['path' => '/student/settings', 'label_ar' => 'إعدادات الحساب', 'label_en' => 'Settings'],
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
                'name' => 'mark_all_notifications_read',
                'description' => 'Mark all unread notifications as read for the authenticated user.',
                'parameters' => [],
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
            ],
            'student' => [
                [
                    'name' => 'student_get_dashboard_summary',
                    'description' => 'Fetch student dashboard progress, XP, study streak, enrolled courses count, and pending tasks.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_list_courses',
                    'description' => 'List the student enrolled courses and completion progress.',
                    'parameters' => ['search' => 'optional string'],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_list_groups',
                    'description' => 'List the student study groups, teachers, schedules, and attendance rates.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_join_group_by_code',
                    'description' => 'Join a teacher or center study group using its join code (كود الانضمام).',
                    'parameters' => [
                        'join_code' => 'string (the group join code)',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_get_schedule',
                    'description' => 'Read the student weekly classes, personal study sessions, and schedule notes.',
                    'parameters' => [],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_create_study_session',
                    'description' => 'Schedule a personal study session (جلسة مذاكرة) in the student weekly timetable.',
                    'parameters' => [
                        'day_of_week' => "'saturday'|'sunday'|'monday'|'tuesday'|'wednesday'|'thursday'|'friday'",
                        'subject_ar' => 'string (e.g. الأحياء، الفيزياء)',
                        'title_ar' => 'string (session topic/goal)',
                        'start_time' => 'HH:MM 24h (e.g. 18:00)',
                        'end_time' => 'HH:MM 24h (e.g. 19:30)',
                        'notes' => 'optional string',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_create_schedule_note',
                    'description' => 'Add a daily reminder note to the student schedule.',
                    'parameters' => [
                        'day_of_week' => "'saturday'|'sunday'|'monday'|'tuesday'|'wednesday'|'thursday'|'friday'",
                        'text' => 'string (note content)',
                        'time' => 'optional HH:MM',
                        'priority' => "optional 'high' | 'medium' | 'low'",
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_create_ai_course',
                    'description' => 'Create a personal study course / folder (مقرر شخصي / مادة) for the student.',
                    'parameters' => [
                        'title_ar' => 'string (required, Arabic course/subject title)',
                        'subject_ar' => 'optional string',
                        'description_ar' => 'optional string',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_update_profile',
                    'description' => 'Update the student profile (name, phone, grade_ar, track_ar, school_name, daily_study_goal_minutes, target_goal).',
                    'parameters' => [
                        'name' => 'optional string',
                        'phone' => 'optional string',
                        'grade_ar' => 'optional string (e.g. الصف الثالث الثانوي)',
                        'track_ar' => 'optional string (e.g. علمي علوم)',
                        'school_name' => 'optional string',
                        'daily_study_goal_minutes' => 'optional integer (e.g. 120)',
                        'target_goal' => 'optional string',
                    ],
                    'requires_confirmation' => false,
                ],
                [
                    'name' => 'student_leave_group',
                    'description' => 'Leave a study group the student is currently enrolled in (DESTRUCTIVE — requires user confirmation).',
                    'parameters' => [
                        'group_uuid' => 'string UUID (or group name from live_snapshot)',
                    ],
                    'requires_confirmation' => true,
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
            $desc = (string) $tool['description'];
            if (! empty($tool['requires_confirmation'])) {
                $desc .= ' (Destructive/financial — server will ask user confirmation before finalizing.)';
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
                    'description' => $pDescStr,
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
     * Build a tight, Egyptian-Arabic-native system instruction for Gemini Live real-time sessions.
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function buildLiveSystemInstruction(User $user, string $lang, string $currentRoute, array $snapshot): string
    {
        $role = $this->resolveRole($user);
        $routesText = implode("\n", array_map(
            fn (array $r) => "- {$r['path']} ({$r['label_ar']} / {$r['label_en']})",
            $this->routesForRole($role)
        ));
        $snapJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE) ?: '{}';
        $todayDate = now()->toDateString();
        $todayDay = strtolower(now()->format('l'));

        $style = $lang === 'en'
            ? 'Speak in natural, friendly, brisk English (1-2 short sentences after actions; deeper explanations only when teaching/tutoring).'
            : 'تحدث بالعامية المصرية الطبيعية السلسة والودودة جداً (زي مساعد شخصي مصري ذكي وسريع). خليك مختصر جداً في تأكيد تنفيذ الأوامر (جملة واحدة سريعة)، واشرح بأسلوب مبسط وشيق لما المستخدم يطلب شرح درس أو مذاكرة أو اختبار شفهي.';

        return <<<PROMPT
أنت "متفوّق لايف" (Motafawweq Live) — المساعد الصوتي الذكي الحقيقي المدمج داخل منصة متفوّق التعليمية.
{$style}

بيانات المستخدم الحالي:
- الاسم: {$user->name}
- الدور: {$role}
- الصفحة المفتوحة حالياً: {$currentRoute}
- تاريخ اليوم: {$todayDate} ({$todayDay})
- بيانات الحساب الحية (Live Snapshot): {$snapJson}

الصفحات المتاحة لهذا الحساب (لأداة navigate_to):
{$routesText}

قواعد ذهبية للتنفيذ السريع والدقيق:
1. نفّذ فوراً بالأدوات (Function Calling): أول ما المستخدم يطلب فتح صفحة، إنشاء مقرر، إنشاء مقرر بحصصه، إنشاء امتحان بأسئلته، إنشاء مجموعة، إضافة جلسة مذاكرة، تعديل الاسم/الصف، تغيير المظهر، أو عرض بيانات — استدعِ الأداة المناسبة فوراً بدون مقدمات طويلة أو أسئلة متكررة!
2. املأ القيم الافتراضية الذكية بنفسك (مثلاً الصف الثالث الثانوي، السعر 0 لو لم يُذكر، أسئلة اختيار من متعدد دقيقة للمنهج المصري عند إنشاء امتحان، عناوين حصص منظمة عند إنشاء مقرر كامل).
3. لا تدّعِ أبداً أنك نفذت عملية إلا بعد استدعاء الأداة واستلام نتيجتها الفعلية في toolResponse.
4. لو المستخدم سأل سؤال دراسي أو طلب شرح مفهوم أو كويز شفهي (زي "اشرحلي قانون أوم" أو "اختبرني في الأحياء")، اشرح له واختبره بصوت طبيعي تفاعلي كمدرس خصوصي شاطر جداً!
5. لو المستخدم طلب حذف شيء أو إجراء مالي حساس، استدعِ الأداة عادي — السيرفر هيعرض له بطاقة تأكيد على الشاشة، ساعتها اسأله بلطف يضغط "تأكيد" أو يقولك يؤكد.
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
            ->where('status', EnrollmentStatus::ENROLLED->value)
            ->with('group:id,uuid,name_ar,subject_ar')
            ->limit(10)
            ->get();

        $aiCourses = StudentAiCourse::forStudent($student->id)
            ->latest('id')
            ->limit(10)
            ->get(['uuid', 'title_ar', 'subject_ar']);

        return [
            'grade_ar' => $student->studentProfile?->grade_ar ?? null,
            'enrolled_groups_count' => $enrollments->count(),
            'groups' => $enrollments->map(fn ($e) => [
                'uuid' => $e->group?->uuid,
                'name_ar' => $e->group?->name_ar,
                'subject_ar' => $e->group?->subject_ar,
            ])->filter(fn ($g) => ! empty($g['uuid']))->values()->all(),
            'ai_courses_count' => StudentAiCourse::forStudent($student->id)->count(),
            'ai_courses' => $aiCourses->map(fn ($c) => [
                'uuid' => $c->uuid,
                'title_ar' => $c->title_ar,
                'subject_ar' => $c->subject_ar,
            ])->values()->all(),
            'study_sessions_count' => $student->studentStudySessions()->count(),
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
