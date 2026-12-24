# 项目数据源（seed）

`nshop_seed_20261211.sql.gz`：完整数据库快照（结构 + 数据），供他人本地部署直接导入。

## 来源与处理

基于 2026-12-07 的 `nshop_tp8_v2` 全量备份生成，并做了以下清洗：

| 处理 | 说明 |
| --- | --- |
| `sp_goods.price` / `highest_price` | 置为 0~1 随机值（原真实价格不含在交付物内） |
| `sp_user` | 删除 `group_id = 4` 的账号 |
| `sp_seller` | 商户 `tel`、`fax`、`qq`、`email`、`contacts1`、`phone1`、`password` 置空；`login_account` 改为 `demo_seller_{id}` 占位（列有唯一索引） |
| `sp_order_pay_log` | 清空数据（保留表结构） |
| `sp_integral_sign_log` | 清空数据（保留表结构） |
| `sp_cate_source_map` / `sp_chat_service_log` / `sp_seller_reg` / `sp_seller_node_bak_hide` | 整表移除 |

表结构基于 `docs/db/schema.sql` 补齐至代码当前依赖的全量表（含 `sp_goods_cate.goods_pic_show` 等新列），共 150 张表。

## 导入方式

```bash
# 1. 建库
mysql -u root -p -e "CREATE DATABASE Connector_shopping_data DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_0900_ai_ci;"

# 2. 导入（gzip 解压 + 导入，一步完成）
gunzip -c database/seed/nshop_seed_20261211.sql.gz | mysql -u root -p --default-character-set=utf8mb4 Connector_shopping_data

# 3. Windows 下用 git-bash 亦可；如遇 max_allowed_packet 报错，追加 --max-allowed-packet=512M
```

导入后按 README 配置 `.env`（`DATABASE = Connector_shopping_data`）即可启动。

## 注意

- **管理后台账号：用户名 `admin`、密码 `admin`**（`sp_user` 中 `group_id = 1`，密码哈希按 `config/shop.php` 的 salt 用 `makePassword` 生成；登录入口 `/admin`）
- 商品图片文件不在交付范围（`public/storage` 不随仓库分发），页面图片显示占位属预期
- 主题样式位于 `public/statics`，随仓库分发
