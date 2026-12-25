<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserAiCreditWallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'plan_tier',
        'plan_credits_total',
        'plan_credits_used',
        'extra_credits_balance',
        'extra_credits_used_cycle',
        'lifetime_credits_used',
        'cycle_starts_at',
        'cycle_resets_at',
        'warning_80_sent_cycle',
        'exhausted_sent_cycle',
    ];

    protected function casts(): array
    {
        return [
            'plan_credits_total' => 'float',
            'plan_credits_used' => 'float',
            'extra_credits_balance' => 'float',
            'extra_credits_used_cycle' => 'float',
            'lifetime_credits_used' => 'float',
            'cycle_starts_at' => 'datetime',
            'cycle_resets_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AiCreditTransaction::class, 'wallet_id');
    }

    public function planCreditsRemaining(): float
    {
        return max(0.0, round((float) $this->plan_credits_total - (float) $this->plan_credits_used, 2));
    }

    public function totalRemainingCredits(): float
    {
        return max(0.0, round($this->planCreditsRemaining() + (float) $this->extra_credits_balance, 2));
    }

    public function usedThisCycle(): float
    {
        return max(0.0, round((float) $this->plan_credits_used + (float) $this->extra_credits_used_cycle, 2));
    }

    public function totalCycleBudget(): float
    {
        return max(0.0, round($this->usedThisCycle() + $this->totalRemainingCredits(), 2));
    }

    public function usagePercent(): float
    {
        $budget = $this->totalCycleBudget();
        if ($budget <= 0.0) {
            return 100.0;
        }

        return min(100.0, max(0.0, round(($this->usedThisCycle() / $budget) * 100.0, 1)));
    }

    public function cycleKey(): string
    {
        $start = $this->cycle_starts_at ?? $this->created_at ?? now();

        return $start->format('Y-m-d');
    }
}
