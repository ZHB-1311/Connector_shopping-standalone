<?php
// 应用公共文件
use app\common\model\system\SysSetting;
use think\facade\App;
use think\facade\Event;
use think\facade\Route;
use think\facade\View;
use think\helper\{Str};
use think\session\driver\File;
use think\facade\Filesystem;
use think\Image;




if (!function_exists('add_watermark')) {
    /**
     * 图片加水印功能
     * @param string $imagePath 原图路径（支持相对和绝对路径）
     * @param array $options 配置选项
     * @return string|bool 返回处理后的图片路径，失败返回false
     * $result = add_watermark('storage/image/product.jpg', [
    'watermark_text' => '版权所有 © 2023',
    'text_color' => '#FF0000',
    'position' => 'bottom-right'
    ]);

    // 保存为新文件
    $result = add_watermark('storage/image/product.jpg', [
    'watermark_text' => '样品图',
    'text_size' => 30,
    'save_path' => 'storage/image/product_watermarked.jpg'
    ]);
     */
    function add_watermark($imagePath, $options = [])
    {
        try {
            // 默认配置
            $defaultOptions = [
                'watermark_type' => 'text',       // 水印类型：text/text_img/image
                'watermark_text' => '© MySite',  // 文字水印内容
                'text_color' => '#FF0000',       // 文字颜色
                'text_size' => 20,               // 文字大小
                'text_angle' => 0,               // 文字角度
                'text_font' => '',               // 字体文件路径
                'watermark_image' => '',         // 图片水印路径
                'position' => 'bottom-right',    // 水印位置：top-left/top-center/top-right/center-left/center/center-right/bottom-left/bottom-center/bottom-right
                'opacity' => 80,                 // 透明度 0-100
                'offset_x' => 10,                // X轴偏移量
                'offset_y' => 10,                // Y轴偏移量
                'save_path' => '',               // 自定义保存路径，为空则覆盖原图
                'quality' => 90                  // 图片质量 0-100
            ];

            // 合并配置
            $options = array_merge($defaultOptions, $options);

            // 检查原图是否存在
            if (!file_exists($imagePath)) {
                $imagePath = Filesystem::disk('public')->path($imagePath);
                if (!file_exists($imagePath)) {
                    throw new \Exception("原图不存在: {$imagePath}");
                }
            }

            // 初始化图像处理
            $image = Image::open($imagePath);

            // 处理不同类型水印
            switch ($options['watermark_type']) {
                case 'text':
                    // 文字水印
                    if (empty($options['text_font'])) {
                        // 默认使用项目内置字体（public/statics/font）
                        $options['text_font'] = public_path('statics/font/simhei.ttf');
                    }


                    $image->text(
                        $options['watermark_text'],
                        $options['text_font'],
                        $options['text_size'],
                        $options['text_color'],
                        getTextPosition($image, $options),
                        $options['text_angle'],
                        $options['offset_x'],
                        $options['offset_y']
                    );




                    break;

                case 'image':
                    // 图片水印
                    if (empty($options['watermark_image'])) {
                        throw new \Exception("图片水印需要指定watermark_image路径");
                    }

                    $watermarkPath = $options['watermark_image'];
                    if (!file_exists($watermarkPath)) {
                        $watermarkPath = Filesystem::disk('public')->path($watermarkPath);
                        if (!file_exists($watermarkPath)) {
                            throw new \Exception("水印图片不存在: {$options['watermark_image']}");
                        }
                    }

                    $image->water(
                        $watermarkPath,
                        getPosition($image, $options),
                        $options['opacity']
                    );
                    break;

                case 'text_img':
                    // 先文字后图片水印
                    add_watermark($imagePath, array_merge($options, ['watermark_type' => 'text']));
                    add_watermark($imagePath, array_merge($options, ['watermark_type' => 'image']));
                    break;

                default:
                    throw new \Exception("不支持的水印类型: {$options['watermark_type']}");
            }

            // 确定保存路径
            $savePath = $options['save_path'] ?: $imagePath;
            if ($options['save_path'] && !is_dir(dirname($savePath))) {
                mkdir(dirname($savePath), 0755, true);
            }

            // 保存图片
            $image->save($savePath, null, $options['quality']);

            return $savePath;

        } catch (\Exception $e) {
            // 记录错误日志
            \think\facade\Log::error('图片加水印失败: ' . $e->getMessage(), [
                'image' => $imagePath,
                'options' => $options
            ]);
            return false;
        }
    }

    /**
     * 获取水印位置坐标
     * @param Image $image 图像对象
     * @param array $options 配置选项
     * @return array [x, y] 坐标
     */
    function getPosition($image, $options)
    {
        $imageWidth = $image->width();
        $imageHeight = $image->height();

        switch ($options['position']) {
            case 'top-left':
                return [$options['offset_x'], $options['offset_y']];
            case 'top-center':
                return [($imageWidth / 2), $options['offset_y']];
            case 'top-right':
                return [$imageWidth - $options['offset_x'], $options['offset_y']];
            case 'center-left':
                return [$options['offset_x'], ($imageHeight / 2)];
            case 'center':
                return [($imageWidth / 2), ($imageHeight / 2)];
            case 'center-right':
                return [$imageWidth - $options['offset_x'], ($imageHeight / 2)];
            case 'bottom-left':
                return [$options['offset_x'], $imageHeight - $options['offset_y']];
            case 'bottom-center':
                return [($imageWidth / 2), $imageHeight - $options['offset_y']];
            case 'bottom-right':
                return [$imageWidth - $options['offset_x'], $imageHeight - $options['offset_y']];
            default:
                return [$options['offset_x'], $options['offset_y']];
        }
    }

    function getTextPosition($image, $options)
    {
        $width = $image->width();
        $height = $image->height();
        $offsetX = $options['offset_x'];
        $offsetY = $options['offset_y'];

        // 计算文字高度（近似值）
        $textHeight = $options['text_size'] * 1.2;

        switch ($options['position']) {
            case 'top-left':
                return [Image::WATER_NORTHWEST, $offsetX, $offsetY + $textHeight];
            case 'top-center':
                return [Image::WATER_NORTH, $offsetX, $offsetY + $textHeight];
            case 'top-right':
                return [Image::WATER_NORTHEAST, $offsetX, $offsetY + $textHeight];
            case 'center-left':
                return [Image::WATER_WEST, $offsetX, $offsetY];
            case 'center':
                return [Image::WATER_CENTER, $offsetX, $offsetY];
            case 'center-right':
                return [Image::WATER_EAST, $offsetX, $offsetY];
            case 'bottom-left':
                return [Image::WATER_SOUTHWEST, $offsetX, $offsetY];
            case 'bottom-center':
                return [Image::WATER_SOUTH, $offsetX, $offsetY];
            case 'bottom-right':
                return [Image::WATER_SOUTHEAST, $offsetX, $offsetY];
            default:
                return [Image::WATER_SOUTHEAST, $offsetX, $offsetY];
        }
    }


}


function formatDate($datetime) {
    // 当前时间
    $now = new DateTime();
    // 输入的时间
    $date = new DateTime($datetime);

    // 获取今天的 00:00:00
    $todayStart = new DateTime('today');
    // 获取昨天的 00:00:00
    $yesterdayStart = new DateTime('yesterday');
    // 获取前天的 00:00:00（用于边界判断）
    $dayBeforeYesterday = new DateTime('yesterday -1 day');

    // 今天
    if ($date >= $todayStart) {
        return '今天 ' . $date->format('H:i');
    }
    // 昨天
    elseif ($date >= $yesterdayStart && $date < $todayStart) {
        return '昨天 ' . $date->format('H:i');
    }
    // 其他情况返回原格式
    else {
        return $datetime;
    }
}

/**
 * 将字节大小转换为易读的格式（KB, MB, GB等）
 *
 * @param int $bytes 字节大小
 * @param int $precision 保留的小数位数，默认为2
 * @return string 格式化后的字符串
 */
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'M', 'G');

    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);

    // 计算转换后的大小
    $bytes /= (1 << (10 * $pow));

    // 或者可以使用 pow(1024, $pow)
    // $bytes /= pow(1024, $pow);

    return round($bytes, $precision) . ' ' . $units[$pow];
}


/**
 * 去除HTML标签并截取指定长度的中文字符
 *
 * @param string $str 原始字符串
 * @param int $length 要截取的中文字符长度
 * @param string $suffix 截取后添加的后缀，默认为'...'
 * @return string 处理后的字符串
 */
function stripHtmlAndSubstr($str, $length, $suffix = '...') {
    // 去除HTML标签
    $str = strip_tags($str);

    // 去除HTML实体字符
    $str = html_entity_decode($str, ENT_QUOTES, 'UTF-8');

    // 使用正则表达式匹配中文字符
    preg_match_all('/[\x{4e00}-\x{9fa5}]/u', $str, $matches);
    $chineseChars = implode('', $matches[0]);

    // 截取指定长度的中文字符
    $substr = mb_substr($chineseChars, 0, $length, 'UTF-8');

    // 如果原始字符串长度大于截取长度，添加后缀
    if (mb_strlen($chineseChars, 'UTF-8') > $length) {
        $substr .= $suffix;
    }

    return $substr;
}


function dataComName($str) {
    $str = (string) $str; // null → ''，规避 PHP 8.2 mb_strlen(null) 弃用告警
    $len = mb_strlen($str, 'UTF-8');

    if ($len > 1 && $len <= 3) {

        return mb_substr($str, 0, 1, 'UTF-8') . '**' . mb_substr($str, -1, 1, 'UTF-8');
    } elseif ($len >= 4 && $len <= 6) {
        return mb_substr($str, 0, 2, 'UTF-8') . '**' . mb_substr($str, -2, 2, 'UTF-8');
    } elseif ($len > 6) {
        $hidden = str_repeat('*', min(6, $len - 2));
        return mb_substr($str, 0, 2, 'UTF-8') . $hidden . mb_substr($str, -4, 4, 'UTF-8');
    }
    return $str; // 处理长度<=1的情况
}


/**
 * @param $goodsDetail
 * @return array
 */
function buildTodayLadder($price, $base){
    $listprice=[];
    $listprice[0]['num'] = '10+';
    $listprice[0]['number'] = 10;
    $listprice[0]['price'] =    rtrim( sprintf("%.3f", $price*$base['price1']),'0.');
    $listprice[1]['num'] = '100+';
    $listprice[1]['number'] = 100;
    $listprice[1]['price'] =  rtrim( sprintf("%.3f",$price*$base['price100']),'0.');
    $listprice[2]['num'] = '1000+';
    $listprice[2]['number'] = 1000;
    $listprice[2]['price'] =  rtrim( sprintf("%.3f",$price*$base['price1000']),'0.');
    $listprice[3]['num'] = '10000+';
    $listprice[3]['number'] = 10000;
    $listprice[3]['price'] =  rtrim( sprintf("%.3f",$price*$base['price10000']),'0.');
    return $listprice;
}

function buildHighestLadder($highest, $base){
    $basePrice = round(floatval($highest) / 2.2, 2);
    $e = $basePrice > 0.5 ? 2 : 3;
    $listprice=[];
    $listprice[0]['num'] = '10+';
    $listprice[0]['number'] = 10;
    $listprice[0]['price'] =  rtrim( sprintf("%.3f", round($basePrice*2.5, $e) ),'0.');
    $listprice[1]['num'] = '100+';
    $listprice[1]['number'] = 100;
    $listprice[1]['price'] =  rtrim( sprintf("%.3f", round($basePrice*2.4, $e) ),'0.');
    $listprice[2]['num'] = '1000+';
    $listprice[2]['number'] = 1000;
    $listprice[2]['price'] =  rtrim( sprintf("%.3f", round($basePrice*2.3, $e) ),'0.');
    $listprice[3]['num'] = '10000+';
    $listprice[3]['number'] = 10000;
    $listprice[3]['price'] =  rtrim( sprintf("%.3f", round(floatval($highest), 3) ),'0.');
    return $listprice;
}

function dataPrice($goodsDetail){
    $base =  getConfByType('base');
    $price   = isset($goodsDetail['price']) ? floatval($goodsDetail['price']) : 0;
    $highest = isset($goodsDetail['highest_price']) ? floatval($goodsDetail['highest_price']) : 0;
    if($highest > 0){
        return buildHighestLadder($highest, $base);
    }
    if($price > 0){
        return buildTodayLadder($price, $base);
    }
    $z=[];
    foreach([10,100,1000,10000] as $i=>$n){
        $z[$i] = ['num'=>$n.'+','number'=>$n,'price'=>'0'];
    }
    return $z;
}
function dataPriceType($num,$price){
    $base =  getConfByType('base');
    if($num <= 10){
        $price = rtrim( sprintf("%.3f", $price*$base['price1'] ),'0.');;
    }else if($num <= 100){
        $price = rtrim( sprintf("%.3f", $price*$base['price100'] ),'0.');;
    }else if($num <= 1000){
        $price = rtrim( sprintf("%.3f", $price*$base['price1000'] ),'0.');;
    }else if($num <= 10000){
        $price = rtrim( sprintf("%.3f", $price*$base['price10000'] ),'0.');;
    }

    return $price;

}


/**
 * 根据数量获取对应的价格
 * @param int $quantity 要查询的数量
 * @param array $priceTiers 价格阶梯数组（动态）
 * @return float 匹配到的价格
 */
function getPriceByQuantity($quantity, $priceTiers) {
    // 1. 预处理：提取每个阶梯的最小数量并排序（降序）
    $processedTiers = array_map(function($tier) {
        return [
            'minQty' => intval(rtrim($tier['num'], '+')), // 去掉"+"并转整数
            'price'  => floatval($tier['price'])          // 确保价格为浮点数
        ];
    }, $priceTiers);

    // 2. 按最小数量降序排序（方便后续从高到低匹配）
    usort($processedTiers, function($a, $b) {
        return $b['minQty'] <=> $a['minQty']; // 太空船运算符简化比较
    });

    // 3. 匹配第一个满足条件的价格阶梯
    foreach ($processedTiers as $tier) {
        if ($quantity >= $tier['minQty']) {
            return $tier['price'];
        }
    }

    // 4. 默认返回最后一个（最低）价格（如果数量小于所有阶梯）
    return end($processedTiers)['price'];
}

/**
 * 梯度里是否有价（>0 才算「填了价」；0/空 视为没填）
 */
function ladderHasPrice($tiers): bool
{
    if (!is_array($tiers)) {
        return false;
    }
    foreach ($tiers as $t) {
        if (floatval($t['price'] ?? 0) > 0) {
            return true;
        }
    }
    return false;
}

/**
 * 空档按「按最高价」算法反推（与前台 GoodsFloor.vue::fillLadder 同一规则）：
 * 以数量最大的有价档为锚，base = round(锚价 / 2.2, 2)，空档 = round(base × 档位乘数, e)，
 * 乘数按数量递增 2.5 / 2.4 / 2.3 / 2.2（假定档位就是 10+/100+/1000+/10000+ 顺序），
 * 精度 e = base > 0.5 ? 2 : 3。已填的档保持原值不动。
 */
function fillLadderFromAnchor($tiers): array
{
    $list = array_values(is_array($tiers) ? $tiers : []);
    if (!$list || !ladderHasPrice($list)) {
        return $list;
    }
    $mult = [2.5, 2.4, 2.3, 2.2];
    $anchorIdx = -1;
    foreach ($list as $i => $t) {
        if (floatval($t['price'] ?? 0) > 0) {
            $anchorIdx = $i;
        }
    }
    $base = round(floatval($list[$anchorIdx]['price']) / 2.2, 2);
    $e = $base > 0.5 ? 2 : 3;
    foreach ($list as $i => $t) {
        if (floatval($t['price'] ?? 0) > 0) {
            continue;
        }
        $m = $mult[$i] ?? $mult[count($mult) - 1];
        $list[$i]['price'] = number_format(round($base * $m, $e), $e, '.', '');
    }
    return $list;
}

/**
 * 兼容入参：sp_goods 的 Model 行 → 数组
 */
function goodsRowArray($goodsInfo): array
{
    if (is_object($goodsInfo)) {
        if (method_exists($goodsInfo, 'toArray')) {
            return $goodsInfo->toArray();
        }
        return (array)$goodsInfo;
    }
    return is_array($goodsInfo) ? $goodsInfo : [];
}

/**
 * 商品自身梯度：补 num/number；空数组或整列没价 → 按 dataPrice() 补出
 * （优先级见 dataPrice：highest_price>0 优先且其值落在最高数量档，否则用 price × 倍率）
 */
function normalizeLadder($goodsInfo): array
{
    $goodsInfo = goodsRowArray($goodsInfo);
    $list = json_decode($goodsInfo['listprice'] ?? '[]', true);
    if (!is_array($list)) {
        $list = [];
    }
    $list = array_values($list);
    foreach ($list as $k => $v) {
        $num = (string)($v['num'] ?? '');
        $list[$k]['num'] = $num;
        $list[$k]['number'] = str_replace('+', '', $num);
    }
    if (!ladderHasPrice($list)) {
        $list = array_values(dataPrice($goodsInfo));
    }
    return $list;
}

/**
 * 某个 pin 位的梯度（sp_goods.pin 里按名称取第一条，同名时取靠前的那条）
 * @return array|null 找到该 pin 返回其 attr（可能是空数组）；没有这个 pin 名返回 null
 */
function pinLadder($goodsInfo, string $pinName): ?array
{
    if ($pinName === '') {
        return null;
    }
    $goodsInfo = goodsRowArray($goodsInfo);
    $pins = json_decode($goodsInfo['pin'] ?? '[]', true);
    if (!is_array($pins)) {
        return null;
    }
    foreach ($pins as $p) {
        if ((string)($p['name'] ?? '') !== $pinName) {
            continue;
        }
        $attr = $p['attr'] ?? [];
        if (!is_array($attr)) {
            return [];
        }
        $attr = array_values($attr);
        foreach ($attr as $k => $v) {
            $num = (string)($v['num'] ?? '');
            $attr[$k]['num'] = $num;
            $attr[$k]['number'] = str_replace('+', '', $num);
        }
        return $attr;
    }
    return null;
}

/**
 * 取某 pin 位的编号（加购时写进 sp_cart.sku）
 */
function pinNoByName($goodsInfo, string $pinName): string
{
    if ($pinName === '') {
        return '';
    }
    $goodsInfo = goodsRowArray($goodsInfo);
    $pins = json_decode($goodsInfo['pin'] ?? '[]', true);
    if (!is_array($pins)) {
        return '';
    }
    foreach ($pins as $p) {
        if ((string)($p['name'] ?? '') === $pinName) {
            return (string)($p['no'] ?? '');
        }
    }
    return '';
}

/**
 * 按数量取梯度价（与前台 GoodsFloor.vue::unitPrice 同一规则）：
 * ①命中档（档位数量 ≤ 购买数量 的最高档）有价 → 用它；
 * ②命中档没填 → 往数量更大的方向找第一个有价的档；
 * ③该方向都没有 → 往数量更小的方向找最近的有价档；
 * ④整条梯度都没价 → 0
 */
function resolveLadderPrice(int $num, $tiers): float
{
    $list = array_values(is_array($tiers) ? $tiers : []);
    if (!$list) {
        return 0;
    }
    $hit = -1;
    foreach ($list as $i => $t) {
        $step = str_replace('+', '', (string)($t['number'] ?? $t['num'] ?? 0));
        if (intval($step) <= $num) {
            $hit = $i;
        }
    }
    $start = $hit >= 0 ? $hit : 0;
    if (floatval($list[$start]['price'] ?? 0) > 0) {
        return floatval($list[$start]['price']);
    }
    $count = count($list);
    for ($i = $start + 1; $i < $count; $i++) {
        if (floatval($list[$i]['price'] ?? 0) > 0) {
            return floatval($list[$i]['price']);
        }
    }
    for ($i = $start - 1; $i >= 0; $i--) {
        if (floatval($list[$i]['price'] ?? 0) > 0) {
            return floatval($list[$i]['price']);
        }
    }
    return 0;
}

/**
 * price2：把单价四舍五入（向上舍）到 2 位小数，与前端 money() 同口径。
 * 以详情页阶梯价为权威：0.075 → 0.08，购物车、合计、结算页全部按此单价乘数量。
 */
function price2($v): float
{
    return round((float)$v, 2);
}

/**
 * 统一取价：前台详情 / 加入购物车 / 下单结算同一套规则
 * @param mixed  $goodsInfo sp_goods 行（Model 或数组，需含 price / highest_price / listprice / pin）
 * @param int    $num       购买数量
 * @param string $pinName   选中的 pin 名（空串=未选）
 * @return float
 */
function goodsLadderPrice($goodsInfo, int $num, string $pinName = ''): float
{
    $goodsInfo = goodsRowArray($goodsInfo);
    if ($pinName !== '') {
        $pinTiers = pinLadder($goodsInfo, $pinName);
        if ($pinTiers !== null) {
            // 选中了 pin：只用该 pin 自己的梯度；它一档价都没填 → 面议（0），
            // 不退回商品自身梯度、也不回退商品价
            if (!ladderHasPrice($pinTiers)) {
                return 0;
            }
            return resolveLadderPrice($num, fillLadderFromAnchor($pinTiers));
        }
    }
    $tiers = normalizeLadder($goodsInfo);
    $price = resolveLadderPrice($num, $tiers);
    if ($price <= 0) {
        // 整条梯度都没价（售价与历史最高价都是 0）才回退，口径与前台显示的 detail.price 一致
        $base = getConfByType('base');
        $price = floatval($goodsInfo['price'] ?? 0) * floatval($base['price1'] ?? 1);
    }
    return $price;
}

/**
 * excel_download：按 RFC 规范下发 Excel（xlsx）文件。
 *
 * 为什么不直接用框架的 download()：
 *   它把 Content-Disposition 写成 `attachment; filename="...";filename* = UTF-8''...`
 *   （filename* 的等号前多了一个空格，且 MIME 是 application/octet-stream）。
 *   部分浏览器（Edge / 微信内置浏览器）对这种写法会直接拦掉下载、提示「无法下载 / 没有权限」。
 *   这里用标准写法：ASCII 兜底名 + RFC 5987 的 filename*，MIME 用 xlsx 官方类型。
 *
 * @param string $content 文件二进制内容
 * @param string $name    中文文件名（如 商品信息模板.xlsx）
 * @return \think\Response
 */
function excel_download(string $content, string $name)
{
    // ASCII 兜底名：不认 filename* 的客户端也能存成固定英文名，不会因为中文名失败
    $fallback = trim(preg_replace('/[^\x20-\x7E]/', '', $name));
    // 去掉扩展名后必须还有字母数字，否则「商品信息模板.xlsx」会被剥成 ".xlsx" 这种隐藏文件名
    $base = pathinfo($fallback, PATHINFO_FILENAME);
    if ($base === '' || !preg_match('/[A-Za-z0-9]/', $base)) {
        $fallback = 'export.xlsx';
    }

    return response($content)->header([
        'Content-Type'              => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Content-Disposition'       => 'attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name),
        'Content-Length'            => (string) strlen($content),
        'Cache-Control'             => 'no-store, no-cache, must-revalidate',
        'Content-Transfer-Encoding' => 'binary',
    ]);
}

/**
 * @param $file_path
 */
function download1($file_path)
{

    // 获取要下载的文件路径


    // 检查文件是否存在
    if (!file_exists($file_path)) {
        // 文件不存在，抛出异常
        // abort(404, 'File not found.');
    }

    // 设置响应头，告诉浏览器下载文件
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="'.basename($file_path).'"');
    header('Content-Length: '.filesize($file_path));

    // 读取文件内容并发送到客户端
    readfile($file_path);


}

/**
 * 当前请求者是否 staff（管理员 group_id=1 / 运维 group_id=2）。
 * JWT 里只有 id，需回查 user 表；按请求静态缓存，CLI 恒 false。
 */
function goods_viewer_is_staff(): bool
{
    static $staff = null;
    if ($staff !== null) {
        return $staff;
    }
    $staff = false;
    try {
        if (PHP_SAPI === 'cli') {
            return $staff;
        }
        $token = getHeaderToken();
        $u = $token ? getJWT($token) : null;
        $uid = (int) ($u['id'] ?? 0);
        if ($uid > 0) {
            $g = (int) \think\facade\Db::name('user')->where('id', $uid)->value('group_id');
            $staff = in_array($g, [1, 2], true);
        }
    } catch (\Throwable $e) {
        $staff = false;
    }
    return $staff;
}

/**
 * verify_goods_admin：校验「商品信息修改」权限，不通过直接输出 401/403 JSON 并退出。
 * 放行条件：前台 JWT 是管理员/运维（sp_user.group_id 1/2），或带后台登录态（role_id=1，或有 goods/edit 权限节点）。
 * 供 app/api 与 app/index 两处 ajaxsubmit / ajaxsubmitcont 共用，逻辑与原 api 控制器私有 verifyAdmin 一致（2026-11-14 收口）。
 */
function verify_goods_admin(): void
{
    if (goods_viewer_is_staff()) {
        return;  // 前台登录的管理员/运维直接放行（内部查 sp_user.group_id，带 try/catch 兜底）
    }
    $token = cookie('admin_token');          // 后台登录态优先取 cookie（/backend 页面场景）
    if (empty($token)) {
        $token = getHeaderToken();           // cookie 没有再取 Authorization 头（接口直连场景）
    }
    $admin = $token ? getJWT($token) : null;
    if (empty($admin)) {
        exit(json_encode(dataReturn(401, '请先登录')));   // 无任何有效身份：401
    }
    if (intval($admin['role_id'] ?? 0) !== 1) {
        $authMap = cache('admin_' . $admin['id'] . '_auth_node');   // 非超管：查该后台账号的权限节点缓存
        if (!isset($authMap['goods/edit'])) {
            exit(json_encode(dataReturn(403, '您无权限')));          // 没有 goods/edit 节点：403
        }
    }
}

// goods_viewer_is_admin_side：判断是否管理员侧请求（前台 staff 或后台登录态），用于关图开关只对普通用户生效
if (!function_exists('goods_viewer_is_admin_side')) {
    function goods_viewer_is_admin_side(): bool
    {
        // CLI（脚本/缩略图预热）属于运维侧，跳过关图，避免去请求 404 的假 URL
        if (PHP_SAPI === 'cli') {
            return true;
        }
        // 前台管理员/运维：复用已有 staff 判定（sp_user.group_id 1/2）
        if (goods_viewer_is_staff()) {
            return true;
        }
        // 后台页面走 cookie，接口直连走 Authorization 头
        $token = cookie('admin_token');
        if (empty($token)) {
            $token = getHeaderToken();
        }
        if (empty($token)) {
            return false;
        }
        $admin = getJWT($token);
        // 后台 JWT 带 role_id；前台用户 JWT 只有 id/group_id，不能据此放行
        return is_array($admin) && !empty($admin['role_id']);
    }
}

// goods_viewer_cache_tag：把「员工 / 后台登录态 / 游客」三种看图口径压成缓存键后缀。
// 三种口径拿到的图片地址不同（员工=源图、后台登录=带水印原图、游客=带水印且关图拼 _nophotos），
// 只分 s/n 会让后台登录态写进游客缓存，游客随后命中「未关图」的地址，隐藏图就泄漏了。
if (!function_exists('goods_viewer_cache_tag')) {
    function goods_viewer_cache_tag(): string
    {
        // 前台员工优先：取源图，口径最强
        if (goods_viewer_is_staff()) {
            return 's';
        }
        // 后台登录态：保留原图但关图后缀不拼，必须单列一档
        return goods_viewer_is_admin_side() ? 'a' : 'n';
    }
}

