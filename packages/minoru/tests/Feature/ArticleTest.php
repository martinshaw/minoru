<?php

use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Minoru\Laravel\Ai\ArticleSeoAgent;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Filament\Resources\Articles\Pages\CreateArticle;
use Minoru\Laravel\Filament\Resources\Articles\Pages\EditArticle;
use Minoru\Laravel\Filament\Resources\Articles\Pages\ListArticles;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleTag;
use Minoru\Laravel\Models\ArticleType;
use Minoru\Laravel\Support\ArticleHtml;
use Minoru\Laravel\Support\ArticleSeoGenerator;
use Minoru\Laravel\Support\ArticleText;
use Minoru\Laravel\Tests\Fixtures\User;

function articleType(string $name = 'Journal'): ArticleType
{
    app(ArticleTypeRegistry::class)->sync();

    return ArticleType::query()->where('slug', Str::slug($name))->firstOrFail();
}

function publishedArticle(ArticleType $type, array $overrides = []): Article
{
    return Article::query()->create(array_merge([
        'article_type_id' => $type->id,
        'name' => 'Published note',
        'slug' => '',
        'published_at' => now(),
        'content' => '<p>Harbour Line booking copy.</p>',
    ], $overrides));
}

it('generates a slug on the first save and keeps it after a later name change', function () {
    $type = articleType();

    expect($type->slug)->toBe('journal');

    $type->update(['name' => 'Journal renamed']);

    app(ArticleTypeRegistry::class)->sync();

    expect($type->fresh()->slug)->toBe('journal')
        ->and($type->fresh()->name)->toBe('Journal');
});

it('extracts plain text from article html', function () {
    expect(ArticleText::fromHtml('<p>Hello <strong>studio</strong></p>'))->toBe('Hello studio');

    $article = publishedArticle(articleType(), [
        'content' => '<p>Quiet <em>mark</em></p>',
    ]);

    expect($article->content_text)->toBe('Quiet mark');
});

it('hides drafts from the public article api and search', function () {
    $type = articleType();
    publishedArticle($type, ['name' => 'Visible booking', 'content' => '<p>Platform language</p>']);
    Article::query()->create([
        'article_type_id' => $type->id,
        'name' => 'Hidden draft',
        'published_at' => null,
        'content' => '<p>Platform language</p>',
    ]);

    $this->getJson('/minoru/articles?search=Platform')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Visible booking');

    $this->getJson('/minoru/articles/hidden-draft')->assertNotFound();
    $this->getJson('/minoru/articles/hidden-draft/meta')->assertNotFound();
    $this->getJson('/minoru/articles/hidden-draft/content')->assertNotFound();
    $this->getJson('/minoru/articles/visible-booking')->assertOk()
        ->assertJsonPath('slug', 'visible-booking')
        ->assertJsonPath('content.text', 'Platform language');
});

