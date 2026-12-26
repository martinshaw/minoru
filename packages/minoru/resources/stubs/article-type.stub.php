<?php

namespace {{ namespace }};

use Minoru\Laravel\Articles\ArticleType;

class {{ class }} extends ArticleType
{
    public static function singularName(): string
    {
        return '{{ name }}';
    }

    public static function slug(): string
    {
        return '{{ slug }}';
    }

    public static function themingFile(): string
    {
        return 'themes/{{ slug }}.css';
    }
}
