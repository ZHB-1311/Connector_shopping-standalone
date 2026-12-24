-- 用立创原始筛选面（sp_rule_lcsc_stage）重建三大类筛选数据。
-- 前置：lcsc_from_api.py 生成的 stage SQL 已执行（建 sp_rule_lcsc_stage 并写入立创筛选面）。
-- 备份：/www/wwwroot/backups/connector_shopping/database/sp_goods_rule_before_rebuild_*.sql.gz
SET NAMES utf8mb4;

-- ---- 1) 清空三大类树（模板/规格项/选项/已选） ----
DELETE o FROM sp_goods_rule_option o JOIN sp_goods_rule_tpl t ON t.id = o.rule_tpl_id
  WHERE t.cid IN (409,390,370) OR t.cid IN (SELECT id FROM sp_goods_cate WHERE pid IN (409,390,370));
DELETE i FROM sp_goods_rule_item i JOIN sp_goods_rule_tpl t ON t.id = i.rule_tpl_id
  WHERE t.cid IN (409,390,370) OR t.cid IN (SELECT id FROM sp_goods_cate WHERE pid IN (409,390,370));
DELETE s FROM sp_goods_rule_selected s JOIN sp_goods_rule_tpl t ON t.id = s.tpl_id
  WHERE t.cid IN (409,390,370) OR t.cid IN (SELECT id FROM sp_goods_cate WHERE pid IN (409,390,370));
DELETE FROM sp_goods_rule_tpl
  WHERE cid IN (409,390,370) OR cid IN (SELECT id FROM sp_goods_cate WHERE pid IN (409,390,370));

-- ---- 2) 模板（只给有数据的类目） ----
INSERT INTO sp_goods_rule_tpl (seller_id, name, cid, pid, status)
SELECT 0, CONCAT(COALESCE(c.name, s.cate_id), ' 筛选模板'), s.cate_id, NULL, 1
FROM (SELECT DISTINCT cate_id FROM sp_rule_lcsc_stage) s
JOIN sp_goods_cate c ON c.id = s.cate_id;

-- ⚠ tpl.pid 必须写「父类目 id」(sp_goods_cate.pid)，不是父模板 id：
--   后台 GoodsRuleService::makeTree() 以 cid 为键建树、用 pid 去匹配父类目的 cid，
--   写成父模板 id 会导致所有子模板挂不上、后台列表只剩旧模板。
UPDATE sp_goods_rule_tpl ch
JOIN sp_goods_cate c ON c.id = ch.cid
SET ch.pid = c.pid
WHERE c.id IN (409,390,370) OR c.pid IN (409,390,370);

-- ---- 3) 规格项（按立创分组顺序 item_sort） ----
INSERT INTO sp_goods_rule_item (rule_tpl_id, seller_id, title, sort_order, created_at, updated_at)
SELECT t.id, 0, x.item_title, x.item_sort, NOW(), NOW()
FROM (SELECT cate_id, item_title, MIN(item_sort) item_sort FROM sp_rule_lcsc_stage GROUP BY cate_id, item_title) x
JOIN sp_goods_rule_tpl t ON t.cid = x.cate_id;

-- ---- 4) 选项值（按立创返回顺序 val_sort） ----
INSERT INTO sp_goods_rule_option (rule_item_id, rule_tpl_id, seller_id, value, sort_order, created_at, updated_at)
SELECT i.id, i.rule_tpl_id, 0, s.val, s.val_sort, NOW(), NOW()
FROM sp_rule_lcsc_stage s
JOIN sp_goods_rule_tpl t ON t.cid = s.cate_id
JOIN sp_goods_rule_item i ON i.rule_tpl_id = t.id AND i.title = s.item_title;

-- ---- 5) 已选关联（商品 attrs 的键值 → 选项 id；仅立创/自营来源；类目无模板回退父模板） ----
INSERT INTO sp_goods_rule_selected (goods_id, item_id, val_id, val_name, tpl_id, category_id)
SELECT DISTINCT g.id, i.id, o.id, o.value, t.id, g.cate_id
FROM sp_goods g
JOIN JSON_TABLE(g.attrs, '$[*]' COLUMNS(nm VARCHAR(100) PATH '$.name', vl VARCHAR(255) PATH '$.value')) j ON 1=1
LEFT JOIN sp_goods_rule_tpl tl ON tl.cid = g.cate_id
LEFT JOIN sp_goods_rule_tpl tp ON tp.cid = g.cate_pid
JOIN sp_goods_rule_tpl t ON t.id = COALESCE(tl.id, tp.id)
JOIN sp_goods_rule_item i ON i.rule_tpl_id = t.id AND i.title = j.nm
JOIN sp_goods_rule_option o ON o.rule_item_id = i.id AND o.value = j.vl
WHERE g.is_open = 0
  AND g.cate_pid IN (409,390,370)
  AND g.Product_Source IN (1,2)
  AND g.attrs IS NOT NULL AND g.attrs <> '' AND g.attrs <> '[]'
  AND j.nm IS NOT NULL AND j.nm <> '' AND j.vl IS NOT NULL AND j.vl <> '';

-- ---- 6) 自检 ----
SELECT 'tpl' t, COUNT(*) n FROM sp_goods_rule_tpl WHERE cid IN (409,390,370) OR cid IN (SELECT id FROM sp_goods_cate WHERE pid IN (409,390,370))
UNION ALL SELECT 'item', COUNT(*) FROM sp_goods_rule_item
UNION ALL SELECT 'option', COUNT(*) FROM sp_goods_rule_option
UNION ALL SELECT 'selected', COUNT(*) FROM sp_goods_rule_selected;
