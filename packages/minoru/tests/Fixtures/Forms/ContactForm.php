<?php

namespace Minoru\Laravel\Tests\Fixtures\Forms;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Minoru\Laravel\Forms\EditableValue;
use Minoru\Laravel\Forms\Form;
use Minoru\Laravel\Models\FormResponse;

class ContactForm extends Form
{
    public static bool $cancelCreate = false;

    /** @var list<string> */
    public static array $hooks = [];

    public static function name(): string
    {
        return 'contact';
    }

    public static function title(): string|EditableValue
    {
        return static::editable('string', 'Contact');
    }

    public static function schema(): array
    {
        return [
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required(),
            Select::make('topic')->options([
                'general' => 'General',
                'project' => 'Project',
            ])->required(),
            Textarea::make('message')->required(),
            Checkbox::make('subscribe'),
        ];
    }

    public static function responseTableColumns(): array
    {
        return ['name', 'email', 'topic'];
    }

    public static function beforeValidate(array $data, bool $updating): array
    {
        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = strtolower($data['email']);
        }

        return $data;
    }

    public static function beforeStore(array $data, bool $updating): array
    {
        $data['source'] = 'test';

        return $data;
    }

    public static function creating(FormResponse $response): ?bool
    {
        static::$hooks[] = 'creating';

        return static::$cancelCreate ? false : null;
    }

    public static function saving(FormResponse $response): ?bool
    {
        static::$hooks[] = 'saving';

        return null;
    }

    public static function saved(FormResponse $response): void
    {
        static::$hooks[] = 'saved';
    }

    public static function created(FormResponse $response): void
    {
        static::$hooks[] = 'created';
    }
}
