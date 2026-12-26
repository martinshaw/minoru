<?php

namespace Minoru\Laravel\Settings;

use Illuminate\Support\Str;

abstract class Setting
{
    public static function name(): string
    {
        return static::singularName();
    }

    public static function singularName(): string
    {
        $class = Str::replaceLast('Setting', '', class_basename(static::class));

        return Str::headline($class !== '' ? $class : class_basename(static::class));
    }

    public static function pluralName(): string
    {
        return Str::plural(static::singularName());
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
