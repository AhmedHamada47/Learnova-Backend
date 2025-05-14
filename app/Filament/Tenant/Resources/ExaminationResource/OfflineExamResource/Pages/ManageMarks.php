<?php

namespace App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource\Pages;

use App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;

class ManageMarks extends Page
{
    protected static string $resource = OfflineExamResource::class;

    protected static string $view = 'filament.tenant.resources.offline-exam-resource.pages.manage-marks';

    public ?OfflineExam $record = null;

    public function mount(OfflineExam $record): void
    {
        $this->record = $record;
        $this->authorizeAccess();
    }

    protected function authorizeAccess(): void
    {
        abort_unless(
            auth()->user()->can('offline-exams.marks'),
            403
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('back')
                ->label(__('messages.back'))
                ->url(fn () => OfflineExamResource::getUrl())
                ->color('secondary'),
        ];
    }

    public function getTitle(): string
    {
        return __('messages.manage_marks_for', ['exam' => $this->record->name]);
    }

    public function getStudentTable(): Table
    {
        return Tables\Table::make()
            ->query(User::where('type','student')->orderBy('name'))
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('messages.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('messages.email'))
                    ->searchable()
                    ->sortable(),
                // A column for marks that will be editable
                Tables\Columns\TextColumn::make('marks')
                    ->label(__('messages.marks'))
                    ->state(function (User $record): string {
                        // Get the mark for this student in this exam, if any
                        $mark = $record->examMarks()
                            ->where('exam_id', $this->record->uuid)
                            ->where('exam_type', get_class($this->record))
                            ->first();

                        return $mark ? $mark->marks : '0';
                    }),
            ])
            ->filters([
                // Add any filters you need
            ])
            ->actions([
                Tables\Actions\Action::make('add_marks')
                    ->label(__('messages.add_marks'))
                    ->icon('heroicon-o-pencil')
                    ->mountUsing(fn (Forms\ComponentContainer $form, User $record) => $form->fill([
                        'student_id' => $record->id,
                        'marks' => $record->examMarks()
                                ->where('exam_id', $this->record->uuid)
                                ->where('exam_type', get_class($this->record))
                                ->first()?->marks ?? 0,
                    ]))
                    ->form([
                        Forms\Components\Hidden::make('student_id'),
                        Forms\Components\TextInput::make('marks')
                            ->label(__('messages.marks'))
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->maxValue($this->record->total_marks),
                    ])
                    ->action(function (array $data, User $record): void {
                        // Save or update the mark
                        $record->examMarks()
                            ->updateOrCreate(
                                [
                                    'exam_id' => $this->record->uuid,
                                    'exam_type' => get_class($this->record),
                                ],
                                [
                                    'marks' => $data['marks'],
                                ]
                            );

                        $this->notify('success', __('messages.marks_saved'));
                    }),
            ])
            ->bulkActions([
                // Add bulk actions if needed
            ]);
    }
}
