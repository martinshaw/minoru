<?php

namespace App\Minoru\Forms;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Minoru\Laravel\Forms\EditableValue;
use Minoru\Laravel\Forms\Form;

class StudioContact extends Form
{
    public static function name(): string
    {
        return 'studio-contact';
    }

    public static function title(): string|EditableValue
    {
        return static::editable('string', 'Studio contact');
    }

    public static function description(): string|EditableValue
    {
        return static::editable('text', 'A public enquiry from the contact page.');
    }

    public static function schema(): array
    {
        return [
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('email')->email()->required(),
            Select::make('topic')->options([
                'new-project' => 'New project',
                'press' => 'Press',
                'general' => 'General',
            ])->required(),
            Textarea::make('message')->required(),
            Checkbox::make('subscribe')->label('Send me studio notes'),
        ];
    }

    public static function responseTableColumns(): array
    {
        return ['name', 'email', 'topic'];
    }
}
