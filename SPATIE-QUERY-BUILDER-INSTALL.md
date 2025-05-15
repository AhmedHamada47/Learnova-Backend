# Laravel Spatie Query Builder Installation Guide

Before using the Course APIs, you need to install the Spatie Laravel Query Builder package. This package allows for easy filtering, sorting, and including eloquent relations based on a request.

## Installation Steps

1. Open Command Prompt or PowerShell as Administrator

2. Navigate to your project directory:
   ```
   cd D:\laragon\www\ESS-Laravel-12
   ```

3. Install the package via Composer:
   ```
   composer require spatie/laravel-query-builder
   ```

4. After installation, clear the application cache:
   ```
   php artisan cache:clear
   php artisan config:clear
   ```

5. Verify the installation by checking if the package appears in your `composer.json` file under the `require` section.

## Usage

Once installed, you can use the course APIs that implement Spatie Query Builder functionality:

- Filtering: `/api/courses?filter[educational_level_id]=1`
- Sorting: `/api/courses?sort=name` or `/api/courses?sort=-created_at` (descending)
- Pagination: `/api/courses?page=1&per_page=6`
- Combining: `/api/courses?filter[educational_level_id]=1&sort=-created_at&page=2&per_page=6`

## API Endpoints

The following API endpoints will be available after installation:

1. **Get All Courses (Paginated)**
   - URL: `/api/courses`
   - Parameters:
     - `filter[educational_level_id]`: Filter by level ID
     - `filter[educational_department_id]`: Filter by department ID
     - `filter[name]`: Filter by name (partial match)
     - `filter[code]`: Filter by code (partial match)
     - `sort`: Sort field (prefix with `-` for descending order)
     - `page`: Page number
     - `per_page`: Items per page

2. **Search Courses**
   - URL: `/api/courses/search`
   - Parameters:
     - `query`: Search term
     - `filter[educational_level_id]`: Filter by level ID
     - `filter[educational_department_id]`: Filter by department ID
     - `page`: Page number
     - `per_page`: Items per page

3. **Get Featured Courses**
   - URL: `/api/courses/featured`

4. **Get Courses by Department**
   - URL: `/api/courses/department/{departmentId}`
   - Parameters:
     - `filter[educational_level_id]`: Filter by level ID
     - `filter[name]`: Filter by name (partial match)
     - `page`: Page number
     - `per_page`: Items per page

5. **Get Courses by Education Level**
   - URL: `/api/courses/level/{levelId}`
   - Parameters:
     - `filter[educational_department_id]`: Filter by department ID
     - `filter[name]`: Filter by name (partial match)
     - `page`: Page number
     - `per_page`: Items per page

6. **Get Education Levels**
   - URL: `/api/courses/education-levels`

7. **Get Course Details**
   - URL: `/api/courses/{id}`

Enjoy using these powerful filtering, sorting, and pagination features!
