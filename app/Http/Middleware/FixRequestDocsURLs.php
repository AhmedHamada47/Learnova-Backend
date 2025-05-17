<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class FixRequestDocsURLs
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Get the path from the URL
        $path = $request->path();
        
        // Check for duplicated API routes
        $duplicated_patterns = [
            'api/courses/filter',
            'api/courses/search',
            'api/courses/featured',
            'api/courses/all',
            'api/courses/education-levels',
            'api/courses/education-categories',
        ];
        
        foreach ($duplicated_patterns as $pattern) {
            if (substr_count($path, $pattern) > 1) {
                // If this is a duplicated pattern, modify the request to use the correct endpoint
                $request_parts = parse_url($request->fullUrl());
                
                // Extract the query string if any
                $query = isset($request_parts['query']) ? '?' . $request_parts['query'] : '';
                
                // Generate the correct URL
                $correct_url = url($pattern . $query);
                
                // Redirect to the correct URL
                return redirect()->to($correct_url);
            }
        }
        
        return $next($request);
    }
}
