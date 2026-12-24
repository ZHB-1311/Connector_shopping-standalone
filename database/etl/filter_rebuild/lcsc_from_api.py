# -*- coding: utf-8 -*-
"""按立创(shzlcsc)原始筛选面重建「连接器/端子/按键开关」三大类筛选数据。

立创类目列表页的「快速筛选」数据来自 POST https://list.szlcsc.com/parameter
（body = 该类目的 searchParams，返回 result.paramGroupMap = {key: {paramName, paramDetailList:[{name,status,...}]}}）。
本脚本把库内 cate_id 按类目名映射到 szlcsc catalogId，逐个抓取，生成写中转表的 SQL。

用法:
  python lcsc_from_api.py <cates.tsv> <sz_catalogs.json> <cookie_file> <out_stage.sql>

cates.tsv  : `id\tpid\tname`（三大类树）
sz_catalogs.json : {"catalogId": ["name", parentId]}（szlcsc 全类目）
"""
import sys, os, re, json, time, urllib.request, urllib.error

ROOTS = {"连接器": 409, "端子": 390, "按键开关": 370}
SZ_ROOT = {"连接器": "365", "端子": "13644", "按键开关": "423"}
API = "https://list.szlcsc.com/parameter"
# 名称里含这些词的规格项不建（用户要求去掉立创相关字段）
DROP_KEYWORDS = ("立创",)
UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36")

BODY_TMPL = {
    "currentPage": 1, "pageSize": 30, "catalogIdFilter": 0, "brandIdFilter": "", "standardFilter": "",
    "brandPlaceFilter": "", "brandOriginFilter": "", "labelFilter": "", "arrangeFilter": "", "smtLabelFilter": "",
    "spotFilter": 1, "discountFilter": 1, "startPrice": "", "endPrice": "", "sortNumber": 6,
    "queryParameterValue": "", "lastParamName": "", "keyword": "", "secondKeyword": "", "hasDataFile": False,
    "demandNumber": "", "satisfyStockType": "", "queryProductTypeCode": ""
}


def norm(s):
    return re.sub(r"[\s_/\\&·・\-\+]+", "", str(s or ""))


def q(v):
    return "'" + str(v).replace("\\", "\\\\").replace("'", "\\'") + "'"


def http_parameter(cookie, catalog_id, retry=3):
    body = dict(BODY_TMPL)
    body["catalogIdFilter"] = int(catalog_id)
    data = json.dumps(body).encode("utf-8")
    req = urllib.request.Request(API, data=data, method="POST", headers={
        "Content-Type": "application/json",
        "Accept": "application/json, text/plain, */*",
        "User-Agent": UA,
        "Cookie": cookie,
        "Referer": "https://list.szlcsc.com/catalog/%s.html" % catalog_id,
        "Origin": "https://list.szlcsc.com",
    })
    last = None
    for i in range(retry):
        try:
            with urllib.request.urlopen(req, timeout=30) as r:
                j = json.load(r)
            if j.get("code") == 200 and j.get("result"):
                return j["result"].get("paramGroupMap") or {}
            last = j.get("msg")
        except Exception as e:  # noqa
            last = str(e)
        time.sleep(1.5)
    raise RuntimeError("catalog %s failed: %s" % (catalog_id, last))


def main():
    cates_tsv, sz_json, cookie_file, out_sql = sys.argv[1:5]
    cookie = open(cookie_file, encoding="utf-8").read().strip()

    cates, pid_of = {}, {}
    for line in open(cates_tsv, encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) >= 3:
            cates[int(p[0])], pid_of[int(p[0])] = p[2].strip(), int(p[1])

    sz = json.load(open(sz_json, encoding="utf-8"))
    # (parentId, norm(name)) -> catalogId  且  norm(name)->[ids]
    by_parent, by_name = {}, {}
    for cid, v in sz.items():
        nm, pid = v[0], str(v[1]) if v[1] is not None else ""
        by_parent[(pid, norm(nm))] = cid
        by_name.setdefault(norm(nm), []).append((cid, nm, pid))

    # 组装：库内 cate -> szlcsc catalog
    targets = []           # (cate_id, sz_catalog_id, name)
    unmatched = []
    for cid, name in cates.items():
        pid = pid_of.get(cid, 0)
        root_name = ROOTS.get(pid) or ROOTS.get(cid)
        if cid in ROOTS:      # 父类目
            szid = SZ_ROOT[root_name]
        else:
            par = SZ_ROOT.get(root_name or "", "")
            szid = by_parent.get((par, norm(name)))
            if not szid:
                cand = by_name.get(norm(name)) or []
                cand = [c for c in cand if c[2] == par] or cand
                szid = cand[0][0] if cand else None
        if not szid:
            unmatched.append((cid, name, root_name))
        else:
            targets.append((cid, szid, name))
    if unmatched:
        print("!! 未匹配（跳过）:", unmatched)

    data = {}   # cate_id -> [(title, [values])]
    for cate_id, szid, name in targets:
        pg = http_parameter(cookie, szid)
        items = []
        for key, g in pg.items():
            title = (g.get("paramName") or "").strip()
            if not title or any(k in title for k in DROP_KEYWORDS):
                continue
            vals, seen = [], set()
            for d in (g.get("paramDetailList") or []):
                v = str(d.get("name") or "").strip()
                if not v or v in seen:
                    continue
                seen.add(v)
                vals.append(v)
            if vals:
                items.append((title, vals))
        data[cate_id] = items
        print("  cate=%-5s sz=%-7s items=%-3d opts=%-5d <- %s" % (cate_id, szid, len(items), sum(len(v) for _, v in items), name))
        time.sleep(0.35)

    # ---- 写中转表 SQL ----
    out = ["SET NAMES utf8mb4;",
           "DROP TABLE IF EXISTS sp_rule_lcsc_stage;",
           "CREATE TABLE sp_rule_lcsc_stage (cate_id INT NOT NULL, item_title VARCHAR(100) NOT NULL, item_sort INT NOT NULL DEFAULT 0,"
           " val VARCHAR(255) NOT NULL, val_sort INT NOT NULL DEFAULT 0, PRIMARY KEY (cate_id,item_title,val), KEY k1 (cate_id)) "
           "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"]
    rows = []
    for cate_id, items in data.items():
        for isort, (title, vals) in enumerate(items):
            for vsort, v in enumerate(vals):
                rows.append((cate_id, title, isort, v, vsort))
    B = 500
    for i in range(0, len(rows), B):
        chunk = rows[i:i + B]
        out.append("INSERT IGNORE INTO sp_rule_lcsc_stage (cate_id,item_title,item_sort,val,val_sort) VALUES "
                   + ",".join("(%d,%s,%d,%s,%d)" % (a, q(b), c, q(d), e) for a, b, c, d, e in chunk) + ";")
    with open(out_sql, "w", encoding="utf-8") as fh:
        fh.write("\n".join(out) + "\n")
    print("\n类目 %d / 规格项 %d / 选项 %d -> %s" % (
        len(data), sum(len(v) for v in data.values()),
        sum(len(x) for v in data.values() for _, x in v), out_sql))


if __name__ == "__main__":
    main()
