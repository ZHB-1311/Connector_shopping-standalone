-- 2026-12-22 运费快照（一期）
-- 用途：订单创建时固化运费计算明细，后续改模板不影响历史订单。
-- 执行前先备份 sp_order（含结构）：
--   docker exec mysql8-new mysqldump -h127.0.0.1 -P3307 -uroot -p --single-transaction nshop_tp8_v2 sp_order \
--     | gzip > /www/wwwroot/backups/new.dzyjzj.com/database/backup_sp_order_before_freight_20261222.sql.gz
-- 执行：
--   docker exec -i mysql8-new mysql -h127.0.0.1 -P3307 -uroot -p nshop_tp8_v2 < database/migrations/20261222_freight_snapshot.sql
-- 回滚：
--   ALTER TABLE sp_order DROP COLUMN freight_snapshot;

ALTER TABLE `sp_order`
  ADD COLUMN `freight_snapshot` JSON NULL DEFAULT NULL COMMENT '运费计算快照（v1）' AFTER `pay_postage`;
