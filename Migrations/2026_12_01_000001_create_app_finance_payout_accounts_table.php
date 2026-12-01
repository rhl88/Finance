<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_finance_payout_accounts')) {
            return;
        }

        Schema::create('app_finance_payout_accounts', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->comment('所属用户ID，关联users表');
            $table->unsignedTinyInteger('type')->default(1)->comment('账户类型：1-银行卡 2-微信 3-支付宝');
            $table->string('account_name', 50)->comment('收款人姓名/账户名');
            $table->string('account_no', 100)->comment('银行卡号/微信号/支付宝账号');
            $table->string('bank_name', 100)->nullable()->comment('开户银行，银行卡类型填写');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('user_id', 'idx_user_id');
            $table->index(['type', 'status'], 'idx_type_status');
        });

        DB::statement("ALTER TABLE `app_finance_payout_accounts` COMMENT '用户提现收款账户表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_finance_payout_accounts');
    }
};
