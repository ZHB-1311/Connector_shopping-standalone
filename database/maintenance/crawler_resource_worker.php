<?php
/**
 * 爬虫数据导入 - 后台 worker（导入作业 + 图片/PDF 资源下载，**curl_multi 并行下载**）
 *
 * 职责：消化 crawlerImport() 提交的批次（runtime/crawler_import/<批次>/）
 *   source.xlsx     Excel 原件（一次导入一份）
 *   job.json        导入参数（crawlerImport 写入）
 *   tasks.jsonl     资源任务清单（导入过程写入，只读）
 *   done.jsonl      资源任务结果（worker 追加，幂等依据）
 *   state.json      资源任务重试计数
 *   log.jsonl       导入逐行日志（作业完成后落盘）
 *   progress.json   进度（前端「刷新进度」读的就是它，合并写：stage/summary/分项计数/最近完成）
 *
 * 运行方式：cron 每分钟拉起（flock 防重叠），拉起后内部连续消化（歇 5 秒再来，最长 12 分钟）。
 *
 * 下载速度：单线程约 100 个/分钟太慢 → **12 路 curl_multi 并行**（每波并行下 12 个、下完统一回填
 * 字段、每波刷一次进度）。实测瓶颈主要是每连接的握手+往返延迟，并行 12 路约提速 8-10 倍。
 *
 * 进度字段（progress.json，合并写）：
 *   stage/detail/summary/batch          导入作业（runJob 维护）
 *   total/done_ok/done_fail/pending     资源总量计数（总口径，兼容旧展示）
 *   total_img/ok_img/fail_img           图片分项
 *   total_pdf/ok_pdf/fail_pdf           PDF 分项
 *   recent                              最近完成的任务 [{sku,type,ok}]（前端「下载了哪些」展示）
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING & ~E_NOTICE);

// 大文件导入（1 万行）解析+字典+批量写对内存要求高，CLI 放宽（默认 128M 会中途被杀）
ini_set('memory_limit', '1024M');

require __DIR__ . '/../../vendor/autoload.php';

$app = new \think\App();
$app->initialize();

const MAX_TASKS_PER_ROUND = 1200;  // 每轮最多处理多少个任务（并行波次的总量额度，配合 48 路并发）
const PARALLEL = 16;               // curl_multi 并发路数：48 路会抢带宽让单请求超时(慢站更明显)，16 路最稳
const WAVE_MAX_SECONDS = 300;      // 单波下载墙钟上限：超过就强制收尾，避免一波卡死拖住整个队列（见下）
const DEAD_HOST_THRESHOLD = 20;    // 同一域名连败多少次才熔断（阈值设高，宁可慢也不误杀可下载的站）
const MAX_RETRIES = 5;             // 单个任务失败重试上限（现在每次重试间隔 1 分钟=真退避，5 次足够跨过临时拦截）
const LOOP_MAX_SECONDS = 720;      // 单次调用最长连续消化时间（12 分钟，之后退出等下次 cron）
const LOOP_SLEEP = 5;              // 有积压时两轮之间的间歇秒数

/**
 * file_looks_complete：判断磁盘上的文件是否是「完整的下载结果」
 *
 * 用途有两个：① 复用已有文件前先验（半截文件不能当成功，否则截断 PDF 会被写进 epdf/ppdf）；
 * ② 下载结束后验（CDN 会回 200 + HTML 错误页）。
 * 图片看文件头魔数；PDF 除了 %PDF- 头，还要求尾部 2KB 内出现 %%EOF（截断的 PDF 没有它）。
 * 判断保守：认不出就当不完整，重新下载（代价只是一次重下，比把坏文件入库安全）。
 */
