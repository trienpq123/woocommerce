<?php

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
        if (Schema::hasColumn('menus', 'type')) {
            Schema::table('menus', function (Blueprint $table) {
                $table->renameColumn('type', 'location');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('menus', 'location')) {
            Schema::table('menus', function (Blueprint $table) {
                $table->renameColumn('location', 'type');
            });
        }
    }
};
