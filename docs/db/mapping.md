# 字段映射（旧 → 新）

存量表**列名不变**（见 `README.md` §3 决策 2）。本文件记录商品域合并后的**列级映射**。

## `sp_goods.media` ← `sp_goods_media`（已删表）

元素：`{"type":"image","name":"1.JPG","path":"storage/public/xxx/1.JPG","main":1,"sort":0}`

| 新字段 | 旧字段 |
|---|---|
| `type` | `file_type`（image/pdf/cad/doc/archive/other） |
| `name` | `file_name` |
| `path` | `file_path`（相对 `public/`；读取时逐段 rawurlencode 成 URL） |
| `main` | `is_main`（每商品至多 1，`slider_image` 优先，否则目录首图） |
| `sort` | `sort` |

数据来源两路（`database/etl/media_index.php`）：

1. `sp_goods` 历史媒体字段：`slider_image`、`imglist`、`img3dlist`、`logoimg`、
   `img2d`、`img3d`、`sgsimg`、`comimg`、`epdf`、`ppdf`
2. `public/storage/public/<型号目录>` 实体文件

ETL 结果：`goods=4661`，历史路径存活 1303 / 死链 26288，
目录匹配 2947 / 未匹配 1176，跳过（0 字节、含「副本」「调整」）4918，
最终 **14652 个文件覆盖 2554 个商品**，其中 2167 个有主图。

### 为什么不用模糊匹配去救那 1176 个未命中目录

做过一次量化评估（token 级 Jaccard 相似度）：2107 个无 media 的商品里，
有 966 个能找到一个相似度 ≥0.8 的目录。**但抽样核对发现高分多为错误匹配**：

| 相似度 | 商品 | 候选目录 | 问题 |
|---|---|---|---|
| 1.00 | SIM PUSH 6P 1.8H 定位片**5.0高** | SIM PUSH 6P 1.8H **2.0高**定位片 | 高度不同 |
| 1.00 | MICRO USB **5.9** TYPE 焊线无卷边 | MICRO USB **6.4** TYPE 焊线无卷边 | 尺寸不同 |
| 1.00 | HDMI A TYPE 母座直板 **1.0高** | HDMI A TYPE 母座直板 **1.2高** | 高度不同 |
| 0.86 | HDMI **D** TYPE 焊线**立式**2.0 DIP+SMT | HDMI **A** TYPE 焊线**贴片** DIP | 型号/工艺不同 |

这些是**同系列的变体**（差 0.2mm 高度、差一个 TYPE），
把它们的图片/承认书挂上去，客户会下载到**错误的规格书** —— 比没有素材更糟。

**结论：保持现有保守匹配（精确 → 归一化相等 → 最长子串），未命中的 1176 个目录
不做强行匹配。** 它们多数是已停产旧型号，或与在售型号仅「同系列」关系。
若将来要补，正确做法是按 `sku`/`glm` 精确建目录映射表，而不是靠名称相似度猜。

## `sp_goods.aliases` ← `sp_goods_alias`（已删表）

扁平字符串数组：`["SIM7200-6-0-18-00-A", ...]`

| 来源列 | 说明 |
|---|---|
| `sp_goods.rsku` | `\|` 分隔，拆行 |
| `sp_goods.osku` | `\|` 分隔，拆行 |
| `sp_goods.glm` | 单值（盖楼码） |

**替代的旧查询**：

```php
// 旧：全表扫
$where[] = ['rsku', 'like', "%|$word|%"];
// 新：走多值索引（路径必须内联）
Db::name('goods')->whereRaw('? MEMBER OF (aliases->\'$[*]\')', [$word])
```

共 5060 条 / 4660 个商品。注意 `rsku` 列**仍然保留**（详情页展示替代料号仍用它）。

## `sp_goods.attrs` ← `sp_goods_attr`（已删表）

`[{"name":"内存","value":"128G"}, ...]`，按原 `id asc` 保序。

