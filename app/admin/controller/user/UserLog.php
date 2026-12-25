<?php
// +----------------------------------------------------------------------
// | 用户日志：购物车 / 下载记录 / 浏览历史 / 网站访问（nshop_tp8_v2）
// | 后台独立信息单用 sp_cart.type=5，与前台 type=1/2/3/4 隔离
// +----------------------------------------------------------------------

use app\admin\controller\Base;
namespace app\admin\controller\user;

use app\common\service\ExcleService;
use app\common\model\goods\Goods;
use think\facade\Db;

class UserLog extends Base
{
    /**
     * index：按 type 返回四类用户行为日志的统一分页入口；只查询、不写入
     * 参数：type=cart|down|footprint|site，user_id/keyword/goods_id/time[0]/time[1] 可选
     */
    public function index()
    {
        // 从 query/form 读取全部参数（后台 POST 走表单编码）
        $param = input('param.');
        // 取日志类型，非法值兜底为购物车
        $type = (string)($param['type'] ?? 'cart');
        // 只允许四种已知类型，避免拼出未知表
        if (!in_array($type, ['cart', 'down', 'footprint', 'site'], true)) {
            // 类型不合法就按购物车处理
            $type = 'cart';
        }
        // 每页条数兜底 20
        $limit = intval($param['limit'] ?? 20);
        // 非正数用默认值，上限 100 防止一次拉太多
        $limit = $limit > 0 ? min($limit, 100) : 20;
        // 当前页兜底 1
        $page = max(1, intval($param['page'] ?? 1));

        // 按类型组装查询对象（含联表、筛选、排序）
        $query = $this->buildQuery($type, $param);
        // 执行分页查询
        $pager = $query->paginate(['list_rows' => $limit, 'page' => $page]);

        // 返回给页面的字段一律放 data 里（request 拦截器只透传 data）
        return jsonReturn(0, 'success', [
            // 当前页数据行
            'list' => $pager->items(),
            // 总条数
            'total' => $pager->total()
        ]);
    }

