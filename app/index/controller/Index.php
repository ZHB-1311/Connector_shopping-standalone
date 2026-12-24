<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai
// +----------------------------------------------------------------------

namespace app\index\controller;

use app\index\service\CateService;
use app\index\service\HomeService;
use app\common\service\StoreService;
use app\common\service\UserService;
use think\facade\View;
use app\common\service\ArticleService;
use app\common\model\info\CompanyLicense;
use think\facade\Db;
use app\common\service\UserSearchService;
use PhpOffice\PhpSpreadsheet\IOFactory;



class Index extends Base
{
    /**
     * pc商城首页
     */
    public function index(HomeService $homeService)
    {



        $data = $homeService->getHomeData()['data'];
        View::assign($data);

        return View::fetch();
    }



    /**
     * 协议
     */
    public function agreement(HomeService $homeService)
    {
        $type = input('param.type');
        $info = $homeService->getAgreement($type)['data'];

        View::assign([
            'title' => ($type == 1) ? '用户协议' : '隐私协议',
            'info' => $info
        ]);

        return View::fetch();
    }

    /**
     * 商家入驻
     */
    public function seller(HomeService $homeService)
    {
        pcLoginCheck();


        View::assign([
            'cate' => $homeService->getSellerCate()['data'],
            'type' => $homeService->getSellerType()['data']
        ]);

        return View::fetch();
    }

    /**
     * 申请入驻
     */
    public function apply(StoreService $service)
    {

        $userService = new UserService();

        if(request()->isPost()){

            $userService= new UserService();



            $res1 =   $service->doApply(input('post.'), 2);


            if( $res1['code'] == 0 ){

                // 补充写入营业执照信息；失败不影响申请提交结果
                try {
                    $userService->setQuality(input('post.'), session('home_user_id'));
                } catch (\Exception $e) {
                    // setQuality 异常不打断申请成功的返回
                }

                return jsonReturn(0, $res1['msg']);

            }else{
                return jsonReturn(-1, $res1['msg']);
            }


            return jsonReturn(0, "添加成功");

        }




        // return json($service->doApply(input('post.'), 2));
    }


    // search：PC 前台搜索页，先算商品结果，再记录搜索词与「有无结果」标志
    public function search(CateService $cateService)
    {
        $search = input('param.');
        $word = trim((string)($search['search'] ?? ''));
        $search['search'] = $word;

        $data = $cateService->searchGoods($search, 60);
        (new UserSearchService())->setSearch($word, UserSearchService::judgeHasResult($data));

        if (is_int($data)) {
            return redirect('/index/store/desc.html?id=' . $data);
        }
        View::assign($data['data']);
        return View::fetch();
    }


    public function partner(HomeService $homeService){
        $type = input('param.type',1);
        $data = $homeService->partner($type);
        View::assign($data['data']);
        View::assign('type',$type);
        return View::fetch();

    }

    public function word(HomeService $homeService){
        $word = input('param.word');
        $data = $homeService->word($word);
        View::assign($data['data']);
        return View::fetch();

    }
    public function poster(HomeService $homeService){


        return View::fetch();
    }

    public function cate(){
        $cate = new CateService();
        $list = $cate->getPosteCate();
        return jsonReturn(0, 'success', $list);
    }

    public function sellerlist(){
        $cate = new CateService();
        $list = $cate->getPosteSeller();
        return jsonReturn(0, 'success', $list);
    }




    public function sellerAllProducts() {
        $sellerId = input('id/d', 0);
        $page = input('page/d', 1);
        $limit = input('limit/d', 56);

        if (!$sellerId) {
            return jsonReturn(1, '请选择供应商');
        }

        $cate = new CateService();
        $result = $cate->getProductsBySeller($sellerId, $page, $limit);

        return jsonReturn(0, 'success', $result['data'] );
    }

    public function sellerProducts() {
        $sellerId = input('id/d', 0);
        $page = input('page/d', 1);
        $limit = input('limit/d', 56);

        if (!$sellerId) {
            return jsonReturn(1, '请选择供应商');
        }

        $cate = new CateService();
        $result = $cate->getProductsBySeller($sellerId, $page, $limit);

        return jsonReturn(0, 'success', $result['data'] );
    }

