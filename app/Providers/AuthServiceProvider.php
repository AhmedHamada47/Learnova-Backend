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
use App\Models\Tenant\Examination\OnlinePassedExam;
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
use App\Policies\StudentExamPolicy;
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
        OnlinePassedExam::class => StudentExamPolicy::class,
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

        // Register custom gates for student exam access
        $this->registerStudentExamGates();

        // Implicitly grant "Super Admin" role all permissions
        Gate::before(function ($user, $ability) {
            if ($user->hasRole('super-admin')) {
                return true;
            }
        });

        // Define AI admin access gate
        Gate::define('access-ai-admin', function ($user) {
            // Only moderators and instructors can access AI admin features
            return in_array($user->type, ['moderator', 'instructor']);
        });

        // Define AI training management gate (more restrictive)
        Gate::define('manage-ai-training', function ($user) {
            // Only moderators can manage AI training
            return $user->type === 'moderator';
        });

        // Define AI analytics access gate
        Gate::define('access-ai-analytics', function ($user) {
            // Moderators and instructors can access AI analytics
            return in_array($user->type, ['moderator', 'instructor']);
        });
    }

    /**
     * Register custom gates for student exam access.
     */
    private function registerStudentExamGates(): void
    {
        Gate::define('takeExam', function ($user, $exam) {
            return app(\App\Policies\StudentExamPolicy::class)->takeExam($user, $exam);
        });

        Gate::define('accessQuestions', function ($user, $exam) {
            return app(\App\Policies\StudentExamPolicy::class)->accessQuestions($user, $exam);
        });

        Gate::define('viewExamAnswers', function ($user, $passedExam) {
            return app(\App\Policies\StudentExamPolicy::class)->viewAnswers($user, $passedExam);
        });

        Gate::define('continueExam', function ($user, $exam) {
            return app(\App\Policies\StudentExamPolicy::class)->continueExam($user, $exam);
        });

        Gate::define('startNewAttempt', function ($user, $exam) {
            return app(\App\Policies\StudentExamPolicy::class)->startNewAttempt($user, $exam);
        });
    }
}
