<?php

namespace App\Models\Tenant\Examination;

use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfflineExamStudentAnswer extends Model
{
    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'student_awarded_mark',
        'user_id',
        'offline_exam_model_id',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function offlineExamModel(): BelongsTo
    {
        return $this->belongsTo(OfflineExamModel::class);
    }
}
