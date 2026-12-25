<?php

use Filament\Facades\Filament;
use Livewire\Livewire;
use Minoru\Laravel\Filament\Resources\Forms\FormResource;
use Minoru\Laravel\Filament\Resources\Forms\Pages\ViewForm;
use Minoru\Laravel\Filament\Resources\Forms\RelationManagers\ResponsesRelationManager;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Models\Form;
use Minoru\Laravel\Tests\Fixtures\Forms\ContactForm;
use Minoru\Laravel\Tests\Fixtures\User;

it('discovers configured form classes and syncs them', function () {
    expect(app(FormRegistry::class)->hasForms())->toBeTrue()
        ->and(Form::query()->pluck('name')->all())->toContain('contact', 'career-application', 'client-feedback');
});

it('hides the forms navigation when no form classes exist', function () {
    config(['minoru.forms.classes' => []]);
    app()->forgetInstance(FormRegistry::class);

    expect(app(FormRegistry::class)->hasForms())->toBeFalse()
        ->and(FormResource::shouldRegisterNavigation())->toBeFalse();
});

it('infers defaults from the form class', function () {
    $definition = FormDefinition::forClass(ContactForm::class);

    expect($definition->title())->toBe('Contact')
        ->and($definition->description())->toBe('')
        ->and($definition->canCreateResponse())->toBeTrue()
        ->and($definition->authGuards())->toBe([]);
});

it('shows an option caption and the stored value in response table cells', function () {
    $user = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $this->postJson('/minoru/forms/contact/responses', [
        'name' => 'Ada',
        'email' => 'ada@example.test',
        'topic' => 'general',
        'message' => 'Hello studio',
        'subscribe' => true,
    ])->assertCreated();

    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('minoru'));

    Livewire::test(ResponsesRelationManager::class, [
        'ownerRecord' => Form::query()->where('name', 'contact')->first(),
        'pageClass' => ViewForm::class,
    ])
        ->assertSee('General')
        ->assertSee('general');
});

it('persists client overrides for editable values', function () {
    $definition = FormDefinition::forClass(ContactForm::class);

    expect($definition->isEditable('title'))->toBeTrue()
        ->and($definition->isEditable('description'))->toBeFalse();

    $definition->saveOverrides([
        'title' => 'Studio contact',
        'description' => 'ignored',
    ]);

    $resolved = FormDefinition::forClass(ContactForm::class);

    expect($resolved->title())->toBe('Studio contact')
        ->and($resolved->description())->toBe('');
});
