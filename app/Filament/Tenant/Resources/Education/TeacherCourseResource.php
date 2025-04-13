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

    protected static ?string $modelLabel = 'Teacher Assignment';

    protected static ?string $pluralModelLabel = 'Teacher Assignments';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label('Teacher')
                    ->options(User::where('type', UserType::INSTRUCTOR->value)->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('course_id')
                    ->label('Course')
                    ->options(Course::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('semester_id')
                    ->label('Semester')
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
                    ->boolean(),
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
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Teacher')
                    ->options(User::where('type', UserType::INSTRUCTOR->value)->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('course_id')
                    ->label('Course')
                    ->options(Course::pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('semester_id')
                    ->label('Semester')
                    ->options(EducationSemester::pluck('name', 'id')),
                Tables\Filters\Filter::make('active_semester')
                    ->label('Active Semester')
                    ->query(fn (Builder $query) => $query->whereHas('semester', fn ($q) => $q->where('active', true))),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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