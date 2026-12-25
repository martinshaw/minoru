<?php

namespace Minoru\Laravel\Filament\Resources\Settings;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Minoru\Laravel\Filament\Resources\Settings\Pages\EditSetting;
use Minoru\Laravel\Filament\Resources\Settings\Pages\ListSettings;
use Minoru\Laravel\Models\SettingRecord;
use Minoru\Laravel\Settings\SettingRegistry;

class SettingResource extends Resource
{
    protected static ?string $model = SettingRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $modelLabel = 'Setting';

    protected static ?string $recordTitleAttribute = 'slug';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    public static function shouldRegisterNavigation(): bool
    {
        return app(SettingRegistry::class)->hasSettings();
    }

    public static function canAccess(): bool
    {
        return app(SettingRegistry::class)->hasSettings();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->disabled()->dehydrated(false),
            TextInput::make('slug')->disabled()->dehydrated(false),
            TextInput::make('type')->disabled()->dehydrated(false),
            Textarea::make('description')->disabled()->dehydrated(false)->columnSpanFull(),
            TextInput::make('value_string')
                ->label('Value')
                ->visible(fn (Get $get): bool => in_array($get('type'), ['string', 'integer', 'float'], true))
                ->numeric(fn (Get $get): bool => in_array($get('type'), ['integer', 'float'], true)),
            Toggle::make('value_boolean')
                ->label('Value')
                ->visible(fn (Get $get): bool => $get('type') === 'boolean'),
            Textarea::make('value_json')
                ->label('Value')
                ->rows(8)
                ->visible(fn (Get $get): bool => $get('type') === 'json'),
            Toggle::make('is_private')
                ->label('Is private'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->getStateUsing(fn (SettingRecord $record): string => $record->definition()->name())
                    ->searchable(),
                TextColumn::make('slug')->searchable(),
                TextColumn::make('type')
                    ->getStateUsing(fn (SettingRecord $record): string => $record->definition()->type()),
                TextColumn::make('description')
                    ->getStateUsing(fn (SettingRecord $record): string => $record->definition()->description())
                    ->limit(40),
                TextColumn::make('value')
                    ->getStateUsing(function (SettingRecord $record): string {
                        $value = $record->definition()->value();

                        return is_scalar($value) || $value === null
                            ? (string) ($value === true ? 'true' : ($value === false ? 'false' : $value))
                            : (string) json_encode($value);
                    }),
                IconColumn::make('is_private')
                    ->label('Private')
                    ->boolean()
                    ->getStateUsing(fn (SettingRecord $record): bool => $record->definition()->isPrivate()),
                IconColumn::make('overridden')
                    ->boolean()
                    ->getStateUsing(fn (SettingRecord $record): bool => $record->definition()->overridden()),
            ])
            ->recordActions([
                Action::make('reset')
                    ->label('Reset to default')
                    ->visible(fn (SettingRecord $record): bool => $record->definition()->overridden())
                    ->action(fn (SettingRecord $record) => $record->definition()->reset()),
            ])
            ->recordUrl(fn (SettingRecord $record): string => static::getUrl('edit', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSettings::route('/'),
            'edit' => EditSetting::route('/{record}/edit'),
        ];
    }
}
