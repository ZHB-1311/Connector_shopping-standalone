# 旧站 → 新站 商品增量同步

把旧站 `legacy_source`（库 `nshop`，MySQL 5.7 @127.0.0.1:3306，**只读**）新增的商品，
连同其分类、商户、图片/PDF 一起搬到新站 `connector_shopping`（库 `nshop_tp8_v2`，MySQL 8 @127.0.0.1:3307）。

## 为什么需要它

两库表名/列名同源（`sp_goods` / `sp_seller` / `sp_goods_cate`），但有 12 个字段是新站自己造的：

| 新站独有 | 处理 |
|---|---|
| `cate_pid` / `cate_ids` | 由旧站 `sp_goods_cate_relation` 的父子关系派生 |
| `attrs` | 由 `bzdw`（包装方式）+ 品牌派生（旧站 `sp_goods_attr` 这批是空的） |
| `content` | 旧站 `sp_goods_content` 合并进来 |
| `Product_Source` | 固定 `1`（沿用 2026-10-20 旧站商品口径） |
| `media` / `aliases` / `skus` / `ensure_ids` | 留空（旧站是 6 张独立表，这批商品无此类数据） |
| `composite_score` / `search_text` / `search_norm` | **STORED GENERATED，不写** |

另外旧站独有 `bzfs`（包装方式），新站没有该字段，**直接丢弃不迁移**。

## 口径

- **新增判定**：新站 `sp_goods` 按 `sku` 查不到才插；查得到一律跳过，不覆盖（只插不改）。
- **分类**：按「完整名字路径」匹配新站；缺的按旧站父子关系新建，`pid` 用**新站分类 id**，
  `path` 写成 `,根,子,` 形式。
- **商户**：先看新站同 id 且简码一致 → 复用；否则按 `code` 查；都没有 → 新建 `sp_seller` +
  `sp_seller_user`（账号/密码/salt 原样搬旧站，商户用老密码即可登录）。
- **简码冲突**：优先改动 `product_source != 1` 的一方（改名为 `简码X1`），把原简码让给旧站商户；
  若占用者是自营（`product_source = 1`），则旧站商户自己改名为 `简码N1`。
- **文件**：旧站 `/www/wwwroot/legacy_source/public/storage/Product/<型号>/` →
  新站 `public/storage/product/<safe_sku>/`，并按新站规范改名
  （`<SKU>_img1.jpg` / `<SKU>_pdf.pdf` / `<SKU>_2D图.*` …）。
  `logoimg` 重算为水印缓存地址；`epdf` 强制等于 `ppdf`。
- **幂等**：所有判断都基于目标库当前状态，重跑 dry 应命中 0。

### `--dup` 三种口径（2026-12-07 新增 copy）

| 值 | 新站已有该 SKU 时 | 适用 |
|---|---|---|
| `skip`（默认） | 跳过，只插新 SKU | 常规增量 |
| `update` | 按旧站值覆盖业务字段 | 旧站改了价/分类要同步 |
| `copy` | **另插一条副本**，允许同 SKU 并存 | 旧站与新站各自维护了同料号 |

`--dup=copy` 时：

- `Product_Source` 一律 `1`；其余字段与常规插入完全一致（不覆盖任何已有行）。
- 副本的图片落到 `public/storage/product/<SKU>_onepiece/`，文件名前缀同步加 `_onepiece`
  （`<SKU>_onepiece_img1.jpg` / `<SKU>_onepiece_pdf.pdf`），**绝不覆盖原 `<SKU>/` 目录**。
- 幂等判定改为「同 `sku` + 同 `create_time` + `Product_Source=1`」= 已搬过，重跑不会重复插。
- 「补主图 / 修正分类」两个兜底步骤对同 SKU 多行会跳过，避免改错行。

## 用法

```bash
# 只读预览（不写库、不复制文件）
[服务器·root] cd /www/wwwroot/connector_shopping
[服务器·root] /www/server/php/82/bin/php -d memory_limit=512M database/etl/old_to_new/sync_goods.php dry

# 指定批次起点 / 限量试跑
[服务器·root] /www/server/php/82/bin/php -d memory_limit=512M database/etl/old_to_new/sync_goods.php dry --since=2026-10-20 --limit=3

# 正式执行
[服务器·root] /www/server/php/82/bin/php -d memory_limit=512M database/etl/old_to_new/sync_goods.php run --since=2026-10-20

# 连「老商品在旧站被改过」的字段一起更新（2026-11-18 新增）
[服务器·root] /www/server/php/82/bin/php -d memory_limit=512M database/etl/old_to_new/sync_goods.php run --since=2026-11-10 --dup=update
```

