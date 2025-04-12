<?php

namespace App\Filament\Tenant\Resources\Question\Pages;


use App\Filament\Tenant\Resources\Question\QuestionResource;
use App\Enums\QuestionType;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditQuestion extends EditRecord
{
    protected static string $resource = QuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Handle the extra_info field for KeywordsEssay questions
        if ($data['type'] === QuestionType::KeywordsEssay->value && isset($data['extra_info'])) {
            $data['extra_info'] = [
                'keywords' => array_keys($data['extra_info'])
            ];
        }

        // Clean up temporary data that shouldn't be saved
        if (isset($data['tf_choices'])) {
            unset($data['tf_choices']);
        }

        return $data;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // For True/False questions, we need to set up the tf_choices data
        if ($data['type'] === QuestionType::TrueFalse->value) {
            // We'll handle this in the afterFill method
        }

        return $data;
    }

    protected function afterFill(): void
    {
        // Set up the tf_choices for True/False questions when editing
        if ($this->record->type === QuestionType::TrueFalse->value) {
            $trueChoice = $this->record->choices()->where('text', 'True')->first();
            $falseChoice = $this->record->choices()->where('text', 'False')->first();

            if ($trueChoice && $falseChoice) {
                $this->data['tf_choices'] = [
                    [
                        'text' => 'True',
                        'is_correct' => $trueChoice->is_correct ? '1' : '0',
                        'order' => 1,
                    ],
                    [
                        'text' => 'False',
                        'is_correct' => $falseChoice->is_correct ? '1' : '0',
                        'order' => 2,
                    ],
                ];
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
