"""
Translation Service for Dynamic Language Support

Supports Arabic and English with capability to add more languages dynamically.
"""

import json
import os
from typing import Dict, List, Optional, Any
from pathlib import Path
from loguru import logger
import re

from config.config import settings


class TranslationService:
    """
    Handles translations for multilingual support
    """
    
    def __init__(self):
        self.translations: Dict[str, Dict[str, Any]] = {}
        self.default_language = settings.service.default_language
        self.supported_languages = settings.service.supported_languages
        self.translations_path = Path(__file__).parent.parent / "api" / "translations"
        self.load_translations()
    
    def load_translations(self):
        """Load all translation files"""
        for lang in self.supported_languages:
            lang_path = self.translations_path / lang
            if not lang_path.exists():
                logger.warning(f"Translation directory not found for language: {lang}")
                continue
            
            self.translations[lang] = {}
            
            # Load all JSON files in the language directory
            for json_file in lang_path.glob("*.json"):
                try:
                    with open(json_file, 'r', encoding='utf-8') as f:
                        module_name = json_file.stem
                        self.translations[lang][module_name] = json.load(f)
                        logger.debug(f"Loaded translations for {lang}/{module_name}")
                except Exception as e:
                    logger.error(f"Error loading translation file {json_file}: {str(e)}")
    
    def get_translation(self, key: str, language: str = None, **kwargs) -> str:
        """
        Get translation for a key
        
        Args:
            key: Translation key (e.g., "weakness.title")
            language: Language code (e.g., "en", "ar")
            **kwargs: Variables to interpolate in the translation
            
        Returns:
            Translated string
        """
        if language is None:
            language = self.default_language
        
        # Ensure language is supported
        if language not in self.supported_languages:
            logger.warning(f"Unsupported language: {language}, falling back to {self.default_language}")
            language = self.default_language
        
        # Parse the key (module.key format)
        parts = key.split('.', 1)
        if len(parts) != 2:
            logger.warning(f"Invalid translation key format: {key}")
            return key
        
        module, key_name = parts
        
        # Get translation
        try:
            translation = self.translations.get(language, {}).get(module, {}).get(key_name, None)
            
            # Fallback to default language if not found
            if translation is None and language != self.default_language:
                translation = self.translations.get(self.default_language, {}).get(module, {}).get(key_name, None)
            
            # If still not found, return the key
            if translation is None:
                logger.warning(f"Translation not found for key: {key}")
                return key
            
            # Interpolate variables
            if kwargs:
                try:
                    # Replace {variable} with actual values
                    for var, value in kwargs.items():
                        translation = translation.replace(f"{{{var}}}", str(value))
                except Exception as e:
                    logger.error(f"Error interpolating variables in translation: {str(e)}")
            
            return translation
            
        except Exception as e:
            logger.error(f"Error getting translation for key {key}: {str(e)}")
            return key
    
    def parse_accept_language(self, accept_language_header: str) -> str:
        """
        Parse Accept-Language header to determine preferred language
        
        Args:
            accept_language_header: The Accept-Language header value
            
        Returns:
            Preferred language code
        """
        if not accept_language_header:
            return self.default_language
        
        # Parse the header (e.g., "en-US,en;q=0.9,ar;q=0.8")
        languages = []
        for lang_spec in accept_language_header.split(','):
            parts = lang_spec.strip().split(';')
            lang = parts[0].strip()
            
            # Extract quality factor
            quality = 1.0
            if len(parts) > 1:
                for part in parts[1:]:
                    if part.strip().startswith('q='):
                        try:
                            quality = float(part.strip()[2:])
                        except ValueError:
                            quality = 1.0
            
            # Extract language code (e.g., "en" from "en-US")
            lang_code = lang.split('-')[0].lower()
            
            languages.append((lang_code, quality))
        
        # Sort by quality (descending)
        languages.sort(key=lambda x: x[1], reverse=True)
        
        # Find first supported language
        for lang_code, _ in languages:
            if lang_code in self.supported_languages:
                return lang_code
        
        return self.default_language
    
    def add_language(self, language_code: str, translations: Dict[str, Dict[str, str]]):
        """
        Add a new language dynamically
        
        Args:
            language_code: Language code (e.g., "fr")
            translations: Dictionary of translations by module
        """
        if language_code not in self.supported_languages:
            self.supported_languages.append(language_code)
            logger.info(f"Added new language: {language_code}")
        
        # Create directory if it doesn't exist
        lang_path = self.translations_path / language_code
        lang_path.mkdir(exist_ok=True)
        
        # Save translations
        self.translations[language_code] = translations
        
        # Write to files
        for module, module_translations in translations.items():
            file_path = lang_path / f"{module}.json"
            try:
                with open(file_path, 'w', encoding='utf-8') as f:
                    json.dump(module_translations, f, ensure_ascii=False, indent=2)
                logger.info(f"Saved translations for {language_code}/{module}")
            except Exception as e:
                logger.error(f"Error saving translations for {language_code}/{module}: {str(e)}")
    
    def get_available_languages(self) -> List[Dict[str, str]]:
        """
        Get list of available languages
        
        Returns:
            List of language dictionaries with code and name
        """
        languages = []
        
        # Language names (should be in a config file)
        language_names = {
            'en': 'English',
            'ar': 'العربية',
            'fr': 'Français',
            'es': 'Español',
            'de': 'Deutsch'
        }
        
        for lang in self.supported_languages:
            languages.append({
                'code': lang,
                'name': language_names.get(lang, lang.upper()),
                'is_rtl': lang in ['ar', 'he', 'fa', 'ur']
            })
        
        return languages
    
    def translate_dict(self, data: Dict[str, Any], language: str = None) -> Dict[str, Any]:
        """
        Translate all translatable strings in a dictionary
        
        Args:
            data: Dictionary containing translation keys
            language: Target language
            
        Returns:
            Dictionary with translated values
        """
        if language is None:
            language = self.default_language
        
        translated = {}
        
        for key, value in data.items():
            if isinstance(value, str) and value.startswith('$t:'):
                # This is a translation key
                trans_key = value[3:]  # Remove '$t:' prefix
                translated[key] = self.get_translation(trans_key, language)
            elif isinstance(value, dict):
                # Recursively translate nested dictionaries
                translated[key] = self.translate_dict(value, language)
            elif isinstance(value, list):
                # Handle lists
                translated[key] = [
                    self.translate_dict(item, language) if isinstance(item, dict) else item
                    for item in value
                ]
            else:
                # Keep as is
                translated[key] = value
        
        return translated


# Create singleton instance
translation_service = TranslationService()

# Export functions
def get_translation(key: str, language: str = None, **kwargs) -> str:
    """Get translation for a key"""
    return translation_service.get_translation(key, language, **kwargs)

def parse_accept_language(header: str) -> str:
    """Parse Accept-Language header"""
    return translation_service.parse_accept_language(header)

def translate_dict(data: Dict[str, Any], language: str = None) -> Dict[str, Any]:
    """Translate dictionary"""
    return translation_service.translate_dict(data, language)

def add_language(language_code: str, translations: Dict[str, Dict[str, str]]):
    """Add new language"""
    translation_service.add_language(language_code, translations)

def get_available_languages() -> List[Dict[str, str]]:
    """Get available languages"""
    return translation_service.get_available_languages()


# Export all functions and the service
__all__ = [
    "TranslationService",
    "translation_service",
    "get_translation",
    "parse_accept_language",
    "translate_dict",
    "add_language",
    "get_available_languages"
]
