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

namespace app\admin\controller\system;

use app\admin\controller\Base;
use app\admin\service\CacheService;
use app\admin\service\SystemService;
use app\common\model\user\UserAgreement;
use app\common\model\system\Temp;
use strategy\sms\SmsProvider;
use think\facade\Db;

class System extends Base
{
    /**
     * 基础配置
     */
    public function index(SystemService $systemService)
    {
        if (request()->isPost()) {
            $post = input('post.');
            // 会员配置首次保存时配置行可能还不存在（saveSystem 只 UPDATE 不 INSERT），先补插一行再走统一保存
            if (array_key_exists('free_view_pages', $post) && !Db::name('sys_setting')->where('key', 'free_view_pages')->find()) {
                Db::name('sys_setting')->insert([
                    'type'  => 'member',
                    'text'  => '展示翻页数量',
                    'key'   => 'free_view_pages',
                    'value' => ($post['free_view_pages'] === '' || $post['free_view_pages'] === null) ? '5' : $post['free_view_pages']
                ]);
            }

            // 优惠券列开关首次保存时配置行可能不存在（saveSystem 只 UPDATE 不 INSERT），先补插一行
            if (array_key_exists('coupon_col_show', $post) && !Db::name('sys_setting')->where('key', 'coupon_col_show')->find()) {
                Db::name('sys_setting')->insert([
                    'type'  => 'other',
                    'text'  => '商品列表优惠券列',
                    'key'   => 'coupon_col_show',
                    // 只有明确传 2 才按隐藏入库，空串/异常值一律按显示
                    'value' => (string) $post['coupon_col_show'] === '2' ? '2' : '1'
                ]);
            }

            // 日期筛选开关首次保存时配置行不存在（saveSystem 只 UPDATE 不 INSERT），先补插一行
            if (array_key_exists('cate_date_filter_open', $post) && !Db::name('sys_setting')->where('key', 'cate_date_filter_open')->find()) {
                Db::name('sys_setting')->insert([
                    'type'  => 'other',
                    'text'  => '商品列表日期筛选',
                    'key'   => 'cate_date_filter_open',
                    // 只有明确传 2 才按隐藏入库，空串/异常值一律按显示
                    'value' => (string) $post['cate_date_filter_open'] === '2' ? '2' : '1'
                ]);
            }

            // 分页设置：前端整段提交 JSON 字符串（axios 会把对象转成 [object Object]，必须收字符串再 decode）
            $pageSettingsRaw = input('post.page_settings', '');
            $pageSettings = is_array($pageSettingsRaw) ? $pageSettingsRaw : json_decode((string) $pageSettingsRaw, true);
            if (is_array($pageSettings)) {
                foreach ($pageSettings as $key => $val) {
                    // 只接受 page_ 开头的合法键，防误写其它配置分组
                    if (!preg_match('/^page_[A-Za-z0-9_]+$/', (string) $key)) continue;
                    $n = intval($val);
                    // 5~1000 之外的值忽略，避免一次拉全库或分页不可用
                    if ($n < 5 || $n > 1000) continue;
                    $row = Db::name('sys_setting')->where('key', $key)->find();
                    if ($row) {
                        Db::name('sys_setting')->where('key', $key)->update(['value' => (string) $n]);
                    } else {
                        // saveSystem 只 UPDATE 不 INSERT，首次保存必须补插配置行
                        Db::name('sys_setting')->insert([
                            'type' => 'page', 'text' => '分页设置 ' . $key,
                            'key' => $key, 'value' => (string) $n
                        ]);
                    }
                }
            }
            // 从普通配置里摘掉，避免 saveSystem 把数组写进 sys_setting
            unset($post['page_settings']);

            // 各模块自己的分页档位：前端同样以 JSON 字符串提交，兼容旧版数组传参
            $pageOptionRaw = input('post.page_option_settings', '');
            $pageOptionSettings = is_array($pageOptionRaw) ? $pageOptionRaw : json_decode((string) $pageOptionRaw, true);
            if (is_array($pageOptionSettings)) {
                foreach ($pageOptionSettings as $key => $json) {
                    // 只接受 page_ 开头的合法键，且必须是模块档位键
                    if (!preg_match('/^page_[A-Za-z0-9_]+_options$/', (string) $key)) continue;
                    // 前端整体 JSON.stringify 后每项是字符串；若 TP 已自动解成数组也直接接受
                    $opts = is_array($json) ? $json : json_decode((string) $json, true);
                    if (!is_array($opts)) continue;
                    $clean = [];
                    foreach ($opts as $one) {
                        $n = intval($one);
                        // 5~1000 的整数去重后保留
                        if ($n >= 5 && $n <= 1000) $clean[$n] = $n;
                    }
                    // 全非法就跳过，不覆盖已有档位
                    if (!$clean) continue;
                    ksort($clean);
                    $value = json_encode(array_values($clean));
                    $row = Db::name('sys_setting')->where('key', $key)->find();
                    if ($row) {
                        Db::name('sys_setting')->where('key', $key)->update(['value' => $value]);
                    } else {
                        Db::name('sys_setting')->insert([
                            'type' => 'page', 'text' => '分页档位 ' . $key,
                            'key' => $key, 'value' => $value
                        ]);
                    }
                }
            }
            // 从普通配置里摘掉，避免 saveSystem 把数组写进 sys_setting
            unset($post['page_option_settings']);

            // 分页候选项：自定义组件用 JSON 字符串提交，先解码再校验
            if (array_key_exists('page_size_options', $post)) {
                $opts = json_decode((string) $post['page_size_options'], true);
                if (!is_array($opts)) $opts = [];
                $clean = [];
                foreach ($opts as $one) {
                    $n = intval($one);
                    // 只保留 5~1000 的整数并自动去重
                    if ($n >= 5 && $n <= 1000) $clean[$n] = $n;
                }
                // 空列表退回默认三档，避免前台没有可选项
                if (!$clean) $clean = [72, 102, 126];
                ksort($clean);
                $value = json_encode(array_values($clean));
                $row = Db::name('sys_setting')->where('key', 'page_size_options')->find();
                if ($row) {
                    Db::name('sys_setting')->where('key', 'page_size_options')->update(['value' => $value]);
                } else {
                    // saveSystem 只 UPDATE，首次仍要补插
                    Db::name('sys_setting')->insert([
                        'type' => 'page', 'text' => '分页候选项',
                        'key' => 'page_size_options', 'value' => $value
                    ]);
                }
                // 分类页公共档位同步写一份模块档位，保证后台「分页设置」下拉和前台档位完全一致
                $catKey = 'page_api_web_cate_goods_options';
                $catRow = Db::name('sys_setting')->where('key', $catKey)->find();
                if ($catRow) {
                    Db::name('sys_setting')->where('key', $catKey)->update(['value' => $value]);
                } else {
                    Db::name('sys_setting')->insert([
                        'type' => 'page', 'text' => '分页档位 ' . $catKey,
                        'key' => $catKey, 'value' => $value
                    ]);
                }
                // 从普通配置里摘掉，避免 saveSystem 把 JSON 写进 value
                unset($post['page_size_options']);
            }

            $systemService->saveSystem($post);
            return jsonReturn(0, '保存成功');
        }

        return jsonReturn(0, 'success', [
            'base' => getConfByType('base'),
            'shop_base' => getConfByType('shop_base'),
            'shop_user_level' => getConfByType('shop_user_level'),
            'shop_refund' => getConfByType('shop_refund'),
            'member' => getConfByType('member'),
            // 其他设置分组：优惠券列默认显隐（1=显示 2=隐藏）
            'other' => getConfByType('other'),
            // 水印设置页签的数据也走本接口（面板按 sections 的 key 取分组）；
            // 漏返回会让 resolveSource 回退到整棵 data，开关读不到值就一律显示「关闭」
            'watermark' => getConfByType('watermark'),
            // 分页设置分组：page_<模块> 每页条数 + page_size_options 候选项
            'page' => getConfByType('page')
        ]);
    }

