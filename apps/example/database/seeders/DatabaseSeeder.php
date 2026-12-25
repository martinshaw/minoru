<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Models\FormResponse;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'editor@northline.studio'],
            [
                'name' => 'Northline Editor',
                'password' => 'password',
                'is_panel' => true,
                'email_verified_at' => now(),
            ],
        );

        $client = User::query()->updateOrCreate(
            ['email' => 'client@northline.studio'],
            [
                'name' => 'Harbour Client',
                'password' => 'password',
                'is_panel' => false,
                'email_verified_at' => now(),
            ],
        );

        app(FormRegistry::class)->sync();

        FormResponse::query()->firstOrCreate(
            ['form_name' => 'studio-contact', 'idempotency_key' => 'seed-contact'],
            [
                'data' => [
                    'name' => 'Priya Shah',
                    'email' => 'priya@harbour.example',
                    'topic' => 'new-project',
                    'message' => 'We need a booking flow for the spring timetable.',
                    'subscribe' => true,
                ],
            ],
        );

        FormResponse::query()->firstOrCreate(
            ['form_name' => 'client-feedback', 'idempotency_key' => 'seed-feedback'],
            [
                'user_id' => $client->id,
                'data' => [
                    'rating' => 'good',
                    'comment' => 'The identity is landing well with the station teams.',
                    'follow_up' => false,
                ],
            ],
        );
    }
}
