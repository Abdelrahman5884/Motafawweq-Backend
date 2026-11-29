<?php

namespace App\Http\Resources\V1\Parent;

use App\Enums\ParentNotificationType;
use App\Models\ParentNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ParentNotification */
class ParentNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeVal = $this->type instanceof ParentNotificationType
            ? $this->type->value
            : (string) $this->type;

        $meta = is_array($this->metadata) ? $this->metadata : [];
        $childName = $this->relationLoaded('student') && $this->student
            ? $this->student->name
            : ($meta['childName'] ?? null);

        return [
            'id' => $this->uuid,
            'seqId' => (int) $this->id,
            'studentId' => $this->student_id !== null ? (int) $this->student_id : null,
            'childName' => $childName,
            'type' => $typeVal,
            'category' => (string) $this->category,
            'priority' => (string) ($this->priority ?: 'normal'),
            'titleAr' => (string) $this->title_ar,
            'titleEn' => (string) $this->title_en,
            'bodyAr' => (string) $this->body_ar,
            'bodyEn' => (string) $this->body_en,
            'actionUrl' => $this->action_url,
            'actorName' => $this->actor_name,
            'metadata' => $meta,
            'isRead' => $this->read_at !== null,
            'readAt' => $this->read_at?->toIso8601String(),
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
