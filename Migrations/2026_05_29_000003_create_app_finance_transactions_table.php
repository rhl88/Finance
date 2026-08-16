<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_finance_transactions')) {
            return;
        }

        Schema::create('app_finance_transactions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->comment('用户ID，关联users表');
            $table->unsignedBigInteger('currency_type_id')->comment('资金类型ID，关联app_finance_currency_types表');
            $table->decimal('amount', 12, 2)->comment('变动金额，正数增加负数减少');
            $table->decimal('balance_before', 12, 2)->comment('变动前余额');
            $table->decimal('balance_after', 12, 2)->comment('变动后余额');
            $table->unsignedTinyInteger('change_type')->comment('变动类型：1-增加 2-减少');
            $table->string('source', 30)->comment('来源标识：admin/recharge/withdraw/system');
            $table->string('source_id', 50)->nullable()->comment('来源关联ID');
            $table->string('description', 200)->nullable()->comment('流水描述');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('user_id', 'idx_user_id');
            $table->index('currency_type_id', 'idx_currency_type_id');
            $table->index('source', 'idx_source');
            $table->index('create_time', 'idx_create_time');
        });

        DB::statement("ALTER TABLE `app_finance_transactions` COMMENT '资金流水表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_finance_transactions');
    }
};
