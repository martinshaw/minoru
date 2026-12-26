<?php

namespace Minoru\Laravel\Tests\Fixtures\ArticleTypes;

use Minoru\Laravel\Articles\ArticleType;

class StudioNotesType extends ArticleType
{
    public static function singularName(): string
    {
        return 'Studio notes';
    }

    public static function slug(): string
    {
        return 'studio-notes';
    }
}
