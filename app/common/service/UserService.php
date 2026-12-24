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
namespace app\common\service;

use addons\coupon\model\CouponReceiveLog;
use addons\vip\model\VipCardUser;
use app\common\model\goods\GoodsCate;
use app\common\model\order\Order;
use app\common\model\order\OrderRefund;
use app\common\model\seller\SellerJoinApply;
use app\common\model\system\Plugins;
use app\common\model\user\User;
use app\common\model\user\UserCollection;
use app\common\model\user\UserIntegralLog;
use app\common\model\user\UserLevel;
use app\common\model\user\UserGroup;
use think\db\exception\DataNotFoundException;
use think\facade\Db;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use app\common\model\info\CompanyLicense;
use app\common\model\user\UserMessage;
use app\common\model\user\UserPv;
use app\common\model\goods\Goods;
use app\common\model\seller\Seller;
use app\common\model\system\SellerNode;
use app\common\model\system\BomTemp;
use app\common\model\user\Invoice;

class UserService
{

    /**
     * 获取用户基础信息
     * @param int $id
     * @return array
     */
    public function getUserIndex(int $id): array
    {
        // 用户基础信息
        $userModel = new User();
        $userInfo = $userModel->findOne([
            'id' => $id
        ], 'id,code,open_id,nickname,avatar,vip_level,experience,balance,integral,phone,group_id,birthday,email,seller_id')['data'];
        $version = config('version.version');
        $isSeller = $this->isSellerUser($userInfo);
        if ($userInfo['sex'] == 0) {
            $userInfo['sex'] = '未知';
        } else if ( $userInfo['sex'] == 1) {
            $userInfo['sex'] = '男';
        } else {
            $userInfo['sex'] = '女';
        }

        // 用户等级功能已下线
        $uleve = '';
        $usergroup =  new UserGroup();
        $group =  $usergroup->where(['id'=>$userInfo['group_id']])->value('name');
        $pv = new UserPv();
        // $pvlist = $pv->getAllList(['user_id'=>$id],'*','id desc',12);
        $pvlist =$pv->where(['user_id'=>$id])->limit(12)->order('id desc')->select();
        foreach ($pvlist as $k=>$v){
            $pvlist[$k]['name']=Goods::where(['id'=>$v['goods_id']])->value('name').''.Goods::where(['id'=>$v['goods_id']])->value('sku');
            $pvlist[$k]['create_time']= formatDate($v['create_time']);


        }





        return dataReturn(0, 'success', compact('userInfo', 'version','uleve','group','pvlist','isSeller'));
    }

    public function passwordData(array $param, int $userId){

        if (empty($param['opw']) || empty($param['pw'])) {
            return dataReturn(-3, '旧密码或新密码不能为空');
        }
        $user = new User();
        $info = $user->findOne(['id' => $userId])['data'];
        if (empty($info)) {
            return dataReturn(-1, '用户信息不存在');
        }
        if ($info['password'] != makePassword($param['opw'], $info['salt'])) {
            return dataReturn(-2, '旧密码错误');
        }

        $salt = uniqid();
        $user->updateById([
            'password' => makePassword($param['pw'] ),

        ], $info['id']);

        return dataReturn(0, '修改成功');


    }
    /**
     * 个人信息
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function personalData(array $param, int $userId): array
    {
        $param['update_time'] = now();

        if (isset($param['phone'])) {
            if (empty($param['phone']) || empty($param['code'])) {
                return dataReturn(-1, "手机号或验证码不能为空");
            }

            // 检测验证码
            $code = cache($param['phone'] . '_reg_sms');
            if ($param['code'] != $code) {
                return dataReturn(-3, "验证码错误");
            }
            cache($param['phone'] . '_reg_sms', null);
            unset($param['code']);
        }

        $userModel = new User();
        return $userModel->updateById($param, $userId);
    }

    /**
     * 获取用户基础信息
     * @param int $id
     * @return array
     */
    public function getUserInfo(int $id): array
    {
        // 用户基础信息
        $userModel = new User();
        $userInfo = $userModel->findOne([
            'id' => $id
        ], 'id,code,open_id,nickname,avatar,vip_level,experience,balance,integral,phone,group_id,seller_id')['data'];

        // 是否有生效中的付费会员卡:商品页「资料下载」解锁态、身份展示用
        $userInfo['svip'] = (new VipCardUser())->where([
            ['user_id', '=', $id],
            ['status', '=', 1]
        ])->count('id') > 0 ? 1 : 0;

        $version = config('version.version');

        // 是否供应商账号：已关联商户 或 所属用户组具备「商户权限」
        $isSeller = $this->isSellerUser($userInfo);

        return dataReturn(0, 'success', compact('userInfo', 'version', 'isSeller'));
    }

