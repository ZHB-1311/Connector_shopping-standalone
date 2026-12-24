# 分类筛选规格重建（连接器 / 端子 / 按键开关）——按立创原始筛选面

把 `sp_goods_cate` 的 **409 连接器 / 390 端子 / 370 按键开关** 三大类树（含 100 个子类）的
**筛选规格项 + 全部选项值 + 商品已选关联**，按立创(szlcsc)的**原始筛选面**重建，
做到与立创「快速筛选」弹窗一致（字段名、选项值、顺序），并去掉名字含「立创」的项（如「嘉立创SMT」）。

## 数据源：立创 /parameter 接口（本方案，2026-10-13 起）

立创类目列表页（`https://list.szlcsc.com/catalog/<catalogId>.html`）的「快速筛选」数据来自：

```
POST https://list.szlcsc.com/parameter      Content-Type: application/json
body = 该类目的 searchParams（见 lcsc_from_api.py 的 BODY_TMPL，catalogIdFilter=类目id）
→ result.paramGroupMap = { key: { paramName, unitList, paramDetailList: [{name, code, status, ...}] } }
```

- `paramGroupMap` 的**分组顺序**即立创左栏参数顺序；每组 `paramName` 是规格项名，`paramDetailList[].name` 是全部选项值
  （`status` 表示当前是否可选，重建时**全部保留**，即用户要求的「没货的也要」）。
- 需要登录态 Cookie（反爬），由用户提供、运行时放 `/tmp/sz_cookie.txt`，**不入库**。
- 库内 `cate_id` ↔ 立创 `catalogId` 按**类目名**映射（忽略空格/斜杠差异），根类目 连接器=365 / 端子=13644 / 按键开关=423。

> 也试过用爬虫 Excel（`Desktop/scrapy_excel/**`）的「商品参数」，但每子类被截断在销量前 1500 行、且缺
> 封装/规格、品牌归属地等字段，已弃用为本方案的对照。

## 步骤

1. 导出类目树：`sp_goods_cate` 三个根 + 其子类 → `cates.tsv`（`id\tpid\tname`）。
2. 取立创全类目：从 `https://www.szlcsc.com/` 的 `__NEXT_DATA__` 抽 `catalogId/catalogName/parentId` → `sz_catalogs.json`
   （`{"catalogId": ["name", parentId]}`）。
3. 抓取并生成中转表 SQL：
   ```bash
   python3 lcsc_from_api.py cates.tsv sz_catalogs.json /tmp/sz_cookie.txt stage.sql
   ```
4. 备份四表（务必先备份）：
   ```bash
   docker exec mysql8-new mysqldump -uroot -p'***' --default-character-set=utf8mb4 --single-transaction \
     nshop_tp8_v2 sp_goods_rule_tpl sp_goods_rule_item sp_goods_rule_option sp_goods_rule_selected \
     | gzip > /www/wwwroot/backups/connector_shopping/database/sp_goods_rule_before_lcsc_rebuild_<ts>.sql.gz
   ```
5. 执行：`mysql ... < stage.sql` 再 `mysql ... < rebuild_lcsc.sql`。
6. 清缓存 + 重载 opcache：`rm -rf runtime/cache/*`；`kill -USR2 <php-fpm 8.2 master pid>`（站点跑 PHP 8.2）。

## 结果（2026-10-13）

| 指标 | 值 |
|---|---|
| 覆盖类目 | 94（立创在售的 52+18+19 子类 + 3 个父类目） |
| 规格项 | 1,845 |
| 选项 | 42,524 |
| selected | 1,310,149 |
| 备份 | `/www/wwwroot/backups/connector_shopping/database/sp_goods_rule_before_lcsc_rebuild_20261013_100055.sql.gz`（9.4M）|

实测 487(FFC/FPC) 得到 20 个规格项：品牌/封装规格/品牌归属地/间距/触点数量/锁定特性/安装方式/触点类型/
板上高度/额定电压/额定电流/接入柔性电缆厚度/触头材质/触头镀层/工作温度/存储温度/FPC/FFC扣/正脚反脚/认证信息/包装方式
—— 与立创一致，且**已去掉「嘉立创SMT」**；各值计数与接口一致（品牌80 / 封装规格93 / 板上高度164 …）。

