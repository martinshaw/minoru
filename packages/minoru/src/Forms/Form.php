<?php

namespace Minoru\Laravel\Forms;

use Illuminate\Support\Str;
use Minoru\Laravel\Mail\FormResponseCreatedMail;
use Minoru\Laravel\Models\FormResponse;

abstract class Form
{
    public static function slug(): string|EditableValue
    {
        return Str::kebab(Str::replaceLast('Form', '', class_basename(static::class)));
    }

    public static function name(): string|EditableValue
    {
        return static::singularName();
    }

    public static function singularName(): string|EditableValue
    {
        $class = Str::replaceLast('Form', '', class_basename(static::class));

        return Str::headline($class !== '' ? $class : class_basename(static::class));
    }

    public static function pluralName(): string|EditableValue
    {
        $singular = static::singularName();

        if ($singular instanceof EditableValue) {
            $singular = $singular->default;
        }

        return Str::plural((string) $singular);
    }

    public static function title(): string|EditableValue
    {
        return static::name();
    }

    public static function description(): string|EditableValue
    {
        return '';
    }

    public static function canCreateResponse(): bool|EditableValue
    {
        return true;
    }

    /**
     * @return list<string>|EditableValue
     */
    public static function authGuards(): array|EditableValue
    {
        return [];
    }

    /**
     * @return list<string>|EditableValue
     */
    public static function responseTableColumns(): array|EditableValue
    {
        return [];
    }

    /**
     * @return list<mixed>
     */
    abstract public static function schema(): array;

    /**
     * @return array<string, mixed>
     */
    public static function createRules(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public static function updateRules(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function beforeValidate(array $data, bool $updating): array
    {
        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function beforeStore(array $data, bool $updating): array
    {
        return $data;
    }

    public static function canDeleteResponse(FormResponse $response): bool
    {
        return true;
    }

    public static function shouldForwardResponse(FormResponse $response): bool
    {
        return (bool) config('minoru.forms.mail.enabled', true);
    }

    public static function mailTo(): string|array|null
    {
        return config('minoru.forms.mail.to') ?: config('mail.from.address');
    }

    public static function mailFrom(): string|array|null
    {
        return config('minoru.forms.mail.from') ?: config('mail.from.address');
    }

    public static function mailFromName(): ?string
    {
        return config('minoru.forms.mail.from_name') ?: config('mail.from.name');
    }

    public static function mailReplyTo(FormResponse $response): ?string
    {
        return FormDefinition::forClass(static::class)->firstEmailValue($response);
    }

    /**
     * @return class-string
     */
    public static function mailMailable(): string
    {
        return FormResponseCreatedMail::class;
    }

    public static function mailView(): string
    {
        return 'minoru::mail.forms.response-created';
    }

    public static function mailSubject(FormResponse $response): string
    {
        return 'New response: '.FormDefinition::forClass(static::class)->title();
    }

    public static function retrieved(FormResponse $response): void {}

    public static function creating(FormResponse $response): ?bool
    {
        return null;
    }

    public static function created(FormResponse $response): void {}

    public static function updating(FormResponse $response): ?bool
    {
        return null;
    }

    public static function updated(FormResponse $response): void {}

    public static function saving(FormResponse $response): ?bool
    {
        return null;
    }

    public static function saved(FormResponse $response): void {}

    public static function deleting(FormResponse $response): ?bool
    {
        return null;
    }

    public static function deleted(FormResponse $response): void {}

    public static function restoring(FormResponse $response): ?bool
    {
        return null;
    }

    public static function restored(FormResponse $response): void {}

    public static function forceDeleting(FormResponse $response): ?bool
    {
        return null;
    }

    public static function forceDeleted(FormResponse $response): void {}

    public static function replicating(FormResponse $response): void {}

    protected static function editable(string $type, mixed $default = null): EditableValue
    {
        return new EditableValue($type, $default);
    }
}
