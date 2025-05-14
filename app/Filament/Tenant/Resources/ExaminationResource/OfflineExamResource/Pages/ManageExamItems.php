<?php

namespace App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource\Pages;

use App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Examination\ExamItem;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use App\Models\Tenant\Examination\StaticQuestion;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\On;

class ManageExamItems extends Page
{
    protected static string $resource = OfflineExamResource::class;

    protected static string $view = 'filament.tenant.resources.examination-resource.offline-exam-resource.pages.manage-exam-items';

    public ?array $data = [];

    // Define separate data for static questions and random groups
    public ?array $staticQuestionData = [];
    public ?array $randomGroupData = [];

    public ?OfflineExam $record = null;

    public function mount(OfflineExam $record): void
    {
        $this->record = $record;
        
        // Initialize default values for data properties
        $this->staticQuestionData = [
            'question_id' => null,
            'question_mark' => 1,
        ];
        
        $this->randomGroupData = [
            'course_idea_id' => null,
            'hardness_level' => '2',
            'question_count' => 5,
            'question_mark' => 1,
        ];
        
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        $courseId = $this->record?->course_id;

        return $form
            ->schema([
                Forms\Components\Section::make(__('examination.exam_details'))
                    ->schema([
                        Forms\Components\Placeholder::make('name')
                            ->label(__('examination.name'))
                            ->content(fn () => $this->record?->name),

                        Forms\Components\Placeholder::make('course')
                            ->label(__('examination.course'))
                            ->content(fn () => $this->record?->course?->name),

                        Forms\Components\Placeholder::make('total_marks')
                            ->label(__('examination.total_marks'))
                            ->content(fn () => $this->record?->total_marks),
                    ])
                    ->columns(3),

                Forms\Components\Section::make(__('examination.current_exam_items'))
                    ->schema([
                        // Use a custom table to display existing exam items
                        Forms\Components\Placeholder::make('existing_items')
                            ->content(function () {
                                $examItems = $this->record ? $this->record->examItems()
                                    ->with(['linkable'])
                                    ->orderBy('order')
                                    ->get() : collect();
                                
                                if ($examItems->isEmpty()) {
                                    return __('examination.no_questions_selected');
                                }
                                
                                $table = '<div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead>
                                            <tr>
                                                <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('examination.order') . '</th>
                                                <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('examination.type') . '</th>
                                                <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('examination.content') . '</th>
                                                <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('examination.course_idea') . '</th>
                                                <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('examination.mark') . '</th>
                                                <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('examination.actions') . '</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">';
                                
                                foreach ($examItems as $index => $item) {
                                    $table .= '<tr>';
                                    $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . $item->order . '</td>';
                                    
                                    // Type
                                    $isStatic = $item->linkable_type === StaticQuestion::class;
                                    $typeText = $isStatic ? __('examination.static_question') : __('examination.random_group');
                                    $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . $typeText . '</td>';
                                    
                                    // Content
                                    if ($isStatic) {
                                        $staticQuestion = $item->linkable;
                                        if ($staticQuestion && $staticQuestion->question) {
                                            $questionText = strip_tags($staticQuestion->question->text);
                                            if (mb_strlen($questionText) > 50) {
                                                $questionText = mb_substr($questionText, 0, 50) . '...';
                                            }
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . htmlspecialchars($questionText) . '</td>';
                                        } else {
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . __('examination.question_not_found') . '</td>';
                                        }
                                    } else {
                                        $randomGroup = $item->linkable;
                                        if ($randomGroup) {
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . $randomGroup->question_count . ' ' . __('examination.questions') . '</td>';
                                        } else {
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . __('examination.group_not_found') . '</td>';
                                        }
                                    }
                                    
                                    // Course Idea
                                    if ($isStatic) {
                                        $staticQuestion = $item->linkable;
                                        if ($staticQuestion && $staticQuestion->question && $staticQuestion->question->courseIdea) {
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . htmlspecialchars($staticQuestion->question->courseIdea->name) . '</td>';
                                        } else {
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>';
                                        }
                                    } else {
                                        $randomGroup = $item->linkable;
                                        if ($randomGroup && $randomGroup->courseIdea) {
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . htmlspecialchars($randomGroup->courseIdea->name) . '</td>';
                                        } else {
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>';
                                        }
                                    }
                                    
                                    // Mark
                                    if ($isStatic) {
                                        $staticQuestion = $item->linkable;
                                        if ($staticQuestion) {
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . $staticQuestion->question_mark . '</td>';
                                        } else {
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>';
                                        }
                                    } else {
                                        $randomGroup = $item->linkable;
                                        if ($randomGroup) {
                                            $totalMarks = $randomGroup->question_mark * $randomGroup->question_count;
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . $randomGroup->question_mark . ' x ' . $randomGroup->question_count . ' = ' . $totalMarks . '</td>';
                                        } else {
                                            $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>';
                                        }
                                    }
                                    
                                    // Actions
                                    $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">';
                                    $table .= '<button type="button" class="text-red-600 hover:text-red-900" onclick="if(confirm(\'' . __('examination.delete_item_warning') . '\')) { window.Livewire.dispatch(\'delete-exam-item\', { itemId: ' . $item->id . ' }); }">' . __('examination.delete') . '</button>';
                                    $table .= '</td>';
                                    
                                    $table .= '</tr>';
                                }
                                
                                $table .= '</tbody></table></div>';
                                
                                return new HtmlString($table);
                            }),
                    ]),

                Forms\Components\Section::make(__('examination.add_static_question'))
                    ->schema([
                        Forms\Components\Group::make()
                            ->schema([
                                Forms\Components\Select::make('staticQuestionData.question_id')
                                    ->label(__('examination.select_question'))
                                    ->options(function () use ($courseId) {
                                        // Get questions related to the course through course ideas
                                        return Question::select('questions.id', 'questions.text')
                                            ->join('course_ideas', 'questions.course_idea_id', '=', 'course_ideas.id')
                                            ->where('course_ideas.course_id', $courseId)
                                            ->get()
                                            ->mapWithKeys(function ($question) {
                                                $text = strip_tags($question->text);
                                                if (mb_strlen($text) > 100) {
                                                    $text = mb_substr($text, 0, 100) . '...';
                                                }
                                                return [$question->id => $text];
                                            });
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpan(2),

                                Forms\Components\TextInput::make('staticQuestionData.question_mark')
                                    ->label(__('examination.question_mark'))
                                    ->numeric()
                                    ->required()
                                    ->minValue(0.5)
                                    ->maxValue(20)
                                    ->default(1)
                                    ->step(0.5)
                                    ->columnSpan(1),
                            ])
                            ->columns(3),

                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('addStaticQuestion')
                                ->label(__('examination.add_question'))
                                ->action('addStaticQuestion')
                                ->color('primary')
                                ->requiresConfirmation(false)
                        ]),
                    ]),

                Forms\Components\Section::make(__('examination.add_random_question_groups'))
                    ->schema([
                        Forms\Components\Group::make()
                            ->schema([
                                Forms\Components\Select::make('randomGroupData.course_idea_id')
                                    ->label(__('examination.course_idea'))
                                    ->options(function () use ($courseId) {
                                        return CourseIdea::where('course_id', $courseId)
                                            ->get()
                                            ->pluck('name', 'id');
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpan(2),

                                Forms\Components\Select::make('randomGroupData.hardness_level')
                                    ->label(__('examination.hardness_level'))
                                    ->options([
                                        '1' => __('examination.easy'),
                                        '2' => __('examination.medium'),
                                        '3' => __('examination.hard'),
                                    ])
                                    ->required()
                                    ->default('2')
                                    ->columnSpan(1),

                                Forms\Components\TextInput::make('randomGroupData.question_count')
                                    ->label(__('examination.question_count'))
                                    ->numeric()
                                    ->required()
                                    ->minValue(1)
                                    ->maxValue(50)
                                    ->default(5)
                                    ->columnSpan(1),

                                Forms\Components\TextInput::make('randomGroupData.question_mark')
                                    ->label(__('examination.mark_per_question'))
                                    ->numeric()
                                    ->required()
                                    ->minValue(0.5)
                                    ->maxValue(10)
                                    ->step(0.5)
                                    ->default(1)
                                    ->columnSpan(1),
                            ])
                            ->columns(3),

                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('addRandomQuestionGroup')
                                ->label(__('examination.add_random_group'))
                                ->action('addRandomQuestionGroup')
                                ->color('primary')
                                ->requiresConfirmation(false)
                        ]),
                    ]),

                Forms\Components\Section::make(__('examination.summary'))
                    ->schema([
                        Forms\Components\Placeholder::make('total_items')
                            ->label(__('examination.total_items'))
                            ->content(function () {
                                return $this->record ? $this->record->examItems()->count() : 0;
                            }),

                        Forms\Components\Placeholder::make('total_questions')
                            ->label(__('examination.total_questions'))
                            ->content(function () {
                                if (!$this->record) return 0;
                                
                                $staticCount = $this->record->examItems()
                                    ->where('linkable_type', StaticQuestion::class)
                                    ->count();
                                
                                $randomGroups = $this->record->examItems()
                                    ->where('linkable_type', RandomQuestionsGroup::class)
                                    ->get()
                                    ->map(function ($item) {
                                        $randomGroup = RandomQuestionsGroup::find($item->linkable_id);
                                        return $randomGroup ? $randomGroup->question_count : 0;
                                    })
                                    ->sum();
                                
                                return $staticCount + $randomGroups;
                            }),

                        Forms\Components\Placeholder::make('total_marks')
                            ->label(__('examination.total_marks'))
                            ->content(function () {
                                if (!$this->record) return 0;
                                
                                $staticMarks = $this->record->examItems()
                                    ->where('linkable_type', StaticQuestion::class)
                                    ->get()
                                    ->map(function ($item) {
                                        $staticQuestion = StaticQuestion::find($item->linkable_id);
                                        return $staticQuestion ? $staticQuestion->question_mark : 0;
                                    })
                                    ->sum();
                                
                                $randomMarks = $this->record->examItems()
                                    ->where('linkable_type', RandomQuestionsGroup::class)
                                    ->get()
                                    ->map(function ($item) {
                                        $randomGroup = RandomQuestionsGroup::find($item->linkable_id);
                                        return $randomGroup ? ($randomGroup->question_count * $randomGroup->question_mark) : 0;
                                    })
                                    ->sum();
                                
                                return $staticMarks + $randomMarks;
                            }),
                    ])
                    ->columns(3),
            ]);
    }