## 回滚

`gunzip -c <备份>.sql.gz | docker exec -i mysql8-new mysql -uroot -p'***' nshop_tp8_v2` → 清 `runtime/cache/*` + 重载 php-fpm。

## 说明 / 边界

- **品牌 / 品牌归属地**：立创把它们作为筛选项；本站面板的「品牌」分组由 `goods.brand_id` 聚合（`CateService::proFilter`
  会跳过名为「品牌」的规格项），故规格表里虽有「品牌」项但不重复展示；「品牌归属地」作为规格项展示（本站 `shudi` 列表为空时不冲突）。
- **父类目**（409/390/370）按立创父类目页的筛选面建（目录/品牌/封装规格/品牌归属地/商品标签/认证信息/包装方式）；
  其中「目录」与「商品标签」也是立创的筛选列，一并保留。
- **9 个子类**（水晶头、检测开关、微动开关、位置开关、电源连接器/插头、杜邦线&端子线、LED灯条/照明连接器、
  端子Terminal、冷压端子）立创现无对应类目，无独立模板，页面回退父类目模板。
- `selected` 由 `sp_goods.attrs`（仅 `Product_Source IN (1,2)`）回填，仅覆盖本站商品已有的参数；
  立创有而本站商品没有的选项**照样建入**（用户要求「不用管筛不筛到」）。
- 配套后端改动：`app/index/service/CateService.php::ruleOptionClasses()` 父类目纳入子类模板（父页面计数/筛选）。


## 后台「商品规格」页看不到立创规格的根因（2026-10-13 修）

后台 `app/admin/service/GoodsRuleService::makeTree()` 是**以 `cid` 为键建树**，子节点用 `pid` 去匹配**父类目的 cid**：

```php
$res[$vo['cid']] = $vo;                              // 键 = 类目id
if ($vo['pid'] != 0) $res[$vo['pid']]['children'][] = &$res[$key];   // pid 必须等于父类目id
if ($vo['pid'] == 0) $tree[] = $vo;                  // 顶层：pid=0
```

因此 `sp_goods_rule_tpl.pid` 存的是**父类目 id**（旧模板就是这口径，如 SIM卡座 cid=2/pid=1、其父 记忆卡座 cid=1），
**不是父模板 id**。若写成父模板 id，子模板全部挂不上、后台列表只剩旧模板（表现为「共 116 条规格」，看不到立创的）。
修法（已并入 `rebuild_lcsc.sql`）：

```sql
UPDATE sp_goods_rule_tpl ch JOIN sp_goods_cate c ON c.id=ch.cid
SET ch.pid = c.pid WHERE c.id IN (409,390,370) OR c.pid IN (409,390,370);
```
修后后台显示 **210 条规格**（116 旧 + 94 立创），连接器(53 子规格)/端子(18)/按键开关(20) 可见。

## 华秋并入（2026-10-13，用户要求）

`merge_hq.sql`：把 `Product_Source=3`（华秋）商品 `attrs` 的参数并集，按类目追加进立创模板——
同名规格项缺的值 `INSERT IGNORE` 追加，立创没有的规格项整项追加（sort_order=1000，排立创之后），
并回填华秋商品的 `sp_goods_rule_selected`。结果：规格项 1,845→2,870、选项 42,524→49,293、selected 1,310,149→1,388,936。


## 华秋筛选面并入（2026-10-13，接口版；取代商品 attrs 版）

用户要求「把华秋的也加进来放在立创里面」。华秋（hqchip.com）的类目筛选面同样是接口可取：

```
GET https://www.hqchip.com/category/detailInfo.html?catId=<id>   （需登录 Cookie）
→ result: {catInfo:{cat_id,cat_name,parent_id}, attrInfo:{attrId:{attr_name, attr_value:[{attr_value, attr_value_id}]}},
           filterBrand:[{brand_id,brand_name}], childListData:[子类id...]}
POST /category/screenAttrAggregate  body=catId=<id>&... → 当前可选值聚合（本流程不需要）
```

- `hq_walk.py`：从根 连接器(1512) / 开关及按键(848) / 线缆及配套(1356) 遍历类目树，抓每类的 `attrInfo`+`filterBrand`
  → `/tmp/hq_tree.json`（本次 63 个类目）。
