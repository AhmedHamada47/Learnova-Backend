<?php

// Check routes script
Route::get('/check-routes', function () {
    $routes = [];
    foreach (Route::getRoutes() as $route) {
        if (str_contains($route->getName() ?? '', 'locale') || str_contains($route->getName() ?? '', 'language')) {
            $routes[] = [
                'name' => $route->getName(),
                'uri' => $route->uri(),
                'methods' => $route->methods(),
                'domain' => $route->getDomain(),
            ];
        }
    }
    return response()->json($routes);
})->name('check.routes');
