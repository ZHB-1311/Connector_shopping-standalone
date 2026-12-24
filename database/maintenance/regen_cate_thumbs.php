<?php
/**
 * 重建某个分类页商品的列表缩略图（/storage/thumb/400/...）。
 *
 * 范围：该分类页会展示/预加载到的商品首图。缩略图是按源图 1:1 派生的（不是按商品），
 * 多分类商品会共用同一张缩略图，所以「删了再重建」对其它分类无影响（同源同宽同质量）。
 *
 * 选品口径与商品列表一致：sp_goods.cate_ids 包含该分类（JSON_CONTAINS，走 goods_rule_selected 无关的独立列），
 * 与分类页成员判定 cateMemberWhere 的结果相同（cate_ids 是 cate_id + cate_pid 的超集）。
 *
 * rotate：先把旧缩略图改成 <name>.regen 挪走，再走 ThumbService::ensureFile 生成新图，
 *   成功就删旧副本、失败就把旧副本挪回（保证页面不裂）。只有 rsync 等几乎瞬间完成的改名，
 *   极端并发下可能命中一次按需重建，但不会长时间 404。
 *
 * 用法（服务器项目根目录，以 www 身份跑，避免 runtime 出现 root 属主文件）：
 *   /www/server/php/82/bin/php database/etl/regen_cate_thumbs.php 2679 dry
 *   /www/server/php/82/bin/php database/etl/regen_cate_thumbs.php 2679 rotate
 *   /www/server/php/82/bin/php database/etl/regen_cate_thumbs.php 2679 purge    # 删除后再按需重建
 *   可选第 4 个参数：每批商品数，默认 300（决定长时间不输出日志的间隔）
 *   可选第 4 个参数：staff=1 时按后台/员工视角取源图（不加水印），默认 0 走普通用户水印缓存图
 *
 * dry   ：只统计命中商品数、可生成数、缺源图数、已有缩略图数（报表里 old_bytes 即现有大小）
 * rotate：先挪走旧图再重新生成，成功后删旧副本、失败回滚旧副本（推荐）
 * purge ：先删旧文件，再由线上访问按需重建；没被访问到的商品会短暂 404，不推荐高峰期跑
 *
 * 报表：runtime/regen_thumbs_cate_<分类id>_<时间戳>.csv（含 id/url/状态/字节数）与 .done 标记
 * 回滚：缩略图是纯派生缓存，直接 rm -rf public/storage/thumb 即可重建，无需备份。
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING);

use think\facade\Db;

// 引入 TP 框架并初始化，才能拿到 app()->getRootPath() 与 ThumbService
require __DIR__ . '/../../vendor/autoload.php';
$app = new \think\App();
$app->initialize();

// 分类 id：必填，整数
$cateId = (int) ($argv[1] ?? 0);
// 模式：dry / rotate / purge，默认 dry，避免手滑直接删文件
$mode = (string) ($argv[2] ?? 'dry');
// 每批商品数：分段扫描的步长，同时是日志刷新粒度
$batch = max(50, (int) ($argv[3] ?? 300));
// 视角：1 = 员工/后台视角（goods_viewer_image_raw 的 staff 分支：源图不加缩略图水印）
$staff = (int) ($argv[4] ?? 0) === 1;
// 模式非法直接退出，防止把 rotate 拼错成别的词被当成 purge 或反之
if ($cateId <= 0 || !in_array($mode, ['dry', 'rotate', 'purge'], true)) {
    // 打印用法到 stderr，方便看终端报错
    fwrite(STDERR, "用法：php regen_cate_thumbs.php <分类id> dry|rotate|purge [每批数量]\n");
    // 非 0 退出码，便于脚本判断失败
    exit(1);
}

// 缩略图宽度固定 400，与 ThumbService::DEFAULT_WIDTH 一致
const WIDTH = 400;

// 报表目录：放 runtime 下，按分类 id + 时间戳命名，方便事后核对
$reportDir = $app->getRootPath() . 'runtime/';
// 报表文件名（CSV，逐行追加写），时间戳保证不互相覆盖
$reportFile = $reportDir . 'regen_thumbs_cate_' . $cateId . '_' . date('Ymd_His') . '.csv';
// 打开报表句柄，"w" 新建；失败就报错退出
$fp = @fopen($reportFile, 'w');
// 打不开报表目录说明权限有问题（常见于 root 跑过留下 root 属主），直接停下
if (!$fp) {
    // 明确提示以 www 身份重跑
    fwrite(STDERR, "无法写报表：$reportFile（请确认以 www 身份运行）\n");
    // 退出码 2 表示 IO 错误
    exit(2);
}
// 写 CSV 表头，含旧/新文件大小便于对比
fputcsv($fp, ['goods_id', 'source_url', 'thumb_rel', 'status', 'old_bytes', 'new_bytes']);

// 统计计数：各状态分别累加，最后汇总输出
$stats = [
    'goods' => 0,        // 命中商品数
    'uniq' => 0,         // 去重后的缩略图数（多商品共用一张图）
    'have' => 0,         // dry 统计：已有旧缩略图（rotate 的 ok 表示已在旧文件之上覆盖成功）
    'missing_src' => 0,  // 源图（水印缓存）不存在，跳过
    'ok' => 0,           // 成功写出
    'fail' => 0,         // 生成失败
    'deleted' => 0,      // purge 模式删除的文件数
];
// 已处理缩略图相对路径集合，避免同一张图重复生成
$seen = [];
// 分段游标：商品 id 升序扫描，每批 batch 条，避免一次性加载全部
$lastId = 0;
// 起始时间，用于输出耗时
$t0 = microtime(true);

// 按源相对路径拼出缩略图绝对路径（与 ThumbService::cachePath 同规则）
$thumbAbs = static function (string $rel) {
    // public/storage/thumb/400/<源相对路径>.webp
    return app()->getRootPath() . 'public/storage/thumb/' . WIDTH . '/' . $rel . '.webp';
};

// 主循环：按 id 分段扫描命中商品
while (true) {
    // 查询一批「在售且 cate_ids 含该分类」的商品，取首图字段
    $rows = Db::name('goods')
        // 与列表同口径：is_del=2 正常、is_show=1 上架、is_open=0 非开票/特殊模式之外
        ->where('is_del', 2)
        // 上架商品
        ->where('is_show', 1)
        // 按接口默认口径过滤
        ->where('is_open', 0)
        // cate_ids 是 JSON 数组，用 JSON_CONTAINS 判成员（全库 cate_ids 只需含分类 id 即命中）
        ->whereRaw("JSON_CONTAINS(cate_ids, ?)", [(string) $cateId])
        // 游标：只取比上一批更大的 id
        ->where('id', '>', $lastId)
        // 只取必要字段，减少内存
        ->field('id,logoimg,slider_image')
        // 保序扫描：游标的语义依赖升序
        ->order('id', 'asc')
        // 每批数量
        ->limit($batch)
        // 执行
        ->select()
        // 转纯数组，便于 foreach
        ->toArray();
    // 没有下一批就结束
    if (!$rows) {
        break;
    }

    // 逐条商品处理
    foreach ($rows as $r) {
        // 更新游标到当前商品 id，下一批从这里往后取
        $lastId = (int) $r['id'];
        // 命中商品计数 +1
        $stats['goods']++;
        // 与原图商品卡同口径：优先 logoimg
        $url = (string) ($r['logoimg'] ?? '');
        // logoimg 为空时回退到轮播首图
        if ($url === '') {
            // slider_image 是 JSON 数组，取第一个元素
            $arr = json_decode((string) ($r['slider_image'] ?? ''), true);
            // 首图存在才用
            if (is_array($arr) && !empty($arr[0])) {
                // 转成字符串地址
                $url = (string) $arr[0];
            }
        }
        // 没有图就跳过（无图商品在列表里显示占位，不产生缩略图）
        if ($url === '') {
            // 记一行报表便于统计
            fputcsv($fp, [$r['id'], '', '', 'no_image', 0, 0]);
            // 下一件
            continue;
        }
        // 普通用户视角地址：WatermarkService 会映射到水印缓存地址
        $mapped = \app\common\service\WatermarkService::mapUrl($url);
        // 映射结果为空或不是本站 storage 地址（外链图/data URI）→ 不会有缩略图
        $thumbUrl = \app\common\service\ThumbService::url($mapped, WIDTH);
        // 不是 /storage/thumb/ 开头说明该图不走缩略图链路
        if (strpos($thumbUrl, \app\common\service\ThumbService::URL_PREFIX . '/') !== 0) {
            // 记录并跳过
            fputcsv($fp, [$r['id'], $mapped, '', 'not_storage', 0, 0]);
            // 下一件
            continue;
        }
        // 去掉宽度前缀，得到 <源相对路径>.webp[?v=...]
        $rel = substr($thumbUrl, strlen(\app\common\service\ThumbService::URL_PREFIX . '/'));
        // 截掉查询串（版本令牌）
        if (($q = strpos($rel, '?')) !== false) {
            // 只保留路径
            $rel = substr($rel, 0, $q);
        }
        // 再截掉 /400/ 宽度段，作为去重键（同一张图的 400 缩略图只有一份）
        $key = substr($rel, strlen(WIDTH . '/'));
        // 已处理过就跳过（多分类商品共用首图的情况很多）
        if (isset($seen[$key])) {
            // 下一件
            continue;
        }
        // 标记已处理
        $seen[$key] = true;
        // 去重后的图数 +1
        $stats['uniq']++;
        // 旧文件绝对路径：$key 是 ThumbService::url() 里已 encodePath 的相对路径，落盘名与之一致，不能再解码
        $old = $thumbAbs($key);
        // 旧文件字节数（不存在记 0）
        $oldBytes = is_file($old) ? (int) filesize($old) : 0;

        // 已有文件计数（dry 报表里的 have 即旧图存在数）
        if ($oldBytes > 0) {
            // 累加
            $stats['have']++;
        }

        // 员工视角下源图不是水印缓存，dry 时先判断源图是否存在（水印缓存由线上按需合成，不在这里统计）
        if ($mode === 'dry' && $staff) {
            // 源相对路径：去掉 .webp 后缀，并还原百分号编码（磁盘上是原始中文/空格/#）
            $srcCheck = app()->getRootPath() . 'public/storage/' . rawurldecode(substr($key, 0, -5));
            // 源不存在 → 线上只会 404，统计出来
            if (!is_file($srcCheck)) {
                // 缺失源计数
                $stats['missing_src']++;
                // 记一行
                fputcsv($fp, [$r['id'], $mapped, $key, 'missing_src', $oldBytes, 0]);
                // 下一件
                continue;
            }
        }

        // dry 模式：只统计不出图
        if ($mode === 'dry') {
            // 记一行
            fputcsv($fp, [$r['id'], $mapped, $key, 'dry', $oldBytes, 0]);
            // 下一件
            continue;
        }

        // purge 模式：先删旧文件，让线上请求触发按需重建
        if ($mode === 'purge' && $oldBytes > 0) {
            // 删除失败（权限/占用）只提示不中断
            if (!@unlink($old)) {
                // 打印到 stderr
                fwrite(STDERR, "删除失败：$old\n");
            } else {
                // 删除计数
                $stats['deleted']++;
            }
        }

        // rotate 模式：直接重新生成（ensureFile 看到已存在会直接返回旧文件，所以先挪走）
        if ($mode === 'rotate' && is_file($old)) {
            // 临时挪成 .bak，失败则不动（避免误删）
            $bak = $old . '.regen';
            // 原子改名：瞬间完成，期间新请求按需重建或拿到旧路径
            if (!@rename($old, $bak)) {
                // 改名失败：记失败并跳过，不改库不动图
                fputcsv($fp, [$r['id'], $mapped, $key, 'rename_fail', $oldBytes, 0]);
                // 统计失败
                $stats['fail']++;
                // 下一件
                continue;
            }
        }

        // 源图缺失时 ensureFile 会尝试再造水印；失败返回 null
        $made = \app\common\service\ThumbService::ensureFile($mapped, WIDTH);
        // rotate 模式下无论成败都把 .bak 删掉，恢复「路径存在即有图」
        if ($mode === 'rotate' && is_file($old . '.regen')) {
            // 生成成功：删旧图
            if ($made !== null) {
                // 删除旧副本
                @unlink($old . '.regen');
            } else {
                // 生成失败：把旧图挪回原路径，保证页面不裂
                @rename($old . '.regen', $old);
            }
        }
        // 成功判定：返回路径且文件存在
        if ($made !== null && is_file($made)) {
            // 成功计数
            $stats['ok']++;
            // 记一行，含新字节数
            fputcsv($fp, [$r['id'], $mapped, $key, 'ok', $oldBytes, (int) filesize($made)]);
        } else {
            // 失败计数
            $stats['fail']++;
            // 源图不存在归到 missing_src，便于区分「图本身没生成」与「生成报错」
            $srcRel = substr($key, 0, -5);
            // 源绝对路径（同样要还原百分号编码才能对上磁盘文件名）
            $srcAbs = app()->getRootPath() . 'public/storage/' . rawurldecode($srcRel);
            // 源不存在
            if (!is_file($srcAbs)) {
                // 缺失源计数
                $stats['missing_src']++;
                // 记 missing_src
                fputcsv($fp, [$r['id'], $mapped, $key, 'missing_src', $oldBytes, 0]);
            } else {
                // 记 fail
                fputcsv($fp, [$r['id'], $mapped, $key, 'fail', $oldBytes, 0]);
            }
        }
    }

    // 每批结束刷盘，中途崩了报表也是完整的
    fflush($fp);
    // 每批打印一次进度，长任务能看到推进
    printf(
        "[cate %d] goods=%d uniq=%d ok=%d have=%d fail=%d elapsed=%.0fs last_id=%d\n",
        $cateId,
        $stats['goods'],
        $stats['uniq'],
        $stats['ok'],
        $stats['have'],
        $stats['fail'],
        microtime(true) - $t0,
        $lastId
    );
}

// 关报表
fclose($fp);
// 写完成标记，避免把跑一半的报表当成最终结果
file_put_contents($reportFile . '.done', date('c'));
// 最终汇总
printf(
    "DONE mode=%s cate=%d goods=%d uniq=%d have=%d ok=%d deleted=%d missing_src=%d fail=%d elapsed=%.1fs\nreport=%s\n",
    $mode,
    $cateId,
    $stats['goods'],
    $stats['uniq'],
    $stats['have'],
    $stats['ok'],
    $stats['deleted'],
    $stats['missing_src'],
    $stats['fail'],
    microtime(true) - $t0,
    $reportFile
);
