<?php

namespace App\Jobs;

use App\Services\V1\NotificationRealtimeBroker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/**
 * Offloads per-recipient notification cache invalidation and realtime broker publishing
 * from HTTP broadcast requests so publishing to 1,000+ users never stalls the caller.
 */
class FanOutNotificationCacheJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    /**
     * @param  list<int>  $userIds
     */
    public function __construct(
        public string $portal,
        public array $userIds,
        public string $unreadKeyPrefix = 'student_notifications:unread:',
        public string $urgentKeyPrefix = 'student_notifications:urgent:'
    ) {}

    public function handle(NotificationRealtimeBroker $broker): void
    {
        foreach ($this->userIds as $uid) {
            Cache::forget($this->unreadKeyPrefix.$uid);
            Cache::forget($this->urgentKeyPrefix.$uid);
            $broker->publish($this->portal, (int) $uid);
        }
    }
}
