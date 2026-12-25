<?php

namespace Minoru\Laravel\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Minoru\Laravel\Filament\Resources\Articles\ArticleResource;
use Minoru\Laravel\Filament\Resources\ArticleTags\ArticleTagResource;
use Minoru\Laravel\Filament\Resources\ArticleTypes\ArticleTypeResource;
use Minoru\Laravel\Filament\Resources\Forms\FormResource;
use Minoru\Laravel\Filament\Resources\Settings\SettingResource;
use Minoru\Laravel\Filament\Resources\Users\UserResource;
use Minoru\Laravel\Filament\Widgets\FormsOverviewWidget;

class MinoruPlugin implements Plugin
{
    protected bool $users = false;

    protected ?string $usersPanelColumn = null;

    protected bool $passwordReset = false;

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'minoru';
    }

    public function users(bool $condition = true, ?string $panelColumn = null): static
    {
        $this->users = $condition;
        $this->usersPanelColumn = $condition ? $panelColumn : null;

        return $this;
    }

    public function passwordReset(bool $condition = true): static
    {
        $this->passwordReset = $condition;

        return $this;
    }

    public function managesUsers(): bool
    {
        return $this->users;
    }

    public function usersPanelColumn(): ?string
    {
        return $this->usersPanelColumn;
    }

    public function hasPasswordReset(): bool
    {
        return $this->passwordReset;
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                FormResource::class,
                SettingResource::class,
                ArticleTypeResource::class,
                ArticleResource::class,
                ArticleTagResource::class,
            ])
            ->widgets([
                FormsOverviewWidget::class,
            ]);

        if ($this->users) {
            $panel->resources([
                UserResource::class,
            ]);
        }
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
