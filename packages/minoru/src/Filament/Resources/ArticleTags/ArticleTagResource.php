<?php

namespace Minoru\Laravel\Filament\Resources\ArticleTags;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Minoru\Laravel\Filament\Resources\Articles\ArticleResource;
use Minoru\Laravel\Filament\Resources\ArticleTags\Pages\CreateArticleTag;
use Minoru\Laravel\Filament\Resources\ArticleTags\Pages\EditArticleTag;
use Minoru\Laravel\Filament\Resources\ArticleTags\Pages\ListArticleTags;
use Minoru\Laravel\Models\ArticleTag;

class ArticleTagResource extends Resource
{
    protected static ?string $model = ArticleTag::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $navigationLabel = 'Article tags';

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
            'index' => ListArticleTags::route('/'),
            'create' => CreateArticleTag::route('/create'),
            'edit' => EditArticleTag::route('/{record}/edit'),
        ];
    }
}
