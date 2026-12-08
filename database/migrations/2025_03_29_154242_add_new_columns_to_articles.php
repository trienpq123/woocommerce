<?php

use App\Enums\ArticleStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->enum('status', ArticleStatus::getAllValue())->default(ArticleStatus::DRAFT->value)->comment('0-draft, 1-public, 2-archived');
            $table->json('gallery')->nullable();
            $table->string('meta_description', 255)->nullable();
            $table->string('meta_keywords', 255)->nullable();
            $table->string('meta_title', 255)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn([
                'deleted_at',
                'author_id',
                'status',
                'gallery',
                'meta_description',
                'meta_keywords',
                'meta_title',
            ]);
        });
    }
};