it('filters published articles by type and tag', function () {
    $journal = articleType('Journal');
    $notes = articleType('Studio notes');
    $process = ArticleTag::query()->create(['name' => 'Process', 'slug' => '']);
    $brand = ArticleTag::query()->create(['name' => 'Brand', 'slug' => '']);

    $kept = publishedArticle($journal, ['name' => 'Critique']);
    $kept->tags()->attach($process);
    publishedArticle($notes, ['name' => 'Identity'])->tags()->attach($brand);
    publishedArticle($journal, ['name' => 'Other journal']);

    $this->getJson('/minoru/articles?type=journal&tag=process')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'critique');

    $this->getJson('/minoru/articles?type_except=studio-notes&tag_except=brand')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('includes the author name and omits content from meta', function () {
    $author = User::query()->create([
        'name' => 'Northline Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
    ]);

    publishedArticle(articleType(), ['author_id' => $author->id]);

    $this->getJson('/minoru/articles/published-note/meta')
        ->assertOk()
        ->assertJsonPath('author.name', 'Northline Editor')
        ->assertJsonMissingPath('content');
});

it('generates seo with a fake laravel ai response', function () {
    config([
        'minoru.articles.seo.enabled' => true,
        'minoru.articles.seo.provider' => 'openai',
        'minoru.articles.seo.model' => 'gpt-test',
    ]);

    ArticleSeoAgent::fake([
        [
            'title' => 'Generated title',
            'description' => 'Generated description',
            'keywords' => 'generated, keywords',
        ],
    ]);

    $article = publishedArticle(articleType());
    $seo = app(ArticleSeoGenerator::class)->generate($article);

    expect($seo)->toMatchArray([
        'title' => 'Generated title',
        'description' => 'Generated description',
        'keywords' => 'generated, keywords',
    ]);
});

it('refuses seo generation when the provider is unset', function () {
    config([
        'minoru.articles.seo.enabled' => true,
        'minoru.articles.seo.provider' => null,
    ]);

    $article = publishedArticle(articleType());

    expect(fn () => app(ArticleSeoGenerator::class)->generate($article))
        ->toThrow(RuntimeException::class, 'provider');
});

it('renders a rich editor document as HTML', function () {
    expect(ArticleHtml::toHtml([
        'type' => 'doc',
        'content' => [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Hello']]],
        ],
    ]))->toBe('<p>Hello</p>');
});

it('lists panel articles from newest created_at to oldest', function () {
    $editor = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $this->actingAs($editor);

    $type = articleType();
    $older = publishedArticle($type, [
        'name' => 'Older article',
        'published_at' => now(),
    ]);
    $newer = publishedArticle($type, [
        'name' => 'Newer article',
        'published_at' => now()->subDays(10),
    ]);

    $older->forceFill(['created_at' => now()->subDay()])->save();
    $newer->forceFill(['created_at' => now()])->save();

    Livewire::test(ListArticles::class)
        ->assertCanSeeTableRecords([$newer->fresh(), $older->fresh()], inOrder: true);
});

it('publishes and unpublishes from the article form and table', function () {
    config(['minoru.articles.public_path' => '/blog/{slug}']);

    $editor = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $this->actingAs($editor);

    $article = publishedArticle(articleType(), [
        'published_at' => null,
        'name' => 'Draft note',
    ]);

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->assertSee('Publish')
        ->callAction(TestAction::make('publish')->schemaComponent('form-actions', 'content'));

    expect($article->fresh()->published_at)->not->toBeNull();

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->assertSee('Unpublish')
        ->assertSee('Open article')
        ->callAction(TestAction::make('publish')->schemaComponent('form-actions', 'content'));

    expect($article->fresh()->published_at)->toBeNull();

    Livewire::test(ListArticles::class)
        ->callTableAction('publish', $article);

    expect($article->fresh()->published_at)->not->toBeNull();

    Livewire::test(ListArticles::class)
        ->assertTableActionVisible('openArticle', $article)
        ->callTableAction('publish', $article);

    expect($article->fresh()->published_at)->toBeNull();

    Livewire::test(ListArticles::class)
        ->assertTableActionHidden('openArticle', $article->fresh());
});

it('asks for confirmation before changing an article slug', function () {
    $editor = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $this->actingAs($editor);

    $article = publishedArticle(articleType(), [
        'name' => 'Slug note',
        'slug' => 'slug-note',
    ]);

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->fillForm(['name' => 'Slug note renamed'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertActionNotMounted('confirmSlugChange');

    expect($article->fresh()->slug)->toBe('slug-note')
        ->and($article->fresh()->name)->toBe('Slug note renamed');

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->fillForm(['slug' => 'renamed-slug'])
        ->assertSee('Changing the slug changes the public article address.')
        ->call('save')
        ->assertActionMounted('confirmSlugChange');

    expect($article->fresh()->slug)->toBe('slug-note');

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->fillForm(['slug' => 'renamed-slug'])
        ->call('save')
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect($article->fresh()->slug)->toBe('renamed-slug');
});

it('collapses the SEO section on a new article and fills it on save', function () {
    config([
        'minoru.articles.seo.enabled' => true,
        'minoru.articles.seo.provider' => 'openai',
        'minoru.articles.seo.model' => 'gpt-test',
    ]);

    ArticleSeoAgent::fake([
        [
            'title' => 'Generated title',
            'description' => 'Generated description',
            'keywords' => 'generated, keywords',
        ],
    ]);

    $editor = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $this->actingAs($editor)
        ->get('/client/articles/create')
        ->assertOk()
        ->assertSee('SEO will be populated by AI when the article is saved.');

    Livewire::test(CreateArticle::class)
        ->fillForm([
            'name' => 'Generated seo note',
            'article_type_id' => articleType()->id,
            'content' => '<p>Draft copy.</p>',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Article::query()->where('slug', 'generated-seo-note')->value('seo'))->toMatchArray([
        'title' => 'Generated title',
        'description' => 'Generated description',
        'keywords' => 'generated, keywords',
    ]);

    $article = publishedArticle(articleType(), ['name' => 'Existing note']);

    $this->actingAs($editor)
        ->get('/client/articles/'.$article->getRouteKey().'/edit')
        ->assertOk()
        ->assertDontSee('SEO will be populated by AI when the article is saved.');
});

it('creates an article with a manual slug without asking for confirmation', function () {
    $editor = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $this->actingAs($editor);

    $type = articleType();

    Livewire::test(CreateArticle::class)
        ->fillForm([
            'name' => 'Manual slug',
            'slug' => 'manual-slug',
            'article_type_id' => $type->id,
            'content' => '<p>Draft copy.</p>',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Article::query()->where('slug', 'manual-slug')->exists())->toBeTrue();
});

it('shows the article UUID at the bottom of the edit form', function () {
    $editor = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $this->actingAs($editor);

    $article = publishedArticle(articleType());

    expect($article->uuid)->not->toBeEmpty();

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->assertSee('UUID '.$article->uuid);

    Livewire::test(CreateArticle::class)
        ->assertDontSee('UUID ');
});

it('clears published at from the article form', function () {
    $editor = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $this->actingAs($editor);

    $article = publishedArticle(articleType());

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->assertFormComponentActionExists('published_at', 'clearPublishedAt')
        ->callFormComponentAction('published_at', 'clearPublishedAt')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($article->fresh()->published_at)->toBeNull();
});

it('saves article HTML source from the panel editor', function () {
    $editor = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $this->actingAs($editor);

    $article = publishedArticle(articleType(), [
        'content' => '<p>Original copy.</p>',
    ]);

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->fillForm([
            'html_source' => true,
            'html' => '<p>Edited source.</p>',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($article->fresh()->content)->toBe('<p>Edited source.</p>')
        ->and($article->fresh()->content_text)->toBe('Edited source.');
});

it('scaffolds article types, articles, and theme files', function () {
    $output = sys_get_temp_dir().'/minoru-articles-'.uniqid();
    $types = sys_get_temp_dir().'/minoru-article-types-'.uniqid();
    config([
        'minoru.frontend.output' => $output,
        'minoru.articles.types.classes' => [],
        'minoru.articles.types.discover_in' => $types,
        'minoru.articles.types.discover_namespace' => 'Minoru\\Laravel\\Tests\\GeneratedTypes',
    ]);
    ArticleType::query()->delete();

    $this->artisan('minoru:make:article-type', ['name' => 'Journal'])->assertSuccessful();
    $this->artisan('minoru:make:article', ['name' => 'Opening note', '--type' => 'journal', '--theme' => true])->assertSuccessful();
    $this->artisan('minoru:make:article-tag', ['name' => 'Process'])->assertSuccessful();

    $article = Article::query()->where('slug', 'opening-note')->first();

    expect($article)->not->toBeNull()
        ->and($article->published_at)->toBeNull()
        ->and(File::exists($output.'/articles/MinoruArticleSet.tsx'))->toBeTrue()
        ->and(File::exists($output.'/articles/hooks/useMinoruArticle.ts'))->toBeTrue()
        ->and(File::get($output.'/articles/types.ts'))->toContain('export type MinoruArticle')
        ->and(File::exists($output.'/themes/articles.css'))->toBeTrue()
        ->and(File::exists($output.'/themes/journal.css'))->toBeTrue()
        ->and(File::get($output.'/themes/journal.css'))->toContain('.minoru-article--type-journal')
        ->and(File::exists($output.'/themes/journal/opening-note.css'))->toBeTrue()
        ->and(File::get($output.'/themes/journal/opening-note.css'))->toContain('.minoru-article--opening-note')
        ->and(File::get($output.'/themes/base.css'))->toContain('.minoru-article__content')
        ->and(ArticleTag::query()->where('slug', 'process')->exists())->toBeTrue();

    File::put($output.'/themes/articles.css', '/* edited */');
    $this->artisan('minoru:generate')->assertSuccessful();

    expect(File::get($output.'/themes/articles.css'))->toBe('/* edited */')
        ->and(File::get($output.'/articles/MinoruArticleContent.tsx'))->toContain('dangerouslySetInnerHTML')
        ->and(File::get($output.'/articles/MinoruArticleSet.tsx'))->toContain('children(article)');

    File::deleteDirectory($output);
});
