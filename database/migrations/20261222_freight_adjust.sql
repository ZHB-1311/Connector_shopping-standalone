-- 2026-12-22 运费补差（超重 / 偏远 / 多次发货）
-- 记录已支付订单发货时发现实际运费超过预付运费后的补收，或差额退还。
-- 不直接修改原订单 pay_price；补收单独生成支付单号并记录 third_code。
-- 执行前先备份 sp_order（结构）与数据：
--   docker exec mysql8-new mysqldump -h127.0.0.1 -P3307 -uroot -p --single-transaction nshop_tp8_v2 sp_order \
--     | gzip > /www/wwwroot/backups/new.dzyjzj.com/database/backup_sp_order_before_adjust_20261222.sql.gz
-- 回滚：
--   DROP TABLE IF EXISTS sp_order_freight_adjust;

CREATE TABLE IF NOT EXISTS `sp_order_freight_adjust` (
  `id` int NOT NULL AUTO_INCREMENT,
  `original_id` int NOT NULL DEFAULT '0' COMMENT '原始聚合订单id',
  `order_id` int NOT NULL DEFAULT '0' COMMENT '子订单id',
  `seller_id` int NOT NULL DEFAULT '0' COMMENT '商户id',
  `user_id` int NOT NULL DEFAULT '0' COMMENT '用户id',
  `adjust_type` tinyint NOT NULL DEFAULT '1' COMMENT '类型 1:补收 2:退还',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '调整金额（正数）',
  `reason` varchar(255) NOT NULL DEFAULT '' COMMENT '原因：超重/偏远/多次发货',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '状态 1:待支付/待处理 2:已完成 3:已取消',
  `pay_order_no` varchar(64) NOT NULL DEFAULT '' COMMENT '补差支付单号',
  `third_code` varchar(128) NOT NULL DEFAULT '' COMMENT '渠道流水号',
  `operator_id` int NOT NULL DEFAULT '0' COMMENT '操作人id',
  `operator_name` varchar(64) NOT NULL DEFAULT '' COMMENT '操作人',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `finish_time` datetime DEFAULT NULL COMMENT '完成/取消时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_order` (`order_id`) USING BTREE,
  KEY `idx_original` (`original_id`) USING BTREE,
  KEY `idx_pay_no` (`pay_order_no`) USING BTREE,
  KEY `idx_status` (`status`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='运费补差记录';
