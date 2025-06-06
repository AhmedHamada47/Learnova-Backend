#!/bin/bash

# Student Course Service Test Runner
# This script provides convenient commands to run different types of tests

echo "🎓 Student Course Service Test Runner"
echo "====================================="

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Check if we're in the right directory
if [ ! -f "artisan" ]; then
    print_error "Please run this script from the Laravel project root directory"
    exit 1
fi

# Function to run unit tests
run_unit_tests() {
    print_status "Running Unit Tests..."
    php artisan test tests/Unit/Services/StudentCourseServiceTest.php --verbose
    
    if [ $? -eq 0 ]; then
        print_success "Unit tests completed successfully!"
    else
        print_error "Unit tests failed!"
        return 1
    fi
}

# Function to run integration tests
run_integration_tests() {
    print_status "Running Integration Tests..."
    php artisan test tests/Feature/Api/StudentCoursesControllerTest.php --verbose
    
    if [ $? -eq 0 ]; then
        print_success "Integration tests completed successfully!"
    else
        print_error "Integration tests failed!"
        return 1
    fi
}

# Function to run additional tests
run_additional_tests() {
    print_status "Running Additional Tests (Edge Cases & Security)..."
    php artisan test tests/Feature/Api/StudentCoursesControllerAdditionalTest.php --verbose
    
    if [ $? -eq 0 ]; then
        print_success "Additional tests completed successfully!"
    else
        print_error "Additional tests failed!"
        return 1
    fi
}

# Function to run all tests
run_all_tests() {
    print_status "Running All Student Course Service Tests..."
    
    echo ""
    echo "📋 1/3 - Unit Tests"
    echo "==================="
    run_unit_tests
    unit_result=$?
    
    echo ""
    echo "🔗 2/3 - Integration Tests"
    echo "=========================="
    run_integration_tests
    integration_result=$?
    
    echo ""
    echo "🛡️  3/3 - Additional Tests"
    echo "=========================="
    run_additional_tests
    additional_result=$?
    
    echo ""
    echo "📊 Test Summary"
    echo "==============="
    
    if [ $unit_result -eq 0 ]; then
        print_success "✅ Unit Tests: PASSED"
    else
        print_error "❌ Unit Tests: FAILED"
    fi
    
    if [ $integration_result -eq 0 ]; then
        print_success "✅ Integration Tests: PASSED"
    else
        print_error "❌ Integration Tests: FAILED"
    fi
    
    if [ $additional_result -eq 0 ]; then
        print_success "✅ Additional Tests: PASSED"
    else
        print_error "❌ Additional Tests: FAILED"
    fi
    
    total_failed=$((unit_result + integration_result + additional_result))
    
    if [ $total_failed -eq 0 ]; then
        print_success "🎉 All tests passed successfully!"
        return 0
    else
        print_error "💥 $total_failed test suite(s) failed!"
        return 1
    fi
}

# Function to run tests with coverage
run_with_coverage() {
    print_status "Running Tests with Coverage..."
    php artisan test tests/Unit/Services/StudentCourseServiceTest.php tests/Feature/Api/StudentCoursesControllerTest.php tests/Feature/Api/StudentCoursesControllerAdditionalTest.php --coverage-html coverage --coverage-clover coverage.xml
    
    if [ $? -eq 0 ]; then
        print_success "Tests with coverage completed! Check coverage/ directory for HTML report."
    else
        print_error "Tests with coverage failed!"
        return 1
    fi
}

# Function to run specific test
run_specific_test() {
    if [ -z "$1" ]; then
        print_error "Please provide a test method name"
        echo "Usage: $0 specific <test_method_name>"
        return 1
    fi
    
    print_status "Running specific test: $1"
    php artisan test --filter="$1" --verbose
}

# Function to setup test environment
setup_test_env() {
    print_status "Setting up test environment..."
    
    # Copy test environment file if it doesn't exist
    if [ ! -f ".env.testing" ]; then
        if [ -f ".env.testing.example" ]; then
            cp .env.testing.example .env.testing
            print_success "Created .env.testing from example"
        else
            print_warning ".env.testing.example not found, using .env"
        fi
    fi
    
    # Run migrations
    print_status "Running test migrations..."
    php artisan migrate --env=testing --force
    
    if [ $? -eq 0 ]; then
        print_success "Test environment setup completed!"
    else
        print_error "Test environment setup failed!"
        return 1
    fi
}

# Function to clean test artifacts
clean_test_artifacts() {
    print_status "Cleaning test artifacts..."
    
    # Remove coverage reports
    if [ -d "coverage" ]; then
        rm -rf coverage
        print_success "Removed coverage directory"
    fi
    
    if [ -f "coverage.xml" ]; then
        rm coverage.xml
        print_success "Removed coverage.xml"
    fi
    
    # Clear test cache
    php artisan cache:clear --env=testing
    php artisan config:clear --env=testing
    php artisan view:clear --env=testing
    
    print_success "Test artifacts cleaned!"
}

# Function to show help
show_help() {
    echo "Usage: $0 [COMMAND]"
    echo ""
    echo "Commands:"
    echo "  unit         Run unit tests only"
    echo "  integration  Run integration tests only"
    echo "  additional   Run additional tests (edge cases & security)"
    echo "  all          Run all tests (default)"
    echo "  coverage     Run tests with coverage report"
    echo "  specific     Run specific test method"
    echo "  setup        Setup test environment"
    echo "  clean        Clean test artifacts"
    echo "  help         Show this help message"
    echo ""
    echo "Examples:"
    echo "  $0 all"
    echo "  $0 unit"
    echo "  $0 coverage"
    echo "  $0 specific it_can_register_for_courses"
    echo "  $0 setup"
}

# Main script logic
case "${1:-all}" in
    "unit")
        run_unit_tests
        ;;
    "integration")
        run_integration_tests
        ;;
    "additional")
        run_additional_tests
        ;;
    "all")
        run_all_tests
        ;;
    "coverage")
        run_with_coverage
        ;;
    "specific")
        run_specific_test "$2"
        ;;
    "setup")
        setup_test_env
        ;;
    "clean")
        clean_test_artifacts
        ;;
    "help")
        show_help
        ;;
    *)
        print_error "Unknown command: $1"
        echo ""
        show_help
        exit 1
        ;;
esac

exit $?
