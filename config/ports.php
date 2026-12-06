<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Catalog Data Path
    |--------------------------------------------------------------------------
    |
    | The directory holding the flat-file catalog (languages, categories,
    | packages, and generated stats). Contributors edit these via PRs.
    |
    */

    'data_path' => env('PORTS_DATA_PATH', base_path('data')),

    /*
    |--------------------------------------------------------------------------
    | Coverage Scope
    |--------------------------------------------------------------------------
    |
    | Coverage percentages only count this many of the most-downloaded
    | packages, so they stay comparable as anyone adds smaller packages.
    |
    */

    'top_package_count' => 200,

    /*
    |--------------------------------------------------------------------------
    | Source Repository
    |--------------------------------------------------------------------------
    |
    | The public GitHub repository and branch for this project. Used to build
    | the "edit this package" and "add a package" links on the status page.
    |
    */

    'repository_url' => env('PORTS_REPOSITORY_URL', 'https://github.com/tighten/laravel-package-port'),

    'repository_branch' => env('PORTS_REPOSITORY_BRANCH', 'main'),

];
