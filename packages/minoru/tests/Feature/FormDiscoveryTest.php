<?php

use Filament\Facades\Filament;
use Livewire\Livewire;
use Minoru\Laravel\Filament\Resources\Forms\FormResource;
use Minoru\Laravel\Filament\Resources\Forms\Pages\ViewForm;
use Minoru\Laravel\Filament\Resources\Forms\RelationManagers\ResponsesRelationManager;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Models\Form;
use Minoru\Laravel\Tests\Fixtures\Forms\CareerApplicationForm;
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

    $career = FormDefinition::forClass(CareerApplicationForm::class);

    expect($definition->slug())->toBe('contact')
        ->and($definition->name())->toBe('Contact')
        ->and($definition->singularName())->toBe('Contact')
        ->and($definition->pluralName())->toBe('Contacts')
        ->and($definition->title())->toBe('Contact')
        ->and($career->slug())->toBe('career-application')
        ->and($career->name())->toBe('Career Application')
        ->and($career->pluralName())->toBe('Career Applications')
        ->and($definition->description())->toBe('')
        ->and($definition->canCreateResponse())->toBeTrue()
        ->and($definition->authGuards())->toBe([]);
});

it('hides form settings that are not editable and omits the section preamble', function () {
    $user = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $contact = $this->actingAs($user)->get('/client/forms/contact');
    $contact->assertOk()
        ->assertSee('Name')
        ->assertDontSee('Can create response')
        ->assertDontSee('Auth guards')
        ->assertDontSee('Response table columns')
        ->assertDontSee('Form definition')
        ->assertDontSee('These values come from the form class. Editable fields can be changed here.')
        ->assertSee('Save');

    $career = $this->actingAs($user)->get('/client/forms/career-application');
    $career->assertOk()
        ->assertDontSee('Form definition')
        ->assertDontSee('Can create response')
        ->assertDontSee('Save');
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

    expect($definition->isEditable('singularName'))->toBeTrue()
        ->and($definition->isEditable('description'))->toBeFalse();

    $definition->saveOverrides([
        'singularName' => 'Studio contact',
        'description' => 'ignored',
    ]);

    $resolved = FormDefinition::forClass(ContactForm::class);

    expect($resolved->title())->toBe('Studio contact')
        ->and($resolved->description())->toBe('');
});

it('uses the form title in the view page title and breadcrumb', function () {
    $user = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $contact = Form::query()->where('name', 'contact')->firstOrFail();

    expect(FormResource::getRecordTitle($contact))->toBe('Contact');

    $page = $this->actingAs($user)->get('/client/forms/contact');
    $page->assertOk()
        ->assertSee('View Contact', false);

    expect(formPanelBreadcrumb($page->getContent()))->toBe('Forms Contact View')
        ->and($page->getContent())->toContain('href="http://localhost/client/forms/contact"');

    FormDefinition::forClass(ContactForm::class)->saveOverrides([
        'singularName' => 'Studio contact',
    ]);
    app()->forgetInstance(FormRegistry::class);

    expect(FormResource::getRecordTitle($contact->fresh()))->toBe('Studio contact');

    $updated = $this->actingAs($user)->get('/client/forms/contact');
    $updated->assertOk()
        ->assertSee('View Studio contact', false);

    expect(formPanelBreadcrumb($updated->getContent()))->toBe('Forms Studio contact View');
});

function formPanelBreadcrumb(string $html): string
{
    preg_match('/<nav\s+class="fi-breadcrumbs".*?<\/nav>/s', $html, $match);

    return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($match[0] ?? ''))));
}
