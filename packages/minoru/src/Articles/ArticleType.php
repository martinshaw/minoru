<?php

namespace Minoru\Laravel\Articles;

use Illuminate\Support\Str;

abstract class ArticleType
{
    public static function name(): string
    {
        return static::singularName();
    }

    public static function singularName(): string
    {
        return Str::headline(class_basename(static::class));
    }

    public static function pluralName(): string
    {
        return Str::plural(static::singularName());
    }

    public static function slug(): string
    {
        return Str::kebab(class_basename(static::class));
    }

    public static function themingFile(): string
    {
        return 'themes/'.static::slug().'.css';
    }
}
