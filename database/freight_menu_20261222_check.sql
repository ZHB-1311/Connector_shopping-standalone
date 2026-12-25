-- 只读预检：新增「运费管理」一级菜单前确认
-- 执行库：nshop_tp8_v2（docker 容器 mysql8-new）
-- 解读：① 应返回空（没有已存在的运费管理分组/单条节点）；② 应返回已有运费相关菜单供参考
SELECT id, pid, name, path, component FROM sp_admin_node
WHERE path = '/freight' OR path = '/freight/index' OR component = 'freight/index';

SELECT id, pid, name, path, component, icon FROM sp_admin_node
WHERE name LIKE '%运费%' OR path LIKE '%freight%';

-- 现有「设置→运费模板」挂在哪（作为旁证，不需要改它）
SELECT id, pid, name, path, component FROM sp_admin_node
WHERE component = 'shipping/index' OR path = '/shipping/index';
