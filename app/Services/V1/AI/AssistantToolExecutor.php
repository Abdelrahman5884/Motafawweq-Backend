<?php

namespace App\Services\V1\AI;

use App\Enums\DayOfWeek;
use App\Enums\UserRole;
use App\Models\CenterBranch;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\PlatformAnnouncement;
use App\Models\StudentAiCourse;
use App\Models\StudentDirectPayment;
use App\Models\StudentScheduleNote;
use App\Models\StudentStudySession;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\V1\Admin\AdminAnnouncementService;
use App\Services\V1\Admin\AdminDashboardService;
use App\Services\V1\Admin\AdminNotificationService;
use App\Services\V1\Admin\AdminUserService;
use App\Services\V1\Center\CenterBillingService;
use App\Services\V1\Center\CenterBranchService;
use App\Services\V1\Center\CenterDashboardService;
use App\Services\V1\Center\CenterFinancialService;
use App\Services\V1\Center\CenterGroupService;
use App\Services\V1\Center\CenterNotificationService;
use App\Services\V1\Center\CenterRoomService;
use App\Services\V1\Center\CenterSettingsService;
use App\Services\V1\Center\CenterTeacherService;
use App\Services\V1\Parent\ParentNotificationService;
use App\Services\V1\Parent\ParentPortalService;
use App\Services\V1\Public\PublicMarketplaceService;
use App\Services\V1\Student\StudentBillingService;
use App\Services\V1\Student\StudentConvertedLectureService;
use App\Services\V1\Student\StudentCourseLessonService;
use App\Services\V1\Student\StudentDashboardService;
use App\Services\V1\Student\StudentExamTakingService;
use App\Services\V1\Student\StudentGamificationService;
use App\Services\V1\Student\StudentGroupScheduleService;
use App\Services\V1\Student\StudentHomeworkService;
use App\Services\V1\Student\StudentMinistryService;
use App\Services\V1\Student\StudentNotificationService;
use App\Services\V1\Student\StudentProfileService;
use App\Services\V1\Teacher\TeacherAnalyticsService;
use App\Services\V1\Teacher\TeacherBillingService;
use App\Services\V1\Teacher\TeacherCourseService;
use App\Services\V1\Teacher\TeacherExamService;
use App\Services\V1\Teacher\TeacherFinancialService;
use App\Services\V1\Teacher\TeacherHomeworkService;
use App\Services\V1\Teacher\TeacherNotificationService;
use App\Services\V1\Teacher\TeacherRosterService;
use App\Services\V1\Teacher\TeacherSettingsService;
use App\Services\V1\Teacher\TeacherStudioService;
use App\Services\V1\Teacher\TeacherStudyGroupService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Executes authorized role-specific platform actions on behalf of the logged-in user
 * through the canonical Laravel service layer, strictly honoring ownership, plans & quotas.
 */
class AssistantToolExecutor
{
    public function __construct(
        protected AssistantToolCatalog $catalog,
        protected TeacherBillingService $teacherBillingService,
        protected CenterBillingService $centerBillingService
    ) {}

    /**
     * Build a clear, human-readable confirmation prompt for destructive / financial actions.
     *
     * @param  array<string, mixed>  $args
     * @return array{summary_ar: string, summary_en: string, detail_ar: string, detail_en: string}
     */
    public function describeConfirmation(User $user, string $tool, array $args): array
    {
        return match ($tool) {
            'teacher_delete_course' => (function () use ($user, $args): array {
                $course = $this->findTeacherCourse($user, (string) ($args['course_uuid'] ?? $args['title_ar'] ?? ''));
                $name = $course?->title_ar ?? (string) ($args['course_uuid'] ?? 'المقرر المحدد');

                return [
                    'summary_ar' => "حذف مقرر «{$name}» وجميع حصصه",
                    'summary_en' => "Delete course \"{$name}\" and its lessons",
                    'detail_ar' => "هل أنت متأكد من حذف مقرر «{$name}»؟ قول «نعم» للتأكيد أو اضغط زر التأكيد.",
                    'detail_en' => "Are you sure you want to delete course \"{$name}\"? Say \"yes\" or click Confirm.",
                ];
            })(),
            'teacher_delete_group' => (function () use ($user, $args): array {
                $group = $this->findTeacherGroup($user, (string) ($args['group_uuid'] ?? $args['name_ar'] ?? ''));
                $name = $group?->name_ar ?? (string) ($args['group_uuid'] ?? 'المجموعة المحددة');

                return [
                    'summary_ar' => "حذف المجموعة الدراسية «{$name}»",
                    'summary_en' => "Delete study group \"{$name}\"",
                    'detail_ar' => "هل أنت متأكد من حذف مجموعة «{$name}»؟ قول «نعم» للتأكيد أو اضغط زر التأكيد.",
                    'detail_en' => "Are you sure you want to delete group \"{$name}\"? Say \"yes\" or click Confirm.",
                ];
            })(),
            'teacher_approve_enrollment_request' => (function () use ($user, $args): array {
                $pay = StudentDirectPayment::where('teacher_id', $user->id)
                    ->where('uuid', (string) ($args['payment_uuid'] ?? ''))
                    ->with(['student:id,name', 'course:id,title_ar'])
                    ->first();
                $label = $pay
                    ? ($pay->student?->name.' — '.($pay->course?->title_ar ?? '')." ({$pay->amount_egp} ج.م)")
                    : (string) ($args['payment_uuid'] ?? 'الطلب المحدد');

                return [
                    'summary_ar' => "قبول طلب الدفع والتسجيل: {$label}",
                    'summary_en' => "Approve payment & enrollment: {$label}",
                    'detail_ar' => "هل تؤكد قبول طلب الدفع والتسجيل ({$label})؟ قول «نعم» أو اضغط تأكيد.",
                    'detail_en' => "Confirm approving this payment request ({$label})? Say \"yes\" or click Confirm.",
                ];
            })(),
            'teacher_reject_enrollment_request' => [
                'summary_ar' => 'رفض طلب الدفع والتسجيل المحدد',
                'summary_en' => 'Reject the selected student enrollment payment request',
                'detail_ar' => 'هل أنت متأكد من رفض طلب التسجيل ده؟ قول «نعم» للتأكيد أو اضغط تأكيد.',
                'detail_en' => 'Are you sure you want to reject this enrollment request? Say "yes" or click Confirm.',
            ],
            'student_leave_group' => [
                'summary_ar' => 'مغادرة المجموعة الدراسية المحددة',
                'summary_en' => 'Leave the selected study group',
                'detail_ar' => 'هل أنت متأكد من مغادرة المجموعة الدراسية؟ قول «نعم» للتأكيد أو اضغط تأكيد.',
                'detail_en' => 'Are you sure you want to leave this study group? Say "yes" or click Confirm.',
            ],
            'student_delete_ai_course' => (function () use ($user, $args): array {
                $course = $this->findStudentAiCourse($user, (string) ($args['course_uuid'] ?? ''));
                $name = $course?->title_ar ?? (string) ($args['course_uuid'] ?? 'المقرر الشخصي المحدد');

                return [
                    'summary_ar' => "حذف المقرر الشخصي «{$name}»",
                    'summary_en' => "Delete personal course \"{$name}\"",
                    'detail_ar' => "هل أنت متأكد من حذف المقرر الشخصي «{$name}»؟ اضغط تأكيد أو قول «نعم».",
                    'detail_en' => "Are you sure you want to delete personal course \"{$name}\"? Click Confirm or say \"yes\".",
                ];
            })(),
            'center_delete_branch' => [
                'summary_ar' => 'حذف فرع السنتر المحدد',
                'summary_en' => 'Delete the selected center branch',
                'detail_ar' => 'هل أنت متأكد من حذف هذا الفرع؟ قول «نعم» للتأكيد أو اضغط تأكيد.',
                'detail_en' => 'Are you sure you want to delete this branch? Say "yes" or click Confirm.',
            ],
            'admin_delete_announcement' => [
                'summary_ar' => 'حذف الإعلان العام المحدد من المنصة',
                'summary_en' => 'Delete the selected platform announcement',
                'detail_ar' => 'هل أنت متأكد من حذف الإعلان العام؟ قول «نعم» للتأكيد أو اضغط تأكيد.',
                'detail_en' => 'Are you sure you want to delete this platform announcement? Say "yes" or click Confirm.',
            ],
            default => [
                'summary_ar' => 'تأكيد تنفيذ الإجراء الحساس',
                'summary_en' => 'Confirm sensitive action',
                'detail_ar' => 'هل تؤكد تنفيذ هذا الإجراء؟ قول «نعم» أو اضغط تأكيد.',
                'detail_en' => 'Do you confirm executing this action? Say "yes" or click Confirm.',
            ],
        };
    }

    /**
     * Execute one authorized tool and return a structured result envelope.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function execute(User $user, string $tool, array $args): array
    {
        if ($this->catalog->findToolDefinition($user, $tool) === null) {
            return $this->fail(
                $tool,
                'هذه العملية غير متاحة لصلاحيات حسابك.',
                'This action is not permitted for your account role.'
            );
        }

        try {
            return match ($tool) {
                // ── Shared UI & Navigation Tools ──
                'navigate_to' => $this->handleNavigateTo($user, $args),
                'toggle_theme' => $this->handleToggleTheme($args),
                'switch_language' => $this->handleSwitchLanguage($args),
                'open_search' => $this->handleOpenSearch(),
                'list_notifications' => $this->handleListNotifications($user, $args),
                'mark_all_notifications_read' => $this->handleMarkAllNotificationsRead($user),
                'browse_marketplace' => $this->handleBrowseMarketplace($args),

                // ── Teacher Tools ──
                'teacher_get_dashboard_summary' => $this->teacherDashboardSummary($user),
                'teacher_list_courses' => $this->teacherListCourses($user, $args),
                'teacher_create_course' => $this->teacherCreateCourse($user, $args),
                'teacher_create_course_with_lessons' => $this->teacherCreateCourseWithLessons($user, $args),
                'teacher_create_full_exam' => $this->teacherCreateFullExam($user, $args),
                'teacher_update_course' => $this->teacherUpdateCourse($user, $args),
                'teacher_delete_course' => $this->teacherDeleteCourse($user, $args),
                'teacher_list_groups' => $this->teacherListGroups($user, $args),
                'teacher_create_group' => $this->teacherCreateGroup($user, $args),
                'teacher_delete_group' => $this->teacherDeleteGroup($user, $args),
                'teacher_send_group_announcement' => $this->teacherSendGroupAnnouncement($user, $args),
                'teacher_create_lesson' => $this->teacherCreateLesson($user, $args),
                'teacher_create_homework' => $this->teacherCreateHomework($user, $args),
                'teacher_create_schedule_note' => $this->teacherCreateScheduleNote($user, $args),
                'teacher_list_enrollment_requests' => $this->teacherListEnrollmentRequests($user),
                'teacher_approve_enrollment_request' => $this->teacherApproveEnrollmentRequest($user, $args),
                'teacher_reject_enrollment_request' => $this->teacherRejectEnrollmentRequest($user, $args),
                'teacher_get_financials' => $this->teacherGetFinancials($user),
                'teacher_update_profile' => $this->teacherUpdateProfile($user, $args),
                'teacher_list_exams' => $this->teacherListExams($user, $args),
                'teacher_toggle_exam_status' => $this->teacherToggleExamStatus($user, $args),
                'teacher_list_homeworks' => $this->teacherListHomeworks($user, $args),
                'teacher_list_lessons' => $this->teacherListLessons($user, $args),
                'teacher_get_at_risk_students' => $this->teacherGetAtRiskStudents($user),
                'teacher_get_billing_and_credits' => $this->teacherGetBillingAndCredits($user),

                // ── Student Tools ──
                'student_get_dashboard_summary' => $this->studentDashboardSummary($user),
                'student_list_courses' => $this->studentListCourses($user, $args),
                'student_get_course_lessons' => $this->studentGetCourseLessons($user, $args),
                'student_toggle_lesson_complete' => $this->studentToggleLessonComplete($user, $args),
                'student_toggle_lesson_bookmark' => $this->studentToggleLessonBookmark($user, $args),
                'student_add_lesson_note' => $this->studentAddLessonNote($user, $args),
                'student_list_groups' => $this->studentListGroups($user),
                'student_join_group_by_code' => $this->studentJoinGroupByCode($user, $args),
                'student_respond_group_invitation' => $this->studentRespondGroupInvitation($user, $args),
                'student_leave_group' => $this->studentLeaveGroup($user, $args),
                'student_get_schedule' => $this->studentGetSchedule($user),
                'student_create_study_session' => $this->studentCreateStudySession($user, $args),
                'student_toggle_study_session' => $this->studentToggleStudySession($user, $args),
                'student_delete_study_session' => $this->studentDeleteStudySession($user, $args),
                'student_create_schedule_note' => $this->studentCreateScheduleNote($user, $args),
                'student_toggle_schedule_note' => $this->studentToggleScheduleNote($user, $args),
                'student_delete_schedule_note' => $this->studentDeleteScheduleNote($user, $args),
                'student_list_exams' => $this->studentListExams($user, $args),
                'student_get_mistake_bank' => $this->studentGetMistakeBank($user),
                'student_list_homeworks' => $this->studentListHomeworks($user),
                'student_get_attendance' => $this->studentGetAttendance($user),
                'student_list_ministry_curricula' => $this->studentListMinistryCurricula($user, $args),
                'student_toggle_ministry_unit' => $this->studentToggleMinistryUnit($user, $args),
                'student_list_ai_courses' => $this->studentListAiCourses($user),
                'student_create_ai_course' => $this->studentCreateAiCourse($user, $args),
                'student_delete_ai_course' => $this->studentDeleteAiCourse($user, $args),
                'student_get_revision_plan' => $this->studentGetRevisionPlan($user),
                'student_get_gamification_and_leagues' => $this->studentGetGamificationAndLeagues($user),
                'student_get_certificates' => $this->studentGetCertificates($user),
                'student_get_billing_and_credits' => $this->studentGetBillingAndCredits($user),
                'student_update_profile' => $this->studentUpdateProfile($user, $args),

                // ── Center Tools ──
                'center_get_dashboard_summary' => $this->centerDashboardSummary($user),
                'center_list_branches' => $this->centerListBranches($user),
                'center_create_branch' => $this->centerCreateBranch($user, $args),
                'center_delete_branch' => $this->centerDeleteBranch($user, $args),
                'center_list_rooms' => $this->centerListRooms($user),
                'center_create_room' => $this->centerCreateRoom($user, $args),
                'center_list_groups' => $this->centerListGroups($user, $args),
                'center_list_teachers' => $this->centerListTeachers($user),
                'center_get_financials' => $this->centerGetFinancials($user),
                'center_create_task' => $this->centerCreateTask($user, $args),
                'center_create_announcement' => $this->centerCreateAnnouncement($user, $args),

                // ── Parent Tools ──
                'parent_get_overview' => $this->parentGetOverview($user),
                'parent_get_child_report' => $this->parentGetChildReport($user, $args),
                'parent_list_inquiries' => $this->parentListInquiries($user),
                'parent_create_inquiry' => $this->parentCreateInquiry($user, $args),

                // ── Admin Tools ──
                'admin_get_dashboard_summary' => $this->adminDashboardSummary(),
                'admin_list_pending_verifications' => $this->adminListPendingVerifications(),
                'admin_create_announcement' => $this->adminCreateAnnouncement($user, $args),
                'admin_delete_announcement' => $this->adminDeleteAnnouncement($user, $args),

                default => $this->fail($tool, 'أداة غير مدعومة.', 'Unsupported tool.'),
            };
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first() ?? 'يرجى التأكد من البيانات المدخلة.';

            return $this->fail($tool, (string) $first, (string) $first);
        } catch (\Throwable $e) {
            $msg = trim($e->getMessage()) !== '' ? $e->getMessage() : 'تعذر تنفيذ العملية حالياً.';

            return $this->fail($tool, $msg, $msg);
        }
    }

    /* ----------------------------------------------------------------- */
    /* Shared UI / Navigation Actions */
    /* ----------------------------------------------------------------- */