    /**
     * buildQuery：按日志类型选主表并联用户/商品表，再统一套用筛选条件
     * 三张表的用户字段与时间字段不同，在这里归一化；必须由 index 调用
     */
    private function buildQuery(string $type, array $param)
    {
        // 先按类型分支设置主表、别名、时间表达式与商品ID字段
        if ($type === 'cart') {
            // 购物车主表 sp_cart：只看 type=1 购物车与 type=5 后台信息单，和前台 2/3/4 隔离
            $inner = Db::name('cart')->alias('ci')
                // 取需要的列，max(id) 用于同用户同商品只留最新一条
                ->field('ci.user_id, ci.goods_id, MAX(ci.id) AS max_id')
                // 只查购物车与后台信息单
                ->whereIn('ci.type', [1, 5])
                // 按用户+商品去重，同一用户同一商品只保留一条
                ->group('ci.user_id, ci.goods_id')
                // 构建子查询
                ->buildSql();
            // 外层用子查询关联回主表，拿到完整行；group by 后仍需把 type=5 的信息单排在前面
            $query = Db::name('cart')->alias('c')
                // 带出用户昵称/手机号/用户名与商品图片/料号
                ->field('c.*, u.nickname, u.phone, u.username, g.name AS goods_name, g.sku AS goods_sku, g.slider_image AS goods_image')
                // 联去重后的子查询，保证同用户同商品只有一条
                ->join([$inner => 'd'], 'd.max_id = c.id', 'inner')
                // 联用户表取用户身份
                ->leftJoin('user u', 'u.id = c.user_id')
                // 联商品表取商品名/料号/图片
                ->leftJoin('goods g', 'g.id = c.goods_id');
            // 时间筛选按加购时间
            $timeField = 'c.create_time';
            // 商品ID字段
            $goodsField = 'c.goods_id';
            // 用户ID字段
            $userField = 'c.user_id';
            // 排序主键
            $idField = 'c.id';
        } elseif ($type === 'down') {
            // 下载记录主表 sp_down：用户字段是 uid，且 create_time 存的是 Unix 时间戳字符串
            $downTime = "IF(d.create_time REGEXP '^[0-9]+$', FROM_UNIXTIME(CAST(d.create_time AS UNSIGNED)), d.create_time)";
            // 查询时把时间戳转成可读时间，同时带出用户、商品名/料号/图片；pid 统一成 goods_id 供前端展示与加购
            $query = Db::name('down')->alias('d')
                ->field("d.*, d.pid AS goods_id, d.uid AS user_id, {$downTime} AS time_text, u.nickname, u.phone, u.username, g.name AS goods_name, g.sku AS goods_sku, g.slider_image AS goods_image")
                // 联用户表
                ->leftJoin('user u', 'u.id = d.uid')
                // 联商品表，pid 就是商品ID
                ->leftJoin('goods g', 'g.id = d.pid');
            // 时间筛选走转换后的表达式（别名不能用于 WHERE）
            $timeField = $downTime;
            // 商品ID字段
            $goodsField = 'd.pid';
            // 用户ID字段
            $userField = 'd.uid';
            // 排序主键
            $idField = 'd.id';
        } elseif ($type === 'site') {
            // 网站访问主表 sp_site_visit：登录用户 user_id>0，游客 user_id=0 按 IP 记录，按天聚合 count
            $query = Db::name('site_visit')->alias('sv')
                // 带出用户身份；游客行 nickname/phone/username 为空
                ->field('sv.*, u.nickname, u.phone, u.username')
                // 联用户表取用户身份
                ->leftJoin('user u', 'u.id = sv.user_id');
            // 时间筛选按最近访问时间
            $timeField = 'sv.update_time';
            // 网站访问没有商品维度，占位避免后续引用未定义变量
            $goodsField = 'sv.id';
            // 用户ID字段
            $userField = 'sv.user_id';
            // 排序主键
            $idField = 'sv.id';
        } else {
            // 浏览历史主表 sp_user_pv：商品详情浏览事件写这里，sp_user_footprint 无调用方故为空表
            $query = Db::name('user_pv')->alias('pv')
                // 带出用户身份、商品名/料号/价格/轮播图，前端统一按商品单元格展示
                ->field('pv.*, u.nickname, u.phone, u.username, g.name AS goods_name, g.sku AS goods_sku, g.price AS goods_price, g.slider_image AS goods_image')
                // 联用户表
                ->leftJoin('user u', 'u.id = pv.user_id')
                // 联商品表
                ->leftJoin('goods g', 'g.id = pv.goods_id');
            // 时间筛选按创建时间
            $timeField = 'pv.create_time';
            // 商品ID字段
            $goodsField = 'pv.goods_id';
            // 用户ID字段
            $userField = 'pv.user_id';
            // 排序主键
            $idField = 'pv.id';
        }

        // 传了用户ID才加条件，强转整数避免空串与非数字
        if (!empty($param['user_id'])) {
            // 精确匹配该用户
            $query->where($userField, intval($param['user_id']));
        }

        // 用户关键词：模糊匹配昵称/手机号/用户名三者之一
        if (!empty($param['keyword'])) {
            // 去掉首尾空格，全空格就没必要查
            $kw = trim((string)$param['keyword']);
            // 非空才加条件
            if ($kw !== '') {
                // 必须用闭包包住多个 OR，否则会和外层的 user_id/goods_id 条件串成一大串 OR
                $query->where(function ($q) use ($kw, $type) {
                    // TP8 里 whereOr 传数组会被渲染成 AND，这里必须用标量三参写法
                    $q->where('u.nickname', 'like', '%' . $kw . '%')
                        // 手机号也参与模糊匹配
                        ->whereOr('u.phone', 'like', '%' . $kw . '%')
                        // 用户名也参与模糊匹配
                        ->whereOr('u.username', 'like', '%' . $kw . '%');
                    // 网站访问页额外支持按 IP 模糊匹配游客
                    if ($type === 'site') {
                        // IP 也参与模糊匹配
                        $q->whereOr('sv.ip', 'like', '%' . $kw . '%');
                    }
                });
            }
        }

        // 传了商品ID才加条件，强转整数；网站访问没有商品维度，忽略该条件
        if (!empty($param['goods_id']) && $type !== 'site') {
            // 精确匹配该商品
            $query->where($goodsField, intval($param['goods_id']));
        }

        // 时间范围：前端传 time[0] / time[1]
        if (!empty($param['time']) && is_array($param['time']) && count($param['time']) === 2) {
            // 起点时间
            $start = (string)$param['time'][0];
            // 结束时间
            $end = (string)$param['time'][1];
            // 两端都非空才加条件
            if ($start !== '' && $end !== '') {
                // sp_down 的时间是表达式，只能用 whereRaw；其余用普通 between
                if ($type === 'down') {
                    // 参数化绑定，不拼字符串进 SQL
                    $query->whereRaw($timeField . ' BETWEEN ? AND ?', [$start, $end]);
                } else {
                    // 普通 datetime 字段
                    $query->where($timeField, 'between', [$start, $end]);
                }
            }
        }

        // 统一按主键倒序，最新的在前
        $query->order($idField, 'desc');
        // 交回 index 做分页
        return $query;
    }

