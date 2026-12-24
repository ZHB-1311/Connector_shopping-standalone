<?php
// +----------------------------------------------------------------------
// | 店铺官网化装修（商户端接口）
// +----------------------------------------------------------------------
use app\merchant\controller\Base;
namespace app\merchant\controller\store;

use app\merchant\service\StoreSiteService;

class Store extends Base
{
    // index：GET 读取装修数据（模板清单 + 当前配置），POST 保存
    // 路由键为 store/index，前端 /merchant/store/index 一处即可读写
    public function index(StoreSiteService $service)
    {
        if (request()->isPost()) {
            return json($service->save(input('post.')));
        }
        return json($service->detail());
    }

    // info：只读接口，供页面初始化单独拉取（与 index 的 GET 等价，语义更清晰）
    public function info(StoreSiteService $service)
    {
        return json($service->detail());
    }

    // save：显式保存接口，前端表单统一 POST 到这里
    public function save(StoreSiteService $service)
    {
        return json($service->save(input('post.')));
    }
}