    /**
     * 判断前台用户是否为供应商账号
     */
    public function isSellerUser($userInfo): bool
    {
        if (empty($userInfo)) {
            return false;
        }
        if ((int)($userInfo['seller_id'] ?? 0) > 0) {
            return true;
        }
        $auth = (string)UserGroup::where('id', $userInfo['group_id'] ?? 0)->value('auth');
        if ($auth === '') {
            return false;
        }
        $perms = array_map('trim', explode(',', $auth));
        return in_array('seller', $perms, true);
    }

    /**
     * 更新用户信息
     * @param array $param
     * @return array
     */
    public function updateInfo(array $param): array
    {
        if (empty($param['avatar'])) {
            return dataReturn(-1, '头像不能为空');
        }

        if (empty($param['nickname'])) {
            return dataReturn(-2, '昵称不能为空');
        }

        if (mb_strlen($param['nickname']) > 16 || mb_strlen($param['nickname']) < 2) {
            return dataReturn(-3, '昵称2~16个字符');
        }

        $userInfo = getUserInfo();

        return (new User())->updateById([
            'avatar' => $param['avatar'],
            'nickname' => $param['nickname']
        ], $userInfo['id']);
    }

    /**
     * 获取我的基础信息
     * @param int $userId
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function getMyBaseInfo(int $userId): array
    {
        // 用户基础信息
        $userModel = new User();
        $userInfo = $userModel->findOne([
            'id' => $userId
        ], 'id,code,open_id,nickname,avatar,vip_level,experience,balance,integral,phone,is_agent,group_id')['data'];
        if (empty($userInfo)) {
            return dataReturn(-11, '用户信息有误');
        }

        // 付费会员信息
        $vipUserCardModel = new VipCardUser();
        $vipUserCardModel->updateByWhere(['status' => 2], [
            ['end_time', '<', now()]
        ]);

        $userInfo['svip'] = $vipUserCardModel->findOne([
            'user_id' => $userId,
            'status' => 1
        ], 'id')['data'];

        // 会员等级折扣
        $vipConf = getConfByType('shop_user_level');
        $config['userVip'] = ($vipConf['user_level_open'] == 1) ? 1 : 0;

        // 优惠券是否开启
        $config['coupon'] = 1;
        // 积分入口开关：兑换或签到任一开启即展示积分入口（前台用户页积分卡与菜单用）
        $integralConf = getConfByType('integral');
        $config['integral'] = (($integralConf['exchange_open'] ?? 2) == 1 || ($integralConf['sign_open'] ?? 2) == 1) ? 1 : 0;
        $userInfo['couponNum'] = (new CouponReceiveLog())->where('user_id', $userId)->where('status', 1)->count('id');
        $orderNum = 0;

        // 查收藏的数量
        $userCollection = (new UserCollection())->where('user_id', $userId)->count('id');

        // 待处理数据
        $orderModel = new Order();
        $unPaid = $this->getOrderNumByStatus($userId, $orderModel, ['status' => 2]);
        $unExpress = $this->getOrderNumByStatus($userId, $orderModel, ['status' => 3]);
        $unReceive = $this->getOrderNumByStatus($userId, $orderModel, ['status' => 4]);
        $unAppraise = $this->getOrderNumByStatus($userId, $orderModel, [
            ['status', '=', 6],
            ['user_comments', '=', 1]
        ]);

        $orderRefundModel = new OrderRefund();
        $refund = $orderRefundModel->where('user_id', $userId)->where('status', 1)->count('id');

        $version = config('version.version');

        // 是否是分销员
        $agentConfig = getConfByType('agent') ?: [];
        // 人人分销
        if (($agentConfig['agent_type'] ?? 0) == 2) {
            $userInfo['is_agent'] = 1;
        }

        $orderBar = compact('unPaid', 'unExpress', 'unReceive', 'unAppraise', 'refund');

        // 浏览记录（最近12条）
        $pvlist = (new UserPv())->where(['user_id' => $userId])->limit(12)->order('id desc')->select();
        $goodsModel = new Goods();
        foreach ($pvlist as $k => $v) {
            $g = $goodsModel->findOne(['id' => $v['goods_id']], 'id,name,sku,slider_image')['data'];
            $g = $g ? $g->toArray() : [];
            $pic = '';
            if (!empty($g['slider_image'])) {
                $decoded = @json_decode($g['slider_image'], true);
                $pic = is_array($decoded) ? ($decoded[0] ?? '') : $g['slider_image'];
                // 展示图统一走水印缓存地址（原先是原图地址，用户端拿到的是无水印图）
                $pic = goods_viewer_image((string) $pic);
            }
            $pvlist[$k]['name'] = ($g['name'] ?? '') . ($g['sku'] ?? '');
            $pvlist[$k]['sku'] = $g['sku'] ?? '';
            $pvlist[$k]['pic'] = $pic;
            $pvlist[$k]['create_time'] = formatDate($v['create_time']);
        }

        // 用户分组名(VIP/用户/管理员):用户中心首页身份标签展示用;此前该字段一直没返回,前端标签只能落到兜底文案
        $group = (string)UserGroup::where('id', $userInfo['group_id'] ?? 0)->value('name');

        $data = compact('userInfo', 'config', 'orderBar', 'userCollection', 'orderNum', 'version', 'pvlist', 'group');
        return dataReturn(0, 'success', $data);
    }

    protected function getOrderNumByStatus(int $userId, Order $orderModel, array $where)
    {
        return  $orderModel->where($where)->where([
            'user_id' => $userId,
            'is_del' => 1,
            'user_del' => 1
        ])->where('pid', '>=', 0)->count('id');
    }

    /**
     * 改变手机号
     * @param array $param
     * @return array
     */
    public function changePhone(array $param): array
    {
        if (empty($param['new_phone'])) {
            return dataReturn(-1, '请输入新手机号');
        }

        if (empty($param['code'])) {
            return dataReturn(-2, '请输入验证码');
        }

        // 检测验证码
        $code = cache($param['new_phone'] . '_' . $param['type']);
        if ($param['code'] != $code) {
            return dataReturn(-3, "验证码错误");
        }
        cache($param['new_phone'] . '_' . $param['type'], null);

        $userModel = new User();
        return $userModel->updateById([
            'phone' => $param['new_phone'],
            'update_time' => now()
        ], $param['user_id']);
    }

