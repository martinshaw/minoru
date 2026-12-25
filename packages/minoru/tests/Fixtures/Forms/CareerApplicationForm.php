<?php

namespace Minoru\Laravel\Tests\Fixtures\Forms;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Minoru\Laravel\Forms\Form;
use Minoru\Laravel\Models\FormResponse;

class CareerApplicationForm extends Form
{
    public static function name(): string
    {
        return 'career-application';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required(),
            Textarea::make('note'),
            FileUpload::make('resume')
                ->acceptedFileTypes(['application/pdf', 'text/plain'])
                ->maxSize(512)
                ->required(),
        ];
    }

    public static function mailFrom(): string|array|null
    {
        return 'careers@example.test';
    }

    public static function mailFromName(): ?string
    {
        return 'Careers Desk';
    }

    public static function mailTo(): string|array|null
    {
        return ['jobs@example.test', 'hello@example.test'];
    }

    public static function shouldForwardResponse(FormResponse $response): bool
    {
        return true;
    }
}
