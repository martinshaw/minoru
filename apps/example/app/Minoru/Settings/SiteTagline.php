<?php

namespace App\Minoru\Settings;

use Minoru\Laravel\Settings\Setting;

class SiteTagline extends Setting
{
    public static function singularName(): string
    {
        return 'Site tagline';
    }

    public static function slug(): string
    {
        return 'site-tagline';
    }

    public static function description(): string
    {
        return 'Short line shown by the studio site when the setting is public.';
    }

    public static function default(): mixed
    {
        return 'A quieter studio for public work.';
    }
}
