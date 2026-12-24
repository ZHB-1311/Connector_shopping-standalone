<?php
namespace app\admin\service;

use think\facade\Db;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

/**
 * 爬虫数据一键导入（后台商品管理「产品导入」弹窗 - 爬虫数据模式）
 *
 * 数据源：爬虫程序导出的 Excel（24 列表头，多 sheet 全部导入），**不限来源站点**
 *（立创/华秋/其他站点的爬虫数据都是同一套列结构），列映射见 HEADER_RULES。
 *
 * 三步预检（precheck，纯只读）：
 *  ① 商户：品牌 → sp_seller.name 归一化匹配；缺失品牌给出「缩写+本首字母段内最小空缺序号」的预填简码
 *  ② 分类：类目路径 → sp_cate_source_map（任意来源站点）→ 兜底叶子类目同名；缺失分类给出可新建建议
 *  ③ 参数规格：参数对（品牌/包装方式自动并入）逐对匹配该分类规格模板，列缺失的项/值
 *
 * 导入（import）按预检决定执行：
 *  1) 创建勾选的商户（复用 SellerService::addQSeller：name=品牌名、登录账号=简码、初始密码=简码+123）
 *  2) 创建勾选的分类（挂到路径一级分类下）并写入 sp_cate_source_map（source_site=crawler），下次直接命中
 *  3) 补录勾选的规格项/值（sort_order 从 1000 起，排在原有筛选面之后）
 *  4) 商品批量入库：price=梯度最大数量档原价，highest_price=其 ×0.95，listprice 留空（前台自动生成梯度）；
 *     attrs=品牌首项+参数+包装/方式；rsku=|商品编号|；seo 三项=商品描述；weight/sales/moq/bzs/bzdw 随行
 *  5) 规格勾选表 sp_goods_rule_selected 批量写入（配不上的参数只记日志，不失败）
 *  6) 图片（行数≤100 时同步下载，否则进队列）与 PDF（勾选才下）交后台队列
 *     runtime/crawler_import/<批次>/tasks.jsonl，由 database/maintenance/crawler_resource_worker.php 每分钟消化
 */
class CrawlerImportService
{
    // 内置品牌→商户映射（name 归一化匹配不到时的兜底；键做同样的归一化）
    const BRAND_SELLER_MAP = [
        'cax创都' => 1104,
        'xkb'     => 1540,
    ];

    // 包装方式（bzdw）标准化映射：规范值只用后台下拉框已有项（编带/吸塑盘/袋装/管装/盒装/箱装/捆/卷/本），不新增
    // 键为归一化后的原始写法（中英文），值为下拉框规范值；认不出的一律回退「编带」
    const BZDW_NORM_MAP = [
        // 编带（含英文卷装料常见写法；散装/裸装按运营口径也归编带）
        '编带' => '编带', '带装' => '编带', '编带装' => '编带',
        'reel' => '编带', 'tape' => '编带', 'tape & reel' => '编带', 'tape and reel' => '编带',
        't&r' => '编带', 'cut tape' => '编带', 'ammo' => '编带', 'ammopack' => '编带',
        '散装' => '编带', '裸装' => '编带', 'bulk' => '编带', 'loose' => '编带',
        // 吸塑盘
        '吸塑盘' => '吸塑盘', '吸塑' => '吸塑盘', '托盘' => '吸塑盘', '盘' => '吸塑盘',
        '盘装' => '吸塑盘', '圆盘' => '吸塑盘', 'tray' => '吸塑盘',
        // 袋装
        '袋' => '袋装', '袋装' => '袋装', '塑料袋' => '袋装', 'bag' => '袋装', 'pouch' => '袋装',
        // 管装
        '管' => '管装', '管装' => '管装', 'tube' => '管装', 'stick' => '管装',
        // 盒装
        '盒' => '盒装', '盒装' => '盒装', '纸盒' => '盒装', 'box' => '盒装', 'case' => '盒装',
        // 箱装
        '箱' => '箱装', '箱装' => '箱装',
        // 捆
        '捆' => '捆', '束' => '捆',
        // 卷
        '卷' => '卷', '卷装' => '卷', '卷盘' => '卷',
        // 本
        '本' => '本', '本装' => '本',
    ];

    // 包装类规格项关键字：不同分类模板对包装项叫法不同（包装方式/封装方式/包装单位…），匹配时在模板里按这些词找对应项
    const BZDW_ITEM_KEYWORDS = ['包装方式', '封装方式', '包装单位', '包装类型', '包装形式', '包装', '封装',
        '包裝方式', '封裝方式', '包裝', '封裝',
        'packaging', 'package type', 'packing', 'package', 'pack type', 'packagetypename'];

    // 图片同步下载的行数上限：小批量当场把图下好，运营立刻能看到；大批量一律走后台队列
    const INLINE_IMAGE_MAX_ROWS = 100;

    // 单个 Excel 的行数上限（防御异常文件）
    const MAX_ROWS_PER_FILE = 50000;

    /** 表头 → 字段识别规则（顺序敏感：越具体的放在越前面） */
    const HEADER_RULES = [
        ['cnum',         ['商品编号', '编号']],
        ['brand_url',    ['品牌网址']],
        ['brand_desc',   ['品牌简介']],
        ['company_logo', ['公司logo', 'logo']],
        ['company',      ['公司名称', '公司']],
        ['sku',          ['型号']],
        ['cate',         ['类目', '分类']],
        ['name',         ['商品描述', '描述']],
        ['stock',        ['库存']],
        ['sales',        ['近期销量', '销量']],
        ['moq',          ['最小起订', '起订']],
        ['bzdw',         ['包装方式', '包装单位', '包装类型', '包装形式', '外包装',
                          'packaging', 'package type', 'packing', 'package', 'pack type']],
        ['bzs',          ['包装规格', '包装数']],
        ['price',        ['单价']],
        ['ladder',       ['价格梯度', '梯度']],
        ['weight',       ['毛重', '重量']],
        ['img',          ['图片链接', '图片']],
        ['pdf',          ['pdf', '数据手册']],
        ['params',       ['参数']],
        ['brand',        ['品牌']],
    ];

    /** glmMax：非人工操作商品里最大的 HYC_ 数字后缀（没有返回 0） */
    private function glmMax(): int
    {
        $row = Db::query("SELECT MAX(CAST(SUBSTRING(glm, 5) AS UNSIGNED)) AS n FROM sp_goods WHERE (Product_Source <> 1 OR Product_Source IS NULL) AND glm REGEXP '^HYC_[0-9]{6,}$'");
        return (int) ($row[0]['n'] ?? 0);
    }

    /** formatGlm：数字后缀补零到 6 位，超过 6 位不截断 */
    private function formatGlm(int $n): string
    {
        return 'HYC_' . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
    }

    /* ==================================================================== 预检 ==== */

    /**
     * precheck：解析 Excel → 商户/分类/参数规格三张缺失清单（纯只读，不写任何数据）
     *
     * @return array{total_rows:int,sheet_count:int,brands:array,cates:array,specs:array}
     */
    public function precheck(string $filePath): array
    {
        $parsed = $this->parseExcel($filePath);
        $rows = $parsed['rows'];

        // —— 商户：唯一品牌清单 → 匹配 sp_seller —— //
        $brandRows = [];
        foreach ($rows as $r) {
            if ($r['brand'] !== '') {
                $brandRows[$r['brand']] = ($brandRows[$r['brand']] ?? 0) + 1;
            }
        }
        $sellerIndex = $this->sellerNameIndex();
        $usedNums = $this->usedCodeNumbers();
        $brandMatched = 0;
        $brandMissing = [];
        foreach (array_keys($brandRows) as $brand) {
            if ($this->matchSeller($brand, $sellerIndex) > 0) {
                $brandMatched++;
                continue;
            }
            $brandMissing[] = [
                'brand' => $brand,
                'rows'  => $brandRows[$brand],
                'abbr'  => $this->brandAbbr($brand),
                'code'  => '',   // 取号在下面统一做，保证同批递增
            ];
        }
        // 缺失品牌取号：每个首字母一条独立号段，段内从 1 找最小空缺（A1..A60 都在 → 新号就是 61）
        foreach ($brandMissing as $i => $m) {
            // 号段键 = 缩写首字母：A 开头的只在 A 段里取号，不受其它字母已占号影响
            $letter = mb_strtoupper(mb_substr($m['abbr'], 0, 1));
            // 在该首字母号段里找最小未占用号（有空缺先补空缺，没空缺就是段内最大号 + 1）
            $num = $this->nextFreeNumber($usedNums, $letter);
            // 简码 = 缩写 + 号，缩写原样保留（SHOUHAN → SH61）
            $code = $m['abbr'] . $num;
            // 立刻占号，保证同批两个 A 开头品牌拿到相邻的两个号，不会撞号
            $usedNums[$letter][$num] = true;
            // 回填给前端表格展示（表格里还能人工改）
            $m['code'] = $code;
            $brandMissing[$i] = $m;
        }

        // —— 分类：唯一类目路径 → 映射表（任意站点）/ 同名匹配 —— //
        $cateRows = [];
        foreach ($rows as $r) {
            if ($r['cate'] !== '') {
                $cateRows[$r['cate']] = ($cateRows[$r['cate']] ?? 0) + 1;
            }
        }
        $cateIndex = $this->cateIndex();
        $mapIndex = $this->cateMapIndex();
        $cateMatched = [];
        $cateMissing = [];
        foreach (array_keys($cateRows) as $path) {
            $hit = $this->matchCate($path, $cateIndex, $mapIndex);
            if (!empty($hit['cate_id'])) {
                $cateMatched[] = ['path' => $path, 'rows' => $cateRows[$path]] + $hit;
                continue;
            }
            $cateMissing[] = [
                'path'        => $path,
                'rows'        => $cateRows[$path],
                'leaf'        => $hit['leaf'],
                'parent_name' => $hit['parent_name'],
                'parent_id'   => $hit['parent_id'],   // null = 连一级分类都找不到，只能人工先建
            ];
        }

        // —— 参数规格：逐对匹配分类规格模板（品牌/包装方式并入一起算） —— //
        $pairsByCate = $this->pairsByCate($rows, $cateIndex, $mapIndex);
        $specDict = $this->buildSpecDict(array_keys($pairsByCate));
        $specResult = [];
        foreach ($pairsByCate as $cateId => $pairs) {
            $missItems = [];    // 整项不存在：title => [样例值…]
            $missValues = [];   // 项存在值不存在：title => [值…]
            $matched = 0;
            foreach ($pairs as $pair) {
                if ($this->matchSpecPair($pair, $specDict['tpls'][$cateId] ?? [], $specDict)) {
                    $matched++;
                    continue;
                }
                if (!$this->specItemExists($pair['item'], $specDict['tpls'][$cateId] ?? [], $specDict)) {
                    $missItems[$pair['item']][] = $pair['value'];
                } else {
                    $missValues[$pair['item']][] = $pair['value'];
                }
            }
            $specResult[] = [
                'cate_id'   => (int) $cateId,
                'cate_name' => $this->cateNameById((int) $cateId),
                'total'     => count($pairs),
                'matched'   => $matched,
                // 明细封顶 50 项（前端展示用），足够运营判断
                'missing_items'  => $this->capPairs($missItems, 50),
                'missing_values' => $this->capPairs($missValues, 50),
            ];
        }

        $glmMax = $this->glmMax();
        return [
            'total_rows'  => count($rows),
            'sheet_count' => $parsed['sheet_count'],
            'brands' => ['matched' => $brandMatched, 'missing' => $brandMissing],
            'cates'  => ['matched' => $cateMatched, 'missing' => $cateMissing],
            'specs'  => $specResult,
            'glm'    => [
                'current' => $this->formatGlm($glmMax),
                'start'   => $this->formatGlm($glmMax + 1),
                'end'     => $this->formatGlm($glmMax + count($rows)),
                'count'   => count($rows),
            ],
        ];
    }

