<?php

namespace Minoru\Laravel\Filament\Resources\Forms\RelationManagers;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Minoru\Laravel\Models\Form;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Support\ResponseWriter;

class ResponsesRelationManager extends RelationManager
{
    protected static string $relationship = 'responses';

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
                ->formatStateUsing(function ($state): string {
                    if (is_array($state) && isset($state['original_name'])) {
                        return (string) $state['original_name'];
                    }

                    if (is_bool($state)) {
                        return $state ? 'Yes' : 'No';
                    }

                    return is_scalar($state) || $state === null ? (string) ($state ?? '—') : json_encode($state);
                });
        }

        return $table
            ->columns($columns)
            ->defaultSort('created_at', 'desc')
            ->filters([
                Filter::make('created_today')
                    ->query(fn (Builder $query): Builder => $query->whereDate('created_at', today())),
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
        return $schema;
    }
}
