<?php

use Illuminate\Support\Facades\Mail;
use Minoru\Laravel\Mail\FormResponseCreatedMail;
use Minoru\Laravel\Tests\Fixtures\Forms\CareerApplicationForm;
use Minoru\Laravel\Tests\Fixtures\User;

it('does not forward when the form disables forwarding', function () {
    Mail::fake();

    $user = User::query()->create([
        'name' => 'Client',
        'email' => 'client@example.test',
        'password' => 'password',
    ]);

    $this->actingAs($user)
        ->postJson('/minoru/forms/client-feedback/responses', ['comment' => 'Thanks'])
        ->assertCreated();

    Mail::assertNothingSent();
});

it('uses the per-form from address', function () {
    expect(CareerApplicationForm::mailFrom())->toBe('careers@example.test')
        ->and(CareerApplicationForm::mailFromName())->toBe('Careers Desk');
});

it('queues forwarding when configured', function () {
    Mail::fake();
    config(['minoru.forms.mail.queue' => true]);

    $this->postJson('/minoru/forms/contact/responses', [
        'name' => 'Ada',
        'email' => 'ada@example.test',
        'topic' => 'project',
        'message' => 'Queued please',
    ])->assertCreated();

    Mail::assertQueued(FormResponseCreatedMail::class);
});
