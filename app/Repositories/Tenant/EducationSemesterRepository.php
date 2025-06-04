<?php

namespace App\Repositories\Tenant;

use App\Models\Tenant\Education\EducationSemester;

class EducationSemesterRepository
{
    /**
     * Get the active semester.
     *
     * @return EducationSemester
     */
    public function getActive(): EducationSemester
    {
        return EducationSemester::where('active', true)->first() ?? EducationSemester::latest()->first();
    }
}