    protected function handleNavigateTo(User $user, array $args): array
    {
        $role = $this->catalog->resolveRole($user);
        $requested = trim((string) ($args['path'] ?? ''));
        $routes = $this->catalog->routesForRole($role);

        $matched = null;
        foreach ($routes as $r) {
            if ($r['path'] === $requested) {
                $matched = $r;
                break;
            }
        }
        if ($matched === null) {
            foreach ($routes as $r) {
                if ($requested !== '' && (str_contains($r['path'], $requested) || str_contains($r['label_ar'], $requested) || stripos($r['label_en'], $requested) !== false)) {
                    $matched = $r;
                    break;
                }
            }
        }

        if ($matched === null) {
            return $this->fail('navigate_to', 'الصفحة المطلوبة غير متاحة لحسابك.', 'The requested page is not available for your role.');
        }

        return $this->ok(
            'navigate_to',
            "فتح صفحة {$matched['label_ar']}",
            "Opening {$matched['label_en']}",
            "تم فتح صفحة {$matched['label_ar']}.",
            "Opened {$matched['label_en']}.",
            ['path' => $matched['path']],
            $matched['path'],
            [['type' => 'navigate', 'path' => $matched['path']]]
        );
    }

    protected function handleToggleTheme(array $args): array
    {
        $mode = strtolower(trim((string) ($args['mode'] ?? 'toggle')));
        if (! in_array($mode, ['dark', 'light', 'toggle'], true)) {
            $mode = 'toggle';
        }

        $ar = match ($mode) {
            'dark' => 'تم تفعيل الوضع الداكن.',
            'light' => 'تم تفعيل الوضع الفاتح.',
            default => 'تم تبديل مظهر المنصة.',
        };
        $en = match ($mode) {
            'dark' => 'Switched to dark mode.',
            'light' => 'Switched to light mode.',
            default => 'Toggled the interface theme.',
        };

        return $this->ok('toggle_theme', $ar, $en, $ar, $en, ['mode' => $mode], null, [['type' => 'theme', 'mode' => $mode]]);
    }

    protected function handleSwitchLanguage(array $args): array
    {
        $lang = strtolower(trim((string) ($args['lang'] ?? 'ar'))) === 'en' ? 'en' : 'ar';
        $ar = $lang === 'en' ? 'تم تحويل لغة المنصة إلى الإنجليزية.' : 'تم تحويل لغة المنصة إلى العربية.';
        $en = $lang === 'en' ? 'Switched platform language to English.' : 'Switched platform language to Arabic.';

        return $this->ok('switch_language', $ar, $en, $ar, $en, ['lang' => $lang], null, [['type' => 'language', 'lang' => $lang]]);
    }

    protected function handleOpenSearch(): array
    {
        return $this->ok(
            'open_search',
            'تم فتح البحث السريع',
            'Quick Search Opened',
            'فتحت لك نافذة البحث السريع في المنصة.',
            'Opened platform quick search.',
            [],
            null,
            [['type' => 'open_search']]
        );
    }

    protected function handleListNotifications(User $user, array $args): array
    {
        $role = $this->catalog->resolveRole($user);
        $filters = [
            'per_page' => 8,
            'unread_only' => ! empty($args['unread_only']),
        ];

        $res = match ($role) {
            'student' => app(StudentNotificationService::class)->list($user, $filters),
            'teacher' => app(TeacherNotificationService::class)->list($user, $filters),
            'center' => app(CenterNotificationService::class)->list($user, $filters),
            'parent' => app(ParentNotificationService::class)->list($user, $filters),
            'admin' => app(AdminNotificationService::class)->list($user, $filters),
            default => ['items' => [], 'unreadCount' => 0],
        };

        $rawItems = is_array($res['items'] ?? null) ? array_slice($res['items'], 0, 8) : [];
        $unreadCount = (int) ($res['unreadCount'] ?? 0);
        $items = array_map(static fn (array $n) => [
            'title_ar' => $n['titleAr'] ?? $n['title_ar'] ?? $n['title'] ?? '',
            'body_ar' => $n['bodyAr'] ?? $n['body_ar'] ?? $n['message'] ?? '',
            'is_read' => (bool) ($n['isRead'] ?? $n['is_read'] ?? false),
            'created_at' => $n['createdAt'] ?? $n['created_at'] ?? null,
        ], $rawItems);

        $count = count($items);
        $ar = $count === 0
            ? 'مفيش إشعارات جديدة حالياً.'
            : "عندك {$unreadCount} إشعار غير مقروء وآخر {$count} إشعارات جاهزة.";
        $en = $count === 0
            ? 'You have no notifications right now.'
            : "You have {$unreadCount} unread notifications.";

        return $this->ok(
            'list_notifications',
            'آخر الإشعارات',
            'Latest Notifications',
            $ar,
            $en,
            ['unread_count' => $unreadCount, 'items' => $items],
            "/{$role}/notifications"
        );
    }

    protected function handleBrowseMarketplace(array $args): array
    {
        $res = app(PublicMarketplaceService::class)->listTeachers([
            'search' => $args['search'] ?? null,
            'subject' => $args['subject'] ?? null,
            'grade' => $args['grade'] ?? null,
            'per_page' => 8,
        ]);

        $items = collect($res['items'] ?? [])->take(8)->map(static fn (array $t) => [
            'name_ar' => $t['nameAr'] ?? '',
            'subject_ar' => $t['subjectAr'] ?? '',
            'courses_count' => (int) ($t['coursesCount'] ?? 0),
            'students_count' => (int) ($t['studentsCount'] ?? 0),
            'courses' => collect($t['courses'] ?? [])->take(3)->map(static fn (array $c) => [
                'title_ar' => $c['titleAr'] ?? '',
                'grade_ar' => $c['gradeAr'] ?? '',
                'price_egp' => (float) ($c['priceEgp'] ?? 0),
            ])->values()->all(),
        ])->values()->all();

        $count = count($items);
        $names = collect($items)->take(4)->pluck('name_ar')->filter()->implode('، ');
        $ar = $count === 0
            ? 'ملقيتش معلمين مطابقين للبحث ده حالياً في السوق.'
            : "لقيت {$count} معلمين في سوق متفوّق: {$names}.";
        $en = $count === 0
            ? 'No matching teachers found in the marketplace right now.'
            : "Found {$count} teachers in the marketplace.";

        return $this->ok(
            'browse_marketplace',
            'سوق المعلمين والمقررات',
            'Motafawweq Marketplace',
            $ar,
            $en,
            ['count' => $count, 'teachers' => $items, 'stats' => $res['stats'] ?? []],
            '/marketplace'
        );
    }

    protected function handleMarkAllNotificationsRead(User $user): array
    {
        $role = $this->catalog->resolveRole($user);
        match ($role) {
            'student' => app(StudentNotificationService::class)->markAllRead($user),
            'teacher' => app(TeacherNotificationService::class)->markAllRead($user),
            'center' => app(CenterNotificationService::class)->markAllRead($user),
            'parent' => app(ParentNotificationService::class)->markAllRead($user),
            'admin' => app(AdminNotificationService::class)->markAllRead($user),
            default => null,
        };

        return $this->ok(
            'mark_all_notifications_read',
            'تم تعليم كل الإشعارات كمقروءة',
            'All Notifications Marked Read',
            'تم تعليم جميع إشعاراتك كمقروءة بنجاح.',
            'Marked all your notifications as read.',
            [],
            "/{$role}/notifications",
            [['type' => 'refresh', 'scope' => 'notifications']]
        );
    }

    /* ----------------------------------------------------------------- */
    /* Teacher Tools */
    /* ----------------------------------------------------------------- */

    protected function teacherDashboardSummary(User $teacher): array
    {
        $snap = $this->catalog->buildLiveSnapshot($teacher);
        $summary = app(TeacherAnalyticsService::class)->getDashboardSummary($teacher);
        $coursesCount = (int) ($snap['courses_count'] ?? 0);
        $groupsCount = (int) ($snap['groups_count'] ?? 0);
        $studentsCount = (int) ($snap['students_count'] ?? 0);
        $lessonsCount = (int) ($snap['lessons_count'] ?? 0);
        $pendingCount = count($snap['pending_enrollment_requests'] ?? []);

        $ar = "عندك حالياً {$coursesCount} مقرر، و{$lessonsCount} حصة، و{$groupsCount} مجموعة دراسية، بإجمالي {$studentsCount} طالب".($pendingCount > 0 ? "، وعندك {$pendingCount} طلب تسجيل معلق." : '.');
        $en = "You currently have {$coursesCount} courses, {$lessonsCount} lessons, {$groupsCount} groups, and {$studentsCount} students".($pendingCount > 0 ? ", with {$pendingCount} pending enrollment requests." : '.');

        return $this->ok(
            'teacher_get_dashboard_summary',
            'ملخص لوحة المعلم',
            'Teacher Dashboard Summary',
            $ar,
            $en,
            [
                'coursesCount' => $coursesCount,
                'lessonsCount' => $lessonsCount,
                'groupsCount' => $groupsCount,
                'studentsCount' => $studentsCount,
                'pendingRequestsCount' => $pendingCount,
                'planTier' => $snap['plan_tier'] ?? 'free',
                'dashboard' => $summary,
            ],
            '/teacher/dashboard'
        );
    }

    protected function teacherListCourses(User $teacher, array $args): array
    {
        $courses = app(TeacherCourseService::class)->listCourses($teacher, [
            'search' => $args['search'] ?? null,
        ]);
        $count = $courses->count();
        $titles = $courses->take(5)->pluck('title_ar')->implode('، ');

        $ar = $count === 0
            ? 'معندكش أي مقررات حالياً. قولي أنشئ مقرر جديد وأنا أعملهولك فوراً.'
            : "عندك {$count} مقرر: {$titles}.";
        $en = $count === 0
            ? 'You do not have any courses yet. Tell me to create one anytime!'
            : "You have {$count} courses: {$titles}.";

        return $this->ok(
            'teacher_list_courses',
            'قائمة مقرراتك',
            'Your Courses',
            $ar,
            $en,
            [
                'count' => $count,
                'items' => $courses->take(10)->map(fn (Course $c) => [
                    'uuid' => $c->uuid,
                    'title_ar' => $c->title_ar,
                    'subject_ar' => $c->subject_ar,
                    'grade_ar' => $c->grade_ar,
                    'price_egp' => (float) $c->price_egp,
                ])->values()->all(),
            ],
            '/teacher/courses'
        );
    }

    protected function teacherCreateCourse(User $teacher, array $args): array
    {
        // Strictly enforce teacher course plan quota (identical to CheckTeacherPlanQuota)
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        $maxCourses = $tier->maxCourses();
        if ($maxCourses !== null) {
            $activeCoursesCount = DB::table('courses')
                ->where('teacher_id', $teacher->id)
                ->whereNull('deleted_at')
                ->count();
            if ($activeCoursesCount >= $maxCourses) {
                return $this->fail(
                    'teacher_create_course',
                    "وصلت للحد الأقصى للمقررات ({$maxCourses}) في باقتك الحالية ({$tier->labelAr()}). يمكنك ترقية الباقة لإضافة مقررات غير محدودة.",
                    "You reached the maximum courses limit ({$maxCourses}) on your {$tier->labelEn()} plan. Upgrade to create unlimited courses.",
                    '/teacher/billing'
                );
            }
        }

        $titleAr = trim((string) ($args['title_ar'] ?? $args['title'] ?? ''));
        if ($titleAr === '') {
            $subject = trim((string) ($args['subject_ar'] ?? $args['subject'] ?? $teacher->teacherProfile?->subject_ar ?? ''));
            if ($subject === '') {
                return $this->fail('teacher_create_course', 'محتاج اسم المقرر أو المادة عشان أقدر أنشئه.', 'Please provide a course title or subject.');
            }
            $grade = trim((string) ($args['grade_ar'] ?? 'الصف الثالث الثانوي'));
            $titleAr = "مقرر {$subject} — {$grade}";
        }

        $course = app(TeacherCourseService::class)->createCourse($teacher, [
            'title_ar' => $titleAr,
            'title_en' => $args['title_en'] ?? $titleAr,
            'subject_ar' => $args['subject_ar'] ?? $args['subject'] ?? $teacher->teacherProfile?->subject_ar ?? 'الأحياء',
            'grade_ar' => $args['grade_ar'] ?? $args['grade'] ?? 'الصف الثالث الثانوي',
            'stage_id' => $args['stage_id'] ?? $args['stage'] ?? 'sec',
            'price_egp' => isset($args['price_egp']) ? max(0.0, (float) $args['price_egp']) : 0.0,
            'description_ar' => $args['description_ar'] ?? '',
            'status' => $args['status'] ?? 'published',
        ]);

        $priceLabel = (float) $course->price_egp > 0 ? " بسعر {$course->price_egp} جنيه" : ' (مجاني)';
        $ar = "تم إنشاء مقرر «{$course->title_ar}» لمادة {$course->subject_ar} ({$course->grade_ar}){$priceLabel} بنجاح!";
        $en = "Created course \"{$course->title_ar}\" ({$course->subject_en}, {$course->grade_ar}) successfully!";

        return $this->ok(
            'teacher_create_course',
            "تم إنشاء المقرر: {$course->title_ar}",
            "Course Created: {$course->title_en}",
            $ar,
            $en,
            [
                'uuid' => $course->uuid,
                'title_ar' => $course->title_ar,
                'subject_ar' => $course->subject_ar,
                'grade_ar' => $course->grade_ar,
                'price_egp' => (float) $course->price_egp,
            ],
            '/teacher/courses',
            [
                ['type' => 'navigate', 'path' => '/teacher/courses'],
                ['type' => 'refresh', 'scope' => 'teacher_courses'],
            ]
        );
    }

    protected function teacherCreateCourseWithLessons(User $teacher, array $args): array
    {
        $courseRes = $this->teacherCreateCourse($teacher, $args);
        if (empty($courseRes['ok'])) {
            return $courseRes;
        }

        $courseUuid = (string) ($courseRes['data']['uuid'] ?? '');
        $courseTitle = (string) ($courseRes['data']['title_ar'] ?? '');
        $rawLessons = is_array($args['lessons'] ?? null) ? array_slice($args['lessons'], 0, 12) : [];

        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        $maxLessons = $tier->maxLessons();
        $existingLessons = DB::table('lessons')->where('teacher_id', $teacher->id)->whereNull('deleted_at')->count();
        $remainingLessons = $maxLessons !== null ? max(0, $maxLessons - $existingLessons) : 12;

        $createdLessons = [];
        $studioService = app(TeacherStudioService::class);
        foreach (array_slice($rawLessons, 0, $remainingLessons) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $lTitle = trim((string) ($item['title_ar'] ?? $item['title'] ?? ''));
            if ($lTitle === '') {
                continue;
            }
            $lesson = $studioService->createLesson($teacher, [
                'title_ar' => $lTitle,
                'course_uuid' => $courseUuid,
                'subject_ar' => $courseRes['data']['subject_ar'] ?? 'الأحياء',
                'grade_ar' => $courseRes['data']['grade_ar'] ?? 'الصف الثالث الثانوي',
                'description_ar' => trim((string) ($item['description_ar'] ?? '')),
                'status' => 'published',
            ]);
            $createdLessons[] = ['uuid' => $lesson->uuid, 'title_ar' => $lesson->title_ar];
        }

        $count = count($createdLessons);
        $ar = "تم إنشاء مقرر «{$courseTitle}» مع {$count} حصص منظمة بنجاح!";
        $en = "Created course \"{$courseTitle}\" with {$count} lessons successfully!";

        return $this->ok(
            'teacher_create_course_with_lessons',
            "مقرر جديد + {$count} حصص: {$courseTitle}",
            "Course + {$count} Lessons Created",
            $ar,
            $en,
            [
                'course' => $courseRes['data'],
                'lessons_created' => $count,
                'lessons' => $createdLessons,
            ],
            '/teacher/courses',
            [
                ['type' => 'navigate', 'path' => '/teacher/courses'],
                ['type' => 'refresh', 'scope' => 'teacher_courses'],
                ['type' => 'refresh', 'scope' => 'teacher_lessons'],
            ]
        );
    }

