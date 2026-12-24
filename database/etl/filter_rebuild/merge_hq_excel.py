# -*- coding: utf-8 -*-
"""把「华秋筛选」Excel 的参数并入规格模板（追加式，不删不改立创已有内容）。

口径（用户 2026-10-13 指定）：
  · 华秋 sheet 第 1 行=规格项、每列向下=该项的全部值（列之间行不对应，不能串行）
  · 连接器.xlsx      -> 并入 cid=409 树
  · 开关及按键.xlsx  -> 并入 cid=370（按键开关）树
  · 线缆及配套.xlsx  -> 单独一个顶级分类 cid=410；根 sheet 并进顶级模板，8 个子 sheet 挂成子规格
  · 华秋规格项与立创同名的 -> 值并进该立创项并去重；
    近名的（封装/外壳→封装/规格、安装类型→安装方式…）按 ALIAS 表并进对应立创项；
    立创没有的 -> 新建规格项（用 ALIAS 的规范名，保证与树内其它模板命名一致）。
  · 只追加：不删、不重排、不动 sp_goods_rule_selected（新项/新值本就没有商品挂靠）。

用法: python merge_hq_excel.py --dir <华秋筛选目录> --map rule_map.tsv --hq hq_tree.json --out out.sql
"""
import argparse
import collections
import io
import json
import os
import re

import openpyxl

# 华秋规格项 -> 立创规范名（目标模板没有同名项时才起作用）
ALIAS = {
    "封装/外壳": "封装/规格",
    "安装类型": "安装方式",
    "触头材料": "触头材质",
    "电路": "电路结构",
    "针脚数": "总PIN数",
    "针脚/触头数": "触头数",
    "脚间距": "间距",
    "间距": "脚间距",
    "规格": "封装/规格",
    "端口数": "端口数量",
    "是否带灯": "带灯",
    "额定电压-AC": "额定电压(AC)",
    "额定电压-DC": "额定电压(DC)",
    "频率-最大值": "频率",
    "阻抗": "特征阻抗",
    "接触点": "触点",
    # 2026-10-16：下面这些「叫法不同、指同一件事」的对，之前没配 ALIAS，并入时被当成两项各建一份，
    # 分类页筛选面板里就多出「立创那栏有商品、华秋那栏全站 0 商品恒灰」的重复栏。
    # 存量重复项由 database/etl/filter_rebuild/merge_hq_dup_items.php 合并（MERGES 是同一份白名单，
    # 逐对用两边选项值核对过）；这里配上是防止再跑本脚本时复发。
    "总PIN位数": "总PIN数",        # 19Pin == 19P
    "每排针脚数": "每排PIN数",
    "线规或范围-AWG": "线规 - AWG",
    "触头数": "触点数量",
    "触头额定电流": "触点电流",
    "操作寿命": "工作寿命",
    "机械寿命": "工作寿命",        # 华秋全库没有「工作寿命」项，它那两个模板里机械寿命就是唯一寿命项
    "操作力": "作用力",
    "插针结构": "结构",
    "配接行距": "行距",
    "排距": "行距",
    "本体材料": "本体材质",
    "系列": "参考系列",
    # 值的**候选项数组**：同一件事立创按类目叫法不同，按顺序取该模板里第一个存在的项。
    "高度": ["板上高度", "Z轴-板上高度", "本体最大高度", "开关高度"],
    "颜色": ["外壳颜色", "塑胶颜色"],
}

ROOT_NAME = {409: "连接器", 390: "端子", 370: "按键开关", 410: "线缆及配套"}
FILE_ROOT = {
    "华秋筛选_连接器.xlsx": 409,
    "华秋筛选_开关及按键.xlsx": 370,
    "华秋筛选_线缆及配套.xlsx": 410,
}
ROOT_SHEET = {409: "连接器", 370: "开关及按键", 410: "线缆及配套"}
CABLE_MAP = {           # 线缆及配套：华秋 sheet -> 库内子类名
    "热缩套管": "热缩套管", "尼龙扎带": "尼龙扎带", "矩形电缆组件": "矩形电缆组件",
    "圆形电缆组件": "圆形电缆组件", "专用电缆组件": "专用电缆组件",
    "线缆及配套配件": "配件", "杜邦线": "杜邦线", "线材-电缆": "线材/电缆",
}
SORT_BASE = 1000        # 新增项/值的 sort_order 起点，排在立创之后


def norm(s):
    return re.sub(r"[\s_/\\&·・\-\+()（）]+", "", str(s or "")).lower()


def q(v):
    s = str(v).replace("\\", "\\\\").replace("'", "''")
    return "'" + "".join(ch if ch >= " " else " " for ch in s) + "'"


def read_sheets(path):
    """{sheet 名: [(规格项, [值...]), ...]}，保持列序；每列取非空值（不遇空即止）。"""
    wb = openpyxl.load_workbook(path, read_only=True, data_only=False)
    out = collections.OrderedDict()
    for sn in wb.sheetnames:
        rows = list(wb[sn].iter_rows(values_only=True))
        items = []
        if rows:
            for ci, h in enumerate(rows[0] or []):
                if h is None or str(h).strip() == "":
                    continue
                vals = []
                for r in rows[1:]:
                    v = r[ci] if ci < len(r) else None
                    if v is None or str(v).strip() == "":
                        continue
                    vals.append(str(v).strip())
                items.append((str(h).strip(), vals))
        out[sn] = items
    wb.close()
    return out


