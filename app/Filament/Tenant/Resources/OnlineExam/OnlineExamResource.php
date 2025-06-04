<?php

namespace App\Filament\Tenant\Resources\OnlineExam;

use App\Filament\Tenant\Resources\OnlineExam\Pages;
use App\Filament\Tenant\Resources\OnlineExam\Pages\Grades;
use App\Models\Tenant\Examination\OnlineExam;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Support\Colors\Color;
use Illuminate\Database\Eloquent\Builder;

class OnlineExamResource extends Resource
{
    protected static ?string $model = OnlineExam::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'Question Banks & Exams';

    public static function getNavigationGroup(): ?string
    {
        return __('filament/navigation.question_banks_exams');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament/navigation.online_exams');
    }

    public static function getLabel(): string
    {
        return __('online_exam.online_exam');
    }

    public static function getPluralLabel(): string
    {
        return __('online_exam.online_exams');
    }

    protected static ?string $slug = 'online-exams';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label(__('online_exam.name'))
                    ->limit(50)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 50) {
                            return null;
                        }
                        return $state;
                    })
                    ->searchable(),

                Tables\Columns\TextColumn::make('course.name')
                    ->label(__('online_exam.course'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('examCategory.name')
                    ->label(__('online_exam.exam_category'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('educationLevel.name')
                    ->label(__('online_exam.education_level'))
                    ->searchable(),

                Tables\Columns\IconColumn::make('is_published')
                    ->label(__('online_exam.status'))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('start_at')
                    ->label(__('online_exam.start_at'))
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('end_at')
                    ->label(__('online_exam.end_at'))
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('question_number')
                    ->label(__('online_exam.question_number'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('min_percentage')
                    ->label(__('online_exam.min_percentage'))
                    ->suffix('%')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('is_published')
                    ->options([
                        '1' => __('online_exam.published'),
                        '0' => __('online_exam.draft'),
                    ])
                    ->label(__('online_exam.status')),

                Tables\Filters\SelectFilter::make('course_id')
                    ->relationship('course', 'name')
                    ->searchable()
                    ->preload()
                    ->label(__('online_exam.course')),

                Tables\Filters\SelectFilter::make('exam_category_id')
                    ->relationship('examCategory', 'name')
                    ->searchable()
                    ->preload()
                    ->label(__('online_exam.exam_category')),

                Tables\Filters\SelectFilter::make('education_level_id')
                    ->relationship('educationLevel', 'name')
                    ->searchable()
                    ->preload()
                    ->label(__('online_exam.education_level')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('manageExamItems')
                    ->label(__('online_exam.manage_exam_items'))
                    ->icon('heroicon-o-clipboard-document-list')
                    ->url(fn (OnlineExam $record) => static::getUrl('examItems', ['record' => $record]))
                    ->color('success'),
                Tables\Actions\Action::make('studentGrades')
                    ->label(__('online_exam.student_grades'))
                    ->icon('heroicon-o-academic-cap')
                    ->url(fn (OnlineExam $record) => static::getUrl('grades', ['record' => $record]))
                    ->color('warning'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Form schema is implemented in the create and edit pages
            ]);
    }

    public static function getRelations(): array
    {
        return [
            // Define relationships if needed for related panels
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOnlineExams::route('/'),
            'create' => Pages\CreateOnlineExam::route('/create'),
            'edit' => Pages\EditOnlineExam::route('/{record}/edit'),
            'view' => Pages\ViewOnlineExam::route('/{record}'),
            'examItems' => Pages\ManageExamItems::route('/{record}/exam-items'),
            'grades' => Pages\Grades\StudentsGrades::route('/{record}/grades'),
        ];
    }
}