    public function product(){
        $base =  getConfByType('base');
        $id = input('param.id');
        $limit = input('param.limit')??63;
        $type = input('param.type')??0;
        $page = input('param.page/d', 1);
        $cate = new CateService();
        $list = $cate->getProduct($id,$limit,$type,$page);
        foreach ($list as $k=>$v){
            $list[$k]['price'] = sprintf("%.2f",  $v['price']*$base['price1']);
        }
        return jsonReturn(0, 'success', $list);

    }

    // 海报页取数：商品分类 ∩ 供应商（两者都可空，都空则不返回数据）
    public function productFilter(){
        $base = getConfByType('base');
        $id = input('param.id/d', 0);
        $sellerId = input('param.seller_id/d', 0);
        $limit = input('param.limit/d', 48);
        $page = input('param.page/d', 1);
        $type = input('param.type/d', 0);
        $cate = new CateService();
        $list = $cate->getProductList($id, $sellerId, $limit, $page, $type);
        foreach ($list as $k => $v) {
            $list[$k]['price'] = sprintf("%.2f", $v['price'] * $base['price1']);
        }
        return jsonReturn(0, 'success', $list);
    }

    // 当前筛选（分类 ∩ 供应商）下的商品总数
    public function productFilterCount(){
        $id = input('param.id/d', 0);
        $sellerId = input('param.seller_id/d', 0);
        $cate = new CateService();
        return jsonReturn(0, 'success', $cate->getProductListCount($id, $sellerId));
    }

    // 在控制器中添加
    public function savedProducts(){

        $cate = new CateService();
        $list = $cate->getPosterList();
        return jsonReturn(0, 'success', $list);
    }

    public function clearSavedProducts(){
        $cate = new CateService();
        $result = $cate->clearAll();
        return jsonReturn(0, 'success', $result);
    }

    public function removeProduct(){
        $cate = new CateService();
        $res = $cate->removeProduct(input('param.'));
        return jsonReturn(0, 'success', $res);

    }

    public function addToPoster(){
        $productId = input('param.id');
        $uid =  session('home_user_id');
        $cate = new CateService();
        $result = $cate->addProduct($productId,$uid);
        $count = Db::name('saved_products')->where('uid', $uid)->count();
        if($result){
            return jsonReturn(0, 'success', $count);
        }else{
            return jsonReturn(-1, 'success', $count);
        }

    }

    public function addToPosters(){
        $productId = input('param.id');
        $uid =  session('home_user_id');
        $cate = new CateService();
        $result = $cate->addProducts($productId,$uid);
        $count = Db::name('saved_products')->where('uid', $uid)->count();
        if($result){
            return jsonReturn(0, 'success', $count);
        }else{
            return jsonReturn(-1, 'success', $count);
        }

    }

    // 在控制器中添加
    public function getSellerInfo()
    {
        $id = input('id');
        $seller = Db::name('seller')->where('id',$id)->find();

        if (!$seller) {
            return json(['code' => 0, 'msg' => '供应商不存在']);
        }

        return json([
            'code' => 1,
            'data' => [
                'id' => $seller['id'],
                'name' => $seller['name'],
                'phone' => $seller['phone'],
                'email' => $seller['email'],
                'website' => $seller['web'],
                'address' => $seller['address']
            ]
        ]);
    }
    //   public function excel(){
    //     $filePath = '23.csv';
    //     $data = [];

    //     // 读取CSV文件
    //     if (($handle = fopen($filePath, 'r')) !== false) {
    //         // 处理BOM头（如果有的话）
    //         $bom = fread($handle, 3);
    //         if ($bom != "\xEF\xBB\xBF") {
    //             rewind($handle);
    //         }

    //         // 读取CSV文件
    //         while (($row = fgetcsv($handle)) !== false) {
    //             // 转换编码（如果是GBK编码）
    //             $row = array_map(function($value) {
    //                 return mb_convert_encoding($value, 'UTF-8', 'GBK,UTF-8');
    //             }, $row);

    //             $data[] = $row;
    //         }
    //         fclose($handle);
    //     }

    //     // 处理数据
    //     $successCount = 0;
    //     $failCount = 0;
    //     $log = [];

    //     foreach($data as $k => $v){
    //         // 假设CSV中第一列是SKU，第二列是新的RSKU值
    //         // 根据你的CSV实际结构调整索引
    //         $sku = isset($v[1]) ? trim($v[1]) : '';  // SKU列
    //         $newRsku = isset($v[0]) ? trim($v[0]) : '';  // 新的RSKU列

