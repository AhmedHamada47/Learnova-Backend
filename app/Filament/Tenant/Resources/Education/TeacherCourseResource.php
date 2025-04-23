<?php

namespace App\Filament\Tenant\Resources\Education;

use App\Filament\Tenant\Resources\Education\TeacherCourseResource\Pages;
use App\Filament\Tenant\Resources\Education\TeacherCourseResource\RelationManagers;
use App\Models\Tenant\Education\TeacherCourse;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use App\Enums\UserType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TeacherCourseResource extends Resource
{
    protected static ?string $model = TeacherCourse::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Education Management';
    
    public static function getModelLabel(): string
    {
        return __('filament/education.teacher_course');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament/education.teacher_courses');
    }

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('filament/education.teacher_courses');
    }

    public static function getNavigationGroup(): string
    {
        return __('filament/education.navigation_group');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label(__('filament/education.teacher'))
                    ->options(User::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('course_id')
                    ->label(__('filament/education.course'))
                    ->options(Course::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('semester_id')
                    ->label(__('filament/education.semester'))
                    ->options(EducationSemester::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('teacher.name')
                    ->label(__('filament/education.teacher'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('course.name')
                    ->label(__('filament/education.course'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('semester.name')
                    ->label(__('filament/education.semester'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('semester.active')
                    ->label(__('filament/education.active_semester'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('filament/education.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('filament/education.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user_id')
                    ->label(__('filament/education.teacher'))
                    ->options(User::pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('course_id')
                    ->label(__('filament/education.course'))
                    ->options(Course::pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('semester_id')
                    ->label(__('filament/education.semester'))
                    ->options(EducationSemester::pluck('name', 'id')),
                Tables\Filters\Filter::make('active_semester')
                    ->label(__('filament/education.active_semester'))
                    ->query(fn (Builder $query) => $query->whereHas('semester', fn ($q) => $q->where('active', true))),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label(__('filament/education.view')),
                Tables\Actions\EditAction::make()
                    ->label(__('filament/education.edit')),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label(__('filament/education.delete')),
                ]),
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
            'view' => Pages\ViewTeacherCourse::route('/{record}'),
            'edit' => Pages\EditTeacherCourse::route('/{record}/edit'),
        ];
    }
}