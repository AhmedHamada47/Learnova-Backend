<?php

namespace App\Models\Tenant\Education;

use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseIdea extends Model
{
    use HasFactory;
    protected $table = 'course_ideas';

    protected $fillable = [
        'name',
        'order',
        'user_id',
        'explained_at',
        'explained_by',
        'explained_in_semester_id',
        'course_id',
    ];

    protected $casts = [
        'explained_at' => 'datetime',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function explainedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'explained_by');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(EducationSemester::class, 'explained_in_semester_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
