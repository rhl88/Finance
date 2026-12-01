<?php

namespace App\Apps\Finance\Tests;

use App\Enums\Status;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 财务管理应用测试基类
 *
 * 说明：
 * 1. 应用建表迁移含 MySQL 专用 ALTER TABLE COMMENT，SQLite 无法执行，
 *    因此按线上迁移结构手工建表。
 * 2. 应用 ServiceProvider 只对已安装应用注册，测试环境需手动注册以加载路由。
 */
abstract class FinanceTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createFinanceTables();
        $this->registerFinanceProvider();
    }

    protected function createFinanceTables(): void
    {
        if (!Schema::hasTable('app_finance_currency_types')) {
            Schema::create('app_finance_currency_types', function ($table) {
                $table->bigIncrements('id');
                $table->string('name', 50);
                $table->string('code', 20);
                $table->string('symbol', 10)->nullable();
                $table->unsignedInteger('precision')->default(2);
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('app_finance_accounts')) {
            Schema::create('app_finance_accounts', function ($table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->unique();
                $table->decimal('balance_cny', 12, 2)->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('app_finance_transactions')) {
            Schema::create('app_finance_transactions', function ($table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('currency_type_id');
                $table->decimal('amount', 12, 2);
                $table->decimal('balance_before', 12, 2);
                $table->decimal('balance_after', 12, 2);
                $table->unsignedTinyInteger('change_type');
                $table->string('source', 60);
                $table->string('source_id', 50)->nullable();
                $table->string('description', 200)->nullable();
                $table->timestamp('create_time')->nullable();
            });
        }

        if (!Schema::hasTable('app_finance_source_channels')) {
            Schema::create('app_finance_source_channels', function ($table) {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('name', 100);
                $table->string('app_id', 60)->default('');
                $table->string('description', 255)->default('');
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('app_finance_payout_accounts')) {
            Schema::create('app_finance_payout_accounts', function ($table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedTinyInteger('type')->default(1);
                $table->string('account_name', 50);
                $table->string('account_no', 100);
                $table->string('bank_name', 100)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('app_finance_withdrawals')) {
            Schema::create('app_finance_withdrawals', function ($table) {
                $table->bigIncrements('id');
                $table->string('order_no', 32)->unique();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('currency_type_id');
                $table->unsignedBigInteger('payout_account_id');
                $table->decimal('amount', 12, 2);
                $table->decimal('fee', 12, 2)->default(0);
                $table->decimal('actual_amount', 12, 2);
                $table->unsignedTinyInteger('status')->default(0);
                $table->string('account_snapshot', 500)->nullable();
                $table->string('remark', 200)->nullable();
                $table->string('audit_remark', 200)->nullable();
                $table->unsignedBigInteger('audit_admin_id')->nullable();
                $table->timestamp('audit_time')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }

    protected function registerFinanceProvider(): void
    {
        $provider = $this->app->register(\App\Apps\Finance\ServiceProvider::class);
        if ($provider && method_exists($provider, 'boot')) {
            $this->app->call([$provider, 'boot']);
        }

        $this->app->make('router')->getRoutes()->refreshNameLookups();
    }

    /**
     * 创建人民币资金类型
     */
    protected function createCurrencyType(): int
    {
        return (int) \App\Apps\Finance\Models\CurrencyType::create([
            'name' => '人民币',
            'code' => 'cny',
            'symbol' => '¥',
            'precision' => 2,
            'sort' => 0,
            'status' => 1,
        ])->id;
    }

    /**
     * 创建前台用户，并按需写入初始余额
     */
    protected function createUser(float $balance = 0): User
    {
        $user = User::create([
            'username' => 'u_' . uniqid(),
            'nickname' => '测试用户',
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);

        if ($balance > 0) {
            $account = \App\Apps\Finance\Models\Account::create([
                'user_id' => $user->id,
                'status' => 1,
            ]);
            // balance_cny 不在 fillable 中，直接赋值后保存
            $account->balance_cny = $balance;
            $account->save();
        }

        return $user;
    }

    /**
     * 超管登录（权限校验直接放行）
     */
    protected function actingAdmin(): AdminUser
    {
        $admin = AdminUser::create([
            'username' => 'admin_' . uniqid(),
            'password' => bcrypt('123456'),
            'name' => '测试管理员',
            'status' => 1,
        ]);

        $role = AdminRole::firstOrCreate(
            ['code' => 'super_admin'],
            [
                'name' => '超级管理员',
                'description' => '系统内置超级管理员',
                'parent_id' => 0,
                'sort' => 0,
                'status' => Status::ENABLED,
            ]
        );
        $admin->roles()->attach($role->id);

        $this->actingAs($admin, 'admin');

        return $admin;
    }

    /**
     * 普通管理员登录（无任何权限）
     */
    protected function actingPlainAdmin(): AdminUser
    {
        $admin = AdminUser::create([
            'username' => 'plain_' . uniqid(),
            'password' => bcrypt('123456'),
            'name' => '普通管理员',
            'status' => 1,
        ]);

        $this->actingAs($admin, 'admin');

        return $admin;
    }
}