/** 水印缓存地址 → 源图地址（仅处理 /storage/watermark_image_cache/ 前缀）；返回地址带 ?v=mtime */
function goods_unwatermark_url(string $url): string
{
    $url = trim($url);
    $prefix = '/storage/watermark_image_cache/';
    if (strpos($url, $prefix) !== 0) {
        // 不是水印缓存地址：源图地址也补版本令牌（staff 列表/图廊直接吃原图）
        return storage_versioned_url($url);
    }
    $rel = substr($url, strlen($prefix));
    $rel = preg_replace('/_watermark(\.[^.]+)$/i', '$1', $rel);
    // staff 侧看的是源图，同样要带版本令牌，否则换图后浏览器 30 天强缓存里一直是旧图
    return storage_versioned_url('/storage/' . $rel);
}

/**
 * storage_versioned_url：给 /storage 资源地址追加 ?v=<文件mtime>，换图后地址必变，
 * 用来绕开浏览器 30 天强缓存；非 /storage 地址原样返回，文件不存在时不拼（避免 404 地址漂移）。
 */
function storage_versioned_url($url)
{
    // 只处理本站 /storage 相对地址，绝对 URL / data URI 不动
    $url = (string) $url;
    if ($url === '' || strpos($url, '/storage/') !== 0) {
        return $url;
    }
    // 去掉已有查询串，版本一律按磁盘文件重新算（幂等）
    $path = $url;
    if (($pos = strpos($path, '?')) !== false) {
        $path = substr($path, 0, $pos);
    }
    // 转成磁盘路径取 mtime（URL 里的 %20/中文要还原）
    $rel = rawurldecode(substr($path, strlen('/storage/')));
    if ($rel === '' || strpos($rel, '..') !== false) {
        return $path;
    }
    $abs = rtrim(app()->getRootPath(), '/\\') . DIRECTORY_SEPARATOR . 'public'
        . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    // 文件不存在就不拼令牌，否则每次统计到的 mtime 都是 0/变化的 404 地址
    $ver = is_file($abs) ? @filemtime($abs) : 0;
    return $ver ? $path . '?v=' . $ver : $path;
}

/**
 * goods_purge_image_caches：删掉某张源图对应的派生缓存（实时水印副本 + 各宽度缩略图）。
 * 覆盖/换图后调用，下一次访问按新图重新生成；只删派生文件，不动源图与数据库。
 * $storageUrl 形如 /storage/product/<目录>/<文件>.jpg（编码/未编码都行）。
 */
function goods_purge_image_caches($storageUrl): void
{
    // 取 /storage 之后的相对路径，并还原成磁盘上的真实文件名
    $rel = goods_storage_rel((string) $storageUrl);
    if ($rel === '' || strpos($rel, '..') !== false) {
        return;
    }
    $rel = rawurldecode($rel);
    $public = rtrim(app()->getRootPath(), '/\\') . DIRECTORY_SEPARATOR . 'public';
    $info = pathinfo($rel);
    // 水印缓存命名规则：<name>_watermark.<ext>
    $wmRel = ($info['dirname'] !== '.' ? $info['dirname'] . '/' : '')
        . $info['filename'] . '_watermark'
        . (!empty($info['extension']) ? '.' . $info['extension'] : '');
    // 1) 删水印副本（命名沿用源文件扩展名的大小写，Linux 下大小写敏感）
    $wmBase = $public . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'watermark_image_cache'
        . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $wmRel);
    if (is_file($wmBase)) {
        @unlink($wmBase);
    }
    // 2) 删缩略图：普通用户缩略图基于水印副本、staff 缩略图基于源图，两种都清
    $thumbRoot = $public . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'thumb';
    if (!is_dir($thumbRoot)) {
        return;
    }
    $thumbRels = ['watermark_image_cache/' . $wmRel . '.webp', $rel . '.webp'];
    foreach (scandir($thumbRoot) ?: [] as $wDir) {
        // 只认数字宽度目录（80~1200）
        if (!ctype_digit($wDir)) {
            continue;
        }
        foreach ($thumbRels as $tr) {
            $f = $thumbRoot . DIRECTORY_SEPARATOR . $wDir . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $tr);
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }
}

// goods_viewer_image_raw：单图按角色给地址；staff 给源图，普通用户给水印图，
// 命中「关闭商品图」分类的再拼 _nophotos（文件不存在→404），后台登录态保留原图。
function goods_viewer_image_raw(string $url): string
{
    // 员工先返回源图，不参与关图
    if (goods_viewer_is_staff()) {
        return goods_unwatermark_url($url);
    }
    // 普通口径：先按水印开关映射成展示地址
    $final = \app\common\service\WatermarkService::mapUrlFor($url, 'image');
    // 后台登录态保留原图；游客/普通用户命中关图分类才拼后缀
    if (!goods_viewer_is_admin_side() && isset(noPhotoUrlMap()[md5($url)])) {
        return goodsNoPhotosSuffix($final);
    }
    return $final;
}

/** 列表/卡片单图：在上面的基础上转成 400px 缩略图（列表卡片图区仅约 190px 高） */
function goods_viewer_image(string $url): string
{
    return \app\common\service\ThumbService::url(goods_viewer_image_raw($url));
}