function file_looks_complete(string $file, bool $isImg): bool
{
    clearstatcache(true, $file);
    if (!is_file($file) || (int) @filesize($file) < 32) {
        return false;
    }
    $fh = @fopen($file, 'rb');
    if (!$fh) {
        return false;
    }
    $head = (string) fread($fh, 16);
    $size = (int) @filesize($file);
    fseek($fh, max(0, $size - 2048));
    $tail = (string) fread($fh, 2048);
    fclose($fh);

    if ($isImg) {
        // JPEG / PNG / GIF / BMP / WEBP 的魔数；对不上（例如 HTML 错误页）就判失败
        return strncmp($head, "\xFF\xD8", 2) === 0
            || strncmp($head, "\x89PNG", 4) === 0
            || strncmp($head, 'GIF8', 4) === 0
            || strncmp($head, 'BM', 2) === 0
            || (strncmp($head, 'RIFF', 4) === 0 && strpos($head, 'WEBP') !== false);
    }
    // PDF：头必须是 %PDF-，且文件尾有 %%EOF（半截文件一定缺这个结束标记）
    return strncmp($head, '%PDF-', 5) === 0 && strpos($tail, '%%EOF') !== false;
}

/** read_stop_requested：读取批次停止标记（stop.json 由后台接口写入） */
function read_stop_requested(string $dir): bool
{
    return is_file($dir . 'stop.json');
}

/** remove_part_files：删除被取消任务对应的半截下载文件，避免强杀残留 */
function remove_part_files(\app\admin\service\CrawlerImportService $service, array $tasks, array $ids): void
{
    foreach ($ids as $id) {
        $t = $tasks[$id] ?? null;
        if (!is_array($t)) {
            continue;
        }
        $isImg = ($t['type'] ?? '') === 'img';
        $target = $isImg
            ? $service->imageTarget((string) $t['sku'], (string) $t['url'])
            : $service->pdfTarget((string) $t['sku']);
        @unlink($target['file'] . '.part');
    }
}

/** cancel_pending：把剩余任务记成「已取消」写进 done.jsonl，并清掉半截文件 */
function cancel_pending(\app\admin\service\CrawlerImportService $service, string $dir, array $tasks, array &$doneIds, array $ids): void
{
    $append = '';
    foreach ($ids as $id) {
        if (isset($doneIds[$id])) {
            continue;
        }
        $append .= json_encode(['id' => $id, 'ok' => false, 'cancelled' => true, 'msg' => '运营手动停止下载'], JSON_UNESCAPED_UNICODE) . "\n";
        $doneIds[$id] = true;
    }
    if ($append !== '') {
        @file_put_contents($dir . 'done.jsonl', $append, FILE_APPEND | LOCK_EX);
    }
    remove_part_files($service, $tasks, $ids);
}

/**
 * process_batch_resources：一个批次目录的资源任务，本轮按并行波次消化
 *
 * @param array $deferred 本轮内失败过的任务 id（同一轮不再重试，等下次 cron 调用再试 = 天然退避，
 *                        避免并发突发被 CDN 软拦时 3 次快速重试全落在同一个窗口里全挂）
 * @return bool 本轮是否处理过任务
 */
