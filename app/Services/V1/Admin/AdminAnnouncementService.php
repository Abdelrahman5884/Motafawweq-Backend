<?php

namespace App\Services\V1\Admin;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\CenterNotificationType;
use App\Enums\ParentNotificationType;
use App\Enums\TeacherNotificationType;
use App\Models\PlatformAnnouncement;
use App\Models\User;
use App\Services\BaseService;
use App\Services\V1\Center\CenterNotificationService;
use App\Services\V1\Parent\ParentNotificationService;
use App\Services\V1\Teacher\TeacherNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class AdminAnnouncementService extends BaseService
{
    public function __construct(
        protected PlatformSettingsService $settingsService
    ) {}

    /**
     * List platform announcements for admin management with optional filters, search, and pagination.
     *
     * @param  array<string, mixed>  $filters
     * @return array{items: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function listAll(array $filters = []): array
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        $page = max((int) ($filters['page'] ?? 1), 1);
        $search = isset($filters['search']) ? trim((string) $filters['search']) : null;

        $query = PlatformAnnouncement::query()->latest('id');

        if (! empty($filters['audience']) && in_array($filters['audience'], AnnouncementAudience::values(), true)) {
            $query->where('audience', $filters['audience']);
        }

        if (! empty($filters['priority']) && in_array($filters['priority'], AnnouncementPriority::values(), true)) {
            $query->where('priority', $filters['priority']);
        }

        if (isset($filters['active']) && $filters['active'] !== '' && $filters['active'] !== 'all') {
            $query->where('is_active', filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN));
        }

        if ($search !== null && $search !== '') {
            $safe = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function (Builder $q) use ($safe): void {
                $q->where('title_ar', 'like', $safe)
                    ->orWhere('title_en', 'like', $safe)
                    ->orWhere('content_ar', 'like', $safe)
                    ->orWhere('content_en', 'like', $safe);
            });
        }

        /** @var LengthAwarePaginator $paginator */
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        $summary = [
            'total' => (int) PlatformAnnouncement::query()->count(),
            'active' => (int) PlatformAnnouncement::query()->where('is_active', true)->count(),
            'urgent' => (int) PlatformAnnouncement::query()->where('is_active', true)->where('priority', AnnouncementPriority::URGENT->value)->count(),
        ];

        return [
            'items' => collect($paginator->items())
                ->map(fn (PlatformAnnouncement $a) => $a->toFrontendArray())
                ->values()
                ->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'has_more' => $paginator->hasMorePages(),
                'summary' => $summary,
            ],
        ];
    }

    /**
     * Cached list of active announcements for the public/portal news ticker.
     *
     * @return list<array<string, mixed>>
     */
    public function listPublicActive(?string $audience = null): array
    {
        $cleanAudience = ($audience && in_array($audience, AnnouncementAudience::values(), true))
            ? $audience
            : 'all';

        $cacheKey = $this->settingsService->cacheKey("public:announcements:{$cleanAudience}");

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($cleanAudience): array {
            $rows = PlatformAnnouncement::query()
                ->currentlyVisible($cleanAudience === 'all' ? null : $cleanAudience)
                ->latest('id')
                ->limit(25)
                ->get();

            return $rows
                ->sortByDesc(fn (PlatformAnnouncement $a) => $a->priority instanceof AnnouncementPriority ? $a->priority->weight() : 1)
                ->map(fn (PlatformAnnouncement $a) => $a->toFrontendArray())
                ->values()
                ->all();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function create(User $admin, array $data): array
    {
        $announcement = new PlatformAnnouncement([
            'title_ar' => $data['title_ar'],
            'title_en' => $data['title_en'] ?? $data['title_ar'],
            'content_ar' => $data['content_ar'],
            'content_en' => $data['content_en'] ?? $data['content_ar'],
            'audience' => $data['audience'] ?? AnnouncementAudience::ALL->value,
            'priority' => $data['priority'] ?? AnnouncementPriority::NORMAL->value,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            'starts_at' => $data['starts_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        $announcement->forceFill(['created_by' => $admin->id])->save();

        $this->settingsService->bumpCacheEpoch();

        $this->logSecurityEvent('admin.announcement.created', [
            'admin_id' => $admin->id,
            'announcement_uuid' => $announcement->uuid,
            'audience' => $announcement->audience?->value,
            'priority' => $announcement->priority?->value,
        ], 'info', $announcement);

        // T25: Broadcast active platform announcement to all active teachers when audience targets teachers or all
        $audienceVal = $announcement->audience instanceof AnnouncementAudience
            ? $announcement->audience->value
            : (string) $announcement->audience;
        $priorityVal = $announcement->priority instanceof AnnouncementPriority
            ? $announcement->priority->value
            : (string) $announcement->priority;

        if ($announcement->is_active && in_array($audienceVal, [AnnouncementAudience::ALL->value, AnnouncementAudience::TEACHERS->value], true)) {
            app(TeacherNotificationService::class)->notifyAllActiveTeachers(TeacherNotificationType::PLATFORM_ANNOUNCEMENT, [
                'title_ar' => $announcement->title_ar,
                'title_en' => $announcement->title_en ?: $announcement->title_ar,
                'body_ar' => $announcement->content_ar,
                'body_en' => $announcement->content_en ?: $announcement->content_ar,
                'action_url' => '/teacher/dashboard',
                'actor_name' => 'إدارة منصة متفوّق',
                'priority' => $priorityVal === AnnouncementPriority::URGENT->value ? 'urgent' : 'normal',
                'metadata' => ['announcementUuid' => $announcement->uuid],
                'dedupe_key' => "t25:ann:{$announcement->id}",
            ]);
        }

        // C17: Broadcast active platform announcement to all active centers when audience targets centers or all
        if ($announcement->is_active && in_array($audienceVal, [AnnouncementAudience::ALL->value, AnnouncementAudience::CENTERS->value], true)) {
            app(CenterNotificationService::class)->notifyAllActiveCenters(CenterNotificationType::PLATFORM_ANNOUNCEMENT, [
                'title_ar' => $announcement->title_ar,
                'title_en' => $announcement->title_en ?: $announcement->title_ar,
                'body_ar' => $announcement->content_ar,
                'body_en' => $announcement->content_en ?: $announcement->content_ar,
                'action_url' => '/center/dashboard',
                'actor_name' => 'إدارة منصة متفوّق',
                'priority' => $priorityVal === AnnouncementPriority::URGENT->value ? 'urgent' : 'normal',
                'metadata' => ['announcementUuid' => $announcement->uuid],
                'dedupe_key' => "c17:ann:{$announcement->id}",
            ]);
        }

        // P13: Broadcast active platform announcement to all active parents when audience targets parents or all
        if ($announcement->is_active && in_array($audienceVal, [AnnouncementAudience::ALL->value, AnnouncementAudience::PARENTS->value], true)) {
            app(ParentNotificationService::class)->notifyAllActiveParents(ParentNotificationType::PLATFORM_ANNOUNCEMENT, [
                'title_ar' => $announcement->title_ar,
                'title_en' => $announcement->title_en ?: $announcement->title_ar,
                'body_ar' => $announcement->content_ar,
                'body_en' => $announcement->content_en ?: $announcement->content_ar,
                'action_url' => '/parent/dashboard?tab=overview',
                'actor_name' => 'إدارة منصة متفوّق',
                'priority' => $priorityVal === AnnouncementPriority::URGENT->value ? 'urgent' : 'normal',
                'metadata' => ['announcementUuid' => $announcement->uuid],
                'dedupe_key' => "p13:ann:{$announcement->id}",
            ]);
        }

        return $announcement->toFrontendArray();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function update(User $admin, string $uuid, array $data): array
    {
        /** @var PlatformAnnouncement $announcement */
        $announcement = PlatformAnnouncement::query()->where('uuid', $uuid)->firstOrFail();

        $allowed = ['title_ar', 'title_en', 'content_ar', 'content_en', 'audience', 'priority', 'is_active', 'starts_at', 'expires_at'];
        $announcement->fill(array_intersect_key($data, array_flip($allowed)))->save();

        $this->settingsService->bumpCacheEpoch();

        $this->logSecurityEvent('admin.announcement.updated', [
            'admin_id' => $admin->id,
            'announcement_uuid' => $announcement->uuid,
        ], 'info', $announcement);

        return $announcement->fresh()->toFrontendArray();
    }

    /**
     * @return array<string, mixed>
     */
    public function toggleActive(User $admin, string $uuid): array
    {
        /** @var PlatformAnnouncement $announcement */
        $announcement = PlatformAnnouncement::query()->where('uuid', $uuid)->firstOrFail();

        $announcement->update(['is_active' => ! (bool) $announcement->is_active]);
        $this->settingsService->bumpCacheEpoch();

        $this->logSecurityEvent('admin.announcement.toggled', [
            'admin_id' => $admin->id,
            'announcement_uuid' => $announcement->uuid,
            'is_active' => (bool) $announcement->is_active,
        ], 'info', $announcement);

        return $announcement->fresh()->toFrontendArray();
    }

    public function delete(User $admin, string $uuid): void
    {
        /** @var PlatformAnnouncement $announcement */
        $announcement = PlatformAnnouncement::query()->where('uuid', $uuid)->firstOrFail();

        $announcement->delete();
        $this->settingsService->bumpCacheEpoch();

        $this->logSecurityEvent('admin.announcement.deleted', [
            'admin_id' => $admin->id,
            'announcement_uuid' => $announcement->uuid,
        ], 'warning', $announcement);
    }
}