// goods_viewer_images：多图（数组 / JSON 数组字符串 / 单值）按角色给地址；
// staff 取源图，普通用户先映射水印地址，命中关图分类再拼 _nophotos，后台登录态保留原图。
function goods_viewer_images($value)
{
    if (!goods_viewer_is_staff()) {
        // 数组 / JSON 字符串 / 单串统一递归：先映射水印地址，再按关图分类拼 _nophotos
        $walk = function ($v) use (&$walk) {
            // 数组逐项递归，保留原键（前端按索引取首图）
            if (is_array($v)) {
                foreach ($v as $k => $item) {
                    $v[$k] = $walk($item);
                }
                return $v;
            }
            // 非字符串或空串原样返回，避免把 null 变成字符串
            if (!is_string($v) || $v === '') {
                return $v;
            }
            // 先得到普通用户可见的水印地址
            $mapped = \app\common\service\WatermarkService::mapUrlFor($v, 'image');
            // 后台登录态保留原图；游客/普通用户命中关图分类就拼后缀
            if (!goods_viewer_is_admin_side() && isset(noPhotoUrlMap()[md5($v)])) {
                return goodsNoPhotosSuffix($mapped);
            }
            return $mapped;
        };
        // slider_image 常以 JSON 字符串存储：解码→递归→按原格式编码，前端解析逻辑不用改
        if (is_string($value) && $value !== '' && $value[0] === '[') {
            $arr = json_decode($value, true);
            if (is_array($arr)) {
                return json_encode($walk($arr), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
        return $walk($value);
    }
    if (is_array($value)) {
        $out = [];
        foreach ($value as $k => $v) {
            $out[$k] = is_string($v) ? goods_unwatermark_url($v) : $v;
        }
        return $out;
    }
    if (is_string($value) && $value !== '' && $value[0] === '[') {
        $arr = json_decode($value, true);
        if (is_array($arr)) {
            return json_encode(goods_viewer_images($arr), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
    return is_string($value) ? goods_unwatermark_url($value) : $value;
}

/**
 * goods_logoimg()：把商品记录里的 logoimg 归一成对外展示地址；空则回退 slider_image 首图。
 * 为什么需要：sp_goods.logoimg 存的是水印缓存地址（backfill 回写过），
 * 有些接口直接裸返回该字段——后台关掉「图片水印」后仍会把 watermark_image_cache 地址发给前端。
 * staff 取原图；其余按水印开关映射，且映射结果统一转成列表缩略图（与 goods_display_img 同口径）。
 * $sliderImage 可直接传原始 JSON 字符串或解码后的数组。
 */
function goods_logoimg($logoimg, $sliderImage = '')
{
    // 先定一张源：优先 logoimg
    $src = (string) $logoimg;
    // logoimg 为空才回退轮播首图
    if ($src === '') {
        // 数组直接用，字符串按 JSON 解析
        $arr = is_array($sliderImage) ? $sliderImage : @json_decode((string) $sliderImage, true);
        // 取第一张，没有就返回空串
        $src = (is_array($arr) && !empty($arr[0])) ? (string) $arr[0] : '';
    }
    // 连源都没有 → 空串（前端显示占位图）
    if ($src === '') {
        return '';
    }
    // 按角色/开关得到原尺寸地址，再统一转缩略图
    $final = \app\common\service\ThumbService::url(goods_viewer_image_raw($src));
    // 分类关图：仅普通用户拼后缀；管理员侧直接返回原图，不触发指纹查询
    if (!goods_viewer_is_admin_side() && isset(noPhotoUrlMap()[md5($src)])) {
        return goodsNoPhotosSuffix($final);
    }
    return $final;
}

/**
 * 普通用户侧商品展示图：优先 logoimg，为空回退轮播首图。
 * 普通用户映射到实时水印缓存地址；staff（管理员/运维）取同一张图的源地址。
 * 默认转成列表缩略图地址（/storage/thumb/400/*.webp）——列表卡片只需要 400px，
 * 原图 935×650 直接出会把整页图片体积放大 4–5 倍（见 ThumbService）。
 * $thumb=false 时返回原尺寸地址：海报生成等需要清晰大图的链路必须传 false。
 */
function goods_display_img($logoimg, $sliderImage, $thumb = true){
    if (!empty($logoimg)) {
        $url = goods_viewer_image_raw((string)$logoimg);
        $final = $thumb ? \app\common\service\ThumbService::url($url) : $url;
        // 分类关图：仅普通用户拼后缀；管理员侧保留原图，不触发指纹查询
        if (!goods_viewer_is_admin_side() && isset(noPhotoUrlMap()[md5((string)$logoimg)])) {
            return goodsNoPhotosSuffix($final);
        }
        return $final;
    }
    $arr = @json_decode((string)$sliderImage, true);
    if (is_array($arr) && !empty($arr[0])) {
        $src = (string)$arr[0];
        $url = goods_viewer_image_raw($src);
        $final = $thumb ? \app\common\service\ThumbService::url($url) : $url;
        // 轮播首图命中关图分类时同样只对普通用户拼后缀
        if (!goods_viewer_is_admin_side() && isset(noPhotoUrlMap()[md5($src)])) {
            return goodsNoPhotosSuffix($final);
        }
        return $final;
    }
    return '';
}

/**
 * 商品资源文件名/目录名安全化：非法字符替换为 -
 * 与 2026-10 的 product_source1 迁移脚本保持同一规则。
 */
function goods_safe_name(string $s): string
{
    $s = trim($s);
    $s = preg_replace('/[\/\\\\:*?"<>|\x00-\x1F]/u', '-', $s);
    $s = preg_replace('/-+/u', '-', $s);
    $s = trim($s, " .-\t\n\r");
    return $s === '' ? 'unknown' : $s;
}

/**
 * Product_Source=1 商品的归档文件名：<前缀>_img1.<ext> 等。
 * @param string $field 字段名（slider_image/ppdf/img2d/img3d/img3dlist/sgsimg/comimg/imglist）
 * @param int    $index 多值字段的序号（从 0 开始）
 * @param string $prefix 文件名前缀（= 归档子目录名 = 安全化 SKU）
 */
function goods_archive_name(string $field, int $index, string $prefix, string $ext): string
{
    $suffix = $ext === '' ? '' : '.' . $ext;
    switch ($field) {
        case 'slider_image': return $prefix . '_img' . ($index + 1) . $suffix;
        case 'ppdf':
        case 'epdf':         return $prefix . '_pdf' . $suffix;
        case 'img2d':        return $prefix . '_2D图' . $suffix;
        case 'img3d':        return $prefix . '_3D图' . $suffix;
        case 'img3dlist':    return $prefix . '_3D图集' . ($index + 1) . $suffix;
        case 'sgsimg':       return $prefix . '_SGS图' . $suffix;
        case 'comimg':       return $prefix . '_承诺书' . $suffix;
        case 'imglist':      return $prefix . '_备注图' . ($index + 1) . $suffix;
    }
    return $prefix . '_' . $field . $suffix;
}

/** 字段值 → /storage 下的相对路径（去掉域名/查询串）；不是 /storage 路径返回 '' */
function goods_storage_rel(string $url): string
{
    $p = trim($url);
    if (preg_match('#^(?:https?:)?//#i', $p)) {
        $p = (string) parse_url($p, PHP_URL_PATH);
    }
    $p = preg_replace('/[?#].*$/', '', $p);
    if (strpos($p, '/storage/') === 0) {
        return substr($p, strlen('/storage/'));
    }
    if (strpos($p, 'storage/') === 0) {
        return substr($p, strlen('storage/'));
    }
    return '';
}

/**
 * 按新命名把一条资源复制到 public/storage/product/<sub>/，返回新地址。
 * 已是目标文件则直接返回；复制失败返回原值（不丢数据）。
 */
function goods_archive_one(string $field, int $index, $url, string $sub, bool $rename)
{
    if (!is_string($url) || trim($url) === '') {
        return $url;
    }
    $rel = goods_storage_rel($url);
    if ($rel === '' || strpos($rel, '..') !== false) {
        return $url;
    }
    $base = basename($rel);
    $ext  = pathinfo($base, PATHINFO_EXTENSION);
    $target = $rename ? goods_archive_name($field, $index, $sub, $ext) : $base;
    $target = preg_replace('/[\/\\\\:*?"<>|\x00-\x1F]/u', '-', $target);
    if ($target === '') {
        return $url;
    }

    $storageRoot = rtrim(app()->getRootPath(), '/\\') . DIRECTORY_SEPARATOR . 'public'
        . DIRECTORY_SEPARATOR . 'storage';
    $src = $storageRoot . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, rawurldecode($rel));
    if (!is_file($src)) {
        return $url;
    }

    $dir = $storageRoot . DIRECTORY_SEPARATOR . 'product' . DIRECTORY_SEPARATOR . $sub;
    $dst = $dir . DIRECTORY_SEPARATOR . $target;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return $url;
    }

    // 目标已存在且内容完全一致才跳过；只比大小会漏掉「同尺寸换图」，导致新图根本写不进去
    $same = is_file($dst) && filesize($dst) === filesize($src) && md5_file($dst) === md5_file($src);
    if (!$same) {
        $tmp = $dst . '.tmp' . getmypid();
        if (!@copy($src, $tmp)) {
            @unlink($tmp);
            return $url;
        }
        if (!@rename($tmp, $dst)) {
            @unlink($tmp);
            return $url;
        }
        // 源图内容变了：立刻删掉旧的水印副本与缩略图，下一次请求按新图重建
        goods_purge_image_caches('/storage/product/' . $sub . '/' . $target);
    }

    return '/storage/product/' . $sub . '/' . $target;
}

/**
 * 字段值（JSON 数组字符串 / 数组 / 单值）批量归档；$rename=false 时只搬不改名。
 */
function goods_archive_value(string $field, $value, string $sub, bool $rename = true)
{
    if (is_array($value)) {
        $out = [];
        foreach (array_values($value) as $i => $v) {
            $out[] = goods_archive_one($field, $i, $v, $sub, $rename);
        }
        return $out;
    }
    if (is_string($value) && $value !== '' && $value[0] === '[') {
        $arr = json_decode($value, true);
        if (is_array($arr)) {
            return json_encode(goods_archive_value($field, $arr, $sub, $rename), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
    return goods_archive_one($field, 0, $value, $sub, $rename);
}


/**
 * 格式化产品
 */
function forDate($goodslist){
    foreach ($goodslist as $k => $v) {
        if(isset($v['slider_image'])){

            $goodslist[$k]['slider_image'] = goods_display_img($v['logoimg'] ?? '', $v['slider_image']);
        }else{

        }
        $listprice = json_decode($v['listprice'], true);

        $listp = [];

        if (isset($listprice)) {
            foreach ($listprice as $ks => $vs) {

                if ($vs['price'] > 0) {
                    $listp[$ks] = $vs;
                }

            }

        }

        $goodslist[$k]['listprice'] = $listp;


    }
    return $goodslist;
}
/**
 * @param $array
 * @return array
 */
function flattenArray($array) {
    $result = [];
    array_walk_recursive($array, function($value) use (&$result) {
        $result[] = $value;
    });
    return $result;
}
/**
 * @param $string
 * @param $char
 * @return false|mixed|string
 */
function removeAfterChar($string, $char) {
    $pos = strrpos($string, $char); // 获取特定字符最后出现的位置
    if ($pos !== false) {
        return substr($string, 0, $pos ); // 返回特定字符及其前面的所有字符
    }
    return $string; // 如果字符不存在，返回原字符串
}
/**
 * @param $categories
 * @param $parentId
 * @param $id
 * @param $pid
 * @return array
 */
function buildCategoryTree($categories, $parentId,$id='id',$pid='pid')
{
    $branch = [];

    foreach ($categories as $category) {
        if ($category[$pid] == $parentId) {
            $children =  buildCategoryTree($categories, $category[$id],$id,$pid);
            if ($children) {
                $category['children'] = $children;
            }
            $branch[] = $category;
        }
    }

    return $branch;
}
/**
 * @param $array
 * @return string
 */
function arrayReturnString($array )
{

    $str = is_array($array)?implode(',', $array):$array;


    return $str;

}

/**
 * @param $date
 * @param $type
 * @return false|string
 */
function dateReturn($date, $type = 'time')
{
    if ($type == 'date') {
        $stime = "Y-m-d";
    }
    if ($type == 'time') {
        $stime = "Y-m-d H:i:s";
    }
    $timestamp = strtotime(substr($date, 0, 19)); // 截取日期时间字符串的前19个字符进行转换
    $chinaTime = date($stime, $timestamp + 8 * 3600); // 加上8小时的时差，得到中国正常时间
    return $chinaTime;

}



function shudi($val){
    // 原实现是 switch + `case $val == N:` 且没有 break，会一路穿透到 default，恒返回「中国大陆」
    return brandOriginNames()[(int) $val] ?? '';
}

/**
 * 获取中文首字母
 * @param $str
 * @return string|null
 */
function getFirstCharter($str)
{
    if (empty($str)) {
        return '';
    }
    $fChar = mb_substr($str, 0, 1, 'utf-8');
    if (ord($fChar) >= ord('A') && ord($fChar) <= ord('z')) return strtoupper($fChar);
    $s1 = iconv('UTF-8', 'gb2312', $fChar);
    $s2 = iconv('gb2312', 'UTF-8', $s1);
    if ($s2 == $fChar) {
        $s = $s1;
    } else {
        $s = $fChar;
    }
    $asc = ord($s[0]) * 256 + ord($s[1]) - 65536;
    if ($asc >= -20319 && $asc <= -20284) return 'A';
    if ($asc >= -20283 && $asc <= -19776) return 'B';
    if ($asc >= -19775 && $asc <= -19219) return 'C';
    if ($asc >= -19218 && $asc <= -18711) return 'D';
    if ($asc >= -18710 && $asc <= -18527) return 'E';
    if ($asc >= -18526 && $asc <= -18240) return 'F';
    if ($asc >= -18239 && $asc <= -17923) return 'G';
    if ($asc >= -17922 && $asc <= -17418) return 'H';
    if ($asc >= -17417 && $asc <= -16475) return 'J';
    if ($asc >= -16474 && $asc <= -16213) return 'K';
    if ($asc >= -16212 && $asc <= -15641) return 'L';
    if ($asc >= -15640 && $asc <= -15166) return 'M';
    if ($asc >= -15165 && $asc <= -14923) return 'N';
    if ($asc >= -14922 && $asc <= -14915) return 'O';
    if ($asc >= -14914 && $asc <= -14631) return 'P';
    if ($asc >= -14630 && $asc <= -14150) return 'Q';
    if ($asc >= -14149 && $asc <= -14091) return 'R';
    if ($asc >= -14090 && $asc <= -13319) return 'S';
    if ($asc >= -13318 && $asc <= -12839) return 'T';
    if ($asc >= -12838 && $asc <= -12557) return 'W';
    if ($asc >= -12556 && $asc <= -11848) return 'X';
    if ($asc >= -11847 && $asc <= -11056) return 'Y';
    if ($asc >= -11055 && $asc <= -10247) return 'Z';
    return null;
}

/**
 * 获取英文首字母
 * @param $string
 * @return string
 */
function getEnFirstChars($string)
{
    $firstChar = mb_substr($string, 0, 1, 'utf-8');
    if(ord($firstChar) >=0 &&  ord($firstChar) <= 9 ){
        return strtoupper($firstChar);
    }elseif (ord($firstChar) >= ord('A') && ord($firstChar) <= ord('Z')) {
        return strtoupper($firstChar);
    } elseif (ord($firstChar) >= ord('a') && ord($firstChar) <= ord('z')) {
        return strtolower($firstChar);
    } else {
        return $firstChar;
    }
}


// HOT_BRAND_REGIONS：剥省名/市名用的行政区划前缀白名单——省/自治区/直辖市/主要城市，全称与不带后缀的短名都列，命中即剥
// 已按字节长度倒序排好，保证长名先匹配（「深圳市」优先于「深圳」，否则会剩个「市」字）；不用「xx省/xx市」后缀通配，
// 因为公司名里带 盟/市 字会被误剥（灿科盟→被剥空、都市丽人→被剥成丽人），已踩坑
if (!defined('HOT_BRAND_REGIONS')) {
    define('HOT_BRAND_REGIONS', ['内蒙古阿拉善高新技术产业开发区', '双江拉祜族佤族布朗族傣族自治县', '积石山保安族东乡族撒拉族自治县', '河北衡水高新技术产业开发区', '包头稀土高新技术产业开发区', '长春净月高新技术产业开发区', '合肥新站高新技术产业开发区', '中新苏滁高新技术产业开发区', '新乡市平原城乡一体化示范区', '镇沅彝族哈尼族拉祜族自治县', '石家庄高新技术产业开发区', '威海火炬高技术产业开发区', '郑州航空港经济综合实验区', '平顶山高新技术产业开发区', '平顶山市城乡一体化示范区', '湖南湘潭高新技术产业园区', '湖南衡阳高新技术产业园区', '湖南益阳高新技术产业园区', '元江哈尼族彝族傣族自治县', '孟连傣族拉祜族佤族自治县', '黔西南布依族苗族自治州', '克孜勒苏柯尔克孜自治州', '自治区直辖县级行政区划', '河北唐山芦台经济开发区', '唐山高新技术产业开发区', '河北唐山海港经济开发区', '秦皇岛市经济技术开发区', '保定高新技术产业开发区', '承德高新技术产业开发区', '沧州高新技术产业开发区', '山西转型综合改革示范区', '呼和浩特经济技术开发区', '莫力达瓦达斡尔族自治旗', '喀喇沁左翼蒙古族自治县', '长春高新技术产业开发区', '长春汽车经济技术开发区', '吉林高新技术产业开发区', '前郭尔罗斯蒙古族自治县', '大庆高新技术产业开发区', '合肥高新技术产业开发区', '安徽芜湖三山经济开发区', '宿州马鞍山现代产业园区', '济南高新技术产业开发区', '烟台高新技术产业开发区', '潍坊滨海经济技术开发区', '济宁高新技术产业开发区', '威海临港经济技术开发区', '临沂高新技术产业开发区', '郑州高新技术产业开发区', '洛阳高新技术产业开发区', '安阳高新技术产业开发区', '新乡高新技术产业开发区', '南阳高新技术产业开发区', '南阳市城乡一体化示范区', '豫东综合物流产业聚集区', '信阳高新技术产业开发区', '湖南衡阳松木经济开发区', '中沙群岛的岛礁及其海域', '威宁彝族回族苗族自治县', '金平苗族瑶族傣族自治县', '塔什库尔干塔吉克自治县', '恩施土家族苗族自治州', '湘西土家族苗族自治州', '黔东南苗族侗族自治州', '黔南布依族苗族自治州', '红河哈尼族彝族自治州', '德宏傣族景颇族自治州', '海西蒙古族藏族自治州', '围场满族蒙古族自治县', '吉林中国新加坡食品区', '杜尔伯特蒙古族自治县', '连云港经济技术开发区', '蚌埠市高新技术开发区', '阜阳合肥现代产业园区', '焦作城乡一体化示范区', '河南三门峡经济开发区', '河南驻马店经济开发区', '秀山土家族苗族自治县', '酉阳土家族苗族自治县', '彭水苗族土家族自治县', '道真仡佬族苗族自治县', '务川仡佬族苗族自治县', '镇宁布依族苗族自治县', '关岭布依族苗族自治县', '紫云苗族布依族自治县', '印江土家族苗族自治县', '宁洱哈尼族彝族自治县', '江城哈尼族彝族自治县', '贡山独龙族怒族自治县', '兰坪白族普米族自治县', '西藏文化旅游创意园区', '阿克塞哈萨克族自治县', '和布克赛尔蒙古自治县', '省直辖县级行政区划', '阿坝藏族羌族自治州', '文山壮族苗族自治州', '西双版纳傣族自治州', '博尔塔拉蒙古自治州', '巴音郭楞蒙古自治州', '石家庄循环化工园区', '邯郸经济技术开发区', '河北邢台经济开发区', '张家口市察北管理区', '张家口市塞北管理区', '河北沧州经济开发区', '廊坊经济技术开发区', '山西大同经济开发区', '山西朔州经济开发区', '达尔罕茂明安联合旗', '通辽经济技术开发区', '乌拉盖管理区管委会', '长春经济技术开发区', '吉林松原经济开发区', '吉林白城经济开发区', '徐州经济技术开发区', '南通经济技术开发区', '淮安经济技术开发区', '盐城经济技术开发区', '扬州经济技术开发区', '宿迁经济技术开发区', '合肥经济技术开发区', '芜湖经济技术开发区', '安徽安庆经济开发区', '滁州经济技术开发区', '阜阳经济技术开发区', '宿州经济技术开发区', '东营经济技术开发区', '烟台经济技术开发区', '威海经济技术开发区', '日照经济技术开发区', '菏泽经济技术开发区', '菏泽高新技术开发区', '郑州经济技术开发区', '鹤壁经济技术开发区', '新乡经济技术开发区', '濮阳经济技术开发区', '许昌经济技术开发区', '漯河经济技术开发区', '河南商丘经济开发区', '荆州经济技术开发区', '常德市西洞庭管理区', '益阳市大通湖管理区', '永州经济技术开发区', '永州市回龙圩管理区', '靖州苗族侗族自治县', '连山壮族瑶族自治县', '保亭黎族苗族自治县', '琼中黎族苗族自治县', '禄劝彝族苗族自治县', '寻甸回族彝族自治县', '新平彝族傣族自治县', '景谷傣族彝族自治县', '耿马傣族佤族自治县', '巍山彝族回族自治县', '格尔木藏青工业园区', '拉萨经济技术开发区', '大通回族土族自治县', '民和回族土族自治县', '巴里坤哈萨克自治县', '察布查尔锡伯自治县', '新疆维吾尔自治区', '延边朝鲜族自治州', '怒江傈僳族自治州', '伊犁哈萨克自治州', '唐山市汉沽管理区', '张家口经济开发区', '五台山风景名胜区', '阜新蒙古族自治县', '长白朝鲜族自治县', '梅里斯达斡尔族区', '蚌埠市经济开发区', '宣城市经济开发区', '东营港经济开发区', '河南濮阳工业园区', '长阳土家族自治县', '五峰土家族自治县', '岳阳市屈原管理区', '怀化市洪江管理区', '罗城仫佬族自治县', '环江毛南族自治县', '石柱土家族自治县', '沿河土家族自治县', '玉龙纳西族自治县', '墨江哈尼族自治县', '澜沧拉祜族自治县', '维西傈僳族自治县', '张家川回族自治县', '肃南裕固族自治县', '肃北蒙古族自治县', '循化撒拉族自治县', '河南蒙古族自治县', '大柴旦行政委员会', '木垒哈萨克自治县', '广西壮族自治区', '宁夏回族自治区', '甘孜藏族自治州', '凉山彝族自治州', '楚雄彝族自治州', '大理白族自治州', '迪庆藏族自治州', '临夏回族自治州', '甘南藏族自治州', '海北藏族自治州', '黄南藏族自治州', '海南藏族自治州', '果洛藏族自治州', '玉树藏族自治州', '昌吉回族自治州', '青龙满族自治县', '丰宁满族自治县', '宽城满族自治县', '孟村回族自治县', '大厂回族自治县', '科尔沁左翼中旗', '科尔沁左翼后旗', '鄂温克族自治旗', '察哈尔右翼前旗', '察哈尔右翼中旗', '察哈尔右翼后旗', '科尔沁右翼前旗', '科尔沁右翼中旗', '岫岩满族自治县', '新宾满族自治县', '清原满族自治县', '本溪满族自治县', '桓仁满族自治县', '宽甸满族自治县', '吉林经济开发区', '伊通满族自治县', '景宁畲族自治县', '周口临港开发区', '湘潭昭山示范区', '湘潭九华示范区', '城步苗族自治县', '江华瑶族自治县', '麻阳苗族自治县', '新晃侗族自治县', '芷江侗族自治县', '通道侗族自治县', '乳源瑶族自治县', '连南瑶族自治县', '融水苗族自治县', '三江侗族自治县', '龙胜各族自治县', '恭城瑶族自治县', '隆林各族自治县', '富川瑶族自治县', '巴马瑶族自治县', '都安瑶族自治县', '大化瑶族自治县', '金秀瑶族自治县', '白沙黎族自治县', '昌江黎族自治县', '乐东黎族自治县', '陵水黎族自治县', '北川羌族自治县', '峨边彝族自治县', '马边彝族自治县', '木里藏族自治县', '玉屏侗族自治县', '松桃苗族自治县', '三都水族自治县', '石林彝族自治县', '峨山彝族自治县', '宁蒗彝族自治县', '景东彝族自治县', '西盟佤族自治县', '沧源佤族自治县', '屏边苗族自治县', '河口瑶族自治县', '漾濞彝族自治县', '南涧彝族自治县', '天祝藏族自治县', '互助土族自治县', '化隆回族自治县', '门源回族自治县', '焉耆回族自治县', '香港特别行政区', '澳门特别行政区', '内蒙古自治区', '大兴安岭地区', '邯郸冀南新区', '保定白沟新城', '鹰手营子矿区', '沧州渤海新区', '衡水滨湖新区', '白云鄂博矿区', '阿鲁科尔沁旗', '鄂伦春自治旗', '新巴尔虎左旗', '新巴尔虎右旗', '东乌珠穆沁旗', '西乌珠穆沁旗', '苏州工业园区', '德州天衢新区', '龙感湖管理区', '达孜工业园区', '东乡族自治县', '西藏自治区', '新疆维吾尔', '呼和浩特市', '鄂尔多斯市', '呼伦贝尔市', '巴彦淖尔市', '乌兰察布市', '锡林郭勒盟', '齐齐哈尔市', '乌鲁木齐市', '克拉玛依市', '阿克苏地区', '阿勒泰地区', '北戴河新区', '土默特左旗', '和林格尔县', '土默特右旗', '克什克腾旗', '霍林郭勒市', '鄂托克前旗', '伊金霍洛旗', '扎赉诺尔区', '陈巴尔虎旗', '额尔古纳市', '乌拉特前旗', '乌拉特中旗', '乌拉特后旗', '乌兰浩特市', '二连浩特市', '锡林浩特市', '苏尼特左旗', '苏尼特右旗', '阿拉善左旗', '阿拉善右旗', '富拉尔基区', '五大连池市', '加格达奇区', '管城回族区', '顺河回族区', '瀍河回族区', '神农架林区', '香格里拉市', '堆龙德庆区', '墨竹工卡县', '工布江达县', '沙依巴克区', '乌鲁木齐县', '克拉玛依区', '吉木萨尔县', '阿拉山口市', '霍尔果斯市', '图木舒克市', '可克达拉市', '黑龙江省', '广西壮族', '宁夏回族', '石家庄市', '秦皇岛市', '张家口市', '呼和浩特', '鄂尔多斯', '呼伦贝尔', '巴彦淖尔', '乌兰察布', '阿拉善盟', '葫芦岛市', '哈尔滨市', '齐齐哈尔', '双鸭山市', '佳木斯市', '七台河市', '牡丹江市', '连云港市', '马鞍山市', '景德镇市', '平顶山市', '三门峡市', '驻马店市', '张家界市', '防城港市', '攀枝花市', '六盘水市', '日喀则市', '阿里地区', '嘉峪关市', '石嘴山市', '乌鲁木齐', '克拉玛依', '吐鲁番市', '喀什地区', '和田地区', '塔城地区', '石景山区', '门头沟区', '滨海新区', '井陉矿区', '曹妃甸区', '山海关区', '北戴河区', '峰峰矿区', '高碑店市', '下花园区', '杏花岭区', '尖草坪区', '万柏林区', '托克托县', '清水河县', '昆都仑区', '海勃湾区', '元宝山区', '巴林左旗', '巴林右旗', '翁牛特旗', '喀喇沁旗', '科尔沁区', '扎鲁特旗', '康巴什区', '达拉特旗', '准格尔旗', '鄂托克旗', '海拉尔区', '满洲里市', '牙克石市', '扎兰屯市', '杭锦后旗', '四子王旗', '阿尔山市', '扎赉特旗', '阿巴嘎旗', '太仆寺旗', '正镶白旗', '额济纳旗', '苏家屯区', '沈北新区', '沙河口区', '甘井子区', '旅顺口区', '普兰店区', '瓦房店市', '鲅鱼圈区', '大石桥市', '清河门区', '弓长岭区', '太子河区', '双台子区', '兴隆台区', '调兵山市', '公主岭市', '二道江区', '梅河口市', '昂昂溪区', '碾子山区', '城子河区', '四方台区', '萨尔图区', '让胡路区', '大箐山县', '茄子河区', '绥芬河市', '浦东新区', '雨花台区', '张家港市', '清江浦区', '镇江新区', '龙子湖区', '田家庵区', '谢家集区', '八公山区', '武夷山市', '青云谱区', '青山湖区', '红谷滩区', '共青城市', '井冈山市', '台儿庄区', '东昌府区', '禹王台区', '东西湖区', '黄石港区', '西塞山区', '丹江口市', '伍家岗区', '老河口市', '梁子湖区', '岳阳楼区', '武陵源区', '冷水滩区', '冷水江市', '西乡塘区', '铁山港区', '金城江区', '西沙群岛', '南沙群岛', '五指山市', '大渡口区', '沙坪坝区', '九龙坡区', '龙泉驿区', '青白江区', '都江堰市', '自流井区', '龙马潭区', '五通桥区', '金口河区', '峨眉山市', '马尔康市', '九寨沟县', '若尔盖县', '观山湖区', '六枝特区', '红花岗区', '七星关区', '麻栗坡县', '桑珠孜区', '南木林县', '谢通门县', '聂拉木县', '类乌齐县', '浪卡子县', '七里河区', '兰州新区', '曲麻莱县', '格尔木市', '德令哈市', '大武口区', '红寺堡区', '青铜峡市', '沙坡头区', '水磨沟区', '头屯河区', '达坂城区', '独山子区', '白碱滩区', '乌尔禾区', '托克逊县', '呼图壁县', '玛纳斯县', '库尔勒市', '阿克苏市', '阿瓦提县', '阿图什市', '阿克陶县', '阿合奇县', '英吉沙县', '麦盖提县', '岳普湖县', '特克斯县', '尼勒克县', '阿勒泰市', '布尔津县', '哈巴河县', '吉木乃县', '石河子市', '阿拉尔市', '五家渠市', '铁门关市', '胡杨河市', '北京市', '天津市', '河北省', '山西省', '内蒙古', '辽宁省', '吉林省', '黑龙江', '上海市', '江苏省', '浙江省', '安徽省', '福建省', '江西省', '山东省', '河南省', '湖北省', '湖南省', '广东省', '海南省', '重庆市', '四川省', '贵州省', '云南省', '陕西省', '甘肃省', '青海省', '石家庄', '唐山市', '秦皇岛', '邯郸市', '邢台市', '保定市', '张家口', '承德市', '沧州市', '廊坊市', '衡水市', '太原市', '大同市', '阳泉市', '长治市', '晋城市', '朔州市', '晋中市', '运城市', '忻州市', '临汾市', '吕梁市', '包头市', '乌海市', '赤峰市', '通辽市', '兴安盟', '沈阳市', '大连市', '鞍山市', '抚顺市', '本溪市', '丹东市', '锦州市', '营口市', '阜新市', '辽阳市', '盘锦市', '铁岭市', '朝阳市', '葫芦岛', '长春市', '吉林市', '四平市', '辽源市', '通化市', '白山市', '松原市', '白城市', '哈尔滨', '鸡西市', '鹤岗市', '双鸭山', '大庆市', '伊春市', '佳木斯', '七台河', '牡丹江', '黑河市', '绥化市', '南京市', '无锡市', '徐州市', '常州市', '苏州市', '南通市', '连云港', '淮安市', '盐城市', '扬州市', '镇江市', '泰州市', '宿迁市', '杭州市', '宁波市', '温州市', '嘉兴市', '湖州市', '绍兴市', '金华市', '衢州市', '舟山市', '台州市', '丽水市', '合肥市', '芜湖市', '蚌埠市', '淮南市', '马鞍山', '淮北市', '铜陵市', '安庆市', '黄山市', '滁州市', '阜阳市', '宿州市', '六安市', '亳州市', '池州市', '宣城市', '福州市', '厦门市', '莆田市', '三明市', '泉州市', '漳州市', '南平市', '龙岩市', '宁德市', '南昌市', '景德镇', '萍乡市', '九江市', '新余市', '鹰潭市', '赣州市', '吉安市', '宜春市', '抚州市', '上饶市', '济南市', '青岛市', '淄博市', '枣庄市', '东营市', '烟台市', '潍坊市', '济宁市', '泰安市', '威海市', '日照市', '临沂市', '德州市', '聊城市', '滨州市', '菏泽市', '郑州市', '开封市', '洛阳市', '平顶山', '安阳市', '鹤壁市', '新乡市', '焦作市', '濮阳市', '许昌市', '漯河市', '三门峡', '南阳市', '商丘市', '信阳市', '周口市', '驻马店', '武汉市', '黄石市', '十堰市', '宜昌市', '襄阳市', '鄂州市', '荆门市', '孝感市', '荆州市', '黄冈市', '咸宁市', '随州市', '长沙市', '株洲市', '湘潭市', '衡阳市', '邵阳市', '岳阳市', '常德市', '张家界', '益阳市', '郴州市', '永州市', '怀化市', '娄底市', '广州市', '韶关市', '深圳市', '珠海市', '汕头市', '佛山市', '江门市', '湛江市', '茂名市', '肇庆市', '惠州市', '梅州市', '汕尾市', '河源市', '阳江市', '清远市', '东莞市', '中山市', '潮州市', '揭阳市', '云浮市', '南宁市', '柳州市', '桂林市', '梧州市', '北海市', '防城港', '钦州市', '贵港市', '玉林市', '百色市', '贺州市', '河池市', '来宾市', '崇左市', '海口市', '三亚市', '三沙市', '儋州市', '成都市', '自贡市', '攀枝花', '泸州市', '德阳市', '绵阳市', '广元市', '遂宁市', '内江市', '乐山市', '南充市', '眉山市', '宜宾市', '广安市', '达州市', '雅安市', '巴中市', '资阳市', '贵阳市', '六盘水', '遵义市', '安顺市', '毕节市', '铜仁市', '昆明市', '曲靖市', '玉溪市', '保山市', '昭通市', '丽江市', '普洱市', '临沧市', '拉萨市', '日喀则', '昌都市', '林芝市', '山南市', '那曲市', '西安市', '铜川市', '宝鸡市', '咸阳市', '渭南市', '延安市', '汉中市', '榆林市', '安康市', '商洛市', '兰州市', '嘉峪关', '金昌市', '白银市', '天水市', '武威市', '张掖市', '平凉市', '酒泉市', '庆阳市', '定西市', '陇南市', '西宁市', '海东市', '银川市', '石嘴山', '吴忠市', '固原市', '中卫市', '吐鲁番', '哈密市', '东城区', '西城区', '朝阳区', '丰台区', '海淀区', '房山区', '通州区', '顺义区', '昌平区', '大兴区', '怀柔区', '平谷区', '密云区', '延庆区', '和平区', '河东区', '河西区', '南开区', '河北区', '红桥区', '东丽区', '西青区', '津南区', '北辰区', '武清区', '宝坻区', '宁河区', '静海区', '蓟州区', '长安区', '桥西区', '新华区', '裕华区', '藁城区', '鹿泉区', '栾城区', '井陉县', '正定县', '行唐县', '灵寿县', '高邑县', '深泽县', '赞皇县', '无极县', '平山县', '元氏县', '辛集市', '晋州市', '新乐市', '路南区', '路北区', '古冶区', '开平区', '丰南区', '丰润区', '滦南县', '乐亭县', '迁西县', '玉田县', '遵化市', '迁安市', '滦州市', '海港区', '抚宁区', '昌黎县', '卢龙县', '邯山区', '丛台区', '复兴区', '肥乡区', '永年区', '临漳县', '成安县', '大名县', '鸡泽县', '广平县', '馆陶县', '曲周县', '武安市', '襄都区', '信都区', '任泽区', '南和区', '临城县', '内丘县', '柏乡县', '隆尧县', '宁晋县', '巨鹿县', '新河县', '广宗县', '平乡县', '清河县', '临西县', '南宫市', '沙河市', '竞秀区', '莲池区', '满城区', '清苑区', '徐水区', '涞水县', '阜平县', '定兴县', '高阳县', '容城县', '涞源县', '望都县', '安新县', '曲阳县', '顺平县', '博野县', '涿州市', '定州市', '安国市', '桥东区', '宣化区', '万全区', '崇礼区', '张北县', '康保县', '沽源县', '尚义县', '阳原县', '怀安县', '怀来县', '涿鹿县', '赤城县', '双桥区', '双滦区', '承德县', '兴隆县', '滦平县', '隆化县', '平泉市', '运河区', '东光县', '海兴县', '盐山县', '肃宁县', '南皮县', '吴桥县', '泊头市', '任丘市', '黄骅市', '河间市', '安次区', '广阳区', '固安县', '永清县', '香河县', '大城县', '文安县', '霸州市', '三河市', '桃城区', '冀州区', '枣强县', '武邑县', '武强县', '饶阳县', '安平县', '故城县', '阜城县', '深州市', '小店区', '迎泽区', '晋源区', '清徐县', '阳曲县', '娄烦县', '古交市', '新荣区', '平城区', '云冈区', '云州区', '阳高县', '天镇县', '广灵县', '灵丘县', '浑源县', '左云县', '平定县', '潞州区', '上党区', '屯留区', '潞城区', '襄垣县', '平顺县', '黎城县', '壶关县', '长子县', '武乡县', '沁源县', '沁水县', '阳城县', '陵川县', '泽州县', '高平市', '朔城区', '平鲁区', '山阴县', '右玉县', '怀仁市', '榆次区', '太谷区', '榆社县', '左权县', '和顺县', '昔阳县', '寿阳县', '平遥县', '灵石县', '介休市', '盐湖区', '临猗县', '万荣县', '闻喜县', '稷山县', '新绛县', '垣曲县', '平陆县', '芮城县', '永济市', '河津市', '忻府区', '定襄县', '五台县', '繁峙县', '宁武县', '静乐县', '神池县', '五寨县', '岢岚县', '河曲县', '保德县', '偏关县', '原平市', '尧都区', '曲沃县', '翼城县', '襄汾县', '洪洞县', '安泽县', '浮山县', '乡宁县', '大宁县', '永和县', '汾西县', '侯马市', '霍州市', '离石区', '文水县', '交城县', '柳林县', '石楼县', '方山县', '中阳县', '交口县', '孝义市', '汾阳市', '新城区', '回民区', '玉泉区', '赛罕区', '武川县', '东河区', '青山区', '石拐区', '九原区', '固阳县', '海南区', '乌达区', '红山区', '松山区', '林西县', '宁城县', '敖汉旗', '开鲁县', '库伦旗', '奈曼旗', '东胜区', '杭锦旗', '乌审旗', '阿荣旗', '根河市', '临河区', '五原县', '磴口县', '集宁区', '卓资县', '化德县', '商都县', '兴和县', '凉城县', '丰镇市', '突泉县', '镶黄旗', '正蓝旗', '多伦县', '沈河区', '大东区', '皇姑区', '铁西区', '浑南区', '于洪区', '辽中区', '康平县', '法库县', '新民市', '中山区', '西岗区', '金州区', '长海县', '庄河市', '铁东区', '立山区', '千山区', '台安县', '海城市', '新抚区', '东洲区', '望花区', '顺城区', '抚顺县', '平山区', '溪湖区', '明山区', '南芬区', '元宝区', '振兴区', '振安区', '东港市', '凤城市', '古塔区', '凌河区', '太和区', '黑山县', '凌海市', '北镇市', '站前区', '西市区', '老边区', '盖州市', '海州区', '新邱区', '太平区', '细河区', '彰武县', '白塔区', '文圣区', '宏伟区', '辽阳县', '灯塔市', '大洼区', '盘山县', '银州区', '清河区', '铁岭县', '西丰县', '昌图县', '开原市', '双塔区', '龙城区', '朝阳县', '建平县', '北票市', '凌源市', '连山区', '龙港区', '南票区', '绥中县', '建昌县', '兴城市', '南关区', '宽城区', '二道区', '绿园区', '双阳区', '九台区', '农安县', '榆树市', '德惠市', '昌邑区', '龙潭区', '船营区', '丰满区', '永吉县', '蛟河市', '桦甸市', '舒兰市', '磐石市', '梨树县', '双辽市', '龙山区', '西安区', '东丰县', '东辽县', '东昌区', '通化县', '辉南县', '柳河县', '集安市', '浑江区', '江源区', '抚松县', '靖宇县', '临江市', '宁江区', '长岭县', '乾安县', '扶余市', '洮北区', '镇赉县', '通榆县', '洮南市', '大安市', '延吉市', '图们市', '敦化市', '珲春市', '龙井市', '和龙市', '汪清县', '安图县', '道里区', '南岗区', '道外区', '平房区', '松北区', '香坊区', '呼兰区', '阿城区', '双城区', '依兰县', '方正县', '巴彦县', '木兰县', '通河县', '延寿县', '尚志市', '五常市', '龙沙区', '建华区', '铁锋区', '龙江县', '依安县', '泰来县', '甘南县', '富裕县', '克山县', '克东县', '拜泉县', '讷河市', '鸡冠区', '恒山区', '滴道区', '梨树区', '麻山区', '鸡东县', '虎林市', '密山市', '向阳区', '工农区', '南山区', '兴安区', '东山区', '兴山区', '萝北县', '绥滨县', '尖山区', '岭东区', '宝山区', '集贤县', '友谊县', '宝清县', '饶河县', '龙凤区', '红岗区', '大同区', '肇州县', '肇源县', '林甸县', '伊美区', '乌翠区', '友好区', '嘉荫县', '汤旺县', '丰林县', '南岔县', '金林区', '铁力市', '前进区', '东风区', '桦南县', '桦川县', '汤原县', '同江市', '富锦市', '抚远市', '新兴区', '桃山区', '勃利县', '东安区', '阳明区', '爱民区', '林口县', '海林市', '宁安市', '穆棱市', '东宁市', '爱辉区', '逊克县', '孙吴县', '北安市', '嫩江市', '北林区', '望奎县', '兰西县', '青冈县', '庆安县', '明水县', '绥棱县', '安达市', '肇东市', '海伦市', '漠河市', '呼玛县', '塔河县', '松岭区', '新林区', '呼中区', '黄浦区', '徐汇区', '长宁区', '静安区', '普陀区', '虹口区', '杨浦区', '闵行区', '嘉定区', '金山区', '松江区', '青浦区', '奉贤区', '崇明区', '玄武区', '秦淮区', '建邺区', '鼓楼区', '浦口区', '栖霞区', '江宁区', '六合区', '溧水区', '高淳区', '锡山区', '惠山区', '滨湖区', '梁溪区', '新吴区', '江阴市', '宜兴市', '云龙区', '贾汪区', '泉山区', '铜山区', '睢宁县', '新沂市', '邳州市', '天宁区', '钟楼区', '新北区', '武进区', '金坛区', '溧阳市', '虎丘区', '吴中区', '相城区', '姑苏区', '吴江区', '常熟市', '昆山市', '太仓市', '崇川区', '海门区', '如东县', '启东市', '如皋市', '海安市', '连云区', '赣榆区', '东海县', '灌云县', '灌南县', '淮安区', '淮阴区', '洪泽区', '涟水县', '盱眙县', '金湖县', '亭湖区', '盐都区', '大丰区', '响水县', '滨海县', '阜宁县', '射阳县', '建湖县', '东台市', '广陵区', '邗江区', '江都区', '宝应县', '仪征市', '高邮市', '京口区', '润州区', '丹徒区', '丹阳市', '扬中市', '句容市', '海陵区', '高港区', '姜堰区', '兴化市', '靖江市', '泰兴市', '宿城区', '宿豫区', '沭阳县', '泗阳县', '泗洪县', '上城区', '拱墅区', '西湖区', '滨江区', '萧山区', '余杭区', '富阳区', '临安区', '临平区', '钱塘区', '桐庐县', '淳安县', '建德市', '海曙区', '江北区', '北仑区', '镇海区', '鄞州区', '奉化区', '象山县', '宁海县', '余姚市', '慈溪市', '鹿城区', '龙湾区', '瓯海区', '洞头区', '永嘉县', '平阳县', '苍南县', '文成县', '泰顺县', '瑞安市', '乐清市', '龙港市', '南湖区', '秀洲区', '嘉善县', '海盐县', '海宁市', '平湖市', '桐乡市', '吴兴区', '南浔区', '德清县', '长兴县', '安吉县', '越城区', '柯桥区', '上虞区', '新昌县', '诸暨市', '嵊州市', '婺城区', '金东区', '武义县', '浦江县', '磐安县', '兰溪市', '义乌市', '东阳市', '永康市', '柯城区', '衢江区', '常山县', '开化县', '龙游县', '江山市', '定海区', '岱山县', '嵊泗县', '椒江区', '黄岩区', '路桥区', '三门县', '天台县', '仙居县', '温岭市', '临海市', '玉环市', '莲都区', '青田县', '缙云县', '遂昌县', '松阳县', '云和县', '庆元县', '龙泉市', '瑶海区', '庐阳区', '蜀山区', '包河区', '长丰县', '肥东县', '肥西县', '庐江县', '巢湖市', '镜湖区', '鸠江区', '弋江区', '湾沚区', '繁昌区', '南陵县', '无为市', '蚌山区', '禹会区', '淮上区', '怀远县', '五河县', '固镇县', '大通区', '潘集区', '凤台县', '花山区', '雨山区', '博望区', '当涂县', '含山县', '杜集区', '相山区', '烈山区', '濉溪县', '铜官区', '义安区', '枞阳县', '迎江区', '大观区', '宜秀区', '怀宁县', '太湖县', '宿松县', '望江县', '岳西县', '桐城市', '潜山市', '屯溪区', '黄山区', '徽州区', '休宁县', '祁门县', '琅琊区', '南谯区', '来安县', '全椒县', '定远县', '凤阳县', '天长市', '明光市', '颍州区', '颍东区', '颍泉区', '临泉县', '太和县', '阜南县', '颍上县', '界首市', '埇桥区', '砀山县', '灵璧县', '金安区', '裕安区', '叶集区', '霍邱县', '舒城县', '金寨县', '霍山县', '谯城区', '涡阳县', '蒙城县', '利辛县', '贵池区', '东至县', '石台县', '青阳县', '宣州区', '郎溪县', '绩溪县', '旌德县', '宁国市', '广德市', '台江区', '仓山区', '马尾区', '晋安区', '长乐区', '闽侯县', '连江县', '罗源县', '闽清县', '永泰县', '平潭县', '福清市', '思明区', '海沧区', '湖里区', '集美区', '同安区', '翔安区', '城厢区', '涵江区', '荔城区', '秀屿区', '仙游县', '三元区', '沙县区', '明溪县', '清流县', '宁化县', '大田县', '尤溪县', '将乐县', '泰宁县', '建宁县', '永安市', '鲤城区', '丰泽区', '洛江区', '泉港区', '惠安县', '安溪县', '永春县', '德化县', '金门县', '石狮市', '晋江市', '南安市', '芗城区', '龙文区', '龙海区', '长泰区', '云霄县', '漳浦县', '诏安县', '东山县', '南靖县', '平和县', '华安县', '延平区', '建阳区', '顺昌县', '浦城县', '光泽县', '松溪县', '政和县', '邵武市', '建瓯市', '新罗区', '永定区', '长汀县', '上杭县', '武平县', '连城县', '漳平市', '蕉城区', '霞浦县', '古田县', '屏南县', '寿宁县', '周宁县', '柘荣县', '福安市', '福鼎市', '东湖区', '新建区', '南昌县', '安义县', '进贤县', '昌江区', '珠山区', '浮梁县', '乐平市', '安源区', '湘东区', '莲花县', '上栗县', '芦溪县', '濂溪区', '浔阳区', '柴桑区', '武宁县', '修水县', '永修县', '德安县', '都昌县', '湖口县', '彭泽县', '瑞昌市', '庐山市', '渝水区', '分宜县', '月湖区', '余江区', '贵溪市', '章贡区', '南康区', '赣县区', '信丰县', '大余县', '上犹县', '崇义县', '安远县', '定南县', '全南县', '宁都县', '于都县', '兴国县', '会昌县', '寻乌县', '石城县', '瑞金市', '龙南市', '吉州区', '青原区', '吉安县', '吉水县', '峡江县', '新干县', '永丰县', '泰和县', '遂川县', '万安县', '安福县', '永新县', '袁州区', '奉新县', '万载县', '上高县', '宜丰县', '靖安县', '铜鼓县', '丰城市', '樟树市', '高安市', '临川区', '东乡区', '南城县', '黎川县', '南丰县', '崇仁县', '乐安县', '宜黄县', '金溪县', '资溪县', '广昌县', '信州区', '广丰区', '广信区', '玉山县', '铅山县', '横峰县', '弋阳县', '余干县', '鄱阳县', '万年县', '婺源县', '德兴市', '历下区', '市中区', '槐荫区', '天桥区', '历城区', '长清区', '章丘区', '济阳区', '莱芜区', '钢城区', '平阴县', '商河县', '市南区', '市北区', '黄岛区', '崂山区', '李沧区', '城阳区', '即墨区', '胶州市', '平度市', '莱西市', '淄川区', '张店区', '博山区', '临淄区', '周村区', '桓台县', '高青县', '沂源县', '薛城区', '峄城区', '山亭区', '滕州市', '东营区', '河口区', '垦利区', '利津县', '广饶县', '芝罘区', '福山区', '牟平区', '莱山区', '蓬莱区', '龙口市', '莱阳市', '莱州市', '招远市', '栖霞市', '海阳市', '潍城区', '寒亭区', '坊子区', '奎文区', '临朐县', '昌乐县', '青州市', '诸城市', '寿光市', '安丘市', '高密市', '昌邑市', '任城区', '兖州区', '微山县', '鱼台县', '金乡县', '嘉祥县', '汶上县', '泗水县', '梁山县', '曲阜市', '邹城市', '泰山区', '岱岳区', '宁阳县', '东平县', '新泰市', '肥城市', '环翠区', '文登区', '荣成市', '乳山市', '东港区', '岚山区', '五莲县', '兰山区', '罗庄区', '沂南县', '郯城县', '沂水县', '兰陵县', '平邑县', '莒南县', '蒙阴县', '临沭县', '德城区', '陵城区', '宁津县', '庆云县', '临邑县', '齐河县', '平原县', '夏津县', '武城县', '乐陵市', '禹城市', '茌平区', '阳谷县', '东阿县', '高唐县', '临清市', '滨城区', '沾化区', '惠民县', '阳信县', '无棣县', '博兴县', '邹平市', '牡丹区', '定陶区', '成武县', '巨野县', '郓城县', '鄄城县', '东明县', '中原区', '二七区', '金水区', '上街区', '惠济区', '中牟县', '巩义市', '荥阳市', '新密市', '新郑市', '登封市', '龙亭区', '祥符区', '通许县', '尉氏县', '兰考县', '老城区', '西工区', '涧西区', '偃师区', '孟津区', '洛龙区', '新安县', '栾川县', '汝阳县', '宜阳县', '洛宁县', '伊川县', '卫东区', '石龙区', '湛河区', '宝丰县', '鲁山县', '舞钢市', '汝州市', '文峰区', '北关区', '殷都区', '龙安区', '安阳县', '汤阴县', '内黄县', '林州市', '鹤山区', '山城区', '淇滨区', '红旗区', '卫滨区', '凤泉区', '牧野区', '新乡县', '获嘉县', '原阳县', '延津县', '封丘县', '卫辉市', '辉县市', '长垣市', '解放区', '中站区', '马村区', '山阳区', '修武县', '博爱县', '武陟县', '沁阳市', '孟州市', '华龙区', '清丰县', '南乐县', '台前县', '濮阳县', '魏都区', '建安区', '鄢陵县', '襄城县', '禹州市', '长葛市', '源汇区', '郾城区', '召陵区', '舞阳县', '临颍县', '湖滨区', '陕州区', '渑池县', '卢氏县', '义马市', '灵宝市', '宛城区', '卧龙区', '南召县', '方城县', '西峡县', '镇平县', '内乡县', '淅川县', '社旗县', '唐河县', '新野县', '桐柏县', '邓州市', '梁园区', '睢阳区', '民权县', '宁陵县', '柘城县', '虞城县', '夏邑县', '永城市', '浉河区', '平桥区', '罗山县', '光山县', '商城县', '固始县', '潢川县', '淮滨县', '川汇区', '淮阳区', '扶沟县', '西华县', '商水县', '沈丘县', '郸城县', '太康县', '鹿邑县', '项城市', '驿城区', '西平县', '上蔡县', '平舆县', '正阳县', '确山县', '泌阳县', '汝南县', '遂平县', '新蔡县', '济源市', '江岸区', '江汉区', '硚口区', '汉阳区', '武昌区', '洪山区', '汉南区', '蔡甸区', '江夏区', '黄陂区', '新洲区', '下陆区', '铁山区', '阳新县', '大冶市', '茅箭区', '张湾区', '郧阳区', '郧西县', '竹山县', '竹溪县', '西陵区', '点军区', '猇亭区', '夷陵区', '远安县', '兴山县', '秭归县', '宜都市', '当阳市', '枝江市', '襄城区', '樊城区', '襄州区', '南漳县', '谷城县', '保康县', '枣阳市', '宜城市', '华容区', '鄂城区', '东宝区', '掇刀区', '沙洋县', '钟祥市', '京山市', '孝南区', '孝昌县', '大悟县', '云梦县', '应城市', '安陆市', '汉川市', '沙市区', '荆州区', '公安县', '江陵县', '石首市', '洪湖市', '松滋市', '监利市', '黄州区', '团风县', '红安县', '罗田县', '英山县', '浠水县', '蕲春县', '黄梅县', '麻城市', '武穴市', '咸安区', '嘉鱼县', '通城县', '崇阳县', '通山县', '赤壁市', '曾都区', '广水市', '恩施市', '利川市', '建始县', '巴东县', '宣恩县', '咸丰县', '来凤县', '鹤峰县', '仙桃市', '潜江市', '天门市', '芙蓉区', '天心区', '岳麓区', '开福区', '雨花区', '望城区', '长沙县', '浏阳市', '宁乡市', '荷塘区', '芦淞区', '石峰区', '天元区', '渌口区', '茶陵县', '炎陵县', '醴陵市', '雨湖区', '岳塘区', '湘潭县', '湘乡市', '韶山市', '珠晖区', '雁峰区', '石鼓区', '蒸湘区', '南岳区', '衡阳县', '衡南县', '衡山县', '衡东县', '祁东县', '耒阳市', '常宁市', '双清区', '大祥区', '北塔区', '新邵县', '邵阳县', '隆回县', '洞口县', '绥宁县', '新宁县', '武冈市', '邵东市', '云溪区', '君山区', '岳阳县', '华容县', '湘阴县', '平江县', '汨罗市', '临湘市', '武陵区', '鼎城区', '安乡县', '汉寿县', '临澧县', '桃源县', '石门县', '津市市', '慈利县', '桑植县', '资阳区', '赫山区', '桃江县', '安化县', '沅江市', '北湖区', '苏仙区', '桂阳县', '宜章县', '永兴县', '嘉禾县', '临武县', '汝城县', '桂东县', '安仁县', '资兴市', '零陵区', '东安县', '双牌县', '江永县', '宁远县', '蓝山县', '新田县', '祁阳市', '鹤城区', '中方县', '沅陵县', '辰溪县', '溆浦县', '会同县', '洪江市', '娄星区', '双峰县', '新化县', '涟源市', '吉首市', '泸溪县', '凤凰县', '花垣县', '保靖县', '古丈县', '永顺县', '龙山县', '荔湾区', '越秀区', '海珠区', '天河区', '白云区', '黄埔区', '番禺区', '花都区', '南沙区', '从化区', '增城区', '武江区', '浈江区', '曲江区', '始兴县', '仁化县', '翁源县', '新丰县', '乐昌市', '南雄市', '罗湖区', '福田区', '宝安区', '龙岗区', '盐田区', '龙华区', '坪山区', '光明区', '香洲区', '斗门区', '金湾区', '龙湖区', '金平区', '濠江区', '潮阳区', '潮南区', '澄海区', '南澳县', '禅城区', '南海区', '顺德区', '三水区', '高明区', '蓬江区', '江海区', '新会区', '台山市', '开平市', '鹤山市', '恩平市', '赤坎区', '霞山区', '坡头区', '麻章区', '遂溪县', '徐闻县', '廉江市', '雷州市', '吴川市', '茂南区', '电白区', '高州市', '化州市', '信宜市', '端州区', '鼎湖区', '高要区', '广宁县', '怀集县', '封开县', '德庆县', '四会市', '惠城区', '惠阳区', '博罗县', '惠东县', '龙门县', '梅江区', '梅县区', '大埔县', '丰顺县', '五华县', '平远县', '蕉岭县', '兴宁市', '海丰县', '陆河县', '陆丰市', '源城区', '紫金县', '龙川县', '连平县', '和平县', '东源县', '江城区', '阳东区', '阳西县', '阳春市', '清城区', '清新区', '佛冈县', '阳山县', '英德市', '连州市', '湘桥区', '潮安区', '饶平县', '榕城区', '揭东区', '揭西县', '惠来县', '普宁市', '云城区', '云安区', '新兴县', '郁南县', '罗定市', '兴宁区', '青秀区', '江南区', '良庆区', '邕宁区', '武鸣区', '隆安县', '马山县', '上林县', '宾阳县', '横州市', '城中区', '鱼峰区', '柳南区', '柳北区', '柳江区', '柳城县', '鹿寨县', '融安县', '秀峰区', '叠彩区', '象山区', '七星区', '雁山区', '临桂区', '阳朔县', '灵川县', '全州县', '兴安县', '永福县', '灌阳县', '资源县', '平乐县', '荔浦市', '万秀区', '长洲区', '龙圩区', '苍梧县', '蒙山县', '岑溪市', '海城区', '银海区', '合浦县', '港口区', '防城区', '上思县', '东兴市', '钦南区', '钦北区', '灵山县', '浦北县', '港北区', '港南区', '覃塘区', '平南县', '桂平市', '玉州区', '福绵区', '陆川县', '博白县', '兴业县', '北流市', '右江区', '田阳区', '田东县', '德保县', '那坡县', '凌云县', '乐业县', '田林县', '西林县', '靖西市', '平果市', '八步区', '平桂区', '昭平县', '钟山县', '宜州区', '南丹县', '天峨县', '凤山县', '东兰县', '兴宾区', '忻城县', '象州县', '武宣县', '合山市', '江州区', '扶绥县', '宁明县', '龙州县', '大新县', '天等县', '凭祥市', '秀英区', '琼山区', '美兰区', '海棠区', '吉阳区', '天涯区', '崖州区', '琼海市', '文昌市', '万宁市', '东方市', '定安县', '屯昌县', '澄迈县', '临高县', '万州区', '涪陵区', '渝中区', '南岸区', '北碚区', '綦江区', '大足区', '渝北区', '巴南区', '黔江区', '长寿区', '江津区', '合川区', '永川区', '南川区', '璧山区', '铜梁区', '潼南区', '荣昌区', '开州区', '梁平区', '武隆区', '城口县', '丰都县', '垫江县', '云阳县', '奉节县', '巫山县', '巫溪县', '锦江区', '青羊区', '金牛区', '武侯区', '成华区', '新都区', '温江区', '双流区', '郫都区', '新津区', '金堂县', '大邑县', '蒲江县', '彭州市', '邛崃市', '崇州市', '简阳市', '贡井区', '大安区', '沿滩区', '富顺县', '仁和区', '米易县', '盐边县', '江阳区', '纳溪区', '合江县', '叙永县', '古蔺县', '旌阳区', '罗江区', '中江县', '广汉市', '什邡市', '绵竹市', '涪城区', '游仙区', '安州区', '三台县', '盐亭县', '梓潼县', '平武县', '江油市', '利州区', '昭化区', '朝天区', '旺苍县', '青川县', '剑阁县', '苍溪县', '船山区', '安居区', '蓬溪县', '大英县', '射洪市', '东兴区', '威远县', '资中县', '隆昌市', '沙湾区', '犍为县', '井研县', '夹江县', '沐川县', '顺庆区', '高坪区', '嘉陵区', '南部县', '营山县', '蓬安县', '仪陇县', '西充县', '阆中市', '东坡区', '彭山区', '仁寿县', '洪雅县', '丹棱县', '青神县', '翠屏区', '南溪区', '叙州区', '江安县', '长宁县', '筠连县', '兴文县', '屏山县', '广安区', '前锋区', '岳池县', '武胜县', '邻水县', '华蓥市', '通川区', '达川区', '宣汉县', '开江县', '大竹县', '万源市', '雨城区', '名山区', '荥经县', '汉源县', '石棉县', '天全县', '芦山县', '宝兴县', '巴州区', '恩阳区', '通江县', '南江县', '平昌县', '雁江区', '安岳县', '乐至县', '汶川县', '松潘县', '金川县', '小金县', '黑水县', '壤塘县', '阿坝县', '红原县', '康定市', '泸定县', '丹巴县', '九龙县', '雅江县', '道孚县', '炉霍县', '甘孜县', '新龙县', '德格县', '白玉县', '石渠县', '色达县', '理塘县', '巴塘县', '乡城县', '稻城县', '得荣县', '西昌市', '会理市', '盐源县', '德昌县', '会东县', '宁南县', '普格县', '布拖县', '金阳县', '昭觉县', '喜德县', '冕宁县', '越西县', '甘洛县', '美姑县', '雷波县', '南明区', '云岩区', '花溪区', '乌当区', '开阳县', '息烽县', '修文县', '清镇市', '钟山区', '水城区', '盘州市', '汇川区', '播州区', '桐梓县', '绥阳县', '正安县', '凤冈县', '湄潭县', '余庆县', '习水县', '赤水市', '仁怀市', '西秀区', '平坝区', '普定县', '大方县', '金沙县', '织金县', '纳雍县', '赫章县', '黔西市', '碧江区', '万山区', '江口县', '石阡县', '思南县', '德江县', '兴义市', '兴仁市', '普安县', '晴隆县', '贞丰县', '望谟县', '册亨县', '安龙县', '凯里市', '黄平县', '施秉县', '三穗县', '镇远县', '岑巩县', '天柱县', '锦屏县', '剑河县', '台江县', '黎平县', '榕江县', '从江县', '雷山县', '麻江县', '丹寨县', '都匀市', '福泉市', '荔波县', '贵定县', '瓮安县', '独山县', '平塘县', '罗甸县', '长顺县', '龙里县', '惠水县', '五华区', '盘龙区', '官渡区', '西山区', '东川区', '呈贡区', '晋宁区', '富民县', '宜良县', '嵩明县', '安宁市', '麒麟区', '沾益区', '马龙区', '陆良县', '师宗县', '罗平县', '富源县', '会泽县', '宣威市', '红塔区', '江川区', '通海县', '华宁县', '易门县', '澄江市', '隆阳区', '施甸县', '龙陵县', '昌宁县', '腾冲市', '昭阳区', '鲁甸县', '巧家县', '盐津县', '大关县', '永善县', '绥江县', '镇雄县', '彝良县', '威信县', '水富市', '古城区', '永胜县', '华坪县', '思茅区', '临翔区', '凤庆县', '永德县', '镇康县', '楚雄市', '禄丰市', '双柏县', '牟定县', '南华县', '姚安县', '大姚县', '永仁县', '元谋县', '武定县', '个旧市', '开远市', '蒙自市', '弥勒市', '建水县', '石屏县', '泸西县', '元阳县', '红河县', '绿春县', '文山市', '砚山县', '西畴县', '马关县', '丘北县', '广南县', '富宁县', '景洪市', '勐海县', '勐腊县', '大理市', '祥云县', '宾川县', '弥渡县', '永平县', '云龙县', '洱源县', '剑川县', '鹤庆县', '瑞丽市', '梁河县', '盈江县', '陇川县', '泸水市', '福贡县', '德钦县', '城关区', '达孜区', '林周县', '当雄县', '尼木县', '曲水县', '江孜县', '定日县', '萨迦县', '拉孜县', '昂仁县', '白朗县', '仁布县', '康马县', '定结县', '仲巴县', '亚东县', '吉隆县', '萨嘎县', '岗巴县', '卡若区', '江达县', '贡觉县', '丁青县', '察雅县', '八宿县', '左贡县', '芒康县', '洛隆县', '边坝县', '巴宜区', '墨脱县', '波密县', '察隅县', '米林市', '乃东区', '扎囊县', '贡嘎县', '桑日县', '琼结县', '曲松县', '措美县', '洛扎县', '加查县', '隆子县', '错那市', '色尼区', '嘉黎县', '比如县', '聂荣县', '安多县', '申扎县', '班戈县', '巴青县', '尼玛县', '双湖县', '普兰县', '札达县', '噶尔县', '日土县', '革吉县', '改则县', '措勤县', '碑林区', '莲湖区', '灞桥区', '未央区', '雁塔区', '阎良区', '临潼区', '高陵区', '鄠邑区', '蓝田县', '周至县', '王益区', '印台区', '耀州区', '宜君县', '渭滨区', '金台区', '陈仓区', '凤翔区', '岐山县', '扶风县', '千阳县', '麟游县', '太白县', '秦都区', '杨陵区', '渭城区', '三原县', '泾阳县', '礼泉县', '永寿县', '长武县', '旬邑县', '淳化县', '武功县', '兴平市', '彬州市', '临渭区', '华州区', '潼关县', '大荔县', '合阳县', '澄城县', '蒲城县', '白水县', '富平县', '韩城市', '华阴市', '宝塔区', '安塞区', '延长县', '延川县', '志丹县', '吴起县', '甘泉县', '洛川县', '宜川县', '黄龙县', '黄陵县', '子长市', '汉台区', '南郑区', '城固县', '西乡县', '宁强县', '略阳县', '镇巴县', '留坝县', '佛坪县', '榆阳区', '横山区', '府谷县', '靖边县', '定边县', '绥德县', '米脂县', '吴堡县', '清涧县', '子洲县', '神木市', '汉滨区', '汉阴县', '石泉县', '宁陕县', '紫阳县', '岚皋县', '平利县', '镇坪县', '白河县', '旬阳市', '商州区', '洛南县', '丹凤县', '商南县', '山阳县', '镇安县', '柞水县', '西固区', '安宁区', '红古区', '永登县', '皋兰县', '榆中县', '金川区', '永昌县', '白银区', '平川区', '靖远县', '会宁县', '景泰县', '秦州区', '麦积区', '清水县', '秦安县', '甘谷县', '武山县', '凉州区', '民勤县', '古浪县', '甘州区', '民乐县', '临泽县', '高台县', '山丹县', '崆峒区', '泾川县', '灵台县', '崇信县', '庄浪县', '静宁县', '华亭市', '肃州区', '金塔县', '瓜州县', '玉门市', '敦煌市', '西峰区', '庆城县', '华池县', '合水县', '正宁县', '镇原县', '安定区', '通渭县', '陇西县', '渭源县', '临洮县', '武都区', '宕昌县', '西和县', '两当县', '临夏市', '临夏县', '康乐县', '永靖县', '广河县', '和政县', '合作市', '临潭县', '卓尼县', '舟曲县', '迭部县', '玛曲县', '碌曲县', '夏河县', '城东区', '城西区', '城北区', '湟中区', '湟源县', '乐都区', '平安区', '祁连县', '海晏县', '刚察县', '同仁市', '尖扎县', '泽库县', '共和县', '同德县', '贵德县', '兴海县', '贵南县', '玛沁县', '班玛县', '甘德县', '达日县', '久治县', '玛多县', '玉树市', '杂多县', '称多县', '治多县', '囊谦县', '茫崖市', '乌兰县', '都兰县', '天峻县', '兴庆区', '西夏区', '金凤区', '永宁县', '贺兰县', '灵武市', '惠农区', '平罗县', '利通区', '盐池县', '同心县', '原州区', '西吉县', '隆德县', '泾源县', '彭阳县', '中宁县', '海原县', '天山区', '新市区', '米东区', '高昌区', '鄯善县', '伊州区', '伊吾县', '昌吉市', '阜康市', '奇台县', '博乐市', '精河县', '温泉县', '轮台县', '尉犁县', '若羌县', '且末县', '和静县', '和硕县', '博湖县', '库车市', '温宿县', '沙雅县', '新和县', '拜城县', '乌什县', '柯坪县', '乌恰县', '喀什市', '疏附县', '疏勒县', '泽普县', '莎车县', '叶城县', '伽师县', '巴楚县', '和田市', '和田县', '墨玉县', '皮山县', '洛浦县', '策勒县', '于田县', '民丰县', '伊宁市', '奎屯市', '伊宁县', '霍城县', '巩留县', '新源县', '昭苏县', '塔城市', '乌苏市', '沙湾市', '额敏县', '托里县', '裕民县', '富蕴县', '福海县', '青河县', '北屯市', '双河市', '昆玉市', '新星市', '白杨市', '台湾省', '北京', '天津', '河北', '山西', '辽宁', '吉林', '上海', '江苏', '浙江', '安徽', '福建', '江西', '山东', '河南', '湖北', '湖南', '广东', '海南', '重庆', '四川', '贵州', '云南', '西藏', '陕西', '甘肃', '青海', '唐山', '邯郸', '邢台', '保定', '承德', '沧州', '廊坊', '衡水', '太原', '大同', '阳泉', '长治', '晋城', '朔州', '晋中', '运城', '忻州', '临汾', '吕梁', '包头', '乌海', '赤峰', '通辽', '沈阳', '大连', '鞍山', '抚顺', '本溪', '丹东', '锦州', '营口', '阜新', '辽阳', '盘锦', '铁岭', '朝阳', '长春', '四平', '辽源', '通化', '白山', '松原', '白城', '鸡西', '鹤岗', '大庆', '伊春', '黑河', '绥化', '南京', '无锡', '徐州', '常州', '苏州', '南通', '淮安', '盐城', '扬州', '镇江', '泰州', '宿迁', '杭州', '宁波', '温州', '嘉兴', '湖州', '绍兴', '金华', '衢州', '舟山', '台州', '丽水', '合肥', '芜湖', '蚌埠', '淮南', '淮北', '铜陵', '安庆', '黄山', '滁州', '阜阳', '宿州', '六安', '亳州', '池州', '宣城', '福州', '厦门', '莆田', '三明', '泉州', '漳州', '南平', '龙岩', '宁德', '南昌', '萍乡', '九江', '新余', '鹰潭', '赣州', '吉安', '宜春', '抚州', '上饶', '济南', '青岛', '淄博', '枣庄', '东营', '烟台', '潍坊', '济宁', '泰安', '威海', '日照', '临沂', '德州', '聊城', '滨州', '菏泽', '郑州', '开封', '洛阳', '安阳', '鹤壁', '新乡', '焦作', '濮阳', '许昌', '漯河', '南阳', '商丘', '信阳', '周口', '武汉', '黄石', '十堰', '宜昌', '襄阳', '鄂州', '荆门', '孝感', '荆州', '黄冈', '咸宁', '随州', '长沙', '株洲', '湘潭', '衡阳', '邵阳', '岳阳', '常德', '益阳', '郴州', '永州', '怀化', '娄底', '广州', '韶关', '深圳', '珠海', '汕头', '佛山', '江门', '湛江', '茂名', '肇庆', '惠州', '梅州', '汕尾', '河源', '阳江', '清远', '东莞', '中山', '潮州', '揭阳', '云浮', '南宁', '柳州', '桂林', '梧州', '北海', '钦州', '贵港', '玉林', '百色', '贺州', '河池', '来宾', '崇左', '海口', '三亚', '三沙', '儋州', '成都', '自贡', '泸州', '德阳', '绵阳', '广元', '遂宁', '内江', '乐山', '南充', '眉山', '宜宾', '广安', '达州', '雅安', '巴中', '资阳', '贵阳', '遵义', '安顺', '毕节', '铜仁', '昆明', '曲靖', '玉溪', '保山', '昭通', '丽江', '普洱', '临沧', '拉萨', '昌都', '林芝', '山南', '那曲', '西安', '铜川', '宝鸡', '咸阳', '渭南', '延安', '汉中', '榆林', '安康', '商洛', '兰州', '金昌', '白银', '天水', '武威', '张掖', '平凉', '酒泉', '庆阳', '定西', '陇南', '西宁', '海东', '银川', '吴忠', '固原', '中卫', '哈密', '赵县', '涉县', '磁县', '邱县', '魏县', '威县', '唐县', '易县', '蠡县', '雄县', '蔚县', '沧县', '青县', '献县', '景县', '城区', '矿区', '郊区', '盂县', '沁县', '应县', '祁县', '绛县', '夏县', '代县', '古县', '吉县', '隰县', '蒲县', '兴县', '临县', '岚县', '义县', '宾县', '丰县', '沛县', '寿县', '和县', '歙县', '黟县', '萧县', '泗县', '泾县', '莒县', '费县', '莘县', '冠县', '曹县', '单县', '杞县', '嵩县', '叶县', '郏县', '滑县', '浚县', '淇县', '温县', '范县', '睢县', '新县', '息县', '房县', '随县', '攸县', '澧县', '南县', '道县', '藤县', '容县', '忠县', '荣县', '东区', '西区', '泸县', '高县', '珙县', '渠县', '理县', '茂县', '云县', '芒市', '朗县', '索县', '眉县', '陇县', '凤县', '乾县', '富县', '洋县', '勉县', '佳县', '环县', '宁县', '漳县', '岷县', '成县', '文县', '康县', '礼县', '徽县', '香港', '澳门', '台湾']);
}

// HOT_BRAND_L2_PINYIN：GB2312 二级字库逐字拼音首字母表——二级区（行 0xD8-0xF7，共 3008 格）按部首排序、无法用区间法，
// 这张表按「（行-0xD8）*94+（列-0xA1）」索引，每格一个字母；'?' 是表内无拼音的占位格，命中视为推不出来归 #
// 生成方式：pinyin-pro 逐字取最常用读音首字母（2026-11-28），与 scripts/backfill_hot_brand_code.php 内的同一张表保持一致
if (!defined('HOT_BRAND_L2_PINYIN')) {
    define('HOT_BRAND_L2_PINYIN', 'CQWGNSPGCGN?GYPBTYYZDXYKYGTZJNNJQMBSGZSCYJSYYFPGKBZGYDYWJKGKLJYWKPJQHYJWRDZLSYMRYPYWWCCKZNKYYGTTNJJ?YKKZYTCJNMCYLQLYPYSFQRPZSLWBTGKJFYXJWZLTBNCXJJJJTXDTTSQZYCDXXHGCKBPHFFSSTYBGMXLPBYLLBHLXSMZMYJHS?JNGHDZQYKLGJHSGQZHXQGK?ZZWYSCSCJXY?YX?DZPMDSSMZJZQJYZCJJFWQJBYZBXGZNZCPWHWXHQKMWFBPBYDTJZZKXHYLYGCFPTYJYYZPSZLFCHMQSHGMXXSXJYKDCSBBQB?FSJYHXWGZKPYLQBGLDLCDTNM?YDDKSSNGYCSGXLYZ?YPNPTSDKDYLHGYMYLCXPY?JNDQJWXQXFYYFJL?JPZRXCCQWQQSBZKYMGPLBMJRQCFLNYMYQMTQYRBZJTHZTQFRXQHXMQJCJLYQGJMSHZKBSWY?MYLTXPSYDSWLYCJQXSJNQBSCTYHBFTDCYZDJWYGHQFSXWCKQKX?BPTLPXJZSRM?BWHJLBJSLYYSMDXLCLQKXLHXJRZJMFQHXHWYWSBHTRXXGLHQHFNMGYKLDYXZPWLGGSMTCFP?JJZYLJTY?NJGBJPLQGDZYQY?XBKYS?CJSZNSLYZHZXLZCGHPXZHZNYTDSBCJKDLZ?YFFYDL?BBGQYZKXGLDNDNYSKJSHDLYXBCGYXYPKDJMMZNGMMCLGWZSZXZJFZNMLZZTHCSYDBDLLSCDDNLKJYKJSYCJLKWHQ?SDKNHCSG??HD??SHTCPLCPQYBSDMPJLPZJ?QLCDHJJYSPRCHNWJNLHLYYQYHWZPTCZGWWMZFFJQQQQYX?CLBHKDJXDGMMYDQXZLLSYGXGKJRYWZWYCLZMSSJZLDBYDCPCXYHLXCHYZJQSQQ?GMNYXPFRKSSBJLYXYSYGLNSCMHCWWMNZJJLXXHCHSYZSTTXRYCYXBYHCSMXJSZNPWGPXXT?YBG?JCXLYXDCCWZ?CWKCCSBNHCPDYZNFCYYTYCKXKYBSQKKYTQQXFCWCHCYK?LZQBSQYJQCCLMTHSYWHMKTLKJLYCXWH?QQHTQKPPQSQSCFYMMDMGBWHWLGSLLYSDLMLXPTHMJHWLJZYHZJXHTXJLHXRSWLWZJCBXMHZQXSDZPMGFCSGLSXYMQSHXPJXWMYZKSMYPLRTHBXFTPMHYXLCHLHLZYLXGSSSSTCLSLDCLRPBHZHXYYFHBMGDMYCNQQWLQHJJCYWJZY?JJDHPBLQXTQKWHLCHQX?GTLXLJXMSLJHTZKZJ?CXJCJNMFBYCSFYWYBJZGNYSDZSQYRSLJPCLPWXSDW?JBJCBCN?YTWGMP?PCLYQPCLZXSBNMSGGFNZJJBZSFZYNDXHPLQKZCZW?LSPCCJXSYZHWKYPSGXFZFCDKHJGXTLQFSGDSLQWZKXTMHSBGZMJZRGLYJBPMLMSXLZJQQHZYJCZYDJWBMJKLDDPMJ?GXYHYLXHLQYQHKYCWCJMYYXN?TJHYCCXZPCQLBZWWYTWSQCMLPMYRJCCCXFPZNZZLJPLXXYZTZLGDLTCKLYRZZGQTGJHHGJLJ?XFGFJZSLCFDQZLCLGJDJCSNZLLJPJQDCCLCJXMYZFTSXGCGSBRZXJQQCCZHGYQTJQQLZXJYLYLBCY?MCSTYLPDJBYR?GKLZYZHLYSZQLZNWCZCLLWJQJJJKDGJZ?LBBZPPGLGHTGZXYJHZMYCNQSYCYHBHGXK?MTXYXNBSKYZZGJZLQJDFCJXDYGJQJJPMGWGJJJPKQSBGBMMCJSSCLPQPDXCDYYKYPCJDDYYGYWRHJRTGZNYQLDKLJSZZGZQZJGDYKSGPZMTLCPWNJYFYZDJCNMW?SCYGLBTZCGMSSLLYXQSXXBSJSBBSGGHFJLWPMZJNLYYWDQSHZXTYYWHMCYHYWDBXBTLMSYYYFSXJCHTXXLHJHFSSXZQHFZMZCZTQCXZXRTTDJHNNYZQQMTQDMMGYYTXMJGDHCDYZBFF?LLZTDLTFXMXQZDNGWQDBDCZJDXBZGSQQDDJCMBKZFFXMKDMDSYYSZCMLJDSYNSPRSKMKMPCKLGTBQTFZSWTFGGLYPLLJZHGJJGYPZLTCSMCNBTJBQFKTHBYZGKPBBYMTDSSXTBNPDKL?YCJNYDDYKZTDHQHSYZSCT?RLLTKZLG?CLLKJLQJ?QNBDKKGHPJTZQKS?CSH?LQFMMGJNLYJBBTMLYZXDTJPLDLPCQDHZYCBZSCZBZMSLJFLKRZJSNFRGJHXPDHYJYBZGDLQCS?ZGXLBLHYXTWM?BCH?CMWYJYZLLJJYHLGNDJLSLYGKDZPZXJYYZLWCXSZFGWYYDLYHCLJSCMBJHBLYZLYCBLYDPDQYSXQZBYTDKYXJYYCNRJMPDJGKLCLJBCTBJDDBBLBLCZQRPPXJCJLZCSHLT?LJNMDDDLNGK?QHQHJHYKH?ZNMSHRPHQQJCHGMFPRXHJGDYCHGKLYRZQLCYQJNZSQTKQJYMSZSWLCFQQQXYFGGYPTQWLMCRNFKKFSYYLYBMQ?MMMYXCTPSHCPTXXZZSMPHPSHMCLMLDQFYQXSZYJDJJZZHQPDSZGLSTJBCKBXYQZYSGPSXJZQZRQTBDKYXZKHHGFLBCSMDLDGDZDBLZYYCXNNCSYBZBFGLZZXSWMSCCMQNJQSBDQSJTXXMBLTXZCLZSHZCXRQJGJYLXZFJPHYMZQQYDFQJJLZZNZJCDGZYGCTXMZYSCTLKPHTXHTLBJXJLXSCDQXCBBTJFQZFSLTJBTKQBXXJJLJCHCZDBZJDCZJDCPRNPQCJPFCZLCLZXZDMXMPHJSGZGSZZQLYLWTJPFSY?XMCJBTZYYCWMYTZSJJLQCQLWZM?LBXYFBPNLSFHTGJW?JJXXGLLJSTGSHJQLZFKCGNNDSZFD?QFHBS?QTGYLBXMMYJSZLDYDQMJJRGBJTKHDHGKBLQKBDMBYLXWCXYTTYBKMRTJZXQJBHLMHMJJZMQ?SLDCYXYQDLQC?FYWYXQHZ');
}

// HOT_BRAND_GBK3_PINYIN：GBK/3 扩展区（行 0x81-0xA0，列 0x40-0xFE 折叠 0x7F）逐字拼音首字母表——GB2312 之外的汉字靠它兜底
// 索引 =（行-0x81）*190 +（列-0x40，0x7F 空洞折叠掉）；'?' 是无拼音的占位格，命中视为推不出来归 #
// 生成方式：pinyin-pro 逐字取最常用读音首字母（2026-11-28），与 scripts/backfill_hot_brand_code.php 内的同一张表保持一致
if (!defined('HOT_BRAND_GBK3_PINYIN')) {
    define('HOT_BRAND_GBK3_PINYIN', 'KSXHMCSDQLYBJJJGCZBJFYYWJYYHCHYGJX?DSNJJSMH?XYFSNQSYZZZGQLLYJGSYSSGYQYDYXJYYDLDWJJWBBFJBXTHGBCCCRFCQWYFCWDZPYDDWYXJ?JPDFTCYCQXXCXNNXXZQBPYSYZHMZBQBZCYZBXQYBHGXGFMBHHGQCXSTGLYGYMX?L?LCCXZRJSDTNJJCZZCLJSTSTBNXTYXXGKWYFLHJQSPXFXXDCZLSHXJBCFYBYXHCZBJYCLWLCZGTSMTCXPQGLSJFZZLSLHDZBWJNCJYSNYCQRZCWYBTYFTW?CSKDCBXHYZC?YXZCFBZMJYXXCDCZTBZJWSZSXYRNYGMDTHJXSQQCCSBXRYTSYFBJZGCLYZZPSCYZQSCJHZQYDXLBPJLLMQXTYDZSQJTZPLCGQDCWJBHCTDJFXY?LBGXXMYJJQFZ?SYJNCYDKJCJSZCB?TCCLNJQMWNQNCLLKBYBZZSYHQCLTWLCCRSHLLZNTYLNZXDDTC??QYS????SD??HWNLYHT?JYMRYMCJGJMZGXYKYMSMZKLFXMTGYPFMQJSMTGJQDGY?LCMZCSDJLXDFFJCZFMZFFKGPKHRCJQCJDWJLFQDMLZBJJSCGCKD?JCJLLZYCKCCCLFCQCZGBDQDJJYHDDWGSJDKCCCTLLPSKGHZZLJLGJGJJTJJJZCZMLZYJKXZYZMLJKYWXMKJLKJGMCLYKJQLBCKMDXWYXWSLLPSJJJQXYQFJTJDMXXLLCRQYJB?XGGYPJTG?GDJGNJYJKHQFQZKHYGHDKLLSDJJXKYQXNZSXWWXDJSKXXJ?QSCXQWJ?XSWZHYDZPYQYZMTSTZFCYLDJ?GYLCLLYYYGLQQ?LDZCCC?DSGBRLZJSJWRCGQC?HMMXZCY?HYCQJB?HWNXDHGJLGWMWJHCSTH?SJPW?RDSZTXYQPZHYHDQXTPBFYHHDWZBTXHQ??XZSXKHT?XWLTXYDNX?HYLPMZHXLBLBMLSFHCYGGBHYJTYWLQCZYDQDQ?GD?LLSZWYQ?Q?JNYTLX?GZDHCQTWWDGQQDYZBCHYQZLXYGZGLYDQTJT?DYZZCWXZYMHYHHJZWSXHDYLYSCQYDPCYWY?XJZHTYHQSYGXMCHRWJPWXZLW?SZSGNQB?LZZMTJCJKTS?XLJHHG?XZCPDMHGTYSJXHMRLXJKXHFQCTDX?ZFCHZCCDJTXQHLXHYXNSYYDZZNYXJY?YKYPDXDDXPYZNDLTHHYDXZJJCXMTLHBYNYHMHZLLXNMYLLLPDCPPXMXDKYCYDLTXCHHZNXZLCCLYLZSXZJZZLN?LHYNTKYJPYCH?GWTGQRGTGYHHLGCWYQKPYYYTTTTLHYLLYTTPLKYTQQZDQXSNMJZXYQMRTFBJDJJDJPTQZWTJYFLQGXFLZFHZ?DPMJHLCCYHDZFGYDGCYXSBHDKDH?XXBPBYYHXCCBDQYJXDLJQZLHBJYDYQSQWJLZKTDTCCBKDYZZQJNKKNJGY?GLFYK?SNTCHBLGZBYMJR?GZYH?YBJMCTYFZJJHGCJPLJHDWXJJKYYKSSMWCTQZLPBZDTWZXZ?GYXWXLHLCPBCLL?QMMZSLBQDZKDCZXGQJDCYTZQWZQSSFPKTFQDZDSDDTDWFHTDYZJ?QQKYPDJYXTLJHDRQXLX?YDRJLKLYTWHLLRLLCXYLBWSZYMZZHKHXKSMCSYGJPZBSQLCXXNXWMDQ?GQMMCCGGTTYBHYJB?DPJXDQHKZBHFDXB?WHW?JLDYJSFHBLDDQJNCXFJHDFJHWZPKZYFCYZYNXFFWDBZZNYTXZ?MBS?HXFZMBFLZRSYMZJRDJGXHJGJJNZZXHGJKYMLP?YYXSGQSHXSCXMFWKCCTXNYPNZHZPTMWYWXYYSLJZQXZDL??LMCPJCLXSQHFWWTFFTNQJJQDXHWLYZCFLNHYYJLDXHHDYNRJTYWDRMDRQHWQCMFJDYZHM?YXJWZQTXDLMRSPWWCHJBXTGCYYRRLMP?MKQZYJRMYSNTPLNBPYYXMYKYNGJZZHLZHH?NMPGWQTZMXXMLLHGDZXYHXKRYCJMFFXYHJFSSQLQXNDYC?NNMTCJCYPRRNYTYQYMBSXNDLYLYLJNLQYSXHMLLYZLJMXSTYZSMCQYNZLXBNNYLRQTRYYJZZHSYTSCQGXZBSHMKCJYQHZJNBHQSNJNZYBKNLQHSNSWXKHJYYBQCBFLDPZFKJZXSDDJ??SSMLXXHWLMWWWYDKZGGTGGXBJTDSZXNXWMLBTFXLCXJJLJSXNWXL?HHHRWHSCRYBY?WJ?FWQQJZZYJGXPLTQFTP?KQPTLDPZXTXBHBL?FDL??GQYMS?WHMLFTWYQLYJ?XBQFNLYXRDSCTGGXYWLKXQCTLHJLMKKZGYGLLLDZYDHZWPJZJDYZZHYYFQYTYZS?ZKLYMHJHTWYZLKYYWZCSKQQTCXWCDRJ?LWKBDQYNCSRSZJLKCDCDTLZZ?CQQWZDDXYPLXCBQJYLZLLQTZJJYJYJZYXNYYYNXJXKGD?ZWRDLJYYYRJLXLLYXJCYKYNQCCLDDNYYYKYKHJCLJGGQZZYJXJ?FZDNFPZHDDMFMYYPQJRSSQZSQDGPZJWDSQZHZZWYBPDGPTMJTHZSBGZMBJCZHBBZMQCFMBCMCJXLJBGJTZGMQDYBJZYCTYZTZXTGKMYBBCLJSSQYMSCXFJ?GLSSZBQJJLYDLYCTSXMCWFGKKBQLLLJYXTYLTXDPHNHFJYZY?S?SDHWTJBSJTFDCZYQSXJDZJQPBSDJGFBKJBXDGQHMGWJJLHHYYYYHWYYCDYPCZTJZWDLFWXWCZJCCCDJZCZLXJJSJBFWPXZPTDZBCCJHMLXBQLRDGRGYTXFYMMWJXJWCYQCTTQHXKXKJYBMPKBNTHCYDTYFXBYXCBHXBSXTYM?SXLHKMZXTDHGXXSHQHCYXGLCSQYPDHQMYYPYYTJZLHQTBQXMYHCWLLCYLN?WCDCMLGGQKTLXKGNDGZYJJLYHQDTNCHX?SZJYDNYDCQCBMZTBXWGWBXHMYKDYCMKK?QYNCSYQGYSQYSHJGJCNXKZYCXSBKXHYYLCTYXTYMGCPMGCCCCCMZT?SGQZJL?SJYLSTMQSQDZLJQQYPLCYCZTCQQPBQJCLPKHCYYXXDTDDSJCXFFLLXMLWCJCXTSPYXNDTJSJWXQQJCKYYLSJH?YGXCYYDM?MDQMLMCZNYYBZKKYFLMCHCLHXRCJJHSLNMTJGZYGJDDZJZKZQGJYYXZHXQHH?STMDSYYYQLFRZZDYYHSCTGWDRXQJYBXZZDYKBJWHYQDZYWNPPB?ZYBZNBYZZYHNYCPJMQZJZPNQTBDJKQQHNGCYXCHBZKDDNZGJDNLZLDJLJYXYTBGTCSKMNJBJSRXCPJJHTPZSYJWBZYZLSTBWWQSMMFDLJYZCTBRZWQCSLQGDHQSQLYZLGNHYZCBTZKPJMJMSPNJZJJYNHPWSNSZZXHBYHYZXKJDLLCJTHGCXXJCBYWBWZGGQRQCSSRPKYDZNLQXJM?CSTJPLTHZWHWQTZ?NQZWSGSSCSJCCGFDQSLCCGLLZGHZQTHNJGY?ZNMCKCSTJCKBJYGQJPLDXRGZYXCNHHDNLCHJJCDDBCJXBFZWPQDHJTQZJYNLZZPCJDSQJKDXK?JY?MMJTDLJYRYYNHJBNGZZKMJXLTBSLLRTYLCSZNXJLLHYLLQQQLXYMCWCXSLJMCZLTLDWDJLLGGJXKYGBPDKMWHCCGXJCSDYBXDNDDYKYQTXDYXM??DCSLQXYJSJZYLBLXXXQQJZLBYLWSJJYJTDYQQZZZZQLZCDZCHPYMQPLFFJZYSJ?ZFPFZKSYJJHXTTDXCYSMMTCWBBJSHFGXFQHYZFSJYBXPZLHMBXHZSFYWD?B?LKTSHXKXJJZTHGXHJXKZXSZZWHWTZZZSNXQZY?WLCWXFGYYHXMYYDWQMNJYCYSPJKHWCQHYLJMZXHMCNZHHXCLTJPLXYJHDYYLTTXFSZHYXXSJBJY?YRMLCKDLYHLRLLLSTYZYYHSCSZCXHYQFBBLFTNTLJMHTJYZWTLLL?Z?RBDDLGJBCCRQYWXFZRTDMCYGGYJMWJMSYBDXCSHXNCSWJJMP?FYFNHYDXY?ZYHSDLSZXTXGBMYYYSNBYNLHPFZDCYFMSSSNYDZDGB?FBDBSSZBSGCYJLMLRZ?YXQCYXZLSKBRBRBZCYCJZ??YFGZLYZSFRYKQSXDCYZ?YJLZXSCBTGJBBRXLLFQWJGSQYLPZDXTZ?BDHZRBJHWNJTJXLKQFSLDQYJKZCWJLBXFTZLLZLQBLCQQCCDFPBHCZLYYGJDGWCFCZQYYYQYRQZFLZZFCQNWLHJCJJSZQYBZZBPDCCMHJGXDGDZQ?FGPSYSDFWWJZHYXYYJYHWPBYGXRYLYBHKJKSFTJMMKHTYYSYYZPDJYDYWMDJJRHLQXSTWSCBJYZFNMGJTYSYZMSJYJHGQMYRSZWTRTZSSKXGQGSPTGCDNJGQQMXGZTQYDJZDLSXJLHRQGGGTHSCPYJHHGNYGKGGMDZLLCCLXQSTGZSLLLMLCSKBLJZZSMNYTPZSQJCJYX?XZZCPSHGZSXCDFMWRLLQXRFZLYSTCTMSJTHJNTNRTZFQRHQGLLGXSZZJDJXCTSJLNYHSZXCGJZYPFHDJSPCCZGJJJZJQDYBSSLYTTMQTBHJQNNYGJYNQYQMZGCJKPDCGMYZHQLLSLLCLMH?LZGDYLFZSLJCQZLYLZCJ?SHNYLLQXGJXLYJYYYXNBCLJSSWCQQCJYLLCLDQYLLZLLBNYLGYQXCCQKYJXXHKLKS?CCQKKKCGYYXYWTJ?HTHXPXXXSLCY?YCHBBJQZSCSZSSLZYLG?ZWMYSXJQQSQYFYCHDZYWCTJSYCJKCDDJLBDJJZQYSQKYXHQJ?HDYXGM?JPCHCBLJSMTX?RXJQDSPJDBSMSSTHTSLMMTRZSZMLDJQYNNSQXQYDYYZBDSLNFGBZMDZCWFDTMQPQWWTJZZQJJRJHTBGZFJHNXXYYDYHHNMMCHBZPZZPZFMZTLMYFTSKJJYJZHBZCYGHPCZSCSJYSJFJGDYPYHZCWHJS?XFSZYWKL?YSLYMQPXXSKQJPXZGMWQYJSFCJLQWHMYBDHYYLHLGLCFYTLJCJSCPXSKPHJNTXT?TLSSLSDYHXSCZKWTDWJSLHTQDJGGYZPHCQFZLJLZPTYNLMJLLQYNBHYLQQZYBBYWRFYKJSSYPXYRHJNQTFWDWRCHYHMMYYHSMZHNGC?LQQMTCWCHPXJJFYYSJZTYBMSTSYJDTQQTLHYNBYQZLCXCNZMYLFLWBYPJYSYLYMZCTDWGSZSLMWZWWQZS?YYSSS?PCWCMGHHQDZXJGSJHYZLCYYXHBBZJKSSM?LHYCFYGMQYJYCXJLLJGCZGQJCCT?TYXMTSHLWCGFZKPZCXHJYSLCTJCYHXSGCKXZPYJPDHJWPJWSQXXXDMRSZCYZWTXKYTSHBCSPLWSSCJHJLCJHYLHFHHXJSX?LNYLMDHZXYSXLWZYKCLDYHZMGYSPJTQZNGJPSJHCTSDSZLMSSMNYYMJQJCWTYYDCHQLJ?WBGQYBKFCMJWLZLLYYLSZYDWHXPSBCMLJSCGBHXLQRLJXYSWHXZLLDFHLSLYMJLZYLYJCDRJLFSYZFSLLCQYQFJYYSZLYLMSTDJCYHZLLNWLXXYGYYGXXHHZZXCZQZFNWPYPKPYPMLGXGGBDXZZKZFBXXLZPTYTSWHZJXHQHXXXYWZYSWTMZKXXZPHGCHJ?LFJXPTZTHLYXCRHXSHHKJXXZJDXJYLYJLKHTXCWHCFWZFPQRXQXYJYGPXGSCSXNGQCHKZXHFLXJBYZWTQXXNCYJJMWYJQRHFQSYLJZGYNSHGTC?BHXXWYHHXYXSQYMLYWGYQBBCLJLFCYTJZHYZWLH?RJKCZJXXYXCHCYTYXQJDDSJFSYLTSFXLMTYJMZJYYXLTCXQZLHZLWYXZHDNLXHXJCDYHLBRLMRLL?XKSLLLJLYXXLYCRYLCCGQCMTLZLLYZZPCWHJYZ?CKZDQYQPCJCYZBBBCYDCNJTRMFGYGBSYKMDQQZMKQLPGTBQCJFKJCXBLJMSWMDTQXLDLPPBXCWKCBJCZGKPHYYFZKZMPJYXTLPNYYXDB');
}
// HOT_BRAND_GBK4_PINYIN：GBK/4 扩展区（行 0xAA-0xFE，列 0x40-0xA0 折叠 0x7F）逐字拼音首字母表——玥/锠等字在这区
// 索引 =（行-0xAA）*96 +（列-0x40，0x7F 空洞折叠掉）；'?' 是无拼音的占位格
if (!defined('HOT_BRAND_GBK4_PINYIN')) {
    define('HOT_BRAND_GBK4_PINYIN', 'KXHHZJXSTTLMXXBZYSHJPFXBQBYLJQKYZZZYL?ZGFWYCTYHJBYYSBMSMHDYSHQYZCHMJMC?HCFBBHPLXTYSXSDJGJDHKXXNBHNMLNGSLTXMRNLXQJMZLSQGLBHDCGYQYYHWFJYBBYJMJJDPQY?PFXCGJSCRSSYZLBZJJJLGXZYXYXSQYXBXXGCXPLDYW?CDWWCJMBTXCHXYXXFXLLJSFWDBZCMYLMSYTCBC?CBLGDBQZQFJDJHYMCXTXDRMJWRHXCJZCLQDYHLSRSYWWZJYMTLLLTQCJZBTCKZCYQJZQ?LMYYZWDXZXQDLLJSGJFJLJHJ?ZDJGTHHSSTCYJLBSZLXJXRWGLDLZRLZQTGSLLLLLYMXQGDZHBBZL?X?BPFD???HY?JCC?DWZPBZ?CYQXLD?ZLWDWYYTHCQSCCRSSLBYFPTZMBMXLMYFGJFTMDJWDNMMCZGBDZLFYHSSMJYLDHDZJCCTLCLDLJCPDDJDSDNBGZXXCJQYCBZXZFZFGSNTTJWHTCMJXTMXSPDSYBZGMMJT?CBMDKYCSZZYFYCTGWHKYJXGYCLNDZSCYZSSDLLQFLQLLXFDYHXGGNYWYLLSDLLBJCYJZMLHLJXYYYTDLLLBBBFFBJZMPCLMJPG?HBCQ?XHHHZCHXYHJ?XHLPHJGPQQZGJJZZGZDQYBDHHBWYFFQDLZLJXJP?LXZD?GLGMQYTXXFMMSYPFMXSYZYSHDZKJSMMZZSDNZCBPLTDDNMXZYMZMMQHHCCJ?MXXKSTGWLSQLZLLSJBHLYZYHMXXHHZCJMHXTXFWGMWKDCQMFZZYDKMSCLCMGWSXPSLCJYXWGJY?HJZWCSNXYHMMPMLKXMHLMLGMXTKZJYSZJSHYZJZYBDQZWZKGDJLFM?KZJP?ZSWJMJYLT?MZNPLPLBPYKKQZK?QLH?YYPLGQWQ?KQCLHYXXMLYCCYSKY?HLCNSZKYZKCQZQLJBHJHQLYWQLNRYDTYKWSZDXDTNTQDFQQMGS?LSTHPWTXXLWYDLZYZCQ?PLLKCCYLBQQCZCLJSLZJXDTPJQDLJXZQJYZHKZLJCYQDYPPYP??KJYRPCBYMXKLLZLLFQPYLLLMSGJCYRYTMXYQBDZRYSYZTFBSMCLYWZGXZGGSJSGKDTGGZLLDZBCHYYZHZYXXYZYMSDBZYJGTSMTFXQYJSSDGSLNMDLYTZLRXTRZCZXNQFHYZJZYKBPNLYPBLNZDJHTSHHYZZRDZNFGXSKGJTTYLLGZZBJZKLPBZYLXYXBJFPNJZZXCDXZYXZGGRSRJKSMZJLSJYWQ?YHQJXPJZTZLSNSHRNYPJTWCHKLBSZLCWYSJYLYBBWKJDWWCYXCKDZHSGZWWYQYYTCTDJLXWKCCKKCCLZCQQDZLQCSFQCHQHSFMQZLLBBSHJDYSJQPLZCDCWJKJLPCMZWJSQYZYHCBYDSDZNGQMBCFLNFFGFSMTQMLGQCYYBKJSRJHZLDCFTLLJGJHTXZCSZZTCGGKYOXPLZPBGTGYJZCZSZLLJFZGQJCCZPXBSXPXHSYCLWDXJJXMFCFZHQQMQGYYHTYCRZNQXGPDZCSZQLJBHBDCYZZPPYTZSGYHCKPZJLCNSCDSLZXBMSDLDFJMKDJSLXLSZQPQPGJLLYDSZGQLSLKYYHZTTNCYQTZZFSZQZTLLJTYYLLQLLQYZQLBDZLSLYYZYFSZSNHNCZQZBBWSKRBCYZMTHGJYZCSHTCLZBL?QHXFLYLJQBZGHSTBMZJLXFNBGXJZTSFJMSSNXLKBHSZXTNLZDNTLSJGZJGJCZXYHYHWRWQNZTNFJSCPZSHZJFYRDJFCJZHFZQCHZXFXSBZQLZSGYFTTDCSZXZJBQMSZKJRHXJZCGBJKHCGGTJKJQGLXBXFGTRTYLXJGDTSJXHJJJCWZLCQSBTXHQGXTXXHXFTSDKFJHZYJFJXRZCDLLJCQSQZJWQXSWTWGWBZCGCLLQZBCLMQJTZGZXZXLJFRMYZFLXYSZXXJKXRMJDZDMMYXBSQBHGZMWFWTGMXLZBYYTGZYCCDXYZXSWG?YJYZNBGPZJCQSYXCXRTFYZGRHZTXSZZTHCBFCLSYXZLZQMZLMPLXZJSSLBYSMQSXJZXRXSQZZZSSLJFLCZJRCRXHHZXQWDSHXSJJHQCXJBDYNSYSXJBQLPXZPYMLXZKYXLXCJLCYCRXZZLLLLLHRZZDXYTWXSXFFQBPXZGYGZTCQWYLTLWWWSGZJMMGTJFSGZY?FSMLBFCWBJCLJMZLPJJLMDYLYFBYGQZMYZYRQQHXYYQQYGYFSFSLNQHCFHCCFXBLPLZQXXXKHHXSHJDSCXCZWHHHPLH?LPQ?HXDLGGGDR?ZTPCQJJCLJZLJLHYHYQYDHZPZCZYWT?YTXHSLJBDGWXPCDNTJCKLLWKLLCSSTKNZDNQNTTLZSSZYQKCGBHCRRYCHBPPYRWQPXXKDFBBQTFFZNPZFXMQQCYPCX?HZGZTCMXXMXNWWXJRHLSTMCSJDZCXXTCNDNPGLZCJLSBLPGJCDNNRSZJDPGWMRZCL?D?NSYZRTWJJDBCQWSTSZYLJPXL?CLGPCJFZLJYLXCTNLCKXTFZJWCRXSFZDKNJCJLLTQCBXNWZXBXKLYLHZLQZLNZQWGLGJJGCMNGJDZXTXCXYXJJXSJTSTPPGHTXDFPTFCLLXQPKFZFLYLYBNJHKBMDDBCYCLDXYDDQLYJJHQLLCSJPYYCLDTQPYCMGYHZHSZTWQWRFXLJG?CMRHCYYQPDDLYBYZNPBXYXHZDDNHMSGBWFZZJCYXGLRCCYHZLWJGCHGJYZFMZQZHFGDCJ??QCPJLSZDCZDWLDFRYBYSCCWBXGZMZZTQSCPMXJCJYCHCJWYNSXWJNMT?MCDQDZLLWNKPZGGLCCZMLBQJQDJJQTGHQ?WBZJLTTDHHCCHFLSYYTQWCZTJBYPBPDQKXWYYFLXNCWCSBM?YKKJMZZZRXY?QJFLJPHHHXTZQMHSGZQWBWJDYJQZHSLZYYMYSZGRXHWYSYSCSYZRLQYLJXCXTLHDQZPCYCYPPNXFYRCMSMSLXGLGCTLXYGZGZTCPDSLLDTMTZ?LCPXJCJWTCYYZBLBZLQMYLJPGHDLSSDHBDCSXH?MLZPJMCNHJYJYGCHSKQMZZLWJQSM?CDRLYQZHJMYBYLR?TFJFRFKSYXFDWDSXXSWSJSLYXSNXYYXH?HHJCXWMLJCSQLKYDTTZSXFDXGSJKSXYBDPYNZWPJZCZ?NYCXQFJYKBDMLJQQLXSLYXXYLLJDZBYMHBSTTQQWLH?GYBLSC?LXQLTWRRQLSTMYPYXJJXQSJPBRYXYJLLYQYLTHYLYMLGLJDMLLHFZWKHLJLHLJKLJ?TLQXYLMBSXCHXCFXLHHJJBYZZKBXSDQDXJZSYGZXF?BCQWYYJQTQYJHQQZMWFFHFRBNDPCJLFZGPBXDBBZTTYGCHMFLYXLYPJSYWMQGQLXJQJTCBHXSFXLBYYJDDHZJQYJSLLDTKHHBFWDYSQRNWLD?BDWCYDLJTMXMJSXYRWFYMWRXXYSCTZZDYMLDQLWYQYJBSCXWLBRJWXHYBHYDNHHGMYWYTZCSQDSDLWZCQPYJLQYJWXWZZMGLCLMXCMZSQTZPJQBLGXJZBLJJYCJNXWCXSCCDLSYJDQCXSQYCLZXZZXMXQRJHZJPHFLJLMLQNLDXZLLLFYPNGYSXCQQCMJZZHNPZM?KMXKYQLXSTXXHWDCWDZGYYFFJZDRZJZXRZJCHRTLBYZBSJHXZYPFDFGZZRYTNGXZQYMBBCCKRPJBJ?RZGYKHXKNSJKLJSJZLJYBZSQLBCKTYLCCDLPFYYDZYQGKQTTFCXDKDXXYFYTYHPDYTGHRYNJSBSNYJHKLLSLYDXXWBCJSBBFJZJCJDZFBXXBRML?ZGCSNCLDSTBLFZ?SWSBXBCLLXXLZDJZSJYLYYFF?BHJJJGBYGJPMMMPSSCZJMTLYZJXSWXTYL?DQPJMYGQZJGDJLQJWJQLLSDGYTQJCZCJDDHQGSGJHQXNJJZBXSGZXCXYLJXYXYDFQQJJFXDHCTXJDRXYSQTJXY?FYYSSYXJXNCYZXFXCSYSZXYYSCHSHXZZZGZZGFJDLDYNPZGYJYZTYQZPBXQBDZTZCZYXXYHHSCXSHCGGQHJHGXWSCTMMLHYXG?BDYLZKKWJZRCL?K?TDBCYKQQS?YXCJXWWGSBHJSZYDHCSJKQCXSWXFCTYNYDPZCCZJQTZWJQDZZZQZLJCHLSBHBYDXPSXSHH?ZDXFPTJQYZZXHY?XNCFZYYHXGNXMYWXTZSBKHHGYMXMXQCXTSBCQSJYXHTYYLYBCLMMSZMJZJLLC?GXZ??JZYHJMCHHCXZSXZDZNL?YJJZJBHZWZZSQTJPSXZTDSXJJZNY?ZHHYYSRRQDTHZH?YJYJHDZJZLSWCLYBZY?CWCYCRYLCXNHZYDZYDTRXXBZSXQHXJHHHXXLHDLQLDBSXFZZYYCHTYYJBH?CJKGJFXBZJFXHWHDZFY?PNPGNYMSHKM?LNBYJTMXYJCTHJBZYFCGDYHWPHFTGZZ?ZSBZ?GPBMDSKFTYCMHBLLHGPZJXZJGZJYJZSBBQSCZZLZCCSTPGXMJSFDCCZJZDJXCYBZLFCJS?ZFGSZLYBCWZZBYZDZYPSWYJGXZBDSYSXLGZYBZFYXTXCCXTZLSQYXZJQCCCDDXZJJQCGXTDGSCXZSYJJQCCLDQZTQCHQQJZY?ZKKGCFYPQTYJLMKCQZJDPJNYJDDZQZXDBZJCDJSTCJNXBCMSJQMJJWWJJNJNLLLWQZQYCZPZYDCYDZCGTFCNCTQNDTJLZBCLLTDSXKJZQDPZLZNTJXZBCJLTQQLDGTBBJQDCJWYNZLZCDWLLXWLRXNTQJCZXKJLDFTDGLRL?JJKLYMKQLLDZYTDYYJYGJYXDXFRSKSTCD?NQMRKQZHHQKDLD?ZFKYPBGGPZR?BZZYKYQSP?GJJGLKQZZZSLYSYWYZWFQZNLZHLZHWCGKYPQGNPGBLPLRRJYXCCCGYHSFZFWFZYWTGZXYLJCZWHXZJZBLFFLGSKHYJD?YJHLPLLLLDZLWCZBLCXBBXBCBBNNZCYRDSYCGYYQZWTZDHD?DCCZCZTY?HDYNYJLXDJYQDJYZWLSHGLBCZBYZJYCTDYNDSYCTSZYY?GDWNYCXTDCYSMGZSCCSDDLCCRQXYY?LSMHZT?BBLYYLLTQSYRXFKBXSYCHBJBWKGSKGHJHXXGNLYCDLFWLJGBXBXQQZZPLNYBXJYQYMRBSYYHKXXSTMXRCZZYWXYHYMCFLZHQMQXDBXBZWZMLDMYCKFMKLZCYQYCZHXZLYYZMDDZYFTQFCZCYYPZHWLLYTZTZXDTQCYPKSCCYY?ZJPCYLZYJTPNYYYNRCYLMMNXJSMYBSSLJGYLDZDPQHZZBLFNDSQKCZFYHHGQMRDSXYCSTXNQQRPYJBFCXDYQFBNX?JDGYQBSRCNFYYQPGHYJDYZXGRHTKYL?QDZNTSMGKLBSGBPYSZBYDJZSSTJZSTXZBHBSCSBZCZPTQFZMQFLYPYBBJGSZMXXDJMTSYSKKBTXHJC?GBSMHYJZCXTMLJYXRZZSCXXQPTZHMKDXXXJCLJPRMYYG?DYSKQS?DHRSKQXZXZTCXHZTLMLWXYBSYCTBHJHJFCWZSJWWTKZLXQSHLYCZJX?MPLPRCGLTBZZTLZJCYJGDTSLKLPLLQPJMZP?PXYZL?KTKDNCZZBNCCTDQQZJYJGMCTXLDGCSZLMLHBGLKFBNWHDXPHLFMKYCLGXDTWZFRJ?JCTZHYDXYKSHWFZCQSHKNQQHTCHYMJDJSKHXZJZBZZXYMP?JQMCDBXLSKYYNWRTSQGSCBPDBSGZWYHTLKSSSWGZZLYYTNXJGMJSZSXFWNLS?ZTXGXLSMMLBWLDQCYLKQCQSTMYCFJBSLXCLZJCLXXKSBZQZLHJPHQPLSXSCGSLNHPSFQQXTXJJZLQLDXZJJZDYYDJNZPTFCDSKJFSLJHYLZQJZLBTHYDGDJFDY?ZXDZHZJNHHQBYGNXJJQCZMLLJZKSPLDSCLBBLXKL?LJLBJYCXJXGCNLCQPLZLZNJTZLSYXBXMYZXWQCZYHZBTRBLHLCCCJ?DJLMMMSSHMYBHBSKKBHRSXXJMXSDZNZPXLBBRHGGHFCHGMSKLLTSJYYCQLCSKYWY?HYWHBHQYWB?WYKQLDQ?TNTKHQCGDQKTGPKXHCPDHTWTHKDHTHLXYTYYD?SPKYZPC?QDLTBDSD?GYJQXCWXSSPZXDFQDLYJCLSXYZYRXCYYYDWND?JGYHYWTJD?XYSRLTDPSYXFN?JDYZLXLLHZYQJHGJHZYCSHHSGCZYJGLLNYZCJNFSMFPYCY?WDDHDMCZLQZHZYSTLDYWLLHYMMYLMBWWKXYDTYLDJPYWFXJMMLLH?FDLL?FLBHHHBQTZCQJJTFMPMHYDCQRDDWRQNYSNMZBXYTBJHPBYGTJ?HGQTBSTJKBTSPKLXB?QQHQMJDWTTXPGBKTLGQXJJJCDHXQDWJLWRFMQGWQHCKRYSWGBTGYGBWSDWDFJXXXJZLPHYYP?YXHYDQQXSHXYX?SKQHYWBDDDPPLCJLHQ??WJKSYYKDYPLFJTHKJLTCYJHHJTTBLTZZCDLTHQKCJQYST??YWKYZYXXYYSDDJKLLPWMCYHQGXYHCRMBXPLLNQTJHYYLFBGFXZBSBTLGXXJBSWYYSKSFLXLPPLBBBLBSFXYZSYLFFFSCJDSTZTRYYCYFFSYZYZBJTBCTSBSDHRTJHBYTCXYJ?LXBN?BJDSYSYHGSJCBXBYDFZWG?NYHHHJH?XFWGCSTBGXKLSTYWMTMBYXJSKZSXDYJRCWXZFHMYMCXLZNDTDHGXDJGGYBFBNBBTHFJ??XYFPXMYFHDTTCXZZPXRSYWZDLYBBKTYQWQJPZYPZJZNJPZJLZTFYSBTTSLMPTZRTDXQSJ?HBZYLZDHLJSQMLHTXTJ?CXSLZZSPKTLZKQQYFSYGYWPCPQFHQHYTQXZKRSGTGSQCZLPTXCDYYZSSQZSLXLZM?CPCQBZYXHBSXLZDLTCDJTYLZJYYTPZYLLTXJSJXHLBRYBXQZSKSWWWYGY?BBCTXKTGPYSBXBBCMLLXZTBKLGQKQLSKDFXRDKBFPFTBBMF??QGKPZSSTLBTPSZZSJTHLQLZPMSMMSXLQQNKNBRDDNHXDKDDJYYYFXGZLGSMJQGXYTQLGPBJXCYZYDRJBHTDJY?JSHTMJSBYPLWHLZFFNYPMHXQHPLTBQPFBJWJDBYGPNXTBFZJGSDCTJSHX??WZZYLLTYYBWJKGXGHLFKXTJTMSZSQYNZGGSWQSPHTLSSKMCLZXYSZQQXNCJDQGZDLFNYKLJCJLLZLMZZNHYDSSHTHXZLZJBBHQZWWYCRDHLYQQJB?YFSJXTHSRXWJHWPSLMSSGZTTY?YQQWRSL?LHMJTQJSMXQBJJZJXZYZKXBYQXBJXSHZSSFGLXYXZXFGHKZSZGGYLCLS?RJXHSLLLMZX?LGLXDJTBHYZBPKTZHKZJYQSBCTWWQJPJWXHGZGNYFLJBYFDJFRGSFMBYZHQFBWJSYFYJJPHZBYYZFFW?DJRLMFTMLBZGYCQXCDJYGZYYYYDYTYDW?G?ZYHXJLZYYHLRMGRJXZCLHN?LJJTHTBWJYBJJBXJJTJT??KHWSLZPLPSF?ZPQQBDLQJJTYYQLYZKDKSQJYYJZLDQCGJQYZJSYCMR?QTHT?JMFCTYHYPKMHYCWJDCFHYYXWSHCTXRLJGJSHCCYYYJLTKTTYTMXGTCJTZ?YY?CZLYLBSZYWJYTSJYHBYSHFJLYGJXXTMZYYLTXXYPZLXYJZYZYYPNHMYMDYYLBLHLSYYGQLLSCXLXHZWKQGYSHQYWLJYYHZMSLJLJXCJJYYCBCPZJMYLCJLNJJJLXXJMLZJQLYCMHCFMMFPQQMFXLMCFQMMMZ?FHJGTTHKHCHYDXTMQDYMYYDYYYDZDCYMDYDLFMYCQCWZZM?BTBCMDZGDFYCGCYTTSFWBDTZQSSSTJJHJYTSXLYWWHX?XWZNNQZJZJJCCCHYYXBZXZCYJTLLCQXYNJYCYYCYNZZQYYY?WYCZDCJYHYLPGPYLLGKDLDGQBCHJX??????????????????????????????????????????????????????????????????????????????????????????????????????');
}

/**
 * hotBrandCode：按热销品牌名称推导首字母——英文开头时括号里的中文别名优先（算不出回退英文首字母）；中文开头的公司名忽略括号（多为地名）、跳省名取首字
 * 供后台 HotBrand::buildRow 与 scripts/backfill_hot_brand_code.php 共用（后者内嵌了一份拷贝，改动需两处同步）
 * @param string $name 品牌名称
 * @return string A-Z 单字母；空名/数字开头/生僻字等推不出来的返回 '#'
 */
function hotBrandCode(string $name): string
{
    // 去首尾空格；空名直接归前台最后一组 #
    $name = trim($name);
    // 空名没有可推导的内容
    if ($name === '') return '#';

    // 先看首字符决定走哪条规则
    $first = mb_substr($name, 0, 1, 'utf-8');
    // 英文开头：进入别名/英文分支
    if (preg_match('/[A-Za-z]/u', $first)) {
        // 抓所有括号对（中英文括号都认），括号里含汉字的那段优先——规则3：ACES(宏致) 按「宏致」算而不是按 A
        if (preg_match_all('/[（(]([^（）()]*)[）)]/u', $name, $ms)) {
            // 多段都含中文时取最后一段（常见「英文名(中文别名)」中文在末尾）
            $pick = '';
            foreach ($ms[1] as $seg) {
                // 去空格后再判断是否真含汉字，纯英文括号（如 AFSI(Amphenol...)）不切换
                $seg = trim($seg);
                // 含汉字才认定为中文别名
                if ($seg !== '' && preg_match('/[\x{4e00}-\x{9fff}]/u', $seg)) {
                    // 循环覆盖成更靠后的中文段，保证取到最后一个
                    $pick = $seg;
                }
            }
            // 括号里有中文别名：用别名推导（别名里也可能带省名，core 里会剥）
            if ($pick !== '') {
                // 别名算出的字母
                $l = hotBrandCodeCore($pick);
                // 别名是生僻字（如 PLT(錩钢)）算不出时回退英文首字母，不落到 #
                if ($l !== '#') return $l;
            }
        }
        // 纯英文名 / 括号纯英文 / 别名算不出 → 英文首字母，逻辑与旧版一致
        return strtoupper($first);
    }

    // 中文开头：公司全名里括号多为地名（如 万可电子（天津）有限公司），忽略括号，直接剥省名取首字
    return hotBrandCodeCore($name);
}

/**
 * hotBrandCodeCore：剥掉开头的行政区划前缀后取首字拼音首字母——hotBrandCode 的公共尾部，别名单独进来也走这里
 * @param string $name 已确认以中文（或非英文字符）开头的名称
 * @return string A-Z 单字母；推不出来返回 '#'
 */
function hotBrandCodeCore(string $name): string
{
    // 规则2：循环剥掉开头的行政区划前缀（白名单法，可叠加如「广东省深圳市」），见 HOT_BRAND_REGIONS 注释
    do {
        // 记录本轮剥之前的内容，用于判断是否已剥到头
        $before = $name;
        // 逐个尝试白名单前缀（已按长度倒序，长名先命中）
        foreach (HOT_BRAND_REGIONS as $p) {
            // 以该行政区名开头就剥掉这一段
            if (str_starts_with($name, $p)) {
                // 剥掉命中的前缀（前缀本身是完整 UTF-8 字符串，按字节截不会截半个字）
                $name = substr($name, strlen($p));
                // 剥到一次就重开一轮，处理叠加前缀
                break;
            }
        }
        // 白名单全不命中（剥不动）就结束循环
    } while ($name !== $before);

    // 剥完取第一个字
    $ch = mb_substr(trim($name), 0, 1, 'utf-8');
    // 不是汉字（数字、符号、空名等）不做拼音转换，直接归 #，也避开 getFirstCharter 里 gb2312 转换的坑
    if ($ch === '' || !preg_match('/[\x{4e00}-\x{9fff}]/u', $ch)) return '#';
    // 先用 GB2312 区间表（一级字库，按拼音排序可用区间法）转拼音首字母；加 @ 压制生僻字转换的 Notice
    $letter = @getFirstCharter($ch);
    // 区间表查不到时走逐字表补查：二级字库（皓/鑫/瀚/钿）和 GBK 扩展区（玥/锠）都在这里
    if ($letter === null) {
        // 用 GBK（gb2312 的超集）转双字节拿区位码，扩展区汉字只有 GBK 能转出
        $gb = @iconv('UTF-8', 'GBK', $ch);
        // 转换成功且确为双字节才查表
        if ($gb !== false && strlen($gb) === 2) {
            // hi=行号 lo=列号
            $hi = ord($gb[0]);
            $lo = ord($gb[1]);
            // 二级字库区（编码与 gb2312 相同）：行 0xD8-0xF7、列 0xA1-0xFE
            if ($hi >= 0xD8 && $hi <= 0xF7 && $lo >= 0xA1 && $lo <= 0xFE) {
                // 按（行-0xD8）*94+（列-0xA1）索引取表内字母
                $l2 = HOT_BRAND_L2_PINYIN[($hi - 0xD8) * 94 + ($lo - 0xA1)] ?? '?';
                // '?' 或空都视为推不出来，保持 null 让下面归 #
                $letter = ($l2 !== '?' && $l2 !== '') ? $l2 : null;
            } elseif ($hi >= 0x81 && $hi <= 0xA0 && $lo >= 0x40 && $lo <= 0xFE && $lo !== 0x7F) {
                // GBK/3 扩展区：行 0x81-0xA0、列 0x40-0xFE（0x7F 空洞折叠）
                $g = HOT_BRAND_GBK3_PINYIN[($hi - 0x81) * 190 + $lo - 0x40 - ($lo > 0x7F ? 1 : 0)] ?? '?';
                // '?' 视为推不出来，保持 null 让下面归 #
                $letter = ($g !== '?') ? $g : null;
            } elseif ($hi >= 0xAA && $hi <= 0xFE && $lo >= 0x40 && $lo <= 0xA0 && $lo !== 0x7F) {
                // GBK/4 扩展区：行 0xAA-0xFE、列 0x40-0xA0（0x7F 空洞折叠），玥/锠在这区
                $g = HOT_BRAND_GBK4_PINYIN[($hi - 0xAA) * 96 + $lo - 0x40 - ($lo > 0x7F ? 1 : 0)] ?? '?';
                // '?' 视为推不出来，保持 null 让下面归 #
                $letter = ($g !== '?') ? $g : null;
            }
        }
    }
    // 推不出来时归 #，避免返回 null 破坏前台分组
    return $letter ?: '#';
}


/**
 * @param $str
 * @return string
 */
function procode($str)
{
    return 'HYC' . str_pad($str, 6, "0", STR_PAD_LEFT);
}

/**
 * 分类页 API 响应缓存版本号：商品增删改后调用一次即可让旧缓存立即失效。
 */
function bumpCateCache(): void
{
    $ver = (string) microtime(true);
    try {
        cache('wcate_ver', $ver);
    } catch (\Throwable $e) {
        // runtime 有 root 属主文件时 cache 写入会静默失败，下面用 /tmp 双写兜底
    }
    // /tmp 全局可写，www 用户一定能写；即使 runtime 缓存失效也能让版本号变化
    try {
        @file_put_contents('/tmp/connector_cate_ver', $ver);
    } catch (\Throwable $e) {
        // /tmp 不可写的极端情况下仍退回 cache 版本号
    }
}

function cateCacheVer(): string
{
    // 优先读 /tmp 双写的版本号，保证 bumpCateCache 在 runtime 权限异常时依然生效
    try {
        $fromFile = (string) @file_get_contents('/tmp/connector_cate_ver');
        if ($fromFile !== '') {
            return $fromFile;
        }
    } catch (\Throwable $e) {
        // 读不到就退回 cache
    }
    try {
        return (string) (cache('wcate_ver') ?: '0');
    } catch (\Throwable $e) {
        return '0';
    }
}

/**
 * 将替代料号值（数组 或 | / 换行 分隔的字符串）拆分为型号数组
 * @param mixed $value
 * @return array
 */
function rskuToArray($value): array
{
    if (is_array($value)) {
        $items = $value;
    } elseif (is_string($value)) {
        $items = preg_split('/[|\r\n]+/', $value);
    } else {
        $items = [];
    }
    $items = array_map(function ($v) {
        return trim((string)$v);
    }, $items);
    return array_values(array_filter($items, function ($v) {
        return $v !== '';
    }));
}

/**
 * 规范化替代料号字段为 |a|b| 存储格式；字符串入参保持旧语义
 * @param mixed $value
 * @return string
 */
function formatRskuField($value): string
{
    if (is_string($value)) {
        return '|' . str_replace("\n", '|', $value) . '|';
    }
    $items = rskuToArray($value);
    if (empty($items)) {
        return '';
    }
    return '|' . implode('|', $items) . '|';
}

if (!function_exists('dataReturn')) {

    function dataReturn($code, $msg = 'success', $data = [])
    {
        return ['code' => $code, 'data' => $data, 'msg' => $msg];
    }
}

/**
 * 统一返回json数据
 * @param $code
 * @param string $msg
 * @param array $data
 * @return \think\response\Json
 */
if (!function_exists('jsonReturn')) {

    function jsonReturn($code, $msg = 'success', $data = [])
    {
        return json(['code' => $code, 'data' => $data, 'msg' => $msg]);
    }
}

/**
 * 统一分页返回
 * @param $list
 * @return array
 */
if (!function_exists('pageReturn')) {

    function pageReturn($list)
    {
        if (0 == $list['code']) {
            return ['code' => 0, 'msg' => 'success', 'data' => [
                'total' => $list['data']->total(),
                'rows' => $list['data']->all()
            ]];
        }

        return ['code' => 0, 'msg' => 'success', [
            'total' => 0,
            'rows' => []
        ]];
    }
}

/**
 * 生成密码
 * @param $password
 * @param $salt
 * @return string
 */
function makePassword($password, $salt = '')
{

    if (empty($salt)) {
        $salt = config('shop.salt');
    }

    return sha1(md5(md5($password . $salt)));
}

/**
 * 生成子孙树
 * @param $data
 * @return array
 */
function makeTree($data)
{

    $res = [];
    $tree = [];

    // 整理数组
    foreach ($data as $key => $vo) {
        $res[$vo['id']] = $vo;
    }
    unset($data);


    // 查询子孙
    foreach ($res as $key => $vo) {
        if ($vo['pid'] != 0) {
            $res[$vo['pid']]['children'][] = &$res[$key];
        }
    }

    // 去除杂质
    foreach ($res as $key => $vo) {

        if (isset($vo['pid'])) {
            if ($vo['pid'] == 0) {
                $tree[] = $vo;
            }

        }

    }

    unset($res);


    return $tree;
}

function now()
{
    return date('Y-m-d H:i:s');
}

function platform()
{
    $platform = 'h5';
    $agent = strtolower($_SERVER['HTTP_USER_AGENT']);
    if (strpos($agent, "micromessenger")) { // 公众号MicroMessenger
        $platform = 'wxapp';
    } elseif (strpos($agent, "uni-app") || strpos($agent, "Html5Plus")) { // app
        $platform = 'app';
    }

    return $platform;
}

/**
 * array_get php的实现
 * @param $array
 * @param $key
 * @param null $default
 * @return mixed
 */
function arrayGet($array, $key, $default = null)
{
    if (is_null($key)) {
        return $array;
    }

    if (isset($array[$key])) {
        return $array[$key];
    }

    foreach (explode('.', $key) as $segment) {
        if (!is_array($array) || !array_key_exists($segment, $array)) {
            return value($default);
        }

        $array = $array[$segment];
    }
    return $array;
}

/**
 * 生成订单号
 * @param $business
 * @return string
 */
function makeOrderNo($business)
{
    return $business . date('YmdHis') . GetNumberCode(6);
}

/**
 * 随机数生成生成
 * @param int $length
 * @return string
 */
function GetNumberCode($length = 6)
{
    $code = '';
    for ($i = 0; $i < intval($length); $i++) {
        $code .= rand(0, 9);
    }

    return $code;
}

/**
 * 生成随机验证码
 * @param $len
 * @return int
 */
function makeRandNumber($len)
{
    $start = pow(10, $len - 1);
    $end = pow(10, $len) - 1;

    return rand($start, $end);
}

/**
 * 格式化短信数据
 * @param $param
 * @return array
 */
/**
 * 格式化短信数据
 * @param $param
 * @return array
 */
function formatSmsData($param)
{
         
    $code = makeRandNumber(6);

    if($param['type'] == 'tencent'){
        // 解析template_code，它可能是"2591633,30"格式
        $templateCode = $param['template_code'];

        // 分离模板ID和有效期
        if (strpos($templateCode, ',') !== false) {
            $parts = explode(',', $templateCode);
            $templateId = trim($parts[0]);  // 模板ID: "2591633"
            $validMinutes = trim($parts[1] ?? '30'); // 有效期: "30"
            // 构建正确的参数数组
            $templateParams = [$code, $validMinutes]; // 两个参数
        } else {
            $templateId = trim($templateCode);
            $validMinutes = '30'; // 默认30分钟
            // 构建正确的参数数组
            $templateParams = [$code ]; // 两个参数
        }



        return [
            'secretId' => $param['access_key_id'],
            'secretKey' => $param['access_key_secret'],
            'signName' => $param['sign_name'],
            'templateCode' => $templateId, // 只传模板ID
            'phone' => $param['phone'],
            'code' => json_encode($templateParams), // 完整的参数数组
            'smsSdkAppId' => $param['tencent_sms_app_id'] ?? '',
            'region' => $param['tencent_region'] ?? 'ap-guangzhou',
        ];
    } else {
        // 阿里云部分保持不变
        return [
            'accessKeyId' => $param['access_key_id'],
            'accessKeySecret' => $param['access_key_secret'],
            'signName' => $param['sign_name'],
            'templateCode' => $param['templateCode'],
            'phone' => $param['phone'],
            'code' => json_encode(['code' => $code])
        ];
    }
}

/**
 * 根据ip定位
 * @param $ip
 * @param $type
 * @return string | array
 * @throws Exception
 */
function getLocationByIp($ip, $type = 1)
{
    $ip2region = new \Ip2Region();
    $info = $ip2region->btreeSearch($ip);

    $info = explode('|', $info['region']);

    $address = '';
    foreach ($info as $vo) {
        if ('0' !== $vo) {
            $address .= $vo . '-';
        }
    }

    if (2 == $type) {
        return ['province' => $info['2'], 'city' => $info['3']];
    }

    return rtrim($address, '-');
}

/**
 * 获取配置
 * @param $type
 * @return array
 */
function getConfByType($type)
{
    // 同一请求内缓存，避免列表逐条渲染时重复查询配置
    static $confCache = [];
    if (array_key_exists($type, $confCache)) {
        return $confCache[$type];
    }
    try {

        $configModel = new SysSetting();
        $config = $configModel->where('type', $type)->select();
        $formatConfig = [];
        foreach ($config as $vo) {
            $formatConfig[$vo['key']] = $vo['value'];
        }

        return $confCache[$type] = $formatConfig;
    } catch (\Exception $e) {
        return [];
    }
}

// configuredPageLimit：按模块配置键取每页条数；未配置或值非法时用原默认值（上限 1000，允许运营加 1000 条/页）
function configuredPageLimit(string $moduleKey, int $fallback = 20): int
{
    // 分页配置统一放在 page 分组，key 形如 page_admin_goods_index
    $conf = getConfByType('page');
    // 拼出完整配置键
    $key = 'page_' . $moduleKey;
    // 没配过就保持原行为
    if (!isset($conf[$key])) return $fallback;
    // 配置值统一转整数
    $n = intval($conf[$key]);
    // 5~1000 才认，越界一律退回默认值
    return ($n >= 5 && $n <= 1000) ? $n : $fallback;
}

// applyConfiguredPageLimit：控制器初始化时把配置的 limit 写回 GET/POST，让所有读 limit 的列表接口自动生效
// 必须在控制器/动作第一次 param()/input('param.') 之前调用；route 参数(如 id)不动
function applyConfiguredPageLimit(string $area): void
{
    // 控制器名转下划线：WebCate → web_cate，与前端登记键同口径
    $ctrl = strtolower(preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', lcfirst(request()->controller())));
    // 动作名保留原大小写：saleIndex 保持 saleIndex，与前端登记键一致
    $action = request()->action();
    // 拼出 page_<应用>_<控制器>_<方法>
    $key = 'page_' . $area . '_' . $ctrl . '_' . $action;
    // 读取 page 分组（请求内已有静态缓存，不会重复查库）
    $conf = getConfByType('page');
    // 没配这个模块就不动请求参数
    if (!isset($conf[$key])) return;
    // 配置值转整数并校验范围
    $n = intval($conf[$key]);
    // 5~1000 之外的异常值忽略，避免拉全库
    if ($n < 5 || $n > 1000) return;
    // 用户显式传了 limit 就不覆盖：前台下拉选 72 时必须真的按 72 返回，后台配置只做默认值
    $rawQuery = [];
    parse_str((string) ($_SERVER['QUERY_STRING'] ?? ''), $rawQuery);
    if (isset($rawQuery['limit']) && $rawQuery['limit'] !== '') return;
    // withGet/withPost 合并写入，不替换整个参数数组，route 参数保留
    request()->withGet(array_merge((array) request()->get(), ['limit' => $n]));
    request()->withPost(array_merge((array) request()->post(), ['limit' => $n]));
}

/**
 * 名字加密
 * @param $name
 * @return string
 */
function encryptName($name)
{
    $encryptName = '';
    // 判断是否包含中文字符
    if (preg_match("/[\x{4e00}-\x{9fa5}]+/u", $name)) {
        // 按照中文字符计算长度
        $len = mb_strlen($name, 'UTF-8');
        // echo '中文';
        if ($len >= 3) {
            // 三个字符或三个字符以上掐头取尾，中间用*代替
            $encryptName = mb_substr($name, 0, 1, 'UTF-8') . str_repeat('*', $len - 2) . mb_substr($name, -1, 1, 'UTF-8');
        } elseif ($len === 2) {
            //两个字符
            $encryptName = mb_substr($name, 0, 1, 'UTF-8') . '*';
        }
    } else {
        // 按照英文字串计算长度
        $len = strlen($name);
        // echo 'English';
        if ($len >= 3) {
            // 三个字符或三个字符以上掐头取尾，中间用*代替
            $encryptName = substr($name, 0, 1) . str_repeat('*', $len - 2) . substr($name, -1);
        } elseif ($len === 2) {
            // 两个字符
            $encryptName = substr($name, 0, 1) . '*';
        }
    }

    return $encryptName;
}

/**
 * 删除空目录
 * @param string $path
 */
function removeEmptyDir(string $path)
{
    $path_handle = opendir($path);
    readdir($path_handle);
    readdir($path_handle); //读取目录两个自带的隐藏目录'.'和'..'

    if (!(bool)readdir($path_handle)) {
        rmdir($path);
    }
}

/**
 * 获取redis对象
 * @return Redis
 */
function getRedisHandler()
{
    $redis = new \Redis();
    $redis->connect(env('redis.host', ''), env('redis.port', ''), 60);
    if (!empty(env('redis.password', ''))) {
        $redis->auth(env('redis.password', ''));
    }

    return $redis;
}

/**
 * 构建 404访问页面
 * @param $res
 * @return string
 */
function build404($res)
{
    return View::fetch('/404', [
        'error' => $res['msg'],
        'url' => isset(request()->header()['referer']) ? request()->header()['referer'] : '/'
    ]);
}

/**
 * 设置jwt
 * @param $data
 * @param $config
 * @return string
 */
function setJWT($data, $config = '')
{
    if (empty($config)) {
        $config = \config('shop.jwt_key');
    }

    $jwt = new Firebase\JWT\JWT();
    $token = [
        // "iss"  => "http://example.org", // 签发者
        // "aud"  => "http://example.com", // 认证者
        'iat' => time(), // 签发时间
        'nbf' => time(), // 生效时间
        'exp' => (time() + 60 * 60 * 24 * 7), // 过期时间  7天后的时间戳
        'data' => $data
    ];

    return $jwt::encode($token, $config, 'HS256');
}

/**
 * 当前后台操作人
 * 后台走 JWT 无 PHP 会话，历史代码用 session('admin_id') 取操作人恒为空；
 * Base::checkAuth 会把 JWT 身份写到 request 上下文，这里优先取上下文，
 * 再回退旧 session 写法（兼容任何仍然写 session 的老链路）。
 * @return array ['id' => int, 'name' => string]
 */
function admin_operator(): array
{
    // request() 在 CLI/脚本场景可能拿不到上下文属性，全部用默认值兜底
    $request = request();

    // 上下文里没有时返回 0 / 空串，写库不会因 null 触发严格模式报错
    return [
        'id' => intval($request->adminUserId ?? session('admin_id') ?? 0),
        'name' => (string)($request->adminUserName ?? session('admin_name') ?? ''),
    ];
}

/**
 * 获取token中的信息
 * @param $token
 * @param $config
 * @return array|null
 */
function getJWT($token, $config = '')
{
    if (empty($config)) {
        $config = \config('shop.jwt_key');
    }

    if (empty($token)) {
        return [];
    }


    $jwt = new Firebase\JWT\JWT();

    try {
        $jwtData = $jwt::decode($token, new Firebase\JWT\Key($config, 'HS256'));
        $data = (array)($jwtData->data);
    } catch (\Exception $e) {
        return null;
    }

    return $data;
}

/**
 * 从头部获取token
 * @return bool|string
 */
function getHeaderToken()
{
    $header = request()->header();


    if (isset($header['authorization'])) {
        return substr($header['authorization'], 7);
    }



    return '';
}

/**
 * 跨域配置
 */
function crossDomain()
{
    header("access-control-allow-headers: X-CSRF-TOKEN, Authorization, Content-Type, If-Match, If-Modified-Since, If-None-Match, If-Unmodified-Since, X-Requested-With");
    header("access-control-allow-methods: OPTIONS, GET, POST, PATCH, PUT, DELETE");
    header("access-control-allow-origin: *");
}

/**
 * 插件中渲染模板
 * @param string $tpl
 * @param array $data
 * @return string
 */
function fetch($tpl = '', $data = [])
{

    $pathInfo = explode('/', request()->pathinfo());
    if (empty($tpl)) {
        if (strstr($pathInfo[3], '.html')) {
            $tpl = substr($pathInfo[3], -5);
        } else {
            $tpl = $pathInfo[3];
        }
    }

    $view = View::engine('Think');
    $view->config([
        'view_path' => App::getRootPath() . $pathInfo[0] . '/' . $pathInfo[1] . '/view/'
    ]);

    return $view->fetch($tpl, $data);
}

// 插件类库自动载入
spl_autoload_register(function ($class) {

    $class = ltrim($class, '\\');

    $dir = app()->getRootPath();
    $namespace = 'addons';

    if (strpos($class, $namespace) === 0) {
        $class = substr($class, strlen($namespace));
        $path = '';
        if (($pos = strripos($class, '\\')) !== false) {
            $path = str_replace('\\', '/', substr($class, 0, $pos)) . '/';
            $class = substr($class, $pos + 1);
        }
        $path .= str_replace('_', '/', $class) . '.php';
        $dir .= $namespace . $path;

        if (file_exists($dir)) {
            include $dir;
            return true;
        }

        return false;
    }

    return false;

});

if (!function_exists('hook')) {
    /**
     * 处理插件钩子
     * @param string $event 钩子名称
     * @param array|null $params 传入参数
     * @param bool $once 是否只返回一个结果
     * @return mixed
     */
    function hook($event, $params = null, bool $once = false)
    {
        $result = Event::trigger($event, $params, $once);

        return join('', $result);
    }
}

if (!function_exists('get_addons_class')) {
    /**
     * 获取插件类的类名
     * @param string $name 插件名
     * @param string $type 返回命名空间类型
     * @param string $class 当前类名
     * @return string
     */
    function get_addons_class($name, $type = 'hook', $class = null)
    {
        $name = trim($name);
        // 处理多级控制器情况
        if (!is_null($class) && strpos($class, '.')) {
            $class = explode('.', $class);
            $class[count($class) - 1] = Str::studly(end($class));
            $class = implode('\\', $class);

        } else {
            $class = Str::studly(is_null($class) ? $name : $class);
        }

        switch ($type) {
            case 'controller':
                $namespace = '\\addons\\' . $name . '\\controller\\' . $class;
                break;
            default:
                $namespace = '\\addons\\' . $name . '\\event\\' . $class;
        }

        return class_exists($namespace) ? $namespace : '';
    }
}

if (!function_exists('addons_url')) {
    /**
     * 插件显示内容里生成访问插件的url
     * @param $url
     * @param array $param
     * @param bool|string $suffix 生成的URL后缀
     * @param bool|string $domain 域名
     * @return bool|string
     */
    function addons_url($url = '', $param = [], $suffix = true, $domain = false)
    {
        $request = app('request');
        if (empty($url)) {
            // 生成 url 模板变量
            $addons = $request->addon;
            $controller = $request->controller();
            $controller = str_replace('/', '.', $controller);
            $action = $request->action();
        } else {
            $url = Str::studly($url);
            $url = parse_url($url);
            if (isset($url['scheme'])) {
                $addons = strtolower($url['scheme']);
                $controller = $url['host'];
                $action = trim($url['path'], '/');
            } else {
                $route = explode('/', $url['path']);
                $addons = $request->addon;
                $action = array_pop($route);
                $controller = array_pop($route) ?: $request->controller();
            }
            $controller = Str::snake(Str::lower((string)$controller));

            /* 解析URL带的参数 */
            if (isset($url['query'])) {
                parse_str($url['query'], $query);
                $param = array_merge($query, $param);
            }
        }

        return Route::buildUrl("@addons/{$addons}/{$controller}/{$action}", $param)->suffix($suffix)->domain($domain);
    }
}

/**
 * 获取当前用户
 * @param $config
 * @return array|null
 */
function getUserInfo($config = '')
{
    return getJWT(getHeaderToken(), $config);
}

/**
 * pc端获取用户
 * @return array
 */
function getFrontUserInfo()
{
    if (!empty(session('home_user_id'))) {
        return [
            'id' => session('home_user_id'),
            'name' => session('home_user_name'),
            'avatar' => session('home_user_avatar')
        ];
    } else {
        $sessionConfig = include App()->getRootPath() . 'app' . DS . 'index' . DS . 'config' . DS . 'session.php';
        $sessionConfig['path'] = App()->getRuntimePath() . 'index' . DS . 'session' . DS;
        if (!isset(request()->header()['cookie'])) {
            return [];
        }

        preg_match('/sparkShop=[0-9a-z]{0,32}/', request()->header()['cookie'], $matches);
        if (empty($matches)) {
            return [];
        }

        $sessionId = str_replace($sessionConfig['name'] . '=', '', str_replace('sparkShop=', '', $matches[0]));
        $content = (new File(App(), $sessionConfig))->read($sessionId);
        $userInfo = unserialize($content);

        if (empty($userInfo)) {
            return [];
        }

        return [
            'id' => $userInfo['home_user_id'],
            'name' => $userInfo['home_user_name'],
            'avatar' => $userInfo['home_user_avatar']??''
        ];
    }
}

/**
 * 插件中获取用户信息
 * @return array
 */
function getUserInfoInPlugin()
{
    return getFrontUserInfo();
}

/**
 * 检测是否安装了某个插件
 * @param $flag
 * @return bool
 */
function hasInstalled($flag)
{
    return true;
    /*$info = (new Plugins())->where(['name' => $flag, 'status' => 2])->cache(true, 60)->find();
    return !empty($info);*/
}

/**
 * 删除目录
 * @param $dir
 * @return bool
 */
function delDir($dir)
{
    // 先删除目录下的文件：
    $dh = opendir($dir);
    while ($file = readdir($dh)) {
        if ($file != "." && $file != "..") {

            $fullPath = $dir . "/" . $file;
            if (!is_dir($fullPath)) {
                unlink($fullPath);
            } else {
                delDir($fullPath);
            }
        }
    }

    closedir($dh);
    // 删除当前文件夹：
    if (rmdir($dir)) {
        return true;
    } else {
        return false;
    }
}

/**
 * 创建目录
 * @param $path
 * @return void
 */
function mk_dir($path)
{
    // 第1种情况，该目录已经存在
    if (is_dir($path)) {
        return;
    }

    // 第2种情况，父目录存在，本身不存在
    if (is_dir(dirname($path))) {
        mkdir($path);
    }

    // 第3种情况，父目录不存在
    if (!is_dir(dirname($path))) {
        mk_dir(dirname($path)); // 创建父目录
        mkdir($path);
    }
}

/**
 * zip解压方法
 * @param string $filePath 压缩包所在地址 【绝对文件地址】d:/test/123.zip
 * @param string $path 解压路径 【绝对文件目录路径】d:/test
 * @return bool
 */
function unzip($filePath, $path)
{
    if (empty($path) || empty($filePath)) {
        return false;
    }

    $zip = new ZipArchive();

    if ($zip->open($filePath) === true) {
        $zip->extractTo($path);
        $zip->close();
        return true;
    } else {
        return false;
    }
}

/**
 * post提交
 * @param $url
 * @param $data
 * @return bool|string
 */
function curlPost($url, $data)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // 对认证证书来源的检查
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0); // 从证书中检查SSL加密算法是否存在
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    // 链路追踪：出站 CLIENT span，并把该 span 的上下文以 B3 头透传给下游
    $httpSpan = \app\common\middleware\ZipkinTraceMiddleware::clientSpan('POST', $url);
    $traceHeaders = \app\common\middleware\ZipkinTraceMiddleware::injectHeaderLines([], $httpSpan);
    if ($traceHeaders) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $traceHeaders);
    }
    try {
        $output = curl_exec($ch);
    } finally {
        $httpSpan->finish();
        curl_close($ch);
    }

    return json_decode($output, true);
}

/**
 * get 提交
 * @param $url
 * @param $data
 * @return mixed
 */
function curlGet($url, $data)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url . '?' . http_build_query($data));
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);;
    // 链路追踪：出站 CLIENT span，并把该 span 的上下文以 B3 头透传给下游
    $httpSpan = \app\common\middleware\ZipkinTraceMiddleware::clientSpan('GET', $url);
    $traceHeaders = \app\common\middleware\ZipkinTraceMiddleware::injectHeaderLines([], $httpSpan);
    if ($traceHeaders) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $traceHeaders);
    }
    try {
        $output = curl_exec($ch);
    } finally {
        $httpSpan->finish();
        curl_close($ch);
    }

    return json_decode($output, true);
}

