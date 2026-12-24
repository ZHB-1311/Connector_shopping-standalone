# -*- coding: utf-8 -*-
"""从立创爬虫导出 Excel 抽取「类目 → 规格项 → 选项值」，写入中转表 sp_rule_facet_stage。

数据源：Desktop/scrapy_excel/{连接器,端子,按键开关}子分类/*.xlsx
  「商品参数」列形如 `锁定特性:翻盖式; 触点数量:40P; 间距:0.5mm; ...`（立创中文参数）
  ⚠ 导出按销量排序、每子类最多 1500 行，故选项集不全；服务端会与 sp_goods.attrs
     的并集合并后再建模板（见 rebuild_filter.sql）。

用法: python build_from_excel.py <cate_tsv> <excel_root> <out_sql>
"""
import sys, os, re, glob, collections
import openpyxl

ROOTS = {"连接器": 409, "端子": 390, "按键开关": 370}
ROOT_NAME = {v: k for k, v in ROOTS.items()}
PARAM_COL, BRAND_COL, PACK_COL = "商品参数", "品牌名称", "包装方式"
SUFFIX = "_销量排序.xlsx"
BATCH = 500


def norm(s):
    return re.sub(r"[\s_/\\&·・\-\+]+", "", str(s or ""))


def q(v):
    return "'" + str(v).replace("\\", "\\\\").replace("'", "\\'") + "'"


def main():
    cate_tsv, excel_root, out_sql = sys.argv[1], sys.argv[2], sys.argv[3]
    cates, pid_of = {}, {}
    by_root = collections.defaultdict(dict)
    for line in open(cate_tsv, encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) < 3:
            continue
        cid, pid, name = int(p[0]), int(p[1]), p[2].strip()
        cates[cid], pid_of[cid] = name, pid
    for cid, name in cates.items():
        pid = pid_of[cid]
        if pid == 0:
            by_root[name][norm(name)] = cid
        elif pid in ROOT_NAME:
            by_root[ROOT_NAME[pid]][norm(name)] = cid

    data = collections.defaultdict(lambda: collections.defaultdict(collections.Counter))
    unmatched = []
    for root in ROOTS:
        for f in sorted(glob.glob(os.path.join(excel_root, root + "子分类", "*.xlsx"))):
            base = os.path.basename(f)[: -len(SUFFIX)]
            if base == root:
                cid = ROOTS[root]
            else:
                rest = base[len(root) + 1:] if base.startswith(root + "_") else base
                cid = by_root[root].get(norm(rest))
                if cid is None:
                    unmatched.append((root, rest)); continue
            wb = openpyxl.load_workbook(f, read_only=True)
            ws = wb.active
            rows = ws.iter_rows(values_only=True)
            hdr = list(next(rows))
            if PARAM_COL not in hdr:
                print("!! 无商品参数列:", base); wb.close(); continue
            pi = hdr.index(PARAM_COL)
            bi = hdr.index(BRAND_COL) if BRAND_COL in hdr else -1
            pki = hdr.index(PACK_COL) if PACK_COL in hdr else -1
            st, n = data[cid], 0
            for r in rows:
                if not r:
                    continue
                if pi < len(r) and r[pi]:
                    for seg in str(r[pi]).split(";"):
                        seg = seg.strip()
                        if ":" not in seg:
                            continue
                        k, v = seg.split(":", 1)
                        k, v = k.strip(), v.strip()
                        if k and v:
                            st[k][v] += 1
                    n += 1
                if 0 <= bi < len(r) and r[bi]:
                    st["品牌"][str(r[bi]).strip()] += 1
                if 0 <= pki < len(r) and r[pki]:
                    st["包装/方式"][str(r[pki]).strip()] += 1
            wb.close()
            print(f"  {root:<5} cate={cid:<5} rows={n:<6} items={len(st):<3} <- {base}")
    if unmatched:
        print("\n!! 未匹配类目（跳过）:", unmatched)

    out = ["SET NAMES utf8mb4;",
           "CREATE TABLE IF NOT EXISTS sp_rule_facet_stage ("
           "cate_id INT NOT NULL, title VARCHAR(100) NOT NULL, value VARCHAR(255) NOT NULL, "
           "cnt INT NOT NULL DEFAULT 0, PRIMARY KEY (cate_id,title,value), KEY k_cate (cate_id)) "
           "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
           "TRUNCATE TABLE sp_rule_facet_stage;"]
    rows_all = [(cid, t, v, c) for cid, st in data.items() for t, vc in st.items() for v, c in vc.items()]
    for i in range(0, len(rows_all), BATCH):
        chunk = rows_all[i:i + BATCH]
        out.append("INSERT IGNORE INTO sp_rule_facet_stage (cate_id,title,value,cnt) VALUES "
                   + ",".join("(%d,%s,%s,%d)" % (cid, q(t), q(v), c) for cid, t, v, c in chunk) + ";")
    out.append("SELECT cate_id, COUNT(DISTINCT title) items, COUNT(*) opts FROM sp_rule_facet_stage GROUP BY cate_id ORDER BY opts DESC LIMIT 5;")
    with open(out_sql, "w", encoding="utf-8") as fh:
        fh.write("\n".join(out) + "\n")
    print(f"\n中转行 {len(rows_all)} / 覆盖类目 {len(data)} / 语句 {len(out)} -> {out_sql}")


if __name__ == "__main__":
    main()
