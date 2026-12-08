<?php

namespace Database\Seeders;

use App\Enums\CategoryStatus;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Mảng dữ liệu thể loại hải sản
        $categories = [
            [
                'name' => 'Tôm',
                'slug' => 'tom',
                'description' => 'Các loại tôm tươi sống và đông lạnh',
                'image' => null,
                'parent_id' => null,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Tôm tươi - Hàng Hải Sản Cao Cấp',
                'meta_description' => 'Tôm tươi sống và đông lạnh chất lượng cao từ các vùng biển Việt Nam',
                'meta_keywords' => 'tôm tươi, tôm đông lạnh, hải sản tôm',
            ],
            [
                'name' => 'Tôm Tươi',
                'slug' => 'tom-tươi',
                'description' => 'Tôm tươi sống được nhập khẩu và phát hành chính hãng',
                'image' => null,
                'parent_id' => 1,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Tôm Tươi Sống - Hàng Mới Xuất Khơi',
                'meta_description' => 'Tôm tươi sống được thu hoạch và vận chuyển đúng nhiệt độ',
                'meta_keywords' => 'tôm tươi sống, tôm tươi',
            ],
            [
                'name' => 'Tôm Đông Lạnh',
                'slug' => 'tom-dong-lanh',
                'description' => 'Tôm đông lạnh giữ nguyên dinh dưỡng và hương vị tươi ngon',
                'image' => null,
                'parent_id' => 1,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Tôm Đông Lạnh - Đảm Bảo Chất Lượng',
                'meta_description' => 'Tôm đông lạnh được xử lý kỹ lưỡng và bảo quản đúng quy trình',
                'meta_keywords' => 'tôm đông lạnh, tôm đông',
            ],
            [
                'name' => 'Cua',
                'slug' => 'cua',
                'description' => 'Các loại cua tươi và đông lạnh',
                'image' => null,
                'parent_id' => null,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Cua Tươi - Hải Sản Hương Vị Đặc Biệt',
                'meta_description' => 'Cua tươi sống và đông lạnh được lựa chọn kỹ lưỡng',
                'meta_keywords' => 'cua tươi, cua đông lạnh, hải sản cua',
            ],
            [
                'name' => 'Cua Rùa',
                'slug' => 'cua-rua',
                'description' => 'Cua rùa tươi sống có hương vị đặc trưng',
                'image' => null,
                'parent_id' => 4,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Cua Rùa - Hàng Của Ngon',
                'meta_description' => 'Cua rùa tươi sống được nuôi và thu hoạch theo quy trình',
                'meta_keywords' => 'cua rùa, cua',
            ],
            [
                'name' => 'Cua Đen',
                'slug' => 'cua-den',
                'description' => 'Cua đen tươi sống có thịt ngọt',
                'image' => null,
                'parent_id' => 4,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Cua Đen - Hải Sản Cao Cấp',
                'meta_description' => 'Cua đen tươi sống được thu hoạch từ vùng biển pure',
                'meta_keywords' => 'cua đen, cua',
            ],
            [
                'name' => 'Hàu',
                'slug' => 'hau',
                'description' => 'Các loại hàu tươi sống và đông lạnh',
                'image' => null,
                'parent_id' => null,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Hàu Tươi - Hải Sản Ngọt Ngào',
                'meta_description' => 'Hàu tươi sống được thu hoạch và bảo quản đúng nhiệt độ',
                'meta_keywords' => 'hàu tươi, hàu đông lạnh, hải sản hàu',
            ],
            [
                'name' => 'Hàu Xanh',
                'slug' => 'hau-xanh',
                'description' => 'Hàu xanh tươi sống có thịt ngọt và giòn',
                'image' => null,
                'parent_id' => 7,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Hàu Xanh - Hương Vị Dặc Trưng',
                'meta_description' => 'Hàu xanh tươi sống được thu hoạch từ vùng biển Việt Nam',
                'meta_keywords' => 'hàu xanh, hàu',
            ],
            [
                'name' => 'Hàu Tím',
                'slug' => 'hau-tim',
                'description' => 'Hàu tím tươi sống có hương vị ngọt ngào',
                'image' => null,
                'parent_id' => 7,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Hàu Tím - Hải Sản Ngọt Ngào',
                'meta_description' => 'Hàu tím tươi sống được lựa chọn kỹ lưỡng',
                'meta_keywords' => 'hàu tím, hàu',
            ],
            [
                'name' => 'Cá',
                'slug' => 'ca',
                'description' => 'Các loại cá tươi và đông lạnh',
                'image' => null,
                'parent_id' => null,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Cá Tươi - Hải Sản Ngọt Ngào',
                'meta_description' => 'Cá tươi sống và đông lạnh được lựa chọn kỹ lưỡng',
                'meta_keywords' => 'cá tươi, cá đông lạnh, hải sản cá',
            ],
            [
                'name' => 'Cá Ngừ',
                'slug' => 'ca-ngu',
                'description' => 'Cá ngừ tươi có thịt ngọt và mềm',
                'image' => null,
                'parent_id' => 10,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Cá Ngừ - Hàng Của Ngon',
                'meta_description' => 'Cá ngừ tươi sống được thu hoạch từ vùng biển',
                'meta_keywords' => 'cá ngừ, cá',
            ],
            [
                'name' => 'Cá Chép',
                'slug' => 'ca-chep',
                'description' => 'Cá chép tươi sống có thịt ngọt',
                'image' => null,
                'parent_id' => 10,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Cá Chép - Hải Sản Ngọt Ngào',
                'meta_description' => 'Cá chép tươi sống được nuôi theo quy trình',
                'meta_keywords' => 'cá chép, cá',
            ],
            [
                'name' => 'Ngọc Trai',
                'slug' => 'ngoc-trai',
                'description' => 'Các loại ngọc trai tươi và đông lạnh',
                'image' => null,
                'parent_id' => null,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Ngọc Trai - Hải Sản Đặc Biệt',
                'meta_description' => 'Ngọc trai tươi và đông lạnh được lựa chọn kỹ lưỡng',
                'meta_keywords' => 'ngọc trai, ngọc trai tươi, hải sản ngọc trai',
            ],
            [
                'name' => 'Ngọc Trai Tươi',
                'slug' => 'ngoc-trai-tươi',
                'description' => 'Ngọc trai tươi được thu hoạch đúng thời điểm',
                'image' => null,
                'parent_id' => 13,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Ngọc Trai Tươi - Hương Vị Ngọt Ngào',
                'meta_description' => 'Ngọc trai tươi được bảo quản đúng nhiệt độ',
                'meta_keywords' => 'ngọc trai tươi, ngọc trai',
            ],
            [
                'name' => 'Ngọc Trai Đông Lạnh',
                'slug' => 'ngoc-trai-dong-lanh',
                'description' => 'Ngọc trai đông lạnh giữ nguyên dinh dưỡng',
                'image' => null,
                'parent_id' => 13,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Ngọc Trai Đông Lạnh - Đảm Bảo Chất Lượng',
                'meta_description' => 'Ngọc trai đông lạnh được xử lý và bảo quản đúng quy trình',
                'meta_keywords' => 'ngọc trai đông lạnh, ngọc trai',
            ],
            [
                'name' => 'Mực',
                'slug' => 'muc',
                'description' => 'Các loại mực tươi và đông lạnh',
                'image' => null,
                'parent_id' => null,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Mực Tươi - Hải Sản Đặc Biệt',
                'meta_description' => 'Mực tươi và đông lạnh được lựa chọn kỹ lưỡng',
                'meta_keywords' => 'mực tươi, mực đông lạnh, hải sản mực',
            ],
            [
                'name' => 'Mực Tươi',
                'slug' => 'muc-tươi',
                'description' => 'Mực tươi sống được thu hoạch và vận chuyển đúng nhiệt độ',
                'image' => null,
                'parent_id' => 16,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Mực Tươi Sống - Hàng Mới Xuất Khơi',
                'meta_description' => 'Mực tươi sống được bảo quản đúng quy trình',
                'meta_keywords' => 'mực tươi, mực',
            ],
            [
                'name' => 'Mực Đông Lạnh',
                'slug' => 'muc-dong-lanh',
                'description' => 'Mực đông lạnh giữ nguyên dinh dưỡng',
                'image' => null,
                'parent_id' => 16,
                'status' => CategoryStatus::ACTIVE,
                'meta_title' => 'Mực Đông Lạnh - Đảm Bảo Chất Lượng',
                'meta_description' => 'Mực đông lạnh được xử lý kỹ lưỡng',
                'meta_keywords' => 'mực đông lạnh, mực',
            ],
        ];

        // Tạo các thể loại
        foreach ($categories as $categoryData) {
            Category::create($categoryData);
        }

        $this->command->info('Thể loại hải sản đã được tạo thành công!');
    }
}
