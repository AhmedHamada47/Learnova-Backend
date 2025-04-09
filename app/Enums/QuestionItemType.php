<?php

namespace App\Enums;

use App\Models\Examination\ExamStaticQuestionItem;
use App\Models\Examination\RandomQuestionsGroupItem;

enum QuestionItemType: string
{
    case RandomGroup = 'RandomGroup';
    case StaticQuestion = 'StaticQuestion';
}
