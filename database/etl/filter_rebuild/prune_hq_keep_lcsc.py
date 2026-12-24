# -*- coding: utf-8 -*-
"""把连接器/端子/按键开关三大树清成「只有立创筛选面」，删掉华秋并入的项/值/已选。

背景：这两个库里的 91 个子规格模板原本由立创(/parameter) API 建立（rebuild_lcsc.sql），
之后被 merge_hq*.sql 追加了华秋的规格项/值（以及追加进立创同名项里的华秋值）。用户要求
「只要立创，华秋删掉」，而立创内容本身并未缺失（与导出的 Excel 逐字节一致），
所以这里只做**删除**，不重建、不重排 id —— 避免 135 万行 selected 无谓换 id。

判定「立创」的依据：立创/华秋两类行原本靠 sort_order（立创 0..24，华秋 1000）区分，
但该列后来被重置过，不能再按它区分，故改用**重建立创面当时的全量快照**
（lcsc_snapshot.tsv，取其中 sort_order<1000 的 item/value）作为立创白名单。

输入：
  --map    rule_map.tsv       : root_cid, root_name, cate_id, cate_name, tpl_id
  --snap   lcsc_snapshot.tsv : pid, cate_name, item_title, item_sort, value, value_sort
  --items  cur_items.tsv     : tpl_id, item_id, item_title
  --opts   cur_opts.tsv      : tpl_id, item_id, option_id, value
输出：
  --out    prune_hq_keep_lcsc.sql
"""
import argparse
import io

ROOT_CID = {409: "连接器", 390: "端子", 370: "按键开关"}