/**
 * 构建菜单项目
 * @param $pid
 * @param $type
 * @param $name
 * @param $path
 * @param $icon
 * @param $isMenu
 * @param $sort
 * @param $status
 * @return array
 */
function makeMenuItem($pid, $type, $name, $path, $icon = '', $isMenu = 1, $sort = 0, $status = 1)
{
    return [
        'pid' => $pid,
        'type' => $type,
        'name' => $name,
        'path' => $path,
        'icon' => $icon,
        'is_menu' => $isMenu,
        'sort' => $sort,
        'status' => $status,
        'create_time' => now()
    ];
}

/**
 * 检测登陆
 * @return void
 */
function pcLoginCheck()
{
    if (empty(session('home_user_id'))) {

        if (request()->isAjax()) {
            exit(json_encode(['code' => 403, 'data' => [], 'msg' => '请先登录']));
        } else {
            exit(header(("location:/index/login/index")));
        }
    }
}

/**
 * 检测是否有店铺
 * @param $array
 */
function isSellerCheck($array){

    if($array['seller_id']){

        exit(header(("location:/merchant/#/login")));

    }

}

/**
 * 金额转换
 * @param $num
 * @return mixed|string
 */
function convert($num)
{
    if ($num >= 100000000) {
        $num = round($num / 100000000, 1) . '亿+';
    } else if ($num >= 10000000) {
        $num = round($num / 10000000, 1) . '万+';
    } else if ($num >= 10000) {
        $num = round($num / 10000, 1) . '万+';
    } else if ($num >= 1000) {
        $num = round($num / 1000, 1) . '千+';
    }
    return $num;
}

