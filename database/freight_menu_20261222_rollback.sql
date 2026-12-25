-- 回滚：删除本次新增的「运费管理」分组 + 子叶（2026-12-22）
-- 执行前先 SELECT 核对命中 2 行（1 分组 + 1 叶子）；仅删本模块节点，不动其他菜单
SET NAMES utf8mb4;
START TRANSACTION;

DELETE FROM `sp_admin_node`
WHERE `pid` = (SELECT id FROM (SELECT `id` FROM `sp_admin_node` WHERE `path` = '/freight' AND `component` = '') x)
  AND (`path` = '/freight/index' OR `component` = 'freight/index');
DELETE FROM `sp_admin_node`
WHERE (`path` = '/freight' AND `component` = '') OR (`pid` = 0 AND (`component` = 'freight/index' OR `path` = '/freight/index'));

SELECT ROW_COUNT() AS deleted_freight_menu_nodes;

COMMIT;

-- 删除后后台退出重登，localStorage 里的 backend_menu 旧缓存才会刷新
