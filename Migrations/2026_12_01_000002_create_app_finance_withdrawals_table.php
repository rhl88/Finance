<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_finance_withdrawals')) {
            return;
        }

        Schema::create('app_finance_withdrawals', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('order_no', 32)->unique()->comment('提现单号');
            $table->unsignedBigInteger('user_id')->comment('申请用户ID，关联users表');
            $table->unsignedBigInteger('currency_type_id')->comment('资金类型ID，关联app_finance_currency_types表');
            $table->unsignedBigInteger('payout_account_id')->comment('收款账户ID，关联app_finance_payout_accounts表');
            $table->decimal('amount', 12, 2)->comment('申请提现金额');
            $table->decimal('fee', 12, 2)->default(0)->comment('手续费');
            $table->decimal('actual_amount', 12, 2)->comment('实际到账金额');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待审核 1-已通过 2-已驳回');
            $table->string('account_snapshot', 500)->nullable()->comment('提现时的收款账户快照');
            $table->string('remark', 200)->nullable()->comment('用户备注');
            $table->string('audit_remark', 200)->nullable()->comment('审核备注');
            $table->unsignedBigInteger('audit_admin_id')->nullable()->comment('审核管理员ID');
            $table->timestamp('audit_time')->nullable()->comment('审核时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('user_id', 'idx_user_id');
            $table->index('currency_type_id', 'idx_currency_type_id');
            $table->index('status', 'idx_status');
            $table->index('create_time', 'idx_create_time');
        });

        DB::statement("ALTER TABLE `app_finance_withdrawals` COMMENT '用户提现申请表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_finance_withdrawals');
    }
};
