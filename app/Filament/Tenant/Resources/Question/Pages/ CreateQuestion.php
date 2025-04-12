<?php

namespace App\Filament\Tenant\Resources\Question\Pages;

use App\Filament\Tenant\Resources\Question\QuestionResource;

use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateQuestion extends CreateRecord
{
    protected static string $resource = QuestionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Handle the extra_info field for KeywordsEssay questions
        if ($data['type'] === 'keywords_essay' && isset($data['extra_info'])) {
            $data['extra_info'] = [
                'keywords' => array_keys($data['extra_info'])
            ];
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
