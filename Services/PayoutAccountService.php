<?php

namespace App\Apps\Finance\Services;

use App\Apps\Finance\Models\PayoutAccount;
use App\Http\Responses\ApiResponse;

class PayoutAccountService
{
    /**
     * 分页列表（用户端 / 后台指定用户）
     */
    public function getList(int $userId, array $params = []): array
    {
        $query = PayoutAccount::with('user')->where('user_id', $userId);

        if (isset($params['type']) && $params['type'] !== '') {
            $query->where('type', (int) $params['type']);
        }

        $perPage = (int) ($params['per_page'] ?? 20);
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        $items->through(function (PayoutAccount $account) {
            return $this->format($account);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 当前用户全部启用中的收款账户（提现时选择用）
     */
    public function enabledList(int $userId): array
    {
        return PayoutAccount::where('user_id', $userId)
            ->where('status', 1)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function (PayoutAccount $account) {
                return $this->format($account);
            })
            ->all();
    }

    public function create(int $userId, array $data): array
    {
        $type = (int) $data['type'];
        $accountName = trim((string) $data['account_name']);
        $accountNo = trim((string) $data['account_no']);
        $bankName = trim((string) ($data['bank_name'] ?? ''));

        if (!array_key_exists($type, PayoutAccount::typeMap())) {
            throw new \RuntimeException('收款账户类型不正确');
        }

        if ($accountName === '') {
            throw new \RuntimeException('请填写收款人姓名');
        }

        if ($accountNo === '') {
            throw new \RuntimeException('请填写收款账号');
        }

        if ($type === PayoutAccount::TYPE_BANK && $bankName === '') {
            throw new \RuntimeException('银行卡账户请填写开户银行');
        }

        $exists = PayoutAccount::where('user_id', $userId)
            ->where('type', $type)
            ->where('account_no', $accountNo)
            ->exists();

        if ($exists) {
            throw new \RuntimeException('该收款账户已存在');
        }

        $account = PayoutAccount::create([
            'user_id' => $userId,
            'type' => $type,
            'account_name' => $accountName,
            'account_no' => $accountNo,
            'bank_name' => $type === PayoutAccount::TYPE_BANK ? $bankName : null,
            'status' => 1,
        ]);

        return $this->format($account);
    }

    /**
     * 删除收款账户；传入 userId 时校验归属
     */
    public function delete(int $id, ?int $userId = null): void
    {
        $account = PayoutAccount::find($id);

        if (!$account) {
            throw new \RuntimeException('收款账户不存在');
        }

        if ($userId !== null && (int) $account->user_id !== $userId) {
            throw new \RuntimeException('无权操作该收款账户');
        }

        $account->delete();
    }

    public function format(PayoutAccount $account): array
    {
        $user = $account->user;
        $types = PayoutAccount::typeMap();

        return [
            'id' => $account->id,
            'user_id' => $account->user_id,
            'username' => $user ? $user->username : '',
            'nickname' => $user ? ($user->nickname ?? '') : '',
            'type' => (int) $account->type,
            'type_name' => $types[(int) $account->type] ?? '未知',
            'account_name' => $account->account_name,
            'account_no' => $account->account_no,
            'account_no_masked' => $this->maskAccountNo((string) $account->account_no),
            'bank_name' => $account->bank_name,
            'status' => $account->status?->value ?? 1,
            'create_time' => $account->create_time ? $account->create_time->format('Y-m-d H:i:s') : null,
        ];
    }

    /**
     * 账号脱敏：保留前 4 位与后 4 位
     */
    public function maskAccountNo(string $accountNo): string
    {
        $length = mb_strlen($accountNo);

        if ($length <= 8) {
            return $accountNo;
        }

        return mb_substr($accountNo, 0, 4) . str_repeat('*', $length - 8) . mb_substr($accountNo, -4);
    }
}
