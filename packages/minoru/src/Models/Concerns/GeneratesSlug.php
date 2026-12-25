<?php

namespace Minoru\Laravel\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait GeneratesSlug
{
    public static function bootGeneratesSlug(): void
    {
        static::saving(function (Model $model): void {
            $slug = trim((string) $model->getAttribute('slug'));
            $name = trim((string) $model->getAttribute('name'));

            if ($slug === '' && $name !== '') {
                $model->setAttribute('slug', static::uniqueSlug($name, $model->getKey()));
            }
        });
    }

    public static function uniqueSlug(string $name, mixed $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
