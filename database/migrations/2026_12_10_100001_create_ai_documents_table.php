<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_documents', function (Blueprint $table) {
            $table->id();
            $table->string('collection', 64);
            $table->string('source_id', 64);
            $table->unsignedSmallInteger('chunk')->default(0);
            $table->mediumText('content');
            $table->json('metadata')->nullable();
            $table->longText('embedding');
            $table->string('embedding_model', 100);
            $table->char('content_hash', 40);
            $table->timestamps();

            $table->unique(['collection', 'source_id', 'chunk'], 'ai_documents_unique_chunk');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_documents');
    }
};
