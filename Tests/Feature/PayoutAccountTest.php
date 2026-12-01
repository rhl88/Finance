<?php

namespace App\Apps\Finance\Tests\Feature;

use App\Apps\Finance\Models\PayoutAccount;
use App\Apps\Finance\Tests\FinanceTestCase;
use App\Models\User;

/**
 * 用户端收款账户接口测试
 *
 * 覆盖新增、编辑、删除与校验失败分支。
 */
class PayoutAccountTest extends FinanceTestCase
{
    public function test_create_requires_account_name(): void
    {
        $user = $this->createUser();
        $this->actingAs($user, 'web');

        $response = $this->postJson('/api/user/finance/payout-accounts', [
            'type' => 1,
            'account_no' => '6222020202020202',
        ]);

        $response->assertStatus(422);
        $this->assertSame(0, PayoutAccount::count());
    }

    public function test_create_success(): void
    {
        $user = $this->createUser();
        $this->actingAs($user, 'web');

        $response = $this->postJson('/api/user/finance/payout-accounts', [
            'type' => 1,
            'account_name' => '张三',
            'account_no' => '6222020202020202',
            'bank_name' => '工商银行',
        ]);

        $response->assertOk()->assertJsonPath('code', 0);
        $this->assertSame(1, PayoutAccount::where('user_id', $user->id)->count());
        $this->assertSame('工商银行', PayoutAccount::first()->bank_name);
    }

    public function test_update_success(): void
    {
        $user = $this->createUser();
        $account = PayoutAccount::create([
            'user_id' => $user->id,
            'type' => 2,
            'account_name' => '李四',
            'account_no' => 'wx_123456',
            'status' => 1,
        ]);

        $this->actingAs($user, 'web');

        $response = $this->putJson('/api/user/finance/payout-accounts/' . $account->id, [
            'type' => 1,
            'account_name' => '李四',
            'account_no' => '6222020202020202',
            'bank_name' => '建设银行',
        ]);

        $response->assertOk()->assertJsonPath('code', 0);
        $this->assertSame(1, (int) $account->fresh()->type);
        $this->assertSame('建设银行', $account->fresh()->bank_name);
    }

    public function test_update_rejects_other_users_account(): void
    {
        $owner = $this->createUser();
        $other = $this->createUser();
        $account = PayoutAccount::create([
            'user_id' => $owner->id,
            'type' => 2,
            'account_name' => '王五',
            'account_no' => 'wx_888888',
            'status' => 1,
        ]);

        $this->actingAs($other, 'web');

        $response = $this->putJson('/api/user/finance/payout-accounts/' . $account->id, [
            'type' => 2,
            'account_name' => '篡改',
            'account_no' => 'wx_888888',
        ]);

        $response->assertOk()->assertJsonPath('code', 40001);
        $this->assertSame('王五', $account->fresh()->account_name);
    }

    public function test_duplicate_account_rejected(): void
    {
        $user = $this->createUser();
        PayoutAccount::create([
            'user_id' => $user->id,
            'type' => 3,
            'account_name' => '赵六',
            'account_no' => 'ali_123456',
            'status' => 1,
        ]);

        $this->actingAs($user, 'web');

        $response = $this->postJson('/api/user/finance/payout-accounts', [
            'type' => 3,
            'account_name' => '赵六',
            'account_no' => 'ali_123456',
        ]);

        $response->assertOk()->assertJsonPath('code', 40002);
    }

    public function test_delete_success(): void
    {
        $user = $this->createUser();
        $account = PayoutAccount::create([
            'user_id' => $user->id,
            'type' => 3,
            'account_name' => '赵六',
            'account_no' => 'ali_123456',
            'status' => 1,
        ]);

        $this->actingAs($user, 'web');

        $this->deleteJson('/api/user/finance/payout-accounts/' . $account->id)
            ->assertOk()
            ->assertJsonPath('code', 0);

        $this->assertSame(0, PayoutAccount::count());
    }
}
