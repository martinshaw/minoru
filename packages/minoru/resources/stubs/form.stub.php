<?php

namespace {{ namespace }};

use Filament\Forms\Components\TextInput;
use Minoru\Laravel\Forms\Form;

class {{ class }} extends Form
{
    public static function slug(): string
    {
        return '{{ slug }}';
    }

    public static function singularName(): string
    {
        return '{{ name }}';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required(),
        ];
    }

    // public static function pluralName(): string { return parent::pluralName(); }
    // public static function description(): string { return ''; }
    // public static function canCreateResponse(): bool { return true; }
    // public static function authGuards(): array { return []; }
    // public static function responseTableColumns(): array { return []; }
    // public static function createRules(): array { return []; }
    // public static function updateRules(): array { return []; }
    // public static function beforeValidate(array $data, bool $updating): array { return $data; }
    // public static function beforeStore(array $data, bool $updating): array { return $data; }
    // public static function canDeleteResponse(\Minoru\Laravel\Models\FormResponse $response): bool { return true; }
    // public static function mailFrom(): string|array|null { return parent::mailFrom(); }
    // public static function mailFromName(): ?string { return parent::mailFromName(); }
    // public static function mailTo(): string|array|null { return parent::mailTo(); }
    // public static function created(\Minoru\Laravel\Models\FormResponse $response): void {}
}
