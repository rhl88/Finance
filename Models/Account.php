<?php

namespace App\Apps\Finance\Models;

use App\Enums\Status;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Account extends BaseModel
{
    protected $table = 'app_finance_accounts';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'status',
    ];

    protected $casts = [
        'status' => Status::class,
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function getBalances(): array
    {
        $currencyTypes = CurrencyType::where('status', 1)->orderBy('sort')->get();
        $balances = [];
        foreach ($currencyTypes as $type) {
            $column = 'balance_' . $type->code;
            $balances[] = [
                'type_id' => $type->id,
                'type_name' => $type->name,
                'code' => $type->code,
                'symbol' => $type->symbol,
                'precision' => $type->precision,
                'balance' => isset($this->$column) ? (float) $this->$column : 0,
            ];
        }
        return $balances;
    }
}
