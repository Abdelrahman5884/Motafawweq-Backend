<?php

namespace App\Http\Resources\V1\Admin;

use App\Enums\AdminNotificationType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeValue = $this->type instanceof AdminNotificationType
            ? $this->type->value
            : (string) $this->type;
        $priority = (string) ($this->priority ?? 'normal');

        return [
            'id' => $this->uuid,
            'seqId' => (int) $this->id,
            'type' => $typeValue,
            'category' => (string) $this->category,
            'priority' => $priority,
            'isAlarm' => $priority === 'alarm',
            'titleAr' => (string) $this->title_ar,
            'titleEn' => (string) $this->title_en,
            'bodyAr' => (string) $this->body_ar,
            'bodyEn' => (string) $this->body_en,
            'actionUrl' => $this->action_url,
            'actorName' => $this->actor_name,
            'metadata' => is_array($this->metadata) ? $this->metadata : (object) [],
            'isRead' => $this->read_at !== null,
            'readAt' => $this->read_at?->toIso8601String(),
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
