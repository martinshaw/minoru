<?php

namespace Minoru\Laravel\Filament\Resources\ArticleTypes\Pages;

use Filament\Resources\Pages\ViewRecord;
use Minoru\Laravel\Filament\Resources\ArticleTypes\ArticleTypeResource;

class ViewArticleType extends ViewRecord
{
    protected static string $resource = ArticleTypeResource::class;
}
