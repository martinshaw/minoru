<?php

use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Filament\Resources\Articles\Pages\CreateArticle;
use Minoru\Laravel\Filament\Resources\ArticleTypes\Pages\ListArticleTypes;
use Minoru\Laravel\Filament\Resources\ArticleTypes\Pages\ViewArticleType;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleType;
use Minoru\Laravel\Support\ArticleTransfer;
use Minoru\Laravel\Tests\Fixtures\ArticleTypes\JournalType;
use Minoru\Laravel\Tests\Fixtures\User;

function typeEditor(): User
{
    return User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);
}

it('syncs discovered article type classes into the registry table', function () {
    $journal = ArticleType::query()->where('slug', 'journal')->firstOrFail();

    expect($journal->name)->toBe('Journal')
        ->and($journal->class_name)->toBe(JournalType::class)
        ->and($journal->theming_file)->toBe('themes/journal.css')
        ->and(app(ArticleTypeRegistry::class)->isDiscovered('journal'))->toBeTrue();
});

it('keeps the article type pages read only', function () {
    $editor = typeEditor();
    $type = ArticleType::query()->where('slug', 'journal')->firstOrFail();

    $this->actingAs($editor)
        ->get('/client/article-types')
        ->assertOk()
        ->assertSee('Journal')
        ->assertDontSee('New article type');

    $this->actingAs($editor)
        ->get('/client/article-types/create')
        ->assertNotFound();

    $this->actingAs($editor)
        ->get('/client/article-types/'.$type->getRouteKey().'/edit')
        ->assertNotFound();

    $this->actingAs($editor)
        ->get('/client/article-types/'.$type->getRouteKey())
        ->assertOk()
        ->assertSee('Journal')
        ->assertSee('themes/journal.css');

    Livewire::actingAs($editor)
        ->test(ViewArticleType::class, ['record' => $type->getRouteKey()])
        ->assertSee('Journal');

    Livewire::actingAs($editor)
        ->test(ListArticleTypes::class)
        ->assertDontSee('New article type');
});

it('keeps an undiscovered type that still has articles and blocks new use', function () {
    $legacy = ArticleType::query()->create([
        'name' => 'Legacy notes',
        'slug' => 'legacy-notes',
        'theming_file' => 'themes/legacy-notes.css',
    ]);

    Article::query()->create([
        'article_type_id' => $legacy->id,
        'name' => 'Legacy article',
        'slug' => 'legacy-article',
        'content' => '<p>Kept.</p>',
    ]);

    app(ArticleTypeRegistry::class)->sync();

    expect(ArticleType::query()->where('slug', 'legacy-notes')->exists())->toBeTrue()
        ->and(ArticleType::query()->where('slug', 'legacy-notes')->value('class_name'))->toBeNull()
        ->and(app(ArticleTypeRegistry::class)->isDiscovered('legacy-notes'))->toBeFalse();

    $this->actingAs(typeEditor());

    Livewire::test(CreateArticle::class)
        ->assertDontSee('Legacy notes');

    $result = app(ArticleTransfer::class)->import(json_encode([
        'version' => 1,
        'articles' => [[
            'uuid' => (string) str()->uuid(),
            'name' => 'Imported legacy',
            'slug' => 'imported-legacy',
            'type' => ['name' => 'Legacy notes', 'slug' => 'legacy-notes'],
            'content' => '<p>Nope.</p>',
        ]],
    ]), false);

    expect($result['failed'])->toBe(1)
        ->and(Article::query()->where('slug', 'imported-legacy')->exists())->toBeFalse();
});

it('scaffolds an article type class and theme from the make command', function () {
    $output = sys_get_temp_dir().'/minoru-type-theme-'.uniqid();
    $types = sys_get_temp_dir().'/minoru-article-types-'.uniqid();
    config([
        'minoru.frontend.output' => $output,
        'minoru.articles.types.classes' => [],
        'minoru.articles.types.discover_in' => $types,
        'minoru.articles.types.discover_namespace' => 'Minoru\\Laravel\\Tests\\GeneratedMakeTypes',
    ]);
    ArticleType::query()->delete();
    app()->forgetInstance(ArticleTypeRegistry::class);

    $this->artisan('minoru:make:article-type', ['name' => 'Journal'])->assertSuccessful();

    expect(File::get($types.'/Journal.php'))
        ->toContain('class Journal extends ArticleType')
        ->toContain("return 'journal'")
        ->and(File::exists($output.'/themes/journal.css'))->toBeTrue()
        ->and(ArticleType::query()->where('slug', 'journal')->value('class_name'))
        ->toBe('Minoru\\Laravel\\Tests\\GeneratedMakeTypes\\Journal');

    File::deleteDirectory($output);
    File::deleteDirectory($types);
});