    /**
     * 水印设置（图片 / PDF 开关；关掉后用户直接看原图/原 PDF，不再走 watermark_image_cache）
     * 只写本页两个键：sp_sys_setting 的 type='watermark'，key=wm_image_open / wm_pdf_open，1=开 2=关
     */
    public function watermark(SystemService $systemService)
    {
        if (request()->isPost()) {

            // 只允许改这两个键，避免前端误传把别组配置一起覆盖
            $allow = ['wm_image_open', 'wm_pdf_open'];
            // 收集合法键的提交值
            $param = [];
            foreach ($allow as $key) {
                // 取本键提交值（'0'、''、null 都算没提交有效值）
                $val = input('post.' . $key);
                // 只写有意义的值：空串/空表示页面没带这个开关（如旧版页面、字段未加载），
                // 这时不写库，避免把已有的 1/2 覆盖成空串导致开关状态错乱（2026-11-16 踩过）
                if ($val === null || $val === '') {
                    continue;
                }
                // 统一成 1/2 字符串：只有明确传 2 才关闭，其余按开启
                $param[$key] = (string) $val === '2' ? '2' : '1';
            }
            // 调用与其它配置页相同的保存逻辑（按 key 更新 value）
            $systemService->saveSystem($param);
            return jsonReturn(0, '保存成功');
        }

        return jsonReturn(0, 'success', [
            'watermark' => getConfByType('watermark')
        ]);
    }

