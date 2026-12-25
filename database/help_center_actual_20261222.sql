-- =====================================================================
-- 用页脚实际帮助内容重建 sp_help（2026-12-22）
-- 目标库：nshop_tp8_v2（docker mysql8-new:3307）
-- 来源：sp_article_cate(isc=2，排除公告分类 1) + sp_article(已发布、seller_id=0)
-- 保留原分类 id（3/4/5/6）与文章 id（60~72），页脚 fts.id 改成 /help/{id} 可直接命中
-- 同步把后台「帮助中心」菜单图标改为 el-icon-HelpFilled（admin 图标映射支持的名字）
-- 前置：先备份 sp_help 和 sp_admin_node
--   [本地·Git Bash] bash scripts/backup_db.sh sp_help sp_admin_node
-- 幂等：每次先清空 sp_help 再按当前帮助文章重建
-- =====================================================================
SET NAMES utf8mb4;
START TRANSACTION;

-- 前置检查：src_cates 应为 4，src_articles 应为 12，id_collision 应为 0
SELECT COUNT(*) AS src_cates
FROM `sp_article_cate`
WHERE `isc` = 2 AND `id` <> 1 AND `status` = 1;

SELECT COUNT(*) AS src_articles
FROM `sp_article` a
JOIN `sp_article_cate` c ON c.`id` = a.`cate_id`
WHERE c.`isc` = 2 AND c.`id` <> 1 AND c.`status` = 1
  AND a.`seller_id` = 0 AND a.`status` = 0;

SELECT COUNT(*) AS id_collision
FROM `sp_article` a
JOIN `sp_article_cate` c ON c.`id` = a.`cate_id`
WHERE c.`isc` = 2 AND c.`id` <> 1 AND c.`status` = 1
  AND a.`seller_id` = 0 AND a.`status` = 0
  AND a.`id` IN (
    SELECT `id` FROM `sp_article_cate`
    WHERE `isc` = 2 AND `id` <> 1 AND `status` = 1
  );

-- 清空图片示例数据
DELETE FROM `sp_help`;

-- 一级分类：保留原分类 id，sort=0，顺序即 3 购物指南 → 4 支付配送 → 5 售后服务 → 6 关于我们
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`)
SELECT `id`, 0, `name`, '', 0, 1, NOW(), NOW()
FROM `sp_article_cate`
WHERE `isc` = 2 AND `id` <> 1 AND `status` = 1
ORDER BY `id` ASC;

-- 二级内容：保留原文章 id，pid=原分类 id
INSERT INTO `sp_help` (`id`, `pid`, `title`, `content`, `sort`, `status`, `create_time`, `update_time`)
SELECT a.`id`, a.`cate_id`, a.`title`, a.`content`, a.`sort`, 1, a.`create_time`, a.`update_time`
FROM `sp_article` a
JOIN `sp_article_cate` c ON c.`id` = a.`cate_id`
WHERE c.`isc` = 2 AND c.`id` <> 1 AND c.`status` = 1
  AND a.`seller_id` = 0 AND a.`status` = 0
ORDER BY a.`cate_id` ASC, a.`id` ASC;

-- 后台菜单图标：admin 的 utils/icon.js 只渲染映射表里的名字，QuestionFilled 不在表内，HelpFilled 在
UPDATE `sp_admin_node`
SET `icon` = 'el-icon-HelpFilled', `update_time` = NOW()
WHERE `component` = 'help/index' AND (`icon` <> 'el-icon-HelpFilled' OR `icon` IS NULL);

COMMIT;

-- 复核：应为 4 个一级分类（id 3~6）+ 12 个子项（id 60~72，缺 69）
SELECT id, pid, title, sort, status
FROM `sp_help`
ORDER BY pid ASC, id ASC;

SELECT id, name, icon, component
FROM `sp_admin_node`
WHERE `component` = 'help/index';
