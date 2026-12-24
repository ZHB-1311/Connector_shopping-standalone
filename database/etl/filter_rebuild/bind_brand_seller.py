# -*- coding: utf-8 -*-
"""品牌规格值 -> 供应商(seller_id) 绑定补齐。

背景：`sp_goods_rule_option.seller_id` 是「品牌值 = 哪个供应商」的真源（后台每行显示「值 · 供应商」，
前台分类页品牌筛选也按 seller_id 聚合）。立创品牌面里的值与 sp_seller.name 常有写法差异：
  - 立创值带中文后缀、商户名不带（`GUOCONN(国连)` vs `GUOCONN`）
  - 商户名带 `/` 分支（`TE Connectivity/DEUTSCH` vs 值 `TE Connectivity(泰科电子)`）
本脚本按 3 级匹配把值为空的品牌值绑到唯一命中的供应商：① 全名精确 ② 归一化（去中文括号内容/空格/横线、忽略大小写）
③ 商户名取「/」前的部分再归一化。多命中取 id 最小的那个。

用法:
  python3 bind_brand_seller.py <brand_vals.tsv> <sellers.tsv> <out_bind.sql> <out_rollback.sql>
  brand_vals.tsv : `id\titem_id\tvalue\tseller_id`
  sellers.tsv    : `id\tname`

只读 + 生成 SQL，不改库；dry 模式看 stdout 统计。
"""
import re
import sys


def norm(s):
    """去中文/英文括号及其内容、去空格横线下划线，忽略大小写"""
    s = re.sub(r"[（(].*?[)）]", "", str(s or ""))
    s = re.sub(r"[\s\-_/]+", "", s)
    return s.lower()


def main():
    vals_tsv, sellers_tsv, out_sql, out_rb = sys.argv[1:5]

    sellers = []
    for line in open(sellers_tsv, encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) >= 2:
            sellers.append((int(p[0]), p[1].strip()))

    by_exact = {}
    by_norm = {}
    by_slash = {}
    for sid, name in sellers:
        by_exact.setdefault(name, []).append(sid)
        by_norm.setdefault(norm(name), []).append(sid)
        by_slash.setdefault(norm(name.split("/")[0]), []).append(sid)

    def pick(bucket, key):
        ids = bucket.get(key)
        return min(ids) if ids else None

    binds = []
    stat = [0, 0, 0, 0]  # exact, norm, slash, none
    for line in open(vals_tsv, encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) < 4:
            continue
        vid, value, sid = int(p[0]), p[2], int(p[3] or 0)
        if sid > 0:
            continue
        hit = None
        if value in by_exact:
            hit = pick(by_exact, value)
            stat[0] += 1
        if hit is None and norm(value) in by_norm:
            hit = pick(by_norm, norm(value))
            stat[1] += 1
        if hit is None and by_slash.get(norm(value)):
            hit = pick(by_slash, norm(value))
            stat[2] += 1
        if hit is None:
            stat[3] += 1
            continue
        binds.append((vid, hit))

    with open(out_sql, "w", encoding="utf-8") as f:
        f.write("-- 品牌值 -> 供应商 绑定（bind_brand_seller.py 生成）\n")
        for vid, sid in binds:
            f.write("UPDATE sp_goods_rule_option SET seller_id = %d WHERE id = %d AND IFNULL(seller_id,0) = 0;\n" % (sid, vid))
    with open(out_rb, "w", encoding="utf-8") as f:
        f.write("-- 回滚：把本次绑定还原为 0\n")
        for vid, _ in binds:
            f.write("UPDATE sp_goods_rule_option SET seller_id = 0 WHERE id = %d;\n" % vid)

    print("按全名精确绑定: %d" % stat[0])
    print("按归一化绑定:   %d" % stat[1])
    print("按 / 前缀绑定:  %d" % stat[2])
    print("无对应供应商(纯摆设): %d" % stat[3])
    print("合计写入: %d -> %s" % (len(binds), out_sql))


if __name__ == "__main__":
    main()
