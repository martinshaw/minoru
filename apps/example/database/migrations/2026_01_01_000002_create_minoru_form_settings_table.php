<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minoru_form_settings', function (Blueprint $table) {
            $table->id();
            $table->string('form_name');
            $table->string('key');
            $table->json('value')->nullable();
            $table->timestamps();

            $table->unique(['form_name', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minoru_form_settings');
    }
};
