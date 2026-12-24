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

use app\common\model\seller\SellerCate;
use app\common\model\seller\SellerJoinApply;
use app\common\model\seller\SellerType;
use app\common\model\seller\Seller;
use app\common\model\system\ComImagesCate;
use app\common\model\system\SellerRole;
use app\common\model\system\ShippingTemplates;
use app\common\model\user\User;
use think\facade\Db;
use utils\SparkTools;
use app\common\model\info\CompanyLicense;
use app\common\service\TempService;

class SellerJoinApplyService
{
    public $sellerJoinApplyModel;

    public function __construct()
    {
        $this->sellerJoinApplyModel = new SellerJoinApply();
    }

    /**
     * 商户申请列表
     * @param array $param
     * @return array
     */
    public function getApplyList(array $param): array
    {
        $where[] = ['is_del', '=', 1];
        if (!empty($param['status'])) {
            $where[] = ['status', '=', $param['status']];
        }

        if (!empty($param['time'])) {
            $where[] = ['create_time', '>=', $param['time'][0]];
            $where[] = ['create_time', '<=', $param['time'][1]];
        }

        if (!empty($param['cate_id'])) {
            $where[] = ['cate_id', '=', $param['cate_id']];
        }

        if (!empty($param['type_id'])) {
            $where[] = ['type_id', '=', $param['type_id']];
        }

        if (!empty($param['name'])) {
            $where[] = ['seller_name', 'like', '%' . $param['name'] . '%'];
        }

        $list = $this->sellerJoinApplyModel->with(['cate', 'type'])->where($where)->order('id desc')->paginate($param['limit']);

        return dataReturn(0, 'success', [
            'list' => $list,
            'cate' => (new SellerCate())->getAllList([], 'id,name')['data'],
            'type' => (new SellerType())->getAllList([], 'id,name')['data'],
            'prePass' => $this->sellerJoinApplyModel->where(['status'=>1,'is_del'=>1])->count('id')
        ]);
    }

