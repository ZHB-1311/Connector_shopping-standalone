-- 2026-12-23 运费模板重新设计：仅保留 id / 配送区(regions) / 价格(price)
-- 配送区存 sp_set_city.id，多个用英文逗号分隔；5 组来自原模板 41 的分组，价格初始化 0。
-- 执行前备份：
--   bash scripts/backup_db.sh sp_shipping_templates
--   -> /www/wwwroot/backups/new.dzyjzj.com/database/tables_20261223_152930.sql.gz（含 CREATE TABLE + 26 行原始数据）
-- 回滚（整表还原，先删新表再导入备份）：
--   docker exec mysql8-new sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "DROP TABLE nshop_tp8_v2.sp_shipping_templates"'
--   zcat /www/wwwroot/backups/new.dzyjzj.com/database/tables_20261223_152930.sql.gz \
--     | docker exec -i mysql8-new sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" nshop_tp8_v2'

ALTER TABLE `sp_shipping_templates`
  DROP COLUMN `seller_id`,
  DROP COLUMN `name`,
  DROP COLUMN `type`,
  DROP COLUMN `sort`,
  DROP COLUMN `is_del`,
  DROP COLUMN `free_threshold`,
  DROP COLUMN `create_time`,
  DROP COLUMN `update_time`,
  MODIFY COLUMN `id` int NOT NULL AUTO_INCREMENT COMMENT '模板id',
  MODIFY COLUMN `regions` varchar(1000) NOT NULL DEFAULT '' COMMENT '配送区（sp_set_city 的 id，多个用英文逗号分隔）',
  ADD COLUMN `price` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '价格' AFTER `regions`,
  COMMENT='运费模板（配送区价格）';

START TRANSACTION;
DELETE FROM `sp_shipping_templates`;
INSERT INTO `sp_shipping_templates` (`id`, `regions`, `price`) VALUES
  (1, '464', 0.00),
  (2, '478', 0.00),
  (3, '5,26,29,30,31,32,33,34', 0.00),
  (4, '462,463,465,466,467,468,469,470,471,472,473,474,475,476,477,479,480,481,482', 0.00),
  (5, '1,2,3,4,6,7,8,9,10,11,12,13,14,15,16,17,18,20,21,22,23,24,25,27,28', 0.00);
COMMIT;
