<?php

namespace App\Apps\Finance\Models;

use App\Enums\Status;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayoutAccount extends BaseModel
{
    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $table = 'app_finance_payout_accounts';

    public const TYPE_BANK = 1;
    public const TYPE_WECHAT = 2;
    public const TYPE_ALIPAY = 3;

    protected $fillable = [
        'user_id',
        'type',
        'account_name',
        'account_no',
        'bank_name',
        'status',
    ];

    protected $casts = [
        'status' => Status::class,
        'type' => 'integer',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public static function typeMap(): array
    {
        return [
            self::TYPE_BANK => '银行卡',
            self::TYPE_WECHAT => '微信',
            self::TYPE_ALIPAY => '支付宝',
        ];
    }
}