    /**
     * addInfoSheet：把日志里勾选的商品批量加入指定用户的后台信息单（type=5）
     * 直接写 sp_cart 的 type=5，与前台 type=2/3/4 隔离；同用户同商品只累加数量
     * 参数：items=JSON 数组，每项 {user_id, goods_id}；items 为空或超过 100 条直接拒绝
     * 返回 ids：本次写入或累加的 type=5 行ID，前端据此只展示本次生成的商品
     */
    public function addInfoSheet()
    {
        // 从 POST 读取勾选行，前端用 JSON 字符串传数组（后台接口是表单编码）
        $raw = input('post.items', '');
        // 兼容直接传数组的情况
        $items = is_array($raw) ? $raw : json_decode((string)$raw, true);
        // 必须是非空数组，否则不让调用
        if (!is_array($items) || empty($items)) {
            // 没勾商品直接返回错误
            return jsonReturn(-1, '请先勾选要加入的商品');
        }
        // 一次最多 100 条，避免运营误操作把整页几千条灌进信息单
        if (count($items) > 100) {
            // 超量直接拒绝
            return jsonReturn(-1, '一次最多加入 100 个商品');
        }

        // 商品模型，用于校验商品存在并取价格/料号/图片
        $goodsModel = new Goods();
        // 成功条数
        $ok = 0;
        // 失败条数
        $fail = 0;
        // 失败原因样例（最多留 3 条，避免响应体过大）
        $errors = [];
        // 本次写入或累加的 type=5 行ID，回给弹窗精确取数
        $ids = [];
        // 逐条处理，单条失败不影响其它商品
        foreach ($items as $item) {
            // 目标用户ID，必须是正整数
            $uid = intval($item['user_id'] ?? 0);
            // 商品ID，必须是正整数
            $gid = intval($item['goods_id'] ?? 0);
            // 任一 ID 非法就计数失败并跳过
            if ($uid <= 0 || $gid <= 0) {
                // 失败数加一
                $fail++;
                // 继续处理下一条
                continue;
            }
            // 商品必须存在且未删除，避免写入脏数据
            $goods = $goodsModel->where('id', $gid)->where('is_del', 2)->find();
            // 找不到商品就记失败
            if (empty($goods)) {
                // 失败数加一
                $fail++;
                // 记下失败原因
                if (count($errors) < 3) $errors[] = $gid . ':商品不存在';
                // 处理下一条
                continue;
            }
            // 取价格：后台信息单默认按商品 10+ 档单价，与前台口径一致
            $price = (float)goodsLadderPrice($goods->toArray(), 10, '');
            // 先查该用户是否已有同商品的 type=5 行
            $exist = Db::name('cart')->where([
                // 目标用户
                'user_id' => $uid,
                // 商品ID
                'goods_id' => $gid,
                // 后台信息单
                'type' => 5
            ])->find();
            // 已有就累加数量与总价
            if ($exist) {
                // 记下本次累加的行ID
                $ids[] = intval($exist['id']);
                // 数量加一
                Db::name('cart')->where('id', $exist['id'])->update([
                    // 累加数量
                    'goods_num' => intval($exist['goods_num']) + 1,
                    // 按单价重算小计
                    'total_amount' => $price * (intval($exist['goods_num']) + 1),
                    // 更新时间
                    'update_time' => now()
                ]);
            } else {
                // 没有就插入一条 type=5 记录，并取新行ID给弹窗用
                $newId = Db::name('cart')->insertGetId([
                    // 目标用户
                    'user_id' => $uid,
                    // 商品ID
                    'goods_id' => $gid,
                    // 商品名
                    'title' => $goods['name'],
                    // 料号
                    'sku' => $goods['sku'],
                    // 封面图
                    'images' => goods_display_img($goods['logoimg'] ?? '', $goods['slider_image']),
                    // 原价
                    'original_price' => $goods['original_price'],
                    // 单价
                    'price' => $price,
                    // 数量
                    'goods_num' => 1,
                    // 小计
                    'total_amount' => $price,
                    // 规格id
                    'rule_id' => 0,
                    // 规格文本
                    'rule_text' => '',
                    // 创建时间
                    'create_time' => now(),
                    // 更新时间
                    'update_time' => now(),
                    // 后台信息单类型
                    'type' => 5,
                    // pin 位留空
                    'pin' => ''
                ]);
                // 记下本次插入的行ID
                $ids[] = intval($newId);
            }
            // 成功数加一
            $ok++;
        }

        // 返回统计结果，前端据此提示成功/失败条数
        return jsonReturn(0, 'success', [
            // 成功加入的商品数
            'ok' => $ok,
            // 失败的商品数
            'fail' => $fail,
            // 失败原因样例
            'errors' => $errors,
            // 本次写入的信息单行ID，去重后给弹窗精确取数
            'ids' => array_values(array_unique($ids))
        ]);
    }

