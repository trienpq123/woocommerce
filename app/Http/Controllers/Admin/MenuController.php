<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MenuItemLayout;
use App\Enums\MenuItemTypes;
use App\Enums\MenuLocation;
use App\Http\Controllers\Controller;
use App\Http\Requests\MenuRequest;
use App\Services\Admin\MenuService;

class MenuController extends Controller
{
    protected $menuService;

    public function __construct(MenuService $menuService)
    {
        breadcrumb_clear();

        $this->menuService = $menuService;
    }

    public function index()
    {
        // Breadcrumb
        breadcrumb_add(__('admin.menu.breadcrumb.index'), route('admin.menu-widget.index'));

        $menus = $this->menuService->getAll();

        $menus->each(function ($menu) {
            $menu->edit_url = route('admin.menu-widget.edit', $menu->id);
            $menu->delete_url = route('admin.menu-widget.destroy', $menu->id);
        });
        $columns = [
            ['field' => 'STT', 'label' => __('admin.menu.table.stt')],
            ['field' => 'name', 'label' => __('admin.menu.table.name')],
        ];

        return view('admin.pages.menu.index', compact('menus', 'columns'));
    }

    public function create()
    {
        breadcrumb_add(__('admin.menu.breadcrumb.create'), route('admin.menu-widget.create'));

        return view('admin.pages.menu.create');
    }

    public function store(MenuRequest $request)
    {
        $this->menuService->create(request()->all());

        toastr()->success(__('admin.category.success'));

        return redirect()->route('admin.menu-widget.index');
    }

    public function edit(int $id)
    {
        breadcrumb_add(__('admin.menu.breadcrumb.edit'), route('admin.menu-widget.edit', $id));

        $menu = $this->menuService->findById($id);
        $menus = $this->menuService->getMenus($id);
        $menuLocation = MenuLocation::cases();
        $menuItemTypes = MenuItemTypes::cases();
        $menuItemLayouts = MenuItemLayout::cases();

        return view('admin.pages.menu.edit', compact('menu', 'menus', 'menuLocation', 'menuItemTypes', 'menuItemLayouts'));
    }

    public function update(MenuRequest $request, int $id)
    {
        $this->menuService->update($id, $request->all());
        toastr()->success(__('admin.menu-widget.success'));

        return redirect()->route('admin.menu-widget.index');
    }
}
