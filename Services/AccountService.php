<?php

namespace App\Apps\Finance\Services;

use App\Apps\Finance\Models\Account;
use App\Apps\Finance\Models\CurrencyType;
use App\Apps\Finance\Models\Transaction;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\DB;

class AccountService
{
    public function getList(array $params): array
    {
        $query = Account::with('user');

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $query->whereHas('user', function ($q) use ($params) {
                $q->where('username', 'like', "%{$params['keyword']}%")
                  ->orWhere('nickname', 'like', "%{$params['keyword']}%")
                  ->orWhere('email', 'like', "%{$params['keyword']}%");
            });
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        $currencyTypes = CurrencyType::where('status', 1)->orderBy('sort')->get();
        $items->through(function ($account) use ($currencyTypes) {
            return $this->formatAccount($account, $currencyTypes);
        });

        return ApiResponse::paginate($items);
    }

    public function show(int $id): array
    {
        $account = Account::with('user')->find($id);
        if (!$account) {
            return ApiResponse::error(40401, '账户不存在');
        }

        $currencyTypes = CurrencyType::where('status', 1)->orderBy('sort')->get();
        return ApiResponse::success($this->formatAccount($account, $currencyTypes));
    }

    public function adjust(int $userId, int $currencyTypeId, float $amount, string $description): Transaction
    {
        return $this->changeBalance($userId, $currencyTypeId, $amount, 'admin', '', $description);
    }

    public function recharge(int $userId, int $currencyTypeId, float $amount, string $source, string $sourceId, string $description): Transaction
    {
        return $this->changeBalance($userId, $currencyTypeId, $amount, $source, $sourceId, $description);
    }

    public function deduct(int $userId, int $currencyTypeId, float $amount, string $source, string $sourceId, string $description): Transaction
    {
        return $this->changeBalance($userId, $currencyTypeId, -$amount, $source, $sourceId, $description);
    }

    public function getBalance(int $userId, int $currencyTypeId): float
    {
        $type = CurrencyType::find($currencyTypeId);
        if (!$type) {
            return 0;
        }

        $account = Account::where('user_id', $userId)->first();
        if (!$account) {
            $account = Account::create(['user_id' => $userId]);
        }

        $column = 'balance_' . $type->code;
        return isset($account->$column) ? (float) $account->$column : 0;
    }

    public function getUserAccount(int $userId): array
    {
        $account = Account::where('user_id', $userId)->first();

        if (!$account) {
            $account = Account::create(['user_id' => $userId]);
        }

        return ['balances' => $account->getBalances()];
    }

    protected function changeBalance(int $userId, int $currencyTypeId, float $amount, string $source, string $sourceId, string $description): Transaction
    {
        $type = CurrencyType::findOrFail($currencyTypeId);

        if (!$type->status->value) {
            throw new \RuntimeException('该资金类型已禁用');
        }

        return DB::transaction(function () use ($userId, $type, $amount, $source, $sourceId, $description) {
            $account = Account::where('user_id', $userId)->lockForUpdate()->first();
            if (!$account) {
                $account = Account::create(['user_id' => $userId]);
            }

            $column = 'balance_' . $type->code;
            $balanceBefore = isset($account->$column) ? (float) $account->$column : 0;
            $balanceAfter = $balanceBefore + $amount;

            if ($balanceAfter < 0) {
                throw new \RuntimeException('余额不足');
            }

            $account->$column = $balanceAfter;
            $account->save();

            return Transaction::create([
                'user_id' => $userId,
                'currency_type_id' => $type->id,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'change_type' => $amount > 0 ? 1 : 2,
                'source' => $source,
                'source_id' => $sourceId,
                'description' => $description,
            ]);
        });
    }

    protected function formatAccount(Account $account, $currencyTypes): array
    {
        $user = $account->user;
        $balances = [];
        foreach ($currencyTypes as $type) {
            $column = 'balance_' . $type->code;
            $balances[] = [
                'type_id' => $type->id,
                'type_name' => $type->name,
                'code' => $type->code,
                'symbol' => $type->symbol,
                'precision' => $type->precision,
                'balance' => isset($account->$column) ? (float) $account->$column : 0,
            ];
        }

        return [
            'id' => $account->id,
            'user_id' => $account->user_id,
            'username' => $user ? $user->username : '',
            'nickname' => $user ? ($user->nickname ?? '') : '',
            'balances' => $balances,
            'status' => $account->status->value,
            'create_time' => $account->create_time ? $account->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $account->update_time ? $account->update_time->format('Y-m-d H:i:s') : null,
        ];
    }
}
