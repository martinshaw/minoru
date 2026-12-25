<?php

namespace Minoru\Laravel\Filament\Resources\Users\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Minoru\Laravel\Filament\Resources\Users\UserResource;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetPassword')
                ->label('Reset password')
                ->schema([
                    TextInput::make('password')
                        ->password()
                        ->revealable()
                        ->required()
                        ->confirmed()
                        ->rule(Password::default()),
                    TextInput::make('password_confirmation')
                        ->password()
                        ->revealable()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var Model $record */
                    $record = $this->getRecord();
                    $record->forceFill([
                        'password' => UserResource::hashPassword($data['password']),
                    ])->save();

                    Notification::make()
                        ->title('Password reset')
                        ->success()
                        ->send();
                }),
            DeleteAction::make()
                ->visible(fn (): bool => ! UserResource::isCurrentUser($this->getRecord())),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $column = UserResource::panelColumn();

        if ($column !== null && UserResource::isCurrentUser($this->getRecord()) && ! ($data[$column] ?? false)) {
            throw ValidationException::withMessages([
                'data.'.$column => 'You cannot remove your own panel access.',
            ]);
        }

        return $data;
    }
}
