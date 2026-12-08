<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PermissionRequest;
use App\Services\Admin\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    protected $permissionService;

    public function __construct(PermissionService $permissionService)
    {
        breadcrumb_clear();
        $this->permissionService = $permissionService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        breadcrumb_add('Permission', route('admin.permission.index'));

        $permissions = $this->permissionService->getAll($request->all());
        $permissions->each(function ($permission) {
            $permission->edit_url = route('admin.permission.edit', $permission->id);
            $permission->delete_url = route('admin.permission.destroy', $permission->id);
        });
        $columns = [
            ['field' => 'name', 'label' => 'Name'],
        ];

        return view('admin.pages.permission.index', compact('permissions', 'columns'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        breadcrumb_add('Permission', route('admin.permission.index'));
        breadcrumb_add('Create', route('admin.permission.create'));
        $roles = $this->permissionService->getRoles();

        return view('admin.pages.permission.create', compact('roles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PermissionRequest $request): RedirectResponse
    {
        $this->permissionService->create($request->all());

        return back();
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
    public function edit(int $id)
    {
        breadcrumb_add(__('admin.permission.index.title'), route('admin.permission.index'));
        breadcrumb_add(__('admin.permission.edit.title'), route('admin.permission.create'));

        $roles = $this->permissionService->getRoles();
        $permission = $this->permissionService->getById($id);

        return view('admin.pages.permission.edit', compact('permission', 'roles'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        // Permission update is not implemented yet; fail loudly instead of dumping.
        toastr()->error(__('Updating permissions is not supported yet.'));

        return redirect()->route('admin.permission.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return $this->permissionService->delete($id);
    }

    public function getPermissionByRole(string $role)
    {
        return $this->permissionService->getPermissionByRole($role);
    }
}
