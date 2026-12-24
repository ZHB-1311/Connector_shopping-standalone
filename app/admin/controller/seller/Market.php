<?php
// +----------------------------------------------------------------------
// | 后台：信息管理
// | 文档：docs/prd/电子元件交易模块-PRD.md 第 13、17.3 章
// +----------------------------------------------------------------------
use app\admin\controller\Base;
namespace app\admin\controller\seller;

use app\admin\service\MarketAdminService;
use think\facade\Db;

class Market extends Base
{
    private function operatorId(): int
    {
        $u = getJWT(getHeaderToken());
        return intval($u['id'] ?? 0);
    }

    /** 交易信息列表：tab=sale|purchase */
    public function content(MarketAdminService $service)
    {
        return json(dataReturn(0, 'success', $service->contentList(input('param.'))));
    }

    /** 详情（含全部联系方式） */
    public function detail(MarketAdminService $service)
    {
        return json($service->detail(
            (string) input('param.biz_type', 'sale'),
            intval(input('param.id'))
        ));
    }

    /** 编辑 */
    public function edit(MarketAdminService $service)
    {
        return json($service->edit(input('post.'), $this->operatorId()));
    }

    /** 违规下架（原因必填 ≥5 字） */
    public function off(MarketAdminService $service)
    {
        return json($service->off(
            (string) input('post.biz_type', 'sale'),
            intval(input('post.id')),
            $this->operatorId(),
            (string) input('post.reason', '')
        ));
    }

    /** 恢复 */
    public function restore(MarketAdminService $service)
    {
        return json($service->restore(
            (string) input('post.biz_type', 'sale'),
            intval(input('post.id')),
            $this->operatorId(),
            (string) input('post.reason', '')
        ));
    }

    /** 标记售出 / 成交 */
    public function mark(MarketAdminService $service)
    {
        return json($service->mark(
            (string) input('post.biz_type', 'sale'),
            intval(input('post.id')),
            $this->operatorId()
        ));
    }

    /** 求购状态操作：关闭 / 开放 / 回收站 / 恢复 / 永久删除 */
    public function purchaseAct(MarketAdminService $service)
    {
        return json($service->purchaseAction(input('post.')));
    }

    /** 分类下拉（筛选） */
    public function cates()
    {
        $rows = Db::name('goods_cate')->where('status', 1)->field('id,pid,name')->order('sort asc,id asc')->select()->toArray();
        return json(dataReturn(0, 'success', $rows));
    }
}
