<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('minoru_article_types', 'class_name')) {
            return;
        }

        Schema::table('minoru_article_types', function (Blueprint $table) {
            $table->string('class_name')->nullable()->after('theming_file');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('minoru_article_types', 'class_name')) {
            return;
        }

        Schema::table('minoru_article_types', function (Blueprint $table) {
            $table->dropColumn('class_name');
        });
    }
};
