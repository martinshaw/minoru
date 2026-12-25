<?php

namespace Minoru\Laravel\Support;

use Minoru\Laravel\Models\Article;

class ArticlePresenter
{
    /**
     * @return array<string, mixed>
     */
    public function meta(Article $article): array
    {
        $article->loadMissing(['type', 'author', 'tags']);

        return [
            'id' => $article->id,
            'name' => $article->name,
            'slug' => $article->slug,
            'published_at' => $article->published_at?->toIso8601String(),
            'author' => $article->author ? ['name' => $article->author->name] : null,
            'type' => $article->type ? [
                'name' => $article->type->name,
                'slug' => $article->type->slug,
            ] : null,
            'tags' => $article->tags->map(fn ($tag) => [
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])->values()->all(),
            'seo' => [
                'title' => $article->seo['title'] ?? $article->name,
                'description' => $article->seo['description'] ?? null,
                'keywords' => $article->seo['keywords'] ?? null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function content(Article $article): array
    {
        $article->loadMissing('type');

        return [
            'slug' => $article->slug,
            'html' => (string) $article->content,
            'text' => (string) $article->content_text,
            'styles' => ArticleTheme::stylesFor($article),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function full(Article $article): array
    {
        return [
            ...$this->meta($article),
            'content' => $this->content($article),
        ];
    }
}
