#!/usr/bin/env python3
"""
Performance Test: Fast vs Slow Mode

Compare the performance of fast_mode vs full evaluation.
"""

import requests
import time
from datetime import datetime

BASE_URL = "http://localhost:8001"
TENANT_ID = "1"

def test_performance():
    """Test performance of both modes"""
    
    print("=" * 60)
    print("GP-ESS AI - Matrix API Performance Test")
    print("=" * 60)
    print(f"Service URL: {BASE_URL}")
    print(f"Tenant ID: {TENANT_ID}")
    print(f"Test time: {datetime.now()}")
    print()
    
    # Test Fast Mode
    print("🚀 Testing FAST MODE (fast_mode=true)")
    print("-" * 40)
    
    start_time = time.time()
    try:
        response = requests.get(f"{BASE_URL}/api/v1/matrix/{TENANT_ID}?fast_mode=true", timeout=60)
        fast_time = time.time() - start_time
        
        if response.status_code == 200:
            data = response.json()
            print(f"✅ SUCCESS - Response time: {fast_time:.2f} seconds")
            print(f"📊 Average accuracy: {data['summary']['average_accuracy']:.3f}")
            print(f"🔢 Models evaluated: {data['summary']['total_models_evaluated']}")
            print(f"⚡ Evaluation mode: {data['summary'].get('evaluation_mode', 'unknown')}")
        else:
            print(f"❌ FAILED - Status: {response.status_code}")
            fast_time = None
    except Exception as e:
        print(f"❌ ERROR: {str(e)}")
        fast_time = None
    
    print()
    
    # Test Slow Mode
    print("🐌 Testing SLOW MODE (fast_mode=false)")
    print("-" * 40)
    
    start_time = time.time()
    try:
        response = requests.get(f"{BASE_URL}/api/v1/matrix/{TENANT_ID}?fast_mode=false", timeout=300)  # 5 min timeout
        slow_time = time.time() - start_time
        
        if response.status_code == 200:
            data = response.json()
            print(f"✅ SUCCESS - Response time: {slow_time:.2f} seconds")
            print(f"📊 Average accuracy: {data['summary']['average_accuracy']:.3f}")
            print(f"🔢 Models evaluated: {data['summary']['total_models_evaluated']}")
            print(f"🔬 Evaluation mode: {data['summary'].get('evaluation_mode', 'unknown')}")
        else:
            print(f"❌ FAILED - Status: {response.status_code}")
            slow_time = None
    except Exception as e:
        print(f"❌ ERROR: {str(e)}")
        slow_time = None
    
    print()
    
    # Performance Comparison
    print("📈 PERFORMANCE COMPARISON")
    print("=" * 60)
    
    if fast_time is not None and slow_time is not None:
        speedup = slow_time / fast_time
        print(f"🚀 Fast Mode: {fast_time:.2f} seconds")
        print(f"🐌 Slow Mode: {slow_time:.2f} seconds")
        print(f"⚡ Speedup: {speedup:.1f}x faster")
        print(f"💾 Time saved: {slow_time - fast_time:.2f} seconds")
    elif fast_time is not None:
        print(f"🚀 Fast Mode: {fast_time:.2f} seconds")
        print(f"🐌 Slow Mode: Failed or timed out")
        print(f"✅ Fast mode is the clear winner!")
    elif slow_time is not None:
        print(f"🚀 Fast Mode: Failed")
        print(f"🐌 Slow Mode: {slow_time:.2f} seconds")
        print(f"❌ Only slow mode worked")
    else:
        print("❌ Both modes failed")
    
    print()
    print("💡 RECOMMENDATIONS:")
    if fast_time is not None and fast_time < 5:
        print("✅ Use fast_mode=true for dashboard/UI calls (default)")
        print("🔬 Use fast_mode=false only for detailed analysis when needed")
    else:
        print("⚠️ Consider optimizing the fast mode further")
    
    print()
    print("=" * 60)

def test_specific_models():
    """Test performance for specific models"""
    
    print("🎯 Testing specific model performance...")
    print()
    
    models = ["weakness_identifier", "quiz_recommender", "student_profiler"]
    
    for model in models:
        print(f"Testing {model}...")
        start_time = time.time()
        
        try:
            response = requests.get(
                f"{BASE_URL}/api/v1/matrix/{TENANT_ID}?fast_mode=true&model_type={model}",
                timeout=30
            )
            elapsed = time.time() - start_time
            
            if response.status_code == 200:
                data = response.json()
                accuracy = data['models'][model]['overall_accuracy']
                print(f"  ✅ {model}: {elapsed:.2f}s, accuracy: {accuracy:.3f}")
            else:
                print(f"  ❌ {model}: Failed ({response.status_code})")
        
        except Exception as e:
            print(f"  ❌ {model}: Error - {str(e)}")
    
    print()

if __name__ == "__main__":
    # Check if service is running
    try:
        response = requests.get(f"{BASE_URL}/api/v1/health/status", timeout=5)
        if response.status_code == 200:
            print("✅ Service is running")
            print()
            test_performance()
            test_specific_models()
        else:
            print("❌ Service is not responding correctly")
    except Exception as e:
        print("❌ Service is not accessible")
        print(f"💡 Make sure the AI service is running on {BASE_URL}")
