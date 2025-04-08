<?php

namespace App\Filament\Tenant\Resources\Education;

use App\Filament\Tenant\Resources\Education\CourseIdeaResource\Pages;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CourseIdeaResource extends Resource
{
    protected static ?string $model = CourseIdea::class;

    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';
    protected static ?string $navigationGroup = 'Education';
    protected static ?int $navigationSort = 70;

    public static function getModelLabel(): string
    {
        return __('Course Idea');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Course Ideas');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('id')
                    ->default(fn() => Str::uuid()->toString())
                    ->dehydrated(fn ($state, $record) => $record === null),
                
                Forms\Components\Section::make('Basic Information')
                    ->schema([
                        Forms\Components\Select::make('course_id')
                            ->label('Course')
                            ->options(Course::all()->pluck('name', 'id'))
                            ->required()
                            ->reactive()
                            ->searchable(),
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('order')
                            ->label('Display Order')
                            ->numeric()
                            ->default(10)
                            ->required(),
                        Forms\Components\Select::make('material_id')
                            ->label('Related Material')
                            ->options(function (callable $get) {
                                $courseId = $get('course_id');
                                if (!$courseId) {
                                    return [];
                                }
                                return CourseMaterial::where('course_id', $courseId)
                                    ->pluck('name', 'id');
                            })
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('user_id')
                            ->label('Created By')
                            ->options(User::all()->pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                    ])
                    ->columns(2),
                
                Forms\Components\Section::make('Explanation Status')
                    ->schema([
                        Forms\Components\DateTimePicker::make('explained_at')
                            ->label('Explained Date/Time'),
                        Forms\Components\Select::make('explained_by')
                            ->label('Explained By')
                            ->options(User::all()->pluck('name', 'id'))
                            ->searchable(),
                        Forms\Components\Select::make('explained_in_semester_id')
                            ->label('Explained In Semester')
                            ->options(EducationSemester::all()->pluck('name', 'id'))
                            ->searchable(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('order')
                    ->label('Display Order')
                    ->sortable(),
                Tables\Columns\TextColumn::make('course.name')
                    ->label('Course')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('material.name')
                    ->label('Related Material')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('explained_at')
                    ->label('Explained')
                    ->boolean()
                    ->getStateUsing(fn ($record) => $record->explained_at !== null)
                    ->sortable(),
                Tables\Columns\TextColumn::make('explainedBy.name')
                    ->label('Explained By'),
                Tables\Columns\TextColumn::make('semester.name')
                    ->label('Semester'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created By'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('course_id')
                    ->label('Course')
                    ->options(Course::all()->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('material_id')
                    ->label('Related Material')
                    ->options(CourseMaterial::all()->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('explained_in_semester_id')
                    ->label('Explained In Semester')
                    ->options(EducationSemester::all()->pluck('name', 'id')),
                Tables\Filters\TernaryFilter::make('is_explained')
                    ->label('Explanation Status')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('explained_at'),
                        false: fn ($query) => $query->whereNull('explained_at'),
                    ),
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Created By')
                    ->options(User::all()->pluck('name', 'id')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourseIdeas::route('/'),
            'create' => Pages\CreateCourseIdea::route('/create'),
            'edit' => Pages\EditCourseIdea::route('/{record}/edit'),
        ];
    }
}