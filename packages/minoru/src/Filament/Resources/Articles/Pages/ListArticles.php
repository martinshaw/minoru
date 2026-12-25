<?php

namespace Minoru\Laravel\Filament\Resources\Articles\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Minoru\Laravel\Filament\Resources\Articles\ArticleResource;
use Minoru\Laravel\Support\ArticleTransfer;
use Throwable;

class ListArticles extends ListRecords
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn (ArticleTransfer $transfer) => $transfer->download()),
            Action::make('import')
                ->label('Import')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->schema([
                    FileUpload::make('file')
                        ->label('Article file')
                        ->acceptedFileTypes(['application/json', 'text/plain', 'text/json'])
                        ->disk('local')
                        ->directory('minoru/article-imports')
                        ->required(),
                    Checkbox::make('overwrite')
                        ->label('Overwrite existing articles')
                        ->default(false),
                ])
                ->action(function (array $data, ArticleTransfer $transfer): void {
                    $path = $data['file'] ?? null;

                    if (is_array($path)) {
                        $path = $path[0] ?? null;
                    }

                    if (! is_string($path) || $path === '') {
                        Notification::make()->title('Choose an article file.')->danger()->send();

                        return;
                    }

                    try {
                        $json = Storage::disk('local')->get($path);
                        $result = $transfer->import((string) $json, (bool) ($data['overwrite'] ?? false));
                    } catch (Throwable $exception) {
                        Notification::make()->title($exception->getMessage())->danger()->send();

                        return;
                    } finally {
                        Storage::disk('local')->delete($path);
                    }

                    Notification::make()
                        ->title('Articles imported')
                        ->body(sprintf(
                            'Created %d, updated %d, skipped %d, failed %d.',
                            $result['created'],
                            $result['updated'],
                            $result['skipped'],
                            $result['failed'],
                        ))
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
