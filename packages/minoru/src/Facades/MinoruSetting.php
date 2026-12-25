<?php

namespace Minoru\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Minoru\Laravel\Settings\SettingManager;

/**
 * @method static mixed get(string $slug, mixed $fallback = null)
 * @method static bool has(string $slug)
 * @method static array<string, mixed> all()
 * @method static list<array<string, mixed>> publicSettings()
 *
 * @see SettingManager
 */
class MinoruSetting extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SettingManager::class;
    }
}
