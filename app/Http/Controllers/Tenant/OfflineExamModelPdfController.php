<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Examination\OfflineExamModel;
use Illuminate\Http\Request;
use Mpdf\Mpdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;

class OfflineExamModelPdfController extends Controller
{
    public function download(OfflineExamModel $model)
    {
        // Load the model with its relationships
        $model->load([
            'offlineExam',
            'questions.question.choices',
            'questions.question.courseIdea'
        ]);

        // Check if there are questions
        if ($model->questions->isEmpty()) {
            // Redirect back with a warning
            return redirect()->back()->with('warning', __('messages.no_questions_in_model'));
        }

        // Get optional parameters from request
        $includeAnswerKey = request()->input('include_answer_key', false);
        $paperSize = request()->input('paper_size', 'a4');

        try {
            // Check if mPDF is available
            if (class_exists('\Mpdf\Mpdf')) {
                return $this->generateWithMpdf($model, $includeAnswerKey, $paperSize);
            }
        } catch (\Exception $e) {
            // Fall back to DomPDF
        }

        // Fall back to DomPDF with simplified template
        return $this->generateWithDompdf($model, $includeAnswerKey, $paperSize);
    }

    private function generateWithMpdf($model, $includeAnswerKey, $paperSize)
    {
        // Configure mPDF for Arabic support
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $paperSize,
            'default_font_size' => 12,
            'default_font' => 'dejavusans',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 16,
            'margin_bottom' => 16,
            'margin_header' => 9,
            'margin_footer' => 9,
            'orientation' => 'P',
            'fontDir' => array_merge($fontDirs, [
                storage_path('fonts/'),
            ]),
            'fontdata' => $fontData + [
                'dejavusans' => [
                    'R' => 'DejaVuSans.ttf',
                    'B' => 'DejaVuSans-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        // Enable Arabic text support
        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;
        $mpdf->SetDirectionality('rtl');

        // Generate HTML content
        $html = view('tenant.pdfs.offline-exam-model', [
            'model' => $model,
            'exam' => $model->offlineExam,
            'questions' => $model->questions,
            'includeAnswerKey' => $includeAnswerKey
        ])->render();

        // Write HTML to PDF
        $mpdf->WriteHTML($html);

        // Output the PDF
        $filename = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '-', $model->offlineExam->name) . ' - ' . $model->model_code . '.pdf';
        
        return response()->streamDownload(function() use ($mpdf) {
            echo $mpdf->Output('', 'S');
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function generateWithDompdf($model, $includeAnswerKey, $paperSize)
    {
        // Use the simplified template for DomPDF
        $pdf = app('dompdf.wrapper');
        
        $pdf->loadView('tenant.pdfs.offline-exam-model-simple', [
            'model' => $model,
            'exam' => $model->offlineExam,
            'questions' => $model->questions,
            'includeAnswerKey' => $includeAnswerKey
        ]);

        // Configure DomPDF
        $pdf->setOptions([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'DejaVu Sans',
            'isFontSubsettingEnabled' => false,
            'isPhpEnabled' => true,
        ]);

        $pdf->setPaper($paperSize, 'portrait');

        $filename = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '-', $model->offlineExam->name) . ' - ' . $model->model_code . '.pdf';
        
        return $pdf->download($filename);
    }
}
