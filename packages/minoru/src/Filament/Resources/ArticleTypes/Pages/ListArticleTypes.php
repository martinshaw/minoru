<?php

namespace Minoru\Laravel\Filament\Resources\ArticleTypes\Pages;

use Filament\Resources\Pages\ListRecords;
use Minoru\Laravel\Filament\Resources\ArticleTypes\ArticleTypeResource;

class ListArticleTypes extends ListRecords
{
    protected static string $resource = ArticleTypeResource::class;
}
