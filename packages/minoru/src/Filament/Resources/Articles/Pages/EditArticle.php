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

    public bool $slugChangeConfirmed = false;

    public function save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true): void
    {
        if (! $this->slugChangeConfirmed && $this->slugWouldChange()) {
            $this->mountAction('confirmSlugChange');

            return;
        }

        $this->slugChangeConfirmed = false;

        parent::save($shouldRedirect, $shouldSendSavedNotification);
    }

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

    public function confirmSlugChangeAction(): Action
    {
        return Action::make('confirmSlugChange')
            ->requiresConfirmation()
            ->modalHeading('Change slug?')
            ->modalDescription('Are you sure you want to change the slug? The public article address will change.')
            ->modalSubmitActionLabel('Change slug')
            ->action(function (): void {
                $this->slugChangeConfirmed = true;
                $this->save();
            });
    }

    protected function slugWouldChange(): bool
    {
        /** @var Article $record */
        $record = $this->getRecord();
        $slug = trim((string) ($this->data['slug'] ?? ''));

        if ($slug === '') {
            $slug = Article::uniqueSlug((string) ($this->data['name'] ?? $record->name), $record->getKey());
        }

        return $slug !== $record->slug;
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