**替代的旧查询**：`(new GoodsAttr())->getAllList(['goods_id'=>$id],'name,value','id asc')`
→ `json_decode($goods['attrs'] ?? '[]', true) ?: []`

顺带消除了 `CateService::forDate` 与 `CartService::cartDetail` 里按商品逐个查属性的 N+1。

## `sp_goods.ensure_ids` ← `sp_goods_ensure_relation`（已删表）

整数数组 `[1,2]`；保障名称仍在 `sp_goods_ensure` 表（保留）。

**替代的旧查询**：

```php
// 旧
(new GoodsEnsureRelation())->field('ensure_id')->with(['ensure'])
    ->where('goods_id',$gid)->where('seller_id',$sid)->select();
// 新：读 sp_goods.ensure_ids，再按 id 批量取 sp_goods_ensure
```

统计某保障被多少商品使用：`Db::name('goods')->whereRaw('? MEMBER OF (ensure_ids->\'$[*]\')', [$id])->count()`

## `sp_goods.skus` ← `sp_goods_rule_extend` + `sp_goods_sku`（均已删表）

元素：`{"id","sku","price","cost_price","original_price","stock","sales","weight","volume","bar_code","spu","image"}`

- `sku` 用 `※` 连接规格值（如 `红※XL`）
- `id` 缺省时以数组下标代替（源表为空，尚无真实数据）
- 访问层：`app/service/GoodsSkuService.php`

## `sp_sys_setting`(key=`goods_attr_tpl`) ← `sp_goods_attr_tpl`（已删表）

原 2 行属性模板迁为 JSON 配置：

```json
[{"id":20,"name":"商品目录","value":{"id":0,"item":["SD卡连接器"],"value":[""]},"cid":0,"sort":0}]
```

读写：`app/service/GoodsAttrTplService.php`

## 直接废弃：`sp_goods_rule`

795 行**全部为空壳** —— `item0`~`item14`、`rule`、`rules` 均为空，仅 `goods_id`/`cid`/`brand_id` 有值，
而这些信息 `sp_goods` 本就有。故直接删除，相关读取改返回 `[]`。

> 唯一真实 JOIN 在 `BrandsService::matchAttr` / `getCateGoods`，读 `rule.item0~item8` 做筛选。
> 因 `sp_goods.isbrand = 1` 的商品数为 **0**，这些分支本就恒返回空，移除 JOIN 是行为等价的。

## 未迁移的表（有意丢弃）

17 张备份/垃圾表：

```
crontab_task_log_202401        sp_goods_bak_20260828          sp_goods_bak_20260829
sp_goods_bak_20260829b         sp_goods_bak_bzdw_20260829     sp_goods_bak_bzs_20260829
sp_goods_bak_pin_20260831_v2   sp_goods_bak_pin_applied_20260831
sp_goods_bak_pricemode_20260829 sp_goods_beizhu_bak_20260831
sp_goods_content_bak_20260831  sp_goods_pin_bak_20260831      sp_poster_bak_20260915
sp_sys_setting_bak_20260829    sp_user_group_bak_20260914     sp_user_groupid_bak_20260914
sp_admin_node_bak_20260915
```

旧库 `nshop_tp8` 中它们**原样保留**，未删除。

## 规格相关表（保留原名，二期再动）

| 表 | 行数 | 说明 |
|---|---|---|
| `sp_goods_rule_tpl` | 115 | 规格模板 |
| `sp_goods_rule_items` | 449 | 模板下的规格项 |
| `sp_goods_rule_values` | 1831 | 模板下的规格值 |
| `sp_goods_rule_value` | 39846 | 商品 → 规格值（实际使用中） |
| ~~`sp_goods_rule`~~ | ~~795~~ | **已删**（空壳 EAV） |
| ~~`sp_goods_rule_extend`~~ | ~~0~~ | **已删**（空 SKU 表） |
