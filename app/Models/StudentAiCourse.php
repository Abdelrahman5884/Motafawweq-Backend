<?php

namespace App\Models;

use App\Traits\BelongsToStudent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class StudentAiCourse extends Model
{
    use BelongsToStudent, HasFactory;

    protected $fillable = [
        'uuid',
        'student_id',
        'title_ar',
        'subject_ar',
        'description_ar',
        'color',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
            if (empty($model->color)) {
                $model->color = '#0284C7';
            }
        });
    }

    public function lectures(): HasMany
    {
        return $this->hasMany(StudentConvertedLecture::class, 'ai_course_id');
    }
}
