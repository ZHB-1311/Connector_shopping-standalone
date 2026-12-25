-- 2026-12-22 运费模板满额包邮阈值（二期）
-- free_threshold：商品折后应付 >= 该值包邮；0 表示不启用。
-- 执行前先备份：
--   docker exec mysql8-new mysqldump -h127.0.0.1 -P3307 -uroot -p --single-transaction nshop_tp8_v2 sp_shipping_templates \
--     | gzip > /www/wwwroot/backups/new.dzyjzj.com/database/backup_sp_shipping_templates_before_threshold_20261222.sql.gz
-- 回滚：
--   ALTER TABLE sp_shipping_templates DROP COLUMN free_threshold;

ALTER TABLE `sp_shipping_templates`
  ADD COLUMN `free_threshold` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '满额包邮阈值（商品折后应付，0=不启用）' AFTER `regions`;
