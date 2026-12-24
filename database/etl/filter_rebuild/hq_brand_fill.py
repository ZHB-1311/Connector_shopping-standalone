# -*- coding: utf-8 -*-
"""把华秋(hqchip)的品牌筛选面按**华秋自己的三棵树**补进库内对应类目的品牌规格值。

落位口径（用户 2026-10-15 确认）：
- 华秋「连接器」1512 树 → 库内 409 连接器树
- 华秋「开关及按键」848 树 → 库内 370 按键开关树
- 华秋「线缆及配套」1356 树 → 库内 **410 线缆及配套**（独立顶级分类，1970 年代建）
- 类目映射：先按类目名（归一化：去空格/斜杠/括号）在对应华秋根下找子类；找不到就回退该根的品牌面。

只**插入缺失的值**（`sp_goods_rule_option` 有 uk_rule_item_value(rule_item_id,value)，INSERT IGNORE 幂等），
华秋值写 sort_order = 1000 + 华秋列表下标（立创值占 0..N-1，两边不打架）；
seller_id 按**供应商全名精确匹配**填（匹配不到记 0，即纯摆设）。

用法:
  python3 hq_brand_fill.py <cates.tsv> <our_items.tsv> <ours_values.tsv> <cookie_file> <out.sql>

  cates.tsv    : `cate_id\tpid\tname`
  our_items.tsv: `cate_id\ttpl_id\titem_id`（该分类的品牌规格项）
  ours_values.tsv: `option_id\titem_id\tvalue\tseller_id\tsort_order`
"""
import sys, re, json, time, urllib.request

ROOTS = {"1512": 409, "848": 370, "1356": 410}   # 华秋根 catId -> 库内 cate_id
# 库内类目名 -> 华秋 catId（沿用 merge_hq_api.py 的人工映射表：两边改名/粒度不同的情况）
MANUAL = {
    "以太网连接器(RJ45 RJ11)": "1523", "SD卡/存储卡连接器": "1522", "SIM卡连接器": "1522",
    "FFC/FPC连接器": "1518", "FFC连接线(柔性扁平线缆)": "1518", "IDC刺破式连接器(牛角/简牛)": "1521",
    "D-Sub/VGA连接器": "1525", "HDMI连接器": "1685", "USB连接器": "1515", "汽车连接器": "1544",
    "板对板与背板连接器": "1549", "胶壳(线对板/线对线)": "1530", "线对板针座": "1548",
    "插拔式接线端子": "1528", "螺钉式接线端子": "1528", "弹簧式接线端子": "1528",
    "栅栏式接线端子": "1528", "布线快速连接式接线端子": "1528", "接线端子": "1528",
    "IC/晶体管插座": "1533", "测试点/测试环": "1535", "音频连接器(耳机)": "1537",
    "电源连接器/插头": "1539", "DC电源连接器": "1539", "AC电源连接器": "1539",
    "圆形(线缆)连接器": "1540", "圆形DIN连接器": "1540", "光纤连接器": "1541",
    "金手指连接器": "1542", "RF射频同轴连接器": "1543", "馈电/射频绝缘子": "1543",
    "纽扣与条形电池连接器": "1532", "刀片/弹片接触电池连接器": "1532",
    "硬盘连接器(SAS/SATA/M.2)": "1686", "光模块连接器": "1687", "插针/插孔": "1553",
    "XLR(卡侬)连接器": "2116", "胶壳端子": "2112", "PCB焊接端子": "2111", "冷压端子": "1688",
    "水晶头": "1689", "欧式插座": "1690", "LED灯条/照明连接器": "1546", "板对板连接器": "1549",
    "轻触开关": "304", "拨码开关": "287", "滑动开关": "296", "检测开关": "1169",
    "船型开关": "1619", "旋转开关": "305", "旋转编码开关": "305", "旋转编码器": "305",
    "钮子开关": "1618", "微动开关": "1155", "锅仔片": "1614", "金属锅仔片": "1614",
    "拨轮开关": "297", "按键开关": "298", "按动开关": "298", "开关配件/盖帽": "913",
    "多功能开关": "293", "多向开关": "293", "操纵杆/导航开关": "293", "位置开关": "1155",
    "温控开关": "1169", "专用开关": "1623", "直键开关": "1618",
    # 线缆及配套（410 树）里库内叫「配件」、华秋叫「线缆及配套配件」
    "配件": "1958",
}
API = "https://www.hqchip.com/category/detailInfo.html?catId=%s"
UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36")


def norm(s):
    return re.sub(r"[\s_/\\&·・\-\+（）()]+", "", str(s or "")).lower()


