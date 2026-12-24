# 数据库重设计（nshop_tp8 → nshop_tp8_v2）

> 决策记录 + 运维手册。DDL 见 `schema.sql`，字段映射见 `mapping.md`，
> 迁移脚本见 `database/migrations/`，ETL 见 `database/etl/`。

## 1. 结论摘要

| 项 | 旧 | 新 |
|---|---|---|
| 实例 | `mysql` 容器，MySQL **5.7.42**，端口 3306（多站共用） | `mysql8-new` 容器，MySQL **8.0.46**，端口 **3307**（新站专用） |
| 库 | `nshop_tp8` | `nshop_tp8_v2` |
| 表数 | 174（含 17 张备份垃圾表） | **141** |
| 引擎 | 158 InnoDB / **16 MyISAM** | **全部 InnoDB** |
| 字符集 | 表级 utf8/utf8mb4 混用，列级 4 种排序规则混用 | **统一 utf8mb4 / utf8mb4_0900_ai_ci** |
| `sp_goods` 索引 | 除主键外 **0 个二级索引** | 15 个二级索引 + ngram 全文索引 + 2 个多值索引 |
| 商品域表 | 19 张 | **10 张** |
| 数据 | 78MB | 逐表校验 157/157 行数一致 |

## 2. 硬约束（用户指定，不得违反）

- **`/www/wwwroot/legacy_source` 及其 `nshop` 库一律不碰**（含 `nshop_bak`、`nsshop`）。
  共享的 5.7 实例因此**不能升级、不能改配置** —— 这正是新库必须独立起 8.0 实例的原因。
- 目标规模：**30 万商品**（当前 4661，约 70 倍）。
- 后端代码可改，**对外 API 响应结构不变**（前端已上线）。
- **商品信息尽量收敛进 `sp_goods`，减少表数量**。

## 3. 关键决策与理由

| # | 决策 | 理由 |
|---|---|---|
| 1 | **独立 MySQL 8.0 容器**（同机 3307），而非复用/升级共享 5.7 | `utf8mb4_0900_ai_ci` 是 8.0 特性；升共享实例会波及 test 站。独立实例还顺带解锁 buffer pool（128MB → 2GB） |
| 2 | **商品附属数据并入 `sp_goods`**（JSON/TEXT 列） | 商品域 19 表 → 10 表；详情页从 5 次查询降到 1 次；`CateService::forDate`、`CartService` 的 N+1 顺带消失 |
| 3 | **分类关联 / 规格值 / 共享目录保持独立** | 它们是 M:N 关系表或共享目录，被 20+ 处筛选查询使用；塞进 JSON 会毁掉分类/规格筛选性能 |
| 4 | 交易域（订单/支付/退款/结算）**只规范化，不改语义** | 资金数据不押上赌桌；迁移后逐表校验行数 |
| 5 | 日志/统计表按 `RANGE(id)` **分区** | 不改主键、无外键冲突；保留策略走 `DROP PARTITION` |
| 6 | **不引入 migration 工具链**，用编号 SQL + `schema_migrations` 表 | 仓库原本没有任何迁移工具 |
| 7 | ES 复用已有 `elasticsearch:7.9.1`（9200），二期接入 | 单节点足够 30 万商品；同步用「定时增量 + 定期全量」，不引 canal |
| 8 | 型号检索用 **ngram 全文索引 + JSON 多值索引**，不引入中文分词 | 核心检索词是 `SIM 6PIN` 这类型号子串 |

### 与最初方案的偏离（需知悉）

- **字段命名**：原计划全库改用 `created_at`/`updated_at`/`deleted_at`。实际只在新表使用。
  存量表保留 `create_time`/`update_time`/`is_del`，因为这是 ThinkPHP 的自动时间戳约定。
- **分区**：只对 `sp_user_pv`、`sp_census_goods_detail` 两张纯统计表分区。
- **`sp_goods_card` 保留未删**：它是卡密库存（下单后发货时核销 `card_no/card_secret`），
  属订单履约数据而非商品信息，且支付流程 `OrderService::dealCardGoods` 依赖它。
  当前 `sp_goods.type` 全为 1（无卡密商品，表 0 行），功能处于闲置状态。
