# 爬虫导入批次脚本基地（database/etl/crawler_import/）

> 2026-12-17 起，爬虫 Excel 批次**统一复用本目录 4 个脚本**，只传「批次目录 + dry/run」，**不再为每个批次新生成脚本**。

## 规则（用户已确认）

1. **六根锁定**：上传数据只能落在来源对应的一级分类树下，且类目路径首段必须等于该根名：

   | 来源 | 文件名前缀 | Product_Source | 根分类（id） |
   |---|---|---|---|
   | 立创 | lc2 | 2 | LC 连接器2（2221） |
   | 华秋 | hq3 | 3 | HQ 连接器3（2443） |
   | e络盟 | ylm4 | 4 | YLM 连接器4（2665） |
   | 贸泽 | mz5 | 5 | MZ 连接器5（2666） |
   | 得捷 | dj6 | 6 | DJ 连接器6（3109） |
   | 云汉 | yh7 | 7 | YH 连接器7（3110） |

   根因：`CrawlerImportService::matchCate()` 第二步按叶子名全库同名匹配，同名的二级分类会落到别的树里。所以必须先跑 `prep.php` 往 `sp_cate_source_map` 写「原始路径 → 根下二级」的映射，导入时第一步精确命中。

2. **跨文件重复型号优先级**：`LC > HQ > YLM > MZ > DJ > YH`（正好是 ps 从小到大）。
   实现：`import.php` 按优先级顺序逐个文件导入 + `dup_action=skip`，先导入的高优先级行留下，低优先级同型号被跳过；并在报告里列出跨文件重复型号数与样例。

3. **导入副本**：上传前把「图片链接」「数据手册PDF链接」两列删除（不写库、不下载）；`is_drawing` 导入后按 id 水位线补 1；`bzdw` 为空默认补「编带」；无模板的分类随后建筛选模板。

## 用法（服务器上，以 www 运行）

批次目录放原始（已删两列、按来源重命名）的 xlsx，文件名需含来源前缀（`lc2a.xlsx`、`ylm4.xlsx`、`hq3.xlsx`…）。

```bash
# 0) 备份（root）：mysqldump sp_goods/sp_seller/sp_goods_cate/sp_cate_source_map/sp_goods_rule_item/sp_goods_rule_option → /www/wwwroot/backups/connector_shopping/database/

# 1) 根锁定（必须先跑，dry 核对 violations 为空，再 run）
[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/prep.php /tmp/hyc_importXXXX dry'
[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/prep.php /tmp/hyc_importXXXX run'

# 2) 导入（dry 看跨文件重复型号，再 run；run 会把 since 写入 meta.json）
[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/import.php /tmp/hyc_importXXXX dry'
[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/import.php /tmp/hyc_importXXXX run'

# 3) 包装方式默认编带（run 前建备份表 sp_goods_bzdw_bak_<批次> 并导出回滚 SQL）
[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/bzdw.php /tmp/hyc_importXXXX dry'
[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/bzdw.php /tmp/hyc_importXXXX run'

# 4) 给本批新分类建筛选模板/规格项值/勾选（dry 看 cates/items/options，再 run）
[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/filter_build.php /tmp/hyc_importXXXX dry'
[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/filter_build.php /tmp/hyc_importXXXX run'

# 5) 清缓存 + 所有权（root 跑完必须做）
[服务器·root] rm -rf /www/wwwroot/connector_shopping/runtime/cache/* && chown -R www:www /www/wwwroot/connector_shopping/runtime
```

## 状态与回滚产物

- 批次状态目录：`runtime/crawler_batch_<批次目录名>/`
  - `prep_*.json`、`import_dry.json`、`result.json`、`meta.json`（含 `since`）、`bzdw_result.json`、`bzdw_rollback.sql`、`filter_*.json`、`filter_rollback.sql`
  - 每个文件的 `job.json` / `source.xlsx` 也在这（目录名避开 `runtime/crawler_import`，不会被 cron worker 扫到重复 `runJob`）
- 回滚 SQL：`/tmp/crawler_bzdw_rollback_<批次>.sql`、`/tmp/crawler_filter_rollback_<批次>.sql`（由 root 拷进 `/www/wwwroot/backups/connector_shopping/database/`）
- `bzdw.php` / `filter_build.php` 的 `since` 自动从 `meta.json` 读，也可 `--since='Y-m-d H:i:s'` 覆盖。

## 备注

- 部署：本目录随仓库走；改脚本后 `scp` 整个 `database/etl/crawler_import/` 到服务器 `/www/wwwroot/connector_shopping/database/etl/crawler_import/`。
- 历史批次脚本（`runtime/hyc_prep1217.php` 等）只作留档，不再复制修改。
- 相关文档：`docs/topics/crawler-import.md`、`docs/topics/filter-rebuild.md`。
