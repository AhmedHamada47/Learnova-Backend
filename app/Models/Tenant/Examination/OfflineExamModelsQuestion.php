<?php

namespace App\Models\Tenant\Examination;

use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfflineExamModelsQuestion extends Model
{
    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'offline_exam_models_id',
        'max_mark',
        'creator_id',
        'question_id',
    ];

    public function offlineExamModel(): BelongsTo
    {
        return $this->belongsTo(OfflineExamModel::class, 'offline_exam_models_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
