<?php

namespace Minoru\Laravel\Filament\Resources\Forms\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Minoru\Laravel\Filament\Resources\Forms\FormResource;
use Minoru\Laravel\Models\Form;

class ViewForm extends ViewRecord
{
    protected static string $resource = FormResource::class;

    /**
     * @var array<string, mixed>
     */
    public array $settings = [];

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var Form $form */
        $form = $this->getRecord();
        $definition = $form->definition();

        $this->settings = [
            'slug' => $definition->slug(),
            'name' => $definition->name(),
            'singularName' => $definition->singularName(),
            'pluralName' => $definition->pluralName(),
            'title' => $definition->title(),
            'description' => $definition->description(),
            'canCreateResponse' => $definition->canCreateResponse(),
            'authGuards' => $definition->authGuards(),
            'responseTableColumns' => $definition->responseTableColumns(),
        ];
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('settings');
    }

    protected function fillForm(): void
    {
        $this->form->fill($this->settings);
    }

    public function form(Schema $schema): Schema
    {
        /** @var Form $form */
        $form = $this->getRecord();
        $definition = $form->definition();

        $components = [];

        if ($definition->isEditable('singularName') || $definition->isEditable('name') || $definition->isEditable('title')) {
            $components[] = TextInput::make($definition->isEditable('singularName') ? 'singularName' : ($definition->isEditable('name') ? 'name' : 'title'))
                ->label('Name');
        }

        if ($definition->isEditable('pluralName')) {
            $components[] = TextInput::make('pluralName')
                ->label('Plural name');
        }

        if ($definition->isEditable('description')) {
            $components[] = Textarea::make('description');
        }

        if ($definition->isEditable('canCreateResponse')) {
            $components[] = Toggle::make('canCreateResponse')
                ->label('Can create response');
        }

        if ($definition->isEditable('authGuards')) {
            $components[] = TagsInput::make('authGuards');
        }

        if ($definition->isEditable('responseTableColumns')) {
            $components[] = TagsInput::make('responseTableColumns');
        }

        return $schema
            ->statePath('settings')
            ->components($components === [] ? [] : [
                Section::make()
                    ->components($components),
            ]);
    }

    protected function getHeaderActions(): array
    {
        /** @var Form $form */
        $form = $this->getRecord();
        $definition = $form->definition();
        $hasEditable = $definition->editableAttributes() !== [];

        return [
            Action::make('save')
                ->visible($hasEditable)
                ->action(function () use ($definition): void {
                    $definition->saveOverrides($this->settings);
                    Notification::make()->title('Form settings saved')->success()->send();
                }),
        ];
    }
}
