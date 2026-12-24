<?php
// +----------------------------------------------------------------------
// | 热门品牌 / 合作伙伴（前台公开接口）—— 数据来自 sp_partner
// | type=1 热门品牌、type=2 合作伙伴；首页流光轨道与 /partner 页共用
// +----------------------------------------------------------------------
namespace app\api\controller;

use think\facade\Db;

class WebPartner extends WebBase
{
    // index：一次返回两组数据，可选 ?type=1|2 只取一组
    public function index()
    {
        $type = intval($this->param('type', 0));

        $query = Db::name('partner')
            ->field('id,type,name,pic,url,sort')
            ->where('status', 1)
            ->order('sort desc, id asc');
        if (in_array($type, [1, 2], true)) {
            $query->where('type', $type);
        }

        $hot = [];
        $partner = [];
        foreach ($query->select()->toArray() as $r) {
            $name = trim((string) $r['name']);
            if ($name === '') {
                continue; // 名字为空的脏数据不输出，避免卡片只剩一张破图
            }
            $item = [
                'id'   => intval($r['id']),
                'name' => $name,
                'pic'  => $this->picUrl((string) $r['pic']),
                'url'  => trim((string) $r['url']),
                'sort' => intval($r['sort']),
            ];
            if (intval($r['type']) === 2) {
                $partner[] = $item;
            } else {
                $hot[] = $item;
            }
        }

        return json(dataReturn(0, 'success', [
            'hot'     => $hot,
            'partner' => $partner,
            'total'   => count($hot) + count($partner),
        ]));
    }

    // picUrl：把相对路径补成站内绝对路径（/storage/... 原样返回，外链原样返回）
    private function picUrl(string $pic): string
    {
        $p = trim($pic);
        if ($p === '' || $p[0] === '/' || preg_match('#^https?://#i', $p)) {
            return $p;
        }
        return '/' . $p;
    }
}