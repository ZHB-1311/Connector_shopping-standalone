<?php
// +----------------------------------------------------------------------
// | 用户中心扩展（发票/资质/资料/密码/切换商户）
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\service\UserService;

class WebUser extends WebBase
{
    public function invoiceList(UserService $user)
    {
        $this->needLogin();
        $param = input('param.');
        $param['type'] = $param['type'] ?? 1;
        $param['size'] = $param['size'] ?? 10;
        return json($user->getInvoiceList($param, $this->uid));
    }

    public function invoiceSave(UserService $user)
    {
        $this->needLogin();
        return json($user->invoiceSave(input('post.'), $this->uid));
    }

    public function invoiceDel(UserService $user)
    {
        $this->needLogin();
        return json($user->invoiceDel(intval($this->param('id', 0)), $this->uid));
    }

    public function quality(UserService $user)
    {
        $this->needLogin();
        return json($user->getQuality($this->uid));
    }

    public function qualitySave(UserService $user)
    {
        $this->needLogin();
        return json($user->setQuality(input('post.'), $this->uid));
    }

    public function personal(UserService $user)
    {
        $this->needLogin();
        return json($user->personalData(input('post.'), $this->uid));
    }

    public function password(UserService $user)
    {
        $this->needLogin();
        return json($user->passwordData(input('post.'), $this->uid));
    }

    public function sellerLogin(UserService $user)
    {
        $this->needLogin();
        return json($user->sellerLogin(input('post.'), $this->uid));
    }
}