def q(v):
    return "'" + str(v).replace("\\", "\\\\").replace("'", "\\'") + "'"


def detail(cookie, cat_id, retry=3):
    req = urllib.request.Request(API % cat_id, headers={"User-Agent": UA, "Cookie": cookie})
    last = None
    for _ in range(retry):
        try:
            with urllib.request.urlopen(req, timeout=25) as r:
                j = json.load(r)
            if str(j.get("retCode")) == "0" and j.get("result"):
                return j["result"]
            last = j.get("retMsg")
        except Exception as e:  # noqa
            last = str(e)
        time.sleep(1.5)
    raise RuntimeError("hq cat %s 抓取失败: %s" % (cat_id, last))


def brands(res):
    out, seen = [], set()
    for b in (res.get("filterBrand") or []):
        v = str(b.get("brand_name") or "").strip()
        if v and v not in seen:
            seen.add(v)
            out.append(v)
    return out


def main():
    cates_tsv, items_tsv, values_tsv, cookie_file, out_sql = sys.argv[1:6]
    cookie = open(cookie_file, encoding="utf-8").read().strip()

    cates = {}
    for line in open(cates_tsv, encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) >= 3:
            cates[int(p[0])] = (int(p[1]), p[2].strip())

    items = {}
    for line in open(items_tsv, encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) >= 3:
            items[int(p[0])] = (int(p[1]), int(p[2]))

    have = {}
    for line in open(values_tsv, encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) >= 3:
            have.setdefault(int(p[1]), set()).add(p[2])

    # 华秋三棵根：子类名 -> catId，以及根的品牌面
    child_map, root_brands, brand_cache = {}, {}, {}
    for root in ROOTS:
        res = detail(cookie, root)
        root_brands[root] = brands(res)
        brand_cache[root] = root_brands[root]
        cm = {}
        for cid, v in (res.get("childListData") or {}).items():
            nm = v.get("cat_name") if isinstance(v, dict) else None
            if nm:
                cm.setdefault(norm(nm), str(v.get("cat_id") or cid).strip())
        child_map[root] = cm
        print("华秋根 %s -> 库内分类 %s 品牌 %d 子类 %d" % (root, ROOTS[root], len(root_brands[root]), len(cm)))

    def catIdOf(cate_id, pid, name):
        for root, our in ROOTS.items():
            if cate_id == our:
                return root
        if pid in ROOTS.values():
            root = [k for k, v in ROOTS.items() if v == pid][0]
            return child_map[root].get(norm(name)) or MANUAL.get(name) or root
        return None

    sql = ["-- 由 hq_brand_fill.py 生成：按华秋三棵树补华秋品牌规格值（只插缺失，幂等）", "SET NAMES utf8mb4;"]
    report, skipped = [], []
    for cid, (pid, name) in sorted(cates.items()):
        cat = catIdOf(cid, pid, name)
        if not cat:
            skipped.append((cid, name))
            continue
        if cat not in brand_cache:
            brand_cache[cat] = brands(detail(cookie, cat))
            time.sleep(0.2)
        vals = brand_cache[cat]
        if cid not in items:
            skipped.append((cid, name + "(无品牌规格项)"))
            continue
        tpl_id, item_id = items[cid]
        existing = have.get(item_id, set())
        missing = [v for v in vals if v not in existing]
        report.append((cid, name, cat, len(vals), len(missing)))
        if not missing:
            continue
        sql.append("-- %s (%s) 华秋 cat=%s：%d 个值，补 %d" % (name, cid, cat, len(vals), len(missing)))
        for i, v in enumerate(vals):
            if v in existing:
                continue
            sql.append(
                "INSERT IGNORE INTO sp_goods_rule_option (rule_item_id, rule_tpl_id, seller_id, value, sort_order, created_at, updated_at)"
                " SELECT %d, %d, IFNULL((SELECT id FROM sp_seller WHERE name = %s LIMIT 1), 0), %s, %d, NOW(), NOW();"
                % (item_id, tpl_id, q(v), q(v), 1000 + i))

    open(out_sql, "w", encoding="utf-8").write("\n".join(sql) + "\n")
    print("%-6s %-24s %-8s %6s %6s" % ("cate", "分类", "华秋cat", "华秋值", "待补"))
    for r in report:
        print("%-6s %-24s %-8s %6d %6d" % r)
    print("--- 跳过:", len(skipped), skipped[:8])
    print("SQL ->", out_sql, "语句", len(sql))


if __name__ == "__main__":
    main()
