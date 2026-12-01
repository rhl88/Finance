<?php

namespace App\Apps\Finance\Models;

use App\Enums\Status;
use App\Models\BaseModel;

class CurrencyType extends BaseModel
{
    protected $table = 'app_finance_currency_types';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'code',
        'symbol',
        'precision',
        'sort',
        'status',
    ];

    protected $casts = [
        'status' => Status::class,
        'precision' => 'integer',
        'sort' => 'integer',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];
}
