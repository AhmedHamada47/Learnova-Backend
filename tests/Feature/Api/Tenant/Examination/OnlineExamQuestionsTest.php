<?php

namespace Tests\Feature\Api\Tenant\Examination;

use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\ExamItem;
use App\Models\Tenant\Examination\StaticQuestion;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Examination\Choice;
use App\Models\Tenant\Examination\OnlinePassedExam;
use App\Models\Tenant\Examination\OnlineExamStudentAnswer;
use App\Models\Tenant\Users\User;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Examination\ExamCategory;
use App\Enums\UserType;
use App\Enums\QuestionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Redis;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OnlineExamQuestionsTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $exam;
    protected $course;
    protected $courseIdea;
    protected $semester;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test user
        $this->user = User::factory()->create([
            'type' => UserType::STUDENT->value
        ]);
        
        // Authenticate user
        Sanctum::actingAs($this->user);
        
        // Create required dependencies
        $this->createTestDependencies();
        
        // Clear Redis cache before each test
        Redis::flushdb();
    }

    protected function createTestDependencies(): void
    {
        // Create education level
        $educationLevel = EducationLevel::factory()->create();
        
        // Create exam category
        $examCategory = ExamCategory::factory()->create();
        
        // Create course
        $this->course = Course::factory()->create([
            'educational_level_id' => $educationLevel->id
        ]);
        
        // Create course idea
        $this->courseIdea = CourseIdea::factory()->create([
            'course_id' => $this->course->id
        ]);
        
        // Create semester
        $this->semester = EducationSemester::factory()->create([
            'active' => true
        ]);
        
        // Create online exam
        $this->exam = OnlineExam::factory()->create([
            'course_id' => $this->course->id,
            'education_level_id' => $educationLevel->id,
            'exam_category_id' => $examCategory->id,
            'is_published' => true,
            'question_number' => 10
        ]);
    }

    /** @test */
    public function test_no_duplicate_questions_in_response(): void
    {
        // Create test questions
        $questions = Question::factory(15)->create([
            'course_idea_id' => $this->courseIdea->id,
            'type' => QuestionType::MultipleChoice->value
        ]);
        
        // Create some static questions
        $staticQuestions = [];
        for ($i = 0; $i < 5; $i++) {
            $staticQuestion = StaticQuestion::factory()->create([
                'question_id' => $questions[$i]->id
            ]);
            $staticQuestions[] = $staticQuestion;
            
            // Create exam item for static question
            ExamItem::factory()->create([
                'examable_type' => get_class($this->exam),
                'examable_id' => $this->exam->id,
                'linkable_type' => get_class($staticQuestion),
                'linkable_id' => $staticQuestion->id,
                'order' => $i + 1
            ]);
        }
        
        // Create random question group that might select overlapping questions
        $randomGroup = RandomQuestionsGroup::factory()->create([
            'course_idea_id' => $this->courseIdea->id,
            'question_count' => 3,
            'hardness_level' => '1'
        ]);
        
        // Create exam item for random group
        ExamItem::factory()->create([
            'examable_type' => get_class($this->exam),
            'examable_id' => $this->exam->id,
            'linkable_type' => get_class($randomGroup),
            'linkable_id' => $randomGroup->id,
            'order' => 6
        ]);

        // Make API request
        $response = $this->getJson("/api/examination/online-exams/{$this->exam->id}/questions");

        // Assert response structure
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'questions' => [
                    '*' => [
                        'id',
                        'student_answer_id',
                        'student_answer'
                    ]
                ]
            ]
        ]);

        // Extract question IDs from response
        $questionData = $response->json('data.questions');
        $questionIds = array_column($questionData, 'id');
        
        // Assert no duplicates
        $this->assertEquals(count($questionIds), count(array_unique($questionIds)), 
            'Response contains duplicate question IDs');
        
        // Assert static questions appear first (priority)
        $staticQuestionIds = collect($staticQuestions)->pluck('question_id')->toArray();
        $firstFiveIds = array_slice($questionIds, 0, 5);
        
        $this->assertEmpty(array_diff($staticQuestionIds, $firstFiveIds),
            'Static questions should appear first in response');
    }

    /** @test */
    public function test_student_answer_ids_embedded_in_questions(): void
    {
        // Create a simple exam setup
        $question = Question::factory()->create([
            'course_idea_id' => $this->courseIdea->id
        ]);
        
        $staticQuestion = StaticQuestion::factory()->create([
            'question_id' => $question->id
        ]);
        
        ExamItem::factory()->create([
            'examable_type' => get_class($this->exam),
            'examable_id' => $this->exam->id,
            'linkable_type' => get_class($staticQuestion),
            'linkable_id' => $staticQuestion->id,
            'order' => 1
        ]);

        // Test start mode - should have null student_answer_id
        $response = $this->getJson("/api/examination/online-exams/{$this->exam->id}/questions");
        $response->assertStatus(200);
        
        $questionsData = $response->json('data.questions');
        $this->assertArrayHasKey('student_answer_id', $questionsData[0]);
        $this->assertNull($questionsData[0]['student_answer_id']);
        
        // Verify no separate student_answer_ids array
        $response->assertJsonMissing(['data' => ['student_answer_ids']]);
    }

    /** @test */
    public function test_n_plus_one_queries_eliminated(): void
    {
        // Create multiple questions with choices
        $questions = Question::factory(5)->create([
            'course_idea_id' => $this->courseIdea->id
        ]);
        
        foreach ($questions as $question) {
            Choice::factory(4)->create([
                'question_id' => $question->id
            ]);
        }
        
        // Create static questions for all
        foreach ($questions as $index => $question) {
            $staticQuestion = StaticQuestion::factory()->create([
                'question_id' => $question->id
            ]);
            
            ExamItem::factory()->create([
                'examable_type' => get_class($this->exam),
                'examable_id' => $this->exam->id,
                'linkable_type' => get_class($staticQuestion),
                'linkable_id' => $staticQuestion->id,
                'order' => $index + 1
            ]);
        }

        // Enable query logging
        \DB::enableQueryLog();
        
        $response = $this->getJson("/api/examination/online-exams/{$this->exam->id}/questions");
        
        $queries = \DB::getQueryLog();
        $queryCount = count($queries);
        
        // Should be significantly fewer than N+1 (typically 3-5 queries max)
        $this->assertLessThan(10, $queryCount, 
            "Expected fewer than 10 queries, but got {$queryCount}. Possible N+1 query issue.");
        
        $response->assertStatus(200);
    }

    /** @test */
    public function test_response_structure_validation(): void
    {
        $this->createComplexExamSetup();

        $response = $this->getJson("/api/examination/online-exams/{$this->exam->id}/questions");
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'exam_id',
                'exam_name', 
                'status',
                'total_marks',
                'duration_in_seconds',
                'questions' => [
                    '*' => [
                        'id',
                        'name',
                        'text',
                        'type',
                        'student_answer_id',
                        'student_answer' => [
                            'answer',
                            'is_correct',
                            'time_taken_to_answer',
                            'student_awarded_mark'
                        ]
                    ]
                ],
                'question_mark_pairs',
                'exam_settings' => [
                    'show_correct_answers_directly',
                    'show_explanation',
                    'show_student_answers_after_finish',
                    'show_correct_answers_after_finish'
                ]
            ]
        ]);
        
        // Verify no separate student_answer_ids array
        $response->assertJsonMissing(['data' => ['student_answer_ids']]);
    }

    protected function createComplexExamSetup(): void
    {
        // Create multiple questions
        $questions = Question::factory(5)->create([
            'course_idea_id' => $this->courseIdea->id,
            'hardness' => '1'
        ]);
        
        foreach ($questions as $question) {
            Choice::factory(4)->create([
                'question_id' => $question->id
            ]);
        }
        
        // Create static questions
        foreach ($questions as $index => $question) {
            $staticQuestion = StaticQuestion::factory()->create([
                'question_id' => $question->id
            ]);
            
            ExamItem::factory()->create([
                'examable_type' => get_class($this->exam),
                'examable_id' => $this->exam->id,
                'linkable_type' => get_class($staticQuestion),
                'linkable_id' => $staticQuestion->id,
                'order' => $index + 1
            ]);
        }
    }

    protected function tearDown(): void
    {
        Redis::flushdb();
        parent::tearDown();
    }
}
