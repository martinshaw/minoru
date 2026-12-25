<?php

return [

    'branding' => [
        'site_name' => env('APP_NAME', 'Minoru'),
        'client_name' => null,
        'agency_name' => null,
    ],

    'panel' => [
        'id' => 'minoru',
        'path' => 'client',
        'auth' => env('MINORU_PANEL_AUTH', 'filament'),
        'auth_guard' => 'web',
        'login_url' => '/login',
        'enabled' => true,
    ],

    'forms' => [
        'discover_in' => app_path('Minoru/Forms'),
        'discover_namespace' => 'App\\Minoru\\Forms',
        'route_prefix' => 'minoru/forms',
        'disk' => env('MINORU_FORMS_DISK', 'local'),
        'max_attachment_bytes' => 5 * 1024 * 1024,
        'mail' => [
            'enabled' => true,
            'queue' => true,
            'to' => env('MINORU_FORMS_MAIL_TO'),
            'from' => env('MINORU_FORMS_MAIL_FROM'),
            'from_name' => env('MINORU_FORMS_MAIL_FROM_NAME'),
        ],
    ],

    'settings' => [
        'discover_in' => app_path('Minoru/Settings'),
        'discover_namespace' => 'App\\Minoru\\Settings',
        'route_prefix' => 'minoru/settings',
    ],

    'articles' => [
        'route_prefix' => 'minoru/articles',
        'public_path' => null,
        'types' => [
            'discover_in' => app_path('Minoru/ArticleTypes'),
            'discover_namespace' => 'App\\Minoru\\ArticleTypes',
        ],
        'seo' => [
            'enabled' => env('MINORU_ARTICLE_SEO', false),
            'provider' => env('MINORU_ARTICLE_SEO_PROVIDER'),
            'model' => env('MINORU_ARTICLE_SEO_MODEL'),
        ],
    ],

    'frontend' => [
        'output' => resource_path('js/minoru'),
    ],

];
