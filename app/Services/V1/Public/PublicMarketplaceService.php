<?php

namespace App\Services\V1\Public;

use App\Enums\CourseStatus;
use App\Enums\DirectPaymentStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LessonStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Course;
use App\Models\GroupEnrollment;
use App\Models\Lesson;
use App\Models\StudentDirectPayment;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PublicMarketplaceService
{
    private const SNAPSHOT_CACHE_KEY = 'public:marketplace:snapshot:v1';

    private const SNAPSHOT_TTL_SECONDS = 180;

    /**
     * List real, privacy-safe active teachers & their published courses/groups for the public /marketplace page.
     *
     * @param  array{search?: string|null, subject?: string|null, grade?: string|null, page?: int, per_page?: int}  $filters
     * @return array<string, mixed>
     */
    public function listTeachers(array $filters = []): array
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $subjectFilter = trim((string) ($filters['subject'] ?? ''));
        $gradeFilter = trim((string) ($filters['grade'] ?? ''));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int) ($filters['per_page'] ?? 12)));

        $cacheKey = app(\App\Services\V1\Admin\PlatformSettingsService::class)->cacheKey(self::SNAPSHOT_CACHE_KEY);
        $snapshot = app()->runningUnitTests()
            ? $this->buildSnapshot()
            : Cache::remember(
                $cacheKey,
                now()->addSeconds(self::SNAPSHOT_TTL_SECONDS),
                fn (): array => $this->buildSnapshot()
            );

        $mapped = collect($snapshot['items']);
        $allSubjects = $snapshot['subjects'];
        $allGrades = $snapshot['grades'];
        $stats = $snapshot['stats'];

        // Apply filters
        $filtered = $mapped->filter(function (array $item) use ($search, $subjectFilter, $gradeFilter): bool {
            if ($subjectFilter !== '' && strtolower($subjectFilter) !== 'all') {
                $needle = mb_strtolower($subjectFilter);
                $haystack = array_map(
                    fn ($s) => mb_strtolower((string) $s),
                    array_merge([$item['subjectAr'], $item['subjectEn']], $item['subjects'])
                );
                $matchedSub = false;
                foreach ($haystack as $h) {
                    if ($h !== '' && (str_contains($h, $needle) || str_contains($needle, $h))) {
                        $matchedSub = true;
                        break;
                    }
                }
                if (! $matchedSub) {
                    return false;
                }
            }

            if ($gradeFilter !== '' && strtolower($gradeFilter) !== 'all') {
                $needle = mb_strtolower($gradeFilter);
                $matchedGrade = false;
                foreach ($item['grades'] as $g) {
                    if (str_contains(mb_strtolower((string) $g), $needle)) {
                        $matchedGrade = true;
                        break;
                    }
                }
                if (! $matchedGrade) {
                    return false;
                }
            }

            if ($search !== '') {
                $q = mb_strtolower($search);
                $courseTitles = implode(' ', array_map(fn ($c) => $c['titleAr'].' '.$c['titleEn'], $item['courses']));
                $blob = mb_strtolower(implode(' ', [
                    $item['nameAr'],
                    $item['nameEn'],
                    $item['titleAr'],
                    $item['subjectAr'],
                    $item['subjectEn'],
                    implode(' ', $item['subjects']),
                    implode(' ', $item['grades']),
                    implode(' ', $item['locations']),
                    $item['bioAr'],
                    $courseTitles,
                ]));
                if (! str_contains($blob, $q)) {
                    return false;
                }
            }

            return true;
        })->sort(function (array $a, array $b): int {
            if ($a['featured'] !== $b['featured']) {
                return $b['featured'] <=> $a['featured'];
            }
            if ($a['coursesCount'] !== $b['coursesCount']) {
                return $b['coursesCount'] <=> $a['coursesCount'];
            }
            if ($a['studentsCount'] !== $b['studentsCount']) {
                return $b['studentsCount'] <=> $a['studentsCount'];
            }

            return strcmp($a['nameAr'], $b['nameAr']);
        })->values();

        $total = $filtered->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $safePage = min($page, $lastPage);
        $pagedItems = $filtered->slice(($safePage - 1) * $perPage, $perPage)->values()->all();

        return [
            'items' => $pagedItems,
            'filters' => [
                'subjects' => $allSubjects,
                'grades' => $allGrades,
            ],
            'stats' => $stats,
            'meta' => [
                'current_page' => $safePage,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
            ],
        ];
    }

    /**
     * Build the cacheable marketplace catalog snapshot using SQL aggregations (no full-table enrollment hydration).
     *
     * @return array{items: array<int, array<string, mixed>>, subjects: array<int, string>, grades: array<int, string>, stats: array{totalTeachers: int, totalCourses: int, totalStudents: int}}
     */
    protected function buildSnapshot(): array
    {
        $teachers = User::query()
            ->where('role', UserRole::TEACHER->value)
            ->where('status', UserStatus::ACTIVE->value)
            ->whereNotNull('email_verified_at')
            ->with([
                'teacherProfile',
                'courses' => function ($q) {
                    $q->where('status', CourseStatus::PUBLISHED->value)
                        ->orderByDesc('is_featured')
                        ->orderByDesc('created_at');
                },
                'studyGroups' => function ($q) {
                    $q->where('status', 'active')
                        ->orderByDesc('created_at');
                },
            ])
            ->orderByDesc('id')
            ->get();

        $teacherIds = $teachers->pluck('id')->all();

        // Batch published lesson counts per teacher & per course (chunked to stay within SQLite/MySQL bind limits)
        $lessonsByTeacher = [];
        $lessonsByCourse = [];
        foreach (array_chunk($teacherIds, 500) as $idChunk) {
            $lessonRows = Lesson::query()
                ->whereIn('teacher_id', $idChunk)
                ->where('status', LessonStatus::PUBLISHED->value)
                ->select(['teacher_id', 'course_id', DB::raw('COUNT(*) as cnt')])
                ->groupBy('teacher_id', 'course_id')
                ->get();

            foreach ($lessonRows as $row) {
                $tid = (int) $row->teacher_id;
                $lessonsByTeacher[$tid] = ($lessonsByTeacher[$tid] ?? 0) + (int) $row->cnt;
                if ($row->course_id) {
                    $cid = (int) $row->course_id;
                    $lessonsByCourse[$cid] = ($lessonsByCourse[$cid] ?? 0) + (int) $row->cnt;
                }
            }
        }

        // SQL-aggregated unique students per teacher (union of enrolled group students + confirmed direct payments)
        $studentCountByTeacher = [];
        $totalStudentsGlobal = 0;
        if (! empty($teacherIds)) {
            $groupPairs = DB::table('group_enrollments')
                ->join('study_groups', 'study_groups.id', '=', 'group_enrollments.study_group_id')
                ->where('group_enrollments.status', EnrollmentStatus::ENROLLED->value)
                ->whereNotNull('group_enrollments.student_id')
                ->whereNull('study_groups.deleted_at')
                ->whereNull('group_enrollments.deleted_at')
                ->select(['study_groups.teacher_id as teacher_id', 'group_enrollments.student_id as student_id']);

            $paymentPairs = DB::table('student_direct_payments')
                ->where('status', DirectPaymentStatus::CONFIRMED->value)
                ->whereNotNull('student_id')
                ->select(['teacher_id', 'student_id']);

            $unionQuery = $groupPairs->union($paymentPairs);

            foreach (array_chunk($teacherIds, 500) as $idChunk) {
                $counts = DB::query()
                    ->fromSub($unionQuery, 'u')
                    ->whereIn('u.teacher_id', $idChunk)
                    ->select(['u.teacher_id', DB::raw('COUNT(DISTINCT u.student_id) as cnt')])
                    ->groupBy('u.teacher_id')
                    ->get();

                foreach ($counts as $row) {
                    $studentCountByTeacher[(int) $row->teacher_id] = (int) $row->cnt;
                }
            }

            $totalStudentsGlobal = (int) DB::query()
                ->fromSub($unionQuery, 'u')
                ->whereIn('u.teacher_id', array_slice($teacherIds, 0, 900))
                ->count(DB::raw('DISTINCT u.student_id'));
        }

        $allSubjects = [];
        $allGrades = [];
        $totalCoursesAll = 0;

        $mapped = $teachers->map(function (User $teacher) use (
            $lessonsByTeacher,
            $lessonsByCourse,
            $studentCountByTeacher,
            &$allSubjects,
            &$allGrades,
            &$totalCoursesAll
        ) {
            $profile = $teacher->teacherProfile;
            $publishedCourses = $teacher->courses;
            $activeGroups = $teacher->studyGroups;

            $totalCoursesAll += $publishedCourses->count();

            $subjectAr = trim((string) ($profile?->subject_ar ?: $publishedCourses->first()?->subject_ar ?: $activeGroups->first()?->subject_ar ?: ''));
            $subjectEn = trim((string) ($profile?->subject_en ?: $subjectAr));

            // Collect real subjects across profile, courses & groups for dynamic filters
            $teacherSubjects = array_values(array_unique(array_filter(array_merge(
                [$subjectAr],
                $publishedCourses->pluck('subject_ar')->all(),
                $activeGroups->pluck('subject_ar')->all()
            ), fn ($v) => is_string($v) && trim($v) !== '')));

            foreach ($teacherSubjects as $sub) {
                $allSubjects[$sub] = true;
            }

            // Collect real grades
            $profileStages = is_array($profile?->stages_taught) ? $profile->stages_taught : [];
            $teacherGrades = array_values(array_unique(array_filter(array_merge(
                $profileStages,
                $publishedCourses->pluck('grade_ar')->all(),
                $activeGroups->pluck('grade_ar')->all()
            ), fn ($v) => is_string($v) && trim($v) !== '')));

            foreach ($teacherGrades as $g) {
                $allGrades[$g] = true;
            }

            // Collect real center/location labels from active groups
            $locations = array_values(array_unique(array_filter(
                $activeGroups->pluck('center_name')->all(),
                fn ($v) => is_string($v) && trim($v) !== ''
            )));

            // Real pricing range from published courses & active groups
            $prices = array_values(array_filter(array_merge(
                $publishedCourses->pluck('price_egp')->map(fn ($p) => (float) $p)->all(),
                $activeGroups->pluck('price_egp')->map(fn ($p) => (float) $p)->all()
            ), fn ($p) => $p >= 0));

            $paidPrices = array_values(array_filter($prices, fn ($p) => $p > 0));
            $minPrice = ! empty($paidPrices) ? min($paidPrices) : (! empty($prices) ? 0.0 : null);
            $hasFreeCourse = $publishedCourses->contains(fn (Course $c) => (float) $c->price_egp <= 0);

            $isVerified = (bool) ($profile?->is_verified_educator ?? false);
            $hasFeaturedCourse = $publishedCourses->contains(fn (Course $c) => (bool) $c->is_featured);

            return [
                'id' => (string) ($profile?->uuid ?: "teacher-{$teacher->id}"),
                'nameAr' => $profile?->name_ar ?: $teacher->name,
                'nameEn' => $profile?->name_en ?: $teacher->name,
                'titleAr' => $profile?->title_ar ?: '',
                'titleEn' => $profile?->title_en ?: ($profile?->title_ar ?: ''),
                'subjectAr' => $subjectAr,
                'subjectEn' => $subjectEn,
                'subjects' => $teacherSubjects,
                'bioAr' => $profile?->bio_ar ?: '',
                'bioEn' => $profile?->bio_en ?: ($profile?->bio_ar ?: ''),
                'grades' => $teacherGrades,
                'gradeAr' => $teacherGrades[0] ?? '',
                'avatar' => $teacher->avatar ?: null,
                'isVerified' => $isVerified,
                'featured' => $isVerified || $hasFeaturedCourse,
                'rating' => $profile && (int) ($profile->reviews_count ?? 0) > 0 ? round((float) $profile->rating, 2) : null,
                'reviewsCount' => (int) ($profile?->reviews_count ?? 0),
                'studentsCount' => (int) ($studentCountByTeacher[(int) $teacher->id] ?? 0),
                'coursesCount' => $publishedCourses->count(),
                'lessonsCount' => (int) ($lessonsByTeacher[(int) $teacher->id] ?? 0),
                'groupsCount' => $activeGroups->count(),
                'locations' => $locations,
                'minPriceEgp' => $minPrice,
                'hasFreeCourse' => $hasFreeCourse,
                'courses' => $publishedCourses->take(4)->map(fn (Course $c) => [
                    'id' => $c->uuid,
                    'titleAr' => $c->title_ar,
                    'titleEn' => $c->title_en ?: $c->title_ar,
                    'subjectAr' => $c->subject_ar ?: $subjectAr,
                    'gradeAr' => $c->grade_ar ?: '',
                    'price' => (float) $c->price_egp,
                    'lessonsCount' => (int) ($lessonsByCourse[(int) $c->id] ?? $c->lessons_count ?? 0),
                ])->values()->all(),
                'groups' => $activeGroups->take(3)->map(fn (StudyGroup $g) => [
                    'id' => $g->uuid,
                    'nameAr' => $g->name_ar,
                    'centerName' => $g->center_name ?: '',
                    'gradeAr' => $g->grade_ar ?: '',
                    'scheduleAr' => $g->schedule_ar ?: '',
                    'priceEgp' => (float) ($g->price_egp ?? 0),
                ])->values()->all(),
            ];
        })->values()->all();

        $subjectOptions = array_keys($allSubjects);
        sort($subjectOptions);
        $gradeOptions = array_keys($allGrades);

        return [
            'items' => $mapped,
            'subjects' => $subjectOptions,
            'grades' => $gradeOptions,
            'stats' => [
                'totalTeachers' => $teachers->count(),
                'totalCourses' => $totalCoursesAll,
                'totalStudents' => $totalStudentsGlobal,
            ],
        ];
    }
}
