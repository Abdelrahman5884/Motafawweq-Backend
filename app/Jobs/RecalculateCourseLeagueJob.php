<?php

namespace App\Jobs;

use App\Models\CourseLeague;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Asynchronously recalculates course league participant ranks and totals
 * outside student exam submission & daily streak transactions to prevent deadlocks.
 */
class RecalculateCourseLeagueJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 15;

    public function __construct(public int $leagueId) {}

    public function uniqueId(): string
    {
        return 'course-league-recalc:'.$this->leagueId;
    }

    public function handle(): void
    {
        $league = CourseLeague::find($this->leagueId);
        if (! $league) {
            return;
        }

        $league->recalculateRanksAndMetrics();
    }
}