/**
 * 重新组装数组
 * @param $input
 * @param $num
 * @return array
 */
function changeArray($input, $num = 2)
{
    $rows = array_chunk($input, $num); // 将输入数组按照$num个元素一组分组

    $result = [];
    foreach ($rows as $row) {
        $result[] = array_merge($row); // 将每组元素合并为二维数组
    }

    return $result;
}

/**
 * 生成范围日期
 * @param $startDate
 * @param $endDate
 * @return array
 */
function generateDateRange($startDate, $endDate)
{
    $currentDate = clone $startDate;
    $dateArray = [];

    while ($currentDate <= $endDate) {
        $dateArray[] = $currentDate->format('Y-m-d');
        $currentDate->add(new DateInterval('P1D')); // 添加一天
    }

    return $dateArray;
}

/**
 * 计算时长
 * @param $seconds
 * @return string
 */
function changeTimeType($seconds)
{
    if ($seconds > 3600) {
        $hours = intval($seconds / 3600);
        $minutes = $seconds % 3600;
        $time = $hours . ":" . gmstrftime('%M:%S', $minutes);
    } else {
        $time = gmstrftime('%H:%M:%S', $seconds);
    }

    return $time;
}

/**
 * 格式化时间距离
 * @param $givenTime
 * @return array
 */
