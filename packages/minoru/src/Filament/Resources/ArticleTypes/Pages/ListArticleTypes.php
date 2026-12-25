<?php

namespace Minoru\Laravel\Filament\Resources\ArticleTypes\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Minoru\Laravel\Filament\Resources\ArticleTypes\ArticleTypeResource;

class ListArticleTypes extends ListRecords
{
    protected static string $resource = ArticleTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
