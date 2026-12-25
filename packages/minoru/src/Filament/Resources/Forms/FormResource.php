<?php

namespace Minoru\Laravel\Filament\Resources\Forms;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Minoru\Laravel\Filament\Resources\Forms\Pages\ListForms;
use Minoru\Laravel\Filament\Resources\Forms\Pages\ViewForm;
use Minoru\Laravel\Filament\Resources\Forms\RelationManagers\ResponsesRelationManager;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Models\Form;

class FormResource extends Resource
{
    protected static ?string $model = Form::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Forms';

    protected static string|\UnitEnum|null $navigationGroup = 'Forms';

    protected static ?string $modelLabel = 'Form';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if (! $record instanceof Form) {
            return parent::getRecordTitle($record);
        }

        return $record->definition()->title();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return app(FormRegistry::class)->hasForms();
    }

    public static function canAccess(): bool
    {
        return app(FormRegistry::class)->hasForms();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Name')
                    ->getStateUsing(fn (Form $record): string => $record->definition()->title())
                    ->searchable(),
                TextColumn::make('responses_count')
                    ->label('Number of Responses')
                    ->getStateUsing(fn (Form $record): int => $record->responses()->count()),
                IconColumn::make('enabled')
                    ->label('Is Enabled')
                    ->boolean()
                    ->getStateUsing(fn (Form $record): bool => $record->definition()->canCreateResponse()),
            ])
            ->recordUrl(fn (Form $record): string => static::getUrl('view', ['record' => $record]));
    }

    public static function getRelations(): array
    {
        return [
            ResponsesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListForms::route('/'),
            'view' => ViewForm::route('/{record}'),
        ];
    }
}
