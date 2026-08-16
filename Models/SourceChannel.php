<?php

namespace App\Apps\Finance\Models;

use Illuminate\Database\Eloquent\Model;

class SourceChannel extends Model
{
    protected $table = 'app_finance_source_channels';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
        'app_id',
        'description',
        'status',
        'create_time',
        'update_time',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->create_time = $model->create_time ?? now();
            $model->update_time = now();
        });

        static::updating(function ($model) {
            $model->update_time = now();
        });
    }
}
