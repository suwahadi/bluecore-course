<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['courses', 'pages'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('seo_title', 70)->nullable();
                $table->string('meta_description', 160)->nullable();
                $table->string('meta_keywords', 255)->nullable();
                $table->string('og_image_path', 255)->nullable();
                $table->boolean('noindex')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['seo_title', 'meta_description', 'meta_keywords', 'og_image_path', 'noindex']);
            });
        }
    }
};
