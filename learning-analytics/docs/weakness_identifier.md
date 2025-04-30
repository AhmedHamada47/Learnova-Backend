# Student Weakness Identifier

A machine learning model that identifies patterns of student weaknesses across educational concepts.

## Overview

The Student Weakness Identifier uses unsupervised learning to group students with similar performance patterns and identify concepts they struggle with, providing actionable insights for educators.

## Technical Details

- **Algorithm**: Agglomerative Hierarchical Clustering with Ward linkage
- **Feature Engineering**:
    - Accuracy (correct_answers/total_answers)
    - Normalized response time
- **Preprocessing**: StandardScaler, PCA for dimensionality reduction
- **Optimal Clustering**: Automatic selection using silhouette scores
- **Incremental Learning**: Supports model updates without full retraining

## Requirements

- Python 3.8+
- NumPy
- pandas
- scikit-learn
- loguru

## Usage

```python
from models.weakness_identifier import StudentWeaknessIdentifier

# Initialize the model
model = StudentWeaknessIdentifier(n_clusters=3, linkage='ward', min_samples=5)

# Train the model
model.fit(performance_data)

# Identify weakness patterns
patterns = model.identify_weaknesses(performance_data)

# Update with new data (incremental learning)
model.update(new_data)
```

## Input Data Format

The model expects a DataFrame with the following columns:
- `student_id`: Unique identifier for each student
- `course_idea_id`: Identifier for the educational concept
- `course_idea_name`: Name of the educational concept
- `correct_answers`: Number of correct answers for this concept
- `total_answers`: Total number of answers for this concept
- `avg_time_taken`: Average time taken to answer questions (in seconds)

## Example Output

```json
{
  "pattern_id": "wp-2-a7b3c9d8",
  "cluster": 2,
  "student_ids": [1005, 1042, 1078, 1091, 1103, 1129],
  "student_count": 6,
  "weak_course_ideas": ["algebra_fractions", "equations_solving"],
  "weak_features": [
    {
      "course_idea_id": "algebra_fractions",
      "course_idea_name": "Fractions in Algebra",
      "feature_type": "accuracy",
      "weakness_score": -0.42
    },
    {
      "course_idea_id": "equations_solving",
      "course_idea_name": "Solving Linear Equations",
      "feature_type": "time",
      "weakness_score": -0.31
    }
  ],
  "severity": 7,
  "description": "Group of 6 students showing moderate difficulties with the concepts: Fractions in Algebra and Solving Linear Equations",
  "recommendations": [
    "Review these concepts in upcoming classes with additional examples",
    "Assign additional practice exercises for these specific areas",
    "Form study groups focusing on these specific concepts",
    "Focus on both concept understanding and procedure efficiency"
  ],
  "flagged": false
}
```

## Integration

This model is part of the GP-ESS Learning Analytics Service. It integrates with:
- FastAPI for model serving
- Neo4j for storing relationships and patterns
- MinIO for model persistence
- Spark for distributed data processing
