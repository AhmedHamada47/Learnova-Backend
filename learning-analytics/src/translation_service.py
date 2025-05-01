import json
import os
import re
from typing import Dict, Any, Optional
from loguru import logger

class TranslationService:
    """Service for handling translations across different languages"""
    
    def __init__(self, translations_dir: str = None):
        """
        Initialize the translation service
        
        Args:
            translations_dir: Directory containing translation JSON files
        """
        if translations_dir is None:
            # Default to the 'translations' directory in the same folder as this file
            current_dir = os.path.dirname(os.path.abspath(__file__))
            translations_dir = os.path.join(current_dir, 'translations')
            
        self.translations_dir = translations_dir
        self.translations: Dict[str, Dict[str, Any]] = {}
        self.default_language = "en"
        
        # Load all available translations
        self._load_translations()
    
    def _load_translations(self):
        """Load all translation files from the translations directory"""
        try:
            # Get all JSON files in the translations directory
            for filename in os.listdir(self.translations_dir):
                if filename.endswith('.json'):
                    language_code = filename[:-5]  # Remove .json extension
                    file_path = os.path.join(self.translations_dir, filename)
                    
                    with open(file_path, 'r', encoding='utf-8') as f:
                        self.translations[language_code] = json.load(f)
                    
                    logger.info(f"Loaded translations for language: {language_code}")
            
            # Ensure we have at least the default language
            if self.default_language not in self.translations:
                logger.warning(f"Default language '{self.default_language}' translations not found")
                
        except Exception as e:
            logger.error(f"Error loading translations: {str(e)}")
            # Create an empty translations dict for the default language if needed
            if self.default_language not in self.translations:
                self.translations[self.default_language] = {}
    
    def get_languages(self) -> list:
        """Get list of available languages"""
        return list(self.translations.keys())
    
    def _get_nested_value(self, data: Dict[str, Any], key_path: str) -> Any:
        """
        Get a nested value from a dictionary using dot notation
        
        Args:
            data: The dictionary to search in
            key_path: The path to the value, e.g. "quiz.recommendation.title"
            
        Returns:
            The value if found, or None
        """
        keys = key_path.split('.')
        value = data
        
        for key in keys:
            if isinstance(value, dict) and key in value:
                value = value[key]
            else:
                return None
                
        return value
    
    def translate(self, key: str, language: str, params: Dict[str, Any] = None) -> str:
        """
        Translate a key to the specified language with optional parameter substitution
        
        Args:
            key: The translation key (dot notation for nested keys)
            language: The language code (e.g., 'en', 'ar')
            params: Optional parameters to substitute in the translation
            
        Returns:
            The translated string, or the key itself if not found
        """
        # Default to English if the requested language is not available
        if language not in self.translations:
            language = self.default_language
            
        # Get the translation
        translation = self._get_nested_value(self.translations[language], key)
        
        # If not found in the requested language, try default language
        if translation is None and language != self.default_language:
            translation = self._get_nested_value(self.translations[self.default_language], key)
            
        # If still not found, return the key itself
        if translation is None:
            return key
            
        # Handle parameter substitution if provided
        if params:
            # Find all {param} in the translation
            pattern = r"\{([^}]+)\}"
            matches = re.findall(pattern, translation)
            
            # Replace each match with the corresponding parameter value
            for match in matches:
                if match in params:
                    placeholder = "{" + match + "}"
                    translation = translation.replace(placeholder, str(params[match]))
                    
        return translation

# Create a singleton instance
translation_service = TranslationService()
