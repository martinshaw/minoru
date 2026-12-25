<?php

namespace Minoru\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Minoru\Laravel\Support\FormReader;

/**
 * @method static array<string, mixed>|null find(string $name)
 * @method static array<string, mixed> findOrFail(string $name)
 * @method static list<array<string, mixed>> all()
 * @method static list<array<string, mixed>> search(string $query)
 * @method static array<string, mixed>|null response(string $form, int $id)
 * @method static list<array<string, mixed>> responses(string $form, ?int $userId = null, int $limit = 20)
 *
 * @see FormReader
 */
class MinoruForm extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return FormReader::class;
    }
}
