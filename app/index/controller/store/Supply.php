<?php

use app\index\controller\Base;
namespace app\index\controller\store;

use app\index\validate\SupplyValidate;
use app\common\model\goods\GoodsCate;
use app\common\model\seller\Seller;
use app\common\model\system\SetCity;
use app\common\model\system\Supply as SupplyModel;
use app\common\model\user\User;
use app\common\service\SupplyService;
use app\common\service\TempService;
use Exception;
use think\exception\ValidateException;
use think\facade\Cache;
use think\facade\Db;
use think\facade\Log;
use think\facade\View;
use think\Request;

class Supply extends Base
{
    /**
     * 供应页面首页
     */
    public function index(SupplyService $supplyService)
    {
        $param = input('param.');

        // 获取基础数据
        $res = $supplyService->getList($param, 0);

        // 获取分类数据
        $cate = $supplyService->getCateView();

        $uid = session('home_user_id');

        // 获取一级分类
        $parentCategories = GoodsCate::where('pid', 0)
            ->where('status', 1)
            ->order('sort asc')
            ->select();

        // 获取城市列表
        $city = SetCity::where('pid', 0)->select();

        View::assign([
            'clist' => $res['data']['clist'],
            'plist' => $res['data']['plist'],
            'list' => $res['data']['list'],
            'cinfo' => $res['data']['cinfo'] ?? '',
            'pages' => $res['data']['pages'],
            'result' => $res['data']['result'],
            'gg1' => $res['data']['gg1'],
            'gg2' => $res['data']['gg2'],
            'uid' => $uid,
            'parentCategories' => $parentCategories,
            'scate' => $cate['slist'],
            'pcate' => $cate['plist'],
            'city' => $city
        ]);

        return View::fetch();
    }



    /**
     * 获取新闻公告
     */
    public function getNews(SupplyService $supplyService)
    {
        return $supplyService->getNews();

    }

    /**
     * 高级搜索接口
     */
    public function search()
    {
        $param = input('param.');


        try {
            $supplyService = new SupplyService();
            $result = $supplyService->advancedSearch($param);

            return json([
                'code' => 1,
                'data' => $result,
                'msg' => '搜索成功'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '搜索失败: ' . $e->getMessage()
            ]);
        }
    }


    /**
     * 产品对比接口
     */
    public function compareProducts(SupplyService $supplyService)
    {
        $productIds = input('post.product_ids/a', []);

       return  $supplyService->compareProducts($productIds);

    }




    /**
     * 生成对比分析
     */
    private function generateComparisonAnalysis($products)
    {
        $priceAnalysis = $this->analyzePrices($products);
        $supplierAnalysis = $this->analyzeSuppliers($products);

        return [
            'price_analysis' => $priceAnalysis,
            'supplier_analysis' => $supplierAnalysis,
            'recommendations' => $this->generateRecommendations($products),
            'summary' => $this->generateComparisonSummary($products)
        ];
    }

    /**
     * 价格分析
     */
    private function analyzePrices($products)
    {
        $prices = array_column($products, 'price');
        $numericPrices = array_map(function ($price) {
            $priceStr = preg_replace('/[^0-9.]/', '', $price);
            return floatval($priceStr);
        }, $prices);

        $validPrices = array_filter($numericPrices, function ($price) {
            return $price > 0;
        });

        if (empty($validPrices)) {
            return [
                'min_price' => 0,
                'max_price' => 0,
                'avg_price' => 0,
                'price_range' => 0,
                'best_value' => -1
            ];
        }

        $minPrice = min($validPrices);
        $maxPrice = max($validPrices);
        $avgPrice = array_sum($validPrices) / count($validPrices);

        return [
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'avg_price' => round($avgPrice, 2),
            'price_range' => $minPrice > 0 ? round(($maxPrice - $minPrice) / $minPrice * 100, 1) : 0,
            'best_value' => array_search($minPrice, $validPrices)
        ];
    }

    /**
     * 供应商分析
     */
    private function analyzeSuppliers($products)
    {
        $supplierIds = array_unique(array_column(array_column($products, 'supplier'), 'id'));

        return [
            'supplier_count' => count($supplierIds),
            'unique_suppliers' => $supplierIds
        ];
    }

    /**
     * 生成推荐
     */
    private function generateRecommendations($products)
    {
        if (empty($products)) {
            return '暂无推荐';
        }

        $priceAnalysis = $this->analyzePrices($products);

        if ($priceAnalysis['best_value'] >= 0) {
            $bestProduct = $products[$priceAnalysis['best_value']];
            return "推荐选择 {$bestProduct['title']}，价格最具竞争力（¥{$priceAnalysis['min_price']}）";
        }

        return '根据您的需求选择合适的供应商';
    }



