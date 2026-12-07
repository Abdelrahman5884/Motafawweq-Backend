<?php

namespace App\Models;

use App\Enums\LeagueDuration;
use App\Enums\LeagueTier;
use App\Traits\BelongsToTeacher;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CourseLeague extends Model
{
    use BelongsToTeacher, HasFactory, SoftDeletes;

    protected $table = 'course_leagues';

    protected $fillable = [
        'teacher_id',
        'course_id',
        'study_group_id',
        'title_ar',
        'course_name_ar',
        'group_name_ar',
        'duration_type',
        'duration_days',
        'is_active',
        'starts_at',
        'ends_at',
        'crowned_at',
        'total_competitors',
    ];

    protected function casts(): array
    {
        return [
            'duration_type' => LeagueDuration::class,
            'duration_days' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'crowned_at' => 'datetime',
            'total_competitors' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function studyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class, 'study_group_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(LeagueParticipant::class, 'course_league_id')->orderBy('rank');
    }

    /**
     * Whether the teacher has officially crowned winners and stopped this league.
     */
    public function isCrowned(): bool
    {
        return $this->crowned_at !== null;
    }

    /**
     * Whether this league has ended (either by teacher crowning, manual end, or passing ends_at).
     */
    public function isConcluded(): bool
    {
        return $this->crowned_at !== null
            || ! $this->is_active
            || ($this->ends_at !== null && $this->ends_at->isPast());
    }

    /**
     * Compute remaining days in current league round.
     */
    public function roundDaysRemaining(): int
    {
        if ($this->isConcluded() || ! $this->ends_at) {
            return 0;
        }

        $hours = Carbon::now()->diffInHours($this->ends_at, false);

        return $hours > 0 ? (int) ceil($hours / 24) : 0;
    }

    /**
     * Recalculate participant rankings, badges, tiers and movement arrows based on XP.
     * Uses batched SQL CASE updates (1 query per 200 rows instead of N sequential UPDATEs).
     */
    public function recalculateRanksAndMetrics(): self
    {
        $participants = $this->participants()
            ->reorder()
            ->orderByDesc('xp_points')
            ->orderByDesc('streak_days')
            ->orderBy('id')
            ->get(['id', 'rank', 'xp_points', 'streak_days']);

        $rows = [];
        $rank = 1;
        foreach ($participants as $participant) {
            $prev = $participant->rank;
            $newRank = $rank;

            $movement = 'same';
            if ($prev !== null && $prev > 0) {
                if ($newRank < $prev) {
                    $movement = 'up';
                } elseif ($newRank > $prev) {
                    $movement = 'down';
                }
            }

            $tier = LeagueTier::resolveFromXp((int) $participant->xp_points)->value;

            $badge = match ($newRank) {
                1 => 'بطل الكورس',
                2 => 'وصيف الكورس',
                3 => 'المركز الثالث',
                4, 5, 6 => 'نجم متألق',
                default => 'منافس نشط',
            };

            $rows[] = [
                'id' => (int) $participant->id,
                'previous_rank' => $prev !== null ? (int) $prev : null,
                'rank' => $newRank,
                'movement' => $movement,
                'tier' => $tier,
                'badge_title_ar' => $badge,
            ];

            $rank++;
        }

        if ($rows !== []) {
            $now = now()->toDateTimeString();
            foreach (array_chunk($rows, 200) as $chunk) {
                $ids = [];
                $prevCases = [];
                $rankCases = [];
                $moveCases = [];
                $tierCases = [];
                $badgeCases = [];
                $bindingsPrev = [];
                $bindingsRank = [];
                $bindingsMove = [];
                $bindingsTier = [];
                $bindingsBadge = [];

                foreach ($chunk as $r) {
                    $ids[] = $r['id'];
                    if ($r['previous_rank'] === null) {
                        $prevCases[] = 'WHEN ? THEN NULL';
                        $bindingsPrev[] = $r['id'];
                    } else {
                        $prevCases[] = 'WHEN ? THEN ?';
                        $bindingsPrev[] = $r['id'];
                        $bindingsPrev[] = $r['previous_rank'];
                    }
                    $rankCases[] = 'WHEN ? THEN ?';
                    $bindingsRank[] = $r['id'];
                    $bindingsRank[] = $r['rank'];

                    $moveCases[] = 'WHEN ? THEN ?';
                    $bindingsMove[] = $r['id'];
                    $bindingsMove[] = $r['movement'];

                    $tierCases[] = 'WHEN ? THEN ?';
                    $bindingsTier[] = $r['id'];
                    $bindingsTier[] = $r['tier'];

                    $badgeCases[] = 'WHEN ? THEN ?';
                    $bindingsBadge[] = $r['id'];
                    $bindingsBadge[] = $r['badge_title_ar'];
                }

                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $sql = sprintf(
                    'UPDATE league_participants SET previous_rank = CASE id %s END, `rank` = CASE id %s END, movement = CASE id %s END, tier = CASE id %s END, badge_title_ar = CASE id %s END, updated_at = ? WHERE id IN (%s)',
                    implode(' ', $prevCases),
                    implode(' ', $rankCases),
                    implode(' ', $moveCases),
                    implode(' ', $tierCases),
                    implode(' ', $badgeCases),
                    $placeholders
                );

                \Illuminate\Support\Facades\DB::update($sql, array_merge(
                    $bindingsPrev,
                    $bindingsRank,
                    $bindingsMove,
                    $bindingsTier,
                    $bindingsBadge,
                    [$now],
                    $ids
                ));
            }
        }

        $this->update([
            'total_competitors' => $participants->count(),
        ]);

        return $this;
    }
}
