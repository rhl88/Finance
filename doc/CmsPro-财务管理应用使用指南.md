# CmsPro 财务管理应用 · 使用指南

> 版本：1.1.5 | 更新日期：2026-12-01
> 应用版本：1.1.5 | 应用 ID：`finance`

> 本指南帮助开发者快速安装、运行和验证财务管理应用。

---

## 一、环境要求

| 项目 | 要求 |
|------|------|
| PHP | >= 8.3 |
| CmsPro | >= 5.0.0 |
| 数据库 | MySQL 5.7+ / MariaDB 10.3+ |
| Web 服务器 | Nginx / Apache（需支持 URL 重写） |

---

## 二、安装

### 2.1 通过后台应用市场安装

1. 登录 CmsPro 后台管理系统
2. 进入「应用管理」→「应用市场」
3. 找到「财务管理」应用
4. 点击「安装」按钮
5. 安装完成后点击「启用」

### 2.2 验证安装

安装完成后，以下数据应自动生成：

| 检查项 | 预期结果 |
|--------|---------|
| 数据库表 | `app_finance_currency_types`（资金类型）、`app_finance_accounts`（资金账户）、`app_finance_transactions`（资金流水）、`app_finance_source_channels`（来源渠道）、`app_finance_payout_accounts`（提现收款账户）、`app_finance_withdrawals`（提现申请） |
| 默认币种 | `app_finance_currency_types` 表中新增人民币（cny）记录 |
| 来源渠道 | `app_finance_source_channels` 表中新增 `admin`、`system` 两条记录 |
| 后台菜单 | 「财务管理」顶级菜单及 6 个子菜单（资金类型/资金账户/资金流水/提现管理/来源渠道/应用设置） |
| 用户菜单 | 「我的财务」父级菜单及 3 个子菜单（我的财务/我的资金/资金流水） |
| 权限 | `admin_permissions` 表中新增 8 条权限记录：`finance.manage` / `finance.account.view` / `finance.account.adjust` / `finance.currency_type.manage` / `finance.transaction.view` / `finance.withdraw.view` / `finance.withdraw.audit` / `finance.setting.manage`，由 `AdminPermission` 中间件按接口分组校验 |

---

## 三、功能验证

### 3.1 后台管理端

访问路径：`/admin/finance/`

| 页面 | URL | 验证要点 |
|------|-----|---------|
| 资金类型 | `/admin/finance/currency-types` | 列表展示默认人民币类型，新增/编辑/删除/启停正常 |
| 资金账户 | `/admin/finance/accounts` | 列表展示用户资金账户，查看详情 |
| 资金调整 | `/admin/finance/accounts/adjust` | 调整用户资金（充值/扣款），生成流水 |
| 资金流水 | `/admin/finance/transactions` | 列表展示资金流水，来源渠道名称展示 |
| 提现管理 | `/admin/finance/withdrawals` | 列表展示用户提现单，支持审核通过与驳回退回 |
| 来源渠道 | `/admin/finance/source-channels` | 列表展示来源渠道，启停切换 |
| 应用设置 | `/admin/finance/settings` | 「功能控制」分组，资金提现开关，开启后用户端显示账户管理与提现入口 |

**资金调整验证步骤：**

1. 进入「资金账户」页，选择某用户
2. 点击「调整资金」，选择调整类型（增加/减少）和金额
3. 保存后确认账户余额变化
4. 进入「资金流水」页，确认生成对应流水记录

**提现流程验证步骤：**

1. 后台「应用设置」开启资金提现开关
2. 用户进入「我的财务」页，点击「增加账户」，绑定银行卡/微信/支付宝收款账户
3. 点击「资金提现」，选择资金类型、收款账户与金额提交；余额立即扣减，生成待审核提现单与 `withdraw` 来源流水
4. 后台「提现管理」点击通过：状态变为已通过，资金不再退回（线下已打款）
5. 点击驳回：金额原额退回用户余额，并生成 `withdraw_refund` 来源流水
6. 关闭提现开关后，用户端「账户管理」区域隐藏，已生成的提现单仍可在后台处理

### 3.2 用户中心端

访问路径：`/user/finance/`

| 页面 | URL | 验证要点 |
|------|-----|---------|
| 我的财务 | `/user/finance/overview` | 统计卡片展示余额；提现开关开启时下方显示「账户管理」，可增加收款账户并申请提现 |
| 我的资金 | `/user/finance` | 展示当前用户各币种余额 |
| 资金流水 | `/user/finance/transactions` | 仅显示当前用户的资金流水 |

**数据隔离验证：**

1. 用户 A 有一笔资金流水
2. 用户 B 登录后访问「资金流水」
3. 确认看不到用户 A 的流水

