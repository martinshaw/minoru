<?php

namespace Minoru\Laravel\Filament\Resources\ArticleTypes;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Minoru\Laravel\Filament\Resources\Articles\ArticleResource;
use Minoru\Laravel\Filament\Resources\ArticleTypes\Pages\ListArticleTypes;
use Minoru\Laravel\Filament\Resources\ArticleTypes\Pages\ViewArticleType;
use Minoru\Laravel\Models\ArticleType;

class ArticleTypeResource extends Resource
{
    protected static ?string $model = ArticleType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Article types';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\UnitEnum|null $navigationGroup = 'Articles';

    public static function shouldRegisterNavigation(): bool
    {
        return ArticleResource::articlesReady();
    }

    public static function canAccess(): bool
    {
        return ArticleResource::articlesReady();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->disabled()->dehydrated(false),
            TextInput::make('slug')->disabled()->dehydrated(false),
            TextInput::make('theming_file')
                ->label('Theming file')
                ->disabled()
                ->dehydrated(false),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name'),
            TextEntry::make('slug'),
            TextEntry::make('theming_file')->label('Theming file'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('slug')->searchable(),
            TextColumn::make('theming_file')->label('Theming file'),
            TextColumn::make('articles_count')->counts('articles')->label('Articles'),
        ])
            ->recordUrl(fn (ArticleType $record): string => static::getUrl('view', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticleTypes::route('/'),
            'view' => ViewArticleType::route('/{record}'),
        ];
    }
}
