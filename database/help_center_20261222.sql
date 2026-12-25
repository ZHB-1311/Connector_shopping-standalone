-- =====================================================================
-- 帮助中心建表与后台菜单（2026-12-22）
-- 目标库：nshop_tp8_v2（docker mysql8-new:3307）
-- 内容：
--   1) 新建 sp_help 表（借鉴 sp_article 的 title/content/sort/status/时间字段，加 pid 支持两级）
--   2) 后台「网站 → 帮助中心」菜单节点 + 新增/编辑/删除权限节点
-- 初始帮助内容不在这里写死：由 database/help_center_actual_20261222.sql 从现有帮助文章迁入
-- 前置：先备份 sp_admin_node
--   [本地·Git Bash] bash scripts/backup_db.sh sp_admin_node
-- 幂等：建表用 IF NOT EXISTS；菜单节点用 NOT EXISTS 防重
-- 回滚：database/help_center_20261222_rollback.sql
-- 生效：后台退出重新登录（菜单缓存 localStorage）
-- =====================================================================
SET NAMES utf8mb4;
START TRANSACTION;

-- 1) 帮助中心表：pid=0 为一级分类，pid>0 为分类下的内容
CREATE TABLE IF NOT EXISTS `sp_help` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '主键id',
  `pid` int NOT NULL DEFAULT '0' COMMENT '上级分类id，0为一级分类',
  `title` varchar(155) NOT NULL DEFAULT '' COMMENT '标题/分类名',
  `content` text COMMENT '正文内容(HTML)，分类可为空',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序，越大越靠前',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '状态 1启用 2禁用',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_pid_sort` (`pid`,`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='帮助中心';

-- 2) 后台菜单节点：挂在「网站」分组（pid=66）下
-- 图标用 el-icon-HelpFilled：admin 的 utils/icon.js 映射表里已有 HelpFilled，其他名字不会渲染
INSERT INTO `sp_admin_node`
  (`pid`, `type`, `name`, `path`, `icon`, `auth`, `component`, `is_menu`, `hidden`, `sort`, `status`, `create_time`, `update_time`)
SELECT 66, 'system', '帮助中心', '/help/index', 'el-icon-HelpFilled', 'help/index', 'help/index', 2, 2, 4, 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `sp_admin_node` WHERE `component` = 'help/index' OR `path` = '/help/index'
);

SET @helpNode = (SELECT `id` FROM `sp_admin_node` WHERE `component` = 'help/index' LIMIT 1);

INSERT INTO `sp_admin_node`
  (`pid`, `type`, `name`, `path`, `icon`, `auth`, `component`, `is_menu`, `hidden`, `sort`, `status`, `create_time`, `update_time`)
SELECT @helpNode, 'system', '新增', '/help/add', NULL, 'help/add', 'help/save', 2, 1, 0, 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sp_admin_node` WHERE `auth` = 'help/add');

INSERT INTO `sp_admin_node`
  (`pid`, `type`, `name`, `path`, `icon`, `auth`, `component`, `is_menu`, `hidden`, `sort`, `status`, `create_time`, `update_time`)
SELECT @helpNode, 'system', '编辑', '/help/edit', NULL, 'help/edit', 'help/save', 2, 1, 0, 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sp_admin_node` WHERE `auth` = 'help/edit');

INSERT INTO `sp_admin_node`
  (`pid`, `type`, `name`, `path`, `icon`, `auth`, `component`, `is_menu`, `hidden`, `sort`, `status`, `create_time`, `update_time`)
SELECT @helpNode, 'system', '删除', NULL, NULL, 'help/del', NULL, 1, 1, 0, 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sp_admin_node` WHERE `auth` = 'help/del');

COMMIT;

-- 复核：菜单节点 1 条可见 + 3 条隐藏权限；帮助内容由 help_center_actual_20261222.sql 迁入
SELECT id, pid, name, path, icon, auth, component, is_menu, hidden, sort, status
FROM `sp_admin_node` WHERE `auth` LIKE 'help/%' ORDER BY id ASC;
