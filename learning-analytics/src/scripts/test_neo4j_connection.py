#!/usr/bin/env python3
"""
Script to test Neo4j database connection from the ETL service container.
Run from inside the ETL service container with:
python src/scripts/test_neo4j_connection.py
"""

import sys
import os
import time
import socket
from urllib.parse import urlparse

# Add parent directory to path for imports
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

import config
from neo4j import GraphDatabase
from loguru import logger

def check_java_home():
    """Check if JAVA_HOME is set"""
    java_home = os.environ.get('JAVA_HOME')
    if java_home:
        print(f"JAVA_HOME is set to: {java_home}")
        if os.path.exists(java_home):
            print("✅ JAVA_HOME directory exists")
            java_bin = os.path.join(java_home, 'bin', 'java')
            if os.path.exists(java_bin):
                print(f"✅ Java executable exists at {java_bin}")
            else:
                print(f"❌ Java executable not found at {java_bin}")
        else:
            print(f"❌ JAVA_HOME directory {java_home} doesn't exist")
    else:
        print("❌ JAVA_HOME is not set")

def check_network_connectivity(host, port):
    """Check if a host:port is reachable"""
    print(f"Testing connection to {host}:{port}...")
    
    try:
        # Try to establish a socket connection
        sock = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        sock.settimeout(5)
        result = sock.connect_ex((host, port))
        
        if result == 0:
            print(f"✅ Connection to {host}:{port} successful")
            return True
        else:
            print(f"❌ Cannot connect to {host}:{port} (error code: {result})")
            return False
            
    except socket.gaierror:
        print(f"❌ Cannot resolve hostname {host}")
        return False
    except socket.error as e:
        print(f"❌ Socket error: {e}")
        return False
    finally:
        sock.close()

def try_neo4j_connection():
    """Try to connect to Neo4j database"""
    neo4j_uri = config.NEO4J_URI
    neo4j_username = config.NEO4J_USERNAME
    neo4j_password = config.NEO4J_PASSWORD
    
    print(f"Testing Neo4j connection to {neo4j_uri}...")
    print(f"Username: {neo4j_username}")
    print(f"Password: {'*' * len(neo4j_password)}")
    
    try:
        # Parse URI to get host and port
        uri_parts = urlparse(neo4j_uri)
        host = uri_parts.hostname
        port = uri_parts.port or 7687
        
        # Check network connectivity first
        if not check_network_connectivity(host, port):
            print("Network connection to Neo4j failed. Check if Neo4j is running and accessible.")
            return False
        
        # Try to establish a Neo4j driver connection
        driver = GraphDatabase.driver(
            neo4j_uri,
            auth=(neo4j_username, neo4j_password)
        )
        
        # Verify connection by running a simple query
        with driver.session() as session:
            result = session.run("RETURN 1 as n")
            record = result.single()
            if record and record["n"] == 1:
                print("✅ Successfully connected to Neo4j and ran a test query")
                return True
            else:
                print("❌ Connected to Neo4j but test query failed")
                return False
                
    except Exception as e:
        print(f"❌ Neo4j connection error: {str(e)}")
        return False

def check_spark_connectivity():
    """Check connectivity to Spark"""
    spark_master_url = config.SPARK_MASTER_URL
    print(f"Testing Spark connection to {spark_master_url}...")
    
    try:
        # Parse URL to get host and port
        parts = spark_master_url.split('://')
        if len(parts) != 2:
            print(f"❌ Invalid Spark master URL format: {spark_master_url}")
            return False
            
        host_port = parts[1].split(':')
        if len(host_port) != 2:
            print(f"❌ Invalid Spark master URL format: {spark_master_url}")
            return False
            
        host = host_port[0]
        port = int(host_port[1])
        
        # Check network connectivity
        return check_network_connectivity(host, port)
        
    except Exception as e:
        print(f"❌ Error parsing Spark master URL: {str(e)}")
        return False

def main():
    """Main function"""
    print("=" * 80)
    print("ETL Service Connectivity Test")
    print("=" * 80)
    
    print("\n[1] Checking Java setup...")
    check_java_home()
    
    print("\n[2] Checking Neo4j connectivity...")
    try_neo4j_connection()
    
    print("\n[3] Checking Spark connectivity...")
    check_spark_connectivity()
    
    print("\n[4] Environment variables:")
    for key, value in os.environ.items():
        if key in ["NEO4J_URI", "NEO4J_USERNAME", "NEO4J_PASSWORD", "JAVA_HOME", "SPARK_MASTER_URL"]:
            if "PASSWORD" in key:
                value = "*" * len(value)
            print(f"  {key}: {value}")
    
    # Print networking information
    print("\n[5] Network information:")
    try:
        hostname = socket.gethostname()
        ip = socket.gethostbyname(hostname)
        print(f"  Hostname: {hostname}")
        print(f"  IP Address: {ip}")
    except Exception as e:
        print(f"  Error getting network info: {str(e)}")
    
    print("\n" + "=" * 80)
    print("Test completed")
    print("=" * 80)

if __name__ == "__main__":
    main()
