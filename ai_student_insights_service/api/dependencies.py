"""
API Dependencies

Shared dependencies for API endpoints to avoid circular imports.
"""

from typing import Optional
from fastapi import Header

from utils.translation import parse_accept_language


async def get_language(accept_language: Optional[str] = Header(None)) -> str:
    """Get preferred language from Accept-Language header"""
    return parse_accept_language(accept_language or "")
