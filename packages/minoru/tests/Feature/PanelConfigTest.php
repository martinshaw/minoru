<?php

use Minoru\Laravel\Filament\MinoruPanelProvider;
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
    $this->get('/minoru/forms')->assertRedirect('/minoru/login');

    $login = $this->get('/minoru/login');
    $login->assertOk();
    expect($login->headers->getCookies())->not->toBeEmpty()
        ->and($login->getContent())->toContain('csrf-token')
        ->and($login->getContent())->not->toContain('name="csrf-token" content=""');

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

it('leaves user management off on the default panel declaration', function () {
    $plugin = (new MinoruPanelProvider(app()))->plugin();

    expect($plugin->managesUsers())->toBeFalse()
        ->and($plugin->hasPasswordReset())->toBeFalse();
});
