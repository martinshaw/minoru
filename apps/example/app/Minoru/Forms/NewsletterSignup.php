<?php

namespace App\Minoru\Forms;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Minoru\Laravel\Forms\Form;
use Minoru\Laravel\Models\FormResponse;

class NewsletterSignup extends Form
{
    public static function name(): string
    {
        return 'newsletter-signup';
    }

    public static function title(): string
    {
        return 'Newsletter signup';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('email')->email()->required(),
            Select::make('topic')->options([
                'studio' => 'Studio notes',
                'openings' => 'Open roles',
            ])->required(),
        ];
    }

    public static function responseTableColumns(): array
    {
        return ['email', 'topic'];
    }

    public static function shouldForwardResponse(FormResponse $response): bool
    {
        return false;
    }
}
