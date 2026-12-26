<?php

namespace Minoru\Laravel\Forms;

use Illuminate\Support\Str;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Models\FormSetting;
use ReflectionMethod;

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
    public static function rawSlug(string $class): string
    {
        $value = $class::slug();

        if ($value instanceof EditableValue) {
            $override = self::override(self::fallbackSlug($class), 'slug')
                ?? self::override(self::fallbackSlug($class), 'name');

            return (string) ($override ?? $value->default ?? self::fallbackSlug($class));
        }

        return (string) $value;
    }

    /**
     * @param  class-string<Form>  $class
     */
    public static function fallbackSlug(string $class): string
    {
        return Str::kebab(Str::replaceLast('Form', '', class_basename($class)));
    }

    public function slug(): string
    {
        return (string) $this->resolved['slug'];
    }

    public function name(): string
    {
        return (string) $this->resolved['name'];
    }

    public function singularName(): string
    {
        return (string) $this->resolved['singularName'];
    }

    public function pluralName(): string
    {
        return (string) $this->resolved['pluralName'];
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
        if ($key === 'name' && $this->aliasesSingularName()) {
            return $this->isEditable('singularName');
        }

        if ($key === 'title' && $this->aliasesName()) {
            return $this->isEditable('name');
        }

        if (! method_exists($this->class, $key)) {
            return false;
        }

        return ($this->class)::{$key}() instanceof EditableValue;
    }

    public function editableType(string $key): ?string
    {
        if ($key === 'name' && $this->aliasesSingularName()) {
            return $this->editableType('singularName');
        }

        if ($key === 'title' && $this->aliasesName()) {
            return $this->editableType('name');
        }

        $value = ($this->class)::{$key}();

        return $value instanceof EditableValue ? $value->type : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function editableAttributes(): array
    {
        $attributes = [];

        foreach (['slug', 'singularName', 'pluralName', 'name', 'title', 'description', 'canCreateResponse', 'authGuards', 'responseTableColumns'] as $key) {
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

            if (($key === 'name' && $this->aliasesSingularName()) || ($key === 'title' && $this->aliasesName())) {
                continue;
            }

            FormSetting::query()->updateOrCreate(
                ['form_name' => $this->slug(), 'key' => $key],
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
            'slug' => $this->slug(),
            'name' => $this->name(),
            'singularName' => $this->singularName(),
            'pluralName' => $this->pluralName(),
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
        $slug = self::rawSlug($this->class);
        $singular = $this->resolveSingularName($slug);
        $plural = $this->resolvePluralName($slug, $singular);
        $name = $this->aliasesSingularName()
            ? $singular
            : $this->resolveLabel('name', $slug, $singular);
        $title = $this->aliasesName()
            ? $name
            : $this->resolveLabel('title', $slug, $name);

        return [
            'slug' => $slug,
            'name' => $name,
            'singularName' => $singular,
            'pluralName' => $plural,
            'title' => $title,
            'description' => $this->resolveValue('description', $slug),
            'canCreateResponse' => $this->resolveValue('canCreateResponse', $slug),
            'authGuards' => $this->resolveValue('authGuards', $slug),
            'responseTableColumns' => $this->resolveValue('responseTableColumns', $slug),
        ];
    }

    protected function resolveSingularName(string $slug): string
    {
        $fallback = Str::headline(Str::replaceLast('Form', '', class_basename($this->class)));
        $value = $this->resolveLabel('singularName', $slug, $fallback);

        if (($this->class)::singularName() instanceof EditableValue && $this->override($slug, 'singularName') === null) {
            $legacy = $this->override($slug, 'title') ?? $this->override($slug, 'name');

            if (is_string($legacy) && $legacy !== '' && ! $this->looksLikeSlug($legacy)) {
                return $legacy;
            }
        }

        return $value;
    }

    protected function resolvePluralName(string $slug, string $singular): string
    {
        $override = $this->override($slug, 'pluralName');

        if (is_string($override) && $override !== '') {
            return $override;
        }

        if ($this->methodDeclaredOn($this->class, 'pluralName') !== Form::class) {
            return $this->resolveLabel('pluralName', $slug, Str::plural($singular));
        }

        return Str::plural($singular);
    }

    protected function resolveLabel(string $key, string $slug, string $fallback): string
    {
        $value = ($this->class)::{$key}();

        if ($value instanceof EditableValue) {
            $override = $this->override($slug, $key);

            return (string) ($override ?? $value->default ?? $fallback);
        }

        if ($value === null || $value === '') {
            return $fallback;
        }

        return (string) $value;
    }

    protected function resolveValue(string $key, string $slug): mixed
    {
        $value = ($this->class)::{$key}();

        if ($value instanceof EditableValue) {
            return $this->override($slug, $key) ?? $value->default;
        }

        return $value;
    }

    protected function aliasesSingularName(): bool
    {
        return $this->methodDeclaredOn($this->class, 'name') === Form::class;
    }

    protected function aliasesName(): bool
    {
        return $this->methodDeclaredOn($this->class, 'title') === Form::class;
    }

    /**
     * @param  class-string  $class
     */
    protected function methodDeclaredOn(string $class, string $method): string
    {
        return (new ReflectionMethod($class, $method))->getDeclaringClass()->getName();
    }

    protected function looksLikeSlug(string $value): bool
    {
        return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value);
    }

    protected static function override(string $slug, string $key): mixed
    {
        if (! app()->bound('db')) {
            return null;
        }

        try {
            $setting = FormSetting::query()
                ->where('form_name', $slug)
                ->where('key', $key)
                ->first();
        } catch (\Throwable) {
            return null;
        }

        return $setting?->value;
    }
}