function getFormatTime($givenTime)
{
    $currentTime = time();
    // 计算时间差（以秒为单位）
    $timeDifference = $givenTime - $currentTime;
    // 计算天数
    $days = floor($timeDifference / (60 * 60 * 24));
    // 计算剩余小时数
    $hours = floor(($timeDifference % (60 * 60 * 24)) / (60 * 60));
    // 计算剩余分钟数
    $minutes = floor(($timeDifference % (60 * 60)) / 60);
    // 计算剩余秒数
    $seconds = $timeDifference % 60;

    return compact('days', 'hours', 'minutes', 'seconds');
}

/**
 * 格式化错误
 * @param $e
 * @return string
 */
function formatError($e)
{
    return $e->getFile() . '|' . $e->getLine() . '|' . $e->getMessage();
}

/**
 * 验证手机号
 * @param $phoneNumber
 * @return bool
 */
function isValidPhoneNumber($phoneNumber)
{
    // 中国大陆手机号码的正则表达式
    $pattern = '/^1[3-9]\d{9}$/';

    // 使用 preg_match 函数进行匹配
    if (preg_match($pattern, $phoneNumber)) {
        return true; // 匹配成功，返回 true
    } else {
        return false; // 匹配失败，返回 false
    }
}

/**
 * 格式化人数
 * @param $population
 * @return mixed|string
 */