    /**
     * 绑定手机号（微信授权登录后补绑手机）
     * @param array $param
     * @return array
     */
    public function bindPhoneNumber(array $param): array
    {
        $userInfo = getUserInfo();
        if (empty($userInfo)) {
            return dataReturn(-11, '请先登陆');
        }

        $param['user_id'] = $userInfo['id'];
        $phone = $param['phone'] ?? ($param['new_phone'] ?? '');
        if (empty($phone)) {
            return dataReturn(-1, '请输入手机号');
        }
        if (empty($param['code'])) {
            return dataReturn(-2, '请输入验证码');
        }

        $type = $param['type'] ?? 1;
        $code = cache($phone . '_' . $type);
        if ($param['code'] != $code) {
            return dataReturn(-3, '验证码错误');
        }
        cache($phone . '_' . $type, null);

        $userModel = new User();
        return $userModel->updateById([
            'phone' => $phone,
            'update_time' => now()
        ], $param['user_id']);
    }

    /**
     * 改变密码
     * @param array $param
     * @return array
     */
    public function changePassword(array $param): array
    {
        if (empty($param['old_pwd'])) {
            return dataReturn(-1, '请输入旧密码');
        }

        if (empty($param['new_pwd'])) {
            return dataReturn(-2, '请输入新密码');
        }

        if (empty($param['re_pwd'])) {
            return dataReturn(-3, '请再次输入密码');
        }

        if ($param['new_pwd'] != $param['re_pwd']) {
            return dataReturn(-4, '两次输入不一致');
        }

        $userModel = new User();
        $userInfo = $userModel->findOne(['id' => $param['user_id']])['data'];

        if (makePassword($param['old_pwd']) != $userInfo['password']) {
            return dataReturn(-5, '旧密码错误');
        }

        return $userModel->updateById([
            'password' => makePassword($param['new_pwd']),
            'update_time' => now()
        ], $param['user_id']);
    }

    /**
     * 获取等级信息
     * @return array
     */
    public function getLevelInfo() : array
    {
        $userInfo = getUserInfo();
        $userModel = new User();
        $userInfo = $userModel->findOne(['id' => $userInfo['id']])['data'];

        // 用户等级功能已下线
        $levelInfo = ['level' => 0, 'next_experience' => 0];
        $levelList = [];
        if (false) {
            $levelList = [];

            // 下一等级经验值
            $levelInfo = [];
            $nowKey = 0;
            foreach ($levelList as $key => $vo) {
                if ($vo['level'] == $userInfo['vip_level']) {
                    $levelInfo = $vo;
                    $nowKey = $key;
                    break;
                }
            }

            if ((count($levelList) - 1) == $nowKey) {
                $levelInfo['next_experience'] = $levelList[$nowKey]['experience'];
            } else {
                $levelInfo['next_experience'] = $levelList[$nowKey + 1]['experience'];
            }
        }

        $levelInfo['username'] = $userInfo['nickname'];
        $levelInfo['avatar'] = $userInfo['avatar'];

        // 签到信息
        $integral = getConfByType('integral');
        $upInfo['integral'] = $integral['order_send_integral'];

        return dataReturn(0, 'success', compact('levelInfo', 'upInfo'));
    }