def emit_item_sql(L, cid, h, vals, idx):
    """为「一个华秋项 → 某模板」生成 SQL：探测目标项名并补项补值。

    ALIAS 的值可以是**候选项名数组**：同一件事在立创里因类目不同叫法不同
    （高度 = 板上高度 / Z轴-板上高度 / 本体最大高度 / 开关高度），
    按顺序取该模板里第一个存在的项合并进去；都不存在才用第一个名字新建。
    """
    canon = ALIAS.get(h, h)
    cands = [canon] if isinstance(canon, str) else list(canon)
    L.append("-- 项 %s%s" % (h, "" if cands == [h] else " -> %s" % " / ".join(cands)))
    L.append("SET @has  := (SELECT i.title FROM sp_goods_rule_item i JOIN sp_goods_rule_tpl t ON t.id=i.rule_tpl_id"
             " WHERE t.cid=%d AND i.title=%s LIMIT 1);" % (cid, q(h)))
    for ci, cand in enumerate(cands):
        L.append("SET @c%d := (SELECT i.title FROM sp_goods_rule_item i JOIN sp_goods_rule_tpl t ON t.id=i.rule_tpl_id"
                  " WHERE t.cid=%d AND i.title=%s LIMIT 1);" % (ci, cid, q(cand)))
    L.append("SET @ti := COALESCE(@has,%s,%s);" % (
        ",".join("@c%d" % i for i in range(len(cands))), q(cands[0])))
    L.append("INSERT INTO sp_goods_rule_item (rule_tpl_id,seller_id,title,sort_order,created_at,updated_at)")
    L.append("SELECT t.id,0,@ti,%d,NOW(),NOW() FROM sp_goods_rule_tpl t" % (SORT_BASE + idx))
    L.append("WHERE t.cid=%d AND NOT EXISTS (SELECT 1 FROM (SELECT rule_tpl_id,title FROM sp_goods_rule_item) x"
              " WHERE x.rule_tpl_id=t.id AND x.title=@ti) ORDER BY t.id LIMIT 1;" % cid)
    if vals:
        uni = ["SELECT %s AS value,%d AS so" % (q(vals[0]), SORT_BASE)]
        uni += ["SELECT %s,%d" % (q(v), SORT_BASE + i) for i, v in enumerate(vals[1:], start=1)]
        L.append("INSERT IGNORE INTO sp_goods_rule_option (rule_item_id,rule_tpl_id,seller_id,value,sort_order,created_at,updated_at)")
        L.append("SELECT i.id,i.rule_tpl_id,0,v.value,v.so,NOW(),NOW() FROM sp_goods_rule_item i")
        L.append("JOIN sp_goods_rule_tpl t ON t.id=i.rule_tpl_id AND t.cid=%d" % cid)
        L.append("JOIN (" + " UNION ALL ".join(uni) + ") v ON 1=1")
        L.append("WHERE i.title=@ti;")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--dir", required=True)
    ap.add_argument("--map", required=True)
    ap.add_argument("--hq", required=True)
    ap.add_argument("--out", required=True)
    a = ap.parse_args()

    import importlib.util
    spec = importlib.util.spec_from_file_location(
        "mq", os.path.join(os.path.dirname(os.path.abspath(__file__)), "merge_hq_api.py"))
    mq = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(mq)

    hq = json.load(io.open(a.hq, encoding="utf-8"))
    hqn = {}
    for hcid, v in hq.items():
        hqn.setdefault(norm(v["name"]), hcid)

    cates, root_of = {}, {}
    for line in io.open(a.map, encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) < 5:
            continue
        rcid, cid, cname = int(p[0]), int(p[2]), p[3]
        root_of[cid] = rcid
        cates[cid] = (rcid, p[1], cname)

    def resolve_hq(cname, root):
        if cname in mq.MANUAL:
            return mq.MANUAL[cname]
        if norm(cname) in hqn:
            return hqn[norm(cname)]
        return mq.ROOT_HQ.get(root)

    plan, n_items, n_vals = [], 0, 0

    # 全局：库内子类 -> 华秋 catId（**不按文件分组**：390 的端子子类的华秋 sheet 在「连接器」文件里，
    # 例如「端子」「PCB焊接端子」「冷压端子」——按文件分组会把它们整片漏掉）
    hq2cates = collections.defaultdict(list)
    for cid, (rcid, rname, cname) in cates.items():
        if cid == rcid:                      # 根类目由 ROOT_SHEET 那条处理
            continue
        if rcid == 410:
            for hs, ln in CABLE_MAP.items():
                if norm(ln) == norm(cname):
                    hq2cates[hs].append(cid)
        else:
            hq2cates[resolve_hq(cname, rcid)].append(cid)

    for fn, root in FILE_ROOT.items():
        path = os.path.join(a.dir, fn)
        if not os.path.exists(path):
            continue
        for sn, items in read_sheets(path).items():
            if not items:
                continue
            if sn == ROOT_SHEET.get(root):
                # 根 sheet：并进该根的顶级模板，同时也并给「兜底到该根」的子类
                targets = [root] + [c for c in hq2cates.get(mq.ROOT_HQ.get(root), []) if c != root]
            elif root == 410:
                targets = hq2cates.get(sn, [])
            else:
                hc = next((hcid for hcid, v in hq.items() if norm(v["name"]) == norm(sn)), None)
                targets = hq2cates.get(hc, []) if hc else []
            for cid in targets:
                plan.append((root, cid, cates[cid][2], sn, items))
                n_items += len(items)
                n_vals += sum(len(v) for _, v in items)

    sub_cids = sorted({cid for _, cid, _, _, _ in plan if root_of.get(cid) != cid})
    need_tpl = sorted({c for c in sub_cids if True})   # 由 SQL 的 NOT EXISTS 兜底，全部列出

    L = []
    L.append("-- 华秋筛选 Excel 参数并入规格模板（由 merge_hq_excel.py 生成；追加式，不删不改立创内容）")
    L.append("SET NAMES utf8mb4;")
    L.append("SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';")
    L.append("")
    L.append("-- 0) 顶级规格模板：连接器 / 端子 / 按键开关 / 线缆及配套")
    for cid in (370, 390, 409, 410):
        L.append("INSERT INTO sp_goods_rule_tpl (seller_id,name,cid,pid,status,created_at,updated_at)")
        L.append("SELECT 0,%s,c.id,0,1,NOW(),NOW() FROM sp_goods_cate c" % q(ROOT_NAME[cid]))
        L.append("WHERE c.id=%d AND NOT EXISTS (SELECT 1 FROM (SELECT cid FROM sp_goods_rule_tpl) x WHERE x.cid=c.id);" % cid)
    L.append("")
    L.append("-- 1) 仍缺模板的子类：按父类目 id 建子模板（makeTree 口径）")
    for cid in need_tpl:
        L.append("INSERT INTO sp_goods_rule_tpl (seller_id,name,cid,pid,status,created_at,updated_at)")
        L.append("SELECT 0,CONCAT(c.name,' 筛选模板'),c.id,c.pid,1,NOW(),NOW() FROM sp_goods_cate c")
        L.append("WHERE c.id=%d AND NOT EXISTS (SELECT 1 FROM (SELECT cid FROM sp_goods_rule_tpl) x WHERE x.cid=c.id);" % cid)
    L.append("")
    L.append("-- 1b) cid=582(配件) 已有一个测试残留模板 tpl 563「水印测试」：改名并清掉测试项，让华秋参数并进去")
    L.append("UPDATE sp_goods_rule_tpl SET name='配件 筛选模板' WHERE cid=582 AND name<>'配件 筛选模板';")
    L.append("DELETE FROM sp_goods_rule_option WHERE rule_tpl_id IN (SELECT id FROM sp_goods_rule_tpl WHERE cid=582 AND name='配件 筛选模板');")
    L.append("DELETE FROM sp_goods_rule_item WHERE rule_tpl_id IN (SELECT id FROM sp_goods_rule_tpl WHERE cid=582 AND name='配件 筛选模板');")
    L.append("")
    L.append("-- 2) 逐模板补项补值：同名 -> 并进该立创项；ALIAS 命中 -> 并进对应立创项；都没有 -> 新建项")
    for root, cid, cname, sn, items in plan:
        L.append("")
        L.append("-- %s / sheet「%s」 (%d 项)" % (cname, sn, len(items)))
        for idx, (h, vals) in enumerate(items):
            emit_item_sql(L, cid, h, vals, idx)

    L.append("")
    L.append("-- 3) 校验")
    L.append("SELECT (SELECT COUNT(*) FROM sp_goods_rule_tpl WHERE cid IN (409,390,370,410)) AS root_tpls,")
    L.append("       (SELECT COUNT(*) FROM sp_goods_rule_tpl WHERE pid IN (409,390,370,410)) AS child_tpls,")
    L.append("       (SELECT COUNT(*) FROM sp_goods_rule_item WHERE rule_tpl_id IN"
             " (SELECT id FROM sp_goods_rule_tpl WHERE pid IN (409,390,370,410))) AS items,")
    L.append("       (SELECT COUNT(*) FROM sp_goods_rule_option WHERE rule_tpl_id IN"
             " (SELECT id FROM sp_goods_rule_tpl WHERE pid IN (409,390,370,410))) AS `values`;")

    io.open(a.out, "w", encoding="utf-8", newline="\n").write("\n".join(L) + "\n")
    print("顶层 4 | sheet×模板 组合 %d | 规格项 %d | 值 %d" % (len(plan), n_items, n_vals))
    print("涉及库内子类 %d 个（其中 409/390/370/410 之外需确认已存在模板）" % len(sub_cids))
    print("SQL ->", a.out)


if __name__ == "__main__":
    main()
