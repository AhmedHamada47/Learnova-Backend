<?php

namespace App\Filament\Tenant\Resources\OnlineExam\Pages\Grades;

use App\Filament\Tenant\Resources\OnlineExam\OnlineExamResource;
use App\Models\Tenant\Examination\OnlineExam;
use Filament\Resources\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;

class StudentsGrades extends Page implements HasTable
{
    use InteractsWithTable;
    
    protected static string $resource = OnlineExamResource::class;

    protected static string $view = 'filament.tenant.resources.online-exam.pages.grades.students-grades';

    public OnlineExam $record;

    public function getTitle(): string
    {
        return __('online_exam.student_grades') . ' - ' . $this->record->name;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                $this->record->passedExams()->getQuery()
            )
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('online_exam.student_name'))
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('student_percentage')
                    ->label(__('online_exam.grade'))
                    ->formatStateUsing(fn (float $state): string => number_format($state, 2) . '%')
                    ->sortable(),
                    
                Tables\Columns\IconColumn::make('is_finished')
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
                    
                Tables\Columns\TextColumn::make('current_student_chance')
                    ->label(__('online_exam.current_chance'))
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('student_total_chance')
                    ->label(__('online_exam.total_chances'))
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('is_finished')
                    ->options([
                        '1' => __('online_exam.finished'),
                        '0' => __('online_exam.in_progress'),
                    ])
                    ->label(__('online_exam.status')),
                    
                Tables\Filters\Filter::make('passed')
                    ->query(function (Builder $query): Builder {
                        return $query->where('student_percentage', '>=', $this->record->min_percentage);
                    })
                    ->label(__('online_exam.passed_only')),
                    
                Tables\Filters\Filter::make('failed')
                    ->query(function (Builder $query): Builder {
                        return $query->where('student_percentage', '<', $this->record->min_percentage);
                    })
                    ->label(__('online_exam.failed_only')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label(__('online_exam.view_student_answers'))
                    ->url(fn ($record) => route('tenant.student.exam-result', ['passedExam' => $record->id])),
            ]);
    }
}
