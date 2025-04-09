<?php

namespace App\Enums;

enum UserType : string
{
    case MODERATOR = 'moderator';
    case INSTRUCTOR = 'instructor';
    case STUDENT = 'student';
}
