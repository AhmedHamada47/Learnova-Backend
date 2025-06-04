"""
Kafka Consumer Service for CDC Data Ingestion
"""

import json
from typing import Dict, List, Optional, Callable, Any
from kafka import KafkaConsumer
from kafka.errors import NoBrokersAvailable, KafkaError
from loguru import logger
import time
import threading
from datetime import datetime

from config.config import settings


class DebeziumKafkaConsumer:
    """Consumes CDC data from Kafka topics populated by Debezium"""
    
    def __init__(self):
        self.consumer: Optional[KafkaConsumer] = None
        self.running = False
        self.consumer_thread: Optional[threading.Thread] = None
        self.callbacks: Dict[str, List[Callable]] = {}
        self.initialize_consumer()
        
    def initialize_consumer(self):
        """Initialize the Kafka consumer with retry logic"""
        max_retries = 5
        retry_delay = 5
        
        for attempt in range(max_retries):
            try:
                # Get topics to subscribe to
                topics = settings.get_kafka_topics()
                
                logger.info(f"Attempting to subscribe to {len(topics)} topics")
                logger.debug(f"Topics: {topics[:5]}...")  # Show first 5 topics
                
                self.consumer = KafkaConsumer(
                    *topics,
                    bootstrap_servers=settings.kafka.bootstrap_servers,
                    group_id=settings.kafka.consumer_group,
                    auto_offset_reset=settings.kafka.auto_offset_reset,
                    max_poll_records=settings.kafka.max_poll_records,
                    value_deserializer=lambda x: json.loads(x.decode('utf-8')) if x else None,
                    enable_auto_commit=True,
                    session_timeout_ms=30000,
                    heartbeat_interval_ms=10000,
                    consumer_timeout_ms=1000
                )
                
                logger.info("Kafka consumer initialized successfully")
                return
                
            except NoBrokersAvailable:
                logger.error(f"No Kafka brokers available. Attempt {attempt + 1}/{max_retries}")
                if attempt < max_retries - 1:
                    time.sleep(retry_delay)
                else:
                    raise
                    
            except Exception as e:
                logger.error(f"Failed to initialize Kafka consumer: {str(e)}")
                if attempt < max_retries - 1:
                    time.sleep(retry_delay)
                else:
                    raise
    
    def register_callback(self, table_name: str, callback: Callable):
        """Register a callback for a specific table"""
        if table_name not in self.callbacks:
            self.callbacks[table_name] = []
        self.callbacks[table_name].append(callback)
        logger.info(f"Registered callback for table: {table_name}")
    
    def _extract_cdc_data(self, message_value: Dict[str, Any]) -> Optional[Dict[str, Any]]:
        """Extract data from Debezium CDC message format"""
        if not message_value:
            return None
        
        # Handle Debezium message format
        if isinstance(message_value, dict):
            # Extract payload from Debezium envelope
            if 'payload' in message_value:
                payload = message_value['payload']
                
                # Check if this is a standard Debezium envelope with 'after'/'before' fields
                if 'after' in payload or 'before' in payload or 'op' in payload:
                    # Standard Debezium CDC envelope format
                    # Extract operation type
                    op = payload.get('op')  # c=create, u=update, d=delete, r=read
                    
                    # Extract the actual data
                    if op in ['c', 'r']:  # Create or Read (snapshot)
                        data = payload.get('after', {})
                    elif op == 'u':  # Update
                        data = payload.get('after', {})
                        data['_before'] = payload.get('before', {})
                    elif op == 'd':  # Delete
                        data = payload.get('before', {})
                    else:
                        data = {}
                    
                    # Add metadata
                    data['_op'] = op
                    data['_source'] = payload.get('source', {})
                    data['_ts_ms'] = payload.get('ts_ms')
                else:
                    # Direct payload format - data is directly in payload
                    logger.debug(f"Processing direct payload format for topic with payload keys: {list(payload.keys())}")
                    data = payload.copy()
                    # Add default operation type for direct payload
                    data['_op'] = 'c'  # Assume create/insert operation
                    data['_source'] = {}
                    data['_ts_ms'] = None
                    logger.debug(f"Extracted data keys: {list(data.keys())}")
                
                return data
            else:
                # Non-Debezium format, return as is
                return message_value
        
        return None
    
    def _parse_topic_info(self, topic: str) -> Dict[str, str]:
        """Parse tenant ID and table name from topic"""
        # Expected format: tenant{tenant_id}.public.{table_name}
        parts = topic.split('.')
        
        if len(parts) != 3:
            logger.warning(f"Unexpected topic format: {topic}")
            return {"tenant_id": "unknown", "table": "unknown"}
        
        tenant_prefix, schema, table = parts
        tenant_id = tenant_prefix.replace('tenant', '')
        
        return {
            "tenant_id": tenant_id,
            "schema": schema,
            "table": table
        }
    
    def consume_messages(self, process_all: bool = True):
        """
        Consume messages from Kafka topics
        
        Args:
            process_all: If True, process with general callback. If False, only use registered callbacks.
        """
        logger.info("Starting to consume messages...")
        self.running = True
        
        try:
            while self.running:
                try:
                    # Poll for messages
                    message_batch = self.consumer.poll(timeout_ms=1000)
                    
                    if not message_batch:
                        continue
                    
                    for topic_partition, messages in message_batch.items():
                        for message in messages:
                            try:
                                # Extract topic info
                                topic_info = self._parse_topic_info(message.topic)
                                
                                # Extract CDC data
                                data = self._extract_cdc_data(message.value)
                                
                                # Debug: Log message processing
                                logger.debug(f"Processing message from topic {message.topic}, offset {message.offset}")
                                
                                if not data:
                                    logger.debug(f"Empty data from topic {message.topic}")
                                    continue
                                
                                # Add metadata
                                data['_tenant_id'] = topic_info['tenant_id']
                                data['_table'] = topic_info['table']
                                data['_kafka_offset'] = message.offset
                                data['_kafka_partition'] = message.partition
                                data['_kafka_timestamp'] = message.timestamp
                                
                                # Process with callbacks
                                table_name = topic_info['table']
                                
                                # Call table-specific callbacks
                                if table_name in self.callbacks:
                                    for callback in self.callbacks[table_name]:
                                        try:
                                            callback(data)
                                        except Exception as e:
                                            logger.error(f"Error in callback for {table_name}: {str(e)}")
                                
                                # Call general callback if registered
                                if process_all and '_all' in self.callbacks:
                                    for callback in self.callbacks['_all']:
                                        try:
                                            callback(data)
                                        except Exception as e:
                                            logger.error(f"Error in general callback: {str(e)}")
                                
                                # Log progress periodically
                                if message.offset % 100 == 0:
                                    logger.debug(
                                        f"Processed {message.offset} messages from "
                                        f"{message.topic} partition {message.partition}"
                                    )
                                
                            except Exception as e:
                                logger.error(f"Error processing message: {str(e)}")
                                logger.error(f"Message value: {message.value}")
                                
                except KafkaError as e:
                    logger.error(f"Kafka error: {str(e)}")
                    if not self.running:
                        break
                    time.sleep(1)
                    
                except Exception as e:
                    logger.error(f"Unexpected error consuming messages: {str(e)}")
                    if not self.running:
                        break
                    time.sleep(1)
                    
        except Exception as e:
            logger.error(f"Fatal error in message consumption: {str(e)}")
            raise
        finally:
            self.stop()
    
    def start_async(self, process_all: bool = True):
        """Start consuming messages in a background thread"""
        if self.consumer_thread and self.consumer_thread.is_alive():
            logger.warning("Consumer thread is already running")
            return
        
        self.consumer_thread = threading.Thread(
            target=self.consume_messages,
            args=(process_all,),
            daemon=True
        )
        self.consumer_thread.start()
        logger.info("Started Kafka consumer in background thread")
    
    def stop(self):
        """Stop consuming messages and clean up resources"""
        logger.info("Stopping Kafka consumer...")
        self.running = False
        
        if self.consumer_thread:
            self.consumer_thread.join(timeout=5)
        
        if self.consumer:
            try:
                self.consumer.close()
                logger.info("Kafka consumer closed successfully")
            except Exception as e:
                logger.error(f"Error closing Kafka consumer: {str(e)}")
    
    def get_consumer_lag(self) -> Dict[str, int]:
        """Get consumer lag for all partitions"""
        lag_info = {}
        
        try:
            # Get assigned partitions
            partitions = self.consumer.assignment()
            
            for partition in partitions:
                # Get committed offset
                committed = self.consumer.committed(partition)
                
                # Get latest offset
                self.consumer.seek_to_end(partition)
                latest = self.consumer.position(partition)
                
                # Calculate lag
                if committed and latest:
                    lag = latest - committed
                    lag_info[f"{partition.topic}-{partition.partition}"] = lag
                
                # Seek back to committed offset
                if committed:
                    self.consumer.seek(partition, committed)
                    
        except Exception as e:
            logger.error(f"Error calculating consumer lag: {str(e)}")
            
        return lag_info
    
    def reset_offset(self, topic: str, partition: int, offset: int):
        """Reset offset for a specific topic partition"""
        try:
            from kafka import TopicPartition
            tp = TopicPartition(topic, partition)
            self.consumer.seek(tp, offset)
            logger.info(f"Reset offset for {topic}-{partition} to {offset}")
        except Exception as e:
            logger.error(f"Error resetting offset: {str(e)}")
            raise


# Export the consumer class
__all__ = ["DebeziumKafkaConsumer"]
