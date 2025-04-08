<?php

namespace App\Filament\Tenant\Resources\Education;

use App\Filament\Tenant\Resources\Education\TeacherCourseResource\Pages;
use App\Models\Tenant\Education\TeacherCourse;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class TeacherCourseResource extends Resource
{
    protected static ?string $model = TeacherCourse::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'Education';
    protected static ?int $navigationSort = 80;

    public static function getModelLabel(): string
    {
        return __('Teacher Course Assignment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Teacher Course Assignments');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('id')
                    ->default(fn() => Str::uuid()->toString())
                    ->dehydrated(fn ($state, $record) => $record === null),
                
                Forms\Components\Section::make('Assignment Details')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Teacher')
                            ->options(User::all()->pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('course_id')
                            ->label('Course')
                            ->options(Course::all()->pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('semester_id')
                            ->label('Semester')
                            ->options(EducationSemester::all()->pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('teacher.name')
                    ->label('Teacher')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('course.name')
                    ->label('Course')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('semester.name')
                    ->label('Semester')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('semester.active')
                    ->label('Active Semester')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Teacher')
                    ->options(User::all()->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('course_id')
                    ->label('Course')
                    ->options(Course::all()->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('semester_id')
                    ->label('Semester')
                    ->options(EducationSemester::all()->pluck('name', 'id')),
                Tables\Filters\Filter::make('active_semester')
                    ->label('Only Active Semester')
                    ->query(fn ($query) => $query->whereHas('semester', fn ($q) => $q->where('active', true))),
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
            'index' => Pages\ListTeacherCourses::route('/'),
            'create' => Pages\CreateTeacherCourse::route('/create'),
            'edit' => Pages\EditTeacherCourse::route('/{record}/edit'),
        ];
    }
}