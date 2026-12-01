<?php

namespace App\Apps\Finance\Services;

use App\Apps\Finance\Exceptions\BusinessException;
use App\Apps\Finance\Models\CurrencyType;
use App\Apps\Finance\Models\PayoutAccount;
use App\Apps\Finance\Models\Withdrawal;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WithdrawalService
{
    protected $accountService;
    protected $settingService;
    protected $payoutAccountService;

    public function __construct(
        AccountService $accountService,
        SettingService $settingService,
        PayoutAccountService $payoutAccountService
    ) {
        $this->accountService = $accountService;
        $this->settingService = $settingService;
        $this->payoutAccountService = $payoutAccountService;
    }

    /**
     * 用户提交提现申请：立即扣减余额并生成待审核提现单
     */
    public function create(int $userId, array $data): array
    {
        if (!$this->settingService->withdrawEnabled()) {
            throw new BusinessException(40001, '提现功能未开启');
        }

        $currencyTypeId = (int) ($data['currency_type_id'] ?? 0);
        $payoutAccountId = (int) ($data['payout_account_id'] ?? 0);
        $amount = round((float) ($data['amount'] ?? 0), 2);
        $remark = trim((string) ($data['remark'] ?? ''));

        $currencyType = CurrencyType::find($currencyTypeId);
        if (!$currencyType || $currencyType->status->value !== 1) {
            throw new BusinessException(40001, '请选择可用的资金类型');
        }

        $payoutAccount = PayoutAccount::where('user_id', $userId)
            ->where('status', 1)
            ->find($payoutAccountId);
        if (!$payoutAccount) {
            throw new BusinessException(40001, '请选择有效的收款账户');
        }

        if ($amount <= 0) {
            throw new BusinessException(40001, '提现金额必须大于 0');
        }

        $precision = (int) ($currencyType->precision ?? 2);
        if (abs(round($amount, $precision) - $amount) > 0.0000001) {
            throw new BusinessException(40001, '提现金额最多保留 ' . $precision . ' 位小数');
        }

        if (mb_strlen($remark) > 200) {
            throw new BusinessException(40001, '备注不能超过 200 个字符');
        }

        $accountSnapshot = json_encode([
            'type' => (int) $payoutAccount->type,
            'type_name' => PayoutAccount::typeMap()[(int) $payoutAccount->type] ?? '',
            'account_name' => $payoutAccount->account_name,
            'account_no' => $payoutAccount->account_no,
            'bank_name' => $payoutAccount->bank_name,
        ], JSON_UNESCAPED_UNICODE);

        try {
            return DB::transaction(function () use ($userId, $currencyTypeId, $payoutAccountId, $amount, $remark, $currencyType, $accountSnapshot) {
                $orderNo = $this->generateOrderNo();

                $withdrawal = Withdrawal::create([
                    'order_no' => $orderNo,
                    'user_id' => $userId,
                    'currency_type_id' => $currencyTypeId,
                    'payout_account_id' => $payoutAccountId,
                    'amount' => $amount,
                    'fee' => 0,
                    'actual_amount' => $amount,
                    'status' => Withdrawal::STATUS_PENDING,
                    'account_snapshot' => $accountSnapshot,
                    'remark' => $remark !== '' ? $remark : null,
                ]);

                // 申请即扣：余额不足时抛异常，整体回滚
                $this->accountService->deduct(
                    $userId,
                    $currencyTypeId,
                    $amount,
                    'withdraw',
                    $orderNo,
                    '提现申请，单号 ' . $orderNo . '（' . $currencyType->name . '）'
                );

                Log::info('提现申请成功', [
                    'app' => 'finance',
                    'order_no' => $orderNo,
                    'user_id' => $userId,
                    'currency_type_id' => $currencyTypeId,
                    'amount' => $amount,
                ]);

                return $this->format($withdrawal->fresh());
            });
        } catch (\RuntimeException $e) {
            Log::warning('提现申请失败', [
                'app' => 'finance',
                'user_id' => $userId,
                'currency_type_id' => $currencyTypeId,
                'amount' => $amount,
                'reason' => $e->getMessage(),
            ]);

            if ($e instanceof BusinessException) {
                throw $e;
            }

            // 余额不足等存量业务异常统一按参数/业务校验失败返回
            throw new BusinessException(40001, $e->getMessage());
        }
    }

    /**
     * 提现单列表（后台）
     */
    public function getList(array $params): array
    {
        $query = Withdrawal::with(['user', 'currencyType', 'payoutAccount']);

        if (isset($params['user_id']) && $params['user_id'] !== '') {
            $query->where('user_id', (int) $params['user_id']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', (int) $params['status']);
        }

        if (isset($params['currency_type_id']) && $params['currency_type_id'] !== '') {
            $query->where('currency_type_id', (int) $params['currency_type_id']);
        }

        if (isset($params['order_no']) && $params['order_no'] !== '') {
            $query->where('order_no', 'like', '%' . $params['order_no'] . '%');
        }

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $keyword = $params['keyword'];
            $query->whereHas('user', function ($q) use ($keyword) {
                $q->where('username', 'like', "%{$keyword}%")
                    ->orWhere('nickname', 'like', "%{$keyword}%");
            });
        }

        if (isset($params['start_time']) && $params['start_time'] !== '') {
            $query->where('create_time', '>=', $params['start_time']);
        }

        if (isset($params['end_time']) && $params['end_time'] !== '') {
            $query->where('create_time', '<=', $params['end_time'] . ' 23:59:59');
        }

        $perPage = (int) ($params['per_page'] ?? 20);
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        $items->through(function (Withdrawal $withdrawal) {
            return $this->format($withdrawal);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 当前用户的提现记录
     */
    public function getUserList(int $userId, array $params = []): array
    {
        $params['user_id'] = $userId;

        return $this->getList($params);
    }

    /**
     * 审核提现单：通过则不退回资金，驳回则原额退回并记流水
     *
     * 状态读取与更新在事务内加行锁，避免并发审核重复退款。
     */
    public function audit(int $id, int $adminId, bool $approved, string $remark = ''): array
    {
        if (mb_strlen($remark) > 200) {
            throw new BusinessException(40001, '审核备注不能超过 200 个字符');
        }

        try {
            return DB::transaction(function () use ($id, $adminId, $approved, $remark) {
                $withdrawal = Withdrawal::where('id', $id)->lockForUpdate()->first();

                if (!$withdrawal) {
                    throw new BusinessException(40001, '提现单不存在');
                }

                if ((int) $withdrawal->status !== Withdrawal::STATUS_PENDING) {
                    throw new BusinessException(40002, '该提现单已处理，不能重复审核');
                }

                if (!$approved) {
                    // 驳回：重新记一笔入账，退回申请时扣减的金额
                    $this->accountService->recharge(
                        (int) $withdrawal->user_id,
                        (int) $withdrawal->currency_type_id,
                        (float) $withdrawal->amount,
                        'withdraw_refund',
                        $withdrawal->order_no,
                        '提现驳回退回，单号 ' . $withdrawal->order_no
                    );
                }

                $withdrawal->status = $approved ? Withdrawal::STATUS_APPROVED : Withdrawal::STATUS_REJECTED;
                $withdrawal->audit_admin_id = $adminId;
                $withdrawal->audit_time = now();
                $withdrawal->audit_remark = $remark !== '' ? $remark : null;
                $withdrawal->save();

                Log::info('提现审核完成', [
                    'app' => 'finance',
                    'withdrawal_id' => $withdrawal->id,
                    'order_no' => $withdrawal->order_no,
                    'admin_id' => $adminId,
                    'approved' => $approved,
                    'amount' => (float) $withdrawal->amount,
                ]);

                return $this->format($withdrawal->fresh());
            });
        } catch (\RuntimeException $e) {
            Log::warning('提现审核失败', [
                'app' => 'finance',
                'withdrawal_id' => $id,
                'admin_id' => $adminId,
                'approved' => $approved,
                'reason' => $e->getMessage(),
            ]);

            if ($e instanceof BusinessException) {
                throw $e;
            }

            throw new BusinessException(40001, $e->getMessage());
        }
    }

    /**
     * 提现单输出结构（手动构建 JSON，日期按统一格式显式输出）
     */
    public function format(Withdrawal $withdrawal): array
    {
        $user = $withdrawal->user;
        $currencyType = $withdrawal->currencyType;
        $snapshot = $withdrawal->account_snapshot ? json_decode($withdrawal->account_snapshot, true) : null;
        $statuses = Withdrawal::statusMap();

        return [
            'id' => $withdrawal->id,
            'order_no' => $withdrawal->order_no,
            'user_id' => $withdrawal->user_id,
            'username' => $user ? $user->username : '',
            'nickname' => $user ? ($user->nickname ?? '') : '',
            'currency_type_id' => $withdrawal->currency_type_id,
            'currency_type_name' => $currencyType ? $currencyType->name : '',
            'currency_symbol' => $currencyType ? $currencyType->symbol : '',
            'payout_account_id' => $withdrawal->payout_account_id,
            'account' => is_array($snapshot) ? $snapshot : null,
            'account_text' => is_array($snapshot)
                ? (($snapshot['type_name'] ?? '') . ' ' . ($snapshot['account_name'] ?? '') . ' ' . $this->payoutAccountService->maskAccountNo((string) ($snapshot['account_no'] ?? '')))
                : '',
            'amount' => (float) $withdrawal->amount,
            'fee' => (float) $withdrawal->fee,
            'actual_amount' => (float) $withdrawal->actual_amount,
            'status' => (int) $withdrawal->status,
            'status_name' => $statuses[(int) $withdrawal->status] ?? '未知',
            'remark' => $withdrawal->remark,
            'audit_remark' => $withdrawal->audit_remark,
            'audit_admin_id' => $withdrawal->audit_admin_id,
            'audit_time' => $withdrawal->audit_time ? $withdrawal->audit_time->format('Y-m-d H:i:s') : null,
            'create_time' => $withdrawal->create_time ? $withdrawal->create_time->format('Y-m-d H:i:s') : null,
        ];
    }

    /**
     * 生成唯一提现单号
     */
    protected function generateOrderNo(): string
    {
        do {
            $orderNo = 'WD' . date('YmdHis') . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (Withdrawal::where('order_no', $orderNo)->exists());

        return $orderNo;
    }
}
