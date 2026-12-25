<?php

namespace Minoru\Laravel\Filament\Resources\ArticleTags\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Minoru\Laravel\Filament\Resources\ArticleTags\ArticleTagResource;

class EditArticleTag extends EditRecord
{
    protected static string $resource = ArticleTagResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
