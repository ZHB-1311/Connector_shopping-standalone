-- 回滚：删除帮助中心表与本次新增的后台菜单节点（2026-12-22）
-- 安全前提：sp_help 为本次新建表，如已录入正式内容请先自行导出再执行
-- 执行后需后台退出重登，localStorage 里的旧菜单缓存才会刷新
SET NAMES utf8mb4;
START TRANSACTION;

DELETE FROM `sp_admin_node` WHERE `auth` IN ('help/index', 'help/add', 'help/edit', 'help/del');
SELECT ROW_COUNT() AS deleted_menu_nodes;

DROP TABLE IF EXISTS `sp_help`;

COMMIT;
