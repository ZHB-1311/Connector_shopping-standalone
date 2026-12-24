# -*- coding: utf-8 -*-
"""把「华秋」筛选面（中转表 sp_rule_hq_stage）导出为三张 Excel（连接器 / 端子 / 按键开关）。

与 export_excel.py（立创版）同布局：每张表一个文件；每个子类一个 sheet（sheet 名=子类名）；
      第 1 行=规格项名，每列向下是该规格项的全部选项值（列之间独立，行不对应）。

数据源：服务器导出的两个 TSV
  cates.tsv : id <TAB> pid <TAB> name        （库内 409/390/370 及其子类）
  stage.tsv : cate_id <TAB> title <TAB> value（华秋筛选面，sp_rule_hq_stage）

用法: python export_hq_excel.py <cates_tsv> <stage_tsv> <outdir>
"""
import os
import sys
from collections import OrderedDict, defaultdict

import openpyxl
from openpyxl.styles import Font, Alignment, PatternFill
from openpyxl.utils import get_column_letter

ROOTS = [(409, "连接器"), (390, "端子"), (370, "按键开关")]
PREFIX = "华秋筛选_"

cates_tsv, stage_tsv, outdir = sys.argv[1], sys.argv[2], sys.argv[3]
os.makedirs(outdir, exist_ok=True)

# ---- 读类目树 ----
subs = defaultdict(list)          # root_id -> [(cid, name), ...]（保持 tsv 顺序）
names = {}
lines = [ln.rstrip("\n") for ln in open(cates_tsv, encoding="utf-8") if ln.strip()]
for ln in lines:
    p = ln.split("\t")
    if len(p) < 3 or not p[0].isdigit():
        continue
    cid, pid, name = int(p[0]), int(p[1]), p[2].strip()
    names[cid] = name
    if pid in (409, 390, 370):
        subs[pid].append((cid, name))
for rid, rname in ROOTS:
    names[rid] = rname

# ---- 读华秋规格行：cate_id -> {title: [values]} ----
data = defaultdict(lambda: OrderedDict())
for ln in open(stage_tsv, encoding="utf-8"):
    ln = ln.rstrip("\n")
    if not ln:
        continue
    p = ln.split("\t")
    if len(p) < 3 or not p[0].isdigit():
        continue
    cid, title, val = int(p[0]), p[1], p[2]
    if not title.strip() or not val.strip():
        continue
    data[cid].setdefault(title, []).append(val)


# ---- Excel sheet 名安全化（同 export_excel.py）----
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


total_sheets = 0
for rid, rname in ROOTS:
    wb = openpyxl.Workbook()
    wb.remove(wb.active)
    used = set()
    # 先根类目，再各子类（顺序：根 -> 子类 tsv 顺序）
    if rid in data:
        write_sheet(wb, rname, used, data[rid])
        total_sheets += 1
    for cid, cname in subs.get(rid, []):
        if cid in data:
            write_sheet(wb, cname, used, data[cid])
            total_sheets += 1
    path = os.path.join(outdir, "%s%s.xlsx" % (PREFIX, rname))
    try:
        wb.save(path)
    except PermissionError:
        path = os.path.join(outdir, "%s%s_new.xlsx" % (PREFIX, rname))
        wb.save(path)
        print("!! 原文件被占用（Excel 打开中），已另存为:", path)
    print("%-6s sheets=%-3d -> %s" % (rname, len(wb.sheetnames), path))

print("共 %d 个 sheet" % total_sheets)
