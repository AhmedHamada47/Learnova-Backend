<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $exam->name }} - {{ $model->model_code }}</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            font-size: 12pt;
            margin: 0;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }
        .exam-info {
            margin-bottom: 20px;
        }
        .exam-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .exam-info table td {
            padding: 5px;
        }
        .question {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        .question-header {
            background-color: #f5f5f5;
            padding: 5px;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .question-marks {
            float: right;
        }
        .question-content {
            margin-bottom: 10px;
        }
        .choices {
            margin-left: 20px;
        }
        .choice {
            margin-bottom: 5px;
        }
        .choice-bubble {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 1px solid #333;
            border-radius: 50%;
            margin-right: 10px;
            vertical-align: middle;
        }
        .page-break {
            page-break-after: always;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 10pt;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $exam->name }}</h1>
        <h2>{{ __('messages.model') }}: {{ $model->model_code }}</h2>
    </div>

    <div class="exam-info">
        <table>
            <tr>
                <td><strong>{{ __('messages.course') }}:</strong></td>
                <td>{{ $exam->course->name }}</td>
                <td><strong>{{ __('messages.total_marks') }}:</strong></td>
                <td>{{ $exam->total_marks }}</td>
            </tr>
            <tr>
                <td><strong>{{ __('messages.level') }}:</strong></td>
                <td>{{ $exam->educationLevel->name }}</td>
                <td><strong>{{ __('messages.category') }}:</strong></td>
                <td>{{ $exam->examCategory->name }}</td>
            </tr>
            <tr>
                <td><strong>{{ __('messages.date') }}:</strong></td>
                <td>{{ $exam->examine_at->format('Y-m-d H:i') }}</td>
                <td><strong>{{ __('messages.instructor') }}:</strong></td>
                <td>{{ $exam->instructor->name }}</td>
            </tr>
        </table>
    </div>

    <div class="questions">
        @foreach($questions as $index => $modelQuestion)
            <div class="question">
                <div class="question-header">
                    <span>{{ __('messages.question') }} {{ $index + 1 }}</span>
                    <span class="question-marks">({{ $modelQuestion->max_mark }} {{ __('messages.marks') }})</span>
                </div>
                
                <div class="question-content">
                    {!! $modelQuestion->question->text !!}
                </div>
                
                @if($modelQuestion->question->type === 'multiple_choice' || $modelQuestion->question->type === 'true_false')
                    <div class="choices">
                        @foreach($modelQuestion->question->choices as $choice)
                            <div class="choice">
                                <span class="choice-bubble"></span>
                                {{ $choice->text }}
                            </div>
                        @endforeach
                    </div>
                @elseif($modelQuestion->question->type === 'keywords_essay')
                    <div class="essay-area" style="border: 1px solid #ddd; min-height: 150px; margin-top: 10px;">
                        <!-- Essay response area -->
                    </div>
                @endif
            </div>
            
            @if(($index + 1) % 3 == 0 && ($index + 1) < count($questions))
                <div class="page-break"></div>
            @endif
        @endforeach
    </div>

    <div class="footer">
        <p>{{ $exam->name }} - {{ $model->model_code }} | {{ __('messages.page') }} 1/{{ ceil(count($questions) / 3) }}</p>
    </div>
</body>
</html>