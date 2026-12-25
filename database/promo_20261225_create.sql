-- ============================================================
-- 宣传栏卡片模块（2026-12-25）
-- 表：sp_promo（id / 标题 / 描述 / images 图片 JSON）
-- 后台菜单：挂在「网站」分组（pid 取 slider/index 的父节点，即 66）
-- 执行库：nshop_tp8_v2（docker mysql8-new:3307）
-- 回滚：database/promo_20261225_rollback.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS `sp_promo` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '宣传栏ID',
  `title` varchar(200) NOT NULL DEFAULT '' COMMENT '标题',
  `description` text COMMENT '描述',
  `images` text COMMENT '图片地址列表（JSON 数组）',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='宣传栏卡片表';

-- 后台菜单节点：component 必须与 customScreens.js 的 key 一致；path 必须带前导斜杠；
-- 幂等：已存在同 component 的节点就不再插入，重复执行安全。
INSERT INTO `sp_admin_node`
  (`pid`, `type`, `name`, `path`, `icon`, `auth`, `component`, `is_menu`, `hidden`, `sort`, `status`, `create_time`, `update_time`)
SELECT p.pid, 'system', '宣传栏管理', '/promo/index', '', 'promo/index', 'promo/index', 2, 2, 48, 1, NOW(), NOW()
FROM `sp_admin_node` p
WHERE p.component = 'slider/index'
  AND NOT EXISTS (
    SELECT 1 FROM (SELECT id FROM `sp_admin_node` WHERE `component` = 'promo/index') t
  )
LIMIT 1;
