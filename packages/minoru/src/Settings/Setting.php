<?php

namespace Minoru\Laravel\Settings;

use Illuminate\Support\Str;

abstract class Setting
{
    public static function name(): string
    {
        return Str::headline(str_replace('-', ' ', static::slug()));
    }

    public static function slug(): string
    {
        return Str::kebab(Str::replaceLast('Setting', '', class_basename(static::class)));
    }

    public static function type(): string
    {
        return 'string';
    }

    public static function description(): string
    {
        return '';
    }

    abstract public static function default(): mixed;

    public static function isPrivate(): bool
    {
        return true;
    }
}
