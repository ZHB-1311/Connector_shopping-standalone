<?php
// +----------------------------------------------------------------------
// | 商品属性模板（原 sp_goods_attr_tpl 表）
// |
// | 这是一份「配置目录」而非商品数据：只有几条模板，供后台/商户在编辑商品
// | 属性时选择。为减少表数量，改存到通用配置表 sp_sys_setting：
// |   type = 'goods'，key = 'goods_attr_tpl'，value = JSON 数组
// |   [{"id":20,"name":"SD卡连接器","value":{"id":0,"item":[...],"value":[...]},"cid":0,"sort":0}, ...]
// | 详见 docs/db/README.md
// +----------------------------------------------------------------------
namespace app\common\service;

use think\facade\Db;

class GoodsAttrTplService
{
    const KEY  = 'goods_attr_tpl';
    const TYPE = 'goods';

    /** 全部模板（value 已解码为数组） */
    public static function list(): array
    {
        $raw = Db::name('sys_setting')->where('key', self::KEY)->value('value');
        $arr = json_decode((string) $raw, true);
        if (!is_array($arr)) {
            return [];
        }
        foreach ($arr as &$row) {
            $row['value'] = self::decodeValue($row['value'] ?? null);
        }
        unset($row);
        return $arr;
    }

    /** 取一条 */
    public static function find(int $id): ?array
    {
        foreach (self::list() as $row) {
            if ((int) $row['id'] === $id) {
                return $row;
            }
        }
        return null;
    }

    /** 名称是否已存在（$excludeId 用于编辑时排除自身） */
    public static function nameExists(string $name, int $excludeId = 0): bool
    {
        foreach (self::list() as $row) {
            if ((int) $row['id'] !== $excludeId && (string) $row['name'] === $name) {
                return true;
            }
        }
        return false;
    }

    /** 新增 */
    public static function add(string $name, $value, int $cid = 0, int $sort = 0): array
    {
        $rows = self::list();
        $maxId = 0;
        foreach ($rows as $row) {
            $maxId = max($maxId, (int) $row['id']);
        }
        $rows[] = [
            'id'    => $maxId + 1,
            'name'  => $name,
            'value' => self::decodeValue($value),
            'cid'   => $cid,
            'sort'  => $sort,
        ];
        self::save($rows);
        return dataReturn(0, '操作成功', []);
    }

    /** 编辑 */
    public static function update(int $id, string $name, $value): array
    {
        $rows = self::list();
        $found = false;
        foreach ($rows as &$row) {
            if ((int) $row['id'] === $id) {
                $row['name'] = $name;
                $row['value'] = self::decodeValue($value);
                $found = true;
                break;
            }
        }
        unset($row);
        if (!$found) {
            return dataReturn(-1, '模板不存在', []);
        }
        self::save($rows);
        return dataReturn(0, '操作成功', []);
    }

    /** 删除 */
    public static function delete(int $id): array
    {
        $rows = array_values(array_filter(self::list(), function ($row) use ($id) {
            return (int) $row['id'] !== $id;
        }));
        self::save($rows);
        return dataReturn(0, '操作成功', []);
    }

    /**
     * 分页（返回结构与 ThinkPHP paginator 的 JSON 一致，兼容后台列表页）
     */
    public static function page(int $page, int $limit, string $name = ''): array
    {
        $rows = self::list();
        if ($name !== '') {
            $rows = array_values(array_filter($rows, function ($row) use ($name) {
                return mb_strpos((string) $row['name'], $name) !== false;
            }));
        }
        // 与原来 ->order('id desc') 一致
        usort($rows, function ($a, $b) {
            return (int) $b['id'] <=> (int) $a['id'];
        });

        $total = count($rows);
        $limit = max(1, $limit);
        $offset = max(0, ($page - 1) * $limit);
        $slice = array_slice($rows, $offset, $limit);

        // 每行附 attr（原来 paginator->each 里 json_decode(value) 的等价物）
        foreach ($slice as &$row) {
            $row['attr'] = $row['value'];
        }
        unset($row);

        return dataReturn(0, 'success', [
            'total'        => $total,
            'per_page'     => $limit,
            'current_page' => $page,
            'last_page'    => (int) ceil($total / $limit),
            'data'         => $slice,
        ]);
    }

    private static function save(array $rows): void
    {
        $json = json_encode($rows, JSON_UNESCAPED_UNICODE);
        $exists = Db::name('sys_setting')->where('key', self::KEY)->find();
        if ($exists) {
            Db::name('sys_setting')->where('key', self::KEY)->update(['value' => $json]);
        } else {
            Db::name('sys_setting')->insert([
                'type'  => self::TYPE,
                'text'  => '商品属性模板',
                'key'   => self::KEY,
                'value' => $json,
            ]);
        }
    }

    private static function decodeValue($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if ($value === null || $value === '') {
            return [];
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }
}
