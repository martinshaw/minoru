<?php

namespace Minoru\Laravel\Filament\Resources\ArticleTags\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Minoru\Laravel\Filament\Resources\ArticleTags\ArticleTagResource;

class ListArticleTags extends ListRecords
{
    protected static string $resource = ArticleTagResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
