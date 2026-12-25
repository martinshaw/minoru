<?php

namespace App\Minoru\Forms;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Minoru\Laravel\Forms\Form;

class ProjectBrief extends Form
{
    public static function name(): string
    {
        return 'project-brief';
    }

    public static function title(): string
    {
        return 'Project brief';
    }

    public static function description(): string
    {
        return 'Services enquiry with a budget, start date, and optional brief file.';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required(),
            Radio::make('engagement')->options([
                'brand' => 'Brand',
                'product' => 'Product',
                'campaign' => 'Campaign',
            ])->required(),
            Select::make('budget')->options([
                'under-10' => 'Under £10k',
                '10-25' => '£10–25k',
                '25-plus' => '£25k+',
            ])->required(),
            TextInput::make('team_size')->numeric(),
            DatePicker::make('start_date'),
            Textarea::make('summary')->required(),
            FileUpload::make('brief')
                ->acceptedFileTypes(['application/pdf', 'text/plain'])
                ->maxSize(2048),
        ];
    }

    public static function responseTableColumns(): array
    {
        return ['name', 'engagement', 'budget'];
    }
}
