<?php

namespace App\Jobs;

use App\Models\Exam;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Asynchronously recalculates exam submission count, average score, and pass rate
 * so concurrent student exam submissions never contend on the shared `exams` row lock.
 */
class RecalculateExamPerformanceJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 15;

    public function __construct(public int $examId) {}

    public function uniqueId(): string
    {
        return 'exam-perf:'.$this->examId;
    }

    public function handle(): void
    {
        $exam = Exam::find($this->examId);
        if (! $exam) {
            return;
        }

        $exam->recalculatePerformanceMetrics();
    }
}