- **`sql_mode` 已收紧为 MySQL 8 默认严格模式**（见 §6）。源库是
  `NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION`（**未开 ONLY_FULL_GROUP_BY**），
  迁移初期曾对齐为宽松模式；现已在清理零值日期后全量启用严格模式并跑通全站。

## 4. 商品域合并（19 → 10 表）

### 并入 `sp_goods` 的 6 个新列

| 新列 | 类型 | 来源表 | 内容 |
|---|---|---|---|
| `content` | MEDIUMTEXT | `sp_goods_content` | 图文详情（4320 行中 850 行非空，均值 19 字符） |
| `media` | JSON | `sp_goods_media` | `[{"type","name","path","main","sort"},...]`，14652 个文件 / 2554 商品 |
| `aliases` | JSON | `sp_goods_alias` | `["SIM7200-6-0-18-00-A",...]`，5060 条 / 4660 商品 |
| `skus` | JSON | `sp_goods_rule_extend` + `sp_goods_sku` | 多规格 SKU（源表均为 0 行） |
| `attrs` | JSON | `sp_goods_attr` | `[{"name","value"},...]`（源表 8 行） |
| `ensure_ids` | JSON | `sp_goods_ensure_relation` | `[1,2]`（源表 6 行） |

### 删除的表

| 表 | 行数 | 处置 |
|---|---|---|
| `sp_goods_media` | 14652 | → `sp_goods.media` |
| `sp_goods_alias` | 5060 | → `sp_goods.aliases` |
| `sp_goods_sku` | 0 | → `sp_goods.skus` |
| `sp_goods_rule_extend` | 0 | → `sp_goods.skus` |
| `sp_goods_content` | 4320 | → `sp_goods.content` |
| `sp_goods_attr` | 8 | → `sp_goods.attrs` |
| `sp_goods_ensure_relation` | 6 | → `sp_goods.ensure_ids` |
| `sp_goods_attr_tpl` | 2 | → `sp_sys_setting`（key=`goods_attr_tpl`） |
| `sp_goods_rule` | 795 | **直接废弃**：795 行全部是空壳（`item0~item14`/`rule`/`rules` 均为空） |

### 保留的 9 张（非「商品附属数据」）

`sp_goods_cate`、`sp_goods_cate_relation`（M:N，282 商品 1 类目 / 4380 商品 2 类目）、
`sp_goods_brands`、`sp_goods_ensure`、`sp_goods_rule_tpl` / `_items` / `_values` / `_value`（规格模板与规格值）、
`sp_goods_card`（卡密库存）。

### 多值索引（重要写法）

`aliases` / `ensure_ids` 建了 MySQL 8 多值索引。**查询必须把 JSON 路径内联写进 `MEMBER OF`，否则优化器退化为全表扫描**：

```sql
-- ✅ 走索引（type=ref, key=mvi_aliases）
SELECT id,name,sku FROM sp_goods
WHERE 'SIM7200-6-0-18-00-A' MEMBER OF (aliases->'$[*]');

-- ❌ 全表扫描
SELECT id,name,sku FROM sp_goods WHERE 'SIM7200-6-0-18-00-A' MEMBER OF (aliases);
```

实测 10 万行：索引 0.28ms vs 全扫 94ms（约 330 倍）。

建索引时**连接字符集必须是 utf8mb4**，否则路径会被写成 `_latin1'$[*]'`，优化器永远匹配不上。

## 5. `sp_goods` 索引清单

```
idx_seller/idx_cate/idx_brand/idx_sku/idx_spu/idx_glm
idx_list_all   (is_del,is_show,is_open,status)
idx_seller_list(seller_id,is_del,is_show,is_open)
idx_cate_list  (cate_id,is_del,is_show,is_open)
idx_sort(sort,sord)  idx_sales  idx_views  idx_price  idx_create  idx_update
ft_name_sku  FULLTEXT(name,sku) WITH PARSER ngram
mvi_aliases    多值索引 on CAST(aliases->'$[*]' AS CHAR(255) ARRAY)
mvi_ensure_ids 多值索引 on CAST(ensure_ids->'$[*]' AS UNSIGNED ARRAY)
```

> `media` **不做**多值索引：多值索引对每行索引值总长有 3072 字节硬上限，商品文件一多就超限
> （实测报 `ERROR 3906`）。详情页是读整行 JSON，不需要按文件路径反查。

