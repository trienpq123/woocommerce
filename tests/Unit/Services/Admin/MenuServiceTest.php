<?php

namespace Tests\Unit\Services\Admin;

use App\Models\MenuItem;
use App\Models\Menus;
use App\Repositories\Contracts\MenuItemRepositoryInterface;
use App\Repositories\Contracts\MenusRepositoryInterface;
use App\Services\Admin\MenuService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class MenuServiceTest extends TestCase
{
    private MenusRepositoryInterface $menuRepo;

    private MenuItemRepositoryInterface $menuItemRepo;

    private MenuService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // createMock dependencies constructor
        $this->menuRepo = $this->createMock(MenusRepositoryInterface::class);
        $this->menuItemRepo = $this->createMock(MenuItemRepositoryInterface::class);

        // create service with mock dependencies
        $this->service = new MenuService($this->menuRepo, $this->menuItemRepo);
    }

    /**
     * Tạo collection MenuItem (model thật, chưa lưu DB) từ mảng mô tả.
     * Dùng forceFill vì id không nằm trong $fillable.
     */
    private function makeItems(array $rows): Collection
    {
        return collect($rows)->map(fn (array $row) => (new MenuItem)->forceFill($row));
    }

    public function test_build_menu_tree_with_flat_items_returns_top_level_array(): void
    {
        // Arrange: create collection items
        $items = $this->makeItems([
            ['id' => 1, 'label' => 'Home',    'parent_id' => null, 'order' => 0],
            ['id' => 2, 'label' => 'About',   'parent_id' => null, 'order' => 1],
            ['id' => 3, 'label' => 'Contact', 'parent_id' => null, 'order' => 2],
        ]);

        // Act: call directly
        $result = $this->service->buildMenuTree($items);

        // Assert
        $this->assertIsArray($result);
        $this->assertCount(3, $result);
        $this->assertEquals('Home', $result[0]['label']);
        $this->assertEquals('About', $result[1]['label']);
        $this->assertEquals('Contact', $result[2]['label']);
        // Top-level items có children = [] (empty array)
        $this->assertEquals([], $result[0]['children']);
    }

    public function test_build_menu_tree_with_nested_items_returns_correct_tree(): void
    {
        // Arrange
        $items = $this->makeItems([
            ['id' => 1, 'label' => 'Home',     'parent_id' => null, 'order' => 0],
            ['id' => 2, 'label' => 'Products', 'parent_id' => 1,    'order' => 0],
            ['id' => 3, 'label' => 'Services', 'parent_id' => 1,    'order' => 1],
            ['id' => 4, 'label' => 'Phones',   'parent_id' => 2,    'order' => 0],
        ]);

        // Act
        $result = $this->service->buildMenuTree($items);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('Home', $result[0]['label']);

        // Home have 2 children: Products and Services
        $this->assertCount(2, $result[0]['children']);
        $this->assertEquals('Products', $result[0]['children'][0]['label']);
        $this->assertEquals('Services', $result[0]['children'][1]['label']);

        // Products have 1 child: Phones
        $this->assertCount(1, $result[0]['children'][0]['children']);
        $this->assertEquals('Phones', $result[0]['children'][0]['children'][0]['label']);

        // Phones have no children
        $this->assertEquals([], $result[0]['children'][0]['children'][0]['children']);
    }

    public function test_build_menu_tree_with_empty_collection_returns_empty_array(): void
    {
        // Arrange
        $items = collect([]);

        // Act
        $result = $this->service->buildMenuTree($items);

        // Assert
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function test_build_menu_tree_with_specific_parent_id_returns_only_children(): void
    {
        // Arrange
        $items = $this->makeItems([
            ['id' => 1, 'label' => 'Home',     'parent_id' => null, 'order' => 0],
            ['id' => 2, 'label' => 'Products', 'parent_id' => 1,    'order' => 0],
            ['id' => 3, 'label' => 'Services', 'parent_id' => 1,    'order' => 1],
        ]);

        // Act
        $result = $this->service->buildMenuTree($items, parentId: 1);

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals('Products', $result[0]['label']);
        $this->assertEquals('Services', $result[1]['label']);
    }

    public function test_get_menus_fetches_items_from_repo_and_builds_tree(): void
    {
        // Arrange: Mock menuItemRepo
        $fakeItems = $this->makeItems([
            ['id' => 1, 'label' => 'Home',    'parent_id' => null, 'order' => 0],
            ['id' => 2, 'label' => 'About',   'parent_id' => null, 'order' => 1],
            ['id' => 3, 'label' => 'Contact', 'parent_id' => 1,    'order' => 0],
        ]);

        // Mock dependency menu item repo and return fake items
        $this->menuItemRepo
            ->expects($this->once())
            ->method('getMenusItem')
            ->with(5)
            ->willReturn($fakeItems);

        // Act
        $result = $this->service->getMenus(5);

        // Assert: Result is array (already passed through buildMenuTree)
        $this->assertIsArray($result);
        $this->assertCount(2, $result); // 2 top-level items (Home, About)

        // Home has 1 child (Contact)
        $this->assertCount(1, $result[0]['children']);
        $this->assertEquals('Contact', $result[0]['children'][0]['label']);
    }

    public function test_get_menus_by_location_returns_tree_when_menu_found(): void
    {
        // Arrange
        $fakeMenuItems = $this->makeItems([
            ['id' => 1, 'label' => 'Home',  'parent_id' => null, 'order' => 0],
            ['id' => 2, 'label' => 'About', 'parent_id' => null, 'order' => 1],
        ]);

        $fakeMenu = new Menus;
        $fakeMenu->menuItems = $fakeMenuItems;

        $this->menuRepo
            ->expects($this->once())
            ->method('getMenusByLocation')
            ->with(1) // location = 1
            ->willReturn($fakeMenu);

        // Act
        $result = $this->service->getMenusByLocation(1);

        // Assert
        $this->assertIsArray($result);
        $this->assertCount(2, $result);
    }

    public function test_get_menus_by_location_returns_empty_array_when_menu_not_found(): void
    {
        // Arrange
        $this->menuRepo
            ->method('getMenusByLocation')
            ->willReturn(null);

        // Act
        $result = $this->service->getMenusByLocation(99);

        // Assert
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function test_get_menu_item_returns_item_from_repository(): void
    {
        // Arrange
        $fakeItem = $this->makeItems([['id' => 1, 'label' => 'Home']])->first();

        $this->menuItemRepo
            ->method('findById')
            ->willReturn($fakeItem);

        // Act
        $result = $this->service->getMenuItem(1);

        // Assert
        $this->assertSame($fakeItem, $result);
    }

    public function test_find_by_id_returns_menu_when_found(): void
    {
        // Arrange
        $fakeMenu = new Menus(['id' => 1, 'name' => 'Main Menu']);

        $this->menuRepo
            ->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($fakeMenu);

        // Act
        $result = $this->service->findById(1);

        // Assert
        $this->assertSame($fakeMenu, $result);
    }

    public function test_find_by_id_returns_null_when_not_found(): void
    {
        // Arrange
        $this->menuRepo
            ->method('findById')
            ->willReturn(null);

        // Act
        $result = $this->service->findById(999);

        // Assert
        $this->assertNull($result);
    }

    public function test_update_order_menu_item_updates_order_and_parent_id(): void
    {
        // Arrange
        $items = [
            ['id' => 1, 'label' => 'Home'],
            ['id' => 2, 'label' => 'About'],
        ];

        // Mock MenuItem objects
        $menuItem1 = $this->getMockBuilder(MenuItem::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['update'])
            ->getMock();

        $menuItem2 = $this->getMockBuilder(MenuItem::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['update'])
            ->getMock();

        // findById()
        $this->menuItemRepo
            ->expects($this->exactly(2))
            ->method('findById')
            ->willReturnOnConsecutiveCalls($menuItem1, $menuItem2);

        $menuItem1->expects($this->once())
            ->method('update')
            ->with(['order' => 0, 'parent_id' => null]);

        $menuItem2->expects($this->once())
            ->method('update')
            ->with(['order' => 1, 'parent_id' => null]);

        // Act
        $result = $this->service->updateOrderMenuItem($items, 10);

        // Assert
        $this->assertTrue($result);
    }

    public function test_update_order_menu_item_handles_nested_children(): void
    {
        // Arrange
        $items = [
            [
                'id' => 1,
                'label' => 'Home',
                'children' => [
                    [
                        'id' => 2,
                        'label' => 'Products',
                        'order' => 0,
                        'parent' => 1,
                    ],
                ],
            ],
        ];

        // Mock MenuItem objects
        $menuItem1 = $this->getMockBuilder(MenuItem::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['update'])
            ->getMock();

        $menuItem2 = $this->getMockBuilder(MenuItem::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['update'])
            ->getMock();

        // findById()
        $this->menuItemRepo
            ->expects($this->exactly(2))
            ->method('findById')
            ->willReturnOnConsecutiveCalls($menuItem1, $menuItem2);

        // Verify update()
        $menuItem1->expects($this->once())
            ->method('update')
            ->with(['order' => 0, 'parent_id' => null]);

        // Verify update()
        $menuItem2->expects($this->once())
            ->method('update')
            ->with(['order' => 0, 'parent_id' => 1]);

        // Act
        $result = $this->service->updateOrderMenuItem($items, 10);

        // Assert
        $this->assertTrue($result);
    }

    public function test_delete_item_delegates_to_repository(): void
    {
        // Arrange
        $this->menuItemRepo
            ->expects($this->once())
            ->method('delete')
            ->with(42)
            ->willReturn(true);

        // Act
        $result = $this->service->deleteItem(42);

        // Assert
        $this->assertTrue($result);
    }
}