function formatPopulation($population)
{
    if ($population >= 10000) {
        return round($population / 10000, 1) . "万";
    } else {
        return $population;
    }
}

/**
 * 检测上传图片是否包含有非法代码
 * @param $image
 * @return bool
 */
function checkIllegal($image)
{
    if (file_exists($image)) {
        $resource = fopen($image, 'rb');
        $fileSize = filesize($image);
        fseek($resource, 0);

        if ($fileSize > 512) { // 取头和尾
            $hexCode = bin2hex(fread($resource, 512));
            fseek($resource, $fileSize - 512);
            $hexCode .= bin2hex(fread($resource, 512));
        } else { // 取全部
            $hexCode = bin2hex(fread($resource, $fileSize));
        }

        fclose($resource);
        /* 匹配16进制中的 <% ( ) %> */
        /* 匹配16进制中的 <? ( ) ?> */
        /* 匹配16进制中的 <script | /script> 大小写亦可*/
        if (preg_match("/(3c25)|(3c3f.*?706870)|(3C534352495054)|(2F5343524950543E)|(3C736372697074)|(2F7363726970743E)/is", $hexCode)) {
            return false;
        }
    }

    return true;
}


function write_log($filename, $content) {
    $log_dir = runtime_path();
    $full_path = $log_dir . $filename;

    // 检查目录是否可写
    if (!is_writable($log_dir)) {
        error_log("日志目录不可写: " . $log_dir);
        return false;
    }

    // 添加时间戳
    $content = "[" . date('Y-m-d H:i:s') . "] " . $content . PHP_EOL;

    // 写入文件
    return file_put_contents($full_path, $content, FILE_APPEND);
}


