<?php

namespace App\Apps\Finance\Tests\Feature;

use App\Apps\Finance\Models\Account;
use App\Apps\Finance\Models\PayoutAccount;
use App\Apps\Finance\Models\Withdrawal;
use App\Apps\Finance\Services\SettingService;
use App\Apps\Finance\Tests\FinanceTestCase;

/**
 * 提现申请与审核测试
 *
 * 覆盖功能开关、余额不足回滚、申请即扣、驳回退回、重复审核。
 */
class WithdrawalTest extends FinanceTestCase
{
    protected function enableWithdraw(): void
    {
        $this->app->make(SettingService::class)->saveWithdrawEnabled(true);
    }

    protected function makePayoutAccount(int $userId): PayoutAccount
    {
        return PayoutAccount::create([
            'user_id' => $userId,
            'type' => 1,
            'account_name' => '张三',
            'account_no' => '6222020202020202',
            'bank_name' => '工商银行',
            'status' => 1,
        ]);
    }

    public function test_withdraw_rejected_when_switch_off(): void
    {
        $user = $this->createUser(100);
        $currencyTypeId = $this->createCurrencyType();
        $payout = $this->makePayoutAccount($user->id);

        $this->actingAs($user, 'web');

        $response = $this->postJson('/api/user/finance/withdrawals', [
            'currency_type_id' => $currencyTypeId,
            'payout_account_id' => $payout->id,
            'amount' => 50,
        ]);

        $response->assertOk()->assertJsonPath('code', 40001);
        $this->assertSame(0, Withdrawal::count());
    }

    public function test_withdraw_rejected_when_balance_insufficient(): void
    {
        $this->enableWithdraw();

        $user = $this->createUser(10);
        $currencyTypeId = $this->createCurrencyType();
        $payout = $this->makePayoutAccount($user->id);

        $this->actingAs($user, 'web');

        $response = $this->postJson('/api/user/finance/withdrawals', [
            'currency_type_id' => $currencyTypeId,
            'payout_account_id' => $payout->id,
            'amount' => 50,
        ]);

        $response->assertOk()->assertJsonPath('code', 40001);
        $this->assertSame(0, Withdrawal::count());
        $this->assertSame(10.0, (float) Account::where('user_id', $user->id)->value('balance_cny'));
    }

    public function test_withdraw_deducts_balance_and_records_transaction(): void
    {
        $this->enableWithdraw();

        $user = $this->createUser(100);
        $currencyTypeId = $this->createCurrencyType();
        $payout = $this->makePayoutAccount($user->id);

        $this->actingAs($user, 'web');

        $response = $this->postJson('/api/user/finance/withdrawals', [
            'currency_type_id' => $currencyTypeId,
            'payout_account_id' => $payout->id,
            'amount' => 50,
        ]);

        $response->assertOk()->assertJsonPath('code', 0);
        $this->assertSame(1, Withdrawal::count());
        $this->assertSame(0, (int) Withdrawal::first()->status);
        $this->assertSame(50.0, (float) Account::where('user_id', $user->id)->value('balance_cny'));
        $this->assertDatabaseHas('app_finance_transactions', [
            'user_id' => $user->id,
            'source' => 'withdraw',
        ]);
    }

    public function test_reject_audit_refunds_balance(): void
    {
        $this->enableWithdraw();

        $user = $this->createUser(100);
        $currencyTypeId = $this->createCurrencyType();
        $payout = $this->makePayoutAccount($user->id);

        $this->actingAs($user, 'web');
        $this->postJson('/api/user/finance/withdrawals', [
            'currency_type_id' => $currencyTypeId,
            'payout_account_id' => $payout->id,
            'amount' => 50,
        ])->assertJsonPath('code', 0);

        $withdrawalId = (int) Withdrawal::first()->id;

        $this->actingAs($this->actingAdmin(), 'admin');
        $this->postJson('/admin/finance/api/withdrawals/' . $withdrawalId . '/audit', [
            'approved' => false,
            'remark' => '账户信息有误',
        ])->assertOk()->assertJsonPath('code', 0);

        $this->assertSame(2, (int) Withdrawal::first()->status);
        $this->assertSame(100.0, (float) Account::where('user_id', $user->id)->value('balance_cny'));
        $this->assertDatabaseHas('app_finance_transactions', [
            'user_id' => $user->id,
            'source' => 'withdraw_refund',
        ]);
    }

    public function test_repeat_audit_rejected(): void
    {
        $this->enableWithdraw();

        $user = $this->createUser(100);
        $currencyTypeId = $this->createCurrencyType();
        $payout = $this->makePayoutAccount($user->id);

        $this->actingAs($user, 'web');
        $this->postJson('/api/user/finance/withdrawals', [
            'currency_type_id' => $currencyTypeId,
            'payout_account_id' => $payout->id,
            'amount' => 50,
        ]);

        $withdrawalId = (int) Withdrawal::first()->id;

        $this->actingAs($this->actingAdmin(), 'admin');
        $this->postJson('/admin/finance/api/withdrawals/' . $withdrawalId . '/audit', [
            'approved' => true,
        ])->assertJsonPath('code', 0);

        $this->postJson('/admin/finance/api/withdrawals/' . $withdrawalId . '/audit', [
            'approved' => true,
        ])->assertOk()->assertJsonPath('code', 40002);

        $this->assertSame(1, (int) Withdrawal::first()->status);
        $this->assertSame(50.0, (float) Account::where('user_id', $user->id)->value('balance_cny'));
    }
}