    protected function teacherCreateFullExam(User $teacher, array $args): array
    {
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        if (! $tier->allowsExams()) {
            return $this->fail(
                'teacher_create_full_exam',
                'ميزة إنشاء الامتحانات متاحة بدءاً من باقة المعلم بلس (Plus).',
                'Exam creation requires Teacher Plus or Pro plan.',
                '/teacher/billing'
            );
        }

        $titleAr = trim((string) ($args['title_ar'] ?? 'امتحان جديد'));
        $rawQuestions = is_array($args['questions'] ?? null) ? array_slice($args['questions'], 0, 20) : [];
        if (empty($rawQuestions)) {
            return $this->fail('teacher_create_full_exam', 'محتاج أسئلة الامتحان عشان أنشئه.', 'Exam questions are required.');
        }

        $normalizedQuestions = [];
        foreach ($rawQuestions as $idx => $q) {
            if (! is_array($q)) {
                continue;
            }
            $qText = trim((string) ($q['question_ar'] ?? $q['question'] ?? ''));
            $opts = is_array($q['options_ar'] ?? null) ? array_values(array_filter(array_map('strval', $q['options_ar']), fn ($s) => trim($s) !== '')) : [];
            if ($qText === '' || count($opts) < 2) {
                continue;
            }
            $correctIdx = max(0, min(count($opts) - 1, (int) ($q['correct_index'] ?? 0)));
            $normalizedQuestions[] = [
                'type' => 'mcq',
                'question_ar' => $qText,
                'options_ar' => array_slice($opts, 0, 4),
                'correct_index' => $correctIdx,
                'points' => max(1, (int) ($q['points'] ?? 2)),
                'difficulty' => 'متوسط',
                'explanation_ar' => trim((string) ($q['explanation_ar'] ?? '')),
            ];
        }

        if (empty($normalizedQuestions)) {
            return $this->fail('teacher_create_full_exam', 'لم يتم توفير أسئلة اختيار من متعدد صالحة للامتحان.', 'No valid MCQ questions provided.');
        }

        $course = ! empty($args['course_uuid']) ? $this->findTeacherCourse($teacher, (string) $args['course_uuid']) : null;
        $exam = app(TeacherExamService::class)->createExam($teacher, [
            'title_ar' => $titleAr,
            'title_en' => $titleAr,
            'course_id' => $course?->uuid,
            'grade_ar' => $args['grade_ar'] ?? $course?->grade_ar ?? 'الصف الثالث الثانوي',
            'duration_minutes' => isset($args['duration_minutes']) ? max(5, (int) $args['duration_minutes']) : 30,
            'pass_score' => (int) ceil(count($normalizedQuestions)),
            'status' => 'active',
            'show_results' => true,
            'questions' => $normalizedQuestions,
        ]);

        $qCount = count($normalizedQuestions);
        $ar = "تم إنشاء امتحان «{$exam->title_ar}» بعدد {$qCount} أسئلة اختيار من متعدد بنجاح!";
        $en = "Created exam \"{$exam->title_ar}\" with {$qCount} MCQ questions successfully!";

        return $this->ok(
            'teacher_create_full_exam',
            "تم إنشاء الامتحان: {$exam->title_ar} ({$qCount} أسئلة)",
            "Exam Created: {$exam->title_ar}",
            $ar,
            $en,
            ['uuid' => $exam->uuid, 'title_ar' => $exam->title_ar, 'questions_count' => $qCount],
            '/teacher/exams',
            [
                ['type' => 'navigate', 'path' => '/teacher/exams'],
                ['type' => 'refresh', 'scope' => 'teacher_exams'],
            ]
        );
    }

    protected function teacherUpdateCourse(User $teacher, array $args): array
    {
        $course = $this->findTeacherCourse($teacher, (string) ($args['course_uuid'] ?? $args['title_ar'] ?? ''));
        if (! $course) {
            return $this->fail('teacher_update_course', 'لم أجد المقرر المطلوب في مقرراتك.', 'Could not find that course in your account.');
        }

        $payload = array_intersect_key($args, array_flip([
            'title_ar', 'title_en', 'price_egp', 'grade_ar', 'subject_ar', 'description_ar', 'status', 'stage_id',
        ]));
        $updated = app(TeacherCourseService::class)->updateCourse($teacher, $course->uuid, $payload);

        $ar = "تم تحديث مقرر «{$updated->title_ar}» بنجاح.";
        $en = "Updated course \"{$updated->title_ar}\" successfully.";

        return $this->ok(
            'teacher_update_course',
            "تم تحديث المقرر: {$updated->title_ar}",
            "Course Updated: {$updated->title_en}",
            $ar,
            $en,
            ['uuid' => $updated->uuid, 'title_ar' => $updated->title_ar, 'price_egp' => (float) $updated->price_egp],
            '/teacher/courses',
            [
                ['type' => 'navigate', 'path' => '/teacher/courses'],
                ['type' => 'refresh', 'scope' => 'teacher_courses'],
            ]
        );
    }

    protected function teacherDeleteCourse(User $teacher, array $args): array
    {
        $course = $this->findTeacherCourse($teacher, (string) ($args['course_uuid'] ?? $args['title_ar'] ?? ''));
        if (! $course) {
            return $this->fail('teacher_delete_course', 'لم أجد المقرر المطلوب لحذفه.', 'Could not find that course to delete.');
        }
        $title = $course->title_ar;
        app(TeacherCourseService::class)->deleteCourse($teacher, $course->uuid);

        return $this->ok(
            'teacher_delete_course',
            "تم حذف المقرر: {$title}",
            "Course Deleted: {$title}",
            "تم حذف مقرر «{$title}» بنجاح.",
            "Deleted course \"{$title}\" successfully.",
            ['title_ar' => $title],
            '/teacher/courses',
            [
                ['type' => 'navigate', 'path' => '/teacher/courses'],
                ['type' => 'refresh', 'scope' => 'teacher_courses'],
            ]
        );
    }

    protected function teacherListGroups(User $teacher, array $args): array
    {
        $groups = app(TeacherStudyGroupService::class)->listGroups($teacher, ['search' => $args['search'] ?? null]);
        $count = $groups->count();
        $summaryList = $groups->take(5)->map(fn ($g) => "{$g->name_ar} (كود: {$g->join_code})")->implode('، ');

        $ar = $count === 0 ? 'معندكش مجموعات دراسية حالياً.' : "عندك {$count} مجموعة دراسية: {$summaryList}.";
        $en = $count === 0 ? 'You have no study groups yet.' : "You have {$count} study groups.";

        return $this->ok(
            'teacher_list_groups',
            'مجموعاتك الدراسية',
            'Your Study Groups',
            $ar,
            $en,
            [
                'count' => $count,
                'items' => $groups->take(10)->map(fn ($g) => [
                    'uuid' => $g->uuid,
                    'name_ar' => $g->name_ar,
                    'join_code' => $g->join_code,
                    'schedule_ar' => $g->schedule_ar,
                ])->values()->all(),
            ],
            '/teacher/classes'
        );
    }

    protected function teacherCreateGroup(User $teacher, array $args): array
    {
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        $maxGroups = $tier->maxGroups();
        if ($maxGroups !== null) {
            $activeGroupsCount = DB::table('study_groups')
                ->where('teacher_id', $teacher->id)
                ->whereNull('deleted_at')
                ->count();
            if ($activeGroupsCount >= $maxGroups) {
                return $this->fail(
                    'teacher_create_group',
                    "وصلت للحد الأقصى للمجموعات ({$maxGroups}) في باقتك ({$tier->labelAr()}). قم بترقية الباقة لإنشاء مجموعات أكثر.",
                    "You reached the maximum groups limit ({$maxGroups}) on your {$tier->labelEn()} plan.",
                    '/teacher/billing'
                );
            }
        }

        $nameAr = trim((string) ($args['name_ar'] ?? $args['name'] ?? 'مجموعة دراسية جديدة'));
        $course = ! empty($args['course_uuid']) ? $this->findTeacherCourse($teacher, (string) $args['course_uuid']) : null;

        $group = app(TeacherStudyGroupService::class)->createGroup($teacher, [
            'name_ar' => $nameAr,
            'subject_ar' => $args['subject_ar'] ?? $course?->subject_ar ?? $teacher->teacherProfile?->subject_ar ?? 'المادة الدراسية',
            'grade_ar' => $args['grade_ar'] ?? $course?->grade_ar ?? 'الصف الثالث الثانوي',
            'center_name' => $args['center_name'] ?? 'أونلاين — منصة متفوّق',
            'hall_name' => $args['hall_name'] ?? 'القاعة الرئيسية',
            'schedule_ar' => $args['schedule_ar'] ?? 'حسب الجدول الأسبوعي',
            'max_students' => isset($args['max_students']) ? (int) $args['max_students'] : min(50, $tier->maxStudentsPerGroup() ?? 50),
            'price_egp' => isset($args['price_egp']) ? (float) $args['price_egp'] : 0.0,
            'course_uuid' => $course?->uuid,
        ]);

        $ar = "تم إنشاء المجموعة الدراسية «{$group->name_ar}» بنجاح! كود الانضمام للطلاب هو {$group->join_code}.";
        $en = "Created study group \"{$group->name_ar}\" successfully! Student join code: {$group->join_code}.";

        return $this->ok(
            'teacher_create_group',
            "تم إنشاء المجموعة: {$group->name_ar}",
            "Group Created: {$group->name_ar}",
            $ar,
            $en,
            ['uuid' => $group->uuid, 'name_ar' => $group->name_ar, 'join_code' => $group->join_code],
            '/teacher/classes',
            [
                ['type' => 'navigate', 'path' => '/teacher/classes'],
                ['type' => 'refresh', 'scope' => 'teacher_groups'],
            ]
        );
    }

    protected function teacherDeleteGroup(User $teacher, array $args): array
    {
        $group = $this->findTeacherGroup($teacher, (string) ($args['group_uuid'] ?? $args['name_ar'] ?? ''));
        if (! $group) {
            return $this->fail('teacher_delete_group', 'لم أجد المجموعة الدراسية المطلوبة.', 'Could not find that study group.');
        }
        $name = $group->name_ar;
        app(TeacherStudyGroupService::class)->deleteGroup($teacher, $group->uuid);

        return $this->ok(
            'teacher_delete_group',
            "تم حذف المجموعة: {$name}",
            "Group Deleted: {$name}",
            "تم حذف المجموعة الدراسية «{$name}» بنجاح.",
            "Deleted study group \"{$name}\".",
            ['name_ar' => $name],
            '/teacher/classes',
            [
                ['type' => 'navigate', 'path' => '/teacher/classes'],
                ['type' => 'refresh', 'scope' => 'teacher_groups'],
            ]
        );
    }

    protected function teacherSendGroupAnnouncement(User $teacher, array $args): array
    {
        $group = $this->findTeacherGroup($teacher, (string) ($args['group_uuid'] ?? $args['group_name'] ?? ''));
        if (! $group) {
            return $this->fail('teacher_send_group_announcement', 'حدد اسم المجموعة التي تريد إرسال الإعلان لها.', 'Please specify which study group should receive the announcement.');
        }
        $message = trim((string) ($args['message'] ?? ''));
        if ($message === '') {
            return $this->fail('teacher_send_group_announcement', 'محتاج نص الإعلان لإرساله للطلاب.', 'Please provide the announcement message text.');
        }

        $ann = app(TeacherStudyGroupService::class)->sendAnnouncement($teacher, $group->uuid, [
            'message' => $message,
            'type' => $args['type'] ?? 'announcement',
        ]);

        $ar = "تم إرسال الإعلان لطلاب مجموعة «{$group->name_ar}» ({$ann->recipients_count} طالب).";
        $en = "Sent announcement to \"{$group->name_ar}\" ({$ann->recipients_count} students).";

        return $this->ok(
            'teacher_send_group_announcement',
            "إعلان لمجموعة {$group->name_ar}",
            'Announcement Sent',
            $ar,
            $en,
            ['group' => $group->name_ar, 'recipients' => (int) $ann->recipients_count],
            '/teacher/classes'
        );
    }

    protected function teacherCreateLesson(User $teacher, array $args): array
    {
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        $maxLessons = $tier->maxLessons();
        if ($maxLessons !== null) {
            $activeLessonsCount = DB::table('lessons')
                ->where('teacher_id', $teacher->id)
                ->whereNull('deleted_at')
                ->count();
            if ($activeLessonsCount >= $maxLessons) {
                return $this->fail(
                    'teacher_create_lesson',
                    "وصلت للحد الأقصى للحصص ({$maxLessons}) في باقتك ({$tier->labelAr()}). يمكنك ترقية الباقة لإضافة حصص غير محدودة.",
                    "You reached the maximum lessons limit ({$maxLessons}) on your {$tier->labelEn()} plan.",
                    '/teacher/billing'
                );
            }
        }

        $titleAr = trim((string) ($args['title_ar'] ?? $args['title'] ?? ''));
        if ($titleAr === '') {
            return $this->fail('teacher_create_lesson', 'محتاج عنوان الحصة عشان أنشئها لك.', 'Please provide a lesson title.');
        }

        $course = ! empty($args['course_uuid']) ? $this->findTeacherCourse($teacher, (string) $args['course_uuid']) : null;
        $lesson = app(TeacherStudioService::class)->createLesson($teacher, [
            'title_ar' => $titleAr,
            'course_uuid' => $course?->uuid,
            'subject_ar' => $args['subject_ar'] ?? $course?->subject_ar ?? $teacher->teacherProfile?->subject_ar ?? 'الأحياء',
            'grade_ar' => $args['grade_ar'] ?? $course?->grade_ar ?? 'الصف الثالث الثانوي',
            'description_ar' => $args['description_ar'] ?? '',
            'embed_url' => $args['embed_url'] ?? '',
            'status' => $args['status'] ?? 'published',
        ]);

        $ar = "تم إنشاء حصة «{$lesson->title_ar}»".($course ? " داخل مقرر «{$course->title_ar}»" : '').' بنجاح!';
        $en = "Created lesson \"{$lesson->title_ar}\" successfully!";

        return $this->ok(
            'teacher_create_lesson',
            "تم إنشاء الحصة: {$lesson->title_ar}",
            "Lesson Created: {$lesson->title_ar}",
            $ar,
            $en,
            ['uuid' => $lesson->uuid, 'title_ar' => $lesson->title_ar],
            '/teacher/studio',
            [
                ['type' => 'navigate', 'path' => '/teacher/studio'],
                ['type' => 'refresh', 'scope' => 'teacher_lessons'],
            ]
        );
    }

    protected function teacherCreateHomework(User $teacher, array $args): array
    {
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        if (! $tier->allowsHomework()) {
            return $this->fail(
                'teacher_create_homework',
                'ميزة إنشاء الواجبات متاحة بدءاً من باقة المعلم بلس (Plus).',
                'Homework creation requires Teacher Plus or Pro plan.',
                '/teacher/billing'
            );
        }

        $titleAr = trim((string) ($args['title_ar'] ?? ''));
        if ($titleAr === '') {
            return $this->fail('teacher_create_homework', 'محتاج عنوان الواجب المنزلي.', 'Please provide a homework title.');
        }

        $course = ! empty($args['course_uuid']) ? $this->findTeacherCourse($teacher, (string) $args['course_uuid']) : null;
        $group = ! empty($args['group_uuid']) ? $this->findTeacherGroup($teacher, (string) $args['group_uuid']) : null;

        $hw = app(TeacherHomeworkService::class)->createHomework($teacher, [
            'title_ar' => $titleAr,
            'title_en' => $titleAr,
            'description_ar' => (string) ($args['description_ar'] ?? $titleAr),
            'type' => 'text',
            'course_id' => $course?->uuid,
            'study_group_id' => $group?->uuid,
            'max_grade' => isset($args['max_grade']) ? (int) $args['max_grade'] : 20,
            'due_date' => $args['due_date'] ?? now()->addDays(3)->toDateString(),
        ]);

        $ar = "تم إنشاء الواجب «{$hw->title_ar}» بنجاح بدرجة نهائية {$hw->max_grade}.";
        $en = "Created homework \"{$hw->title_ar}\" (max grade {$hw->max_grade}) successfully.";

        return $this->ok(
            'teacher_create_homework',
            "تم إنشاء الواجب: {$hw->title_ar}",
            'Homework Created',
            $ar,
            $en,
            ['uuid' => $hw->uuid, 'title_ar' => $hw->title_ar],
            '/teacher/homework',
            [
                ['type' => 'navigate', 'path' => '/teacher/homework'],
                ['type' => 'refresh', 'scope' => 'teacher_homeworks'],
            ]
        );
    }

