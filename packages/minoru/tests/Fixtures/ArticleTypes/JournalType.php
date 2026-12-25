<?php

namespace Minoru\Laravel\Tests\Fixtures\ArticleTypes;

use Minoru\Laravel\Articles\ArticleType;

class JournalType extends ArticleType
{
    public static function name(): string
    {
        return 'Journal';
    }

    public static function slug(): string
    {
        return 'journal';
    }
}
