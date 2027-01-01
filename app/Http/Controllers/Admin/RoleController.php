<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoleRequest;
use App\Services\Admin\RoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class RoleController extends Controller
{
    protected $roleService;

    public function __construct(RoleService $roleService)
    {
        breadcrumb_clear();
        $this->roleService = $roleService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        breadcrumb_add('Role', route('admin.role.index'));

        $roles = $this->roleService->getAllRoles($request->all());
        $roles->each(function ($role) {
            $role->edit_url = route('admin.role.edit', $role->id);
            $role->delete_url = route('admin.role.destroy', $role->id);
            $role->permissions_html = $this->formatPermissionsAsHtml($role->permissions);
        });
        $columns = [
            ['field' => 'name', 'label' => 'Role'],
            ['field' => 'permissions_html', 'label' => 'Permissions', 'render' => true],
        ];

        return view('admin.pages.role.index', compact('roles', 'columns'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        breadcrumb_add(__('admin.role.breadcrumb.title'), route('admin.role.index'));
        breadcrumb_add(__('admin.role.breadcrumb.create'), route('admin.role.create'));
        $permissions = $this->roleService->getAllPermissions();

        return view('admin.pages.role.create', compact('permissions'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RoleRequest $request)
    {
        abort_unless(auth('admin')->user()?->hasRole('super-admin'), 403);

        $role = $this->roleService->createRole($request->all());
        if ($role) {
            // toastr()->success('Role created successfully');
            return redirect()->route('admin.role.index')->with('success', 'Role created successfully');
        }

        return redirect()->back()->with('error', 'Something went wrong');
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
    public function edit(int $role)
    {
        $role = $this->roleService->getRoleById($role);
        $permissions = $this->roleService->getAllPermissions();

        return view('admin.pages.role.edit', compact('role', 'permissions'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RoleRequest $request, int $id)
    {
        abort_unless(auth('admin')->user()?->hasRole('super-admin'), 403);

        $role = $this->roleService->updateRole($id, $request->all());
        if ($role) {
            toastr()->success('Role updated successfully');

            return redirect()->route('admin.role.index')->with('success', 'Role updated successfully');
        }

        return redirect()->back()->with('error', 'Something went wrong');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        abort_unless(auth('admin')->user()?->hasRole('super-admin'), 403);

        $role = $this->roleService->deleteRole($id);
        if ($role) {
            toastr()->success('Role deleted successfully');
        }
    }

    /**
     * Format permissions collection as HTML badges
     *
     * @param  Collection  $permissions
     * @return string
     */
    private function formatPermissionsAsHtml($permissions)
    {
        if ($permissions->isEmpty()) {
            return '<span class="badge bg-secondary">No permissions</span>';
        }

        return $permissions->map(function ($permission) {
            return '<span class="badge bg-info me-1">'.e($permission->name).'</span>';
        })->join(' ');
    }

    /**
     * Retrieve the permissions associated with the specified role.
     *
     * @param  int  $role  The ID of the role to retrieve permissions for.
     * @return array Array of permission IDs.
     */
    public function getPermissionByRole(Request $request)
    {
        if (! $request->filled('role_id')) {
            return response()->json([
                'permissions' => [],
                'total' => 0,
            ], 200);
        }

        $permissions = $this->roleService->getPermissionByRole($request->role_id);

        return response()->json([
            'permissions' => $permissions,
            'total' => count($permissions),
        ], 200);
    }
}
