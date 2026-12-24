<?php

use app\index\controller\Base;
namespace app\index\controller\goods;

use app\common\service\QuotationService;
use Exception;
use think\facade\View;
use think\Request;
use think\facade\Filesystem;
use app\common\model\info\Quotation as QuotationModel;
use app\common\service\TempService;
use app\common\model\system\Purchase;

class Quotation extends Base
{


    public function initialize()
    {
        parent::initialize();
        pcLoginCheck();
    }


    // 报价单列表
    public function index()
    {
        $type = input();
        $quotationService = new QuotationService();
        $res =  $quotationService->getList(session('home_user_id'),1)['data'];

        View::assign([
            'list' => $res['list'],
            'pager'=> $res['pages'],
        ]);

        return View::fetch('quotation/index');
    }

    // 报价单列表
    public function receive()
    {
        $type = input();
        $quotationService = new QuotationService();
        $res =  $quotationService->getList(session('home_user_id'),2)['data'];

        View::assign([
            'list' => $res['list'],
            'pager'=> $res['pages'],
        ]);

        return View::fetch( );
    }

    // 创建报价单
    public function create()
    {
        $quotationService = new QuotationService();
        $quotationNo = $quotationService->generateQuotationNo();
        View::assign('quotationNo', $quotationNo);
        return View::fetch('quotation/create');
    }
    // 确认报价单
    public function confirm(Request $request, $id)
    {
        $quotation = QuotationModel::findOrFail($id);

        // 验证报价单状态
        if ($quotation->status != 1) {
            return json(['code' => 1, 'msg' => '报价单状态不正确']);
        }

        // 更新状态为已确认
        $quotation->status = 2;
        $quotation->confirmed_at = date('Y-m-d H:i:s');
        $quotation->save();

        Purchase::where(['id'=>$quotation->qid])->save(['status'=>2]);
        $name = Purchase::Where(['id'=>$quotation->qid])->value('title');

        // 发送站内信
        $temp = new  TempService();
        $html =   $temp->getHtml(5);
        $content = $html['content'];
        $title = $html['title'];
        $temp::sendMessage($quotation->uid,$content,[
            'product_name' =>$name,
            'result' => '通过',
            'remark' => '',
            'time' => date('Y-m-d H:i:s'),
            'site_name' =>getConfByType('base')['website_title'],
        ],$title);




        return json(['code' => 0, 'msg' => '报价单确认成功']);
    }

    // 拒绝报价单
    public function reject(Request $request, $id)
    {
        $quotation = QuotationModel::findOrFail($id);
        $reason = $request->post('reason');

        if (empty($reason)) {
            return json(['code' => 1, 'msg' => '请填写拒绝原因']);
        }

        // 验证报价单状态
        if ($quotation->status != 1) {
            return json(['code' => 1, 'msg' => '报价单状态不正确']);
        }

        // 更新状态为已拒绝
        $quotation->status = 3;
        $quotation->rejected_at = date('Y-m-d H:i:s');
        $quotation->reject_reason = $reason;
        $quotation->save();


        $name = Purchase::Where(['id'=>$quotation->qid])->value('title');

        // 发送站内信
        $temp = new  TempService();
        $html =   $temp->getHtml(5);
        $content = $html['content'];
        $title = $html['title'];
        $temp::sendMessage($quotation->uid,$content,[
            'product_name' =>$name,
            'result' => '拒绝',
            'remark' => $reason,
            'time' => date('Y-m-d H:i:s'),
            'site_name' =>getConfByType('base')['website_title'],
        ],$title);



        return json(['code' => 0, 'msg' => '报价单已拒绝']);
    }

    // 保存报价单
    public function save(Request $request)
    {
        $quotationService = new QuotationService();
        $data = $request->post();

        try {
        return    $quotation = $quotationService->createQuotation($data);

        } catch (ValidateException $e) {
            return json(['code' => 0, 'msg' => $e->getError()]);
        } catch (Exception $e) {
            return json(['code' => 0, 'msg' => '保存失败: ' . $e->getMessage()]);
        }
    }

    // 查看报价单
    public function view($id)
    {
        $quotationService = new QuotationService();
        $quotation = $quotationService->getQuotationDetail(session('home_user_id'),$id);


        if ($quotation['info']->isEmpty()) {
            return '报价单不存在';
        }

        View::assign([
            'quotation' => $quotation['info'],
            'view'=>$quotation['view'],
            'products' => $quotation['info']->products,
            'attachments' => $quotation['info']->attachments
        ]);

        return View::fetch();
    }

    // 查看报价单
    public function edit($id)
    {
        $quotationService = new QuotationService();
        $quotation = $quotationService->getQuotationDetail($id);
        if ($quotation->isEmpty()) {
            return '报价单不存在';
        }

        View::assign([
            'quotation' => $quotation,
            'products' => $quotation->products,
            'attachments' => $quotation->attachments
        ]);

        return View::fetch();
    }

    // 打印报价单
    public function print($id)
    {
        $quotationService = new QuotationService();
        $quotation = $quotationService->getQuotationDetail($id);
        if ($quotation->isEmpty()) {
            return '报价单不存在';
        }

        View::assign([
            'quotation' => $quotation,
            'products' => $quotation->products
        ]);

        return View::fetch('quotation/print');
    }

    // 上传附件
    public function upload(Request $request)
    {
        $quotationService = new QuotationService();
        try {
            $file = $request->file('file');
            if (!$file) {
                throw new Exception('请选择文件');
            }

            $attachment = $quotationService ->uploadAttachment($file);
            return json([
                'code' => 1,
                'msg' => '上传成功',
                'data' => $attachment
            ]);
        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '上传失败: ' . $e->getMessage()
            ]);
        }
    }
    public function  del($id){
        $quotationService = new QuotationService();

       return  $quotationService->del($id);

    }
}