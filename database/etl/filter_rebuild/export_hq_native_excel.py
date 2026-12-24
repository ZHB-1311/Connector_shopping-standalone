# -*- coding: utf-8 -*-
"""把「华秋」筛选面按华秋**自己的类目树**导出为 Excel（不按立创/库内子类映射）。

数据源：hq_walk.py 的产物 hq_tree.json
  { catId: {name, parent, attrs:[{name, values:[...]}], brands:[...], total} }
三个根：1512 连接器 / 848 开关及按键 / 1356 线缆及配套。

布局：每个根一张表；该类目树里**每个类目一个 sheet**（sheet 名=华秋类目名，含根）：
      第 1 行=华秋规格项名（各 attr 的 name，末尾追加「品牌」），
      每列向下是该规格项的全部选项值（列之间独立，行不对应）。

用法: python export_hq_native_excel.py <hq_tree.json> <outdir>
"""
import io
import json
import os
import sys
from collections import defaultdict

import openpyxl
from openpyxl.styles import Font, Alignment, PatternFill
from openpyxl.utils import get_column_letter

ROOTS = [("1512", "连接器"), ("848", "开关及按键"), ("1356", "线缆及配套")]
PREFIX = "华秋筛选_"

src, outdir = sys.argv[1], sys.argv[2]
os.makedirs(outdir, exist_ok=True)
tree = json.load(io.open(src, encoding="utf-8"))

ILLEGAL = set("\\/*?:[]／＼：＊？［］")


def safe_sheet(name, used):
    out = []
    for c in str(name).strip():
        if c in ILLEGAL:
            if c in "[［":
                out.append("(")
            elif c in "]］":
                out.append(")")
            else:
                out.append("-")
        else:
            out.append(c)
    n = "".join(out)[:31] or "Sheet"
    base, i = n, 2
    while n in used:
        n = base[:28] + "_" + str(i)
        i += 1
    used.add(n)
    return n


hdr_font = Font(bold=True, color="FFFFFF")
hdr_fill = PatternFill("solid", fgColor="0A6FD6")


def ordered_descendants(root):
    """根之下的所有后代（按 parent 关系，广度优先，同级保持 json 顺序）。"""
    kids = defaultdict(list)
    for cid, v in tree.items():
        p = str(v.get("parent"))
        kids[p].append(cid)
    out, queue = [], [root]
    while queue:
        cur = queue.pop(0)
        for c in kids.get(cur, []):
            if str(tree[c].get("parent")) == cur:
                out.append(c)
                queue.append(c)
    return out


def write_sheet(wb, sheet_name, used, items):
    ws = wb.create_sheet(safe_sheet(sheet_name, used))
    titles = list(items.keys())
    for c, t in enumerate(titles, start=1):
        cell = ws.cell(row=1, column=c, value=t)
        cell.font = hdr_font
        cell.fill = hdr_fill
        cell.alignment = Alignment(horizontal="center", vertical="center")
        ws.column_dimensions[get_column_letter(c)].width = max(10, min(28, len(str(t)) * 2 + 4))
    maxn = 1
    for c, t in enumerate(titles, start=1):
        vals = items[t]
        maxn = max(maxn, len(vals) + 1)
        for r, v in enumerate(vals, start=2):
            ws.cell(row=r, column=c, value=v)
    ws.freeze_panes = "A2"
    if titles:
        ws.auto_filter.ref = "A1:%s%d" % (get_column_letter(len(titles)), maxn)
    return ws


def sheet_items(node):
    """一个华秋类目 -> OrderedDict{规格项名: [值...]}（各 attr 顺序即华秋左栏顺序，品牌最后）。"""
    items = {}
    for a in node.get("attrs") or []:
        title = (a.get("name") or "").strip()
        vals = [str(v).strip() for v in (a.get("values") or []) if str(v).strip()]
        if title and vals:
            items[title] = vals
    brands = [str(b).strip() for b in (node.get("brands") or []) if str(b).strip()]
    if brands:
        items["品牌"] = brands
    return items


total = 0
for rid, rname in ROOTS:
    wb = openpyxl.Workbook()
    wb.remove(wb.active)
    used = set()
    for cid in [rid] + ordered_descendants(rid):
        node = tree.get(cid)
        if not node:
            continue
        items = sheet_items(node)
        if not items:
            items = {"（无筛选规格）": []}
        write_sheet(wb, node.get("name") or cid, used, items)
        total += 1
    path = os.path.join(outdir, "%s%s.xlsx" % (PREFIX, rname))
    try:
        wb.save(path)
    except PermissionError:
        path = os.path.join(outdir, "%s%s_new.xlsx" % (PREFIX, rname))
        wb.save(path)
        print("!! 原文件被占用（Excel 打开中），已另存为:", path)
    print("%-8s sheets=%-3d -> %s" % (rname, len(wb.sheetnames), path))

print("共 %d 个类目 sheet" % total)
