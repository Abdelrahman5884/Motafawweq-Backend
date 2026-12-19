<?php

namespace App\Repositories\Eloquent;

use App\Models\StudyGroup;
use App\Models\User;
use App\Repositories\Contracts\StudyGroupRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class StudyGroupRepository extends BaseRepository implements StudyGroupRepositoryInterface
{
    public function __construct(StudyGroup $model)
    {
        parent::__construct($model);
    }

    public function getForTeacher(int $teacherId, array $filters = []): Collection
    {
        $query = $this->model->forTeacher($teacherId)
            ->where(function ($scope) use ($teacherId) {
                $scope->whereNull('center_id')
                    ->orWhere(function ($centerScope) use ($teacherId) {
                        $centerScope->whereNotNull('center_id')
                            ->where('status', 'active')
                            ->where(function ($ctScope) use ($teacherId) {
                                $ctScope->whereNull('center_teacher_id')
                                    ->orWhereHas('centerTeacher', function ($ct) use ($teacherId) {
                                        $ct->where('teacher_user_id', $teacherId)
                                            ->where('status', 'active');
                                    });
                            });
                    });
            })
            ->with([
                'scheduleSlots',
                'course:id,uuid,title_ar,title_en,subject_ar,grade_ar',
                'center:id,name',
                'centerBranch:id,uuid,name_ar',
                'centerRoom:id,uuid,name_ar',
            ])
            ->withCount([
                'enrolledEnrollments as enrolled_count',
                'pendingEnrollments as pending_count',
                'exams as exams_count',
                'homeworks as homeworks_count',
            ]);

        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('center_name', 'like', "%{$search}%")
                    ->orWhere('hall_name', 'like', "%{$search}%")
                    ->orWhere('subject_ar', 'like', "%{$search}%")
                    ->orWhere('join_code', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['center_name']) && $filters['center_name'] !== 'all') {
            $query->where('center_name', $filters['center_name']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->get();
    }

    public function findByUuidForTeacher(string $uuid, User $teacher): StudyGroup
    {
        /** @var StudyGroup|null $group */
        $group = $this->model->where('uuid', $uuid)
            ->with(['scheduleSlots', 'course'])
            ->withCount([
                'enrolledEnrollments as enrolled_count',
                'pendingEnrollments as pending_count',
            ])
            ->first();

        if (! $group) {
            throw (new ModelNotFoundException)->setModel(StudyGroup::class, [$uuid]);
        }

        $group->assertOwnedBy($teacher);

        if ($group->center_id !== null && ! $teacher->isAdmin()) {
            throw new AuthorizationException(__('messages.forbidden_resource_owner'));
        }

        return $group;
    }

    public function findAccessibleByUuidForTeacher(string $uuid, User $teacher): StudyGroup
    {
        /** @var StudyGroup|null $group */
        $group = $this->model->where('uuid', $uuid)
            ->with([
                'scheduleSlots',
                'course',
                'center:id,name',
                'centerBranch:id,uuid,name_ar',
                'centerRoom:id,uuid,name_ar',
                'centerTeacher:id,teacher_user_id,status',
            ])
            ->withCount([
                'enrolledEnrollments as enrolled_count',
                'pendingEnrollments as pending_count',
                'exams as exams_count',
                'homeworks as homeworks_count',
            ])
            ->first();

        if (! $group) {
            throw (new ModelNotFoundException)->setModel(StudyGroup::class, [$uuid]);
        }

        $group->assertOwnedBy($teacher);

        if ($group->center_id !== null && ! $teacher->isAdmin()) {
            if ($group->status !== 'active') {
                throw new AuthorizationException(__('messages.forbidden_resource_owner'));
            }
            if ($group->center_teacher_id !== null) {
                $ct = $group->centerTeacher;
                if (! $ct || (int) $ct->teacher_user_id !== (int) $teacher->id || $ct->status !== 'active') {
                    throw new AuthorizationException(__('messages.forbidden_resource_owner'));
                }
            }
        }

        return $group;
    }

    public function findByJoinCode(string $code): ?StudyGroup
    {
        return $this->model->where('join_code', strtoupper(trim($code)))
            ->with(['scheduleSlots', 'teacher'])
            ->first();
    }

    public function countActiveForTeacher(int $teacherId): int
    {
        return $this->model->forTeacher($teacherId)
            ->whereNull('center_id')
            ->where('status', 'active')
            ->count();
    }
}
