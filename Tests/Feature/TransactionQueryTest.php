<?php

namespace App\Apps\Finance\Tests\Feature;

use App\Apps\Finance\Models\Transaction;
use App\Apps\Finance\Tests\FinanceTestCase;

/**
 * 资金流水列表查询测试
 *
 * 覆盖描述关键字模糊搜索与时间区间参数兼容。
 */
class TransactionQueryTest extends FinanceTestCase
{
    public function test_keyword_fuzzy_matches_description(): void
    {
        $currencyTypeId = $this->createCurrencyType();
        $user = $this->createUser();
        $this->createTransaction($user->id, $currencyTypeId, '工资入账');
        $this->createTransaction($user->id, $currencyTypeId, '提现退款');
        $this->actingAdmin();

        $this->getJson('/admin/finance/api/transactions?keyword=' . urlencode('工资'))
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.pagination.total', 1);

        $this->getJson('/admin/finance/api/transactions?keyword=' . urlencode('不存在'))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0);
    }

    public function test_date_range_params_filter_create_time(): void
    {
        $currencyTypeId = $this->createCurrencyType();
        $user = $this->createUser();
        $this->createTransaction($user->id, $currencyTypeId, '十月流水', '2026-10-01 10:00:00');
        $this->createTransaction($user->id, $currencyTypeId, '十一月流水', '2026-11-01 10:00:00');
        $this->actingAdmin();

        $this->getJson('/admin/finance/api/transactions?start_date=2026-11-01&end_date=2026-11-30')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1);
    }

    protected function createTransaction(int $userId, int $currencyTypeId, string $description, string $createTime = '2026-11-01 10:00:00'): void
    {
        $transaction = Transaction::create([
            'user_id' => $userId,
            'currency_type_id' => $currencyTypeId,
            'amount' => 10,
            'balance_before' => 10,
            'balance_after' => 20,
            'change_type' => 1,
            'source' => 'admin',
            'description' => $description,
        ]);

        // create_time、update_time 不在 fillable 中，直接赋值后保存
        $transaction->create_time = $createTime;
        $transaction->save();
    }
}