- `merge_hq_api.py`：把库内 cate 映射到华秋类目（**精确名 → 人工映射表 MANUAL → 回退本根的华秋同级**：
  409→1512 连接器 / 390→**1529 端子** / 370→848 开关及按键），生成 `sp_rule_hq_stage` 的 SQL。
- `merge_hq_api.sql`：并入库内模板（缺的规格项整项追加、缺的值追加）。

结果：规格项 2,870→**3,221**、选项 49,293→**68,004**。端子 18 个子类此前**完全没有**华秋数据（本站在售的 390 树无华秋商品），
现在每类补上 4–6 个华秋规格项（封装/外壳、系列、触头材料、触头镀层厚度…）。

⚠ 华秋类目粒度比立创粗（如「端子」在华秋是**一个**类目，立创拆成 18 个子类），故我们的 18 个端子子类都映射到华秋「端子」1529；
`接线端子` 系列映射到华秋 1528，`冷压端子`→1688，`PCB焊接端子`→2111。映射表见 `merge_hq_api.py::MANUAL`。

Cookie：用户提供，运行时 `/tmp/hq_cookie.txt`（chmod 600），不入库。华秋类目页 `/app/<id>` 需登录（未登录 302 到登录页）。

## Excel 往返：import_excel.py（2026-10-13）

`export_excel.py`（立创筛选 JSON → 3 个 Excel）的反向工具，把 Excel 写回四表。

层级口径（用户约定）：

| Excel | 落到 |
|---|---|
| 文件名（连接器 / 端子 / 按键开关） | 顶级规格 `sp_goods_rule_tpl`（cid=根类目 409/390/370，pid=0） |
| sheet 名 | 子规格 `sp_goods_rule_tpl`（cid=子类目，pid=根类目） |
| 第 1 行 | 规格项 `sp_goods_rule_item.title`（sort_order=列序） |
| 该列向下每一格 | 规格值 `sp_goods_rule_option.value`（sort_order=行序） |

```bash
# 1) 服务器导出「类目 + 模板 id」映射
docker exec mysql8-new mysql -uroot -p'***' --default-character-set=utf8mb4 -N nshop_tp8_v2 -e "
  SELECT p.id,p.name,c.id,c.name,IFNULL(t.id,0) FROM sp_goods_cate p
  JOIN sp_goods_cate c ON c.pid=p.id
  LEFT JOIN sp_goods_rule_tpl t ON t.cid=c.id WHERE p.id IN (409,390,370)
  UNION ALL SELECT id,name,id,name,0 FROM sp_goods_cate WHERE id IN (409,390,370)
  ORDER BY 1,3;" > rule_map.tsv
# 2) 本地生成 SQL
python database/etl/filter_rebuild/import_excel.py \
  --dir "C:\Users\Administrator\Desktop\excel\立创筛选" --map rule_map.tsv \
  --out database/etl/filter_rebuild/rebuild_from_excel.sql
# 3) 备份 → 执行 → 清 runtime/cache/* → kill -USR2 php-fpm 8.2
```

生成的是**全量重建**：先建 3 个顶级模板，快照旧 item/option，删掉这 91 个模板的项/值、按 Excel 重插
（id 会变），最后把 `sp_goods_rule_selected` 的 item_id/val_id 按「模板+项名 / 项+值」文本重映射到新 id。

⚠ 两个坑（脚本里都已处理）：

- **值以「=」开头时 Excel 会把它当公式**（库里确有 `= -`、`= O -`）。`data_only=True` 读回来是 None，
  会把该列截断丢值 → 必须 `data_only=False` 读公式原文，并且跳过空单元格而不是遇空即止。
- `CREATE TABLE t (列定义) SELECT ...` 在 MySQL 里会把 SELECT 的列**追加**到已声明列之后，
  导致 `tpl_id` 恒为 0、真值落在多出来的列上，重映射命中 0 行 → 必须「先 CREATE 再 INSERT SELECT」。

## 只保留立创、删除华秋（2026-10-13 15:30）

`prune_hq_keep_lcsc.py`：把 409/390/370 三棵树清成**只有立创 `/parameter` 筛选面**，
删掉 `merge_hq*.sql` 并入的华秋项/值/已选。

