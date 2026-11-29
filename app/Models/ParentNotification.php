<?php

namespace App\Models;

use App\Enums\ParentNotificationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ParentNotification extends Model
{
    use HasFactory;

    protected $table = 'parent_notifications';

    protected $fillable = [
        'uuid',
        'parent_id',
        'student_id',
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
            'type' => ParentNotificationType::class,
            'metadata' => 'array',
            'read_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function scopeForParent(Builder $query, int|User $parent): Builder
    {
        $parentId = $parent instanceof User ? $parent->id : $parent;

        return $query->where($this->getTable().'.parent_id', $parentId);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeInCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopeForStudent(Builder $query, int $studentId): Builder
    {
        return $query->where($this->getTable().'.student_id', $studentId);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
