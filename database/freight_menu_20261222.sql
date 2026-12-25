-- +----------------------------------------------------------------------
-- | 新增：后台独立一级菜单「运费管理」（2026-12-22）
-- | 现象：运费相关入口分散在「设置 → 运费模板」「营销 → 平台优惠券」「订单详情 → 运费补差」，不好找。
-- | 做法：新增一级分组「运费管理」(path=/freight, component 空)，其下挂一个子叶「运费管理」
-- |       (path=/freight/index, component=freight/index)，页面内 3 个 Tab 聚合模板 / 运费券 / 补差。
-- | ⚠ 必须分组+子叶：后端 LoginService::menuTree() 会剥离 pid=0 节点的 component，
-- |   前端 utils/menu.js isPageLeaf() 要求 component 非空才算页面；单条 pid=0 带 component 的节点
-- |   会被 buildMenuTree 过滤掉且不注册动态路由（2026-12-22 踩坑，单条方案已废弃）。
-- | 前端：frontend/admin/src/views/freight/index.vue
-- |       frontend/admin/src/views/freight/components/{CouponPanel,AdjustPanel}.vue
-- |       frontend/admin/src/screens/customScreens.js 已登记 component=freight/index
-- | 接口：复用现有 /admin/shipping/*、/addons/coupon/admin.platform/index、/admin/order/adjustFreightList
-- | 前置：先跑 freight_menu_20261222_check.sql；再备份：bash scripts/backup_db.sh sp_admin_node
-- | 回滚：database/freight_menu_20261222_rollback.sql
-- | 幂等：NOT EXISTS 防重复；不写死主键 id（用 AUTO_INCREMENT），避免与线上已有 id 冲突
-- | 兼容：若已跑过「单条一级菜单」旧版（pid=0 且 component=freight/index），先删该节点再重建分组+子叶
-- | 生效：后台退出重新登录（菜单缓存 localStorage backend_menu）
-- +----------------------------------------------------------------------

SET NAMES utf8mb4;
START TRANSACTION;

-- ① 兼容旧版：删除「单条一级菜单」（pid=0 且 component=freight/index）与它的 path 节点
DELETE FROM `sp_admin_node`
WHERE `pid` = 0 AND (`component` = 'freight/index' OR `path` = '/freight/index');

-- ② 兼容旧版：删除旧的运费分组（/freight）及其子叶，稍后按标准结构重建
DELETE FROM `sp_admin_node`
WHERE `pid` = (SELECT id FROM (SELECT `id` FROM `sp_admin_node` WHERE `path` = '/freight' AND `component` = '') x)
  AND (`path` = '/freight/index' OR `component` = 'freight/index');
DELETE FROM `sp_admin_node`
WHERE `path` = '/freight' AND `component` = '';

-- ③ 一级分组：运费管理（component 必须为空，菜单树里是容器）
INSERT INTO `sp_admin_node`
  (`pid`, `type`, `name`, `path`, `icon`, `auth`, `component`, `is_menu`, `hidden`, `sort`, `status`, `create_time`, `update_time`)
SELECT 0, 'system', '运费管理', '/freight', 'el-icon-Van', '', '', 2, 2, 60, 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM (SELECT id FROM `sp_admin_node` WHERE path = '/freight' OR name = '运费管理') t
);

-- ④ 子叶子：运费管理页（一级分组下唯一可见页，component 必须非空）
SET @freightGroup = (SELECT `id` FROM `sp_admin_node`
  WHERE `path` = '/freight' AND `name` = '运费管理' ORDER BY `id` LIMIT 1);

INSERT INTO `sp_admin_node`
  (`pid`, `type`, `name`, `path`, `icon`, `auth`, `component`, `is_menu`, `hidden`, `sort`, `status`, `create_time`, `update_time`)
SELECT @freightGroup, 'system', '运费管理', '/freight/index', '', 'freight/index', 'freight/index', 2, 2, 99, 1, NOW(), NOW()
FROM DUAL
WHERE @freightGroup IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM (SELECT id FROM `sp_admin_node` WHERE component = 'freight/index' OR path = '/freight/index') t
  );

-- 校验：应返回 1 个分组(pid=0,component空) + 1 个叶子(pid=分组id,component=freight/index)，共 2 行
SELECT id, pid, name, path, icon, auth, component, is_menu, hidden, sort, status
FROM `sp_admin_node`
WHERE path IN ('/freight', '/freight/index') OR component = 'freight/index'
ORDER BY id;

COMMIT;
