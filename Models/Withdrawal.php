<?php

namespace App\Apps\Finance\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends BaseModel
{
    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $table = 'app_finance_withdrawals';

    public const STATUS_PENDING = 0;
    public const STATUS_APPROVED = 1;
    public const STATUS_REJECTED = 2;

    protected $fillable = [
        'order_no',
        'user_id',
        'currency_type_id',
        'payout_account_id',
        'amount',
        'fee',
        'actual_amount',
        'status',
        'account_snapshot',
        'remark',
        'audit_remark',
        'audit_admin_id',
        'audit_time',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'fee' => 'decimal:2',
        'actual_amount' => 'decimal:2',
        'status' => 'integer',
        'audit_time' => 'datetime',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function currencyType(): BelongsTo
    {
        return $this->belongsTo(CurrencyType::class, 'currency_type_id');
    }

    public function payoutAccount(): BelongsTo
    {
        return $this->belongsTo(PayoutAccount::class, 'payout_account_id');
    }

    public static function statusMap(): array
    {
        return [
            self::STATUS_PENDING => '待审核',
            self::STATUS_APPROVED => '已通过',
            self::STATUS_REJECTED => '已驳回',
        ];
    }
}
