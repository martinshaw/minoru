<?php

use Livewire\Livewire;
use Minoru\Laravel\Filament\Resources\Forms\Pages\ViewForm;
use Minoru\Laravel\Filament\Resources\Forms\RelationManagers\ResponsesRelationManager;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Models\Form;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Support\ResponseExporter;
use Minoru\Laravel\Tests\Fixtures\Forms\CareerApplicationForm;
use Minoru\Laravel\Tests\Fixtures\Forms\ContactForm;
use Minoru\Laravel\Tests\Fixtures\User;

it('formats every submitted field for export', function () {
    $response = FormResponse::query()->create([
        'form_name' => 'contact',
        'data' => [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.test',
            'topic' => 'project',
            'message' => '=HYPERLINK("https://example.test")',
            'subscribe' => true,
        ],
    ]);

    $exporter = app(ResponseExporter::class);
    $definition = FormDefinition::forClass(ContactForm::class);

    expect($exporter->headings($definition))->toBe(['ID', 'Created', 'Name', 'Email', 'Topic', 'Message', 'Subscribe'])
        ->and($exporter->row($definition, $response))->toBe([
            (string) $response->getKey(),
            $response->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'Ada Lovelace',
            'ada@example.test',
            'Project',
            "'=HYPERLINK(\"https://example.test\")",
            'Yes',
        ]);
});

it('exports uploaded file names', function () {
    $response = FormResponse::query()->create([
        'form_name' => 'career-application',
        'data' => [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'note' => 'Available in March.',
            'resume' => [
                'disk' => 'local',
                'path' => 'minoru/resume.pdf',
                'original_name' => 'resume.pdf',
            ],
        ],
    ]);

    $row = app(ResponseExporter::class)->row(
        FormDefinition::forClass(CareerApplicationForm::class),
        $response,
    );

    expect($row)->toContain('resume.pdf')
        ->and($row)->not->toContain('minoru/resume.pdf');
});

it('downloads the filtered responses from the form page', function () {
    $user = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $older = FormResponse::query()->create([
        'form_name' => 'contact',
        'data' => [
            'name' => 'Yesterday',
            'email' => 'yesterday@example.test',
            'topic' => 'general',
            'message' => 'Older note',
            'subscribe' => false,
        ],
    ]);
    $older->forceFill(['created_at' => now()->subDay()])->save();

    FormResponse::query()->create([
        'form_name' => 'contact',
        'data' => [
            'name' => 'Today',
            'email' => 'today@example.test',
            'topic' => 'project',
            'message' => 'Current note',
            'subscribe' => true,
        ],
    ]);

    $form = Form::query()->where('name', 'contact')->firstOrFail();

    $this->actingAs($user);

    $csv = Livewire::test(ResponsesRelationManager::class, [
        'ownerRecord' => $form,
        'pageClass' => ViewForm::class,
    ])
        ->assertSee('Export')
        ->filterTable('created_today')
        ->callTableAction('export', data: ['format' => 'csv']);

    $csv->assertFileDownloaded('contact-responses-'.now()->format('Y-m-d').'.csv');

    $contents = base64_decode($csv->effects['download']['content']);

    expect($contents)->toContain('Today')
        ->and($contents)->toContain('Current note')
        ->and($contents)->toContain('Project')
        ->and($contents)->not->toContain('Yesterday')
        ->and($contents)->not->toContain('Older note');

    Livewire::test(ResponsesRelationManager::class, [
        'ownerRecord' => $form,
        'pageClass' => ViewForm::class,
    ])
        ->callTableAction('export', data: ['format' => 'xlsx'])
        ->assertFileDownloaded('contact-responses-'.now()->format('Y-m-d').'.xlsx');
});
