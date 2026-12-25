<?php

namespace Minoru\Laravel\Filament\Resources\ArticleTypes;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Minoru\Laravel\Filament\Resources\Articles\ArticleResource;
use Minoru\Laravel\Filament\Resources\ArticleTypes\Pages\CreateArticleType;
use Minoru\Laravel\Filament\Resources\ArticleTypes\Pages\EditArticleType;
use Minoru\Laravel\Filament\Resources\ArticleTypes\Pages\ListArticleTypes;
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

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('slug')->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('theming_file')
                ->label('Theming file')
                ->disabled()
                ->dehydrated()
                ->visible(fn (?ArticleType $record): bool => filled($record?->theming_file)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('slug')->searchable(),
            TextColumn::make('articles_count')->counts('articles')->label('Articles'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticleTypes::route('/'),
            'create' => CreateArticleType::route('/create'),
            'edit' => EditArticleType::route('/{record}/edit'),
        ];
    }
}
