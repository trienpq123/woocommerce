<?php

use App\Enums\RoleStatus;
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
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->uuid('uuid')->unique()->nullable();
            $table->string('slug')->nullable();
            $table->integer('status')->nullable();
            $table->enum('role', [RoleStatus::ADMIN->value, RoleStatus::STAFF->value, RoleStatus::CUSTOMER->value])->default(RoleStatus::CUSTOMER->value);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->unique();
            $table->dropColumn('first_name');
            $table->dropColumn('last_name');
            $table->dropColumn('phone');
            $table->dropColumn('address');
            $table->dropColumn('id');
            $table->dropColumn('role');
            $table->dropColumn('created_at');
            $table->dropColumn('updated_at');
        });
    }
};
