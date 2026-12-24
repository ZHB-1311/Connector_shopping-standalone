-- 热销品牌扩展企查查名录（source=11）工商信息字段
-- 执行前先备份：bash scripts/backup_db.sh sp_hot_brand
-- 回滚见 database/hot_brand_qcc_fields_20261212_rollback.sql
ALTER TABLE `sp_hot_brand`
  ADD COLUMN `business_performance` varchar(32) NOT NULL DEFAULT '' COMMENT '经营状态（Excel：经营状态）' AFTER `summary`,
  ADD COLUMN `legal_representative` varchar(64) NOT NULL DEFAULT '' COMMENT '法定代表人（Excel：法定代表人）' AFTER `business_performance`,
  ADD COLUMN `registered_capital` varchar(32) NOT NULL DEFAULT '' COMMENT '注册资本（Excel：注册资本）' AFTER `legal_representative`,
  ADD COLUMN `establishment_date` varchar(16) NOT NULL DEFAULT '' COMMENT '成立日期（Excel：成立日期，保留原始字符串）' AFTER `registered_capital`,
  ADD COLUMN `province` varchar(32) NOT NULL DEFAULT '' COMMENT '所属省份（Excel：所属省份）' AFTER `establishment_date`,
  ADD COLUMN `city` varchar(32) NOT NULL DEFAULT '' COMMENT '所属城市（Excel：所属城市）' AFTER `province`,
  ADD COLUMN `county` varchar(32) NOT NULL DEFAULT '' COMMENT '所属区县（Excel：所属区县）' AFTER `city`,
  ADD COLUMN `phone` varchar(64) NOT NULL DEFAULT '' COMMENT '更多电话（Excel：更多电话）' AFTER `county`,
  ADD COLUMN `email` varchar(2000) NOT NULL DEFAULT '' COMMENT '更多邮箱（Excel：更多邮箱，多值分隔）' AFTER `phone`,
  ADD COLUMN `unified_social_credit_code` varchar(32) NOT NULL DEFAULT '' COMMENT '统一社会信用代码（Excel：统一社会信用代码）' AFTER `email`,
  ADD COLUMN `taxpayer_identification_number` varchar(32) NOT NULL DEFAULT '' COMMENT '纳税人识别号（Excel：纳税人识别号）' AFTER `unified_social_credit_code`,
  ADD COLUMN `business_registration_number` varchar(32) NOT NULL DEFAULT '' COMMENT '工商注册号（Excel：工商注册号）' AFTER `taxpayer_identification_number`,
  ADD COLUMN `type_of_business` varchar(64) NOT NULL DEFAULT '' COMMENT '企业类型（Excel：企业类型）' AFTER `business_registration_number`,
  ADD COLUMN `industry` varchar(64) NOT NULL DEFAULT '' COMMENT '所属行业（Excel：所属行业）' AFTER `type_of_business`,
  ADD COLUMN `registered_address` varchar(255) NOT NULL DEFAULT '' COMMENT '注册地址（Excel：注册地址）' AFTER `industry`,
  ADD COLUMN `business_scope` text COMMENT '经营范围（Excel：经营范围）' AFTER `registered_address`;
