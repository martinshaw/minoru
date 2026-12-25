<?php

namespace Minoru\Laravel\Filament\Resources\Articles\Pages;

use Filament\Resources\Pages\CreateRecord;
use Minoru\Laravel\Filament\Resources\Articles\ArticleResource;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Support\ArticleHtml;
use Minoru\Laravel\Support\ArticleScaffolder;

class CreateArticle extends CreateRecord
{
    protected static string $resource = ArticleResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if ($this->data['html_source'] ?? false) {
            $data['content'] = (string) ($this->data['html'] ?? '');
        } else {
            $data['content'] = ArticleHtml::toHtml($data['content'] ?? '');
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        if (! ($this->data['generate_theme'] ?? false)) {
            return;
        }

        /** @var Article $record */
        $record = $this->getRecord();
        app(ArticleScaffolder::class)->scaffoldArticleTheme($record);
    }
}