    /**
     * saveInfoSheetItem：后台信息单（type=5）行改价/改数量，小计按单价×数量同步重算
     */
    public function saveInfoSheetItem()
    {
        // 从 POST 读取行ID并转整数
        $id = intval(input('post.id', 0));
        // 从 POST 读取单价并转浮点
        $price = floatval(input('post.price', 0));
        // 从 POST 读取数量并转整数
        $num = intval(input('post.num', 0));
        // 单价不能为负，避免异常金额
        if ($price < 0) {
            // 直接返回错误
            return jsonReturn(-1, '单价不能小于 0');
        }
        // 数量至少为 1，避免出现空行
        if ($num < 1) {
            // 直接返回错误
            return jsonReturn(-1, '数量至少为 1');
        }
        // 只查 type=5 行，避免误改前台单据
        $row = Db::name('cart')->where(['id' => $id, 'type' => 5])->find();
        // 找不到就报错
        if (empty($row)) {
            // 直接返回错误
            return jsonReturn(-1, '信息单商品不存在');
        }
        // 更新单价、数量、小计与更新时间
        Db::name('cart')->where('id', $id)->update([
            // 新单价
            'price' => $price,
            // 新数量
            'goods_num' => $num,
            // 小计按新单价×新数量重算
            'total_amount' => $price * $num,
            // 更新时间
            'update_time' => now()
        ]);
        // 返回成功
        return jsonReturn(0, 'success');
    }

    /**
     * infoSheetList：读取后台信息单（type=5）商品列表，供生成信息单弹窗展示
     * 参数：ids=本次写入的行ID逗号串（可选，优先）；user_id 用户ID（可选，仅在无 ids 时生效）
     */
    public function infoSheetList()
    {
        // 读取本次写入的行ID，兼容逗号串与数组两种传法
        $rawIds = input('param.ids', '');
        // 统一转成正整数并丢掉空值/0，避免非法值进 SQL
        $ids = array_values(array_filter(array_map('intval', is_array($rawIds) ? $rawIds : explode(',', (string)$rawIds))));
        // 组装查询：只查 type=5
        $query = Db::name('cart')->alias('c')
            // 带出商品名/料号/图片
            ->field('c.*, g.name AS goods_name, g.sku AS goods_sku, g.slider_image AS goods_image')
            // 联商品表
            ->leftJoin('goods g', 'g.id = c.goods_id')
            // 后台信息单
            ->where('c.type', 5);
        // 传了行ID就只取本次生成的商品，避免弹窗混入历史信息单
        if (!empty($ids)) {
            // 按ID精确取，仍然限定 type=5
            $query->whereIn('c.id', $ids);
        } else {
            // 没传行ID才按用户ID过滤，兼容旧调用
            $uid = intval(input('param.user_id', 0));
            // 传了用户ID就按用户过滤
            if ($uid > 0) {
                // 精确匹配用户
                $query->where('c.user_id', $uid);
            }
        }
        // 按 id 倒序取，最多 200 条
        $list = $query->order('c.id', 'desc')->limit(200)->select()->toArray();
        // 查当前操作人上次保存的表单，回填弹窗
        $adminId = intval(request()->adminUserId ?? 0);
        // 按操作人取最近一条表单
        $form = Db::name('userlog_info_sheet')->where('admin_id', $adminId)->order('id', 'desc')->find();
        // 没保存过就返回空对象
        $form = $form ?: [];
        // 返回列表与表单
        return jsonReturn(0, 'success', [
            // 商品列表
            'list' => $list,
            // 表单数据
            'form' => $form
        ]);
    }

