<?php

return [

    'branding' => [
        'site_name' => 'Northline',
        'client_name' => 'Northline Studio',
        'agency_name' => null,
    ],

    'panel' => [
        'id' => 'minoru',
        'path' => 'client',
        'auth' => env('MINORU_PANEL_AUTH', 'filament'),
        'auth_guard' => 'web',
        'login_url' => '/login',
        'enabled' => false,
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
            'to' => env('MINORU_FORMS_MAIL_TO', 'hello@northline.studio'),
            'from' => env('MINORU_FORMS_MAIL_FROM', 'forms@northline.studio'),
            'from_name' => env('MINORU_FORMS_MAIL_FROM_NAME', 'Northline Forms'),
        ],
    ],

    'settings' => [
        'discover_in' => app_path('Minoru/Settings'),
        'discover_namespace' => 'App\\Minoru\\Settings',
        'route_prefix' => 'minoru/settings',
    ],

    'articles' => [
        'route_prefix' => 'minoru/articles',
        'public_path' => '/blog/{slug}',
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