    /**
     * 申请信息
     * @param int $type
     * @return array
     */
    public function applyInfo(int $type = 1): array
    {
        $userInfo = getUserInfo();
        if ($type == 2) {
            $userInfo = getFrontUserInfo();
        }

        $applyType = [
            1 => '个人',
            2 => '企业'
        ];
        $status = [
            1 => '待审核',
            2 => '审核通过',
            3 => '审核拒绝'
        ];

        $info = (new SellerJoinApply())->whereIn('status', [1, 2, 3])
            ->where(['user_id' => $userInfo['id']])->with(['cate', 'type'])->order('id desc')->find();
        if (empty($info)) {
            return dataReturn(0);
        }


        $info['cate_name'] = GoodsCate::where(['id'=>$info['cate_id']])->value('name');


        unset($info['init_pwd']);
        $info['apply_name'] = $applyType[$info['apply_type']];
        $info['status_text'] = $status[$info['status']];



        return dataReturn(0, 'success', $info);
    }

    /**
     * 展示默认密码
     * @param string $pwd
     * @param int $type
     * @return array
     */
    public function showPwd(string $pwd, int $type = 1): array
    {
        $userInfo = getUserInfo();
        if ($type == 2) {
            $userInfo = getFrontUserInfo();
        }

        // 验证登录密码
        $userModel = new User();
        $userInfo = $userModel->findOne(['id' => $userInfo['id']])['data'];
        if (makePassword($pwd) != $userInfo['password']) {
            return dataReturn(-10, '密码错误');
        }

        $info = (new SellerJoinApply())->field('init_pwd')->where('user_id', $userInfo['id'])->order('id desc')->find();
        return dataReturn(0, '验证成功', $info['init_pwd']);
    }

    public function setQuality($array,$uid){

        $user = new User();
        $info = $user->findOne(['id' => $uid])['data'];
        if (empty($info)) {
            return dataReturn(-1, '用户信息不存在');
        }


        $img = isset($array['business_pic']) ? $array['business_pic'] : ($array['imagesurl'] ?? '');


        $data['type'] = intval($array['apply_type']);
        if($array['apply_type'] == 2 ){   //企业

            $data['license_image'] = $img;
            $data['corpname'] = $array['corpname']??'';
            $data['regcode'] = $array['regcode']??'';

        }else{
            $data['license_image'] = $array['id_card_front'] ?? '';
            $data['license_image1'] = $array['id_card_back'] ?? '';
            $data['corpname'] =$array['seller_name']?$array['seller_name']:($array['real_name']??'');
            $data['regcode'] = $array['id_card']??'';

        }
        $data['user_id'] = $uid;

        $data['status'] =0;
        $data['create_time'] =now();

        $com=  new CompanyLicense();
        // user_id 唯一：已存在则更新，避免重复插入异常
        $exists = $com->where('user_id', $uid)->find();
        if (!empty($exists)) {
            $com->where('user_id', $uid)->update($data);
        } else {
            $com->save($data);
        }

        return dataReturn(0, 'success');
    }


    public function getQuality($uid){
        $com =  new CompanyLicense();



        return   $info =$com->where(['user_id'=>$uid])->find();
    }


    public function getMessage(int $id): array
    {

        $message = new UserMessage();
        $list =  $message->where(['user_id'=>$id])->order('id desc')->select();
        $rcount =  $message->where(['user_id'=>$id,'is_read'=>0])->count();
        $ycount =  $message->where(['user_id'=>$id,'is_read'=>1])->count();
        foreach ($list as $k=>$v){
            $list[$k]['txt'] = stripHtmlAndSubstr($v['content'],20);
        }


        return dataReturn(0, 'success', [
            'list'=>$list,
            'rcount'=>$rcount,
            'ycount'=>$ycount,
        ]);
    }

