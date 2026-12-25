
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crontab_task` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(60) NOT NULL COMMENT '任务标题',
  `type` tinyint NOT NULL DEFAULT '0' COMMENT '任务类型[0请求url,1执行sql,2执行shell]',
  `frequency` varchar(100) NOT NULL COMMENT '任务频率',
  `shell` varchar(150) NOT NULL DEFAULT '' COMMENT '任务脚本',
  `running_times` int NOT NULL DEFAULT '0' COMMENT '已运行次数',
  `last_running_time` int NOT NULL DEFAULT '0' COMMENT '最近运行时间',
  `remark` varchar(255) NOT NULL COMMENT '任务备注',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序，越大越前',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '任务状态状态[0:禁用;1启用]',
  `create_time` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `update_time` int NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `title` (`title`) USING BTREE,
  KEY `type` (`type`) USING BTREE,
  KEY `create_time` (`create_time`) USING BTREE,
  KEY `status` (`status`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='定时器任务表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crontab_task_lock` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `sid` int NOT NULL COMMENT '任务id',
  `is_lock` tinyint NOT NULL DEFAULT '0' COMMENT '是否锁定(0:否,1是)',
  `create_time` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `update_time` int NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `sid` (`sid`) USING BTREE,
  KEY `create_time` (`create_time`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='定时器任务锁表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `schema_migrations` (
  `version` varchar(64) NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `note` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_admin_node` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '节点id',
  `pid` int DEFAULT '0' COMMENT '所属节点',
  `type` varchar(55) DEFAULT 'system' COMMENT '菜单类型',
  `name` varchar(155) DEFAULT '' COMMENT '节点名称',
  `path` varchar(155) DEFAULT '' COMMENT '节点路径',
  `icon` varchar(55) DEFAULT '' COMMENT '节点图标',
  `auth` varchar(155) DEFAULT '' COMMENT '权限',
  `component` varchar(155) DEFAULT '' COMMENT '组件地址',
  `is_menu` tinyint DEFAULT '1' COMMENT '是否是菜单项 1 不是 2 是',
  `hidden` tinyint DEFAULT '1' COMMENT '是否隐藏 1:隐藏 2:不隐藏',
  `sort` int DEFAULT '0' COMMENT '排序，值越大越靠前',
  `status` tinyint DEFAULT '1' COMMENT '节点状态 1:正常 2:禁用',
  `create_time` datetime DEFAULT NULL COMMENT '添加时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=362 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='节点表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_admin_role` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '角色id',
  `name` varchar(55) DEFAULT '' COMMENT '角色名称',
  `role_node` text COMMENT '角色拥有的菜单节点',
  `status` tinyint DEFAULT '1' COMMENT '状态  1 有效 2 无效',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='角色表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_admin_user` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '管理员id',
  `code` varchar(32) DEFAULT '' COMMENT '唯一标识',
  `name` varchar(155) DEFAULT '' COMMENT '登录名称',
  `nickname` varchar(155) DEFAULT '' COMMENT '昵称',
  `password` varchar(155) DEFAULT '' COMMENT '管理员密码',
  `salt` varchar(32) DEFAULT '' COMMENT '当前用户加密盐',
  `avatar` varchar(155) DEFAULT '' COMMENT '管理员头像',
  `role_id` int DEFAULT '0' COMMENT '所属角色id',
  `last_login_ip` varchar(55) DEFAULT '' COMMENT '最近一次登录ip',
  `last_login_time` datetime DEFAULT NULL COMMENT '最近一次登录时间',
  `last_login_agent` varchar(255) DEFAULT '' COMMENT '最近一次登录设备',
  `status` tinyint DEFAULT '1' COMMENT '1 正常 2 禁用',
  `create_time` datetime DEFAULT NULL COMMENT '添加时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `online_status` int DEFAULT NULL COMMENT '在线',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_agent_goods` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户',
  `goods_id` int DEFAULT '0' COMMENT '商品的id',
  `percent` decimal(10,2) DEFAULT '0.00' COMMENT '提成比例',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_goods` (`goods_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='分销商品表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_agent_level` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `level` int DEFAULT '1' COMMENT '等级值',
  `name` varchar(155) DEFAULT '' COMMENT '等级名称',
  `percent` decimal(10,4) DEFAULT '0.0000' COMMENT '上浮分成比例',
  `level_up_way` tinyint DEFAULT '1' COMMENT '升级方式 1:满足任意条件 2:满足全部条件',
  `config` text COMMENT '配置信息',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_level` (`level`,`percent`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='分销等级';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_agent_order` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `order_id` int DEFAULT '0' COMMENT '订单id',
  `order_no` varchar(55) DEFAULT '' COMMENT '订单号',
  `buy_user_id` int DEFAULT '0' COMMENT '购买人id',
  `agent_user_id` int DEFAULT '0' COMMENT '返佣人id',
  `order_amount` decimal(10,2) DEFAULT '0.00' COMMENT '订单金额',
  `pay_amount` decimal(10,2) DEFAULT '0.00' COMMENT '支付金额',
  `agent_percent` varchar(155) DEFAULT '' COMMENT '返佣比例',
  `spread_amount` decimal(10,2) DEFAULT '0.00' COMMENT '返佣金额',
  `status` tinyint DEFAULT '1' COMMENT '1:待结算  2:冻结中 3:已退款 4:已结算',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_order` (`agent_user_id`,`status`,`create_time`) USING BTREE,
  KEY `idx_order_id` (`order_id`,`status`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='分销订单';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_agent_rebate_frozen` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `order_id` int DEFAULT '0' COMMENT '关联的订单id',
  `overdue_time` datetime DEFAULT NULL COMMENT '可解冻日期',
  `agent_order_id` int DEFAULT NULL COMMENT '关联的推广订单id',
  `user_id` int DEFAULT '0' COMMENT '结算人',
  `spread_amount` decimal(10,2) DEFAULT '0.00' COMMENT '结算金额',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_search` (`order_id`,`overdue_time`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='佣金冻结表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_agent_user` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `user_id` int DEFAULT '0' COMMENT '用户id',
  `level_id` int DEFAULT '0' COMMENT '推广等级',
  `parent_spread_id` int DEFAULT '0' COMMENT '上级推广员id',
  `spread_num` int DEFAULT '0' COMMENT '下级人员数',
  `bind_time` datetime DEFAULT NULL COMMENT '绑定时间',
  `agent_order_num` int DEFAULT '0' COMMENT '提成单量',
  `agent_order_amount` decimal(12,2) DEFAULT '0.00' COMMENT '提成订单金额',
  `agent_pay_amount` decimal(12,2) DEFAULT '0.00' COMMENT '提成实际支付金额',
  `total_bonus` decimal(10,2) DEFAULT '0.00' COMMENT '总佣金数',
  `self_buy_num` int DEFAULT '0' COMMENT '自购订单总数',
  `self_buy_amount` decimal(12,2) DEFAULT '0.00' COMMENT '自购订单金额',
  `self_buy_pay_amount` decimal(12,2) DEFAULT '0.00' COMMENT '自购实际支付总金额',
  `draw_amount` decimal(10,2) DEFAULT '0.00' COMMENT '已提款金额',
  `draw_num` int DEFAULT '0' COMMENT '已提款次数',
  `residue_amount` decimal(10,2) DEFAULT '0.00' COMMENT '剩余可提款金额',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_users` (`parent_spread_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='分销员表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_agent_withdrawal` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int DEFAULT '0' COMMENT '申请人id',
  `type` varchar(15) DEFAULT '' COMMENT '提现方式',
  `card_no` varchar(55) DEFAULT '' COMMENT '卡号',
  `name` varchar(155) DEFAULT '' COMMENT '持卡人名',
  `bank` varchar(155) DEFAULT '' COMMENT '所属银行',
  `apply_amount` decimal(12,2) DEFAULT '0.00' COMMENT '提现金额',
  `account` varchar(255) DEFAULT '' COMMENT '微信或支付宝账号',
  `receive_qrcode` varchar(155) DEFAULT '' COMMENT '收款码',
  `status` tinyint DEFAULT NULL COMMENT '状态 1:申请中 2:通过 3:拒绝',
  `desc` varchar(255) DEFAULT '' COMMENT '打款备注',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='提现申请';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_article` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '文章id',
  `title` varchar(155) DEFAULT '' COMMENT '文章标题',
  `cate_id` int DEFAULT '0' COMMENT '文章分类id',
  `img` varchar(155) DEFAULT '' COMMENT '封面',
  `desc` varchar(155) DEFAULT '' COMMENT '文章描述',
  `views` int DEFAULT '0' COMMENT '阅读次数',
  `content` text COMMENT '文章内容',
  `seo_title` varchar(155) DEFAULT '' COMMENT 'seo标题',
  `seo_desc` varchar(155) DEFAULT '' COMMENT 'seo描述',
  `seo_keywords` varchar(155) DEFAULT '' COMMENT 'seo关键词',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `seller_id` int NOT NULL,
  `tag` varchar(255) NOT NULL COMMENT '标签',
  `pos` int DEFAULT NULL COMMENT '顶置',
  `status` int DEFAULT NULL COMMENT '是否显示',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `tag` (`tag`)
) ENGINE=InnoDB AUTO_INCREMENT=150 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='文章表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_article_cate` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '分类id',
  `name` varchar(155) DEFAULT '' COMMENT '分类名',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:启用 2:禁用',
  `isc` int DEFAULT NULL COMMENT '分类类型1资讯2内部',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='文章分类表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_bom` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '自增id',
  `user_id` int unsigned DEFAULT '0' COMMENT '用户id',
  `goods_id` int unsigned DEFAULT '0' COMMENT '商品id',
  `title` char(160) DEFAULT '' COMMENT '标题',
  `images` char(255) DEFAULT '' COMMENT '封面图片',
  `original_price` decimal(10,2) unsigned DEFAULT '0.00' COMMENT '原价',
  `price` decimal(10,2) unsigned DEFAULT '0.00' COMMENT '销售价格',
  `goods_num` int unsigned DEFAULT '0' COMMENT '购买数量',
  `total_amount` decimal(10,2) DEFAULT '0.00' COMMENT '总价',
  `rule_id` int DEFAULT '0' COMMENT '规格id',
  `rule_text` varchar(255) DEFAULT '' COMMENT '规格值',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `type` int NOT NULL COMMENT '1=>商品单,2=>报价单,3=>样品单,4=>c采购单',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `user_id` (`user_id`) USING BTREE,
  KEY `goods_id` (`goods_id`) USING BTREE,
  KEY `title` (`title`) USING BTREE,
  KEY `goods_num` (`goods_num`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='Bom 表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_bom_temp` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '编号',
  `uid` int NOT NULL COMMENT '用户id',
  `name` varchar(255) NOT NULL COMMENT '文件名',
  `url` varchar(255) NOT NULL COMMENT '表格地址',
  `bh` varchar(200) NOT NULL COMMENT '编号',
  `sessionid` varchar(100) NOT NULL COMMENT 'sessionid',
  `create_time` varchar(50) NOT NULL COMMENT '上传时间',
  PRIMARY KEY (`id`),
  KEY `bh` (`bh`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Bom 临时表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_bom_temp_list` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `bomid` varchar(80) NOT NULL COMMENT 'BomID',
  `arr` varchar(255) NOT NULL COMMENT 'SKU或参数',
  `num` int NOT NULL COMMENT '需求数量',
  `goods_id` int NOT NULL COMMENT '匹配的ID',
  `moq` int NOT NULL COMMENT '起订量',
  `price` varchar(255) NOT NULL COMMENT '阶梯价格',
  `brand` varchar(50) NOT NULL COMMENT '需求品牌',
  `sku` varchar(50) NOT NULL COMMENT '产品sku',
  `rule` varchar(255) NOT NULL COMMENT '参数',
  `listprice` varchar(255) NOT NULL COMMENT '阶梯价格',
  `stock` int NOT NULL COMMENT '库存',
  `cost_price` varchar(20) NOT NULL COMMENT '交期',
  `brandname` varchar(50) NOT NULL COMMENT '品牌名',
  `cprice` varchar(20) NOT NULL COMMENT '阶梯单价',
  `zprice` varchar(20) NOT NULL COMMENT '总价',
  `goods_txt` text NOT NULL COMMENT '产品json',
  `create_time` varchar(50) NOT NULL COMMENT '添加时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='BOM匹配产品表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_bulk_negotiation` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL COMMENT '采购商ID',
  `product_ids` text COMMENT '产品ID列表',
  `target_price` decimal(10,2) DEFAULT NULL COMMENT '目标价格',
  `quantity` int DEFAULT NULL COMMENT '采购数量',
  `negotiation_type` varchar(20) DEFAULT 'email' COMMENT '议价方式',
  `remarks` text COMMENT '备注',
  `status` varchar(20) DEFAULT 'pending' COMMENT '状态',
  `response_count` int DEFAULT '0' COMMENT '响应供应商数量',
  `best_offer` decimal(10,2) DEFAULT NULL COMMENT '最优报价',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='批量议价表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_cart` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '自增id',
  `user_id` int unsigned DEFAULT '0' COMMENT '用户id',
  `goods_id` int unsigned DEFAULT '0' COMMENT '商品id',
  `title` char(160) DEFAULT '' COMMENT '标题',
  `sku` varchar(200) NOT NULL COMMENT 'SKU',
  `images` char(255) DEFAULT '' COMMENT '封面图片',
  `original_price` decimal(10,3) unsigned DEFAULT '0.000' COMMENT '原价',
  `price` decimal(10,3) unsigned DEFAULT '0.000' COMMENT '销售价格',
  `goods_num` int unsigned DEFAULT '0' COMMENT '购买数量',
  `total_amount` decimal(10,2) DEFAULT '0.00' COMMENT '总价',
  `rule_id` int DEFAULT '0' COMMENT '规格id',
  `rule_text` varchar(255) DEFAULT '' COMMENT '规格值',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `type` int NOT NULL COMMENT '1=>商品单,2=>报价单,3=>样品单,4=>c采购单',
  `pin` varchar(255) NOT NULL COMMENT 'PIN',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `user_id` (`user_id`) USING BTREE,
  KEY `goods_id` (`goods_id`) USING BTREE,
  KEY `title` (`title`) USING BTREE,
  KEY `goods_num` (`goods_num`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=593 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='购物车';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_cart_list` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `type` int NOT NULL COMMENT '类型',
  `name` varchar(255) NOT NULL COMMENT '名称',
  `username` varchar(255) NOT NULL,
  `tel` varchar(255) NOT NULL,
  `fax` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `po` varchar(255) NOT NULL,
  `address1` varchar(255) NOT NULL,
  `address2` varchar(255) NOT NULL,
  `tax` varchar(255) NOT NULL,
  `pay` varchar(255) NOT NULL,
  `create_time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `name` (`name`(250))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='报价样品采购公司表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_census_goods` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `goods_views` int DEFAULT '0' COMMENT '商品浏览量',
  `visitor_num` int DEFAULT '0' COMMENT '访客数',
  `add_cart_num` int DEFAULT '0' COMMENT '加购件数',
  `order_num` int DEFAULT '0' COMMENT '下单数',
  `pay_num` int DEFAULT '0' COMMENT '支付数',
  `pay_amount` decimal(12,2) DEFAULT '0.00' COMMENT '总支付金额',
  `cost_amount` decimal(12,2) DEFAULT '0.00' COMMENT '总成本金额',
  `refund_amount` decimal(12,2) DEFAULT '0.00' COMMENT '退款金额',
  `refund_num` int DEFAULT '0' COMMENT '退款件数',
  `visitor_pay_ratio` decimal(12,2) DEFAULT '0.00' COMMENT '访客支付转换率',
  `census_date` date DEFAULT NULL COMMENT '统计日期',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_date` (`census_date`) USING BTREE,
  KEY `idx_seller` (`seller_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=19803 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商品统计表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_census_goods_detail` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `goods_id` int DEFAULT '0' COMMENT '商品id',
  `goods_name` varchar(255) DEFAULT '' COMMENT '商品名',
  `views` int DEFAULT '0' COMMENT '浏览量',
  `visitor_num` int DEFAULT '0' COMMENT '访客数',
  `add_cart_num` int DEFAULT '0' COMMENT '加入购物车数',
  `order_num` int DEFAULT '0' COMMENT '下单数',
  `pay_num` int DEFAULT '0' COMMENT '支付件数',
  `pay_amount` decimal(12,2) DEFAULT '0.00' COMMENT '支付金额',
  `cost_amount` decimal(12,2) DEFAULT '0.00' COMMENT '支付成本',
  `gross_margin` decimal(12,2) DEFAULT '0.00' COMMENT '毛利率',
  `collection_num` int DEFAULT '0' COMMENT '收藏数',
  `visitor_pay_ratio` decimal(12,2) DEFAULT '0.00' COMMENT '访客支付转换率',
  `census_date` date DEFAULT NULL COMMENT '统计日期',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_date` (`census_date`) USING BTREE,
  KEY `idx_seller` (`seller_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=40194 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商品统计详情'
/*!50100 PARTITION BY RANGE (`id`)
(PARTITION p0 VALUES LESS THAN (100000) ENGINE = InnoDB,
 PARTITION p1 VALUES LESS THAN (500000) ENGINE = InnoDB,
 PARTITION p2 VALUES LESS THAN (2000000) ENGINE = InnoDB,
 PARTITION pmax VALUES LESS THAN MAXVALUE ENGINE = InnoDB) */;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_chat_customer` (
  `id` int NOT NULL AUTO_INCREMENT,
  `customer_id` varchar(200) DEFAULT NULL COMMENT '访客id',
  `customer_name` varchar(55) DEFAULT NULL COMMENT '访客名称',
  `customer_avatar` varchar(155) DEFAULT NULL COMMENT '访客头像',
  `customer_ip` varchar(15) DEFAULT NULL COMMENT '访客ip',
  `pre_kefu_id` int DEFAULT NULL COMMENT '上次服务的客服id',
  `client_id` varchar(32) DEFAULT NULL COMMENT '客户端标识',
  `online_status` tinyint DEFAULT '1' COMMENT '0 离线 1 在线',
  `province` varchar(55) DEFAULT NULL COMMENT '访客所在省份',
  `city` varchar(55) DEFAULT NULL COMMENT '访客所在城市',
  `create_time` datetime DEFAULT NULL COMMENT '访问时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `visiter` (`customer_id`) USING BTREE,
  KEY `time` (`create_time`) USING BTREE,
  KEY `idx_customer_list` (`customer_id`,`customer_name`,`customer_avatar`,`online_status`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='访客表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_chat_distribution` (
  `distribute_id` int NOT NULL AUTO_INCREMENT,
  `kefu_map` longtext COMMENT '待分配的客服数组',
  `seller_id` int DEFAULT '0' COMMENT '所属商户',
  PRIMARY KEY (`distribute_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='客服分配表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_chat_log` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '日志id',
  `seller_id` int DEFAULT '0' COMMENT '商户id',
  `from_id` varchar(200) DEFAULT NULL COMMENT '网页用户随机编号(仅为记录参考记录)',
  `from_name` varchar(55) DEFAULT NULL COMMENT '发送者名称',
  `from_avatar` varchar(155) DEFAULT NULL COMMENT '发送者头像',
  `to_id` varchar(55) DEFAULT NULL COMMENT '接收方',
  `to_name` varchar(55) DEFAULT NULL COMMENT '接收者名称',
  `to_avatar` varchar(155) DEFAULT NULL COMMENT '接收者头像',
  `content` text COMMENT '发送的内容',
  `msg_type` varchar(55) DEFAULT 'text' COMMENT '消息类型',
  `create_time` datetime DEFAULT NULL COMMENT '记录时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `from_id` (`from_id`) USING BTREE,
  KEY `to_id` (`to_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=94 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='聊天记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_chat_now_service` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT 'id',
  `kefu_id` varchar(32) DEFAULT NULL COMMENT '客服标识',
  `customer_id` varchar(200) DEFAULT NULL COMMENT '访客id',
  `client_id` varchar(32) DEFAULT NULL COMMENT '访客的客户端id',
  `create_time` int DEFAULT NULL COMMENT '记录添加时间',
  `seller_id` int DEFAULT '0' COMMENT '所商户id',
  `service_log_id` int DEFAULT '0' COMMENT '当前服务的日志id',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='当前服务信息表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_chat_service_log` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '服务编号',
  `seller_id` int DEFAULT '0' COMMENT '商户id',
  `customer_id` varchar(200) DEFAULT NULL COMMENT '访客id',
  `client_id` varchar(32) DEFAULT NULL COMMENT '访客的客户端标识',
  `customer_name` varchar(55) DEFAULT NULL COMMENT '访客名称',
  `customer_avatar` varchar(155) DEFAULT NULL COMMENT '访客头像',
  `customer_ip` varchar(15) DEFAULT NULL COMMENT '访客的ip',
  `kefu_code` varchar(32) DEFAULT '0' COMMENT '接待的客服标识',
  `kefu_name` varchar(155) DEFAULT NULL COMMENT '接待客服名称',
  `start_time` datetime DEFAULT NULL COMMENT '开始服务时间',
  `end_time` datetime DEFAULT NULL COMMENT '结束服务时间',
  `chat_time` int DEFAULT NULL COMMENT '对话时长（秒数）',
  `status` tinyint DEFAULT '1' COMMENT '1 接待中 2 已结束',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_chat_time` (`chat_time`) USING BTREE,
  KEY `idx_start_time` (`start_time`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='访客历史接待记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_chat_word` (
  `id` int NOT NULL AUTO_INCREMENT,
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `title` varchar(155) DEFAULT NULL COMMENT '简略标题',
  `word` text COMMENT '常用语内容',
  `cate_id` int DEFAULT NULL COMMENT '所属分类id',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='常用语表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_chat_word_cate` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '问题分类id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户',
  `cate_name` varchar(55) DEFAULT NULL COMMENT '问题分类名称',
  `status` tinyint DEFAULT '1' COMMENT '1 启用 2 禁用',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='常用语分类表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_com_images` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '资源id',
  `seller_id` int DEFAULT '0' COMMENT '归属商户',
  `cate_id` int DEFAULT '0' COMMENT '所属分类id',
  `name` varchar(50) DEFAULT '' COMMENT '图片名称',
  `sha1` varchar(40) DEFAULT '' COMMENT '文件标识',
  `url` varchar(255) DEFAULT '' COMMENT '绝对地址',
  `path` varchar(255) DEFAULT '' COMMENT '物理地址',
  `ext` varchar(15) DEFAULT '' COMMENT '后缀',
  `folder` varchar(255) DEFAULT '' COMMENT '所在文件夹',
  `type` varchar(55) DEFAULT 'local' COMMENT '存储引擎',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_folder` (`folder`(191)) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2961 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='图片表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_com_images_cate` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '图片分类id',
  `seller_id` int DEFAULT '0' COMMENT '归属商户id',
  `pid` int DEFAULT '0' COMMENT '上级分类id',
  `name` varchar(155) DEFAULT '' COMMENT '分类名',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='资源图片分类';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_community_post` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL COMMENT '用户ID',
  `title` varchar(255) NOT NULL COMMENT '标题',
  `content` text NOT NULL COMMENT '内容',
  `category` varchar(50) DEFAULT NULL COMMENT '分类',
  `tags` varchar(255) DEFAULT NULL COMMENT '标签',
  `view_count` int DEFAULT '0' COMMENT '浏览数',
  `reply_count` int DEFAULT '0' COMMENT '回复数',
  `is_top` tinyint DEFAULT '0' COMMENT '是否置顶',
  `is_anonymous` tinyint DEFAULT '0' COMMENT '是否匿名',
  `status` tinyint DEFAULT '1' COMMENT '状态：1正常，0删除',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_category` (`category`),
  KEY `idx_is_top` (`is_top`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='社区帖子表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_community_reply` (
  `id` int NOT NULL AUTO_INCREMENT,
  `post_id` int NOT NULL COMMENT '帖子ID',
  `user_id` int NOT NULL COMMENT '用户ID',
  `content` text NOT NULL COMMENT '内容',
  `status` tinyint DEFAULT '1' COMMENT '状态',
  `create_time` datetime NOT NULL COMMENT '创建时间',
  `parent_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_post` (`post_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='社区回复表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_coupon` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '优惠券id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `coupon_type` tinyint DEFAULT '2' COMMENT '优惠券类型 1:平台券 2:商户券',
  `name` varchar(155) DEFAULT '' COMMENT '优惠券名',
  `type` tinyint DEFAULT '1' COMMENT '类型 1:满减券 2:折扣券 3:运费券',
  `is_freight` tinyint NOT NULL DEFAULT '0' COMMENT '是否运费券 1:是 0:否',
  `max_freight_discount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '运费券单笔最高抵扣（0=按面额）',
  `freight_carrier` varchar(32) NOT NULL DEFAULT '' COMMENT '运费券限定快递 code（空=不限）',
  `freight_max_num` tinyint NOT NULL DEFAULT '1' COMMENT '运费券单笔最多使用张数',
  `discount` decimal(2,2) DEFAULT '0.00' COMMENT '折扣额',
  `max_discount_amount` decimal(10,2) DEFAULT '0.00' COMMENT '最大优惠金额',
  `amount` decimal(10,2) DEFAULT '0.00' COMMENT '优惠券面额',
  `is_limit_num` tinyint DEFAULT '1' COMMENT '是否限制发放数量 1:是 2:否',
  `total_num` int DEFAULT '0' COMMENT '发放总数量',
  `received_num` int DEFAULT '0' COMMENT '累计领取数量',
  `used_num` int DEFAULT '0' COMMENT '使用数量',
  `max_receive_num` int DEFAULT '0' COMMENT '每人最大领取数量',
  `is_threshold` tinyint DEFAULT '1' COMMENT '是否有门槛 1:是 2:否',
  `threshold_amount` decimal(10,2) DEFAULT '0.00' COMMENT '门槛金额',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:进行中 2:已作废 3:已过期 4:已领完',
  `validity_type` tinyint DEFAULT '1' COMMENT '有效期类型 1:固定日期 2:领取之后',
  `start_time` datetime DEFAULT NULL COMMENT '开始日期',
  `end_time` datetime DEFAULT NULL COMMENT '结束时间',
  `receive_useful_day` int DEFAULT '0' COMMENT '领取之后的有效期天数',
  `join_goods` tinyint DEFAULT '1' COMMENT '商品参与方式 1:全部 2:指定商品',
  `use_type` tinyint DEFAULT '1' COMMENT '使用范围 1:全场通用  2:指定店铺',
  `share_percent` decimal(10,2) DEFAULT '100.00' COMMENT '商家承担比例',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_coupon` (`status`,`join_goods`) USING BTREE,
  KEY `idx_coupon_type` (`coupon_type`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='优惠券';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_coupon_goods` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `coupon_id` int DEFAULT '0' COMMENT '优惠券id',
  `goods_id` int DEFAULT '0' COMMENT '商品的id',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_goods` (`goods_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='优惠券关联的商品';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_coupon_receive_log` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '商户id',
  `type` tinyint DEFAULT '1' COMMENT '类型 1:店铺券 2:平台券',
  `code` varchar(32) DEFAULT '' COMMENT '优惠券码',
  `coupon_id` int DEFAULT '0' COMMENT '优惠券id',
  `coupon_name` varchar(155) DEFAULT '' COMMENT '优惠券名称',
  `order_id` int DEFAULT '0' COMMENT '关联订单的id',
  `user_id` int DEFAULT '0' COMMENT '领取人id',
  `user_name` varchar(155) DEFAULT '' COMMENT '领取人名',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:未使用 2:已使用 3:已过期',
  `used_time` datetime DEFAULT NULL COMMENT '使用时间',
  `start_time` datetime DEFAULT NULL COMMENT '有效期开始',
  `end_time` datetime DEFAULT NULL COMMENT '有效期结束',
  `source` tinyint DEFAULT '1' COMMENT '来源 1:领取 2:商家赠送 3:平台赠送',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_coupon` (`coupon_id`) USING BTREE,
  KEY `idx_code` (`code`) USING BTREE,
  KEY `idx_user` (`user_id`,`status`,`type`,`coupon_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='优惠券领取详情';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_coupon_use_type` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `coupon_id` int DEFAULT '0' COMMENT '优惠券id',
  `seller_type_id` int DEFAULT NULL COMMENT '商户类型id',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_seller` (`seller_type_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='平台券指定 商户表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_customer` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `type` int NOT NULL COMMENT '1,链接2微信3QQ4电话5邮箱',
  `name` varchar(255) NOT NULL COMMENT '名称',
  `cont` varchar(255) NOT NULL COMMENT '内容',
  `img` varchar(255) NOT NULL COMMENT '图片',
  `url` varchar(255) NOT NULL COMMENT '链接',
  `ord1` int NOT NULL COMMENT '排序',
  `status` int NOT NULL COMMENT '可见',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_down` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `uid` int NOT NULL COMMENT '用户ID',
  `pid` int NOT NULL COMMENT '产品ID',
  `proid` varchar(50) NOT NULL COMMENT '下载文件类型',
  `create_time` varchar(30) NOT NULL COMMENT '下载时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=431 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='下载记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_goods` (
  `id` int NOT NULL AUTO_INCREMENT,
  `seller_id` int NOT NULL DEFAULT '0' COMMENT '所属商户的id',
  `type` tinyint NOT NULL DEFAULT '1' COMMENT '商品类型 1:实物 2:虚拟 3:卡密',
  `name` varchar(155) NOT NULL DEFAULT '' COMMENT '商品名称',
  `sub_name` varchar(255) NOT NULL DEFAULT '' COMMENT '商品副标题',
  `sku` varchar(255) NOT NULL COMMENT '产品料号',
  `osku` varchar(255) NOT NULL COMMENT '产品原料号',
  `cate_id` int NOT NULL DEFAULT '0' COMMENT '商品分类',
  `unit` varchar(55) NOT NULL DEFAULT '' COMMENT '单位',
  `slider_image` varchar(2000) NOT NULL DEFAULT '' COMMENT '轮播图',
  `video_src` varchar(255) NOT NULL DEFAULT '' COMMENT '视频地址',
  `sales` int NOT NULL DEFAULT '0' COMMENT '销量',
  `views` int NOT NULL DEFAULT '0' COMMENT '浏览量',
  `collects` int NOT NULL DEFAULT '0' COMMENT '收藏数',
  `spec` tinyint NOT NULL DEFAULT '1' COMMENT '规格 1:单规格 2:多规格',
  `price` decimal(10,3) NOT NULL DEFAULT '0.000' COMMENT '销售价格',
  `highest_price` decimal(10,3) NOT NULL DEFAULT '0.000',
  `cost_price` varchar(255) NOT NULL COMMENT '产量',
  `original_price` varchar(255) NOT NULL COMMENT '交期',
  `postage` decimal(8,2) NOT NULL DEFAULT '0.00' COMMENT '邮费',
  `spu` varchar(55) NOT NULL DEFAULT '' COMMENT '生产周期',
  `stock` int unsigned NOT NULL DEFAULT '0' COMMENT '库存数',
  `moq` int NOT NULL COMMENT '最少起订量',
  `weight` decimal(12,6) NOT NULL DEFAULT '0.000000' COMMENT '重量 KG',
  `volume` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '体积 m³',
  `user_label` varchar(155) NOT NULL DEFAULT '' COMMENT '关联的用户标签',
  `is_show` tinyint NOT NULL DEFAULT '1' COMMENT '是否上架 1:是 2:否 3:违规下架',
  `is_hot` tinyint NOT NULL DEFAULT '2' COMMENT '是否热门 1:是 2:否',
  `is_recommend` tinyint NOT NULL DEFAULT '2' COMMENT '是否推荐 1:是 2:否',
  `is_new` tinyint NOT NULL DEFAULT '2' COMMENT '是否新品 1:是 2:否',
  `is_del` tinyint NOT NULL DEFAULT '2' COMMENT '是否删除 1:是 2:否',
  `shipping_tpl_id` int NOT NULL DEFAULT '0' COMMENT '运费模板id',
  `freight` tinyint NOT NULL DEFAULT '2' COMMENT '运费设置 1:固定 2:运费模板',
  `seo_title` varchar(155) NOT NULL DEFAULT '' COMMENT 'seo标题',
  `seo_keywords` varchar(255) NOT NULL DEFAULT '' COMMENT 'seo关键词',
  `seo_desc` varchar(255) NOT NULL DEFAULT '' COMMENT 'seo描述',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '状态 1:待审核 2:审核通过 3:审核拒绝',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `create_time` datetime NOT NULL COMMENT '创建时间',
  `update_time` datetime NOT NULL COMMENT '更新时间',
  `brand_id` int NOT NULL COMMENT '品牌ID',
  `gid` int NOT NULL COMMENT '绑定的属性id',
  `arr` text NOT NULL COMMENT '绑定的属性内容',
  `logoimg` varchar(255) NOT NULL COMMENT '产品logo',
  `epdf` varchar(255) NOT NULL COMMENT 'PDF工程图',
  `is_drawing` int NOT NULL DEFAULT '0' COMMENT '是否存在图纸 0:无 1:有',
  `ppdf` varchar(255) NOT NULL COMMENT 'PDF产品图',
  `img2d` varchar(255) NOT NULL COMMENT '2D图',
  `img3d` varchar(255) NOT NULL COMMENT '3D图',
  `sgsimg` varchar(255) NOT NULL COMMENT 'SGS',
  `comimg` varchar(255) NOT NULL COMMENT '承诺书',
  `listprice` varchar(255) NOT NULL COMMENT '价格区间',
  `code` varchar(10) NOT NULL COMMENT '首字母',
  `rsku` text NOT NULL COMMENT '替代料',
  `rule` varchar(255) NOT NULL COMMENT '快捷参数',
  `beizhu` text NOT NULL COMMENT '备注',
  `caizhi` varchar(100) NOT NULL COMMENT '材质',
  `isbrand` int NOT NULL COMMENT '是否品牌',
  `isxian` int NOT NULL COMMENT '是否线束',
  `pin` text NOT NULL COMMENT 'PIN',
  `bzs` int NOT NULL COMMENT '包装数',
  `bzdw` varchar(255) NOT NULL COMMENT '包装单位',
  `glm` varchar(100) NOT NULL COMMENT '盖楼码',
  `is_copy` int NOT NULL COMMENT '是否为复制产品',
  `is_edit` int NOT NULL COMMENT '是否已编辑',
  `is_open` int NOT NULL DEFAULT '0' COMMENT '是否曝光',
  `shudi` int NOT NULL COMMENT '品牌属地',
  `zhekou` decimal(6,2) NOT NULL DEFAULT '1.00' COMMENT '折扣',
  `scmoq` varchar(50) NOT NULL COMMENT '生产起订量',
  `sort` int unsigned NOT NULL COMMENT '排序',
  `is_free` int unsigned NOT NULL COMMENT '免费赠送',
  `is_discount` int unsigned NOT NULL DEFAULT '0' COMMENT '促销打折',
  `isc` int unsigned DEFAULT '0' COMMENT '店铺曝光产品',
  `is_wholesale` int NOT NULL DEFAULT '0' COMMENT '是否设置批发价',
  `min_quantity` int NOT NULL COMMENT '批发最少起订量',
  `wprice` decimal(8,2) NOT NULL COMMENT '批发价',
  `promotion_ctime` varchar(100) NOT NULL COMMENT '批发结束时间',
  `promotion_dtime` varchar(100) NOT NULL COMMENT '批发开始时间',
  `wholesale_note` varchar(255) NOT NULL COMMENT '批发备注',
  `imglist` text COMMENT '备注图',
  `img3dlist` text COMMENT '3d多文件',
  `sord` int DEFAULT '0' COMMENT '盖楼内部排序',
  `rsku_hidden` text,
  `content` mediumtext COMMENT 'å›¾æ–‡è¯¦æƒ…ï¼ˆåˆå¹¶è‡ª sp_goods_contentï¼‰',
  `media` json DEFAULT NULL COMMENT 'åª’ä½“æ–‡ä»¶ï¼ˆåˆå¹¶è‡ª sp_goods_mediaï¼‰',
  `aliases` json DEFAULT NULL COMMENT 'æ›¿ä»£åž‹å·ï¼ˆåˆå¹¶è‡ª sp_goods_aliasï¼‰',
  `skus` json DEFAULT NULL COMMENT 'å¤šè§„æ ¼SKUï¼ˆåˆå¹¶è‡ª sp_goods_rule_extendï¼‰',
  `attrs` json DEFAULT NULL COMMENT 'å•†å“å±žæ€§ï¼ˆåˆå¹¶è‡ª sp_goods_attrï¼‰',
  `ensure_ids` json DEFAULT NULL COMMENT 'ä¿éšœIDï¼ˆåˆå¹¶è‡ª sp_goods_ensure_relationï¼‰',
  PRIMARY KEY (`id`),
  KEY `idx_seller` (`seller_id`),
  KEY `idx_cate` (`cate_id`),
  KEY `idx_brand` (`brand_id`),
  KEY `idx_sku` (`sku`),
  KEY `idx_spu` (`spu`),
  KEY `idx_glm` (`glm`),
  KEY `idx_list_all` (`is_del`,`is_show`,`is_open`,`status`),
  KEY `idx_seller_list` (`seller_id`,`is_del`,`is_show`,`is_open`),
  KEY `idx_cate_list` (`cate_id`,`is_del`,`is_show`,`is_open`),
  KEY `idx_sort` (`sort`,`sord`),
  KEY `idx_sales` (`sales`),
  KEY `idx_views` (`views`),
  KEY `idx_price` (`price`),
  KEY `idx_create` (`create_time`),
  KEY `idx_update` (`update_time`),
  KEY `idx_cate_sort` (`cate_id`,`is_del`,`is_show`,`sort`,`sord`),
  KEY `mvi_aliases` ((cast(json_extract(`aliases`,_utf8mb4'$[*]') as char(255) array))),
  KEY `mvi_ensure_ids` ((cast(json_extract(`ensure_ids`,_utf8mb4'$[*]') as unsigned array))),
  FULLTEXT KEY `ft_name_sku` (`name`,`sku`) /*!50100 WITH PARSER `ngram` */ 
) ENGINE=InnoDB AUTO_INCREMENT=20573 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_goods_brands` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '品牌id',
  `name` varchar(155) DEFAULT '' COMMENT '品牌名',
  `sub_name` varchar(155) DEFAULT '' COMMENT '品牌副标题',
  `desc` varchar(255) DEFAULT '' COMMENT '品牌描述',
  `icon` varchar(155) DEFAULT '' COMMENT 'icon图标',
  `big_pic` varchar(155) DEFAULT '' COMMENT '大图',
  `sort` tinyint DEFAULT '0' COMMENT '排序 0-100 值越大越靠前',
  `is_recommend` tinyint DEFAULT '2' COMMENT '是否推荐 1:是 2:否',
  `status` tinyint DEFAULT '1' COMMENT '是否显示 1:显示 2:不显示',
  `seo_title` varchar(155) DEFAULT '' COMMENT 'seo标题',
  `seo_desc` varchar(255) DEFAULT '' COMMENT 'seo描述',
  `seo_keywords` varchar(255) DEFAULT '' COMMENT 'seo关键词',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `language` varchar(20) NOT NULL,
  `amount` int unsigned NOT NULL,
  `enname` varchar(255) NOT NULL,
  `code` varchar(10) NOT NULL COMMENT '首字母',
  `isz` int NOT NULL COMMENT '是否为真实品牌',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=540 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商品品牌表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_goods_card` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `goods_id` int DEFAULT '0' COMMENT '商品id',
  `card_no` varchar(155) DEFAULT '' COMMENT '卡号',
  `card_secret` varchar(155) DEFAULT '' COMMENT '卡密',
  `status` tinyint DEFAULT '1' COMMENT '1:激活 2:已使用',
  `order_id` int DEFAULT '0' COMMENT '关联的订单id',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_card` (`goods_id`,`status`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='卡密商品';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_goods_cate` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '分类id',
  `pid` int DEFAULT '0' COMMENT '父级id',
  `level` tinyint DEFAULT '1' COMMENT '分类层级',
  `path` varchar(255) NOT NULL,
  `name` varchar(155) DEFAULT '' COMMENT '分类名',
  `sub_name` varchar(155) DEFAULT '' COMMENT '分类副标题',
  `desc` varchar(255) DEFAULT '' COMMENT '分类描述',
  `icon` varchar(155) DEFAULT '' COMMENT 'icon图标',
  `big_pic` varchar(155) DEFAULT '' COMMENT '大图',
  `sort` tinyint DEFAULT '0' COMMENT '排序 0-100 值越大越靠前',
  `is_recommend` tinyint DEFAULT '2' COMMENT '是否推荐 1:是 2:否',
  `status` tinyint DEFAULT '1' COMMENT '是否显示 1:显示 2:不显示',
  `seo_title` varchar(155) DEFAULT '' COMMENT 'seo标题',
  `seo_desc` varchar(255) DEFAULT '' COMMENT 'seo描述',
  `seo_keywords` varchar(255) DEFAULT '' COMMENT 'seo关键词',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `language` varchar(20) NOT NULL,
  `amount` int unsigned NOT NULL COMMENT '普通产品数',
  `enname` varchar(255) DEFAULT NULL,
  `goods_pic_show` tinyint NOT NULL DEFAULT '1' COMMENT '是否显示分类图片[0否1是]',
  `bmount` int NOT NULL COMMENT '品牌产品数',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_level` (`level`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=373 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商品分类表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_goods_cate_relation` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '分类id',
  `goods_id` int DEFAULT '0' COMMENT '关联的商品id',
  `cate_id` int DEFAULT '0' COMMENT '关联的分类id',
  `cate_pid` int DEFAULT '0' COMMENT '分类的父级id',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `seller_id` int NOT NULL COMMENT '店铺Id',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `goods_id` (`goods_id`),
  KEY `cate_id` (`cate_id`),
  KEY `cate_pid` (`cate_pid`),
  KEY `idx_goods_cate` (`goods_id`,`cate_id`),
  KEY `idx_cate_goods` (`cate_id`,`goods_id`)
) ENGINE=InnoDB AUTO_INCREMENT=26783 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商品分类关联表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_goods_ensure` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '关联商户',
  `name` varchar(155) DEFAULT '' COMMENT '保障标题',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='保障服务';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_goods_rule_items` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '规格项id',
  `rule_tpl_id` int NOT NULL COMMENT '规格模板id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `title` varchar(100) NOT NULL COMMENT '规格名称',
  `sort_order` int DEFAULT '0' COMMENT '排序序号',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_rule_tpl_id` (`rule_tpl_id`),
  KEY `idx_seller_id` (`seller_id`)
) ENGINE=InnoDB AUTO_INCREMENT=562 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商品规格项表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_goods_rule_tpl` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '商品规格模板id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `name` varchar(55) DEFAULT '' COMMENT '规则名',
  `cid` int NOT NULL COMMENT '绑定类目ID数组',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `pid` int DEFAULT NULL COMMENT '上级id',
  PRIMARY KEY (`id`),
  KEY `cid` (`cid`)
) ENGINE=InnoDB AUTO_INCREMENT=119 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商品规格模板主表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_goods_rule_value` (
  `id` int NOT NULL AUTO_INCREMENT,
  `goods_id` int NOT NULL COMMENT '商品ID',
  `seller_id` int DEFAULT '0' COMMENT '商户ID',
  `category_id` int NOT NULL COMMENT '类目ID',
  `brand_id` int DEFAULT NULL COMMENT '品牌ID',
  `tpl_id` int NOT NULL COMMENT '使用的模板ID',
  `item_id` int NOT NULL COMMENT '单项ID',
  `val_id` int NOT NULL COMMENT '属性ID',
  `val_name` varchar(255) NOT NULL COMMENT '属性内容',
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_seller` (`seller_id`),
  KEY `idx_brand` (`brand_id`),
  KEY `goods_id` (`goods_id`),
  KEY `category_id` (`category_id`),
  KEY `brand_id` (`brand_id`),
  KEY `tpl_id` (`tpl_id`),
  KEY `item_id` (`item_id`),
  KEY `val_id` (`val_id`),
  KEY `idx_goods_item` (`goods_id`,`item_id`)
) ENGINE=InnoDB AUTO_INCREMENT=50031 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商品规格主表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_goods_rule_values` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '规格值id',
  `rule_item_id` int NOT NULL COMMENT '规格项id',
  `rule_tpl_id` int NOT NULL COMMENT '规格模板id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `value` varchar(100) NOT NULL COMMENT '规格值',
  `sort_order` int DEFAULT '0' COMMENT '排序序号',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_rule_item_id` (`rule_item_id`),
  KEY `idx_rule_tpl_id` (`rule_tpl_id`),
  KEY `idx_seller_id` (`seller_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2691 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商品规格值表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_hot_brand` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `name` varchar(155) NOT NULL DEFAULT '' COMMENT '公司名（品牌名）',
  `code` char(1) NOT NULL DEFAULT '#' COMMENT '首字母 A-Z；数字/中文为 #',
  `summary` text COMMENT '公司简介',
  `business_performance` varchar(32) NOT NULL DEFAULT '' COMMENT '经营状态（Excel：经营状态）',
  `legal_representative` varchar(64) NOT NULL DEFAULT '' COMMENT '法定代表人（Excel：法定代表人）',
  `registered_capital` varchar(32) NOT NULL DEFAULT '' COMMENT '注册资本（Excel：注册资本）',
  `establishment_date` varchar(16) NOT NULL DEFAULT '' COMMENT '成立日期（Excel：成立日期，保留原始字符串）',
  `province` varchar(32) NOT NULL DEFAULT '' COMMENT '所属省份（Excel：所属省份）',
  `city` varchar(32) NOT NULL DEFAULT '' COMMENT '所属城市（Excel：所属城市）',
  `county` varchar(32) NOT NULL DEFAULT '' COMMENT '所属区县（Excel：所属区县）',
  `phone` varchar(64) NOT NULL DEFAULT '' COMMENT '更多电话（Excel：更多电话）',
  `email` varchar(2000) NOT NULL DEFAULT '' COMMENT '更多邮箱（Excel：更多邮箱，多值分隔）',
  `unified_social_credit_code` varchar(32) NOT NULL DEFAULT '' COMMENT '统一社会信用代码（Excel：统一社会信用代码）',
  `taxpayer_identification_number` varchar(32) NOT NULL DEFAULT '' COMMENT '纳税人识别号（Excel：纳税人识别号）',
  `business_registration_number` varchar(32) NOT NULL DEFAULT '' COMMENT '工商注册号（Excel：工商注册号）',
  `type_of_business` varchar(64) NOT NULL DEFAULT '' COMMENT '企业类型（Excel：企业类型）',
  `industry` varchar(64) NOT NULL DEFAULT '' COMMENT '所属行业（Excel：所属行业）',
  `registered_address` varchar(255) NOT NULL DEFAULT '' COMMENT '注册地址（Excel：注册地址）',
  `business_scope` text COMMENT '经营范围（Excel：经营范围）',
  `link` varchar(512) NOT NULL DEFAULT '' COMMENT '公司链接（外链，点击直达）',
  `logo` varchar(512) NOT NULL DEFAULT '' COMMENT '品牌 logo（/storage/hot_brands_logo/xxx，URL 编码）',
  `source` tinyint NOT NULL DEFAULT '1' COMMENT '来源 1=DigiKey 2=华秋',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序，值越大越靠前（热门推荐取前 12）',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1 显示 2 隐藏',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_name` (`name`),
  KEY `idx_code` (`code`),
  KEY `idx_sort` (`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=27760 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='热销品牌（独立于商品品牌）';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_hot_search` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `word` varchar(255) DEFAULT '' COMMENT '热搜词',
  `sort` int DEFAULT '0' COMMENT '排序值',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `url` varchar(255) DEFAULT NULL COMMENT '链接',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='热搜词';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_import_task` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `import_id` varchar(32) NOT NULL COMMENT '导入任务唯一ID',
  `user_id` int NOT NULL DEFAULT '0' COMMENT '操作人ID',
  `task_name` varchar(100) NOT NULL DEFAULT '' COMMENT '任务名称',
  `total_count` int NOT NULL DEFAULT '0' COMMENT '总记录数',
  `success_count` int NOT NULL DEFAULT '0' COMMENT '成功数',
  `failed_count` int NOT NULL DEFAULT '0' COMMENT '失败数',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '0待处理 1处理中 2已完成 3已失败',
  `pending_files` json DEFAULT NULL COMMENT '待上传文件列表',
  `failed_files` json DEFAULT NULL COMMENT '失败文件列表',
  `created_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `delete_time` int DEFAULT NULL COMMENT '删除时间',
  `created_count` int DEFAULT NULL COMMENT '新增数量',
  `updated_count` int DEFAULT NULL COMMENT '更新数量',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_import_id` (`import_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=511 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='导入任务表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_import_task_file` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `task_id` int NOT NULL COMMENT '关联任务ID',
  `import_id` varchar(32) NOT NULL COMMENT '导入任务唯一ID',
  `goods_id` int NOT NULL COMMENT '商品ID',
  `sku` varchar(50) NOT NULL DEFAULT '' COMMENT '商品SKU',
  `field_name` varchar(30) NOT NULL COMMENT '字段名(logoimg/epdf等)',
  `original_url` varchar(500) NOT NULL DEFAULT '' COMMENT '原始URL',
  `file_path` varchar(255) NOT NULL DEFAULT '' COMMENT '服务器存储路径',
  `file_url` varchar(500) NOT NULL DEFAULT '' COMMENT '完整访问URL',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '0待上传 1上传中 2已完成 3已失败',
  `is_required` tinyint NOT NULL DEFAULT '0' COMMENT '是否必传',
  `created_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_task_id` (`task_id`),
  KEY `idx_import_id` (`import_id`),
  KEY `idx_goods_id` (`goods_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='导入文件关联表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_integral_activity` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `goods_id` int DEFAULT '0' COMMENT '商品id',
  `cate_id` int NOT NULL COMMENT '分类id',
  `goods_rule` tinyint DEFAULT '1' COMMENT '商品规格 1:单规格 2:多规格',
  `name` varchar(155) DEFAULT NULL COMMENT '商品名称',
  `integral` int DEFAULT '0' COMMENT '所需积分',
  `price` decimal(10,2) DEFAULT '0.00' COMMENT '所需金额',
  `image` varchar(255) DEFAULT '' COMMENT '商品图片',
  `sales` int DEFAULT '0' COMMENT '销量',
  `stock` int DEFAULT '0' COMMENT '累计库存',
  `once_buy_limit` int DEFAULT '5' COMMENT '单次购买限制',
  `integral_goods_rule` text COMMENT '积分商品规格',
  `is_show` tinyint DEFAULT '1' COMMENT '是否上架 1:上架 2:下架 3:已关闭',
  `reason` varchar(255) DEFAULT '' COMMENT '拒绝原因',
  `check_status` tinyint DEFAULT '2' COMMENT '审核状态 1:待审核 2:审核成功 3:审核失败',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `desctxt` text COMMENT '描述',
  `sdesc` varchar(255) DEFAULT NULL COMMENT '简描',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_show` (`is_show`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='积分商品';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_integral_activity_goods` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户的id',
  `activity_id` int DEFAULT '0' COMMENT '积分活动id',
  `sku` varchar(191) DEFAULT '' COMMENT '活动商品规格',
  `goods_id` int DEFAULT '0' COMMENT '商品id',
  `image` varchar(255) DEFAULT '' COMMENT '规格图片',
  `goods_price` decimal(10,2) DEFAULT '0.00' COMMENT '商品价格',
  `integral` int DEFAULT '0' COMMENT '所需积分',
  `price` decimal(10,2) DEFAULT '0.00' COMMENT '所需金额',
  `stock` int DEFAULT '0' COMMENT '库存',
  `sales` int unsigned DEFAULT '0' COMMENT '销量',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_sku` (`activity_id`,`sku`) USING BTREE COMMENT '商品查询'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='积分活动商品';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_integral_order` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '关联的商户id',
  `order_no` varchar(32) DEFAULT '' COMMENT '订单号',
  `pay_order_no` varchar(32) DEFAULT '' COMMENT '支付单号',
  `user_id` int DEFAULT '0' COMMENT '下单用户id',
  `username` varchar(155) DEFAULT '' COMMENT '下单用户名',
  `activity_id` int DEFAULT '0' COMMENT '积分活动id',
  `activity_goods_id` int DEFAULT '0' COMMENT '积分商品id',
  `integral` int DEFAULT '0' COMMENT '所需积分',
  `price` decimal(10,2) DEFAULT NULL COMMENT '所需金额',
  `num` int DEFAULT '0' COMMENT '购买数量',
  `pay_way` tinyint DEFAULT '0' COMMENT '支付方式 1:微信 2:支付宝 3:余额',
  `pay_time` datetime DEFAULT NULL COMMENT '支付时间',
  `pay_status` tinyint DEFAULT '1' COMMENT '支付状态 1:待支付 2:已支付 3:已退款 4:部分退款 5:部分支付 6:支付异常',
  `status` tinyint DEFAULT '1' COMMENT '订单状态 1:待确认 2:待支付 3:待发货 4:待收货 5:部分发货 6:交易完成 7:已取消 8:已关闭 9:库存不足',
  `delivery_time` datetime DEFAULT NULL COMMENT '发货时间',
  `received_time` datetime DEFAULT NULL COMMENT '收货时间',
  `close_time` datetime DEFAULT NULL COMMENT '关闭时间',
  `remark` varchar(255) DEFAULT '' COMMENT '下单备注',
  `return_msg` varchar(5000) DEFAULT '' COMMENT '第三方返回信息',
  `third_code` varchar(64) DEFAULT '' COMMENT '第三方支付订单号',
  `address_id` int DEFAULT '0' COMMENT '地址id',
  `address_info` text COMMENT '地址详情',
  `delivery_name` varchar(55) DEFAULT '' COMMENT '快递名称',
  `delivery_code` varchar(55) DEFAULT '' COMMENT '快递名称',
  `delivery_no` varchar(55) DEFAULT '' COMMENT '快递单号',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user` (`user_id`,`status`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='积分兑换订单';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_integral_order_express` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '关联的商户id',
  `order_id` int DEFAULT '0' COMMENT '订单id',
  `type` tinyint DEFAULT '1' COMMENT '类型1:发货物流 2:退货物流',
  `end_flag` tinyint DEFAULT '2' COMMENT '是否完成 1:是 2:否',
  `express` longtext COMMENT '物流信息',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_order_id` (`order_id`) USING BTREE,
  KEY `idx_search` (`order_id`,`type`,`end_flag`,`update_time`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='积分订单物流表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_integral_sign` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `user_id` int DEFAULT '0' COMMENT '签到用户id',
  `days` int DEFAULT '0' COMMENT '累计签到时长',
  `sign_start_date` date DEFAULT NULL COMMENT '本轮开启日期',
  `sign_end_date` date DEFAULT NULL COMMENT '本轮结束日期',
  `last_sign_date` date DEFAULT NULL COMMENT '最后一次签到日期',
  `has_sign_days` varchar(255) DEFAULT '' COMMENT '已签到的日期',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user` (`user_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='积分签到表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_integral_sign_log` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `user_id` int DEFAULT '0' COMMENT '签到用户id',
  `username` varchar(155) DEFAULT '' COMMENT '签到用户',
  `integral` int DEFAULT '0' COMMENT '奖励的积分',
  `type` tinyint DEFAULT '1' COMMENT '奖励类型 1:普通 2:额外',
  `create_time` datetime DEFAULT NULL COMMENT '创建日期',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user` (`user_id`,`create_time`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='积分签到日志';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_invoice` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL,
  `type` int NOT NULL COMMENT '发票类型',
  `vtype` int NOT NULL COMMENT '普通发票类型',
  `taitou` varchar(255) NOT NULL COMMENT '发票抬头',
  `code` varchar(255) NOT NULL COMMENT '统一社会信用代码',
  `address` varchar(255) NOT NULL COMMENT '公司注册地址',
  `tel` varchar(40) NOT NULL COMMENT '公司电话',
  `bank` varchar(100) NOT NULL COMMENT '开户银行',
  `bankno` varchar(100) NOT NULL COMMENT '开户银行账号',
  `email` varchar(100) NOT NULL COMMENT '邮箱',
  `ctime` varchar(100) NOT NULL COMMENT '添加时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='发票';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_journal` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `sid` int NOT NULL COMMENT '店铺Id',
  `name` varchar(255) NOT NULL COMMENT '期刊名',
  `cate_id` varchar(100) NOT NULL COMMENT '分类',
  `desc1` varchar(255) NOT NULL COMMENT '描述',
  `pic` varchar(255) NOT NULL COMMENT '封面图',
  `address` text NOT NULL COMMENT '图片地址',
  `create_time` varchar(50) NOT NULL COMMENT '上传时间',
  `update_time` varchar(50) NOT NULL COMMENT '更新时间',
  `seller_id` int NOT NULL COMMENT '店铺ID',
  `seo_title` varchar(255) NOT NULL COMMENT 'SEO标题',
  `seo_desc` varchar(255) NOT NULL COMMENT 'SEO描述',
  `seo_keywords` varchar(255) NOT NULL COMMENT 'SEO关键字',
  `ord` int NOT NULL COMMENT '排行',
  `is_recommend` int NOT NULL COMMENT '是否推荐',
  `status` int NOT NULL COMMENT '是否显示',
  `isU` int DEFAULT NULL COMMENT '是否生成缩略图',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=205 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='期刊';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_journal_cate` (
  `id` int NOT NULL AUTO_INCREMENT,
  `pid` int NOT NULL,
  `name` varchar(255) NOT NULL,
  `seo_title` varchar(255) NOT NULL,
  `seo_key` varchar(255) NOT NULL,
  `seo_desc` varchar(255) NOT NULL,
  `status` int NOT NULL,
  `sort` int NOT NULL,
  `create_time` varchar(255) NOT NULL,
  `level` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_negotiation_item` (
  `id` int NOT NULL AUTO_INCREMENT,
  `negotiation_id` int NOT NULL COMMENT '议价ID',
  `product_id` int NOT NULL COMMENT '产品ID',
  `status` varchar(20) DEFAULT 'pending' COMMENT '状态',
  PRIMARY KEY (`id`),
  KEY `idx_negotiation` (`negotiation_id`),
  KEY `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='议价项目表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_order` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '订单id',
  `original_id` int DEFAULT '0' COMMENT '原始订单id',
  `pid` int DEFAULT '0' COMMENT '拆单前父订单id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `type` tinyint DEFAULT '1' COMMENT '订单类型 1:普通订单 2:拼团订单 3:秒杀订单 4:砍价订单',
  `order_no` varchar(32) DEFAULT '' COMMENT '订单号',
  `pay_order_no` varchar(32) DEFAULT '' COMMENT '支付订单号',
  `user_id` int DEFAULT '0' COMMENT '下单用户',
  `total_num` int DEFAULT '0' COMMENT '订单商品数量',
  `postage` decimal(10,2) DEFAULT '0.00' COMMENT '邮费',
  `order_price` decimal(10,2) DEFAULT '0.00' COMMENT '订单总金额',
  `pay_way` tinyint DEFAULT '1' COMMENT '支付方式 1:微信 2:支付宝 3:余额',
  `pay_price` decimal(10,2) DEFAULT '0.00' COMMENT '实际支付金额',
  `pay_postage` decimal(10,2) DEFAULT '0.00' COMMENT '实际支付邮费',
  `freight_snapshot` json DEFAULT NULL COMMENT '运费计算快照（v1）',
  `vip_discount` decimal(10,2) DEFAULT '0.00' COMMENT '会员优惠',
  `coupon_amount` decimal(10,2) DEFAULT '0.00' COMMENT '优惠券累计抵扣金额',
  `platform_coupon_amount` decimal(10,2) DEFAULT '0.00' COMMENT '平台优惠券抵扣金额',
  `integral_discount` decimal(10,2) DEFAULT '0.00' COMMENT '积分抵扣金额',
  `pay_status` tinyint DEFAULT '1' COMMENT '支付状态 1:待支付 2:已支付 3:已退款 4:部分退款 5:部分支付 6:支付异常',
  `pay_time` datetime DEFAULT NULL COMMENT '支付时间',
  `delivery_time` datetime DEFAULT NULL COMMENT '发货时间',
  `cancel_time` datetime DEFAULT NULL COMMENT '取消时间',
  `received_time` datetime DEFAULT NULL COMMENT '收货时间',
  `close_time` datetime DEFAULT NULL COMMENT '关闭时间',
  `status` tinyint DEFAULT '1' COMMENT '订单状态 1:待确认 2:待支付 3:待发货 4:待收货 5:部分发货 6:交易完成 7:已取消 8:已关闭 9:库存不足',
  `source` varchar(15) DEFAULT 'PC' COMMENT '订单来源',
  `refund_status` tinyint DEFAULT '1' COMMENT '退款状态 1:未退款 2:审批中 3:不可退款',
  `refunded_price` decimal(10,2) DEFAULT '0.00' COMMENT '已退款金额',
  `refunded_num` int DEFAULT '0' COMMENT '已退款数量',
  `return_msg` varchar(5000) DEFAULT '' COMMENT '第三方返回信息',
  `third_code` varchar(64) DEFAULT '' COMMENT '第三方支付订单号',
  `delivery_name` varchar(55) DEFAULT '' COMMENT '快递名称',
  `delivery_code` varchar(55) DEFAULT '' COMMENT '快递编号',
  `delivery_no` varchar(55) DEFAULT '' COMMENT '快递单号',
  `user_comments` tinyint DEFAULT '1' COMMENT '用户是否评价 1:未评价 2:已评价',
  `remark` varchar(255) DEFAULT '' COMMENT '用户备注',
  `is_del` tinyint DEFAULT '1' COMMENT '后台是否删除 1:正常 2:删除',
  `user_del` tinyint DEFAULT '1' COMMENT '用户是否删除 1:正常 2:删除',
  `experience` int DEFAULT '0' COMMENT '赠送的经验值',
  `integral` int DEFAULT '0' COMMENT '赠送的积分',
  `groupon_status` tinyint DEFAULT '1' COMMENT '拼团状态 1:拼团中 2:成团 3:取消 4:超时关闭',
  `settle_amount` decimal(10,2) DEFAULT '0.00' COMMENT '结算金额',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `ctype` int DEFAULT NULL COMMENT '是否为供应产品',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `idx_order_no` (`order_no`) USING BTREE,
  KEY `idx_pay_status` (`pay_status`) USING BTREE,
  KEY `idx_user_id` (`user_id`) USING BTREE,
  KEY `idx_type` (`type`) USING BTREE,
  KEY `idx_pay_no` (`pay_order_no`) USING BTREE,
  KEY `idx_census` (`pay_status`,`create_time`) USING BTREE,
  KEY `idx_status` (`status`,`delivery_time`,`user_id`,`user_comments`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=169 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='订单主表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_order_address` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '地址id',
  `order_id` int DEFAULT '0' COMMENT '订单id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `user_id` int DEFAULT '0' COMMENT '下单人id',
  `address_id` int DEFAULT '0' COMMENT '管理的地址id',
  `user_name` varchar(55) DEFAULT '' COMMENT '收货人',
  `phone` varchar(11) DEFAULT '' COMMENT '手机号',
  `province` varchar(64) DEFAULT '' COMMENT '收件省份',
  `city` varchar(64) DEFAULT '' COMMENT '收件城市',
  `county` varchar(64) DEFAULT '' COMMENT '收货人所在区',
  `detail` varchar(255) DEFAULT '' COMMENT '收货人详细地址',
  `post_code` int DEFAULT '0' COMMENT '邮编',
  `longitude` varchar(16) DEFAULT '0' COMMENT '经度',
  `latitude` varchar(16) DEFAULT '0' COMMENT '纬度',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_order` (`order_id`,`user_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=169 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户订单收件地址';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_order_comment` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户的id',
  `order_id` int DEFAULT '0' COMMENT '订单id',
  `order_detail_id` int DEFAULT '0' COMMENT '商品详情id',
  `goods_id` int DEFAULT '0' COMMENT '关联的产品的id',
  `goods_name` varchar(155) DEFAULT '' COMMENT '评论的商品名',
  `type` tinyint DEFAULT '1' COMMENT '类型 1:好评 2:中评 3:差评',
  `desc_match` tinyint DEFAULT '5' COMMENT '描述是否相符 1~5',
  `seller_service` tinyint DEFAULT '5' COMMENT '卖家服务 1~5',
  `express_service` tinyint DEFAULT '5' COMMENT '物流服务 1~5',
  `sku` varchar(190) DEFAULT '' COMMENT 'sku',
  `content` text COMMENT '评价内容',
  `pictures` varchar(255) DEFAULT '' COMMENT '评价图',
  `user_id` int DEFAULT '0' COMMENT '评价人id',
  `user_name` varchar(155) DEFAULT '' COMMENT '评价人名',
  `user_avatar` varchar(155) DEFAULT '' COMMENT '评论人头像',
  `create_time` datetime DEFAULT NULL COMMENT '评价时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user` (`user_id`) USING BTREE,
  KEY `idx_order_id` (`order_id`) USING BTREE,
  KEY `idx_type` (`type`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='订单评价';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_order_detail` (
  `id` int NOT NULL AUTO_INCREMENT,
  `old_id` int DEFAULT '0' COMMENT '重新关联前id',
  `order_id` int unsigned DEFAULT '0' COMMENT '订单id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `goods_id` int unsigned DEFAULT '0' COMMENT '商品id',
  `goods_name` varchar(155) DEFAULT '' COMMENT '商品名称',
  `price` decimal(10,2) DEFAULT '0.00' COMMENT '单价',
  `logo` varchar(155) DEFAULT '' COMMENT '商品图片',
  `rule_id` int DEFAULT '0' COMMENT '规格id',
  `rule` varchar(128) DEFAULT '' COMMENT '规格',
  `cart_num` int DEFAULT '0' COMMENT '数量',
  `coupon_amount` decimal(10,2) DEFAULT '0.00' COMMENT '均摊优惠券金额',
  `platform_coupon_amount` decimal(10,2) DEFAULT '0.00' COMMENT '均摊的平台优惠券金额',
  `vip_discount` decimal(10,2) DEFAULT '0.00' COMMENT '均摊的会员优惠',
  `integral_discount` decimal(10,2) DEFAULT '0.00' COMMENT '积分抵扣金额',
  `refunded_flag` tinyint DEFAULT '1' COMMENT '退款状态 1:未退款 2:已退款',
  `refunded_price` decimal(10,2) DEFAULT '0.00' COMMENT '已退款金额',
  `refunded_num` int DEFAULT '0' COMMENT '已退款数量',
  `user_comments` tinyint DEFAULT '1' COMMENT '用户是否评价 1:未评价 2:已评价',
  `user_comments_time` datetime DEFAULT NULL COMMENT '评价时间',
  `merchant_comments` tinyint DEFAULT '1' COMMENT '商户是否评价 1:未评价 2:已评价',
  `merchant_comments_time` datetime DEFAULT NULL COMMENT '商户评价时间',
  `settle_amount` decimal(10,2) DEFAULT '0.00' COMMENT '结算金额',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_goods` (`goods_id`) USING BTREE,
  KEY `idx_order` (`order_id`,`refunded_flag`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=171 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='订单购物详情表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_order_express` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `order_id` int DEFAULT '0' COMMENT '订单id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `type` tinyint DEFAULT '1' COMMENT '类型1:发货物流 2:退货物流',
  `end_flag` tinyint DEFAULT '2' COMMENT '是否完成 1:是 2:否',
  `express` longtext COMMENT '物流信息',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_order_id` (`order_id`) USING BTREE,
  KEY `idx_search` (`order_id`,`type`,`end_flag`,`update_time`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='订单物流表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_order_original` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `type` tinyint DEFAULT '1' COMMENT '订单类型 1:普通订单 2:拼团订单 3:秒杀订单 4:砍价订单',
  `user_id` int DEFAULT '0' COMMENT '下单用户id',
  `order_no` varchar(32) DEFAULT '' COMMENT '订单号',
  `pay_order_no` varchar(32) DEFAULT '' COMMENT '支付单号',
  `order_price` decimal(10,2) DEFAULT '0.00' COMMENT '订单金额',
  `pay_way` tinyint DEFAULT '1' COMMENT '支付方式 1:微信 2:支付宝 3:余额',
  `pay_price` decimal(10,2) DEFAULT '0.00' COMMENT '实际支付金额',
  `pay_status` tinyint DEFAULT '1' COMMENT '支付状态 1:待支付 2:已支付',
  `total_discount` decimal(10,2) DEFAULT '0.00' COMMENT '累计抵扣',
  `platform_coupon_discount` decimal(10,2) DEFAULT '0.00' COMMENT '平台优惠券抵扣',
  `has_vip` tinyint DEFAULT '2' COMMENT '是否拥有超级vip 1:有 2:没有',
  `total_vip_discount` decimal(10,2) DEFAULT '0.00' COMMENT '普通vip的抵扣金额',
  `total_svip_discount` decimal(10,2) DEFAULT '0.00' COMMENT 'svip抵扣金额',
  `total_integral_discount` decimal(10,2) DEFAULT '0.00' COMMENT '积分抵扣金额',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_status` (`user_id`,`pay_status`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=166 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='原始聚合订单';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_order_overdue` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL COMMENT '订单id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户的id',
  `type` tinyint DEFAULT '1' COMMENT '订单类型 1:普通订单 2:拼团订单 3:秒杀订单 4:砍价订单 5:余额充值订单 6:积分支付订单',
  `overdue_time` datetime DEFAULT NULL COMMENT '过期时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_order` (`order_id`),
  KEY `idx_order` (`order_id`,`type`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='订单过期快检表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_order_pay_log` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '日志id',
  `order_id` int DEFAULT '0' COMMENT '订单id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `pay_way` tinyint DEFAULT '1' COMMENT '1:微信 2:支付宝',
  `pay_order_no` varchar(64) DEFAULT '' COMMENT '支付订单号',
  `status` tinyint DEFAULT '1' COMMENT '支付状态 1:待支付 2:已支付 3:已退款 4:部分退款 5:部分支付 6:支付异常 7:重新支付',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_order_id` (`order_id`) USING BTREE,
  KEY `idx_status` (`status`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=196 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='订单支付记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_order_refund` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `order_id` int DEFAULT '0' COMMENT '订单表ID',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `order_type` tinyint DEFAULT '1' COMMENT '订单类型 1:普通订单 2:拼团订单 3:秒杀订单 4:砍价订单',
  `order_no` varchar(32) DEFAULT '' COMMENT '订单号',
  `refund_order_no` varchar(32) DEFAULT '' COMMENT '退款订单号',
  `user_id` int DEFAULT '0' COMMENT '用户UID',
  `user_name` varchar(155) DEFAULT '' COMMENT '用户名',
  `step` tinyint DEFAULT '2' COMMENT '步骤号',
  `refund_type` tinyint DEFAULT '1' COMMENT '退款申请类型 1:仅退款 2:退货退款',
  `refund_way` tinyint DEFAULT '1' COMMENT '退款方式 1:整单退 2:退部分',
  `refund_num` int DEFAULT '0' COMMENT '退款件数',
  `refund_price` decimal(8,2) DEFAULT '0.00' COMMENT '申请退款金额',
  `refunded_price` decimal(8,2) DEFAULT '0.00' COMMENT '已退款金额',
  `refund_integral` int DEFAULT '0' COMMENT '退款返还积分',
  `refund_phone` varchar(32) DEFAULT '' COMMENT '退款电话',
  `refund_express` varchar(100) DEFAULT '' COMMENT '退货快递单号',
  `refund_express_name` varchar(255) DEFAULT '' COMMENT '退货快递名称',
  `apply_refund_reason` varchar(255) DEFAULT '' COMMENT '申请退款原因',
  `refund_img` text COMMENT '退款图片',
  `unrefund_reason` varchar(255) DEFAULT '' COMMENT '不同意退款的原因',
  `remark` varchar(255) DEFAULT '' COMMENT '备注',
  `refunded_time` datetime DEFAULT NULL COMMENT '处理时间',
  `apply_refund_data` varchar(1000) DEFAULT '' COMMENT '退款商品信息',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:待审批 2:通过 3:拒绝 4:取消',
  `third_return_msg` text COMMENT '第三方支付返回信息',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user` (`user_id`,`order_id`,`status`) USING BTREE,
  KEY `idx_user_ordere` (`order_id`,`user_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='订单退款表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_order_status_change` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '自增id',
  `order_id` int unsigned DEFAULT '0' COMMENT '订单id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `original_status` int DEFAULT '0' COMMENT '原始状态',
  `new_status` int DEFAULT '0' COMMENT '最新状态',
  `msg` text COMMENT '操作描述',
  `operator_id` int unsigned DEFAULT '0' COMMENT '创建-用户id',
  `operator_name` varchar(60) DEFAULT '' COMMENT '创建人-姓名',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `order_id` (`order_id`) USING BTREE,
  KEY `original_status` (`original_status`) USING BTREE,
  KEY `new_status` (`new_status`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=295 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='订单状态历史纪录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_partner` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '品牌id',
  `type` int NOT NULL COMMENT '品牌合作伙伴',
  `name` varchar(50) NOT NULL,
  `pic` varchar(200) NOT NULL,
  `url` varchar(200) NOT NULL,
  `status` int NOT NULL,
  `sort` int NOT NULL,
  `ctime` varchar(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=113 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='品牌和合作伙伴表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_plugins` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(55) DEFAULT '' COMMENT '插件标识',
  `title` varchar(155) DEFAULT '' COMMENT '插件名称',
  `icon` varchar(155) DEFAULT '' COMMENT '插件图标',
  `description` varchar(255) DEFAULT NULL COMMENT '插件描述',
  `author` varchar(55) DEFAULT '' COMMENT '插件作者',
  `home_page` varchar(155) DEFAULT '' COMMENT '插件主页',
  `version` varchar(55) DEFAULT '' COMMENT '插件版本',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:待安装  2:已安装',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='系统插件列表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_poster` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `sid` int NOT NULL COMMENT '店铺Id',
  `name` varchar(255) NOT NULL COMMENT '海报名',
  `cate_id` int NOT NULL COMMENT '分类',
  `desc1` varchar(255) NOT NULL COMMENT '描述',
  `address` text,
  `pic` varchar(255) NOT NULL COMMENT '封面图',
  `sha1` varchar(100) NOT NULL COMMENT '编码',
  `create_time` varchar(50) NOT NULL COMMENT '上传时间',
  `update_time` varchar(50) NOT NULL COMMENT '更新时间',
  `seller_id` int NOT NULL COMMENT '店铺ID',
  `seo_title` varchar(255) NOT NULL COMMENT 'SEO标题',
  `seo_desc` varchar(255) NOT NULL COMMENT 'SEO描述',
  `seo_keywords` varchar(255) NOT NULL COMMENT 'SEO关键字',
  `ord` int NOT NULL COMMENT '排行',
  `is_recommend` int NOT NULL COMMENT '是否推荐',
  `note` varchar(255) NOT NULL COMMENT '备注',
  `status` int NOT NULL COMMENT '是否显示',
  `type` int NOT NULL COMMENT '生成类型',
  `rel_id` int NOT NULL DEFAULT '0',
  `page` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='海报';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_purchase` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '求购ID',
  `uid` int NOT NULL COMMENT '用户ID',
  `title` varchar(255) NOT NULL COMMENT '采购标题',
  `product` text NOT NULL COMMENT '采购产品',
  `pics` text COMMENT '多图',
  `ctime` varchar(20) NOT NULL COMMENT '报价截止时间',
  `type` int NOT NULL COMMENT '采购类型0，全新。1，二手',
  `province` varchar(20) NOT NULL COMMENT '省',
  `city` varchar(20) NOT NULL COMMENT '市',
  `county` varchar(20) NOT NULL COMMENT '区',
  `fapiao` int NOT NULL COMMENT '发票类型',
  `address` varchar(100) NOT NULL COMMENT '收货地区',
  `note` text NOT NULL COMMENT '备注',
  `name` varchar(20) NOT NULL COMMENT '联系人',
  `sex` int NOT NULL COMMENT '性别',
  `tel` varchar(50) NOT NULL COMMENT '联系电话',
  `qq` varchar(50) NOT NULL COMMENT 'qq或微信',
  `wechat` varchar(50) NOT NULL COMMENT '微信',
  `creat_time` varchar(20) NOT NULL COMMENT '创建时间',
  `up_time` varchar(20) NOT NULL COMMENT '更新时间',
  `status` int NOT NULL COMMENT '状态',
  `ord` int NOT NULL COMMENT '排序',
  `ip` varchar(20) NOT NULL COMMENT 'ip属地',
  `cate_id` varchar(50) NOT NULL COMMENT '存储分类ID',
  `note1` varchar(255) NOT NULL COMMENT '审核备注',
  PRIMARY KEY (`id`),
  KEY `cate_id` (`cate_id`)
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='采购表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_quotation` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL COMMENT '用户ID',
  `qid` int NOT NULL COMMENT '报价单ID',
  `quotation_no` varchar(50) NOT NULL COMMENT '报价编号',
  `supplier_name` varchar(100) NOT NULL COMMENT '公司名称',
  `supplier_contact` varchar(50) NOT NULL COMMENT '联系人',
  `supplier_phone` varchar(20) NOT NULL COMMENT '联系电话',
  `supplier_email` varchar(100) NOT NULL COMMENT '电子邮箱',
  `customer_name` varchar(100) DEFAULT NULL COMMENT '客户名称',
  `customer_contact` varchar(50) DEFAULT NULL COMMENT '客户联系人',
  `customer_phone` varchar(20) DEFAULT NULL COMMENT '客户电话',
  `customer_address` varchar(255) DEFAULT NULL COMMENT '客户地址',
  `tax_included` tinyint DEFAULT '1' COMMENT '是否含税',
  `freight_included` tinyint DEFAULT '1' COMMENT '是否含运费',
  `payment_terms` varchar(100) DEFAULT NULL COMMENT '付款方式',
  `valid_until` date DEFAULT NULL COMMENT '有效期至',
  `delivery_days` int DEFAULT NULL COMMENT '交货周期(天)',
  `remarks` text COMMENT '补充说明',
  `total_amount` decimal(10,2) DEFAULT '0.00' COMMENT '总金额',
  `amount_in_words` varchar(255) DEFAULT NULL COMMENT '金额大写',
  `status` tinyint DEFAULT '0' COMMENT '状态(0:草稿,1:已提交)',
  `view` int NOT NULL COMMENT '是否查看',
  `created_at` datetime DEFAULT NULL COMMENT '创建时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `quotation_no` (`quotation_no`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='报价单主表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_quotation_attachment` (
  `id` int NOT NULL AUTO_INCREMENT,
  `quotation_id` int NOT NULL COMMENT '报价单ID',
  `file_name` varchar(255) NOT NULL COMMENT '文件名',
  `file_path` varchar(255) NOT NULL COMMENT '文件路径',
  `file_size` varchar(50) DEFAULT NULL COMMENT '文件大小',
  `file_type` varchar(50) DEFAULT NULL COMMENT '文件类型',
  `upload_time` datetime DEFAULT NULL COMMENT '上传时间',
  PRIMARY KEY (`id`),
  KEY `quotation_id` (`quotation_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='报价单附件表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_quotation_product` (
  `id` int NOT NULL AUTO_INCREMENT,
  `quotation_id` int NOT NULL COMMENT '报价单ID',
  `product_name` varchar(100) NOT NULL COMMENT '产品名称',
  `category_name` varchar(50) DEFAULT NULL COMMENT '产品类目',
  `unit` varchar(20) DEFAULT NULL COMMENT '单位',
  `quantity` int DEFAULT '1' COMMENT '数量',
  `unit_price` decimal(10,2) DEFAULT '0.00' COMMENT '单价',
  `amount` decimal(10,2) DEFAULT '0.00' COMMENT '金额',
  `remarks` varchar(255) DEFAULT NULL COMMENT '备注',
  `sort_order` int DEFAULT '0' COMMENT '排序',
  PRIMARY KEY (`id`),
  KEY `quotation_id` (`quotation_id`)
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='报价单产品明细表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_sample_application` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL COMMENT '申请人ID',
  `product_id` int NOT NULL COMMENT '产品ID',
  `supplier_id` int NOT NULL COMMENT '供应商ID',
  `quantity` int DEFAULT '1' COMMENT '申请数量',
  `purpose` text COMMENT '申请用途',
  `contact_info` varchar(255) DEFAULT NULL COMMENT '联系方式',
  `status` varchar(20) DEFAULT 'pending' COMMENT '状态：pending,approved,rejected,shipped,completed',
  `approval_time` datetime DEFAULT NULL COMMENT '批准时间',
  `shipping_time` datetime DEFAULT NULL COMMENT '发货时间',
  `tracking_number` varchar(100) DEFAULT NULL COMMENT '快递单号',
  `feedback` text COMMENT '用户反馈',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_supplier_id` (`supplier_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='样品申请表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_saved_products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL COMMENT '用户id',
  `product_id` int NOT NULL COMMENT '产品ID',
  `product_data` text COMMENT '产品数据JSON',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_id` (`product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=204 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='海报保存产品表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seckill_activity` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '主键id',
  `seller_id` int DEFAULT '0' COMMENT '商户的id',
  `goods_id` int DEFAULT '0' COMMENT '商品的id',
  `goods_rule` tinyint DEFAULT '1' COMMENT '商品规格 1:单规格 2:多规格',
  `pic` varchar(155) DEFAULT '' COMMENT '秒杀商品主图',
  `name` varchar(155) DEFAULT '' COMMENT '活动商品名称',
  `desc` varchar(255) DEFAULT '' COMMENT '活动描述',
  `start_time` datetime DEFAULT NULL COMMENT '活动开始时间',
  `end_time` datetime DEFAULT NULL COMMENT '活动结束时间',
  `original_price` decimal(10,2) DEFAULT '0.00' COMMENT '原价格',
  `seckill_price` decimal(10,2) DEFAULT '0.00' COMMENT '秒杀价格',
  `stock` int DEFAULT '0' COMMENT '秒杀限量库存',
  `sales` int DEFAULT '0' COMMENT '销量',
  `seckill_time_id` int DEFAULT '0' COMMENT '活动时间段id',
  `total_buy_num` int DEFAULT '1' COMMENT '累计购买数量',
  `once_buy_num` int DEFAULT '1' COMMENT '一次秒杀活动购买数量',
  `seckill_goods_rule` text COMMENT '秒杀的商品规格',
  `status` tinyint DEFAULT '1' COMMENT '活动状态 1:未开始 2:进行中 3:已结束',
  `check_status` tinyint DEFAULT '1' COMMENT '审核状态 1:待审核 2:审核通过 3:审核拒绝',
  `is_show` tinyint DEFAULT '2' COMMENT '是否上架 1:上架 2:下架 3:平台关闭',
  `reason` varchar(255) DEFAULT '' COMMENT '拒绝原因',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_status` (`status`) USING BTREE,
  KEY `idx_valid_time` (`start_time`,`end_time`) USING BTREE,
  KEY `idx_seckill_time` (`seckill_time_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='限时秒杀活动';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seckill_activity_goods` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户的id',
  `activity_id` int DEFAULT '0' COMMENT '秒杀活动id',
  `sku` varchar(191) DEFAULT '' COMMENT '活动商品规格',
  `goods_id` int DEFAULT '0' COMMENT '商品id',
  `image` varchar(255) DEFAULT '' COMMENT '规格图片',
  `goods_price` decimal(10,2) DEFAULT '0.00' COMMENT '商品价格',
  `seckill_price` decimal(10,2) DEFAULT '0.00' COMMENT '秒杀价格',
  `stock` int DEFAULT '0' COMMENT '秒杀库存',
  `sales` int unsigned DEFAULT '0' COMMENT '销量',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_sku` (`activity_id`,`sku`) USING BTREE COMMENT '商品查询'
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='活动商品';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seckill_order` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `order_id` int DEFAULT '0' COMMENT '关联的订单id',
  `seller_id` int DEFAULT '0' COMMENT '关联商户id',
  `user_id` int DEFAULT '0' COMMENT '关联的用户的id',
  `seckill_id` int DEFAULT '0' COMMENT '秒杀id',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_order` (`order_id`,`seckill_id`) USING BTREE,
  KEY `idx_check` (`user_id`,`seckill_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='秒杀订单与订单关联表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seckill_time` (
  `id` int NOT NULL AUTO_INCREMENT,
  `start_hour` int DEFAULT '0' COMMENT '开始整点',
  `continue_hour` int DEFAULT '0' COMMENT '持续时长',
  `status` tinyint DEFAULT '1' COMMENT '是否有效 1:有效 2:无效',
  `sort` tinyint DEFAULT '1' COMMENT '排序',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='秒杀时间段设置';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '商户id',
  `apply_id` int DEFAULT '0' COMMENT '申请的id',
  `cate_id` varchar(255) DEFAULT '0' COMMENT '经营类目',
  `type_id` int DEFAULT '0' COMMENT '店铺类型',
  `name` varchar(200) DEFAULT '' COMMENT '商户名称',
  `fname` varchar(100) DEFAULT NULL COMMENT '副标题',
  `web` varchar(255) NOT NULL COMMENT '网址',
  `shop_logo` varchar(155) DEFAULT '' COMMENT '店铺logo',
  `desc` text COMMENT '店铺简介',
  `contacts` varchar(55) DEFAULT '' COMMENT '联系人',
  `phone` varchar(30) DEFAULT '' COMMENT '联系人电话',
  `address` varchar(255) DEFAULT '' COMMENT '联系地址',
  `apply_type` tinyint DEFAULT '1' COMMENT '申请类型 1:个人店铺 2:公司店铺',
  `id_card_no` varchar(18) DEFAULT '' COMMENT '身份证号',
  `id_card_front` varchar(155) DEFAULT '' COMMENT '身份证正面',
  `id_card_back` varchar(155) DEFAULT '' COMMENT '身份证反面',
  `business_pic` varchar(155) DEFAULT '' COMMENT '营业执照',
  `bank_name` varchar(155) DEFAULT '' COMMENT '结算开户行',
  `bank_no` varchar(55) DEFAULT '' COMMENT '开户行账号',
  `bank_sub_name` varchar(155) DEFAULT '' COMMENT '开户行支行',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:正常 2:禁用',
  `rate` decimal(10,2) DEFAULT '0.00' COMMENT '结算费率',
  `score` decimal(10,2) DEFAULT '5.00' COMMENT '综合得分',
  `desc_match` decimal(4,1) DEFAULT '5.0' COMMENT '商品描述',
  `seller_service` decimal(4,1) DEFAULT '5.0' COMMENT '商家服务',
  `express_service` decimal(4,1) DEFAULT '5.0' COMMENT '物流服务',
  `follow_num` int DEFAULT '0' COMMENT '关注用户数',
  `settle_amount` decimal(10,2) DEFAULT '0.00' COMMENT '累计提现金额',
  `left_amount` decimal(10,2) DEFAULT '0.00' COMMENT '待提现金额',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `tel` varchar(60) NOT NULL COMMENT '电话',
  `fax` varchar(60) NOT NULL COMMENT '传真',
  `code` varchar(20) NOT NULL COMMENT '简码',
  `brand_id` varchar(255) NOT NULL COMMENT '品牌ID',
  `qq` varchar(20) NOT NULL COMMENT '客服QQ',
  `email` varchar(100) NOT NULL COMMENT '邮件',
  `cdate` varchar(30) NOT NULL COMMENT '成立日期',
  `ys` varchar(255) NOT NULL COMMENT '公司优势',
  `shop_pic` text NOT NULL COMMENT '公司图',
  `view` varchar(10) NOT NULL DEFAULT '1' COMMENT '公司魔板',
  `cate_id_name` varchar(255) NOT NULL COMMENT '快速分类',
  `brand_id_name` varchar(255) NOT NULL COMMENT '快速品牌',
  `poser_tpl` varchar(50) DEFAULT NULL COMMENT '海报模板',
  `poser_name` varchar(255) DEFAULT NULL COMMENT '	海报公司名',
  `poser_logo` varchar(255) DEFAULT NULL COMMENT '公司LOGO',
  `poser_title1` varchar(255) DEFAULT NULL COMMENT '海报小标题',
  `poser_num` int DEFAULT NULL COMMENT '海报产品数',
  `poser_lianxi1` varchar(255) DEFAULT NULL COMMENT '海报联系人1信息',
  `poser_lianxi2` varchar(255) DEFAULT NULL COMMENT '海报联系人2信息',
  `poser_wechat1` varchar(255) DEFAULT NULL COMMENT '海报联系人1微信二维码',
  `poser_wechat2` varchar(255) DEFAULT NULL COMMENT '海报联系人2微信二维码',
  `poser_shop` varchar(255) DEFAULT NULL COMMENT '店铺二维码',
  `poser_shopname` varchar(255) DEFAULT NULL COMMENT '店铺二维码名称',
  `poser_address` varchar(255) DEFAULT NULL COMMENT '公司地址',
  `poser_email` varchar(255) DEFAULT NULL COMMENT '公司邮箱',
  `poser_tel` varchar(255) DEFAULT NULL COMMENT '公司电话',
  `poser_fax` varchar(255) DEFAULT NULL COMMENT '公司传真',
  `poser_title2` varchar(255) DEFAULT NULL COMMENT '公司标题二',
  `poser_auth` varchar(255) DEFAULT NULL COMMENT '公司认证图',
  `poser_title` varchar(255) DEFAULT NULL COMMENT '海报标题',
  `isT` int DEFAULT NULL COMMENT '是否推荐',
  `spics` text COMMENT '首页轮播图',
  `honor` text COMMENT '荣誉资质',
  `open` int DEFAULT '0' COMMENT '产品是否曝光',
  `is_xn` int unsigned DEFAULT NULL COMMENT '是否为虚拟商家',
  `is_con` int unsigned DEFAULT NULL COMMENT '是否控制0半控制，1完全控制，2不控制',
  `contacts1` varchar(50) DEFAULT NULL COMMENT '联系人',
  `phone1` varchar(30) DEFAULT NULL COMMENT '电话',
  `name1` varchar(255) DEFAULT NULL COMMENT '副公司名',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=1644 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商户表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_appraise` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '商户id',
  `desc_match` decimal(10,2) DEFAULT '0.00' COMMENT '累计商品描述得分',
  `seller_service` decimal(10,2) DEFAULT '0.00' COMMENT '累计商家服务得分',
  `express_service` decimal(10,2) DEFAULT '0.00' COMMENT '累计物流服务得分',
  `order_num` int DEFAULT '0' COMMENT '累计评价订单数',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_seller` (`seller_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商户累计评价表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_cate` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '商户分类id',
  `name` varchar(155) DEFAULT '' COMMENT '商户分类名',
  `rate` decimal(10,2) DEFAULT '0.00' COMMENT '结算费率',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商户经营类目';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_edit_apply` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '商户id',
  `name` varchar(155) DEFAULT '' COMMENT '商户名',
  `logo` varchar(155) DEFAULT '' COMMENT '商户logo',
  `contacts` varchar(55) DEFAULT '' COMMENT '联系人',
  `phone` varchar(11) DEFAULT '' COMMENT '手机号',
  `address` varchar(255) DEFAULT '' COMMENT '联系地址',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:待审核 2:审核通过 3:审核拒绝',
  `remark` varchar(255) DEFAULT NULL COMMENT '审核意见',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商户信息修改申请表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_follow_user` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '商户id',
  `user_id` int DEFAULT '0' COMMENT '用户id',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_seller` (`seller_id`,`user_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户关注商户表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_goods_attr_tpl` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '属性id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户',
  `name` varchar(155) DEFAULT '' COMMENT '属性模板名',
  `value` text COMMENT '属性值',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_seller` (`seller_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商品属性模板表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_goods_cate` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '分类id',
  `pid` int DEFAULT '0' COMMENT '父级id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `level` tinyint DEFAULT '1' COMMENT '分类层级',
  `name` varchar(155) DEFAULT '' COMMENT '分类名',
  `sub_name` varchar(155) DEFAULT '' COMMENT '分类副标题',
  `desc` varchar(255) DEFAULT '' COMMENT '分类描述',
  `icon` varchar(155) DEFAULT '' COMMENT 'icon图标',
  `big_pic` varchar(155) DEFAULT '' COMMENT '大图',
  `sort` tinyint DEFAULT '0' COMMENT '排序 0-100 值越大越靠前',
  `is_recommend` tinyint DEFAULT '2' COMMENT '是否推荐 1:是 2:否',
  `status` tinyint DEFAULT '1' COMMENT '是否显示 1:显示 2:不显示',
  `seo_title` varchar(155) DEFAULT '' COMMENT 'seo标题',
  `seo_desc` varchar(255) DEFAULT '' COMMENT 'seo描述',
  `seo_keywords` varchar(255) DEFAULT '' COMMENT 'seo关键词',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_level` (`level`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商户商品分类表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_goods_cate_relation` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '分类id',
  `goods_id` int DEFAULT '0' COMMENT '关联的商品id',
  `cate_id` int DEFAULT '0' COMMENT '关联的分类id',
  `cate_pid` int DEFAULT '0' COMMENT '分类的父级id',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商品分类关联表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_join_apply` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '申请id',
  `user_id` int DEFAULT '0' COMMENT '申请人id',
  `seller_name` varchar(155) DEFAULT '' COMMENT '商户名',
  `contacts` varchar(55) DEFAULT '' COMMENT '联系人名',
  `phone` varchar(11) DEFAULT '' COMMENT '手机号',
  `cate_id` int DEFAULT '0' COMMENT '经营类目',
  `type_id` int DEFAULT '0' COMMENT '类型id',
  `apply_type` tinyint DEFAULT '1' COMMENT '经营类型 1:个人 2:企业',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:待审核 2:审核通过 3:审核拒绝 4:待打款 5:已打款',
  `id_card_front` varchar(155) DEFAULT '' COMMENT '身份证正面',
  `id_card_back` varchar(155) DEFAULT '' COMMENT '身份证反面',
  `business_pic` varchar(155) DEFAULT '' COMMENT '营业执照图片',
  `payment_pic` varchar(155) DEFAULT '' COMMENT '打款凭据',
  `remark` text COMMENT '审核意见',
  `is_del` tinyint DEFAULT '1' COMMENT '是否删除 1:正常 2:删除',
  `is_ensure` tinyint DEFAULT '2' COMMENT '是否需要保证金 1:需要 2:不需要',
  `init_account` varchar(155) DEFAULT '' COMMENT '初始化账号',
  `init_pwd` varchar(32) DEFAULT '' COMMENT '初始化密码',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商户入住申请记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `seller_id` int NOT NULL COMMENT '商户id',
  `goods_id` int NOT NULL COMMENT '产品id',
  `sku` varchar(200) NOT NULL COMMENT 'SKU',
  `type` int NOT NULL COMMENT '类型',
  `content` text NOT NULL COMMENT '操作内容',
  `ctime` varchar(100) NOT NULL COMMENT '操作时间',
  `is_new` int NOT NULL COMMENT '是否已读取',
  `update_time` varchar(100) NOT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `seller_id` (`seller_id`),
  KEY `goods_id` (`goods_id`)
) ENGINE=InnoDB AUTO_INCREMENT=221 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='商家操作记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_node` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '节点id',
  `pid` int DEFAULT '0' COMMENT '所属节点',
  `type` varchar(55) DEFAULT 'system' COMMENT '菜单类型',
  `name` varchar(155) DEFAULT '' COMMENT '节点名称',
  `path` varchar(155) DEFAULT '' COMMENT '节点路径',
  `icon` varchar(55) DEFAULT '' COMMENT '节点图标',
  `auth` varchar(155) DEFAULT '' COMMENT '权限',
  `component` varchar(155) DEFAULT '' COMMENT '组件地址',
  `is_menu` tinyint DEFAULT '1' COMMENT '是否是菜单项 1 不是 2 是',
  `hidden` tinyint DEFAULT '1' COMMENT '是否隐藏 1:隐藏 2:不隐藏',
  `sort` int DEFAULT '0' COMMENT '排序，值越大越靠前',
  `status` tinyint DEFAULT '1' COMMENT '节点状态 1:正常 2:禁用',
  `create_time` datetime DEFAULT NULL COMMENT '添加时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=295 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商户节点表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_pre_settle` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '商户id',
  `order_id` int DEFAULT '0' COMMENT '订单id',
  `amount` decimal(10,2) DEFAULT '0.00' COMMENT '结算金额',
  `settle_time` datetime DEFAULT NULL COMMENT '可结算时间',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商户待结算表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_reg` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL COMMENT '公司名',
  `lxr` varchar(50) NOT NULL COMMENT '联系人',
  `tel` varchar(20) NOT NULL COMMENT '电话',
  `web` varchar(100) NOT NULL COMMENT '网址',
  `address` varchar(300) NOT NULL COMMENT '地址',
  `is_read` int unsigned NOT NULL COMMENT '是否读取',
  `ctime` varchar(40) NOT NULL COMMENT '时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=995658 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='黄页申请表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_role` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '角色id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `name` varchar(55) DEFAULT '' COMMENT '角色名称',
  `role_node` text COMMENT '角色拥有的菜单节点',
  `status` tinyint DEFAULT '1' COMMENT '状态  1 有效 2 无效',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=470 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='角色表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_settle_detail` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '关联的商户id',
  `amount` decimal(10,2) DEFAULT NULL COMMENT '结算金额',
  `real_amount` decimal(10,2) DEFAULT '0.00' COMMENT '扣除手续费后',
  `order_id` int DEFAULT '0' COMMENT '关联的订单id',
  `status` tinyint DEFAULT NULL COMMENT '状态 1:待结算 2:已结算',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商户结算明细';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_type` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '类型id',
  `name` varchar(155) DEFAULT '' COMMENT '类型名',
  `is_ensure` tinyint DEFAULT NULL COMMENT '是否有保证金 1:有 2:无',
  `ensure_amount` decimal(10,2) DEFAULT '0.00' COMMENT '保证金',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商户类型';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_user` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `code` varchar(64) DEFAULT '' COMMENT '用户标识',
  `role_id` int DEFAULT '0' COMMENT '所属角色的id',
  `nickname` varchar(155) DEFAULT '' COMMENT '昵称',
  `account` varchar(155) DEFAULT '' COMMENT '登录账号',
  `password` varchar(64) DEFAULT '' COMMENT '登录密码',
  `salt` varchar(32) DEFAULT '' COMMENT '秘钥',
  `last_login_ip` varchar(55) DEFAULT '' COMMENT '上次登录ip',
  `last_login_time` datetime DEFAULT NULL COMMENT '上次登录时间',
  `last_login_agent` varchar(255) DEFAULT NULL COMMENT '登录agent',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:启用 2:禁用',
  `is_super` tinyint DEFAULT '2' COMMENT '是否超级管理员 1:是 2:否',
  `online_status` tinyint DEFAULT '2' COMMENT '在线状态 1 正常 2 离线',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=1644 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商户用户表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_seller_withdraw_log` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `order_no` varchar(32) DEFAULT '' COMMENT '提现单号',
  `seller_id` int DEFAULT '0' COMMENT '商户id',
  `amount` decimal(10,2) DEFAULT '0.00' COMMENT '提现金额',
  `bank_name` varchar(55) DEFAULT '' COMMENT '提现银行',
  `bank_no` varchar(55) DEFAULT '' COMMENT '提现卡号',
  `bank_sub_name` varchar(155) DEFAULT '' COMMENT '开户支行',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:待审核 2:打款中 3:打款完成 4:审核失败',
  `remark` varchar(255) DEFAULT '' COMMENT '拒绝原因',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_seller` (`seller_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商家提现日志';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_set_city` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pid` int NOT NULL DEFAULT '0' COMMENT '父级',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '名称',
  `shortname` varchar(30) NOT NULL DEFAULT '' COMMENT '简称',
  `longitude` varchar(30) NOT NULL DEFAULT '' COMMENT '经度',
  `latitude` varchar(30) NOT NULL DEFAULT '' COMMENT '纬度',
  `level` smallint NOT NULL DEFAULT '0' COMMENT '级别',
  `sort` mediumint NOT NULL DEFAULT '0' COMMENT '排序',
  `is_show` tinyint NOT NULL DEFAULT '1' COMMENT '状态1有效',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `IDX_nc_area` (`name`,`shortname`) USING BTREE,
  KEY `level` (`level`,`sort`,`is_show`) USING BTREE,
  KEY `longitude` (`longitude`,`latitude`) USING BTREE,
  KEY `pid` (`pid`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=837 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci AVG_ROW_LENGTH=84 ROW_FORMAT=COMPACT COMMENT='地址表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_set_express` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '物流公司id',
  `name` varchar(55) DEFAULT '' COMMENT '物流公司名称',
  `code` varchar(55) DEFAULT '' COMMENT '物流公司编码',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:显示 2:隐藏',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='物流公司表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_shipping_templates` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '模板id',
  `regions` varchar(1000) NOT NULL DEFAULT '' COMMENT '配送区（sp_set_city 的 id，多个用英文逗号分隔）',
  `price` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '价格',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='运费模板（配送区价格）';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_shipping_templates_region` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '编号',
  `province_id` int DEFAULT '0' COMMENT '省ID',
  `tpl_id` int DEFAULT '0' COMMENT '模板ID',
  `city_id` int DEFAULT '0' COMMENT '城市ID',
  `first` decimal(10,2) DEFAULT '0.00' COMMENT '首件',
  `first_price` decimal(10,2) DEFAULT '0.00' COMMENT '首件运费',
  `continue` decimal(10,2) DEFAULT '0.00' COMMENT '续件',
  `continue_price` decimal(10,2) DEFAULT '0.00' COMMENT '续件运费',
  `type` tinyint DEFAULT '1' COMMENT '计费方式 1:按重量 2:按件数  3:按体积',
  `uniqid` varchar(32) DEFAULT '' COMMENT '分组标识',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=99 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='运费模板指定城市运费表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_supply` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '求购ID',
  `uid` int NOT NULL COMMENT '用户ID',
  `seller_id` int NOT NULL COMMENT '店铺ID',
  `title` varchar(255) NOT NULL COMMENT '供应标题',
  `btitle` varchar(255) NOT NULL COMMENT '副标题',
  `miaoshu` varchar(500) NOT NULL COMMENT '简单描述',
  `price` decimal(8,2) NOT NULL COMMENT '价格',
  `num` int NOT NULL COMMENT '数量',
  `unit` varchar(10) NOT NULL COMMENT '单位',
  `jinkou` int NOT NULL COMMENT '是否进口',
  `chandi` varchar(100) NOT NULL COMMENT '产地',
  `sku` varchar(100) NOT NULL COMMENT '型号',
  `brand` varchar(100) NOT NULL COMMENT '品牌',
  `dhh` varchar(100) NOT NULL COMMENT '订货号',
  `hh` varchar(100) NOT NULL COMMENT '货号',
  `ctime` varchar(20) NOT NULL COMMENT '供应截止时间',
  `type` int NOT NULL COMMENT '供应类型0，全新。1，二手',
  `pics` text NOT NULL COMMENT '图',
  `video_src` varchar(255) NOT NULL,
  `content` text NOT NULL COMMENT '内容',
  `province` varchar(20) NOT NULL COMMENT '省',
  `city` varchar(20) NOT NULL COMMENT '市',
  `county` varchar(20) NOT NULL COMMENT '区',
  `fapiao` int NOT NULL COMMENT '发票类型',
  `address` varchar(100) NOT NULL COMMENT '供应地区',
  `note` text NOT NULL COMMENT '备注',
  `name` varchar(20) NOT NULL COMMENT '联系人',
  `sex` int NOT NULL COMMENT '性别',
  `tel` varchar(50) NOT NULL COMMENT '联系电话',
  `qq` varchar(50) NOT NULL COMMENT 'qq或微信',
  `wechat` varchar(50) NOT NULL COMMENT '微信',
  `creat_time` varchar(20) NOT NULL COMMENT '创建时间',
  `up_time` varchar(20) NOT NULL COMMENT '更新时间',
  `status` int NOT NULL COMMENT '状态',
  `ord` int NOT NULL COMMENT '排序',
  `ip` varchar(20) NOT NULL COMMENT 'ip属地',
  `cate_id` varchar(50) NOT NULL COMMENT '存储分类ID',
  `seo_title` varchar(255) NOT NULL,
  `seo_desc` varchar(255) NOT NULL,
  `seo_keywords` varchar(255) NOT NULL,
  `cid` varchar(255) NOT NULL COMMENT '原型ID',
  `ist` int NOT NULL COMMENT '是否推荐',
  `note1` varchar(255) NOT NULL COMMENT '备注',
  PRIMARY KEY (`id`),
  KEY `cate_id` (`cate_id`)
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='供应表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_sys_setting` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '配置id',
  `type` varchar(55) DEFAULT '' COMMENT '配置类型',
  `text` varchar(155) DEFAULT '' COMMENT '配置名',
  `key` varchar(55) DEFAULT '' COMMENT '编号',
  `value` text COMMENT '配置的值',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `idx_unique` (`key`) USING BTREE,
  KEY `idx_search` (`type`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=149 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='配置表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_system_sitemap` (
  `id` int NOT NULL AUTO_INCREMENT,
  `site_name` varchar(100) NOT NULL DEFAULT '' COMMENT '站点名称',
  `site_url` varchar(255) NOT NULL DEFAULT '' COMMENT '站点地址',
  `sitemap_type` tinyint NOT NULL DEFAULT '1' COMMENT '地图类型：1-标准，2-新闻，3-视频，4-图片',
  `change_freq` varchar(20) NOT NULL DEFAULT 'daily' COMMENT '更新频率',
  `priority` decimal(2,1) NOT NULL DEFAULT '0.8' COMMENT '优先级 0-1',
  `include_pages` varchar(255) NOT NULL DEFAULT '' COMMENT '包含页面',
  `recent_days` int NOT NULL DEFAULT '30' COMMENT '包含最近天数',
  `file_size` int NOT NULL DEFAULT '0' COMMENT '文件大小',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '状态：1-已生成，2-未生成，3-生成失败',
  `remark` varchar(500) NOT NULL DEFAULT '' COMMENT '备注',
  `last_generate_time` datetime DEFAULT NULL COMMENT '最后生成时间',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_site_url` (`site_url`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='站点地图配置表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_temp` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '协议id',
  `title` varchar(255) NOT NULL COMMENT '标题',
  `type` tinyint DEFAULT '1' COMMENT '协议类型 1:用户协议 2:隐私协议',
  `content` longtext COMMENT '协议内容',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_type` (`type`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户协议';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '用户id',
  `parent_spread_id` int DEFAULT '0' COMMENT '上级推广员',
  `code` varchar(32) DEFAULT '' COMMENT '用户编号',
  `group_id` int DEFAULT '0' COMMENT '用户分组',
  `source_id` int DEFAULT '0' COMMENT '来源 1:微信公众号 2:微信小程序 3:PC 4:H5 5:APP',
  `open_id` varchar(155) DEFAULT '' COMMENT '微信的openid',
  `nickname` varchar(255) DEFAULT '' COMMENT '昵称',
  `avatar` varchar(155) DEFAULT '' COMMENT '头像',
  `username` varchar(30) DEFAULT NULL COMMENT '用户名',
  `email` varchar(55) DEFAULT '' COMMENT '邮箱',
  `sex` tinyint DEFAULT '0' COMMENT '性别 0:未知 1:男  2:女',
  `real_name` varchar(55) DEFAULT '' COMMENT '真实姓名',
  `password` varchar(55) DEFAULT '' COMMENT '用户密码',
  `phone` varchar(11) DEFAULT '' COMMENT '手机号',
  `birthday` varchar(10) DEFAULT '' COMMENT '生日',
  `id_card` varchar(18) DEFAULT '' COMMENT '身份证',
  `address` text COMMENT '用户住址',
  `experience` int DEFAULT '0' COMMENT '用户经验值',
  `vip_level` int DEFAULT '0' COMMENT '用户等级',
  `balance` decimal(10,2) DEFAULT '0.00' COMMENT '用户余额',
  `integral` int DEFAULT '0' COMMENT '可用的积分',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:正常 2:禁用',
  `register_time` datetime DEFAULT NULL COMMENT '注册时间',
  `is_agent` tinyint DEFAULT '2' COMMENT '是否推广员 1:是 2:否',
  `agent_bind_time` datetime DEFAULT NULL COMMENT '推广绑定时间',
  `last_visit_time` datetime DEFAULT NULL COMMENT '上次登陆时间',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `seller_id` int DEFAULT NULL COMMENT '店铺ID',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_reg` (`register_time`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2771 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='商城用户表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_address` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '用户地址id',
  `user_id` int unsigned DEFAULT '0' COMMENT '用户id',
  `real_name` varchar(32) DEFAULT '' COMMENT '收货人姓名',
  `phone` varchar(16) DEFAULT '' COMMENT '收货人电话',
  `province` varchar(64) DEFAULT '' COMMENT '收货人所在省',
  `city` varchar(64) DEFAULT '' COMMENT '收货人所在市',
  `county` varchar(64) DEFAULT '' COMMENT '收货人所在区',
  `detail` varchar(256) DEFAULT '' COMMENT '收货人详细地址',
  `post_code` int unsigned DEFAULT '0' COMMENT '邮编',
  `longitude` varchar(16) DEFAULT '0' COMMENT '经度',
  `latitude` varchar(16) DEFAULT '0' COMMENT '纬度',
  `is_default` tinyint unsigned DEFAULT '2' COMMENT '是否默认 1:是 2:否',
  `is_del` tinyint unsigned DEFAULT '1' COMMENT '是否删除 1:正常 2:删除',
  `create_time` datetime DEFAULT NULL COMMENT '添加时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `user_id` (`user_id`) USING BTREE,
  KEY `is_default` (`is_default`) USING BTREE,
  KEY `is_del` (`is_del`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户地址表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_agreement` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '协议id',
  `type` tinyint DEFAULT '1' COMMENT '协议类型 1:用户协议 2:隐私协议',
  `content` longtext COMMENT '协议内容',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_type` (`type`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户协议';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_balance_log` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `type` tinyint DEFAULT '1' COMMENT '类型 1:购买消耗  2:退款退回 3:后台修改 4:自己充值',
  `user_id` int DEFAULT '0' COMMENT '用户id',
  `balance` decimal(10,2) DEFAULT '0.00' COMMENT '变动余额',
  `order_id` int DEFAULT '0' COMMENT '关联的订单id',
  `order_no` varchar(32) DEFAULT '' COMMENT '订单号',
  `remark` varchar(255) DEFAULT '' COMMENT '变动事由',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user` (`user_id`) USING BTREE,
  KEY `idx_total` (`type`,`balance`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户余额变动记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_balance_recharge` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `recharge_no` varchar(32) DEFAULT '' COMMENT '充值订单号',
  `pay_no` varchar(32) DEFAULT NULL COMMENT '支付订单号',
  `user_id` int DEFAULT '0' COMMENT '充值用户',
  `username` varchar(155) DEFAULT '' COMMENT '充值用户名',
  `amount` decimal(10,2) DEFAULT '0.00' COMMENT '充值金额',
  `pay_way` tinyint DEFAULT '1' COMMENT '支付方式 1:微信 2:支付宝',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:待支付 2:支付成功 3:支付失败 4:超时关闭',
  `third_no` varchar(155) DEFAULT '' COMMENT '三方订单号',
  `return_msg` text COMMENT '三方返回信息',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_order` (`recharge_no`,`user_id`) USING BTREE,
  KEY `idx_notify` (`pay_no`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户余额充值订单';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_collection` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT '0' COMMENT '用户id',
  `goods_id` int DEFAULT '0' COMMENT '商品id',
  `goods_name` varchar(155) DEFAULT '' COMMENT '商品名称',
  `goods_pic` varchar(155) DEFAULT '' COMMENT '商品图片',
  `price` decimal(10,2) DEFAULT '0.00' COMMENT '商品的价格',
  `create_time` datetime DEFAULT NULL COMMENT '收藏时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user` (`user_id`,`goods_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户收藏表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_company_license` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `type` int NOT NULL COMMENT '执照或身份证',
  `user_id` int NOT NULL COMMENT '用户ID',
  `corpname` varchar(100) NOT NULL COMMENT '公司名称',
  `regcode` varchar(18) NOT NULL COMMENT '统一社会信用代码',
  `license_image` varchar(255) NOT NULL COMMENT '营业执照图片路径',
  `license_image1` varchar(255) NOT NULL COMMENT '身份证背面',
  `status` tinyint DEFAULT '0' COMMENT '审核状态：0-未审核 1-已审核 2-审核不通过',
  `note` text NOT NULL COMMENT '审核意见',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_user_id` (`user_id`),
  KEY `idx_regcode` (`regcode`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='企业营业执照信息表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_experience_log` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `user_id` int DEFAULT '0' COMMENT '用户id',
  `experience` int DEFAULT '0' COMMENT '变动积分',
  `order_id` int DEFAULT '0' COMMENT '关联的订单id',
  `order_code` varchar(32) DEFAULT '' COMMENT '订单号',
  `remark` varchar(255) DEFAULT '' COMMENT '变动事由',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user` (`user_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户经验变动记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_footprint` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `user_id` int DEFAULT '0' COMMENT '管理的用户id',
  `goods_id` int DEFAULT '0' COMMENT '浏览的商品id',
  `date` date DEFAULT NULL COMMENT '浏览日期',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_date` (`user_id`,`date`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='我的足迹';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_group` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '分组id',
  `name` varchar(255) DEFAULT '' COMMENT '分组名称',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户分组表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_integral_log` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `type` tinyint DEFAULT '1' COMMENT '来源 1:签到获取 2:购物赠送 3:后台增加 4:兑换消耗 5:后台减少 6:抽奖获取 7:抽奖消耗 8:退款扣除 9:购物抵扣',
  `user_id` int DEFAULT '0' COMMENT '用户id',
  `username` varchar(155) DEFAULT '' COMMENT '用户名',
  `integral` int DEFAULT '0' COMMENT '变动积分',
  `order_id` int DEFAULT '0' COMMENT '关联的订单id',
  `order_no` varchar(32) DEFAULT '' COMMENT '订单号',
  `remark` varchar(255) DEFAULT '' COMMENT '变动事由',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user` (`user_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户积分变动记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_label` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '标签id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `name` varchar(255) DEFAULT '' COMMENT '标签名',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户标签表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_label_relation` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `user_id` int DEFAULT '0' COMMENT '用户id',
  `label_id` int DEFAULT '0' COMMENT '标签id',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_userlabel` (`user_id`,`label_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户和标签关联表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_level` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '等级ID',
  `title` varchar(255) DEFAULT '' COMMENT '等级名称',
  `level` int DEFAULT '1' COMMENT '等级值',
  `discount` decimal(5,2) DEFAULT '100.00' COMMENT '享受折扣',
  `experience` int DEFAULT '0' COMMENT '经验值',
  `icon` varchar(255) DEFAULT '' COMMENT '图标',
  `card_bg` varchar(255) DEFAULT '' COMMENT '会员等级背景图',
  `status` tinyint DEFAULT '1' COMMENT '是否显示 1:显示 2:隐藏',
  `remark` varchar(255) DEFAULT '' COMMENT '等级说明',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户等级表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_messages` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '消息ID',
  `user_id` bigint NOT NULL COMMENT '接收用户ID(0=全体用户)',
  `title` varchar(100) NOT NULL COMMENT '消息标题',
  `content` text NOT NULL COMMENT '消息内容(支持HTML)',
  `sender_id` bigint NOT NULL COMMENT '发送者ID(0=系统)',
  `sender_name` varchar(50) DEFAULT NULL COMMENT '发送者名称',
  `message_type` varchar(20) NOT NULL DEFAULT 'system' COMMENT '消息类型',
  `is_read` tinyint NOT NULL DEFAULT '0' COMMENT '是否已读',
  `is_deleted` tinyint NOT NULL DEFAULT '0' COMMENT '是否删除',
  `is_recalled` tinyint NOT NULL DEFAULT '0' COMMENT '是否撤回',
  `is_broadcast` tinyint NOT NULL DEFAULT '0' COMMENT '是否广播',
  `priority` tinyint NOT NULL DEFAULT '1' COMMENT '优先级(1-5)',
  `original_id` bigint DEFAULT NULL COMMENT '原始消息ID(用于广播)',
  `extra_data` json DEFAULT NULL COMMENT '扩展数据',
  `read_time` datetime DEFAULT NULL COMMENT '阅读时间',
  `recalled_at` datetime DEFAULT NULL COMMENT '撤回时间',
  `expire_time` datetime DEFAULT NULL COMMENT '过期时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_user_read` (`user_id`,`is_read`),
  KEY `idx_user_deleted` (`user_id`,`is_deleted`),
  KEY `idx_broadcast` (`is_broadcast`,`original_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=11326 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户消息表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_pv` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `ip` varchar(15) DEFAULT '' COMMENT '访问ip',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `goods_id` int DEFAULT '0' COMMENT '访问的商品id',
  `user_agent` varchar(255) DEFAULT '' COMMENT '用户访问头',
  `user_id` int DEFAULT '0' COMMENT '访问者',
  `user_name` varchar(155) DEFAULT '' COMMENT '访问者名',
  `visitor` tinyint DEFAULT '1' COMMENT '是否是游客 1:是 2:否',
  `count` int DEFAULT '0' COMMENT '访问次数',
  `date` date DEFAULT NULL COMMENT '访问时间',
  `create_time` datetime DEFAULT NULL COMMENT '访问时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_time` (`date`) USING BTREE,
  KEY `idx_census` (`ip`,`goods_id`,`date`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=45486 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户访问表'
/*!50100 PARTITION BY RANGE (`id`)
(PARTITION p0 VALUES LESS THAN (100000) ENGINE = InnoDB,
 PARTITION p1 VALUES LESS THAN (500000) ENGINE = InnoDB,
 PARTITION p2 VALUES LESS THAN (2000000) ENGINE = InnoDB,
 PARTITION pmax VALUES LESS THAN MAXVALUE ENGINE = InnoDB) */;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_search` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `word` varchar(255) DEFAULT '' COMMENT '搜索词',
  `user_id` int DEFAULT '0' COMMENT '搜索的id',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `has_result` tinyint(1) NOT NULL DEFAULT '0' COMMENT '搜索是否有结果:1有 0无',
  `data_type` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '数据类型:1商品数据 2商户数据',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间（保留列，代码不再写）',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_create_time` (`create_time`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=19937 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户搜索记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_user_seller_relation` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '关联的商户id',
  `user_id` int DEFAULT '0' COMMENT '关联的用户id',
  `order_id` int DEFAULT '0' COMMENT '首次关联订单',
  `last_buy_time` datetime DEFAULT NULL COMMENT '最近消费时间',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_seller_user` (`seller_id`,`user_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户商户关联表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_vip_card` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `title` varchar(255) DEFAULT '' COMMENT '会员名',
  `valid_day` int DEFAULT '0' COMMENT '有效时长',
  `price` decimal(10,2) DEFAULT '0.00' COMMENT '售价',
  `free_postage` tinyint DEFAULT '1' COMMENT '是否包邮 1:包邮 2:不包邮',
  `discount` decimal(10,2) DEFAULT '100.00' COMMENT '折扣',
  `integral` decimal(10,2) DEFAULT '1.00' COMMENT '积分赠送倍数',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:启用  2:禁用',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='超级会员卡';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_vip_card_user` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `card_id` int DEFAULT '0' COMMENT '会员卡id',
  `order_id` int DEFAULT '0' COMMENT '关联的下单id',
  `user_id` int DEFAULT '0' COMMENT '所属用户id',
  `username` varchar(155) DEFAULT '' COMMENT '所属用户',
  `free_postage` tinyint DEFAULT '1' COMMENT '是否包邮 1:包邮 2:不包邮',
  `discount` decimal(10,2) DEFAULT '100.00' COMMENT '折扣',
  `integral` decimal(10,2) DEFAULT '100.00' COMMENT '赠送积分倍数',
  `start_time` datetime DEFAULT NULL COMMENT '开始时间',
  `end_time` datetime DEFAULT NULL COMMENT '结束时间',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:生效中  2:已失效',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user` (`user_id`,`status`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='用户会员卡';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_vip_goods` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `seller_id` int DEFAULT '0' COMMENT '所属商户id',
  `goods_id` int DEFAULT '0' COMMENT '商品id',
  `rule_id` int DEFAULT '0' COMMENT '规格id',
  `sku` varchar(191) DEFAULT '' COMMENT 'sku',
  `price` decimal(10,2) DEFAULT NULL COMMENT 'vip价格',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_goods` (`goods_id`,`sku`,`price`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='vip商品价格';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_vip_order` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `card_id` int DEFAULT '0' COMMENT '会员卡id',
  `order_no` varchar(32) DEFAULT '' COMMENT '订单号',
  `price` decimal(10,2) DEFAULT '0.00' COMMENT '订单价格',
  `pay_way` tinyint DEFAULT '1' COMMENT '支付方式 1:微信 2:支付宝 3:余额',
  `third_code` varchar(255) DEFAULT '' COMMENT '三方单号',
  `user_id` int DEFAULT '0' COMMENT '下单人id',
  `username` varchar(155) DEFAULT '' COMMENT '下单人名',
  `status` tinyint DEFAULT NULL COMMENT '状态 1:待支付 2:已支付 3:支付失败',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_order_no` (`order_no`,`status`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='会员购买订单表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_vip_save_log` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `order_id` int DEFAULT '0' COMMENT '关联的订单id',
  `user_id` int DEFAULT '0' COMMENT '用户id',
  `amount` decimal(10,2) DEFAULT '0.00' COMMENT '节省金额',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `save_amount` (`user_id`,`amount`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='vip省钱日志';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_website_adv` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '轮播id',
  `name` varchar(255) NOT NULL COMMENT '标题',
  `pos` varchar(255) DEFAULT '' COMMENT '广告位置',
  `size` varchar(100) NOT NULL COMMENT '建议尺寸',
  `position` tinyint DEFAULT '1' COMMENT '位置 1:小程序  2:pc',
  `type` tinyint DEFAULT '1' COMMENT '链接方式 1:指向商品 2:自定义',
  `target_url` varchar(255) DEFAULT '' COMMENT '链接地址',
  `pic_url` varchar(255) DEFAULT '' COMMENT '图片地址',
  `sort` tinyint DEFAULT '0' COMMENT '排序值',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `status` int DEFAULT '0' COMMENT '是否显示',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='广告管理';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_website_hot` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '轮播id',
  `name` varchar(255) NOT NULL COMMENT '标题',
  `seller_id` int NOT NULL COMMENT '店铺ID',
  `desction` varchar(500) DEFAULT '' COMMENT '描述',
  `size` varchar(100) NOT NULL COMMENT '建议尺寸',
  `cate_id` int DEFAULT '1' COMMENT '分类',
  `tag` varchar(255) DEFAULT '1' COMMENT '标签',
  `target_url` varchar(255) DEFAULT '' COMMENT '链接地址',
  `pic_url` varchar(255) DEFAULT '' COMMENT '图片地址',
  `sort` tinyint DEFAULT '0' COMMENT '排序值',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `status` int NOT NULL COMMENT '审核显示',
  `statustxt` varchar(200) NOT NULL COMMENT '审核意见',
  `click_count` int DEFAULT NULL COMMENT '统计',
  `ktime` datetime DEFAULT NULL COMMENT '开始时间',
  `dtime` datetime DEFAULT NULL COMMENT '结束时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='广告管理';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_website_links` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '友链id',
  `name` varchar(255) DEFAULT '' COMMENT '友链标题',
  `url` varchar(255) DEFAULT '' COMMENT '友链地址',
  `target` tinyint DEFAULT '1' COMMENT '打开方式 1:新页面 2:本页面',
  `status` tinyint DEFAULT '1' COMMENT '状态 1:启用 2:禁用',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='友链管理';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_website_slider` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '轮播id',
  `name` varchar(255) DEFAULT '' COMMENT '轮播描述',
  `position` tinyint DEFAULT '1' COMMENT '位置 1:小程序  2:pc',
  `type` tinyint DEFAULT '1' COMMENT '链接方式 1:指向商品 2:自定义',
  `target_url` varchar(255) DEFAULT '' COMMENT '链接地址',
  `pic_url` varchar(255) DEFAULT '' COMMENT '图片地址',
  `sort` tinyint DEFAULT '0' COMMENT '排序值',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='pc端幻灯管理';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_wechat_image_text` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '图文id',
  `title` varchar(155) DEFAULT '' COMMENT '标题',
  `author` varchar(155) DEFAULT '' COMMENT '作者',
  `description` varchar(255) DEFAULT '' COMMENT '描述',
  `pic` varchar(255) DEFAULT '' COMMENT '封面',
  `content` longtext COMMENT '内容',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='图文消息表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sp_wechat_reply` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `type` tinyint DEFAULT '1' COMMENT '1:关注回复 2:无效词回复 3:关键字',
  `msg_type` tinyint DEFAULT '1' COMMENT '1:文字消息 2:图片消息 3:图文消息 4:声音消息',
  `key_word` varchar(500) DEFAULT '' COMMENT '关键字',
  `media_id` varchar(155) DEFAULT '' COMMENT '媒体id',
  `media_url` varchar(155) DEFAULT '' COMMENT '资源路径',
  `image_text_id` int DEFAULT '0' COMMENT '图文消息id',
  `content` varchar(255) DEFAULT '' COMMENT '消息内容',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_type` (`type`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='微信消息回复';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- 2026-12-22/23/24 同步新增的表（与 database/migrations/*.sql、database/*.sql 保持一致）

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

CREATE TABLE IF NOT EXISTS `sp_help` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '主键id',
  `pid` int NOT NULL DEFAULT '0' COMMENT '上级分类id，0为一级分类',
  `title` varchar(155) NOT NULL DEFAULT '' COMMENT '标题/分类名',
  `content` text COMMENT '正文内容(HTML)，分类可为空',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序，越大越靠前',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '状态 1启用 2禁用',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_pid_sort` (`pid`,`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci ROW_FORMAT=DYNAMIC COMMENT='帮助中心';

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


CREATE TABLE IF NOT EXISTS `sp_promo` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '宣传栏ID',
  `title` varchar(200) NOT NULL DEFAULT '' COMMENT '标题',
  `description` text COMMENT '描述',
  `images` text COMMENT '图片地址列表（JSON 数组）',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='宣传栏卡片表';
