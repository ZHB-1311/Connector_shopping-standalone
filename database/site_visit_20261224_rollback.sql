-- 回滚 database/site_visit_20261224.sql：删除网站访问记录表
-- 执行前先 SELECT COUNT(*) FROM sp_site_visit; 确认无需要保留的数据
DROP TABLE IF EXISTS `sp_site_visit`;
