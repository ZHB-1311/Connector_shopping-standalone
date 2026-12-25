-- +----------------------------------------------------------------------
-- | 后台「用户日志 → 网站访问」记录表（nshop_tp8_v2）
-- | 写入：app/api/controller/WebVisit.php::record（Nuxt 客户端插件上报页面访问）
-- | 读取：app/admin/controller/UserLog.php（type=site）
-- | 口径：登录用户按 user_id + ip + 日期聚合，游客 user_id=0 按 ip + 日期聚合，count 为当日访问次数
-- | 前置：先跑 ① dry-run，确认表不存在
-- | 备份：bash scripts/backup_db.sh sp_site_visit（表不存在可跳过，新表不影响旧数据）
-- | 回滚：DROP TABLE IF EXISTS `sp_site_visit`;（见文件末尾）
-- | 幂等：CREATE TABLE IF NOT EXISTS，重复执行不报错
-- +----------------------------------------------------------------------

SET NAMES utf8mb4;

-- ① dry-run：应为空（表不存在）
SHOW TABLES LIKE 'sp_site_visit';

START TRANSACTION;

-- ② 建表
CREATE TABLE IF NOT EXISTS `sp_site_visit` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `user_id` int NOT NULL DEFAULT '0' COMMENT '用户id 0:游客',
  `ip` varchar(64) NOT NULL DEFAULT '' COMMENT '访问IP',
  `date` date NOT NULL COMMENT '访问日期',
  `path` varchar(255) NOT NULL DEFAULT '' COMMENT '最近访问页面',
  `user_agent` varchar(500) NOT NULL DEFAULT '' COMMENT '浏览器UA',
  `count` int NOT NULL DEFAULT '0' COMMENT '当日访问次数',
  `create_time` datetime DEFAULT NULL COMMENT '当日首次访问时间',
  `update_time` datetime DEFAULT NULL COMMENT '最近访问时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_visitor_date` (`user_id`,`ip`,`date`),
  KEY `idx_date` (`date`),
  KEY `idx_update` (`update_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='网站访问记录';

-- ③ 校验：应返回 1 行
SHOW TABLES LIKE 'sp_site_visit';
COMMIT;

-- 回滚：
-- DROP TABLE IF EXISTS `sp_site_visit`;
