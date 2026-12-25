<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('minoru_articles', 'uuid')) {
            Schema::table('minoru_articles', function (Blueprint $table) {
                $table->uuid('uuid')->nullable()->unique()->after('id');
            });
        }

        DB::table('minoru_articles')
            ->whereNull('uuid')
            ->orderBy('id')
            ->each(function (object $article): void {
                DB::table('minoru_articles')
                    ->where('id', $article->id)
                    ->update(['uuid' => (string) Str::uuid()]);
            });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('minoru_articles', 'uuid')) {
            return;
        }

        Schema::table('minoru_articles', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropColumn('uuid');
        });
    }
};
