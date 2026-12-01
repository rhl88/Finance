<?php

namespace App\Apps\Finance\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends BaseModel
{
    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    protected $table = 'app_finance_transactions';

    protected $fillable = [
        'user_id',
        'currency_type_id',
        'amount',
        'balance_before',
        'balance_after',
        'change_type',
        'source',
        'source_id',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'create_time' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function currencyType(): BelongsTo
    {
        return $this->belongsTo(CurrencyType::class, 'currency_type_id');
    }
}