- 立创白名单来自**重建立创面当时的全量快照**（`sort_order<1000` 的 item/value）。**不能**用现今的
  `sort_order` 判定——该列后来被重置过（项变 0..91 连续），华秋行不再带 1000 标记。
- 只做删除，不重建、不重排 id：立创内容与导出的 Excel 逐字节一致，重建纯属无谓改动；
  135 万行 selected 里只有挂在华秋项/值上的那部分被删。
- 顺带补建 3 个顶级规格模板（cid=409/390/370，pid=0）。**缺这 3 行时 91 个子模板在后台「商品规格」
  页全部挂不上、看不见**（`GoodsRuleService::makeTree()` 以 `cid` 为键、子节点用 `pid` 匹配父**类目** id）——
  这正是此前该页「共 117 规格」（32 根 + 85 旧子级）里看不到立创规格的原因。

实测（2026-10-13 15:30，`nshop_tp8_v2`）：

| 指标 | 前 | 后 |
|---|---|---|
| 规格项 | 2,713 | **1,317** |
| 规格值 | 65,988 | **36,077** |
| selected（这 91 模板） | 1,349,093 | 1,284,646 |
| 顶级规格 | 0 | 3（连接器 53 / 端子 18 / 按键开关 20 子规格） |

备份 `/www/wwwroot/backups/connector_shopping/database/sp_goods_rule_before_prune_hq_20261013_153049.sql.gz`（10.5M）。
回滚 = 还原该备份 + 清 `runtime/cache/*` + `kill -USR2` php-fpm 8.2。
华秋原始筛选面仍留在 `sp_rule_hq_stage`（30,639 行 / 103 类目），要重新并入可再跑 `merge_hq_api.sql`。

验证：`/api/webCate/index?id=487` 面板 = 19 个立创规格项（品牌被面板跳过）与立创一致；
后台「商品规格」按 `makeTree` 算法模拟 = 35 个顶层、211 个节点，连接器/端子/按键开关 各自挂 53/18/20 个子规格。

## 华秋筛选面单独导出 Excel（2026-10-13，`export_hq_excel.py`）

