<?php
return [
    "permissions"=> [
        "roles"=>[
            [
                'name' => 'roles.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'roles.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'roles.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'roles.delete',
                'guard_name' => 'web',
            ],
        ],
        "students"=>[
            [
                'name' => 'students.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'students.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'students.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'students.delete',
                'guard_name' => 'web',
            ],
            [
                'name' => 'students.restore',
                'guard_name' => 'web',
            ],
            [
                'name' => 'students.force-delete',
                'guard_name' => 'web',
            ],
            [
                'name' => 'students.change-status',
                'guard_name' => 'web',
            ],
        ],
        "instructors"=>[
            [
                'name' => 'instructors.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'instructors.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'instructors.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'instructors.delete',
                'guard_name' => 'web',
            ],
            [
                'name' => 'instructors.restore',
                'guard_name' => 'web',
            ],
            [
                'name' => 'instructors.force-delete',
                'guard_name' => 'web',
            ],
        ],
        "educational-categories"=>[
            [
                'name' => 'educational-categories.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-categories.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-categories.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-categories.delete',
                'guard_name' => 'web',
            ],
        ],
        "educational-semesters"=>[
            [
                'name' => 'educational-semesters.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-semesters.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-semesters.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-semesters.delete',
                'guard_name' => 'web',
            ],
        ],
        "education-semesters"=>[
            [
                'name' => 'education-semesters.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'education-semesters.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'education-semesters.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'education-semesters.delete',
                'guard_name' => 'web',
            ],
        ],
        "educational-levels"=>[
            [
                'name' => 'educational-levels.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-levels.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-levels.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-levels.delete',
                'guard_name' => 'web',
            ],
        ],
        "educational-departments"=>[
            [
                'name' => 'educational-departments.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-departments.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-departments.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-departments.delete',
                'guard_name' => 'web',
            ],
        ],
        "educational-courses"=>[
            [
                'name' => 'educational-courses.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-courses.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-courses.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'educational-courses.delete',
                'guard_name' => 'web',
            ],
        ],
        "courses-ideas"=>[
            [
                'name' => 'courses-ideas.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'courses-ideas.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'courses-ideas.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'courses-ideas.delete',
                'guard_name' => 'web',
            ],
        ],
        "lessons"=>[
            [
                'name' => 'lessons.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'lessons.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'lessons.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'lessons.delete',
                'guard_name' => 'web',
            ],
        ],
        "questions"=>[
            [
                'name' => 'questions.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'questions.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'questions.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'questions.delete',
                'guard_name' => 'web',
            ],
        ],
        "exam-categories"=>[
            [
                'name' => 'exam-categories.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'exam-categories.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'exam-categories.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'exam-categories.delete',
                'guard_name' => 'web',
            ],
        ],
        "online-exams"=>[
            [
                'name' => 'online-exams.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'online-exams.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'online-exams.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'online-exams.delete',
                'guard_name' => 'web',
            ],
        ],
        "offline-exams"=>[
            [
                'name' => 'offline-exams.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'offline-exams.marks',
                'guard_name' => 'web',
            ],
            [
                'name' => 'offline-exams.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'offline-exams.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'offline-exams.delete',
                'guard_name' => 'web',
            ],
        ],
        "branches"=>[
            [
                'name' => 'branches.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'branches.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'branches.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'branches.delete',
                'guard_name' => 'web',
            ],
        ],
        "classes"=>[
            [
                'name' => 'classes.view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'classes.create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'classes.update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'classes.delete',
                'guard_name' => 'web',
            ],
        ],
        "dashboard"=>[
            [
                'name' => 'dashboard-view',
                'guard_name' => 'web',
            ],
        ],
    ],
    "roles"=>[
        "super-admin" => [
            'guard_name' => 'web',
            'permissions' => [
                'roles.view',
                'roles.create',
                'roles.update',
                'roles.delete',
                'students.view',
                'students.create',
                'students.update',
                'students.delete',
                'students.restore',
                'students.force-delete',
                'students.change-status',
                'instructors.view',
                'instructors.create',
                'instructors.update',
                'instructors.delete',
                'instructors.restore',
                'instructors.force-delete',
                'educational-categories.view',
                'educational-categories.create',
                'educational-categories.update',
                'educational-categories.delete',
                'educational-semesters.view',
                'educational-semesters.create',
                'educational-semesters.update',
                'educational-semesters.delete',
                'education-semesters.view',
                'education-semesters.create',
                'education-semesters.update',
                'education-semesters.delete',
                'educational-levels.view',
                'educational-levels.create',
                'educational-levels.update',
                'educational-levels.delete',
                'educational-departments.view',
                'educational-departments.create',
                'educational-departments.update',
                'educational-departments.delete',
                'educational-courses.view',
                'educational-courses.create',
                'educational-courses.update',
                'educational-courses.delete',
                'courses-ideas.view',
                'courses-ideas.create',
                'courses-ideas.update',
                'courses-ideas.delete',
                'lessons.view',
                'lessons.create',
                'lessons.update',
                'lessons.delete',
                'questions.view',
                'questions.create',
                'questions.update',
                'questions.delete',
                'exam-categories.view',
                'exam-categories.create',
                'exam-categories.update',
                'exam-categories.delete',
                'online-exams.view',
                'online-exams.create',
                'online-exams.update',
                'online-exams.delete',
                'offline-exams.view',
                'offline-exams.marks',
                'offline-exams.create',
                'offline-exams.update',
                'offline-exams.delete',
                'branches.view',
                'branches.create',
                'branches.update',
                'branches.delete',
                'classes.view',
                'classes.create',
                'classes.update',
                'classes.delete',
                'dashboard-view',
            ]
        ],
        "instructor" => [
            'guard_name' => 'web',
            'permissions' => [

            ]
        ],
    ]
];
