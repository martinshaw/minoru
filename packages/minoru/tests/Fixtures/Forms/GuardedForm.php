<?php

namespace Minoru\Laravel\Tests\Fixtures\Forms;

use Filament\Forms\Components\Textarea;
use Minoru\Laravel\Forms\Form;
use Minoru\Laravel\Models\FormResponse;

class GuardedForm extends Form
{
    public static function slug(): string
    {
        return 'client-feedback';
    }

    public static function authGuards(): array
    {
        return ['web'];
    }

    public static function schema(): array
    {
        return [
            Textarea::make('comment')->required(),
        ];
    }

    public static function canDeleteResponse(FormResponse $response): bool
    {
        return false;
    }

    public static function shouldForwardResponse(FormResponse $response): bool
    {
        return false;
    }
}