    protected function teacherCreateScheduleNote(User $teacher, array $args): array
    {
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        if (! $tier->allowsSchedule()) {
            return $this->fail(
                'teacher_create_schedule_note',
                'ميزة ملاحظات الجدول متاحة بدءاً من باقة المعلم بلس (Plus).',
                'Schedule notes require Teacher Plus or Pro plan.',
                '/teacher/billing'
            );
        }

        $day = $this->normalizeDay((string) ($args['day_of_week'] ?? $args['day'] ?? 'saturday'));
        $text = trim((string) ($args['text'] ?? ''));
        if ($text === '') {
            return $this->fail('teacher_create_schedule_note', 'محتاج نص الملاحظة لإضافتها للجدول.', 'Please provide the schedule note text.');
        }

        $note = app(TeacherStudyGroupService::class)->createScheduleNote($teacher, [
            'day_of_week' => $day,
            'text' => $text,
            'time' => (string) ($args['time'] ?? '16:00'),
            'priority' => (string) ($args['priority'] ?? 'medium'),
        ]);

        $ar = "تمت إضافة الملاحظة «{$note->note_text}» إلى جدولك.";
        $en = "Added schedule note \"{$note->note_text}\".";

        return $this->ok(
            'teacher_create_schedule_note',
            'تمت إضافة ملاحظة للجدول',
            'Schedule Note Added',
            $ar,
            $en,
            ['uuid' => $note->uuid, 'day' => $day, 'text' => $note->note_text],
            '/teacher/schedule',
            [
                ['type' => 'navigate', 'path' => '/teacher/schedule'],
                ['type' => 'refresh', 'scope' => 'teacher_schedule'],
            ]
        );
    }

    protected function teacherListEnrollmentRequests(User $teacher): array
    {
        $result = app(TeacherFinancialService::class)->listCourseEnrollmentRequests($teacher, ['status' => 'pending']);
        $items = $result['requests'] ?? collect();
        $count = count($items);

        $ar = $count === 0
            ? 'مفيش طلبات تسجيل معلقة حالياً.'
            : "عندك {$count} طلب تسجيل معلق في انتظار المراجعة والموافقة.";
        $en = $count === 0
            ? 'There are no pending student enrollment requests.'
            : "You have {$count} pending student enrollment requests.";

        return $this->ok(
            'teacher_list_enrollment_requests',
            'طلبات التسجيل المعلقة',
            'Pending Enrollment Requests',
            $ar,
            $en,
            ['count' => $count],
            '/teacher/courses'
        );
    }

    protected function teacherApproveEnrollmentRequest(User $teacher, array $args): array
    {
        $uuid = trim((string) ($args['payment_uuid'] ?? ''));
        if ($uuid === '') {
            return $this->fail('teacher_approve_enrollment_request', 'لم يتم تحديد رقم الطلب.', 'Missing enrollment request ID.');
        }
        $payment = app(TeacherFinancialService::class)->confirmDirectPayment($teacher, $uuid);

        return $this->ok(
            'teacher_approve_enrollment_request',
            'تم قبول طلب التسجيل',
            'Enrollment Approved',
            'تم قبول طلب تسجيل الطالب وتأكيد الدفع بنجاح.',
            'Student enrollment and payment confirmed successfully.',
            ['uuid' => $payment->uuid, 'amount_egp' => (float) $payment->amount_egp],
            '/teacher/courses',
            [
                ['type' => 'navigate', 'path' => '/teacher/courses'],
                ['type' => 'refresh', 'scope' => 'teacher_courses'],
            ]
        );
    }

    protected function teacherRejectEnrollmentRequest(User $teacher, array $args): array
    {
        $uuid = trim((string) ($args['payment_uuid'] ?? ''));
        if ($uuid === '') {
            return $this->fail('teacher_reject_enrollment_request', 'لم يتم تحديد رقم الطلب.', 'Missing enrollment request ID.');
        }
        $payment = app(TeacherFinancialService::class)->rejectDirectPayment($teacher, $uuid, $args['reason'] ?? null);

        return $this->ok(
            'teacher_reject_enrollment_request',
            'تم رفض طلب التسجيل',
            'Enrollment Rejected',
            'تم رفض طلب تسجيل الطالب.',
            'Student enrollment request rejected.',
            ['uuid' => $payment->uuid],
            '/teacher/courses',
            [
                ['type' => 'navigate', 'path' => '/teacher/courses'],
                ['type' => 'refresh', 'scope' => 'teacher_courses'],
            ]
        );
    }

    protected function teacherGetFinancials(User $teacher): array
    {
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        if (! $tier->allowsFinancials()) {
            return $this->fail(
                'teacher_get_financials',
                'ملخص الأرباح والمحفظة متاح بدءاً من باقة المعلم بلس (Plus).',
                'Financial analytics require Teacher Plus or Pro plan.',
                '/teacher/billing'
            );
        }

        $overview = app(TeacherFinancialService::class)->getFinancialOverview($teacher);
        $confirmed = (float) ($overview['summary']['confirmedRevenue'] ?? $overview['summary']['totalRevenue'] ?? 0);
        $pending = (float) ($overview['summary']['pendingRevenue'] ?? 0);

        $ar = "إجمالي أرباحك المؤكدة {$confirmed} جنيه".($pending > 0 ? "، وفيه {$pending} جنيه مدفوعات قيد المراجعة." : '.');
        $en = "Your confirmed revenue is {$confirmed} EGP".($pending > 0 ? " with {$pending} EGP pending." : '.');

        return $this->ok(
            'teacher_get_financials',
            'ملخص الأرباح والمحفظة',
            'Financial Overview',
            $ar,
            $en,
            ['confirmedRevenue' => $confirmed, 'pendingRevenue' => $pending],
            '/teacher/financials'
        );
    }

    protected function teacherUpdateProfile(User $teacher, array $args): array
    {
        $payload = array_filter([
            'name_ar' => isset($args['name_ar']) ? trim((string) $args['name_ar']) : (isset($args['name']) ? trim((string) $args['name']) : null),
            'subject_ar' => isset($args['subject_ar']) ? trim((string) $args['subject_ar']) : null,
            'phone' => isset($args['phone']) ? trim((string) $args['phone']) : null,
            'bio_ar' => isset($args['bio_ar']) ? trim((string) $args['bio_ar']) : null,
        ], fn ($v) => $v !== null && $v !== '');

        if (empty($payload)) {
            return $this->fail('teacher_update_profile', 'حدد البيانات التي تريد تعديلها (الاسم أو المادة أو الهاتف).', 'Specify what profile field to update.');
        }

        app(TeacherSettingsService::class)->updateSettings($teacher, $payload);

        return $this->ok(
            'teacher_update_profile',
            'تم تحديث بيانات حسابك',
            'Profile Updated',
            'تم تحديث بيانات ملفك الشخصي بنجاح.',
            'Your teacher profile has been updated.',
            $payload,
            '/teacher/settings',
            [['type' => 'refresh_user'], ['type' => 'refresh', 'scope' => 'teacher_profile']]
        );
    }

    protected function teacherListExams(User $teacher, array $args): array
    {
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        if (! $tier->allowsExams()) {
            return $this->fail('teacher_list_exams', 'ميزة الامتحانات متاحة بدءاً من باقة المعلم بلس (Plus).', 'Exams require Teacher Plus or Pro.', '/teacher/billing');
        }

        $exams = app(TeacherExamService::class)->listExams($teacher, ['search' => $args['search'] ?? null]);
        $items = $exams->take(12)->map(static fn (Exam $e) => [
            'uuid' => $e->uuid,
            'title_ar' => $e->title_ar,
            'status' => $e->status?->value ?? (string) $e->status,
            'duration_minutes' => (int) $e->duration_minutes,
            'questions_count' => (int) ($e->questions_count ?? 0),
            'show_results' => (bool) $e->show_results,
        ])->values()->all();

        $count = $exams->count();
        $titles = collect($items)->take(5)->pluck('title_ar')->implode('، ');
        $ar = $count === 0 ? 'معندكش امتحانات حالياً. قولي أنشئ امتحان وأنا أعملهولك بأسئلته فوراً.' : "عندك {$count} امتحان: {$titles}.";
        $en = $count === 0 ? 'You have no exams yet.' : "You have {$count} exams.";

        return $this->ok('teacher_list_exams', 'قائمة امتحاناتك', 'Your Exams', $ar, $en, ['count' => $count, 'items' => $items], '/teacher/exams');
    }

    protected function teacherToggleExamStatus(User $teacher, array $args): array
    {
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        if (! $tier->allowsExams()) {
            return $this->fail('teacher_toggle_exam_status', 'ميزة الامتحانات متاحة بدءاً من باقة المعلم بلس.', 'Exams require Plus or Pro.', '/teacher/billing');
        }

        $identifier = trim((string) ($args['exam_uuid'] ?? ''));
        $exam = Str::isUuid($identifier)
            ? Exam::where('teacher_id', $teacher->id)->where('uuid', $identifier)->first()
            : Exam::where('teacher_id', $teacher->id)->where('title_ar', 'like', "%{$identifier}%")->latest('id')->first();

        if (! $exam) {
            return $this->fail('teacher_toggle_exam_status', 'لم أجد الامتحان المطلوب في حسابك.', 'Exam not found.');
        }

        $action = (string) ($args['action'] ?? 'toggle_status');
        $svc = app(TeacherExamService::class);
        $updated = $action === 'toggle_results' ? $svc->toggleResults($teacher, $exam->uuid) : $svc->toggleStatus($teacher, $exam->uuid);
        $statusVal = $updated->status?->value ?? (string) $updated->status;

        $ar = $action === 'toggle_results'
            ? ($updated->show_results ? "تم إظهار نتائج امتحان «{$updated->title_ar}» للطلاب." : "تم إخفاء نتائج امتحان «{$updated->title_ar}» مؤقتاً.")
            : ($statusVal === 'active' ? "تم فتح امتحان «{$updated->title_ar}» للطلاب." : "تم إغلاق امتحان «{$updated->title_ar}».");
        $en = "Updated exam \"{$updated->title_ar}\" successfully.";

        return $this->ok(
            'teacher_toggle_exam_status',
            "تحديث امتحان: {$updated->title_ar}",
            'Exam Updated',
            $ar,
            $en,
            ['uuid' => $updated->uuid, 'status' => $statusVal, 'show_results' => (bool) $updated->show_results],
            '/teacher/exams',
            [['type' => 'refresh', 'scope' => 'teacher_exams']]
        );
    }

    protected function teacherListHomeworks(User $teacher, array $args): array
    {
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        if (! $tier->allowsHomework()) {
            return $this->fail('teacher_list_homeworks', 'الواجبات متاحة بدءاً من باقة المعلم بلس.', 'Homework requires Plus or Pro.', '/teacher/billing');
        }

        $list = app(TeacherHomeworkService::class)->listHomeworks($teacher, ['search' => $args['search'] ?? null]);
        $items = $list->take(12)->map(static fn ($hw) => [
            'uuid' => $hw->uuid,
            'title_ar' => $hw->title_ar,
            'max_grade' => (int) $hw->max_grade,
            'due_date' => $hw->due_date?->format('Y-m-d'),
        ])->values()->all();

        $count = $list->count();
        $ar = $count === 0 ? 'معندكش واجبات حالياً.' : "عندك {$count} واجب منزلي مسجل.";
        $en = $count === 0 ? 'No homeworks created yet.' : "You have {$count} homeworks.";

        return $this->ok('teacher_list_homeworks', 'قائمة الواجبات', 'Your Homeworks', $ar, $en, ['count' => $count, 'items' => $items], '/teacher/homework');
    }

    protected function teacherListLessons(User $teacher, array $args): array
    {
        $lessons = app(TeacherStudioService::class)->listLessons($teacher, ['search' => $args['search'] ?? null]);
        $items = $lessons->take(15)->map(static fn (Lesson $l) => [
            'uuid' => $l->uuid,
            'title_ar' => $l->title_ar,
            'subject_ar' => $l->subject_ar,
            'status' => $l->status?->value ?? (string) $l->status,
        ])->values()->all();

        $count = $lessons->count();
        $titles = collect($items)->take(5)->pluck('title_ar')->implode('، ');
        $ar = $count === 0 ? 'معندكش حصص مسجلة حالياً.' : "عندك {$count} حصة: {$titles}.";
        $en = $count === 0 ? 'No lessons yet.' : "You have {$count} lessons.";

        return $this->ok('teacher_list_lessons', 'حصص الاستوديو', 'Studio Lessons', $ar, $en, ['count' => $count, 'items' => $items], '/teacher/studio');
    }

    protected function teacherGetAtRiskStudents(User $teacher): array
    {
        $svc = app(TeacherAnalyticsService::class);
        $radar = $svc->getAtRiskRadar($teacher, []);
        $weak = $svc->getWeakAreas($teacher);
        $count = $radar->count();
        $items = $radar->take(10)->map(static fn ($sig) => [
            'student_name' => $sig->student?->name ?? 'طالب',
            'risk_level' => $sig->risk_level?->value ?? (string) $sig->risk_level,
            'reason_ar' => $sig->reason_ar ?? '',
        ])->values()->all();

        $ar = $count === 0 ? 'مفيش طلاب في منطقة الخطر حالياً — مستوى طلابك مستقر.' : "فيه {$count} طالب محتاجين متابعة عاجلة في رادار المتعثرين.";
        $en = $count === 0 ? 'No at-risk student alerts right now.' : "{$count} students flagged for attention.";

        return $this->ok(
            'teacher_get_at_risk_students',
            'رادار الطلاب المتعثرين',
            'At-Risk Student Radar',
            $ar,
            $en,
            ['at_risk_count' => $count, 'students' => $items, 'weak_areas_count' => count($weak['topics'] ?? $weak ?? [])],
            '/teacher/dashboard'
        );
    }

    protected function teacherGetBillingAndCredits(User $teacher): array
    {
        $tier = $this->teacherBillingService->resolveActivePlanTier($teacher);
        $usage = $this->teacherBillingService->getUsageStats($teacher);
        $summary = $this->teacherBillingService->getBillingSummary($teacher);
        $credits = (int) ($summary['aiCredits']['balance'] ?? $summary['creditsBalance'] ?? 0);

        $ar = "باقتك الحالية هي {$tier->labelAr()}، ورصيدك من كريدت الذكاء الاصطناعي {$credits}.";
        $en = "Your current plan is {$tier->labelEn()} with {$credits} AI credits.";

        return $this->ok(
            'teacher_get_billing_and_credits',
            'باقتك ورصيد الذكاء الاصطناعي',
            'Plan & AI Credits',
            $ar,
            $en,
            ['plan_tier' => $tier->value, 'plan_name_ar' => $tier->labelAr(), 'ai_credits' => $credits, 'usage' => $usage],
            '/teacher/billing'
        );
    }

    /* ----------------------------------------------------------------- */
    /* Student Tools */
    /* ----------------------------------------------------------------- */

    protected function studentDashboardSummary(User $student): array
    {
        $dash = app(StudentDashboardService::class)->getDashboard($student);
        $kpis = $dash['kpis'] ?? [];
        $activity = $dash['activity'] ?? [];
        $xp = (int) ($kpis['totalXp'] ?? $kpis['xp'] ?? 0);
        $streak = (int) ($activity['streakDays'] ?? $kpis['streakDays'] ?? $kpis['streak'] ?? 0);
        $coursesCount = (int) ($kpis['enrolledCourses'] ?? $kpis['coursesCount'] ?? count($dash['continueLessonsByCourse'] ?? []));
        $todayTasks = array_slice($dash['todayTasks'] ?? [], 0, 6);
        $upcomingDeadlines = array_slice($dash['upcomingDeadlines'] ?? [], 0, 5);
        $upcomingHomeworks = array_slice($dash['upcomingHomeworks'] ?? [], 0, 5);

        $ar = "مستواك رائع! عندك {$coursesCount} مقرر، ورصيدك {$xp} نقطة خبرة (XP)، وسلسلة التزام {$streak} يوم، وعندك ".count($todayTasks).' مهام النهاردة.';
        $en = "Great progress! You have {$coursesCount} courses, {$xp} XP, a {$streak}-day streak, and ".count($todayTasks).' tasks today.';

        return $this->ok(
            'student_get_dashboard_summary',
            'ملخص مستواك الدراسي',
            'Your Study Summary',
            $ar,
            $en,
            [
                'courses_count' => $coursesCount,
                'xp' => $xp,
                'streak_days' => $streak,
                'today_tasks' => $todayTasks,
                'upcoming_deadlines' => $upcomingDeadlines,
                'upcoming_homeworks' => $upcomingHomeworks,
                'recommendation' => $dash['smartRecommendation'] ?? null,
            ],
            '/student/dashboard'
        );
    }

