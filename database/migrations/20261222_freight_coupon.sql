-- 2026-12-22 运费券（二期收尾）
-- 标准优惠券体系里新增“运费券”能力：
--   is_freight=1 表示这张券是运费券（只能抵扣运费）；
--   max_freight_discount 单笔最高抵扣运费（0=按面额，不封顶）；
--   freight_carrier 限定快递方式 code（空=不限快递）；
--   freight_max_num 单笔订单最多使用几张（默认 1；当前实现按单张选择，保留字段兼容多张）。
-- 行车规则：门槛沿用 is_threshold/threshold_amount（按商品折后应付判断），
--           运费券由平台承担，不进入商户结算。
-- 执行前先备份：
--   docker exec mysql8-new mysqldump -h127.0.0.1 -P3307 -uroot -p --single-transaction nshop_tp8_v2 sp_coupon \
--     | gzip > /www/wwwroot/backups/new.dzyjzj.com/database/backup_sp_coupon_before_freight_20261222.sql.gz
-- 回滚：
--   ALTER TABLE sp_coupon DROP COLUMN is_freight, DROP COLUMN max_freight_discount, DROP COLUMN freight_carrier, DROP COLUMN freight_max_num;

ALTER TABLE `sp_coupon`
  ADD COLUMN `is_freight` tinyint NOT NULL DEFAULT '0' COMMENT '是否运费券 1:是 0:否' AFTER `type`,
  ADD COLUMN `max_freight_discount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '运费券单笔最高抵扣（0=按面额）' AFTER `is_freight`,
  ADD COLUMN `freight_carrier` varchar(32) NOT NULL DEFAULT '' COMMENT '运费券限定快递 code（空=不限）' AFTER `max_freight_discount`,
  ADD COLUMN `freight_max_num` tinyint NOT NULL DEFAULT '1' COMMENT '运费券单笔最多使用张数' AFTER `freight_carrier`;
