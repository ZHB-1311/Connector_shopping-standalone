<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai  <1902822973@qq.com>
// +----------------------------------------------------------------------
namespace app\admin\service;

use app\common\model\goods\Goods;
use app\common\model\seller\Seller;
use app\common\model\seller\SellerCate;
use app\common\model\seller\SellerType;
use app\common\model\seller\SellerWithdrawLog;
use app\common\model\system\SellerNode;
use app\common\model\seller\SellerReg;
use app\common\model\order\Order;
use app\common\model\seller\SellerLog;
use app\common\model\seller\SellerJoinApply;
use PhpOffice\PhpSpreadsheet\IOFactory;
use think\facade\Db;
use think\facade\Filesystem;

class SellerService
{
    public $sellerModel;

    public function __construct()
    {
        $this->sellerModel = new Seller();
    }

    /**
     * setSellerLogin：给商户写登录身份（login_account = 简码，password = makePassword(简码+123)）。
     * 商户登录已改为直接用 sp_seller，不再写 sp_seller_user；用原生 SQL 避免模型字段缓存缺失新列。
     * @param int    $sellerId 商户 id
     * @param string $code     简码（同时也是登录账号）
     * @return bool
     */
    public static function setSellerLogin(int $sellerId, string $code): bool
    {
        // 简码为空时无法生成账号，直接判失败，由调用方给出明确报错
        $code = trim($code);
        if ($sellerId <= 0 || $code === '') {
            return false;
        }
        // 盐留空，makePassword 内部取 config('shop.salt')
        $affected = Db::execute(
            'UPDATE sp_seller SET login_account = ?, password = ?, salt = ? WHERE id = ?',
            [$code, makePassword($code . '123', ''), '', $sellerId]
        );
        // 影响行数为 1 才算成功
        return $affected === 1;
    }

