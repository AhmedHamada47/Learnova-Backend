<?php

namespace App\Models\Tenant\Examination;

use App\Models\Tenant\Education\CourseIdea;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class RandomQuestionsGroup extends Model
{
    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'question_count',
        'hardness_level',
        'question_mark',
        'course_idea_id',
    ];

    protected $casts = [
        'question_mark' => 'float',
    ];

    public function courseIdea(): BelongsTo
    {
        return $this->belongsTo(CourseIdea::class);
    }

    public function examItems(): MorphMany
    {
        return $this->morphMany(ExamItem::class, 'linkable');
    }
}
