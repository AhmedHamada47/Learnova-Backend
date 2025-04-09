<?php

namespace App\Enums;

enum QuestionType : string
{
    case MultipleChoice = 'MultipleChoice';
    case TrueFalse = 'TrueFalse';
    case KeywordsEssay = 'KeywordsEssay';
}
