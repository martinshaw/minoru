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
            'name' => $definition->name(),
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

        return $schema
            ->statePath('settings')
            ->components([
                Section::make('Form definition')
                    ->description('These values come from the form class. Editable fields can be changed here.')
                    ->components([
                        TextInput::make('name')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn () => $definition->name()),
                        TextInput::make('title')
                            ->disabled(! $definition->isEditable('title')),
                        Textarea::make('description')
                            ->disabled(! $definition->isEditable('description')),
                        Toggle::make('canCreateResponse')
                            ->label('Can create response')
                            ->disabled(! $definition->isEditable('canCreateResponse')),
                        TagsInput::make('authGuards')
                            ->disabled(! $definition->isEditable('authGuards')),
                        TagsInput::make('responseTableColumns')
                            ->disabled(! $definition->isEditable('responseTableColumns')),
                    ]),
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
