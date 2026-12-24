# -*- coding: utf-8 -*-
"""按立创 /parameter 的「品牌」筛选面，补齐「连接器 / 端子 / 按键开关」三大树各类目的品牌规格值。

口径（2026-10-15）：
- 目标 = 立创该类目的品牌筛选面，**有多少抄多少**（含没有货的品牌，用户要求「只要摆设」）。
- 只**插入缺失的值**，不删、不改已有值；`sp_goods_rule_option` 上有 uk_rule_item_value(rule_item_id,value)，
  故 INSERT IGNORE 天然幂等，跑第二遍不会产生重复。
- 立创值写 sort_order = 在立创列表里的下标（0 起）；库里已有的华秋值（sort_order>=1000）不动。
- 新建「品牌」规格项时 seller_id 按**供应商全名精确匹配**填；匹配不到记 0（摆设）。
  归一化匹配（去中文括号/空格/大小写、取「/」前缀）在下一步的绑定脚本里做。

用法:
  python3 lcsc_brand_fill.py <cates.tsv> <lcsc_subcats.json> <cookie_file> <ours_brand.tsv> <ours_values.tsv> <out.sql>

  cates.tsv       : `id\tpid\tname`（目标类目，含 3 个根）
  lcsc_subcats.json: {"365": [[catalogId, 名称], ...], "13644": [...], "423": [...]}
  ours_brand.tsv  : `cid\tname\ttpl_id\titem_id\tlcsc_cnt\thq_cnt\ttotal`（我方品牌项现状）
  ours_values.tsv : `item_id\tvalue\tsort_order\tseller_id`（我方品牌值现状）
"""
import sys, json, re, time, urllib.request

ROOTS = {"365": 409, "13644": 390, "423": 370}          # 立创根 catalogId -> 库内 cate_id
# 三个根类目的品牌项 = **正好立创那一份**（用户要求「不多不少」）：清空重灌，顺序也照立创。
# 依据：这三个根的品牌值「0 行 sp_goods_rule_selected 引用」（2026-10-15 实测），重灌安全。
REPLACE_CIDS = {409, 390, 370}
API = "https://list.szlcsc.com/parameter"
UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36")
BODY_TMPL = {
    "currentPage": 1, "pageSize": 30, "catalogIdFilter": 0, "brandIdFilter": "", "standardFilter": "",
    "brandPlaceFilter": "", "brandOriginFilter": "", "labelFilter": "", "arrangeFilter": "", "smtLabelFilter": "",
    "spotFilter": 1, "discountFilter": 1, "startPrice": "", "endPrice": "", "sortNumber": 6,
    "queryParameterValue": "", "lastParamName": "", "keyword": "", "secondKeyword": "", "hasDataFile": False,
    "demandNumber": "", "satisfyStockType": "", "queryProductTypeCode": ""
}
BRAND_GROUP = "queryProductGradePlateId"                # 立创「品牌」分组的 key


def norm(s):
    return re.sub(r"[\s_/\\&·・\-\+]+", "", str(s or ""))


def q(v):
    return "'" + str(v).replace("\\", "\\\\").replace("'", "\\'") + "'"


def http_brand(cookie, catalog_id, retry=3):
    """取某立创类目「品牌」分组的全部值（按接口顺序）"""
    body = dict(BODY_TMPL)
    body["catalogIdFilter"] = int(catalog_id)
    req = urllib.request.Request(API, data=json.dumps(body).encode("utf-8"), method="POST", headers={
        "Content-Type": "application/json", "Accept": "application/json, text/plain, */*",
        "User-Agent": UA, "Cookie": cookie,
        "Referer": "https://list.szlcsc.com/catalog/%s.html" % catalog_id,
        "Origin": "https://list.szlcsc.com",
    })
    last = None
    for _ in range(retry):
        try:
            with urllib.request.urlopen(req, timeout=30) as r:
                j = json.load(r)
            pg = (j.get("result") or {}).get("paramGroupMap") or {}
            g = pg.get(BRAND_GROUP)
            if g is not None:
                return [str(d.get("name") or "").strip() for d in (g.get("paramDetailList") or []) if d.get("name")]
            last = "no %s group (code=%s)" % (BRAND_GROUP, j.get("code"))
        except Exception as e:  # noqa
            last = str(e)
        time.sleep(1.5)
    raise RuntimeError("catalog %s 抓取失败: %s" % (catalog_id, last))


