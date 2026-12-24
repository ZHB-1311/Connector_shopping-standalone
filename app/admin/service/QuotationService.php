<?php
// +----------------------------------------------------------------------
// | 报价单管理（后台）
// +----------------------------------------------------------------------
namespace app\admin\service;

use app\common\model\info\Quotation;
use app\common\model\info\QuotationProduct;
use app\common\model\info\QuotationAttachment;
use app\common\model\system\Purchase;

class QuotationService
{
    /**
     * 报价单列表
     */
    public function getList(array $param): array
    {
        $limit = intval($param['limit'] ?? 20);
        $purchase = new Purchase();
        $where = [];
        if (!empty($param['keyword'])) {
            $kw = $param['keyword'];
            $where[] = ['q.quotation_no|q.supplier_name', 'like', '%' . $kw . '%'];
        }
        if (isset($param['status']) && $param['status'] !== '' && $param['status'] !== null) {
            $where[] = ['q.status', '=', intval($param['status'])];
        }

        $list = Quotation::alias('q')
            ->field('q.*,p.title as purchase_title')
            ->leftJoin([$purchase->getTable() => 'p'], 'q.qid = p.id')
            ->where($where)
            ->order('q.id desc')
            ->paginate($limit);

        return dataReturn(0, 'success', [
            'list' => $list->items(),
            'total' => $list->total()
        ]);
    }

    /**
     * 报价单详情
     */
    public function detail($id): array
    {
        $info = Quotation::with(['products', 'attachments'])->where('id', $id)->findOrEmpty();
        if ($info->isEmpty()) {
            return dataReturn(-1, '报价单不存在');
        }
        return dataReturn(0, 'success', ['info' => $info]);
    }

    /**
     * 审核 / 变更报价单状态
     */
    public function check($id, $status): array
    {
        $info = Quotation::find($id);
        if (empty($info)) {
            return dataReturn(-1, '报价单不存在');
        }
        $info->status = intval($status);
        $info->save();
        return dataReturn(0, '操作成功');
    }

    /**
     * 删除报价单
     */
    public function del($id): array
    {
        QuotationProduct::where('quotation_id', $id)->delete();
        QuotationAttachment::where('quotation_id', $id)->delete();
        Quotation::where('id', $id)->delete();
        return dataReturn(0, '删除成功');
    }
}
