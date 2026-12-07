<?php

namespace App\Http\Resources\V1\Teacher;

use App\Enums\ExamQuestionType;
use App\Enums\ExamStatus;
use App\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

class TeacherExamResource extends BaseJsonResource
{
    /**
     * Transform the exam into the frontend payload for TeacherExamsView.jsx.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof ExamStatus
            ? $this->status->value
            : (string) ($this->status ?? 'active');

        $allQuestions = $this->relationLoaded('questions') ? $this->questions : collect();
        $hasEssayQuestions = $allQuestions->contains(function ($q) {
            $type = $q->type instanceof ExamQuestionType ? $q->type->value : (string) $q->type;

            return $type === ExamQuestionType::ESSAY->value;
        });

        $questions = $allQuestions;
        $filterType = $request->query('question_type');
        if ($filterType && in_array($filterType, ['mcq', 'true_false', 'essay'], true)) {
            $questions = $allQuestions->filter(fn ($q) => ($q->type instanceof ExamQuestionType ? $q->type->value : (string) $q->type) === $filterType)->values();
        }

        $totalSubmissionsCount = $this->getAttribute('total_submissions_count');
        $pendingGradingCount = $this->getAttribute('pending_grading_count');
        $gradedSubmissionsCount = $this->getAttribute('graded_submissions_count');

        return [
            'id' => $this->uuid,
            'uuid' => $this->uuid,
            'titleAr' => $this->title_ar,
            'titleEn' => $this->title_en ?? $this->title_ar,
            'courseId' => $this->whenLoaded('course', fn () => $this->course?->uuid),
            'courseTitleAr' => $this->course_title_ar ?: ($this->whenLoaded('course', fn () => $this->course?->title_ar) ?? 'المقرر الدراسي'),
            'studyGroupId' => $this->relationLoaded('studyGroup') ? $this->studyGroup?->uuid : null,
            'studyGroupNameAr' => $this->relationLoaded('studyGroup') ? $this->studyGroup?->name_ar : null,
            'centerId' => $this->center_id ? (int) $this->center_id : null,
            'centerNameAr' => $this->relationLoaded('studyGroup') && $this->studyGroup?->center_id
                ? ($this->studyGroup->center_name ?: null)
                : null,
            'isCenterExam' => $this->center_id !== null,
            'teacherId' => $this->teacher_id ? (int) $this->teacher_id : null,
            'teacherNameAr' => $this->relationLoaded('teacher') ? ($this->teacher?->name ?? '') : null,
            'stage' => $this->stage,
            'gradeAr' => $this->grade_ar,
            'durationMinutes' => (int) $this->duration_minutes,
            'fullMark' => (int) $this->full_mark,
            'passScore' => (int) $this->pass_score,
            'questionsCount' => (int) $this->questions_count,
            'hasEssayQuestions' => $hasEssayQuestions,
            'status' => $status,
            'showResults' => (bool) $this->show_results,
            'isBubbleSheet' => (bool) $this->is_bubble_sheet,
            'dueDate' => $this->due_date?->toDateString(),
            'startsAt' => $this->formatDate($this->starts_at),
            'avgScore' => (float) $this->avg_score,
            'passRate' => (float) $this->pass_rate,
            'topScoreCount' => (int) $this->top_score_count,
            'submissionsCount' => $totalSubmissionsCount !== null ? (int) $totalSubmissionsCount : (int) $this->submissions_count,
            'gradedSubmissionsCount' => $gradedSubmissionsCount !== null ? (int) $gradedSubmissionsCount : (int) $this->submissions_count,
            'pendingGradingCount' => $pendingGradingCount !== null ? (int) $pendingGradingCount : 0,
            'questions' => TeacherExamQuestionResource::collection($questions)->resolve($request),
            'createdAt' => $this->formatDate($this->created_at),
            'updatedAt' => $this->formatDate($this->updated_at),
        ];
    }
}