    /**
     * 商户登录
     * @param array $param
     * @return array
     */
    public function sellerLogin(array $param,$uid): array
    {
        $sellerId = (int)($param['seller_id'] ?? 0);
        if ($sellerId <= 0) {
            return dataReturn(-1, '参数错误');
        }
        $user = new User();
        $seller_id =  $user->where(['id'=>$uid])->value('seller_id');
        if($seller_id != $sellerId){

            return dataReturn(-1, '当前账号不是该商户的供应商');

        }
                // 商户登录身份现在直接存在 sp_seller 行上：先读行，缺账号时按简码补一次
        $sellerRows = Db::query(
            'SELECT id, code, name, login_account FROM sp_seller WHERE id = ? LIMIT 1',
            [$sellerId]
        );
        $sellerInfo = $sellerRows[0] ?? null;
        if (empty($sellerInfo)) {
            return dataReturn(-1, '商户不存在');
        }
        // 历史商户还没有登录身份：按简码生成（账号=简码、密码=简码+123），保证可「直接进入」
        if (empty($sellerInfo['login_account'])) {
            if (empty($sellerInfo['code'])) {
                return dataReturn(-1, '该商户没有简码，无法生成登录账号');
            }
            Db::execute(
                'UPDATE sp_seller SET login_account = ?, password = ?, salt = ? WHERE id = ?',
                [$sellerInfo['code'], makePassword($sellerInfo['code'] . '123', ''), '', $sellerId]
            );
            $sellerInfo['login_account'] = $sellerInfo['code'];
        }
        // 统一成商户 id 作为登录身份
        $userInfo = [
            'id' => $sellerInfo['id'],
            'seller_id' => $sellerInfo['id'],
            'role_id' => 1,
            'account' => $sellerInfo['login_account'],
            'code' => $sellerInfo['code'],
        ];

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
            'id' => $userInfo['id'],
            'seller_id' => $userInfo['seller_id'],
            'role_id' => $userInfo['role_id'],
            'nickname' => $userInfo['account'],
            'avatar' => request()->domain() . '/statics/admin/default/image/avatar.png',
            'code' => $userInfo['code'],
            'seller_name' => $sellerInfo['name'],
            'isSuper' => 1
        ], config('shop.jwt_mer_key'));

        return dataReturn(0, '登录成功', [
            'userInfo' => [
                'id' => $userInfo['id'],
                'seller_id' => $userInfo['seller_id'],
                'role_id' => $userInfo['role_id'],
                'userName' => $userInfo['account'],
                'avatar' => request()->domain() . '/statics/admin/default/image/avatar.png',
                'seller_name' => $sellerInfo['name'],
                'code' => $userInfo['code']
            ],
            'token' => $token,
            'menu' => $authMenu
        ]);
    }


    public  function getBom($uid){

        $bom =  new BomTemp();
        $where[]=['uid','=',$uid];
        $list = $bom->where($where)->paginate( [  'list_rows' => 10 ] );
        $pager = $list->render();

        return dataReturn(0, '登录成功', ['list'=>$list,'page'=>$pager]);
    }

    public function invoiceSave($param,$uid){
     $inv = new Invoice();
     $array = [];
       $array['uid'] =$uid;
    if($param['stype'] == 1){ //普通
       $array['type'] =1;
       if($param['type']=='personal'){ //个人
       $array['vtype'] =1;
       $array['taitou']=$param['title'];
       $array['email']=$param['email'];
       }else{
       $array['vtype'] =2;
       $array['taitou']=$param['title'];
       $array['code']=$param['code'];
       $array['email']=$param['email'];

       }
    }else{
       $array['type'] =2;
       $array['vtype'] =0;
       $array['taitou']=$param['title'];
       $array['code']=$param['code'];
       $array['address'] =$param['address'];
       $array['tel'] =$param['phone'];
       $array['bank'] =$param['bank'];
       $array['bankno'] =$param['bankAccount'];
       $array['email']=$param['email'];
    }

        if (isset($param['id']) &&$param['id']>0 ) {
            $res = $inv->updateById($array, $param['id']);
            return dataReturn(1, '修改成功', []);
       } else {
            $array['ctime']=time();
            $res = $inv->insert($array);
            return dataReturn(1, '添加成功', []);
        }
    }

    public function getInvoiceList($param,$uid){
        $inv = new Invoice();
        $where[]=['uid','=',$uid];
        $where[]=['type','=',$param['type']];
        $list = $inv->where($where)->paginate( [  'list_rows' => $param['size'] ] );
        foreach ($list as $k=>$v){
            $list[$k]['ctime']=date('Y/m/d H:i:s',$v['ctime']);

        }
       return dataReturn(0, '', $list);
   }

   public function invoiceDel($id,$uid){
       $inv = new Invoice();
       $res = $inv->delByWhere(['id'=>$id,'uid'=>$uid]);
       $res['msg'] = '操作成功';
       return $res;
   }





}