`--since` 是旧站 `sp_goods.create_time` 的起始日期（含当天），默认 `2026-10-20`。

`--dup=update`（默认 `skip`）会把窗口扩成 `create_time >= since OR update_time >= since`，
并对新站已存在的商品按白名单更新：**`bzs` / `bzdw` / `price` / `highest_price` / `original_price` / `moq`**。
不动上下架、库存、销量、分类、图片；改 `price` 会重算 `listprice`，改 `bzdw` 会重算 `attrs`
并调 `syncGoodsPackRule()` 同步「包装/方式」筛选勾选。每条变更都先写回滚再改库。

> 必须用 **root** 跑：要写 `/www/wwwroot/backups/`（root 755）和 `public/storage/product/`。
> 跑完脚本会 `chown -R www:www public/storage/product`；若 `runtime/` 出现 root 属主文件，
> 记得 `chown -R www:www runtime`。

## 执行前必做

```bash
[服务器·root] cd /www/wwwroot/connector_shopping
[服务器·root] docker exec mysql8-new mysqldump -uroot -p"$P" --single-transaction \
    --no-create-info --complete-insert nshop_tp8_v2 \
    sp_goods sp_seller sp_seller_user sp_goods_cate \
  | gzip > /www/wwwroot/backups/connector_shopping/database/before_old_sync_$(date +%Y%m%d_%H%M%S).sql.gz
```

> `--no-create-info` 不能省（见 `docs/incidents.md` 事故二，漏了就带 `DROP TABLE`）。

## 回滚

脚本在 run 模式下边跑边写两个文件到 `/www/wwwroot/backups/connector_shopping/database/`：

- `old_sync_<ts>.rollback.sql`：逐行 `DELETE FROM ... WHERE id=<新id>`（含新建分类/商户/账号/商品），
  简码改名则写 `UPDATE sp_seller SET code=旧值 WHERE id=...`
- `old_sync_<ts>.newfiles.txt`：本次新增的文件绝对路径，逐条 `rm`（**不要 rm -rf 目录**）

```bash
[服务器·root] docker exec -i mysql8-new mysql -uroot -p"$P" --default-character-set=utf8mb4 \
    nshop_tp8_v2 < /www/wwwroot/backups/connector_shopping/database/old_sync_<ts>.rollback.sql

[服务器·root] while read -r f; do [ "${f:0:1}" = "/" ] && rm -f "$f"; done \
    < /www/wwwroot/backups/connector_shopping/database/old_sync_<ts>.newfiles.txt
```

## 执行后

```bash
[服务器·root] rm -rf /www/wwwroot/connector_shopping/runtime/cache/*
[服务器·root] PID=$(ps -eo pid,args | grep '[p]hp-fpm: master process (/www/server/php/82/etc/php-fpm.conf)' | awk '{print $1}')
[服务器·root] kill -USR2 $PID
```

脚本末尾已自动调用 `bumpCateCache()`；再跑一次 `dry` 应命中 0（幂等验证）。

## 期刊海报图合并（sync_journal_address.php）

新站 78 期期刊的图片已被**重新整理**到 `/storage/new_poster/<期刊名>/`，与旧站
`/storage/local/<日期>/` 不再一一对应，**不能整段覆盖**。
2026-12-07 起的口径：**只增不删** —— 新站已有条目原样保留，只把旧站多出来的图片按旧站页序插回。

```bash
[服务器·root] cd /www/wwwroot/connector_shopping
[服务器·root] /www/server/php/82/bin/php -d memory_limit=512M database/etl/old_to_new/sync_journal_address.php dry
[服务器·root] /www/server/php/82/bin/php -d memory_limit=512M database/etl/old_to_new/sync_journal_address.php run
```

关键实现点（都踩过）：

1. **旧库 address 是二次编码**：解码一次后仍残留字面量 `\/` 和 `\uXXXX`
   （如 `2026\u7248\u300a...`），必须再解一层才等于磁盘上的中文文件名
   `2026版《浙粤配件大全》书刊_页面_096.png`。不做这步会把同一张图当新图重复添加。
2. **按文件名（basename）比对**，不按完整路径——两侧目录不同。
3. **新缺失图插入到旧站的前一张之后**，保持期刊页序，而不是一律追加到末尾。
4. **同名冲突就跳过**：目标目录已有同名文件时一律不动——大小相同视为同一个文件直接引用，
   大小不同就放弃这张；**不改名、不覆盖**。（`<名>_old` 那套后缀只用于商品数据，海报不用。）
