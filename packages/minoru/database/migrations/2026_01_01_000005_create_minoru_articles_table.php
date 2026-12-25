<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minoru_articles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('article_type_id')->constrained('minoru_article_types')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamp('published_at')->nullable()->index();
            $table->string('theming_file')->nullable();
            $table->foreignId('author_id')->nullable()->index();
            $table->json('seo')->nullable();
            $table->longText('content')->nullable();
            $table->longText('content_text')->nullable();
            $table->boolean('html_source')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minoru_articles');
    }
};