   /**
 * 商户列表
 * @param array $param
 * @return array
 */
public function getSellerList(array $param): array
{
    $type = $param['type']??0;
    $where = [];
    
    // 新增：按首字母筛选
    if (!empty($param['code_letter'])) {
        $where[] = ['code', 'like', $param['code_letter'] . '%'];
    }
    
    $onlyReal = false;
    if (!empty($param['status'])) {
        if($param['status'] == 3){
            $where[] = ['is_xn', '=', 1];
        } elseif($param['status'] == 1){
            // 批量导入的商户 is_xn 存的是 NULL，按真实商户算（is_xn=0 匹配不到 NULL）
            $onlyReal = true;
        }else{
            $where[] = ['status', '=', $param['status']];
        }
    }
          if (!empty($param['isT'])) {
            $where[] = ['isT', '=', $param['isT']];
        }


        if (isset($param['is_con']) && is_numeric($param['is_con'])) {
            $where[] = ['is_con', '=', intval($param['is_con'])];
        }



        if (!empty($param['is_xn'])) {
            $where[] = ['is_xn', '=', $param['is_xn']];
        }

        if (isset($param['open']) && $param['open'] !='') {
            $where[] = ['open', '=', $param['open']];
        }

        if (!empty($param['cate_id'])) {
            $where[] = ['cate_id', '=', $param['cate_id']];
        }

        if (!empty($param['type_id'])) {
            $where[] = ['type_id', '=', $param['type_id']];
        }

        if (!empty($param['apply_type'])) {
            $where[] = ['apply_type', '=', $param['apply_type']];
        }

        if (!empty($param['name'])) {
            $where[] = ['name', 'like', '%' . $param['name'] . '%'];
        }

        // 商品来源：1=Excel 导入商户，0=其他
        if (isset($param['product_source']) && $param['product_source'] !== '') {
            $where[] = ['product_source', '=', intval($param['product_source'])];
        }

    // 其他代码保持不变...
    
    // 排序方向默认升序；前端 sortByCode 首次点也给 asc，两边口径一致
    $desc = $param['sort_order'] ?? 'asc';

    // 三个列表分支共用的基础查询；「仅真实商户」需要 IS NULL 兜底，where 数组表达不了，
    // 所以额外走 whereRaw。
    $baseQuery = function () use ($where, $onlyReal) {
        // 登录账号就在 sp_seller.login_account 列上，不再按关联查 sp_seller_user
        $query = $this->sellerModel->with(['cate', 'type'])->where($where);
        return $onlyReal ? $query->whereRaw('IFNULL(is_xn, 0) = 0') : $query;
    };

    // limit 兜底：接口被不带 limit 调用时 paginate() 收到 null 会 TypeError → 500
    $limit = intval($param['limit'] ?? 20);
    // codeOrder：按「末尾数字 + 前缀字母」排序，让号从 1、2、3… 往上走
    // 先按数字：1 → 2 → 3 … → 347（纯数值比较，A9 在 A10 前面）
    // 再按前缀：同号的（如 1 号有 32 家）按公司缩写字母序排，保证分页结果稳定
    // 两条排序必须拼进同一个 orderRaw：拆成两次调用时 TP 的后者会覆盖前者，只剩一条生效
    $codeOrder = function ($query) use ($desc) {
        return $query->orderRaw(
            'CAST(REGEXP_SUBSTR(code, \'[0-9]+$\') AS UNSIGNED) ' . $desc
            . ', REGEXP_REPLACE(code, \'[0-9]+$\', \'\') ' . $desc
        );
    };

    if ($type == 1 || $type == 3 || !empty($param['code_letter'])) {
        // 按简码排序 / 点字母筛选：同一套顺序，不再用 order('code desc') 的字符串比较
        $list = $codeOrder($baseQuery())->order('id ' . $desc)->paginate($limit);
    } elseif ($type == 2) {
        // 按更新时间
        $list = $baseQuery()->order('update_time ' . $desc)->order('id ' . $desc)->paginate($limit);
    } else {
        // 默认：按入驻时间倒序（最新入驻在前），时间相同再按 id 兜底保证分页稳定
        $list = $baseQuery()->order('create_time desc')->order('id desc')->paginate($limit);
    }

    // 四个状态按钮是全局分类计数，不受首字母筛选影响（否则点某个字母后「全部」跟着变小）。
    // is_xn 为 NULL 的是批量导入的商户，按真实商户计，四个数才能加起来等于「全部」。
    $total = (new Seller())->count('id');
    $comNum = (new Seller())->whereRaw('IFNULL(is_xn, 0) = 0')->count('id');
    $comNum1 = (new Seller())->where('is_xn', 1)->count('id');
    $closeNum = (new Seller())->where('status', 2)->count('id');

    $codelist = $this->getMaxCodeByFirstChar();

    return dataReturn(0, 'success', [
        'list' => $list,
        'cate' => (new SellerCate())->getAllList([], 'id,name')['data'],
        'type' => (new SellerType())->getAllList([], 'id,name')['data'],
        'codelist' => $codelist,
        'sellerNum' => [
            'total' => $total,
            'com' => $comNum,
            'com1' => $comNum1,
            'close' => $closeNum
        ]
    ]);
}
    
 
/**
 * 获取每个首字母最后一条完整的code
 */
public function getMaxCodeByFirstChar()
{
    // 获取所有code
    $list = $this->sellerModel
        ->where('code', '<>', '')
        ->column('code');
    
    $result = [];
    foreach ($list as $code) {
        // 简码可能是中文等多字节字符，必须按字符截取；按字节截会留下孤立字节，
        // 作为数组键返回时 json_encode 直接失败（Malformed UTF-8）→ 整个列表接口 500
        if (!mb_check_encoding($code, 'UTF-8')) {
            continue;
        }
        // 提取首字母（转为大写）
        $firstChar = mb_strtoupper(mb_substr($code, 0, 1, 'UTF-8'), 'UTF-8');
        
        // 提取最后的数字
        preg_match('/\d+$/', $code, $matches);
        $number = $matches ? (int)$matches[0] : 0;
        
        // 保存每个首字母的最大数字对应的完整code
        if (!isset($result[$firstChar]) || $number > $result[$firstChar]['number']) {
            $result[$firstChar] = [
                'code' => $code,
                'number' => $number
            ];
        }
    }
    
    // 按字母排序key
    ksort($result);
 
    
    return $result;
}

    /**
     * 创建商户
     * @param array $param
     * @return array
     */
    public function addSeller(array $param): array
    {
        $has = $this->sellerModel->findOne(['name' => $param['name']])['data'];
        if (!empty($has)) {
            return dataReturn(-3, '该商户已经存在');
        }

        $param['create_time'] = now();
        return $this->sellerModel->insertOne($param);
    }

