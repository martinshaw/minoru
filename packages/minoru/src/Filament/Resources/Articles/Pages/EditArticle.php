<?php

namespace Minoru\Laravel\Filament\Resources\Articles\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Minoru\Laravel\Filament\Resources\Articles\ArticleResource;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Support\ArticleHtml;
use Minoru\Laravel\Support\ArticleSeoGenerator;
use Throwable;

class EditArticle extends EditRecord
{
    protected static string $resource = ArticleResource::class;

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
            ArticleResource::publishAction()
                ->record(fn (): Article => $this->getRecord())
                ->after(fn () => $this->refreshFormData(['published_at'])),
            ArticleResource::openArticleAction()
                ->record(fn (): Article => $this->getRecord()),
            $this->getCancelFormAction(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateSeo')
                ->label('Generate SEO')
                ->action(function (ArticleSeoGenerator $seo): void {
                    if (! $seo->available()) {
                        Notification::make()
                            ->title($seo->unavailableReason())
                            ->warning()
                            ->send();

                        return;
                    }

                    /** @var Article $record */
                    $record = $this->getRecord();

                    try {
                        $record->forceFill(['seo' => $seo->generate($record)])->save();
                        $this->refreshFormData(['seo']);
                        Notification::make()->title('SEO generated')->success()->send();
                    } catch (Throwable $exception) {
                        Notification::make()->title($exception->getMessage())->danger()->send();
                    }
                }),
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->data['html_source'] ?? false) {
            $data['content'] = (string) ($this->data['html'] ?? '');
        } else {
            $data['content'] = ArticleHtml::toHtml($data['content'] ?? '');
        }

        return $data;
    }
}
