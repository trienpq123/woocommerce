<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type');                          // order_new | review_new | low_stock | system
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('icon')->default('mdi mdi-bell'); // mdi icon class
            $table->string('color')->default('bg-primary'); // badge color
            $table->string('url')->nullable();               // link khi click
            $table->unsignedBigInteger('related_id')->nullable();  // order_id, review_id...
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->index(['is_read', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notifications');
    }
};
