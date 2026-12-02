<?php

namespace App\Http\Resources\V1\Teacher;

use App\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

class StudyGroupResource extends BaseJsonResource
{
    /**
     * Transform the study group into the frontend structure expected by ClassCard and ClassManager.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $slots = $this->relationLoaded('scheduleSlots') ? $this->scheduleSlots : collect();
        $scheduleEn = $this->resolveEnglishSchedule($this->schedule_en, $this->schedule_ar, $slots);

        return [
            'id' => $this->uuid,
            'courseId' => $this->course?->uuid,
            'courseTitleAr' => $this->course?->title_ar,
            'courseTitleEn' => $this->course?->title_en ?? $this->course?->title_ar,
            'nameAr' => $this->name_ar,
            'nameEn' => $this->name_en ?? $this->name_ar,
            'subjectAr' => $this->subject_ar,
            'subjectEn' => $this->subject_en ?? $this->subject_ar,
            'gradeAr' => $this->grade_ar,
            'gradeEn' => $this->grade_en ?? $this->grade_ar,
            'centerName' => $this->center_name,
            'hallName' => $this->hall_name,
            'scheduleAr' => $this->schedule_ar,
            'scheduleEn' => $scheduleEn,
            'priceEgp' => (float) $this->price_egp,
            'maxStudents' => (int) $this->max_students,
            'joinCode' => $this->join_code,
            'qrCodeData' => 'MOTAFAWWEQ:JOIN:'.$this->join_code,
            'enrolledCount' => (int) ($this->enrolled_count ?? 0),
            'pendingCount' => (int) ($this->pending_count ?? 0),
            'status' => $this->status,
            'scheduleSlots' => GroupScheduleSlotResource::collection($slots)->resolve($request),
            'createdAt' => $this->formatDate($this->created_at),
            'updatedAt' => $this->formatDate($this->updated_at),
        ];
    }

    /**
     * Format an English schedule summary from structured slots when stored schedule_en is missing or contains Arabic text.
     */
    protected function resolveEnglishSchedule(?string $storedEn, ?string $storedAr, $slots): string
    {
        $cleanEn = trim((string) $storedEn);
        if ($cleanEn !== '' && ! preg_match('/\p{Arabic}/u', $cleanEn)) {
            return $cleanEn;
        }

        if ($slots && $slots->isNotEmpty()) {
            $dayMap = [
                'saturday' => 'Sat',
                'sunday' => 'Sun',
                'monday' => 'Mon',
                'tuesday' => 'Tue',
                'wednesday' => 'Wed',
                'thursday' => 'Thu',
                'friday' => 'Fri',
            ];
            $days = $slots->map(function ($s) use ($dayMap) {
                $key = strtolower((string) ($s->day_of_week instanceof \BackedEnum ? $s->day_of_week->value : $s->day_of_week));

                return $dayMap[$key] ?? ucfirst($key);
            })->unique()->values()->all();

            $first = $slots->first();
            $formatTime = static function (?string $t): string {
                if (! $t || ! str_contains($t, ':')) {
                    return (string) $t;
                }
                [$h, $m] = array_map('intval', explode(':', $t));
                $ampm = $h >= 12 ? 'PM' : 'AM';
                $h12 = $h % 12 ?: 12;

                return sprintf('%d:%02d %s', $h12, $m, $ampm);
            };
            $timeRange = trim($formatTime($first->start_time).' - '.$formatTime($first->end_time));

            return implode(' & ', $days).($timeRange !== '-' ? " • {$timeRange}" : '');
        }

        return $cleanEn !== '' ? $cleanEn : (string) ($storedAr ?? '');
    }
}
