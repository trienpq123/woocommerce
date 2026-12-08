<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Admin;
use App\Services\Admin\UserService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    private $userService;

    public function __construct(UserService $userService)
    {

        breadcrumb_clear();
        $this->userService = $userService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Breadcrumb
        breadcrumb_add('User', route('admin.user.index'));

        $users = $this->userService->getAll($request->all());
        $users->each(function ($user) {
            $user->edit_url = route('admin.user.edit', $user->id);
            $user->delete_url = route('admin.user.destroy', $user->id);
        });
        $columns = [
            ['field' => 'name', 'label' => 'Name'],
            ['field' => 'email', 'label' => 'Email'],
            ['field' => 'phone', 'label' => 'Phone'],
            ['field' => 'role', 'label' => 'Role'],
            ['field' => 'created_at', 'label' => 'Created At'],
        ];

        return view('admin.pages.user.index', compact('users', 'columns'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        // Breadcrumb
        breadcrumb_add(__('admin.user.breadcrumb.index'), route('admin.user.index'));
        breadcrumb_add(__('admin.user.breadcrumb.create'), route('admin.user.index'));
        // get enums rolestatus
        $rolesEnum = RoleStatus::cases();
        $roles = $this->userService->getRoles($request->all());
        $permissions = $this->userService->getPermissions($request->all());

        return view('admin.pages.user.create', compact('rolesEnum', 'roles', 'permissions'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UserRequest $request)
    {
        $this->guardPrivileges($request);

        try {
            $this->userService->createUser($request->all());
            toastr()->success(__('admin.user.create.success'));

            return redirect()->route('admin.user.index');
        } catch (\Exception $e) {
            toastr()->error(__('admin.user.create.error'));
            \Log::error($e->getMessage());

            return back();
        }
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
    public function edit(int $id, Request $request)
    {
        $user = $this->userService->getUserById($id);
        $rolesEnum = RoleStatus::cases();
        $roles = $this->userService->getRoles($request->all());
        $permissions = $this->userService->getPermissions($request->all());

        return view('admin.pages.user.edit', compact('user', 'rolesEnum', 'roles', 'permissions'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id)
    {
        $this->guardPrivileges($request, $id);

        try {
            $this->userService->updateUser($id, $request->all());
            toastr()->success(__('admin.user.update.success'));

            return redirect()->route('admin.user.index');
        } catch (\Exception $e) {
            toastr()->error(__('admin.user.update.error'));
            \Log::error($e->getMessage());

            return back();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $this->guardPrivileges(request(), (int) $id);

        try {
            $this->userService->deleteUser($id);
            toastr()->success(__('admin.user.delete.success'));
        } catch (\Exception $e) {
            toastr()->error(__('admin.user.delete.error'));
            \Log::error($e->getMessage());
        }
    }

    /**
     * Only super-admin may assign roles/permissions, make an account admin/staff,
     * or change an account that already is admin/staff.
     */
    private function guardPrivileges(Request $request, ?int $targetId = null): void
    {
        if (auth('admin')->user()?->hasRole('super-admin')) {
            return;
        }

        $grants = $request->filled('roles')
            || $request->filled('permissions')
            || in_array($request->input('role'), [RoleStatus::ADMIN->value, RoleStatus::STAFF->value], false);

        abort_if($grants || ($targetId !== null && Admin::query()->whereKey($targetId)->exists()), 403);
    }
}