function process_batch_resources(\app\admin\service\CrawlerImportService $service, string $dir, array &$deferred = []): bool
{
    $deadHosts = [];   // 主机 => 连败次数（本批内累计，达阈值后同域名任务直接判失败，不再白等超时）
    $tasksFile = $dir . 'tasks.jsonl';
    if (!is_file($tasksFile)) {
        return false;
    }

    // ---- 读任务清单（id => task，类型/回填字段从这里回查） ---- //
    $tasks = [];
    foreach (preg_split('/\r?\n/', (string) @file_get_contents($tasksFile)) as $ln) {
        $ln = trim($ln);
        if ($ln === '') {
            continue;
        }
        $t = json_decode($ln, true);
        if (is_array($t) && !empty($t['id'])) {
            $tasks[$t['id']] = $t;
        }
    }

    // ---- 读已完成结果 + 重试计数 ---- //
    $doneIds = [];
    $recent = [];
    $doneFile = $dir . 'done.jsonl';
    if (is_file($doneFile)) {
        foreach (preg_split('/\r?\n/', (string) @file_get_contents($doneFile)) as $ln) {
            $d = json_decode(trim($ln), true);
            if (is_array($d) && !empty($d['id'])) {
                $doneIds[$d['id']] = true;
                if (!empty($d['cancelled'])) {
                    continue;
                }
                $t = $tasks[$d['id']] ?? null;
                $recent[] = ['sku' => $t['sku'] ?? $d['id'], 'type' => $t['type'] ?? '', 'ok' => !empty($d['ok'])];
            }
        }
    }
    $stateFile = $dir . 'state.json';
    $retries = is_file($stateFile) ? (array) json_decode((string) @file_get_contents($stateFile), true) : [];

    // ---- 待处理 = 全部任务 - 已处理 ---- //
    $pendingIds = [];
    foreach (array_keys($tasks) as $id) {
        if (!isset($doneIds[$id])) {
            $pendingIds[] = $id;
        }
    }
    if (read_stop_requested($dir)) {
        // 运营已点停止：剩余任务直接记取消，下一轮 cron 不再捡回去下载
        cancel_pending($service, $dir, $tasks, $doneIds, $pendingIds);
        \app\admin\service\CrawlerImportService::writeProgress($dir, ['stopped' => 1, 'stop_requested' => 0]);
        flush_counters($dir, $tasks, $doneFile);
        return false;
    }
    if (!$pendingIds) {
        flush_counters($dir, $tasks, $doneFile);   // 补一次计数（保留 stage/summary）
        return false;
    }

    $doneAppend = '';
    $processed = 0;
    $cancelledIds = [];   // 本波被运营中断的 in-flight 任务，单独记「已取消」

    // ---- 按 12 路一波并行消化，直到本轮额度用完或没有待处理 ---- //
    while ($processed < MAX_TASKS_PER_ROUND && $pendingIds) {
        if (read_stop_requested($dir)) {
            // 波次之间收到停止请求：取消全部剩余任务并退出本轮循环
            cancel_pending($service, $dir, $tasks, $doneIds, $pendingIds);
            \app\admin\service\CrawlerImportService::writeProgress($dir, ['stopped' => 1]);
            break;
        }
        // 取下一波：跳过本轮内失败过的任务（它们留在队列里，下次 cron 调用再试 = 天然退避）
        $wave = [];
        $rest = [];
        foreach (array_splice($pendingIds, 0, PARALLEL * 3) as $id) {
            if (isset($deferred[$id]) || count($wave) >= PARALLEL) {
                $rest[] = $id;
            } else {
                $wave[] = $id;
            }
        }
        $pendingIds = array_merge($rest, $pendingIds);
        if (!$wave) {
            break;   // 剩下的全是本轮让路的 → 交给下次 cron 调用
        }
        $instant = [];    // id => 目标数组（文件已存在，无需下载）| false（本轮失败）
        $handles = [];    // id => ['ch','fp','dest','task','target']（需 curl 下载的）

        $mh = curl_multi_init();
        foreach ($wave as $id) {
            $t = $tasks[$id];
            $tries = (int) ($retries[$id] ?? 0);
            if ($tries >= MAX_RETRIES) {
                // 已到重试上限：直接记永久失败，不再尝试
                $doneAppend .= json_encode(['id' => $id, 'ok' => false, 'final' => true, 'msg' => '重试 ' . $tries . ' 次仍失败'], JSON_UNESCAPED_UNICODE) . "\n";
                $processed++;
                continue;
            }

            // 主机熔断：本轮内某域名连续多次连不上（实测 molex.com 30s 0 字节），后续同域名任务直接判失败，
            // 不再逐个白等超时——否则 394 个死链会拖住整个队列数小时
            $host = (string) parse_url((string) $t['url'], PHP_URL_HOST);
            if ($host !== '' && (int) ($deadHosts[$host] ?? 0) >= DEAD_HOST_THRESHOLD) {
                $doneAppend .= json_encode(['id' => $id, 'ok' => false, 'final' => true,
                    'msg' => '域名 ' . $host . ' 不可达（已熔断，需另行补传）'], JSON_UNESCAPED_UNICODE) . "\n";
                $processed++;
                continue;
            }

            // 目标解析：图片按 URL 扩展名落 img_1.ext，PDF 固定 datasheet.pdf
            $isImg = ($t['type'] ?? '') === 'img';
            $target = $isImg ? $service->imageTarget((string) $t['sku'], (string) $t['url']) : $service->pdfTarget((string) $t['sku']);
            // ⚠ 不能只看「文件在不在」：上次卡死被杀会留下半截文件（实测 208896/81920 字节），
            //   直接复用就会把截断的 PDF 当成功记进库。必须验内容签名，不完整就重新下
            if ($target['exists'] && file_looks_complete($target['file'], $isImg)) {
                $instant[$id] = $target;   // 重复导入/重试：文件完整，只回填字段
                continue;
            }
            if (!is_dir(dirname($target['file'])) && !@mkdir(dirname($target['file']), 0755, true) && !is_dir(dirname($target['file']))) {
                $instant[$id] = false;   // 目录建不出来（权限）→ 记失败走重试
                continue;
            }

            // 先写 .part，下载校验通过后再 rename 成正式文件名（半截文件永远不会被当成完整文件）
            $part = $target['file'] . '.part';
            $fp = @fopen($part, 'wb');
            if (!$fp) {
                $instant[$id] = false;
                continue;
            }
            $url = (string) $t['url'];
            $host = (string) parse_url($url, PHP_URL_HOST);
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL              => (strpos($url, '//') === 0 ? 'https:' . $url : $url),
                CURLOPT_FILE             => $fp,
                CURLOPT_FOLLOWLOCATION   => true,
                CURLOPT_MAXREDIRS        => 3,
                // PDF 大且 CDN 慢（实测 29MB 的 datasheet 约 350KB/s，需 ~85 秒），单连接超时放宽到 180 秒
                CURLOPT_TIMEOUT          => $isImg ? 20 : 35,   // 慢站（Mouser 实测 6s/图）留足余量，真死链 35s 也就失败
                CURLOPT_CONNECTTIMEOUT   => 10,
                // ⚠ 卡死的真因就在这里：huaqiu CDN 会「连接还在、但一点数据都不再吐」，
                //   这种半开连接不会触发 TIMEOUT（只是没数据），必须用低速阈值判死，否则 curl_multi 会一直等
                CURLOPT_LOW_SPEED_LIMIT  => 1024,   // 低于 1KB/s 持续 30 秒即中断
                CURLOPT_LOW_SPEED_TIME   => 30,
                CURLOPT_USERAGENT        => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36',
                CURLOPT_REFERER          => $host !== '' ? 'https://' . $host . '/' : '',
                CURLOPT_SSL_VERIFYPEER   => false,
                CURLOPT_SSL_VERIFYHOST   => 0,
                CURLOPT_NOPROGRESS       => false,
                CURLOPT_PROGRESSFUNCTION => function ($ch, $dlTotal, $dlNow) use ($isImg) {
                    return $isImg ? ($dlNow > 10 * 1024 * 1024 ? 1 : 0) : ($dlNow > 60 * 1024 * 1024 ? 1 : 0);
                },
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$id] = ['ch' => $ch, 'fp' => $fp, 'dest' => $target['file'], 'part' => $part, 'target' => $target, 'aborted' => false];
        }

        // ---- 执行本波并行下载 ---- //
        if ($handles) {
            // waveLoop：跑完一波并行下载，返回后 $handles 里带 aborted 标记的即「被强制收尾」的
            $waveStart = time();
            $finished = [];   // id => true（curl_multi_info_read 报过完成的）
            while (true) {
                $mstat = curl_multi_exec($mh, $active);
                // curl_multi_info_read：真正「哪几个传输结束了」的唯一可靠来源，
                // 单靠 $active 归零判断不了卡死的连接（实测 active 会永远停在 1）
                while (($msg = curl_multi_info_read($mh)) !== false) {
                    foreach ($handles as $hid => $hh) {
                        if ($hh['ch'] === $msg['handle']) {
                            $finished[$hid] = true;
                            break;
                        }
                    }
                }
                if (!$active) {
                    break;   // 全部结束
                }
                $sel = curl_multi_select($mh, 0.5);
                // ⚠ select 返回 -1 表示「没有可等待的 fd」，此时必须主动让出 CPU，
                //   否则老版本 libcurl（本机 7.29）会变成每秒上千次的空转（实测 60 秒 12643 圈）
                if ($sel === -1) {
                    usleep(10000);
                }
                // 运营点停止后 0.5 秒内生效：摘掉所有未完成句柄，半截文件走统一清理
                if (read_stop_requested($dir)) {
                    foreach ($handles as $hid => $hh) {
                        if (!$hh['aborted']) {
                            $handles[$hid]['aborted'] = true;
                            $cancelledIds[$hid] = true;
                            curl_multi_remove_handle($mh, $hh['ch']);
                        }
                    }
                    break;
                }
                // 墙钟守卫：本波超过 WAVE_MAX_SECONDS 仍未结束 → 把未完成的句柄强制摘掉，
                // 记失败让路给下次 cron，绝不允许一波卡死拖住整个队列（曾致队列冻结 5 分钟以上）
                if (time() - $waveStart >= WAVE_MAX_SECONDS) {
                    foreach ($handles as $hid => $hh) {
                        if (!isset($finished[$hid]) && !$hh['aborted']) {
                            $handles[$hid]['aborted'] = true;
                            curl_multi_remove_handle($mh, $hh['ch']);
                        }
                    }
                    break;
                }
                if ($mstat !== CURLM_OK) {
                    break;   // multi 层报错（罕见），按完成情况收尾
                }
            }

            foreach ($handles as $id => $h) {
                $code = (int) curl_getinfo($h['ch'], CURLINFO_RESPONSE_CODE);
                if (!$h['aborted']) {
                    curl_multi_remove_handle($mh, $h['ch']);
                }
                curl_close($h['ch']);
                // ⚠ 必须**先 fclose 再量大小**：小文件（<4KB）此时还整个躺在 stdio 缓冲区里，
                //   先 filesize() 会读到 0 → 全部误判失败（13 张小缩略图反复失败的根因）
                fclose($h['fp']);
                clearstatcache(true, $h['part']);   // 重试复用同一路径，清掉上一次的 stat 缓存
                $ok = !$h['aborted'] && $code === 200 && @filesize($h['part']) > 0;
                // 内容签名校验（CDN 会回 200 + HTML 错误页；半截文件也不能要）
                if ($ok) {
                    $ok = file_looks_complete($h['part'], (($tasks[$id]['type'] ?? '') === 'img'));
                }
                if ($ok) {
                    @rename($h['part'], $h['dest']);   // 校验通过才落到正式文件名
                } else {
                    @unlink($h['part']);              // 失败一律清掉半截文件
                }
                $instant[$id] = $ok ? $h['target'] : false;
            }
        }
        curl_multi_close($mh);

        // ---- 字段回填（顺序执行，纯本地 UPDATE，很快）+ 结果记账 ---- //
        // 统计每个域名的连败次数（供下一波熔断判断）
        foreach ($wave as $id) {
            if (!isset($instant[$id]) || $instant[$id] !== false) {
                continue;
            }
            $h = (string) parse_url((string) $tasks[$id]['url'], PHP_URL_HOST);
            if ($h !== '') {
                $deadHosts[$h] = (int) ($deadHosts[$h] ?? 0) + 1;
            }
        }

        foreach ($instant as $id => $target) {
            $t = $tasks[$id];
            $ok = false;
            if (is_array($target) && (int) ($t['goods_id'] ?? 0) > 0) {
                try {
                    if (($t['type'] ?? '') === 'img') {
                        $service->applyImageFields((int) $t['goods_id'], (string) $t['sku'], $target['dbPath']);
                    } else {
                        $service->applyPdfFields((int) $t['goods_id'], (string) $t['sku'], $target['dbPath']);
                    }
                    $ok = true;
                } catch (\Throwable $e) {
                    $ok = false;
                }
            }
            if (isset($cancelledIds[$id])) {
                // 运营手动中断：记「已取消」而不是失败，不触发重试
                $doneAppend .= json_encode(['id' => $id, 'ok' => false, 'cancelled' => true, 'msg' => '运营手动停止下载'], JSON_UNESCAPED_UNICODE) . "\n";
            } elseif ($ok) {
                $doneAppend .= json_encode(['id' => $id, 'ok' => true], JSON_UNESCAPED_UNICODE) . "\n";
            } else {
                // 失败：计数 +1；没到上限保持 pending（下次 cron 调用再试），到上限记永久失败
                $deferred[$id] = 1;   // 本轮让路，下次调用再试（退避，避开同一个 CDN 拦截窗口）
                $retries[$id] = (int) ($retries[$id] ?? 0) + 1;
                if ($retries[$id] >= MAX_RETRIES) {
                    $doneAppend .= json_encode(['id' => $id, 'ok' => false, 'final' => true, 'msg' => '下载失败（已重试 ' . MAX_RETRIES . ' 次）'], JSON_UNESCAPED_UNICODE) . "\n";
                }
            }
            $processed++;
        }
        // 被中断的任务再兜底清一次 .part（正常分支已 unlink，强杀残留也在这里扫掉）
        if ($cancelledIds) {
            remove_part_files($service, $tasks, array_keys($cancelledIds));
        }

        // ---- 每波落盘一次 + 刷计数（一波 12 个几秒内完成，进度条滚动流畅） ---- //
        if ($doneAppend !== '') {
            @file_put_contents($doneFile, $doneAppend, FILE_APPEND | LOCK_EX);
            $doneAppend = '';
        }
        @file_put_contents($stateFile, json_encode($retries, JSON_UNESCAPED_UNICODE), LOCK_EX);
        flush_counters($dir, $tasks, $doneFile);

        // ⚠ 不影响网站性能：每波之间强制歇 0.3 秒——限制 MySQL 回填节奏与出网带宽占用，
        //   12 路并发×0.3s 间歇仍比串行快一个数量级，但 CPU/DB 峰值被压平
        usleep(300000);
    }

    if ($doneAppend !== '') {
        @file_put_contents($doneFile, $doneAppend, FILE_APPEND | LOCK_EX);
    }
    @file_put_contents($stateFile, json_encode($retries, JSON_UNESCAPED_UNICODE), LOCK_EX);
    flush_counters($dir, $tasks, $doneFile);

    return $processed > 0;
}

