<?php

namespace App\Filament\Tenant\Resources\Question\Pages;

use App\Filament\Tenant\Resources\Question\QuestionResource;
use App\Enums\QuestionType;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;

class ViewQuestion extends ViewRecord
{
    protected static string $resource = QuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make(__('question.basic_info'))
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('question.name')),

                        TextEntry::make('text')
                            ->label(__('question.text'))
                            ->html(),

                        TextEntry::make('type')
                            ->label(__('question.type'))
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                QuestionType::MultipleChoice->value => __('question.multiple_choice'),
                                QuestionType::TrueFalse->value => __('question.true_false'),
                                QuestionType::KeywordsEssay->value => __('question.keywords_essay'),
                                default => $state,
                            }),

                        TextEntry::make('hardness')
                            ->label(__('question.hardness'))
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                '1' => 'success',
                                '2' => 'warning',
                                '3' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                '1' => __('question.easy'),
                                '2' => __('question.medium'),
                                '3' => __('question.hard'),
                                default => $state,
                            }),

                        TextEntry::make('courseIdea.course.name')
                            ->label(__('question.course')),

                        TextEntry::make('courseIdea.name')
                            ->label(__('question.course_idea')),

                        TextEntry::make('user.name')
                            ->label(__('question.created_by')),

                        ImageEntry::make('image')
                            ->label(__('question.image'))
                            ->circular()
                            ->visible(fn ($record) => $record->getFirstMediaUrl('images') !== ''),
                    ])
                    ->columns(2),

                Section::make(__('question.explanation'))
                    ->schema([
                        TextEntry::make('explanation_text')
                            ->label(__('question.explanation'))
                            ->html(),
                    ])
                    ->visible(fn ($record) => $record->explanation_text !== null && $record->explanation_text !== ''),

                Section::make(__('question.choices'))
                    ->schema([
                        RepeatableEntry::make('choices')
                            ->label(__('question.choices'))
                            ->schema([
                                TextEntry::make('text')
                                    ->label(__('question.choice_text'))
                                    ->html()
                                    ->columnSpanFull(),
                                TextEntry::make('is_correct')
                                    ->label(__('question.is_correct'))
                                    ->badge()
                                    ->color(fn (bool $state): string => $state ? 'success' : 'danger')
                                    ->formatStateUsing(fn (bool $state): string => $state ? __('filament-support::components/button.messages.success') : __('filament-support::components/button.messages.error')),
                            ]),
                    ])
                    ->visible(fn ($record) => $record->type === QuestionType::MultipleChoice->value || $record->type === QuestionType::TrueFalse->value),

                Section::make(__('question.keywords'))
                    ->schema([
                        RepeatableEntry::make('extra_info.keywords')
                            ->label(__('question.keywords'))
                            ->schema([
                                TextEntry::make('.')
                                    ->label(__('question.keyword')),
                            ]),
                    ])
                    ->visible(fn ($record) => $record->type === QuestionType::KeywordsEssay->value && isset($record->extra_info['keywords']) && count($record->extra_info['keywords']) > 0),
            ]);
    }
}