### 3.3 用户中心 API

| 接口 | 方法 | URL | 验证要点 |
|------|------|-----|---------|
| 我的账户 | GET | `/api/user/finance/accounts` | 需登录，返回当前用户账户 |
| 我的流水 | GET | `/api/user/finance/transactions` | 需登录，返回当前用户流水 |
| 资金类型 | GET | `/api/user/finance/currency-types` | 需登录，返回资金类型列表 |
| 功能开关 | GET | `/api/user/finance/settings` | 返回 `withdraw_enabled`，控制账户管理区域显示 |
| 收款账户列表 | GET | `/api/user/finance/payout-accounts` | 需登录，返回当前用户收款账户 |
| 增加收款账户 | POST | `/api/user/finance/payout-accounts` | 类型 1-银行卡/2-微信/3-支付宝，同类型账号不可重复；「我的财务」概览页「新增收款账户」按钮 |
| 编辑收款账户 | PUT | `/api/user/finance/payout-accounts/{id}` | 回填并修改账号信息，只能编辑本人账户；概览页账户表操作列「编辑」按钮 |
| 删除收款账户 | DELETE | `/api/user/finance/payout-accounts/{id}` | 只能删除本人账户 |
| 提交提现 | POST | `/api/user/finance/withdrawals` | 申请即扣余额，生成待审核提现单；余额不足返回错误 |
| 我的提现记录 | GET | `/api/user/finance/withdrawals` | 需登录，返回当前用户提现单 |

---

## 四、卸载验证

1. 在后台「应用管理」中卸载财务管理应用
2. 确认以下数据被清理：

| 检查项 | 预期结果 |
|--------|---------|
| 数据库表 | `app_finance_*` 表已删除 |
| 后台菜单 | 「财务管理」菜单已移除 |
| 用户菜单 | 「我的财务」菜单已移除 |
| 权限 | `finance.*` 权限记录已删除 |
| 缓存 | 应用缓存已清空（Cache::flush） |

> 注意：卸载会删除所有资金账户与流水数据，请谨慎操作。

---

## 五、目录结构

```
app/Apps/Finance/
├── manifest.json              # 应用元数据声明
├── ServiceProvider.php        # 应用入口（路由/视图注册）
├── Install.php                # 安装/卸载/升级逻辑
├── icon.png                   # 应用图标
├── Config/
│   └── finance.php            # 默认配置兜底
├── Controllers/
│   ├── Admin/                 # 后台控制器（资金类型/账户/流水/来源渠道/视图）
│   └── User/                  # 用户中心控制器（账户/视图）
├── Models/
│   ├── Account.php            # 资金账户模型
│   ├── CurrencyType.php       # 资金类型模型
│   ├── SourceChannel.php      # 来源渠道模型
│   └── Transaction.php        # 资金流水模型
├── Services/
│   ├── AccountService.php     # 资金账户服务（充值/扣款/余额查询）
│   ├── CurrencyTypeService.php # 资金类型服务
│   └── TransactionService.php # 资金流水服务
├── Routes/
│   ├── admin.php              # 后台页面路由
│   ├── admin_api.php          # 后台 API 路由
│   ├── user.php               # 用户中心页面路由
│   └── user_api.php           # 用户中心 API 路由
├── Migrations/                # 5 个迁移文件
├── Views/
│   ├── Admin/                 # 后台视图（资金类型/账户/流水/来源渠道）
│   └── User/                  # 用户中心视图（账户/流水）
└── doc/
    ├── CmsPro-财务管理应用扩展指南.md  # 扩展指南文档
    ├── CmsPro-财务管理应用特性清单.md  # 特性清单文档
    └── CmsPro-财务管理应用使用指南.md  # 本文档
```

---

## 六、常见问题

### Q: 安装后页面 404？

A: 检查以下几项：
1. 应用是否已「启用」（安装≠启用，需手动点启用）
2. 路由缓存是否已清理：`php artisan route:clear`

### Q: 资金调整后余额未变化？

A: 检查：
1. 调整金额是否大于 0
2. 调整类型是否正确（增加/减少）
3. 资金类型是否已启用

### Q: 扣款提示余额不足？

A: 用户指定资金类型余额不足时无法扣款。可通过后台「资金调整」增加余额，或通过在线支付充值。

### Q: 流水来源名称显示为 code？

A: 来源渠道未注册时，系统会自动以 source 为 code 创建来源渠道记录并显示名称。若显示异常，检查 `app_finance_source_channels` 表中对应渠道的状态是否为启用。

---

## 七、版本历史

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-08-13 | 初始文档版本（对应应用 1.1.1） |
