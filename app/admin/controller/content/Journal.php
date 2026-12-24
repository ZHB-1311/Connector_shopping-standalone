<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai  <1902822973@qq.com>
// +----------------------------------------------------------------------

use app\admin\controller\Base;
namespace app\admin\controller\content;


use app\admin\service\JournalService;
use think\facade\View;
use app\common\model\goods\JournalCate;
use app\common\model\goods\Journal as JournalModel;
use think\facade\Db;

class Journal extends Base


{
    /**
     * 获取列表
     */
    public function index(JournalService $journalService)
    {

        $list = $journalService->getJournalList(input('param.'));

        return jsonReturn(0, 'success',  $list['data']  );
    }

    public function add(JournalService $journalService){
        if (request()->isPost()) {

            return json($journalService->addJournal(input('post.'), 'add'));
        }

        return jsonReturn(0, 'success', $journalService->getJournal());

    }

    /**
     * 编辑
     */
    public function edit(JournalService $journalService)
    {
        if (request()->isPost()) {

            return json($journalService->editJournal(input('post.'), 'edit'));
        }

        return json($journalService->getEditJournal(input('param.id')));
    }

    public function cate(JournalService $journalService){

        return json($journalService->cate(input('get.')));
    }

    /**
     * 删除
     */
    public function del(JournalService $journalService)
    {
        return json($journalService->delJournal(input('param.id')));
    }

    public function reach(JournalService $journalService){

        return json($journalService->reachPic(input('post.')));
    }




    public function move(JournalService $journalService){

        return json($journalService->move(input('post.')));
    }

    public function copy(JournalService $journalService){

        return json($journalService->copy(input('post.')));
    }

    public function cates(JournalService $journalService){
        $JournalCate = new JournalCate();
        $jou = new JournalModel();

        $list =$JournalCate->getAllList([], "*", "sort asc , id asc")['data'];

        foreach($list  as $k=>$v){

            $list[$k]['count'] =$jou->where([['cate_id', 'regexp', '\\b'.$v['id'].'\\b'],['sid','=',0]])->count();



        }
        return jsonReturn(0, 'success', makeTree($list->toArray()));
    }
    public function cateadd(JournalService $journalService){
        if (request()->isPost()) {

            return json($journalService->cateadd(input('post.'), 'add'));
        }

        return jsonReturn(0, 'success', []);

    }
    public function catedel(JournalService $journalService)
    {
        return json($journalService->catedel(input('param.id')));
    }

    /**
     * 编辑
     */
    public function cateedit(JournalService $journalService)
    {
        if (request()->isPost()) {

            return json($journalService->cateedit(input('post.'), 'edit'));
        }

        return json($journalService->getCateEdit(input('param.id')));
    }

    public function cateSortUpdate(JournalService $journalService){
        $journalService->sortUpdate(input('post.')) ;
        return jsonReturn(0, 'success', []);
    }

    /**
     * 保证返回合法 UTF-8 字符串（兼容 GBK 输入）
     */
    private function utf8($s)
    {
        $s = (string)$s;
        if (mb_check_encoding($s, 'UTF-8')) {
            return $s;
        }
        $c = mb_convert_encoding($s, 'UTF-8', 'GBK');
        return mb_check_encoding($c, 'UTF-8') ? $c : '';
    }

    /**
     * 读取某期刊的 address（原始 JSON 数组）
     */
    private function journalAddress($jid)
    {
        $raw = Db::name('journal')->where('id', $jid)->value('address');
        if ($raw === null || $raw === '') {
            return [];
        }
        $arr = json_decode($raw, true);
        return is_array($arr) ? $arr : [];
    }

