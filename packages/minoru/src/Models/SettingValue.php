<?php

namespace Minoru\Laravel\Models;

use Illuminate\Database\Eloquent\Model;

class SettingValue extends Model
{
    protected $table = 'minoru_setting_values';

    protected $fillable = [
        'slug',
        'value',
        'is_private',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
            'is_private' => 'boolean',
        ];
    }
}
