# -*- coding: utf-8 -*-
"""把立创筛选数据导出为三张 Excel（连接器 / 端子 / 按键开关）。

数据源：服务器导出的 JSON  {根类目: {子类: {规格项: [选项值, ...]}}}
布局：每张表一个文件；每个子类一个 sheet（sheet 名=子类名）；
      第 1 行=规格项名（品牌、品牌归属地、间距…），每列向下是该规格项的全部选项值。
"""
import json
import os
import sys
import openpyxl
from openpyxl.styles import Font, Alignment, PatternFill
from openpyxl.utils import get_column_letter

src = sys.argv[1] if len(sys.argv) > 1 else os.path.join(os.environ.get("TEMP", "/tmp"), "lcsc_export.json")
outdir = sys.argv[2] if len(sys.argv) > 2 else r"C:\Users\Administrator\Desktop\excel"
data = json.load(open(src, encoding="utf-8"))
os.makedirs(outdir, exist_ok=True)

# Excel sheet 名不允许 \ / * ? : [ ] ，全角同形字符部分 Excel 版本也会拒绝（会被「修复」改名成 已恢复_SheetN），
# 故一律替换成 ASCII 安全字符：[ ] - 用括号，其余用连字符。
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

for root, sheets in data.items():
    wb = openpyxl.Workbook()
    wb.remove(wb.active)
    used = set()
    for sub, items in sheets.items():
        ws = wb.create_sheet(safe_sheet(sub, used))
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
        ws.auto_filter.ref = "A1:%s%d" % (get_column_letter(len(titles)), maxn)
    path = os.path.join(outdir, "立创筛选_%s.xlsx" % root)
    try:
        wb.save(path)
    except PermissionError:
        path = os.path.join(outdir, "立创筛选_%s_new.xlsx" % root)
        wb.save(path)
        print("!! 原文件被占用（Excel 打开中），已另存为:", path)
    print("%-6s sheets=%-3d -> %s" % (root, len(sheets), path))