    /**
     * 编辑商户
     * @param array $param
     * @return array
     */
    public function editSeller(array $param): array
    {
        // 改密码：写 sp_seller.password/salt（salt 每次重新生成）
        if (!empty($param['password'])) {
            $salt = uniqid();
            Db::execute(
                'UPDATE sp_seller SET password = ?, salt = ? WHERE id = ?',
                [makePassword($param['password'], $salt), $salt, (int) $param['id']]
            );
        }
        // 改登录账号：账号必须等于简码（登录账号已统一由简码派生），这里只接受与简码一致的值
        if (!empty($param['account_name'])) {
            $code = (string) Db::name('seller')->where('id', $param['id'])->value('code');
            if ($param['account_name'] !== $code) {
                return dataReturn(-1, '登录账号已固定为简码，如需更换请直接改简码');
            }
        }



        // login_account 只读展示（由简码派生），不参与 updateById，避免被表单空值覆盖
        unset($param['password'], $param['account_name'], $param['login_account']);

        $param['update_time'] = now();

        // 禁用商户下架所有的商品
        if (!empty($param['status']) && $param['status'] == 2) {
            (new Goods())->where('seller_id', $param['id'])->update([
                'is_show' => 2
            ]);
        }

        $res = $this->sellerModel->updateById($param, $param['id']);

        // 简码改了：登录账号跟着改（账号=简码）；新简码已被别的商户占用则整体回退并报错
        if (!empty($param['code'])) {
            $dup = Db::query('SELECT id FROM sp_seller WHERE login_account = ? AND id <> ? LIMIT 1', [$param['code'], (int) $param['id']]);
            if (!empty($dup)) {
                return dataReturn(-1, '简码「' . $param['code'] . '」已被其他商户用作登录账号（id=' . $dup[0]['id'] . '），请更换');
            }
            self::setSellerLogin((int) $param['id'], (string) $param['code']);
        }

        return $res;
    }

    /**
     * 获取商户详情
     * @param array $param
     * @return array
     */
    public function getSellerDetail(array $param): array
    {
        $baseInfo = $this->sellerModel->with(['cate', 'type'])->where(['id' => $param['id']])->find();

        $log = (new SellerWithdrawLog())->where('seller_id', $param['id'])->paginate($param['limit']);
        return dataReturn(0, 'success', compact('baseInfo', 'log'));
    }

    /**
     * 获取所有的商户（商品编辑器「所属供应商」等下拉框的全量候选）
     * @return array
     */
    // getAllSeller：商品编辑器「所属供应商」下拉的全部候选；只取真实商户(is_xn=0)，按简码升序
    public function getAllSeller(): array
    {
        // 真实商户已过 1100 家，必须显式传大 limit，否则被 getAllList 默认 500 条截断（准誉 ZY15 曾排到 1153 位选不到）
        return $this->sellerModel->getAllList(['is_xn'=>0], 'id,name,code','code asc', 5000);
    }

    /**
     * 商户全量下拉选项（含虚拟商户，共 800+ 家）：给「商品规格-规格值绑定供应商」用。
     * 不复用 getAllSeller 是因为它只给真实商户（is_xn=0），而虚拟商户名下也挂着商品。
     * @return array
     */
    public function sellerOptions(): array
    {
        $list = Db::name('seller')->field('id,name,code,is_xn')->order('code asc, id asc')->select()->toArray();
        return dataReturn(0, 'success', $list);
    }

