<?php

namespace Tests\Feature\Security;

use App\Enums\AdminStatus;
use App\Enums\RoleStatus;
use App\Models\Admin;
use App\Models\User;
use Database\Seeders\AdminPermissionSeeder;
use Database\Seeders\AdminSeeder;
use Database\Seeders\SettingWebsiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * T13 / SEC-10: back-office routes are gated by Spatie permissions (guard admin).
 */
class AdminPermissionTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $role = 'staff', array $attributes = []): Admin
    {
        $user = User::factory()->create(array_merge([
            'email' => Str::random(8).'@example.com',
            'password' => Hash::make('Secret#12345'),
            'role' => $role,
            'status' => AdminStatus::ACTIVE->value,
            'google2fa_secret' => (new Google2FA)->generateSecretKey(32),
            'two_factor_confirmed' => true,
            'two_factor_enabled' => true,
        ], $attributes));

        return Admin::findOrFail($user->id);
    }

    /** Authenticated on the admin guard with a 2FA-verified session. */
    private function as(Admin $admin): static
    {
        return $this->actingAs($admin, 'admin')
            ->withSession(['google2fa' => ['authenticated' => (string) $admin->id]]);
    }

    public function test_migration_creates_catalog_and_roles_on_admin_guard(): void
    {
        foreach (AdminPermissionSeeder::permissionNames() as $name) {
            $this->assertDatabaseHas('permissions', ['name' => $name, 'guard_name' => 'admin']);
        }
        $this->assertDatabaseHas('roles', ['name' => 'super-admin', 'guard_name' => 'admin']);
        $this->assertDatabaseHas('roles', ['name' => 'staff', 'guard_name' => 'admin']);
    }

    public function test_staff_without_permission_gets_403_on_sensitive_resources(): void
    {
        $staff = $this->makeAdmin();
        $staff->assignRole('staff');

        foreach (['/admin/user', '/admin/role', '/admin/permission', '/admin/setting'] as $uri) {
            $this->as($staff)->get($uri)->assertForbidden();
        }
        $this->as($staff)->delete('/admin/products/1')->assertForbidden();
        $this->as($staff)->get('/admin/excel/orders')->assertForbidden();
    }

    public function test_admin_without_any_role_gets_403(): void
    {
        $staff = $this->makeAdmin();

        $this->as($staff)->get('/admin/products')->assertForbidden();
        $this->as($staff)->get('/admin/orders')->assertForbidden();
    }

    public function test_staff_with_products_view_can_list_products(): void
    {
        $staff = $this->makeAdmin();
        $staff->givePermissionTo('products.view');

        $this->as($staff)->get('/admin/products')->assertOk();
        // view does not imply write
        $this->as($staff)->get('/admin/products/create')->assertForbidden();
    }

    public function test_default_staff_role_can_open_products(): void
    {
        $staff = $this->makeAdmin();
        $staff->assignRole('staff');

        $this->as($staff)->get('/admin/products')->assertOk();
    }

    public function test_role_assigned_through_user_model_applies_to_admin_guard(): void
    {
        $staff = $this->makeAdmin();
        // The user management screen syncs roles on App\Models\User.
        User::findOrFail($staff->id)->roles()->sync([Role::findByName('staff', 'admin')->id]);

        $this->as(Admin::findOrFail($staff->id))->get('/admin/products')->assertOk();
    }

    public function test_super_admin_can_access_everything(): void
    {
        $admin = $this->makeAdmin(RoleStatus::ADMIN->value);
        $admin->assignRole('super-admin');
        $this->seed(SettingWebsiteSeeder::class); // settings view needs its keys

        foreach ([
            '/admin/user', '/admin/role', '/admin/permission', '/admin/setting',
            '/admin/products', '/admin/dashboard',
        ] as $uri) {
            $this->as($admin)->get($uri)->assertOk();
        }
    }

    public function test_super_admin_bypasses_permissions_not_granted_to_role(): void
    {
        Permission::findOrCreate('some.future-permission', 'admin');
        $admin = $this->makeAdmin(RoleStatus::ADMIN->value);
        $admin->assignRole('super-admin');

        $this->assertTrue($admin->can('some.future-permission'));
    }

    public function test_permission_check_still_requires_2fa(): void
    {
        $admin = $this->makeAdmin(RoleStatus::ADMIN->value);
        $admin->assignRole('super-admin');

        $this->actingAs($admin, 'admin')->get('/admin/user')->assertRedirect();
    }

    public function test_seeder_is_idempotent_and_assigns_default_roles(): void
    {
        $seedAdmin = $this->makeAdmin(RoleStatus::ADMIN->value, ['email' => 'admin@example.com']);
        $legacyAdmin = $this->makeAdmin(RoleStatus::ADMIN->value);
        $legacyStaff = $this->makeAdmin(RoleStatus::STAFF->value);
        $managed = $this->makeAdmin(RoleStatus::ADMIN->value);
        $managed->assignRole('staff'); // explicit assignment must be kept
        $customer = User::factory()->create(['role' => RoleStatus::CUSTOMER->value]);

        (new AdminPermissionSeeder)->run();
        (new AdminPermissionSeeder)->run();

        $this->assertTrue($seedAdmin->fresh()->hasRole('super-admin'));
        $this->assertTrue($legacyAdmin->fresh()->hasRole('super-admin'));
        $this->assertTrue($legacyStaff->fresh()->hasRole('staff'));
        $this->assertFalse($legacyStaff->fresh()->hasRole('super-admin'));
        $this->assertFalse($managed->fresh()->hasRole('super-admin'));
        $this->assertCount(0, $customer->fresh()->roles);

        $this->assertSame(1, Role::where('name', 'super-admin')->count());
        $this->assertSame(
            count(AdminPermissionSeeder::permissionNames()),
            Permission::where('guard_name', 'admin')->count()
        );
        $this->assertSame(1, $seedAdmin->fresh()->roles()->count());
    }

    public function test_admin_seeder_grants_super_admin_to_seed_account(): void
    {
        $this->seed(AdminSeeder::class);

        $this->assertTrue(Admin::where('email', 'admin@example.com')->firstOrFail()->hasRole('super-admin'));
    }
}
