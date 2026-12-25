<?php

use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Minoru\Laravel\Filament\Resources\Users\Pages\CreateUser;
use Minoru\Laravel\Filament\Resources\Users\Pages\EditUser;
use Minoru\Laravel\Tests\Fixtures\User;

function panelEditor(): User
{
    return User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);
}

it('lists users and opens the create page when user management is enabled', function () {
    $user = panelEditor();

    $this->actingAs($user)
        ->get('/minoru/users')
        ->assertOk()
        ->assertSee('Users')
        ->assertSee('editor@example.test');

    $this->actingAs($user)
        ->get('/minoru/users/create')
        ->assertOk()
        ->assertSee('Password');
});

it('creates a user from the panel', function () {
    $editor = panelEditor();

    $this->actingAs($editor);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Studio Writer',
            'email' => 'writer@example.test',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'panel' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = User::query()->where('email', 'writer@example.test')->first();

    expect($created)->not->toBeNull()
        ->and($created->name)->toBe('Studio Writer')
        ->and((bool) $created->panel)->toBeTrue()
        ->and(Hash::check('new-password', $created->password))->toBeTrue();
});

it('resets a user password from the panel', function () {
    $editor = panelEditor();
    $member = User::query()->create([
        'name' => 'Member',
        'email' => 'member@example.test',
        'password' => Hash::make('old-password'),
        'panel' => false,
    ]);

    $this->actingAs($editor);

    Livewire::test(EditUser::class, ['record' => $member->getKey()])
        ->callAction('resetPassword', data: [
            'password' => 'reset-password',
            'password_confirmation' => 'reset-password',
        ])
        ->assertHasNoActionErrors();

    expect(Hash::check('reset-password', $member->fresh()->password))->toBeTrue();
});

it('shows the filament password reset request page', function () {
    $this->get('/minoru/password-reset/request')
        ->assertOk()
        ->assertSee('email');
});
