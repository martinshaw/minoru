<?php

namespace Minoru\Laravel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Support\ResponseWriter;

abstract class FormResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $definition = $this->definition();
        $response = $this->route('response');

        app(ResponseWriter::class)->authorize(
            $definition,
            $this,
            $response instanceof FormResponse ? $response : null,
            $this->isUpdating(),
        );

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->definition()->rules($this->isUpdating());
    }

    protected function prepareForValidation(): void
    {
        $definition = $this->definition();
        $data = ($definition->class)::beforeValidate($this->all(), $this->isUpdating());

        $safe = [];

        foreach ($data as $key => $value) {
            if ($this->hasFile($key)) {
                continue;
            }

            $safe[$key] = $value;
        }

        $this->merge($safe);
    }

    public function definition(): FormDefinition
    {
        return app(FormRegistry::class)->definition((string) $this->route('form'));
    }

    abstract protected function isUpdating(): bool;
}
