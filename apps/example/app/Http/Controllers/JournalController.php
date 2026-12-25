<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleTag;
use Minoru\Laravel\Support\ArticlePresenter;
use Minoru\Laravel\Support\ArticleQuery;

class JournalController extends Controller
{
    public function __construct(
        protected ArticleQuery $articles,
        protected ArticlePresenter $presenter,
    ) {}

    public function index(): Response
    {
        return Inertia::render('studio/blog', [
            'articles' => $this->set(['limit' => 12]),
        ]);
    }

    public function search(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $tag = trim((string) $request->query('tag', ''));
        $filters = ['limit' => 20];

        if ($search !== '') {
            $filters['search'] = $search;
        }

        if ($tag !== '') {
            $filters['tag'] = $tag;
        }

        return Inertia::render('studio/blog-search', [
            'search' => $search,
            'tag' => $tag,
            'tags' => ArticleTag::query()->orderBy('name')->get(['name', 'slug']),
            'articles' => $search === '' && $tag === '' ? [] : $this->set($filters),
        ]);
    }

    public function show(string $slug): Response
    {
        $article = Article::query()->published()->where('slug', $slug)->firstOrFail();
        $payload = $this->presenter->full($article);

        $related = Article::query()
            ->published()
            ->where('article_type_id', $article->article_type_id)
            ->whereKeyNot($article->id)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
            ->map(fn (Article $item) => $this->presenter->meta($item))
            ->values();

        $tagIds = $article->tags()->pluck('minoru_article_tags.id');

        $tagged = Article::query()
            ->published()
            ->whereKeyNot($article->id)
            ->whereHas('tags', fn ($query) => $query->whereIn('minoru_article_tags.id', $tagIds))
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
            ->map(fn (Article $item) => $this->presenter->meta($item))
            ->values();

        return Inertia::render('studio/blog-show', [
            'article' => $payload,
            'related' => $related,
            'tagged' => $tagged,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    protected function set(array $filters): array
    {
        return array_values($this->articles->published($filters)
            ->get()
            ->map(fn (Article $article) => $this->presenter->meta($article))
            ->all());
    }
}
