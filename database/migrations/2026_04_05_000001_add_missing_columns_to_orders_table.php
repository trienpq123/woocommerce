<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id');
            }
            if (! Schema::hasColumn('orders', 'province')) {
                $table->string('province')->nullable()->after('address');
            }
            if (! Schema::hasColumn('orders', 'district')) {
                $table->string('district')->nullable()->after('province');
            }
            if (! Schema::hasColumn('orders', 'ward')) {
                $table->string('ward')->nullable()->after('district');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['user_id', 'province', 'district', 'ward']);
        });
    }
};
