<?php

namespace Database\Seeders;

use App\Enums\MenuItemLayout;
use App\Enums\MenuItemTypes;
use App\Enums\MenuLocation;
use App\Models\MenuItem;
use App\Models\Menus;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $headerMenu = Menus::create([
            'name' => 'Header Mega Menu',
            'location' => MenuLocation::HEADER->value,
        ]);

        $phoneMenu = $this->createItem($headerMenu->id, [
            'label' => 'Dien thoai',
            'link' => route('search', ['query' => 'dien thoai']),
            'icon' => 'fas fa-mobile-screen-button',
            'layout' => MenuItemLayout::MEGAMENU,
            'order' => 1,
        ]);

        $apple = $this->createItem($headerMenu->id, [
            'label' => 'Apple',
            'link' => route('search', ['query' => 'iphone']),
            'icon' => 'fab fa-apple',
            'layout' => MenuItemLayout::DEFAULT,
            'parent_id' => $phoneMenu->id,
            'order' => 1,
        ]);
        $this->createLeafSet($headerMenu->id, $apple->id, [
            'iPhone 16 Series' => route('search', ['query' => 'iphone 16']),
            'iPhone 15 Series' => route('search', ['query' => 'iphone 15']),
            'iPhone 14 Series' => route('search', ['query' => 'iphone 14']),
            'iPhone cu gia tot' => route('search', ['query' => 'iphone cu']),
        ]);

        $samsung = $this->createItem($headerMenu->id, [
            'label' => 'Samsung',
            'link' => route('search', ['query' => 'samsung']),
            'icon' => 'fas fa-satellite-dish',
            'parent_id' => $phoneMenu->id,
            'order' => 2,
        ]);
        $this->createLeafSet($headerMenu->id, $samsung->id, [
            'Galaxy S Series' => route('search', ['query' => 'galaxy s']),
            'Galaxy A Series' => route('search', ['query' => 'galaxy a']),
            'Galaxy Z Fold Flip' => route('search', ['query' => 'galaxy z']),
            'May tinh bang Samsung' => route('search', ['query' => 'tablet samsung']),
        ]);

        $priceRangeMenu = $this->createItem($headerMenu->id, [
            'label' => 'Muc gia',
            'link' => route('search'),
            'icon' => 'fas fa-tags',
            'parent_id' => $phoneMenu->id,
            'order' => 3,
        ]);
        $this->createLeafSet($headerMenu->id, $priceRangeMenu->id, [
            'Duoi 5 trieu' => route('search', ['query' => 'duoi 5 trieu']),
            '5 - 10 trieu' => route('search', ['query' => '5 10 trieu']),
            '10 - 20 trieu' => route('search', ['query' => '10 20 trieu']),
            'Tren 20 trieu' => route('search', ['query' => 'tren 20 trieu']),
        ]);

        $customerNeedsMenu = $this->createItem($headerMenu->id, [
            'label' => 'Nhu cau',
            'link' => route('search'),
            'icon' => 'fas fa-wand-magic-sparkles',
            'parent_id' => $phoneMenu->id,
            'order' => 4,
        ]);
        $this->createLeafSet($headerMenu->id, $customerNeedsMenu->id, [
            'Pin khung' => route('search', ['query' => 'pin khung']),
            'Choi game' => route('search', ['query' => 'gaming phone']),
            'Camera dep' => route('search', ['query' => 'camera dep']),
            'Hoc tap van phong' => route('search', ['query' => 'hoc tap van phong']),
        ]);

        $laptop = $this->createItem($headerMenu->id, [
            'label' => 'Laptop',
            'link' => route('search', ['query' => 'laptop']),
            'icon' => 'fas fa-laptop',
            'layout' => MenuItemLayout::MEGAMENU,
            'order' => 2,
        ]);
        $officeLaptopMenu = $this->createItem($headerMenu->id, [
            'label' => 'Laptop van phong',
            'link' => route('search', ['query' => 'laptop van phong']),
            'icon' => 'fas fa-briefcase',
            'parent_id' => $laptop->id,
            'order' => 1,
        ]);
        $this->createLeafSet($headerMenu->id, $officeLaptopMenu->id, [
            'MacBook Air' => route('search', ['query' => 'macbook air']),
            'Asus Vivobook' => route('search', ['query' => 'vivobook']),
            'HP Pavilion' => route('search', ['query' => 'hp pavilion']),
            'Acer Aspire' => route('search', ['query' => 'acer aspire']),
        ]);

        $gaming = $this->createItem($headerMenu->id, [
            'label' => 'Laptop gaming',
            'link' => route('search', ['query' => 'laptop gaming']),
            'icon' => 'fas fa-gamepad',
            'parent_id' => $laptop->id,
            'order' => 2,
        ]);
        $this->createLeafSet($headerMenu->id, $gaming->id, [
            'Lenovo Legion' => route('search', ['query' => 'lenovo legion']),
            'Asus ROG' => route('search', ['query' => 'asus rog']),
            'Acer Nitro' => route('search', ['query' => 'acer nitro']),
            'MSI Gaming' => route('search', ['query' => 'msi gaming']),
        ]);

        $laptopAccessoriesMenu = $this->createItem($headerMenu->id, [
            'label' => 'Do choi laptop',
            'link' => route('search', ['query' => 'do choi laptop']),
            'icon' => 'fas fa-plug-circle-bolt',
            'parent_id' => $laptop->id,
            'order' => 3,
        ]);
        $this->createLeafSet($headerMenu->id, $laptopAccessoriesMenu->id, [
            'Chuot khong day' => route('search', ['query' => 'chuot khong day']),
            'Ban phim co' => route('search', ['query' => 'ban phim co']),
            'De tan nhiet' => route('search', ['query' => 'de tan nhiet']),
            'Hub Type C' => route('search', ['query' => 'hub type c']),
        ]);

        $tablet = $this->createItem($headerMenu->id, [
            'label' => 'Tablet',
            'link' => route('search', ['query' => 'tablet']),
            'icon' => 'fas fa-tablet-screen-button',
            'layout' => MenuItemLayout::DROPDOWN,
            'order' => 3,
        ]);
        $this->createLeafSet($headerMenu->id, $tablet->id, [
            'iPad' => route('search', ['query' => 'ipad']),
            'Samsung Tab' => route('search', ['query' => 'samsung tab']),
            'Xiaomi Pad' => route('search', ['query' => 'xiaomi pad']),
            'May doc sach' => route('search', ['query' => 'may doc sach']),
        ]);

        $audioMenu = $this->createItem($headerMenu->id, [
            'label' => 'Am thanh',
            'link' => route('search', ['query' => 'tai nghe']),
            'icon' => 'fas fa-headphones-simple',
            'layout' => MenuItemLayout::MEGAMENU,
            'order' => 4,
        ]);
        $this->createColumnWithLinks($headerMenu->id, $audioMenu->id, 'Tai nghe', 'fas fa-headphones', [
            'True Wireless' => route('search', ['query' => 'tai nghe tws']),
            'Over-ear' => route('search', ['query' => 'tai nghe over ear']),
            'Gaming headset' => route('search', ['query' => 'gaming headset']),
            'AirPods' => route('search', ['query' => 'airpods']),
        ], 1);
        $this->createColumnWithLinks($headerMenu->id, $audioMenu->id, 'Loa', 'fas fa-volume-high', [
            'Loa Bluetooth' => route('search', ['query' => 'loa bluetooth']),
            'Loa mini' => route('search', ['query' => 'loa mini']),
            'Loa karaoke' => route('search', ['query' => 'loa karaoke']),
            'Loa thong minh' => route('search', ['query' => 'loa thong minh']),
        ], 2);
        $this->createColumnWithLinks($headerMenu->id, $audioMenu->id, 'Micro va streaming', 'fas fa-microphone-lines', [
            'Micro thu am' => route('search', ['query' => 'micro thu am']),
            'Mic livestream' => route('search', ['query' => 'mic livestream']),
            'Sound card' => route('search', ['query' => 'sound card']),
            'Webcam' => route('search', ['query' => 'webcam']),
        ], 3);

        $watchMenu = $this->createItem($headerMenu->id, [
            'label' => 'Dong ho',
            'link' => route('search', ['query' => 'dong ho']),
            'icon' => 'fas fa-clock',
            'layout' => MenuItemLayout::DROPDOWN,
            'order' => 5,
        ]);
        $this->createLeafSet($headerMenu->id, $watchMenu->id, [
            'Apple Watch' => route('search', ['query' => 'apple watch']),
            'Samsung Watch' => route('search', ['query' => 'samsung watch']),
            'Garmin' => route('search', ['query' => 'garmin']),
            'Dong ho tre em' => route('search', ['query' => 'dong ho tre em']),
        ]);

        $accessoriesMenu = $this->createItem($headerMenu->id, [
            'label' => 'Phu kien',
            'link' => route('search', ['query' => 'phu kien']),
            'icon' => 'fas fa-plug',
            'layout' => MenuItemLayout::MEGAMENU,
            'order' => 6,
        ]);
        $this->createColumnWithLinks($headerMenu->id, $accessoriesMenu->id, 'Sac va cap', 'fas fa-bolt', [
            'Sac nhanh' => route('search', ['query' => 'sac nhanh']),
            'Cap Type C' => route('search', ['query' => 'cap type c']),
            'Pin du phong' => route('search', ['query' => 'pin du phong']),
            'Sac khong day' => route('search', ['query' => 'sac khong day']),
        ], 1);
        $this->createColumnWithLinks($headerMenu->id, $accessoriesMenu->id, 'Phu kien dien thoai', 'fas fa-mobile', [
            'Op lung' => route('search', ['query' => 'op lung']),
            'Dan man hinh' => route('search', ['query' => 'dan man hinh']),
            'Gia do' => route('search', ['query' => 'gia do dien thoai']),
            'Gay selfie' => route('search', ['query' => 'gay selfie']),
        ], 2);
        $this->createColumnWithLinks($headerMenu->id, $accessoriesMenu->id, 'Do choi setup', 'fas fa-cubes', [
            'Den ban' => route('search', ['query' => 'den ban']),
            'O cam thong minh' => route('search', ['query' => 'o cam thong minh']),
            'Quat mini' => route('search', ['query' => 'quat mini']),
            'Thiet bi wifi' => route('search', ['query' => 'wifi']),
        ], 3);

        $this->createItem($headerMenu->id, [
            'label' => 'Khuyen mai',
            'link' => route('blog'),
            'icon' => 'fas fa-fire-flame-curved',
            'layout' => MenuItemLayout::DEFAULT,
            'order' => 7,
        ]);

        $footerMenu = Menus::create([
            'name' => 'Footer Info Menu',
            'location' => MenuLocation::FOOTER->value,
        ]);

        $this->createLeafSet($footerMenu->id, null, [
            'Gioi thieu' => route('about'),
            'Chinh sach bao mat' => route('policy'),
            'Dieu khoan su dung' => route('policy'),
            'Tin cong nghe' => route('blog'),
        ]);

        $sidebarMenu = Menus::create([
            'name' => 'Footer Support Menu',
            'location' => MenuLocation::SIDEBAR->value,
        ]);

        $this->createLeafSet($sidebarMenu->id, null, [
            'Huong dan mua hang' => route('cart'),
            'Chinh sach doi tra' => route('policy'),
            'Chinh sach bao hanh' => route('policy'),
            'Lien he' => route('about'),
        ]);
    }

    private function createColumnWithLinks(int $menuId, int $parentId, string $label, string $icon, array $links, int $order): void
    {
        $column = $this->createItem($menuId, [
            'label' => $label,
            'link' => '#',
            'icon' => $icon,
            'parent_id' => $parentId,
            'order' => $order,
        ]);

        $this->createLeafSet($menuId, $column->id, $links);
    }

    private function createLeafSet(int $menuId, ?int $parentId, array $links): void
    {
        $order = 1;

        foreach ($links as $label => $link) {
            $this->createItem($menuId, [
                'label' => $label,
                'link' => $link,
                'parent_id' => $parentId,
                'order' => $order++,
                'layout' => MenuItemLayout::DEFAULT,
            ]);
        }
    }

    private function createItem(int $menuId, array $data): MenuItem
    {
        return MenuItem::create([
            'menu_id' => $menuId,
            'parent_id' => $data['parent_id'] ?? null,
            'label' => $data['label'],
            'link' => $data['link'] ?? '#',
            'target' => $data['target'] ?? '_self',
            'icon' => $data['icon'] ?? null,
            'order' => $data['order'] ?? 0,
            'status' => $data['status'] ?? true,
            'type' => ($data['type'] ?? MenuItemTypes::CUSTOM) instanceof MenuItemTypes
                ? ($data['type'] ?? MenuItemTypes::CUSTOM)->value
                : ($data['type'] ?? MenuItemTypes::CUSTOM),
            'layout' => ($data['layout'] ?? MenuItemLayout::DEFAULT) instanceof MenuItemLayout
                ? ($data['layout'] ?? MenuItemLayout::DEFAULT)->value
                : ($data['layout'] ?? MenuItemLayout::DEFAULT),
            'referenced_id' => $data['referenced_id'] ?? 0,
        ]);
    }
}
