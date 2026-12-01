# CmsPro 财务管理应用 · 特性清单

> 版本：1.0.0 | 更新日期：2026-08-13
> 应用版本：1.1.1 | 应用 ID：`finance`

> 本文档系统整理 CmsPro v5 应用开发框架的全部应用特性，并标注财务管理应用中的对应实现位置，作为应用开发的官方参考。

---

## 一、应用体系架构

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 1 | 目录隔离 | 应用代码统一存放在 `app/Apps/{AppName}/` 下，与框架核心分离 | `app/Apps/Finance/` |
| 2 | 命名空间隔离 | 命名空间为 `App\Apps\{AppName}` | `App\Apps\Finance\*` |
| 3 | 数据库隔离 | 应用表统一以 `app_{app_id点转下划线}_` 为前缀 | `app_finance_*` |
| 4 | 视图隔离 | 视图命名空间为 `{appId}::`，通过 `loadViewsFrom()` 注册 | `finance::*` |
| 5 | 配置隔离 | 应用配置统一以 `apps.{app_id}` 为键 | `Config/finance.php` |
| 6 | manifest.json | 应用元数据唯一声明源，含菜单/权限/配置/路由占用等 | `manifest.json` |

---

## 二、三终端全覆盖

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 7 | 后台管理端（admin） | 中间件 `['web','auth:admin']`，路由前缀 `admin/finance` | `Routes/admin.php` / `Routes/admin_api.php` / `Controllers/Admin/` |
| 8 | 用户中心端（user） | 中间件 `['web','auth:web']`，路由前缀 `user/finance`，数据按 `user_id` 隔离 | `Routes/user.php` / `Controllers/User/` |
| 9 | 用户中心 API（user-api） | 中间件 `['web','auth:web']`，路由前缀 `api/user/finance` | `Routes/user_api.php` / `Controllers/User/` |
| 10 | 守卫隔离 | admin→AdminUser，web→User | `config/auth.php` |

> 说明：财务管理应用未使用前端展示端（home）与前端 API（home-api）终端，其用户端功能通过用户中心（user）实现。

---

## 三、路由系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 11 | 页面路由与数据接口分离 | 后台页面路由直接返回视图，数据接口统一放 `api/` 子前缀 | `Routes/admin.php` / `Routes/admin_api.php` |
| 12 | 后台 API 分组 | `admin_api.php` 内按资源分组（currency-types/accounts/source-channels/transactions/withdrawals/payout-accounts/settings） | `Routes/admin_api.php` |
| 13 | 用户中心页面与 API 分离 | 用户页面路由 `user/finance`，API 路由 `api/user/finance` | `Routes/user.php` / `Routes/user_api.php` |

---

## 四、数据层

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 14 | 迁移幂等性 | `Schema::hasTable()` / `hasColumn()` 判断，可重复执行 | `Migrations/*.php` |
| 15 | 迁移回滚 | `down()` 方法可逆，`dropIfExists` / `dropColumn` 安全删除 | `Migrations/*.php` |
| 16 | 增量迁移 | 新增字段独立成迁移文件（如 `source` 长度调整、来源渠道表） | `Migrations/2026_06_21_*` |
| 17 | 模型 casts 日期格式化 | `$casts` 统一 `datetime:Y-m-d H:i:s` | `Models/*.php` |
| 18 | 时间字段命名 | `create_time` / `update_time`，`CREATED_AT` / `UPDATED_AT` 常量重定义 | `Models/*.php` |
| 19 | Service 层复用 | 业务逻辑下沉到 Service，前后台共用 | `Services/AccountService.php` / `TransactionService.php` / `CurrencyTypeService.php` / `PayoutAccountService.php` / `WithdrawalService.php` / `SettingService.php` |
| 20 | 动态余额列 | 资金账户表使用动态列 `balance_{code}` 存储各币种余额 | `app_finance_accounts` |

---

## 五、钩子系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 21 | 来源渠道注册 | 安装时注册默认来源渠道（`admin` 后台操作 / `system` 系统操作） | `Install.php:registerDefaultSourceChannels()` |
| 22 | 来源渠道兜底 | `source_name` 映射未命中时自动创建来源渠道记录（`TransactionService::autoCreateChannel`） | `Services/TransactionService.php` |

---

## 六、配置系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 23 | 配置隔离 | 应用配置统一以 `apps.finance` 为键 | `Config/finance.php` |
| 24 | 默认币种 | `default_currency` 配置默认币种（cny） | `Config/finance.php` |

---

## 七、权限系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 25 | 权限声明 | manifest.json `permissions` 数组，code 格式 `{app_id}.{模块}.{操作}` | `manifest.json:80-101` |
| 26 | 后端权限校验 | 后台数据接口按资源分组挂 `AdminPermission` 中间件（构造参数为权限码，超管放行，其余按 `getAllPermissions()` 校验，失败返回 40101/403） | `Middleware/AdminPermission.php` / `Routes/admin_api.php` |
| 26.1 | 强制 JSON 响应 | 后台 API 与用户 API 路由组挂 `ForceJsonResponse` 中间件，校验失败统一返回 JSON 而非 302 | `Middleware/ForceJsonResponse.php` / `ServiceProvider.php` |
| 26.2 | 业务错误码 | `BusinessException` 携带错误码：40001 参数/业务校验失败、40002 状态冲突（如重复审核）；Controller 统一读取 `getErrorCode()` | `Exceptions/BusinessException.php` |
| 26.3 | 测试覆盖 | `Tests/` 下 Feature 测试覆盖收款账户增改删、提现创建与审核、后台权限拦截，执行 `php artisan test app/Apps/Finance/Tests` | `Tests/FinanceTestCase.php` |

