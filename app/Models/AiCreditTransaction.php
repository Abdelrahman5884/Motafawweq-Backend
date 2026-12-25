<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AiCreditTransaction extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    public const TYPE_PLAN_GRANT = 'plan_grant';

    public const TYPE_CYCLE_RESET = 'cycle_reset';

    public const TYPE_TOPUP_APPROVED = 'topup_approved';

    public const TYPE_AI_DEDUCTION = 'ai_deduction';

    public const TYPE_AI_REFUND = 'ai_refund';

    public const TYPE_ADMIN_ADJUSTMENT = 'admin_adjustment';

    protected $fillable = [
        'uuid',
        'user_id',
        'wallet_id',
        'type',
        'amount',
        'balance_after',
        'plan_credits_delta',
        'extra_credits_delta',
        'cost_egp',
        'unit_type',
        'unit_value',
        'reference_type',
        'reference_id',
        'description_ar',
        'description_en',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'balance_after' => 'float',
            'plan_credits_delta' => 'float',
            'extra_credits_delta' => 'float',
            'cost_egp' => 'float',
            'unit_value' => 'float',
            'meta' => 'array',
            'created_at' => 'datetime',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(UserAiCreditWallet::class, 'wallet_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toFrontendArray(): array
    {
        return [
            'id' => $this->uuid,
            'type' => $this->type,
            'amount' => round((float) $this->amount, 2),
            'balanceAfter' => round((float) $this->balance_after, 2),
            'costEgp' => round((float) $this->cost_egp, 2),
            'unitType' => $this->unit_type,
            'unitValue' => $this->unit_value !== null ? round((float) $this->unit_value, 2) : null,
            'descriptionAr' => $this->description_ar,
            'descriptionEn' => $this->description_en ?: $this->description_ar,
            'createdAt' => $this->created_at?->toIso8601String(),
            'createdDate' => $this->created_at?->format('Y-m-d H:i'),
        ];
    }
}
