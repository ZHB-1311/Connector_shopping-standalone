<?php

namespace app\admin\service;
use app\common\model\info\CompanyLicense;
use app\common\model\user\User;
use think\facade\Db;
use app\common\model\system\Purchase;
use app\common\service\TempService;

class QualityService{
    public $qualityModel;

    public function __construct()
    {
        $this->qualityModel = new CompanyLicense();
    }

    /**
     * 商户申请列表
     * @param array $param
     * @return array
     */
    public function getApplyList(array $param): array
    {   $user = new User();
        $where[] = ['q.id', '>', 0];

        // status=0（待审核）也是有效筛选值，不能用 empty 判断
        if (isset($param['status']) && $param['status'] !== '') {
            $where[] = ['q.status', '=', intval($param['status'])];
        }

        if (!empty($param['time'])) {
            $where[] = ['q.create_time', '>=', $param['time'][0]];
            $where[] = ['q.create_time', '<=', $param['time'][1]];
        }


        if (!empty($param['name'])) {
            $where[] = ['u.nickname', 'like', '%' . $param['name'] . '%'];
        }

        $list = $this->qualityModel->alias('q')->field('q.*,u.id as aid,u.nickname')
                                   ->join([$user->getTable()=>'u'],'q.user_id = u.id')
                                   ->where($where)->order('q.id desc')->paginate(intval($param['limit'] ?? 20));


        return dataReturn(0, 'success', [
            'list' => $list,

            'prePass' => $this->qualityModel->where('status', 0)->count('id')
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

            $info = $this->qualityModel->where('id', $param['id'])->find();



            if (empty($info)) {
                throw new \Exception('申请信息有误');
            }
           if ($param['status'] == 2 && empty($param['note'])) {
                throw new \Exception('审核备注中请填写拒绝理由');
            }

            //
            if ( $param['status'] == 1) {
                $this->qualityModel->where('id', $info['id'])->update([
                    'status' =>1,
                    'note' => '',

                ]);

            }


            // 审核拒绝维护状态
            if ($param['status'] == 2) {
                $this->qualityModel->where('id', $info['id'])->update([
                    'status' => $param['status'],
                    'note' => $param['note'],
                    'update_time' => now()
                ]);
            }

            //站内信
            $temp = new  TempService();
            $html =   $temp->getHtml(2);
            $content = $html['content'];
            $title = $html['title'];
            if($param['status'] == 1 ){
              $txt  = '通过';
              $notetxt = '您的执照照片清晰，审核通过';
            }
            if($param['status'] == 2 ){
                $txt  = '不通过';
                $notetxt =$param['note'];
            }

            $temp::sendMessage($info['user_id'],$content, [
                'audit_type' =>  '营业执照审核',
                'audit_result' => $txt ,
                'audit_remark' => $notetxt,
                'audit_time' => date('Y-m-d H:i:s'),
                'site_name' =>getConfByType('base')['website_title'],
            ],$title);






            // 发送审核短信
            if ($param['status'] == 2 && 1 == 3 ) {
                $base = getConfByType('base');
                // 开启了短信通知，则通知
                if ($base['join_sms'] == 1) {
                    $sms = getConfByType('sms');
                    if ($param['status'] == 2) {
                        $tpl = $sms['join_pass_code'];
                    } else {
                        $tpl = $sms['join_reject_code'];
                    }

                    SparkTools::sentNoticeSms($tpl, [
                        'phone' => $info['phone'],
                        'data' => json_encode([
                            'time' => date('m月d日', time()),
                            'name' => $info['seller_name']
                        ])
                    ], $sms);
                }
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
        $this->qualityModel->where('id', $id)->delete();
        return dataReturn(0, '删除成功');
    }
}
