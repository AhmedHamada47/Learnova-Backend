<?php

namespace App\Models\Tenant\Examination;


use App\Models\Tenant\Examination\Question;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Choice extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'text',
        'is_correct',
        'question_id',
        'order',
    ];

    /**
     * Get the question that owns the choice.
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
