<?php

namespace Minoru\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Minoru\Laravel\Support\ArticleReader;

/**
 * @method static list<array<string, mixed>> search(array $filters = [])
 * @method static array<string, mixed>|null find(string $slug)
 * @method static array<string, mixed> findOrFail(string $slug)
 * @method static array<string, mixed>|null meta(string $slug)
 * @method static array<string, mixed>|null content(string $slug)
 * @method static list<array<string, mixed>> related(string $slug, int $limit = 3)
 * @method static list<array<string, mixed>> sameTags(string $slug, int $limit = 3)
 * @method static list<array{name: string, slug: string}> tags()
 * @method static list<array{name: string, slug: string}> types()
 *
 * @see ArticleReader
 */
class MinoruArticle extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ArticleReader::class;
    }
}
