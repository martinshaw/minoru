<?php

namespace Minoru\Laravel\Filament\Resources\Articles\Pages;

use Filament\Resources\Pages\CreateRecord;
use Minoru\Laravel\Filament\Resources\Articles\ArticleResource;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Support\ArticleHtml;
use Minoru\Laravel\Support\ArticleScaffolder;
use Minoru\Laravel\Support\ArticleSeoGenerator;
use Throwable;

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
        /** @var Article $record */
        $record = $this->getRecord();

        $this->populateSeo($record);

        if (! ($this->data['generate_theme'] ?? false)) {
            return;
        }

        app(ArticleScaffolder::class)->scaffoldArticleTheme($record);
    }

    protected function populateSeo(Article $record): void
    {
        $seo = app(ArticleSeoGenerator::class);

        if (! $seo->available() || ! $this->seoIsBlank($record->seo)) {
            return;
        }

        try {
            $record->forceFill(['seo' => $seo->generate($record)])->save();
        } catch (Throwable) {
            // The article is already saved. SEO can be generated later from the edit form.
        }
    }

    /**
     * @param  array<string, mixed>|null  $seo
     */
    protected function seoIsBlank(?array $seo): bool
    {
        return blank($seo['title'] ?? null)
            && blank($seo['description'] ?? null)
            && blank($seo['keywords'] ?? null);
    }
}
