<?php

use Livewire\Livewire;
use Minoru\Laravel\Filament\Resources\Forms\Pages\ViewForm;
use Minoru\Laravel\Filament\Resources\Forms\RelationManagers\ResponsesRelationManager;
use Minoru\Laravel\Models\Form;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Tests\Fixtures\User;

it('shows the submitted fields when a panel user views a response', function () {
    $user = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $response = FormResponse::query()->create([
        'form_name' => 'contact',
        'data' => [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.test',
            'topic' => 'project',
            'message' => 'Please review the booking flow.',
            'subscribe' => true,
        ],
    ]);

    $form = Form::query()->where('name', 'contact')->firstOrFail();

    $this->actingAs($user);

    $component = Livewire::test(ResponsesRelationManager::class, [
        'ownerRecord' => $form,
        'pageClass' => ViewForm::class,
    ])->call('mountAction', 'view', [], [
        'table' => true,
        'recordKey' => (string) $response->getKey(),
    ]);

    $data = $component->instance()->mountedActions[0]['data'];

    expect($component->instance()->mountedActions[0]['name'])->toBe('view')
        ->and($data['data']['name'])->toBe('Ada Lovelace')
        ->and($data['data']['email'])->toBe('ada@example.test')
        ->and($data['data']['topic'])->toBe('Project')
        ->and($data['data']['message'])->toBe('Please review the booking flow.')
        ->and($data['data']['subscribe'])->toBe('Yes')
        ->and($data['created_at'])->not->toBeEmpty();
});
