<?php

namespace App\Models\Tenant\Examination;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class StaticQuestion extends Model
{
    protected $fillable = [
        'question_id',
        'question_mark',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function examItems(): MorphMany
    {
        return $this->morphMany(ExamItem::class, 'linkable');
    }
}
