<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_finance_source_channels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique()->comment('来源标识，如 onlinepay.recharge');
            $table->string('name', 100)->comment('显示名称，如 在线充值');
            $table->string('app_id', 60)->default('')->comment('注册应用ID，如 onlinepay');
            $table->string('description', 255)->default('')->comment('渠道描述');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable();
            $table->timestamp('update_time')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_finance_source_channels');
    }
};