    /**
     * 短信配置
     */
    public function sms(SystemService $systemService)
    {
        if (request()->isPost()) {

            $systemService->saveSystem(input('post.'));
            return jsonReturn(0, '保存成功');
        }

        return jsonReturn(0, 'success', getConfByType('sms'));
    }

    /**
     * 海报配置
     */
    public function poster(SystemService $systemService)
    {
        if (request()->isPost()) {

            $param = input('post.');
            if (isset($param['file'])) {
                unset($param['file']);
            }

            $systemService->saveSystem($param);
            return jsonReturn(0, '保存成功');
        }

        return jsonReturn(0, 'success', [
            'poster' => getConfByType('poster'),

        ]);
    }

    /**
     * 支付配置
     */
    public function pay(SystemService $systemService)
    {
        if (request()->isPost()) {

            $param = input('post.');
            if (isset($param['file'])) {
                unset($param['file']);
            }

            $systemService->saveSystem($param);
            return jsonReturn(0, '保存成功');
        }

        return jsonReturn(0, 'success', [
            'alipay' => getConfByType('alipay'),
            'wechat' => getConfByType('wechat_pay'),
            'balance' => getConfByType('balance_pay')
        ]);
    }

    /**
     * 物流配置
     */
    public function express(SystemService $systemService)
    {
        if (request()->isPost()) {

            $systemService->saveSystem(input('post.'));
            return jsonReturn(0, '保存成功');
        }

        return jsonReturn(0, 'success', getConfByType('express'));
    }

    /**
     * 协议配置
     */
    public function agreement(UserAgreement $userAgreementModel)
    {
        if (request()->isPost()) {

            $param = input('post.');

            $has = $userAgreementModel->findOne([
                'type' => $param['type']
            ], 'id')['data'];

            if (!empty($has)) {
                $userAgreementModel->updateById([
                    'content' => $param['content'],
                    'update_time' => now()
                ], $has['id']);
            } else {
                $userAgreementModel->insertOne([
                    'type' => $param['type'],
                    'content' => $param['content'],
                    'create_time' => now()
                ]);
            }

            return jsonReturn(0 ,'保存成功');
        }

        $agreementList = $userAgreementModel->getAllList()['data'];

        $agreementMap = [
            1 => '',
            2 => '',
            3 => ''
        ];

        if (!empty($agreementList)) {
            foreach ($agreementList as $vo) {
                $agreementMap[$vo['type']] = $vo['content'];
            }
        }

        return jsonReturn(0, 'success', $agreementMap);
    }

