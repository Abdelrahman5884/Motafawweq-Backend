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
use Illuminate\Support\Facades\DB;

class PublicMarketplaceService
{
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

        // Batch published lesson counts per teacher & per course (zero N+1)
        $lessonsByTeacher = [];
        $lessonsByCourse = [];
        if (! empty($teacherIds)) {
            $lessonRows = Lesson::query()
                ->whereIn('teacher_id', $teacherIds)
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

        // Batch real unique enrolled students per teacher (group enrollments + confirmed direct payments)
        $studentsSetByTeacher = [];
        if (! empty($teacherIds)) {
            $groupEnrollments = GroupEnrollment::query()
                ->join('study_groups', 'study_groups.id', '=', 'group_enrollments.study_group_id')
                ->whereIn('study_groups.teacher_id', $teacherIds)
                ->where('group_enrollments.status', EnrollmentStatus::ENROLLED->value)
                ->whereNotNull('group_enrollments.student_id')
                ->whereNull('study_groups.deleted_at')
                ->whereNull('group_enrollments.deleted_at')
                ->select(['study_groups.teacher_id', 'group_enrollments.student_id'])
                ->distinct()
                ->get();

            foreach ($groupEnrollments as $row) {
                $studentsSetByTeacher[(int) $row->teacher_id][(int) $row->student_id] = true;
            }

            $confirmedPayments = StudentDirectPayment::query()
                ->whereIn('teacher_id', $teacherIds)
                ->where('status', DirectPaymentStatus::CONFIRMED->value)
                ->whereNotNull('student_id')
                ->select(['teacher_id', 'student_id'])
                ->distinct()
                ->get();

            foreach ($confirmedPayments as $row) {
                $studentsSetByTeacher[(int) $row->teacher_id][(int) $row->student_id] = true;
            }
        }

        $allSubjects = [];
        $allGrades = [];
        $totalCoursesAll = 0;
        $uniqueStudentsGlobal = [];

        $mapped = $teachers->map(function (User $teacher) use (
            $lessonsByTeacher,
            $lessonsByCourse,
            $studentsSetByTeacher,
            &$allSubjects,
            &$allGrades,
            &$totalCoursesAll,
            &$uniqueStudentsGlobal
        ) {
            $profile = $teacher->teacherProfile;
            $publishedCourses = $teacher->courses;
            $activeGroups = $teacher->studyGroups;

            $totalCoursesAll += $publishedCourses->count();

            $studentMap = $studentsSetByTeacher[(int) $teacher->id] ?? [];
            foreach (array_keys($studentMap) as $sid) {
                $uniqueStudentsGlobal[$sid] = true;
            }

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
                'studentsCount' => count($studentMap),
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
        });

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

        $subjectOptions = array_keys($allSubjects);
        sort($subjectOptions);
        $gradeOptions = array_keys($allGrades);

        return [
            'items' => $pagedItems,
            'filters' => [
                'subjects' => $subjectOptions,
                'grades' => $gradeOptions,
            ],
            'stats' => [
                'totalTeachers' => $teachers->count(),
                'totalCourses' => $totalCoursesAll,
                'totalStudents' => count($uniqueStudentsGlobal),
            ],
            'meta' => [
                'current_page' => $safePage,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
            ],
        ];
    }
}