    /**
     * 写入某期刊的 address（原生 Db::update，含 update_time）
     * 返回 int: >0 成功, -1 编码失败(拒绝写入), 0 未变更
     */
    private function saveAddress($jid, array $address)
    {
        $json = json_encode($address, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || $json === '') {
            return -1;   // 编码失败，绝不写入空值
        }
        return (int)Db::name('journal')->where('id', $jid)->update([
            'address'     => $json,
            'update_time' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * 期刊海报 列表（JSON，供后台 Vue 弹窗使用）
     */
    public function posterList()
    {
        $name  = trim((string)input('param.name', ''));
        $jid   = (int)input('param.jid', 0);
        $dup   = trim((string)input('param.dup', ''));
        $page  = max(1, (int)input('param.page', 1));
        $limit = max(1, (int)input('param.limit', 20));

        $normImg = function ($u) {
            $u = strtolower(trim((string)$u));
            $u = preg_replace('#^https?://(www\.)?#i', '', $u);
            $u = preg_replace('#^//#', '', $u);
            $q = strpos($u, '?');
            if ($q !== false) { $u = substr($u, 0, $q); }
            $h = strpos($u, '#');
            if ($h !== false) { $u = substr($u, 0, $h); }
            return rtrim($u, '/');
        };
        $normName = function ($t) {
            return trim(preg_replace('/\s+/u', ' ', trim((string)$t)));
        };

        $rows = Db::name('journal')->field('id,name,address')->where([
            ['status', '=', 1],
            ['sid', '=', 0],
        ])->order('ord asc, id desc')->select();

        $allPosters = [];
        $imgCount = [];
        $nameCount = [];
        foreach ($rows as $j) {
            $address = json_decode($j['address'], true);
            if (!is_array($address)) {
                continue;
            }
            foreach ($address as $idx => $item) {
                $img = isset($item['img']) ? $item['img'] : '';
                $txt = isset($item['txt']) ? $item['txt'] : '';
                $nimg = $img !== '' ? $normImg($img) : '';
                $ntxt = $txt !== '' ? $normName($txt) : '';
                $allPosters[] = [
                    'jid'   => $j['id'],
                    'jname' => $j['name'],
                    'idx'   => $idx,
                    'txt'   => $txt,
                    'img'   => $img,
                    'nimg'  => $nimg,
                    'ntxt'  => $ntxt,
                    'time'  => isset($item['time']) ? $item['time'] : '',
                ];
                if ($nimg !== '') {
                    $imgCount[$nimg] = isset($imgCount[$nimg]) ? $imgCount[$nimg] + 1 : 1;
                }
                if ($ntxt !== '') {
                    $nameCount[$ntxt] = isset($nameCount[$ntxt]) ? $nameCount[$ntxt] + 1 : 1;
                }
            }
        }

        $results = [];
        foreach ($allPosters as $p) {
            if ($jid > 0 && (int)$p['jid'] != $jid) {
                continue;
            }
            if ($name !== '' && stripos($p['txt'], $name) === false) {
                continue;
            }
            if ($dup === 'img' && ($p['nimg'] === '' || (isset($imgCount[$p['nimg']]) && $imgCount[$p['nimg']] < 2))) {
                continue;
            }
            if ($dup === 'name' && ($p['ntxt'] === '' || (isset($nameCount[$p['ntxt']]) && $nameCount[$p['ntxt']] < 2))) {
                continue;
            }
            // 附带全局重复计数：前端据此给重复项上色/标组，无需再调后端
            $p['img_total']  = $p['nimg'] !== '' ? (int)($imgCount[$p['nimg']] ?? 0) : 0;
            $p['name_total'] = $p['ntxt'] !== '' ? (int)($nameCount[$p['ntxt']] ?? 0) : 0;
            $results[] = $p;
        }

        // 开启重复筛选时按重复键聚拢排序，相同图片/名称在列表里相邻成组，一眼可分
        if ($dup === 'img' || $dup === 'name') {
            $gk = $dup === 'img' ? 'nimg' : 'ntxt';
            usort($results, function ($a, $b) use ($gk) {
                if (($a[$gk] ?? '') !== ($b[$gk] ?? '')) {
                    return strcmp($a[$gk] ?? '', $b[$gk] ?? '');
                }
                return (int)$a['jid'] <=> (int)$b['jid'];
            });
        }

        $total = count($results);
        $pageSlice = array_slice($results, ($page - 1) * $limit, $limit);

        return jsonReturn(0, 'success', [
            'list'  => $pageSlice,
            'total' => $total,
            'page'  => $page,
            'limit' => $limit,
        ]);
    }

    /**
     * 期刊下的海报 查询（独立页，自包含 HTML，分页 + 按期刊筛选）
     */
    public function posterSearch()
    {
        $name = trim((string)input('get.name', ''));
        $jid  = (int)input('get.jid', 0);
        $dup  = trim((string)input('get.dup', ''));
        $page = max(1, (int)input('get.page', 1));
        $limit = max(1, (int)input('get.limit', 30));

        $allJournals = Db::name('journal')->field('id,name')->where([
            ['status', '=', 1],
            ['sid', '=', 0],
        ])->order('ord asc, id desc')->select();
        $esc = function ($v) {
            return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        };

        $fopts = '<option value="0">全部期刊</option>';
        foreach ($allJournals as $j) {
            $sel = ((int)$j['id'] == $jid) ? ' selected' : '';
            $fopts .= '<option value="' . (int)$j['id'] . '"' . $sel . '>' . $esc($j['name']) . '</option>';
        }
        $jopts = '<option value="">请选择目标期刊</option>';
        foreach ($allJournals as $j) {
            $jopts .= '<option value="' . (int)$j['id'] . '">' . $esc($j['name']) . '</option>';
        }

        $rows = Db::name('journal')->field('id,name,address')->where([
            ['status', '=', 1],
            ['sid', '=', 0],
        ])->order('ord asc, id desc')->select();

        // 全部海报 + 频率统计（用于重复筛选）
        $normImg = function ($u) {
            $u = strtolower(trim((string)$u));
            $u = preg_replace('#^https?://(www\.)?#i', '', $u);
            $u = preg_replace('#^//#', '', $u);
            $q = strpos($u, '?');
            if ($q !== false) { $u = substr($u, 0, $q); }
            $h = strpos($u, '#');
            if ($h !== false) { $u = substr($u, 0, $h); }
            return rtrim($u, '/');
        };
        $normName = function ($t) {
            return trim(preg_replace('/\s+/u', ' ', trim((string)$t)));
        };
        $allPosters = [];
        $imgCount = [];
        $nameCount = [];
        foreach ($rows as $j) {
            $address = json_decode($j['address'], true);
            if (!is_array($address)) {
                continue;
            }
            foreach ($address as $idx => $item) {
                $img = isset($item['img']) ? $item['img'] : '';
                $txt = isset($item['txt']) ? $item['txt'] : '';
                $nimg = $img !== '' ? $normImg($img) : '';
                $ntxt = $txt !== '' ? $normName($txt) : '';
                $allPosters[] = [
                    'jid'   => $j['id'],
                    'jname' => $j['name'],
                    'idx'   => $idx,
                    'txt'   => $txt,
                    'img'   => $img,
                    'nimg'  => $nimg,
                    'ntxt'  => $ntxt,
                    'time'  => isset($item['time']) ? $item['time'] : '',
                ];
                if ($nimg !== '') {
                    $imgCount[$nimg] = isset($imgCount[$nimg]) ? $imgCount[$nimg] + 1 : 1;
                }
                if ($ntxt !== '') {
                    $nameCount[$ntxt] = isset($nameCount[$ntxt]) ? $nameCount[$ntxt] + 1 : 1;
                }
            }
        }

        // 应用筛选：期刊 / 名称 / 重复
        $results = [];
        foreach ($allPosters as $p) {
            if ($jid > 0 && (int)$p['jid'] != $jid) {
                continue;
            }
            if ($name !== '' && stripos($p['txt'], $name) === false) {
                continue;
            }
            if ($dup === 'img' && ($p['nimg'] === '' || (isset($imgCount[$p['nimg']]) && $imgCount[$p['nimg']] < 2))) {
                continue;
            }
            if ($dup === 'name' && ($p['ntxt'] === '' || (isset($nameCount[$p['ntxt']]) && $nameCount[$p['ntxt']] < 2))) {
                continue;
            }
            $results[] = $p;
        }

        $total = count($results);
        $totalPages = max(1, (int)ceil($total / $limit));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $pageSlice = array_slice($results, ($page - 1) * $limit, $limit);

        $rowsHtml = '';
        foreach ($pageSlice as $r) {
            $time = $r['time'] ? date('Y-m-d H:i', (int)$r['time']) : '';
            $rowsHtml .= '<tr>'
                . '<td>' . $esc($r['jname']) . '</td>'
                . '<td><img src="' . $esc($r['img']) . '" class="pimg" loading="lazy"></td>'
                . '<td>' . $esc($r['txt']) . '</td>'
                . '<td>' . $esc($time) . '</td>'
                . '<td class="ops">'
                . '<button class="op rn" data-jid="' . $r['jid'] . '" data-idx="' . $r['idx'] . '">重命名</button>'
                . '<button class="op mv" data-jid="' . $r['jid'] . '" data-idx="' . $r['idx'] . '">移动</button>'
                . '<button class="op del" data-jid="' . $r['jid'] . '" data-idx="' . $r['idx'] . '">删除</button>'
                . '</td>'
                . '</tr>';
        }
        if ($rowsHtml === '') {
            $rowsHtml = '<tr><td colspan="5" class="empty">无匹配结果</td></tr>';
        }

        $qs = function ($p) use ($name, $limit, $jid, $dup) {
            return '?name=' . urlencode($name) . '&jid=' . $jid . '&limit=' . $limit . '&dup=' . $dup . '&page=' . $p;
        };
        $pager = '';
        if ($totalPages > 1) {
            $pager = '<div class="pager">';
            if ($page > 1) {
                $pager .= '<a href="' . $esc($qs($page - 1)) . '">上一页</a>';
            }
            $nav = [];
            if ($totalPages <= 7) {
                for ($i = 1; $i <= $totalPages; $i++) {
                    $nav[] = $i;
                }
            } else {
                $nav[] = 1;
                $start = max(2, $page - 2);
                $end = min($totalPages - 1, $page + 2);
                if ($start > 2) {
                    $nav[] = '...';
                }
                for ($i = $start; $i <= $end; $i++) {
                    $nav[] = $i;
                }
                if ($end < $totalPages - 1) {
                    $nav[] = '...';
                }
                $nav[] = $totalPages;
            }
            foreach ($nav as $p) {
                if ($p === '...') {
                    $pager .= '<span class="dots">…</span>';
                } else {
                    $cls = ($p == $page) ? ' class="cur"' : '';
                    $pager .= '<a href="' . $esc($qs($p)) . '"' . $cls . '>' . $p . '</a>';
                }
            }
            if ($page < $totalPages) {
                $pager .= '<a href="' . $esc($qs($page + 1)) . '">下一页</a>';
            }
            if ($totalPages > 10) {
                $pager .= '<span class="jump">跳转<input type="number" id="jump-page" min="1" max="' . $totalPages . '" value="' . $page . '">页<button type="button" id="jump-btn">确定</button></span>';
            }
            $pager .= '</div>';
        }

        // 重复筛选链接（再次点击同一按钮即取消）
        $dupLink = function ($d) use ($name, $limit, $jid) {
            return '?name=' . urlencode($name) . '&jid=' . $jid . '&limit=' . $limit . '&dup=' . $d;
        };
        $imgDupHref = $dup === 'img' ? $dupLink('') : $dupLink('img');
        $nameDupHref = $dup === 'name' ? $dupLink('') : $dupLink('name');

        $html = '<!doctype html><html lang="zh-CN"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>期刊海报查询</title><style>'
            . 'body{font-family:"PingFang SC","Helvetica Neue",Helvetica,"Microsoft YaHei",Arial,sans-serif;background:#f0f2f5;margin:0;color:#303133;-webkit-font-smoothing:antialiased}'
            . '.page{padding:18px 20px}'
            . '.page-header{display:flex;align-items:center;margin-bottom:16px}'
            . '.page-header h2{margin:0;font-size:18px;color:#303133;font-weight:600}'
            . '.page-header .sub{font-size:13px;color:#909399;margin-left:12px;font-weight:400}'
            . '.card{background:#fff;border-radius:6px;padding:18px;box-shadow:0 2px 10px rgba(0,0,0,0.06)}'
            . '.search{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding-bottom:14px;border-bottom:1px solid #ebeef5;margin-bottom:14px}'
            . '.search input,.search select{height:34px;padding:0 12px;border:1px solid #dcdfe6;border-radius:4px;font-size:13px;color:#606266;background:#fff;outline:none;box-sizing:border-box}'
            . '.search input:focus,.search select:focus{border-color:#409EFF}'
            . '.search input{width:220px}.search select{width:180px}'
            . '.btn-primary{height:34px;padding:0 18px;background:#409EFF;border:1px solid #409EFF;border-radius:4px;color:#fff;font-size:13px;cursor:pointer;transition:background .2s;white-space:nowrap}'
            . '.btn-primary:hover{background:#66b1ff}'
            . '.btn-plain{height:32px;line-height:30px;padding:0 14px;background:#fff;border:1px solid #dcdfe6;border-radius:4px;color:#606266;font-size:13px;cursor:pointer;text-decoration:none;box-sizing:border-box;display:inline-block;white-space:nowrap}'
            . '.btn-plain:hover{color:#409EFF;border-color:#409EFF}'
            . '.btn-plain.on{color:#409EFF;border-color:#409EFF;background:#ecf5ff}'
            . 'table{width:100%;border-collapse:collapse;font-size:13px}'
            . 'th,td{padding:9px 12px;text-align:left;vertical-align:middle;border-bottom:1px solid #ebeef5}'
            . 'th{background:#fafafa;color:#909399;font-weight:500}'
            . 'tbody tr:hover{background:#f5f7fa}'
            . '.pimg{max-height:70px;border-radius:4px;cursor:zoom-in}'
            . '.empty{text-align:center;color:#909399;padding:30px}'
            . '.pager{margin-top:16px;display:flex;gap:6px;flex-wrap:wrap;align-items:center}'
            . '.pager a{text-decoration:none;color:#303133;border:1px solid #dcdfe6;padding:5px 12px;border-radius:4px;font-size:13px;background:#fff}'
            . '.pager a:hover{color:#409EFF;border-color:#409EFF}'
            . '.pager a.cur{background:#409EFF;color:#fff;border-color:#409EFF}'
            . '.pager .dots{color:#c0c4cc;padding:5px 4px}'
            . '.pager .jump{margin-left:8px;color:#606266;font-size:13px;display:flex;align-items:center;gap:6px}'
            . '.pager .jump input{width:52px;height:30px;padding:0 6px;border:1px solid #dcdfe6;border-radius:4px;box-sizing:border-box}'
            . '.pager .jump button{height:30px;padding:0 12px;cursor:pointer;border:1px solid #409EFF;background:#409EFF;color:#fff;border-radius:4px}'
            . '.ops{white-space:nowrap}.op{padding:5px 11px;margin-right:6px;cursor:pointer;border:1px solid #dcdfe6;background:#fff;border-radius:4px;font-size:12px;transition:all .2s}'
            . '.op:hover{opacity:.8}.op.rn{color:#409EFF;border-color:#409EFF}.op.mv{color:#e6a23c;border-color:#e6a23c}'
            . '.op.cp{color:#67c23a;border-color:#67c23a}.op.del{color:#f56c6c;border-color:#f56c6c}'
            . '.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:9999;align-items:center;justify-content:center}'
            . '.modal-overlay.show{display:flex}'
            . '.modal{background:#fff;border-radius:6px;padding:22px;width:420px;max-width:90%;box-shadow:0 8px 24px rgba(0,0,0,0.15)}'
            . '.modal h3{margin:0 0 16px;font-size:16px;color:#303133}'
            . '.modal .mrow{display:flex;gap:10px;align-items:center;margin-bottom:20px;font-size:14px}'
            . '.modal select{flex:1;height:34px;padding:0 10px;border:1px solid #dcdfe6;border-radius:4px;box-sizing:border-box}'
            . '.modal .btns{display:flex;gap:10px;justify-content:flex-end}'
            . '.modal .btn{padding:7px 18px;cursor:pointer;border-radius:4px;border:1px solid #dcdfe6;background:#fff;color:#606266;font-size:13px}'
            . '.modal .btn.ok{background:#409EFF;border-color:#409EFF;color:#fff}'
            . '.lightbox{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.88);z-index:10000;align-items:center;justify-content:center}'
            . '.lightbox.show{display:flex}'
            . '.lightbox img{max-width:92%;max-height:92%;object-fit:contain;border-radius:4px}'
            . '.lightbox .close{position:absolute;top:16px;right:24px;color:#fff;font-size:34px;cursor:pointer;line-height:1}'
            . '@media(max-width:900px){.search input{width:140px}.ops .op{margin-bottom:4px}}'
            . '</style></head><body><div class="page">'
            . '<div class="page-header"><h2>期刊海报查询<span class="sub">共 ' . $total . ' 个，第 ' . $page . '/' . $totalPages . ' 页</span></h2></div>'
            . '<div class="card">'
            . '<form class="search" method="get">'
            . '<input name="name" value="' . $esc($name) . '" placeholder="海报名称/公司名，留空显示全部">'
            . '<select name="jid">' . $fopts . '</select>'
            . '<input type="hidden" name="limit" value="' . $limit . '">'
            . '<input type="hidden" name="dup" value="' . $esc($dup) . '">'
            . '<a class="btn-plain' . ($dup === 'img' ? ' on' : '') . '" href="' . $esc($imgDupHref) . '">图片重复</a>'
            . '<a class="btn-plain' . ($dup === 'name' ? ' on' : '') . '" href="' . $esc($nameDupHref) . '">名称重复</a>'
            . '<button type="submit" class="btn-primary">查询</button>'
            . '</form>'
            . '<table><thead><tr><th>期刊</th><th>海报图片</th><th>名称</th><th>时间</th><th>操作</th></tr></thead><tbody>' . $rowsHtml . '</tbody></table>'
            . $pager
            . '</div>'
            . '</div>'
            . '<div class="modal-overlay" id="modal-overlay">'
            . '<div class="modal">'
            . '<h3 id="modal-title">选择目标期刊</h3>'
            . '<div class="mrow"><span>目标期刊：</span><select id="modal_target">' . $jopts . '</select></div>'
            . '<div class="btns">'
            . '<button class="btn cancel" id="modal-cancel">取消</button>'
            . '<button class="btn ok" id="modal-ok">确定</button>'
            . '</div>'
            . '</div></div>'
            . '<div class="lightbox" id="lightbox"><span class="close" id="lightbox-close">&times;</span><img id="lightbox-img" src="" alt=""></div>'
            . '<script>'
            . 'var TOTPAGES=' . $totalPages . ',CURPAGE=' . $page . ';'
            . '(function(){'
            . 'var cur={jid:0,idx:0,act:""};'
            . 'var ov=document.getElementById("modal-overlay"),mt=document.getElementById("modal_target"),title=document.getElementById("modal-title");'
            . 'function open(act,jid,idx){cur={jid:jid,idx:idx,act:act};mt.value="";var o=mt.options;for(var i=0;i<o.length;i++){if(o[i].value==jid){o[i].disabled=true;o[i].textContent+="（当前）";}else{o[i].disabled=false;}}'
            . 'title.textContent=(act=="mv"?"移动海报到":"复制海报到")+" 目标期刊";ov.classList.add("show");}'
            . 'function close(){ov.classList.remove("show");var o=mt.options;for(var i=0;i<o.length;i++){o[i].disabled=false;}}'
            . 'document.getElementById("modal-cancel").onclick=close;'
            . 'document.getElementById("modal-ok").onclick=function(){'
            . 'var t=mt.value;if(!t){alert("请选择目标期刊");return;}'
            . 'if(cur.act=="mv"&&t==cur.jid){alert("不能移动到当前期刊");return;}'
            . 'var url=cur.act=="mv"?"/admin/journal/posterMove":"/admin/journal/posterCopy";'
            . 'var body="jid="+encodeURIComponent(cur.jid)+"&idx="+encodeURIComponent(cur.idx)+"&target_jid="+encodeURIComponent(t);'
            . 'fetch(url,{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:body})'
            . '.then(function(r){return r.json()}).then(function(rr){if(rr.code===0){close();location.reload();}else{alert(rr.msg||"失败");}}).catch(function(){alert("网络错误");});'
            . '};'
            . 'var jb=document.getElementById("jump-btn");'
            . 'if(jb){jb.onclick=function(){var jp=document.getElementById("jump-page");var n=parseInt(jp.value,10);if(!n||n<1||n>TOTPAGES){alert("请输入有效页码");return;}var u=new URL(location.href);u.searchParams.set("page",n);location.href=u.href;};}'
            . 'var lb=document.getElementById("lightbox"),lbimg=document.getElementById("lightbox-img"),lbc=document.getElementById("lightbox-close");'
            . 'function lbClose(){lb.classList.remove("show");}'
            . 'lb.onclick=function(e){if(e.target===lb||e.target===lbc){lbClose();}};'
            . 'document.addEventListener("click",function(e){'
            . 'var im=e.target.closest(".pimg");if(im){lbimg.src=im.src;lb.classList.add("show");return;}'
            . 'var b=e.target.closest(".op");if(!b)return;'
            . 'var jid=b.getAttribute("data-jid"),idx=b.getAttribute("data-idx"),act=b.className.replace("op ","");'
            . 'if(act=="rn"){var tr=b.closest("tr"),old=(tr.querySelectorAll("td")[2]||{}).textContent||"";var nv=prompt("请输入新的名称：",old);if(nv===null)return;nv=nv.trim();if(!nv){alert("名称不能为空");return;}'
            . 'fetch("/admin/journal/posterRename",{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:"jid="+encodeURIComponent(jid)+"&idx="+encodeURIComponent(idx)+"&txt="+encodeURIComponent(nv)})'
            . '.then(function(r){return r.json()}).then(function(rr){if(rr.code===0){location.reload();}else{alert(rr.msg||"失败");}}).catch(function(){alert("网络错误");});return;}'
            . 'if(act=="del"){if(!confirm("确定要删除该海报吗？"))return;'
            . 'fetch("/admin/journal/posterDelete",{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:"jid="+encodeURIComponent(jid)+"&idx="+encodeURIComponent(idx)})'
            . '.then(function(r){return r.json()}).then(function(rr){if(rr.code===0){location.reload();}else{alert(rr.msg||"失败");}}).catch(function(){alert("网络错误");});return;}'
            . 'if(act=="mv"||act=="cp"){open(act,jid,idx);return;}'
            . '},false);'
            . '})();'
            . '</script></body></html>';

        return response($html);
    }

    public function posterRename()
    {
        $jid = (int)input('post.jid');
        $idx = (int)input('post.idx');
        $txt = $this->utf8(trim((string)input('post.txt')));
        if ($txt === '') {
            return jsonReturn(1, '名称不能为空');
        }
        $address = $this->journalAddress($jid);
        if (!isset($address[$idx])) {
            return jsonReturn(1, '海报不存在');
        }
        $address[$idx]['txt'] = $txt;
        $r = $this->saveAddress($jid, $address);
        if ($r === -1) {
            return jsonReturn(1, '数据编码错误，未保存');
        }
        return jsonReturn(0, '已重命名');
    }

    /**
     * 删除海报
     */
    public function posterDelete()
    {
        $jid = (int)input('post.jid');
        $idx = (int)input('post.idx');
        $address = $this->journalAddress($jid);
        if (!isset($address[$idx])) {
            return jsonReturn(1, '海报不存在');
        }
        array_splice($address, $idx, 1);
        $r = $this->saveAddress($jid, $address);
        if ($r === -1) {
            return jsonReturn(1, '数据编码错误，未保存');
        }
        return jsonReturn(0, '已删除');
    }

    /**
     * 移动到其他期刊
     */
    public function posterMove()
    {
        $jid = (int)input('post.jid');
        $idx = (int)input('post.idx');
        $targetJid = (int)input('post.target_jid');
        if ($targetJid <= 0 || $targetJid == $jid) {
            return jsonReturn(1, '目标期刊不正确');
        }
        $src = $this->journalAddress($jid);
        if (!isset($src[$idx])) {
            return jsonReturn(1, '海报不存在');
        }
        $item = $src[$idx];
        Db::startTrans();
        try {
            array_splice($src, $idx, 1);
            $r1 = $this->saveAddress($jid, $src);
            if ($r1 === -1) {
                Db::rollback();
                return jsonReturn(1, '数据编码错误，未保存');
            }
            $dst = $this->journalAddress($targetJid);
            $dst[] = $item;
            $r2 = $this->saveAddress($targetJid, $dst);
            if ($r2 === -1) {
                Db::rollback();
                return jsonReturn(1, '数据编码错误，未保存');
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            return jsonReturn(1, '移动失败：' . $e->getMessage());
        }
        return jsonReturn(0, '已移动');
    }

    /**
     * 复制到其他期刊
     */
    public function posterCopy()
    {
        $jid = (int)input('post.jid');
        $idx = (int)input('post.idx');
        $targetJid = (int)input('post.target_jid');
        if ($targetJid <= 0) {
            return jsonReturn(1, '目标期刊不正确');
        }
        $src = $this->journalAddress($jid);
        if (!isset($src[$idx])) {
            return jsonReturn(1, '海报不存在');
        }
        $item = $src[$idx];
        Db::startTrans();
        try {
            $dst = $this->journalAddress($targetJid);
            $dst[] = $item;
            $r2 = $this->saveAddress($targetJid, $dst);
            if ($r2 === -1) {
                Db::rollback();
                return jsonReturn(1, '数据编码错误，未保存');
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            return jsonReturn(1, '复制失败：' . $e->getMessage());
        }
        return jsonReturn(0, '已复制');
    }

}