def read_tsv(path):
    rows = []
    for line in io.open(path, encoding="utf-8"):
        line = line.rstrip("\n")
        if not line:
            continue
        rows.append(line.split("\t"))
    return rows


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--map", required=True)
    ap.add_argument("--snap", required=True)
    ap.add_argument("--items", required=True)
    ap.add_argument("--opts", required=True)
    ap.add_argument("--out", required=True)
    a = ap.parse_args()

    # 类目名 -> tpl_id
    cate2tpl = {}
    tpl_root = {}
    for r in read_tsv(a.map):
        if len(r) < 5:
            continue
        rcid, cid, cname, tpl = int(r[0]), int(r[2]), r[3], int(r[4])
        if cid == rcid or tpl <= 0:
            continue
        cate2tpl[(ROOT_CID[rcid], cname)] = tpl
        tpl_root[tpl] = rcid

    # 立创白名单（来自立创面快照）：(tpl,title) / (tpl,title,value)
    keep_item, keep_val = set(), set()
    for r in read_tsv(a.snap):
        if len(r) < 6:
            continue
        rid, cname, title, isort, value, vsort = int(r[0]), r[1], r[2], int(r[3]), r[4], int(r[5])
        if isort >= 1000:
            continue
        tpl = cate2tpl.get((ROOT_CID[rid], cname))
        if tpl is None:
            continue
        keep_item.add((tpl, title))
        if value != "" and vsort < 1000:
            keep_val.add((tpl, title, value))

    # 当前库：要保留的 item id / option id
    keep_item_id = set()
    item_key = {}
    for r in read_tsv(a.items):
        tpl, iid, title = int(r[0]), int(r[1]), r[2]
        item_key[iid] = (tpl, title)
        if (tpl, title) in keep_item:
            keep_item_id.add(iid)

    all_opt_ids, keep_opt_id = set(), set()
    for r in read_tsv(a.opts):
        tpl, iid, oid, value = int(r[0]), int(r[1]), int(r[2]), r[3]
        all_opt_ids.add(oid)
        k = item_key.get(iid)
        if k and k[0] == tpl and (tpl, k[1], value) in keep_val:
            keep_opt_id.add(oid)

    all_item_ids = set(item_key)
    tpls = sorted(tpl_root)
    tpl_csv = ",".join(str(t) for t in tpls)

    have_item = set(item_key.values())
    miss = sorted(k for k in keep_item if k not in have_item)
    print("模板 %d | 立创白名单: 项 %d / 值 %d" % (len(tpls), len(keep_item_id), len(keep_opt_id)))
    print("当前库: 项 %d / 值 %d -> 待删 项 %d / 值 %d"
          % (len(all_item_ids), len(all_opt_ids),
             len(all_item_ids) - len(keep_item_id), len(all_opt_ids) - len(keep_opt_id)))
    if miss:
        print("!! 白名单里有 %d 个立创项在当前库找不到:" % len(miss), miss[:8])

    L = []
    L.append("-- 连接器/端子/按键开关三大树：只保留立创筛选面，删除华秋并入的项/值/已选")
    L.append("-- 由 database/etl/filter_rebuild/prune_hq_keep_lcsc.py 生成")
    L.append("SET NAMES utf8mb4;")
    L.append("")
    L.append("-- 1) 顶级规格模板（连接器 / 端子 / 按键开关）")
    for cid in (370, 390, 409):
        L.append("INSERT INTO sp_goods_rule_tpl (seller_id,name,cid,pid,status,created_at,updated_at)")
        L.append("SELECT 0,'%s',c.id,0,1,NOW(),NOW() FROM sp_goods_cate c" % ROOT_CID[cid])
        L.append("WHERE c.id=%d AND NOT EXISTS (SELECT 1 FROM (SELECT cid FROM sp_goods_rule_tpl) x WHERE x.cid=c.id);" % cid)
    L.append("")
    L.append("-- 2) 立创白名单落成临时表（避免超长 IN 列表）")
    L.append("DROP TABLE IF EXISTS _keep_item;")
    L.append("CREATE TABLE _keep_item (id INT NOT NULL PRIMARY KEY) ENGINE=InnoDB;")
    L.append("INSERT INTO _keep_item (id) VALUES (%s);" % "),(".join(str(i) for i in sorted(keep_item_id)))
    L.append("DROP TABLE IF EXISTS _keep_val;")
    L.append("CREATE TABLE _keep_val (id INT NOT NULL PRIMARY KEY) ENGINE=InnoDB;")
    L.append("INSERT INTO _keep_val (id) VALUES (%s);" % "),(".join(str(i) for i in sorted(keep_opt_id)))
    L.append("")
    L.append("START TRANSACTION;")
    L.append("-- 3) 先删 selected：指向非立创项或非立创值的行")
    L.append("DELETE s FROM sp_goods_rule_selected s")
    L.append("  LEFT JOIN _keep_item ki ON ki.id=s.item_id")
    L.append("  LEFT JOIN _keep_val  kv ON kv.id=s.val_id")
    L.append("WHERE s.tpl_id IN (%s) AND (ki.id IS NULL OR kv.id IS NULL);" % tpl_csv)
    L.append("SELECT ROW_COUNT() AS deleted_selected;")
    L.append("")
    L.append("-- 4) 删华秋规格值、华秋规格项")
    L.append("DELETE FROM sp_goods_rule_option WHERE rule_tpl_id IN (%s)" % tpl_csv)
    L.append("  AND id NOT IN (SELECT id FROM _keep_val);")
    L.append("SELECT ROW_COUNT() AS deleted_options;")
    L.append("DELETE FROM sp_goods_rule_item WHERE rule_tpl_id IN (%s)" % tpl_csv)
    L.append("  AND id NOT IN (SELECT id FROM _keep_item);")
    L.append("SELECT ROW_COUNT() AS deleted_items;")
    L.append("")
    L.append("-- 5) 校验")
    L.append("SELECT (SELECT COUNT(*) FROM sp_goods_rule_item WHERE rule_tpl_id IN (%s)) AS items," % tpl_csv)
    L.append("       (SELECT COUNT(*) FROM sp_goods_rule_option WHERE rule_tpl_id IN (%s)) AS `values`," % tpl_csv)
    L.append("       (SELECT COUNT(*) FROM sp_goods_rule_tpl WHERE cid IN (409,390,370)) AS root_tpls,")
    L.append("       (SELECT COUNT(*) FROM sp_goods_rule_tpl WHERE pid IN (409,390,370)) AS child_tpls,")
    L.append("       (SELECT COUNT(*) FROM sp_goods_rule_selected s"
             " LEFT JOIN sp_goods_rule_item i ON i.id=s.item_id"
             " LEFT JOIN sp_goods_rule_option o ON o.id=s.val_id"
             " WHERE s.tpl_id IN (%s) AND (i.id IS NULL OR o.id IS NULL)) AS dangling;" % tpl_csv)
    L.append("COMMIT;")
    L.append("")
    L.append("DROP TABLE IF EXISTS _keep_item;")
    L.append("DROP TABLE IF EXISTS _keep_val;")

    with io.open(a.out, "w", encoding="utf-8", newline="\n") as f:
        f.write("\n".join(L) + "\n")
    print("SQL ->", a.out)


if __name__ == "__main__":
    main()
