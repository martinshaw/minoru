<?php

namespace Minoru\Laravel\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Minoru\Laravel\Models\Concerns\GeneratesSlug;
use Minoru\Laravel\Support\ArticleText;

class Article extends Model
{
    use GeneratesSlug;

    protected $table = 'minoru_articles';

    protected $fillable = [
        'article_type_id',
        'name',
        'slug',
        'published_at',
        'theming_file',
        'author_id',
        'seo',
        'content',
        'content_text',
        'html_source',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'seo' => 'array',
            'html_source' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Article $article): void {
            $article->content_text = ArticleText::fromHtml($article->content);
        });
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ArticleType::class, 'article_type_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'author_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ArticleTag::class, 'minoru_article_article_tag', 'article_id', 'article_tag_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }
}
