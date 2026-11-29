<?php

namespace App\Models;

use App\Enums\TeacherNotificationType;
use App\Traits\BelongsToTeacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherNotification extends Model
{
    use BelongsToTeacher, HasFactory;

    protected $table = 'teacher_notifications';

    protected $fillable = [
        'uuid',
        'teacher_id',
        'type',
        'category',
        'priority',
        'title_ar',
        'title_en',
        'body_ar',
        'body_en',
        'action_url',
        'actor_name',
        'metadata',
        'dedupe_key',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => TeacherNotificationType::class,
            'metadata' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeInCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
