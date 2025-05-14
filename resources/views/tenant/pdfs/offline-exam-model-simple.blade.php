<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $exam->name }} - {{ $model->model_code }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12pt;
            line-height: 1.5;
            direction: rtl;
            text-align: right;
            margin: 40px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #000;
            padding-bottom: 20px;
        }
        
        h1, h2 {
            margin: 10px 0;
        }
        
        .student-info {
            border: 1px solid #000;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .student-row {
            margin-bottom: 15px;
            font-size: 14pt;
        }
        
        .student-label {
            font-weight: bold;
            display: inline-block;
            width: 100px;
        }
        
        .student-line {
            display: inline-block;
            border-bottom: 1px solid #000;
            width: 300px;
            margin-right: 10px;
        }
        
        .exam-info {
            margin-bottom: 20px;
            border: 1px solid #ccc;
            padding: 10px;
        }
        
        .info-row {
            margin-bottom: 8px;
        }
        
        .question {
            margin-bottom: 30px;
            page-break-inside: avoid;
        }
        
        .question-header {
            background-color: #f5f5f5;
            padding: 10px;
            margin-bottom: 10px;
            font-weight: bold;
        }
        
        .question-text {
            margin-bottom: 15px;
            padding: 0 20px;
        }
        
        .choices {
            margin-right: 30px;
        }
        
        .choice {
            margin-bottom: 12px;
        }
        
        .choice-letter {
            font-weight: bold;
            display: inline-block;
            width: 30px;
        }
        
        .choice-circle {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid #000;
            border-radius: 50%;
            margin: 0 10px;
            vertical-align: middle;
        }
        
        .choice-text {
            display: inline;
        }
        
        .essay-space {
            border: 1px solid #000;
            min-height: 150px;
            margin-top: 15px;
            padding: 10px;
        }
        
        .essay-lines {
            line-height: 30px;
        }
        
        .essay-line {
            border-bottom: 1px solid #ccc;
            height: 30px;
            margin-bottom: 5px;
        }
        
        .keywords-section {
            border: 1px solid #666;
            padding: 10px;
            margin-top: 15px;
            background-color: #f9f9f9;
        }
        
        .keywords-title {
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .keyword-item {
            display: inline-block;
            margin: 5px;
            padding: 5px;
            background-color: #e9ecef;
            border-radius: 3px;
        }
        
        .correct {
            background-color: #d4edda;
        }
        
        .correct-text {
            color: #28a745;
            font-weight: bold;
            text-decoration: underline;
        }
        
        .correct-circle {
            background-color: #28a745;
            border-color: #28a745;
            position: relative;
        }
        
        .correct-circle:after {
            content: '✓';
            position: absolute;
            top: 0;
            left: 8px;
            color: white;
            font-weight: bold;
        }
        
        h3 {
            text-align: center;
            margin: 20px 0;
        }
        
        hr {
            margin: 20px 0;
            border: none;
            border-top: 1px solid #ccc;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $exam->name }}</h1>
        <h2>{{ $model->model_code }}</h2>
        @if($includeAnswerKey)
        <div style="margin-top: 10px; padding: 10px; background-color: #d4edda; color: #155724; border: 2px solid #28a745; border-radius: 5px; text-align: center; font-weight: bold; font-size: 14pt;">
            {{ __('messages.answer_key') }}
        </div>
        @endif
    </div>
    
    <!-- Student Information Section -->
    <div class="student-info">
        <div class="student-row">
            <span class="student-label">{{ __('messages.student_name') }}:</span>
            <span class="student-line">&nbsp;</span>
        </div>
        <div class="student-row">
            <span class="student-label">{{ __('messages.student_id') }}:</span>
            <span class="student-line">&nbsp;</span>
        </div>
    </div>
    
    <div class="exam-info">
        <div class="info-row">
            <strong>{{ __('messages.course') }}:</strong> {{ $exam->course->name }}
        </div>
        <div class="info-row">
            <strong>{{ __('messages.education_level') }}:</strong> {{ $exam->educationLevel->name }}
        </div>
        <div class="info-row">
            <strong>{{ __('messages.exam_category') }}:</strong> {{ $exam->examCategory->name }}
        </div>
        <div class="info-row">
            <strong>{{ __('messages.total_marks') }}:</strong> {{ $exam->total_marks }}
        </div>
        <div class="info-row">
            <strong>{{ __('messages.exam_date') }}:</strong> {{ $exam->examine_at->format('Y-m-d H:i') }}
        </div>
    </div>

    <h3>{{ __('messages.questions') }}</h3>
    
    @foreach($questions as $index => $modelQuestion)
        @php
            $question = $modelQuestion->question;
            $questionType = $question->type;
            $questionTypeLabel = match($questionType) {
                'MultipleChoice' => __('messages.multiple_choice'),
                'TrueFalse' => __('messages.true_false'),
                'KeywordsEssay', 'essay' => __('messages.essay_question'),
                default => $questionType
            };
        @endphp
        <div class="question">
            <div class="question-header">
                {{ $index + 1 }}. {{ $questionTypeLabel }} [{{ $modelQuestion->max_mark }} {{ __('messages.marks') }}]
                @if($question->courseIdea)
                    - {{ $question->courseIdea->name }}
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
                            <span class="choice-circle" @if($includeAnswerKey && $choice->is_correct) class="correct-circle" @endif></span>
                            <span class="choice-text" @if($includeAnswerKey && $choice->is_correct) class="correct-text" @endif>{{ strip_tags($choice->text) }}</span>
                        </div>
                    @endforeach
                </div>
            @elseif($questionType == 'TrueFalse')
                <div class="choices">
                    @php
                        $trueChoice = $question->choices->firstWhere('text', 'صح') ??
                                     $question->choices->firstWhere('text', 'true') ??
                                     $question->choices->first();
                        $falseChoice = $question->choices->firstWhere('text', 'خطأ') ??
                                      $question->choices->firstWhere('text', 'false') ??
                                      $question->choices->last();
                    @endphp
                    <div class="choice">
                        <span class="choice-letter">أ)</span>
                        <span class="choice-circle" @if($includeAnswerKey && $trueChoice && $trueChoice->is_correct) class="correct-circle" @endif></span>
                        <span class="choice-text" @if($includeAnswerKey && $trueChoice && $trueChoice->is_correct) class="correct-text" @endif>{{ __('messages.true') }}</span>
                    </div>
                    <div class="choice">
                        <span class="choice-letter">ب)</span>
                        <span class="choice-circle" @if($includeAnswerKey && $falseChoice && $falseChoice->is_correct) class="correct-circle" @endif></span>
                        <span class="choice-text" @if($includeAnswerKey && $falseChoice && $falseChoice->is_correct) class="correct-text" @endif>{{ __('messages.false') }}</span>
                    </div>
                </div>
            @elseif($questionType == 'KeywordsEssay' || $questionType == 'essay')
                <div class="essay-space">
                    <div class="essay-lines">
                        @for($i = 0; $i < 5; $i++)
                            <div class="essay-line"></div>
                        @endfor
                    </div>
                </div>
                
                @if($includeAnswerKey && $question->explanation_text)
                    <div style="margin-top: 10px; padding: 10px; background-color: #f0f8ff; border: 1px solid #b8daff;">
                        <strong>{{ __('messages.answer_key') }}:</strong> {{ $question->explanation_text }}
                    </div>
                @endif
                
                @if(isset($question->extra_info['keywords']) && is_array($question->extra_info['keywords']) && count($question->extra_info['keywords']) > 0)
                    <div class="keywords-section">
                        <div class="keywords-title">{{ __('messages.expected_keywords') }}:</div>
                        @foreach($question->extra_info['keywords'] as $keyword)
                            <span class="keyword-item">{{ $keyword }}</span>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="essay-space">
                    <div class="essay-lines">
                        @for($i = 0; $i < 5; $i++)
                            <div class="essay-line"></div>
                        @endfor
                    </div>
                </div>
                
                @if($includeAnswerKey && $question->explanation_text)
                    <div style="margin-top: 10px; padding: 10px; background-color: #f0f8ff;">
                        <strong>{{ __('messages.answer') }}:</strong> {{ $question->explanation_text }}
                    </div>
                @endif
            @endif
            
            @if(!$loop->last)
                <hr>
            @endif
        </div>
    @endforeach
</body>
</html>
