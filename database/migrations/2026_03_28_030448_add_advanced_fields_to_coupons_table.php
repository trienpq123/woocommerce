<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            // Giới hạn theo sản phẩm: JSON array of product IDs, null = áp dụng tất cả
            $table->json('product_ids')->nullable()->after('description')
                ->comment('null = all products, array = specific product IDs');

            // Giới hạn theo danh mục: JSON array of category IDs
            $table->json('category_ids')->nullable()->after('product_ids')
                ->comment('null = all categories, array = specific category IDs');

            // Giới hạn theo user cụ thể: JSON array of user IDs
            $table->json('user_ids')->nullable()->after('category_ids')
                ->comment('null = all users, array = specific user IDs');

            // Giới hạn theo role: customer, vip, etc.
            $table->string('user_role')->nullable()->after('user_ids')
                ->comment('null = all roles, string = specific role');

            // Số lần tối đa mỗi user dùng (override per_user_limit nếu set)
            // per_user_limit đã có sẵn trong bảng
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['product_ids', 'category_ids', 'user_ids', 'user_role']);
        });
    }
};
