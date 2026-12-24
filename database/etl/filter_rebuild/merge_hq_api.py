# -*- coding: utf-8 -*-
"""把华秋站上抓到的类目筛选面（hq_walk.py 的产物）并入库内立创规格模板。

映射策略（我们的 cate → 华秋 catId）：
  1) 类目名归一化后精确匹配（hq_tree 的 name）
  2) 人工映射表 MANUAL（覆盖「RJ45/以太网」「FFC/FPC」等改名情况）
  3) 回退到本根的华秋同级类目（409→1512 连接器 / 390→1529 端子 / 370→848 开关及按键）

产出：写中转表 sp_rule_hq_stage 的 SQL；再由 merge_hq_api.sql 并入 tpl/item/option。

用法: python3 merge_hq_api.py <cates_tsv> <hq_tree.json> <out_sql>
"""
import sys, io, re, json

ROOT_HQ = {409: "1512", 390: "1529", 370: "848"}
ROOTS = {409: "连接器", 390: "端子", 370: "按键开关"}
MANUAL = {
    "以太网连接器(RJ45 RJ11)": "1523", "SD卡/存储卡连接器": "1522", "SIM卡连接器": "1522",
    "FFC/FPC连接器": "1518", "FFC连接线(柔性扁平线缆)": "1518", "IDC刺破式连接器(牛角/简牛)": "1521",
    "D-Sub/VGA连接器": "1525", "HDMI连接器": "1685", "USB连接器": "1515", "汽车连接器": "1544",
    "板对板与背板连接器": "1549", "胶壳(线对板/线对线)": "1530", "线对板针座": "1548",
    "插拔式接线端子": "1528", "螺钉式接线端子": "1528", "弹簧式接线端子": "1528",
    "栅栏式接线端子": "1528", "布线快速连接式接线端子": "1528", "接线端子": "1528",
    "IC/晶体管插座": "1533", "测试点/测试环": "1535", "音频连接器(耳机)": "1537",
    "电源连接器/插头": "1539", "DC电源连接器": "1539", "AC电源连接器": "1539",
    "圆形(线缆)连接器": "1540", "圆形DIN连接器": "1540", "光纤连接器": "1541",
    "金手指连接器": "1542", "RF射频同轴连接器": "1543", "馈电/射频绝缘子": "1543",
    "纽扣与条形电池连接器": "1532", "刀片/弹片接触电池连接器": "1532",
    "硬盘连接器(SAS/SATA/M.2)": "1686", "光模块连接器": "1687", "插针/插孔": "1553",
    "XLR(卡侬)连接器": "2116", "胶壳端子": "2112", "PCB焊接端子": "2111", "冷压端子": "1688",
    "水晶头": "1689", "欧式插座": "1690", "LED灯条/照明连接器": "1546", "板对板连接器": "1549",
    "轻触开关": "304", "拨码开关": "287", "滑动开关": "296", "检测开关": "1169",
    "船型开关": "1619", "旋转开关": "305", "旋转编码开关": "305", "旋转编码器": "305",
    "钮子开关": "1618", "微动开关": "1155", "锅仔片": "1614", "金属锅仔片": "1614",
    "拨轮开关": "297", "按键开关": "298", "按动开关": "298", "开关配件/盖帽": "913",
    "多功能开关": "293", "多向开关": "293", "操纵杆/导航开关": "293", "位置开关": "1155",
    "温控开关": "1169", "专用开关": "1623", "直键开关": "1618",
}


def norm(s):
    return re.sub(r"[\s_/\\&·・\-\+()（）]+", "", str(s or ""))


def q(v):
    return "'" + str(v).replace("\\", "\\\\").replace("'", "\\'") + "'"


def main():
    cates_tsv, hq_json, out_sql = sys.argv[1:4]
    hq = json.load(io.open(hq_json, encoding="utf-8"))
    hqn = {}
    for cid, v in hq.items():
        hqn.setdefault(norm(v["name"]), cid)

    rows, mapping = [], []
    for line in io.open(cates_tsv, encoding="utf-8"):
        p = line.strip().split("\t")
        if len(p) < 3 or not p[0].isdigit():
            continue
        cid, pid, name = int(p[0]), int(p[1]), p[2].strip()
        if cid in ROOTS:
            hqid = ROOT_HQ.get(cid)
        else:
            hqid = hqn.get(norm(name)) or MANUAL.get(name) or ROOT_HQ.get(pid)
        node = hq.get(hqid or "")
        if not node:
            mapping.append((cid, name, hqid, "无华秋数据"))
            continue
        n = 0
        for a in node.get("attrs") or []:
            title = (a.get("name") or "").strip()
            if not title:
                continue
            for v in a.get("values") or []:
                v = str(v).strip()
                if v:
                    rows.append((cid, title, v))
                    n += 1
        for b in node.get("brands") or []:
            b = str(b).strip()
            if b:
                rows.append((cid, "品牌", b))
                n += 1
        mapping.append((cid, name, hqid, node.get("name") or ""))

    print("映射结果：")
    for cid, name, hqid, hqname in mapping:
        print("  %-5s %-26s -> %-6s %s" % (cid, name, hqid, hqname))

    out = ["SET NAMES utf8mb4;",
           "DROP TABLE IF EXISTS sp_rule_hq_stage;",
           "CREATE TABLE sp_rule_hq_stage (cate_id INT NOT NULL, title VARCHAR(100) NOT NULL, value VARCHAR(255) NOT NULL,"
           " PRIMARY KEY (cate_id,title,value), KEY k1 (cate_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"]
    B = 500
    for i in range(0, len(rows), B):
        chunk = rows[i:i + B]
        out.append("INSERT IGNORE INTO sp_rule_hq_stage (cate_id,title,value) VALUES "
                   + ",".join("(%d,%s,%s)" % (a, q(b), q(c)) for a, b, c in chunk) + ";")
    io.open(out_sql, "w", encoding="utf-8").write("\n".join(out) + "\n")
    print("\n类目 %d / 华秋规格行 %d -> %s" % (len(mapping), len(rows), out_sql))


if __name__ == "__main__":
    main()
