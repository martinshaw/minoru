<?php

namespace Minoru\Laravel\Filament\Resources\ArticleTypes\Pages;

use Filament\Resources\Pages\CreateRecord;
use Minoru\Laravel\Filament\Resources\ArticleTypes\ArticleTypeResource;
use Minoru\Laravel\Models\ArticleType;
use Minoru\Laravel\Support\ArticleScaffolder;

class CreateArticleType extends CreateRecord
{
    protected static string $resource = ArticleTypeResource::class;

    protected function afterCreate(): void
    {
        /** @var ArticleType $record */
        $record = $this->getRecord();
        app(ArticleScaffolder::class)->scaffoldTypeTheme($record);
    }
}
