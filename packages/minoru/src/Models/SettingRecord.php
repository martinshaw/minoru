<?php

namespace Minoru\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Minoru\Laravel\Settings\SettingDefinition;
use Minoru\Laravel\Settings\SettingRegistry;

class SettingRecord extends Model
{
    protected $table = 'minoru_settings';

    protected $fillable = [
        'slug',
        'class_name',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function definition(): SettingDefinition
    {
        return app(SettingRegistry::class)->definition($this->slug);
    }
}