/**
 * flush_counters：按 done.jsonl 现状重算分项计数并写 progress（合并写，保留作业 stage/summary）
 */
function flush_counters(string $dir, array $tasks, string $doneFile): void
{
    $doneIds = [];
    $recent = [];
    if (is_file($doneFile)) {
        foreach (preg_split('/\r?\n/', (string) @file_get_contents($doneFile)) as $ln) {
            $d = json_decode(trim($ln), true);
            if (is_array($d) && !empty($d['id'])) {
                $doneIds[$d['id']] = true;
                if (!empty($d['cancelled'])) {
                    continue;
                }
                $t = $tasks[$d['id']] ?? null;
                $recent[] = ['sku' => $t['sku'] ?? $d['id'], 'type' => $t['type'] ?? '', 'ok' => !empty($d['ok'])];
            }
        }
    }
    write_counters($dir, $tasks, $doneIds, $recent);
}

/**
 * write_counters：按类型汇总资源计数并写 progress（合并写，保留作业 stage/summary）
 */
function write_counters(string $dir, array $tasks, array $doneIds, array $recent): void
{
    $totalImg = 0;
    $totalPdf = 0;
    $okImg = 0;
    $okPdf = 0;
    $failImg = 0;
    $failPdf = 0;
    $doneAll = 0;
    foreach ($tasks as $id => $t) {
        $isImg = ($t['type'] ?? '') === 'img';
        $isImg ? $totalImg++ : $totalPdf++;
        if (isset($doneIds[$id])) {
            $doneAll++;
            $isImg ? $okImg++ : $okPdf++;
        }
    }
    // 永久失败与手动取消单独数：从 ok 里扣除，取消不算失败
    $cancelled = 0;
    if (is_file($dir . 'done.jsonl')) {
        foreach (preg_split('/\r?\n/', (string) @file_get_contents($dir . 'done.jsonl')) as $ln) {
            $d = json_decode(trim($ln), true);
            if (!is_array($d) || empty($d['id'])) {
                continue;
            }
            $t = $tasks[$d['id']] ?? ['type' => ''];
            if (!empty($d['cancelled'])) {
                $cancelled++;
                if (($t['type'] ?? '') === 'img') {
                    $okImg--;
                } else {
                    $okPdf--;
                }
                continue;
            }
            if (!empty($d['final'])) {
                if (($t['type'] ?? '') === 'img') {
                    $failImg++;
                    $okImg--;
                } else {
                    $failPdf++;
                    $okPdf--;
                }
            }
        }
    }
    \app\admin\service\CrawlerImportService::writeProgress($dir, [
        'total'      => count($tasks),
        'done_ok'    => max(0, $doneAll - $failImg - $failPdf - $cancelled),
        'done_fail'  => $failImg + $failPdf,
        'cancelled'  => $cancelled,
        'pending'    => max(0, count($tasks) - $doneAll),
        'total_img'  => $totalImg,
        'ok_img'     => max(0, $okImg),
        'fail_img'   => $failImg,
        'total_pdf'  => $totalPdf,
        'ok_pdf'     => max(0, $okPdf),
        'fail_pdf'   => $failPdf,
        'recent'     => array_slice(array_reverse($recent), 0, 8),   // 最近的排前面
        'updated_at' => date('Y-m-d H:i:s'),
    ]);
}

