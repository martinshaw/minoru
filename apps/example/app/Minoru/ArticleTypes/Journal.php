<?php

namespace App\Minoru\ArticleTypes;

use Minoru\Laravel\Articles\ArticleType;

class Journal extends ArticleType
{
    public static function singularName(): string
    {
        return 'Journal';
    }

    public static function slug(): string
    {
        return 'journal';
    }
}
