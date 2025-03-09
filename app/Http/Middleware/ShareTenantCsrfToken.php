<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ShareTenantCsrfToken
{
    public function handle(Request $request, Closure $next)
    {
        // If tenancy is initialized (we're in a tenant context)
        if (tenancy()->initialized && $request->method() === 'GET') {
            // Get CSRF token and make sure it's generated
            $token = csrf_token();

            // Set a cookie with the CSRF token
            $response = $next($request);

            // Make sure we have a response object that can have cookies
            if (method_exists($response, 'withCookie')) {
                return $response->withCookie(cookie('XSRF-TOKEN', $token, null, null, null, false, false));
            }

            return $response;
        }

        return $next($request);
    }
}
