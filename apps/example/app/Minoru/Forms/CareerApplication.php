<?php

namespace App\Minoru\Forms;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Minoru\Laravel\Forms\Form;

class CareerApplication extends Form
{
    public static function name(): string
    {
        return 'career-application';
    }

    public static function title(): string
    {
        return 'Career application';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required(),
            Select::make('role')->options([
                'designer' => 'Designer',
                'engineer' => 'Engineer',
                'producer' => 'Producer',
            ])->required(),
            Textarea::make('note')->required(),
            FileUpload::make('cv')
                ->acceptedFileTypes(['application/pdf', 'text/plain'])
                ->maxSize(2048)
                ->required(),
        ];
    }

    public static function responseTableColumns(): array
    {
        return ['name', 'email', 'role'];
    }

    public static function mailFrom(): string|array|null
    {
        return 'careers@northline.studio';
    }

    public static function mailFromName(): ?string
    {
        return 'Northline Careers';
    }

    public static function mailTo(): string|array|null
    {
        return ['hello@northline.studio', 'jobs@northline.studio'];
    }
}
