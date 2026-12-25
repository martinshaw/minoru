<?php

namespace Minoru\Laravel\Articles;

use Illuminate\Support\Str;

abstract class ArticleType
{
    public static function name(): string
    {
        return Str::headline(str_replace('-', ' ', static::slug()));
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
