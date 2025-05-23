import sys
import os
sys.path.append('/app/src')

from spark_processor import SparkProcessor
from loguru import logger

def run_batch_processing():
    """Run batch processing manually"""
    try:
        processor = SparkProcessor()
        print("Starting manual batch processing...")
        processor.process_batch()
        print("Batch processing completed")
        
        # Also try updating features and identifying weaknesses
        print("Updating features...")
        processor.update_features()
        print("Features updated")
        
        print("Identifying weaknesses...")
        processor.identify_weaknesses()
        print("Weakness identification completed")
        
    except Exception as e:
        print(f"Error during batch processing: {str(e)}")
        import traceback
        traceback.print_exc()

if __name__ == "__main__":
    run_batch_processing()
