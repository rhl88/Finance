<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_finance_currency_types')) {
            return;
        }

        Schema::create('app_finance_currency_types', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 30)->comment('类型名称');
            $table->string('code', 20)->unique()->comment('类型编码，仅允许小写字母数字下划线');
            $table->string('symbol', 10)->comment('货币符号');
            $table->unsignedTinyInteger('precision')->default(2)->comment('小数位数');
            $table->integer('sort')->default(0)->comment('排序值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_finance_currency_types` COMMENT '资金类型表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_finance_currency_types');
    }
};