    /**
     * 采购需求分析工具
     */
    public function analyzeProcurement()
    {
        $param = input('post.');

//        $validate = validate('Supply');
////        if (!$validate->scene('analyze')->check($param)) {
////            return json(['code' => 0, 'msg' => $validate->getError()]);
////        }

        try {
            $budget = floatval($param['budget']);
            $quantity = intval($param['quantity']);
            $productType = $param['product_type'];

            // 分析逻辑
            $analysis = $this->performProcurementAnalysis($budget, $quantity, $productType);

          
            return json([
                'code' => 1,
                'data' => $analysis,
                'msg' => '分析完成'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '分析失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 执行采购分析
     */
    private function performProcurementAnalysis($budget, $quantity, $productType)
    {
        $avgPrice = $budget / $quantity;

        // 获取市场平均价格
        $marketAvgPrice = $this->getMarketAveragePrice($productType);

        // 获取供应商推荐
        $recommendedSuppliers = $this->getRecommendedSuppliers($productType, $avgPrice, $quantity);

        // 生成建议
        $suggestions = $this->generateProcurementSuggestions($budget, $quantity, $avgPrice, $marketAvgPrice);

        // 计算预计节省
        $estimatedSavings = $this->calculateEstimatedSavings($avgPrice, $marketAvgPrice, $quantity);

        return [
            'budget' => $budget,
            'quantity' => $quantity,
            'avg_price' => round($avgPrice, 2),
            'market_avg_price' => round($marketAvgPrice, 2),
            'price_comparison' => round(($avgPrice - $marketAvgPrice) / $marketAvgPrice * 100, 1),
            'recommended_suppliers' => $recommendedSuppliers,
            'suggestions' => $suggestions,
            'estimated_savings' => round($estimatedSavings, 2),
            'procurement_strategy' => $this->determineProcurementStrategy($budget, $quantity, $avgPrice)
        ];
    }
    /**
 * 获取市场平均价格
 */
private function getMarketAveragePrice($productType)
{
    try {
        // 尝试从数据库中获取市场平均价格
        $price = Db::name('supply')
            ->where('cate_id', $productType)
            ->where('status', 1)
            ->where('price', '>', 0)
            ->avg('price');

        if ($price) {
            return floatval($price);
        }

        // 如果数据库中没有数据，使用类别预设价格
        $defaultPrices = [
            // 这里可以根据您的分类ID设置默认价格
            1 => 1.5,   // 半导体
            2 => 0.5,   // 被动元件
            3 => 2.0,   // 连接器
            4 => 10.0,  // IC芯片
            5 => 15.0,  // MCU
            // 添加更多分类...
        ];

        return $defaultPrices[$productType] ?? 1.0; // 默认1元
    } catch (Exception $e) {
        return 1.0; // 出错时返回默认价格
    }
}

/**
 * 获取推荐供应商
 */
private function getRecommendedSuppliers($productType, $targetPrice, $quantity)
{
    try {
        // 查找符合条件的供应商
        $suppliers = Db::name('supply')
            ->alias('s')
            ->field([
                's.id',
                's.title as product_name',
                's.price',
                's.num as stock',
                's.sku as model',
                's.brand',
                'sel.name as supplier_name',
                'sel.level',
                'sel.score as rating',
                // 计算价格匹配度
                'ABS(s.price - ' . $targetPrice . ') / ' . $targetPrice . ' * 100 as price_diff_percent'
            ])
            ->leftJoin('seller sel', 's.seller_id = sel.id')
            ->where('s.cate_id', $productType)
            ->where('s.status', 1)
            ->where('s.price', '>', 0)
            ->where('s.num', '>=', $quantity) // 库存充足
            ->where('sel.status', 1)
            ->order('price_diff_percent ASC, sel.score DESC')
            ->limit(5)
            ->select();

        if ($suppliers) {
            foreach ($suppliers as &$supplier) {
                // 计算推荐指数
                $supplier['recommendation_score'] = $this->calculateRecommendationScore($supplier);
                
                // 价格竞争力评价
                $supplier['price_competitiveness'] = $this->getPriceCompetitiveness(
                    $supplier['price'], 
                    $targetPrice
                );
                
                // 添加供应商标签
                $supplier['tags'] = $this->getSupplierTags($supplier);
            }
            return $suppliers;
        }

        // 如果没有找到，返回一些通用建议
        return $this->getFallbackSuppliers($productType);
    } catch (Exception $e) {
        return $this->getMockSuppliers($productType);
    }
}

/**
 * 计算推荐指数
 */
private function calculateRecommendationScore($supplier)
{
    $score = 70; // 基础分
    
    // 价格优势加分 (价格差异越小，分数越高)
    $priceDiff = $supplier['price_diff_percent'] ?? 0;
    if ($priceDiff < 5) $score += 20;
    elseif ($priceDiff < 10) $score += 15;
    elseif ($priceDiff < 20) $score += 10;
    elseif ($priceDiff < 30) $score += 5;
    
    // 供应商等级加分
    $level = $supplier['level'] ?? 'normal';
    if ($level === 'vip') $score += 15;
    elseif ($level === 'gold') $score += 10;
    elseif ($level === 'silver') $score += 5;
    
    // 评分加分
    $rating = $supplier['rating'] ?? 0;
    if ($rating >= 4.8) $score += 10;
    elseif ($rating >= 4.5) $score += 7;
    elseif ($rating >= 4.0) $score += 5;
    
    return min(100, $score);
}

/**
 * 获取价格竞争力评价
 */
private function getPriceCompetitiveness($price, $targetPrice)
{
    $diffPercent = abs($price - $targetPrice) / $targetPrice * 100;
    
    if ($diffPercent < 5) return '极具竞争力';
    if ($diffPercent < 10) return '竞争力强';
    if ($diffPercent < 20) return '竞争力一般';
    if ($diffPercent < 30) return '竞争力较弱';
    return '竞争力不足';
}

/**
 * 获取供应商标签
 */
private function getSupplierTags($supplier)
{
    $tags = [];
    
    if (($supplier['rating'] ?? 0) >= 4.8) {
        $tags[] = '高评分';
    }
    
    if (($supplier['level'] ?? '') === 'vip') {
        $tags[] = '金牌供应商';
    }
    
    if (($supplier['stock'] ?? 0) > 1000) {
        $tags[] = '现货充足';
    }
    
    if (($supplier['price_diff_percent'] ?? 100) < 10) {
        $tags[] = '价格优势';
    }
    
    return $tags;
}

/**
 * 获取备用供应商建议
 */
private function getFallbackSuppliers($productType)
{
    $categoryName = Db::name('goods_cate')
        ->where('id', $productType)
        ->value('name') ?? '该品类';
    
    return [[
        'note' => "未找到完全匹配的供应商，建议：",
        'suggestions' => [
            "扩大搜索范围，考虑{$categoryName}相关品类",
            "调整采购预算或数量要求",
            "联系平台客服获取定制化推荐"
        ]
    ]];
}

/**
 * 生成采购建议
 */
private function generateProcurementSuggestions($budget, $quantity, $avgPrice, $marketAvgPrice)
{
    $suggestions = [];
    $priceDiffPercent = (($avgPrice - $marketAvgPrice) / $marketAvgPrice) * 100;
    
    // 价格对比建议
    if ($priceDiffPercent > 20) {
        $suggestions[] = "您的预算单价较市场均价高" . round($priceDiffPercent, 1) . "%，建议：";
        $suggestions[] = "1. 调整采购数量或预算分配";
        $suggestions[] = "2. 寻找替代品牌或型号";
        $suggestions[] = "3. 考虑分批次采购以降低风险";
    } elseif ($priceDiffPercent < -10) {
        $suggestions[] = "您的预算单价较市场均价低" . round(abs($priceDiffPercent), 1) . "%，可能影响：";
        $suggestions[] = "1. 产品质量或供应商等级";
        $suggestions[] = "2. 建议适当提高预算获取更优质产品";
    } else {
        $suggestions[] = "预算价格与市场均价基本匹配，是合理的采购方案";
    }
    
    // 批量采购建议
    if ($quantity > 1000) {
        $suggestions[] = "大宗采购建议：";
        $suggestions[] = "1. 与供应商协商批量折扣";
        $suggestions[] = "2. 考虑分期付款或账期支持";
        $suggestions[] = "3. 要求供应商提供样品测试";
    } elseif ($quantity < 100) {
        $suggestions[] = "小批量采购建议：";
        $suggestions[] = "1. 选择支持小批量订货的供应商";
        $suggestions[] = "2. 考虑与其他采购需求合并以降低成本";
        $suggestions[] = "3. 关注供应商的最小起订量要求";
    }
    
    // 预算分配建议
    $totalValue = $avgPrice * $quantity;
    if ($totalValue > $budget * 1.1) {
        $suggestions[] = "注意：当前方案总价超出预算，建议重新规划";
    } elseif ($totalValue < $budget * 0.9) {
        $suggestions[] = "当前预算有富余，可考虑：";
        $suggestions[] = "1. 升级产品规格或品牌";
        $suggestions[] = "2. 增加采购数量获取更优单价";
        $suggestions[] = "3. 采购配套产品或配件";
    }
    
    return $suggestions;
}

/**
 * 计算预计节省
 */
private function calculateEstimatedSavings($avgPrice, $marketAvgPrice, $quantity)
{
    if ($avgPrice <= $marketAvgPrice) {
        // 比市场均价低，计算节省
        $savings = ($marketAvgPrice - $avgPrice) * $quantity;
        return $savings;
    } else {
        // 比市场均价高，计算额外成本（负值）
        $extraCost = ($avgPrice - $marketAvgPrice) * $quantity;
        return -$extraCost;
    }
}

/**
 * 确定采购策略
 */
private function determineProcurementStrategy($budget, $quantity, $avgPrice)
{
    $strategy = '';
    
    // 基于预算的决策
    if ($budget > 100000) {
        $strategy = "大宗采购策略";
    } elseif ($budget > 10000) {
        $strategy = "中型采购策略";
    } else {
        $strategy = "小批量采购策略";
    }
    
    // 基于数量的决策
    if ($quantity > 5000) {
        $strategy .= " | 批量采购，重点关注价格谈判和长期合作";
    } elseif ($quantity > 1000) {
        $strategy .= " | 中等批量，平衡价格和质量";
    } else {
        $strategy .= " | 小批量，优先考虑供应商可靠性和灵活性";
    }
    
    // 基于单价的决策
    if ($avgPrice > 100) {
        $strategy .= " | 高价值产品，建议严格质量控制";
    } elseif ($avgPrice > 10) {
        $strategy .= " | 中等价值，平衡成本和质量";
    } else {
        $strategy .= " | 低价值产品，重点关注供应稳定性";
    }
    
    // 添加时间建议
    $totalValue = $avgPrice * $quantity;
    if ($totalValue > 50000) {
        $strategy .= " | 建议分阶段采购以降低风险";
    }
    
    return $strategy;
}

/**
 * 获取模拟供应商数据
 */
private function getMockSuppliers($productType)
{
    $categoryName = Db::name('goods_cate')
        ->where('id', $productType)
        ->value('name') ?? '电子元器件';
    
    return [
        [
            'product_name' => "优质{$categoryName}样品",
            'price' => round(rand(5, 100) / 10, 2),
            'supplier_name' => '示例供应商A',
            'level' => 'vip',
            'rating' => 4.8,
            'stock' => 1000,
            'recommendation_score' => 90,
            'price_competitiveness' => '竞争力强',
            'tags' => ['金牌供应商', '现货充足', '高评分'],
            'note' => '推荐优先联系'
        ],
        [
            'product_name' => "标准{$categoryName}",
            'price' => round(rand(3, 80) / 10, 2),
            'supplier_name' => '示例供应商B',
            'level' => 'gold',
            'rating' => 4.5,
            'stock' => 500,
            'recommendation_score' => 85,
            'price_competitiveness' => '竞争力一般',
            'tags' => ['价格优势', '现货充足'],
            'note' => '性价比选择'
        ]
    ];
}

    /**
     * 批量议价接口
     */
    public function bulkNegotiation()
    {
        $param = input('post.');

        $validate = validate('Supply');
        if (!$validate->scene('negotiation')->check($param)) {
            return json(['code' => 0, 'msg' => $validate->getError()]);
        }

        try {
            $userId = session('home_user_id');
            if (!$userId) {
                return json(['code' => 0, 'msg' => '请先登录']);
            }

            $productIds = $param['product_ids'] ?? [];
            $targetPrice = floatval($param['target_price']);
            $quantity = intval($param['quantity']);
            $negotiationType = $param['negotiation_type'];

            // 创建议价请求
            $negotiationId = $this->createBulkNegotiation([
                'user_id' => $userId,
                'product_ids' => $productIds,
                'target_price' => $targetPrice,
                'quantity' => $quantity,
                'negotiation_type' => $negotiationType,
                'remarks' => $param['remarks'] ?? ''
            ]);

            // 发送通知给供应商
            $this->notifySuppliers($productIds, $negotiationId);

            return json([
                'code' => 1,
                'data' => [
                    'negotiation_id' => $negotiationId,
                    'status' => 'pending',
                    'estimated_response' => '24小时内'
                ],
                'msg' => '批量议价请求已发送'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '议价请求失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 创建议价记录
     */
    private function createBulkNegotiation($data)
    {
        $negotiationId = Db::name('bulk_negotiation')->insertGetId([
            'user_id' => $data['user_id'],
            'product_ids' => json_encode($data['product_ids']),
            'target_price' => $data['target_price'],
            'quantity' => $data['quantity'],
            'negotiation_type' => $data['negotiation_type'],
            'remarks' => $data['remarks'] ?? '',
            'status' => 'pending',
            'create_time' => date('Y-m-d H:i:s'),
            'update_time' => date('Y-m-d H:i:s')
        ]);

        // 为每个产品创建议价记录
        foreach ($data['product_ids'] as $productId) {
            Db::name('negotiation_item')->insert([
                'negotiation_id' => $negotiationId,
                'product_id' => $productId,
                'status' => 'pending'
            ]);
        }

        return $negotiationId;
    }

    /**
     * 获取价格趋势数据
     */
    public function getPriceTrend()
    {
        $param = input('get.');

        try {
            $productId = $param['product_id'] ?? 0;
            $period = $param['period'] ?? '30d';

            if ($productId > 0) {
                $trendData = $this->getProductPriceTrend($productId, $period);
            } else {
                $categoryId = $param['category_id'] ?? 0;
                $trendData = $this->getCategoryPriceTrend($categoryId, $period);
            }

            // 生成分析洞察
            $insights = $this->generatePriceInsights($trendData);

            return json([
                'code' => 1,
                'data' => [
                    'trend' => $trendData,
                    'insights' => $insights,
                    'recommendations' => $this->getPriceRecommendations($trendData)
                ],
                'msg' => '价格趋势数据获取成功'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '获取价格趋势失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 获取产品价格趋势
     */
    private function getProductPriceTrend($productId, $period)
    {
        $timeRange = $this->getTimeRange($period);

        $trendData = Db::name('price_history')
            ->where('product_id', $productId)
            ->whereTime('record_date', $timeRange)
            ->order('record_date ASC')
            ->select();

        if (empty($trendData)) {
            // 生成模拟数据
            return $this->generateMockPriceTrend($period);
        }

        return $trendData;
    }

    /**
     * 获取时间范围
     */
    private function getTimeRange($period)
    {
        switch ($period) {
            case 'week':
                return ['-7 days', 'now'];
            case 'month':
                return ['-1 month', 'now'];
            case 'quarter':
                return ['-3 months', 'now'];
            case 'year':
                return ['-1 year', 'now'];
            default:
                return ['-1 month', 'now'];
        }
    }

    private function generateMockPriceTrend($period)
    {
        $days = $period === '7d' ? 7 : ($period === '30d' ? 30 : ($period === '90d' ? 90 : 180));
        $data = [];
        $basePrice = 1.00;

        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $change = (rand(-30, 30) / 1000); // -3% 到 +3%
            $basePrice *= (1 + $change);

            $data[] = [
                'record_date' => $date,
                'price' => round($basePrice, 2),
                'change' => round($change * 100, 2)
            ];
        }

        return array_reverse($data);
    }

    /**
     * 样品申请接口
     */
    public function applySample()
    {
        $param = input('post.');

        $validate = validate('Supply');
        if (!$validate->scene('sample')->check($param)) {
            return json(['code' => 0, 'msg' => $validate->getError()]);
        }

        try {
            $userId = session('home_user_id');
            if (!$userId) {
                return json(['code' => 0, 'msg' => '请先登录']);
            }

            $applicationId = Db::name('sample_application')->insertGetId([
                'user_id' => $userId,
                'product_id' => $param['product_id'],
                'supplier_id' => $param['supplier_id'],
                'quantity' => $param['quantity'],
                'purpose' => $param['purpose'],
                'contact_info' => $param['contact_info'],
                'status' => 'pending',
                'create_time' => date('Y-m-d H:i:s'),
                'update_time' => date('Y-m-d H:i:s')
            ]);

            // 发送通知
            $this->sendSampleApplicationNotification($param['supplier_id'], $applicationId);

            return json([
                'code' => 1,
                'data' => [
                    'application_id' => $applicationId,
                    'tracking_number' => 'SMP' . str_pad($applicationId, 8, '0', STR_PAD_LEFT),
                    'estimated_response' => '24小时内'
                ],
                'msg' => '样品申请已提交'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '样品申请失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 获取品类供应热度榜 - 公开方法
     */
    public function getCategoryHotRank()
    {
        $period = input('get.period', 'month');

        try {
            $categories = $this->getHotCategories($period);

            return json([
                'code' => 1,
                'data' => $categories,
                'msg' => '获取成功'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'data' => $this->getMockHotCategories(),
                'msg' => '获取失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 获取热门品类数据
     */
    public function getHotCategories($period = 'month')
    {

        //   try {

        $cacheKey = 'hot_categories_' . $period . '_' . date('Ymd');
        $categories = Cache::get($cacheKey);

        //  if (!$categories) {
        if (1) {
            // 使用 whereTime 的正确方式
            $categories = Db::name('goods_cate')->alias('c')
                ->field([
                    'c.id',
                    'c.name',
                    'c.pid',
                    'COUNT(DISTINCT s.seller_id) as supplier_count',
                    'COUNT(DISTINCT o.id) as transaction_count',
                    'IFNULL(SUM(o.order_price), 0) as total_amount',
                ])
                // 处理空值和无效JSON
                ->leftJoin('supply s', "s.cid IS NOT NULL 
        AND s.cid != '' 
        AND s.cid != '[]' 
        AND JSON_VALID(s.cid) = 1 
        AND JSON_CONTAINS(s.cid, CAST(c.id AS JSON), '$') = 1 
        AND s.status = 1")
                ->leftJoin('order o', "o.seller_id = s.seller_id AND o.ctype = 1  ")
                ->where('c.status', 1)
                ->group('c.id')
                ->order('total_amount DESC, transaction_count DESC')
                ->limit(5)
                ->select();


//            "id": 2,
//            "name": "被动元件",
//            "supplier_count": 189,
//            "transaction_count": 890,
//            "heat": 75,
//            "growth": 8.3,
//            "trend": "up"

            // 计算热度分数和增长率
            foreach ($categories as &$category) {
                $previousData = $this->getCategoryPreviousData($category['id'], $period);

                $category['heat'] = $this->calculateCategoryHeat($category);
                $category['growth'] = $this->calculateGrowthRate($category, $previousData);
                $category['trend'] = $category['growth'] > 0 ? 'up' : ($category['growth'] < 0 ? 'down' : 'stable');
            }

            Cache::set($cacheKey, $categories, 1800); // 缓存30分钟
        }

        return $categories;
//
//        } catch (\Exception $e) {
//            // 记录错误日志
//            \think\facade\Log::error('获取热门品类数据失败: ' . $e->getMessage());
//            return $this->getMockHotCategories();
//        }
    }

    /**
     * ==================== 辅助方法 ====================
     */

    /**
     * 获取品类历史数据
     */
    private function getCategoryPreviousData($categoryId, $period)
    {
        // 简化的实现，实际应从数据库获取
        return [
            'total_amount' => rand(50000, 200000)
        ];
    }

    /**
     * 计算品类热度
     */
    private function calculateCategoryHeat($categoryData)
    {
        $heat = 0;

        // 供应商数量权重
        $heat += min(30, ($categoryData['supplier_count'] ?? 0) / 10);

        // 交易数量权重
        $heat += min(40, ($categoryData['transaction_count'] ?? 0) / 10);

        // 交易额权重
        $heat += min(20, ($categoryData['total_amount'] ?? 0) / 50000);

        // 浏览量权重
        $heat += min(10, ($categoryData['view_count'] ?? 0) / 100);

        return min(100, $heat);
    }

    /**
     * 计算增长率
     */
    private function calculateGrowthRate($currentData, $previousData)
    {
        if (empty($previousData) || ($previousData['total_amount'] ?? 0) == 0) {
            return 0;
        }

        $currentAmount = $currentData['total_amount'] ?? 0;
        $previousAmount = $previousData['total_amount'] ?? 0;

        $growth = (($currentAmount - $previousAmount) / $previousAmount) * 100;

        return round($growth, 1);
    }

    /**
     * 获取供应商风险评估
     */
    public function getRiskAssessment($supplierId)
    {
        try {
            $assessment = $this->getSupplierRiskAssessment($supplierId);

            return json([
                'code' => 1,
                'data' => $assessment,
                'msg' => '获取成功'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '获取失败: ' . $e->getMessage()
            ]);
        }
    }


    /**
     * 获取供应商排行榜数据
     */
    public function getSupplierRanking(SupplyService $supplyService)
    {
        return $supplyService->getSupplierRanking();
    }

    /**
     * 社区帖子列表
     */
    public function getCommunityPosts(SupplyService $supplyService )
    {
        return $supplyService->getCommunityPosts(input('param.'));

    }

    /**
     * 发布社区帖子
     */
    public function createCommunityPost(SupplyService $supplyService)
    {

        if (request()->isAjax()) {
            return $supplyService->createCommunityPost(input('param.'));
        }
    }

    /**
     * 协作看板数据
     */
    public function getCollaborationBoard()
    {
        $userId = session('home_user_id');

        if (!$userId) {
            return json(['code' => 0, 'msg' => '请先登录']);
        }

        try {
            $boardData = [
                '待报价' => $this->getPendingQuotes($userId),
                '报价中' => $this->getQuotingProjects($userId),
                '已成交' => $this->getCompletedProjects($userId),
                '待跟进' => $this->getFollowUpProjects($userId)
            ];

            return json([
                'code' => 1,
                'data' => $boardData,
                'msg' => '获取成功'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '获取失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 获取通知消息
     */
    public function getNotifications(SupplyService $supplyService)
    {
        return  $supplyService->getNotifications();

    }



    /**
     * 获取帖子详情
     */
    public function getPostDetail(SupplyService $supplyService)
    {
        $id = input('get.id/d', 0);
        return  $supplyService->getPostDetail($id);

    }

    /**
     * 提交回复
     */
    public function submitReply(SupplyService $supplyService)
    {
        $param = input('post.');
        return$supplyService->submitReply($param);

    }

    /**
     * 回复回复（楼中楼回复）
     */
    public function replyToReply(SupplyService $supplyService)
    {
        $param = input('post.');

        return $supplyService->replyToReply($param);

    }


    /**
     * 分类页面
     */
    public function cates(SupplyService $supplyService)
    {
        $param = input('param.');
        $res = $supplyService->getCateList($param, 0);
        $cate = $supplyService->getCateView();

        View::assign([
            'clist' => $res['data']['clist'],
            'list' => $res['data']['list'],
            'cinfo' => $res['data']['cinfo'] ?? '',
            'pages' => $res['data']['pages'],
            'tsupply' => $res['data']['tsupply'],
            'nsupply' => $res['data']['nsupply'],
            'scate' => $cate['slist'],
        ]);

        return View::fetch();
    }

    /**
     * 详情页面
     */
    public function info(SupplyService $supplyService)
    {
        $param = input('param.');
        $res = $supplyService->getInfoOne($param);

        View::assign([
            'info' => $res['data']['info'],
            'lists' => $res['data']['lists'],
            'sinfo' => $res['data']['sinfo'],
            'slist' => $res['data']['slist'],
            'uinfo' => $res['data']['uinfo'],
        ]);

        return View::fetch();
    }

    // 获取二级分类
    public function getSubCategories()
    {
        $parentId = input('parent_id/d', 0);
        $subCategories = GoodsCate::where('pid', $parentId)->select();

        if ($subCategories->isEmpty()) {
            return json(['code' => 0, 'msg' => '该分类下没有子分类']);
        }

        return json(['code' => 1, 'data' => $subCategories]);
    }


    // 处理表单提交
    public function fastCreate(Request $request)
    {
        $data = $request->post();

        // 验证数据
        $validate = $this->validate($data, [
            'title|需求标题' => 'require|max:100',
            'details|需求内容' => 'require',
            'parent_id|一级分类' => 'require|number',

            'mobile|手机号' => 'require|mobile'
        ]);

        if ($validate !== true) {
            return json(['code' => 0, 'msg' => $validate]);
        }

        // 检查分类是否存在
        $category = Category::get($data['category_id']);
        if (!$category || $category->pid != $data['parent_id']) {
            return json(['code' => 0, 'msg' => '分类选择错误']);
        }

        // 保存数据
        try {
            $demand = new  Purchase();
            $demand->save([
                'title' => $data['title'],
                'content' => $data['details'],
                'cate_id' => $data['category_id'],
                'tel' => $data['mobile'],
                'uid' => session('home_user_id') ?? 0,
                'status' => 0 // 待审核状态
            ]);

            return json(['code' => 1, 'msg' => '需求提交成功，等待审核']);
        } catch (\Exception $e) {
            return json(['code' => 0, 'msg' => '提交失败：' . $e->getMessage()]);
        }
    }

    /**
     * @param Request $request
     * @return \think\response\Json
     */
    public function messageApi(Request $request)
    {
        // Validate required fields
        $entityId = $request->post('entityId');
        $title2 = $request->post('title');
        $buyamount = $request->post('buyamount');
        $phone = $request->post('phone');

        if (empty($entityId) || empty($title2) || empty($buyamount) || empty($phone)) {
            return json(['success' => false, 'message' => '请填写所有必填字段']);
        }

        try {
            // Get the purchase information (assuming entityId is the purchase ID)
            $supply = \app\common\model\system\Supply::find($entityId);
            if (!$supply) {
                return json(['success' => false, 'message' => '信息不存在']);
            }

            // Prepare message content using template
            $temp = new TempService();
            $html = $temp->getHtml(6); // Assuming template ID 6 is for quotation requests
            $content = $html['content'];
            $title = $html['title'];

            // Get website configuration
            $siteName = getConfByType('base')['website_title'] ?? '网站';

            TempService::sendMessage($supply->uid, $content, [
                'product_name' => $title2,
                'href' => url('/index/supply/info/?id=' . $entityId), // Generate product link
                'tel' => $phone,
                'num' => $buyamount,
                'time' => date('Y-m-d H:i:s'),
                'site_name' => $siteName,
            ], $title);

            return json(['success' => true, 'message' => '询价请求已提交成功']);

        } catch (\Exception $e) {
            return json(['success' => false, 'message' => '系统错误: ' . $e->getMessage()]);
        }
    }

    public function submitConsult(Request $request)
    {
        // 验证必填字段
        $entityId = $request->post('entityId');
        $name = $request->post('name');
        $phone = $request->post('phone');
        $content = $request->post('message');


        // 基础验证
        if (empty($name) || empty($phone) || empty($content)) {
            return json(['success' => false, 'message' => '请填写所有必填字段']);
        }



        // 验证手机号格式
        if (!preg_match('/^1[3-9]\d{9}$/', $phone)) {
            return json(['success' => false, 'message' => '请输入有效的手机号码']);
        }

        $supply = \app\common\model\system\Supply::find($entityId);

        try {
            // 获取网站配置
            $siteName = getConfByType('base')['website_title'] ?? '网站';

            // 准备消息内容
            $temp = new TempService();
            $template = $temp->getHtml(7); // 假设模板ID 7 是用于留言咨询
            $messageContent = $template['content'];
            $title = $template['title'];



            TempService::sendMessage($supply->uid, $messageContent, [
                'name' => $name,
                'content' => $content,              // 咨询内容
                'href' => url('/index/supply/info/?id=' . $entityId), // Generate product link
                'tel' => $phone,                    // 电话号码
                'time' => date('Y-m-d H:i:s'),       // 发送时间
                'site_name' => $siteName,            // 网站名称
            ], $title);


            return json([
                'success' => true,
                'message' => '留言提交成功，我们会尽快与您联系！'
            ]);

        } catch (\Exception $e) {
            return json([
                'success' => false,
                'message' => '提交失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 快速询价接口
     */
    public function quickQuote()
    {
        $param = input('post.');

        $validate = validate('Supply');
        if (!$validate->scene('quote')->check($param)) {
            return json(['code' => 0, 'msg' => $validate->getError()]);
        }

        try {
            $userId = session('home_user_id');
            $productId = $param['product_id'];

            // 获取产品信息
            $product = SupplyModel::find($productId);
            if (!$product) {
                return json(['code' => 0, 'msg' => '产品不存在']);
            }

            // 创建询价记录
            $quoteId = Db::name('quote_request')->insertGetId([
                'user_id' => $userId ?: 0,
                'product_id' => $productId,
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

            // 发送通知给供应商
            $this->sendQuoteNotification($product->uid, $quoteId);

            // 记录用户行为
            if ($userId) {
                $this->recordUserAction($userId, 'quote_request', [
                    'product_id' => $productId,
                    'quote_id' => $quoteId
                ]);
            }

            return json([
                'code' => 1,
                'data' => [
                    'quote_id' => $quoteId,
                    'estimated_response' => '2小时内'
                ],
                'msg' => '询价请求已发送'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '询价失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 获取仪表板数据
     */
    public function dashboardData()
    {
        try {
            $today = date('Y-m-d');

            $data = [
                'totalTransactions' => [
                    'value' => Db::name('order')
                        ->where('status', 4) // 已完成订单
                        ->whereTime('create_time', 'today')
                        ->sum('total_amount') ?: 0,
                    'change' => $this->calculateDailyChange('order', 'total_amount')
                ],

                'activeSuppliers' => [
                    'value' => Db::name('supply')
                        ->where('status', 1)
                        ->whereTime('up_time', '>=', date('Y-m-d', strtotime('-30 days')))
                        ->group('uid')
                        ->count(),
                    'change' => $this->calculateMonthlyChange('supply')
                ],
                'pendingQuotes' => [
                    'value' => Db::name('quote_request')
                        ->where('status', 0) // 待处理
                        ->whereTime('create_time', 'today')
                        ->count(),
                    'change' => $this->calculateDailyChange('quote_request')
                ],
                'avgResponseTime' => [
                    'value' => Db::name('quote_response')
                        ->whereTime('response_time', 'today')
                        ->avg('TIMESTAMPDIFF(MINUTE, create_time, response_time)') ?: 30,
                    'change' => $this->calculateDailyChange('quote_response', 'response_time', true)
                ]
            ];


            return json([
                'code' => 1,
                'data' => $data,
                'msg' => '获取成功'
            ]);

        } catch (Exception $e) {

            return json([
                'code' => 1,
                'data' => [
                    'totalTransactions' => ['value' => 24500, 'change' => 12.5],
                    'activeSuppliers' => ['value' => 1248, 'change' => 3.2],
                    'pendingQuotes' => ['value' => 342, 'change' => -5.1],
                    'avgResponseTime' => ['value' => 28, 'change' => -15]
                ],
                'msg' => '获取失败'
            ]);
        }
    }

    /**
     * 计算每日变化率
     */
    private function calculateDailyChange($table, $field = 'id', $negativeIsGood = false)
    {
        try {
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));

            $todayCount = Db::name($table)
                ->whereTime('create_time', $today)
                ->sum($field) ?: 0;

            $yesterdayCount = Db::name($table)
                ->whereTime('create_time', $yesterday)
                ->sum($field) ?: 0;

            if ($yesterdayCount == 0) {
                return $todayCount > 0 ? 100 : 0;
            }

            $change = (($todayCount - $yesterdayCount) / $yesterdayCount) * 100;

            if ($negativeIsGood) {
                $change = -$change;
            }

            return round($change, 1);
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * 计算月度变化率
     */
    private function calculateMonthlyChange($table)
    {
        try {
            $thisMonth = date('Y-m');
            $lastMonth = date('Y-m', strtotime('-1 month'));

            $thisMonthCount = Db::name($table)
                ->whereTime('create_time', $thisMonth)
                ->count();

            $lastMonthCount = Db::name($table)
                ->whereTime('create_time', $lastMonth)
                ->count();

            if ($lastMonthCount == 0) {
                return $thisMonthCount > 0 ? 100 : 0;
            }

            $change = (($thisMonthCount - $lastMonthCount) / $lastMonthCount) * 100;
            return round($change, 1);
        } catch (Exception $e) {
            return 0;
        }
    }







    /**
     * 获取热门品类接口
     */
    public function categoryHotRank()
    {
        $period = input('get.period', 'month');

        try {
            $categories = $this->getHotCategories();
            return json([
                'code' => 1,
                'data' => $categories,
                'msg' => '获取成功'
            ]);
        } catch (Exception $e) {
            return json([
                'code' => 0,
                'data' => $this->getMockHotCategories(),
                'msg' => '获取失败'
            ]);
        }
    }

    /**
     * 获取个性化推荐接口
     */
    public function personalizedRecommendations()
    {
        $userId = input('get.user_id', 0);

        try {
            if ($userId > 0) {
                $recommendations = $this->getPersonalizedRecommendations($userId);
                return json([
                    'code' => 1,
                    'data' => $recommendations,
                    'msg' => '获取成功'
                ]);
            }

            return json([
                'code' => 0,
                'data' => [],
                'msg' => '用户未登录'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'data' => $this->getMockRecommendations(),
                'msg' => '获取失败'
            ]);
        }
    }

    /**
     * 获取个性化推荐数据
     */
    public function getPersonalizedRecommendations($userId)
    {
        try {
            $recommendations = [];

            // 基于浏览历史
            $browsingHistory = Db::name('browsing_history')
                ->where('user_id', $userId)
                ->order('view_time DESC')
                ->limit(10)
                ->select();

            if (!empty($browsingHistory)) {
                $productIds = array_column($browsingHistory, 'product_id');
                $recommendations['browsing'] = $this->getSimilarProducts($productIds);
            }

            // 基于采购历史
            $purchaseHistory = Db::name('order')
                ->where('user_id', $userId)
                ->where('status', 4)
                ->order('create_time DESC')
                ->limit(10)
                ->select();

            if (!empty($purchaseHistory)) {
                $recommendations['purchase'] = $this->getRelatedProducts($purchaseHistory);
            }

            // 基于相似用户
            $similarUsers = $this->getSimilarUsers($userId);
            if (!empty($similarUsers)) {
                $recommendations['similar'] = $this->getProductsFromSimilarUsers($similarUsers);
            }

            // 热门趋势
            $recommendations['hot'] = $this->getTrendingProducts();

            return $recommendations;

        } catch (Exception $e) {
            return $this->getMockRecommendations();
        }
    }

    /**
     * 获取相似产品
     */
    private function getSimilarProducts($productIds)
    {
        // 简化的实现
        return $this->getMockRecommendations()['browsing'];
    }

    /**
     * 获取相关产品
     */
    private function getRelatedProducts($purchaseHistory)
    {
        // 简化的实现
        return $this->getMockRecommendations()['purchase'];
    }

    /**
     * 获取相似用户
     */
    private function getSimilarUsers($userId)
    {
        // 简化的实现
        return [];
    }

    /**
     * 从相似用户获取产品
     */
    private function getProductsFromSimilarUsers($similarUsers)
    {
        // 简化的实现
        return [];
    }

    /**
     * 获取趋势产品
     */
    private function getTrendingProducts()
    {
        // 简化的实现
        return [];
    }

    /**
     * 计算变化百分比
     */
    private function calculateChange($metric, $currentPeriod, $previousPeriod, $negativeIsGood = false)
    {
        // 简化的实现
        $changes = [
            'totalTransactions' => ['today' => 2450000, 'yesterday' => 2200000],
            'activeSuppliers' => ['month' => 1248, 'last_month' => 1200],
            'pendingQuotes' => ['today' => 342, 'yesterday' => 360],
            'avgResponseTime' => ['today' => 28, 'yesterday' => 32]
        ];

        if (isset($changes[$metric][$currentPeriod]) && isset($changes[$metric][$previousPeriod])) {
            $current = $changes[$metric][$currentPeriod];
            $previous = $changes[$metric][$previousPeriod];

            if ($previous == 0) {
                return 0;
            }

            $change = (($current - $previous) / $previous) * 100;

            if ($negativeIsGood) {
                $change = -$change;
            }

            return round($change, 1);
        }

        return 0;
    }

    private function getMockDashboardData()
    {
        return [
            'totalTransactions' => ['value' => 2450000, 'change' => 12.5],
            'activeSuppliers' => ['value' => 1248, 'change' => 3.2],
            'pendingQuotes' => ['value' => 342, 'change' => -5.1],
            'avgResponseTime' => ['value' => 28, 'change' => -15]
        ];
    }


}