---

## 八、安装/卸载/升级

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 27 | 三动作接口 | install() / uninstall() / upgrade() | `Install.php` |
| 28 | 迁移兜底执行 | glob 迁移文件 → 查 migrations 表去重 → require + up() | `Install.php:runMigrations()` |
| 29 | 迁移回滚兜底 | array_reverse → down() → 删 migrations 记录 | `Install.php:rollbackMigrations()` |
| 30 | 默认币种种子 | 安装时创建默认人民币（cny）资金类型（幂等判断） | `Install.php:seedDefaultCurrencyType()` |
| 31 | 卸载可逆 | rollbackMigrations → Cache::flush | `Install.php:uninstall()` |
| 32 | 升级流程 | runMigrations + registerDefaultSourceChannels | `Install.php:upgrade()` |
| 33 | manifest 版本控制 | `version` 字段提升触发升级流程 | `manifest.json:5` |

---

## 九、视图规范

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 34 | 完整 HTML 结构 | 列表页/表单页必须包含完整 `<html>/<head>/<body>` | 所有 Admin 视图 |
| 35 | 公共资源本地化 | CSS/JS 用 `{{ asset() }}` 引用，禁止 CDN | 所有视图 |
| 36 | `@verbatim` 包裹 | `<script type="text/html">` 中的 `{{# }}` 必须包裹 | Admin 列表页视图 |
| 37 | AJAX CSRF + 401 | `$.ajaxSetup` 含 CSRF Token + 401 跳转 | 所有视图 |
| 38 | 表格三要素 | 弹性列(minWidth) + `skin:false` + 完整 page 配置 | Admin 列表页视图 |
| 39 | Layui 响应格式 | 列表接口返回 `{code:0, msg:'', count, data}` | 各 Controller::index() |
| 40 | ApiResponse 统一格式 | 业务接口返回 `{code, message, data, timestamp}` | 所有非列表接口 |
| 40.1 | 流水查询条件 | 支持 `currency_type_id` / `change_type` / `source` / `start_date` / `end_date` / `keyword`；`keyword` 对描述字段模糊匹配，时间参数兼容 `start_time` / `end_time` 旧名 | `Services/TransactionService.php` |
| 40.2 | 资金类型下拉 | 资金流水页资金类型下拉使用 layui 渲染并开启 `lay-search`，动态填充后调用 `form.render('select')` | `Views/Admin/transaction/index.blade.php` / `Views/User/transaction/index.blade.php` |
| 40.3 | 弹窗下拉渲染 | 「我的财务」收款账户表单的账户类型、提现表单的资金类型与到账账户均由 layui 渲染（`layer.open` 的 `success` 内按 form filter 调用 `form.render('select')`），联动改用 `form.on('select(...)')` | `Views/User/overview/index.blade.php` |

---

## 十、菜单系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 41 | 后台菜单声明 | `menus` 数组，含顶级目录「财务管理」与 6 个子菜单（资金类型/资金账户/资金流水/提现管理/来源渠道/应用设置） | `manifest.json:16-67` |
| 42 | 用户端菜单声明 | `user_menus` 数组，含「我的财务」父级与 3 个子菜单（我的财务/我的资金/资金流水） | `manifest.json:69-99` |
| 43 | 菜单 code 唯一标识 | 每个菜单项带 code 字段，用于幂等更新 | `manifest.json` |

---

## 十一、提现与功能开关

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 44 | 提现收款账户 | 用户可新增/编辑/删除银行卡、微信、支付宝收款账户，账号脱敏展示；后台资金账户操作列「账户」可管理指定用户账户 | `app_finance_payout_accounts` / `Services/PayoutAccountService.php` |
| 45 | 提现申请 | 申请即扣减余额并生成流水（`source=withdraw`），生成待审核提现单；余额不足或功能未开启时拒绝 | `Services/WithdrawalService.php` |
| 46 | 提现审核 | 后台提现管理列表；通过不退回资金，驳回原额退回并记 `source=withdraw_refund` 流水；审核在事务内 `lockForUpdate` 行锁，已处理单据不可重复审核（40002） | `Services/WithdrawalService.php` |
| 47 | 功能开关 | 「功能控制」配置分组 + 资金提现开关，开关值存 `config_items`，控制用户端账户管理区域显示 | `manifest.json:135` / `Services/SettingService.php` |

---

## 十二、版本历史

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-08-13 | 初始文档版本（对应应用 1.1.1） |
| 1.1.2 | 2026-11-30 | 用户菜单新增「我的财务」余额概览页 |
| 1.1.3 | 2026-12-01 | 用户菜单调整，「我的财务」改为分组下子菜单 |
| 1.1.4 | 2026-12-01 | 新增提现收款账户、提现申请与后台提现管理，应用设置增加资金提现开关 |
| 1.1.5 | 2026-12-01 | 修复验收问题：后台接口增权限中间件与强制 JSON、提现审核并发行锁、统一业务错误码、模型日期 casts 补全；收款账户支持编辑；配置项安装时三向同步；新增测试与 README；资金流水列表资金类型下拉改 layui 可搜索渲染，新增描述关键字模糊搜索 |
