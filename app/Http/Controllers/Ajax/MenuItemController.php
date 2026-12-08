<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuItemRequest;
use App\Services\Admin\MenuService;
use Illuminate\Http\Request;

class MenuItemController extends Controller
{
    protected $menuService;

    public function __construct(MenuService $menu)
    {
        $this->menuService = $menu;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MenuItemRequest $request)
    {
        $data = $request->validated();
        $menuItem = $this->menuService->createMenuItem($data);

        return Response()->json([
            'message' => 'success',
            'data' => $menuItem,
            'type' => 'create',
            'status' => 200,
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $data = $request->all();

        try {
            if (isset($data['output'])) {
                $this->menuService->updateOrderMenuItem($data['output'], $id);
            } else {
                $this->menuService->updateMenuItem($data, $id);
            }
        } catch (\Throwable $th) {
            \Log::error('Error updating menu item: '.$th->getMessage());

            return response()->json([
                'message' => 'Error updating menu item',
                'status' => 500,
            ]);
        }

        return Response()->json([
            'message' => 'success',
            'type' => 'update',
            'status' => 200,
            'data' => $data,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $locale, int $id)
    {
        $menuItem = $this->menuService->deleteItem($id);

        return response()->json([
            'message' => 'success',
            'status' => 200,
        ]);
    }
}
