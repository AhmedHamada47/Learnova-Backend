#!/usr/bin/env python3
"""
Test script to verify imports are working correctly
"""

import os
import sys
import importlib

def print_module_info(module_name):
    """Try to import a module and print its location"""
    try:
        module = importlib.import_module(module_name)
        print(f"Successfully imported {module_name} from {module.__file__}")
        return True
    except ImportError as e:
        print(f"Failed to import {module_name}: {e}")
        return False

def main():
    """Test various imports"""
    print("\nPython environment information:")
    print(f"Python version: {sys.version}")
    print(f"Executable: {sys.executable}")
    print(f"Current directory: {os.getcwd()}")
    print(f"PYTHONPATH: {os.environ.get('PYTHONPATH', 'Not set')}")
    
    print("\nSystem path:")
    for i, path in enumerate(sys.path):
        print(f"{i}: {path}")
    
    print("\nTesting imports:")
    modules_to_test = [
        "config",
        "neo4j_writer",
        "spark_processor",
        "kafka_consumer",
        "minio_client",
        "models.weakness_identifier"
    ]
    
    for module_name in modules_to_test:
        print_module_info(module_name)
    
    # Add current directory to path and try again if any failed
    sys.path.append(os.path.dirname(os.path.abspath(__file__)))
    
    print("\nAdded current directory to path. Testing imports again:")
    for module_name in modules_to_test:
        if not print_module_info(module_name):
            print(f"Still failed to import {module_name} after adding directory to path")
    
    print("\nTest complete")

if __name__ == "__main__":
    main()