## 6. sql_mode 与数据质量

新实例 `my.cnf` 现为 MySQL 8 默认严格模式：

```
sql_mode=ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION
```

启用前做了两件事，缺一不可：

1. **清理历史零值日期**：源库在非严格模式下积累了 `'0000-00-00 00:00:00'`
   （`sp_goods.update_time` 11 行）。开 `NO_ZERO_DATE` 后**连 SELECT 该字面量都会报 1525**，
   所以必须先用 `database/maintenance/fix_zero_dates.php` 清掉。
2. **全站接口回归**：71 处 `GROUP BY` 在 `ONLY_FULL_GROUP_BY` 下全部通过
   （MySQL 8 的函数依赖推导覆盖了 `GROUP BY <主键>` + `SELECT *` 的写法）。
   验证范围：21 个前台/后台页面 + 主要 API + 真实 UPDATE 写入，全部 200 无错误。

> 回滚：`cp /b2b/mysql8/conf/my.cnf.bak_sqlmode /b2b/mysql8/conf/my.cnf && docker restart mysql8-new`
> 之后若再有新增写入报 1366/1292/1406，说明某处依赖宽松模式，需修代码而非退回宽松模式。

## 7. 日志保留

脚本 `database/maintenance/prune_logs.php`，crontab 每日 04:00 执行：

```
0 4 * * * cd /www/wwwroot/connector_shopping && php -d memory_limit=512M database/maintenance/prune_logs.php >> runtime/prune_logs.log 2>&1
```

保留策略：

| 表 | 时间列 | 保留 |
|---|---|---|
| `sp_user_pv` | `create_time` | 180 天 |
| `sp_user_search` | `create_time` | 90 天 |
| `sp_census_goods_detail` | `create_time` | 365 天 |
| `sp_census_goods` | `create_time` | 365 天 |
| `sp_chat_log` | `create_time` | 365 天 |
| `sp_seller_log` | `ctime` | 365 天 |

删除走 `DELETE ... LIMIT 5000` 分批，避免长事务。订单、资金、消息正文等业务数据**不清理**。

脚本还会维护 `sp_user_pv` / `sp_census_goods_detail` 的 `RANGE(id)` 分区：
当 `MAX(id)` 逼近最后一个具名分区上界时，把 `pmax` 拆出一个新分区（上界 ×5），
保证 `pmax` 之前始终有空闲分区（`pmax` 本身不可 `DROP`）。

手动执行：`php database/maintenance/prune_logs.php [--dry-run]`

## 8. 检索（Elasticsearch）

复用现成的 `elasticsearch:7.9.1`（容器名 `es`，9200，单节点）。

**索引** `nshop_goods`：1 分片 0 副本（单节点下副本只会让集群一直 yellow），
2.1MB / 4661 文档。

**分词**：内置 `ngram` tokenizer，`min_gram=2`、`max_gram=10`、`token_chars=[letter,digit]`，
索引与检索共用同一个 `ngram_analyzer`。这样中英文都能做「前缀 / 子串」检索，**无需 IK 插件**：

| 查询 | 命中 | 说明 |
|---|---|---|
| `SIM 6PIN` | 44 | |
| `6PIN` | 57 | 与 MySQL `name LIKE '%6PIN%'` 完全一致 |
| `SIM7200`（别名前缀） | 1 → 2818 | MySQL 多值索引做不到前缀 |
| `HYC02-SIM`（SKU 前缀） | 1 → 2818 | 同上 |
| `掀盖式` | 8 | |

**同步** `database/etl/es_sync.php`：

```sh
php database/etl/es_sync.php --create            # 建索引（幂等）
php database/etl/es_sync.php --full              # 全量重建
php database/etl/es_sync.php                     # 增量（update_time 水位）
php database/etl/es_sync.php --query "SIM 6PIN"  # 检索自测
```

增量水位存在 `sp_sys_setting`（key=`es_sync_watermark`）。crontab 每 10 分钟跑一次：

```
*/10 * * * * cd /www/wwwroot/connector_shopping && php -d memory_limit=512M database/etl/es_sync.php >> runtime/es_sync.log 2>&1
```

**应用接入** `app/service/GoodsSearchService.php`（curl 直连 HTTP，**不引 elasticsearch-php 依赖**）：

