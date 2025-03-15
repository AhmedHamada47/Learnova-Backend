<?php

namespace App\Models\Tenant\Examination;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamCategory extends Model
{
    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
    ];

    public function onlineExams(): HasMany
    {
        return $this->hasMany(OnlineExam::class);
    }

    public function offlineExams(): HasMany
    {
        return $this->hasMany(OfflineExam::class);
    }
}
