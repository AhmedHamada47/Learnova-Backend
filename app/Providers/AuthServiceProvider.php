<?php

namespace App\Providers;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Education\TeacherCourse;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\Question;
use App\Policies\CourseIdeaPolicy;
use App\Policies\CourseMaterialPolicy;
use App\Policies\CoursePolicy;
use App\Policies\EducationCategoryPolicy;
use App\Policies\EducationDepartmentPolicy;
use App\Policies\EducationLevelPolicy;
use App\Policies\EducationSemesterPolicy;
use App\Policies\OfflineExamPolicy;
use App\Policies\OnlineExamPolicy;
use App\Policies\QuestionPolicy;
use App\Policies\RolePolicy;
use App\Policies\TeacherCoursePolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // Education models
        Course::class => CoursePolicy::class,
        CourseMaterial::class => CourseMaterialPolicy::class,
        CourseIdea::class => CourseIdeaPolicy::class,
        TeacherCourse::class => TeacherCoursePolicy::class,
        EducationCategory::class => EducationCategoryPolicy::class,
        EducationDepartment::class => EducationDepartmentPolicy::class,
        EducationLevel::class => EducationLevelPolicy::class,
        EducationSemester::class => EducationSemesterPolicy::class,
        Question::class => QuestionPolicy::class,
        OnlineExam::class => OnlineExamPolicy::class,
        OfflineExam::class => OfflineExamPolicy::class,

        // Roles
        Role::class => RolePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Implicitly grant "Super Admin" role all permissions
        Gate::before(function ($user, $ability) {
            if ($user->hasRole('super-admin')) {
                return true;
            }
        });
    }
}
