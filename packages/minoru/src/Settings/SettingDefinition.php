<?php

namespace Minoru\Laravel\Settings;

use Minoru\Laravel\Models\SettingValue;

class SettingDefinition
{
    /**
     * @param  class-string<Setting>  $class
     */
    public function __construct(
        public readonly string $class,
    ) {}

    /**
     * @param  class-string<Setting>  $class
     */
    public static function forClass(string $class): self
    {
        return new self($class);
    }

    public function name(): string
    {
        return $this->class::name();
    }

    public function singularName(): string
    {
        return $this->class::singularName();
    }

    public function pluralName(): string
    {
        return $this->class::pluralName();
    }

    public function slug(): string
    {
        return $this->class::slug();
    }

    public function type(): string
    {
        return $this->class::type();
    }

    public function description(): string
    {
        return $this->class::description();
    }

    public function default(): mixed
    {
        return $this->cast($this->class::default());
    }

    public function defaultIsPrivate(): bool
    {
        return $this->class::isPrivate();
    }

    public function value(): mixed
    {
        $override = $this->override();

        if ($override === null) {
            return $this->default();
        }

        return $this->cast($override->value);
    }

    public function isPrivate(): bool
    {
        $override = $this->override();

        if ($override === null) {
            return $this->defaultIsPrivate();
        }

        return (bool) $override->is_private;
    }

    public function overridden(): bool
    {
        return $this->override() !== null;
    }

    public function saveOverride(mixed $value, bool $isPrivate): void
    {
        SettingValue::query()->updateOrCreate(
            ['slug' => $this->slug()],
            [
                'value' => $this->cast($value),
                'is_private' => $isPrivate,
            ],
        );
    }

    public function reset(): void
    {
        SettingValue::query()->where('slug', $this->slug())->delete();
    }

    public function cast(mixed $value): mixed
    {
        return match ($this->type()) {
            'integer' => (int) $value,
            'float' => (float) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json' => is_string($value) ? json_decode($value, true) : $value,
            default => is_scalar($value) || $value === null ? (string) ($value ?? '') : json_encode($value),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'slug' => $this->slug(),
            'name' => $this->name(),
            'singularName' => $this->singularName(),
            'pluralName' => $this->pluralName(),
            'type' => $this->type(),
            'description' => $this->description(),
            'value' => $this->value(),
        ];
    }

    protected function override(): ?SettingValue
    {
        return SettingValue::query()->where('slug', $this->slug())->first();
    }
}