- `searchIds($keyword, $limit, $fields)` → 按相关度排序的商品 id 数组；**ES 不可用返回 `null`**
- 已接入「替代料号查询」`GoodsService::findReplace`：
  ES 命中 → 按相关度取行；返回 `null` → 回退 MySQL `aliases` 多值索引精确匹配。
  即 **ES 挂掉只会让「前缀检索」退化为「精确匹配」，功能不中断**。

`.env`：

```ini
[ES]
HOST = 127.0.0.1
PORT = 9200
INDEX = nshop_goods
```

> 待办：把分类页 / 搜索页的关键词检索也切到 ES（涉及排序与分页契约，需单独评估）。

## 9. 部署与回滚

- 应用：`/www/wwwroot/connector_shopping/.env`
- 切换：`DATABASE = nshop_tp8_v2`、`HOSTPORT = 3307` → `systemctl restart php-fpm-80 php-fpm-74`
- **回滚（秒级）**：`cp .env.bak_20260917_dbswitch .env` 后重启 php-fpm。
  旧库 `nshop_tp8` 原样保留只读 ≥1 个月。
- **商品域合并回滚**：`/www/wwwroot/backups/goodsdomain_before_consolidate.sql`（9.5MB，
  含合并前 11 张表的完整数据）。
- 全量备份：`/www/wwwroot/backups/nshop_tp8_20260917.sql.gz`（9.3MB）
- 容器：`/b2b/mysql8/`（`data/` + `conf/my.cnf`），`docker restart mysql8-new`

## 10. 迁移批次回顾

| 批次 | 内容 | 状态 |
|---|---|---|
| B0 | 备份、起 8.0 容器、建库 | ✅ |
| B1–B5 | 全量导入（157 表规范化）+ 逐表行数校验 | ✅ 157/157 一致 |
| B2 | 商品媒体/别名 ETL | ✅ 14652 + 5060 行 |
| B6 | 统计表分区 + 索引 | ✅ 分区裁剪已验证 |
| B7 | 切换 `.env` + 冒烟 | ✅ 全站 200 |
| B8 | **商品域合并 19 → 10 表** | ✅ 见 §4 |
| B9 | ES 二期（ngram 索引 + 增量同步） | ⏳ 未开始 |

## 11. 应用侧改动索引

| 文件 | 说明 |
|---|---|
| `app/service/GoodsMediaService.php` | 读 `sp_goods.media`；目录扫描降级为兜底 |
| `app/service/GoodsSkuService.php` | **新增**：`sp_goods.skus` 的访问层（含 `adjustStock`） |
| `app/service/GoodsAttrTplService.php` | **新增**：属性模板存于 `sp_sys_setting` |
| `app/service/GoodsService.php` | 详情/搜索读新列；`findReplace` 改走 `aliases` 多值索引 |
| `app/traits/OrderTrait.php`、`extend/strategy/stock/impl/ComOrderStockImpl.php` | 多规格库存改走 `GoodsSkuService` |
| `app/index/service/{CateService,BrandsService}.php` | 去掉 `sp_goods_rule` 的 JOIN（该表为空壳） |
| `app/{admin,merchant}/service/GoodsService.php` | 编辑页读写 `content`/`attrs`/`ensure_ids` |
| `app/admin/service/{GoodsAttrService,GoodsEnsureService}.php` | 模板迁 `sp_sys_setting`；保障删除改摘 JSON |
| `addons/{seckill,bargain,groupon,vip,census}` | content / attr / sku 读取改新列 |

## 12. 表数量收敛记录（161 → 141）

| 批次 | 动作 | 表数 |
|---|---|---|
| 迁移 | 5.7 全量导入，剔除 17 张备份垃圾表 | 174 → 157 |
| 004–006 | 商品域合并：附属数据并入 `sp_goods`，删 9 张 | 161 → 152 |
| 007–008 | 卸载砍价/拼团插件 + 删死表 | 152 → **141** |

### 卸载砍价(bargain)/拼团(groupon)插件（007 + 008）

依据：两插件**全部业务表 0 行**，从未使用过。