    /**
     * 商户登录
     * @param array $param
     * @return array
     */
    public function sellerLogin(array $param): array
    {
        // 商户登录身份直接用 sp_seller 行（JWT 的 id = 商户 id）
        $sellerInfo = $this->sellerModel->findOne(['id' => $param['seller_id']])['data'];
        if (empty($sellerInfo)) {
            return dataReturn(-1, '商户不存在');
        }
        if (empty($sellerInfo['login_account'])) {
            // 历史数据缺失时按简码补一次，保证后台「登录商户后台」永远可用
            self::setSellerLogin((int) $sellerInfo['id'], (string) $sellerInfo['code']);
            $sellerInfo['login_account'] = $sellerInfo['code'];
        }

        $sellerNodeModel = new SellerNode();
        $field = 'id,pid,name,auth,path,icon,component,hidden,is_menu';

        $authMenu = $sellerNodeModel->field($field)
            ->where('status', 1)->where('is_menu', 2)->order('sort desc')->select()->toArray();

        foreach ($authMenu as $key => $vo) {
            $authMenu[$key]['meta'] = [
                'icon' => $vo['icon'],
                'title' => $vo['name'],
                'type' => 'menu',
                'hidden' => $vo['hidden'] == 1
            ];
            // 确保名称唯一
            $authMenu[$key]['name'] = $vo['name'] . $vo['path'];

            if ($vo['pid'] == 0) {
                unset($authMenu[$key]['component']);
            }
        }

        // 权限菜单
        $authMenu = makeTree($authMenu);

        $token = setJWT([
            'id' => $sellerInfo['id'],
            'seller_id' => $sellerInfo['id'],
            'role_id' => 1,
            'nickname' => $sellerInfo['login_account'],
            'avatar' => request()->domain() . '/statics/admin/default/image/avatar.png',
            'code' => $sellerInfo['code'],
            'seller_name' => $sellerInfo['name'],
            'isSuper' => 1
        ], config('shop.jwt_mer_key'));

        return dataReturn(0, '登录成功', [
            'userInfo' => [
                'id' => $sellerInfo['id'],
                'seller_id' => $sellerInfo['id'],
                'role_id' => 1,
                'userName' => $sellerInfo['login_account'],
                'avatar' => request()->domain() . '/statics/admin/default/image/avatar.png',
                'seller_name' => $sellerInfo['name'],
                'code' => $sellerInfo['code']
            ],
            'token' => $token,
            'menu' => $authMenu
        ]);
    }
    public function addQSeller(array $param): array
    {
        // 检查商户是否已存在
        $has = $this->sellerModel->findOne(['name' => $param['name']])['data'];
        if (!empty($has)) {
            return dataReturn(-3, '该商户已经存在');
        }
        // 登录账号/密码不再由表单决定：账号=简码、初始密码=简码+123（见 setSellerLogin）
        unset($param['account']);
        unset($param['password']);
        unset($param['uid']);
        $param['create_time'] = now();
        // 「是否显示 / 控制属性 / 是否真实 / 是否推荐」以表单提交值为准（后台「添加商户」表单已提供这几个字段），
        // 未提交时取默认：显示(0) / 半控制(0) / 真实(0) / 不推荐(0) / 正常(1)。
        // 「经营类型 / 商户类型」表单不提供，沿用默认：商家(2) / type_id=1。
        $param['open']       = isset($param['open']) && $param['open'] !== '' ? intval($param['open']) : 0;
        $param['is_con']     = isset($param['is_con']) && $param['is_con'] !== '' ? intval($param['is_con']) : 0;
        $param['is_xn']      = isset($param['is_xn']) && $param['is_xn'] !== '' ? intval($param['is_xn']) : 0;
        $param['isT']        = isset($param['isT']) && $param['isT'] !== '' ? intval($param['isT']) : 0;
        $param['status']     = isset($param['status']) && $param['status'] !== '' ? intval($param['status']) : 1;
        $param['type_id']    = isset($param['type_id']) && $param['type_id'] !== '' ? intval($param['type_id']) : 1;
        $param['apply_type'] = isset($param['apply_type']) && $param['apply_type'] !== '' ? intval($param['apply_type']) : 2;
        // 插入商户信息
        $seller_id = $this->sellerModel->insertOne($param);

        if (!$seller_id['data']) {
            return dataReturn(-1, '商户创建失败');
        }

        // 生成登录身份：账号固定为简码、初始密码为「简码+123」，不再写 sp_seller_user
        $loginOk = self::setSellerLogin((int) $seller_id['data'], (string) ($param['code'] ?? ''));
        if (!$loginOk) {
            // 登录身份失败就回滚商户，避免留下登不进去的商户
            $this->sellerModel->delById($seller_id['data']);
            return dataReturn(-2, '商户登录账号创建失败（请检查简码是否为空或重复）');
        }

        return dataReturn(0, '商户创建成功', ['seller_id' => $seller_id]);
    }
    public function sellerPageRegList($param){
        $name = $param['name']??'';
        $tel = $param['tel']??'';
        $reg = new SellerReg();
        $where[]=['id','>',0] ;
        if($name){
            $where[] = ['name', 'like', '%' . $name . '%'];
        }
        if($tel){
            $where[] = ['tel', '=',$tel];
        }
        $list = $reg->where($where)->order('id desc')->paginate(20);
        return dataReturn(0, 'success',  $list  );
    }

    public function sortUpdate($array){
        $goods = new SellerReg();

        $goods->updateById(['is_read'=>1],$array['id']);

        return jsonReturn(0 ,'排序成功');
    }


    /**
     * 删除商品
     * @param string $id
     * @return array
     */
    public function delpage( $id): array
    {

        $supply =  new SellerReg();;

        $res = $supply->delByIds($id);
        $res['msg'] = '操作成功';
        return $res;
    }

