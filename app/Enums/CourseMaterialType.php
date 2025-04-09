<?php

namespace App\Enums;

enum CourseMaterialType: string
{
    case YoutubeVideo = 'YoutubeVideo';
    case Pdf = 'Pdf';
    case Audio = 'Audio';
    case Text = 'Text';
    case Image = 'Image';
}