- 删除代码 51 个文件（`addons/bargain`、`addons/groupon` 整目录 + 商户端控制器/服务/校验 + 模型 + 库存策略 + 命令）
- 修补 7 个集成点（`EventSubscribe`、`OrderTimer`、`OrderService`、`UserOrderTrait`、`StockProvider`、`console.php`、`diy/Index`）
- 清 `sp_admin_node` 13 条 + `sp_seller_node` 14 条菜单
- 清 `sp_plugins` 4 行（含 **2 条安全扫描垃圾行** `audit_3voo6k`、`codexpoc...`，描述里带 SQL 注入 payload）
- 清 `crontab_task` 1 条 `php think grouponOverTime`
- 删 8 张插件表

> ⚠️ **`hasInstalled()` 在 `app/common.php:1367` 被硬编码成 `return true`**，
> 插件开关实际已失效。所以「禁用插件」靠改 `sp_plugins.status` 是**无效**的，
> 必须真正删除 `addons/<name>` 目录及其引用。

### 删除的 3 张死表

`sp_analysis_supplier`、`sp_procurement_analysis`、`sp_price_history`
—— 均 0 行且全局 0 活引用。

### 曾误判、实际保留的表

- `crontab_task` / `crontab_task_lock` —— 是 composer 包 **`cshaptx4869/http-crontab`** 的调度表，
  由 `app/command/Crontab.php`（Workerman 守护进程）读取执行。**不是死表。**

### 为什么没有继续减到 ~90

剩下的「0 行」表属于**已启用但暂无数据的功能**（积分商城/分销/VIP/BOM/批量议价/样品申请/
收藏商品/足迹/卡密/价格历史/海报 等）。它们与上次的 `sp_goods_rule_extend` 同理：
表空但代码是活的，删表即等于**砍功能**。而它们当前只占 0 行，对性能无任何影响。

若确要再减，正确顺序是：**先确认业务不要这个功能 → 再删代码 → 最后删表**，
不能只删表。

## 13. 100 万商品就绪评估

目标从 30 万上调到 **100 万商品**（当前 4661，约 215 倍）。已核对：

| 随商品线性增长的表 | 当前行数 | 100 万时估算 | 索引 |
|---|---|---|---|
| `sp_goods` | 4661 | 100 万 | 19 个（含 ngram 全文 + 2 个多值索引） |
| `sp_goods_cate_relation` | 9042 | ~190 万 | `idx_cate_goods` / `idx_goods_cate` ✅ |
| `sp_goods_rule_value` | 39846 | ~850 万 | `goods_id` / `idx_goods_item` ✅ |
| `sp_goods_rule_values` | 1831 | 不变（模板级） | ✅ |

关键查询 EXPLAIN 全部走索引（`ref`/`range`，无全表扫）。`sp_user_pv`、
`sp_census_goods_detail` 已按 `RANGE(id)` 分区，由 `prune_logs.php` 自动补分区。

**本次补强**：`009_scale_index` 加了 `idx_cate_sort(cate_id,is_del,is_show,sort,sord)`，
让分类页主查询在百万级下**消除 filesort**（原先只能靠 `idx_cate` 定位后排序）。

**100 万前还需做的**：
1. `sp_goods` 的 JSON 列（`media`/`aliases`/`attrs`）会随行数线性增长，
   单表预计 1.5–2GB，`innodb_buffer_pool_size` 已设 2G，建议届时提到 8–12G。
2. ES 索引同步在百万级需要分批（脚本已按 1000 一批），全量重建耗时需实测。
3. 商品导入（`ImportService`）是逐条写库，百万级导入需改批量写入。
4. 建议届时用真实数据做一次 `sysbench` 或线上慢查询回归。

## 14. 二期待办

1. 分类页 / 搜索页关键词检索切 ES（见 §8 待办）。
2. 规格模板三表（`rule_tpl`/`_items`/`_values`）与 `rule_value` 的进一步收敛。
3. 补齐 1176 个未匹配素材目录（多为旧型号，详见 `mapping.md`）。
4. 新增写入若触发 1366/1292/1406，按严格模式修代码。
5. **新站的定时任务守护进程当前没在跑**（`php think crontab`，Workerman）——
   订单超时关闭/自动收货/自动评价/自动结算/秒杀关闭/商户结算这 6 个任务都不会执行。
   需要时用 `php think crontab` 起守护进程（建议配 systemd 或 supervisor）。
