<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minoru_article_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('minoru_article_article_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('minoru_articles')->cascadeOnDelete();
            $table->foreignId('article_tag_id')->constrained('minoru_article_tags')->cascadeOnDelete();
            $table->unique(['article_id', 'article_tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minoru_article_article_tag');
        Schema::dropIfExists('minoru_article_tags');
    }
};
