<?php

namespace App\Classes;

use Ramsey\Uuid\Uuid;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\Support\FileNamer\FileNamer;

class DefaultMediaFileNamer extends FileNamer
{
    public function originalFileName(string $fileName): string
    {
        $tenant = tenant();
        if ($tenant!=null) {
            return tenant()->id.'_'.Uuid::uuid4()->toString();
        }else{
            return Uuid::uuid4()->toString();
        }
    }

    public function conversionFileName(string $fileName, Conversion $conversion): string
    {
        $tenant = tenant();
        $uuid = Uuid::uuid4()->toString();
        if ($tenant!=null) {
            return tenant()->id.'_'.$uuid.'_'.$conversion->getName();
        }else{
            return $uuid.'_'.$conversion->getName();
        }
    }

    public function responsiveFileName(string $fileName): string
    {
        $tenant = tenant();
        if ($tenant!=null) {
            return tenant()->id.'_'.Uuid::uuid4()->toString();
        }else{
            return Uuid::uuid4()->toString();
        }
    }
}
