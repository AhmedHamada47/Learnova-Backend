<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $model->offlineExam->name }} - {{ $model->model_code }}</title>
    <style>
        @font-face {
            font-family: 'Cairo';
            src: url('{{ public_path('fonts/Cairo-Regular.ttf') }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        body {
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 20px;
            direction: rtl;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }
        .question {
            margin-bottom: 20px;
            page-break-inside: avoid;
            border: 1px solid #eee;
            padding: 10px;
        }
        .question-header {
            background-color: #f8f9fa;
            padding: 5px 10px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
        }
        .question-text {
            font-weight: bold;
            margin-bottom: 10px;
        }
        .choices {
            margin-right: 20px;
        }
        .choice {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }
        .choice-box {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 1px solid #000;
            margin-left: 10px;
        }
        .essay-box {
            border: 1px solid #ddd;
            min-height: 150px;
            margin-top: 10px;
        }
        .page-break {
            page-break-after: always;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 8px;
            text-align: right;
        }
        th {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $model->offlineExam->name }}</h1>
        <h2>{{ __('messages.model') }}: {{ $model->model_code }}</h2>
        
        <table>
            <tr>
                <th>{{ __('messages.course') }}</th>
                <td>{{ $model->offlineExam->course->name ?? '-' }}</td>
                <th>{{ __('messages.total_marks') }}</th>
                <td>{{ $model->offlineExam->total_marks }}</td>
            </tr>
            <tr>
                <th>{{ __('messages.category') }}</th>
                <td>{{ $model->offlineExam->examCategory->name ?? '-' }}</td>
                <th>{{ __('messages.level') }}</th>
                <td>{{ $model->offlineExam->educationLevel->name ?? '-' }}</td>
            </tr>
            <tr>
                <th>{{ __('messages.instructor') }}</th>
                <td>{{ $model->offlineExam->instructor->name ?? '-' }}</td>
                <th>{{ __('messages.date') }}</th>
                <td>{{ $model->offlineExam->examine_at ? $model->offlineExam->examine_at->format('Y-m-d H:i') : '-' }}</td>
            </tr>
        </table>
        
        <div style="border: 1px solid #ddd; padding: 10px; margin-bottom: 20px;">
            <strong>{{ __('messages.student_name') }}: </strong> ________________________________
            <br>
            <strong>{{ __('messages.student_id') }}: </strong> ________________________________
        </div>
    </div>
    
    @foreach($model->questions as $index => $modelQuestion)
        <div class="question">
            <div class="question-header">
                <strong>{{ __('messages.question') }} {{ $index + 1 }}</strong>
                <span>{{ $modelQuestion->max_mark }} {{ __('messages.marks') }}</span>
            </div>
            
            <div class="question-text">{!! $modelQuestion->question->text !!}</div>
            
            @if($modelQuestion->question->type === 'multiple_choice' || $modelQuestion->question->type === 'true_false')
                <div class="choices">
                    @foreach($modelQuestion->question->choices as $choice)
                        <div class="choice">
                            <span class="choice-box"></span>
                            {{ $choice->text }}
                        </div>
                    @endforeach
                </div>
            @elseif($modelQuestion->question->type === 'keywords_essay')
                <div class="essay-box"></div>
            @endif
        </div>
        
        @if(($index + 1) % 2 == 0 && $index < count($model->questions) - 1)
            <div class="page-break"></div>
        @endif
    @endforeach
</body>
</html>