5. 回滚：`journal_address_<ts>.rollback.sql` 逐行 `UPDATE sp_journal SET address=旧值`，
   文件按 `journal_address_<ts>.newfiles.txt` 逐条 `rm`。

**2026-12-07 实测**：10 期需要补图，共 36 张（#11/110/117/126/134/190/191/193/194/196），
补后条目数 104/102/101/66/104/42/103/102/108/99；再次 dry 命中 0；抽查新图 HTTP 200。

## 期刊缩略图（gen_journal_thumbs.php，**加图后必跑**）

期刊页的 `<img>` 用的不是原图，而是 `JournalService` 拼出来的
`/img_cache/220/<相对路径去掉扩展名>.webp`（220 宽缩略图）。
这套缓存是**静态文件、没有按需生成机制**——新加的图不生成缩略图，页面上就是一块空白
（2026-12-07 用户反馈「新加的海报图没有显示」就是这个原因）。

```bash
[服务器·root] cd /www/wwwroot/connector_shopping
[服务器·root] /www/server/php/82/bin/php -d memory_limit=512M database/etl/old_to_new/gen_journal_thumbs.php dry
[服务器·root] /www/server/php/82/bin/php -d memory_limit=512M database/etl/old_to_new/gen_journal_thumbs.php run
[服务器·root] /www/server/php/82/bin/php -d memory_limit=512M database/etl/old_to_new/gen_journal_thumbs.php run --id=190
```

- 扫描所有 `sp_journal.address` 的 `img`，缺哪个 `.webp` 补哪个（幂等，已有跳过）。
- 生成规格与既有缓存一致：宽 **220**、等比缩放、webp 质量 **80**、保留透明。
- 输出目录镜像源路径：`/storage/new_poster/<期刊名>/x.jpg` → `public/img_cache/220/storage/new_poster/<期刊名>/x.webp`。
- 顺带会报「源文件缺失」的条目（例如 `sp_journal#192` 第 94 条的 `/storage/new_poster/7.png`，
  该文件在新站磁盘上不存在，属历史遗留，需人工补图）。

**2026-12-07 实测**：补生成 **35** 张缩略图，6 张新海报图 `/img_cache/.../x.webp` 全部 200；
再跑 dry 待生成 0。

## 海报相关（无需同步）

- `sp_poster` 表：旧站 **0 行**，新站**没有这张表** → 无模板数据可搬。
- 海报设置 `sp_sys_setting` type=`poster`（logo/二维码/联系方式等 17 项）：**两侧完全一致**。
- `sp_saved_products`（生成海报时「已保存产品」）：旧 12 / 新 1，但 `product_id` 是旧站商品 id，
  跨站点对不上，**没有搬**（用户确认这块不算「海报」的搬运范围）。

## 期刊（sync_journal.php）

`sp_journal`（78 条）与 `sp_journal_cate`（11 条）新旧站**结构完全一致**，是纯行拷贝，
差异只在 `pic` / `address` 里的绝对域名（`https://legacy_source/storage/...`）要改写成相对路径。

```bash
[服务器·root] cd /www/wwwroot/connector_shopping
[服务器·root] /www/server/php/82/bin/php -d memory_limit=512M database/etl/old_to_new/sync_journal.php dry
[服务器·root] /www/server/php/82/bin/php -d memory_limit=512M database/etl/old_to_new/sync_journal.php run
```

- 判定：期刊按 id 命中即跳过；id 被占但名称相同也算已存在；旧 id 空闲则保 id。
- 更新已有期刊时（旧站 `update_time` 更晚）**不覆盖 `address` / `pic`**——海报图由
  `sync_journal_address.php` 单独维护（2026-12-17 修，否则会把新站已整理的
  `/storage/new_poster/` 路径覆盖回旧站路径）。
- 分类：按名字匹配新站 `sp_journal_cate`，缺的按旧站 pid 新建；`cate_id` 统一写成 `["26"]` 形式。
- 图片：把 `pic` 与 `address` 里所有 `/storage/...` 按**原相对路径**复制（新站沿用
  `storage/local/<日期>/` 结构），回滚按新增文件清单逐条 `rm`。
- `/journal` 前台要求 staff 登录（`frontend/web/pages/journal/[id].vue` 的
  `definePageMeta({ middleware: 'staff' })`），**看不到不等于没数据**。

**2026-11-16 核查**：两站期刊 id 集合完全一致（无「仅旧站有」/「仅新站有」），
`sync_journal.php dry` 命中 0；逐条探活 78 条期刊引用的 796 个图片，仅 1 个缺失
（期刊 134 → `/storage/local/20241130/cee2a567…jpg`），已从旧站补入。

