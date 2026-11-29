<?php

namespace App\Models;

use App\Enums\AdminNotificationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AdminNotification extends Model
{
    use HasFactory;

    protected $table = 'admin_notifications';

    protected $fillable = [
        'uuid',
        'admin_id',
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
            'type' => AdminNotificationType::class,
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

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function scopeForAdmin(Builder $query, int|User $admin): Builder
    {
        $adminId = $admin instanceof User ? $admin->id : $admin;

        return $query->where($this->getTable().'.admin_id', $adminId);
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
