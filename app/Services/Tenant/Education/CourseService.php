<?php

namespace App\Services\Tenant\Education;

use App\Models\Tenant\Education\TeacherCourse;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;

class CourseService
{
    /**
     * Get all course IDs for a teacher in the active semester.
     *
     * @param int $teacherId
     * @return array
     */
    public static function getTeacherCurrentCoursesIDs(int $teacherId): array
    {
        // Get the active semester
        $activeSemester = EducationSemester::where('active', true)->first();
        
        if (!$activeSemester) {
            return [];
        }
        
        // Get all teacher courses in the active semester
        return TeacherCourse::where('user_id', $teacherId)
            ->where('semester_id', $activeSemester->id)
            ->pluck('course_id')
            ->toArray();
    }
    
    /**
     * Get all courses with details for a teacher in the active semester.
     *
     * @param int $teacherId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getTeacherCurrentCourses(int $teacherId)
    {
        // Get the active semester
        $activeSemester = EducationSemester::where('active', true)->first();
        
        if (!$activeSemester) {
            return collect();
        }
        
        // Get all teacher courses with related information
        return TeacherCourse::where('user_id', $teacherId)
            ->where('semester_id', $activeSemester->id)
            ->with([
                'course',
                'course.educationalLevel',
                'course.educationalDepartment',
                'course.ideas' => function ($query) use ($activeSemester) {
                    $query->where('explained_in_semester_id', $activeSemester->id);
                }
            ])
            ->get()
            ->pluck('course');
    }
}