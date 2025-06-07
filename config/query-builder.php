<?php

return [
    /*
     * By default the package will use the `include`, `filter`, `sort`
     * and `fields` query parameters as described in the readme.
     *
     * You can customize these query string parameters here.
     */
    'parameters' => [
        'include' => 'include',

        'filter' => 'filter',

        'sort' => 'sort',

        'fields' => 'fields',

        'append' => 'append',
    ],

    /*
     * Related model counts are included using the relationship name suffixed with this string.
     * For example: GET /users?include=postsCount
     */
    'count_suffix' => 'Count',

    /*
     * By default, the `JsonApiPaginator` will use the `links` and `meta` keys to paginate.
     * You can customize these keys here.
     */
    'paginator' => [
        'keys' => [
            'meta' => 'meta',
            'links' => 'links',
        ],
    ],

    /*
     * Here you can define the maximum number of items that can be requested per page.
     * If this value is null, there won't be a limit.
     */
    'max_per_page' => 100,

    /*
     * By default, the package will throw an `InvalidFilterQuery` exception when a filter in the URL is not 
     * allowed in the `allowedFilters()` method.
     */
    'disable_invalid_filter_query_exception' => false,

    /*
     * By default, the package will throw an `InvalidSortQuery` exception when a sort in the URL is not 
     * allowed in the `allowedSorts()` method.
     */
    'disable_invalid_sort_query_exception' => false,

    /*
     * By default, the package will throw an `InvalidIncludeQuery` exception when an include in the URL is not 
     * allowed in the `allowedIncludes()` method.
     */
    'disable_invalid_include_query_exception' => false,

    /*
     * By default, the package will throw an `InvalidFieldQuery` exception when a field in the URL is not 
     * allowed in the `allowedFields()` method.
     */
    'disable_invalid_field_query_exception' => false,

    /*
     * By default, the package will throw an `InvalidAppendQuery` exception when an append in the URL is not 
     * allowed in the `allowedAppends()` method.
     */
    'disable_invalid_append_query_exception' => false,
];
