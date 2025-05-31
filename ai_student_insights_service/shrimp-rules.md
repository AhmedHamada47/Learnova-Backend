# AI Student Insights Service - Development Standards

## Project Overview

**Technology Stack:** FastAPI + ML Models + Multi-tenant Architecture
**Core Purpose:** Personalized educational insights through weakness identification and quiz recommendations
**External Services:** Neo4j, MinIO, Kafka, Spark, Redis
**Multi-language Support:** English (en) and Arabic (ar)

## ML Model Development Standards

### Model Class Structure
- **MUST** inherit from no base class but follow the pattern in `models/weakness_identifier.py`
- **MUST** implement these required methods:
  - `__init__()` with service client initialization
  - `fit()` for training with performance data
  - `save_model(tenant_id, version)` using MinioClient
  - `load_model(tenant_id, version)` from MinioClient
  - Core prediction/recommendation method
- **MUST** include `self.minio_client = MinioClient()` and `self.neo4j_client = Neo4jClient()` in `__init__()`
- **MUST** use loguru logger: `from loguru import logger`
- **MUST** include docstrings for all public methods
- **MUST** add `__all__ = ["YourModelClassName"]` at the end

### Model File Requirements
- **MUST** save models to `models/` directory
- **MUST** update `models/__init__.py` when adding new models
- **MUST** use descriptive filenames (e.g., `quiz_recommender.py`, not `model.py`)
- **MUST** include proper import statements for external dependencies

### Data Processing Standards
- **MUST** use pandas for data manipulation
- **MUST** use numpy for numerical operations
- **MUST** use sklearn for ML algorithms
- **MUST** handle missing data with appropriate fill strategies
- **MUST** validate minimum sample requirements before training

## API Endpoint Development Standards

### Endpoint File Structure
- **MUST** place endpoints in `api/endpoints/` directory
- **MUST** use descriptive filenames ending with `_endpoints.py`
- **MUST** create separate router with `router = APIRouter()`
- **MUST** import required dependencies at the top

### Required Endpoint Patterns
- **MUST** include these decorators for every endpoint:
  - `@track_request_metrics("METHOD", "/path")`
  - Response model decoration when applicable
- **MUST** include `language: str = Depends(get_language)` parameter
- **MUST** include `req: Request` parameter for service access
- **MUST** use try-except blocks with proper error logging

### Request/Response Models
- **MUST** create Pydantic models for all requests and responses
- **MUST** include Field descriptions and validation
- **MUST** provide schema_extra examples in Config class
- **MUST** use proper typing with Optional for optional fields

### Router Registration
- **MUST** register new routers in `main.py`:
```python
app.include_router(
    your_endpoints.router,
    prefix="/api/v1/your_prefix",
    tags=["your_tag"]
)
```

## Service Integration Standards

### Service Client Access
- **MUST** access service clients through request state:
  - `req.state.neo4j_client`
  - `req.state.minio_client` 
  - `req.state.kafka_consumer`
  - `req.state.spark_processor`
- **MUST NOT** instantiate service clients directly in endpoints
- **MUST** check client availability before use

### Error Handling
- **MUST** use try-except blocks in all endpoints
- **MUST** log errors with: `logger.error(f"Error description: {str(e)}")`
- **MUST** raise HTTPException with appropriate status codes
- **MUST** use translation for error messages when user-facing

## Translation Standards

### Mandatory Translation Updates
- **WHEN** adding new user-facing text **MUST** update both:
  - `api/translations/en/[category].json`
  - `api/translations/ar/[category].json`
- **MUST** use `$t:category.key` format in code
- **MUST** use `translate_dict()` function for response translation

### Translation File Organization
- **MUST** organize by logical categories (general, quiz, weakness, etc.)
- **MUST** use descriptive keys without abbreviations
- **MUST** maintain consistent key structure between languages

### Translation Usage
- **MUST** use `translate_dict(response_dict, language)` for all user responses
- **MUST** include `language: str = Depends(get_language)` in endpoints returning user text
- **MUST NOT** hardcode user-facing text in English

## Configuration Management