/* ================================ 主流程：连续消化 ================================ */

$runtime = rtrim((string) app()->getRootPath(), '/\\') . DIRECTORY_SEPARATOR . 'runtime';
$rootDir = $runtime . DIRECTORY_SEPARATOR . 'crawler_import';
if (!is_dir($rootDir)) {
    exit(0);   // 还没有任何导入批次
}

// 下载与回填复用导入服务里的同一套实现（路径/字段口径天然一致）
$service = \app()->make(\app\admin\service\CrawlerImportService::class);

$deferred = [];   // 本轮内失败过的任务（跨批次共享：本次调用内不再重试，下次 cron 再来）
$startedAt = time();
do {
    // 收集「有活」的批次目录：导入作业没跑完的、或资源还有积压的
    $batches = [];
    foreach (glob($rootDir . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) as $dir) {
        $dir .= DIRECTORY_SEPARATOR;
        $progressFile = $dir . 'progress.json';
        $progress = is_file($progressFile) ? json_decode((string) @file_get_contents($progressFile), true) : null;

        $hasJob = is_file($dir . 'job.json')
            && (!is_array($progress) || !in_array(($progress['stage'] ?? ''), ['done', 'failed'], true));
        $hasTasks = is_file($dir . 'tasks.jsonl');
        if ($hasJob) {
            $batches[] = $dir;   // 作业没跑完（资源队列可能随导入产生）
            continue;
        }
        // ⚠ 不信任 progress.json 里缓存的 pending（手工重置/中途改账会失真）：凡有 tasks.jsonl 就收集，
        //   完成与否由 process_batch_resources 对照 done.jsonl 实判（没活时它秒退，成本可忽略）
        if ($hasTasks) {
            $batches[] = $dir;
        }
    }
    if (!$batches) {
        break;   // 没活了 → 结束本次调用
    }

    $didWork = false;
    sort($batches);
    foreach ($batches as $dir) {
        // ① 导入作业优先（runJob 内部有防重入与进度写盘）
        if (is_file($dir . 'job.json')) {
            $service->runJob($dir);
            $didWork = true;
        }
        // ② 该批次的资源队列（导入中/导入后都可能已有任务）
        if (process_batch_resources($service, $dir, $deferred)) {
            $didWork = true;
        }
        if (time() - $startedAt > LOOP_MAX_SECONDS) {
            break;
        }
    }

    if (!$didWork || time() - $startedAt > LOOP_MAX_SECONDS) {
        break;
    }
    sleep(LOOP_SLEEP);
} while (true);

exit(0);
