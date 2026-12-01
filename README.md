# 财务管理（Finance）

CMSPRO v5 资金账户管理应用，支持多币种资金、后台资金调整、资金流水查询，以及用户收款账户绑定、提现申请与后台提现审核。

- 官方地址：https://www.cmspro.cn/apps/finance
- 应用 ID：`finance`
- 当前版本：1.1.5
- 作者：CmsPro
- 依赖：PHP >= 8.3、CMSPRO >= 5.0.0

## 目录结构

```
Finance/
├── manifest.json          # 应用声明（菜单、权限、配置组）
├── ServiceProvider.php    # 路由、视图、配置注册
├── Install.php            # 安装/升级/卸载与迁移兜底
├── icon.svg               # 应用图标
├── Controllers/           # Admin / User 两端控制器
├── Middleware/            # 后台权限校验、API 强制 JSON 响应
├── Exceptions/            # 业务异常（携带 4xxxx 错误码）
├── Models/                # 资金类型、账户、流水、收款账户、提现单
├── Services/              # 账户、提现、收款账户、设置服务
├── Migrations/            # 数据库迁移
├── Routes/                # admin.php / admin_api.php / user.php / user_api.php
├── Views/                 # Admin / User 视图
├── Tests/                 # 应用级测试（SQLite 内存库）
└── doc/                   # 应用文档
```

## 文档

- [使用指南](doc/CmsPro-财务管理应用使用指南.md)
- [特性清单](doc/CmsPro-财务管理应用特性清单.md)
- [扩展指南](doc/CmsPro-财务管理应用扩展指南.md)

## 测试

```bash
cd code
php artisan test app/Apps/Finance/Tests
```

测试使用 SQLite 内存库 + `RefreshDatabase`，不会污染开发数据。
