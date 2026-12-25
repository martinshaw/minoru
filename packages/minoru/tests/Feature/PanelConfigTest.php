<?php

use Minoru\Laravel\Tests\Fixtures\User;

it('defaults the panel to filament authentication', function () {
    expect(config('minoru.panel.auth'))->toBe('filament')
        ->and(config('minoru.panel.path'))->toBe('minoru');
});

it('can switch the panel to application authentication', function () {
    config([
        'minoru.panel.auth' => 'application',
        'minoru.panel.login_url' => '/login',
    ]);

    expect(config('minoru.panel.auth'))->toBe('application')
        ->and(config('minoru.panel.login_url'))->toBe('/login');
});

it('redirects guests to the filament login and shows forms to panel users', function () {
    $this->get('/minoru')->assertRedirect('/minoru/login');

    $user = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $this->actingAs($user)
        ->get('/minoru/forms')
        ->assertOk()
        ->assertSee('Forms');
});
