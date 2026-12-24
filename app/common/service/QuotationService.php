<?php
namespace app\common\service;

use app\common\model\info\Quotation;
use app\common\model\info\QuotationProduct;
use app\common\model\info\QuotationAttachment;
use think\facade\Db;
use think\exception\ValidateException;
use app\common\model\system\Purchase;
use app\common\service\TempService;
use app\common\model\info\CompanyLicense;

class QuotationService
{

    public function getList($uid,$type){
     $quotation =    new Quotation();

     if($type == 1){
         $list =   $quotation->where(['uid'=>$uid])->order('id desc')->paginate(20);
     }else{
      //   $list =   $quotation->where(['uid'=>$uid])->order('id desc')->paginate(20);
         $purchase = new Purchase();
         $where2[] = ['q.status', '>', 0];
         $list =     $quotation->alias('q')
                   ->field('q.*,p.title')
                   ->where($where2)
                   ->join([$purchase->getTable()=>'p'],'q.qid = p.id')
                   ->where(['p.uid'=>$uid])
                   ->paginate( 20 );
     }




        return dataReturn(0, 'success', [
            'list'=>$list,
            'pages' => $list->render(),
        ]);

    }




    // 生成报价单编号
    public function generateQuotationNo()
    {
        return 'CN' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    // 创建报价单
    public function createQuotation(array $data, int $uid = 0)
    {

        if ($uid < 1) {
            return json([
                'code' => -1,
                'msg' => '请登录',
                'data' => ''
            ]);
        }
       $cstatus =  CompanyLicense::where(['user_id' => $uid])->value('status');

        if($cstatus != 1 ){
            return json([
                'code' => -1,
                'msg' => '营业执照未审核或审核未通过',
                'data' => ''
            ]);

        }
        //判断报价结束
      //  Quotation::where([])->value('status');


        Db::startTrans();
        try {

            // 计算总金额
            $totalAmount = $this->calculateTotalAmount($data['products']);


            // 判断是新增还是更新
            if ($data['qid'] > 0 && !$data['save'] ) {

                // 新增报价单
                $quotation = Quotation::create([
                    'uid' => $uid,
                    'qid' => $data['qid'],
                    'quotation_no' => $data['quotation_no'],
                    'supplier_name' => $data['supplier_name'],
                    'supplier_contact' => $data['supplier_contact'],
                    'supplier_phone' => $data['supplier_phone'],
                    'supplier_email' => $data['supplier_email'],
                    'tax_included' => $data['tax'],
                    'freight_included' => $data['freight'],
                    'payment_terms' => $data['payment_terms'],
                    'valid_until' => $data['valid_until'],
                    'delivery_days' => $data['delivery_days'],
                    'remarks' => $data['remarks'] ?? '',
                    'total_amount' => $totalAmount,
                    'amount_in_words' => $this->convertAmountToWords($totalAmount),
                    'status' => $data['status'] ?? 0
                ]);
                $sid = $data['qid'];  // 订单ID
                $quotationId = $quotation->id;

            } else {
                // 更新报价单
                $quotation = Quotation::update([
                    'uid' => $uid,
                    'quotation_no' => $data['quotation_no'],
                    'supplier_name' => $data['supplier_name'],
                    'supplier_contact' => $data['supplier_contact'],
                    'supplier_phone' => $data['supplier_phone'],
                    'supplier_email' => $data['supplier_email'],
                    'tax_included' => $data['tax'],
                    'freight_included' => $data['freight'],
                    'payment_terms' => $data['payment_terms'],
                    'valid_until' => $data['valid_until'],
                    'delivery_days' => $data['delivery_days'],
                    'remarks' => $data['remarks'] ?? '',
                    'total_amount' => $totalAmount,
                    'amount_in_words' => $this->convertAmountToWords($totalAmount),
                    'status' => $data['status'] ?? 0
                ], ['quotation_no' => $data['save']]);

                // 获取报价单ID
                $quotationId = Quotation::where(['quotation_no' => $data['save']])->value('id');
                //获取客户id
                $sid =  Quotation::where(['quotation_no' => $data['save']])->value('qid');


                // 如果是更新操作，先删除旧的产品和附件
                if (isset($data['save'])) {
                    QuotationProduct::where('quotation_id', $quotationId)->delete();
                    QuotationAttachment::where('quotation_id', $quotationId)->delete();
                }
            }

            // 保存产品明细
            $this->saveProducts($quotationId, $data['products']);

            // 保存附件
            if (!empty($data['attachments'])) {
                $this->saveAttachments($quotationId, $data['attachments']);
            }

            $uid = Purchase::Where(['id'=>$sid])->value('uid');
            $name = Purchase::Where(['id'=>$sid])->value('title');


            Db::commit();
            // 发送站内信
            $temp = new  TempService();
            $html =   $temp->getHtml(3);
            $content = $html['content'];
            $title = $html['title'];
            $temp::sendMessage($uid,$content,[
                'product_name' =>$name,
                'quote_price' => $totalAmount,
                'valid_date' => date('Y-m-d', strtotime('+7 days')),
                'supplier_name' => $data['supplier_name'],
                'quote_time' => date('Y-m-d H:i:s'),
                'site_name' =>getConfByType('base')['website_title'],
            ],$title);

            return json([
                'code' => 1,
                'msg' => '保存成功',
                'data' => ['id' => $quotationId,'code'=>$data['quotation_no']]
            ]);
        } catch (\Exception $e) {

            Db::rollback();
            throw $e;
        }
    }

    // 计算总金额
    protected function calculateTotalAmount(array $products)
    {
        $total = 0;
        foreach ($products as $product) {
            $total += $product['quantity'] * $product['unit_price'];
        }
        return $total;
    }

    // 保存产品明细
    protected function saveProducts(int $quotationId, array $products)
    {

        $productData = [];
        foreach ($products as $index => $product) {
            $productData[] = [
                'quotation_id' => $quotationId,
                'product_name' => trim($product['product_name']),
                'category_name' => trim($product['category_name']),
                'unit' => trim($product['unit']),
                'quantity' => $product['quantity'],
                'unit_price' => $product['unit_price'],
                'amount' => $product['quantity'] * $product['unit_price'],
                'remarks' => trim($product['remarks'] ?? ''),
                'sort_order' => $index + 1
            ];
        }

        if (!empty($productData)) {
            (new QuotationProduct())->saveAll($productData);
        }
    }

// 保存附件
    protected function saveAttachments(int $quotationId, array $attachments)
    {
        $attachmentData = [];
        foreach ($attachments as $attachment) {
            $attachmentData[] = [
                'quotation_id' => $quotationId,
                'file_name' => $attachment['name'] ?? '',
                'file_path' => $attachment['path'],
                'file_size' => $attachment['size'],
                'file_type' => $attachment['type'],
                'upload_time' => date('Y-m-d H:i:s')
            ];
        }

        if (!empty($attachmentData)) {
            (new QuotationAttachment())->saveAll($attachmentData);
        }
    }
    // 金额转大写
    public function convertAmountToWords($amount)
    {
        $cnNums = ["零", "壹", "贰", "叁", "肆", "伍", "陆", "柒", "捌", "玖"];
        $cnIntRadice = ["", "拾", "佰", "仟"];
        $cnIntUnits = ["", "万", "亿", "兆"];
        $cnDecUnits = ["角", "分", "毫", "厘"];
        $cnInteger = "整";
        $cnIntLast = "元";

        $result = "";
        $parts = explode(".", number_format($amount, 2, '.', ''));
        $intPart = $parts[0];
        $decPart = isset($parts[1]) ? $parts[1] : '00';

        // 处理整数部分
        if (intval($intPart) > 0) {
            $zeroCount = 0;
            $intLen = strlen($intPart);
            for ($i = 0; $i < $intLen; $i++) {
                $n = substr($intPart, $i, 1);
                $p = $intLen - $i - 1;
                $q = $p / 4;
                $m = $p % 4;
                if ($n == "0") {
                    $zeroCount++;
                } else {
                    if ($zeroCount > 0) {
                        $result .= $cnNums[0];
                    }
                    $zeroCount = 0;
                    $result .= $cnNums[intval($n)] . $cnIntRadice[$m];
                }
                if ($m == 0 && $zeroCount < 4) {
                    $result .= $cnIntUnits[$q];
                }
            }
            $result .= $cnIntLast;
        }

        // 处理小数部分
        if ($decPart != '00') {
            $decLen = strlen($decPart);
            for ($i = 0; $i < $decLen; $i++) {
                $n = substr($decPart, $i, 1);
                if ($n != '0') {
                    $result .= $cnNums[intval($n)] . $cnDecUnits[$i];
                }
            }
        } else {
            $result .= $cnInteger;
        }

        return $result;
    }

    // 获取报价单详情
    public function getQuotationDetail($uid,$id)
    {
        $purchase = new Purchase();
        $purchase->where(['uid'=>$uid])->select();
        $info =   Quotation::with(['products', 'attachments'])
            ->where(['id'=> $id ])
            ->findOrEmpty();
       $res =  $purchase->where(['id'=>$info['qid'],'uid'=>$uid])->find();

   if( $res){

       $info =   Quotation::with(['products', 'attachments'])
           ->where(['id'=> $id ])
           ->findOrEmpty();
       $view = 1;
   }else{
       $info =   Quotation::with(['products', 'attachments'])
           ->where(['id'=> $id,'uid'=>$uid])
           ->findOrEmpty();
       $view = 2;
   }





        return  ['info'=>$info,'view'=>$view ];
    }

    // 上传附件
    public function uploadAttachment($file)
    {
        $savePath = 'uploads/quotation/' . date('Ymd');
        $info = $file->move(public_path() . $savePath);

        if (!$info) {
            throw new \Exception($file->getError());
        }

        return [
            'name' => $info->getOriginalName(),
            'path' => $savePath . '/' . $info->getSaveName(),
            'size' => $info->getSize(),
            'type' => $info->getExtension()
        ];
    }

    public function del($id){
        $quotation =    new Quotation();
        $quotation->where(['id'=>$id])->delete();

        $res['msg'] = '操作成功';
        return $res;

    }
}