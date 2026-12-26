<?php

namespace Minoru\Laravel\Support;

use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Models\FormResponse;

class ResponseWriter
{
    public function __construct(
        protected Lifecycle $lifecycle,
        protected FormFileStore $files,
        protected FormMailer $mailer,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(FormDefinition $definition, array $data, Request $request): FormResponse
    {
        if (! $definition->canCreateResponse()) {
            abort(403, 'This form is not accepting responses.');
        }

        $idempotencyKey = $request->header('Idempotency-Key');

        if (is_string($idempotencyKey) && $idempotencyKey !== '') {
            $existing = FormResponse::query()
                ->where('form_name', $definition->slug())
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $data = ($definition->class)::beforeValidate($data, false);
        $validated = validator($data, $definition->rules(false))->validate();
        $validated = $this->normalizeBooleans($definition, $validated);
        $validated = ($definition->class)::beforeStore($validated, false);
        $validated = $this->files->storeIncoming($definition, $validated);

        $response = new FormResponse([
            'form_name' => $definition->slug(),
            'data' => $validated,
            'user_id' => $request->user()?->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'idempotency_key' => is_string($idempotencyKey) && $idempotencyKey !== '' ? $idempotencyKey : null,
        ]);

        if ($this->lifecycle->halt($definition, $response, 'creating') || $this->lifecycle->halt($definition, $response, 'saving')) {
            throw ValidationException::withMessages([
                'form' => 'The form response could not be created.',
            ]);
        }

        $response->save();

        $this->lifecycle->run($definition, $response, 'saved');
        $this->lifecycle->run($definition, $response, 'created');
        $this->mailer->forward($definition, $response->fresh());

        return $response->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(FormDefinition $definition, FormResponse $response, array $data): FormResponse
    {
        $data = ($definition->class)::beforeValidate($data, true);
        $validated = validator($data, $definition->rules(true))->validate();
        $validated = $this->normalizeBooleans($definition, $validated);
        $validated = ($definition->class)::beforeStore($validated, true);
        $validated = $this->files->storeIncoming($definition, $validated, $response);

        $response->data = array_merge($response->data ?? [], $validated);

        if ($this->lifecycle->halt($definition, $response, 'updating') || $this->lifecycle->halt($definition, $response, 'saving')) {
            throw ValidationException::withMessages([
                'form' => 'The form response could not be updated.',
            ]);
        }

        $response->save();

        $this->lifecycle->run($definition, $response, 'saved');
        $this->lifecycle->run($definition, $response, 'updated');

        return $response->fresh();
    }

    public function delete(FormDefinition $definition, FormResponse $response, bool $force = false): void
    {
        if (! ($definition->class)::canDeleteResponse($response)) {
            abort(403, 'This form response cannot be deleted.');
        }

        if ($force) {
            if ($this->lifecycle->halt($definition, $response, 'forceDeleting')) {
                abort(403, 'This form response could not be deleted.');
            }

            $this->files->deleteResponseFiles($definition, $response);
            $response->forceDelete();
            $this->lifecycle->run($definition, $response, 'forceDeleted');

            return;
        }

        if ($this->lifecycle->halt($definition, $response, 'deleting')) {
            abort(403, 'This form response could not be deleted.');
        }

        $this->files->deleteResponseFiles($definition, $response);
        $response->delete();
        $this->lifecycle->run($definition, $response, 'deleted');
    }

    public function restore(FormDefinition $definition, FormResponse $response): FormResponse
    {
        if ($this->lifecycle->halt($definition, $response, 'restoring')) {
            abort(403, 'This form response could not be restored.');
        }

        $response->restore();
        $this->lifecycle->run($definition, $response, 'restored');

        return $response->fresh();
    }

    public function authorize(FormDefinition $definition, Request $request, ?FormResponse $response = null, bool $mutatingOthers = false): void
    {
        foreach ($definition->authGuards() as $guard) {
            if (! Auth::guard($guard)->check()) {
                abort(401, 'Authentication is required for this form.');
            }
        }

        if ($response === null) {
            return;
        }

        $user = $request->user();

        if ($this->isPanelUser($user)) {
            return;
        }

        if ($response->user_id && $user && (int) $response->user_id === (int) $user->id) {
            return;
        }

        abort(403, 'You cannot access this form response.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeBooleans(FormDefinition $definition, array $data): array
    {
        foreach ($definition->fields() as $field) {
            if (! in_array($field->type, ['checkbox', 'toggle'], true) || ! array_key_exists($field->name, $data)) {
                continue;
            }

            $data[$field->name] = filter_var($data[$field->name], FILTER_VALIDATE_BOOLEAN);
        }

        return $data;
    }

    protected function isPanelUser(mixed $user): bool
    {
        if (! is_object($user) || ! method_exists($user, 'canAccessPanel')) {
            return false;
        }

        if (! $user instanceof FilamentUser) {
            return false;
        }

        try {
            $panels = Filament::getPanels();
        } catch (\Throwable) {
            $panels = [];
        }

        foreach ($panels as $panel) {
            if ($user->canAccessPanel($panel)) {
                return true;
            }
        }

        return false;
    }
}
