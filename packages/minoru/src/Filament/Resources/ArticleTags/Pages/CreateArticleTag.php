<?php

namespace Minoru\Laravel\Filament\Resources\ArticleTags\Pages;

use Filament\Resources\Pages\CreateRecord;
use Minoru\Laravel\Filament\Resources\ArticleTags\ArticleTagResource;

class CreateArticleTag extends CreateRecord
{
    protected static string $resource = ArticleTagResource::class;
}
