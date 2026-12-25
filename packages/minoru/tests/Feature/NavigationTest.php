<?php

use Minoru\Laravel\Tests\Fixtures\User;

it('groups forms, articles, and settings in the panel sidebar', function () {
    $user = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $html = $this->actingAs($user)->get('/client/forms')->assertOk()->getContent();

    expect($html)->toContain('Forms')
        ->and($html)->toContain('Articles')
        ->and($html)->toContain('Settings')
        ->and($html)->toContain('Article types');
});
