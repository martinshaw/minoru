<?php

namespace Minoru\Laravel\Support;

use Minoru\Laravel\Ai\ArticleSeoAgent;
use Minoru\Laravel\Models\Article;
use RuntimeException;

class ArticleSeoGenerator
{
    public function available(): bool
    {
        return (bool) config('minoru.articles.seo.enabled')
            && filled(config('minoru.articles.seo.provider'));
    }

    public function unavailableReason(): string
    {
        if (! config('minoru.articles.seo.enabled')) {
            return 'Article SEO generation is disabled in Minoru config.';
        }

        if (! filled(config('minoru.articles.seo.provider'))) {
            return 'Article SEO generation needs a provider in Minoru config.';
        }

        return 'Article SEO generation is unavailable.';
    }

    /**
     * @return array{title: string, description: string, keywords: string}
     */
    public function generate(Article $article): array
    {
        if (! $this->available()) {
            throw new RuntimeException($this->unavailableReason());
        }

        $provider = (string) config('minoru.articles.seo.provider');
        $model = config('minoru.articles.seo.model');
        $prompt = "Article name:\n{$article->name}\n\nArticle text:\n{$article->content_text}";

        $response = (new ArticleSeoAgent)->prompt(
            $prompt,
            provider: $provider,
            model: filled($model) ? (string) $model : null,
        );

        return [
            'title' => (string) $response['title'],
            'description' => (string) $response['description'],
            'keywords' => (string) $response['keywords'],
        ];
    }
}
