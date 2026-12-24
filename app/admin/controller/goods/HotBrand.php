<?php
namespace app\admin\controller\goods;

use app\admin\controller\Base;
use think\facade\Db;

class HotBrand extends Base
{
    /**
     * index：运营打开「热销品牌」列表或输入品牌名搜索时触发；按 sort 倒序分页，全部字段放进 data 交给前端
     */
    public function index()
    {
        // useCrudPage 默认以 POST 拉列表，page/limit/name 都在 post 里
        $param = input('post.');
        // 初始化查询条件数组
        $where = [];
        // 搜索框为空时不加 LIKE，避免空条件拖慢全表扫描
        if (!empty($param['name'])) {
            // 用数组式条件，由 ORM 处理转义
            $where[] = ['name', 'like', '%' . $param['name'] . '%'];
        }
        // TP 分页对象序列化后自带 total 与 data，正好符合前端 normalize 的嵌套形态
        $list = Db::name('hot_brand')
            // 显式字段白名单：新增的企查查工商字段不放行，前端表格列会取到 undefined 显示空白
            ->field('id,name,code,summary,link,logo,sort,status,update_time,'
                . 'business_performance,legal_representative,registered_capital,establishment_date,'
                . 'province,city,county,phone,email,unified_social_credit_code,'
                . 'taxpayer_identification_number,business_registration_number,'
                . 'type_of_business,industry,registered_address,business_scope')
            ->where($where)
            ->order('sort desc, id asc')
            ->paginate((int) ($param['limit'] ?? 20));
        // code=0 表示成功，前端拦截器只透传 data
        return json(dataReturn(0, 'success', $list));
    }

    /**
     * buildRow：把表单提交值收敛为表内白名单字段；编辑时未提交的字段不覆盖原值
     * 首字母有手填就用，留空则按品牌名自动推导
     */
    private function buildRow(array $post, bool $isEdit = false): array
    {
        // 品牌名去掉首尾空格，空串会在调用方被拒绝
        $row['name'] = trim((string) ($post['name'] ?? ''));
        // 手填首字母：去空格转大写；只有单个 A-Z 才采信，否则走自动推导
        $code = strtoupper(trim((string) ($post['code'] ?? '')));
        // 留空或非法时按名称自动推导（括号中文 > 中文跳省名/直辖市 > 英文首字母），推不出归 #
        $row['code'] = preg_match('/^[A-Z]$/', $code) ? $code : hotBrandCode($row['name']);
        // 以下字段弹窗已不再提交：新增给默认值，编辑时只在显式提交时才更新，防止空值覆盖历史值
        if (!$isEdit || array_key_exists('summary', $post)) {
            // 公司简介允许为空
            $row['summary'] = (string) ($post['summary'] ?? '');
        }
        // 外链只接受字符串，防止前端传数组
        if (!$isEdit || array_key_exists('link', $post)) {
            // 编辑弹窗仍会提交 link，这里照常更新
            $row['link'] = (string) ($post['link'] ?? '');
        }
        // logo 弹窗已移除，只在显式提交时更新
        if (!$isEdit || array_key_exists('logo', $post)) {
            // 留空则不进热门推荐回退列表（仅在新增或显式提交空值时发生）
            $row['logo'] = (string) ($post['logo'] ?? '');
        }
        // 排序弹窗已移除，只在显式提交时更新
        if (!$isEdit || array_key_exists('sort', $post)) {
            // 排序值允许负数，越大越靠前
            $row['sort'] = (int) ($post['sort'] ?? 0);
        }
        // 状态默认显示
        $status = (int) ($post['status'] ?? 1);
        // 只接受 1 显示 / 2 隐藏
        $row['status'] = in_array($status, [1, 2], true) ? $status : 1;
        // 每次新增或编辑都刷新更新时间
        $row['update_time'] = now();
        // 返回收敛后的字段数组
        return $row;
    }

    /**
     * add：点「新增」并保存时触发；只写白名单字段，创建时间用项目统一助手
     */
    public function add()
    {
        // 收敛表单字段
        $row = $this->buildRow(input('post.'));
        // 名称为空直接拒绝，前台不能出现空名字
        if ($row['name'] === '') {
            // -1 会让前端拦截器弹出错误提示
            return json(dataReturn(-1, '品牌名称不能为空'));
        }
        // 写入创建时间
        $row['create_time'] = now();
        // 插入热销品牌表
        Db::name('hot_brand')->insert($row);
        // 清前台目录元信息缓存（字母计数/总数/热门推荐），否则 60s 内仍是旧数据
        $this->clearMetaCache();
        // 成功后 composable 会关弹窗并刷新列表
        return json(dataReturn(0, 'success'));
    }

    /**
     * edit：编辑态点「保存」时触发；按 id 更新，不覆盖 create_time 与 source
     */
    public function edit()
    {
        // 先取 id，缺失时拒绝更新避免误写整表
        $id = (int) input('post.id');
        // id 非法直接返回错误
        if ($id <= 0) return json(dataReturn(-1, '缺少品牌 id'));
        // 收敛表单字段；编辑态传 true，未提交的简介/logo/排序保持原值
        $data = $this->buildRow(input('post.'), true);
        // 名称为空直接拒绝
        if ($data['name'] === '') return json(dataReturn(-1, '品牌名称不能为空'));
        // 按主键更新白名单字段
        Db::name('hot_brand')->where('id', $id)->update($data);
        // 改完后清前台目录元信息缓存，前台字母计数/热门推荐立即刷新
        $this->clearMetaCache();
        // 返回成功
        return json(dataReturn(0, 'success'));
    }

    /**
     * del：运营点「删除」并确认后触发；只删该行，不清理 logo 文件（可能被其它记录共用）
     */
    public function del()
    {
        // 删除按钮由 useCrudPage 以 GET ?id= 发出
        $id = (int) input('param.id');
        // id 非法直接拒绝
        if ($id <= 0) return json(dataReturn(-1, '缺少品牌 id'));
        // 物理删除这一行
        Db::name('hot_brand')->where('id', $id)->delete();
        // 删完同样清前台目录元信息缓存
        $this->clearMetaCache();
        // 返回成功
        return json(dataReturn(0, 'success'));
    }

    /**
     * clearMetaCache：品牌增删改后清掉前台目录元信息缓存（WebHotBrand::meta 的 60s 缓存）
     * 缓存键与 app/api/controller/WebHotBrand.php 的 meta() 保持一致
     */
    private function clearMetaCache(): void
    {
        // 异常不影响后台保存操作，最多让前台元信息多等 60s 自动过期
        try {
            cache('web_hot_brand_meta_v1', null);
        } catch (\Throwable $e) {
        }
    }
}
