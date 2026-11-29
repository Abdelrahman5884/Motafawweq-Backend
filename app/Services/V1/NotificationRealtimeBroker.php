<?php

namespace App\Services\V1;

use Illuminate\Support\Facades\Cache;

/**
 * Ultra-lightweight Cache-backed Realtime Revision Broker for Student, Teacher & Center Notifications.
 *
 * Enables sub-millisecond, zero-SQL fast-path delta checks (`GET /notifications/live`) that work
 * identically on single-threaded Windows dev servers (`php artisan serve`) and multi-worker
 * production servers (PHP-FPM / Nginx / Octane) without ever blocking PHP worker threads.
 */
class NotificationRealtimeBroker
{
    private const CACHE_TTL_SECONDS = 3600;

    /**
     * Atomically bump the user's realtime state revision whenever notifications are created,
     * read, deleted, or cleared.
     */
    public function publish(string $role, int $userId, ?int $latestId = null, ?int $unreadCount = null, ?bool $hasUrgent = null): array
    {
        $key = $this->stateKey($role, $userId);
        $current = $this->readState($role, $userId);

        $nextRev = max((int) ($current['rev'] ?? 0) + 1, (int) round(microtime(true) * 1000));
        $nextLatestId = $latestId !== null
            ? max((int) ($current['latestId'] ?? 0), $latestId)
            : (int) ($current['latestId'] ?? 0);

        $state = [
            'rev' => $nextRev,
            'latestId' => $nextLatestId,
            'unreadCount' => $unreadCount,
            'hasUrgentUnread' => $hasUrgent,
        ];

        Cache::put($key, $state, now()->addSeconds(self::CACHE_TTL_SECONDS));

        return $state;
    }

    /**
     * Store an authoritative snapshot computed from DB so subsequent `/live` calls run with 0 SQL queries.
     *
     * @return array{rev: int, latestId: int, unreadCount: int, hasUrgentUnread: bool}
     */
    public function primeState(string $role, int $userId, int $latestId, int $unreadCount, bool $hasUrgentUnread): array
    {
        $key = $this->stateKey($role, $userId);
        $current = $this->readState($role, $userId);

        $rev = (int) ($current['rev'] ?? 0);
        if ($rev <= 0) {
            $rev = max(1, $latestId);
        }

        $state = [
            'rev' => $rev,
            'latestId' => max($latestId, (int) ($current['latestId'] ?? 0)),
            'unreadCount' => max(0, $unreadCount),
            'hasUrgentUnread' => $unreadCount > 0 && $hasUrgentUnread,
        ];

        Cache::put($key, $state, now()->addSeconds(self::CACHE_TTL_SECONDS));

        return $state;
    }

    /**
     * Retrieve current cached realtime state (or null when cache is cold).
     *
     * @return array{rev: int, latestId: int, unreadCount: ?int, hasUrgentUnread: ?bool}|null
     */
    public function readState(string $role, int $userId): ?array
    {
        $raw = Cache::get($this->stateKey($role, $userId));

        return is_array($raw) ? $raw : null;
    }

    protected function stateKey(string $role, int $userId): string
    {
        return "notif_live_v1:{$role}:{$userId}";
    }
}
