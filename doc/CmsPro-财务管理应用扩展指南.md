# CmsPro 财务管理应用扩展指南

> 版本：1.3 | 更新日期：2026-08-12
> 适用应用：Finance v1.0.0+

---

## 一、概述

本文档面向 CmsPro 应用开发者，说明如何在自定义应用中调用 **Finance（财务管理）** 应用的 Service 层方法，实现资金充值、扣款、余额查询等功能。

**核心原则**：扩展接口通过 Service 层内部调用，不暴露 HTTP 端点，防止模拟提交攻击。

---

## 二、Finance 应用扩展接口

### 2.1 服务类

```php
use App\Apps\Finance\Services\AccountService;
```

### 2.2 公开方法

#### recharge() — 充值（增加资金）

```php
public function recharge(int $userId, int $currencyTypeId, float $amount, string $source, string $sourceId, string $description): Transaction
```

| 参数 | 类型 | 说明 |
|------|------|------|
| userId | int | 用户ID |
| currencyTypeId | int | 资金类型ID（对应 app_finance_currency_types.id） |
| amount | float | 充值金额（必须大于0） |
| source | string | 来源标识，格式：`{app_id}.{业务}`，如 `onlinepay.recharge` |
| sourceId | string | 来源关联ID，如订单号 |
| description | string | 流水描述 |

#### deduct() — 扣款（减少资金）

```php
public function deduct(int $userId, int $currencyTypeId, float $amount, string $source, string $sourceId, string $description): Transaction
```

| 参数 | 类型 | 说明 |
|------|------|------|
| amount | float | 扣款金额（必须大于0，方法内部取负） |
| 其他参数 | — | 同 recharge() |

**异常**：余额不足时抛出 `\RuntimeException('余额不足')`。

#### getBalance() — 查询余额

```php
public function getBalance(int $userId, int $currencyTypeId): float
```

返回指定用户指定资金类型的余额。用户或类型不存在时返回 0。

### 2.3 调用示例

#### 在其他应用的 Service 中调用

```php
<?php

namespace App\Apps\Onlinepay\Services;

use App\Apps\Finance\Services\AccountService;

class OrderService
{
    protected $financeAccountService;

    public function __construct(AccountService $financeAccountService)
    {
        $this->financeAccountService = $financeAccountService;
    }

    public function completeOrder(int $orderId): void
    {
        $order = Order::findOrFail($orderId);

        try {
            $this->financeAccountService->recharge(
                $order->user_id,
                1,
                (float) $order->amount,
                'onlinepay.recharge',
                (string) $order->id,
                "在线支付充值，订单号：{$order->order_no}"
            );
        } catch (\RuntimeException $e) {
            Log::error('充值失败', ['order_id' => $orderId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }
}
```

#### 通过 app() 容器调用

```php
$accountService = app(\App\Apps\Finance\Services\AccountService::class);

$balance = $accountService->getBalance($userId, 1);
```

---

## 三、资金来源渠道

### 3.1 概述

来源渠道（SourceChannel）用于将 source 标识映射为可读名称，在流水列表中展示。渠道数据存储在数据库表中，由各应用在安装时注册，后台可查看和启禁用。

**核心原则**：来源渠道由产生流水的应用来声明和注册，而非 Finance 应用硬编码。每个应用在自己的 Install 中注册渠道，卸载时清理。

### 3.2 数据表

| 应用 | 表名 | 说明 |
|------|------|------|
| Finance | `app_finance_source_channels` | 资金来源渠道表 |

### 3.3 表结构

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| code | varchar(60) | 来源标识（唯一），如 `onlinepay.recharge` |
| name | varchar(100) | 显示名称，如 `在线充值` |
| app_id | varchar(60) | 注册应用ID，如 `onlinepay` |
| description | varchar(255) | 渠道描述 |
| status | tinyint | 状态：0-禁用 1-启用 |
| create_time | timestamp | 创建时间 |
| update_time | timestamp | 更新时间 |

### 3.4 source 参数约定

source 参数用于标识资金变动的来源，格式约定：

```
{app_id}.{业务操作}
```

**必须使用应用ID作为前缀**，避免冲突。应用ID对应 `manifest.json` 中的 `id` 字段。

### 3.5 应用注册渠道流程

**第一步：在应用的 Install.php 中注册渠道**

```php
protected function registerSourceChannels(): void
{
    // 资金来源渠道（如果应用也涉及资金变动）
    $financeChannels = [
        ['code' => 'myapp.purchase', 'name' => '购买扣款', 'app_id' => 'myapp', 'description' => '购买商品扣减资金'],
    ];

    if (DB::getSchemaBuilder()->hasTable('app_finance_source_channels')) {
        foreach ($financeChannels as $channel) {
            if (!DB::table('app_finance_source_channels')->where('code', $channel['code'])->exists()) {
                DB::table('app_finance_source_channels')->insert(array_merge($channel, [
                    'status' => 1,
                    'create_time' => now(),
                    'update_time' => now(),
                ]));
            }
        }
    }
}
```

**第二步：在 install/upgrade 中调用，在 uninstall 中清理**

