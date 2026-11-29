<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Enums\ParentNotificationType;
use App\Http\Controllers\Api\BaseApiController;
use App\Services\V1\Parent\ParentNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentNotificationController extends BaseApiController
{
    public function __construct(
        protected ParentNotificationService $notificationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'in:all,'.implode(',', ParentNotificationType::categories())],
            'student_id' => ['nullable', 'integer', 'min:1'],
            'unread_only' => ['nullable', 'in:0,1,true,false'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $data = $this->notificationService->list($this->authenticatedUser(), [
            'category' => $validated['category'] ?? 'all',
            'student_id' => isset($validated['student_id']) ? (int) $validated['student_id'] : null,
            'unread_only' => filter_var($request->query('unread_only', false), FILTER_VALIDATE_BOOLEAN),
            'per_page' => (int) ($validated['per_page'] ?? 20),
        ]);

        return $this->success($data);
    }

    public function unreadCount(): JsonResponse
    {
        $summary = $this->notificationService->unreadSummary($this->authenticatedUser());

        return $this->success($summary);
    }

    /**
     * Ultra-fast realtime delta sync (0-SQL cache fast-path when unchanged).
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

    public function markRead(string $uuid): JsonResponse
    {
        $data = $this->notificationService->markRead($this->authenticatedUser(), $uuid);

        return $this->success($data, 'تم تحديد الإشعار كمقروء.');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'in:all,'.implode(',', ParentNotificationType::categories())],
            'student_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $data = $this->notificationService->markAllRead(
            $this->authenticatedUser(),
            $validated['category'] ?? null,
            isset($validated['student_id']) ? (int) $validated['student_id'] : null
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
        return $this->success([
            'preferences' => $this->notificationService->getPreferences($this->authenticatedUser()),
        ]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $rules = [];
        foreach (ParentNotificationType::categories() as $cat) {
            $rules[$cat] = ['sometimes', 'boolean'];
        }
        $validated = $request->validate($rules);

        $updated = $this->notificationService->updatePreferences($this->authenticatedUser(), $validated);

        return $this->success([
            'preferences' => $updated,
        ], 'تم حفظ إعدادات إشعارات ولي الأمر بنجاح.');
    }
}
