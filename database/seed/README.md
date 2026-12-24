# 项目数据源（seed）

`connector_shopping_data_20261224.sql.gz`：完整数据库快照（结构 + 数据），供他人本地部署直接导入。

## 数据来源与处理

基于本机 `connector_shopping_data` 数据库导出，并做了以下脱敏处理（不删除字段，只把真实个人信息替换为随机假值）：

| 处理 | 说明 |
| --- | --- |
| `sp_user` | 手机号、邮箱、用户名、昵称、open_id 随机化；密码统一重置为 `123456` |
| `sp_user_address` / `sp_order.address` | 收货人、手机号、省市区、详细地址替换为示例值 |
| `sp_seller` | 联系人、电话、邮箱、QQ、网址、登录账号随机化；公司名称改为「示例商户 {id}」；密码统一重置为 `123456` |
| `sp_seller_reg` / `sp_seller_join_apply` | 联系人、电话、公司名、网址随机化；图片 URL 去掉旧站域名 |
| `sp_purchase` / `sp_supply` | 电话、QQ、微信随机化 |
| `sp_invoice` / `sp_cart_list` | 抬头、税号、地址、电话、银行、邮箱随机化 |
| `sp_order_pay_log` / `sp_integral_sign_log` | 清空数据（保留表结构） |
| `sp_user_messages.content` | 正文中的 11 位手机号统一替换为 `13800000000` |
| `sp_goods` 等商品数据 | 原样保留（含 16 万+ 商品示例数据） |

商品图片文件不在交付范围（`public/storage` 不随仓库分发），页面图片显示占位属预期；主题样式位于 `public/statics`，随仓库分发。

## 导入方式

```bash
# 1. 建库
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS connector_shopping_data DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_0900_ai_ci;"

# 2. 导入（gzip 解压 + 导入，一步完成）
gunzip -c database/seed/connector_shopping_data_20261224.sql.gz | mysql -u root -p --default-character-set=utf8mb4 connector_shopping_data

# 3. Windows 下用 git-bash 亦可；如遇 max_allowed_packet 报错，追加 --max-allowed-packet=512M
```

导入后按 README 配置 `.env`（`DATABASE = connector_shopping_data`）即可启动。

## 注意

- **管理后台账号：用户名 `admin`、密码 `admin`**（`sp_user` 中 `group_id = 1`，登录入口 `/admin`）
- 演示用户密码统一为 `123456`
