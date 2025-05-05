<?php

namespace App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource\Pages;

use App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\OfflineExamStudentAnswer;
use App\Models\Tenant\Users\User;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ManageStudentAnswers extends Page
{
    protected static string $resource = OfflineExamResource::class;

    protected static string $view = 'filament.tenant.resources.examination-resource.offline-exam-resource.pages.manage-student-answers';

    public ?OfflineExam $record = null;
    public $newStudentId = null;
    public $newStudentMark = null;
    public $editingAnswerId = null;

    public function mount(OfflineExam $record): void
    {
        $this->record = $record;
        $this->authorizeAccess();
    }

    protected function authorizeAccess(): void
    {
        abort_unless(
            auth()->user()->can('manage', OfflineExam::class),
            403
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(__('messages.back'))
                ->url(fn () => OfflineExamResource::getUrl())
                ->color('secondary'),

            Actions\Action::make('download_csv_template')
                ->label(__('messages.download_csv_template'))
                ->icon('heroicon-o-document-arrow-down')
                ->action(function () {
                    // Generate CSV template with student information
                    $students = User::where('type','student')
                        ->select('id', 'name', 'email')
                        ->orderBy('name')
                        ->get();

                    $headers = [
                        'student_id',
                        'name',
                        'email',
                        'awarded_mark',
                    ];

                    $rows = [];
                    foreach ($students as $student) {
                        $rows[] = [
                            $student->id,
                            $student->name,
                            $student->email,
                            '', // Empty column for awarded mark
                        ];
                    }

                    $callback = function() use ($headers, $rows) {
                        $file = fopen('php://output', 'w');
                        fputcsv($file, $headers);

                        foreach ($rows as $row) {
                            fputcsv($file, $row);
                        }

                        fclose($file);
                    };

                    return response()->stream($callback, 200, [
                        'Content-Type' => 'text/csv',
                        'Content-Disposition' => 'attachment; filename="student_marks_template.csv"',
                    ]);
                }),

            Actions\Action::make('import_csv')
                ->label(__('messages.import_csv'))
                ->icon('heroicon-o-document-arrow-up')
                ->form([
                    Forms\Components\FileUpload::make('csv_file')
                        ->label(__('messages.csv_file'))
                        ->acceptedFileTypes(['text/csv'])
                        ->directory('temp-uploads')
                        ->visibility('private')
                        ->required(),
                    Forms\Components\Select::make('model_id')
                        ->label(__('messages.exam_model'))
                        ->options(function () {
                            return $this->record->models()->pluck('model_code', 'id');
                        })
                        ->required()
                        ->visible(fn () => $this->record->models()->count() > 1)
                        ->helperText(__('messages.select_model_for_grades')),
                ])
                ->action(function (array $data) {
                    try {
                        $file = $data['csv_file'];

                        // Use Laravel's storage facade to get the file path
                        $filePath = Storage::path($file);

                        if (!file_exists($filePath)) {
                            Notification::make()
                                ->title(__('messages.file_not_found'))
                                ->danger()
                                ->send();
                            return;
                        }

                        // Read the CSV file
                        $handle = fopen($filePath, 'r');
                        if ($handle === false) {
                            Notification::make()
                                ->title(__('messages.error_opening_file'))
                                ->danger()
                                ->send();
                            return;
                        }

                        $headers = fgetcsv($handle); // Get headers

                        // Verify headers contain required columns
                        if (!in_array('student_id', $headers) || !in_array('awarded_mark', $headers)) {
                            Notification::make()
                                ->title(__('messages.invalid_csv_format'))
                                ->body(__('messages.missing_required_columns'))
                                ->danger()
                                ->send();
                            fclose($handle);
                            return;
                        }

                        // Get column indexes
                        $studentIdIndex = array_search('student_id', $headers);
                        $awardedMarkIndex = array_search('awarded_mark', $headers);

                        // Get OfflineExamModel for this exam
                        $model = null;
                        if ($this->record->models()->count() > 1) {
                            // Get selected model from form
                            $modelId = $data['model_id'] ?? null;
                            if ($modelId) {
                                $model = $this->record->models()->find($modelId);
                            }
                        } else {
                            // Use the first model if there's only one
                            $model = $this->record->models()->first();
                        }

                        if (!$model) {
                            Notification::make()
                                ->title(__('messages.no_exam_model'))
                                ->body(__('messages.select_exam_model'))
                                ->warning()
                                ->send();
                            fclose($handle);
                            return;
                        }

                        // Start transaction
                        DB::beginTransaction();

                        try {
                            $rowCount = 0;
                            $successCount = 0;
                            $errorCount = 0;
                            $errors = [];

                            // Process each row
                            while (($row = fgetcsv($handle)) !== false) {
                                $rowCount++;

                                try {
                                    // Skip empty rows
                                    if (empty($row) || count($row) <= 1) {
                                        continue;
                                    }

                                    // Make sure indexes exist
                                    if (!isset($row[$studentIdIndex]) || !isset($row[$awardedMarkIndex])) {
                                        $errors[] = "Row {$rowCount}: Invalid column format";
                                        $errorCount++;
                                        continue;
                                    }

                                    $studentId = $row[$studentIdIndex] ?? null;
                                    $awardedMark = $row[$awardedMarkIndex] ?? null;

                                    // Skip if student ID or awarded mark is missing
                                    if (!$studentId || $awardedMark === null || $awardedMark === '') {
                                        $errors[] = "Row {$rowCount}: Missing student ID or awarded mark";
                                        $errorCount++;
                                        continue;
                                    }

                                    // Validate awarded mark is numeric
                                    if (!is_numeric($awardedMark)) {
                                        $errors[] = "Row {$rowCount}: Awarded mark is not numeric";
                                        $errorCount++;
                                        continue;
                                    }

                                    // Validate student exists
                                    $studentExists = \App\Models\Tenant\Users\User::where('id', $studentId)->exists();
                                    if (!$studentExists) {
                                        $errors[] = "Row {$rowCount}: Student with ID {$studentId} not found";
                                        $errorCount++;
                                        continue;
                                    }

                                    // Validate mark is within range
                                    if ($awardedMark < 0 || $awardedMark > $this->record->total_marks) {
                                        $errors[] = "Row {$rowCount}: Awarded mark out of range (0-{$this->record->total_marks})";
                                        $errorCount++;
                                        continue;
                                    }

                                    // Create or update student answer
                                    OfflineExamStudentAnswer::updateOrCreate(
                                        [
                                            'user_id' => $studentId,
                                            'offline_exam_model_id' => $model->id,
                                        ],
                                        [
                                            'student_awarded_mark' => $awardedMark,
                                        ]
                                    );

                                    $successCount++;
                                } catch (\Exception $e) {
                                    $errors[] = "Row {$rowCount}: " . $e->getMessage();
                                    $errorCount++;
                                }
                            }

                            DB::commit();

                            // Show success message with details
                            $message = __('messages.imported_records', [
                                'success' => $successCount,
                                'total' => $rowCount,
                            ]);

                            if ($errorCount > 0) {
                                $message .= "\n" . __('messages.import_errors', ['count' => $errorCount]);
                                if (count($errors) <= 5) {
                                    $message .= "\n" . implode("\n", $errors);
                                } else {
                                    $message .= "\n" . implode("\n", array_slice($errors, 0, 5));
                                    $message .= "\n" . __('messages.and_more_errors', ['count' => count($errors) - 5]);
                                }
                            }

                            Notification::make()
                                ->title(__('messages.import_successful'))
                                ->body($message)
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            DB::rollBack();

                            Notification::make()
                                ->title(__('messages.import_failed'))
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }

                        fclose($handle);

                        // Delete the temporary file
                        Storage::delete($file);

                        // Refresh the page
                        $this->redirect(static::getUrl(['record' => $this->record]));
                    } catch (\Exception $e) {
                        Notification::make()
                            ->title(__('messages.import_failed'))
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Actions\Action::make('export_grades')
                ->label(__('messages.export_grades'))
                ->icon('heroicon-o-document-arrow-down')
                ->action(function () {
                    // Get the first exam model (typically there's only one)
                    $model = $this->record->models()->first();

                    if (!$model) {
                        Notification::make()
                            ->title(__('messages.no_exam_model'))
                            ->warning()
                            ->send();
                        return;
                    }

                    // Get all student answers for this model with student information
                    $studentAnswers = OfflineExamStudentAnswer::where('offline_exam_model_id', $model->id)
                        ->with('student')
                        ->get();

                    $headers = [
                        'student_id',
                        'name',
                        'email',
                        'awarded_mark',
                    ];

                    $rows = [];
                    foreach ($studentAnswers as $answer) {
                        if ($answer->student) {
                            $rows[] = [
                                $answer->student->id,
                                $answer->student->name,
                                $answer->student->email,
                                $answer->student_awarded_mark,
                            ];
                        }
                    }

                    $callback = function() use ($headers, $rows) {
                        $file = fopen('php://output', 'w');
                        fputcsv($file, $headers);

                        foreach ($rows as $row) {
                            fputcsv($file, $row);
                        }

                        fclose($file);
                    };

                    return response()->stream($callback, 200, [
                        'Content-Type' => 'text/csv',
                        'Content-Disposition' => 'attachment; filename="' . $this->record->name . '_grades.csv"',
                    ]);
                }),
        ];
    }

    public function getTitle(): string
    {
        return __('messages.manage_student_answers_for', ['exam' => $this->record->name]);
    }

    public function saveStudentAnswer()
    {
        $this->validate([
            'newStudentId' => 'required|exists:users,id',
            'newStudentMark' => 'required|numeric|min:0|max:'.$this->record->total_marks,
        ], [], [
            'newStudentId' => __('messages.student'),
            'newStudentMark' => __('messages.awarded_mark'),
        ]);

        $model = $this->record->models()->first();

        if (!$model) {
            Notification::make()
                ->title(__('messages.no_exam_models_yet'))
                ->warning()
                ->send();
            return;
        }

        if ($this->editingAnswerId) {
            // Updating existing answer
            $answer = OfflineExamStudentAnswer::findOrFail($this->editingAnswerId);
            $answer->update([
                'student_awarded_mark' => $this->newStudentMark,
            ]);

            Notification::make()
                ->title(__('messages.student_answer_updated'))
                ->success()
                ->send();
        } else {
            // Creating new answer
            // Check if answer already exists
            $existingAnswer = OfflineExamStudentAnswer::where('user_id', $this->newStudentId)
                ->where('offline_exam_model_id', $model->id)
                ->first();

            if ($existingAnswer) {
                Notification::make()
                    ->title(__('messages.student_answer_already_exists'))
                    ->warning()
                    ->send();
                return;
            }

            OfflineExamStudentAnswer::create([
                'user_id' => $this->newStudentId,
                'offline_exam_model_id' => $model->id,
                'student_awarded_mark' => $this->newStudentMark,
            ]);

            Notification::make()
                ->title(__('messages.student_answer_added'))
                ->success()
                ->send();
        }

        // Reset form
        $this->reset(['newStudentId', 'newStudentMark', 'editingAnswerId']);

        // Refresh page
        $this->redirect(static::getUrl(['record' => $this->record]));
    }

    public function editStudentAnswer($answerId)
    {
        $answer = OfflineExamStudentAnswer::findOrFail($answerId);

        $this->editingAnswerId = $answer->id;
        $this->newStudentId = $answer->user_id;
        $this->newStudentMark = $answer->student_awarded_mark;
    }

    public function deleteStudentAnswer($answerId)
    {
        $answer = OfflineExamStudentAnswer::findOrFail($answerId);
        $answer->delete();

        Notification::make()
            ->title(__('messages.student_answer_deleted'))
            ->success()
            ->send();

        // Refresh page
        $this->redirect(static::getUrl(['record' => $this->record]));
    }
}
