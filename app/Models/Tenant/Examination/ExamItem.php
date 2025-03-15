<?php

namespace App\Models\Tenant\Examination;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ExamItem extends Model
{
    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'order',
        'examable_type',
        'examable_id',
        'linkable_type',
        'linkable_id',
    ];

    public function examable(): MorphTo
    {
        return $this->morphTo();
    }

    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }
}