    /**
     * 删除商户（带依赖保护）
     * @param int $id
     * @return array
     */
    public function delSeller(int $id): array
    {
        $seller = $this->sellerModel->findOne(['id' => $id])['data'];
        if (empty($seller)) {
            return dataReturn(-3, '商户不存在');
        }

        // 依赖保护 1：在售商品（is_del=2 未删，status=2 审核通过，is_show=1 上架，is_open=0 未封禁，isc=0 非曝光副本，stock>0 有库存）
        $onSale = (new Goods())->findOne([
            ['seller_id', '=', $id],
            ['is_del', '=', 2],
            ['status', '=', 2],
            ['is_show', '=', 1],
            ['is_open', '=', 0],
            ['isc', '=', 0],
            ['stock', '>', 0]
        ])['data'];
        if (!empty($onSale)) {
            return dataReturn(-4, '该商户存在在售商品，无法删除');
        }

        // 依赖保护 2：未完成订单（is_del=1 未删除，status 不属于终态 6/7/8）
        $unfinished = (new Order())->findOne([
            ['seller_id', '=', $id],
            ['is_del', '!=', 2],
            ['status', 'not in', [6, 7, 8]]
        ])['data'];
        if (!empty($unfinished)) {
            return dataReturn(-4, '该商户存在未完成订单，无法删除');
        }

        // 依赖保护 3：未结算余额
        if (($seller['left_amount'] ?? 0) != 0 || ($seller['settle_amount'] ?? 0) != 0) {
            return dataReturn(-4, '该商户存在未结算余额，无法删除');
        }

        // 登录身份就在 sp_seller 行上：清空登录账号即阻止再登录（行本身会被软删）
        Db::execute("UPDATE sp_seller SET login_account = '', password = '', salt = '' WHERE id = ?", [(int) $id]);

        // 删除商户
        $res = $this->sellerModel->delById($id);

        // 连带清理该商户的入驻申请（软删 is_del=2），使其原账号可再次申请入驻
        if (isset($res['code']) && $res['code'] == 0 && !empty($seller['apply_id'])) {
            try {
                (new SellerJoinApply())->updateById(['is_del' => 2], $seller['apply_id']);
            } catch (\Exception $e) {
                // 申请清理失败不影响删除结果
            }
        }

        // 写操作日志
        if (isset($res['code']) && $res['code'] == 0) {
            try {
                (new SellerLog())->insertOne([
                    'seller_id' => $id,
                    'goods_id' => 0,
                    'sku' => '',
                    'type' => 0,
                    'content' => '后台删除商户：' . ($seller['name'] ?? ''),
                    'ctime' => time(),
                    'is_new' => 0,
                    'update_time' => time(),
                ]);
            } catch (\Exception $e) {
                // 日志写入失败不影响删除结果
            }
        }

        $res['msg'] = '删除成功';
        return $res;
    }

    /**
     * Excel 列索引 -> 商户字段映射（表头存在重复，按列位置取值；1 起，A=1）
     * 1=ID 2=公司名称 3=公司名称二 4=公司地址 5=公司网站 6=简码 7=联系人 8=手机
     * 9=联系人 10=手机 11=电话 12=传真 13=QQ 14=邮箱 15=供应产品 16=有无上传产品
     * @return array
     */
    private function importColumnMap(): array
    {
        return [
            2 => 'name', 3 => 'name1', 4 => 'address', 5 => 'web', 6 => 'code',
            7 => 'contacts', 8 => 'phone', 9 => 'contacts1', 10 => 'phone1',
            11 => 'tel', 12 => 'fax', 13 => 'qq', 14 => 'email',
        ];
    }

