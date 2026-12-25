<?php

namespace Minoru\Laravel\Filament\Resources\Users\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Schema;
use Minoru\Laravel\Filament\Resources\Users\UserResource;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $model = UserResource::getModel();
        $table = (new $model)->getTable();

        if (Schema::hasColumn($table, 'email_verified_at')) {
            $data['email_verified_at'] ??= now();
        }

        return $data;
    }
}
