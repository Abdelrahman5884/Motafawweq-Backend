<?php

namespace App\Services\V1\AI;

use App\Enums\DayOfWeek;
use App\Enums\UserRole;
use App\Models\CenterBranch;
use App\Models\Course;
use App\Models\PlatformAnnouncement;
use App\Models\StudentDirectPayment;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\V1\Admin\AdminAnnouncementService;
use App\Services\V1\Admin\AdminDashboardService;
use App\Services\V1\Admin\AdminNotificationService;
use App\Services\V1\Center\CenterBillingService;
use App\Services\V1\Center\CenterBranchService;
use App\Services\V1\Center\CenterDashboardService;
use App\Services\V1\Center\CenterNotificationService;
use App\Services\V1\Center\CenterRoomService;
use App\Services\V1\Center\CenterSettingsService;
use App\Services\V1\Parent\ParentNotificationService;
use App\Services\V1\Parent\ParentPortalService;
use App\Services\V1\Student\StudentConvertedLectureService;
use App\Services\V1\Student\StudentCourseLessonService;
use App\Services\V1\Student\StudentDashboardService;
use App\Services\V1\Student\StudentGroupScheduleService;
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
                'mark_all_notifications_read' => $this->handleMarkAllNotificationsRead($user),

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

                // ── Student Tools ──
                'student_get_dashboard_summary' => $this->studentDashboardSummary($user),
                'student_list_courses' => $this->studentListCourses($user, $args),
                'student_list_groups' => $this->studentListGroups($user),
                'student_join_group_by_code' => $this->studentJoinGroupByCode($user, $args),
                'student_get_schedule' => $this->studentGetSchedule($user),
                'student_create_study_session' => $this->studentCreateStudySession($user, $args),
                'student_create_schedule_note' => $this->studentCreateScheduleNote($user, $args),
                'student_create_ai_course' => $this->studentCreateAiCourse($user, $args),
                'student_update_profile' => $this->studentUpdateProfile($user, $args),
                'student_leave_group' => $this->studentLeaveGroup($user, $args),

                // ── Center Tools ──
                'center_get_dashboard_summary' => $this->centerDashboardSummary($user),
                'center_list_branches' => $this->centerListBranches($user),
                'center_create_branch' => $this->centerCreateBranch($user, $args),
                'center_delete_branch' => $this->centerDeleteBranch($user, $args),
                'center_list_rooms' => $this->centerListRooms($user),
                'center_create_room' => $this->centerCreateRoom($user, $args),
                'center_create_task' => $this->centerCreateTask($user, $args),
                'center_create_announcement' => $this->centerCreateAnnouncement($user, $args),

                // ── Parent Tools ──
                'parent_get_overview' => $this->parentGetOverview($user),
                'parent_get_child_report' => $this->parentGetChildReport($user, $args),
                'parent_create_inquiry' => $this->parentCreateInquiry($user, $args),

                // ── Admin Tools ──
                'admin_get_dashboard_summary' => $this->adminDashboardSummary(),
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

    /* ----------------------------------------------------------------- */
    /* Student Tools */
    /* ----------------------------------------------------------------- */

    protected function studentDashboardSummary(User $student): array
    {
        $dash = app(StudentDashboardService::class)->getDashboard($student);
        $kpis = $dash['kpis'] ?? $dash['stats'] ?? [];
        $xp = (int) ($kpis['totalXp'] ?? $kpis['xp'] ?? 0);
        $streak = (int) ($kpis['streakDays'] ?? $kpis['streak'] ?? 0);
        $coursesCount = count($dash['courses'] ?? []);

        $ar = "أداءك ممتاز! عندك {$coursesCount} مقرر، ورصيدك {$xp} نقطة خبرة، وسلسلة التزام {$streak} يوم.";
        $en = "Great progress! You have {$coursesCount} courses, {$xp} XP, and a {$streak}-day study streak.";

        return $this->ok(
            'student_get_dashboard_summary',
            'ملخص مستواك الدراسي',
            'Your Study Summary',
            $ar,
            $en,
            ['coursesCount' => $coursesCount, 'xp' => $xp, 'streak' => $streak],
            '/student/dashboard'
        );
    }

    protected function studentListCourses(User $student, array $args): array
    {
        $courses = app(StudentCourseLessonService::class)->listCourses($student, $args['search'] ?? null);
        $count = count($courses);
        $titles = collect($courses)->take(5)->pluck('titleAr')->filter()->implode('، ');

        $ar = $count === 0 ? 'لسه مش مشترك في مقررات حالياً.' : "عندك {$count} مقرر دراسي: {$titles}.";
        $en = $count === 0 ? 'You are not enrolled in any courses yet.' : "You are enrolled in {$count} courses.";

        return $this->ok('student_list_courses', 'مقرراتك الدراسية', 'My Courses', $ar, $en, ['count' => $count], '/student/courses');
    }

    protected function studentListGroups(User $student): array
    {
        $groups = app(StudentGroupScheduleService::class)->listMyGroups($student);
        $count = count($groups);
        $names = collect($groups)->take(5)->pluck('nameAr')->filter()->implode('، ');

        $ar = $count === 0 ? 'أنت غير منضم لأي مجموعة دراسية حالياً.' : "أنت منضم في {$count} مجموعة: {$names}.";
        $en = $count === 0 ? 'You have not joined any study groups yet.' : "You are in {$count} study groups.";

        return $this->ok('student_list_groups', 'مجموعاتك الدراسية', 'My Study Groups', $ar, $en, ['count' => $count], '/student/groups');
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

    protected function studentGetSchedule(User $student): array
    {
        $schedule = app(StudentGroupScheduleService::class)->getWeeklySchedule($student);
        $sessionsCount = count($schedule['studySessions'] ?? []);
        $classesCount = count($schedule['classes'] ?? $schedule['groupSessions'] ?? []);

        $ar = "عندك {$classesCount} حصة مجموعة و{$sessionsCount} جلسة مذاكرة شخصية في جدولك الأسبوعي.";
        $en = "You have {$classesCount} group classes and {$sessionsCount} personal study sessions this week.";

        return $this->ok('student_get_schedule', 'جدولك الأسبوعي', 'Weekly Schedule', $ar, $en, ['classes' => $classesCount, 'studySessions' => $sessionsCount], '/student/schedule');
    }

    protected function studentCreateStudySession(User $student, array $args): array
    {
        $day = $this->normalizeDay((string) ($args['day_of_week'] ?? $args['day'] ?? 'saturday'));
        $subject = trim((string) ($args['subject_ar'] ?? $args['subject'] ?? 'مذاكرة عامة'));
        $title = trim((string) ($args['title_ar'] ?? $args['title'] ?? "مذاكرة {$subject}"));
        $start = trim((string) ($args['start_time'] ?? '18:00'));
        $end = trim((string) ($args['end_time'] ?? '19:30'));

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

    protected function studentCreateScheduleNote(User $student, array $args): array
    {
        $day = $this->normalizeDay((string) ($args['day_of_week'] ?? $args['day'] ?? 'saturday'));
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

    protected function studentUpdateProfile(User $student, array $args): array
    {
        $payload = [];
        foreach (['name', 'phone', 'grade_ar', 'track_ar', 'school_name', 'target_goal', 'nickname'] as $field) {
            if (isset($args[$field]) && trim((string) $args[$field]) !== '') {
                $payload[$field] = trim((string) $args[$field]);
            }
        }
        if (isset($args['daily_study_goal_minutes']) && is_numeric($args['daily_study_goal_minutes'])) {
            $payload['daily_study_goal_minutes'] = max(15, min(720, (int) $args['daily_study_goal_minutes']));
        }

        if (empty($payload)) {
            return $this->fail('student_update_profile', 'حدد البيان اللي عايز تعدله (الاسم، الصف، الهاتف، أو هدف المذاكرة).', 'Specify what profile field you want to update.');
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

    protected function normalizeDay(string $raw): string
    {
        $low = mb_strtolower(trim($raw));
        $map = [
            'السبت' => 'saturday', 'سبت' => 'saturday', 'sat' => 'saturday', 'saturday' => 'saturday',
            'الأحد' => 'sunday', 'الاحد' => 'sunday', 'أحد' => 'sunday', 'احد' => 'sunday', 'sun' => 'sunday', 'sunday' => 'sunday',
            'الاثنين' => 'monday', 'الإثنين' => 'monday', 'اثنين' => 'monday', 'اتنين' => 'monday', 'mon' => 'monday', 'monday' => 'monday',
            'الثلاثاء' => 'tuesday', 'التلات' => 'tuesday', 'ثلاثاء' => 'tuesday', 'tue' => 'tuesday', 'tuesday' => 'tuesday',
            'الأربعاء' => 'wednesday', 'الاربعاء' => 'wednesday', 'الأربع' => 'wednesday', 'الاربع' => 'wednesday', 'wed' => 'wednesday', 'wednesday' => 'wednesday',
            'الخميس' => 'thursday', 'خميس' => 'thursday', 'thu' => 'thursday', 'thursday' => 'thursday',
            'الجمعة' => 'friday', 'جمعة' => 'friday', 'fri' => 'friday', 'friday' => 'friday',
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
