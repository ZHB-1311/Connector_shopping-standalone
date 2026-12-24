-- 把华秋站抓到的筛选面（sp_rule_hq_stage）并入立创规格模板。
-- 前置：merge_hq_api.py 生成的 stage SQL 已执行。
SET NAMES utf8mb4;

-- 1) 模板里没有的华秋规格项 → 追加（排到立创/商品并集之后）
INSERT INTO sp_goods_rule_item (rule_tpl_id, seller_id, title, sort_order, created_at, updated_at)
SELECT t.id, 0, f.title, 1000, NOW(), NOW()
FROM (SELECT DISTINCT cate_id, title FROM sp_rule_hq_stage) f
JOIN sp_goods_rule_tpl t ON t.cid = f.cate_id
WHERE NOT EXISTS (SELECT 1 FROM sp_goods_rule_item i WHERE i.rule_tpl_id = t.id AND i.title = f.title);

-- 2) 同名规格项缺的值 → 追加
INSERT IGNORE INTO sp_goods_rule_option (rule_item_id, rule_tpl_id, seller_id, value, sort_order, created_at, updated_at)
SELECT i.id, i.rule_tpl_id, 0, f.value, 1000, NOW(), NOW()
FROM sp_rule_hq_stage f
JOIN sp_goods_rule_tpl t ON t.cid = f.cate_id
JOIN sp_goods_rule_item i ON i.rule_tpl_id = t.id AND i.title = f.title;

-- 自检
SELECT 'item' t, COUNT(*) n FROM sp_goods_rule_item
UNION ALL SELECT 'option', COUNT(*) FROM sp_goods_rule_option;
