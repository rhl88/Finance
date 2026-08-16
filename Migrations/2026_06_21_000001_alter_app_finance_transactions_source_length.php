<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 扩大资金流水 source 列长度
 *
 * 与积分流水同步，source 值可能包含较长的应用前缀，原 varchar(30) 不够用。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_finance_transactions', function (Blueprint $table) {
            $table->string('source', 60)->change();
        });
    }

    public function down(): void
    {
        Schema::table('app_finance_transactions', function (Blueprint $table) {
            $table->string('source', 30)->change();
        });
    }
};
