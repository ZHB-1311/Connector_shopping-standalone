# -*- coding: utf-8 -*-
"""把「立创筛选」Excel 导入回商品规格四表（export_excel.py 的反向工具）。

层级（由用户口径约定）：
    顶级规格 = Excel 文件名（连接器 / 端子 / 按键开关）  -> sp_goods_rule_tpl（cid=根类目, pid=0）
    子规格   = sheet 名                                  -> sp_goods_rule_tpl（cid=子类目, pid=根类目）
    规格项   = sheet 第 1 行的值                          -> sp_goods_rule_item（title，顺序=列序）
    规格值   = 规格项所在列向下每一格                     -> sp_goods_rule_option（value，顺序=行序）

产出的是「全量重建」SQL：先删掉目标模板下的 item/option、按 Excel 重插（id 会变），
再用重建前的快照把 sp_goods_rule_selected 的 item_id/val_id 重映射到新 id，
所以 100 万+ 行「商品已选规格」不会悬空。

用法：
    # 1) 服务器导出映射（类目 + 模板 id）
    docker exec mysql8-new mysql -uroot -p'***' --default-character-set=utf8mb4 -N nshop_tp8_v2 -e "
      SELECT p.id,p.name,c.id,c.name,IFNULL(t.id,0) FROM sp_goods_cate p
      JOIN sp_goods_cate c ON c.pid=p.id
      LEFT JOIN sp_goods_rule_tpl t ON t.cid=c.id WHERE p.id IN (409,390,370)
      UNION ALL SELECT id,name,id,name,0 FROM sp_goods_cate WHERE id IN (409,390,370)
      ORDER BY 1,3;" > rule_map.tsv

    # 2) 本地生成 SQL
    python import_excel.py --dir "C:\\Users\\Administrator\\Desktop\\excel\\立创筛选" \
                           --map rule_map.tsv --out rebuild_from_excel.sql

    # 3) 备份四表 → 执行（见 README.md）
"""
import argparse
import io
import os
import sys

import openpyxl

# sheet 名 → 类目名的归一化：导出时 export_excel.py 把 \\ / * ? : [ ] 等替换成了 - ( )，
# 所以这里把所有分隔符/括号/空白一律去掉再比较（两侧同规则，方向无关）。
_STRIP = set("-/\\：:＊*？?［］[]（）()　・· \t\"'’“”")


def norm(s):
    return "".join(c for c in str(s).strip() if c not in _STRIP).upper()


def q(v):
    """MySQL 字符串字面量。"""
    s = str(v)
    s = s.replace("\\", "\\\\").replace("'", "''")
    s = "".join(ch if ch >= " " else " " for ch in s)
    return "'" + s + "'"


def load_map(path):
    """rule_map.tsv: root_cid, root_name, cate_id, cate_name, tpl_id（cate_id==root_cid 为根行）。"""
    roots, subs = [], []
    with io.open(path, encoding="utf-8") as f:
        for line in f:
            line = line.rstrip("\r\n")
            if not line:
                continue
            p = line.split("\t")
            if len(p) < 5:
                continue
            rcid, rname, cid, cname, tpl = int(p[0]), p[1], int(p[2]), p[3], int(p[4])
            if cid == rcid:
                roots.append({"cid": rcid, "name": rname})
            else:
                subs.append({"root": rcid, "root_name": rname, "cid": cid, "name": cname, "tpl": tpl})
    return roots, subs


