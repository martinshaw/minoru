<?php

namespace Minoru\Laravel\Filament\Resources\ArticleTypes\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Minoru\Laravel\Filament\Resources\ArticleTypes\ArticleTypeResource;

class EditArticleType extends EditRecord
{
    protected static string $resource = ArticleTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
