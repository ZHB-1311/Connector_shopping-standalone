# Connector Shopping 商城系统

基于 **ThinkPHP 8** 的多前台共用一套 MVC 的商城系统，支持平台后台、商户后台与 Web 前台，内置商品、订单、营销（优惠券/秒杀/积分）、商户入驻、内容期刊等完整业务模块。

## 技术栈

| 层 | 技术 |
| --- | --- |
| 后端 | PHP >= 8.1（建议 8.2+，低版本对 null 传参行为告警不同）、ThinkPHP 8（多应用模式）、think-orm 3 |
| 数据库 | MySQL 8.0（InnoDB，utf8mb4），表前缀 `sp_` |
| 缓存/队列 | Redis（必需） |
| 搜索 | Elasticsearch（可选，不配置不影响主流程） |
| Web 前台 | Nuxt（`frontend/web`） |
| 管理后台 / 商户后台 | Vue（`frontend/admin`、`frontend/merchant`，构建产物在 `public/backend`、`public/merchant`） |

## 目录结构

```
├── app/                    # 后端应用（admin 平台后台 / merchant 商户后台 / index 前台 / api 接口 / common 共享层）
├── addons/                 # 业务插件（seckill 秒杀、coupon 优惠券、agent 分销、chat 客服等）
├── config/                 # 框架与业务配置（database.php 等）
├── extend/                 # 扩展类库
├── frontend/               # 前端源码（admin / merchant / web）
├── public/                 # 站点根目录（入口 index.php，backend|merchant 为各端构建产物）
├── database/
│   ├── maintenance/        # 运维定时脚本（ES 同步、日志清理等）
│   ├── etl/                # 数据处理脚本（watermark、filter_rebuild 等）
│   └── mappings/           # 数据映射 SQL
├── docs/
│   ├── db/schema.sql       # 数据库表结构（建表 DDL）
│   ├── db/mapping.md       # 字段映射说明
│   └── prd/                # 需求文档
├── tools/make_release.sh   # 发布打包脚本
└── start_swoole.php        # Swoole 导出任务服务（可选）
```

## 成品展示

| ![](docs/screenshots/front-home.png) | ![](docs/screenshots/front-cate-filter.png) |
| --- | --- |
| ![](docs/screenshots/front-goods-detail.png) | ![](docs/screenshots/admin-category-manage.png) |
| ![](docs/screenshots/admin-dashboard.png) | ![](docs/screenshots/admin-goods-add.png) |

## 环境要求

- PHP >= 8.0，扩展：pdo_mysql、redis、mbstring、gd、bcmath、fileinfo
- MySQL >= 8.0
- Redis
- Composer 2
- Node.js（仅重新构建前端时需要）
- Swoole（仅启用异步导出服务时需要）

## 快速开始

### 1. 安装依赖

```bash
composer install
```

### 2. 配置环境

```bash
cp .example.env .env
```

编辑 `.env`，至少修改以下项：

```ini
[DATABASE]
HOSTNAME = 127.0.0.1
DATABASE = connector_shopping_data
USERNAME = root
PASSWORD = <你的数据库密码>

[REDIS]
HOST = 127.0.0.1
PORT = 6379
```

可选配置：`[ES]`（商品全文检索）、`[ZIPKIN]`（链路追踪），不配置不影响主流程。

### 3. 初始化数据库

**方式一（推荐）：导入项目数据源**（含全部表结构、16 万商品示例数据、管理后台账号）：

```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS connector_shopping_data DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_0900_ai_ci;"
gunzip -c database/seed/connector_shopping_data_20261224.sql.gz | mysql -u root -p --default-character-set=utf8mb4 connector_shopping_data
```

> Windows 下用 git-bash 执行；如遇 max_allowed_packet 报错，给 mysql 追加 `--max-allowed-packet=512M`。
> 数据源说明与清洗内容见 `database/seed/README.md`。

**方式二（空库）：仅导入表结构**，数据后续自行录入：

```bash
mysql -u root -p connector_shopping_data < docs/db/schema.sql
```

> 若发布包附带 `db/*.sql.gz` 备份（含初始数据），解压导入即可，同样跳过建表步骤。
>
> **管理后台账号：`admin` / `admin`**（登录入口 `/admin` 会自动跳转到后台 SPA `/backend/`；`/admin/<controller>/<action>` 是后台接口前缀，账号存于 `sp_user` 表 `group_id = 1`）。

#### 已有数据库升级（2026-12-24/25 同步新增）

若数据库早于 2026-12-24，需按顺序执行以下 SQL（均幂等，重复执行不报错）：

```bash
mysql -u root -p connector_shopping_data < database/migrations/20261222_freight_snapshot.sql
mysql -u root -p connector_shopping_data < database/migrations/20261222_freight_adjust.sql
mysql -u root -p connector_shopping_data < database/migrations/20261222_freight_coupon.sql
mysql -u root -p connector_shopping_data < database/migrations/20261222_freight_threshold.sql
mysql -u root -p connector_shopping_data < database/migrations/20261223_shipping_templates_redesign.sql
mysql -u root -p connector_shopping_data < database/help_center_20261222.sql
mysql -u root -p connector_shopping_data < database/help_center_actual_20261222.sql
mysql -u root -p connector_shopping_data < database/help_rewrite_20261222.sql
mysql -u root -p connector_shopping_data < database/help_expand_20261222.sql
mysql -u root -p connector_shopping_data < database/site_visit_20261224.sql
mysql -u root -p connector_shopping_data < database/freight_menu_20261222.sql
mysql -u root -p connector_shopping_data < database/promo_20261225_create.sql
```

> 说明：`docs/db/schema.sql` 已包含以上最终表结构；`database/seed` 快照未重建，导入后按上面执行即可。
> 后台菜单（帮助中心 / 运费管理 / 宣传栏管理）变更后需退出并重新登录后台，刷新菜单缓存。

### 4. 启动

开发调试：

```bash
php think run --port 8000
```

生产部署以 **`public/` 为站点根目录**，用 Nginx + PHP-FPM 承接（参考 `public/nginx.htaccess`）。

可选：异步导出服务（后台大批量导出商品时使用）：

```bash
php start_swoole.php   # 监听 9501 端口
```

### 5. 定时任务

按需在 crontab 中注册 `database/maintenance/` 下的运维脚本（如 ES 商品同步、日志清理），参考脚本头部注释。

## 前端构建（按需）

发布包内已含各端构建产物，仅修改前端源码时才需重新构建：

| 端 | 源码 | 构建命令 | 产物位置 |
| --- | --- | --- | --- |
| 平台后台 | `frontend/admin` | `npm install && npm run build` | `public/backend` |
| 商户后台 | `frontend/merchant` | `npm install && npm run build` | `public/merchant` |
| Web 前台 | `frontend/web` | `npm install && npm run build` | `frontend/web/.output`（部署时上传） |

## Web 前台本地开发

Web 前台（`frontend/web`）除构建外也可本地起 dev server 直接调试：

```bash
cd frontend/web
cp .env.example .env      # 关键：NUXT_WEB_API_TOKEN_SECRET 必须与后端 .env 的 WEB_API_TOKEN_SECRET 一致
npm install
npm run dev               # http://localhost:3000，/api 等请求经 devProxy 转发到本地后端 8000
```


## 文档

- 数据库表结构：`docs/db/schema.sql`，字段说明：`docs/db/mapping.md`
- 需求文档：`docs/prd/`
