<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Minoru\Laravel\Mail\FormResponseCreatedMail;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Tests\Fixtures\Forms\ContactForm;
use Minoru\Laravel\Tests\Fixtures\User;

beforeEach(function () {
    Mail::fake();
    ContactForm::$cancelCreate = false;
    ContactForm::$hooks = [];
});

function contactPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ada',
        'email' => 'Ada@Example.test',
        'topic' => 'general',
        'message' => 'Hello studio',
        'subscribe' => true,
    ], $overrides);
}

it('creates a response and runs lifecycle hooks in order', function () {
    $this->postJson('/minoru/forms/contact/responses', contactPayload())
        ->assertCreated()
        ->assertJsonPath('data.email', 'ada@example.test')
        ->assertJsonPath('data.source', 'test')
        ->assertJsonPath('data.subscribe', true);

    expect(ContactForm::$hooks)->toBe(['creating', 'saving', 'saved', 'created']);

    Mail::assertSent(FormResponseCreatedMail::class, function (FormResponseCreatedMail $mail) {
        return $mail->hasTo('studio@example.test')
            && $mail->hasFrom('forms@example.test', 'Example Forms')
            && $mail->hasReplyTo('ada@example.test');
    });
});

it('rejects invalid submissions and supports precognition', function () {
    $this->postJson('/minoru/forms/contact/responses', contactPayload(['email' => 'nope']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $this->withHeaders(['Precognition' => 'true'])
        ->postJson('/minoru/forms/contact/responses', contactPayload(['name' => '']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);
});

it('replays an idempotent create', function () {
    $headers = ['Idempotency-Key' => 'abc-123'];

    $first = $this->postJson('/minoru/forms/contact/responses', contactPayload(), $headers)->assertCreated();
    $second = $this->postJson('/minoru/forms/contact/responses', contactPayload(['message' => 'Changed']), $headers)->assertCreated();

    expect($second->json('id'))->toBe($first->json('id'))
        ->and(FormResponse::query()->count())->toBe(1);
});

it('cancels create when creating returns false', function () {
    ContactForm::$cancelCreate = true;

    $this->postJson('/minoru/forms/contact/responses', contactPayload())
        ->assertUnprocessable();

    expect(FormResponse::query()->count())->toBe(0);
});

it('lets the owner update and blocks strangers', function () {
    $owner = User::query()->create([
        'name' => 'Owner',
        'email' => 'owner@example.test',
        'password' => 'password',
    ]);

    $this->actingAs($owner)
        ->postJson('/minoru/forms/client-feedback/responses', ['comment' => 'Great'])
        ->assertCreated();

    $response = FormResponse::query()->where('form_name', 'client-feedback')->first();

    $this->actingAs($owner)
        ->getJson('/minoru/forms/client-feedback/responses/'.$response->id)
        ->assertOk()
        ->assertJsonPath('data.comment', 'Great');

    $this->actingAs($owner)
        ->patchJson('/minoru/forms/client-feedback/responses/'.$response->id, ['comment' => 'Updated'])
        ->assertOk()
        ->assertJsonPath('data.comment', 'Updated');

    $stranger = User::query()->create([
        'name' => 'Stranger',
        'email' => 'stranger@example.test',
        'password' => 'password',
    ]);

    $this->actingAs($stranger)
        ->getJson('/minoru/forms/client-feedback/responses/'.$response->id)
        ->assertForbidden();

    $this->actingAs($owner)
        ->deleteJson('/minoru/forms/client-feedback/responses/'.$response->id)
        ->assertForbidden();
});

it('requires authentication for guarded forms', function () {
    $this->postJson('/minoru/forms/client-feedback/responses', ['comment' => 'Hi'])
        ->assertUnauthorized();
});

it('stores uploaded files as metadata and forwards them', function () {
    Storage::fake('local');

    $file = UploadedFile::fake()->create('resume.pdf', 20, 'application/pdf');

    $this->post('/minoru/forms/career-application/responses', [
        'name' => 'Lin',
        'email' => 'lin@example.test',
        'note' => 'Portfolio attached',
        'resume' => $file,
    ], ['Accept' => 'application/json'])->assertCreated();

    $response = FormResponse::query()->where('form_name', 'career-application')->first();
    $stored = $response->data['resume'];

    expect($stored)->toMatchArray([
        'disk' => 'local',
        'original_name' => 'resume.pdf',
    ])->and($stored['path'])->toStartWith('minoru/forms/career-application/');

    Storage::disk('local')->assertExists($stored['path']);

    Mail::assertSent(FormResponseCreatedMail::class, function (FormResponseCreatedMail $mail) {
        return $mail->hasTo('jobs@example.test')
            && $mail->hasFrom('careers@example.test', 'Careers Desk')
            && count($mail->attachments()) === 1;
    });

    $panel = User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);

    $this->actingAs($panel)
        ->get('/minoru/forms/career-application/responses/'.$response->id.'/files/resume')
        ->assertOk();

    $this->app['auth']->forgetGuards();

    $this->deleteJson('/minoru/forms/career-application/responses/'.$response->id)
        ->assertForbidden();

    $this->actingAs($panel)
        ->deleteJson('/minoru/forms/career-application/responses/'.$response->id)
        ->assertOk();

    Storage::disk('local')->assertMissing($stored['path']);
});

it('rejects files with the wrong type', function () {
    Storage::fake('local');

    $this->post('/minoru/forms/career-application/responses', [
        'name' => 'Lin',
        'email' => 'lin@example.test',
        'resume' => UploadedFile::fake()->create('resume.exe', 10, 'application/x-msdownload'),
    ], ['Accept' => 'application/json'])->assertUnprocessable();
});

it('replaces a stored file on update', function () {
    Storage::fake('local');

    $owner = User::query()->create([
        'name' => 'Lin',
        'email' => 'lin@example.test',
        'password' => 'password',
    ]);

    $this->actingAs($owner)->post('/minoru/forms/career-application/responses', [
        'name' => 'Lin',
        'email' => 'lin@example.test',
        'resume' => UploadedFile::fake()->create('first.pdf', 12, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated();

    $response = FormResponse::query()->where('form_name', 'career-application')->first();
    $original = $response->data['resume']['path'];

    $this->actingAs($owner)->post('/minoru/forms/career-application/responses/'.$response->id, [
        '_method' => 'PATCH',
        'resume' => UploadedFile::fake()->create('second.pdf', 12, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertOk();

    $response->refresh();

    expect($response->data['resume']['original_name'])->toBe('second.pdf');
    Storage::disk('local')->assertMissing($original);
    Storage::disk('local')->assertExists($response->data['resume']['path']);
});
