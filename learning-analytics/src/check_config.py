#!/usr/bin/env python3
"""
Test script to check configuration values
"""

import sys
import os
import importlib

# Add the current directory to the path
sys.path.append(os.path.dirname(os.path.abspath(__file__)))

# Helper function to format values for display
def format_value(value):
    if isinstance(value, str):
        return f"'{value}' (string)"
    elif isinstance(value, bool):
        return f"{value} (boolean)"
    elif isinstance(value, int):
        return f"{value} (integer)"
    elif isinstance(value, float):
        return f"{value} (float)"
    elif value is None:
        return "None"
    else:
        return f"{value} ({type(value).__name__})"

def check_configuration():
    """Check and display all configuration values"""
    print("Checking configuration values...")
    
    try:
        import config
        print("Successfully imported config module")
        
        # Get all variables from config
        config_vars = {k: v for k, v in vars(config).items() if not k.startswith('__')}
        
        # Print each configuration value
        print("\nConfiguration Values:")
        print("-" * 40)
        for key, value in sorted(config_vars.items()):
            print(f"{key}: {format_value(value)}")
        
        # Special checks
        print("\nSpecial Checks:")
        print("-" * 40)
        
        # Check MinIO configuration
        if hasattr(config, 'MINIO_USE_SSL'):
            print(f"MINIO_USE_SSL: {format_value(config.MINIO_USE_SSL)}")
            print(f"Type of MINIO_USE_SSL: {type(config.MINIO_USE_SSL)}")
            
            # Test conversion behavior
            if isinstance(config.MINIO_USE_SSL, str):
                print(f"MINIO_USE_SSL.lower() possible: {config.MINIO_USE_SSL.lower() == 'true'}")
            elif isinstance(config.MINIO_USE_SSL, bool):
                print(f"MINIO_USE_SSL is already a boolean: {config.MINIO_USE_SSL}")
        else:
            print("MINIO_USE_SSL: Not defined in configuration")
        
        # Check Neo4j configuration
        neo4j_uri = getattr(config, 'NEO4J_URI', None)
        neo4j_username = getattr(config, 'NEO4J_USERNAME', None)
        neo4j_password = getattr(config, 'NEO4J_PASSWORD', None)
        
        print(f"Neo4j URI: {neo4j_uri}")
        print(f"Neo4j credentials available: {neo4j_username is not None and neo4j_password is not None}")
        
        # Import key modules to check if they work
        print("\nModule Imports:")
        print("-" * 40)
        
        modules_to_check = [
            'neo4j',
            'pyspark',
            'loguru',
            'pandas',
            'sklearn.cluster',
            'minio',
            'kafka',
        ]
        
        for module_name in modules_to_check:
            try:
                module = importlib.import_module(module_name)
                version = getattr(module, '__version__', 'Unknown')
                print(f"{module_name}: Successfully imported (version: {version})")
            except ImportError as e:
                print(f"{module_name}: FAILED to import - {str(e)}")
            except Exception as e:
                print(f"{module_name}: Error checking - {str(e)}")
                
        print("\nConfiguration check complete")
        
    except ImportError:
        print("ERROR: Failed to import config module")
        print("Make sure the PYTHONPATH is set correctly")
        return False
    except Exception as e:
        print(f"ERROR: {str(e)}")
        return False
        
    return True

if __name__ == "__main__":
    sys.exit(0 if check_configuration() else 1)
