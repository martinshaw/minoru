<?php

namespace {{ namespace }};

use Minoru\Laravel\Settings\Setting;

class {{ class }} extends Setting
{
    public static function singularName(): string
    {
        return '{{ name }}';
    }

    public static function slug(): string
    {
        return '{{ slug }}';
    }

    public static function type(): string
    {
        return 'string';
    }

    public static function description(): string
    {
        return '';
    }

    public static function default(): mixed
    {
        return '';
    }

    public static function isPrivate(): bool
    {
        return true;
    }
}
