<?php

namespace Minoru\Laravel\Filament\Resources\Articles;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as SchemaFacade;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Filament\Resources\Articles\Pages\CreateArticle;
use Minoru\Laravel\Filament\Resources\Articles\Pages\EditArticle;
use Minoru\Laravel\Filament\Resources\Articles\Pages\ListArticles;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleType;
use Minoru\Laravel\Support\ArticleHtml;

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?string $navigationLabel = 'Articles';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\UnitEnum|null $navigationGroup = 'Articles';

    public static function shouldRegisterNavigation(): bool
    {
        return static::articlesReady();
    }

    public static function canAccess(): bool
    {
        return static::articlesReady();
    }

    public static function articlesReady(): bool
    {
        try {
            return SchemaFacade::hasTable('minoru_article_types') && ArticleType::query()->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('slug')
                ->maxLength(255)
                ->unique(ignoreRecord: true)
                ->live(onBlur: true)
                ->helperText(function (?Article $record, Get $get): ?string {
                    if ($record === null) {
                        return null;
                    }

                    $slug = trim((string) $get('slug'));

                    if ($slug === (string) $record->slug) {
                        return null;
                    }

                    return 'Changing the slug changes the public article address.';
                }),
            Select::make('article_type_id')
                ->label('Type')
                ->relationship(
                    'type',
                    'name',
                    fn ($query, ?Article $record) => $query->where(function ($query) use ($record): void {
                        $query->whereIn('slug', app(ArticleTypeRegistry::class)->slugs());

                        if ($record?->article_type_id) {
                            $query->orWhere('id', $record->article_type_id);
                        }
                    }),
                )
                ->required()
                ->searchable()
                ->preload(),
            DateTimePicker::make('published_at')
                ->label('Published at')
                ->suffixAction(
                    Action::make('clearPublishedAt')
                        ->label('Clear published at')
                        ->icon(Heroicon::OutlinedXMark)
                        ->visible(fn (Get $get): bool => filled($get('published_at')))
                        ->action(fn (Set $set) => $set('published_at', null)),
                ),
            Select::make('author_id')
                ->label('Author')
                ->relationship('author', 'name')
                ->searchable()
                ->preload(),
            Select::make('tags')
                ->relationship('tags', 'name')
                ->multiple()
                ->preload()
                ->searchable(),
            TextInput::make('theming_file')
                ->label('Theming file')
                ->disabled()
                ->dehydrated()
                ->visible(fn (?Article $record): bool => filled($record?->theming_file)),
            Section::make('SEO')
                ->columnSpanFull()
                ->collapsible()
                ->collapsed(fn (?Article $record): bool => $record === null)
                ->description(fn (?Article $record): ?string => $record === null
                    ? 'SEO will be populated by AI when the article is saved.'
                    : null)
                ->schema([
                    TextInput::make('seo.title')->label('Title')->columnSpanFull(),
                    Textarea::make('seo.description')->label('Description')->rows(3)->columnSpanFull(),
                    TextInput::make('seo.keywords')->label('Keywords')->columnSpanFull(),
                ]),
            RichEditor::make('content')
                ->columnSpanFull()
                ->minHeight('28rem')
                ->visible(fn (Get $get): bool => ! $get('html_source')),
            Textarea::make('html')
                ->label('HTML')
                ->rows(24)
                ->columnSpanFull()
                ->dehydrated(false)
                ->afterStateHydrated(function (Textarea $component, ?Article $record): void {
                    $component->state(ArticleHtml::toHtml($record?->content ?? ''));
                })
                ->visible(fn (Get $get): bool => (bool) $get('html_source')),
            Toggle::make('html_source')
                ->label('Edit HTML source')
                ->live()
                ->afterStateUpdated(function (mixed $state, Get $get, Set $set): void {
                    if ($state) {
                        $set('html', ArticleHtml::toHtml($get('content')));

                        return;
                    }

                    $set('content', (string) $get('html'));
                }),
            Toggle::make('generate_theme')
                ->label('Scaffold an article theming file')
                ->dehydrated(false)
                ->visible(fn (?Article $record): bool => $record === null),
            TextEntry::make('uuid')
                ->hiddenLabel()
                ->size(TextSize::ExtraSmall)
                ->color('gray')
                ->columnSpanFull()
                ->dehydrated(false)
                ->visible(fn (?Article $record): bool => filled($record?->uuid))
                ->formatStateUsing(fn (?string $state): ?string => filled($state) ? 'UUID '.$state : null),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('type.name')->label('Type')->sortable(),
                TextColumn::make('author.name')->label('Author')->placeholder('—'),
                TextColumn::make('published_at')->dateTime()->placeholder('Draft')->sortable(),
            ])
            ->defaultSort('published_at', 'desc')
            ->recordActions([
                ActionGroup::make([
                    static::publishAction(),
                    static::openArticleAction(),
                ]),
            ], position: RecordActionsPosition::BeforeColumns);
    }

    public static function publishAction(): Action
    {
        return Action::make('publish')
            ->label(fn (Article $record): string => $record->isPublished() ? 'Unpublish' : 'Publish')
            ->action(function (Article $record): void {
                $record->forceFill([
                    'published_at' => $record->isPublished() ? null : now(),
                ])->save();
            });
    }

    public static function openArticleAction(): Action
    {
        return Action::make('openArticle')
            ->label('Open article')
            ->url(fn (Article $record): ?string => static::publicUrl($record))
            ->openUrlInNewTab()
            ->visible(fn (Article $record): bool => $record->isPublished() && filled(static::publicUrl($record)));
    }

    public static function publicUrl(Article $article): ?string
    {
        $path = config('minoru.articles.public_path');

        if (! is_string($path) || $path === '' || $article->slug === '') {
            return null;
        }

        return str_replace('{slug}', $article->slug, $path);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticles::route('/'),
            'create' => CreateArticle::route('/create'),
            'edit' => EditArticle::route('/{record}/edit'),
        ];
    }
}
