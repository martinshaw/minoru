<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Filament\Resources\Articles\Pages\ListArticles;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleTag;
use Minoru\Laravel\Models\ArticleType;
use Minoru\Laravel\Support\ArticleTransfer;
use Minoru\Laravel\Tests\Fixtures\User;

function transferEditor(): User
{
    return User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);
}

function transferArticle(array $overrides = []): Article
{
    app(ArticleTypeRegistry::class)->sync();

    $type = ArticleType::query()->where('slug', 'journal')->firstOrFail();

    return Article::query()->create(array_merge([
        'article_type_id' => $type->id,
        'name' => 'Opening note',
        'slug' => '',
        'published_at' => now(),
        'content' => '<p>Original copy.</p>',
        'author_id' => User::query()->where('email', 'editor@example.test')->value('id'),
    ], $overrides));
}

it('assigns a uuid when an article is created and keeps it after a later save', function () {
    transferEditor();
    $article = transferArticle();
    $uuid = $article->uuid;

    expect(Str::isUuid($uuid))->toBeTrue();

    $article->update(['name' => 'Renamed note', 'uuid' => (string) Str::uuid()]);

    expect($article->fresh()->uuid)->toBe($uuid)
        ->and($article->fresh()->name)->toBe('Renamed note');
});

it('exports articles with their uuid and html', function () {
    transferEditor();
    $article = transferArticle();
    $tag = ArticleTag::query()->create(['name' => 'Process', 'slug' => '']);
    $article->tags()->sync([$tag->id]);

    $payload = app(ArticleTransfer::class)->payload();

    expect($payload['articles'])->toHaveCount(1)
        ->and($payload['articles'][0]['uuid'])->toBe($article->uuid)
        ->and($payload['articles'][0]['slug'])->toBe('opening-note')
        ->and($payload['articles'][0]['content'])->toBe('<p>Original copy.</p>')
        ->and($payload['articles'][0]['tags'][0]['slug'])->toBe('process')
        ->and($payload['articles'][0]['author_email'])->toBe('editor@example.test');
});

it('creates missing articles and skips existing uuids unless overwrite is enabled', function () {
    transferEditor();
    $article = transferArticle();
    $uuid = $article->uuid;

    $incoming = [
        'version' => 1,
        'articles' => [
            [
                'uuid' => $uuid,
                'name' => 'Changed note',
                'slug' => 'opening-note',
                'type' => ['name' => 'Journal', 'slug' => 'journal'],
                'tags' => [],
                'content' => '<p>Changed copy.</p>',
            ],
            [
                'uuid' => (string) Str::uuid(),
                'name' => 'Imported note',
                'slug' => 'imported-note',
                'type' => ['name' => 'Journal', 'slug' => 'journal'],
                'tags' => [['name' => 'Writing', 'slug' => 'writing']],
                'content' => '<p>Imported copy.</p>',
            ],
        ],
    ];

    $transfer = app(ArticleTransfer::class);

    expect($transfer->import(json_encode($incoming), false))->toBe([
        'created' => 1,
        'updated' => 0,
        'skipped' => 1,
        'failed' => 0,
    ])
        ->and($article->fresh()->name)->toBe('Opening note')
        ->and($article->fresh()->content)->toBe('<p>Original copy.</p>')
        ->and(Article::query()->where('slug', 'imported-note')->value('content'))->toBe('<p>Imported copy.</p>');

    $unknown = $incoming;
    $unknown['articles'][1]['uuid'] = (string) Str::uuid();
    $unknown['articles'][1]['slug'] = 'unknown-type-note';
    $unknown['articles'][1]['type'] = ['name' => 'Missing', 'slug' => 'missing-type'];

    expect($transfer->import(json_encode($unknown), false))->toMatchArray([
        'created' => 0,
        'failed' => 1,
    ]);

    expect($transfer->import(json_encode($incoming), true))->toMatchArray([
        'created' => 0,
        'updated' => 2,
        'skipped' => 0,
    ])
        ->and($article->fresh()->name)->toBe('Changed note')
        ->and($article->fresh()->content)->toBe('<p>Changed copy.</p>')
        ->and($article->fresh()->uuid)->toBe($uuid);
});

it('imports from the articles list and leaves overwrite off by default', function () {
    $editor = transferEditor();
    $this->actingAs($editor);

    $article = transferArticle();
    $payload = [
        'version' => 1,
        'articles' => [[
            'uuid' => $article->uuid,
            'name' => 'Panel overwrite',
            'slug' => $article->slug,
            'type' => ['name' => 'Journal', 'slug' => 'journal'],
            'content' => '<p>Panel copy.</p>',
        ]],
    ];

    Storage::fake('local');

    Livewire::test(ListArticles::class)
        ->assertSee('Export')
        ->assertSee('Import')
        ->callAction('export')
        ->assertFileDownloaded('articles-'.now()->format('Y-m-d').'.json');

    Livewire::test(ListArticles::class)
        ->callAction('import', data: [
            'file' => UploadedFile::fake()->createWithContent('articles.json', json_encode($payload)),
        ])
        ->assertHasNoActionErrors();

    expect($article->fresh()->name)->toBe('Opening note');

    Livewire::test(ListArticles::class)
        ->callAction('import', data: [
            'file' => UploadedFile::fake()->createWithContent('articles.json', json_encode($payload)),
            'overwrite' => true,
        ])
        ->assertHasNoActionErrors();

    expect($article->fresh()->name)->toBe('Panel overwrite')
        ->and($article->fresh()->content)->toBe('<p>Panel copy.</p>');
});