    protected function studentListCourses(User $student, array $args): array
    {
        $courses = app(StudentCourseLessonService::class)->listCourses($student, $args['search'] ?? null);
        $aiCourses = app(StudentConvertedLectureService::class)->listCourses($student);

        $items = collect($courses)->take(15)->map(static fn (array $c) => [
            'uuid' => $c['uuid'] ?? $c['id'] ?? '',
            'title_ar' => $c['titleAr'] ?? '',
            'subject_ar' => $c['subjectAr'] ?? '',
            'grade_ar' => $c['gradeAr'] ?? '',
            'teacher_name' => $c['teacherName'] ?? '',
            'price_egp' => (float) ($c['priceEgp'] ?? 0),
            'is_enrolled' => (bool) ($c['isEnrolled'] ?? false),
            'lessons_count' => (int) ($c['lessonsCount'] ?? 0),
            'progress_percent' => (int) ($c['progress'] ?? $c['progressPercent'] ?? 0),
        ])->values()->all();

        $personalItems = collect($aiCourses)->take(10)->map(static fn (array $c) => [
            'uuid' => $c['id'] ?? $c['uuid'] ?? '',
            'title_ar' => $c['titleAr'] ?? '',
            'subject_ar' => $c['subjectAr'] ?? '',
            'lectures_count' => (int) ($c['lecturesCount'] ?? 0),
        ])->values()->all();

        $count = count($courses);
        $aiCount = count($aiCourses);
        $titles = collect($items)->take(5)->pluck('title_ar')->filter()->implode('، ');

        $ar = $count === 0 && $aiCount === 0
            ? 'لسه مش مشترك في مقررات حالياً. قولي أدورلك على مدرس أو أعملك مقرر شخصي!'
            : "عندك {$count} مقرر دراسي".($titles !== '' ? " ({$titles})" : '').($aiCount > 0 ? "، بالإضافة إلى {$aiCount} مقرر شخصي في المحاضرات المحولة." : '.');
        $en = "Found {$count} courses and {$aiCount} personal AI courses.";

        return $this->ok(
            'student_list_courses',
            'مقرراتك الدراسية',
            'My Courses',
            $ar,
            $en,
            ['count' => $count, 'items' => $items, 'personal_ai_courses' => $personalItems],
            '/student/courses'
        );
    }

    protected function studentGetCourseLessons(User $student, array $args): array
    {
        $identifier = trim((string) ($args['course_uuid'] ?? ''));
        $courseUuid = $this->resolveStudentCourseUuid($student, $identifier);
        if ($courseUuid === null) {
            return $this->fail('student_get_course_lessons', 'لم أجد المقرر المطلوب. قولي اسم المقرر بالظبط.', 'Course not found.');
        }

        $course = app(StudentCourseLessonService::class)->getCourse($student, $courseUuid);
        $lessons = collect($course['lessons'] ?? [])->take(20)->map(static fn (array $l) => [
            'uuid' => $l['uuid'] ?? $l['id'] ?? '',
            'title_ar' => $l['titleAr'] ?? $l['title'] ?? '',
            'duration_label' => $l['durationLabel'] ?? $l['duration'] ?? '',
            'is_completed' => (bool) ($l['isCompleted'] ?? $l['completed'] ?? false),
            'is_bookmarked' => (bool) ($l['isBookmarked'] ?? false),
        ])->values()->all();

        $title = (string) ($course['titleAr'] ?? 'المقرر');
        $count = count($lessons);
        $ar = "مقرر «{$title}» فيه {$count} حصة.";
        $en = "Course \"{$title}\" has {$count} lessons.";

        return $this->ok(
            'student_get_course_lessons',
            "حصص مقرر: {$title}",
            "Lessons: {$title}",
            $ar,
            $en,
            ['course_uuid' => $courseUuid, 'course_title' => $title, 'lessons_count' => $count, 'lessons' => $lessons],
            '/student/courses'
        );
    }

    protected function studentToggleLessonComplete(User $student, array $args): array
    {
        $lesson = $this->findStudentLesson($student, (string) ($args['lesson_uuid'] ?? ''));
        if (! $lesson) {
            return $this->fail('student_toggle_lesson_complete', 'لم أجد الحصة المطلوبة في مقرراتك.', 'Lesson not found.');
        }

        $res = app(StudentCourseLessonService::class)->toggleComplete($student, $lesson->uuid);
        $done = (bool) ($res['isCompleted'] ?? $res['completed'] ?? true);
        $ar = $done ? "تم تعليم حصة «{$lesson->title_ar}» كمكتملة!" : "تم إلغاء علامة الاكتمال عن حصة «{$lesson->title_ar}».";
        $en = $done ? "Marked lesson \"{$lesson->title_ar}\" as completed!" : "Unmarked lesson \"{$lesson->title_ar}\".";

        return $this->ok(
            'student_toggle_lesson_complete',
            $done ? 'تم إتمام الحصة' : 'تحديث حالة الحصة',
            'Lesson Status Updated',
            $ar,
            $en,
            ['lesson_uuid' => $lesson->uuid, 'title_ar' => $lesson->title_ar, 'is_completed' => $done],
            '/student/courses',
            [['type' => 'refresh', 'scope' => 'student_courses']]
        );
    }

    protected function studentToggleLessonBookmark(User $student, array $args): array
    {
        $lesson = $this->findStudentLesson($student, (string) ($args['lesson_uuid'] ?? ''));
        if (! $lesson) {
            return $this->fail('student_toggle_lesson_bookmark', 'لم أجد الحصة المطلوبة في مقرراتك.', 'Lesson not found.');
        }

        $res = app(StudentCourseLessonService::class)->toggleBookmark($student, $lesson->uuid);
        $bookmarked = (bool) ($res['isBookmarked'] ?? $res['bookmarked'] ?? true);
        $ar = $bookmarked ? "تم حفظ حصة «{$lesson->title_ar}» في المفضلة!" : "تم إزالة حصة «{$lesson->title_ar}» من المفضلة.";
        $en = $bookmarked ? "Bookmarked \"{$lesson->title_ar}\"." : "Removed bookmark for \"{$lesson->title_ar}\".";

        return $this->ok(
            'student_toggle_lesson_bookmark',
            $bookmarked ? 'تم الحفظ في المفضلة' : 'تمت الإزالة من المفضلة',
            'Bookmark Updated',
            $ar,
            $en,
            ['lesson_uuid' => $lesson->uuid, 'title_ar' => $lesson->title_ar, 'is_bookmarked' => $bookmarked],
            '/student/courses'
        );
    }

    protected function studentAddLessonNote(User $student, array $args): array
    {
        $lesson = $this->findStudentLesson($student, (string) ($args['lesson_uuid'] ?? ''));
        $content = trim((string) ($args['content'] ?? ''));
        if (! $lesson) {
            return $this->fail('student_add_lesson_note', 'لم أجد الحصة المطلوبة لحفظ الملاحظة عليها.', 'Lesson not found.');
        }
        if ($content === '') {
            return $this->fail('student_add_lesson_note', 'قولي نص الملاحظة اللي عايز تسجلها على الحصة.', 'Please provide note content.');
        }

        $note = app(StudentCourseLessonService::class)->createLessonNote($student, $lesson->uuid, [
            'content' => $content,
        ]);

        return $this->ok(
            'student_add_lesson_note',
            "ملاحظة جديدة على حصة: {$lesson->title_ar}",
            'Lesson Note Saved',
            "تم حفظ ملاحظتك على حصة «{$lesson->title_ar}» بنجاح!",
            "Saved your note on \"{$lesson->title_ar}\".",
            $note,
            '/student/courses'
        );
    }

    protected function studentListGroups(User $student): array
    {
        $groups = app(StudentGroupScheduleService::class)->listMyGroups($student);
        $items = collect($groups)->take(12)->map(static fn (array $g) => [
            'group_uuid' => $g['groupId'] ?? '',
            'enrollment_uuid' => $g['enrollmentId'] ?? '',
            'name_ar' => $g['nameAr'] ?? '',
            'subject_ar' => $g['subjectAr'] ?? '',
            'teacher_name' => $g['teacherName'] ?? '',
            'schedule_ar' => $g['scheduleAr'] ?? '',
            'center_name' => $g['centerName'] ?? '',
            'hall_name' => $g['hallName'] ?? '',
            'join_code' => $g['joinCode'] ?? '',
            'status' => $g['enrollmentStatus'] ?? '',
            'is_teacher_invite' => (bool) ($g['isTeacherInvite'] ?? false),
            'attendance_rate' => $g['attendanceRate'] ?? null,
        ])->values()->all();

        $count = count($groups);
        $names = collect($items)->take(5)->pluck('name_ar')->filter()->implode('، ');

        $ar = $count === 0 ? 'أنت غير منضم لأي مجموعة دراسية حالياً.' : "أنت منضم في {$count} مجموعة: {$names}.";
        $en = $count === 0 ? 'You have not joined any study groups yet.' : "You are in {$count} study groups.";

        return $this->ok(
            'student_list_groups',
            'مجموعاتك الدراسية',
            'My Study Groups',
            $ar,
            $en,
            ['count' => $count, 'items' => $items],
            '/student/groups'
        );
    }

    protected function studentJoinGroupByCode(User $student, array $args): array
    {
        $code = strtoupper(trim((string) ($args['join_code'] ?? '')));
        if ($code === '') {
            return $this->fail('student_join_group_by_code', 'قولي كود الانضمام للمجموعة عشان أبعت طلب الانضمام.', 'Please provide the group join code.');
        }

        $enrollment = app(TeacherRosterService::class)->studentJoinByCode($student, $code, []);
        $groupName = $enrollment->group?->name_ar ?? $code;

        return $this->ok(
            'student_join_group_by_code',
            "تم إرسال طلب الانضمام: {$groupName}",
            'Join Request Submitted',
            "تم إرسال طلب انضمامك لمجموعة «{$groupName}» بنجاح.",
            "Submitted your request to join \"{$groupName}\".",
            ['groupName' => $groupName, 'joinCode' => $code],
            '/student/groups',
            [['type' => 'refresh', 'scope' => 'student_groups']]
        );
    }

    protected function studentRespondGroupInvitation(User $student, array $args): array
    {
        $identifier = trim((string) ($args['enrollment_uuid'] ?? ''));
        $decision = strtolower(trim((string) ($args['decision'] ?? 'accept'))) === 'decline' ? 'decline' : 'accept';

        $enrollmentUuid = $identifier;
        if (! Str::isUuid($enrollmentUuid)) {
            $groups = app(StudentGroupScheduleService::class)->listMyGroups($student);
            foreach ($groups as $g) {
                if (! empty($g['isTeacherInvite']) && ($identifier === '' || str_contains((string) ($g['nameAr'] ?? ''), $identifier))) {
                    $enrollmentUuid = (string) ($g['enrollmentId'] ?? '');
                    break;
                }
            }
        }
        if (! Str::isUuid($enrollmentUuid)) {
            return $this->fail('student_respond_group_invitation', 'مفيش دعوة مجموعة معلقة بالاسم ده.', 'No matching pending group invitation found.');
        }

        $roster = app(TeacherRosterService::class);
        if ($decision === 'accept') {
            $enrollment = $roster->studentAcceptInvitation($student, $enrollmentUuid);
            $name = $enrollment->group?->name_ar ?? 'المجموعة';

            return $this->ok(
                'student_respond_group_invitation',
                "تم قبول دعوة: {$name}",
                'Invitation Accepted',
                "تم قبول الدعوة والانضمام لمجموعة «{$name}» بنجاح!",
                "Accepted invitation and joined \"{$name}\"!",
                ['enrollment_uuid' => $enrollmentUuid],
                '/student/groups',
                [['type' => 'refresh', 'scope' => 'student_groups']]
            );
        }

        $roster->studentDeclineInvitation($student, $enrollmentUuid);

        return $this->ok(
            'student_respond_group_invitation',
            'تم رفض الدعوة',
            'Invitation Declined',
            'تم رفض دعوة الانضمام للمجموعة.',
            'Declined the group invitation.',
            ['enrollment_uuid' => $enrollmentUuid],
            '/student/groups',
            [['type' => 'refresh', 'scope' => 'student_groups']]
        );
    }

    protected function studentGetSchedule(User $student): array
    {
        $schedule = app(StudentGroupScheduleService::class)->getWeeklySchedule($student);
        $classSessions = is_array($schedule['classSessions'] ?? null) ? $schedule['classSessions'] : [];
        $personalSessions = is_array($schedule['personalSessions'] ?? null) ? $schedule['personalSessions'] : [];
        $notesMap = is_array($schedule['scheduleNotes'] ?? null) ? $schedule['scheduleNotes'] : [];

        $flatNotes = [];
        foreach ($notesMap as $dayKey => $dayNotes) {
            if (! is_array($dayNotes)) {
                continue;
            }
            foreach ($dayNotes as $n) {
                $flatNotes[] = [
                    'uuid' => $n['id'] ?? '',
                    'day' => $dayKey,
                    'text' => $n['text'] ?? '',
                    'time' => $n['time'] ?? null,
                    'priority' => $n['priority'] ?? 'medium',
                    'is_done' => (bool) ($n['isDone'] ?? false),
                ];
            }
        }

        $classesCount = count($classSessions);
        $sessionsCount = count($personalSessions);
        $notesCount = count($flatNotes);

        $ar = "في جدولك الأسبوعي حالياً {$classesCount} حصة مجموعة، و{$sessionsCount} جلسة مذاكرة شخصية، و{$notesCount} ملاحظة يومية.";
        $en = "Your weekly schedule has {$classesCount} group classes, {$sessionsCount} personal study sessions, and {$notesCount} daily notes.";

        return $this->ok(
            'student_get_schedule',
            'جدولك الأسبوعي',
            'Weekly Schedule',
            $ar,
            $en,
            [
                'classes_count' => $classesCount,
                'study_sessions_count' => $sessionsCount,
                'notes_count' => $notesCount,
                'class_sessions' => array_slice($classSessions, 0, 15),
                'personal_sessions' => array_slice($personalSessions, 0, 15),
                'schedule_notes' => array_slice($flatNotes, 0, 15),
                'summary' => $schedule['summary'] ?? [],
            ],
            '/student/schedule'
        );
    }

    protected function studentCreateStudySession(User $student, array $args): array
    {
        $day = $this->normalizeDay((string) ($args['day_of_week'] ?? $args['day'] ?? 'today'));
        $subject = trim((string) ($args['subject_ar'] ?? $args['subject'] ?? 'مذاكرة عامة'));
        $title = trim((string) ($args['title_ar'] ?? $args['title'] ?? "مذاكرة {$subject}"));
        $start = trim((string) ($args['start_time'] ?? '19:00'));
        $end = trim((string) ($args['end_time'] ?? '20:30'));

        $session = app(StudentGroupScheduleService::class)->createStudySession($student, [
            'day_of_week' => $day,
            'subject_ar' => $subject,
            'title_ar' => $title,
            'start_time' => $start,
            'end_time' => $end,
            'notes' => $args['notes'] ?? null,
        ]);

        $ar = "تم إضافة جلسة مذاكرة «{$session->title_ar}» ({$session->subject_ar}) من {$session->start_time} إلى {$session->end_time} بنجاح!";
        $en = "Added study session \"{$session->title_ar}\" from {$session->start_time} to {$session->end_time}.";

        return $this->ok(
            'student_create_study_session',
            "جلسة مذاكرة: {$session->title_ar}",
            'Study Session Added',
            $ar,
            $en,
            ['uuid' => $session->uuid, 'title_ar' => $session->title_ar, 'day' => $day],
            '/student/schedule',
            [
                ['type' => 'navigate', 'path' => '/student/schedule'],
                ['type' => 'refresh', 'scope' => 'student_schedule'],
            ]
        );
    }

    protected function studentToggleStudySession(User $student, array $args): array
    {
        $session = $this->findStudentStudySession($student, (string) ($args['session_uuid'] ?? ''));
        if (! $session) {
            return $this->fail('student_toggle_study_session', 'ملقيتش جلسة المذاكرة المطلوبة في جدولك.', 'Study session not found.');
        }

        $updated = app(StudentGroupScheduleService::class)->toggleStudySession($student, $session->uuid);
        $done = (bool) $updated->is_completed;
        $ar = $done ? "عاش! تم تعليم جلسة «{$updated->title_ar}» كمكتملة." : "تم إلغاء علامة الاكتمال عن جلسة «{$updated->title_ar}».";
        $en = $done ? "Marked study session \"{$updated->title_ar}\" as completed!" : "Marked study session \"{$updated->title_ar}\" incomplete.";

        return $this->ok(
            'student_toggle_study_session',
            $done ? "تم إنجاز: {$updated->title_ar}" : "تحديث جلسة: {$updated->title_ar}",
            'Study Session Updated',
            $ar,
            $en,
            ['uuid' => $updated->uuid, 'is_completed' => $done],
            '/student/schedule',
            [['type' => 'refresh', 'scope' => 'student_schedule']]
        );
    }

