<?php

namespace Minoru\Laravel\Tests\Fixtures\Settings;

use Minoru\Laravel\Settings\Setting;

class PublicTaglineSetting extends Setting
{
    public static function singularName(): string
    {
        return 'Public tagline';
    }

    public static function slug(): string
    {
        return 'public-tagline';
    }

    public static function default(): mixed
    {
        return 'Quiet studio';
    }

    public static function isPrivate(): bool
    {
        return false;
    }
}