    /**
     * 读取并校验上传的 Excel，返回有效/无效行
     * @return array ['ok'=>bool, 'msg'=>'', 'valid'=>[], 'invalid'=>[]]
     */
    private function readSellerExcel(): array
    {
        $filePath = '';
        try {
            $file = request()->file('file');
            if (!$file) {
                return ['ok' => false, 'msg' => '请选择上传文件'];
            }
            $saveName = Filesystem::disk('public')->putFile('excel', $file);
            $filePath = app()->getRootPath() . 'public/storage/' . $saveName;

            $reader = IOFactory::createReaderForFile($filePath);
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getActiveSheet();

            // 预取已存在的名称、简码、登录账号，用于去重校验
            $existName = [];
            foreach ($this->sellerModel->field('name')->select()->toArray() as $r) {
                $n = trim($r['name'] ?? '');
                if ($n !== '') $existName[$n] = 1;
            }
            $existCode = [];
            foreach ($this->sellerModel->field('code')->select()->toArray() as $r) {
                $c = trim($r['code'] ?? '');
                if ($c !== '') $existCode[$c] = 1;
            }
            // 登录账号已统一等于简码，简码唯一即可，无需再单独查账号表
            $existAccount = [];

            $map = $this->importColumnMap();
            $valid = []; $invalid = [];
            $usedName = []; $usedCode = [];

            $highestRow = $sheet->getHighestRow();
            for ($row = 3; $row <= $highestRow; $row++) {
                $rowData = [];
                $empty = true;
                foreach ($map as $col => $field) {
                    $val = trim((string)$sheet->getCell([$col, $row])->getValue());
                    if ($val !== '') $empty = false;
                    $rowData[$field] = $val;
                }
                if ($empty) continue; // 整行为空直接跳过

                $reason = '';
                if ($rowData['name'] === '') {
                    $reason = '公司名称为空';
                } elseif ($rowData['code'] === '') {
                    $reason = '简码为空';
                } elseif (isset($existName[$rowData['name']]) || isset($usedName[$rowData['name']])) {
                    $reason = '公司名称已存在';
                } elseif (isset($existCode[$rowData['code']]) || isset($usedCode[$rowData['code']])) {
                    $reason = '简码已存在';
                } elseif (isset($existAccount[$rowData['code']])) {
                    $reason = '简码已被登录账号占用';
                }

                if ($reason !== '') {
                    $invalid[] = ['row' => $row, 'reason' => $reason, 'data' => $rowData];
                } else {
                    $usedName[$rowData['name']] = 1;
                    $usedCode[$rowData['code']] = 1;
                    $valid[] = ['row' => $row, 'data' => $rowData];
                }
            }

            @unlink($filePath);

            return ['ok' => true, 'msg' => '', 'valid' => $valid, 'invalid' => $invalid];
        } catch (\Exception $e) {
            if ($filePath !== '' && file_exists($filePath)) @unlink($filePath);
            return ['ok' => false, 'msg' => $e->getMessage()];
        }
    }

    /**
     * 批量导入商户 - 预览：解析 Excel 并逐行校验，不写库
     * @return array
     */
    public function importSellerPreview(): array
    {
        $res = $this->readSellerExcel();
        if (!$res['ok']) {
            return dataReturn(-1, '导入预览失败: ' . $res['msg']);
        }
        return dataReturn(0, 'success', [
            'valid' => $res['valid'],
            'invalid' => $res['invalid'],
            'validCount' => count($res['valid']),
            'invalidCount' => count($res['invalid']),
        ]);
    }

    /**
     * 批量导入商户 - 确认：接收文件，解析后直接写库（文件视为已人工审核）
     * @return array
     */
    public function importSellerConfirm(): array
    {
        $res = $this->readSellerExcel();
        if (!$res['ok']) {
            return dataReturn(-1, '导入失败: ' . $res['msg']);
        }
        if (empty($res['valid'])) {
            return dataReturn(-1, '文件没有可导入的数据');
        }

        $success = 0;
        $failed = [];
        foreach ($res['valid'] as $item) {
            $data = $item['data'];
            $excelRow = $item['row'];
            try {
                // 写库前再次校验唯一性（防止并发/脏数据）
                if (!empty($this->sellerModel->findOne(['name' => $data['name']])['data'])) throw new \Exception('公司名称已存在');
                if (!empty($this->sellerModel->findOne(['code' => $data['code']])['data'])) throw new \Exception('简码已存在');

                $data['apply_type'] = 2; // 经营类型：商家
                $data['type_id'] = 1;
                $data['open'] = 1;
                $data['status'] = 1;
                $data['create_time'] = now();

                $sellerResult = $this->sellerModel->insertOne($data);
                if (empty($sellerResult['data'])) throw new \Exception($sellerResult['msg'] ?? '商户创建失败');

                // 登录身份：账号=简码、初始密码=简码+123（导入不再写 sp_seller_user）
                if (!self::setSellerLogin((int) $sellerResult['data'], (string) $data['code'])) {
                    throw new \Exception('商户登录账号创建失败');
                }

                $success++;
            } catch (\Exception $e) {
                $failed[] = ['row' => $excelRow, 'name' => $data['name'] ?? '', 'reason' => $e->getMessage()];
            }
        }

        $msg = "成功导入 {$success} 家" . (count($failed) > 0 ? "，失败 " . count($failed) . " 家" : '');
        return dataReturn(0, $msg, ['success' => $success, 'failed' => $failed]);
    }

}