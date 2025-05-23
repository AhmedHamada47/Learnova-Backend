import json
from kafka import KafkaConsumer
from loguru import logger
import config

class DebeziumKafkaConsumer:
    """Consumes data from Kafka topics populated by Debezium"""
    
    def __init__(self):
        self.consumer = None
        self.initialize_consumer()
        
    def initialize_consumer(self):
        """Initialize the Kafka consumer"""
        try:
            # Create list of topics to subscribe to
            topics = []
            for tenant_id in range(1, 10):  # Assuming up to 10 tenants, adjust as needed
                for table in config.TRACKED_TOPICS:
                    topics.append(f"tenant{tenant_id}.public.{table}")
            
            logger.info(f"Subscribing to topics: {topics}")
            
            self.consumer = KafkaConsumer(
                *topics,
                bootstrap_servers=config.KAFKA_BOOTSTRAP_SERVERS,
                group_id=config.KAFKA_CONSUMER_GROUP,
                auto_offset_reset=config.KAFKA_AUTO_OFFSET_RESET,
                value_deserializer=lambda x: json.loads(x.decode('utf-8')) if x else None,
                enable_auto_commit=True
            )
            
            logger.info("Kafka consumer initialized successfully")
            
        except Exception as e:
            logger.error(f"Failed to initialize Kafka consumer: {str(e)}")
            raise
    
    def consume_messages(self, callback):
        """
        Consume messages from Kafka topics and process them
        
        Args:
            callback: Function to call with message data
        """
        logger.info("Starting to consume messages...")
        
        try:
            for message in self.consumer:
                try:
                    # Extract data from message
                    topic = message.topic
                    message_value = message.value
                    
                    if not message_value:
                        continue
                    
                    # Extract payload from Debezium message format
                    # Debezium messages have format: {"schema": {...}, "payload": {...}}
                    if isinstance(message_value, dict) and 'payload' in message_value:
                        value = message_value['payload']
                    else:
                        # Fallback for non-Debezium messages
                        value = message_value
                    
                    if not value:
                        logger.debug(f"Empty payload in message from topic {topic}")
                        continue
                    
                    # Parse tenant and table from topic
                    # Format: tenant{tenant_id}.public.{table}
                    topic_parts = topic.split('.')
                    if len(topic_parts) != 3:
                        logger.warning(f"Unexpected topic format: {topic}")
                        continue
                    
                    tenant_prefix, schema, table = topic_parts
                    tenant_id = tenant_prefix.replace('tenant', '')
                    
                    # Add tenant_id to the value if not present
                    if 'tenant_id' not in value:
                        value['tenant_id'] = tenant_id
                    
                    # Add table name to the value
                    value['_table'] = table
                    
                    # Process the message
                    logger.debug(f"Processing message from topic {topic}: {value}")
                    callback(value)
                    
                except Exception as e:
                    logger.error(f"Error processing message: {str(e)}")
                    logger.error(f"Message value was: {message.value}")
                    
        except Exception as e:
            logger.error(f"Error consuming messages: {str(e)}")
            raise