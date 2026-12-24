<?php
// +----------------------------------------------------------------------
// | 店铺官网化装修（商户端）：模板选择、官网开关、店铺素材维护
// +----------------------------------------------------------------------
namespace app\merchant\service;

use app\common\model\seller\Seller;

class StoreSiteService
{
    // TEMPLATES：可选的店铺模板清单（key 即 sp_seller.site_tpl，前端卡片与 PC 模板组件靠它对齐）
    const TEMPLATES = [
        'a' => [
            'key' => 'a',
            'name' => 'A 经典官网',
            'desc' => '深蓝 Banner + 公司介绍 + 荣誉资质墙，稳重的企业官网观感',
            'tags' => ['品牌形象', '企业介绍', '资质展示'],
        ],
        'b' => [
            'key' => 'b',
            'name' => 'B 数据专业',
            'desc' => '横幅轮播 + 产品展示 + 公司实景 + 关于我们，对标品牌官网首页',
            'tags' => ['企业官网', '产品展示', '实景展示'],
        ],
        'c' => [
            'key' => 'c',
            'name' => 'C 电商陈列',
            'desc' => '全宽轮播 + 促销位 + 商品瀑布流，像店铺一样把货摆满',
            'tags' => ['商品陈列', '促销引流', '转化优先'],
        ],
    ];

    // FIELDS：允许商户提交的列（白名单）。不在此表里的字段一律忽略，
    // 避免商户端传入 status/rate/left_amount 等敏感列被写改
    const FIELDS = [
        'shop_logo', 'shop_pic', 'spics', 'honor', 'desc', 'ys',
        'contacts', 'phone', 'contacts1', 'phone1', 'qq', 'email',
        'web', 'address', 'cdate',
    ];

    // JSON_FIELDS：库里以 JSON 文本存储的列，保存前编码、读取后解码
    const JSON_FIELDS = ['shop_pic', 'spics', 'honor'];

    // base：商户会话信息（含 seller_id / is_super），构造函数里赋值
    protected array $base = [];

    public function __construct()
    {
        // 商户会话里的 seller_id 决定操作哪家店，不能从请求参数取，否则可越权改别家
        $this->base = getUserInfo(config('shop.jwt_mer_key'));
    }

    // detail：读取当前店铺的装修数据；JSON 列已解码成数组，前端可直接绑定
    public function detail(): array
    {
        $row = (new Seller())->findOne(['id' => $this->sellerId()])['data'] ?? [];
        if (empty($row)) {
            return dataReturn(-1, '店铺不存在');
        }

        // 逐个把 JSON 文本列解成数组，空值给空数组，避免前端 v-for 遇到 null 报错
        foreach (self::JSON_FIELDS as $f) {
            $arr = is_string($row[$f] ?? '') ? (json_decode($row[$f], true) ?: []) : [];
            $row[$f] = is_array($arr) ? array_values($arr) : [];
        }
        // 装修配置是对象不是列表，单独解码成关联数组
        $diy = is_string($row['site_diy'] ?? '') ? (json_decode($row['site_diy'], true) ?: []) : [];
        $row['site_diy'] = is_array($diy) ? $diy : [];
        // 模板键兜底：历史脏值或空值统一回落到 a，保证前端卡片一定有一个被选中
        $row['site_tpl'] = isset(self::TEMPLATES[$row['site_tpl'] ?? '']) ? $row['site_tpl'] : 'a';
        $row['site_open'] = intval($row['site_open'] ?? 0) === 1 ? 1 : 0;
        // 预览链接：商户保存后可直接点开看线上效果
        $row['store_url'] = '/store/' . $row['id'];

        return dataReturn(0, 'success', [
            'info' => $row,
            'templates' => array_values(self::TEMPLATES),
        ]);
    }