    //         if (empty($sku) || empty($newRsku)) {
    //             $failCount++;
    //             $log[] = "第" . ($k+1) . "行：SKU或RSKU为空，跳过";
    //             continue;
    //         }

    //         // 格式化新的RSKU（确保有前后|）
    //         if (strpos($newRsku, '|') !== 0) {
    //             $newRsku = '|' . $newRsku;
    //         }
    //         if (substr($newRsku, -1) !== '|') {
    //             $newRsku = $newRsku . '|';
    //         }

    //         // 查询商品
    //         $goods = Db::name('goods')->where('sku', $sku)->find();

    //         if ($goods) {
    //             $oldRsku = $goods['rsku']; // 假设字段名为rsku

    //             // 判断是否需要更新
    //             $updateData = [];

    //             // 如果原RSKU为空或只有||
    //             if (empty($oldRsku) || $oldRsku == '||' || trim($oldRsku, '|') == '') {
    //                 // 直接替换
    //                 $updateData['rsku'] = $newRsku;
    //                 $updateMsg = "原RSKU为空，替换为：{$newRsku}";
    //             } else {
    //                 // 检查是否已存在相同的RSKU
    //                 if (strpos($oldRsku, $newRsku) !== false) {
    //                     $updateMsg = "RSKU已存在，无需更新";
    //                 } else {
    //                     // 追加新的RSKU（注意去掉可能重复的|）
    //                     $oldRsku = rtrim($oldRsku, '|'); // 去掉末尾的|
    //                     $updateData['rsku'] = $oldRsku . $newRsku;
    //                     $updateMsg = "追加RSKU：{$newRsku}";
    //                 }
    //             }

    //             // 执行更新
    //             if (!empty($updateData)) {
    //                 $result = Db::name('goods')->where('id', $goods['id'])->update($updateData);
    //                 if ($result !== false) {
    //                     $successCount++;
    //                     $log[] = "SKU:{$sku} - {$updateMsg} - 成功";
    //                 } else {
    //                     $failCount++;
    //                     $log[] = "SKU:{$sku} - 更新失败";
    //                 }
    //             } else {
    //                 // 无需更新也算成功
    //                 $successCount++;
    //                 $log[] = "SKU:{$sku} - {$updateMsg}";
    //             }
    //         } else {
    //             $failCount++;
    //             $log[] = "SKU:{$sku} - 商品不存在";
    //         }
    //     }