用户要求把**华秋**的筛选面单独出成表（与立创表并排比对，不再混在一起），输出目录
`C:\Users\Administrator\Desktop\excel\华秋筛选\`。

- 数据源 = 仍留在库里的中转表 `sp_rule_hq_stage`（30,639 行 / 103 类目），即 `merge_hq_api.py` 映射到
  我们子类的结果。先从服务器导两个 TSV 再本地转 Excel（重型查询别走单条 SSH）：
  ```bash
  # 类目树（我们库内 409/390/370 及子类）
  mysql ... -N -e "SELECT id,pid,name FROM sp_goods_cate WHERE id IN (409,390,370) OR pid IN (409,390,370) ORDER BY pid,id" > /tmp/hq_cates.tsv
  # 华秋筛选行
  mysql ... -N -e "SELECT cate_id,title,value FROM sp_rule_hq_stage ORDER BY cate_id,title,value" > /tmp/hq_stage.tsv
  scp root@connector-host:/tmp/hq_{cates,stage}.tsv .
  python export_hq_excel.py hq_cates.tsv hq_stage.tsv "C:\Users\Administrator\Desktop\excel\华秋筛选"
  ```
- 布局与 `export_excel.py`（立创版）完全一致：三张表（连接器/端子/按键开关），每子类一个 sheet，
  第 1 行=华秋规格项名（含 `品牌`），每列向下为该规格项全部选项值；sheet 名同样做 ASCII 安全化+31 字符截断+去重。
- 结果：`华秋筛选_连接器.xlsx`（59 sheet）/`华秋筛选_端子.xlsx`（20）/`华秋筛选_按键开关.xlsx`（24），共 103 sheet。
  ⚠ 端子根与 18 个子类全部映射到华秋单一类目 1529，故这些 sheet 的列完全相同（封装/外壳、系列、触头材料、
  触头镀层、触头镀层厚度、额定电流）——这是本地图口径，非导出 bug。

### 改按华秋**自己的**类目树出表（2026-10-13，`export_hq_native_excel.py`，取代上一版）

用户要求「不是按照立创的类目来，按照自己的来」——即不按库内子类映射铺开，而按华秋原生类目树。

- 数据源：`hq_walk.py` 的产物 `hq_tree.json`（63 类目，`{catId:{name,parent,attrs,brands}}`）。
- 三个根：**1512 连接器 / 848 开关及按键 / 1356 线缆及配套**，各一张表；
  每个类目（含根）一个 sheet（sheet 名=华秋类目名），第 1 行=华秋规格项名（各 attr 顺序即华秋左栏顺序，
  末尾追加「品牌」列），每列向下为该项全部选项值。
- 用法：`python export_hq_native_excel.py hq_tree.json "C:\Users\Administrator\Desktop\excel\华秋筛选"`
- 结果：`华秋筛选_连接器.xlsx`（39 sheet = 根 + 38 子类）、`华秋筛选_开关及按键.xlsx`（15）、
  `华秋筛选_线缆及配套.xlsx`（9），共 **63** 个类目 sheet，无非法/恢复 sheet 名。
  （`螺丝端子台` 等无 attr 的类目只有「品牌」列；`1992` 连品牌都没有时写一列占位 `（无筛选规格）`。）
- 上一版 `export_hq_excel.py`（按库内 409/390/370 子类映射，连接器 59/端子 20/按键开关 24）保留备用，
  现用产物是 native 版。

## 华秋筛选面按「华秋自己的类目树」并入（2026-10-13 16:00）

数据源：`export_hq_native_excel.py` 出的三张表（`Desktop\excel\华秋筛选\华秋筛选_{连接器,开关及按键,线缆及配套}.xlsx`，
sheet 名=华秋类目名，第 1 行=规格项、每列向下=该项全部值，列之间行不对应）。

`merge_hq_excel.py`：把它们**追加式**并进规格模板（不删、不重排、不动 `sp_goods_rule_selected`）。

层级与映射：

| 文件 | 落到 |
|---|---|
| 连接器.xlsx（39 sheet） | cid=409 连接器树；根 sheet「连接器」还并给「兜底到华秋 1512」的子类 |
| 开关及按键.xlsx（15 sheet） | cid=370 按键开关树；根 sheet「开关及按键」同理并给兜底子类 |
| 线缆及配套.xlsx（9 sheet） | **单独顶级** cid=410；根 sheet 并进顶级模板，8 个子 sheet 挂成子规格 |

- 库内子类 → 华秋 catId：`merge_hq_api.py` 的 `MANUAL` + 类目名归一匹配 + 兜底本根（`ROOT_HQ`）。
  ⚠ **映射必须全局建、不能按文件分组**：390 端子树的「端子」「PCB焊接端子」「冷压端子」的 sheet 在**连接器**文件里，
  按文件分组会把 18 个端子子类整片漏掉。
- 合并口径：同名项 → 值并进该立创项；近名项按 `ALIAS` 表并进对应立创项（封装/外壳→封装/规格、安装类型→安装方式、
  触头材料→触头材质、电路→电路结构、针脚数→总PIN位数、脚间距→间距、端口数→端口数量、是否带灯→带灯、
  额定电压-AC/DC→额定电压(AC)/(DC)、频率-最大值→频率、阻抗→特征阻抗、接触点→触点）；
  都没有 → **新建规格项**（用规范名，保证与树内其它模板命名一致）。值一律 `INSERT IGNORE` 去重。
  ⚠ 不要用字符串相似度自动配对（会把「安装类型→类型」「高度→板上高度」「连接器类型→类型」这种错误合并），`ALIAS` 是手工白名单。
- 新增项/值的 `sort_order` 从 1000 起，排在立创之后（与早先合并口径一致）。
- 缺模板的子类会顺带建模板（`pid`=父**类目** id，makeTree 口径）；`cid=582` 已有的测试残留模板 tpl 563「水印测试」会被改名成「配件 筛选模板」并清掉测试项。

实测（2026-10-13 16:00，`nshop_tp8_v2`）：4 个顶级、108 个子模板、**1,833** 规格项、**61,535** 规格值（本页 15:30 剪枝后是 1,317/36,077）。
备份 `/www/wwwroot/backups/connector_shopping/database/sp_goods_rule_before_hq_excel_20261013_160124.sql.gz`（9.6M）；
回滚 = 还原该备份 + 清 `runtime/cache/*` + `kill -USR2` php-fpm 8.2。
抽查：487 FFC/FPC 19→23 项（封装/外壳 已并进 封装/规格，未产生重复项）、圆形端子 19→21、轻触开关 22→30；
线缆及配套 8 个子规格（热缩套管 7 项 / 尼龙扎带 7 / 矩形电缆组件 2 / 圆形电缆组件 2 / 专用电缆组件 4 / 配件 2 / 杜邦线 11 / 线材-电缆 9）。

## 2026-10-16：清理并入遗留的重复项 / 统一命名

`merge_hq_excel.py` 的 `ALIAS` 表起初只覆盖了部分近名对，于是华秋并入时**叫法不同但指同一件事**的项
被当成两项各建一份。表现为分类页筛选面板里同一件事出现两栏：立创那栏有商品，华秋那栏全站 0 商品恒灰
（典型：HDMI 连接器 `总PIN数` 19P 有 261 个商品，`总PIN位数` 19Pin 全灰）。

- 脚本：`merge_hq_dup_items.php`（dry/run + 行级回滚 SQL；**先写回滚再改库**）。
  逐模板处理 `MERGES` 白名单里的「华秋名 → 立创名」：
  两项同时存在 → 华秋项的值改挂到立创项下（重名值直接去重，option 表有 `uk_rule_item_value` 唯一键）、删掉空项；
  只有华秋项 → **改标题**成立创叫法；华秋项若已有商品勾选则跳过并提示（不会静默动有数据的项）。
- `MERGES` 是**人工白名单**，每对都用两边选项值核对过（数值/单位/枚举同类）：
  总PIN位数→总PIN数、每排针脚数→每排PIN数、线规或范围-AWG→线规 - AWG、触头数→触点数量、
  触头额定电流→触点电流、操作寿命→工作寿命、操作力→作用力、插针结构→结构、配接行距→行距、
  排距→行距、本体材料→本体材质、系列→参考系列。
  同一份白名单已并入 `merge_hq_excel.py` 的 `ALIAS`，防止再跑华秋并入时复发。
  ⚠ 仍然不要用字符串相似度自动配对：`高度↔长度/宽度`、`额定电流↔额定电压`、`触头镀层厚度↔触头镀层`
  （厚度 µm vs 镀层材质 金/银/锡）、`机械寿命↔工作寿命` 都会被相似度错配，故**故意不并**，需要时人工确认再加。
- 值层面的同义写法（立创 `19P` ⇄ 华秋 `19Pin`、项名 `总PIN位数` ⇄ `总PIN数`）由
  `app/index/service/CateService.php::ruleClassKey()` 归为一类 —— 只影响分组/计数/筛选，面板展示仍是各自原文，
  所以 `19Pin` 会有与 `19P` 相同的计数、点任一个都筛出同样的商品；父类目页也因此能汇总子类的数据。
- 实测（2026-10-16）：合并 23 项（并入 1,258 值）+ 38 项（并入 420 值、去重 703 值）、改名 67 项；
  `/cate/491` 面板 16 → 15 栏、`19Pin` 可筛出 261 个型号（= `19P`）；`/cate/409` 的 `总PIN数` 栏 103 个非零值。
  未改 `sp_goods_rule_selected` 一行。
- 备份/回滚：`sp_goods_rule_item_option_before_pinmerge_20261016_164845.sql.gz`、
  `sp_goods_rule_item_option_before_hqdup_20261016_170344.sql.gz`（两张规格表整表），
  行级回滚 `merge_pin_item_*.rollback.sql`、`merge_hq_dup_items_20261016.rollback.sql`（均在
  `/www/wwwroot/backups/connector_shopping/database/`）。回滚后执行 `bumpCateCache()` + `kill -USR2` php-fpm 8.2。

### 2026-10-16 第二批：高度 / 颜色 / 机械寿命

按「值的单位/形态同类」追加了 3 对（仍然逐对看值，不用相似度）：

| 华秋名 | 立创名 | 依据 |
|---|---|---|
| 机械寿命 | 工作寿命 | 都是「次」；华秋全库没有「工作寿命」项，这两个模板里它是唯一寿命项 |
| 高度 | **候选项**：板上高度 / Z轴-板上高度 / 本体最大高度 / 开关高度 | 都是「高多少 mm」；立创按类目叫法不同，逐模板取第一个存在的（实测每模板只命中一个） |
| 颜色 | **候选项**：外壳颜色 / 塑胶颜色 | 都是颜色名（黑/白/透明/红…） |

本次：合并 17 项（并入 505 值、去重 200 值）、跳过 9 项（该模板没有候选项 → 保留原列，不猜目标名）。
行级回滚 `merge_hq_dup_items_part2_20261016.rollback.sql`，整表备份 `sp_goods_rule_item_option_before_hqdup2_20261016_171443.sql.gz`。

**没有并（相似但不同义，人工确认前不动）**：`额定电流 ↔ 额定电压`（电流 vs 电压）、
`触头镀层厚度 ↔ 触头镀层`（`0.38µm` 厚度 vs `金/银/锡` 材质；且立创没有「镀层厚度」项，华秋那份是唯一来源）、
`高度 ↔ 长度/宽度`（不同尺寸轴）、`触头数 ↔ 引脚样式`、`连接器类型 ↔ 类型`（粒度不同）。

### ALIAS 支持「候选项名数组」

`merge_hq_excel.py` 的 `ALIAS` 现在允许值是数组（如 `"高度": ["板上高度","Z轴-板上高度","本体最大高度","开关高度"]`）：
生成的 SQL 会 `SET @c0..@cN` 逐个探测该模板里第一个存在的项（`SET @ti := COALESCE(@has,@c0,…,第一个候选名)`），
合并进已有项；都不存在才用第一个名字新建。这样再跑华秋并入时，**高度/颜色也不会再各建一份重复项**。
发射逻辑抽成了 `emit_item_sql()`，可直接单测（离线跑：`python -c "import merge_hq_excel as m; ..."`）。

### 2026-10-16 第三批：删掉「没商品用」的规格值 + 空掉的规格项

用户口径：分类页筛选里那些筛不到东西的值不要留在库里（前两轮只是**不显示**）。

- 脚本：`prune_dead_options.php`（dry/run + 行级回滚 INSERT，先写回滚再删库）。
- **判定口径与分类页面板统计一致**（关键）：
  `CateService::ruleOptionClasses()` 把「同规格项名 + 同值文本」的选项归为一类统计，所以**父模板**里的值
  （父类目页的筛选面，如 /cate/409 的「连接器类型 / 排数 / 总PIN数」）自己一条商品勾选都没有，但同名的**子模板**值有商品
  → 面板上它是有计数、可点的。因此只删「自己没勾选 **且** 同（项名+归一值）的其它值也没勾选」的：
  - `prune_dead_options.php` 用与 `ruleClassKey()` 相同的归一（`总PIN位数`≡`总PIN数`、该名下值去尾 `Pin` 后小写）分组。
  - ⚠ 第一版按「自己没勾选就删」跑过一次，/cate/409 的筛选卡片从 6 张掉到 1 张（父模板的面被删光）——
    已用回滚文件还原，改成上面的口径重跑。
- 结果：删值 **33,015** 个（总无勾选 44,243，其中 **11,228** 个被同类同名的值救下）、删空项 **479** 个；
  规格值 64,913 → **31,898**、规格项 2,376 → **1,897**，`sp_goods_rule_selected` 1,576,656 行**未动**。
  页面实测：`/cate/409` 6 张卡 / 318 值 / 0 灰，`/cate/491` 10/237/0，`/cate/551` 18/1008/0，
  老树 `/cate/1` 9/255/0、`/cate/7` 7/201/0；后台模板 tpl566 = 6 项、tpl452 = 11 项，商品编辑器与商品详情参数不变。
- ⚠ 副作用（用户已确认接受）：后台「商品规格」与**商品编辑器的可选值**也少了这些 ——
  运营以后要给商品勾这些值得先在「商品规格」里手工补回。
- 备份/回滚：整表 `sp_goods_rule_3tables_before_prune_dead2_20261016_174019.sql.gz`（item/option/selected 三表）、
  行级 `prune_dead2.rollback.sql.gz`（第一版那份 `prune_dead_options_20261016.rollback.sql.gz` 也在）。
