<?php

namespace Tests\Feature\Security;

use App\Enums\AdminStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RoleStatus;
use App\Models\Admin;
use App\Models\Orders;
use App\Models\User;
use App\Services\Users\OrderCancellationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivilegeEscalationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $permissions = [], string $role = 'staff'): Admin
    {
        $user = User::factory()->create(['role' => RoleStatus::STAFF->value, 'status' => AdminStatus::ACTIVE->value]);
        $user->forceFill([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed' => true,
            'two_factor_enabled' => true,
        ])->save();

        $admin = Admin::findOrFail($user->id);
        $admin->assignRole($role);
        if ($permissions !== []) {
            $admin->givePermissionTo($permissions);
        }

        return $admin;
    }

    private function as(Admin $admin): static
    {
        return $this->actingAs($admin, 'admin')->withSession(['google2fa' => ['authenticated' => (string) $admin->id]]);
    }

    public function test_user_update_permission_cannot_touch_another_back_office_account(): void
    {
        $target = $this->admin(role: 'super-admin');

        $this->as($this->admin(['user.update']))
            ->put("/admin/user/{$target->id}", ['password' => 'taken-over-123'])
            ->assertForbidden();
    }

    public function test_user_update_permission_cannot_make_a_customer_admin(): void
    {
        $customer = User::factory()->create(['role' => RoleStatus::CUSTOMER->value]);

        $this->as($this->admin(['user.update']))
            ->put("/admin/user/{$customer->id}", ['role' => 'admin'])
            ->assertForbidden();
    }

    public function test_role_permission_cannot_be_used_to_grant_more_rights(): void
    {
        $this->as($this->admin(['role.create']))
            ->post('/admin/role', ['name' => 'mine', 'permissions' => ['user.delete']])
            ->assertForbidden();
    }

    public function test_admin_ajax_writes_require_permission(): void
    {
        $this->as($this->admin())->delete('/admin/ajax/menu-item/1')->assertForbidden();
    }

    public function test_staff_cannot_confirm_a_gateway_payment_by_hand(): void
    {
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::MOMO->value,
            'payment_status' => PaymentStatus::PROCESS->value,
            'status' => OrderStatus::PROCESS->value,
        ]);

        $this->as($this->admin(['orders.update']))
            ->put("/admin/orders/{$order->id}", ['payment_status' => PaymentStatus::CONFIRM->value])
            ->assertSessionHasErrors('payment_status');

        $this->assertSame(PaymentStatus::PROCESS, $order->fresh()->payment_status);
    }

    public function test_delivered_order_cannot_be_cancelled(): void
    {
        $order = Orders::factory()->create([
            'payment_status' => PaymentStatus::PROCESS->value,
            'status' => OrderStatus::DELIVERED->value,
        ]);

        $this->assertFalse(app(OrderCancellationService::class)->cancel($order, 'test'));
        $this->assertSame(OrderStatus::DELIVERED, $order->fresh()->status);
    }
}
