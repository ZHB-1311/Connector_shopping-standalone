<?php
// +----------------------------------------------------------------------
// | BOM 配单
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\model\system\BomTemp;
use app\common\service\BomService;
use app\common\service\ExcleService;
use app\common\service\UserService;
use think\facade\Filesystem;

class WebBom extends WebBase
{
    /**
     * 上传BOM表并登记，返回BOM编号
     */
    public function upload(BomService $bomService)
    {
        // 未登录不允许上传 BOM：前端会先跳登录页，这里再兜底一次防止直接调接口
        $this->needLogin();
        $file = request()->file('file');
        if (!$file) {
            return json(dataReturn(-1, '请选择文件'));
        }
        $ext = strtolower($file->getOriginalExtension());
        if (!in_array($ext, ['xls', 'xlsx', 'csv'])) {
            return json(dataReturn(-1, '只支持 xls、xlsx、csv 格式'));
        }
        try {
            $saveName = Filesystem::disk('public')->putFile('bom', $file);
            $saveName = str_replace('\\', '/', $saveName);
            $absPath = app()->getRootPath() . 'public/storage/' . $saveName;
            $bh = $bomService->bomTemp($file->getOriginalName(), $absPath, $this->uid);
            if (!$bh) {
                return json(dataReturn(-1, 'BOM登记失败'));
            }
            return json(dataReturn(0, '上传成功', ['bh' => $bh, 'url' => '/storage/' . $saveName]));
        } catch (\Exception $e) {
            return json(dataReturn(-1, $e->getMessage()));
        }
    }

    public function detail(ExcleService $excleService)
    {
        $bom = input('param.bom');
        if (!$bom) {
            return json(dataReturn(-1, '缺少BOM编号'));
        }
        $bomTempModel = new BomTemp();
        // 按编号+当前用户查找，防止知道编号就能读到别人的 BOM（历史 uid=0 的孤儿记录也不给看）
        $bomData = $bomTempModel->findOne(['bh' => "$bom", 'uid' => $this->uid])['data'];
        if (empty($bomData)) {
            return json(dataReturn(-1, 'BOM不存在'));
        }
        $bomData = $bomData->toArray();
        $cont = $excleService->bomExcel($bomData['url']);
        $rlist = (new BomService())->addBom($cont, $bom);

        // 上面已按 uid 校验归属，这里不再做「谁看就改成谁的」——否则账号 A 的 BOM 会被账号 B 看一眼就抢走
        return json(dataReturn(0, 'success', [
            'bomData' => $bomData,
            'list' => array_values($rlist['neirong']),
            'count' => $rlist['count'],
            'match1count' => $rlist['match1count'],
            'match2count' => $rlist['match2count'],
            'match0count' => $rlist['match0count'],
            'bom' => $bom
        ]));
    }

    public function search()
    {
        $key = trim((string) $this->param('searchKty', ''));
        $brand = trim((string) $this->param('brand', ''));
        $num = trim((string) $this->param('num', ''));
        $pid = intval($this->param('pid', 0));
        $limit = intval($this->param('limit', 10));
        return json((new BomService())->searchBom($key, $num, $brand, $pid, $limit));
    }

    public function addCart(BomService $bomService)
    {
        $this->needLogin();
        $pid = input('param.pid');
        $num = input('param.num');
        $temp = [];
        if (is_array($pid)) {
            foreach ($pid as $k => $v) {
                $temp[$k]['type'] = 1;
                $temp[$k]['goods_id'] = $v;
                $temp[$k]['num'] = $num[$k];
            }
        }
        return json($bomService->addCart($temp, $this->uid));
    }

    /**
     * 导出报价单（复用 ExcleService::exportBomExcel，流式输出 Xlsx）
     */
    public function export(ExcleService $excleService)
    {
        $this->needLogin();
        $bom = input('param.bom');
        $rows = input('param.rows/a', []);
        if (!$bom) {
            return json(dataReturn(-1, '缺少BOM编号'));
        }
        if (empty($rows)) {
            return json(dataReturn(-1, '无可导出行'));
        }
        // 组装 exportBomExcel 期望的 $array 结构：每行 {sku, brand, num, match, pid}
        $temp = [];
        foreach ($rows as $k => $v) {
            $pid = intval($v['goods_id'] ?? $v['pid'] ?? 0);
            $temp[$k] = [
                'sku'   => $v['sku'] ?? '',
                'brand' => $v['brand'] ?? '',
                'num'   => intval($v['num'] ?? 0),
                'match' => intval($v['match'] ?? 0),
                'pid'   => $pid,
            ];
        }
        // exportBomExcel 内部 echo downloadExcel(...); exit —— 直接流式输出 Xlsx
        $excleService->exportBomExcel($temp, $bom);
    }

    /**
     * 一键匹配：接收弹窗里粘贴的一坨文本（一行一条，可选末尾数量），逐行匹配后返回 BOM 明细行
     */
    public function batchMatch(BomService $bomService)
    {
        $this->needLogin();
        $text = (string) $this->param('text', '');
        $res = $bomService->matchBatch($text);
        // 出错（空文本）时 dataReturn 已带 code/msg，成功时把统计塞进 data 一并返回
        if (($res['code'] ?? -1) !== 0) {
            return json(dataReturn(-1, $res['msg'] ?? '匹配失败'));
        }
        return json(dataReturn(0, 'success', $res['data']));
    }

    /**
     * 导出 BOM 数据（图片 / 商品名称 / 型号 / 品牌 / 数量 / 价格），图片嵌入单元格
     */
    public function exportData(ExcleService $excleService)
    {
        $this->needLogin();
        $rows = input('param.rows/a', []);
        if (empty($rows)) {
            return json(dataReturn(-1, '无可导出行'));
        }
        // 只保留 goods_id + num，价格由后端按数量重算，不信任前端传值
        $temp = [];
        foreach ($rows as $v) {
            $pid = intval($v['goods_id'] ?? $v['pid'] ?? 0);
            // 没有 goods_id 的（无匹配行）不导出
            if ($pid > 0) {
                $temp[] = ['goods_id' => $pid, 'num' => intval($v['num'] ?? 10)];
            }
        }
        if (empty($temp)) {
            return json(dataReturn(-1, '没有可导出的已匹配商品'));
        }
        // exportBomData 内部流式输出并 exit
        $excleService->exportBomData($temp);
    }

    public function myList(UserService $userService)
    {
        $this->needLogin();
        return json($userService->getBom($this->uid));
    }

    public function myDel(BomService $bomService)
    {
        $this->needLogin();
        return json($bomService->bomDel(intval($this->param('id', 0)), $this->uid));
    }
}