    /* ==================================================================== 导入 ==== */

    /**
     * import：按预检决定执行（建商户→建分类→补规格→批量入库→资源队列）
     *
     * @param string $filePath 已落盘的 Excel
     * @param array  $opt      product_source/dup_action/download_pdf
     *                         sellers:[{brand,code,create}] cates:[{path,create}]
     *                         spec_items:[{cate_id,title}] spec_values:[{cate_id,title,value}]
     * @param callable|null $onProgress (string $stage, string $detail, array $extra) 后台作业进度回调（runJob 传，同步调用不传）
     * @param string|null $jobDir 后台作业目录：资源任务写进这里（与前端轮询的批次一致）；同步调用传 null 自建内层批次
     * @return array{log:array,summary:array,batch:array}
     */
    public function import(string $filePath, array $opt, ?callable $onProgress = null, ?string $jobDir = null): array
    {
        // 1 万行的解析+入库+批量写超过默认 30s，放开执行时限并忽略客户端断开
        @set_time_limit(0);
        @ignore_user_abort(true);

        $productSource = (int) ($opt['product_source'] ?? 1);
        $dupAction = ($opt['dup_action'] ?? 'skip') === 'update' ? 'update' : 'skip';
        $downloadPdf = !empty($opt['download_pdf']);
        // 盖楼码：勾选后按实际写入行顺序递增，作业启动时现取库内最大值避免用过期的预检值
        $addGlm = !empty($opt['add_glm']);
        $glmSeq = $addGlm ? $this->glmMax() + 1 : 0;

        $log = [];
        $summary = ['total' => 0, 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];
        $parsed = $this->parseExcel($filePath);
        $rows = $parsed['rows'];
        $summary['total'] = count($rows);
        $this->reportProgress($onProgress, 'running', '解析完成：' . count($rows) . ' 行 / ' . $parsed['sheet_count'] . ' 个 sheet', ['total_rows' => count($rows)]);

        // 品牌附加信息（公司名称/logo/网址/简介）先行从 Excel 行里提取，供建商户回填
        $this->prepareBrandInfo($rows);

        // ---- 1) 创建勾选的商户（brand_norm => seller_id，后面逐行用） ---- //
        // 商户来源可与商品来源不同（弹窗步骤①单独填），没填时回落商品来源
        $sellerSource = (int) ($opt['seller_product_source'] ?? 0);
        $sellerIdByBrand = $this->createSellers($opt['sellers'] ?? [], $sellerSource > 0 ? $sellerSource : $productSource, $log);
        $this->reportProgress($onProgress, 'running', '商户处理完成（新建 ' . count($sellerIdByBrand) . ' 个）');

        // ---- 2) 创建勾选的分类（path => cate_id）并登记来源映射 ---- //
        $cateIdByPath = $this->createCates($opt['cates'] ?? [], $log);
        $this->reportProgress($onProgress, 'running', '分类处理完成（新建 ' . count($cateIdByPath) . ' 个）');

        // ---- 3) 补录勾选的规格项/值（补完重建字典，导入匹配就能命中） ---- //
        $this->backfillSpecs($opt['spec_items'] ?? [], $opt['spec_values'] ?? [], $log);
        $this->reportProgress($onProgress, 'running', '规格补录完成');

        // ---- 4) 逐行解析 + 批量入库 ---- //
        $cateIndex = $this->cateIndex();
        $mapIndex = $this->cateMapIndex();
        $sellerIndex = $this->sellerNameIndex();

        // 每行最终归属（含新建后的映射），失败行提前拦下
        $pending = [];
        $seenSku = [];
        $needSpec = false;
        foreach ($rows as $r) {
            if ($r['sku'] === '') {
                $log[] = $this->line($r, 'failed', '型号为空，无法导入');
                $summary['failed']++;
                continue;
            }
            if (isset($seenSku[$r['sku']])) {
                $log[] = $this->line($r, 'skipped', '本文件内型号重复（前面的行已处理），只导第一行');
                $summary['skipped']++;
                continue;
            }
            $seenSku[$r['sku']] = true;

            // 类目：预检新建的路径已建好 → 直接命中；用户没勾新建的缺失路径 → 该行失败
            $cate = $this->matchCate($r['cate'], $cateIndex, $mapIndex);
            if (empty($cate['cate_id']) && isset($cateIdByPath[$r['cate']])) {
                $cate = ['cate_id' => $cateIdByPath[$r['cate']], 'cate_name' => $this->cateNameById($cateIdByPath[$r['cate']])];
            }
            if (empty($cate['cate_id'])) {
                $log[] = $this->line($r, 'failed', '分类「' . $r['cate'] . '」在商城不存在（预检时未勾选新建），该行未导入');
                $summary['failed']++;
                continue;
            }

            // 商户：预检新建的品牌已建好 → 直接命中；没建的 → 0（照常导入，日志可追溯）
            $sellerId = $this->matchSeller($r['brand'], $sellerIndex);
            if ($sellerId === 0 && isset($sellerIdByBrand[$this->normText($r['brand'])])) {
                $sellerId = $sellerIdByBrand[$this->normText($r['brand'])];
            }

            $pairs = $this->goodsPairs($r);
            $needSpec = $needSpec || $pairs !== [];

            // ⚠ 键名用 cate_res：行数组自带字符串键 cate（类目路径原文），联合运算符不会覆盖已有键
            $pending[] = $r + ['seller_id' => $sellerId, 'cate_res' => $cate, 'pairs' => $pairs];
        }
        $specDict = null;
        if ($needSpec) {
            $cateIds = array_unique(array_map(fn ($p) => (int) $p['cate_res']['cate_id'], $pending));
            $specDict = $this->buildSpecDict($cateIds);
        }

        // 库内已存在的 SKU（任何 is_del 都算，与标准导入口径一致）
        $existing = [];
        $skuList = array_map(fn ($p) => $p['sku'], $pending);
        foreach (array_chunk(array_unique($skuList), 500) as $chunk) {
            foreach (Db::name('goods')->whereIn('sku', $chunk)->column('sku') as $hit) {
                $existing[$hit] = true;
            }
        }

        $now = now();
        $toInsert = [];
        $toUpdate = [];
        foreach ($pending as $p) {
            $built = $this->buildGoodsRow($p, $productSource, $specDict, $now);
            if (isset($existing[$p['sku']])) {
                if ($dupAction === 'skip') {
                    $log[] = $this->line($p, 'skipped', '型号已存在，按选择跳过：不改已有数据');
                    $summary['skipped']++;
                    continue;
                }
                if ($addGlm) {
                    $p['glm'] = $this->formatGlm($glmSeq++);
                }
                $toUpdate[] = $p + ['built' => $built];
                continue;
            }
            if ($addGlm) {
                $p['glm'] = $this->formatGlm($glmSeq++);
                $built['row']['glm'] = $p['glm'];
            }
            $toInsert[] = $p + ['built' => $built];
        }

        // 新品分批插入（每批 500），随后按 SKU 回查 id 供规格/资源使用
        $idBySku = [];
        $chunkTotal = count($toInsert);
        foreach (array_chunk($toInsert, 500) as $chunk) {
            try {
                Db::name('goods')->insertAll(array_map(fn ($p) => $p['built']['row'], $chunk));
                $skus = array_map(fn ($p) => $p['sku'], $chunk);
                foreach (Db::name('goods')->whereIn('sku', $skus)->column('id', 'sku') as $sku => $id) {
                    $idBySku[$sku] = (int) $id;
                }
                foreach ($chunk as $p) {
                    $summary['inserted']++;
                    $log[] = $this->line($p, 'inserted', '导入成功（' . $p['built']['note'] . '）');
                }
            } catch (\Throwable $e) {
                // 一批失败时逐行重试单插，把真正的坏行找出来，其余照常入库
                foreach ($chunk as $p) {
                    try {
                        $id = Db::name('goods')->insertGetId($p['built']['row']);
                        $idBySku[$p['sku']] = (int) $id;
                        $summary['inserted']++;
                        $log[] = $this->line($p, 'inserted', '导入成功（' . $p['built']['note'] . '）');
                    } catch (\Throwable $e2) {
                        $summary['failed']++;
                        $log[] = $this->line($p, 'failed', '写入失败：' . $e2->getMessage());
                    }
                }
            }
            $this->reportProgress($onProgress, 'running',
                '商品入库 ' . min($summary['inserted'], $chunkTotal) . '/' . $chunkTotal,
                ['inserted' => $summary['inserted'], 'failed' => $summary['failed']]);
        }

        // 规格勾选表批量写（新插入的商品）
        $specRowsAll = [];
        foreach ($toInsert as $p) {
            if (!empty($idBySku[$p['sku']])) {
                $specRowsAll = array_merge($specRowsAll, $this->buildSpecRows($p, (int) $idBySku[$p['sku']], $specDict));
            }
        }
        foreach (array_chunk($specRowsAll, 1000) as $chunk) {
            if ($chunk) {
                Db::name('goods_rule_selected')->insertAll($chunk);
            }
        }

        // 已存在的 SKU 选「更新」：覆盖映射列 + 整组替换规格勾选
        foreach ($toUpdate as $p) {
            $oldId = (int) Db::name('goods')->where('sku', $p['sku'])->value('id');
            if ($oldId <= 0) {
                continue;
            }
            // 更新行也纳入资源下载（图片/PDF 缺的会补下，文件已存在则只回填字段）
            $idBySku[$p['sku']] = $oldId;
            try {
                Db::name('goods')->where('id', $oldId)->update($this->buildGoodsUpdateRow($p, $productSource, $specDict));
                Db::name('goods_rule_selected')->where('goods_id', $oldId)->delete();
                $rows2 = $this->buildSpecRows($p, $oldId, $specDict);
                foreach (array_chunk($rows2, 1000) as $chunk) {
                    if ($chunk) {
                        Db::name('goods_rule_selected')->insertAll($chunk);
                    }
                }
                $summary['updated']++;
                $log[] = $this->line($p, 'updated', '已按爬虫数据覆盖（名称/价格/库存/包装/参数等），规格整组替换为 ' . count($rows2) . ' 条');
            } catch (\Throwable $e) {
                $summary['failed']++;
                $log[] = $this->line($p, 'failed', '更新失败：' . $e->getMessage());
            }
        }

        // ---- 5) 资源：图片小批量同步下载 / 大批量进队列；PDF 勾选才进队列 ---- //
        $batch = $this->dispatchResources($pending, $idBySku, $downloadPdf, $log, $jobDir);
        $this->reportProgress($onProgress, 'running', '资源队列就绪（图片 ' . ($batch['queued_img'] + $batch['inline_img']) . ' 张 / PDF ' . $batch['queued_pdf'] . ' 个）');

        // 价格/分类数量动过 → 分类页缓存失效
        if (($summary['inserted'] + $summary['updated']) > 0 && function_exists('bumpCateCache')) {
            bumpCateCache();
        }

        return ['log' => $log, 'summary' => $summary, 'batch' => $batch];
    }

