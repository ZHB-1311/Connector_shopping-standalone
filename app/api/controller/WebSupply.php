<?php
// +----------------------------------------------------------------------
// | 供货 / 供应链（公开浏览 + 询价）
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\service\SupplyService;
use app\common\service\TempService;
use app\common\model\goods\GoodsCate;
use app\common\model\system\SetCity;
use app\common\model\system\Purchase;
use app\common\model\system\Supply as SupplyModel;
use think\facade\Db;

class WebSupply extends WebBase
{
    public function index(SupplyService $supplyService)
    {
        $param = input('param.');
        $res = $supplyService->getList($param, 0);
        $cate = $supplyService->getCateView();

        $data = $res['data'];
        $data['parentCategories'] = GoodsCate::where('pid', 0)->where('status', 1)->order('sort asc')->select();
        $data['scate'] = $cate['slist'];
        $data['pcate'] = $cate['plist'];
        $data['city'] = SetCity::where('pid', 0)->select();
        $data['uid'] = $this->uid;
        return json(dataReturn(0, 'success', $data));
    }

    public function cates(SupplyService $supplyService)
    {
        $param = input('param.');
        $res = $supplyService->getCateList($param, 0);
        $cate = $supplyService->getCateView();
        $data = $res['data'];
        $data['scate'] = $cate['slist'];
        return json(dataReturn(0, 'success', $data));
    }

    public function info(SupplyService $supplyService)
    {
        return json($supplyService->getInfoOne(input('param.')));
    }

    public function search()
    {
        $param = input('param.');
        $result = (new SupplyService())->advancedSearch($param);
        return json(dataReturn(0, 'success', $result));
    }

    public function compareProducts(SupplyService $supplyService)
    {
        $ids = input('post.product_ids/a', []);
        return $supplyService->compareProducts($ids);
    }

    public function getSubCategories()
    {
        $parentId = intval($this->param('parent_id', 0));
        $sub = GoodsCate::where('pid', $parentId)->select();
        return json(dataReturn(0, 'success', $sub));
    }

    public function getSupplierRanking(SupplyService $supplyService)
    {
        return json($supplyService->getSupplierRanking(input('param.')));
    }

    public function getPriceTrend()
    {
        $productId = intval($this->param('product_id', 0));
        $days = intval($this->param('days', 30));
        $rows = Db::name('price_history')->where('product_id', $productId)
            ->order('date asc')->limit($days)->select()->toArray();
        return json(dataReturn(0, 'success', ['trend' => $rows]));
    }

    public function getCommunityPosts(SupplyService $supplyService)
    {
        return json($supplyService->getCommunityPosts(input('param.')));
    }

    public function getPostDetail(SupplyService $supplyService)
    {
        return json($supplyService->getPostDetail(input('param.')));
    }

    public function submitReply(SupplyService $supplyService)
    {
        return json($supplyService->submitReply(input('post.')));
    }

    public function replyToReply(SupplyService $supplyService)
    {
        return json($supplyService->replyToReply(input('post.')));
    }

    public function getNotifications(SupplyService $supplyService)
    {
        $this->needLogin();
        return json($supplyService->getNotifications($this->uid));
    }

    public function fastCreate()
    {
        $data = input('post.');
        foreach (['title', 'details', 'parent_id', 'mobile'] as $f) {
            if (empty($data[$f])) {
                return json(dataReturn(-1, '请填写完整信息'));
            }
        }
        if (!preg_match('/^1[3-9]\d{9}$/', $data['mobile'])) {
            return json(dataReturn(-1, '请输入有效的手机号码'));
        }
        try {
            (new Purchase())->save([
                'title' => $data['title'],
                'content' => $data['details'],
                'cate_id' => $data['category_id'] ?? $data['parent_id'],
                'tel' => $data['mobile'],
                'uid' => $this->uid,
                'status' => 0
            ]);
            return json(dataReturn(0, '需求提交成功，等待审核'));
        } catch (\Exception $e) {
            return json(dataReturn(-1, '提交失败：' . $e->getMessage()));
        }
    }

    public function quickQuote()
    {
        $param = input('post.');
        if (empty($param['product_id'])) {
            return json(dataReturn(-1, '缺少产品'));
        }
        $product = SupplyModel::find($param['product_id']);
        if (!$product) {
            return json(dataReturn(-1, '产品不存在'));
        }
        $quoteId = Db::name('quote_request')->insertGetId([
            'user_id' => $this->uid,
            'product_id' => $param['product_id'],
            'supplier_id' => $product->uid,
            'quantity' => $param['quantity'] ?? 1,
            'requirements' => $param['requirements'] ?? '',
            'contact_name' => $param['contact_name'] ?? '',
            'contact_phone' => $param['contact_phone'] ?? '',
            'contact_email' => $param['contact_email'] ?? '',
            'status' => 'pending',
            'ip_address' => request()->ip(),
            'create_time' => date('Y-m-d H:i:s'),
            'update_time' => date('Y-m-d H:i:s')
        ]);
        return json(dataReturn(0, '询价请求已发送', ['quote_id' => $quoteId, 'estimated_response' => '2小时内']));
    }

    public function messageApi()
    {
        // C-03：不再提供站内留言/报价，请直接联系发布者
        return json(dataReturn(410, '在线留言已下线，请直接联系发布者'));
    }

    public function getNews(SupplyService $supplyService)
    {
        return json(dataReturn(0, 'success', $supplyService->getNews()));
    }

    public function myList(SupplyService $supplyService)
    {
        $this->needLogin();
        return json((new \app\common\service\MarketService())->mySaleList($this->uid, input('param.')));
    }

    public function myEdit(SupplyService $supplyService)
    {
        $this->needLogin();
        return json((new \app\common\service\MarketService())->mySaleEdit(intval($this->param('id', 0)), $this->uid));
    }

    public function mySave(SupplyService $supplyService)
    {
        $this->needLogin();
        return json((new \app\common\service\MarketService())->saleSave(input('post.'), $this->uid));
    }

    public function myDel(SupplyService $supplyService)
    {
        $this->needLogin();
        // 新口径：下架，不物理删除
        return json((new \app\common\service\MarketService())->saleOff(intval($this->param('id', 0)), $this->uid, '发布者下架'));
    }
}
