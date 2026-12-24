<?php
/**
 * 后台商品管理性能采样（只读，不改任何数据）。
 *
 * 用法（服务器项目根目录，务必以 www 跑，免得 runtime 出 root 属主文件）：
 *   su -s /bin/bash www -c '/www/server/php/82/bin/php database/etl/perf_admin_goods.php'
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING);

require __DIR__ . '/../../vendor/autoload.php';

$app = new \think\App();
$app->initialize();

use think\facade\Db;
use app\admin\service\GoodsService;
use app\common\model\goods\Goods;

$svc = new GoodsService();

function t(string $label, callable $fn, bool $size = true)
{
    $t0 = microtime(true);
    try { $r = $fn(); } catch (\Throwable $e) { printf("%-46s FAIL %s\n", $label, $e->getMessage()); return null; }
    $ms = (microtime(true) - $t0) * 1000;
    printf("%-46s %8.1f ms%s\n", $label, $ms, $size ? '  json=' . number_format(strlen(json_encode($r)) / 1024) . ' KB' : '');
    return $r;
}

echo "== 1) 商品列表 /admin/goods/index 拆解 ==\n";
$where = [
    ['type', '=', 1],
    ['isbrand', '=', 0],
    ['isxian', '=', 0],
    ['is_show', '=', 1],
    ['is_del', '=', 2],
    ['status', '=', 2],
    ['is_open', '=', 0],
    ['isc', '=', 0],
];
t('count(*) 同条件', fn() => Db::name('goods')->where($where)->count(), false);
t('select 20 行 + order by', fn() => Db::name('goods')->where($where)->order('update_time desc, sort desc,id desc')->limit(20)->select()->toArray());
t('paginate(20) 整体', fn() => Db::name('goods')->where($where)->order('update_time desc, sort desc,id desc')->paginate(20)->toArray(), false);
t('censusNum 聚合（9 个 SUM CASE 全表）', function () {
    $m = new \ReflectionMethod(GoodsService::class, 'censusNum');
    $m->setAccessible(true);
    return $m->invoke(new GoodsService(), new Goods());
}, false);
t('getList(20) 完整', fn() => $svc->getList([
    'limit' => 20, 'page' => 1, 'tab_type' => 2, 'type' => 1,
    'name' => '', 'sku' => '', 'glm' => '', 'seller_id' => '', 'cate_id' => '',
    'start_time' => '', 'end_time' => '', 'sort' => 0,
]));

echo "\n== 2) 编辑弹窗 GET /admin/goods/edit 拆解 ==\n";
$b = t('getBaseParam()', fn() => $svc->getBaseParam(0));
if (is_array($b)) {
    echo '     keys: ' . implode(',', array_keys($b)) . "\n";
    if (isset($b['rule'][0])) {
        echo '     rule[0] 字段: ' . implode(',', array_keys($b['rule'][0])) . '  条数 ' . count($b['rule']) . "\n";
    }
}
t('getBaseParam() 第二次（应命中缓存）', fn() => $svc->getBaseParam(0), false);
$e1 = t('getEditParam(7184)', fn() => $svc->getEditParam(7184));
if (is_array($e1)) {
    echo '     payload 大小 ' . number_format(strlen(json_encode($e1)) / 1024) . " KB，顶层字段: " . implode(',', array_keys($e1)) . "\n";
}
t('getEditParam(303254)', fn() => $svc->getEditParam(303254));

echo "\n== 3) sp_goods 索引 ==\n";
foreach (Db::query('SHOW INDEX FROM sp_goods') as $r) {
    echo "  {$r['Key_name']} col={$r['Column_name']} seq={$r['Seq_in_index']} card={$r['Cardinality']}\n";
}
$cnt = Db::name('goods')->count();
echo "sp_goods 行数 {$cnt}\n";
foreach (Db::query("EXPLAIN SELECT COUNT(*) FROM sp_goods WHERE type=1 AND isbrand=0 AND isxian=0 AND is_show=1 AND is_del=2 AND status=2 AND is_open=0 AND isc=0") as $r) {
    echo "  count explain: type={$r['type']} key=" . var_export($r['key'], true) . " rows={$r['rows']} extra=" . var_export($r['Extra'], true) . "\n";
}
foreach (Db::query("EXPLAIN SELECT * FROM sp_goods WHERE type=1 AND isbrand=0 AND isxian=0 AND is_show=1 AND is_del=2 AND status=2 AND is_open=0 AND isc=0 ORDER BY update_time DESC, sort DESC, id DESC LIMIT 20") as $r) {
    echo "  list explain: type={$r['type']} key=" . var_export($r['key'], true) . " rows={$r['rows']} extra=" . var_export($r['Extra'], true) . "\n";
}

echo "\n== 4) 体量 ==\n";
foreach (['goods_rule_tpl', 'goods_rule_item', 'goods_rule_option', 'goods_rule_selected', 'goods', 'goods_cate', 'goods_brands'] as $tb) {
    printf("  sp_%-22s %s\n", $tb, Db::name($tb)->count());
}
t('rule_tpl 全表 select *', fn() => Db::name('goods_rule_tpl')->order('cid asc, id asc')->select()->toArray(), false);
t('goods_cate 全表 3 列', fn() => Db::name('goods_cate')->where('status', 1)->field('id,pid,name')->order('sort asc,id asc')->select()->toArray(), false);
t('brands 限 1000', fn() => Db::name('goods_brands')->where('status', 1)->field('id,name,enname')->order('isz desc,id asc')->limit(1000)->select()->toArray(), false);
t('GoodsAttrTplService::list()', fn() => \app\admin\service\GoodsAttrTplService::list(), false);
t('user_label 全表', fn() => Db::name('user_label')->field('id value,name')->order('id asc')->select()->toArray(), false);
t('shipping_templates', fn() => Db::name('shipping_templates')->where('is_del', 1)->field('id,name')->order('id asc')->select()->toArray(), false);
t('getConfByType(base)', fn() => getConfByType('base'), true);

echo "\n峰值内存 " . round(memory_get_peak_usage() / 1048576, 1) . " MB\n";
