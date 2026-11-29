<?php

namespace App\Http\Resources\V1\Student;

use App\Enums\StudentNotificationType;
use App\Services\V1\Student\StudentNotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeValue = $this->type instanceof StudentNotificationType
            ? $this->type->value
            : (string) $this->type;

        return [
            'id' => $this->uuid,
            'seqId' => (int) $this->id,
            'type' => $typeValue,
            'category' => (string) $this->category,
            'priority' => (string) ($this->priority ?? 'normal'),
            'titleAr' => StudentNotificationService::sanitizeCopy((string) $this->title_ar),
            'titleEn' => StudentNotificationService::sanitizeCopy((string) $this->title_en),
            'bodyAr' => StudentNotificationService::sanitizeCopy((string) $this->body_ar),
            'bodyEn' => StudentNotificationService::sanitizeCopy((string) $this->body_en),
            'actionUrl' => $this->action_url,
            'actorName' => $this->actor_name,
            'metadata' => is_array($this->metadata) ? $this->metadata : (object) [],
            'isRead' => $this->read_at !== null,
            'readAt' => $this->read_at?->toIso8601String(),
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