def read_sheets(path):
    """返回 {sheet 名: [(规格项, [规格值...]), ...]}，顺序即列序。"""
    # 注意 data_only 必须为 False：库里的选项值有以「=」开头的（如「= -」），
    # Excel/openpyxl 会把它当公式，data_only=True 读回来是 None，会把该列截断丢值。
    # 这里读公式原文（导出写进去的就是原始文本），并跳过空单元格而不是遇空即止。
    wb = openpyxl.load_workbook(path, read_only=True, data_only=False)
    out = {}
    for sn in wb.sheetnames:
        ws = wb[sn]
        rows = list(ws.iter_rows(values_only=True))
        if not rows:
            out[sn] = []
            continue
        hdr = rows[0]
        items = []
        for ci, h in enumerate(hdr):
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


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--dir", required=True, help="存放 立创筛选_<顶级>.xlsx 的目录")
    ap.add_argument("--map", required=True, help="rule_map.tsv（服务器导出）")
    ap.add_argument("--out", required=True, help="输出 SQL 文件")
    args = ap.parse_args()

    roots, subs = load_map(args.map)
    if not roots or not subs:
        sys.exit("rule_map.tsv 内容为空或格式不对")

    # 子类目归一化索引：root_cid -> norm(类目名) -> sub
    index = {}
    for s in subs:
        index.setdefault(s["root"], {})
        k = norm(s["name"])
        if k in index[s["root"]]:
            sys.exit("类目名归一化冲突：%s / %s" % (index[s["root"]][k]["name"], s["name"]))
        index[s["root"]][k] = s

    root_by_name = {norm(r["name"]): r for r in roots}

    tpl_ids, problems = [], []
    plan = []  # (root, sub, items)
    files = [f for f in sorted(os.listdir(args.dir)) if f.startswith("立创筛选_") and f.endswith(".xlsx")
             and not f.endswith("_new.xlsx") and not f.startswith("~$")]
    if not files:
        sys.exit("目录下没有找到 立创筛选_*.xlsx")

    for fn in files:
        root_name = fn[len("立创筛选_"):-len(".xlsx")]
        root = root_by_name.get(norm(root_name))
        if not root:
            problems.append("文件 %s 找不到同名根类目" % fn)
            continue
        sheets = read_sheets(os.path.join(args.dir, fn))
        for sn, items in sheets.items():
            sub = index.get(root["cid"], {}).get(norm(sn))
            if not sub:
                problems.append("%s / sheet「%s」找不到对应子类目" % (fn, sn))
                continue
            if not items:
                problems.append("%s / sheet「%s」没有规格项，跳过" % (fn, sn))
                continue
            sub = dict(sub, items=items)
            plan.append(sub)
            tpl_ids.append(sub["tpl"])

    if problems:
        print("!! 以下条目未处理：")
        for p in problems:
            print("   -", p)

    tpl_ids = sorted(set(tpl_ids))
    ids = ",".join(str(i) for i in tpl_ids)

    L = []
    L.append("-- 立创筛选 Excel → sp_goods_rule_* 全量重建（由 import_excel.py 生成）")
    L.append("-- 目标模板 %d 个；含 selected item_id/val_id 重映射" % len(tpl_ids))
    L.append("SET NAMES utf8mb4;")
    L.append("SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';")
    L.append("")
    L.append("-- 1) 顶级规格模板（连接器 / 端子 / 按键开关）")
    for r in roots:
        L.append("INSERT INTO sp_goods_rule_tpl (seller_id,name,cid,pid,status,created_at,updated_at)")
        L.append("SELECT 0,%s,c.id,0,1,NOW(),NOW() FROM sp_goods_cate c" % q(r["name"]))
        L.append("WHERE c.id=%d AND NOT EXISTS (SELECT 1 FROM (SELECT cid FROM sp_goods_rule_tpl) x WHERE x.cid=c.id);" % r["cid"])
    L.append("")
    L.append("-- 2) 重建前的 item/option 快照（用于重映射 selected）")
    L.append("-- 注意：必须「先 CREATE 再 INSERT SELECT」。写成 CREATE TABLE (列定义) SELECT ... 时 MySQL")
    L.append("-- 会把 SELECT 的列追加到已声明列之后，导致 tpl_id 恒为 0、真值落在多出来的列上，重映射会命中 0 行。")
    L.append("DROP TABLE IF EXISTS _rrsel_item_snap;")
    L.append("CREATE TABLE _rrsel_item_snap (id INT NOT NULL, tpl_id INT NOT NULL, title VARCHAR(191) NOT NULL,"
             " PRIMARY KEY (id), KEY idx_tpl_title (tpl_id,title)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;")
    L.append("INSERT INTO _rrsel_item_snap (id,tpl_id,title)"
             " SELECT i.id,i.rule_tpl_id,i.title FROM sp_goods_rule_item i WHERE i.rule_tpl_id IN (%s);" % ids)
    L.append("DROP TABLE IF EXISTS _rrsel_val_snap;")
    L.append("CREATE TABLE _rrsel_val_snap (id INT NOT NULL, item_id INT NOT NULL, tpl_id INT NOT NULL, value VARCHAR(191) NOT NULL,"
             " PRIMARY KEY (id), KEY idx_item_value (item_id,value)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;")
    L.append("INSERT INTO _rrsel_val_snap (id,item_id,tpl_id,value)"
             " SELECT o.id,o.rule_item_id,o.rule_tpl_id,o.value FROM sp_goods_rule_option o WHERE o.rule_tpl_id IN (%s);" % ids)
    L.append("SELECT (SELECT COUNT(*) FROM _rrsel_item_snap) AS snap_items,"
             " (SELECT COUNT(*) FROM _rrsel_val_snap) AS snap_values;")
    L.append("")
    L.append("-- 3) 清空目标模板的规格项/规格值")
    L.append("-- 快照是 DDL（会隐式提交），故事务从这一步起：DELETE/INSERT/UPDATE 任一失败即整体回滚。")
    L.append("START TRANSACTION;")
    L.append("DELETE FROM sp_goods_rule_option WHERE rule_tpl_id IN (%s);" % ids)
    L.append("DELETE FROM sp_goods_rule_item WHERE rule_tpl_id IN (%s);" % ids)
    L.append("")

    n_items = n_opts = 0
    for sub in plan:
        t = sub["tpl"]
        L.append("-- %s / %s  (cid=%d, tpl=%d, %d 项)" % (sub["root_name"], sub["name"], sub["cid"], t, len(sub["items"])))
        rows = []
        for i, (title, _vals) in enumerate(sub["items"]):
            rows.append("(%d,0,%s,%d,NOW(),NOW())" % (t, q(title), i))
        L.append("INSERT INTO sp_goods_rule_item (rule_tpl_id,seller_id,title,sort_order,created_at,updated_at) VALUES")
        L.append(",\n".join(rows) + ";")
        n_items += len(rows)

        for title, vals in sub["items"]:
            if not vals:
                continue
            uni = []
            for v in vals:
                if not uni:
                    # 派生表第一列必须显式命名，否则 v.title/v.value/v.so 取不到列
                    uni.append("SELECT %s AS title,%s AS value,%d AS so" % (q(title), q(v), len(uni)))
                else:
                    uni.append("SELECT %s,%s,%d" % (q(title), q(v), len(uni)))
            L.append("INSERT INTO sp_goods_rule_option (rule_item_id,rule_tpl_id,seller_id,value,sort_order,created_at,updated_at)")
            L.append("SELECT i.id,%d,0,v.value,v.so,NOW(),NOW() FROM sp_goods_rule_item i" % t)
            L.append("JOIN (" + " UNION ALL ".join(uni) + ") v ON v.title=i.title")
            L.append("WHERE i.rule_tpl_id=%d;" % t)
            n_opts += len(uni)
        L.append("")

    L.append("-- 4) selected 重映射：旧 item_id/val_id -> 新 id（按 模板+项名 / 项+值 文本匹配）")
    L.append("UPDATE sp_goods_rule_selected s")
    L.append("  JOIN _rrsel_item_snap mi ON mi.id=s.item_id")
    L.append("  JOIN sp_goods_rule_item ni ON ni.rule_tpl_id=mi.tpl_id AND ni.title=mi.title")
    L.append("  JOIN _rrsel_val_snap mv ON mv.id=s.val_id")
    L.append("  JOIN sp_goods_rule_option no ON no.rule_item_id=ni.id AND no.value=mv.value")
    L.append("SET s.item_id=ni.id, s.val_id=no.id;")
    L.append("SELECT ROW_COUNT() AS remapped_selected_rows;")
    L.append("")
    L.append("-- 5) 完整性校验：这些模板下不应再有悬空的 item/val")
    L.append("SELECT COUNT(*) AS dangling_selected FROM sp_goods_rule_selected s")
    L.append("  LEFT JOIN sp_goods_rule_item i ON i.id=s.item_id")
    L.append("  LEFT JOIN sp_goods_rule_option o ON o.id=s.val_id")
    L.append("WHERE s.tpl_id IN (%s) AND (i.id IS NULL OR o.id IS NULL);" % ids)
    L.append("SELECT (SELECT COUNT(*) FROM sp_goods_rule_item WHERE rule_tpl_id IN (%s)) AS items," % ids)
    L.append("       (SELECT COUNT(*) FROM sp_goods_rule_option WHERE rule_tpl_id IN (%s)) AS `values`," % ids)
    L.append("       (SELECT COUNT(*) FROM sp_goods_rule_tpl WHERE cid IN (%s)) AS root_tpls," % ",".join(str(r["cid"]) for r in roots))
    L.append("       (SELECT COUNT(*) FROM sp_goods_rule_tpl WHERE pid IN (%s)) AS child_tpls;" % ",".join(str(r["cid"]) for r in roots))
    L.append("COMMIT;")
    L.append("")
    L.append("-- 6) 快照表清理（DDL，放在提交之后）")
    L.append("DROP TABLE IF EXISTS _rrsel_item_snap;")
    L.append("DROP TABLE IF EXISTS _rrsel_val_snap;")

    with io.open(args.out, "w", encoding="utf-8", newline="\n") as f:
        f.write("\n".join(L) + "\n")

    print("模板 %d 个 | 规格项 %d | 规格值 %d | SQL -> %s" % (len(plan), n_items, n_opts, args.out))
    for r in roots:
        cnt = sum(1 for s in plan if s["root"] == r["cid"])
        print("   %-6s 子规格 %d" % (r["name"], cnt))


if __name__ == "__main__":
    main()
