from fastapi import Request, Response
from starlette.middleware.base import BaseHTTPMiddleware
from starlette.types import ASGIApp
from typing import Callable, Dict, Any, List
import json
from loguru import logger
from translation_service import translation_service

class LanguageMiddleware(BaseHTTPMiddleware):
    """Middleware to handle language detection and message translation"""
    
    def __init__(self, app: ASGIApp):
        """
        Initialize the language middleware
        
        Args:
            app: The ASGI application
        """
        super().__init__(app)
        self.available_languages = translation_service.get_languages()
        self.default_language = "en"
        logger.info(f"Language middleware initialized with languages: {', '.join(self.available_languages)}")
    
    async def dispatch(self, request: Request, call_next: Callable) -> Response:
        """
        Process the request and response
        
        Args:
            request: The incoming request
            call_next: The next middleware/handler in the chain
            
        Returns:
            The response
        """
        # Detect language preference from Accept-Language header
        language = self._get_preferred_language(request)
        
        # Add language to request state for use in endpoint handlers
        request.state.language = language
        
        # Process the request
        response = await call_next(request)
        
        # Only process JSON responses
        if response.headers.get("content-type") == "application/json":
            # Get the response body
            response_body = [chunk async for chunk in response.body_iterator]
            response.body_iterator = None  # Reset the iterator
            
            # Decode and parse the JSON
            response_text = response_body[0].decode()
            try:
                response_data = json.loads(response_text)
                
                # Translate any messages in the response
                translated_data = self._translate_response(response_data, language)
                
                # Update the response
                modified_body = json.dumps(translated_data).encode()
                
                # Create new response with the same status code and headers
                new_response = Response(
                    content=modified_body,
                    status_code=response.status_code,
                    headers=dict(response.headers),
                    media_type=response.media_type
                )
                return new_response
                
            except json.JSONDecodeError:
                # If it's not valid JSON, return the original response
                pass
                
            # If we get here, return the original response
            new_body = b"".join(response_body)
            return Response(
                content=new_body,
                status_code=response.status_code,
                headers=dict(response.headers),
                media_type=response.media_type
            )
            
        return response
    
    def _get_preferred_language(self, request: Request) -> str:
        """
        Detect the preferred language from the Accept-Language header
        
        Args:
            request: The incoming request
            
        Returns:
            The preferred language code
        """
        accept_language = request.headers.get("accept-language", "")
        
        if not accept_language:
            return self.default_language
            
        # Parse the Accept-Language header
        # Format: language-tag;q=quality-value,language-tag;q=quality-value,...
        languages = []
        
        for lang_range in accept_language.split(","):
            parts = lang_range.strip().split(";q=")
            
            if len(parts) == 1:
                # No q-value, default to 1.0
                lang = parts[0].strip()
                q = 1.0
            else:
                lang = parts[0].strip()
                try:
                    q = float(parts[1])
                except ValueError:
                    q = 0.0
                    
            # Extract the language code (before the hyphen if present)
            lang_code = lang.split("-")[0].lower()
            languages.append((lang_code, q))
            
        # Sort by q-value (descending)
        languages.sort(key=lambda x: x[1], reverse=True)
        
        # Find the first available language
        for lang_code, _ in languages:
            if lang_code in self.available_languages:
                return lang_code
                
        # If no match, return the default language
        return self.default_language
    
    def _translate_response(self, data: Dict[str, Any], language: str) -> Dict[str, Any]:
        """
        Recursively translate messages in the response
        
        Args:
            data: The response data
            language: The language code
            
        Returns:
            The translated response data
        """
        # Handle dict
        if isinstance(data, dict):
            # Check if this is a translatable message object
            if "message" in data and isinstance(data["message"], str):
                # Try to translate the message if it looks like a translation key
                if "." in data["message"] and not data["message"].startswith("http"):
                    data["message"] = translation_service.translate(data["message"], language)
                    
            # If there's a "description" field, try to translate it as well
            if "description" in data and isinstance(data["description"], str):
                if "." in data["description"] and not data["description"].startswith("http"):
                    data["description"] = translation_service.translate(data["description"], language)
                    
            # Process recommendations if present (common in our application)
            if "recommendations" in data and isinstance(data["recommendations"], list):
                for i, rec in enumerate(data["recommendations"]):
                    if isinstance(rec, str) and "." in rec and not rec.startswith("http"):
                        data["recommendations"][i] = translation_service.translate(rec, language)
            
            # Recursively process nested dictionaries
            for key, value in data.items():
                if isinstance(value, (dict, list)):
                    data[key] = self._translate_response(value, language)
                    
            return data
            
        # Handle list
        elif isinstance(data, list):
            return [self._translate_response(item, language) for item in data]
            
        # Return other types as is
        return data
