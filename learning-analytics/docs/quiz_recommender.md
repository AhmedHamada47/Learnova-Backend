# Quiz Recommender

An intelligent quiz recommendation system that personalizes content based on student performance and learning needs.

## Overview

The Quiz Recommender leverages student performance data to generate personalized quiz recommendations that are tailored to each student's knowledge level, learning pace, and areas for improvement. It balances reinforcing existing knowledge with introducing new concepts at an appropriate difficulty level.

## Key Features

- **Personalized Difficulty**: Adjusts quiz difficulty based on each student's performance history
- **Concept Progression**: Recommends content that follows natural learning progression
- **Gap Targeting**: Identifies and targets knowledge gaps with focused questions
- **Balanced Coverage**: Ensures comprehensive coverage of course topics
- **Adaptive Learning**: Continually adjusts recommendations based on ongoing performance

## Technical Details

- **Algorithm**: Collaborative filtering with content-based adjustments
- **Item Representation**: Questions are encoded with course idea, difficulty, and topic embeddings
- **Student Modeling**: Maintains performance profiles for each student across topics
- **Diversity Control**: Uses determinantal point processes (DPP) to ensure diverse quiz content
- **Evaluation**: Uses offline evaluation metrics including NDCG, precision@k, and learning gain

## Requirements

- Python 3.8+
- NumPy
- pandas
- scikit-learn
- scipy
- PyTorch (for advanced embedding models)

## Usage

```python
from models.quiz_recommender import QuizRecommender

# Initialize the model
recommender = QuizRecommender(
    num_questions=5,
    allow_stretch=True,
    time_limit_minutes=20
)

# Generate quiz recommendation
recommendation = recommender.recommend_quiz(
    student_id="student123",
    course_id="algebra101"
)

# Get explanation for recommendation
explanation = recommender.explain_recommendation(recommendation.id)
```

## Input Data Format

The recommender primarily uses:

1. **Student Performance Data**:
   - Past quiz attempts and scores
   - Question-level performance
   - Time spent on different question types

2. **Question Metadata**:
   - Course idea association
   - Difficulty rating
   - Question type
   - Topic tags

3. **Course Structure**:
   - Concept prerequisites
   - Topic relationships
   - Recommended learning sequence

## Example Output

```json
{
  "recommendation_id": "rec-278a4f6d",
  "student_id": "student123",
  "course_id": "algebra101",
  "questions": [
    {
      "question_id": "q-7892",
      "course_idea_id": "equations_solving",
      "difficulty": 0.65,
      "purpose": "reinforcement",
      "estimated_time_seconds": 120
    },
    {
      "question_id": "q-4271",
      "course_idea_id": "polynomial_factoring",
      "difficulty": 0.45,
      "purpose": "assessment",
      "estimated_time_seconds": 90
    },
    {
      "question_id": "q-5130",
      "course_idea_id": "quadratic_equations",
      "difficulty": 0.75,
      "purpose": "stretch",
      "estimated_time_seconds": 180
    }
  ],
  "estimated_completion_time_minutes": 15,
  "focus_areas": ["polynomial_factoring", "quadratic_equations"],
  "recommendation_reasoning": "This quiz focuses on reinforcing equation solving skills while introducing more challenging quadratic concepts based on recent improvement in algebraic fundamentals."
}
```

## Integration

This model is part of the GP-ESS Learning Analytics Service. It integrates with:
- FastAPI for model serving
- Neo4j for storing student knowledge graphs
- MinIO for model persistence

## API Endpoints

The model is accessible through these API endpoints:

### Recommend Quiz
`POST /api/recommend-quiz`
Generates a personalized quiz recommendation for a student.

### Get Recommendations History
`GET /api/quiz-recommendations/{student_id}`
Retrieves past quiz recommendations for a student.

## Implementation Details

### Recommendation Process

1. **Student Profiling**:
   - Analyze past performance across course ideas
   - Calculate proficiency scores by topic
   - Identify knowledge gaps and strengths

2. **Question Selection**:
   - Select questions based on student proficiency level
   - Balance familiar and new concepts
   - Include a mix of difficulty levels with appropriate challenge

3. **Quiz Assembly**:
   - Arrange questions in logical sequence
   - Ensure appropriate length and estimated completion time
   - Balance question types and formats

4. **Recommendation Explanation**:
   - Generate human-readable explanation of recommendation
   - Highlight focus areas and expected learning outcomes
   - Provide rationale for difficulty level

## Performance Considerations

- Uses cached student profiles for faster recommendation generation
- Implements efficient sparse matrix operations for collaborative filtering
- Employs precomputed embeddings for question similarity calculations
- Supports batch processing for institutional-scale recommendations
