-- ============================================================
-- 宣传栏卡片模块回滚（2026-12-25）
-- 1) 删除 sp_admin_node 中 component=promo/index 的菜单节点
-- 2) 删除 sp_promo 表（含全部宣传栏数据，执行前请自行确认）
-- 执行库：nshop_tp8_v2（docker mysql8-new:3307）
-- ============================================================

DELETE FROM `sp_admin_node` WHERE `component` = 'promo/index';

DROP TABLE IF EXISTS `sp_promo`;
