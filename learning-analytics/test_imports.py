
try:
    from src.api_service import app
    print("API service imports successfully!")
except Exception as e:
    print(f"Error importing API service: {e}")

try:
    from src.main import ETLPipeline
    print("ETL pipeline imports successfully!")
except Exception as e:
    print(f"Error importing ETL pipeline: {e}")

try:
    from src.models.weakness_identifier import StudentWeaknessIdentifier
    print("Weakness identifier model imports successfully!")
except Exception as e:
    print(f"Error importing weakness identifier: {e}")
