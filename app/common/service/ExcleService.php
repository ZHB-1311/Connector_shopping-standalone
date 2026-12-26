<?php
namespace app\common\service;

use app\common\model\goods\Goods;
use app\common\model\goods\GoodsBrands;
use think\facade\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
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

    // bomExcel：按表头识别「型号名称 / 料号 / 品牌」三列（新版模板）；旧单列「型号」模板仍把 A 列当料号。
    // 数量固定 10 用于取 10 档梯度价。返回每行 {sku(料号), name(型号名称), brand, num, ...}
    public function bomExcel($fname)
    {
        // 用 PhpSpreadsheet 自动识别 xls/xlsx/csv 并加载
        $reader = IOFactory::createReaderForFile($fname);
        $PHPExcel = $reader->load($fname);
        $sheet = $PHPExcel->getActiveSheet();
        $array = [];

        // 读第 1 行表头，按列名定位：含「料号」或等于「型号」→ 料号；含「名称」→ 型号名称；含「品牌」→ 品牌
        $colSku = $colName = $colBrand = null;
        // 表头最后一列的列号（数字），逐列扫到它为止
        $maxCi = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($ci = 1; $ci <= $maxCi; $ci++) {
            // 表头单元格转成去空格字符串，空表头不参与识别
            $head = trim((string) $sheet->getCellByColumnAndRow($ci, 1)->getValue());
            $head = str_replace([' ', "\t", "\n", '　'], '', $head);
            if ($colSku === null && (strpos($head, '料号') !== false || $head === '型号')) {
                $colSku = $ci;
            }
            if ($colName === null && strpos($head, '名称') !== false) {
                $colName = $ci;
            }
            if ($colBrand === null && strpos($head, '品牌') !== false) {
                $colBrand = $ci;
            }
        }
        // 表头一个都没识别出来时按列数兜底：只有 1 列当旧模板（A=料号），多列当新模板（A=型号名称 B=料号 C=品牌）
        if ($colSku === null && $colName === null && $colBrand === null) {
            if ($maxCi >= 2) {
                $colName = 1;
                $colSku = 2;
                $colBrand = 3;
            } else {
                $colSku = 1;
            }
        }

        // 从第 2 行开始遍历，第 1 行是表头
        foreach ($sheet->getRowIterator() as $row) {
            $rowIdx = $row->getRowIndex();
            if ($rowIdx <= 1) {
                continue; // 跳过表头行
            }
            // 取一行里的三列原始值
            $rawSku = $colSku ? $sheet->getCellByColumnAndRow($colSku, $rowIdx)->getValue() : null;
            $rawName = $colName ? $sheet->getCellByColumnAndRow($colName, $rowIdx)->getValue() : null;
            $rawBrand = $colBrand ? $sheet->getCellByColumnAndRow($colBrand, $rowIdx)->getValue() : null;
            // 单元格可能是数字或 null，统一转字符串并修复乱码，避免 PHP 8 对 null 调 trim 报弃用
            $sku = is_string($rawSku) ? trim($this->repairMojibake($rawSku)) : (string) ($rawSku ?? '');
            $name = is_string($rawName) ? trim($this->repairMojibake($rawName)) : (string) ($rawName ?? '');
            $brand = is_string($rawBrand) ? trim($this->repairMojibake($rawBrand)) : (string) ($rawBrand ?? '');
            // 料号、型号名称都为空的行直接丢弃，避免空行被当成一条物料
            if ($sku === '' && $name === '') {
                continue;
            }
            // 组装成 BomService::addBom 期望的结构（多一个 name 字段存型号名称）；num 固定 10 让梯度价取 10+ 档
            $array[$rowIdx] = [
                'xuhao' => '', 'fenlei' => '', 'brand' => $brand, 'sku' => $sku, 'name' => $name,
                'arr' => '', 'baozhuang' => '', 'weihao' => '', 'num' => 10, 'beizhu' => '',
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

    /**
     * bomLocalImage：取商品主图（回退轮播首图）的本地缩略图文件路径，供导出 Excel 嵌入图片。
     * 走 goods_display_img 同一条水印/缩略图链路，不绕过水印；拿不到本地文件（外链图/源图缺失）返回 null。
     */
    private function bomLocalImage($goods)
    {
        // 主图为空时退回轮播首图
        $src = (string) ($goods['logoimg'] ?? '');
        if ($src === '') {
            $slider = json_decode((string) ($goods['slider_image'] ?? ''), true);
            $src = is_array($slider) ? (string) ($slider[0] ?? '') : '';
        }
        if ($src === '') {
            return null;
        }
        // 先按角色映射成展示地址（含水印），再确保 200 宽缩略图落盘，拿到磁盘绝对路径
        $abs = ThumbService::ensureFile(goods_viewer_image_raw($src), 200);
        // 缩略图链路拿不到文件时兜底：直接找水印缓存文件，再退原图（自己缩小，见 exportBomData）
        if ($abs === null || !is_file((string) $abs)) {
            // 映射后的地址（水印缓存）与原地址都转成本地绝对路径，路径里的 %20/中文要还原
            $paths = [
                goods_viewer_image_raw($src),
                $src,
            ];
            $abs = null;
            foreach ($paths as $p) {
                // 带域名的绝对地址不是本地文件，跳过
                $path = parse_url((string) $p, PHP_URL_PATH) ?: '';
                // 只认本站 /storage 下的文件
                if (strpos($path, '/storage/') !== 0) {
                    continue;
                }
                $local = app()->getRootPath() . 'public' . rawurldecode($path);
                if (is_file($local)) {
                    $abs = $local;
                    break;
                }
            }
            // 两处都找不到才记日志：下次再出现「图片没导出」能直接看到是哪张图的文件缺失
            if ($abs === null) {
                Log::warning('bom export image missing', ['src' => $src, 'ids' => $goods['id'] ?? '']);
            }
        }
        return $abs;
    }

    /**
     * exportBomData：导出 BOM 数据 Excel（图片 / 商品名称 / 型号 / 品牌 / 数量 / 价格），图片以缩略图嵌进单元格。
     * $rows 每项 {goods_id, num}；品牌按 sp_seller.name 输出；价格取该数量对应的梯度价。
     */
    public function exportBomData(array $rows)
    {
        // 行数多时逐张处理图片较慢，放宽执行时间
        @set_time_limit(300);
        $goodsModel = new Goods();
        $bomService = new BomService();

        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('BOM数据');
        $heads = ['图片', '商品名称', '型号', '品牌', '数量', '价格'];
        // 各列宽度（字符单位）：图片列略宽于缩略图，名称列最宽
        $widths = [13, 48, 28, 30, 10, 12];
        foreach ($heads as $i => $h) {
            $sheet->setCellValueExplicit([$i + 1, 1], $h, DataType::TYPE_STRING);
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($widths[$i]);
        }
        // 表头加粗居中
        $sheet->getStyle('A1:F1')->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // 转换后的 jpg 存到临时目录；Drawing 要到「写文件」时才读图，所以必须等 exit 之后再清理
        $imgDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bomimg_' . uniqid();
        if (!is_dir($imgDir)) {
            @mkdir($imgDir, 0755, true);
        }
        // downloadExcel 内部会 exit：注册到 shutdown，脚本退出（文件已输出完）后再删临时图
        register_shutdown_function(function () use ($imgDir) {
            foreach (glob($imgDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($imgDir);
        });

        $i = 2;
        foreach ($rows as $k => $v) {
            $pid = intval($v['goods_id'] ?? 0);
            $num = max(1, intval($v['num'] ?? 10));
            $goods = $pid ? $goodsModel->where(['id' => $pid])->find() : null;
            // 商品不存在（已删除）时跳过这一行
            if (!$goods) {
                continue;
            }
            $g = $bomService->foramData(new GoodsBrands(), $goods->toArray(), $num);

            // 名称/型号按文本写入：以 = + - 开头的型号不会被 Excel 当公式
            $sheet->setCellValueExplicit('B' . $i, (string) ($g['name'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C' . $i, (string) ($g['sku'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D' . $i, (string) ($g['sellername'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue('E' . $i, $num);
            $sheet->setCellValue('F' . $i, $g['cprice'] ?? 0);
            $sheet->getStyle('F' . $i)->getNumberFormat()->setFormatCode('0.00');
            $sheet->getStyle('B' . $i . ':D' . $i)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle('E' . $i . ':F' . $i)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

            // 行高 48 磅（约 64px），刚好放下 56px 高的缩略图
            $sheet->getRowDimension($i)->setRowHeight(48);

            // 取本地缩略图并转成 jpg 给 Drawing（webp 直接嵌个别 Excel 打不开）
            $abs = $this->bomLocalImage($g);
            $jpg = null;
            if ($abs && is_file($abs)) {
                // 用二进制方式解码，jpg/png/webp 都能吃；失败（内存/坏图）返回 false
                $im = @imagecreatefromstring((string) file_get_contents($abs));
                // 兜底拿到的是原图时可能很大（近千像素宽），统一缩到 200 宽，避免导出文件臃肿
                if ($im !== false && imagesx($im) > 200) {
                    // 按原图宽高比算缩放后的高度，至少 1 像素
                    $tw = 200;
                    $th = max(1, (int) round(imagesy($im) * $tw / imagesx($im)));
                    // 新建真彩色画布并把原图等比缩进去
                    $sm = imagecreatetruecolor($tw, $th);
                    imagecopyresampled($sm, $im, 0, 0, 0, 0, $tw, $th, imagesx($im), imagesy($im));
                    // 换成缩小的画布，原图资源释放掉
                    imagedestroy($im);
                    $im = $sm;
                }
                if ($im !== false) {
                    $jpg = $imgDir . DIRECTORY_SEPARATOR . $i . '.jpg';
                    // 保留真彩色再输出，透明 png 背景会变白，可接受
                    @imagejpeg($im, $jpg, 85);
                    imagedestroy($im);
                } else {
                    // 解码失败记日志（文件损坏/内存不足），便于排查
                    Log::warning('bom export image decode failed', ['file' => $abs]);
                }
            }
            // 图片处理成功才嵌入，失败时图片列留空，不影响其它列
            if ($jpg && is_file($jpg)) {
                $drawing = new Drawing();
                $drawing->setPath($jpg);
                $drawing->setCoordinates('A' . $i);
                $drawing->setHeight(56);
                $drawing->setOffsetX(10);
                $drawing->setOffsetY(4);
                $drawing->setWorksheet($sheet);
            }
            $i++;
        }

        $this->downloadExcel($book, 'BOM数据_' . date('YmdHis'), 'Xlsx', 1);
        exit;
    }


}


?>