### Adding New Configuration
- **MUST** add new config classes to `config/config.py`
- **MUST** use Pydantic BaseSettings pattern
- **MUST** include env_prefix in Config class
- **MUST** add to main Settings class `__init__()` method
- **MUST** use environment variable validation where appropriate

### Configuration Access
- **MUST** import settings: `from config.config import settings`
- **MUST** access via dot notation: `settings.service.api_port`
- **MUST NOT** access environment variables directly

## File Coordination Requirements

### Multi-File Update Rules
- **WHEN** adding new endpoints **MUST** update:
  - Endpoint file in `api/endpoints/`
  - Router registration in `main.py`
  - Translation files in both `en/` and `ar/`
  - `__init__.py` if creating new modules

- **WHEN** adding new models **MUST** update:
  - Model file in `models/`
  - `models/__init__.py` for imports
  - Requirements if new dependencies added

- **WHEN** adding new services **MUST** update:
  - Service file in `services/`
  - `services/__init__.py`
  - Configuration in `config/config.py`
  - Service injection in `main.py`

## Import and Module Standards

### Import Organization
- **MUST** organize imports in this order:
  1. Standard library imports
  2. Third-party imports  
  3. Local application imports
- **MUST** use absolute imports for local modules
- **MUST** group related imports together

### __init__.py Requirements
- **MUST** update `__init__.py` when adding new classes/functions
- **MUST** use `__all__` list for explicit exports
- **MUST** maintain alphabetical order in import lists

## Logging and Monitoring Standards

### Logging Requirements
- **MUST** use loguru logger: `from loguru import logger`
- **MUST** log at appropriate levels:
  - `logger.info()` for normal operations
  - `logger.error()` for errors with full context
  - `logger.debug()` for debugging information
- **MUST** include relevant context in log messages

### Metrics Integration
- **MUST** use `@track_request_metrics()` decorator on all endpoints
- **MUST** call appropriate metric increment functions
- **MUST NOT** create custom metric names without coordination

## Testing Standards

### Test File Organization
- **MUST** place tests in `tests/` directory
- **MUST** mirror source structure in test organization
- **MUST** use descriptive test function names

### Required Test Coverage
- **MUST** test all public methods of new models
- **MUST** test all endpoint success and failure cases  
- **MUST** test translation functionality for new text
- **MUST** mock external service dependencies

## Docker and Deployment Standards

### Container Requirements
- **MUST** update `requirements.txt` for new dependencies
- **MUST** maintain version pinning for stability
- **MUST** test locally before deployment

### Environment Configuration
- **MUST** add new environment variables to `.env.example`
- **MUST** document required vs optional configuration
- **MUST** provide sensible defaults where possible

## Prohibited Actions

### Architecture Violations
- **MUST NOT** break multi-tenant isolation
- **MUST NOT** hardcode tenant-specific values
- **MUST NOT** bypass service client injection pattern
- **MUST NOT** access database directly without proper clients

### Code Quality Violations
- **MUST NOT** commit code without proper error handling
- **MUST NOT** leave debug print statements in production code
- **MUST NOT** ignore translation requirements for user-facing text
- **MUST NOT** create circular imports between modules

### Data Handling Violations
- **MUST NOT** store sensitive data in logs
- **MUST NOT** bypass data validation in endpoints
- **MUST NOT** ignore minimum sample size requirements for ML models
- **MUST NOT** modify shared model state across requests

### Security Violations
- **MUST NOT** expose internal service details in API responses
- **MUST NOT** skip input validation on user data
- **MUST NOT** log sensitive user information
- **MUST NOT** use hardcoded credentials or secrets

## Development Workflow Standards

### Code Quality Checks
- **MUST** ensure all imports resolve correctly
- **MUST** verify translation completeness before committing
- **MUST** test endpoint functionality with proper request/response flow
- **MUST** validate configuration changes don't break startup

### Debugging Guidelines
- **MUST** use logger instead of print statements
- **MUST** check service client availability before use
- **MUST** verify translation keys exist before using
- **MUST** validate data types match Pydantic model expectations
