<?php

namespace App\Minoru\Forms;

use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Minoru\Laravel\Forms\Form;
use Minoru\Laravel\Models\FormResponse;

class ClientFeedback extends Form
{
    public static function name(): string
    {
        return 'client-feedback';
    }

    public static function title(): string
    {
        return 'Client feedback';
    }

    public static function authGuards(): array
    {
        return ['web'];
    }

    public static function schema(): array
    {
        return [
            Radio::make('rating')->options([
                'great' => 'Great',
                'good' => 'Good',
                'mixed' => 'Mixed',
            ])->required(),
            Textarea::make('comment')->required(),
            Toggle::make('follow_up')->label('Please follow up'),
        ];
    }

    public static function responseTableColumns(): array
    {
        return ['rating', 'comment'];
    }

    public static function shouldForwardResponse(FormResponse $response): bool
    {
        return false;
    }
}
