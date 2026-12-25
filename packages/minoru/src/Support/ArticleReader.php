<?php

namespace Minoru\Laravel\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleTag;
use Minoru\Laravel\Models\ArticleType;

class ArticleReader
{
    /** @var array<string, array<string, mixed>|null> */
    protected array $published = [];

    public function __construct(
        protected ArticleQuery $query,
        protected ArticlePresenter $presenter,
    ) {}

    /**
     * Published article metadata, ready for MinoruArticleSet.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function search(array $filters = []): array
    {
        return array_values($this->query->published($filters)
            ->get()
            ->map(fn (Article $article) => $this->presenter->meta($article))
            ->all());
    }

    /**
     * Full published article, ready for MinoruArticle.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $slug): ?array
    {
        if (array_key_exists($slug, $this->published)) {
            return $this->published[$slug];
        }

        $article = $this->publishedArticle($slug);

        return $this->published[$slug] = $article ? $this->presenter->full($article) : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function findOrFail(string $slug): array
    {
        $article = $this->find($slug);

        if ($article === null) {
            throw (new ModelNotFoundException)->setModel(Article::class, [$slug]);
        }

        return $article;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function meta(string $slug): ?array
    {
        $article = $this->find($slug);

        if ($article === null) {
            return null;
        }

        unset($article['content']);

        return $article;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function content(string $slug): ?array
    {
        return $this->find($slug)['content'] ?? null;
    }

    /**
     * Other published articles of the same type.
     *
     * @return list<array<string, mixed>>
     */
    public function related(string $slug, int $limit = 3): array
    {
        $article = $this->publishedArticle($slug);

        if ($article === null) {
            return [];
        }

        return $this->searchMeta(
            Article::query()
                ->published()
                ->where('article_type_id', $article->article_type_id)
                ->whereKeyNot($article->id)
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit($this->limit($limit))
        );
    }

    /**
     * Other published articles that share at least one tag.
     *
     * @return list<array<string, mixed>>
     */
    public function sameTags(string $slug, int $limit = 3): array
    {
        $article = $this->publishedArticle($slug);

        if ($article === null) {
            return [];
        }

        $tagIds = $article->tags()->pluck('minoru_article_tags.id');

        if ($tagIds->isEmpty()) {
            return [];
        }

        return $this->searchMeta(
            Article::query()
                ->published()
                ->whereKeyNot($article->id)
                ->whereHas('tags', fn ($query) => $query->whereIn('minoru_article_tags.id', $tagIds))
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit($this->limit($limit))
        );
    }

    /**
     * @return list<array{name: string, slug: string}>
     */
    public function tags(): array
    {
        return ArticleTag::query()
            ->orderBy('name')
            ->get(['name', 'slug'])
            ->map(fn (ArticleTag $tag) => [
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{name: string, slug: string}>
     */
    public function types(): array
    {
        return ArticleType::query()
            ->orderBy('name')
            ->get(['name', 'slug'])
            ->map(fn (ArticleType $type) => [
                'name' => $type->name,
                'slug' => $type->slug,
            ])
            ->values()
            ->all();
    }

    protected function publishedArticle(string $slug): ?Article
    {
        return Article::query()
            ->published()
            ->with(['type', 'author', 'tags'])
            ->where('slug', $slug)
            ->first();
    }

    /**
     * @param  Builder<Article>  $query
     * @return list<array<string, mixed>>
     */
    protected function searchMeta($query): array
    {
        return array_values($query
            ->with(['type', 'author', 'tags'])
            ->get()
            ->map(fn (Article $article) => $this->presenter->meta($article))
            ->all());
    }

    protected function limit(int $limit): int
    {
        return max(1, min($limit, 50));
    }
}