## 已验证批次

| 批次 | 范围 | 结果 |
|---|---|---|
| 2026-11-03 | 旧站 `create_time >= 2026-10-20` 的 484 条（5 个 SKU 新站已存在 → 跳过） | 新建分类 13（590–602）、商户 18（id 2343–2360）、商品 **479**；复制文件 662 个；`cate_*` 修正 460 行；幂等复跑命中 0 |
| 2026-11-14 | 旧站 `create_time >= 2026-11-02` 的 391 条（370 条上次已搬） | 新建商户 2（JT61 id 2625 / HM48 id 2626，账号=简码、密码=简码+123）、商品 **21**；分类全部命中已有映射；幂等复跑命中 0 |
| 2026-12-07 | `--since=2026-11-01 --dup=copy`，441 候选（422 条按 sku+create_time 判定已搬） | 新建商户 2（DS23 id 3048 / AA10 id 3049）、商品 **19**（18 个新 SKU + `HYC230-RJ45-080` 副本 id 392600 → `_onepiece` 目录）；文件 0 问题；幂等复跑命中 0 |
| 2026-11-18 | `create_time/update_time >= 2026-11-10` 的 93 条，`--dup=update` | 新建分类 1（PCB接线端子 650）、商户 2（YHCX55 id 2627 / KXB19 id 2628）、商品 **21**；按白名单**更新老商品 39**（`bzs`×32 / `bzdw`×32 / `price`×5）；幂等复跑命中 0 |
| 2026-12-01 | `create_time/update_time >= 2026-11-02` 的 578 条（563 条已存在），`--dup=update` | 新建分类 2（PLCC 3553 / PCB焊接端子 3554）、商户 0、商品 **15**（id 392585–392599）；**更新老商品 45**（`bzdw`×39 / `bzs`×36 / `price`×4 / `original_price`×1 / `moq`×1）、`cate_*` 修正 21；期刊 dry 命中 0；幂等复跑命中 0 |
| 2026-12-17 | `--since=2026-11-01 --dup=copy`，495 候选（441 条按 sku+create_time 判定已搬） | 新建分类 3（天线弹片/正接弹片 3797、侧接弹片 3798、触摸弹片 3799）、商户 0、商品 **54**（全为新 SKU，无 `_onepiece` 副本）；文件 116 个；期刊海报图合并 2 张（#190 +1、#196 +1）+ 生成缩略图 2 张；期刊仅 update_time 差异 2 条（#110/#190，已同步；更新时不覆盖 `address`/`pic`）；幂等复跑全部命中 0 |
| 2026-12-17 (update) | `--since=2026-11-01 --dup=update`（以旧站为准） | 插入 **8**（旧站 `create_time=1970-01-01` 的老行，id 475635–475642）、**更新老商品 234**（`bzdw`×222 / `bzs`×206 / `price`×8 / `original_price`×1）、`cate_*` 修正 125（父级 120 → 叶子 3797）；文件问题 4（旧站 `sgsimg` 源缺失）；幂等复跑命中 0 |

本次踩到的两个坑（已修进脚本）：

1. **`#` 必须保留**：旧站 PDF 文件名大量带 `#`（`DP公头 28#排线夹.pdf`），
   `goods_storage_rel()` 会把 `#` 当锚点截断 → 33 个文件误判「缺失」。脚本改用自带的
   `storageRel()`（只去查询串）。
2. **分类必须映射成新站 id**：直接用旧站 `cate_id` 会让商品挂到错误/不存在的分类
   （旧站 475 → 新站 594）。脚本先建 `旧→新` 映射再写入，并有 `5.5 修正分类` 幂等兜底。
3. **`cate_ids` 是 JSON 列，不能字符串比较**（2026-11-14）：MySQL 读回会把 `[54,63]`
   规范化成 `[54, 63]`，与 `json_encode` 产物恒不相等 → 「修正分类」每次都会假命中
   重写一遍（值相同、无害但不幂等）。已改为 `json_decode` 后按数组比较。
4. **商户登录口径（2026-11-06 起）**：`sp_seller_user` 已停用，新建商户直接写
   `sp_seller.login_account`（=简码）+ `password`（`makePassword(简码.'123')`）+ 空 `salt`；
   改简码时同步改 `login_account`。批次里不再创建 `sp_seller_user` 行。

商户匹配顺序（缺一不可）：同 id 且简码一致 → 公司名完全一致 → 去噪公司名一致/互为包含且唯一 →
简码命中 → 新建。前两步能避免「同一家公司因简码不同而被重复创建」。