    /**
     * saveInfoSheetForm：保存生成信息单弹窗里的表单数据（公司名称/联系人等）
     * 每个操作人保留最新一条，下次打开弹窗自动回填
     */
    public function saveInfoSheetForm()
    {
        // 直接取 POST 参数
        $param = input('post.');
        // 操作人ID来自 JWT 上下文
        $adminId = intval(request()->adminUserId ?? 0);
        // 关联的用户ID
        $uid = intval($param['user_id'] ?? 0);
        // 组装表单字段，全部用字符串兜底
        $data = [
            // 关联用户
            'user_id' => $uid,
            // 操作人
            'admin_id' => $adminId,
            // 公司名称
            'name' => (string)($param['name'] ?? ''),
            // 联系人
            'username' => (string)($param['username'] ?? ''),
            // 联系电话
            'tel' => (string)($param['tel'] ?? ''),
            // 传真电话
            'fax' => (string)($param['fax'] ?? ''),
            // 联系地址
            'address' => (string)($param['address'] ?? ''),
            // 网络联系方式
            'po' => (string)($param['po'] ?? ''),
            // 交货地址
            'address1' => (string)($param['address1'] ?? ''),
            // 付款地址
            'address2' => (string)($param['address2'] ?? ''),
            // 模板：只允许 1/2
            'ctype' => in_array(intval($param['ctype'] ?? 1), [1, 2], true) ? intval($param['ctype']) : 1,
            // 更新时间
            'update_time' => now()
        ];
        // 查该操作人是否已保存过表单
        $exist = Db::name('userlog_info_sheet')->where('admin_id', $adminId)->find();
        // 有就更新
        if ($exist) {
            // 按主键更新
            Db::name('userlog_info_sheet')->where('id', $exist['id'])->update($data);
            // 记下表单ID
            $formId = $exist['id'];
        } else {
            // 没有就插入，补创建时间
            $data['create_time'] = now();
            // 插入并取主键
            $formId = Db::name('userlog_info_sheet')->insertGetId($data);
        }
        // 返回保存结果
        return jsonReturn(0, 'success', ['id' => $formId]);
    }

    /**
     * exportInfoSheet：按当前选择的单据模板导出后台信息单 Excel（type=5）
     * docType=2 报价单 / 3 样品单 / 4 采购单，复用 ExcleService 对应模板，不写 sp_cart
     */
    public function exportInfoSheet(ExcleService $excleService)
    {
        // 读取要导出的单据类型：2 报价单 / 3 样品单 / 4 采购单
        $docType = intval(input('post.docType', 2));
        // 按类型取模板标题，非法值按报价单处理
        $docTitle = [2 => '报价单', 3 => '样品单', 4 => '采购单'][$docType] ?? '报价单';
        // 取勾选的 sp_cart 行 id（弹窗里勾了哪些就导哪些）
        $rawIds = input('post.ids', '');
        // 兼容数组与逗号串
        $ids = is_array($rawIds) ? $rawIds : array_filter(explode(',', (string)$rawIds));
        // 没勾商品就报错
        if (empty($ids)) {
            // 直接返回错误
            return jsonReturn(-1, '请先勾选要生成信息单的商品');
        }
        // 查这些行，必须是 type=5，避免误把前台数据导进来
        $rows = Db::name('cart')->whereIn('id', $ids)->where('type', 5)->select()->toArray();
        // 没有有效行就报错
        if (empty($rows)) {
            // 直接返回错误
            return jsonReturn(-1, '没有可导出的后台信息单商品');
        }
        // 取商品详情，补 quota 模板需要的 listprice/unit/sku
        $goodsModel = new Goods();
        // 组装导出数据
        $exportData = [];
        // 逐行补齐商品字段
        foreach ($rows as $row) {
            // 取商品资料
            $goods = $goodsModel->findOne(['id' => $row['goods_id']], 'listprice,sku,unit,attrs')['data'];
            // 拼一条导出行
            $item = $row;
            // 价格梯度
            $item['listprice'] = json_decode($goods['listprice'] ?? '', true) ?: [];
            // 料号
            $item['sku'] = $goods['sku'] ?? $row['sku'];
            // 单位
            $item['unit'] = $goods['unit'] ?? '';
            // 加入导出数组
            $exportData[] = $item;
        }
        // 表单参数按 ExcleService 的键名透传
        $formParam = [
            // 公司名称
            'name' => input('post.name', ''),
            // 联系人
            'username' => input('post.username', ''),
            // 联系电话
            'tel' => input('post.tel', ''),
            // 传真
            'fax' => input('post.fax', ''),
            // 联系地址
            'address' => input('post.address', ''),
            // 网络联系方式
            'po' => input('post.po', ''),
            // 交货地址
            'address1' => input('post.address1', ''),
            // 付款地址
            'address2' => input('post.address2', ''),
            // 税务选项，仅本次导出用，不写表单表
            'tax' => input('post.tax', ''),
            // 付款选项，仅本次导出用，不写表单表
            'pay' => input('post.pay', ''),
            // 模板
            'ctype' => intval(input('post.ctype', 1))
        ];
        // 顺手保存表单，方便下次回填
        $this->saveInfoSheetForm();
        // 文件名按所选单据口径
        $fname = '华宇创-' . $docTitle . date('Y.m.dHis', time());
        // 调用前台同一套模板导出
        $excleService->exportExcel($exportData, $fname, $docTitle, $formParam['ctype'], $formParam);
    }
}
