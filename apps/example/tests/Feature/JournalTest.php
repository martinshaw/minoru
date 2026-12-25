<?php

use Inertia\Testing\AssertableInertia as Assert;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleTag;
use Minoru\Laravel\Models\ArticleType;

function seedJournalArticle(array $overrides = []): Article
{
    $type = ArticleType::query()->firstOrCreate(['slug' => 'journal'], ['name' => 'Journal']);

    return Article::query()->create(array_merge([
        'article_type_id' => $type->id,
        'name' => 'Published journal note',
        'slug' => 'published-journal-note',
        'published_at' => now(),
        'content' => '<p>Station language for the booking flow.</p>',
        'seo' => [
            'title' => 'Published journal note',
            'description' => 'A public journal note.',
            'keywords' => 'journal',
        ],
    ], $overrides));
}

it('renders the journal, article, and search pages', function () {
    $article = seedJournalArticle();
    $tag = ArticleTag::query()->create(['name' => 'Process', 'slug' => 'process']);
    $article->tags()->attach($tag);

    seedJournalArticle([
        'name' => 'Related journal note',
        'slug' => 'related-journal-note',
        'content' => '<p>Another station note.</p>',
    ])->tags()->attach($tag);

    $this->get('/blog')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studio/blog')
            ->has('articles', 2));

    $this->get('/blog/published-journal-note')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studio/blog-show')
            ->where('article.slug', 'published-journal-note')
            ->has('related', 1)
            ->has('tagged', 1));

    $this->get('/blog/search?q=booking')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studio/blog-search')
            ->where('search', 'booking')
            ->where('tag', '')
            ->has('articles', 1));
});

it('filters journal search by tag', function () {
    $article = seedJournalArticle();
    $tag = ArticleTag::query()->create(['name' => 'Process', 'slug' => 'process']);
    $article->tags()->attach($tag);

    seedJournalArticle([
        'name' => 'Brand journal note',
        'slug' => 'brand-journal-note',
        'content' => '<p>A brand note.</p>',
    ]);

    seedJournalArticle([
        'name' => 'Draft process note',
        'slug' => 'draft-process-note',
        'published_at' => null,
    ])->tags()->attach($tag);

    $this->get('/blog/search?tag=process')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studio/blog-search')
            ->where('search', '')
            ->where('tag', 'process')
            ->has('tags', 1)
            ->has('articles', 1)
            ->where('articles.0.slug', 'published-journal-note'));
});

it('returns not found for a draft article page', function () {
    seedJournalArticle([
        'name' => 'Draft journal note',
        'slug' => 'draft-journal-note',
        'published_at' => null,
    ]);

    $this->get('/blog/draft-journal-note')->assertNotFound();
    $this->getJson('/minoru/articles?search=Draft')->assertOk()->assertJsonCount(0, 'data');
});

it('shows the homepage journal set', function () {
    seedJournalArticle();

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studio/home')
            ->has('articles', 1));
});
