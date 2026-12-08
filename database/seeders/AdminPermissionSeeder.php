<?php

namespace Database\Seeders;

use App\Enums\RoleStatus;
use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Back-office permission catalog (guard `admin`) and default roles.
 *
 * Idempotent: safe to run on every deploy. See docs/permissions.md.
 *
 *  - Creates every `<resource>.<action>` permission listed in RESOURCES.
 *  - Creates role `super-admin` (bypasses every check through Gate::before in
 *    AppServiceProvider) and syncs it with all permissions (display only).
 *  - Creates role `staff` with STAFF_PERMISSIONS on first creation only, so
 *    later edits made from the Role screen are not overwritten.
 *  - Assigns `super-admin` to admin@example.com and to every account whose
 *    `users.role` column is `admin`, and `staff` to every `users.role = staff`
 *    account, but only when that account has no admin-guard role yet.
 */
class AdminPermissionSeeder extends Seeder
{
    public const GUARD = 'admin';

    public const SUPER_ADMIN = 'super-admin';

    public const STAFF = 'staff';

    public const SEED_ADMIN_EMAIL = 'admin@example.com';

    /**
     * resource => allowed actions. Resource names follow routes/admin.php.
     *
     * @var array<string, list<string>>
     */
    public const RESOURCES = [
        'products' => ['view', 'create', 'update', 'delete'],
        'orders' => ['view', 'create', 'update', 'delete'],
        'coupon' => ['view', 'create', 'update', 'delete'],
        'promotion' => ['view', 'create', 'update', 'delete'],
        'review' => ['view', 'update', 'delete'],
        'category' => ['view', 'create', 'update', 'delete'],
        'attribute' => ['view', 'create', 'update', 'delete'],
        'article' => ['view', 'create', 'update', 'delete'],
        'topic' => ['view', 'create', 'update', 'delete'],
        'banner' => ['view', 'create', 'update', 'delete'],
        'menu-widget' => ['view', 'create', 'update', 'delete'],
        'dashboard-widgets' => ['view', 'create', 'update', 'delete'],
        'user' => ['view', 'create', 'update', 'delete'],
        'role' => ['view', 'create', 'update', 'delete'],
        'permission' => ['view', 'create', 'update', 'delete'],
        'setting' => ['view', 'update'],
        'notifications' => ['view', 'update', 'delete'],
        'exports' => ['view'],
    ];

    /**
     * Default operational permissions for role `staff`.
     *
     * @var list<string>
     */
    public const STAFF_PERMISSIONS = [
        'products.view', 'products.create', 'products.update',
        'orders.view', 'orders.update',
        'review.view', 'review.update',
        'coupon.view', 'coupon.update',
        'promotion.view',
        'category.view',
        'attribute.view',
        'article.view',
        'notifications.view', 'notifications.update',
    ];

    /**
     * @return list<string>
     */
    public static function permissionNames(): array
    {
        $names = [];
        foreach (self::RESOURCES as $resource => $actions) {
            foreach ($actions as $action) {
                $names[] = "{$resource}.{$action}";
            }
        }

        return $names;
    }

    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        DB::transaction(function () {
            foreach (self::permissionNames() as $name) {
                Permission::findOrCreate($name, self::GUARD);
            }

            $superAdmin = Role::findOrCreate(self::SUPER_ADMIN, self::GUARD);
            $superAdmin->syncPermissions(self::permissionNames());

            $staff = Role::findOrCreate(self::STAFF, self::GUARD);
            if ($staff->wasRecentlyCreated) {
                $staff->syncPermissions(self::STAFF_PERMISSIONS);
            }

            $this->assignDefaultRoles($superAdmin, $staff);
        });

        $registrar->forgetCachedPermissions();
    }

    private function assignDefaultRoles(Role $superAdmin, Role $staff): void
    {
        // Admin global scope already limits this to role admin/staff accounts.
        Admin::query()->with('roles')->chunkById(200, function ($admins) use ($superAdmin, $staff) {
            foreach ($admins as $admin) {
                $role = $admin->role instanceof RoleStatus ? $admin->role->value : $admin->role;

                if ($admin->email === self::SEED_ADMIN_EMAIL) {
                    if (! $admin->hasRole($superAdmin)) {
                        $admin->assignRole($superAdmin);
                    }

                    continue;
                }

                if ($admin->roles->where('guard_name', self::GUARD)->isNotEmpty()) {
                    continue; // already managed from the Role/User screens
                }

                if ($role === RoleStatus::ADMIN->value) {
                    $admin->assignRole($superAdmin);
                } elseif ($role === RoleStatus::STAFF->value) {
                    $admin->assignRole($staff);
                }
            }
        });
    }
}
