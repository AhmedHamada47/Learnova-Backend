<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Examination\OfflineExamModel;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class ExamModelController extends Controller
{
    /**
     * Generate and download a PDF for an exam model.
     *
     * @param OfflineExamModel $model
     * @return \Illuminate\Http\Response
     */
    public function downloadPdf(OfflineExamModel $model)
    {
        // Load relationships
        $model->load(['offlineExam', 'questions.question.choices', 'questions.question.courseIdea']);
        
        // Generate PDF
        $pdf = Pdf::loadView('tenant.examination.exam-model-pdf', [
            'model' => $model,
        ]);
        
        // Set PDF options
        $pdf->setPaper('a4');
        
        // Return the PDF for download
        return $pdf->download($model->offlineExam->name . ' - ' . $model->model_code . '.pdf');
    }
}