    /**
     * 三方存储配置
     */
    public function store(SystemService $systemService)
    {
        if (request()->isPost()) {

            $systemService->saveSystem(input('post.'));
            return jsonReturn(0, '保存成功');
        }

        return jsonReturn(0, 'success', [
            'store' => getConfByType('store'),
            'aliyun' => getConfByType('store_oss'),
            'qiniu' => getConfByType('store_qiniu'),
            'qcloud' => getConfByType('store_tencent'),
        ]);
    }

    /**
     * 缓存设置：缓存清单与体积（GET）。
     * 体积统计缓存 10 分钟；fresh=1 时强制重新扫描。
     */
    public function cacheInfo()
    {
        // fresh=1：运营点「刷新状态」时跳过体积缓存
        $fresh = (int) input('get.fresh', 0) === 1;
        // 分类树供「按分类清理」的级联选择器使用；status=2 的隐藏分类标注出来
        $cates = Db::name('goods_cate')->field('id,pid,name,status')->order('sort asc, id asc')->select()->toArray();
        foreach ($cates as &$c) {
            if ((int) ($c['status'] ?? 1) === 2) {
                $c['name'] = (string) $c['name'] . '（已隐藏）';
            }
            unset($c['status']);
        }
        unset($c);
        return jsonReturn(0, 'success', [
            'groups' => CacheService::inventory($fresh),
            'cate_tree' => makeTree($cates),
        ]);
    }

