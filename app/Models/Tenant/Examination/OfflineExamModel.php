<?php

namespace App\Models\Tenant\Examination;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfflineExamModel extends Model
{
    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'model_code',
        'offline_exam_id',
    ];

    public function offlineExam(): BelongsTo
    {
        return $this->belongsTo(OfflineExam::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(OfflineExamModelsQuestion::class, 'offline_exam_models_id');
    }

    public function studentAnswers(): HasMany
    {
        return $this->hasMany(OfflineExamStudentAnswer::class);
    }
}
