<?php

namespace App\Apps\Finance\Tests\Feature;

use App\Apps\Finance\Tests\FinanceTestCase;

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
}
