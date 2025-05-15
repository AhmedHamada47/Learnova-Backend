import time
import signal
import sys
from loguru import logger

from kafka_consumer import DebeziumKafkaConsumer
from spark_processor import SparkProcessor
from neo4j_writer import Neo4jWriter
from minio_client import MinioClient

# Configure logger
logger.remove()
logger.add(sys.stderr, level="INFO")
logger.add("etl_service.log", rotation="100 MB", level="DEBUG")

# Global flag for graceful shutdown
running = True

def signal_handler(sig, frame):
    """Handle shutdown signals"""
    global running
    logger.info("Shutdown signal received, closing connections...")
    running = False

class ETLPipeline:
    """Main ETL pipeline class"""
    
    def __init__(self):
        self.kafka_consumer = None
        self.spark_processor = None
        self.neo4j_writer = None
        self.minio_client = None
        
    def initialize(self):
        """Initialize components"""
        logger.info("Initializing ETL pipeline components...")
        
        try:
            # Initialize Neo4j connection (required)
            self.neo4j_writer = Neo4jWriter()
            logger.info("Neo4j connection initialized")
            
            # Initialize Spark processor (required)
            self.spark_processor = SparkProcessor()
            logger.info("Spark processor initialized")
            
            # Initialize MinIO client (optional)
            # Wrap this in a try-except block so failure here doesn't stop the pipeline
            try:
                self.minio_client = MinioClient()
                logger.info("MinIO client initialized")
            except Exception as e:
                logger.warning(f"Failed to initialize MinIO client, continuing without it: {str(e)}")
                # Don't propagate the exception - we can run without MinIO
            
            # Initialize Kafka consumer (required)
            self.kafka_consumer = DebeziumKafkaConsumer()
            logger.info("Kafka consumer initialized")
            
            logger.info("All required components initialized successfully")
            return True
            
        except Exception as e:
            logger.error(f"Failed to initialize ETL pipeline: {str(e)}")
            return False
            
    def process_message(self, message):
        """Process a single message"""
        try:
            self.spark_processor.process_message(message)
        except Exception as e:
            logger.error(f"Error processing message: {str(e)}")
    
    def run(self):
        """Run the ETL pipeline"""
        logger.info("Starting ETL pipeline")
        
        if not self.initialize():
            logger.error("Failed to initialize pipeline, exiting")
            return
        
        try:
            # Start consuming messages
            self.kafka_consumer.consume_messages(self.process_message)
            
            # This will loop until a signal is received
            # The actual message processing happens in the consume_messages method
            
        except KeyboardInterrupt:
            logger.info("Pipeline interrupted, shutting down")
        except Exception as e:
            logger.error(f"Error in pipeline: {str(e)}")
        finally:
            self.shutdown()
    
    def shutdown(self):
        """Shutdown all components"""
        logger.info("Shutting down ETL pipeline")
        
        # Close Neo4j connection
        if self.neo4j_writer:
            try:
                self.neo4j_writer.close()
            except Exception as e:
                logger.error(f"Error closing Neo4j connection: {str(e)}")
        
        # Stop Spark session
        if self.spark_processor and hasattr(self.spark_processor, 'spark') and self.spark_processor.spark:
            try:
                self.spark_processor.spark.stop()
            except Exception as e:
                logger.error(f"Error stopping Spark session: {str(e)}")
        
        logger.info("ETL pipeline shutdown complete")

def main():
    """Main entry point"""
    # Only register signal handlers if this is the main process
    if __name__ == "__main__":
        # Register signal handlers for graceful shutdown
        signal.signal(signal.SIGINT, signal_handler)
        signal.signal(signal.SIGTERM, signal_handler)
    
    # Create and run the pipeline
    pipeline = ETLPipeline()
    
    # Run with retry logic
    retry_count = 0
    max_retries = 5
    retry_delay = 10  # seconds
    
    while running and retry_count < max_retries:
        try:
            pipeline.run()
            # If we get here without an exception, break the loop
            break
        except Exception as e:
            retry_count += 1
            logger.error(f"Pipeline failed with error: {str(e)}")
            logger.info(f"Retrying in {retry_delay} seconds (attempt {retry_count}/{max_retries})")
            time.sleep(retry_delay)
            # Increase retry delay for next attempt
            retry_delay *= 2
    
    logger.info("ETL service exiting")

if __name__ == "__main__":
    main()
