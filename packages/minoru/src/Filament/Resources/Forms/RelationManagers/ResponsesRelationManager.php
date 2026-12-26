<?php

namespace Minoru\Laravel\Filament\Resources\Forms\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Minoru\Laravel\Forms\SchemaField;
use Minoru\Laravel\Models\Form;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Support\ResponseExporter;
use Minoru\Laravel\Support\ResponseWriter;

class ResponsesRelationManager extends RelationManager
{
    protected static string $relationship = 'responses';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        if ($ownerRecord instanceof Form) {
            return $ownerRecord->definition()->pluralName();
        }

        return parent::getTitle($ownerRecord, $pageClass);
    }

    public function table(Table $table): Table
    {
        /** @var Form $form */
        $form = $this->getOwnerRecord();
        $definition = $form->definition();

        $columns = [
            TextColumn::make('created_at')
                ->label('Created')
                ->dateTime()
                ->sortable(),
        ];

        foreach ($definition->responseTableColumns() as $fieldName) {
            $field = $definition->field($fieldName);
            $columns[] = TextColumn::make('data.'.$fieldName)
                ->label($field?->label ?? $fieldName)
                ->formatStateUsing(fn ($state): string => $this->displayValue($field, $state))
                ->description(function ($state) use ($field): ?string {
                    if ($field?->options === null || ! is_scalar($state)) {
                        return null;
                    }

                    $value = (string) $state;

                    return array_key_exists($value, $field->options) ? $value : null;
                });
        }

        return $table
            ->columns($columns)
            ->defaultSort('created_at', 'desc')
            ->filters([
                Filter::make('created_today')
                    ->query(fn (Builder $query): Builder => $query->whereDate('created_at', today())),
            ])
            ->headerActions([
                Action::make('export')
                    ->label('Export')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->schema([
                        Select::make('format')
                            ->label('Format')
                            ->options([
                                'csv' => 'CSV',
                                'xlsx' => 'Excel',
                            ])
                            ->default('csv')
                            ->required(),
                    ])
                    ->action(function (array $data) use ($definition) {
                        $query = $this->getFilteredSortedTableQuery()
                            ?? $this->getOwnerRecord()->responses()->getQuery();

                        return app(ResponseExporter::class)->download(
                            $definition,
                            $query,
                            (string) ($data['format'] ?? 'csv'),
                        );
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make()
                    ->visible(fn (FormResponse $record): bool => $definition->class::canDeleteResponse($record))
                    ->using(function (FormResponse $record) use ($definition): void {
                        app(ResponseWriter::class)->delete($definition, $record);
                    }),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        /** @var Form $form */
        $form = $this->getOwnerRecord();
        $definition = $form->definition();

        $components = [
            TextInput::make('created_at')
                ->label('Created')
                ->formatStateUsing(function ($state): string {
                    if ($state === null || $state === '') {
                        return '—';
                    }

                    return Carbon::parse($state)->timezone(config('app.timezone'))->format('M j, Y H:i');
                }),
        ];

        foreach ($definition->fields() as $field) {
            $name = 'data.'.$field->name;

            if ($field->type === 'textarea') {
                $components[] = Textarea::make($name)
                    ->label($field->label)
                    ->rows(4);

                continue;
            }

            if ($field->isFile()) {
                $components[] = TextEntry::make($name)
                    ->label($field->label)
                    ->state(fn (FormResponse $record): string => $this->fileLabel($record->field($field->name)))
                    ->url(function (FormResponse $record) use ($definition, $field): ?string {
                        if (! $this->hasStoredFile($record->field($field->name))) {
                            return null;
                        }

                        return route('minoru.forms.responses.files.download', [
                            'form' => $definition->slug(),
                            'response' => $record,
                            'field' => $field->name,
                        ]);
                    })
                    ->openUrlInNewTab();

                continue;
            }

            $components[] = TextInput::make($name)
                ->label($field->label)
                ->formatStateUsing(fn ($state): string => $this->displayValue($field, $state));
        }

        return $schema->components($components);
    }

    protected function displayValue(?SchemaField $field, mixed $state): string
    {
        if ($state === null || $state === '') {
            return '—';
        }

        if (is_bool($state)) {
            return $state ? 'Yes' : 'No';
        }

        if ($field?->isFile()) {
            return $this->fileLabel($state);
        }

        if (is_array($state) && isset($state['original_name'])) {
            return (string) $state['original_name'];
        }

        if ($field?->options && is_scalar($state)) {
            return $field->options[(string) $state] ?? (string) $state;
        }

        if (is_scalar($state)) {
            return (string) $state;
        }

        return json_encode($state) ?: '—';
    }

    protected function fileLabel(mixed $state): string
    {
        if (is_array($state) && isset($state['original_name'])) {
            return (string) $state['original_name'];
        }

        if (is_array($state) && array_is_list($state)) {
            $names = [];

            foreach ($state as $file) {
                if (is_array($file) && isset($file['original_name'])) {
                    $names[] = (string) $file['original_name'];
                }
            }

            return $names === [] ? '—' : implode(', ', $names);
        }

        return '—';
    }

    protected function hasStoredFile(mixed $state): bool
    {
        if (is_array($state) && isset($state['disk'], $state['path'])) {
            return true;
        }

        if (! is_array($state) || ! array_is_list($state)) {
            return false;
        }

        foreach ($state as $file) {
            if (is_array($file) && isset($file['disk'], $file['path'])) {
                return true;
            }
        }

        return false;
    }
}
