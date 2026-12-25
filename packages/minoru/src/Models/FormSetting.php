<?php

namespace Minoru\Laravel\Models;

use Illuminate\Database\Eloquent\Model;

class FormSetting extends Model
{
    protected $table = 'minoru_form_settings';

    protected $fillable = [
        'form_name',
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }
}