    //     // 输出结果
    //     echo "处理完成！成功：{$successCount}条，失败：{$failCount}条<br>";
    //     echo "<pre>";
    //     print_r($log);
    //     echo "</pre>";
    // }
    
    
    
public function excel2(){
    ini_set('memory_limit', '256M');
    $filePath = '1688.xls';
    $data = [];

    try {
        // 加载Excel文件
        $spreadsheet = IOFactory::load($filePath);
        $worksheet = $spreadsheet->getActiveSheet();
        
        // 只读取前7列
        $maxCol = 7;
        $rowIndex = 0;

        foreach ($worksheet->getRowIterator() as $row) {
            $rowIndex++;
            
            // 跳过前6行
            if ($rowIndex <= 6) {
                continue;
            }
            
            $rowData = [];
            
            for ($col = 1; $col <= $maxCol; $col++) {
                $cell = $worksheet->getCellByColumnAndRow($col, $row->getRowIndex());
                $rowData[] = $cell->getValue();
            }
            
            // 跳过空行
            if (!empty(array_filter($rowData))) {
                $data[] = $rowData;
            }
        }
        
        echo "ERP-Excel文件读取完成，共 " . count($data) . " 行<br>";
        
    } catch (\Exception $e) {
        echo "读取Excel失败：" . $e->getMessage();
        return;
    }

    ob_flush();
    flush();
    
    // 获取所有商品（只取需要的字段）
    $allGoods = Db::name('goods')
        ->field('id,sku,price,listprice,pin')
        ->select()
        ->toArray();
    
    ob_flush();
    flush();
    
    // 构建SKU到完整信息的映射表
    $skuMap = [];      // 精确匹配用
    $xSkuList = [];    // 带X的SKU，模糊匹配用
    
    foreach ($allGoods as $goods) {
        $skuMap[$goods['sku']] = [
            'id' => $goods['id'],
            'price' => $goods['price'],
            'listprice' => $goods['listprice'],
            'pin' => $goods['pin'],
        ];
        
        // 如果SKU包含X（不区分大小写），单独存储
        if (stripos($goods['sku'], 'X') !== false) {
            $xSkuList[] = [
                'id' => $goods['id'],
                'sku' => $goods['sku'],
                'price' => $goods['price'],
                'listprice' => $goods['listprice'],
                'pin' => $goods['pin'],
            ];
        }
    }
    
    ob_flush();
    flush();
    
    // 处理数据
    $successCount = 0;
    $failCount = 0;
    $skipCount = 0;
    $log = [];
    
    // ========== 用于分组的数组 ==========
    $groupData = []; // ['HYC02-D45XXP' => ['goodsId' => 6510, 'skus' => [['value'=>'43','tprice'=>0.2599], ...]]]

    foreach($data as $k => $v){
      
        // 检查数组索引是否存在（第5、6、7列，索引为4、5、6）
        if (!isset($v[4]) || !isset($v[5]) || !isset($v[6])) {
            $skipCount++;
            $log[] = "第" . ($k+1) . "行：数据列数不足，跳过";
            continue;
        }
        
        // 获取SKU和价格信息
        $sku = trim($v[4]);
        $tprice = trim($v[5]);
        $price = trim($v[6]);

        // 检查SKU是否为空
        if (empty($sku)) {
            $skipCount++;
            $log[] = "第" . ($k+1) . "行：SKU为空，跳过";
            continue;
        }

        $goodsId = null;
        $matchedSku = '';
        $nprice = '';
        $nlistprice = '';
        $npin = '';
        
        // 1. 先尝试精确匹配
        if (isset($skuMap[$sku])) {
            $goodsId = $skuMap[$sku]['id'];
            $matchedSku = $sku;
            $nprice = $skuMap[$sku]['price'];
            $nlistprice = $skuMap[$sku]['listprice'];
            $npin = $skuMap[$sku]['pin'];
        }
        
        // 2. 如果精确匹配不上，尝试模糊匹配
        if (!$goodsId) {
            foreach ($xSkuList as $xSku) {
                if ($this->matchPatternFast($sku, $xSku['sku'])) {
                    $goodsId = $xSku['id'];
                    $matchedSku = $xSku['sku'];
                    $nprice = $xSku['price'];
                    $nlistprice = $xSku['listprice'];
                    $npin = $xSku['pin'];
                    break;
                }
            }
        }
 
        // 3. 如果找到商品
        if ($goodsId) {
            $successCount++;
            
            $tprice = floatval($tprice);
            
            if ($tprice > 0) {
                // ========== 1. 生成阶梯价格JSON（listprice字段） ==========
                $basePrice = round($tprice / 2.2, 2);

                if($basePrice > 0.5){
                    $e = 2;
                }else{
                    $e = 3;
                }
                
                $price10    = round($basePrice * 2.5, $e);
                $price100   = round($basePrice * 2.4, $e);
                $price1000  = round($basePrice * 2.3, $e);
                $price10000 = $tprice;
                
                $ladderPrice = [
                    ['num' => '10+',    'price' => (string)$price10],
                    ['num' => '100+',   'price' => (string)$price100],
                    ['num' => '1000+',  'price' => (string)$price1000],
                    ['num' => '10000+', 'price' => (string)$price10000],
                ];
                
                $ladderJson = json_encode($ladderPrice, JSON_UNESCAPED_UNICODE);
                
                // ========== 2. 更新price和listprice ==========
                $updateData = [
                    'price'     => $price,
                    'listprice' => $ladderJson,
                ];
                
                // Db::name('goods')
                //     ->where('id', $goodsId)
                //     ->update($updateData);
                
                // ========== 3. 如果是带XX的模板匹配，收集到分组 ==========
                if (stripos($matchedSku, 'XX') !== false) {
                    // 提取Excel SKU中XX位置的值
                    $xxPos = stripos($matchedSku, 'XX');
                    $xxLen = 2;
                    $xxValue = substr($sku, $xxPos, $xxLen);
                    
                    if (!isset($groupData[$matchedSku])) {
                        $groupData[$matchedSku] = [
                            'goodsId' => $goodsId,
                            'skus'    => [],
                        ];
                    }
                    
                    $groupData[$matchedSku]['skus'][] = [
                        'value'  => $xxValue,
                        'tprice' => $tprice,
                    ];
                }
                //$goodsId
                echo '网站数据库：'.$matchedSku . '------ERP表格里：' . $sku . '------已匹配<br>';
                // echo '最高价: ' . $tprice . ' | 售价: ' . $price . '<br>';
                // echo 'listprice(阶梯价): ' . $ladderJson . '<br>';
                // echo '<hr>';
            }
            
            if ($matchedSku != $sku) {
                $log[] = "第" . ($k+1) . "行：模糊匹配 [{$sku}] -> [{$matchedSku}]";
            }
        } else {
            $failCount++;
            $log[] = "第" . ($k+1) . "行：未找到匹配，SKU[{$sku}]";
        }
        
        // 每处理10条输出一次进度
        if (($k + 1) % 10 == 0) {
            ob_flush();
            flush();
        }
    }
    

    // ========== 处理分组，生成pin ==========
    if (!empty($groupData)) {
      //  echo "<hr><strong>生成Pin规格：</strong><br>";
        
        foreach ($groupData as $templateSku => $group) {
            $pinList = $this->generatePinListFromGroup($templateSku, $group['skus']);
            
            if (!empty($pinList)) {
                $pinJson = json_encode($pinList, JSON_UNESCAPED_UNICODE);
                
                // 更新pin字段到模板SKU对应的商品
                // Db::name('goods')
                //     ->where('id', $group['goodsId'])
                //     ->update(['pin' => $pinJson]);
                
             //   echo $templateSku . ' 的pin: <br>' . $pinJson . '<br><br>';
            }
        }
    }

    // 输出结果
    echo "<hr>";
    echo "处理完成！<br>";
    echo "成功：{$successCount}条<br>";
    echo "失败：{$failCount}条<br>";
    echo "跳过：{$skipCount}条<br>";
    echo "<hr>";
    
    // 只显示失败的日志
    echo "<strong>失败记录：</strong><br>";
    echo "<pre>";
    foreach ($log as $item) {
        if (strpos($item, '未找到') !== false) {
            echo $item . "\n";
        }
    }
    echo "</pre>";
}

/**
 * 快速模式匹配
 */
private function matchPatternFast($sourceSku, $patternSku) {
    $sourceLen = strlen($sourceSku);
    $patternLen = strlen($patternSku);
    
    if ($sourceLen != $patternLen) {
        return false;
    }
    
    for ($i = 0; $i < $sourceLen; $i++) {
        $sChar = $sourceSku[$i];
        $pChar = $patternSku[$i];
        
        if ($pChar == 'X' || $pChar == 'x') {
            if (!ctype_digit($sChar)) {
                return false;
            }
        } else if ($sChar != $pChar) {
            return false;
        }
    }
    
    return true;
}

/**
 * 根据分组数据生成Pin列表
 * @param string $templateSku 模板SKU，如 HYC02-D45XXP
 * @param array $skuData [['value' => '43', 'tprice' => 0.2599], ['value' => '65', 'tprice' => 0.06], ...]
 * @return array
 */
private function generatePinListFromGroup($templateSku, $skuData) {
    // 按value数字排序
    usort($skuData, function($a, $b) {
        return intval($a['value']) - intval($b['value']);
    });
    
    $xxPos = stripos($templateSku, 'XX');
    $xxLen = 2;
    
    $result = [];
    
    foreach ($skuData as $item) {
        $value = $item['value'];
        $tprice = floatval($item['tprice']);
        
        // 生成完整SKU：替换XX为具体值
        $no = substr_replace($templateSku, $value, $xxPos, $xxLen);
        
        // 生成name：取数字部分 + Pin，如 43Pin
        $name = intval($value) ;
        
        // 计算该规格的阶梯价格
        $basePrice = round($tprice / 2.2, 2);
        
        if($basePrice > 0.5){
            $e = 2;
        }else{
            $e = 3;
        }
        
        $price10    = round($basePrice * 2.5, $e);
        $price100   = round($basePrice * 2.4, $e);
        $price1000  = round($basePrice * 2.3, $e);
        $price10000 = $tprice;
        
        $result[] = [
            'name' => $name,
            'no'   => $no,
            'attr' => [
                ['num' => '10+',    'price' => (string)$price10],
                ['num' => '100+',   'price' => (string)$price100],
                ['num' => '1000+',  'price' => (string)$price1000],
                ['num' => '10000+', 'price' => (string)$price10000],
            ]
        ];
    }
    
    return $result;
}

}