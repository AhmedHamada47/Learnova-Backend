<?php

namespace App\Filament\Tenant\Resources\Education;

use App\Filament\Tenant\Resources\Education\CourseIdeaResource\Pages;
use App\Filament\Tenant\Resources\Education\CourseIdeaResource\RelationManagers;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CourseIdeaResource extends Resource
{
    protected static ?string $model = CourseIdea::class;

    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?string $navigationGroup = 'Education Management';
    
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('course_id')
                    ->label('Course')
                    ->options(Course::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('order')
                    ->required()
                    ->numeric()
                    ->default(1),
                Forms\Components\Select::make('user_id')
                    ->label('Created By')
                    ->options(User::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\DateTimePicker::make('explained_at')
                    ->label('Explained At'),
                Forms\Components\Select::make('explained_by')
                    ->label('Explained By')
                    ->options(User::pluck('name', 'id'))
                    ->searchable(),
                Forms\Components\Select::make('explained_in_semester_id')
                    ->label('Explained In Semester')
                    ->options(EducationSemester::pluck('name', 'id'))
                    ->searchable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('order')
                    ->sortable(),
                Tables\Columns\TextColumn::make('course.name')
                    ->label('Course')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created By')
                    ->sortable(),
                Tables\Columns\TextColumn::make('explained_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('explainedBy.name')
                    ->label('Explained By')
                    ->sortable(),
                Tables\Columns\TextColumn::make('semester.name')
                    ->label('Semester')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('course_id')
                    ->label('Course')
                    ->options(Course::pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('explained_in_semester_id')
                    ->label('Semester')
                    ->options(EducationSemester::pluck('name', 'id')),
                Tables\Filters\Filter::make('is_explained')
                    ->label('Explanation Status')
                    ->query(function (Builder $query, array $data) {
                        return $query->when(
                            $data['isExplained'] ?? null,
                            fn (Builder $query, $isExplained) => $query->when(
                                $isExplained,
                                fn (Builder $query) => $query->whereNotNull('explained_at'),
                                fn (Builder $query) => $query->whereNull('explained_at')
                            )
                        );
                    })
                    ->form([
                        Forms\Components\Select::make('isExplained')
                            ->options([
                                true => 'Explained',
                                false => 'Not Explained',
                            ])
                            ->placeholder('All'),
                    ])
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('markAsExplained')
                    ->label('Mark as Explained')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->form([
                        Forms\Components\DateTimePicker::make('explained_at')
                            ->label('Explained At')
                            ->required()
                            ->default(now()),
                        Forms\Components\Select::make('explained_by')
                            ->label('Explained By')
                            ->options(User::pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('explained_in_semester_id')
                            ->label('Explained In Semester')
                            ->options(EducationSemester::pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                    ])
                    ->action(function (CourseIdea $record, array $data): void {
                        $record->update([
                            'explained_at' => $data['explained_at'],
                            'explained_by' => $data['explained_by'],
                            'explained_in_semester_id' => $data['explained_in_semester_id'],
                        ]);
                    })
                    ->visible(fn (CourseIdea $record): bool => $record->explained_at === null),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('markMultipleAsExplained')
                        ->label('Mark as Explained')
                        ->icon('heroicon-o-check')
                        ->color('success')
                        ->form([
                            Forms\Components\DateTimePicker::make('explained_at')
                                ->label('Explained At')
                                ->required()
                                ->default(now()),
                            Forms\Components\Select::make('explained_by')
                                ->label('Explained By')
                                ->options(User::pluck('name', 'id'))
                                ->required()
                                ->searchable(),
                            Forms\Components\Select::make('explained_in_semester_id')
                                ->label('Explained In Semester')
                                ->options(EducationSemester::pluck('name', 'id'))
                                ->required()
                                ->searchable(),
                        ])
                        ->action(function (array $records, array $data): void {
                            foreach ($records as $record) {
                                $record->update([
                                    'explained_at' => $data['explained_at'],
                                    'explained_by' => $data['explained_by'],
                                    'explained_in_semester_id' => $data['explained_in_semester_id'],
                                ]);
                            }
                        }),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\QuestionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourseIdeas::route('/'),
            'create' => Pages\CreateCourseIdea::route('/create'),
            'view' => Pages\ViewCourseIdea::route('/{record}'),
            'edit' => Pages\EditCourseIdea::route('/{record}/edit'),
        ];
    }
}