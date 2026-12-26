<?php

namespace Minoru\Laravel\Tests\Fixtures\Settings;

use Minoru\Laravel\Settings\Setting;

class SiteNameSetting extends Setting
{
    public static function singularName(): string
    {
        return 'Site name';
    }

    public static function slug(): string
    {
        return 'site-name';
    }

    public static function type(): string
    {
        return 'string';
    }

    public static function description(): string
    {
        return 'Public site name.';
    }

    public static function default(): mixed
    {
        return 'Northline';
    }
}