    protected function studentDeleteStudySession(User $student, array $args): array
    {
        $session = $this->findStudentStudySession($student, (string) ($args['session_uuid'] ?? ''));
        if (! $session) {
            return $this->fail('student_delete_study_session', 'ملقيتش جلسة المذاكرة المطلوبة لحذفها.', 'Study session not found.');
        }

        $title = $session->title_ar;
        app(StudentGroupScheduleService::class)->deleteStudySession($student, $session->uuid);

        return $this->ok(
            'student_delete_study_session',
            "تم حذف جلسة: {$title}",
            'Study Session Deleted',
            "تم حذف جلسة المذاكرة «{$title}» من جدولك بنجاح.",
            "Deleted study session \"{$title}\".",
            ['title_ar' => $title],
            '/student/schedule',
            [['type' => 'refresh', 'scope' => 'student_schedule']]
        );
    }

    protected function studentCreateScheduleNote(User $student, array $args): array
    {
        $day = $this->normalizeDay((string) ($args['day_of_week'] ?? $args['day'] ?? 'today'));
        $text = trim((string) ($args['text'] ?? ''));
        if ($text === '') {
            return $this->fail('student_create_schedule_note', 'قولي نص الملحوظة اللي عايز تضيفها.', 'Please tell me the note text.');
        }

        $note = app(StudentGroupScheduleService::class)->createScheduleNote($student, [
            'day_of_week' => $day,
            'text' => $text,
            'time' => $args['time'] ?? null,
            'priority' => $args['priority'] ?? 'medium',
        ]);

        return $this->ok(
            'student_create_schedule_note',
            'تمت إضافة ملحوظة للجدول',
            'Schedule Note Added',
            "تم إضافة الملحوظة «{$text}» في جدولك بنجاح.",
            "Added note \"{$text}\" to your schedule.",
            $note,
            '/student/schedule',
            [
                ['type' => 'navigate', 'path' => '/student/schedule'],
                ['type' => 'refresh', 'scope' => 'student_schedule'],
            ]
        );
    }

    protected function studentToggleScheduleNote(User $student, array $args): array
    {
        $note = $this->findStudentScheduleNote($student, (string) ($args['note_uuid'] ?? ''));
        if (! $note) {
            return $this->fail('student_toggle_schedule_note', 'ملقيتش الملاحظة المطلوبة في جدولك.', 'Schedule note not found.');
        }

        $updated = app(StudentGroupScheduleService::class)->toggleScheduleNote($student, $note->uuid);
        $done = (bool) ($updated['isDone'] ?? true);
        $ar = $done ? "تم تعليم الملاحظة «{$note->text}» كمكتملة!" : "تم إعادة فتح الملاحظة «{$note->text}».";
        $en = $done ? 'Marked schedule note done.' : 'Reopened schedule note.';

        return $this->ok(
            'student_toggle_schedule_note',
            $done ? 'تم إنجاز الملاحظة' : 'تحديث الملاحظة',
            'Schedule Note Updated',
            $ar,
            $en,
            $updated,
            '/student/schedule',
            [['type' => 'refresh', 'scope' => 'student_schedule']]
        );
    }

    protected function studentDeleteScheduleNote(User $student, array $args): array
    {
        $note = $this->findStudentScheduleNote($student, (string) ($args['note_uuid'] ?? ''));
        if (! $note) {
            return $this->fail('student_delete_schedule_note', 'ملقيتش الملاحظة المطلوبة لحذفها.', 'Schedule note not found.');
        }

        $text = $note->text;
        app(StudentGroupScheduleService::class)->deleteScheduleNote($student, $note->uuid);

        return $this->ok(
            'student_delete_schedule_note',
            'تم حذف الملاحظة',
            'Schedule Note Deleted',
            "تم حذف الملاحظة «{$text}» من جدولك بنجاح.",
            "Deleted schedule note \"{$text}\".",
            ['text' => $text],
            '/student/schedule',
            [['type' => 'refresh', 'scope' => 'student_schedule']]
        );
    }

    protected function studentListExams(User $student, array $args): array
    {
        $exams = app(StudentExamTakingService::class)->listExams($student, $args['search'] ?? null);
        $items = collect($exams)->take(12)->map(static fn (array $e) => [
            'uuid' => $e['uuid'] ?? $e['id'] ?? '',
            'title_ar' => $e['titleAr'] ?? '',
            'course_title_ar' => $e['courseTitleAr'] ?? '',
            'teacher_name' => $e['teacherName'] ?? '',
            'duration_minutes' => (int) ($e['durationMinutes'] ?? 0),
            'questions_count' => (int) ($e['questionsCount'] ?? 0),
            'status' => $e['status'] ?? '',
            'submission_status' => $e['submissionStatus'] ?? 'not_started',
            'score' => $e['score'] ?? null,
            'full_mark' => (int) ($e['fullMark'] ?? 0),
            'percentage' => $e['percentage'] ?? null,
            'due_date' => $e['dueDate'] ?? null,
        ])->values()->all();

        $count = count($exams);
        $pending = collect($items)->where('submission_status', 'not_started')->count();
        $ar = $count === 0
            ? 'مفيش امتحانات متاحة ليك حالياً من معلميك.'
            : "عندك {$count} امتحان متاح، منهم {$pending} لسه ما اتعملوش.";
        $en = $count === 0 ? 'No exams available right now.' : "You have {$count} exams ({$pending} not started yet).";

        return $this->ok(
            'student_list_exams',
            'امتحاناتك ودرجاتك',
            'Your Exams & Scores',
            $ar,
            $en,
            ['count' => $count, 'pending_count' => $pending, 'items' => $items],
            '/student/exam'
        );
    }

    protected function studentGetMistakeBank(User $student): array
    {
        $bank = app(StudentExamTakingService::class)->getMistakeBank($student);
        $mistakes = is_array($bank['mistakes'] ?? null) ? $bank['mistakes'] : (is_array($bank) ? $bank : []);
        $items = collect($mistakes)->take(10)->map(static fn ($m) => is_array($m) ? [
            'question_ar' => $m['questionAr'] ?? $m['question_ar'] ?? $m['question'] ?? '',
            'subject_ar' => $m['subjectAr'] ?? $m['courseTitleAr'] ?? '',
            'correct_answer' => $m['correctAnswer'] ?? $m['correctOption'] ?? '',
            'student_answer' => $m['studentAnswer'] ?? $m['selectedOption'] ?? '',
        ] : [])->filter(fn ($x) => ! empty($x['question_ar']))->values()->all();

        $count = count($items);
        $ar = $count === 0 ? 'ممتاز! مفيش أخطاء مسجلة في بنك الأخطاء بتاعك حالياً.' : "عندك {$count} سؤال في بنك الأخطاء — أقدر أشرحلك أي واحد فيهم دلوقتي!";
        $en = $count === 0 ? 'Awesome! Your mistake bank is empty.' : "Found {$count} questions in your mistake bank.";

        return $this->ok(
            'student_get_mistake_bank',
            'بنك الأخطاء ونقاط الضعف',
            'Mistake Bank & Weak Areas',
            $ar,
            $en,
            ['count' => $count, 'mistakes' => $items],
            '/student/weak-areas'
        );
    }

    protected function studentListHomeworks(User $student): array
    {
        $list = app(StudentHomeworkService::class)->listHomeworks($student);
        $items = collect($list)->take(12)->map(static fn (array $h) => [
            'uuid' => $h['uuid'] ?? $h['id'] ?? '',
            'title_ar' => $h['titleAr'] ?? '',
            'course_title_ar' => $h['courseTitleAr'] ?? '',
            'teacher_name' => $h['teacherName'] ?? '',
            'due_date' => $h['dueDate'] ?? null,
            'is_overdue' => (bool) ($h['isOverdue'] ?? false),
            'status' => $h['submissionStatus'] ?? $h['status'] ?? 'not_submitted',
            'grade' => $h['grade'] ?? null,
            'max_grade' => (int) ($h['maxGrade'] ?? 0),
        ])->values()->all();

        $count = count($list);
        $notSubmitted = collect($items)->where('status', 'not_submitted')->count();
        $ar = $count === 0 ? 'مفيش واجبات منزلية مطلوبة منك حالياً.' : "عندك {$count} واجب، منهم {$notSubmitted} لسه ما اتسلموش.";
        $en = $count === 0 ? 'No homeworks assigned right now.' : "You have {$count} homeworks ({$notSubmitted} pending).";

        return $this->ok(
            'student_list_homeworks',
            'واجباتك المنزلية',
            'Your Homeworks',
            $ar,
            $en,
            ['count' => $count, 'pending_count' => $notSubmitted, 'items' => $items],
            '/student/homework'
        );
    }

    protected function studentGetAttendance(User $student): array
    {
        $data = app(StudentGroupScheduleService::class)->getAttendanceAndBarcode($student);
        $summary = $data['summary'] ?? [];
        $rate = (int) ($summary['overallRate'] ?? $data['overallRate'] ?? 100);
        $present = (int) ($summary['presentCount'] ?? $data['presentCount'] ?? 0);
        $late = (int) ($summary['lateCount'] ?? $data['lateCount'] ?? 0);
        $absent = (int) ($summary['absentCount'] ?? $data['absentCount'] ?? 0);
        $barcode = (string) ($data['primaryBarcode'] ?? $data['studentCode'] ?? $student->student_code ?? '');

        $ar = "نسبة حضورك الإجمالية {$rate}% (حضرت {$present} حصة، تأخير {$late}، غياب {$absent})، وكود الطالب بتاعك هو {$barcode}.";
        $en = "Your overall attendance rate is {$rate}% (present: {$present}, late: {$late}, absent: {$absent}). Student code: {$barcode}.";

        return $this->ok(
            'student_get_attendance',
            'سجل الحضور وكود الطالب',
            'Attendance & Student Code',
            $ar,
            $en,
            [
                'overall_rate' => $rate,
                'present_count' => $present,
                'late_count' => $late,
                'absent_count' => $absent,
                'student_barcode' => $barcode,
            ],
            '/student/groups'
        );
    }

    protected function studentListMinistryCurricula(User $student, array $args): array
    {
        $res = app(StudentMinistryService::class)->listCurricula($student, null, $args['search'] ?? null);
        $rawItems = is_array($res['items'] ?? null) ? $res['items'] : (is_array($res) ? $res : []);
        $items = collect($rawItems)->take(12)->map(static fn (array $c) => [
            'code' => $c['code'] ?? '',
            'title_ar' => $c['titleAr'] ?? '',
            'subject_ar' => $c['subjectAr'] ?? '',
            'grade_ar' => $c['gradeAr'] ?? '',
            'units_count' => (int) ($c['unitsCount'] ?? count($c['units'] ?? [])),
            'progress_percent' => (int) ($c['progressPercent'] ?? 0),
        ])->values()->all();

        $count = count($items);
        $titles = collect($items)->take(5)->pluck('subject_ar')->filter()->implode('، ');
        $ar = $count === 0 ? 'ملقيتش مناهج وزارة مطابقة للبحث ده.' : "متاح ليك {$count} منهج وزاري رسمي: {$titles}.";
        $en = "Found {$count} official Ministry curricula.";

        return $this->ok(
            'student_list_ministry_curricula',
            'مناهج وزارة التربية والتعليم',
            'Ministry of Education Curricula',
            $ar,
            $en,
            ['count' => $count, 'items' => $items],
            '/student/courses'
        );
    }

    protected function studentToggleMinistryUnit(User $student, array $args): array
    {
        $rawCode = trim((string) ($args['curriculum_code'] ?? ''));
        $unitIndex = max(0, (int) ($args['unit_index'] ?? 0));
        $svc = app(StudentMinistryService::class);
        $curriculaRes = $svc->listCurricula($student, null, $rawCode !== '' ? $rawCode : null);
        $list = is_array($curriculaRes['items'] ?? null) ? $curriculaRes['items'] : [];

        $code = $rawCode;
        foreach ($list as $c) {
            if (($c['code'] ?? '') === $rawCode || ($rawCode !== '' && (str_contains((string) ($c['subjectAr'] ?? ''), $rawCode) || str_contains((string) ($c['titleAr'] ?? ''), $rawCode)))) {
                $code = (string) ($c['code'] ?? $rawCode);
                break;
            }
        }
        if ($code === '') {
            return $this->fail('student_toggle_ministry_unit', 'حدد المادة أو كود المنهج الوزاري ورقم الوحدة.', 'Please specify the curriculum and unit.');
        }

        $updated = $svc->toggleUnitCompletion($student, $code, $unitIndex);
        $unitNum = $unitIndex + 1;
        $ar = "تم تحديث حالة الوحدة رقم {$unitNum} في المنهج الوزاري بنجاح!";
        $en = "Updated unit #{$unitNum} progress successfully!";

        return $this->ok(
            'student_toggle_ministry_unit',
            "تحديث الوحدة {$unitNum}",
            'Ministry Unit Updated',
            $ar,
            $en,
            $updated,
            '/student/courses',
            [['type' => 'refresh', 'scope' => 'student_courses']]
        );
    }

    protected function studentListAiCourses(User $student): array
    {
        $svc = app(StudentConvertedLectureService::class);
        $courses = $svc->listCourses($student);
        $lectures = $svc->list($student);
        $cCount = count($courses);
        $lCount = count($lectures);
        $titles = collect($courses)->take(5)->pluck('titleAr')->filter()->implode('، ');

        $ar = $cCount === 0 && $lCount === 0
            ? 'لسه معندكش مقررات شخصية أو محاضرات محولة. قولي أعملك مقرر شخصي أو أفتحلك صفحة تحويل المحاضرة الذكية!'
            : "عندك {$cCount} مقرر شخصي".($titles !== '' ? " ({$titles})" : '')." و{$lCount} محاضرة محولة بالذكاء الاصطناعي.";
        $en = "You have {$cCount} personal AI courses and {$lCount} converted lectures.";

        return $this->ok(
            'student_list_ai_courses',
            'مقرراتك الشخصية والمحاضرات المحولة',
            'Personal AI Courses & Lectures',
            $ar,
            $en,
            [
                'ai_courses' => array_slice($courses, 0, 12),
                'converted_lectures_count' => $lCount,
            ],
            '/student/converted-lectures'
        );
    }

    protected function studentCreateAiCourse(User $student, array $args): array
    {
        $titleAr = trim((string) ($args['title_ar'] ?? $args['title'] ?? ''));
        $subjectAr = trim((string) ($args['subject_ar'] ?? $args['subject'] ?? ''));
        if ($titleAr === '' && $subjectAr !== '') {
            $titleAr = "مقرر {$subjectAr}";
        }
        if ($titleAr === '') {
            return $this->fail('student_create_ai_course', 'قولي اسم المقرر أو المادة عشان أنشئهولك فوراً.', 'Please tell me the course or subject title.');
        }

        $course = app(StudentConvertedLectureService::class)->createCourse($student, [
            'title_ar' => $titleAr,
            'subject_ar' => $subjectAr !== '' ? $subjectAr : $titleAr,
            'description_ar' => isset($args['description_ar']) ? trim((string) $args['description_ar']) : null,
        ]);

        return $this->ok(
            'student_create_ai_course',
            "تم إنشاء المقرر: {$course['titleAr']}",
            "Course Created: {$course['titleAr']}",
            "تم إنشاء مقرر «{$course['titleAr']}» في مقرراتك الذكية بنجاح!",
            "Created personal course \"{$course['titleAr']}\" successfully!",
            $course,
            '/student/converted-lectures',
            [
                ['type' => 'navigate', 'path' => '/student/converted-lectures'],
                ['type' => 'refresh', 'scope' => 'student_ai_courses'],
            ]
        );
    }

    protected function studentDeleteAiCourse(User $student, array $args): array
    {
        $course = $this->findStudentAiCourse($student, (string) ($args['course_uuid'] ?? ''));
        if (! $course) {
            return $this->fail('student_delete_ai_course', 'ملقيتش المقرر الشخصي المطلوب حذفه.', 'Personal AI course not found.');
        }

        $title = $course->title_ar;
        app(StudentConvertedLectureService::class)->deleteCourse($student, $course->uuid);

        return $this->ok(
            'student_delete_ai_course',
            "تم حذف المقرر: {$title}",
            'Personal Course Deleted',
            "تم حذف المقرر الشخصي «{$title}» بنجاح.",
            "Deleted personal course \"{$title}\".",
            ['title_ar' => $title],
            '/student/converted-lectures',
            [['type' => 'refresh', 'scope' => 'student_ai_courses']]
        );
    }

