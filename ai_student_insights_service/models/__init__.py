"""
Models Package

Machine learning models for student insights and personalized recommendations.
"""

from .quiz_recommender import QuizRecommender
from .weakness_identifier import StudentWeaknessIdentifier

__all__ = [
    "QuizRecommender",
    "StudentWeaknessIdentifier"
]
