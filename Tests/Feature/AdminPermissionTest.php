<?php

namespace App\Apps\Finance\Tests\Feature;

use App\Apps\Finance\Tests\FinanceTestCase;
use App\Enums\Status;
use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Models\AdminUser;

/**
 * 后台接口权限校验测试
 *
 * 框架 CheckPermission 覆盖不到 admin/finance/api/*，
 * 由应用内 AdminPermission 中间件兜底：普通管理员无权限返回 403。
 */
class AdminPermissionTest extends FinanceTestCase
{
    public function test_settings_requires_permission(): void
    {
        $this->actingPlainAdmin();

        $this->getJson('/admin/finance/api/settings')
            ->assertStatus(403)
            ->assertJsonPath('code', 40101);
    }

    public function test_super_admin_can_update_settings(): void
    {
        $this->actingAdmin();

        $this->putJson('/admin/finance/api/settings', ['withdraw_enabled' => true])
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.withdraw_enabled', true);
    }

    public function test_withdrawal_audit_requires_permission(): void
    {
        $this->actingPlainAdmin();

        $this->postJson('/admin/finance/api/withdrawals/1/audit', ['approved' => true])
            ->assertStatus(403)
            ->assertJsonPath('code', 40101);
    }

    public function test_currency_type_options_accessible_with_transaction_view(): void
    {
        $this->createCurrencyType();
        $admin = $this->actingPlainAdmin();
        $this->grantPermission($admin, 'finance.transaction.view');

        $this->getJson('/admin/finance/api/currency-types/all')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonCount(1, 'data');
    }

    public function test_currency_type_options_require_permission(): void
    {
        $this->createCurrencyType();
        $this->actingPlainAdmin();

        $this->getJson('/admin/finance/api/currency-types/all')
            ->assertStatus(403)
            ->assertJsonPath('code', 40101);
    }

    /**
     * 给管理员授予指定权限码（角色 + 权限记录）
     */
    protected function grantPermission(AdminUser $admin, string $code): void
    {
        $role = AdminRole::create([
            'code' => 'finance_reader',
            'name' => '财务只读',
            'description' => '测试角色',
            'parent_id' => 0,
            'sort' => 0,
            'status' => Status::ENABLED,
        ]);

        $permission = AdminPermission::create([
            'name' => '查看资金流水',
            'code' => $code,
            'module' => 'finance',
            'app_id' => 'finance',
            'status' => Status::ENABLED,
        ]);

        $role->permissions()->attach($permission->id);
        $admin->roles()->attach($role->id);
    }
}