    // save：保存装修表单。模板与开关先校验，素材列按白名单逐个取值，
    // 任何一项非法只影响它自己（例如官网网址不合法就清空），不阻塞其余字段保存
    public function save(array $param): array
    {
        $row = (new Seller())->findOne(['id' => $this->sellerId()], 'id,contacts,phone')['data'] ?? [];
        if (empty($row)) {
            return dataReturn(-1, '店铺不存在');
        }

        $data = [];

        // 模板：只接受 TEMPLATES 里定义的键，其它值直接回 a（不报错，避免前端版本不一致时保存失败）
        $tpl = (string) ($param['site_tpl'] ?? '');
        $data['site_tpl'] = isset(self::TEMPLATES[$tpl]) ? $tpl : 'a';

        // 官网化开关：前端可能传 true/'1'/1，统一转成 1|0
        $data['site_open'] = !empty($param['site_open']) ? 1 : 0;

        // 素材与联系方式：只在提交了该键时写入，避免表单没带的字段被清空
        foreach (self::FIELDS as $f) {
            if (!array_key_exists($f, $param)) {
                continue;
            }
            $v = $param[$f];
            if (in_array($f, self::JSON_FIELDS, true)) {
                // 多图字段：接受数组，过滤空串后重新编码；也兼容前端传 JSON 字符串
                if (is_string($v)) {
                    $v = json_decode($v, true);
                }
                $list = is_array($v) ? array_values(array_filter(array_map(function ($one) {
                    return is_string($one) ? trim($one) : '';
                }, $v))) : [];
                $data[$f] = json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                $data[$f] = is_string($v) ? trim($v) : (string) $v;
            }
        }

        // site_diy：装修扩展 JSON（当前只有「合作品牌 partners」）。
        // 商户端只提交要改的键，这里先取库里旧值合并再整体写回，避免覆盖其它预留键
        if (array_key_exists('site_diy', $param)) {
            // 兼容前端传对象或 JSON 字符串两种形式
            $diyIn = is_string($param['site_diy']) ? json_decode($param['site_diy'], true) : $param['site_diy'];
            // 非数组直接忽略，不让脏数据进库
            if (is_array($diyIn)) {
                // 读库里已存的装修对象作为合并底版
                $cur = (new Seller())->findOne(['id' => $this->sellerId()], 'id,site_diy')['data'] ?? [];
                // 旧值是 JSON 文本，解码成数组；坏数据给空数组
                $old = is_string($cur['site_diy'] ?? '') ? (json_decode($cur['site_diy'], true) ?: []) : [];
                if (!is_array($old)) {
                    $old = [];
                }
                // 只允许写白名单键，防止商户往 site_diy 塞任意结构
                if (array_key_exists('partners', $diyIn)) {
                    // partners：[{name, logo}]，逐条清洗成纯字符串字段并去掉全空条目
                    $list = is_array($diyIn['partners']) ? $diyIn['partners'] : [];
                    $clean = [];
                    foreach ($list as $one) {
                        // 只接受数组条目
                        if (!is_array($one)) {
                            continue;
                        }
                        // 名称与 logo 都截成字符串，避免数字/null 进库
                        $name = trim((string) ($one['name'] ?? ''));
                        $logo = trim((string) ($one['logo'] ?? ''));
                        // 名字和 logo 都空的条目没有意义，丢弃
                        if ($name === '' && $logo === '') {
                            continue;
                        }
                        $clean[] = ['name' => $name, 'logo' => $logo];
                    }
                    // 最多 30 个品牌，防止恶意塞爆 JSON 列
                    $old['partners'] = array_slice($clean, 0, 30);
                }

                // advantageCards：[{title, desc, bg, link}]，侧栏「我们的优势」卡片轮播数据
                if (array_key_exists('advantageCards', $diyIn)) {
                    // 非数组直接当空配置，商户删光卡片时走的就是这条路径
                    $list = is_array($diyIn['advantageCards']) ? $diyIn['advantageCards'] : [];
                    $clean = [];
                    foreach ($list as $one) {
                        // 只接受数组条目，字符串/null 跳过
                        if (!is_array($one)) {
                            continue;
                        }
                        // 标题截 40 字，侧栏卡只有 200 多像素宽
                        $title = mb_substr(trim((string) ($one['title'] ?? '')), 0, 40);
                        // 描述截 120 字，样式里还会再显示两行
                        $desc = mb_substr(trim((string) ($one['desc'] ?? '')), 0, 120);
                        // 背景图地址，空字符串代表没上传
                        $bg = trim((string) ($one['bg'] ?? ''));
                        // 跳转链接，空字符串代表不可点
                        $link = trim((string) ($one['link'] ?? ''));
                        // 地址和链接只接受 http(s) 或站内路径，挡掉 javascript: 注入
                        if ($bg !== '' && !preg_match('#^(https?://|/)[^\s]+$#i', $bg)) {
                            $bg = '';
                        }
                        // 链接同样校验，非法就置空，前台不渲染可点区域
                        if ($link !== '' && !preg_match('#^(https?://|/)[^\s]+$#i', $link)) {
                            $link = '';
                        }
                        // 四个字段全空说明是空行，丢弃不入库
                        if ($title === '' && $desc === '' && $bg === '' && $link === '') {
                            continue;
                        }
                        // 按固定键顺序写入，避免前端拿到多余字段
                        $clean[] = ['title' => $title, 'desc' => $desc, 'bg' => $bg, 'link' => $link];
                    }
                    // 最多 12 张：侧栏窄，再多商户自己也看不过来
                    $old['advantageCards'] = array_slice($clean, 0, 12);
                }
                // layout：模块布局配置 {order:[...], slots:{key:'top|left|right'}, visible:{key:bool}}
                if (array_key_exists('layout', $diyIn)) {
                    // 允许出现的模块键白名单，防止商户塞自定义 key 打到前台动态组件
                    $allowed = ['banner', 'goods', 'about', 'advantage', 'cate', 'profile', 'gallery', 'honor', 'partner', 'news', 'contact'];
                    // 默认栏位：轮播通栏、三项左栏、其余右栏
                    $defaultSlots = ['banner' => 'top', 'profile' => 'left', 'cate' => 'left', 'advantage' => 'left', 'goods' => 'right', 'about' => 'right', 'gallery' => 'right', 'honor' => 'right', 'partner' => 'right', 'news' => 'right', 'contact' => 'right'];
                    // 布局入参非数组时当空配置
                    $lay = is_array($diyIn['layout']) ? $diyIn['layout'] : [];

                    // order：只保留白名单键并去重，保证每个模块恰好出现一次
                    $orderRaw = is_array($lay['order'] ?? null) ? $lay['order'] : [];
                    $cleanOrder = [];
                    foreach ($orderRaw as $key) {
                        // 非白名单键或已收录的直接跳过
                        $key = (string) $key;
                        if (!in_array($key, $allowed, true) || in_array($key, $cleanOrder, true)) {
                            continue;
                        }
                        $cleanOrder[] = $key;
                    }
                    // 商户漏掉的模块按默认顺序补到末尾，避免模块凭空消失
                    foreach ($allowed as $key) {
                        if (!in_array($key, $cleanOrder, true)) {
                            $cleanOrder[] = $key;
                        }
                    }

                    // slots / visible：按白名单键归一，非法栏位回落默认、可见性缺省为显示
                    $slots = [];
                    $visible = [];
                    foreach ($allowed as $key) {
                        // 栏位只接受 top/left/right
                        $slot = (string) ($lay['slots'][$key] ?? $defaultSlots[$key]);
                        $slots[$key] = in_array($slot, ['top', 'left', 'right'], true) ? $slot : $defaultSlots[$key];
                        // 可见性缺省 true；显式 false / 0 才隐藏
                        $vis = $lay['visible'][$key] ?? true;
                        $visible[$key] = !in_array($vis, [false, 0, '0', 'false'], true);
                    }
                    // 写回 layout 白名单结构
                    $old['layout'] = ['order' => $cleanOrder, 'slots' => $slots, 'visible' => $visible];
                }
                // 合并后整体写回 site_diy 列
                $data['site_diy'] = json_encode($old, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }

        // 官网网址：必须是 http(s)，否则清空——模板里会把它当外链打开，防止 javascript: 注入
        if (array_key_exists('web', $data)) {
            $web = $data['web'];
            if ($web !== '' && !preg_match('#^https?://[^\s]+$#i', $web)) {
                $data['web'] = '';
            }
        }

        // 联系人/手机号沿用商户端原有校验口径（见 SystemService::saveInfo），但只在提交了它们时校验
        if (isset($data['contacts']) && $data['contacts'] === '') {
            return dataReturn(-10, '请输入联系人');
        }
        if (isset($data['phone']) && $data['phone'] !== '' && !isValidPhoneNumber($data['phone'])) {
            return dataReturn(-11, '请输入正确的手机号');
        }

        // 手机号唯一性与原逻辑一致：不能与其它店铺重复（同号说明是同一个人开了两家店）
        if (!empty($data['phone'])) {
            $has = (new Seller())->findOne([
                ['id', '<>', $this->sellerId()],
                ['phone', '=', $data['phone']],
            ])['data'];
            if (!empty($has)) {
                return dataReturn(-12, '该手机号已被绑定，无法操作');
            }
        }

        $data['update_time'] = now();

        return (new Seller())->updateByWhere($data, ['id' => $this->sellerId()]);
    }

    // sellerId：从商户会话里取店铺 id，取不到返回 0（外层会因查不到店铺而报错）
    private function sellerId(): int
    {
        return intval($this->base['seller_id'] ?? 0);
    }
}