def main():
    cates_tsv, sub_json, cookie_file, ours_tsv, values_tsv, out_sql = sys.argv[1:7]
    cookie = open(cookie_file, encoding="utf-8").read().strip()

    # 库内类目
    cates = {}
    for line in open(cates_tsv, encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) >= 3:
            cates[int(p[0])] = (int(p[1]), p[2].strip())

    # 品牌项现状: cid -> (tpl_id, item_id, lcsc_cnt, hq_cnt)
    ours = {}
    for line in open(ours_tsv, encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) >= 4 and p[3] not in ("NULL", "\\N", ""):
            ours[int(p[0])] = (p[2], int(p[3]), int(p[4] or 0), int(p[5] or 0))
        elif len(p) >= 3:
            ours.setdefault(int(p[0]), (p[2], None, 0, 0))

    # 已有值: item_id -> set(value)
    have = {}
    have_lcsc = {}
    for line in open(values_tsv, encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) >= 3:
            it, v, so = int(p[0]), p[1], int(p[2] or 0)
            have.setdefault(it, set()).add(v)
            if so < 1000:
                have_lcsc.setdefault(it, set()).add(v)

    # 立创子类目录: (root_catalog, norm(name)) -> catalogId
    sub = json.load(open(sub_json, encoding="utf-8"))
    by_root = {}
    for root, rows in sub.items():
        by_root[root] = {norm(nm): str(cid) for cid, nm in rows}

    sql = ["-- 由 lcsc_brand_fill.py 生成：补三大树立创品牌规格值（只插入缺失值，幂等）",
           "SET NAMES utf8mb4;"]
    report = []
    skipped = []
    for cid, (pid, name) in sorted(cates.items()):
        cat = None
        if cid in ROOTS.values():
            cat = [k for k, v in ROOTS.items() if v == cid][0]
        else:
            root = None
            if pid in ROOTS.values():
                root = [k for k, v in ROOTS.items() if v == pid][0]
            if root:
                cat = by_root.get(root, {}).get(norm(name))
        if not cat:
            skipped.append((cid, name))
            continue

        vals = http_brand(cookie, cat)
        tpl_id, item_id, lm, hq = ours.get(cid, (None, None, 0, 0))
        if tpl_id is None:
            skipped.append((cid, name + "(无规格模板)"))
            continue

        existing = have.get(item_id, set()) if item_id else set()
        missing = [v for v in vals if v not in existing]
        report.append((cid, name, cat, len(vals), len(have_lcsc.get(item_id, set())) if item_id else 0,
                       len(missing), hq))

        replace = cid in REPLACE_CIDS

        if not replace and not missing and item_id:
            continue

        if item_id:
            var = str(item_id)
            target = var
        else:
            # 该分类还没有「品牌」规格项 -> 建一个（排在模板其余项之后）
            sql.append("INSERT INTO sp_goods_rule_item (rule_tpl_id, title, sort_order, created_at, updated_at)")
            sql.append("  SELECT %s, '品牌', IFNULL(MAX(sort_order), -1) + 1, NOW(), NOW() FROM sp_goods_rule_item WHERE rule_tpl_id = %s;"
                       % (tpl_id, tpl_id))
            sql.append("SET @it_%d := LAST_INSERT_ID();" % cid)
            target = "@it_%d" % cid
            have_lcsc[cid] = set()

        if replace:
            # 重灌：先清掉本项全部值（含华秋名单），再按立创顺序全量写入，结果 = 正好立创那一份
            sql.append("-- %s (%s) catalog=%s：重灌为立创的 %d 个值（原有 %d 个华秋值被覆盖，备份可回滚）"
                       % (name, cid, cat, len(vals), hq))
            sql.append("DELETE FROM sp_goods_rule_option WHERE rule_item_id = %s;" % target)
        else:
            sql.append("-- %s (%s) catalog=%s 立创 %d 个值（只补缺失）" % (name, cid, cat, len(vals)))

        for i, v in enumerate(vals):
            if replace:
                sql.append(
                    "INSERT INTO sp_goods_rule_option (rule_item_id, rule_tpl_id, seller_id, value, sort_order, created_at, updated_at)"
                    " SELECT %s, %s, IFNULL((SELECT id FROM sp_seller WHERE name = %s LIMIT 1), 0), %s, %d, NOW(), NOW();"
                    % (target, tpl_id, q(v), q(v), i))
            else:
                if item_id and v in existing:
                    continue
                sql.append(
                    "INSERT IGNORE INTO sp_goods_rule_option (rule_item_id, rule_tpl_id, seller_id, value, sort_order, created_at, updated_at)"
                    " SELECT %s, %s, IFNULL((SELECT id FROM sp_seller WHERE name = %s LIMIT 1), 0), %s, %d, NOW(), NOW();"
                    % (target, tpl_id, q(v), q(v), i))

    open(out_sql, "w", encoding="utf-8").write("\n".join(sql) + "\n")

    print("%-6s %-22s %-8s %6s %6s %6s %6s" % ("cate", "分类", "立创cat", "立创值", "已有立创", "待补", "华秋值"))
    for r in report:
        print("%-6s %-22s %-8s %6d %6d %6d %6d" % r)
    print("--- 跳过（立创无对应类目/无模板）:", len(skipped))
    for s in skipped:
        print("   ", s[0], s[1])
    print("SQL ->", out_sql, "语句", len(sql))


if __name__ == "__main__":
    main()
