<?php

namespace App\Filament\Tenant\Resources\OnlineExam\Pages;

use App\Filament\Tenant\Resources\OnlineExam\OnlineExamResource;
use App\Models\Tenant\Examination\StaticQuestion;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Support\HtmlString;

class ViewOnlineExam extends ViewRecord
{
    protected static string $resource = OnlineExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->label(__('online_exam.edit_online_exam')),
            Actions\DeleteAction::make()
                ->label(__('online_exam.delete_online_exam')),
        ];
    }

    public function getTitle(): string
    {
        return __('online_exam.view_online_exam');
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make(__('online_exam.basic_info'))
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label(__('online_exam.name')),

                        Infolists\Components\TextEntry::make('description')
                            ->label(__('online_exam.description'))
                            ->columnSpanFull(),

                        Infolists\Components\TextEntry::make('course.name')
                            ->label(__('online_exam.course')),

                        Infolists\Components\TextEntry::make('educationLevel.name')
                            ->label(__('online_exam.education_level')),

                        Infolists\Components\TextEntry::make('examCategory.name')
                            ->label(__('online_exam.exam_category')),

                        Infolists\Components\TextEntry::make('creator.name')
                            ->label(__('online_exam.creator')),

                        Infolists\Components\TextEntry::make('start_at')
                            ->label(__('online_exam.start_at'))
                            ->dateTime(),

                        Infolists\Components\TextEntry::make('end_at')
                            ->label(__('online_exam.end_at'))
                            ->dateTime(),
                    ])
                    ->columns(2),

                Infolists\Components\Section::make(__('online_exam.exam_settings'))
                    ->schema([
                        Infolists\Components\TextEntry::make('allowed_chances')
                            ->label(__('online_exam.allowed_chances')),

                        Infolists\Components\TextEntry::make('duration_in_seconds')
                            ->label(__('online_exam.duration_in_minutes'))
                            ->formatStateUsing(fn ($state) => round($state / 60) . ' ' . __('general.minutes')),

                        Infolists\Components\TextEntry::make('min_percentage')
                            ->label(__('online_exam.min_percentage'))
                            ->suffix('%'),

                        Infolists\Components\TextEntry::make('question_number')
                            ->label(__('online_exam.question_number')),

                        Infolists\Components\IconEntry::make('is_published')
                            ->label(__('online_exam.is_published'))
                            ->boolean(),

                        Infolists\Components\IconEntry::make('random_questions')
                            ->label(__('online_exam.random_questions'))
                            ->boolean(),

                        Infolists\Components\IconEntry::make('show_student_answers_after_finish')
                            ->label(__('online_exam.show_student_answers_after_finish'))
                            ->boolean(),

                        Infolists\Components\IconEntry::make('show_correct_answers_after_finish')
                            ->label(__('online_exam.show_correct_answers_after_finish'))
                            ->boolean(),

                        Infolists\Components\IconEntry::make('show_correct_answers_directly')
                            ->label(__('online_exam.show_correct_answers_directly'))
                            ->boolean(),

                        Infolists\Components\IconEntry::make('show_explanation')
                            ->label(__('online_exam.show_explanation'))
                            ->boolean(),
                    ])
                    ->columns(2),

                Infolists\Components\Section::make(__('online_exam.questions_management'))
                    ->schema([
                        Infolists\Components\Placeholder::make('current_questions')
                            ->content(function ($record) {
                                // Get exam items with their linkable relations
                                $examItems = $record->examItems()
                                    ->with(['linkable'])
                                    ->orderBy('order')
                                    ->get();
                                
                                if ($examItems->isEmpty()) {
                                    return new HtmlString('<div class="text-center py-4 text-gray-500">' . __('online_exam.no_questions_selected') . '</div>');
                                }
                                
                                $html = '<div class="overflow-x-auto">';
                                $html .= '<table class="min-w-full divide-y divide-gray-200">';
                                $html .= '<thead><tr>';
                                $html .= '<th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>';
                                $html .= '<th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('online_exam.type') . '</th>';
                                $html .= '<th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('online_exam.question') . '</th>';
                                $html .= '<th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('online_exam.course_idea') . '</th>';
                                $html .= '<th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('online_exam.question_mark') . '</th>';
                                $html .= '<th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('online_exam.hardness_level') . '</th>';
                                $html .= '</tr></thead>';
                                $html .= '<tbody class="bg-white divide-y divide-gray-200">';
                                
                                foreach ($examItems as $index => $item) {
                                    $html .= '<tr>';
                                    $html .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . ($index + 1) . '</td>';
                                    
                                    // Type
                                    $type = get_class($item->linkable);
                                    $isStatic = $type === StaticQuestion::class;
                                    $typeText = $isStatic ? __('online_exam.static_questions') : __('online_exam.random_question_groups');
                                    $html .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . $typeText . '</td>';
                                    
                                    // Question/Group
                                    if ($isStatic) {
                                        $questionText = $item->linkable->question->text ?? '';
                                        $questionText = mb_substr(strip_tags($questionText), 0, 50) . (mb_strlen(strip_tags($questionText)) > 50 ? '...' : '');
                                        $html .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . htmlspecialchars($questionText) . '</td>';
                                    } else {
                                        $html .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . $item->linkable->question_count . ' ' . __('online_exam.questions') . '</td>';
                                    }
                                    
                                    // Course Idea
                                    if ($isStatic) {
                                        $courseIdea = $item->linkable->question->courseIdea->name ?? '';
                                        $html .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . htmlspecialchars($courseIdea) . '</td>';
                                    } else {
                                        $courseIdea = $item->linkable->courseIdea->name ?? '';
                                        $html .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . htmlspecialchars($courseIdea) . '</td>';
                                    }
                                    
                                    // Mark
                                    if ($isStatic) {
                                        $mark = $item->linkable->question_mark ?? 0;
                                        $html .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . $mark . '</td>';
                                    } else {
                                        $mark = $item->linkable->question_mark ?? 0;
                                        $totalMarks = $mark * $item->linkable->question_count;
                                        $html .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . $mark . ' x ' . $item->linkable->question_count . ' = ' . $totalMarks . '</td>';
                                    }
                                    
                                    // Hardness
                                    if ($isStatic) {
                                        $hardness = $item->linkable->question->hardness ?? '';
                                        $hardnessText = [
                                            '1' => __('question.easy'),
                                            '2' => __('question.medium'),
                                            '3' => __('question.hard'),
                                        ][$hardness] ?? $hardness;
                                        $html .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . $hardnessText . '</td>';
                                    } else {
                                        $hardness = $item->linkable->hardness_level ?? '';
                                        $hardnessText = [
                                            '1' => __('question.easy'),
                                            '2' => __('question.medium'),
                                            '3' => __('question.hard'),
                                        ][$hardness] ?? $hardness;
                                        $html .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . $hardnessText . '</td>';
                                    }
                                    
                                    $html .= '</tr>';
                                }
                                
                                $html .= '</tbody>';
                                $html .= '</table>';
                                $html .= '</div>';
                                
                                return new HtmlString($html);
                            }),
                    ]),

                // Student Progress Section (Could be expanded in future updates)
                Infolists\Components\Section::make(__('online_exam.student_progress'))
                    ->schema([
                        Infolists\Components\TextEntry::make('passedExams_count')
                            ->label(__('online_exam.total_attempts'))
                            ->state(function ($record) {
                                return $record->passedExams()->count();
                            }),

                        Infolists\Components\TextEntry::make('students_passed')
                            ->label(__('online_exam.students_passed'))
                            ->state(function ($record) {
                                return $record->passedExams()
                                    ->where('student_percentage', '>=', $record->min_percentage)
                                    ->count();
                            }),

                        Infolists\Components\TextEntry::make('avg_score')
                            ->label(__('online_exam.avg_score'))
                            ->state(function ($record) {
                                $passedExams = $record->passedExams()->where('is_finished', true)->get();
                                if ($passedExams->isEmpty()) {
                                    return 0;
                                }
                                
                                return round($passedExams->avg('student_percentage'), 2) . '%';
                            }),

                        Infolists\Components\TextEntry::make('passed_percentage')
                            ->label(__('online_exam.passed_percentage'))
                            ->state(function ($record) {
                                $totalFinished = $record->passedExams()->where('is_finished', true)->count();
                                if ($totalFinished === 0) {
                                    return '0%';
                                }
                                
                                $passed = $record->passedExams()
                                    ->where('is_finished', true)
                                    ->where('student_percentage', '>=', $record->min_percentage)
                                    ->count();
                                
                                return round(($passed / $totalFinished) * 100, 2) . '%';
                            }),
                    ])
                    ->columns(2),
            ]);
    }
}
