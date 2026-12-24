<?php
namespace app\common\service;

use app\common\model\goods\Goods;
use app\common\model\goods\GoodsBrands;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Style\Font;
use app\common\model\system\CartList;

class ExcleService
{

    public function exportExcel($expTableData, $excelFileName, $sheetTitle, $ctype = 1, $param = [])
    {
       $cartlist = new CartList();

        if ($sheetTitle == "报价单") {
            $type = 2;
            if ($ctype == 1) {
                $filePath = 'bjd1.xls';
            }
            if ($ctype == 2) {
                $filePath = 'bjd2.xls';
            }
        }
        if ($sheetTitle == "样品单") {
            $type = 3;
            $filePath = 'ypd.xls';
        }
        if ($sheetTitle == "采购单") {
            $type = 4;

            if ($ctype == 1) {
                $filePath = 'cgd1.xlsx';
            }
            if ($ctype == 2) {
                $filePath = 'cgd2.xlsx';
            }
        }
        $fname = app()->getRootPath() . 'public' . DS . 'statics' . DS . 'excel' . DS . $filePath;
        $reader = IOFactory::createReaderForFile($fname);
        $PHPExcel = $reader->load($fname);
        $currentSheet = $PHPExcel->getSheet(0);
        if ($sheetTitle == '报价单') {
            if ($ctype == 2) {
                $count = count($expTableData);
                $count = $count >= 9 ? $count : 9;
                $kkk = 13;
                $ppp = $kkk - 1;
                $currentSheet->setCellValue('B7', date('Y/m/d', time()));  // 字符串内容
                $PHPExcel->getActiveSheet()->insertNewRowBefore($kkk, $count);
                $min = $count >= 9 ? $count : 9;


                for ($i = 1; $i <= $min; $i++) {
                    $val = @$expTableData[$i - 1];

                    if (is_array($val)) {
                        $PHPExcel->getActiveSheet()->getStyle('A' . ($ppp + $i).':M'. ($ppp + $i))->getFont()->setSize(10);
                        $currentSheet->setCellValue('A' . ($ppp + $i), $i);  // 字符串内容
                        $currentSheet->setCellValue('C' . ($ppp + $i), $val['title']);
                        $currentSheet->setCellValueExplicit('D' . ($ppp + $i), (string)$val['sku'], DataType::TYPE_STRING);

                        if (!empty($val['listprice'])) {

                            $attrlist = $val['listprice'];
                            $currentSheet->setCellValue('G' . ($ppp + $i), $attrlist[0]['num']);
                            $currentSheet->setCellValue('H' . ($ppp + $i), $attrlist[0]['price']);
                            $currentSheet->setCellValue('I' . ($ppp + $i), $attrlist[1]['num']);
                            $currentSheet->setCellValue('J' . ($ppp + $i), $attrlist[1]['price']);
                            $currentSheet->setCellValue('K' . ($ppp + $i), $attrlist[2]['num']);
                            $currentSheet->setCellValue('L' . ($ppp + $i), $attrlist[2]['price']);

                        } else {

                            $currentSheet->setCellValue('G' . ($ppp + $i), '1-100');
                            $currentSheet->setCellValue('H' . ($ppp + $i), $val['price']);
                            $currentSheet->setCellValue('I' . ($ppp + $i), '100-1000');
                            $currentSheet->setCellValue('K' . ($ppp + $i), '1000-10000');
                        }


                        if (!empty($val['title'])) {
                            $currentSheet->setCellValue('B' . ($ppp + $i), procode($val['goods_id']));
                            $currentSheet->setCellValue('E' . ($ppp + $i), $val['unit']);
                            $currentSheet->setCellValue('F' . ($ppp + $i), "CNY");
                            $currentSheet->getCell('M' . ($ppp + $i))->getHyperlink()->setUrl(request()->domain() . "/index/goods/detail/?id=" . $val['goods_id']);
                            $currentSheet->setCellValue('M' . ($ppp + $i), "点此打开网页");
                        }

                        if (!empty($param['name'])) {
                            $currentSheet->setCellValue('B8', $param['name']);
                        }
                        if (!empty($param['address'])) {
                            $currentSheet->setCellValue('B9', $param['address']);
                        }
                        if (!empty($param['username'])) {
                            $currentSheet->setCellValue('M8', $param['username']);
                        }
                        if (!empty($param['po'])) {
                            $currentSheet->setCellValue('B10', $param['po']);
                        }
                        if (!empty($param['tel'])) {
                            $currentSheet->setCellValue('F9', $param['tel']);
                        }
                        if (!empty($param['fax'])) {
                            $currentSheet->setCellValue('F10', $param['fax']);
                        }
                        if (!empty($param['address1'])) {
                            $currentSheet->setCellValue('B11', $param['address1']);
                        }
                        if (!empty($param['address2'])) {
                            $currentSheet->setCellValue('F11', $param['address2']);
                        }



                    }
                    //$i++;
                }
            } else {
                $count = count($expTableData);
                $count = $count >= 5 ? $count :5;
                $kkk = 15;
                $ppp = $kkk - 1;
                $currentSheet->setCellValue('B7', date('Y/m/d', time()));  // 字符串内容
                $PHPExcel->getActiveSheet()->insertNewRowBefore($kkk, $count);
                $min = $count >= 5 ? $count : 5;
                $unj = 0;
                $zunj = 0;
                for ($i = 1; $i <= $min; $i++) {
                    $val = @$expTableData[$i - 1];

                    if (is_array($val)) {
                        $unj += $val['total_amount'];
                        $zunj += sprintf("%.2f", $val['price'] * 1.13) * $val['goods_num'];
                        $currentSheet->setCellValue('A' . ($ppp + $i), $i);  // 字符串内容
                        $currentSheet->setCellValueExplicit('B' . ($ppp + $i), (string)$val['sku'], DataType::TYPE_STRING);
                        $currentSheet->setCellValue('C' . ($ppp + $i), $val['title']);
                        $currentSheet->setCellValue('D' . ($ppp + $i), $val['goods_num'] . ' ' . $val['unit']);
                        $currentSheet->setCellValue('E' . ($ppp + $i), "CNY");
                        $currentSheet->setCellValue('F' . ($ppp + $i), $val['price']);
                        $currentSheet->setCellValue('G' . ($ppp + $i), sprintf("%.2f", $val['price'] * 1.13));

                        $goods = new Goods();
                        $arr = $goods->where('id', $val['goods_id'])->column('bzs,bzdw');

                        if ($arr[0]['bzs'] && $arr[0]['bzdw']) {
                            $txt = $arr[0]['bzs'] . '个/' . $arr[0]['bzdw'];
                        } else {
                            $txt = '';
                        }


                        $currentSheet->setCellValue('H' . ($ppp + $i), $txt);


                        $currentSheet->getCell('I' . ($ppp + $i))->getHyperlink()->setUrl(request()->domain() . "/index/goods/detail/?id=" . $val['goods_id']);
                        $currentSheet->setCellValue('I' . ($ppp + $i), "点此打开网页");





                        if (!empty($param['name'])) {
                            $currentSheet->setCellValue('B8', $param['name']);
                        }
                        if (!empty($param['address'])) {
                            $currentSheet->setCellValue('B9', $param['address']);
                        }
                        if (!empty($param['username'])) {
                            $currentSheet->setCellValue('H8', $param['username']);
                        }
                        if (!empty($param['po'])) {
                            $currentSheet->setCellValue('B10', $param['po']);
                        }
                        if (!empty($param['fax'])) {
                            $currentSheet->setCellValue('E10', $param['fax']);
                        }
                        if (!empty($param['tel'])) {
                            $currentSheet->setCellValue('E9', $param['tel']);
                        }
                        if (!empty($param['address1'])) {
                            $currentSheet->setCellValue('B13', $param['address1']);
                        }
                        if (!empty($param['address2'])) {
                            $currentSheet->setCellValue('E13', $param['address2']);
                        }


//                        $PHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(21);
//                        $PHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(40);


                    }


                    //$i++;
                }

                $currentSheet->setCellValue('F' . ($i + 14), $unj);  // 字符串内容

                $currentSheet->setCellValue('G' . ($i + 14), sprintf("%.2f", $zunj));  // 字符串内容

            }

            $id =  $cartlist->where(['name'=>$param['name']??'','type'=>2])->value('id');
            $arr=[
                'name'=>$param['name']??'',
                'address'=>$param['address']??'',
                'username'=>$param['username']??'',
                'po'=>$param['po']??'',
                'type'=>2,
                'tel'=>$param['tel']??'',
                'fax'=>$param['fax']??'',
                'address1'=>$param['address1']??'',
                'address2'=>$param['address2']??'',
                'create_time'=>now(),
            ];
            if($id > 0){
                $cartlist->where('id',$id)->save($arr);
            }else{
                $cartlist->insertOne($arr);
            }


        } else if ($sheetTitle == '样品单') {
            $count = count($expTableData);
            $count = $count >= 6 ? $count : 6;

            $kkk = 7;
            $ppp = $kkk - 1;

            $currentSheet->setCellValue('A2', date('Y年m月d日', time()));  // 字符串内容
            $PHPExcel->getActiveSheet()->insertNewRowBefore($kkk, $count);

            $i = 1;
            $min = $count >= 6 ? $count : 6;
            for ($i = 1; $i <= $min; $i++) {
                $val = @$expTableData[$i - 1];
                if (is_array($val)) {
                    $PHPExcel->getActiveSheet()->getStyle('A' . ($ppp + $i))->getFont()->setSize(10);
                    $PHPExcel->getActiveSheet()->getStyle('B' . ($ppp + $i))->getFont()->setSize(10);
                    $PHPExcel->getActiveSheet()->getStyle('C' . ($ppp + $i))->getFont()->setSize(10);
                    $PHPExcel->getActiveSheet()->getStyle('D' . ($ppp + $i))->getFont()->setSize(10);
                    $PHPExcel->getActiveSheet()->getStyle('E' . ($ppp + $i))->getFont()->setSize(10);
                    $PHPExcel->getActiveSheet()->getStyle('F' . ($ppp + $i))->getFont()->setSize(10);
                    $PHPExcel->getActiveSheet()->getStyle('G' . ($ppp + $i))->getFont()->setSize(10);
                    $PHPExcel->getActiveSheet()->getStyle('H' . ($ppp + $i))->getFont()->setSize(10);
                    $PHPExcel->getActiveSheet()->getStyle('I' . ($ppp + $i))->getFont()->setSize(10);
                    $PHPExcel->getActiveSheet()->getStyle('J' . ($ppp + $i))->getFont()->setSize(10);
                    $currentSheet->setCellValue('A' . ($ppp + $i), $i);  // 字符串内容
                    $currentSheet->setCellValue('D' . ($ppp + $i), $val['title']);
                    $currentSheet->setCellValueExplicit('B' . ($ppp + $i), (string)$val['sku'], DataType::TYPE_STRING);
                    $currentSheet->setCellValue('E' . ($ppp + $i), $val['goods_num'] . " " . $val['unit']);
                    $currentSheet->setCellValue('F' . ($ppp + $i),1);
                    $currentSheet->setCellValue('G' . ($ppp + $i), 3);
                    $currentSheet->setCellValue('H' . ($ppp + $i), date('Y/m/d', time()));


                }
                $currentSheet->mergeCells('B' . ($ppp + $i) . ':C' . ($ppp + $i));
                //$i++;
            }


            $PHPExcel->getActiveSheet()->getStyle('A1')->getFont()->setSize(20);
            $currentSheet->setCellValue('A1', '样 品 申 请 单');

            $currentSheet->setCellValue('C3', $param['name'] ?? '');
            $currentSheet->setCellValue('I3', $param['username'] ?? '');
            $currentSheet->setCellValue('C4', $param['address'] ?? '');

            $currentSheet->setCellValue('C5',  ($param['po'] ?? ''));
            $currentSheet->setCellValue('I4', $param['tel'] ?? '');
            $currentSheet->setCellValue('I5', $param['fax'] ?? '');



            $id =  $cartlist->where(['name'=>$param['name']??'','type'=>3])->value('id');
            $arr=[
                'name'=>$param['name']??'',
                'address'=>$param['address']??'',
                'username'=>$param['username']??'',
                'po'=>$param['po']??'',
                'type'=>3,
                'tel'=>$param['tel']??'',
                'fax'=>$param['fax']??'',
                'create_time'=>now(),
            ];
            if($id > 0){
                $cartlist->where('id',$id)->save($arr);
            }else{
                $cartlist->insertOne($arr);
            }


        } else if ($sheetTitle == '采购单') {
            $count = count($expTableData);
            $count = $count >= 5 ? $count : 5;

            if ($ctype == 1) {

                $kkk = 11;
                $ppp = $kkk - 1;


                $PHPExcel->getActiveSheet()->insertNewRowBefore($kkk, $count);

                $i = 1;
                $zunj = 0;
                $min = $count >= 5 ? $count : 5;

                for ($i = 1; $i <= $min; $i++) {
                    $val = @$expTableData[$i - 1];

                    if (is_array($val)) {
                        $zunj += $val['total_amount'] * 1.13;
                        $currentSheet->setCellValue('A' . ($ppp + $i), $i);  // 字符串内容
                        $currentSheet->setCellValueExplicit('B' . ($ppp + $i), (string)$val['sku'], DataType::TYPE_STRING);
                        $currentSheet->mergeCells('C' . ($ppp + $i) . ':D' . ($ppp + $i));
                        $currentSheet->setCellValue('C' . ($ppp + $i), $val["title"]);


                        if (strlen($val['title']) > 29) {
                            $currentSheet->getRowDimension(($ppp + $i))->setRowHeight(34);
                        }
                        if (!empty($val['title'])) {
                            $currentSheet->setCellValue('E' . ($ppp + $i), $val['goods_num']);
                            $currentSheet->setCellValue('F' . ($ppp + $i), 'PCS');
                            $currentSheet->setCellValue('G' . ($ppp + $i), sprintf('%.2f', $val['price']));
                            $currentSheet->setCellValue('H' . ($ppp + $i), sprintf('%.2f', $val['total_amount']));


                        }

                        $PHPExcel->getActiveSheet()->getStyle('A' . ($ppp + $i))->getFont()->setSize(12);
                        $PHPExcel->getActiveSheet()->getStyle('B' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('C' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('D' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('E' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('F' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('G' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('H' . ($ppp + $i))->getFont()->setSize(10);
                        $currentSheet->getRowDimension(($ppp + $i))->setRowHeight(26);

                    }
                }


                $PHPExcel->getActiveSheet()->getStyle('A1')->getFont()->setSize(20);
                $currentSheet->setCellValue('A1', ($param['name'] ?? ''));

                $currentSheet->setCellValue('G3', '订单编号：' . ($param['po'] ?? ''));

                $currentSheet->setCellValue('A4', '甲方:' . ($param['name'] ?? ''));
                $currentSheet->setCellValue('A5', '联系地址：' . ($param['address'] ?? ''));
                $currentSheet->setCellValue('A6', '联络人：' . ($param['username'] ?? ''));
                $currentSheet->setCellValue('A7', '联络方式：' . ($param['tel'] ?? ''));
                $currentSheet->setCellValue('C' . ($min + 12), sprintf("%.2f", $zunj));

                $taxlist = [1 => '含13%增值税', 2 => '未税', 3 => '含税普通发票'];
                $txt = '';
                $tax = $param['tax'] ?? 0;
                foreach ($taxlist as $k => $v) {
                    if ($tax == $k) {
                        $txt .= '   ☑' . $v;
                    } else {
                        $txt .= '   □' . $v;
                    }
                }
                $currentSheet->setCellValue('F' . ($min + 11), $txt);


                $paylist = [1 => '款到发货', 2 => '货到验收合格后甲方支付乙方全款', 3 => '合同生效后3天内甲方预付70%货款，到货验收合格后7个工作日内支付剩余尾款', 4 => '其他 月结30天', 5 => '其他  月结60天'];
                $txt1 = '五、结算方式及期限：' . "\n";
                $pay = $param['pay']??0;
                foreach ($paylist as $k => $v) {
                    if (  $pay== $k) {
                        $txt1 .= '☑' . $v . "\n";
                    } else {
                        $txt1 .= '□' . $v . "\n";
                    }
                }
                $currentSheet->setCellValue('A' . ($min + 11 + 6), $txt1);


                //  $currentSheet->setCellValue('A'.($min+11+7), '六、交货地点: '.$param['address1']??'-'.'，如无特殊说明交货地点为甲方所在地（以本合同甲方联系地址为准）。');
                $address = $param['address1'] ?? '';
                $text = '六、交货地点: ' . $address . '，如无特殊说明交货地点为甲方所在地（以本合同甲方联系地址为准）。';


                $richText = new RichText();
                $richText->createText('六、交货地点: ');


                $addressPart = $richText->createTextRun($address);
                $addressPart->getFont()->setUnderline(Font::UNDERLINE_SINGLE);

                $richText->createText('，如无特殊说明交货地点为甲方所在地（以本合同甲方联系地址为准）。');

                $currentSheet->setCellValue('A' . ($min + 11 + 7), $richText);
                if (strlen($address) > 12) {
                    $currentSheet->getRowDimension(($min + 11 + 7))->setRowHeight(34);
                }


                $currentSheet->setCellValue('A' . ($min + 13 + 10), '甲方:' . ($param['name'] ?? ''));  // 字符串内容

                $currentSheet->setCellValue('A' . ($min + 15 + 10), '日期：' . date('Y.m.d'));  // 字符串内容
                $currentSheet->setCellValue('G' . ($min + 15 + 10), '            日期：' . date('Y.m.d'));  // 字符串内容


            } else {


                $kkk = 20;
                $ppp = $kkk - 1;


                $PHPExcel->getActiveSheet()->insertNewRowBefore($kkk, $count);

                $i = 1;
                $zunj = 0;
                $min = $count >= 5 ? $count : 5;
                for ($i = 1; $i <= $min; $i++) {
                    $val = @$expTableData[$i - 1];

                    if (is_array($val)) {
                        $zunj += $val['total_amount'] * 1.13;
                        $currentSheet->setCellValue('A' . ($ppp + $i), $i);  // 字符串内容
                        $currentSheet->setCellValue('B' . ($ppp + $i), '');
                        $currentSheet->setCellValue('C' . ($ppp + $i), $val["title"]);
                        $currentSheet->setCellValueExplicit('D' . ($ppp + $i), (string)$val['sku'], DataType::TYPE_STRING);


                        if (strlen($val['title']) > 29) {
                            $currentSheet->getRowDimension(($ppp + $i))->setRowHeight(34);
                        }
                        if (!empty($val['title'])) {
                            $currentSheet->setCellValue('E' . ($ppp + $i), 'PCS');
                            $currentSheet->setCellValue('F' . ($ppp + $i), $val['goods_num']);

                            $currentSheet->setCellValue('G' . ($ppp + $i), sprintf('%.2f', $val['price']));
                            $currentSheet->setCellValue('H' . ($ppp + $i), sprintf('%.2f', $val['total_amount']));


                        }

                        $PHPExcel->getActiveSheet()->getStyle('A' . ($ppp + $i))->getFont()->setSize(12);
                        $PHPExcel->getActiveSheet()->getStyle('B' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('C' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('D' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('E' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('F' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('G' . ($ppp + $i))->getFont()->setSize(10);
                        $PHPExcel->getActiveSheet()->getStyle('H' . ($ppp + $i))->getFont()->setSize(10);
                        $currentSheet->getRowDimension(($ppp + $i))->setRowHeight(26);

                    }
                }

                $PHPExcel->getActiveSheet()->getStyle('A1')->getFont()->setSize(20);
                $currentSheet->setCellValue('A1', $param['name'] ?? '');

                $currentSheet->setCellValue('H2', $param['name'] ?? '');
                $currentSheet->setCellValue('H3', $param['address'] ?? '');
                $currentSheet->setCellValue('H4', $param['tel'] ?? '');
                $currentSheet->setCellValue('H5', $param['fax'] ?? '');
                $currentSheet->setCellValue('H6', $param['username'] ?? '');
                $currentSheet->setCellValue('H7', $param['po'] ?? '');

                $currentSheet->setCellValue('I' . ($min + 20), sprintf("%.2f", $zunj));


                $currentSheet->setCellValue('C' . ($min + 5 + 19), date('Y.m.d'));  // 字符串内容
                $currentSheet->setCellValue('i' . ($min + 5 + 19), date('Y.m.d'));  // 字符串内容

            }


            $excelFileName = ($param['name']??'') . $sheetTitle . date('Y.m.dHis', time());

            $id =  $cartlist->where(['name'=>$param['name']??'','type'=>4])->value('id');
            $arr=[
                'name'=>$param['name']??'',
                'address'=>$param['address']??'',
                'username'=>$param['username']??'',
                'po'=>$param['po']??'',
                'type'=>4,
                'tel'=>$param['tel']??'',
                'fax'=>$param['fax']??'',
                'tax'=>$param['tax']??'',
                'pay'=>$param['pay']??'',
                'address1'=>$param['address1']??'',
                'address2'=>$param['address2']??'',
                'create_time'=>now(),
            ];
            if($id > 0){
                $cartlist->where('id',$id)->save($arr);
            }else{
                $cartlist->insertOne($arr);
            }



        }


        $this->downloadExcel($PHPExcel, $excelFileName, 'Xls');

    }

//公共文件，用来传入xls并下载
    private function downloadExcel($newExcel, $filename, $format, $type = 1)
    {
        // $format只能为 Xlsx 或 Xls
        if ($format == 'Xlsx') {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        } elseif ($format == 'Xls') {
            header('Content-Type: application/vnd.ms-excel');
        }

        // 中文文件名不能直接写进响应头，否则 Windows 下载框会按 Latin-1 显示乱码
        $ext = strtolower($format);
        // ASCII 兜底名只保留安全字符，确保老浏览器也能解析
        $asciiName = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'export';
        // RFC5987 编码名让新浏览器按 UTF-8 还原中文
        $utf8Name = rawurlencode($filename . '.' . $ext);
        // 两个名字同时输出：新浏览器用 filename*，老浏览器用 filename
        header("Content-Disposition: attachment; filename=\"{$asciiName}.{$ext}\"; filename*=UTF-8''{$utf8Name}");
        header('Cache-Control: max-age=0');
        $objWriter = IOFactory::createWriter($newExcel, $format);

        if ($type == 1) {
            $objWriter->save('php://output');
        } else {
            $xname = app()->getRootPath() . 'public' . DS . 'statics' . DS . 'excel' . DS . 'temp' . DS . 'test.xlsx';


            $objWriter->save($xname);
            $url = request()->domain() . DS . 'statics' . DS . 'excel' . DS . 'temp' . DS . 'test.xlsx';
            return $url;
        }


        //通过php保存在本地的时候需要用到
        //$objWriter->save($dir.'/demo.xlsx');

        //以下为需要用到IE时候设置
        // If you're serving to IE 9, then the following may be needed
        //header('Cache-Control: max-age=1');
        // If you're serving to IE over SSL, then the following may be needed
        //header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        //header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        //header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        //header('Pragma: public'); // HTTP/1.0
        exit;
    }

    // bomExcel：新版模板只读 A 列当型号（sku），其余列全忽略；数量固定 1000 用于取 1000 档梯度价
    public function bomExcel($fname)
    {
        // 用 PhpSpreadsheet 自动识别 xls/xlsx/csv 并加载
        $reader = IOFactory::createReaderForFile($fname);
        $PHPExcel = $reader->load($fname);
        $sheet = $PHPExcel->getActiveSheet();
        $array = [];
        // 从第 2 行开始遍历，第 1 行是表头「型号」
        foreach ($sheet->getRowIterator() as $row) {
            $rowIdx = $row->getRowIndex();
            if ($rowIdx <= 1) {
                continue; // 跳过表头行
            }
            // 只取 A 列：这是用户填型号的唯一列，B 列及以后一律不读
            $raw = $sheet->getCell('A' . $rowIdx)->getValue();
            // 单元格可能是数字或 null，统一转字符串并修复乱码，避免 PHP 8 对 null 调 trim 报弃用
            $sku = is_string($raw) ? trim($this->repairMojibake($raw)) : (string) ($raw ?? '');
            // A 列为空的行直接丢弃，避免空行被当成一条物料
            if ($sku === '') {
                continue;
            }
            // 组装成 BomService::addBom 期望的 9 字段结构；num 固定 1000 让梯度价取 1000+ 档
            $array[$rowIdx] = [
                'xuhao' => '', 'fenlei' => '', 'brand' => '', 'sku' => $sku,
                'arr' => '', 'baozhuang' => '', 'weihao' => '', 'num' => 1000, 'beizhu' => '',
            ];
        }
        return $array;
    }


    /**
     * 修复「UTF-8 字节被当作 Latin-1 再编码」的乱码，如 2000ä¸ª → 2000个
     * 仅当整串字符都落在 U+0080–U+00FF 且还原出的字节是合法 UTF-8 中文时才替换
     */
    private function repairMojibake($value)
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }
        if (!preg_match('/[\x{0080}-\x{00FF}]/u', $value)) {
            return $value;
        }
        $raw = '';
        foreach (preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            $cp = mb_ord($ch, 'UTF-8');
            if ($cp === false || $cp > 255) {
                return $value;
            }
            $raw .= chr($cp);
        }
        if ($raw !== '' && mb_check_encoding($raw, 'UTF-8') && preg_match('/[\x{4E00}-\x{9FFF}]/u', $raw)) {
            return $raw;
        }
        return $value;
    }

    public function exportBomExcel($array, $bom)
    {
        $goodsModel = new Goods();
        $bomService = new BomService();
        $goodsBrands = new GoodsBrands();

        $fname = app()->getRootPath() . 'public' . DS . 'statics' . DS . 'excel' . DS . 'rbom.xlsx';
        $reader = IOFactory::createReaderForFile($fname);
        $PHPExcel = $reader->load($fname);
        $currentSheet = $PHPExcel->getSheet(0);
        $currentSheet->setCellValue('F2', '下载时间：' . date('Y-m-d H:i:s', time()));  // 字符串内容
        $currentSheet->setCellValue('A2', 'BOM配单编号：' . $bom);  // 字符串内容
        $i = 7;
        foreach ($array as $k => $v) {
            $currentSheet->setCellValue('A' . $i, $v['sku']);  // 字符串内容
            $currentSheet->setCellValue('C' . $i, $v['brand']);  // 字符串内容
            $currentSheet->setCellValue('D' . $i, $v['num']);  // 字符串内容
            if ($v['match'] == 1) {
                $currentSheet->getStyle('E' . $i)->applyFromArray(
                    [
                        'font' => [
                            'bold' => true,
                            'color' => ['rgb' => '00c050'],
                            'size' => 10
                        ]
                    ]

                );
                $currentSheet->setCellValue('E' . $i, '完全匹配');  // 字符串内容
            } else {
                $currentSheet->getStyle('E' . $i)->applyFromArray(
                    [
                        'font' => [
                            'bold' => true,
                            'color' => ['rgb' => 'FF0000'],
                            'size' => 10
                        ]
                    ]
                );
                $currentSheet->setCellValue('E' . $i, '不完全匹配');  // 字符串内容
            }
            $goods = $goodsModel->where(['id' => $v['pid']])->find();
            if ($goods) {
                $gname = $goods->toArray();
                $gname = $bomService->foramData($goodsBrands, $gname, $v['num']);

                $currentSheet->setCellValue('F' . $i, $gname['sku']);  // 字符串内容
                $currentSheet->setCellValue('G' . $i, $gname['osku']);  // 字符串内容
                $currentSheet->setCellValue('H' . $i, '---');  // 字符串内容
                $currentSheet->setCellValue('I' . $i, $gname['rule']);  // 字符串内容
                $currentSheet->setCellValue('J' . $i, $v['num']);  // 字符串内容
                $currentSheet->setCellValue('K' . $i, $gname['cprice']);  // 字符串内容
                $currentSheet->setCellValue('L' . $i, $gname['zprice']);  // 字符串内容
                $currentSheet->setCellValue('M' . $i, $gname['stock']);  // 字符串内容
                $currentSheet->setCellValue('N' . $i, $gname['cost_price']);  // 产量
                $currentSheet->setCellValue('O' . $i, $gname['spu']);  // 生产周期
                $currentSheet->setCellValue('P' . $i, $gname['original_price']);  // 交期
                $currentSheet->setCellValue('Q' . $i, $gname['moq']);  //

                $link = request()->domain() . '/index/goods/detail/?id=' . $v['pid'];
                $currentSheet->getCell('S' . $i)->getHyperlink()->setUrl($link);
                $currentSheet->getStyle('S' . $i)->applyFromArray(
                    [
                        'font' => [
                            'underline' => Font::UNDERLINE_SINGLE, // 单下划线
                            'bold' => true,
                            'color' => ['rgb' => 'FF0000'],
                            'size' => 10
                        ]
                    ]
                );
                $currentSheet->setCellValue('S' . $i, "产品详情");
            }


            $i++;
        }

        // 第 4 参 1 = 直接 save 到 php://output 流式下载（原来传 2 只把文件存到 temp 并 echo URL，下载到的是坏文件）
        $this->downloadExcel($PHPExcel, 'BOM报价单_' . $bom, 'Xlsx', 1);
        exit;

    }


}


?>
