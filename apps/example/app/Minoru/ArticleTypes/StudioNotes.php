<?php

namespace App\Minoru\ArticleTypes;

use Minoru\Laravel\Articles\ArticleType;

class StudioNotes extends ArticleType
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
