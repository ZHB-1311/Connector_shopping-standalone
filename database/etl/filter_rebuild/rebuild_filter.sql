-- 分类筛选规格「重建」（连接器 409 / 端子 390 / 按键开关 370 三大类树）
-- 前置：sp_rule_facet_stage 已由 build_from_excel.py 生成的 SQL 建好并写入 Excel 参数并集。
-- 本脚本：并入 sp_goods.attrs 的并集 → 清空三大类树模板 → 重建 tpl/item/option/selected。
-- 备份：/www/wwwroot/backups/connector_shopping/database/sp_goods_rule_before_rebuild_*.sql.gz
-- 回滚：见同目录 README.md
SET NAMES utf8mb4;
SET SESSION group_concat_max_len = 1000000;

-- ---- 0) 商品 attrs 的类目级并集并入中转表（仅立创/自营来源，避免混入华秋参数名） ----
INSERT IGNORE INTO sp_rule_facet_stage (cate_id, title, value, cnt)
SELECT g.cate_id, j.nm, j.vl, COUNT(*)
FROM sp_goods g
JOIN JSON_TABLE(g.attrs, '$[*]' COLUMNS(nm VARCHAR(100) PATH '$.name', vl VARCHAR(255) PATH '$.value')) j ON 1=1
WHERE g.is_open = 0
  AND g.cate_pid IN (409, 390, 370)
  AND g.Product_Source IN (1, 2)
  AND g.attrs IS NOT NULL AND g.attrs <> '' AND g.attrs <> '[]'
  AND j.nm IS NOT NULL AND j.nm <> '' AND j.vl IS NOT NULL AND j.vl <> ''
GROUP BY g.cate_id, j.nm, j.vl;

-- ---- 0b) 父类目（连接器/端子/按键开关）= 其全部子类目规格的并集 ----
INSERT IGNORE INTO sp_rule_facet_stage (cate_id, title, value, cnt)
SELECT c.pid, s.title, s.value, SUM(s.cnt)
FROM sp_rule_facet_stage s
JOIN sp_goods_cate c ON c.id = s.cate_id
WHERE c.pid IN (409, 390, 370)
GROUP BY c.pid, s.title, s.value;

-- ---- 1) 清空三大类树（模板/规格项/选项/已选） ----
DELETE o FROM sp_goods_rule_option o JOIN sp_goods_rule_tpl t ON t.id = o.rule_tpl_id
  WHERE t.cid IN (409,390,370) OR t.cid IN (SELECT id FROM sp_goods_cate WHERE pid IN (409,390,370));
DELETE i FROM sp_goods_rule_item i JOIN sp_goods_rule_tpl t ON t.id = i.rule_tpl_id
  WHERE t.cid IN (409,390,370) OR t.cid IN (SELECT id FROM sp_goods_cate WHERE pid IN (409,390,370));
-- 已选：按 tpl_id 关联删除（覆盖 category_id 落在树外、但值挂在被删模板上的历史行）
DELETE s FROM sp_goods_rule_selected s
  JOIN sp_goods_rule_tpl t ON t.id = s.tpl_id
  WHERE t.cid IN (409,390,370) OR t.cid IN (SELECT id FROM sp_goods_cate WHERE pid IN (409,390,370));
DELETE FROM sp_goods_rule_tpl
  WHERE cid IN (409,390,370) OR cid IN (SELECT id FROM sp_goods_cate WHERE pid IN (409,390,370));

-- ---- 2) 建模板（只给有数据的类目） ----
INSERT INTO sp_goods_rule_tpl (seller_id, name, cid, pid, status)
SELECT 0, CONCAT(c.name, ' 筛选模板'), c.id, NULL, 1
FROM sp_goods_cate c
WHERE (c.id IN (409,390,370) OR c.pid IN (409,390,370))
  AND EXISTS (SELECT 1 FROM sp_rule_facet_stage s WHERE s.cate_id = c.id);

UPDATE sp_goods_rule_tpl ch
JOIN sp_goods_cate c ON c.id = ch.cid
JOIN sp_goods_rule_tpl p ON p.cid = c.pid
SET ch.pid = p.id
WHERE c.pid IN (409,390,370);

-- ---- 3) 规格项（品牌排首，其余按命中商品数降序） ----
INSERT INTO sp_goods_rule_item (rule_tpl_id, seller_id, title, sort_order, created_at, updated_at)
SELECT t.id, 0, x.title, x.rn - 1, NOW(), NOW()
FROM (
  SELECT s.cate_id, s.title,
         ROW_NUMBER() OVER (PARTITION BY s.cate_id
             ORDER BY (s.title <> '品牌'), -SUM(s.cnt), s.title) AS rn
  FROM sp_rule_facet_stage s
  GROUP BY s.cate_id, s.title
) x
JOIN sp_goods_rule_tpl t ON t.cid = x.cate_id;

-- ---- 4) 选项值（按命中商品数降序） ----
INSERT INTO sp_goods_rule_option (rule_item_id, rule_tpl_id, seller_id, value, sort_order, created_at, updated_at)
SELECT i.id, i.rule_tpl_id, 0, o.value, o.rn - 1, NOW(), NOW()
FROM (
  SELECT s.cate_id, s.title, s.value,
         ROW_NUMBER() OVER (PARTITION BY s.cate_id, s.title ORDER BY -s.cnt, s.value) AS rn
  FROM sp_rule_facet_stage s
) o
JOIN sp_goods_rule_tpl t ON t.cid = o.cate_id
JOIN sp_goods_rule_item i ON i.rule_tpl_id = t.id AND i.title = o.title;

-- ---- 5) 已选关联：商品 attrs 的键值 → 选项 id（类目无模板时回退父模板） ----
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
  AND g.cate_pid IN (409, 390, 370)
  AND g.Product_Source IN (1, 2)
  AND g.attrs IS NOT NULL AND g.attrs <> '' AND g.attrs <> '[]'
  AND j.nm IS NOT NULL AND j.nm <> '' AND j.vl IS NOT NULL AND j.vl <> '';

-- ---- 6) 结果自检 ----
SELECT 'tpl' t, COUNT(*) n FROM sp_goods_rule_tpl WHERE cid IN (409,390,370) OR cid IN (SELECT id FROM sp_goods_cate WHERE pid IN (409,390,370))
UNION ALL SELECT 'item', COUNT(*) FROM sp_goods_rule_item
UNION ALL SELECT 'option', COUNT(*) FROM sp_goods_rule_option
UNION ALL SELECT 'selected', COUNT(*) FROM sp_goods_rule_selected;
