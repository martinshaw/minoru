<?php

namespace Minoru\Laravel\Filament\Resources\Users;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema as SchemaFacade;
use Illuminate\Validation\Rules\Password;
use Minoru\Laravel\Filament\MinoruPlugin;
use Minoru\Laravel\Filament\Resources\Users\Pages\CreateUser;
use Minoru\Laravel\Filament\Resources\Users\Pages\EditUser;
use Minoru\Laravel\Filament\Resources\Users\Pages\ListUsers;

class UserResource extends Resource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Users';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $modelLabel = 'User';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModel(): string
    {
        return (string) config('auth.providers.users.model');
    }

    public static function form(Schema $schema): Schema
    {
        $components = [
            TextInput::make('name')
                ->required()
                ->maxLength(120),
            TextInput::make('email')
                ->email()
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true),
            TextInput::make('password')
                ->password()
                ->revealable()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->confirmed()
                ->rule(Password::default())
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->dehydrateStateUsing(fn (string $state): string => static::hashPassword($state))
                ->visible(fn (string $operation): bool => $operation === 'create'),
            TextInput::make('password_confirmation')
                ->password()
                ->revealable()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(false)
                ->visible(fn (string $operation): bool => $operation === 'create'),
        ];

        if ($column = static::panelColumn()) {
            $components[] = Toggle::make($column)
                ->label('Can access panel');
        }

        return $schema->components($components);
    }

    public static function table(Table $table): Table
    {
        $columns = [
            TextColumn::make('name')
                ->searchable()
                ->sortable(),
            TextColumn::make('email')
                ->searchable()
                ->sortable(),
        ];

        if ($column = static::panelColumn()) {
            $columns[] = IconColumn::make($column)
                ->label('Panel access')
                ->boolean();
        }

        $columns[] = TextColumn::make('created_at')
            ->label('Created')
            ->dateTime()
            ->sortable();

        return $table
            ->columns($columns)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Model $record): bool => ! static::isCurrentUser($record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    public static function panelColumn(): ?string
    {
        $plugin = static::plugin();
        $column = $plugin?->usersPanelColumn();

        if (! is_string($column) || $column === '') {
            return null;
        }

        $model = static::getModel();
        $table = (new $model)->getTable();

        return SchemaFacade::hasColumn($table, $column) ? $column : null;
    }

    public static function hashPassword(string $password): string
    {
        $model = static::getModel();
        $casts = (new $model)->getCasts();

        if (($casts['password'] ?? null) === 'hashed') {
            return $password;
        }

        return Hash::make($password);
    }

    public static function isCurrentUser(Model $record): bool
    {
        $user = Filament::auth()->user();

        return $user !== null && (string) $user->getAuthIdentifier() === (string) $record->getKey();
    }

    public static function plugin(): ?MinoruPlugin
    {
        $panel = Filament::getCurrentPanel() ?? Filament::getPanel(config('minoru.panel.id', 'minoru'));

        if ($panel === null || ! $panel->hasPlugin('minoru')) {
            return null;
        }

        $plugin = $panel->getPlugin('minoru');

        return $plugin instanceof MinoruPlugin ? $plugin : null;
    }
}
