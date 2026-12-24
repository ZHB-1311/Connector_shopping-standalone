-- 把「华秋」来源商品的参数并入立创规格模板（同一类目下追加）。
-- 用户要求：把华秋的也加进来放在立创里面（规格项/选项值合并，同名规格项下的值追加）。
-- 前置：三大类已按立创重建（rebuild_lcsc.sql）。
SET NAMES utf8mb4;

DROP TEMPORARY TABLE IF EXISTS hq_facet;
CREATE TEMPORARY TABLE hq_facet (
  cate_id INT NOT NULL, title VARCHAR(100) NOT NULL, value VARCHAR(255) NOT NULL,
  KEY k_cate (cate_id), KEY k_title (cate_id, title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 华秋来源商品（Product_Source=3）的参数并集
INSERT INTO hq_facet (cate_id, title, value)
SELECT DISTINCT g.cate_id, j.nm, j.vl
FROM sp_goods g
JOIN JSON_TABLE(g.attrs, '$[*]' COLUMNS(nm VARCHAR(100) PATH '$.name', vl VARCHAR(255) PATH '$.value')) j ON 1=1
WHERE g.is_open = 0
  AND g.cate_pid IN (409, 390, 370)
  AND g.Product_Source = 3
  AND g.attrs IS NOT NULL AND g.attrs <> '' AND g.attrs <> '[]'
  AND j.nm IS NOT NULL AND j.nm <> '' AND j.vl IS NOT NULL AND j.vl <> '';

-- 1) 模板里没有的华秋规格项 → 追加（排到立创项之后）
INSERT INTO sp_goods_rule_item (rule_tpl_id, seller_id, title, sort_order, created_at, updated_at)
SELECT t.id, 0, f.title, 1000, NOW(), NOW()
FROM (SELECT DISTINCT cate_id, title FROM hq_facet) f
JOIN sp_goods_rule_tpl t ON t.cid = f.cate_id
WHERE NOT EXISTS (SELECT 1 FROM sp_goods_rule_item i WHERE i.rule_tpl_id = t.id AND i.title = f.title);

-- 2) 规格项下的华秋选项值 → 追加（同名项缺的值）
INSERT IGNORE INTO sp_goods_rule_option (rule_item_id, rule_tpl_id, seller_id, value, sort_order, created_at, updated_at)
SELECT i.id, i.rule_tpl_id, 0, f.value, 1000, NOW(), NOW()
FROM hq_facet f
JOIN sp_goods_rule_tpl t ON t.cid = f.cate_id
JOIN sp_goods_rule_item i ON i.rule_tpl_id = t.id AND i.title = f.title;

-- 3) 华秋商品的已选关联（与立创同口径，类目无模板回退父模板）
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
  AND g.Product_Source = 3
  AND g.attrs IS NOT NULL AND g.attrs <> '' AND g.attrs <> '[]'
  AND j.nm IS NOT NULL AND j.nm <> '' AND j.vl IS NOT NULL AND j.vl <> '';

-- 自检
SELECT 'item' t, COUNT(*) n FROM sp_goods_rule_item
UNION ALL SELECT 'option', COUNT(*) FROM sp_goods_rule_option
UNION ALL SELECT 'selected', COUNT(*) FROM sp_goods_rule_selected;