    public function addStaticQuestion(): void
    {
        // Validate the static question data
        $this->validate([
            'staticQuestionData.question_id' => 'required|exists:questions,id',
            'staticQuestionData.question_mark' => 'required|numeric|min:0.5|max:20',
        ]);

        // Start a transaction for data consistency
        DB::beginTransaction();

        try {
            // Create a new static question
            $staticQuestion = StaticQuestion::create([
                'question_id' => $this->staticQuestionData['question_id'],
                'question_mark' => $this->staticQuestionData['question_mark'],
            ]);

            // Get the next order value
            $nextOrder = $this->record->examItems()->max('order') + 1;

            // Create the exam item linking to the static question
            ExamItem::create([
                'examable_type' => OfflineExam::class,
                'examable_id' => $this->record->id,
                'linkable_type' => StaticQuestion::class,
                'linkable_id' => $staticQuestion->id,
                'order' => $nextOrder,
            ]);

            DB::commit();

            // Clear the form
            $this->staticQuestionData = [
                'question_id' => null,
                'question_mark' => 1,
            ];

            // Show a success notification
            Notification::make()
                ->title(__('examination.static_question_added'))
                ->success()
                ->send();

            // Refresh the form to show the new item
            $this->form->fill();
        } catch (\Exception $e) {
            DB::rollBack();

            // Show an error notification
            Notification::make()
                ->title(__('examination.error_adding_question'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function addRandomQuestionGroup(): void
    {
        // Validate the random question group data
        $this->validate([
            'randomGroupData.course_idea_id' => 'required|exists:course_ideas,id',
            'randomGroupData.hardness_level' => 'required|in:1,2,3',
            'randomGroupData.question_count' => 'required|integer|min:1|max:50',
            'randomGroupData.question_mark' => 'required|numeric|min:0.5|max:10',
        ]);

        // Check if there are enough questions for the selected course idea and hardness level
        $availableQuestionCount = Question::where('course_idea_id', $this->randomGroupData['course_idea_id'])
            ->where('hardness', $this->randomGroupData['hardness_level'])
            ->count();

        if ($availableQuestionCount < $this->randomGroupData['question_count']) {
            // Show an error notification
            Notification::make()
                ->title(__('examination.not_enough_questions'))
                ->body(__('examination.available_questions_count', [
                    'available' => $availableQuestionCount,
                    'requested' => $this->randomGroupData['question_count']
                ]))
                ->danger()
                ->send();
            
            return;
        }

        // Start a transaction for data consistency
        DB::beginTransaction();

        try {
            // Create a new random question group
            $randomGroup = RandomQuestionsGroup::create([
                'course_idea_id' => $this->randomGroupData['course_idea_id'],
                'hardness_level' => $this->randomGroupData['hardness_level'],
                'question_count' => $this->randomGroupData['question_count'],
                'question_mark' => $this->randomGroupData['question_mark'],
            ]);

            // Get the next order value
            $nextOrder = $this->record->examItems()->max('order') + 1;

            // Create the exam item linking to the random question group
            ExamItem::create([
                'examable_type' => OfflineExam::class,
                'examable_id' => $this->record->id,
                'linkable_type' => RandomQuestionsGroup::class,
                'linkable_id' => $randomGroup->id,
                'order' => $nextOrder,
            ]);

            DB::commit();

            // Clear the form
            $this->randomGroupData = [
                'course_idea_id' => null,
                'hardness_level' => '2',
                'question_count' => 5,
                'question_mark' => 1,
            ];

            // Show a success notification
            Notification::make()
                ->title(__('examination.random_group_added'))
                ->success()
                ->send();

            // Refresh the form to show the new item
            $this->form->fill();
        } catch (\Exception $e) {
            DB::rollBack();

            // Show an error notification
            Notification::make()
                ->title(__('examination.error_adding_random_group'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    #[On('delete-exam-item')]
    public function deleteExamItem($itemId): void
    {
        $examItem = ExamItem::find($itemId);
        
        if (!$examItem) {
            Notification::make()
                ->title(__('examination.error_deleting_item'))
                ->danger()
                ->send();
            return;
        }
        
        // Start a transaction
        DB::beginTransaction();
        
        try {
            // Get the linkable item (StaticQuestion or RandomQuestionsGroup)
            $linkableType = $examItem->linkable_type;
            $linkableId = $examItem->linkable_id;
            
            // Delete the exam item first
            $examItem->delete();
            
            // If it exists, delete the linkable item
            if ($linkableType && $linkableId) {
                $linkable = $linkableType::find($linkableId);
                if ($linkable) {
                    $linkable->delete();
                }
            }
            
            // Renumber the remaining items
            $remainingItems = $this->record->examItems()->orderBy('order')->get();
            foreach ($remainingItems as $index => $item) {
                $item->order = $index + 1;
                $item->save();
            }
            
            DB::commit();
            
            Notification::make()
                ->title(__('examination.item_deleted_successfully'))
                ->success()
                ->send();
                
            // Refresh the form
            $this->form->fill();
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Notification::make()
                ->title(__('examination.error_deleting_item'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    #[On('item-order-updated')]
    public function handleItemReorder(array $ids): void
    {
        // Update the order of exam items
        foreach ($ids as $order => $id) {
            ExamItem::where('id', $id)
                ->update(['order' => $order + 1]);
        }

        // Show a success notification
        Notification::make()
            ->title(__('examination.items_reordered'))
            ->success()
            ->send();

        // Refresh the form
        $this->form->fill();
    }

    public function getTitle(): string
    {
        return __('examination.manage_exam_items_for', ['exam' => $this->record?->name ?? '']);
    }
}
