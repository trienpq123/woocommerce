<?php

use App\Enums\MenuItemLayout;
use App\Enums\MenuItemTypes;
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
        Schema::table('menu_items', function (Blueprint $table) {
            $table->enum('type', array_column(MenuItemTypes::cases(), 'value'))->default(MenuItemTypes::PAGE->value);
            $table->enum('layout', array_column(MenuItemLayout::cases(), 'value'))->default(MenuItemLayout::DEFAULT->value);
            $table->integer('referenced_id')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn('type');
            $table->dropColumn('referenced_id');
            $table->dropColumn('layout');
        });
    }
};
