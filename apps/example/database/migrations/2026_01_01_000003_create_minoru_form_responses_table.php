<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minoru_form_responses', function (Blueprint $table) {
            $table->id();
            $table->string('form_name');
            $table->json('data');
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('idempotency_key')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('form_name');
            $table->unique(['form_name', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minoru_form_responses');
    }
};