    /**
     * 商户审核
     * @param array $param
     * @return array
     */
    public function pass(array $param): array
    {
        Db::startTrans();
        try {

            $info = $this->sellerJoinApplyModel->where('id', $param['id'])->where('is_del', 1)->find();
            if (empty($info)) {
                throw new \Exception('申请信息有误');
            }

            if ($info['status'] != 1 && $info['status'] != 4) {
                throw new \Exception('申请信息状态有误');
            }

            // 统一取参：历史版本直接读 $param['status']/$param['makeSeller']，前端只传 id 时两者皆为 null，
            // 导致建商户分支不执行、申请状态不更新，点「通过」实际什么都没做却返回成功
            $status = intval($param['status'] ?? 0);
            $makeSeller = intval($param['makeSeller'] ?? 0);

            if ($info['is_ensure'] == 1 && empty($param['payment_pic']) && $status == 2) {
                throw new \Exception('请上传打款凭据');
            }

            if ($status == 3 && empty($param['remark'])) {
                throw new \Exception('审核备注中请填写拒绝理由');
            }

            // 生成商户
            if ($makeSeller == 1 && $status == 2) {

                // 简码对应 sp_seller.code（varchar20 非空），建档必需且全库唯一，店铺编码/供应商检索都依赖它
                if (empty($param['code'])) {
                    throw new \Exception('简码不能为空');
                }
                $hasCode = (new Seller())->where('code', $param['code'])->find();
                if (!empty($hasCode)) {
                    throw new \Exception('简码已存在，请更换');
                }

                // 登录账号已统一等于简码，不再单独填账号；密码也统一为「简码+123」
                $loginAccount = (string) $param['code'];
                $pwd = $loginAccount . '123';
                $com=  new CompanyLicense();
                $com->where('user_id',$info['user_id'])->save(['status'=>1]);
                //   $rate = (new SellerCate())->where('id', $info['cate_id'])->find()->rate;
                $sellerData = [
                    'apply_id' => $info['id'], // 关联的申请的id
                    'cate_id' => $info['cate_id'],
                    'type_id' => $info['type_id'],
                    'name' => $info['seller_name'],
                    'code' => $param['code'], // 简码（审核弹窗必填、全库唯一）
                    'open' => 1, // 显示：与在营商户一致，店铺列表/供应商检索按 open=1 过滤
                    'is_xn' => 0, // 真实商户：商品编辑器的供应商下拉只列 is_xn=0
                    'shop_logo' => request()->domain() . '/statics/images/store.png',
                    'contacts' => $info['contacts'],
                    'phone' => $info['phone'],
                    'apply_type' => $info['apply_type'],
                    'id_card_no' => $info['id_card_no'],
                    'id_card_front' => $info['id_card_front'],
                    'id_card_back' => $info['id_card_back'],
                    'business_pic' => $info['business_pic'],
                    'status' => 1,
                    // 'rate' => $rate
                ];


                $res = (new SellerService())->addSeller($sellerData);

                if ($res['code'] != 0) {
                    throw new \Exception($res['msg']);
                }

                // 写初始化角色
                $roleId = (new SellerRole())->insertGetId([
                    'seller_id' => $res['data'],
                    'name' => '超级管理员',
                    'role_node' => '*',
                    'status' => 1,
                    'create_time' => now()
                ]);

                (new User())->updateById([ 'seller_id' => $res['data']],$info['user_id']);

                // 写登录身份：直接落在 sp_seller 行上（账号=简码、密码=简码+123），不再写 sp_seller_user
                if (!\app\admin\service\SellerService::setSellerLogin((int) $res['data'], (string) $param['code'])) {
                    throw new \Exception('商户登录账号创建失败');
                }

                // 记录初始密码（账号即简码）
                $this->sellerJoinApplyModel->where('id', $info['id'])->update([
                    'init_account' => $loginAccount,
                    'init_pwd' => $pwd,
                    'payment_pic' => $param['payment_pic'] ?? '',
                    'status' => $status,
                    'remark' => $param['remark'] ?? '',
                    'update_time' => now()
                ]);

                // 写入默认商品分类
                (new ComImagesCate())->insert([
                    'seller_id' => $res['data'],
                    'pid' => 0,
                    'name' => '默认分类',
                    'create_time' => now()
                ]);

                // 写入默认的运费模板（区域价格合并为 regions JSON）
                (new ShippingTemplates())->insertOne([
                    'seller_id' => $res['data'],
                    'name' => '通用模板',
                    'type' => 1,
                    'sort' => 0,
                    'is_del' => 1,
                    'regions' => json_encode([
                        [
                            'province_id' => 0,
                            'city_id' => 0,
                            'first' => 3,
                            'first_price' => 6,
                            'continue' => 1,
                            'continue_price' => 2,
                            'type' => 1,
                            'uniqid' => uniqid()
                        ]
                    ], JSON_UNESCAPED_UNICODE),
                    'create_time' => now()
                ]);
            }

            // 待打款维护状态
            if ($status == 4) {
                $this->sellerJoinApplyModel->where('id', $info['id'])->update([
                    'status' => $status,
                    'update_time' => now()
                ]);
            }

            // 审核拒绝维护状态
            if ($status == 3) {
                $this->sellerJoinApplyModel->where('id', $info['id'])->update([
                    'status' => $status,
                    'remark' => $param['remark'],
                    'update_time' => now()
                ]);
            }

            // 发送审核短信
            if ($status == 2 || $status == 3) {
                $base = getConfByType('base');
                // 开启了短信通知，则通知
                if ($base['join_sms'] == 1) {
                    $sms = getConfByType('sms');
                    if ($param['status'] == 2) {
                        $tpl =  'join_pass_code' ;
                    } else {
                        $tpl =  'join_reject_code' ;
                    }
                   SparkTools::sendSms(['phone' => $info['phone'], 'type' => $tpl ]);
                   
//                    SparkTools::sentNoticeSms($tpl, [
//                        'phone' => $info['phone'],
//                        'data' => json_encode([
//                            'time' => date('m月d日', time()),
//                            'name' => $info['seller_name']
//                        ])
//                    ], $sms);
                }
            }
            
          

            // 发送站内信（只在通过/拒绝时发；status=4 待打款不发，避免 $txt 未定义发出空消息）
            if ($status == 2 || $status == 3) {
                $temp = new TempService();
                $html = $temp->getHtml(2);
                $content = $html['content'];
                $title = $html['title'];

                if ($status == 2) {
                    $txt = '通过';
                    $notetxt = '审核通过';
                } else {
                    $txt = '不通过';
                    $notetxt = $param['remark'] ?? '';
                }

                $uid = $info['user_id'];
                $temp::sendMessage($uid, $content, [
                    'audit_type' => '供应商审核',
                    'audit_result' => $txt,
                    'audit_remark' => $notetxt,
                    'audit_time' => date('Y-m-d H:i:s'),
                    'site_name' => getConfByType('base')['website_title'],
                ], $title);
            }


            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-10, $e->getMessage());
        }

        return dataReturn(0, '操作成功');
    }

    /**
     * 删除申请
     * @param int $id
     * @return array
     */
    public function delApply(int $id): array
    {
        return $this->sellerJoinApplyModel->updateById(['is_del' => 2], $id);
    }
}