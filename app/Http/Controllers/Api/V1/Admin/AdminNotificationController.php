<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\AdminNotificationType;
use App\Http\Controllers\Api\BaseApiController;
use App\Services\V1\Admin\AdminNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminNotificationController extends BaseApiController
{
    public function __construct(
        protected AdminNotificationService $notificationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'in:all,'.implode(',', AdminNotificationType::categories())],
            'unread_only' => ['nullable', 'in:0,1,true,false'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $data = $this->notificationService->list($this->authenticatedUser(), [
            'category' => $validated['category'] ?? 'all',
            'unread_only' => filter_var($request->query('unread_only', false), FILTER_VALIDATE_BOOLEAN),
            'per_page' => (int) ($validated['per_page'] ?? 20),
        ]);

        return $this->success($data);
    }

    public function unreadCount(): JsonResponse
    {
        $admin = $this->authenticatedUser();
        $summary = $this->notificationService->unreadSummary($admin);

        return $this->success($summary);
    }

    /**
     * Ultra-fast realtime delta sync (0-SQL cache fast-path when unchanged) with live alarm state.
     */
    public function live(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'after_id' => ['nullable', 'integer', 'min:0'],
            'rev' => ['nullable', 'integer', 'min:0'],
        ]);

        $data = $this->notificationService->liveDelta(
            $this->authenticatedUser(),
            (int) ($validated['after_id'] ?? 0),
            (int) ($validated['rev'] ?? 0)
        );

        return $this->success($data);
    }

    /**
     * Silence / acknowledge active subscription alarms for the authenticated admin.
     */
    public function acknowledgeAlarms(): JsonResponse
    {
        $data = $this->notificationService->acknowledgeAlarms($this->authenticatedUser());

        return $this->success($data, 'تم إيقاف منبه طلبات الاشتراك.');
    }

    public function markRead(string $uuid): JsonResponse
    {
        $data = $this->notificationService->markRead($this->authenticatedUser(), $uuid);

        return $this->success($data, 'تم تحديد الإشعار كمقروء.');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'in:all,'.implode(',', AdminNotificationType::categories())],
        ]);

        $data = $this->notificationService->markAllRead(
            $this->authenticatedUser(),
            $validated['category'] ?? null
        );

        return $this->success($data, 'تم تحديد جميع الإشعارات كمقروءة.');
    }

    public function destroy(string $uuid): JsonResponse
    {
        $data = $this->notificationService->delete($this->authenticatedUser(), $uuid);

        return $this->success($data, 'تم حذف الإشعار بنجاح.');
    }

    public function clearRead(): JsonResponse
    {
        $data = $this->notificationService->clearRead($this->authenticatedUser());

        return $this->success($data, 'تم مسح الإشعارات المقروءة.');
    }

    public function preferences(): JsonResponse
    {
        return $this->success($this->notificationService->getPreferencesPayload($this->authenticatedUser()));
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $rules = [
            'subscriptionAlarmEnabled' => ['sometimes', 'boolean'],
            'subscription_alarm_enabled' => ['sometimes', 'boolean'],
        ];
        foreach (AdminNotificationType::categories() as $cat) {
            $rules[$cat] = ['sometimes', 'boolean'];
        }
        $validated = $request->validate($rules);

        $updated = $this->notificationService->updatePreferences($this->authenticatedUser(), $validated);

        return $this->success($updated, 'تم حفظ إعدادات إشعارات المشرف بنجاح.');
    }
}
