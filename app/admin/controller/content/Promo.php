<?php
// +----------------------------------------------------------------------
// | 后台宣传栏管理控制器：维护 sp_promo（标题 / 描述 / 图片组），前台宣传栏卡片读取
// +----------------------------------------------------------------------
use app\admin\controller\Base;
namespace app\admin\controller\content;

use think\facade\Db;

class Promo extends Base
{
    /**
     * index：运营打开「宣传栏管理」列表或按标题搜索时触发；按 id 倒序分页
     */
    public function index()
    {
        // 列表走 POST，page/limit/title 都在 post 里
        $param = input('post.');
        // 查询条件：空条件不拼 LIKE，避免无谓扫描
        $where = [];
        // 标题搜索：模糊匹配
        if (!empty($param['title'])) {
            // 条件数组由 ORM 转义，防注入
            $where[] = ['title', 'like', '%' . $param['title'] . '%'];
        }
        // 分页查询，只取展示用字段（images 原样返回 JSON 字符串，由前端解析成数组）
        $list = Db::name('promo')
            ->field('id,title,description,images')
            ->where($where)
            ->order('id desc')
            ->paginate((int) ($param['limit'] ?? 20));
        // code=0 表示成功，前端拦截器只透传 data
        return json(dataReturn(0, 'success', $list));
    }

    /**
     * buildRow：把表单提交值收敛为 sp_promo 白名单字段；images 统一转成 JSON 字符串落库
     */
    private function buildRow(array $post): array
    {
        // images 可能是数组（JSON 提交）或 JSON 字符串（表单提交），统一解析成数组
        $images = $post['images'] ?? [];
        // 字符串就先尝试按 JSON 解，解不出来且非空就当单张图片地址
        if (is_string($images)) {
            // JSON 解析结果
            $decoded = json_decode($images, true);
            // 解出数组就用它，否则空串当空数组、有值当单张
            $images = is_array($decoded) ? $decoded : ($images !== '' ? [$images] : []);
        }
        // 非数组一律兜底为空数组，防止脏数据写库
        if (!is_array($images)) {
            $images = [];
        }
        // 逐项去空格并过滤空串，保留成功上传的地址并重新编号
        $images = array_values(array_filter(array_map(function ($u) {
            // 统一转字符串再去首尾空白
            return trim((string) $u);
        }, $images)));
        // 返回白名单字段
        return [
            // 标题去首尾空格
            'title' => trim((string) ($post['title'] ?? '')),
            // 描述允许为空，保留换行
            'description' => (string) ($post['description'] ?? ''),
            // 图片数组转 JSON 字符串，保留中文和斜杠不转义，方便排查
            'images' => json_encode($images, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    /**
     * add：点「新增」并保存时触发；只写白名单字段
     */
    public function add()
    {
        // 收敛表单字段
        $row = $this->buildRow(input('post.'));
        // 标题为空直接拒绝，前台卡片必须有标题
        if ($row['title'] === '') {
            return json(dataReturn(-1, '标题不能为空'));
        }
        // 插入宣传栏表
        Db::name('promo')->insert($row);
        // 返回成功，前端会关弹窗并刷新列表
        return json(dataReturn(0, 'success'));
    }

    /**
     * edit：编辑态点「保存」时触发；按 id 更新
     */
    public function edit()
    {
        // 先取 id，缺失时拒绝，避免误写整表
        $id = (int) input('post.id');
        // id 非法直接返回错误
        if ($id <= 0) {
            return json(dataReturn(-1, '缺少宣传栏 id'));
        }
        // 收敛表单字段
        $data = $this->buildRow(input('post.'));
        // 标题为空直接拒绝
        if ($data['title'] === '') {
            return json(dataReturn(-1, '标题不能为空'));
        }
        // 按主键更新白名单字段
        Db::name('promo')->where('id', $id)->update($data);
        // 返回成功
        return json(dataReturn(0, 'success'));
    }

    /**
     * del：运营点「删除」并确认后触发；只删该行，不清理已上传图片文件（可能被其它记录共用）
     */
    public function del()
    {
        // 删除按钮以 GET ?id= 发出
        $id = (int) input('param.id');
        // id 非法直接拒绝
        if ($id <= 0) {
            return json(dataReturn(-1, '缺少宣传栏 id'));
        }
        // 物理删除这一行
        Db::name('promo')->where('id', $id)->delete();
        // 返回成功
        return json(dataReturn(0, 'success'));
    }
}
