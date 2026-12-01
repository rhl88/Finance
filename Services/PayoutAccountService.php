<?php

namespace App\Apps\Finance\Services;

use App\Apps\Finance\Exceptions\BusinessException;
use App\Apps\Finance\Models\PayoutAccount;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Log;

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

    /**
     * 新增收款账户
     */
    public function create(int $userId, array $data): array
    {
        $payload = $this->normalize($data);

        $this->assertDuplicate($userId, $payload['type'], $payload['account_no']);

        $account = PayoutAccount::create([
            'user_id' => $userId,
            'type' => $payload['type'],
            'account_name' => $payload['account_name'],
            'account_no' => $payload['account_no'],
            'bank_name' => $payload['bank_name'],
            'status' => 1,
        ]);

        Log::info('收款账户新增', [
            'app' => 'finance',
            'user_id' => $userId,
            'account_id' => $account->id,
            'type' => $payload['type'],
        ]);

        return $this->format($account);
    }

    /**
     * 编辑收款账户（仅允许操作本人账户）
     */
    public function update(int $id, int $userId, array $data): array
    {
        $account = PayoutAccount::where('user_id', $userId)->find($id);

        if (!$account) {
            throw new BusinessException(40001, '收款账户不存在或无权操作');
        }

        $payload = $this->normalize($data);

        $this->assertDuplicate($userId, $payload['type'], $payload['account_no'], (int) $account->id);

        $account->type = $payload['type'];
        $account->account_name = $payload['account_name'];
        $account->account_no = $payload['account_no'];
        $account->bank_name = $payload['bank_name'];
        $account->save();

        Log::info('收款账户修改', [
            'app' => 'finance',
            'user_id' => $userId,
            'account_id' => $account->id,
            'type' => $payload['type'],
        ]);

        return $this->format($account->fresh());
    }

    /**
     * 删除收款账户；传入 userId 时校验归属
     */
    public function delete(int $id, ?int $userId = null): void
    {
        $account = PayoutAccount::find($id);

        if (!$account) {
            throw new BusinessException(40001, '收款账户不存在');
        }

        if ($userId !== null && (int) $account->user_id !== $userId) {
            throw new BusinessException(40001, '无权操作该收款账户');
        }

        $account->delete();

        Log::info('收款账户删除', [
            'app' => 'finance',
            'user_id' => $account->user_id,
            'account_id' => $id,
        ]);
    }

    /**
     * 入参校验与规范化：类型合法、必填非空、银行卡必须有开户行
     */
    protected function normalize(array $data): array
    {
        $type = (int) ($data['type'] ?? 0);
        $accountName = trim((string) ($data['account_name'] ?? ''));
        $accountNo = trim((string) ($data['account_no'] ?? ''));
        $bankName = trim((string) ($data['bank_name'] ?? ''));

        if (!array_key_exists($type, PayoutAccount::typeMap())) {
            throw new BusinessException(40001, '收款账户类型不正确');
        }

        if ($accountName === '') {
            throw new BusinessException(40001, '请填写收款人姓名');
        }

        if ($accountNo === '') {
            throw new BusinessException(40001, '请填写收款账号');
        }

        if ($type === PayoutAccount::TYPE_BANK && $bankName === '') {
            throw new BusinessException(40001, '银行卡账户请填写开户银行');
        }

        return [
            'type' => $type,
            'account_name' => $accountName,
            'account_no' => $accountNo,
            'bank_name' => $type === PayoutAccount::TYPE_BANK ? $bankName : null,
        ];
    }

    /**
     * 同一用户同类型账号不可重复（编辑时排除自身）
     */
    protected function assertDuplicate(int $userId, int $type, string $accountNo, ?int $exceptId = null): void
    {
        $query = PayoutAccount::where('user_id', $userId)
            ->where('type', $type)
            ->where('account_no', $accountNo);

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        if ($query->exists()) {
            throw new BusinessException(40002, '该收款账户已存在');
        }
    }

    /**
     * 收款账户输出结构（手动构建 JSON，日期按统一格式显式输出）
     */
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
