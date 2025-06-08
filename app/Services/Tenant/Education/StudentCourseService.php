<?php

namespace App\Services\Tenant\Education;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\StudentCourseEnrollment;
use App\Models\Tenant\Education\EducationSemester;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class StudentCourseService
{
    /**
     * Get all available courses with pagination and filtering
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getAllCourses(array $filters = [], int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        $query = Course::query()
            ->with(['educationLevel', 'educationDepartment']);

        // Apply search filter
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                    ->orWhere('code', 'like', "%{$filters['search']}%");
            });
        }

        // Apply level filter
        if (!empty($filters['level_id'])) {
            $query->where('educational_level_id', $filters['level_id']);
        }

        // Apply department filter
        if (!empty($filters['department_id'])) {
            $query->where('educational_department_id', $filters['department_id']);
        }

        return $query->orderBy('name')->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Transform course data for API response
     *
     * @param mixed $courses
     * @return Collection
     */
    public function transformCoursesData($courses): Collection
    {
        return $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'course_name' => $course->name,
                'course_code' => $course->code,
                'department' => $course->educationDepartment ? $course->educationDepartment->name : null,
                'level' => $course->educationLevel ? $course->educationLevel->name : null,
                'color' => $course->color,
                'image' => $course->image ?? null,
            ];
        });
    }

    /**
     * Register student for multiple courses
     *
     * @param object $student
     * @param array $courseIds
     * @param int|null $semesterId
     * @return array
     * @throws \Exception
     */
    public function registerStudentForCourses(object $student, array $courseIds, ?int $semesterId = null): array
    {
        // Validate student education level
        $studentLevelId = $student->extra_info['education_level_id'] ?? null;
        if (!$studentLevelId) {
            throw new \Exception('Student education level is not set');
        }

        // Get or validate semester
        $semester = $this->getValidSemester($semesterId);
        
        // Validate courses for student's education level
        $this->validateCoursesForStudentLevel($courseIds, $studentLevelId);
        
        // Validate course availability in semester
        $this->validateCourseAvailability($courseIds, $semester->id);
        
        // Check for existing enrollments
        $this->checkExistingEnrollments($student->id, $courseIds, $semester->id);
        
        // Check if student has already passed courses
        $this->checkPassedCourses($student, $courseIds);
        
        // Check prerequisites
        $this->validatePrerequisites($student, $courseIds);
        
        // Create enrollments
        return $this->createEnrollments($student->id, $courseIds, $semester->id);
    }

    /**
     * Get courses that student has registered for
     *
     * @param object $student
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getStudentRegisteredCourses(object $student, int $perPage = 15): LengthAwarePaginator
    {
        $passedCourseIds = $this->getPassedCourseIds($student);

        $registrations = StudentCourseEnrollment::where('user_id', $student->id)
            ->with(['course', 'semester'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $registrations->getCollection()->transform(function ($registration) use ($passedCourseIds) {
            $isPassed = in_array($registration->course_id, $passedCourseIds);

            return [
                'id' => $registration->id,
                'course' => [
                    'id' => $registration->course->id,
                    'name' => $registration->course->name,
                    'code' => $registration->course->code,
                    'color' => $registration->course->color,
                ],
                'semester' => [
                    'id' => $registration->semester->id,
                    'name' => $registration->semester->name,
                    'active' => $registration->semester->active,
                ],
                'status' => $isPassed ? 'passed' : 'registered',
                'passed' => $isPassed,
                'registered_at' => $registration->created_at?->format('Y-m-d H:i:s'),
            ];
        });

        return $registrations;
    }

    /**
     * Get available courses for student registration
     *
     * @param object $student
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return array
     */
    public function getAvailableCoursesForStudent(object $student, array $filters = [], int $perPage = 15, int $page = 1): array
    {
        // Get student's education level
        $studentEducationLevelId = $student->extra_info['education_level_id'] ?? null;
        if (!$studentEducationLevelId) {
            throw new \Exception('Student education level is not set');
        }

        // Get active semester
        $semester = EducationSemester::where('active', true)->first();
        if (!$semester) {
            throw new \Exception('No active semester found');
        }

        // Get already registered, passed, and available course IDs
        $registeredCourseIds = $this->getStudentRegisteredCourseIds($student->id, $semester->id);
        $passedCourseIds = $this->getPassedCourseIds($student);
        $availableCourseIds = $this->getAvailableCourseIds($semester->id);

        // Build query for student's level courses
        $query = Course::where('educational_level_id', $studentEducationLevelId)
            ->whereIn('id', $availableCourseIds)
            ->whereNotIn('id', $registeredCourseIds)
            ->whereNotIn('id', $passedCourseIds)
            ->orderBy('name');

        // Apply search filter
        if (!empty($filters['search'])) {
            $query->where(function($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                    ->orWhere('code', 'like', "%{$filters['search']}%");
            });
        }

        // Get all courses and filter by prerequisites
        $allCourses = $query->get();
        $availableCourses = $allCourses->filter(function ($course) use ($student) {
            return $this->hasMetPrerequisites($course, $student);
        });

        // Manual pagination
        $total = $availableCourses->count();
        $paginatedCourses = $availableCourses->forPage($page, $perPage);

        // Transform data
        $transformedCourses = $paginatedCourses->map(function ($course) {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'color' => $course->color,
                'prerequisites' => $this->getCoursePrerequisites($course),
            ];
        });

        return [
            'courses' => $transformedCourses->values(),
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($total / $perPage),
            ],
            'semester' => [
                'id' => $semester->id,
                'name' => $semester->name,
            ]
        ];
    }

    /**
     * Get or validate semester
     *
     * @param int|null $semesterId
     * @return EducationSemester
     * @throws \Exception
     */
    private function getValidSemester(?int $semesterId = null): EducationSemester
    {
        if ($semesterId) {
            $semester = EducationSemester::find($semesterId);
            if (!$semester || !$semester->active) {
                throw new \Exception('Registration is not open for the selected semester');
            }
            return $semester;
        }

        $activeSemester = EducationSemester::where('active', true)->first();
        if (!$activeSemester) {
            throw new \Exception('No active semester found');
        }

        return $activeSemester;
    }

    /**
     * Validate courses match student's education level
     *
     * @param array $courseIds
     * @param int $studentLevelId
     * @throws \Exception
     */
    private function validateCoursesForStudentLevel(array $courseIds, int $studentLevelId): void
    {
        $invalidCourses = Course::whereIn('id', $courseIds)
            ->where('educational_level_id', '!=', $studentLevelId)
            ->pluck('name')
            ->toArray();

        if (!empty($invalidCourses)) {
            throw new \Exception('The following courses are not available for your education level: ' . implode(', ', $invalidCourses));
        }
    }

    /**
     * Validate course availability in semester
     *
     * @param array $courseIds
     * @param int $semesterId
     * @throws \Exception
     */
    private function validateCourseAvailability(array $courseIds, int $semesterId): void
    {
        $availableCourseIds = TeacherCourse::where('semester_id', $semesterId)
            ->whereHas('teacher', function($query) {
                $query->whereIn('type', ['instructor', 'moderator']);
            })
            ->whereIn('course_id', $courseIds)
            ->distinct()
            ->pluck('course_id')
            ->toArray();

        $unavailableCourseIds = array_diff($courseIds, $availableCourseIds);
        if (!empty($unavailableCourseIds)) {
            $unavailableCourseNames = Course::whereIn('id', $unavailableCourseIds)->pluck('name')->implode(', ');
            throw new \Exception('The following courses are not available in this semester: ' . $unavailableCourseNames);
        }
    }

    /**
     * Check for existing enrollments
     *
     * @param int $studentId
     * @param array $courseIds
     * @param int $semesterId
     * @throws \Exception
     */
    private function checkExistingEnrollments(int $studentId, array $courseIds, int $semesterId): void
    {
        $existingEnrollments = StudentCourseEnrollment::where('user_id', $studentId)
            ->where('semester_id', $semesterId)
            ->whereIn('course_id', $courseIds)
            ->where('status', 'active')
            ->pluck('course_id')
            ->toArray();

        if (!empty($existingEnrollments)) {
            $existingCourseNames = Course::whereIn('id', $existingEnrollments)->pluck('name')->implode(', ');
            throw new \Exception('You are already registered for the following courses: ' . $existingCourseNames);
        }
    }

    /**
     * Check if student has already passed courses
     *
     * @param object $student
     * @param array $courseIds
     * @throws \Exception
     */
    private function checkPassedCourses(object $student, array $courseIds): void
    {
        $passedCourseIds = $this->getPassedCourseIds($student);
        $alreadyPassedIds = array_intersect($courseIds, $passedCourseIds);

        if (!empty($alreadyPassedIds)) {
            $passedCourseNames = Course::whereIn('id', $alreadyPassedIds)->pluck('name')->implode(', ');
            throw new \Exception('You have already passed the following courses: ' . $passedCourseNames);
        }
    }

    /**
     * Validate prerequisites for all courses
     *
     * @param object $student
     * @param array $courseIds
     * @throws \Exception
     */
    private function validatePrerequisites(object $student, array $courseIds): void
    {
        $courses = Course::whereIn('id', $courseIds)->get();
        $prerequisiteErrors = [];

        foreach ($courses as $course) {
            if (!$this->hasMetPrerequisites($course, $student)) {
                $unmetPrerequisites = $this->getCoursePrerequisites($course);
                $prerequisiteErrors[] = [
                    'course' => $course->name,
                    'unmet_prerequisites' => $unmetPrerequisites
                ];
            }
        }

        if (!empty($prerequisiteErrors)) {
            throw new \Exception('Prerequisites not met for some courses');
        }
    }

    /**
     * Create course enrollments
     *
     * @param int $studentId
     * @param array $courseIds
     * @param int $semesterId
     * @return array
     * @throws \Exception
     */
    private function createEnrollments(int $studentId, array $courseIds, int $semesterId): array
    {
        DB::beginTransaction();

        try {
            $newEnrollments = [];
            foreach ($courseIds as $courseId) {
                $enrollment = StudentCourseEnrollment::create([
                    'user_id' => $studentId,
                    'course_id' => $courseId,
                    'semester_id' => $semesterId,
                    'status' => 'active',
                    'enrollment_date' => now()->toDateString(),
                ]);

                $newEnrollments[] = $enrollment;
            }

            DB::commit();
            return $newEnrollments;

        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception('Failed to register for courses: ' . $e->getMessage());
        }
    }

    /**
     * Get course IDs that student has passed
     *
     * @param object $student
     * @return array
     */
    public function getPassedCourseIds(object $student): array
    {
        $passedCourses = [];

        try {
            // Get passed courses from online exams
            $onlinePassedCourses = DB::table('online_passed_exams')
                ->join('online_exams', 'online_passed_exams.online_exam_id', '=', 'online_exams.id')
                ->where('online_passed_exams.user_id', $student->id)
                ->where('online_passed_exams.student_percentage', '>=', 50)
                ->where('online_passed_exams.is_finished', true)
                ->distinct()
                ->pluck('online_exams.course_id')
                ->toArray();

            // Get passed courses from offline exams
            $offlinePassedCourses = DB::table('offline_exam_student_answers')
                ->join('offline_exam_models', 'offline_exam_student_answers.offline_exam_model_id', '=', 'offline_exam_models.id')
                ->join('offline_exams', 'offline_exam_models.offline_exam_id', '=', 'offline_exams.id')
                ->where('offline_exam_student_answers.user_id', $student->id)
                ->whereRaw('(offline_exam_student_answers.student_awarded_mark / offline_exams.total_marks) * 100 >= 50')
                ->distinct()
                ->pluck('offline_exams.course_id')
                ->toArray();

            $passedCourses = array_unique(array_merge($onlinePassedCourses, $offlinePassedCourses));

        } catch (\Exception $e) {
            // If there's an error, return empty array
            $passedCourses = [];
        }

        return $passedCourses;
    }

    /**
     * Get course IDs student is registered for in specific semester
     *
     * @param int $studentId
     * @param int $semesterId
     * @return array
     */
    private function getStudentRegisteredCourseIds(int $studentId, int $semesterId): array
    {
        return StudentCourseEnrollment::where('user_id', $studentId)
            ->where('semester_id', $semesterId)
            ->where('status', 'active')
            ->pluck('course_id')
            ->toArray();
    }

    /**
     * Get available course IDs for semester
     *
     * @param int $semesterId
     * @return array
     */
    private function getAvailableCourseIds(int $semesterId): array
    {
        return TeacherCourse::where('semester_id', $semesterId)
            ->whereHas('teacher', function($query) {
                $query->whereIn('type', ['instructor', 'moderator']);
            })
            ->distinct()
            ->pluck('course_id')
            ->toArray();
    }

    /**
     * Check if student has met prerequisites for a course
     *
     * @param Course $course
     * @param object $student
     * @return bool
     */
    public function hasMetPrerequisites(Course $course, object $student): bool
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable('course_prerequisites')) {
                return true;
            }

            $prerequisites = DB::table('course_prerequisites')
                ->where('course_id', $course->id)
                ->get();

            if ($prerequisites->isEmpty()) {
                return true;
            }

            $passedCourseIds = $this->getPassedCourseIds($student);

            foreach ($prerequisites as $prerequisite) {
                if (!in_array($prerequisite->prerequisite_course_id, $passedCourseIds)) {
                    return false;
                }
            }

            return true;

        } catch (\Exception $e) {
            return true;
        }
    }

    /**
     * Get prerequisites for a course
     *
     * @param Course $course
     * @return array
     */
    public function getCoursePrerequisites(Course $course): array
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable('course_prerequisites')) {
                return [];
            }

            return DB::table('course_prerequisites')
                ->join('courses', 'course_prerequisites.prerequisite_course_id', '=', 'courses.id')
                ->where('course_prerequisites.course_id', $course->id)
                ->select('courses.id', 'courses.name', 'courses.code')
                ->get()
                ->toArray();

        } catch (\Exception $e) {
            return [];
        }
    }
}
