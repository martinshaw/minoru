<?php

namespace Minoru\Laravel\Forms;

use Illuminate\Support\Str;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Models\FormSetting;

class FormDefinition
{
    /** @var array<string, mixed> */
    protected array $resolved = [];

    /**
     * @param  class-string<Form>  $class
     */
    public function __construct(
        public readonly string $class,
        protected SchemaInspector $inspector,
    ) {
        $this->resolved = $this->resolveAll();
    }

    /**
     * @param  class-string<Form>  $class
     */
    public static function forClass(string $class): self
    {
        return new self($class, app(SchemaInspector::class));
    }

    /**
     * @param  class-string<Form>  $class
     */
    public static function rawName(string $class): string
    {
        $value = $class::name();

        if ($value instanceof EditableValue) {
            $override = self::override(self::fallbackName($class), 'name');

            return (string) ($override ?? $value->default ?? self::fallbackName($class));
        }

        return (string) $value;
    }

    /**
     * @param  class-string<Form>  $class
     */
    public static function fallbackName(string $class): string
    {
        return Str::kebab(Str::replaceLast('Form', '', class_basename($class)));
    }

    public function name(): string
    {
        return (string) $this->resolved['name'];
    }

    public function title(): string
    {
        return (string) $this->resolved['title'];
    }

    public function description(): string
    {
        return (string) $this->resolved['description'];
    }

    public function canCreateResponse(): bool
    {
        return (bool) $this->resolved['canCreateResponse'];
    }

    /**
     * @return list<string>
     */
    public function authGuards(): array
    {
        return array_values((array) $this->resolved['authGuards']);
    }

    /**
     * @return list<string>
     */
    public function responseTableColumns(): array
    {
        return array_values((array) $this->resolved['responseTableColumns']);
    }

    /**
     * @return list<SchemaField>
     */
    public function fields(): array
    {
        return $this->inspector->fields(($this->class)::schema());
    }

    public function field(string $name): ?SchemaField
    {
        foreach ($this->fields() as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        return null;
    }

    public function hasFileFields(): bool
    {
        foreach ($this->fields() as $field) {
            if ($field->isFile()) {
                return true;
            }
        }

        return false;
    }

    public function isEditable(string $key): bool
    {
        $method = $key;

        if (! method_exists($this->class, $method)) {
            return false;
        }

        return ($this->class)::{$method}() instanceof EditableValue;
    }

    public function editableType(string $key): ?string
    {
        $value = ($this->class)::{$key}();

        return $value instanceof EditableValue ? $value->type : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function editableAttributes(): array
    {
        $attributes = [];

        foreach (['title', 'description', 'canCreateResponse', 'authGuards', 'responseTableColumns'] as $key) {
            if ($this->isEditable($key)) {
                $attributes[$key] = $this->resolved[$key];
            }
        }

        return $attributes;
    }

    public function saveOverrides(array $attributes): void
    {
        foreach ($attributes as $key => $value) {
            if (! $this->isEditable($key)) {
                continue;
            }

            FormSetting::query()->updateOrCreate(
                ['form_name' => $this->name(), 'key' => $key],
                ['value' => $value],
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(bool $updating): array
    {
        $rules = [];

        foreach ($this->fields() as $field) {
            $fieldRules = $field->rules;

            if ($updating) {
                $fieldRules = array_values(array_filter(
                    $fieldRules,
                    fn (string $rule): bool => $rule !== 'required',
                ));
                array_unshift($fieldRules, 'sometimes');
            }

            if ($field->isFile()) {
                $rules[$field->name] = $fieldRules;
                if ($field->multiple) {
                    $nested = ['file'];
                    if ($field->acceptedFileTypes) {
                        $nested[] = 'mimetypes:'.implode(',', $field->acceptedFileTypes);
                    }
                    if ($field->maxSizeKb) {
                        $nested[] = 'max:'.$field->maxSizeKb;
                    }
                    $rules[$field->name.'.*'] = $nested;
                }

                continue;
            }

            $rules[$field->name] = $fieldRules;
        }

        $extra = $updating ? ($this->class)::updateRules() : ($this->class)::createRules();

        return array_merge($rules, $extra);
    }

    public function firstEmailValue(FormResponse $response): ?string
    {
        foreach ($this->fields() as $field) {
            if ($field->type !== 'email') {
                continue;
            }

            $value = $response->field($field->name);

            if (is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toFrontend(): array
    {
        return [
            'name' => $this->name(),
            'title' => $this->title(),
            'description' => $this->description(),
            'canCreateResponse' => $this->canCreateResponse(),
            'authGuards' => $this->authGuards(),
            'fields' => array_map(fn (SchemaField $field): array => [
                'name' => $field->name,
                'type' => $field->type,
                'label' => $field->label,
                'required' => $field->required,
                'options' => $field->options,
                'multiple' => $field->multiple,
            ], $this->fields()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function resolveAll(): array
    {
        $name = self::rawName($this->class);

        return [
            'name' => $name,
            'title' => $this->resolveValue('title', $name),
            'description' => $this->resolveValue('description', $name),
            'canCreateResponse' => $this->resolveValue('canCreateResponse', $name),
            'authGuards' => $this->resolveValue('authGuards', $name),
            'responseTableColumns' => $this->resolveValue('responseTableColumns', $name),
        ];
    }

    protected function resolveValue(string $key, string $name): mixed
    {
        $value = ($this->class)::{$key}();

        if ($value instanceof EditableValue) {
            $override = self::override($name, $key);

            return $override ?? $value->default;
        }

        if ($key === 'title' && ($value === null || $value === '')) {
            return Str::headline(str_replace('-', ' ', $name));
        }

        return $value;
    }

    protected static function override(string $name, string $key): mixed
    {
        if (! app()->bound('db')) {
            return null;
        }

        try {
            $setting = FormSetting::query()
                ->where('form_name', $name)
                ->where('key', $key)
                ->first();
        } catch (\Throwable) {
            return null;
        }

        return $setting?->value;
    }
}
