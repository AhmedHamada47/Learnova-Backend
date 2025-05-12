<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $exam->name }} - {{ $model->model_code }}</title>
    <style>
        @page {
            margin: 20mm 15mm 20mm 15mm;
        }
        
        body {
            font-family: 'DejaVu Sans', 'Traditional Arabic', 'Simplified Arabic', sans-serif;
            font-size: 14pt;
            line-height: 1.8;
            color: #000;
            direction: rtl;
            text-align: right;
            margin: 0;
            padding: 0;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #000;
        }
        
        .header h1 {
            margin: 0;
            font-size: 20pt;
            font-weight: bold;
        }
        
        .header h2 {
            margin: 5px 0;
            font-size: 16pt;
        }
        
        .student-info {
            border: 2px solid #000;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .student-info-row {
            margin-bottom: 15px;
            overflow: hidden;
            display: flex;
            align-items: center;
        }
        
        .student-info-label {
            display: inline-block;
            width: 120px;
            font-weight: bold;
            font-size: 14pt;
            margin-left: 10px;
        }
        
        .student-info-field {
            display: inline-block;
            flex: 1;
            border-bottom: 2px solid #333;
            height: 30px;
            line-height: 30px;
            padding: 0 10px;
        }
        
        .exam-info {
            margin-bottom: 25px;
            border: 1px solid #ccc;
            padding: 15px;
            background-color: #f9f9f9;
        }
        
        .info-row {
            margin-bottom: 10px;
            overflow: hidden;
        }
        
        .info-label {
            float: right;
            width: 40%;
            font-weight: bold;
        }
        
        .info-value {
            float: right;
            width: 60%;
        }
        
        .question {
            margin-bottom: 35px;
            page-break-inside: avoid;
        }
        
        .question-header {
            background-color: #f5f5f5;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            overflow: hidden;
        }
        
        .question-number {
            float: right;
            font-weight: bold;
        }
        
        .course-idea {
            float: left;
            font-style: italic;
            font-size: 12pt;
        }
        
        .question-text {
            margin-bottom: 20px;
            padding: 0 20px;
            font-size: 14pt;
            line-height: 1.8;
        }
        
        /* Multiple choice styling - bubble sheet format */
        .choices {
            margin-right: 40px;
            margin-bottom: 20px;
        }
        
        .choice {
            margin-bottom: 15px;
            position: relative;
            display: flex;
            align-items: flex-start;
        }
        
        .choice-letter {
            display: inline-block;
            width: 30px;
            font-weight: bold;
            margin-left: 10px;
        }
        
        .choice-bubble {
            display: inline-block;
            width: 25px;
            height: 25px;
            border: 2px solid #000;
            border-radius: 50%;
            margin-left: 10px;
            vertical-align: middle;
            background-color: #fff;
        }
        
        .choice-text {
            flex: 1;
            display: inline-block;
            line-height: 1.6;
            padding-top: 2px;
        }
        
        /* True/False styling - similar to multiple choice */
        .true-false-choices {
            margin-right: 40px;
            margin-bottom: 20px;
        }
        
        .true-false-choice {
            margin-bottom: 15px;
            position: relative;
            display: flex;
            align-items: flex-start;
        }
        
        /* Essay question styling */
        .essay-space {
            border: 2px solid #000;
            min-height: 200px;
            margin-top: 15px;
            padding: 10px;
            position: relative;
        }
        
        .essay-lines {
            position: absolute;
            top: 40px;
            left: 10px;
            right: 10px;
            bottom: 10px;
        }
        
        .essay-line {
            border-bottom: 1px solid #ccc;
            height: 30px;
            width: 100%;
        }
        
        .keywords-section {
            border: 1px solid #666;
            padding: 15px;
            margin-top: 15px;
            background-color: #f9f9f9;
        }
        
        .keywords-title {
            font-weight: bold;
            margin-bottom: 10px;
            font-size: 13pt;
        }
        
        .keywords-list {
            margin-right: 20px;
        }
        
        .keyword-item {
            display: inline-block;
            margin-left: 15px;
            margin-bottom: 8px;
            padding: 5px 10px;
            background-color: #e9ecef;
            border-radius: 5px;
            font-size: 12pt;
        }
        
        hr {
            border: none;
            border-top: 1px solid #ccc;
            margin: 25px 0;
        }
        
        h3 {
            text-align: center;
            margin: 30px 0;
            font-size: 18pt;
            font-weight: bold;
        }
        
        .correct-answer {
            background-color: #d4edda !important;
            border-color: #28a745 !important;
        }
        
        .correct-answer-text {
            color: #28a745 !important;
            font-weight: bold !important;
            text-decoration: underline;
        }
        
        .correct-bubble {
            background-color: #28a745 !important;
            border-color: #28a745 !important;
            position: relative;
        }
        
        .correct-bubble:after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-weight: bold;
        }
        
        .question-type {
            display: inline-block;
            background-color: #007bff;
            color: white;
            padding: 3px 10px;
            border-radius: 5px;
            font-size: 11pt;
            margin-right: 10px;
        }
        
        .page-break {
            page-break-after: always;
        }
        
        /* Answer key styles */
        .answer-key-section {
            margin-top: 20px;
            padding: 15px;
            background-color: #f0f8ff;
            border: 1px solid #b8daff;
            border-radius: 5px;
        }
        
        .answer-key-title {
            font-weight: bold;
            color: #004085;
            margin-bottom: 10px;
        }
        
        .answer-key-text {
            color: #004085;
            line-height: 1.6;
        }
        
        /* Force proper text rendering */
        * {
            text-rendering: optimizeLegibility;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $exam->name }}</h1>
        <h2>{{ $model->model_code }}</h2>
        @if($includeAnswerKey)
        <div style="margin-top: 10px; padding: 10px; background-color: #d4edda; color: #155724; border: 2px solid #28a745; border-radius: 5px; text-align: center; font-weight: bold; font-size: 16pt;">
            {{ __('messages.answer_key') }}
        </div>
        @endif
    </div>
    
    <!-- Student Information Section -->
    <div class="student-info">
        <div class="student-info-row">
            <span class="student-info-label">{{ __('messages.student_name') }}:</span>
            <span class="student-info-field"></span>
        </div>
        <div class="student-info-row">
            <span class="student-info-label">{{ __('messages.student_id') }}:</span>
            <span class="student-info-field"></span>
        </div>
    </div>
    
    <div class="exam-info">
        <div class="info-row">
            <span class="info-label">{{ __('messages.course') }}:</span>
            <span class="info-value">{{ $exam->course->name }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">{{ __('messages.education_level') }}:</span>
            <span class="info-value">{{ $exam->educationLevel->name }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">{{ __('messages.exam_category') }}:</span>
            <span class="info-value">{{ $exam->examCategory->name }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">{{ __('messages.total_marks') }}:</span>
            <span class="info-value">{{ $exam->total_marks }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">{{ __('messages.exam_date') }}:</span>
            <span class="info-value">{{ $exam->examine_at->format('Y-m-d H:i') }}</span>
        </div>
    </div>

    <h3>{{ __('messages.questions') }}</h3>
    
    @foreach($questions as $index => $modelQuestion)
        @php
            $question = $modelQuestion->question;
            $questionType = $question->type;
            $questionTypeLabel = '';
            
            switch($questionType) {
                case 'MultipleChoice':
                    $questionTypeLabel = __('messages.multiple_choice');
                    break;
                case 'TrueFalse':
                    $questionTypeLabel = __('messages.true_false');
                    break;
                case 'KeywordsEssay':
                case 'essay':
                    $questionTypeLabel = __('messages.essay_question');
                    break;
                default:
                    $questionTypeLabel = $questionType;
            }
        @endphp
        <div class="question">
            <div class="question-header">
                <span class="question-number">
                    {{ $index + 1 }}. 
                    <span class="question-type">{{ $questionTypeLabel }}</span>
                    [{{ $modelQuestion->max_mark }} {{ __('messages.marks') }}]
                </span>
                @if($question->courseIdea)
                    <span class="course-idea">{{ $question->courseIdea->name }}</span>
                @endif
            </div>
            <div class="question-text">
                {!! $question->text !!}
            </div>
            
            @if($questionType == 'MultipleChoice')
                <div class="choices">
                    @foreach($question->choices as $choiceIndex => $choice)
                        <div class="choice">
                            <span class="choice-letter">{{ ['أ', 'ب', 'ج', 'د', 'هـ', 'و', 'ز', 'ح'][$choiceIndex] ?? chr(65 + $choiceIndex) }})</span>
                            <span class="choice-bubble" @if($includeAnswerKey && $choice->is_correct) class="correct-bubble" @endif></span>
                            <span class="choice-text" @if($includeAnswerKey && $choice->is_correct) class="correct-answer-text" @endif>
                                {{ strip_tags($choice->text) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @elseif($questionType == 'TrueFalse')
                <div class="true-false-choices">
                    @php
                        $trueChoice = $question->choices->where('text', 'صح')->first() ?? 
                                     $question->choices->where('text', 'true')->first() ??
                                     $question->choices->where('text', 'True')->first() ??
                                     $question->choices->first();
                        $falseChoice = $question->choices->where('text', 'خطأ')->first() ?? 
                                      $question->choices->where('text', 'false')->first() ??
                                      $question->choices->where('text', 'False')->first() ??
                                      $question->choices->last();
                    @endphp
                    <div class="true-false-choice">
                        <span class="choice-letter">أ)</span>
                        <span class="choice-bubble" @if($includeAnswerKey && $trueChoice && $trueChoice->is_correct) class="correct-bubble" @endif></span>
                        <span class="choice-text" @if($includeAnswerKey && $trueChoice && $trueChoice->is_correct) class="correct-answer-text" @endif>{{ __('messages.true') }}</span>
                    </div>
                    <div class="true-false-choice">
                        <span class="choice-letter">ب)</span>
                        <span class="choice-bubble" @if($includeAnswerKey && $falseChoice && $falseChoice->is_correct) class="correct-bubble" @endif></span>
                        <span class="choice-text" @if($includeAnswerKey && $falseChoice && $falseChoice->is_correct) class="correct-answer-text" @endif>{{ __('messages.false') }}</span>
                    </div>
                </div>
            @elseif($questionType == 'KeywordsEssay' || $questionType == 'essay')
                <div class="essay-space">
                    <div class="essay-lines">
                        @for($i = 0; $i < 6; $i++)
                            <div class="essay-line"></div>
                        @endfor
                    </div>
                </div>
                
                @if($includeAnswerKey)
                    <div class="answer-key-section">
                        @if($question->explanation_text)
                            <div class="answer-key-title">{{ __('messages.answer_key') }}:</div>
                            <div class="answer-key-text">{{ $question->explanation_text }}</div>
                        @endif
                    </div>
                @endif
                
                @if(isset($question->extra_info['keywords']) && is_array($question->extra_info['keywords']) && count($question->extra_info['keywords']) > 0)
                    <div class="keywords-section">
                        <div class="keywords-title">{{ __('messages.expected_keywords') }}:</div>
                        <div class="keywords-list">
                            @foreach($question->extra_info['keywords'] as $keyword)
                                <span class="keyword-item">{{ $keyword }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                {{-- Default case for other question types --}}
                <div class="essay-space">
                    <div class="essay-lines">
                        @for($i = 0; $i < 6; $i++)
                            <div class="essay-line"></div>
                        @endfor
                    </div>
                </div>
                
                @if($includeAnswerKey && $question->explanation_text)
                    <div class="answer-key-section">
                        <div class="answer-key-title">{{ __('messages.answer') }}:</div>
                        <div class="answer-key-text">{{ $question->explanation_text }}</div>
                    </div>
                @endif
            @endif
            
            @if(!$loop->last)
                <hr>
            @endif
        </div>
        
        @if(($index + 1) % 2 == 0 && !$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach
</body>
</html>
