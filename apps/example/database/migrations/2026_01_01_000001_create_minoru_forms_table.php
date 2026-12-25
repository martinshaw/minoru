<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minoru_forms', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('class_name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minoru_forms');
    }
};