    protected function studentGetRevisionPlan(User $student): array
    {
        $hub = app(StudentDashboardService::class)->getRevisionHub($student);
        $ar = 'جهزتلك خطة المراجعة الذكية وأولويات المذاكرة بتاعتك بناءً على مستواك الحالي.';
        $en = 'Loaded your Smart Revision hub and study priorities.';

        return $this->ok(
            'student_get_revision_plan',
            'خطة المراجعة الذكية',
            'Smart Revision Plan',
            $ar,
            $en,
            is_array($hub) ? $hub : [],
            '/student/revision'
        );
    }

    protected function studentGetGamificationAndLeagues(User $student): array
    {
        $svc = app(StudentGamificationService::class);
        $summary = $svc->getGamificationSummary($student);
        $leagues = $svc->listLeagues($student);

        $xp = (int) ($summary['totalXp'] ?? 0);
        $level = (int) ($summary['level'] ?? 1);
        $rankTitle = (string) ($summary['levelTitleAr'] ?? 'طالب طموح');
        $streak = (int) ($summary['streakDays'] ?? 0);
        $badgesUnlocked = (int) ($summary['unlockedBadgesCount'] ?? 0);
        $leaguesCount = count($leagues);

        $ar = "مستواك الحالي {$level} ({$rankTitle}) برصيد {$xp} نقطة XP، وسلسلة التزام {$streak} يوم، وفتحت {$badgesUnlocked} أوسمة، ومشترك في {$leaguesCount} دوري.";
        $en = "Level {$level} with {$xp} XP, {$streak}-day streak, {$badgesUnlocked} badges unlocked, and {$leaguesCount} active leagues.";

        return $this->ok(
            'student_get_gamification_and_leagues',
            'نقاطك وإنجازاتك والدوري',
            'XP, Badges & Leagues',
            $ar,
            $en,
            [
                'total_xp' => $xp,
                'level' => $level,
                'level_title_ar' => $rankTitle,
                'streak_days' => $streak,
                'unlocked_badges' => $badgesUnlocked,
                'leagues' => array_slice($leagues, 0, 6),
            ],
            '/student/gamification'
        );
    }

    protected function studentGetCertificates(User $student): array
    {
        $svc = app(StudentGamificationService::class);
        $certs = $svc->listCertificates($student);
        $count = count($certs);
        $ar = $count === 0
            ? 'لسه معندكش شهادات صادرة حالياً — أول ما تكمل مقرر أو تجيب درجة مميزة بتقدر تستخرج شهادتك المعتمدة بكود QR.'
            : "مبروك! عندك {$count} شهادة معتمدة جاهزة في صفحة الشهادات.";
        $en = $count === 0 ? 'No certificates earned yet.' : "You have {$count} verified certificates.";

        return $this->ok(
            'student_get_certificates',
            'شهاداتك المعتمدة',
            'Your Certificates',
            $ar,
            $en,
            ['count' => $count, 'certificates' => array_slice($certs, 0, 10)],
            '/student/certificates'
        );
    }

    protected function studentGetBillingAndCredits(User $student): array
    {
        $svc = app(StudentBillingService::class);
        $tier = $svc->resolveActivePlanTier($student);
        $overview = $svc->getBillingOverview($student);
        $credits = (int) ($overview['aiCredits']['balance'] ?? $overview['credits']['balance'] ?? $overview['creditsBalance'] ?? 0);

        $ar = "باقتك الحالية هي {$tier->labelAr()}، ورصيدك المتاح من كريدت الذكاء الاصطناعي هو {$credits}.";
        $en = "Your active plan is {$tier->labelEn()} with {$credits} AI credits remaining.";

        return $this->ok(
            'student_get_billing_and_credits',
            'باقتك ورصيد الذكاء الاصطناعي',
            'Subscription & AI Credits',
            $ar,
            $en,
            [
                'plan_tier' => $tier->value,
                'plan_name_ar' => $tier->labelAr(),
                'ai_credits' => $credits,
                'active_subscription' => $overview['activeSubscription'] ?? null,
            ],
            '/student/billing'
        );
    }

    protected function studentUpdateProfile(User $student, array $args): array
    {
        $payload = [];
        foreach (['name', 'phone', 'parent_phone', 'grade_ar', 'track_ar', 'school_name', 'center_name', 'governorate', 'target_goal', 'nickname'] as $field) {
            if (isset($args[$field]) && trim((string) $args[$field]) !== '') {
                $payload[$field] = trim((string) $args[$field]);
            }
        }
        if (isset($args['daily_study_goal_minutes']) && is_numeric($args['daily_study_goal_minutes'])) {
            $payload['daily_study_goal_minutes'] = max(15, min(720, (int) $args['daily_study_goal_minutes']));
        }

        if (empty($payload)) {
            return $this->fail('student_update_profile', 'حدد البيان اللي عايز تعدله (الاسم، الصف، الشعبة، المدرسة، الهاتف، أو هدف المذاكرة).', 'Specify what profile field you want to update.');
        }

        app(StudentProfileService::class)->updateProfile($student, $payload);

        $detailAr = isset($payload['name'])
            ? "تم تغيير اسمك إلى «{$payload['name']}» بنجاح."
            : (isset($payload['grade_ar'])
                ? "تم تحديث الصف الدراسي إلى «{$payload['grade_ar']}» بنجاح."
                : (isset($payload['daily_study_goal_minutes'])
                    ? "تم تحديث هدف المذاكرة اليومي إلى {$payload['daily_study_goal_minutes']} دقيقة بنجاح."
                    : 'تم تحديث بيانات حسابك بنجاح.'));

        return $this->ok(
            'student_update_profile',
            'تم تحديث حسابك',
            'Profile Updated',
            $detailAr,
            'Your profile has been updated.',
            $payload,
            '/student/settings',
            [
                ['type' => 'refresh_user'],
                ['type' => 'refresh', 'scope' => 'student_profile'],
            ]
        );
    }

    protected function studentLeaveGroup(User $student, array $args): array
    {
        $identifier = trim((string) ($args['group_uuid'] ?? ''));
        $groupUuid = $identifier;
        if (! Str::isUuid($groupUuid)) {
            $groups = app(StudentGroupScheduleService::class)->listMyGroups($student);
            foreach ($groups as $g) {
                if ($identifier !== '' && str_contains((string) ($g['nameAr'] ?? ''), $identifier)) {
                    $groupUuid = (string) ($g['groupId'] ?? '');
                    break;
                }
            }
        }
        if (! Str::isUuid($groupUuid)) {
            return $this->fail('student_leave_group', 'لم أجد المجموعة المطلوبة.', 'Could not find that study group.');
        }

        app(StudentGroupScheduleService::class)->leaveGroup($student, $groupUuid);

        return $this->ok(
            'student_leave_group',
            'تم مغادرة المجموعة',
            'Left Study Group',
            'تم مغادرة المجموعة الدراسية بنجاح.',
            'You have left the study group.',
            ['groupUuid' => $groupUuid],
            '/student/groups',
            [['type' => 'refresh', 'scope' => 'student_groups']]
        );
    }

    /* ----------------------------------------------------------------- */
    /* Center Tools */
    /* ----------------------------------------------------------------- */

    protected function centerDashboardSummary(User $center): array
    {
        $snap = $this->catalog->buildLiveSnapshot($center);
        app(CenterDashboardService::class)->getDashboard($center);
        $ar = "السنتر فيه حالياً {$snap['branches_count']} فرع، و{$snap['rooms_count']} قاعة، و{$snap['groups_count']} مجموعة دراسية.";
        $en = "Your center currently has {$snap['branches_count']} branches, {$snap['rooms_count']} halls, and {$snap['groups_count']} study groups.";

        return $this->ok('center_get_dashboard_summary', 'ملخص لوحة السنتر', 'Center Summary', $ar, $en, $snap, '/center/dashboard');
    }

    protected function centerListBranches(User $center): array
    {
        $branches = app(CenterBranchService::class)->listBranches($center);
        $count = count($branches);
        $names = collect($branches)->take(5)->pluck('nameAr')->implode('، ');
        $ar = $count === 0 ? 'مفيش فروع مسجلة حالياً.' : "فروع السنتر ({$count}): {$names}.";
        $en = $count === 0 ? 'No branches yet.' : "Center has {$count} branches.";

        return $this->ok('center_list_branches', 'فروع السنتر', 'Center Branches', $ar, $en, ['count' => $count], '/center/halls');
    }

    protected function centerCreateBranch(User $center, array $args): array
    {
        $tier = $this->centerBillingService->resolveActivePlanTier($center);
        $limit = $tier->maxBranches();
        if ($limit !== null && $this->centerBillingService->getResourceUsageCount($center, 'branches') >= $limit) {
            return $this->fail(
                'center_create_branch',
                "وصلت للحد الأقصى للفروع ({$limit}) في باقتك ({$tier->labelAr()}).",
                "You reached the branch limit ({$limit}) on {$tier->labelEn()}.",
                '/center/billing'
            );
        }

        $branch = app(CenterBranchService::class)->createBranch($center, [
            'name_ar' => $args['name_ar'] ?? 'فرع جديد',
            'address_ar' => $args['address_ar'] ?? null,
            'phone' => $args['phone'] ?? null,
            'manager_name_ar' => $args['manager_name_ar'] ?? null,
        ]);

        return $this->ok(
            'center_create_branch',
            "تم إنشاء الفرع: {$branch['nameAr']}",
            'Branch Created',
            "تم إنشاء فرع «{$branch['nameAr']}» بنجاح.",
            "Created branch \"{$branch['nameAr']}\" successfully.",
            $branch,
            '/center/halls',
            [
                ['type' => 'navigate', 'path' => '/center/halls'],
                ['type' => 'refresh', 'scope' => 'center_halls'],
            ]
        );
    }

    protected function centerDeleteBranch(User $center, array $args): array
    {
        $identifier = trim((string) ($args['branch_uuid'] ?? ''));
        $branch = Str::isUuid($identifier)
            ? CenterBranch::forCenter($center->id)->where('uuid', $identifier)->first()
            : CenterBranch::forCenter($center->id)->where('name_ar', 'like', "%{$identifier}%")->first();

        if (! $branch) {
            return $this->fail('center_delete_branch', 'لم أجد الفرع المطلوب.', 'Branch not found.');
        }

        $name = $branch->name_ar;
        app(CenterBranchService::class)->deleteBranch($center, $branch->uuid);

        return $this->ok(
            'center_delete_branch',
            "تم حذف الفرع: {$name}",
            'Branch Deleted',
            "تم حذف فرع «{$name}» بنجاح.",
            "Deleted branch \"{$name}\".",
            ['name_ar' => $name],
            '/center/halls',
            [
                ['type' => 'navigate', 'path' => '/center/halls'],
                ['type' => 'refresh', 'scope' => 'center_halls'],
            ]
        );
    }

    protected function centerListRooms(User $center): array
    {
        $rooms = app(CenterRoomService::class)->listRooms($center);
        $count = count($rooms);
        $names = collect($rooms)->take(5)->pluck('nameAr')->implode('، ');
        $ar = $count === 0 ? 'مفيش قاعات مسجلة حالياً.' : "القاعات المتاحة ({$count}): {$names}.";
        $en = $count === 0 ? 'No halls yet.' : "Center has {$count} halls.";

        return $this->ok('center_list_rooms', 'قاعات السنتر', 'Center Halls', $ar, $en, ['count' => $count], '/center/halls');
    }

    protected function centerCreateRoom(User $center, array $args): array
    {
        $tier = $this->centerBillingService->resolveActivePlanTier($center);
        $limit = $tier->maxRooms();
        if ($limit !== null && $this->centerBillingService->getResourceUsageCount($center, 'rooms') >= $limit) {
            return $this->fail(
                'center_create_room',
                "وصلت للحد الأقصى للقاعات ({$limit}) في باقتك ({$tier->labelAr()}).",
                "You reached the hall limit ({$limit}) on {$tier->labelEn()}.",
                '/center/billing'
            );
        }

        $room = app(CenterRoomService::class)->createRoom($center, [
            'name_ar' => $args['name_ar'] ?? 'قاعة جديدة',
            'capacity' => isset($args['capacity']) ? (int) $args['capacity'] : 40,
            'floor' => $args['floor'] ?? 'الطابق الأول',
            'branch_id' => $args['branch_uuid'] ?? null,
        ]);

        return $this->ok(
            'center_create_room',
            "تم إنشاء القاعة: {$room['nameAr']}",
            'Hall Created',
            "تم إنشاء قاعة «{$room['nameAr']}» بسعة {$room['capacity']} طالب بنجاح!",
            "Created hall \"{$room['nameAr']}\" with capacity {$room['capacity']}.",
            $room,
            '/center/halls',
            [
                ['type' => 'navigate', 'path' => '/center/halls'],
                ['type' => 'refresh', 'scope' => 'center_halls'],
            ]
        );
    }

    protected function centerCreateTask(User $center, array $args): array
    {
        $title = trim((string) ($args['title_ar'] ?? ''));
        if ($title === '') {
            return $this->fail('center_create_task', 'محتاج عنوان المهمة الإدارية.', 'Please provide the task title.');
        }

        $task = app(CenterSettingsService::class)->createTask($center, [
            'title_ar' => $title,
            'assignee_name' => $args['assignee_name'] ?? 'إدارة السنتر',
            'deadline_label' => $args['deadline_label'] ?? null,
        ]);

        return $this->ok(
            'center_create_task',
            "تمت إضافة المهمة: {$title}",
            'Task Created',
            "تم إضافة المهمة الإدارية «{$title}» بنجاح.",
            "Added center task \"{$title}\".",
            $task,
            '/center/settings',
            [['type' => 'refresh', 'scope' => 'center_tasks']]
        );
    }

    protected function centerCreateAnnouncement(User $center, array $args): array
    {
        $title = trim((string) ($args['title_ar'] ?? 'تعميم إداري'));
        $content = trim((string) ($args['content_ar'] ?? ''));
        if ($content === '') {
            return $this->fail('center_create_announcement', 'محتاج محتوى التعميم أو الإعلان.', 'Please provide the announcement content.');
        }

        $ann = app(CenterSettingsService::class)->createAnnouncement($center, [
            'title_ar' => $title,
            'content_ar' => $content,
        ]);

        return $this->ok(
            'center_create_announcement',
            "تم نشر التعميم: {$title}",
            'Memo Published',
            "تم نشر الإعلان الداخلي «{$title}» بنجاح.",
            "Published internal memo \"{$title}\".",
            $ann,
            '/center/settings'
        );
    }

    protected function centerListGroups(User $center, array $args): array
    {
        $groups = app(CenterGroupService::class)->listGroups($center, ['search' => $args['search'] ?? null]);
        $items = collect($groups)->take(12)->map(static fn (array $g) => [
            'uuid' => $g['id'] ?? $g['uuid'] ?? '',
            'name_ar' => $g['nameAr'] ?? '',
            'subject_ar' => $g['subjectAr'] ?? '',
            'teacher_name' => $g['teacherName'] ?? '',
            'enrolled_count' => (int) ($g['enrolledCount'] ?? 0),
            'join_code' => $g['joinCode'] ?? '',
        ])->values()->all();

        $count = count($groups);
        $ar = $count === 0 ? 'مفيش مجموعات دراسية مسجلة في السنتر حالياً.' : "عندك {$count} مجموعة دراسية مسجلة في السنتر.";
        $en = $count === 0 ? 'No study groups in this center yet.' : "Center has {$count} study groups.";

        return $this->ok('center_list_groups', 'مجموعات السنتر', 'Center Groups', $ar, $en, ['count' => $count, 'items' => $items], '/center/groups');
    }

    protected function centerListTeachers(User $center): array
    {
        $teachers = app(CenterTeacherService::class)->listTeachers($center);
        $items = collect($teachers)->take(12)->map(static fn (array $t) => [
            'uuid' => $t['id'] ?? $t['uuid'] ?? '',
            'name_ar' => $t['nameAr'] ?? '',
            'subject_ar' => $t['subjectAr'] ?? '',
            'status' => $t['status'] ?? '',
        ])->values()->all();

        $count = count($teachers);
        $ar = $count === 0 ? 'مفيش معلمين مرتبطين بالسنتر حالياً.' : "عندك {$count} معلم في شبكة السنتر.";
        $en = "Center has {$count} affiliated teachers.";

        return $this->ok('center_list_teachers', 'معلمو السنتر', 'Center Teachers', $ar, $en, ['count' => $count, 'items' => $items], '/center/operations');
    }