    /**
     * 缓存设置：按勾选项清理（POST keys=逗号分隔）。
     * 只接受 CacheService 白名单里的 key；水印目录可能耗时几分钟，解除脚本超时。
     */
    public function clearCache()
    {
        // 前端用 URLSearchParams 提交，数组会被转成 "a,b" 字符串，这里按逗号拆开
        $raw = (string) input('post.keys', '');
        // 去空白、去空项、去重，避免同一项被重复清理
        $keys = array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)))));
        // 一项都没选时直接返回提示，不执行任何删除
        if (!$keys) {
            return jsonReturn(-1, '请先选择要清理的缓存');
        }
        // 是否提升图片版本号：默认 1（让用户端不再用旧缓存）；运营只想释放磁盘时可传 0
        $bumpWmVer = (int) input('post.bump_ver', 1) === 1;
        // 水印缓存 23 万+ 文件，删除时间可能超过 30 秒；解除 PHP 脚本超时限制
        @set_time_limit(0);
        // 交给服务层按白名单清理，并返回逐项结果
        $results = CacheService::clear($keys, $bumpWmVer);
        return jsonReturn(0, '清理完成', ['results' => $results]);
    }

    /**
     * 缓存设置：按分类统计/清理水印缓存与缩略图缓存。
     * dry=1 只统计预览；dry=0 真正删除；bump_ver=1 时同时更换全站图片地址（默认 0）。
     */
    public function clearCateCache()
    {
        // 前端用 URLSearchParams 提交，数组会变成 "a,b" 字符串，这里统一按逗号拆
        $rawKeys = (string) input('post.keys', '');
        $keys = array_values(array_unique(array_filter(array_map('trim', explode(',', $rawKeys)))));
        // 分类 id 只保留正整数
        $rawCates = (string) input('post.cate_ids', '');
        $cateIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $rawCates)))));
        // 缓存类型或分类为空时不执行任何操作
        if (!$keys || !$cateIds) {
            return jsonReturn(-1, '请选择分类和缓存类型');
        }
        // dry 默认 1：没明确传 0 一律只统计，避免误删
        $dry = (int) input('post.dry', 1) === 1;
        // 分类清理默认不换全站图片地址，运营明确勾选才传 1
        $bumpWmVer = (int) input('post.bump_ver', 0) === 1;
        // 大分类可能命中十几万目录，解除脚本超时限制
        @set_time_limit(0);
        // 交给服务层处理，返回统计或清理结果
        $res = CacheService::cateCache($cateIds, $keys, $dry, $bumpWmVer);
        if (empty($res['ok'])) {
            return jsonReturn(-1, $res['msg'] ?? '处理失败');
        }
        return jsonReturn(0, $dry ? '统计完成' : '清理完成', $res);
    }

    /**
     * 站内信模板
     */
    public function temp(Temp  $userAgreementModel)
    {
        if (request()->isPost()) {

            $param = input('post.');

            $has = $userAgreementModel->findOne([
                'type' => $param['type']
            ], 'id')['data'];

            if (!empty($has)) {
                $userAgreementModel->updateById([
                    'title' => $param['title'],
                    'content' => $param['content'],
                    'update_time' => now()
                ], $has['id']);
            } else {
                $userAgreementModel->insertOne([
                    'title' => $param['title'],
                    'type' => $param['type'],
                    'content' => $param['content'],
                    'create_time' => now()
                ]);
            }

            return jsonReturn(0 ,'保存成功');
        }

        $agreementList = $userAgreementModel->getAllList()['data'];



        $agreementMap = [
            1 =>[],
            2 =>[],
            3 =>[],
            4 =>[],
            5 =>[],
            6 =>[],
            7=>[],
        ];

        if (!empty($agreementList)) {
            foreach ($agreementList as $vo) {
                $agreementMap[$vo['type']]['content'] = $vo['content'];
                $agreementMap[$vo['type']]['title'] = $vo['title'];
            }
        }

        return jsonReturn(0, 'success', $agreementMap);
    }

    // 在短信相关控制器中添加测试发送方法
    public function testSms()
    {
        $params = input('post.');

        // 验证参数
        if (empty($params['phone']) || empty($params['code']) || empty($params['template'])) {
            return json(['code' => -1, 'msg' => '参数不完整']);
        }

        // 获取配置
        $smsConfig = getConfByType('sms');
     

        // 根据模板选择对应的模板CODE
        $templateFieldMap = [
            'com' => 'com_sms_code',
            'login' => 'login_sms_code',
            'reg' => 'reg_sms_code',
            'forget' => 'forget_sms_code',
            'bind' => 'bind_sms_code',
            'join_pass' => 'join_pass_code',
            'join_reject' => 'join_reject_code'
        ];

        if (!isset($templateFieldMap[$params['template']])) {
            return json(['code' => -1, 'msg' => '无效的模板类型']);
        }

        $templateCode = $smsConfig[$templateFieldMap[$params['template']]] ?? '';
        if (!$templateCode) {
            return json(['code' => -1, 'msg' => '该模板CODE未配置']);
        }

        // 构建发送参数
        $sendParams = [
            'phone' => $params['phone'],
            'code' => $params['code'],
            'templateCode' => $templateCode,
            'signName' => $smsConfig['sign_name'],
            'provider' => $params['provider'] ?? $smsConfig['sms_provider'] ?? 'ali'
        ];

        // 根据服务商添加不同的密钥
        if ($sendParams['provider'] === 'ali') {
            $sendParams['accessKeyId'] = $smsConfig['access_key_id'] ?? '';
            $sendParams['accessKeySecret'] = $smsConfig['access_key_secret'] ?? '';
        } else if ($sendParams['provider'] === 'tencent') {
            $sendParams['secretId'] = $smsConfig['tencent_secret_id'] ?? '';
            $sendParams['secretKey'] = $smsConfig['tencent_secret_key'] ?? '';
            $sendParams['smsSdkAppId'] = $smsConfig['tencent_sms_app_id'] ?? '';
            $sendParams['region'] = $smsConfig['tencent_region'] ?? 'ap-guangzhou';
        }
 
        // 发送短信
        $smsProvider = new SmsProvider($sendParams['provider']);
        $smsService = $smsProvider->getStrategy();

        $result = $smsService->send($sendParams);
        return json($result);
    }




}