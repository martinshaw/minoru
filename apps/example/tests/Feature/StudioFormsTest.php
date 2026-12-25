<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Minoru\Laravel\Filament\Resources\Forms\Pages\ViewForm;
use Minoru\Laravel\Filament\Resources\Forms\RelationManagers\ResponsesRelationManager;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Mail\FormResponseCreatedMail;
use Minoru\Laravel\Models\Form;
use Minoru\Laravel\Models\FormResponse;

it('accepts a public studio contact response', function () {
    Mail::fake();

    $this->postJson('/minoru/forms/studio-contact/responses', [
        'name' => 'Ada',
        'email' => 'ada@example.test',
        'topic' => 'general',
        'message' => 'Hello Northline',
        'subscribe' => true,
    ])->assertCreated();

    Mail::assertQueued(FormResponseCreatedMail::class);
});

it('accepts a project brief with a choice and a file', function () {
    Storage::fake('local');
    Mail::fake();

    $this->post('/minoru/forms/project-brief/responses', [
        'name' => 'Ada',
        'email' => 'ada@example.test',
        'engagement' => 'product',
        'budget' => '10-25',
        'summary' => 'A booking refresh',
        'brief' => UploadedFile::fake()->create('brief.pdf', 20, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated();

    $stored = FormResponse::query()->where('form_name', 'project-brief')->first()->data['brief'];

    expect($stored['original_name'])->toBe('brief.pdf');
    Storage::disk('local')->assertExists($stored['path']);
});

it('accepts a newsletter signup without forwarding mail', function () {
    Mail::fake();

    $this->postJson('/minoru/forms/newsletter-signup/responses', [
        'email' => 'reader@example.test',
        'topic' => 'studio',
    ])->assertCreated();

    Mail::assertNothingQueued();
});

it('forwards a career application from the careers address', function () {
    Storage::fake('local');
    Mail::fake();

    $this->post('/minoru/forms/career-application/responses', [
        'name' => 'Lin',
        'email' => 'lin@example.test',
        'role' => 'designer',
        'note' => 'I design systems.',
        'cv' => UploadedFile::fake()->create('cv.pdf', 16, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated();

    Mail::assertQueued(FormResponseCreatedMail::class, function (FormResponseCreatedMail $mail) {
        return $mail->hasFrom('careers@northline.studio', 'Northline Careers')
            && $mail->hasTo('jobs@northline.studio');
    });
});

it('blocks client feedback for guests and accepts it when signed in', function () {
    $this->postJson('/minoru/forms/client-feedback/responses', [
        'rating' => 'great',
        'comment' => 'Clear process',
        'follow_up' => false,
    ])->assertUnauthorized();

    $client = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $this->actingAs($client)
        ->postJson('/minoru/forms/client-feedback/responses', [
            'rating' => 'great',
            'comment' => 'Clear process',
            'follow_up' => false,
        ])
        ->assertCreated();
});

it('renders the studio pages', function () {
    $this->get('/')->assertOk();
    $this->get('/services')->assertOk();
    $this->get('/contact')->assertOk();
    $this->get('/careers')->assertOk();
});

it('shows an option caption and the stored value in response table cells', function () {
    app(FormRegistry::class)->sync();

    FormResponse::query()->create([
        'form_name' => 'client-feedback',
        'data' => [
            'rating' => 'good',
            'comment' => 'Clear process',
            'follow_up' => false,
        ],
    ]);

    $editor = User::query()->where('email', 'editor@northline.studio')->first()
        ?? User::factory()->create(['is_panel' => true]);

    $this->actingAs($editor);
    Filament::setCurrentPanel(Filament::getPanel('minoru'));

    Livewire::test(ResponsesRelationManager::class, [
        'ownerRecord' => Form::query()->where('name', 'client-feedback')->first(),
        'pageClass' => ViewForm::class,
    ])
        ->assertSee('Good')
        ->assertSee('good');
});

it('keeps the panel behind a session login and sends clients to the client area', function () {
    $this->get('/minoru/forms')->assertRedirect('/minoru/login');

    $login = $this->get('/minoru/login');
    $login->assertOk();
    expect($login->headers->getCookies())->not->toBeEmpty()
        ->and($login->getContent())->not->toContain('name="csrf-token" content=""');

    $editor = User::query()->where('email', 'editor@northline.studio')->first()
        ?? User::factory()->create(['is_panel' => true]);

    $this->actingAs($editor)
        ->get('/minoru/forms')
        ->assertOk();

    $this->actingAs($editor)
        ->get('/client')
        ->assertOk();
});
