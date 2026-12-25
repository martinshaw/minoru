<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minoru_settings', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('class_name');
            $table->timestamps();
        });

        Schema::create('minoru_setting_values', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('value')->nullable();
            $table->boolean('is_private')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minoru_setting_values');
        Schema::dropIfExists('minoru_settings');
    }
};