    protected function centerGetFinancials(User $center): array
    {
        $overview = app(CenterFinancialService::class)->getOverview($center);
        $ar = 'تم جلب الملخص المالي للسنتر ومستحقات الطلاب وتسويات المعلمين.';
        $en = 'Loaded educational center financial overview.';

        return $this->ok('center_get_financials', 'المالية والتسويات', 'Center Financials', $ar, $en, is_array($overview) ? $overview : [], '/center/operations');
    }

    /* ----------------------------------------------------------------- */
    /* Parent Tools */
    /* ----------------------------------------------------------------- */

    protected function parentGetOverview(User $parent): array
    {
        $overview = app(ParentPortalService::class)->getOverview($parent, false);
        $children = $overview['children'] ?? [];
        $count = count($children);
        $names = collect($children)->pluck('name')->implode('، ');

        $ar = $count === 0 ? 'لم يتم ربط أي أبناء بحسابك بعد.' : "الأبناء المرتبطين بحسابك ({$count}): {$names}.";
        $en = $count === 0 ? 'No linked children yet.' : "Linked children ({$count}): {$names}.";

        return $this->ok('parent_get_overview', 'ملخص الأبناء', 'Children Overview', $ar, $en, ['count' => $count], '/parent/dashboard');
    }

    protected function parentGetChildReport(User $parent, array $args): array
    {
        $childId = $this->resolveParentChildId($parent, $args['student_id'] ?? null);
        if ($childId === null) {
            return $this->fail('parent_get_child_report', 'لم أجد ابناً مرتبطاً بهذا الحساب.', 'No linked child found on your account.');
        }

        $report = app(ParentPortalService::class)->getChildDashboard($parent, $childId);
        $childName = $report['student']['name'] ?? 'الطالب';
        $attendanceRate = $report['kpis']['attendanceRate'] ?? $report['attendanceRate'] ?? null;
        $avgExam = $report['kpis']['avgExamScore'] ?? $report['avgExamScore'] ?? null;

        $partsAr = ["تقرير {$childName} جاهز"];
        if ($attendanceRate !== null) {
            $partsAr[] = "نسبة الحضور {$attendanceRate}%";
        }
        if ($avgExam !== null) {
            $partsAr[] = "متوسط درجات الامتحانات {$avgExam}%";
        }
        $ar = implode(' — ', $partsAr).'.';
        $en = "Report for {$childName} loaded successfully.";

        return $this->ok('parent_get_child_report', "تقرير {$childName}", "Child Report: {$childName}", $ar, $en, ['studentId' => $childId], '/parent/dashboard');
    }

    protected function parentCreateInquiry(User $parent, array $args): array
    {
        $childId = $this->resolveParentChildId($parent, $args['student_id'] ?? null);
        if ($childId === null) {
            return $this->fail('parent_create_inquiry', 'يرجى ربط حساب ابنك أولاً لإرسال استفسار.', 'Please link a child account first.');
        }

        $message = trim((string) ($args['message'] ?? ''));
        if ($message === '') {
            return $this->fail('parent_create_inquiry', 'محتاج نص الاستفسار لإرساله.', 'Please provide the inquiry message.');
        }

        $inquiry = app(ParentPortalService::class)->createInquiry($parent, [
            'student_id' => $childId,
            'subject' => trim((string) ($args['subject'] ?? 'استفسار ولي أمر')),
            'message' => $message,
        ]);

        return $this->ok(
            'parent_create_inquiry',
            'تم إرسال الاستفسار',
            'Inquiry Sent',
            'تم إرسال استفسارك بنجاح وسيتم الرد عليه قريباً.',
            'Your inquiry has been sent successfully.',
            $inquiry,
            '/parent/dashboard'
        );
    }

    protected function parentListInquiries(User $parent): array
    {
        $res = app(ParentPortalService::class)->listInquiries($parent, null, 10);
        $items = is_array($res['items'] ?? null) ? array_slice($res['items'], 0, 10) : [];
        $count = count($items);
        $ar = $count === 0 ? 'مفيش استفسارات سابقة مسجلة حالياً.' : "عندك {$count} استفسارات مسجلة مع المعلمين والسناتر.";
        $en = "You have {$count} inquiries.";

        return $this->ok('parent_list_inquiries', 'استفساراتك السابقة', 'Your Inquiries', $ar, $en, ['count' => $count, 'items' => $items], '/parent/dashboard');
    }

    /* ----------------------------------------------------------------- */
    /* Admin Tools */
    /* ----------------------------------------------------------------- */

    protected function adminDashboardSummary(): array
    {
        $overview = app(AdminDashboardService::class)->getOverview(false);
        $kpis = $overview['kpis'] ?? [];
        $users = (int) ($kpis['totalUsers'] ?? DB::table('users')->whereNull('deleted_at')->count());
        $courses = (int) ($kpis['totalCourses'] ?? DB::table('courses')->whereNull('deleted_at')->count());

        $ar = "إجمالي المستخدمين على منصة متفوّق {$users} مستخدم، وإجمالي المقررات {$courses} مقرر.";
        $en = "Motafawweq currently has {$users} total users and {$courses} courses.";

        return $this->ok('admin_get_dashboard_summary', 'ملخص إدارة المنصة', 'Platform Executive Summary', $ar, $en, ['totalUsers' => $users, 'totalCourses' => $courses], '/admin/dashboard');
    }

    protected function adminListPendingVerifications(): array
    {
        $queue = app(AdminUserService::class)->listVerificationQueue('pending');
        $items = is_array($queue['items'] ?? null) ? array_slice($queue['items'], 0, 10) : (is_array($queue) ? array_slice($queue, 0, 10) : []);
        $count = count($items);
        $ar = $count === 0 ? 'مفيش طلبات توثيق حسابات معلقة حالياً.' : "فيه {$count} طلب توثيق معلق في انتظار مراجعة الإدارة.";
        $en = $count === 0 ? 'No pending account verifications.' : "{$count} pending verification requests.";

        return $this->ok('admin_list_pending_verifications', 'طلبات التوثيق المعلقة', 'Pending Verifications', $ar, $en, ['count' => $count, 'items' => $items], '/admin/dashboard?tab=users');
    }

    protected function adminCreateAnnouncement(User $admin, array $args): array
    {
        $title = trim((string) ($args['title_ar'] ?? 'إعلان هام من إدارة منصة متفوّق'));
        $content = trim((string) ($args['content_ar'] ?? ''));
        if ($content === '') {
            return $this->fail('admin_create_announcement', 'محتاج نص الإعلان العام لنشره.', 'Please provide the announcement content.');
        }

        $ann = app(AdminAnnouncementService::class)->create($admin, [
            'title_ar' => $title,
            'content_ar' => $content,
            'audience' => $args['audience'] ?? 'all',
            'priority' => $args['priority'] ?? 'normal',
            'is_active' => true,
        ]);

        return $this->ok(
            'admin_create_announcement',
            "تم نشر الإعلان: {$title}",
            'Announcement Published',
            "تم نشر الإعلان العام «{$title}» على المنصة بنجاح!",
            "Published platform announcement \"{$title}\" successfully.",
            $ann,
            '/admin/dashboard?tab=announcements',
            [['type' => 'refresh', 'scope' => 'admin_announcements']]
        );
    }

    protected function adminDeleteAnnouncement(User $admin, array $args): array
    {
        $identifier = trim((string) ($args['announcement_uuid'] ?? ''));
        $ann = Str::isUuid($identifier)
            ? PlatformAnnouncement::where('uuid', $identifier)->first()
            : PlatformAnnouncement::where('title_ar', 'like', "%{$identifier}%")->latest('id')->first();

        if (! $ann) {
            return $this->fail('admin_delete_announcement', 'لم أجد الإعلان المطلوب حذفه.', 'Announcement not found.');
        }

        $title = $ann->title_ar;
        app(AdminAnnouncementService::class)->delete($admin, $ann->uuid);

        return $this->ok(
            'admin_delete_announcement',
            "تم حذف الإعلان: {$title}",
            'Announcement Deleted',
            "تم حذف الإعلان «{$title}» بنجاح.",
            "Deleted announcement \"{$title}\".",
            ['title_ar' => $title],
            '/admin/dashboard?tab=announcements',
            [['type' => 'refresh', 'scope' => 'admin_announcements']]
        );
    }

    /* ----------------------------------------------------------------- */
    /* Lookup & Formatting Helpers */
    /* ----------------------------------------------------------------- */

    protected function findTeacherCourse(User $teacher, string $identifier): ?Course
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }
        if (Str::isUuid($clean)) {
            return Course::where('teacher_id', $teacher->id)->where('uuid', $clean)->first();
        }

        return Course::where('teacher_id', $teacher->id)
            ->where(function ($q) use ($clean): void {
                $q->where('title_ar', 'like', "%{$clean}%")
                    ->orWhere('title_en', 'like', "%{$clean}%")
                    ->orWhere('subject_ar', 'like', "%{$clean}%");
            })
            ->latest('created_at')
            ->first();
    }

    protected function findTeacherGroup(User $teacher, string $identifier): ?StudyGroup
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }
        if (Str::isUuid($clean)) {
            return StudyGroup::where('teacher_id', $teacher->id)->where('uuid', $clean)->first();
        }

        return StudyGroup::where('teacher_id', $teacher->id)
            ->where(function ($q) use ($clean): void {
                $q->where('name_ar', 'like', "%{$clean}%")
                    ->orWhere('name_en', 'like', "%{$clean}%")
                    ->orWhere('join_code', strtoupper($clean));
            })
            ->latest('created_at')
            ->first();
    }

    protected function resolveParentChildId(User $parent, mixed $raw): ?int
    {
        $children = $parent->children()
            ->where('users.role', UserRole::STUDENT->value)
            ->get(['users.id', 'users.name']);
        if ($children->isEmpty()) {
            return null;
        }
        if (is_numeric($raw)) {
            $found = $children->firstWhere('id', (int) $raw);
            if ($found) {
                return (int) $found->id;
            }
        }
        if (is_string($raw) && trim($raw) !== '') {
            $q = trim($raw);
            $found = $children->first(fn ($c) => str_contains((string) $c->name, $q));
            if ($found) {
                return (int) $found->id;
            }
        }

        return (int) $children->first()->id;
    }

    protected function resolveStudentCourseUuid(User $student, string $identifier): ?string
    {
        $clean = trim($identifier);
        if ($clean !== '' && Str::isUuid($clean)) {
            return $clean;
        }
        $courses = app(StudentCourseLessonService::class)->listCourses($student, $clean !== '' ? $clean : null);
        if (empty($courses)) {
            $courses = app(StudentCourseLessonService::class)->listCourses($student, null);
        }
        foreach ($courses as $c) {
            if ($clean === '' || str_contains((string) ($c['titleAr'] ?? ''), $clean) || str_contains((string) ($c['subjectAr'] ?? ''), $clean)) {
                return (string) ($c['uuid'] ?? $c['id'] ?? '');
            }
        }

        return ! empty($courses[0]['uuid']) ? (string) $courses[0]['uuid'] : null;
    }

    protected function findStudentLesson(User $student, string $identifier): ?Lesson
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }
        if (Str::isUuid($clean)) {
            return Lesson::where('uuid', $clean)->first();
        }

        return Lesson::query()
            ->where(function ($q) use ($clean): void {
                $q->where('title_ar', 'like', "%{$clean}%")
                    ->orWhere('title_en', 'like', "%{$clean}%");
            })
            ->latest('id')
            ->first();
    }

    protected function findStudentStudySession(User $student, string $identifier): ?StudentStudySession
    {
        $clean = trim($identifier);
        if ($clean !== '' && Str::isUuid($clean)) {
            return StudentStudySession::where('student_id', $student->id)->where('uuid', $clean)->first();
        }
        $q = StudentStudySession::where('student_id', $student->id);
        if ($clean !== '') {
            $match = (clone $q)->where(function ($sub) use ($clean): void {
                $sub->where('title_ar', 'like', "%{$clean}%")
                    ->orWhere('subject_ar', 'like', "%{$clean}%");
            })->latest('id')->first();
            if ($match) {
                return $match;
            }
        }

        return $q->latest('id')->first();
    }

    protected function findStudentScheduleNote(User $student, string $identifier): ?StudentScheduleNote
    {
        $clean = trim($identifier);
        if ($clean !== '' && Str::isUuid($clean)) {
            return StudentScheduleNote::where('student_id', $student->id)->where('uuid', $clean)->first();
        }
        $q = StudentScheduleNote::where('student_id', $student->id);
        if ($clean !== '') {
            $match = (clone $q)->where('text', 'like', "%{$clean}%")->latest('id')->first();
            if ($match) {
                return $match;
            }
        }

        return $q->latest('id')->first();
    }

    protected function findStudentAiCourse(User $student, string $identifier): ?StudentAiCourse
    {
        $clean = trim($identifier);
        if ($clean !== '' && Str::isUuid($clean)) {
            return StudentAiCourse::forStudent($student->id)->where('uuid', $clean)->first();
        }
        $q = StudentAiCourse::forStudent($student->id);
        if ($clean !== '') {
            $match = (clone $q)->where(function ($sub) use ($clean): void {
                $sub->where('title_ar', 'like', "%{$clean}%")
                    ->orWhere('subject_ar', 'like', "%{$clean}%");
            })->latest('id')->first();
            if ($match) {
                return $match;
            }
        }

        return $q->latest('id')->first();
    }

    protected function normalizeDay(string $raw): string
    {
        $low = mb_strtolower(trim($raw));
        if (in_array($low, ['النهاردة', 'النهارده', 'اليوم', 'today', 'now'], true)) {
            return strtolower(now()->format('l'));
        }
        if (in_array($low, ['بكرة', 'بكره', 'غدا', 'غداً', 'غداَ', 'tomorrow', 'بكرى'], true)) {
            return strtolower(now()->addDay()->format('l'));
        }
        if (in_array($low, ['بعد بكرة', 'بعد بكره', 'بعد غد', 'day after tomorrow'], true)) {
            return strtolower(now()->addDays(2)->format('l'));
        }

        $map = [
            'السبت' => 'saturday', 'سبت' => 'saturday', 'sat' => 'saturday', 'saturday' => 'saturday',
            'الأحد' => 'sunday', 'الاحد' => 'sunday', 'أحد' => 'sunday', 'احد' => 'sunday', 'الحد' => 'sunday', 'حد' => 'sunday', 'sun' => 'sunday', 'sunday' => 'sunday',
            'الاثنين' => 'monday', 'الإثنين' => 'monday', 'اثنين' => 'monday', 'اتنين' => 'monday', 'الاتنين' => 'monday', 'mon' => 'monday', 'monday' => 'monday',
            'الثلاثاء' => 'tuesday', 'التلات' => 'tuesday', 'تلات' => 'tuesday', 'ثلاثاء' => 'tuesday', 'الثلاثا' => 'tuesday', 'tue' => 'tuesday', 'tuesday' => 'tuesday',
            'الأربعاء' => 'wednesday', 'الاربعاء' => 'wednesday', 'الأربع' => 'wednesday', 'الاربع' => 'wednesday', 'اربع' => 'wednesday', 'الاربعا' => 'wednesday', 'wed' => 'wednesday', 'wednesday' => 'wednesday',
            'الخميس' => 'thursday', 'خميس' => 'thursday', 'thu' => 'thursday', 'thursday' => 'thursday',
            'الجمعة' => 'friday', 'الجمعه' => 'friday', 'جمعة' => 'friday', 'جمعه' => 'friday', 'fri' => 'friday', 'friday' => 'friday',
        ];
        if (isset($map[$low])) {
            return $map[$low];
        }
        if (in_array($low, DayOfWeek::values(), true)) {
            return $low;
        }

        return strtolower(now()->format('l'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $uiEffects
     * @return array<string, mixed>
     */
    protected function ok(
        string $tool,
        string $titleAr,
        string $titleEn,
        string $summaryAr,
        string $summaryEn,
        array $data = [],
        ?string $actionUrl = null,
        array $uiEffects = []
    ): array {
        return [
            'ok' => true,
            'tool' => $tool,
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'summary_ar' => $summaryAr,
            'summary_en' => $summaryEn,
            'action_url' => $actionUrl,
            'data' => $data,
            'ui_effects' => $uiEffects,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function fail(
        string $tool,
        string $summaryAr,
        string $summaryEn,
        ?string $actionUrl = null
    ): array {
        return [
            'ok' => false,
            'tool' => $tool,
            'title_ar' => 'تعذر إتمام العملية',
            'title_en' => 'Action Could Not Complete',
            'summary_ar' => $summaryAr,
            'summary_en' => $summaryEn,
            'action_url' => $actionUrl,
            'data' => [],
            'ui_effects' => [],
        ];
    }
}
