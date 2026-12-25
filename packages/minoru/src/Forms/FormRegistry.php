<?php

namespace Minoru\Laravel\Forms;

use Minoru\Laravel\Models\Form;

class FormRegistry
{
    /** @var array<string, FormDefinition>|null */
    protected ?array $definitions = null;

    public function __construct(
        protected FormDiscovery $discovery,
    ) {}

    public function sync(): void
    {
        $seen = [];

        foreach ($this->discovery->classes() as $class) {
            $definition = FormDefinition::forClass($class);
            $seen[] = $definition->name();

            Form::query()->updateOrCreate(
                ['name' => $definition->name()],
                ['class_name' => $class],
            );
        }

        if ($seen === []) {
            Form::query()->delete();

            return;
        }

        Form::query()->whereNotIn('name', $seen)->delete();
        $this->definitions = null;
    }

    /**
     * @return array<string, FormDefinition>
     */
    public function definitions(): array
    {
        if ($this->definitions !== null) {
            return $this->definitions;
        }

        $definitions = [];

        foreach ($this->discovery->classes() as $class) {
            $definition = FormDefinition::forClass($class);
            $definitions[$definition->name()] = $definition;
        }

        return $this->definitions = $definitions;
    }

    public function definition(string $name): FormDefinition
    {
        $definitions = $this->definitions();

        if (! isset($definitions[$name])) {
            abort(404, 'Form not found.');
        }

        return $definitions[$name];
    }

    public function hasForms(): bool
    {
        return $this->discovery->hasForms();
    }

    /**
     * @return class-string<Form>|null
     */
    public function classFor(string $name): ?string
    {
        return $this->definitions()[$name]->class ?? null;
    }
}