    /** reportProgress：后台作业进度回调（同步调用传 null 直接跳过） */
    private function reportProgress(?callable $onProgress, string $stage, string $detail, array $extra = []): void
    {
        if ($onProgress) {
            $onProgress($stage, $detail, $extra);
        }
    }

    /**
     * runJob：后台作业入口——worker 每轮对「有 job.json 且未完成」的批次目录调用一次。
     * 导入期间通过 onProgress 把阶段/计数写进 progress.json，前端「刷新进度」实时可看；
     * 成功后日志落 log.jsonl（进度接口带日志尾巴），失败记 stage=failed。
     * 防重入：running 状态 10 分钟内不重跑（worker 被 SIGKILL 之类的极端情况除外）。
     */
    public function runJob(string $dir): void
    {
        $jobFile = $dir . 'job.json';
        if (!is_file($jobFile)) {
            return;
        }
        $progressFile = $dir . 'progress.json';
        $progress = is_file($progressFile) ? (array) json_decode((string) @file_get_contents($progressFile), true) : [];
        $stage = (string) ($progress['stage'] ?? 'queued');
        if ($stage === 'done' || $stage === 'failed') {
            return;
        }
        if ($stage === 'running' && (time() - ((int) (@filemtime($progressFile) ?: 0))) < 600) {
            return;   // 正在跑（或刚崩 10 分钟内），本轮跳过
        }

        $job = json_decode((string) @file_get_contents($jobFile), true);
        $opt = is_array($job['opt'] ?? null) ? $job['opt'] : [];
        $file = $dir . 'source.xlsx';
        if (!is_file($file)) {
            self::writeProgress($dir, ['stage' => 'failed', 'error' => 'source.xlsx 不存在', 'updated_at' => now()]);
            return;
        }

        self::writeProgress($dir, ['stage' => 'running', 'detail' => '开始导入', 'updated_at' => now()]);
        try {
            // $dir 传给 import：资源任务写进同一作业目录，前端轮询作业批次号即可看到全部进度
            $res = $this->import($file, $opt, function (string $stage, string $detail, array $extra) use ($dir) {
                self::writeProgress($dir, ['stage' => $stage, 'detail' => $detail, 'updated_at' => now()] + $extra);
            }, $dir);
            // 逐行日志落盘（一行一条 JSON），进度接口取尾巴给前端
            $lines = '';
            foreach ($res['log'] as $l) {
                $lines .= json_encode($l, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
            }
            @file_put_contents($dir . 'log.jsonl', $lines, LOCK_EX);
            self::writeProgress($dir, [
                'stage'      => 'done',
                'summary'    => $res['summary'],
                'batch'      => $res['batch'],
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            self::writeProgress($dir, ['stage' => 'failed', 'error' => $e->getMessage(), 'updated_at' => now()]);
        }
    }

    /** batchDir：批次目录 <项目根>/runtime/crawler_import/<batchId>/（控制器与 CLI worker 共用） */
    public static function batchDir(string $batchId): string
    {
        // ⚠ 必须定位「项目根/runtime」：多应用模式下 app()->getRuntimePath() 在 HTTP 上下文返回
        // runtime/admin/，会让控制器建的批次目录与 CLI worker 找的目录不一致（作业永远排队的根因）
        return rtrim(app()->getRootPath(), '/\\') . DIRECTORY_SEPARATOR . 'runtime'
            . DIRECTORY_SEPARATOR . 'crawler_import' . DIRECTORY_SEPARATOR . $batchId . DIRECTORY_SEPARATOR;
    }

    /* ==================================================== 建商户 / 建分类 / 补规格 ==== */

    /**
     * createSellers：创建勾选的缺失商户，返回 brand_norm => seller_id
     *
     * 复用 SellerService::addQSeller（默认值/登录账号/密码与后台「添加商户」完全同口径）；
     * product_source 一并写入 sp_seller（数据来源可追溯，历史 Excel 导入的商户是 1）；
     * 名称已存在（-3）时视为成功；id 统一按名称反查（addQSeller 返回结构里 id 不是纯数字）
     */
    private function createSellers(array $list, int $productSource, array &$log): array
    {
        $out = [];
        if (!$list) {
            return $out;
        }
        $service = \app()->make(\app\admin\service\SellerService::class);
        foreach ($list as $it) {
            $brand = trim((string) ($it['brand'] ?? ''));
            if ($brand === '' || empty($it['create'])) {
                continue;
            }
            $code = trim((string) ($it['code'] ?? ''));
            if ($code === '') {
                $log[] = $this->line(null, 'failed', '商户创建失败：' . $brand . '（简码为空），其商品将不挂商户');
                continue;
            }
            $info = $this->brandCompanyInfo($brand);
            $res = $service->addQSeller([
                'code'           => $code,
                'name'           => $brand,                 // 商户名称 = 品牌名（每品牌一店）
                'fname'          => $info['company'],       // 副标题 = 公司名称
                'shop_logo'      => $info['logo'],          // 店铺logo = 公司logo（外链）
                'web'            => $info['url'],           // 网址 = 品牌网址
                'desc'           => $info['desc'],          // 店铺简介 = 品牌简介
                'product_source' => $productSource,         // 数据来源（与商品的 Product_Source 同值，便于追溯）
            ]);
            if (in_array((int) $res['code'], [0, -3], true)) {
                $sellerId = (int) Db::name('seller')->where('name', $brand)->order('id asc')->value('id');
                if ($sellerId > 0) {
                    $out[$this->normText($brand)] = $sellerId;
                    $log[] = $this->line(null, 'inserted', '商户已就绪：' . $brand . '（简码 ' . $code . '，id=' . $sellerId . '，登录账号=简码，初始密码=简码+123）');
                }
            } else {
                $log[] = $this->line(null, 'failed', '商户创建失败：' . $brand . '（' . ($res['msg'] ?? '未知原因') . '），其商品将不挂商户');
            }
        }
        return $out;
    }

    /** prepareBrandInfo：从 Excel 行里给每个品牌提取公司名称/logo/网址/简介的首个非空值（建商户时回填 sp_seller） */
    private function prepareBrandInfo(array $rows): void
    {
        foreach ($rows as $r) {
            $brand = $r['brand'];
            if ($brand === '') {
                continue;
            }
            if (!isset($this->brandInfoCache[$brand])) {
                $this->brandInfoCache[$brand] = ['company' => '', 'logo' => '', 'url' => '', 'desc' => ''];
            }
            $info = &$this->brandInfoCache[$brand];
            if ($info['company'] === '' && $r['company'] !== '') {
                $info['company'] = mb_substr($r['company'], 0, 100);
            }
            if ($info['logo'] === '' && $r['logo'] !== '') {
                $info['logo'] = mb_substr($r['logo'], 0, 155);
            }
            if ($info['url'] === '' && $r['url'] !== '') {
                $info['url'] = mb_substr($r['url'], 0, 255);
            }
            if ($info['desc'] === '' && $r['brand_desc'] !== '') {
                $info['desc'] = mb_substr($r['brand_desc'], 0, 65535);
            }
            unset($info);
        }
    }

    /** brandCompanyInfo：取该品牌的附加信息（prepareBrandInfo 预先填充） */
    private function brandCompanyInfo(string $brand): array
    {
        return $this->brandInfoCache[$brand] ?? ['company' => '', 'logo' => '', 'url' => '', 'desc' => ''];
    }

    /** 品牌附加信息缓存（brand => 公司信息） */
    private array $brandInfoCache = [];

    /**
     * createCates：创建勾选的缺失分类并写入 sp_cate_source_map（source_site=crawler），返回 path => cate_id
     */
    private function createCates(array $list, array &$log): array
    {
        $out = [];
        foreach ($list as $it) {
            $path = trim((string) ($it['path'] ?? ''));
            if ($path === '' || empty($it['create'])) {
                continue;
            }
            $hit = $this->matchCate($path, $this->cateIndex(), []);
            if (!empty($hit['cate_id'])) {
                $out[$path] = (int) $hit['cate_id'];   // 竞态：已被别人建好 → 直接用
                continue;
            }
            $parentId = (int) ($hit['parent_id'] ?? 0);
            if ($parentId <= 0) {
                $log[] = $this->line(null, 'failed', '分类无法自动创建：' . $path . '（一级分类「' . $hit['parent_name'] . '」不存在），请先在后台建一级分类');
                continue;
            }
            $now = now();
            $cateId = (int) Db::name('goods_cate')->insertGetId([
                'pid'          => $parentId,
                'level'        => 2,
                'path'         => '',
                'name'         => $hit['leaf'],
                'sub_name'     => '',
                'desc'         => '',
                'sort'         => 50,
                'is_recommend' => 2,
                'status'       => 1,
                'seo_title'    => $hit['leaf'],
                'seo_keywords' => $hit['leaf'],
                'seo_desc'     => $hit['leaf'],
                'language'     => '',
                'amount'       => 0,
                'bmount'       => 0,
                'create_time'  => $now,
                'update_time'  => $now,
            ]);
            if ($cateId > 0) {
                $out[$path] = $cateId;
                // 登记来源映射（幂等：已存在则更新指向），下次导入同名路径直接命中
                Db::execute(
                    'INSERT INTO sp_cate_source_map (source_site, source_path, source_name, cate_id, cate_name, cate_level, cate_root_id, match_type, product_count, create_time)
                     VALUES (?, ?, ?, ?, ?, 2, ?, ?, 0, NOW())
                     ON DUPLICATE KEY UPDATE cate_id = VALUES(cate_id), cate_name = VALUES(cate_name)',
                    ['crawler', $path, $hit['leaf'], $cateId, $hit['leaf'], $parentId, '新建']
                );
                $log[] = $this->line(null, 'inserted', '分类已创建：' . $hit['leaf'] . '（id=' . $cateId . '，挂在「' . $hit['parent_name'] . '(' . $parentId . ')」下）');
            }
        }
        return $out;
    }

    /**
     * backfillSpecs：把勾选的规格项/值补进对应分类的模板（sort_order 从 1000 起，排在原有筛选面之后）
     */
    private function backfillSpecs(array $items, array $values, array &$log): void
    {
        if (!$items && !$values) {
            return;
        }
        // 需要补值的项：cate_id+title → item_id（已存在的直接查，不存在的先建）
        $itemIds = [];
        foreach ($items as $it) {
            $cateId = (int) ($it['cate_id'] ?? 0);
            $title = trim((string) ($it['title'] ?? ''));
            if ($cateId <= 0 || $title === '' || empty($it['create'])) {
                continue;
            }
            $tplId = $this->firstTplOfCate($cateId);
            if ($tplId <= 0) {
                $log[] = $this->line(null, 'failed', '规格项无法补录：分类 ' . $this->cateNameById($cateId) . ' 没有规格模板，请先在后台「商品规格」页建模板');
                continue;
            }
            $itemId = (int) (Db::name('goods_rule_item')->where('rule_tpl_id', $tplId)->where('title', $title)->value('id') ?: 0);
            if ($itemId <= 0) {
                $maxSort = (int) (Db::name('goods_rule_item')->where('rule_tpl_id', $tplId)->max('sort_order') ?: 0);
                $itemId = (int) Db::name('goods_rule_item')->insertGetId([
                    'rule_tpl_id' => $tplId,
                    'title'       => $title,
                    'sort_order'  => max(1000, $maxSort + 1),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
                $log[] = $this->line(null, 'inserted', '规格项已新建：' . $title . '（分类 ' . $this->cateNameById($cateId) . '）');
            }
            $itemIds[$cateId . "\0" . $this->normText($title)] = ['id' => $itemId, 'title' => $title, 'tpl_id' => $tplId];
            // 建项时把 Excel 里该参数的缺失值一并补上（否则只有项没有值，参数仍进不了筛选）
            foreach ((array) ($it['values'] ?? []) as $val) {
                $val = trim((string) $val);
                if ($val === '') {
                    continue;
                }
                $exists = (int) (Db::name('goods_rule_option')->where('rule_item_id', $itemId)->where('value', $val)->value('id') ?: 0);
                if ($exists > 0) {
                    continue;
                }
                $maxSort = (int) (Db::name('goods_rule_option')->where('rule_item_id', $itemId)->max('sort_order') ?: 0);
                Db::name('goods_rule_option')->insert([
                    'rule_item_id' => $itemId,
                    'rule_tpl_id'  => $tplId,
                    'value'        => $val,
                    'sort_order'   => max(1000, $maxSort + 1),
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }
        // 补值：挂在对应项下（value 不存在才建；项是本批新建的直接用上面拿到的 id）
        foreach ($values as $it) {
            $cateId = (int) ($it['cate_id'] ?? 0);
            $title = trim((string) ($it['title'] ?? ''));
            $value = trim((string) ($it['value'] ?? ''));
            if ($cateId <= 0 || $title === '' || $value === '' || empty($it['create'])) {
                continue;
            }
            $meta = $itemIds[$cateId . "\0" . $this->normText($title)] ?? null;
            if (!$meta) {
                // 值挂在已存在的项上：按模板查
                $tplId = $this->firstTplOfCate($cateId);
                if ($tplId <= 0) {
                    continue;
                }
                $itemId = (int) (Db::name('goods_rule_item')->where('rule_tpl_id', $tplId)->where('title', $title)->value('id') ?: 0);
                if ($itemId <= 0) {
                    continue;
                }
                $meta = ['id' => $itemId, 'title' => $title, 'tpl_id' => $tplId];
            }
            $exists = (int) (Db::name('goods_rule_option')->where('rule_item_id', $meta['id'])->where('value', $value)->value('id') ?: 0);
            if ($exists > 0) {
                continue;
            }
            $maxSort = (int) (Db::name('goods_rule_option')->where('rule_item_id', $meta['id'])->max('sort_order') ?: 0);
            Db::name('goods_rule_option')->insert([
                'rule_item_id' => $meta['id'],
                'rule_tpl_id'  => $meta['tpl_id'],
                'value'        => $value,
                'sort_order'   => max(1000, $maxSort + 1),
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
            $log[] = $this->line(null, 'inserted', '规格值已补录：' . $meta['title'] . ' → ' . $value);
        }
    }

    /** firstTplOfCate：分类的第一个规格模板 id（没有则 0；结果缓存） */
    private function firstTplOfCate(int $cateId): int
    {
        if (!isset($this->firstTplCache[$cateId])) {
            $this->firstTplCache[$cateId] = (int) (Db::name('goods_rule_tpl')->where('cid', $cateId)->order('id asc')->value('id') ?: 0);
        }
        return $this->firstTplCache[$cateId];
    }

    private array $firstTplCache = [];

    /* ==================================================================== 解析 ==== */

    /** parseExcel：全部 sheet 的数据行（结果按文件路径缓存，同请求内复用） */
    private function parseExcel(string $filePath): array
    {
        if (isset($this->parsedCache[$filePath])) {
            return $this->parsedCache[$filePath];
        }
        $spreadsheet = IOFactory::load($filePath);
        $rows = [];
        $sheetCount = 0;
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $highestRow = (int) $sheet->getHighestDataRow();
            $highestCol = (int) Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
            if ($highestRow < 2 || $highestCol < 1) {
                continue;
            }
            $sheetCount++;
            // returnCellRef=true：列键为 A/B/C…，行键为数字（PHP 数字字符串键自动转 int）
            $data = $sheet->rangeToArray('A1:' . Coordinate::stringFromColumnIndex($highestCol) . $highestRow, '', true, false, true);
            // 表头 → 字段映射（按 HEADER_RULES 顺序识别，列名容错：全角/空格/大小写/括号）
            $colField = [];
            foreach ($data[1] ?? [] as $colIdx => $title) {
                $field = $this->matchHeader((string) $title);
                if ($field !== null && !in_array($field, $colField, true)) {
                    $colField[$colIdx] = $field;
                }
            }
            for ($r = 2; $r <= $highestRow; $r++) {
                $raw = [];
                foreach ($colField as $colIdx => $field) {
                    $v = $data[$r][$colIdx] ?? '';
                    $raw[$field] = is_string($v) ? trim($v) : (string) $v;
                }
                $row = $this->normalizeRow($raw, $sheet->getTitle(), $r, count($rows) + 1);
                // 整行空直接跳过（不计日志）
                if ($row['sku'] === '' && $row['name'] === '' && $row['cnum'] === '' && $row['brand'] === '') {
                    continue;
                }
                if (count($rows) >= self::MAX_ROWS_PER_FILE) {
                    break 2;
                }
                $rows[] = $row;
            }
        }
        $spreadsheet->disconnectWorksheets();
        return $this->parsedCache[$filePath] = ['rows' => $rows, 'sheet_count' => $sheetCount];
    }

    private array $parsedCache = [];

    /** matchHeader：表头识别（列名去空白、转小写后按关键字包含匹配） */
    private function matchHeader(string $title): ?string
    {
        $t = mb_strtolower(preg_replace('/\s+/u', '', $title));
        if ($t === '') {
            return null;
        }
        foreach (self::HEADER_RULES as [$field, $keywords]) {
            foreach ($keywords as $kw) {
                if (mb_stripos($t, mb_strtolower($kw)) !== false) {
                    return $field;
                }
            }
        }
        return null;
    }

    /**
     * normalizeRow：一行原始数据 → 规整后的行结构（数字提取/价格梯度解析/参数拆对/长度截断）
     */
    private function normalizeRow(array $raw, string $sheetTitle, int $sheetRow, int $seq): array
    {
        $get = fn (string $k) => trim((string) ($raw[$k] ?? ''));
        $ladder = $this->parseLadder($get('ladder'));

        // 价格口径（运营定稿）：price = 数量最高一档原价（梯度缺失时用「单价」列）；highest_price = 其 ×0.95；listprice 留空
        $base = $ladder['base'] ?? 0.0;
        if ($base <= 0) {
            $base = $this->toNumber($get('price'));
        }
        $price = $base > 0 ? round($base, 3) : 0;
        $highest = $price > 0 ? round($price * 0.95, 3) : 0;

        $name = $get('name');
        if ($name === '') {
            $name = $get('sku');   // 描述缺失时用型号兜底，避免名称为空
        }

        // 参数列：「项:值」分号/换行分隔；冒号全半角都认
        $params = [];
        foreach (preg_split('/[；;\n\r]+/u', $get('params')) as $seg) {
            $seg = trim($seg);
            if ($seg === '') {
                continue;
            }
            if (preg_match('/^([^:：]+)[:：](.+)$/u', $seg, $m)) {
                $item = trim($m[1]);
                $value = trim($m[2]);
                if ($item !== '' && $value !== '') {
                    $params[] = ['item' => mb_substr($item, 0, 100), 'value' => mb_substr($value, 0, 100)];
                }
            }
        }

        return [
            'seq'        => $seq,
            'sheet'      => $sheetTitle,
            'sheet_row'  => $sheetRow,
            'cnum'       => mb_substr($get('cnum'), 0, 100),
            'sku'        => mb_substr($get('sku'), 0, 250),
            'name'       => mb_substr($name, 0, 150),
            'brand'      => mb_substr($get('brand'), 0, 150),
            'company'    => $get('company'),
            'logo'       => $get('company_logo'),
            'url'        => $get('brand_url'),
            'brand_desc' => $get('brand_desc'),
            'cate'       => $get('cate'),
            'price'      => $price,
            'highest'    => $highest,
            'stock'      => max(0, (int) $this->toNumber($get('stock'))),
            'sales'      => max(0, (int) $this->toNumber($get('sales'))),
            'moq'        => max(0, (int) $this->toNumber($get('moq'))),
            'bzs'        => max(0, (int) $this->toNumber($get('bzs'))),
            'bzdw'       => mb_substr($get('bzdw'), 0, 200),
            'weight'     => max(0, $this->toNumber($get('weight'))),
            'img'        => $get('img'),
            'pdf'        => $get('pdf'),
            'params'     => $params,
            'ladder_tiers' => $ladder['tiers'] ?? [],
        ];
    }

    /**
     * parseLadder：解析「1+: ¥0.3574; 10+: ¥0.2879; …」→ ['tiers'=>[...], 'base'=>最大数量档价格]
     */
    private function parseLadder(string $raw): ?array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        $tiers = [];
        foreach (preg_split('/[;；\n]+/u', $raw) as $seg) {
            if (preg_match('/(\d+)\s*[+＋]\s*[¥￥$]?\s*([0-9][0-9,，.]*)/u', trim($seg), $m)) {
                $qty = (int) $m[1];
                $price = (float) str_replace([',', '，'], '', $m[2]);
                if ($qty > 0 && $price > 0) {
                    $tiers[] = ['number' => $qty, 'price' => $price];
                }
            }
        }
        if (!$tiers) {
            return null;
        }
        usort($tiers, fn ($a, $b) => $a['number'] <=> $b['number']);
        return ['tiers' => $tiers, 'base' => (float) end($tiers)['price']];
    }

    /** toNumber：从任意文本提取第一个数字（毛重「0.001181 kg」/ 包装「6000袋」都靠它） */
    private function toNumber(string $raw): float
    {
        if (preg_match('/-?\d+(?:\.\d+)?/u', str_replace(['，', ','], '', $raw), $m)) {
            return (float) $m[0];
        }
        return 0.0;
    }

    /* ============================================================== 匹配字典 ==== */

    /** normText：匹配用归一化——去全部空白、去括号注音、转小写（MySQL ci 但 PHP 数组键区分大小写，必须折叠） */
    private function normText(string $s): string
    {
        $s = preg_replace('/[（(][^（）()]*[)）]/u', '', $s);   // 去括号内容（注音/别名）
        $s = preg_replace('/\s+/u', '', $s);
        return mb_strtolower(trim((string) $s));
    }

    // normBzdw：把爬虫里的包装方式原始值归一成下拉框规范值；整值命中映射表就用映射值，多字规范值再扫原文子串，都认不出统一回退「编带」
    private function normBzdw(string $raw): string
    {
        $s = trim((string) $raw);                 // 去首尾空白，空值直接返回
        if ($s === '') {
            return '';
        }
        $key = $this->normText($s);               // 归一化后整值查表（忽略大小写/空白/括号）
        if (isset(self::BZDW_NORM_MAP[$key])) {
            return self::BZDW_NORM_MAP[$key];
        }
        foreach (self::BZDW_NORM_MAP as $canon) { // 只用 2 字以上规范值扫原文子串（单字的「本/卷/捆」太易误伤，只走整值匹配）
            if (mb_strlen($canon) >= 2 && mb_stripos($s, $canon) !== false) {
                return $canon;
            }
        }
        return '编带';                            // 下拉框里对不上的统一回退编带，不新增任何值
    }

    // isPackItemName：判断一个规格项名是否属于「包装方式」类（模板里可能叫封装方式/包装单位…）
    private function isPackItemName(string $title): bool
    {
        $t = $this->normText($title);             // 归一化项名再比对关键字
        foreach (self::BZDW_ITEM_KEYWORDS as $kw) {
            if (mb_stripos($t, $this->normText($kw)) !== false) {
                return true;
            }
        }
        return false;
    }

    // findPackItem：在模板项集合里找第一个「包装方式」类项，找不到返回 null（名称优先用模板里的真实叫法）
    private function findPackItem(array $items): ?array
    {
        foreach ($items as $item) {               // items 以归一化名称为键，值含 name 字段
            if ($this->isPackItemName($item['name'] ?? '')) {
                return $item;
            }
        }
        return null;
    }

    // resolvePackItemName：解析某分类模板里包装项的真实名称，没有就退回通用名「包装/方式」
    private function resolvePackItemName(int $cateId, ?array $specDict): string
    {
        if (!$specDict) {                         // 没传规格字典（如预检阶段）直接用通用名
            return '包装/方式';
        }
        $tplIds = $specDict['tpls'][$cateId] ?? [];
        foreach ($tplIds as $tplId) {             // 遍历该分类所用模板，取第一个包装项真实名称
            $item = $this->findPackItem($specDict['items'][$tplId] ?? []);
            if ($item) {
                return $item['name'] ?? '包装/方式';
            }
        }
        return '包装/方式';
    }

    /** sellerNameIndex：全量商户 [归一化名称 => ['id'=>…,'name'=>…]]（id 升序，撞名取最早） */
    private function sellerNameIndex(): array
    {
        $idx = [];
        foreach (Db::name('seller')->field('id,name')->order('id asc')->select() as $s) {
            $key = $this->normText((string) $s['name']);
            if ($key !== '' && !isset($idx[$key])) {
                $idx[$key] = ['id' => (int) $s['id'], 'name' => (string) $s['name']];
            }
        }
        return $idx;
    }

    /**
     * matchSeller：品牌 → 商户 id。①归一化名精确 ②商户名以品牌开头（XKB ↔ XKB Connection(中国星坤)）
     * ③内置映射。都查不到返回 0。
     */
    private function matchSeller(string $brand, array $index): int
    {
        $key = $this->normText($brand);
        if ($key === '') {
            return 0;
        }
        if (isset($index[$key])) {
            return $index[$key]['id'];
        }
        if (mb_strlen($key) >= 2) {
            foreach ($index as $nameKey => $info) {
                if (mb_strpos($nameKey, $key) === 0) {
                    return $info['id'];
                }
            }
        }
        return (int) (self::BRAND_SELLER_MAP[$key] ?? 0);
    }

    /** usedCodeNumbers：按首字母分组统计库内简码已占用的号（A1..A60 各成一段，取号只在自己段里找空缺） */
    private function usedCodeNumbers(): array
    {
        // 结果形如 ['A' => [1 => true, 2 => true, …, 60 => true], 'B' => [1 => true]]
        $used = [];
        // 逐个读库内已有简码（只读 code 一列，不做关联）
        foreach (Db::name('seller')->column('code') as $code) {
            // 只认「纯字母前缀 + 末尾数字」的简码；中文/纯数字等脏数据跳过，避免算错号段
            if (!preg_match('/^([A-Za-z]+)(\d+)\s*$/u', (string) $code, $m)) {
                continue;
            }
            // 号段键取前缀首字母并转大写（AA174 与 AC1 都归 A 段）
            $letter = strtoupper($m[1][0]);
            // 数字转 int 去掉前导零（A007 与 A7 算同一个号）
            $num = (int) $m[2];
            // 标记该首字母下这个号已被占用
            $used[$letter][$num] = true;
        }
        return $used;
    }

    /** nextFreeNumber：在指定首字母号段里从 1 找最小未占用号；1..max 全占满时自然落到 max+1 */
    private function nextFreeNumber(array $used, string $letter): int
    {
        // 该首字母已占用号的集合；该字母还没有商户时就是空数组
        $set = $used[$letter] ?? [];
        // 从 1 起逐个试，撞到已占用的就往后挪，第一个没被占用的就是答案
        $n = 1;
        while (isset($set[$n])) {
            $n++;
        }
        return $n;
    }

    /**
     * brandAbbr：品牌英文缩写——多词取词首字母（SHOU HAN→SH），单词用全词（JST→JST，超 8 位截断），无英文用 LC
     */
    private function brandAbbr(string $brand): string
    {
        $s = preg_replace('/[（(][^（）()]*[)）]/u', '', $brand);   // 去括号注音
        $s = preg_replace('/[^A-Za-z\s]+/u', ' ', $s);            // 非字母当分隔
        $words = preg_split('/\s+/u', trim((string) $s), -1, PREG_SPLIT_NO_EMPTY);
        if (!$words) {
            return 'LC';
        }
        if (count($words) === 1) {
            return mb_substr(strtoupper($words[0]), 0, 8);
        }
        $abbr = '';
        foreach ($words as $w) {
            $abbr .= strtoupper(mb_substr($w, 0, 1));
            if (mb_strlen($abbr) >= 4) {
                break;
            }
        }
        return $abbr;
    }

    /** cateIndex：全量分类 ['by_id'=>[id=>['pid','name','level']], 'by_name'=>[归一化名=>id], 'by_alias'=>[别名=>id]]（缓存） */
    private function cateIndex(): array
    {
        if ($this->cateIdxCache !== null) {
            return $this->cateIdxCache;
        }
        $byId = [];
        $byName = [];
        $byAlias = [];
        foreach (Db::name('goods_cate')->field('id,pid,name,level')->order('id asc')->select() as $c) {
            $byId[(int) $c['id']] = ['pid' => (int) $c['pid'], 'name' => (string) $c['name'], 'level' => (int) $c['level']];
            $key = $this->normText((string) $c['name']);
            if ($key !== '' && !isset($byName[$key])) {
                $byName[$key] = (int) $c['id'];
            }
            // 别名索引：去掉「及/与/和/」等连接符——爬虫源的「开关及按键」= 商城的「开关按键」。
            // ⚠ 所有类目都进（包括无连接符的），否则「开关及按键」查「开关按键」时 by_alias 里没有它
            $alias = $this->cateAliasKey($key);
            if ($alias !== '' && !isset($byAlias[$alias])) {
                $byAlias[$alias] = (int) $c['id'];
            }
        }
        return $this->cateIdxCache = ['by_id' => $byId, 'by_name' => $byName, 'by_alias' => $byAlias];
    }

    /** cateAliasKey：类目别名键——在归一化基础上去掉连接符（及/与/和/斜杠/顿号） */
    private function cateAliasKey(string $norm): string
    {
        return str_replace(['及', '与', '和', '/', '、', '／'], '', $norm);
    }

    /** findCateIdByKey：归一化名精确 → 别名归一命中（开关及按键 ↔ 开关按键），都无返回 0 */
    private function findCateIdByKey(array $cateIndex, string $normKey): int
    {
        if ($normKey !== '' && isset($cateIndex['by_name'][$normKey])) {
            return (int) $cateIndex['by_name'][$normKey];
        }
        $alias = $this->cateAliasKey($normKey);
        if ($alias !== '' && isset($cateIndex['by_alias'][$alias])) {
            return (int) $cateIndex['by_alias'][$alias];
        }
        return 0;
    }

    private $cateIdxCache = null;

    /** cateNameById：分类名（带缓存，导入期逐行要用，不能每次查库） */
    private function cateNameById(int $cateId): string
    {
        if (!isset($this->cateNameCache[$cateId])) {
            $this->cateNameCache[$cateId] = (string) (Db::name('goods_cate')->where('id', $cateId)->value('name') ?: '');
        }
        return $this->cateNameCache[$cateId];
    }

    private array $cateNameCache = [];

    /** cateMapIndex：来源类目映射 [归一化路径 => cate_id]（**不限站点**：lc/hq/crawler 都认） */
    private function cateMapIndex(): array
    {
        if ($this->cateMapCache !== null) {
            return $this->cateMapCache;
        }
        $idx = [];
        try {
            foreach (Db::name('cate_source_map')->field('source_path,cate_id')->select() as $m) {
                $key = $this->normText((string) $m['source_path']);
                if ($key !== '' && !isset($idx[$key])) {
                    $idx[$key] = (int) $m['cate_id'];
                }
            }
        } catch (\Throwable $e) {
            // 映射表不存在时静默跳过（走同名兜底）
        }
        return $this->cateMapCache = $idx;
    }

    private $cateMapCache = null;

    /**
     * matchCate：类目路径 → ['cate_id','cate_name','leaf','parent_name','parent_id']
     * ① sp_cate_source_map 归一化路径精确 ② 叶子类目同名（多命中时优先父级名也对上的）③ 未命中给出可新建信息
     */
    private function matchCate(string $path, array $cateIndex, array $mapIndex): array
    {
        $path = trim($path);
        // 路径按「>」分级（不能把 / 当分隔符——类目名里就带斜杠，如「胶壳(线对板/线对线)」「D-Sub/VGA连接器」）
        $parts = array_values(array_filter(array_map('trim', preg_split('/[>＞]+/u', $path)), fn ($v) => $v !== ''));
        $leaf = (string) end($parts);
        $parentName = count($parts) >= 2 ? (string) $parts[count($parts) - 2] : '';

        // ① 映射表精确命中（任意站点）
        $key = $this->normText($path);
        if ($key !== '' && isset($mapIndex[$key])) {
            $cid = $mapIndex[$key];
            return ['cate_id' => $cid, 'cate_name' => $this->cateNameById($cid), 'leaf' => $leaf, 'parent_name' => $parentName, 'parent_id' => null];
        }

        // ② 叶子类目同名/别名（开关及按键 ↔ 开关按键 这类差个连接符的也能对上）
        $leafKey = $this->normText($leaf);
        $leafHit = $this->findCateIdByKey($cateIndex, $leafKey);
        if ($leafHit > 0) {
            $cid = $leafHit;
            $pid = (int) $cateIndex['by_id'][$cid]['pid'];
            // 叶子名命中但父级对不上时，再找「父级名也对上」的同名分类（如两个「端子」挂在不同一级下）
            $parentKey = $this->normText($parentName);
            $parentWanted = $this->findCateIdByKey($cateIndex, $parentKey);
            if ($parentWanted > 0 && $pid !== $parentWanted) {
                foreach ($cateIndex['by_id'] as $id2 => $c2) {
                    if ($this->normText($c2['name']) === $leafKey && (int) $c2['pid'] === $parentWanted) {
                        return ['cate_id' => $id2, 'cate_name' => $c2['name'], 'leaf' => $leaf, 'parent_name' => $parentName, 'parent_id' => null];
                    }
                }
            }
            return ['cate_id' => $cid, 'cate_name' => $this->cateNameById($cid), 'leaf' => $leaf, 'parent_name' => $parentName, 'parent_id' => null];
        }

        // ③ 未命中：找一级分类（自动创建的挂靠点）——同样走别名归一
        $parentKey = $this->normText($parentName !== '' ? $parentName : $leaf);
        $parentId = 0;
        $parentHit = $this->findCateIdByKey($cateIndex, $parentKey);
        if ($parentHit > 0 && (int) $cateIndex['by_id'][$parentHit]['pid'] === 0) {
            $parentId = $parentHit;
        }
        return ['cate_id' => 0, 'cate_name' => '', 'leaf' => $leaf, 'parent_name' => $parentName !== '' ? $parentName : $leaf, 'parent_id' => $parentId > 0 ? $parentId : null];
    }

    /**
     * buildSpecDict：涉及的分类 → 规格检索表（整批一次，导入/预检共用）
     * tpls[cate_id]=[tplId…]  items[tplId][normTitle]={id,title}  opts[itemId][normValue]={id,value}
     */
    private function buildSpecDict(array $cateIds): array
    {
        $tpls = [];
        $tplIds = [];
        $items = [];
        $itemIds = [];
        if ($cateIds) {
            foreach (Db::name('goods_rule_tpl')->whereIn('cid', $cateIds)->order('id asc')->field('id,cid')->select() as $t) {
                $tpls[(int) $t['cid']][] = (int) $t['id'];
                $tplIds[] = (int) $t['id'];
            }
            if ($tplIds) {
                foreach (Db::name('goods_rule_item')->whereIn('rule_tpl_id', $tplIds)->order('id asc')->field('id,rule_tpl_id,title')->select() as $i) {
                    $items[(int) $i['rule_tpl_id']][$this->normText((string) $i['title'])] = ['id' => (int) $i['id'], 'title' => (string) $i['title']];
                    $itemIds[] = (int) $i['id'];
                }
            }
        }
        $opts = [];
        if ($itemIds) {
            // 按项分块查值，避免单条 SQL 过大
            foreach (array_chunk(array_unique($itemIds), 500) as $chunk) {
                foreach (Db::name('goods_rule_option')->whereIn('rule_item_id', $chunk)->order('id asc')->field('id,rule_item_id,value')->select() as $o) {
                    $opts[(int) $o['rule_item_id']][$this->normText((string) $o['value'])] = ['id' => (int) $o['id'], 'value' => (string) $o['value']];
                }
            }
        }
        return ['tpls' => $tpls, 'items' => $items, 'opts' => $opts];
    }

    /** matchSpecPair：一对参数 → ['tpl_id','item_id','val_id','val_name'] 或 null */
    private function matchSpecPair(array $pair, array $tplIds, array $dict): ?array
    {
        $tKey = $this->normText($pair['item']);
        $vKey = $this->normText($pair['value']);
        // 包装方式类参数：模板里项名可能是「包装方式/封装方式/包装单位」等，按关键字在模板里找对应项，而非死等「包装/方式」
        $isPack = $this->isPackItemName($pair['item']);
        foreach ($tplIds as $tplId) {
            $items = $dict['items'][$tplId] ?? [];
            $item = $isPack ? $this->findPackItem($items) : ($items[$tKey] ?? null);
            if (!$item) {
                continue;
            }
            $opt = $dict['opts'][$item['id']][$vKey] ?? null;
            if ($opt) {
                return ['tpl_id' => $tplId, 'item_id' => $item['id'], 'val_id' => $opt['id'], 'val_name' => $opt['value']];
            }
        }
        return null;
    }

    /** specItemExists：规格项在模板里是否存在（值是否存在不管）；包装类项按关键字在模板里找 */
    private function specItemExists(string $title, array $tplIds, array $dict): bool
    {
        $tKey = $this->normText($title);
        $isPack = $this->isPackItemName($title);
        foreach ($tplIds as $tplId) {
            $items = $dict['items'][$tplId] ?? [];
            if (isset($items[$tKey])) {
                return true;
            }
            if ($isPack && $this->findPackItem($items)) {   // 模板项叫「包装方式」但参数写「包装/方式」时也能识别为已存在
                return true;
            }
        }
        return false;
    }

    /** capPairs：预检缺失明细（['项'=>[值…]] → 键封顶 100、每键样例值封顶 30，附真实数量供前端提示） */
    private function capPairs(array $pairs, int $limit): array
    {
        $out = [];
        foreach ($pairs as $title => $values) {
            if (count($out) >= $limit) {
                break;
            }
            $unique = array_values(array_unique($values));
            $out[] = [
                'title'  => $title,
                'values' => array_slice($unique, 0, 200),
                'count'  => count($unique),
            ];
        }
        return $out;
    }

    /* ==================================================== 商品行组装 ==== */

    /**
     * pairsByCate：预检用——把行按「解析成功的分类」分组并归并参数对（去重），供规格字典匹配
     */
    private function pairsByCate(array $rows, array $cateIndex, array $mapIndex): array
    {
        $out = [];
        foreach ($rows as $r) {
            if ($r['cate'] === '') {
                continue;
            }
            $hit = $this->matchCate($r['cate'], $cateIndex, $mapIndex);
            if (empty($hit['cate_id'])) {
                continue;   // 分类没命中的行不参与规格预检（它的缺失已在分类清单里）
            }
            $cid = (int) $hit['cate_id'];
            if (!isset($out[$cid])) {
                $out[$cid] = [];
            }
            foreach ($this->goodsPairs($r) as $pair) {
                $key = $this->normText($pair['item']) . "\0" . $this->normText($pair['value']);
                if (!isset($out[$cid][$key])) {
                    $out[$cid][$key] = $pair;
                }
            }
        }
        return array_map('array_values', $out);
    }

    /** goodsPairs：一行 → 参与规格匹配的对（品牌打头 + 参数 + 包装/方式），同名同值去重 */
    private function goodsPairs(array $r): array
    {
        $pairs = [];
        if ($r['brand'] !== '') {
            $pairs[] = ['item' => '品牌', 'value' => $r['brand']];
        }
        foreach ($r['params'] as $p) {
            $pairs[] = ['item' => $p['item'], 'value' => $p['value']];
        }
        // 包装方式：值先归一化成标准单位再去匹配模板（如「盒装」→「盒装」、英文「Tape & Reel」→「编带」），项名统一用通用名，真正按分类匹配在 matchSpecPair 里做
        if ($r['bzdw'] !== '') {
            $pairs[] = ['item' => '包装/方式', 'value' => $this->normBzdw($r['bzdw'])];
        }
        $seen = [];
        $out = [];
        foreach ($pairs as $p) {
            $key = $this->normText($p['item']) . "\0" . $this->normText($p['value']);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $out[] = $p;
            }
        }
        return $out;
    }

    /**
     * buildGoodsRow：一行 → sp_goods 插入行 + 规格匹配结果（新品行）
     * attrs 直接按「品牌首项 + 参数 + 包装/方式」构造——它是 rule_selected 的超集，天然满足「写穿」口径
     */
    private function buildGoodsRow(array $p, int $productSource, ?array $specDict, string $now): array
    {
        $cateId = (int) $p['cate_res']['cate_id'];
        $catePid = (int) (Db::name('goods_cate')->where('id', $cateId)->value('pid') ?: 0);
        $catePid = $catePid > 0 ? $catePid : $cateId;   // 一级分类商品 cate_pid 取自己（全库口径）
        $cateIds = json_encode(array_values(array_unique([$catePid, $cateId])), JSON_UNESCAPED_SLASHES);

        // 规格匹配：命中的进筛选表，没命中的留在 attrs 展示（日志提示，不失败）
        $specRows = [];
        $miss = [];
        $gid = 0;
        if ($specDict && $p['pairs']) {
            $tplIds = $specDict['tpls'][$cateId] ?? [];
            $gid = (int) ($tplIds[0] ?? 0);
            foreach ($p['pairs'] as $pair) {
                $hit = $this->matchSpecPair($pair, $tplIds, $specDict);
                if ($hit) {
                    $specRows[] = $hit;
                } else {
                    $miss[] = $pair['item'] . ':' . $pair['value'];
                }
            }
        }

        // attrs：品牌首项 + 参数 + 包装/方式（与库内既有爬虫商品完全同构）
        $attrs = [];
        if ($p['brand'] !== '') {
            $attrs[] = ['name' => '品牌', 'value' => $p['brand']];
        }
        foreach ($p['params'] as $pa) {
            $attrs[] = ['name' => $pa['item'], 'value' => $pa['value']];
        }
        // 包装方式：attrs 展示名用该分类模板里的真实项名（如「封装方式」），值用归一化后的下拉框规范值
        if ($p['bzdw'] !== '') {
            $packName = $this->resolvePackItemName($cateId, $specDict);
            $attrs[] = ['name' => $packName, 'value' => $this->normBzdw($p['bzdw'])];
        }

        // rsku：只用「商品编号」列，不再读「关联(替代产品)型号」；rsku_hidden 与它同值
        $rsku = $p['cnum'] !== '' ? '|' . $p['cnum'] . '|' : '';
        $rskuHidden = $rsku;

        $seo = mb_substr($p['name'], 0, 150);

        $row = [
            'sku'            => $p['sku'],
            'name'           => $p['name'],
            'sub_name'       => '',
            'seller_id'      => (int) $p['seller_id'],
            'price'          => $p['price'],
            'highest_price'  => $p['highest'],
            'cost_price'     => '',
            'original_price' => '',
            'stock'          => $p['stock'],
            'moq'            => $p['moq'],
            'bzs'            => $p['bzs'],
            'bzdw'           => $this->normBzdw($p['bzdw']),
            'weight'         => $p['weight'],
            'sales'          => $p['sales'],
            'Product_Source' => $productSource,
            'code'           => function_exists('getEnFirstChars') ? getEnFirstChars($p['sku']) : '',
            'cate_id'        => $cateId,
            'cate_pid'       => $catePid,
            'cate_ids'       => $cateIds,
            'type'           => 1,
            'unit'           => 'PCS',
            'status'         => 2,
            'is_show'        => 1,
            'is_del'         => 2,
            'is_new'         => 2,
            'is_recommend'   => 2,
            'is_hot'         => 2,
            'isxian'         => 0,
            'isbrand'        => 0,
            'gid'            => $gid,
            'brand_id'       => $this->matchBrandId($p['brand']),
            'slider_image'   => json_encode([], JSON_UNESCAPED_SLASHES),
            'listprice'      => '',
            'logoimg'        => '',
            'epdf'           => '',
            'ppdf'           => '',
            'img2d'          => '',
            'img3d'          => '',
            'sgsimg'         => '',
            'comimg'         => '',
            'rsku'           => $rsku,
            'rsku_hidden'    => $rskuHidden,
            'beizhu'         => '',
            'spu'            => '',
            'glm'            => $p['glm'] ?? '',
            'pin'            => '[]',
            'seo_title'      => $seo,
            'seo_keywords'   => mb_substr($seo, 0, 250),
            'seo_desc'       => mb_substr($seo, 0, 250),
            'attrs'          => $attrs ? json_encode($attrs, JSON_UNESCAPED_UNICODE) : null,
            'create_time'    => $now,
            'update_time'    => $now,
        ];

        $brandNote = (int) $row['brand_id'] > 0 ? '品牌已关联' : '品牌未匹配(brand_id=0)';
        $sellerNote = (int) $row['seller_id'] > 0 ? '商户已挂' : '未挂商户(0)';
        $note = $this->cateNameById($cateId) . '；' . $sellerNote . '；' . $brandNote . '；'
            . '价格 ' . $this->fmtPrice($p['price']) . ' / 最高价 ' . $this->fmtPrice($p['highest'])
            . '；规格匹配 ' . (count($p['pairs']) - count($miss)) . '/' . count($p['pairs']);
        if ($miss) {
            // 未进筛选的参数最多展示 3 个，其余计数（明细在预检表里已经给过运营了）
            $note .= '（未进筛选：' . implode('、', array_slice($miss, 0, 3)) . (count($miss) > 3 ? ' 等 ' . count($miss) . ' 项' : '') . '）';
        }

        return ['row' => $row, 'spec_rows' => $specRows, 'spec_miss' => $miss, 'note' => $note];
    }

    /** matchBrandId：品牌 → sp_goods_brands.id（归一化精确，查不到 0；索引缓存） */
    private function matchBrandId(string $brand): int
    {
        if ($brand === '') {
            return 0;
        }
        if ($this->brandIdxCache === null) {
            $idx = [];
            foreach (Db::name('goods_brands')->field('id,name')->order('id asc')->select() as $b) {
                $key = $this->normText((string) $b['name']);
                if ($key !== '' && !isset($idx[$key])) {
                    $idx[$key] = (int) $b['id'];
                }
            }
            $this->brandIdxCache = $idx;
        }
        return (int) ($this->brandIdxCache[$this->normText($brand)] ?? 0);
    }

    private $brandIdxCache = null;

    /** buildSpecRows：一行商品 → 规格勾选表待插行（含 goods_id；同项同值去重） */
    private function buildSpecRows(array $p, int $goodsId, ?array $specDict): array
    {
        if (!$specDict) {
            return [];
        }
        $cateId = (int) $p['cate_res']['cate_id'];
        $tplIds = $specDict['tpls'][$cateId] ?? [];
        $out = [];
        $seen = [];
        foreach ($p['pairs'] as $pair) {
            $hit = $this->matchSpecPair($pair, $tplIds, $specDict);
            if (!$hit || isset($seen[$hit['item_id'] . "\0" . $hit['val_id']])) {
                continue;
            }
            $seen[$hit['item_id'] . "\0" . $hit['val_id']] = true;
            $out[] = [
                'goods_id'    => $goodsId,
                'item_id'     => $hit['item_id'],
                'val_id'      => $hit['val_id'],
                'val_name'    => $hit['val_name'],
                'tpl_id'      => $hit['tpl_id'],
                'category_id' => $cateId,
            ];
        }
        return $out;
    }

    /**
     * buildGoodsUpdateRow：重复 SKU 选「更新」时的覆盖列（不动 is_show/status/浏览收藏等运营字段）
     */
    private function buildGoodsUpdateRow(array $p, int $productSource, ?array $specDict): array
    {
        $cateId = (int) $p['cate_res']['cate_id'];
        $catePid = (int) (Db::name('goods_cate')->where('id', $cateId)->value('pid') ?: 0);
        $catePid = $catePid > 0 ? $catePid : $cateId;
        $gid = (int) ($specDict['tpls'][$cateId][0] ?? 0);

        $attrs = [];
        if ($p['brand'] !== '') {
            $attrs[] = ['name' => '品牌', 'value' => $p['brand']];
        }
        foreach ($p['params'] as $pa) {
            $attrs[] = ['name' => $pa['item'], 'value' => $pa['value']];
        }
        // 包装方式：attrs 展示名用该分类模板里的真实项名（如「封装方式」），值用归一化后的下拉框规范值
        if ($p['bzdw'] !== '') {
            $packName = $this->resolvePackItemName($cateId, $specDict);
            $attrs[] = ['name' => $packName, 'value' => $this->normBzdw($p['bzdw'])];
        }
        $row = [
            'name'           => $p['name'],
            'seller_id'      => (int) $p['seller_id'],
            'price'          => $p['price'],
            'highest_price'  => $p['highest'],
            'stock'          => $p['stock'],
            'moq'            => $p['moq'],
            'bzs'            => $p['bzs'],
            'bzdw'           => $this->normBzdw($p['bzdw']),
            'weight'         => $p['weight'],
            'sales'          => $p['sales'],
            'Product_Source' => $productSource,
            'cate_id'        => $cateId,
            'cate_pid'       => $catePid,
            'cate_ids'       => json_encode(array_values(array_unique([$catePid, $cateId])), JSON_UNESCAPED_SLASHES),
            'gid'            => $gid,
            'brand_id'       => $this->matchBrandId($p['brand']),
            'rsku'           => $p['cnum'] !== '' ? '|' . $p['cnum'] . '|' : '',
            'seo_title'      => mb_substr($p['name'], 0, 150),
            'seo_keywords'   => mb_substr($p['name'], 0, 250),
            'seo_desc'       => mb_substr($p['name'], 0, 250),
            'attrs'          => $attrs ? json_encode($attrs, JSON_UNESCAPED_UNICODE) : null,
            'update_time'    => now(),
        ];
        // 只有勾选盖楼码时才覆盖，避免不勾选的更新把已有盖楼码清空
        if (isset($p['glm']) && $p['glm'] !== '') {
            $row['glm'] = $p['glm'];
        }
        return $row;
    }

    /* ==================================================================== 资源 ==== */

    /**
     * dispatchResources：图片/PDF 分发——小批量图片同步下载，其余进后台队列
     *
     * @param string|null $intoDir 后台作业目录（资源任务与进度写在这里，前端轮询作业批次号才看得到）；null=同步模式自建内层批次
     * @return array{batch:string,total:int,queued_img:int,queued_pdf:int,inline_img:int}
     */
    private function dispatchResources(array $pending, array $idBySku, bool $downloadPdf, array &$log, ?string $intoDir = null): array
    {
        if ($intoDir !== null) {
            $dir = rtrim($intoDir, '/\\') . DIRECTORY_SEPARATOR;
            $batchId = basename(rtrim($intoDir, '/\\'));
        } else {
            $batchId = date('Ymd_His') . '_' . mt_rand(100, 999);
            $dir = $this->queueDir($batchId);
        }
        $tasks = [];
        $inlineImg = 0;
        $inlineFail = 0;

        $inline = count($pending) <= self::INLINE_IMAGE_MAX_ROWS;
        foreach ($pending as $p) {
            $goodsId = (int) ($idBySku[$p['sku']] ?? 0);
            if ($goodsId <= 0) {
                continue;   // 失败行/跳过行没有商品 id
            }
            if ($p['img'] !== '') {
                if ($inline) {
                    // 小批量：当场下载（每张几秒内），失败转队列等 worker 重试
                    if ($this->downloadGoodsImage($goodsId, $p['sku'], $p['img'])) {
                        $inlineImg++;
                    } else {
                        $inlineFail++;
                        $tasks[] = $this->task($goodsId, $p['sku'], 'img', $p['img']);
                    }
                } else {
                    $tasks[] = $this->task($goodsId, $p['sku'], 'img', $p['img']);
                }
            }
            if ($downloadPdf && $p['pdf'] !== '') {
                $tasks[] = $this->task($goodsId, $p['sku'], 'pdf', $p['pdf']);
            }
        }

        $queuedImg = 0;
        $queuedPdf = 0;
        if ($tasks) {
            if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                $log[] = $this->line(null, 'failed', '资源队列目录创建失败：' . $dir . '（' . count($tasks) . ' 个资源未排队，可重导补）');
            } else {
                $lines = '';
                foreach ($tasks as $t) {
                    if ($t['type'] === 'img') {
                        $queuedImg++;
                    } else {
                        $queuedPdf++;
                    }
                    $lines .= json_encode($t, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
                }
                @file_put_contents($dir . 'tasks.jsonl', $lines, LOCK_EX);
                self::writeProgress($dir, ['total' => count($tasks), 'done_ok' => 0, 'done_fail' => 0, 'pending' => count($tasks), 'updated_at' => now()]);
            }
        }

        $log[] = $this->line(null, 'inserted', $inline
            ? '图片已下载 ' . $inlineImg . ' 张' . ($inlineFail ? '（失败 ' . $inlineFail . ' 张已转后台队列）' : '')
            . '；PDF ' . ($downloadPdf ? '已排队 ' . $queuedPdf . ' 个' : '按勾选跳过') . '，后台每分钟消化'
            : '图片 ' . $queuedImg . ' 张、PDF ' . ($downloadPdf ? $queuedPdf . ' 个' : '按勾选跳过')
            . ' 已加入后台下载队列（批次 ' . $batchId . '，每分钟一批）');

        return ['batch' => $batchId, 'total' => count($tasks), 'queued_img' => $queuedImg, 'queued_pdf' => $queuedPdf, 'inline_img' => $inlineImg];
    }

    private function task(int $goodsId, string $sku, string $type, string $url): array
    {
        return ['id' => $sku . '|' . $type, 'goods_id' => $goodsId, 'sku' => $sku, 'type' => $type, 'url' => $url];
    }

    /**
     * imageTarget：图片任务目标解析（本地落点/DB 路径/是否已存在）——下载与回填解耦，worker 并行用
     */
    public function imageTarget(string $sku, string $url): array
    {
        $ext = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true)) {
            $ext = 'jpg';
        }
        $file = $this->skuDir($sku) . 'img_1.' . $ext;
        return [
            'file'   => $file,
            'dbPath' => '/storage/product/' . goods_safe_name($sku) . '/img_1.' . $ext,
            'exists' => is_file($file),
        ];
    }

    /** applyImageFields：图片就位后的字段回填（slider_image + logoimg 水印缓存 + media 元数据） */
    public function applyImageFields(int $goodsId, string $sku, string $dbPath): void
    {
        $logoimg = \app\common\service\WatermarkService::cacheUrlFor($dbPath) ?: $dbPath;
        $media = $this->mergeMedia($goodsId, ['type' => 'image', 'name' => basename($dbPath), 'path' => ltrim($dbPath, '/'), 'main' => 1, 'sort' => 0]);
        Db::name('goods')->where('id', $goodsId)->update([
            'slider_image' => json_encode([$dbPath], JSON_UNESCAPED_SLASHES),
            'logoimg'      => $logoimg,
            'media'        => $media,
            'update_time'  => now(),
        ]);
    }

    /** pdfTarget：PDF 任务目标解析（datasheet.pdf 落点/DB 路径/是否已存在） */
    public function pdfTarget(string $sku): array
    {
        $file = $this->skuDir($sku) . 'datasheet.pdf';
        return [
            'file'   => $file,
            'dbPath' => '/storage/product/' . goods_safe_name($sku) . '/datasheet.pdf',
            'exists' => is_file($file),
        ];
    }

    /** applyPdfFields：PDF 就位后的字段回填（epdf 存水印缓存地址、ppdf 存原图 + media 元数据） */
    public function applyPdfFields(int $goodsId, string $sku, string $dbPath): void
    {
        // ⚠ epdf 是「普通用户出口」，与 logoimg 同口径：直接存水印缓存地址
        //   （/storage/watermark_image_cache/<子目录>/datasheet_watermark.pdf），
        //   这样任何漏调 mapUrl() 的出口也不会把原图地址露出去；
        //   缓存实体由 WatermarkService::serve() 按需生成，mapUrl() 对缓存地址幂等（只重算版本令牌）
        $epdf = \app\common\service\WatermarkService::cacheUrlFor($dbPath) ?: $dbPath;
        $media = $this->mergeMedia($goodsId, ['type' => 'pdf', 'name' => 'datasheet.pdf', 'path' => ltrim($dbPath, '/'), 'main' => 1, 'sort' => 1]);
        Db::name('goods')->where('id', $goodsId)->update([
            'epdf'        => $epdf,
            'ppdf'        => $dbPath,
            'media'       => $media,
            'update_time' => now(),
        ]);
    }

    /**
     * downloadGoodsImage：下载图片并回填字段（串行便捷入口；worker 并行走 imageTarget + downloadTo + applyImageFields）
     */
    public function downloadGoodsImage(int $goodsId, string $sku, string $url): bool
    {
        $target = $this->imageTarget($sku, $url);
        if (!is_dir(dirname($target['file'])) && !@mkdir(dirname($target['file']), 0755, true) && !is_dir(dirname($target['file']))) {
            return false;
        }
        if (!$target['exists'] && !$this->downloadTo($url, $target['file'], 12, 10 * 1024 * 1024)) {
            return false;
        }
        $this->applyImageFields($goodsId, $sku, $target['dbPath']);
        return true;
    }

    /**
     * downloadGoodsPdf：下载 PDF 并回填字段（串行便捷入口；worker 并行走 pdfTarget + downloadTo + applyPdfFields）
     */
    public function downloadGoodsPdf(int $goodsId, string $sku, string $url): bool
    {
        $target = $this->pdfTarget($sku);
        if (!is_dir(dirname($target['file'])) && !@mkdir(dirname($target['file']), 0755, true) && !is_dir(dirname($target['file']))) {
            return false;
        }
        if (!$target['exists'] && !$this->downloadTo($url, $target['file'], 45, 60 * 1024 * 1024)) {
            return false;
        }
        $this->applyPdfFields($goodsId, $sku, $target['dbPath']);
        return true;
    }

    /** skuDir：public/storage/product/<归一化SKU>/（带尾部分隔符） */
    private function skuDir(string $sku): string
    {
        return rtrim(app()->getRootPath(), '/\\') . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'product' . DIRECTORY_SEPARATOR . goods_safe_name($sku) . DIRECTORY_SEPARATOR;
    }

    /**
     * absoluteUrl：把协议相对地址（//mm.digikey.com/xxx.pdf）补成 https 绝对地址。
     * 爬虫常把 <img src="//host/path"> 原样导出，curl 遇到 // 开头会直接报 malformed url。
     */
    public function absoluteUrl(string $url): string
    {
        $url = trim($url);
        if (strpos($url, '//') === 0) {
            return 'https:' . $url;
        }
        return $url;
    }

    /**
     * downloadTo：curl 拉取远端文件到本地（带 UA/按资源域名动态 Referer）；公开供 worker 并行调用
     */
    public function downloadTo(string $url, string $dest, int $timeout, int $maxBytes): bool
    {
        $url = $this->absoluteUrl($url);   // 协议相对地址统一补 https
        $fp = @fopen($dest, 'wb');
        if (!$fp) {
            return false;
        }
        $host = (string) parse_url($url, PHP_URL_HOST);
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL              => $this->absoluteUrl($url),
            CURLOPT_FILE             => $fp,
            CURLOPT_FOLLOWLOCATION   => true,
            CURLOPT_MAXREDIRS        => 3,
            CURLOPT_TIMEOUT          => $timeout,
            CURLOPT_CONNECTTIMEOUT   => 8,
            CURLOPT_USERAGENT        => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36',
            CURLOPT_REFERER          => $host !== '' ? 'https://' . $host . '/' : '',
            CURLOPT_SSL_VERIFYPEER   => false,
            CURLOPT_SSL_VERIFYHOST   => 0,
            CURLOPT_NOPROGRESS       => false,
            CURLOPT_PROGRESSFUNCTION => function ($ch, $dlTotal, $dlNow) use ($maxBytes) {
                return $maxBytes > 0 && $dlNow > $maxBytes ? 1 : 0;   // 超限中止下载
            },
        ]);
        $ok = curl_exec($ch) && curl_getinfo($ch, CURLINFO_RESPONSE_CODE) == 200;
        curl_close($ch);
        // ⚠ 先 fclose 再量大小：小文件在 stdio 缓冲区里时 filesize() 读到 0 会误判失败（并行 worker 同款坑）
        fclose($fp);
        clearstatcache(true, $dest);
        $ok = $ok && @filesize($dest) > 0;
        if (!$ok) {
            @unlink($dest);
        }
        return (bool) $ok;
    }

    /** mergeMedia：往 sp_goods.media（JSON 数组）里按 type+name 合并一条，返回新 JSON（无记录时新建） */
    private function mergeMedia(int $goodsId, array $entry): ?string
    {
        $raw = Db::name('goods')->where('id', $goodsId)->value('media');
        $list = $raw ? (array) json_decode((string) $raw, true) : [];
        $found = false;
        foreach ($list as $i => $it) {
            if (($it['type'] ?? '') === $entry['type'] && ($it['name'] ?? '') === $entry['name']) {
                $list[$i] = $entry;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $list[] = $entry;
        }
        return json_encode(array_values($list), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** queueDir：批次目录 runtime/crawler_import/<batchId>/（带尾分隔符） */
    private function queueDir(string $batchId): string
    {
        return self::batchDir($batchId);
    }

    /** writeProgress：写批次进度文件（合并写：新字段覆盖旧值、未写的字段保留，避免资源计数把 stage/summary 冲掉） */
    public static function writeProgress(string $dir, array $progress): void
    {
        $file = $dir . 'progress.json';
        $prev = [];
        if (is_file($file)) {
            $prev = (array) json_decode((string) @file_get_contents($file), true);
        }
        @file_put_contents($file, json_encode(array_merge($prev, $progress), JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    /** readProgress：读批次进度（无文件返回 null；附带 log.jsonl 尾部 60 行给前端展示） */
    public function readProgress(string $batchId): ?array
    {
        $dir = $this->queueDir($batchId);
        $file = $dir . 'progress.json';
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) @file_get_contents($file), true);
        if (!is_array($data)) {
            return null;
        }
        $logFile = $dir . 'log.jsonl';
        if (is_file($logFile)) {
            $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines) {
                $data['log_tail'] = array_values(array_filter(array_map(
                    fn ($l) => json_decode($l, true),
                    array_slice($lines, -60)
                )));
            }
        }
        return $data;
    }

    /** fmtPrice：日志用价格显示（去尾零） */
    private function fmtPrice(float $n): string
    {
        return rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.') ?: '0';
    }

    /** line：导入日志行（结构与标准导入一致，前端日志窗直接复用） */
    private function line(?array $r, string $status, string $msg): array
    {
        return [
            'row'    => $r ? ($r['sheet'] !== '' ? $r['sheet'] . ':' . $r['sheet_row'] : (string) $r['seq']) : '-',
            'sku'    => $r['sku'] ?? '',
            'name'   => $r['name'] ?? '',
            'status' => $status,
            'msg'    => $msg,
        ];
    }

    /* ==================================================================== 模板 ==== */

    /** buildCrawlerTemplateContent：爬虫数据模板（20 列表头 + 填写说明 sheet），列名与爬虫导出完全一致可回导 */
    public function buildCrawlerTemplateContent(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('爬虫数据');

        $headers = ['商品编号', '型号', '品牌', '公司名称', '公司logo', '品牌网址', '品牌简介', '类目', '商品描述',
            '库存', '近期销量', '最小起订', '包装方式', '包装规格', '单价', '价格梯度', '毛重', '图片链接',
            '数据手册PDF链接', '参数'];
        foreach ($headers as $i => $h) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($letter . '1', $h);
            $sheet->getColumnDimension($letter)->setWidth(18);
        }
        $sheet->getStyle('A1:T1')->applyFromArray([
            'font' => ['color' => ['rgb' => 'FFFFFF'], 'size' => 12, 'bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F497D']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $help = $spreadsheet->createSheet();
        $help->setTitle('填写说明');
        $help->fromArray(['Excel 列', '落库字段', '说明'], null, 'A1');
        $help->getStyle('A1:C1')->applyFromArray([
            'font' => ['color' => ['rgb' => 'FFFFFF'], 'bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F497D']],
        ]);
        $helpRows = [
            ['商品编号', 'rsku / rsku_hidden', '竖线包裹存替代料 |C277696|'],
            ['型号', 'sku', '产品料号，重复判断键'],
            ['品牌', 'seller_id / brand_id / attrs', '匹配 sp_seller.name（决定商户）与 sp_goods_brands；attrs 首项'],
            ['公司名称', 'sp_seller.fname', '回填匹配商户的副标题（只填空）'],
            ['公司logo', 'sp_seller.shop_logo', '回填匹配商户的店铺logo（只填空）'],
            ['品牌网址', 'sp_seller.web', '回填匹配商户的网址（只填空）'],
            ['品牌简介', 'sp_seller.desc', '回填匹配商户的店铺简介（只填空）'],
            ['类目', 'cate_id / cate_pid / cate_ids', 'sp_cate_source_map 路径匹配 → 兜底叶子同名 → 都不中可预检新建'],
            ['商品描述', 'name / seo_*', '商品名称，并同步 SEO 三项'],
            ['库存', 'stock', '整数'],
            ['近期销量', 'sales', '整数'],
            ['最小起订', 'moq', '整数'],
            ['包装方式', 'bzdw', '同时并入 attrs「包装/方式」'],
            ['包装规格', 'bzs', '提取数字，如 6000袋 → 6000'],
            ['单价', 'price 兜底', '价格梯度缺失时用此列；正常以梯度最大数量档为准'],
            ['价格梯度', 'highest_price', '取数量最高一档价 ×0.95；listprice 留空由前台生成梯度'],
            ['毛重', 'weight', 'kg，提取数值'],
            ['图片链接', 'slider_image / logoimg / media', '服务器下载 /storage/product/<型号>/img_1.jpg，logoimg 走水印缓存'],
            ['数据手册PDF链接', 'epdf / ppdf / media', '后台队列下载 datasheet.pdf'],
            ['参数', 'attrs + sp_goods_rule_selected', '「项:值」分号分隔；尽力匹配分类规格模板进前台筛选'],
        ];
        $help->fromArray($helpRows, null, 'A2');
        foreach (['A' => 20, 'B' => 34, 'C' => 66] as $letter => $w) {
            $help->getColumnDimension($letter)->setWidth($w);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();
        $spreadsheet->disconnectWorksheets();
        return (string) $content;
    }
}