if (!function_exists('add_seller_log')) {
    /**
     * 记录商家操作日志
     * @param int $seller_id 商户ID
     * @param int $goods_id 商品ID
     * @param int $type 操作类型
     * @param string $content 操作内容
     * @return bool
     */
    function add_seller_log($seller_id, $goods_id,  $type, $content = '', $sku='')
    {
        try {
            // 从配置文件获取操作类型映射
            $typeMap = config('logtype.type', []);

            // 如果没有传入内容，使用配置中的操作类型描述
            if (empty($content) && isset($typeMap[$type])) {
                $content = $typeMap[$type];
            }

            $data = [
                'seller_id' => $seller_id,
                'goods_id' => $goods_id,
                'sku' => $sku,
                'type' => $type,
                'content' => $content,
                'ctime' => date('Y-m-d H:i:s'),
                'is_new' => 1 // 默认未读取
            ];

            $ison = \think\facade\Db::name('seller')->where('id',$seller_id)->value('is_con');

            // 使用Db类插入数据
            if($ison == 0 ){
                return \think\facade\Db::name('seller_log')->insert($data) !== false;
            }else{
                return false;
            }


        } catch (\Exception $e) {
            // 记录错误日志，但不影响主流程
            \think\facade\Log::error('记录商家操作日志失败：' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('get_seller_log_type')) {
    /**
     * 获取操作类型映射数组
     * @return array
     */
    function get_seller_log_type()
    {
        return config('logtype.type', []);
    }
}

if (!function_exists('add_goods_log')) {
    /**
     * 按商品 id 记录操作日志（后台/商户端通用）。
     * 自动从 sp_goods 补出 SKU 与所属商户，免去每个调用点各查一遍。
     *
     * @param int|string|array $goodsIds 单个 id、逗号串或 id 数组
     * @param int $type 操作类型（见 config/logtype.php）
     * @param string $content 操作内容，为空时用类型名
     */
    function add_goods_log($goodsIds, int $type, string $content = ''): void
    {
        try {
            $ids = is_array($goodsIds) ? $goodsIds : explode(',', (string) $goodsIds);
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
            if (empty($ids)) {
                return;
            }

            $rows = \think\facade\Db::name('goods')
                ->whereIn('id', $ids)
                ->field('id,seller_id,sku')
                ->select()
                ->toArray();

            foreach ($rows as $row) {
                add_seller_log((int) $row['seller_id'], (int) $row['id'], $type, $content, (string) $row['sku']);
            }
        } catch (\Throwable $e) {
            // 日志失败不能影响主流程
            \think\facade\Log::error('记录商品操作日志失败：' . $e->getMessage());
        }
    }
}
if (!function_exists("webUrl")) {
    /**
     * 规范化网址，自动补全协议前缀，保证可直接复制访问
     */
    function webUrl($url)
    {
        $url = trim($url);
        if ($url === "") {
            return "";
        }
        if (preg_match("#^(https?://|[a-zA-Z][a-zA-Z0-9+.\\-]*://)#i", $url)) {
            return $url;
        }
        return "http://" . $url;
    }
}

if (!function_exists("cateLiveCatePid")) {
    /**
     * 取分类的 pid（0 表示一级分类）。同请求内静态缓存，同一分类只查一次。
     * 返回 null 表示该分类 id 在 sp_goods_cate 中不存在。
     */
    function cateLiveCatePid($cateId)
    {
        static $cache = [];
        $cateId = (int) $cateId;
        if (array_key_exists($cateId, $cache)) {
            return $cache[$cateId];
        }
        try {
            $pid = \think\facade\Db::name('goods_cate')->where('id', $cateId)->value('pid');
        } catch (\Throwable $e) {
            $pid = null;
        }
        return $cache[$cateId] = ($pid === null ? null : (int) $pid);
    }
}
if (!function_exists("cateMemberWhere")) {
    /**
     * 分类成员判定，返回原生 SQL 片段。
     *
     * sp_goods.cate_ids 的集合恒等于 {cate_id, cate_pid}（已对全库 13.2 万行校验：两列都必在
     * cate_ids 内、且 cate_ids 无第三个元素；cate_pid 恒为一级分类，唯一例外见下）。因此按分类筛选改写为：
     *   一级分类（pid=0）→ cate_pid = id OR cate_id = id
     *   非一级分类       → cate_id  = id
     * 一级分类的 OR 分支是为「商品只挂了一级分类」的行（buildGoodsCateIds 对只选一级的分类写
     * cate_id=一级id、cate_pid=0，无子分类的一级分类只能这么选）：只按 cate_pid 查会漏掉这些商品
     * （2026-10-21 实测全库 2,882 件在售，其中连接器 409 有 2,845 件在分类页「消失」）。
     * 两者都是普通 B-Tree 索引（idx_cate_pid / idx_cate），避免 JSON_CONTAINS 无法用索引导致的全表扫描
     * （分类 409 这类一级分类覆盖 10 万+ 商品，原写法单查询约 1.5s，改写后约 0.5s）。
     *
     * 分类 id 不存在或 <= 0 时退回原 JSON_CONTAINS 写法，行为与旧实现完全一致。
     *
     * @param int|string $cateId
     * @param string $alias 表别名（不带点）
     */
    function cateMemberWhere($cateId, $alias = "")
    {
        $cateId = (int) $cateId;
        $prefix = $alias !== "" ? rtrim($alias, ".") . "." : "";
        $pid = cateLiveCatePid($cateId);
        if ($pid === 0) {
            return "(" . $prefix . "cate_pid = " . $cateId . " OR " . $prefix . "cate_id = " . $cateId . ")";
        }
        if ($pid !== null && $pid > 0) {
            return $prefix . "cate_id = " . $cateId;
        }
        return "JSON_CONTAINS(" . $prefix . "cate_ids, '" . $cateId . "')";
    }
}
if (!function_exists("cateMemberWhereIn")) {
    /**
     * 多个分类 id 的成员判定（OR），用于分类 id 集合筛选
     * @param array $cateIds
     * @param string $alias
     */
    function cateMemberWhereIn(array $cateIds, $alias = "")
    {
        $parts = [];
        foreach ($cateIds as $cid) {
            $parts[] = cateMemberWhere($cid, $alias);
        }
        return $parts ? "(" . implode(" OR ", $parts) . ")" : "0";
    }
}
// noPhotoCateIds：取「商品图关闭的分类 + 其所有子孙」id 集合，按分类缓存版本号缓存；后台切开关后自动失效
if (!function_exists('noPhotoCateIds')) {
    function noPhotoCateIds(): array
    {
        $key = 'no_photo_cate_ids_' . cateCacheVer();
        $cached = cache($key);
        if (is_array($cached)) {
            return $cached;
        }
        $rows = \think\facade\Db::name('goods_cate')->field('id,pid,goods_pic_show')->select()->toArray();
        $children = [];
        $ids = [];
        foreach ($rows as $r) {
            $children[(int)$r['pid']][] = (int)$r['id'];
            if ((int)($r['goods_pic_show'] ?? 1) === 0) {
                $ids[] = (int)$r['id'];
            }
        }
        $queue = $ids;
        while ($queue) {
            $pid = array_pop($queue);
            foreach ($children[$pid] ?? [] as $cid) {
                if (!in_array($cid, $ids, true)) {
                    $ids[] = $cid;
                    $queue[] = $cid;
                }
            }
        }
        $ids = array_values(array_unique($ids));
        cache($key, $ids, 60);
        return $ids;
    }
}

// noPhotoUrlMap：取「关闭商品图的分类下所有商品」原始图 URL 的 md5 指纹集合，让展示函数零改动地识别该拼后缀
if (!function_exists('noPhotoUrlMap')) {
    function noPhotoUrlMap(): array
    {
        static $local = null;
        if ($local !== null) {
            return $local;
        }
        $cateIds = noPhotoCateIds();
        if (!$cateIds) {
            return $local = [];
        }
        $key = 'no_photo_url_map_' . cateCacheVer();
        $cached = cache($key);
        if (is_array($cached)) {
            return $local = $cached;
        }
        $in = implode(',', $cateIds);
        $rows = \think\facade\Db::name('goods')
            ->field('logoimg,slider_image')
            ->whereRaw("(cate_id IN ($in) OR cate_pid IN ($in) OR JSON_OVERLAPS(IFNULL(cate_ids,'[]'), '[$in]'))")
            ->select()->toArray();
        $map = [];
        foreach ($rows as $r) {
            if (!empty($r['logoimg'])) {
                $map[md5((string)$r['logoimg'])] = true;
            }
            $arr = @json_decode((string)$r['slider_image'], true);
            if (is_array($arr)) {
                foreach ($arr as $u) {
                    if (is_string($u) && $u !== '') {
                        $map[md5($u)] = true;
                    }
                }
            }
        }
        $local = $map;
        cache($key, $map, 300);
        return $local;
    }
}

// goodsNoPhotosSuffix：在最终图片 URL 扩展名前插入 _nophotos，让文件不存在从而 404；重复调用幂等
if (!function_exists('goodsNoPhotosSuffix')) {
    function goodsNoPhotosSuffix(string $url): string
    {
        if ($url === '') {
            return $url;
        }
        $query = '';
        $qpos = strpos($url, '?');
        if ($qpos !== false) {
            $query = substr($url, $qpos);
            $url = substr($url, 0, $qpos);
        }
        if (strpos($url, '_nophotos.') !== false) {
            return $url . $query;
        }
        $out = preg_replace('/(\.[^\.\/]+)$/i', '_nophotos$1', $url);
        if ($out === null || $out === $url) {
            $out = $url . '_nophotos';
        }
        return $out . $query;
    }
}

// goodsCateNoPhotos：按商品所属 cate_id/cate_pid 判断是否命中关闭商品图的分类（含子孙分类）
if (!function_exists('goodsCateNoPhotos')) {
    function goodsCateNoPhotos($cateId = 0, $catePid = 0): bool
    {
        $ids = noPhotoCateIds();
        if (!$ids) {
            return false;
        }
        return in_array((int)$cateId, $ids, true) || in_array((int)$catePid, $ids, true);
    }
}
// hiddenCateIds：取「已隐藏分类 + 其所有子孙」的 id 集合，供商品查询排除用；按 cateCacheVer 缓存，后台切换开关后自动失效
if (!function_exists('hiddenCateIds')) {
    function hiddenCateIds(): array
    {
        $key = 'hidden_cate_ids_' . cateCacheVer();
        $cached = cache($key);
        if (is_array($cached)) {
            return $cached;
        }
        $rows = \think\facade\Db::name('goods_cate')->field('id,pid,status')->select()->toArray();
        $children = [];
        $ids = [];
        foreach ($rows as $r) {
            $children[(int)$r['pid']][] = (int)$r['id'];
            if ((int)$r['status'] === 2) {
                $ids[] = (int)$r['id'];
            }
        }
        // 后台只级联直接子级，孙级可能仍是 status=1，这里把整棵子树补齐
        $queue = $ids;
        while ($queue) {
            $pid = array_pop($queue);
            foreach ($children[$pid] ?? [] as $cid) {
                if (!in_array($cid, $ids, true)) {
                    $ids[] = $cid;
                    $queue[] = $cid;
                }
            }
        }
        $ids = array_values(array_unique($ids));
        // 短 TTL 兜底：若 bumpCateCache 因 runtime 权限等原因静默失败，最多 60 秒后也能自动刷新隐藏集合
        cache($key, $ids, 60);
        return $ids;
    }
}
// hiddenCateWhereSql：生成「排除隐藏分类下商品」的 SQL 片段，AND 到商品查询即可；无隐藏分类时返回 1=1 不影响原查询
if (!function_exists('hiddenCateWhereSql')) {
    function hiddenCateWhereSql(string $alias = ''): string
    {
        // 取「隐藏分类 + 所有子孙」的 id 集合（按 cateCacheVer 缓存，60 秒短 TTL 兜底刷新）
        $ids = hiddenCateIds();
        // 没有隐藏分类就返回恒真条件，不改变原查询
        if (!$ids) {
            return '1=1';
        }
        // 别名前缀：不同查询里商品表别名不同，传 'goods' 就拼成 goods.cate_id 这种形式
        $p = $alias !== '' ? rtrim($alias, '.') . '.' : '';
        // 拼成 IN 列表，直接内联整数 id
        $list = implode(',', $ids);
        // 只用 cate_id / cate_pid 判定归属，不再逐行 JSON_OVERLAPS(cate_ids)：
        // cate_ids 是「cate_id + cate_pid」的冗余 JSON 数组（2026-12-08 全库 163,564 行核对：
        // cate_ids 里没有 cate_id/cate_pid 之外的元素，也没有任何商品仅靠 JSON 命中隐藏分类），
        // 原 JSON 条件每行都要解析一次，使 paginate 的 count 从 0.78s 涨到 8.86s，是翻页/跳分类卡顿主因。
        // 若将来商品支持「一件挂多个分类」，必须把 JSON 条件加回来，或改成落库的隐藏标记位。
        return "NOT ({$p}cate_id IN ({$list}) OR {$p}cate_pid IN ({$list}))";
    }
}
// goodsVisibleInCate：判断商品在售且不属于任何隐藏分类，用于 HYC 快捷码直达与详情页的兜底校验
if (!function_exists('goodsVisibleInCate')) {
    function goodsVisibleInCate(int $goodsId): bool
    {
        if ($goodsId <= 0) {
            return false;
        }
        $row = \think\facade\Db::name('goods')
            ->field('cate_id,cate_pid,cate_ids')
            ->where('id', $goodsId)
            ->where('is_del', 2)
            ->where('is_show', 1)
            ->where('is_open', 0)
            ->find();
        if (!$row) {
            return false;
        }
        $hidden = hiddenCateIds();
        if (!$hidden) {
            return true;
        }
        $ids = [(int) $row['cate_id'], (int) $row['cate_pid']];
        foreach ((array) json_decode((string) ($row['cate_ids'] ?? ''), true) as $cid) {
            $ids[] = (int) $cid;
        }
        return empty(array_intersect($ids, $hidden));
    }
}
if (!function_exists("buildGoodsCateIds")) {
    /**
     * 由提交的分类结构 [[top]] 或 [[top,leaf]] 生成
     * cate_id(主末级)/cate_pid(主一级)/cate_ids(JSON 全量分类数组，含各叶+其一级)
     */
    function buildGoodsCateIds($cateArr)
    {
        $ids = [];
        $top = 0;
        $leaf = 0;
        foreach ((array) $cateArr as $vo) {
            if (!is_array($vo)) {
                continue;
            }
            if (count($vo) < 2) {
                $top = 0;
                $leaf = (int) $vo[0];
            } else {
                $top = (int) $vo[0];
                $leaf = (int) $vo[1];
            }
            if ($leaf > 0) {
                $ids[] = $leaf;
            }
            if ($top > 0) {
                $ids[] = $top;
            }
        }
        $ids = array_values(array_unique($ids));
        return [
            'cate_id' => $leaf,
            'cate_pid' => $top,
            'cate_ids' => json_encode($ids, JSON_UNESCAPED_SLASHES),
        ];
    }
}
if (!function_exists('goodsCatePath')) {
    /**
     * 商品详情页面包屑的分类路径：一级(cate_pid) → 二级(cate_id)。
     * 口径与旧站 app/index/view/default/goods/detail.html 的 {$cinfo} 一致（旧站同样是一级 + 二级）。
     *
     * @param int $pid sp_goods.cate_pid（一级分类，0 表示商品只挂了一个分类）
     * @param int $cid sp_goods.cate_id（末级分类）
     * @return array [['id'=>409,'name'=>'连接器'], ['id'=>491,'name'=>'HDMI连接器']]
     */
    function goodsCatePath(int $pid, int $cid): array
    {
        $ids = array_values(array_unique(array_filter([$pid, $cid], fn($v) => $v > 0)));
        if (!$ids) {
            return [];
        }
        $names = \app\common\model\goods\GoodsCate::whereIn('id', $ids)->column('name', 'id');
        $out = [];
        foreach ($ids as $id) {
            if (isset($names[$id])) {
                $out[] = ['id' => (int) $id, 'name' => (string) $names[$id]];
            }
        }
        return $out;
    }
}
if (!function_exists('goodsAttrRows')) {
    /**
     * 商品「参数信息」展示行：**以规格勾选（sp_goods_rule_selected）为主，sp_goods.attrs 补其未覆盖的额外参数**。
     *
     * 规格是逻辑真源、参数展示是它的投影。历史数据（尤其旧站迁过来的商品）只有规格关联、attrs 为空，
     * 按老口径「详情页只读 attrs」就会显示「参数完善中」，明明筛得到却看不到参数。
     *
     * @param array $goodsIds  商品 id 列表
     * @param array $attrsById 可选 [goods_id => attrs 数组]；不传则内部查 sp_goods.attrs
     * @param bool  $withPack  是否由 sp_goods.bzdw（包装单位）派生一行「包装/方式」
     * @param bool  $withBrand 是否由 sp_goods.seller_id（供应商）派生一行「品牌」
     * @return array [goods_id => [['name'=>规格项名, 'value'=>选中值(多个用、连接)], ...]]
     */
    function goodsAttrRows(array $goodsIds, array $attrsById = [], bool $withPack = false, bool $withBrand = false): array
    {
        $goodsIds = array_values(array_unique(array_filter(array_map('intval', $goodsIds))));
        if (!$goodsIds) {
            return [];
        }

        $rows = \think\facade\Db::name('goods_rule_selected')->alias('s')
            ->leftJoin('goods_rule_item i', 'i.id = s.item_id')
            ->leftJoin('goods_rule_option o', 'o.id = s.val_id')
            ->whereIn('s.goods_id', $goodsIds)
            ->field('s.goods_id, i.title, i.sort_order, IF(s.val_name <> "", s.val_name, o.value) AS val_name')
            ->order('i.sort_order asc, i.id asc, s.val_id asc')
            ->select()->toArray();

        // 「包装/方式」由商品字段 bzdw 派生：规格模板里那个同名项全站没人勾过，
        // 而 bzdw（包装单位：编带/管装/托盘…）填了 12.8 万条，参数信息该显示它。
        // 占位值 `--`/`-`/空 视为没填。
        $packById = [];
        if ($withPack) {
            foreach (\think\facade\Db::name('goods')->whereIn('id', $goodsIds)->column('bzdw', 'id') as $gid => $bzdw) {
                $bzdw = trim((string) $bzdw);
                if ($bzdw !== '' && $bzdw !== '--' && $bzdw !== '-') {
                    $packById[(int) $gid] = $bzdw;
                }
            }
        }

        // 「品牌」= 商品所属供应商名（sp_goods.seller_id → sp_seller.name）。
        // 规格模板里那个「品牌」项是品牌名录（全站没有商品勾过它），真源是商品的 seller_id。
        $brandById = [];
        if ($withBrand) {
            $brandRows = \think\facade\Db::name('goods')->alias('g')
                ->leftJoin('seller s', 's.id = g.seller_id')
                ->whereIn('g.id', $goodsIds)
                ->field('g.id, s.name')->select()->toArray();
            foreach ($brandRows as $r) {
                $name = trim((string) $r['name']);
                if ($name !== '') {
                    $brandById[(int) $r['id']] = $name;
                }
            }
        }

        $byTitle = [];
        foreach ($rows as $r) {
            $gid = (int) $r['goods_id'];
            $title = trim((string) $r['title']);
            $val = trim((string) $r['val_name']);
            if ($title === '' || $val === '') {
                continue;
            }
            if (!isset($byTitle[$gid][$title])) {
                $byTitle[$gid][$title] = [];
            }
            if (!in_array($val, $byTitle[$gid][$title], true)) {
                $byTitle[$gid][$title][] = $val;
            }
        }

        if (!$attrsById) {
            $attrsById = [];
            foreach (\think\facade\Db::name('goods')->whereIn('id', $goodsIds)->column('attrs', 'id') as $gid => $at) {
                $attrsById[$gid] = json_decode($at ?? '[]', true) ?: [];
            }
        }

        $out = [];
        foreach ($goodsIds as $gid) {
            $list = [];
            foreach (($byTitle[$gid] ?? []) as $title => $vals) {
                $list[] = ['name' => $title, 'value' => implode('、', $vals)];
            }
            $have = array_column($list, 'name');
            // 规格勾选里没有「品牌」时，用供应商名补一行（真勾了则以勾选值为准，不重复）
            if ($withBrand && isset($brandById[$gid]) && !in_array('品牌', $have, true)) {
                $list[] = ['name' => '品牌', 'value' => $brandById[$gid]];
                $have[] = '品牌';
            }
            // 规格勾选里没有「包装/方式」时，用 bzdw 补一行（真勾了则以勾选值为准，不重复）
            if ($withPack && isset($packById[$gid]) && !in_array('包装/方式', $have, true)) {
                $list[] = ['name' => '包装/方式', 'value' => $packById[$gid]];
                $have[] = '包装/方式';
            }
            foreach (($attrsById[$gid] ?? []) as $a) {
                $n = trim((string) ($a['name'] ?? ''));
                $v = trim((string) ($a['value'] ?? ''));
                if ($n === '' || $v === '' || in_array($n, $have, true)) {
                    continue;
                }
                // attrs 里的「包装/方式」是上次写穿的残留，bzdw 才是这份数据的真源：
                // bzdw 为空就让它消失，有值则上面已按 bzdw 补过，这里不再取旧值
                if ($withPack && $n === '包装/方式') {
                    continue;
                }
                // 「品牌」同理：以商品的供应商（seller_id）为准，attrs 里的旧值是残留
                if ($withBrand && $n === '品牌') {
                    continue;
                }
                $list[] = ['name' => $n, 'value' => $v];
                $have[] = $n;
            }
            $out[$gid] = $list;
        }
        return $out;
    }
}

if (!function_exists('packRuleMap')) {
    /**
     * 「包装/方式」映射缓存（一次装载，长驻脚本也快）：
     *   tplByCid    [分类id => 规格模板id]        （cid→tpl 当前 1:1）
     *   itemByTpl   [规格模板id => 规格项id]      （title = 包装/方式 的项，91+ 个模板各一份）
     *   optByItemVal[规格项id\0值 => 规格值id]    （选项文本就是 编带/管装/托盘…）
     */
    function packRuleMap(): array
    {
        static $map = null;
        if ($map === null) {
            $tplByCid = [];
            foreach (\think\facade\Db::name('goods_rule_tpl')->field('id,cid')->select() as $t) {
                $tplByCid[(int) $t['cid']] = (int) $t['id'];
            }
            $itemByTpl = [];
            foreach (\think\facade\Db::name('goods_rule_item')->where('title', '包装/方式')->field('id,rule_tpl_id')->select() as $i) {
                $itemByTpl[(int) $i['rule_tpl_id']] = (int) $i['id'];
            }
            $optByItemVal = [];
            if ($itemByTpl) {
                foreach (\think\facade\Db::name('goods_rule_option')->whereIn('rule_item_id', array_values($itemByTpl))
                    ->field('id,rule_item_id,value')->select() as $o) {
                    $optByItemVal[(int) $o['rule_item_id'] . "\0" . $o['value']] = (int) $o['id'];
                }
            }
            $map = ['tplByCid' => $tplByCid, 'itemByTpl' => $itemByTpl, 'optByItemVal' => $optByItemVal];
        }
        return $map;
    }
}

if (!function_exists('goodsPackRuleTarget')) {
    /**
     * 商品「包装/方式」在规格勾选表里的落点：['item_id','tpl_id','category_id','val_id','val_name']，解析不出返回 null。
     *
     * 这份数据的真源是 `sp_goods.bzdw`（后台编辑器的「包装单位」下拉）。规格模板里那个「包装/方式」项
     * 选项值就是 编带/管装/托盘/袋装/盒装，与 bzdw 同一套词表；但全站没有商品勾过它（数据都在 bzdw 里），
     * 所以分类页筛选按规格勾选表算时这一栏恒为 0（全灰）。这里把 bzdw 映射成一行规格勾选（镜像）供筛选/计数用。
     *
     * 模板按「主末级分类 cate_id → 主一级分类 cate_pid」依次找，保证 item 落在该商品自己的分类模板链上
     * ——面板统计按「分类链上的模板」取 item 集合，挂到别的分类模板上会统计不到。
     * bzdw 为空/占位(`--`/`-`)/选项表里没有该值（如 卷装/袋/盒/管）时返回 null：该商品包装维度筛不出来。
     */
    function goodsPackRuleTarget(array $goods): ?array
    {
        $bzdw = trim((string) ($goods['bzdw'] ?? ''));
        if ($bzdw === '' || $bzdw === '--' || $bzdw === '-') {
            return null;
        }
        $m = packRuleMap();
        foreach ([(int) ($goods['cate_id'] ?? 0), (int) ($goods['cate_pid'] ?? 0)] as $cid) {
            if ($cid <= 0) {
                continue;
            }
            $tplId = $m['tplByCid'][$cid] ?? 0;
            $itemId = $tplId ? ($m['itemByTpl'][$tplId] ?? 0) : 0;
            $valId = $itemId ? ($m['optByItemVal'][$itemId . "\0" . $bzdw] ?? 0) : 0;
            if ($valId) {
                return [
                    'item_id' => $itemId, 'tpl_id' => $tplId, 'category_id' => $cid,
                    'val_id' => $valId, 'val_name' => $bzdw,
                ];
            }
        }
        return null;
    }
}

if (!function_exists('syncGoodsPackRule')) {
    /**
     * 把商品的 bzdw 同步成一行「包装/方式」规格勾选（镜像，供分类页筛选/计数）。
     * 保存商品时调用（dealOther 写 attrs 之后）；bzdw 解析不出目标时清掉历史行。
     */
    function syncGoodsPackRule(int $goodsId): void
    {
        $goods = \think\facade\Db::name('goods')->where('id', $goodsId)
            ->field('id,cate_id,cate_pid,bzdw')->find();
        if (!$goods) {
            return;
        }
        $itemIds = array_values(packRuleMap()['itemByTpl']);
        if (!$itemIds) {
            return;
        }
        $target = goodsPackRuleTarget($goods);
        if (!$target) {
            \think\facade\Db::name('goods_rule_selected')->where('goods_id', $goodsId)
                ->whereIn('item_id', $itemIds)->delete();
            return;
        }
        $existing = \think\facade\Db::name('goods_rule_selected')->where('goods_id', $goodsId)
            ->where('item_id', $target['item_id'])->find();
        $row = [
            'val_id' => $target['val_id'], 'val_name' => $target['val_name'],
            'tpl_id' => $target['tpl_id'], 'category_id' => $target['category_id'],
        ];
        if ($existing) {
            \think\facade\Db::name('goods_rule_selected')->where('id', $existing['id'])->update($row);
        } else {
            \think\facade\Db::name('goods_rule_selected')->insert(
                array_merge($row, ['goods_id' => $goodsId, 'item_id' => $target['item_id']])
            );
        }
        // 同一商品挂在别的模板「包装/方式」项上的老行清掉，避免同一项两行
        \think\facade\Db::name('goods_rule_selected')->where('goods_id', $goodsId)
            ->whereIn('item_id', $itemIds)->where('item_id', '<>', $target['item_id'])->delete();
    }
}

if (!function_exists('brandOriginNames')) {
    /**
     * 「品牌归属地」的词表：sp_goods.shudi 的取值 → 规格值文本（与规格模板里那三个选项同名）。
     */
    function brandOriginNames(): array
    {
        return [1 => '进口品牌', 2 => '国产品牌', 3 => '台产品牌'];
    }
}

if (!function_exists('brandOriginRuleMap')) {
    /**
     * 「品牌归属地」映射缓存（结构同 packRuleMap）：tplByCid / itemByTpl / optByItemVal，
     * 项标题 = 品牌归属地（立创筛选面重建时建了 91 个模板各一份）。
     */
    function brandOriginRuleMap(): array
    {
        static $map = null;
        if ($map === null) {
            $tplByCid = [];
            foreach (\think\facade\Db::name('goods_rule_tpl')->field('id,cid')->select() as $t) {
                $tplByCid[(int) $t['cid']] = (int) $t['id'];
            }
            $itemByTpl = [];
            foreach (\think\facade\Db::name('goods_rule_item')->where('title', '品牌归属地')->field('id,rule_tpl_id')->select() as $i) {
                $itemByTpl[(int) $i['rule_tpl_id']] = (int) $i['id'];
            }
            $optByItemVal = [];
            if ($itemByTpl) {
                foreach (\think\facade\Db::name('goods_rule_option')->whereIn('rule_item_id', array_values($itemByTpl))
                    ->field('id,rule_item_id,value')->select() as $o) {
                    $optByItemVal[(int) $o['rule_item_id'] . "\0" . $o['value']] = (int) $o['id'];
                }
            }
            $map = ['tplByCid' => $tplByCid, 'itemByTpl' => $itemByTpl, 'optByItemVal' => $optByItemVal];
        }
        return $map;
    }
}

if (!function_exists('goodsBrandOriginTarget')) {
    /**
     * 商品「品牌归属地」在规格勾选表里的落点，解析不出返回 null。
     *
     * 真源是 `sp_goods.shudi`（后台编辑器的「品牌属地」下拉，1/2/3 = 进口品牌/国产品牌/台产品牌），
     * 而分类页面板只统计「该商品分类模板链上的」规格项——所以必须落到商品自己分类的模板上，
     * 挂到别的分类模板上会统计不到。分类模板里没有这个项（或没有该值的选项）时返回 null：
     * 这类商品在这一维度上筛不出来（与「包装/方式」同样的边界）。
     */
    function goodsBrandOriginTarget(array $goods): ?array
    {
        $name = brandOriginNames()[(int) ($goods['shudi'] ?? 0)] ?? '';
        if ($name === '') {
            return null;
        }
        $m = brandOriginRuleMap();
        foreach ([(int) ($goods['cate_id'] ?? 0), (int) ($goods['cate_pid'] ?? 0)] as $cid) {
            if ($cid <= 0) {
                continue;
            }
            $tplId = $m['tplByCid'][$cid] ?? 0;
            $itemId = $tplId ? ($m['itemByTpl'][$tplId] ?? 0) : 0;
            $valId = $itemId ? ($m['optByItemVal'][$itemId . "\0" . $name] ?? 0) : 0;
            if ($valId) {
                return [
                    'item_id' => $itemId, 'tpl_id' => $tplId, 'category_id' => $cid,
                    'val_id' => $valId, 'val_name' => $name,
                ];
            }
        }
        return null;
    }
}

if (!function_exists('syncGoodsBrandOriginRule')) {
    /**
     * 把商品的 shudi 同步成一行「品牌归属地」规格勾选（镜像，供分类页筛选/计数）。
     * 保存商品时调用（dealOther 写 attrs 之后）；解析不出目标时清掉历史行。
     */
    function syncGoodsBrandOriginRule(int $goodsId): void
    {
        $goods = \think\facade\Db::name('goods')->where('id', $goodsId)
            ->field('id,cate_id,cate_pid,shudi')->find();
        if (!$goods) {
            return;
        }
        $itemIds = array_values(brandOriginRuleMap()['itemByTpl']);
        if (!$itemIds) {
            return;
        }
        $target = goodsBrandOriginTarget($goods);
        if (!$target) {
            \think\facade\Db::name('goods_rule_selected')->where('goods_id', $goodsId)
                ->whereIn('item_id', $itemIds)->delete();
            return;
        }
        $existing = \think\facade\Db::name('goods_rule_selected')->where('goods_id', $goodsId)
            ->where('item_id', $target['item_id'])->find();
        $row = [
            'val_id' => $target['val_id'], 'val_name' => $target['val_name'],
            'tpl_id' => $target['tpl_id'], 'category_id' => $target['category_id'],
        ];
        if ($existing) {
            \think\facade\Db::name('goods_rule_selected')->where('id', $existing['id'])->update($row);
        } else {
            \think\facade\Db::name('goods_rule_selected')->insert(
                array_merge($row, ['goods_id' => $goodsId, 'item_id' => $target['item_id']])
            );
        }
        // 同一商品挂在别的模板「品牌归属地」项上的老行清掉，避免同一项两行
        \think\facade\Db::name('goods_rule_selected')->where('goods_id', $goodsId)
            ->whereIn('item_id', $itemIds)->where('item_id', '<>', $target['item_id'])->delete();
    }
}

if (!function_exists('posterFolderName')) {
    /**
     * posterFolderName：把期刊名清洗成可做目录名的字符串
     * 用途：期刊海报按「期刊名称」分目录存放（public/storage/new_poster/<期刊名>/）
     * 规则：去掉路径分隔符与 Windows 非法字符、压空格、去首尾点号；空名兜底「未命名期刊_<id>」，最长 60 字
     */
    function posterFolderName(string $name, int $id = 0): string
    {
        // 去首尾空白，避免目录名带空格
        $name = trim($name);
        // 去掉会破坏路径的字符（含路径分隔符与空字节）
        $name = str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|', "\0"], '', $name);
        // 连续空白压成一个空格，方便在 FTP/宝塔里看
        $name = preg_replace('/\s+/u', ' ', $name);
        // 去掉首尾的点与空白（Windows 不允许目录名以点结尾）
        $name = trim($name, " .\t\n\r");
        // 名称为空（或全是非法字符）时用 id 兜底，保证目录唯一可辨
        if ($name === '') {
            $name = '未命名期刊' . ($id > 0 ? '_' . $id : '');
        }
        // 目录名过长在部分文件系统/面板上会有问题，截到 60 字
        if (mb_strlen($name) > 60) {
            $name = mb_substr($name, 0, 60);
        }

        return $name;
    }
}

if (!function_exists('ensurePosterDir')) {
    /**
     * ensurePosterDir：确保某本期刊的海报目录存在，返回目录名
     * 调用方：期刊新增/编辑保存后、海报上传接口（上传前先建目录）
     */
    function ensurePosterDir(string $name, int $id = 0): string
    {
        // 先算目录名
        $folder = posterFolderName($name, $id);
        // 绝对路径：public/storage/new_poster/<目录名>
        $dir = app()->getRootPath() . 'public' . DS . 'storage' . DS . 'new_poster' . DS . $folder;
        // 不存在就建，并发时 mkdir 失败也无所谓（另一方已建）
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $folder;
    }
}
