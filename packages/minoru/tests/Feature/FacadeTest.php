<?php

use Minoru\Laravel\Facades\MinoruArticle;
use Minoru\Laravel\Facades\MinoruForm;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleTag;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Tests\Fixtures\Forms\ContactForm;

it('returns published article payloads for the frontend components', function () {
    $type = articleType();
    $tag = ArticleTag::query()->create(['name' => 'Process', 'slug' => '']);
    $article = publishedArticle($type, ['name' => 'Visible booking']);
    $article->tags()->attach($tag);
    publishedArticle($type, ['name' => 'Related booking'])->tags()->attach($tag);
    Article::query()->create([
        'article_type_id' => $type->id,
        'name' => 'Hidden draft',
        'published_at' => null,
        'content' => '<p>Draft</p>',
    ]);

    $results = MinoruArticle::search(['search' => 'booking', 'tag' => 'process']);

    expect($results)->toHaveCount(2)
        ->and($results[0])->toHaveKeys(['slug', 'name', 'seo', 'tags'])
        ->and($results[0])->not->toHaveKey('content')
        ->and(MinoruArticle::find('hidden-draft'))->toBeNull()
        ->and(MinoruArticle::find('visible-booking'))->toHaveKey('content')
        ->and(MinoruArticle::meta('visible-booking'))->not->toHaveKey('content')
        ->and(MinoruArticle::content('visible-booking')['text'])->toBe('Harbour Line booking copy.')
        ->and(MinoruArticle::related('visible-booking'))->toHaveCount(1)
        ->and(MinoruArticle::sameTags('visible-booking'))->toHaveCount(1)
        ->and(MinoruArticle::tags())->toBe([['name' => 'Process', 'slug' => 'process']])
        ->and(MinoruArticle::types()[0]['slug'])->toBe('journal');
});

it('returns form definitions and stored responses for the frontend hooks', function () {
    $definition = MinoruForm::find(ContactForm::slug());

    expect($definition)->not->toBeNull()
        ->and($definition['slug'])->toBe('contact')
        ->and($definition['name'])->toBe('Contact')
        ->and($definition)->toHaveKeys(['title', 'fields', 'canCreateResponse'])
        ->and(MinoruForm::find('missing-form'))->toBeNull()
        ->and(collect(MinoruForm::search('contact'))->pluck('slug'))->toContain('contact');

    $response = FormResponse::query()->create([
        'form_name' => 'contact',
        'user_id' => 7,
        'data' => ['email' => 'ada@example.test'],
    ]);

    expect(MinoruForm::response('contact', $response->id)['data']['email'])->toBe('ada@example.test')
        ->and(MinoruForm::responses('contact', 7))->toHaveCount(1)
        ->and(MinoruForm::responses('contact', 8))->toHaveCount(0);
});
