#!/usr/bin/env python3
"""
Test Script for Accuracy Matrices

Simple test to verify that the accuracy matrix implementation works correctly.
"""

import requests
import json
from datetime import datetime

# Configuration
BASE_URL = "http://localhost:8001"  # AI Student Insights service URL
TENANT_ID = "1"

def test_matrix_endpoints():
    """Test all matrix endpoints"""
    
    print("=" * 60)
    print("Testing GP-ESS AI Student Insights - Accuracy Matrices")
    print("=" * 60)
    print(f"Testing service at: {BASE_URL}")
    print(f"Tenant ID: {TENANT_ID}")
    print(f"Test time: {datetime.now()}")
    print()
    
    # Test endpoints
    endpoints = [
        f"/api/v1/matrix/{TENANT_ID}?fast_mode=true",  # Fast mode (default)
        f"/api/v1/matrix/{TENANT_ID}/summary", 
        f"/api/v1/matrix/{TENANT_ID}/confusion",
        f"/api/v1/matrix/{TENANT_ID}/regression"
    ]
    
    for endpoint in endpoints:
        test_endpoint(endpoint)
    
    # Test POST endpoint
    test_evaluate_endpoint()
    
    print("=" * 60)
    print("Test completed!")
    print("=" * 60)

def test_endpoint(endpoint):
    """Test a GET endpoint"""
    print(f"Testing GET {endpoint}")
    print("-" * 40)
    
    try:
        response = requests.get(f"{BASE_URL}{endpoint}", timeout=30)
        
        print(f"Status Code: {response.status_code}")
        
        if response.status_code == 200:
            data = response.json()
            print("✅ SUCCESS")
            
            # Print key metrics
            if "models" in data:
                print("📊 Model Accuracies:")
                for model_name, model_data in data["models"].items():
                    accuracy = model_data.get("overall_accuracy", "N/A")
                    status = model_data.get("status", "unknown")
                    print(f"  - {model_name}: {accuracy:.3f} ({status})")
            
            if "summary" in data:
                summary = data["summary"]
                if "average_accuracy" in summary:
                    print(f"📈 Average Accuracy: {summary['average_accuracy']:.3f}")
                if "total_models" in summary:
                    print(f"🔢 Total Models: {summary['total_models']}")
            
            if "confusion_matrices" in data:
                print("🎯 Confusion Matrices:")
                for matrix_name, matrix_data in data["confusion_matrices"].items():
                    accuracy = matrix_data.get("accuracy", "N/A")
                    print(f"  - {matrix_name}: {accuracy:.3f}")
            
            if "regression_metrics" in data:
                print("📏 Regression Metrics:")
                for metric_name, metric_data in data["regression_metrics"].items():
                    r2 = metric_data.get("r2_score", "N/A")
                    rmse = metric_data.get("rmse", "N/A")
                    print(f"  - {metric_name}: R² = {r2:.3f}, RMSE = {rmse:.3f}")
        
        else:
            print(f"❌ FAILED: {response.status_code}")
            try:
                error_data = response.json()
                print(f"Error: {error_data}")
            except:
                print(f"Response: {response.text[:200]}...")
    
    except requests.exceptions.RequestException as e:
        print(f"❌ CONNECTION ERROR: {str(e)}")
    except Exception as e:
        print(f"❌ ERROR: {str(e)}")
    
    print()

def test_evaluate_endpoint():
    """Test the POST evaluate endpoint"""
    endpoint = "/api/v1/matrix/evaluate"
    print(f"Testing POST {endpoint}")
    print("-" * 40)
    
    # Test data
    test_payload = {
        "tenant_id": TENANT_ID,
        "model_type": "weakness_identifier",
        "include_detailed_metrics": True
    }
    
    try:
        response = requests.post(
            f"{BASE_URL}{endpoint}", 
            json=test_payload,
            headers={"Content-Type": "application/json"},
            timeout=30
        )
        
        print(f"Status Code: {response.status_code}")
        
        if response.status_code == 200:
            data = response.json()
            print("✅ SUCCESS")
            
            evaluation = data.get("evaluation", {})
            print("📊 Evaluation Results:")
            print(f"  - Model Type: {evaluation.get('model_type', 'N/A')}")
            print(f"  - Overall Accuracy: {evaluation.get('overall_accuracy', 'N/A')}")
            print(f"  - Status: {evaluation.get('status', 'N/A')}")
            
            if "clustering_metrics" in evaluation:
                cm = evaluation["clustering_metrics"]
                print(f"  - Silhouette Score: {cm.get('silhouette_score', 'N/A')}")
                print(f"  - Number of Clusters: {cm.get('n_clusters', 'N/A')}")
        
        else:
            print(f"❌ FAILED: {response.status_code}")
            try:
                error_data = response.json()
                print(f"Error: {error_data}")
            except:
                print(f"Response: {response.text[:200]}...")
    
    except requests.exceptions.RequestException as e:
        print(f"❌ CONNECTION ERROR: {str(e)}")
    except Exception as e:
        print(f"❌ ERROR: {str(e)}")
    
    print()

def test_service_health():
    """Test if the service is running"""
    print("🔍 Checking service health...")
    
    try:
        response = requests.get(f"{BASE_URL}/api/v1/health/status", timeout=10)
        if response.status_code == 200:
            print("✅ Service is running")
            return True
        else:
            print(f"⚠️ Service returned status {response.status_code}")
            return False
    except requests.exceptions.RequestException:
        print("❌ Service is not accessible")
        return False

if __name__ == "__main__":
    # Check if service is running first
    if test_service_health():
        print()
        test_matrix_endpoints()
    else:
        print()
        print("❌ Cannot test matrix endpoints - service is not running")
        print("💡 Make sure the AI Student Insights service is running on http://localhost:8001")
