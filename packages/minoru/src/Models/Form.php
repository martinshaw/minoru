<?php

namespace Minoru\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Forms\FormRegistry;

class Form extends Model
{
    protected $table = 'minoru_forms';

    protected $fillable = [
        'name',
        'class_name',
    ];

    public function getRouteKeyName(): string
    {
        return 'name';
    }

    public function responses(): HasMany
    {
        return $this->hasMany(FormResponse::class, 'form_name', 'name');
    }

    public function definition(): FormDefinition
    {
        return app(FormRegistry::class)->definition($this->name);
    }

    public function getTitleAttribute(): string
    {
        return $this->definition()->title();
    }

    public function getDescriptionAttribute(): string
    {
        return $this->definition()->description();
    }

    public function getEnabledAttribute(): bool
    {
        return $this->definition()->canCreateResponse();
    }
}