```php
public function install(): void
{
    $this->runMigrations();
    $this->registerSourceChannels();
}

public function upgrade(string $fromVersion, string $toVersion): void
{
    $this->runMigrations();
    $this->registerSourceChannels(); // 幂等，已存在则跳过
}

public function uninstall(): void
{
    $this->removeSourceChannels();
    $this->rollbackMigrations();
}

protected function removeSourceChannels(): void
{
    $codes = ['myapp.purchase'];

    if (DB::getSchemaBuilder()->hasTable('app_finance_source_channels')) {
        DB::table('app_finance_source_channels')->whereIn('code', $codes)->delete();
    }
}
```

**第三步：在 Service 中使用对应的 source 值**

```php
$this->financeAccountService->deduct(
    $userId,
    $currencyTypeId,
    10,
    'myapp.purchase',  // 与注册的 code 一致
    '',
    '购买商品扣减资金'
);
```

### 3.6 已注册渠道一览

| code | name | 注册应用 |
|------|------|----------|
| `admin` | 后台操作 | finance |
| `system` | 系统操作 | finance |
| `onlinepay.recharge` | 在线充值 | onlinepay |
| `onlinepay.refund` | 在线退款 | onlinepay |
| `payclient.recharge` | 支付充值 | payclient |
| `cmspro.pointshop.purchase` | 积分商城购买 | cmspro.pointshop |
| `cmspro.pointshop.refund` | 积分商城退回 | cmspro.pointshop |
| `cmsprohome.license_purchase` | 授权购买扣款 | cmsprohome（首次扣款时由 `TransactionService::autoCreateChannel` 兜底自动注册） |

### 3.7 source_name 映射逻辑

流水列表中的 `source_name` 字段按以下优先级获取可读名称：

1. **来源渠道表**：查询 `app_finance_source_channels`，匹配 `code` 且 `status=1` 的记录
2. **兜底自动创建**：若未命中，系统自动以 source 为 code、source 前缀（首个点之前部分）为 app_id 创建一条来源渠道记录并返回该名称（`TransactionService::autoCreateChannel`），后续直接查表命中

> **说明**：`source_name` 的兜底逻辑会自动注册来源渠道，因此即使某个应用漏注册渠道，也不会影响流水展示，属于安全兜底设计。

---

## 四、注意事项

### 4.1 事务处理

`AccountService` 的 `recharge()`、`deduct()`、`adjust()` 方法内部已使用数据库事务 + `lockForUpdate()` 行锁，保证余额变动的原子性和并发安全。

如果你的业务逻辑涉及多步操作（如先创建订单再扣款），需要在外层包裹事务：

```php
use Illuminate\Support\Facades\DB;

DB::transaction(function () use ($userId, $amount) {
    $order = Order::create([...]);

    $this->financeAccountService->deduct(
        $userId,
        1,
        $amount,
        'myapp.purchase',
        (string) $order->id,
        "购买商品，订单号：{$order->order_no}"
    );
});
```

**注意**：内层事务使用 `lockForUpdate()` 行锁，外层事务需要确保锁的持有时间尽可能短，避免死锁。

### 4.2 并发安全

余额变动使用 `SELECT ... FOR UPDATE` 行锁，同一用户的并发请求会串行执行。如果业务场景有高并发需求（如秒杀），建议在应用层增加队列缓冲。

### 4.3 错误处理

| 异常类型 | 触发条件 | 处理建议 |
|----------|----------|----------|
| `\RuntimeException('余额不足')` | deduct 时余额不够 | 提示用户余额不足，或使用事务回滚 |
| `\RuntimeException('该资金类型已禁用')` | 操作已禁用的类型 | 检查类型状态后再操作 |
| `\Illuminate\Database\Eloquent\ModelNotFoundException` | 类型ID不存在 | 检查类型ID是否正确 |
| `\InvalidArgumentException` | code 格式不合法或重复 | 修正 code 值 |

### 4.4 前置检查

调用扩展接口前，建议先检查目标应用是否已安装并启用：

```php
use App\Models\AppModel;

$financeApp = AppModel::where('app_id', 'finance')->first();
if (!$financeApp || $financeApp->status !== 1) {
    throw new \RuntimeException('财务管理应用未安装或未启用');
}
```

### 4.5 获取类型ID

资金类型ID是动态的，建议通过查询获取：

```php
use App\Apps\Finance\Models\CurrencyType;

$cnyType = CurrencyType::where('code', 'cny')->where('status', 1)->first();
if ($cnyType) {
    $currencyTypeId = $cnyType->id;
}
```

---

## 五、数据表参考

| 表名 | 说明 |
|------|------|
| `app_finance_currency_types` | 资金类型表 |
| `app_finance_accounts` | 用户资金账户表（动态列 balance_{code}） |
| `app_finance_transactions` | 资金流水表 |
| `app_finance_source_channels` | 资金来源渠道表 |

---

## 六、更新记录

| 版本 | 日期 | 更新内容 |
|------|------|----------|
| 1.0 | 2026-05-29 | 初始版本（自「财务与积分」文档拆分） |
| 1.1 | 2026-06-21 | 事件代码命名规范调整：强制要求 `{应用ID}.{操作}` 格式 |
| 1.2 | 2026-06-21 | 新增来源渠道（SourceChannel）机制，来源映射从硬编码改为数据库表驱动 |
| 1.3 | 2026-08-12 | 文档审查更新：修正 `source_name` 映射逻辑描述（补充兜底自动创建来源渠道的完整流程） |
| 1.4 | 2026-09-12 | 已注册渠道一览补充 `cmsprohome.license_purchase`（授权购买扣款，兜底自动注册）；明确在线支付充值入账与发起方余额消费的资金链路追溯方式 |
