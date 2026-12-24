<?php
// +----------------------------------------------------------------------
// | 前台 Nuxt3 公开接口基类：可选登录（JWT），需要登录时返回 403
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\BaseController;
use think\facade\Db;

class WebBase extends BaseController
{
    protected $uid = 0;
    protected $user = [];

    public function initialize()
    {
        crossDomain();

        // Nuxt 的 apiPost 以 application/json 提交；ThinkPHP 只把表单体合入 post/param，
        // 这里把 JSON 体显式合并进来，保证 input('post.') / input('param.') 能取到值。
        $this->mergeJsonBody();

        // 分页设置：在前台/H5 列表动作读参数前注入配置的 limit，未配置的接口不受影响
        applyConfiguredPageLimit('api');

        $u = getJWT(getHeaderToken());
        if (!empty($u)) {
            $this->user = $u;
            $this->uid = intval($u['id'] ?? 0);
            if ($this->uid > 0) {
                session('home_user_id', $this->uid);
            }
        }

        // 反爬校验：缺约定头/脚本 UA 直接 403（放在登录解析之后、游客也会过这道）
        $this->antiScrape();

        // 前台数据接口一律禁止缓存：图片地址含「隐藏商品图」推导结果（_nophotos）、
        // 且按 员工/后台登录/游客 三种口径不同；任何中间层（浏览器启发式缓存、代理、CDN、WAF 缓存）
        // 复用旧 JSON 都会让隐藏/水印失效，所以每次都取最新。
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }

    protected function mergeJsonBody(): void
    {
        // Nuxt 的 apiPost 以 application/json 提交；ThinkPHP 默认不把 JSON 体合入 post，
        // 这里显式合并，保证 input('post.') / input('param.') 能取到值。
        $raw = (string) file_get_contents('php://input');
        if ($raw === '' || $raw[0] !== '{') {
            return;
        }
        if (strpos((string) request()->header('content-type', ''), 'application/json') === false) {
            return;
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return;
        }
        request()->withPost(array_merge((array) request()->post(), $data));
    }

    /**
     * canBrowseAll：判断当前用户是否可浏览全部页数（员工 group_id 1/2、VIP 分组 3、有效付费会员卡）。
     * 供 WebCate 的分类/搜索列表钳制共用；未登录一律受限，异常按受限处理避免放开限制。
     */
    protected function canBrowseAll(): bool
    {
        // 游客没有 uid，直接受限
        if (!$this->uid) {
            return false;
        }
        try {
            // 员工(1/2)与 VIP 分组(3)放行，口径与前台 useAuth 的 isStaff/isVip 一致
            $groupId = (int) Db::name('user')->where('id', $this->uid)->value('group_id');
            if (in_array($groupId, [1, 2, 3], true)) {
                return true;
            }
            // 付费会员卡：status=1 且未过期才放行
            $card = Db::name('vip_card_user')
                ->where(['user_id' => $this->uid, 'status' => 1])
                ->field('end_time')
                ->find();
            if ($card && strtotime((string)$card['end_time']) >= time()) {
                return true;
            }
        } catch (\Throwable $e) {
            // 查询失败时按受限处理，宁可少放开也不错放
            return false;
        }
        return false;
    }

    protected function needLogin()
    {
        if (!$this->uid) {
            exit(json_encode(['code' => 403, 'data' => [], 'msg' => '请登录']));
        }
    }

    /** 供应求购接口口径：未登录返回 401（PRD 附录 A） */
    protected function needLogin401()
    {
        if (!$this->uid) {
            exit(json_encode(['code' => 401, 'data' => [], 'msg' => '请登录']));
        }
    }

    protected function param(string $key, $default = null)
    {
        $v = input('param.' . $key);
        return $v === null || $v === '' ? $default : $v;
    }

    // antiScrape：用服务端签发的动态 token 代替写死的 pc；浏览器 token 绑定真实 IP+时效，
    // SSR 用专属 'ssr' 标记（同源密钥签发，爬虫拿不到密钥无法伪造）。
    private function antiScrape(): void
    {
        // 开发通道命中就直接返回，后面的 token 校验不再执行
        if ($this->isDevBypass()) {
            return;
        }
        // 取头，兼容两种大小写写法
        $csrf = (string) (request()->header('x-csrf-token') ?: request()->header('X-CSRF-TOKEN') ?: '');
        // 不是合法签名 token 直接拒：curl 照抄 pc 这种固定串会在这里被挡
        if (!$this->validApiToken($csrf)) {
            exit(json_encode(['code' => 403, 'data' => [], 'msg' => 'forbidden'], JSON_UNESCAPED_UNICODE));
        }
    }

    // isDevBypass：开发者/agent 自测专用放行。默认关；在 .env 顶层配 DEV_API_BYPASS=1 才开启，
    // 开启后仍要求「来源是本机回环」+「只读方法(GET/HEAD)」；
    // 若再配 DEV_API_BYPASS_SECRET=xxx 则请求头 x-dev-token 必须等于它（想更严就配这一项）。
    // 任一条件不满足都返回 false，流程照旧走正常 token 校验。
    private function isDevBypass(): bool
    {
        // 开关：没配或配成 0 时通道关闭，线上默认就是这种情况
        if ((string) env('DEV_API_BYPASS', '') !== '1') {
            return false;
        }
        // 只放行读接口；加购/下单/改价等写接口必须走正常登录+token，避免误伤真实数据
        if (!in_array(request()->method(), ['GET', 'HEAD'], true)) {
            return false;
        }
        // 来源必须是本机回环：agent 在服务器上跑，或经 ssh -L 隧道进来都算
        $ip = (string) request()->ip();
        if ($ip !== '127.0.0.1' && $ip !== '::1') {
            return false;
        }
        // 可选密钥：配了就强制校验，防本机其它进程借道
        $secret = (string) env('DEV_API_BYPASS_SECRET', '');
        if ($secret !== '' && !hash_equals($secret, (string) request()->header('x-dev-token', ''))) {
            return false;
        }
        return true;
    }

    // validApiToken：校验 token = base64(ip|exp|nounce).hmac；验签 + 未过期 + IP 匹配
    private function validApiToken(string $token): bool
    {
        $parts = explode('.', $token, 2);
        if (count($parts) !== 2) {
            return false;
        }
        [$payload, $sig] = $parts;
        $secret = (string) env('WEB_API_TOKEN_SECRET', '');
        if ($secret === '') {
            return false;
        }
        // 重算签名并与传入值做时序安全比较，防止伪造
        $expect = hash_hmac('sha256', $payload, $secret);
        if (!hash_equals($expect, $sig)) {
            return false;
        }
        // 解出 payload：ip|exp|nounce
        $raw = base64_decode(strtr($payload, '-_', '+/'), true);
        if ($raw === false) {
            return false;
        }
        $seg = explode('|', $raw);
        if (count($seg) !== 3) {
            return false;
        }
        [$ip, $exp] = $seg;
        // 过期即作废（签发时给 120s），挡掉长期重放
        if ((int) $exp < time()) {
            return false;
        }
        // 浏览器 token 必须 IP 匹配；SSR 用 'ssr' 标记放行（其源 IP 是服务器自身，不等于浏览器 IP）
        $clientIp = (string) request()->ip();
        if ($ip !== 'ssr' && $ip !== $clientIp) {
            return false;
        }
        return true;
    }

}
