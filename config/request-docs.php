<?php

return [
    // changes doc title
    'title' => 'ESS Laravel API Documentation',
    'enabled' => true,
    // change it to true will make lrd to throw exception if rules in request class need to be changed
    // keep it false
    'debug' => false,

    /*
    * Route where request docs will be served from laravel app.
    * localhost:8080/request-docs
    */
    'url' => 'request-docs',
    'middlewares' => [
        // \Rakutentech\LaravelRequestDocs\NotFoundWhenProduction::class,
    ],

    //Use only routes where ->uri start with next string Using Str::startWith( . e.g. - /api/mobile
    'only_route_uri_start_with' => 'api',

    'hide_matching' => [
        '#^telescope#',
        '#^docs#',
        '#^request-docs#',
        '#^api-docs#',
        '#^sanctum#',
        '#^_ignition#',
        '#^_tt#',
        // Add these new excludes to prevent issues with tenant routes or problematic controllers
        '#^api/courses/filter#',
        '#^api/courses/filter-by-level#',
        '#^api/courses/education-levels#',
        '#^api/courses/departments#',
        '#^api/courses/by-department#',
        '#^api/courses/paginate#',
    ],

    'hide_meta_data' => false,
    'hide_sql_data' => false,
    'hide_logs_data' => false,
    'hide_models_data' => false,

    // https://github.com/rakutentech/laravel-request-docs/pull/92
    // When rules are put in other method than rules()
    'rules_methods' => [
        'rules'
    ],

    // Can be overridden as // @LRDresponses 200|400|401
    'default_responses' => [ "200", "400", "401", "403", "404", "405", "422", "429", "500", "503"],

    // changes default headers on first load for Set Global Headers
    // Later the local storage is used when edits are made
    'default_headers' => [
        'Content-Type' => 'application/json',
        'Accept' => 'application/json',
        'X-Requested-With' => 'XMLHttpRequest',
    ],

    // By default, LRD group your routes by the first /path.
    // This is a set of regex to group your routes by prefix.
    'group_by' => [
        'uri_patterns' => [
            '^api/v[\d]+/', // `/api/v1/users/store` group as `/api/v1/users`.
            '^api/',        // `/api/users/store` group as `/api/users`.
        ]
    ],

    // open api config
    // used to generate open api json
    'open_api' => [
        'title' => 'ESS Laravel API Documentation',
        'description' => 'API documentation for ESS Laravel application',
        // default version that this library provides
        'version' => '3.0.0',
        // changeable
        'document_version' => '1.0.0',
        // license that you want to display
        'license' => 'MIT',
        'license_url' => 'https://opensource.org/licenses/MIT',
        'server_url' => env('APP_URL', 'http://localhost'),
        //openapi 3.0.x doesn't support request body for delete operation
        //ref: https://github.com/OAI/OpenAPI-Specification/pull/2117
        'delete_with_body' => false,
        //exclude http methods that will be excluded from openapi export
        'exclude_http_methods' => [],
        'responses' => [],
        'security' => [
            //available options [null, bearer, basic, apikey, jwt]
            'type' => 'bearer',
            'name' => 'api_key',
            //Note: only works for "apikey" & "jwt", available options [query, header, cookie]
            'position' => 'header',
        ],
    ],

    //export request docs as json file from terminal
    //from project root directory
    'export_path' => 'api.json'
];
