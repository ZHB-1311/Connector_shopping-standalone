# -*- coding: utf-8 -*-
"""遍历华秋类目树并抓取每个类目的筛选面（attrInfo/filterBrand），输出 JSON。

华秋接口：GET https://www.hqchip.com/category/detailInfo.html?catId=<id>
  返回 result: {catInfo:{cat_id,cat_name,parent_id}, attrInfo:{attrId:{attr_name,attr_value:[{attr_value,attr_value_id}]}},
               filterBrand:[{brand_id,brand_name}], childListData:[...]}
需要登录 Cookie（/tmp/hq_cookie.txt）。

用法: python3 hq_walk.py <cookie_file> <out_json> [root_ids...]
"""
import sys, json, time, io
import urllib.request

UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36")
URL = "https://www.hqchip.com/category/detailInfo.html?catId="


def fetch(cookie, cid):
    req = urllib.request.Request(URL + str(cid), headers={
        "User-Agent": UA, "Cookie": cookie,
        "Referer": "https://www.hqchip.com/app/%s" % cid,
        "X-Requested-With": "XMLHttpRequest",
    })
    for _ in range(3):
        try:
            with urllib.request.urlopen(req, timeout=30) as r:
                raw = r.read()
            return json.loads(raw.decode("utf-8-sig"))
        except Exception as e:
            err = "%s: %s" % (type(e).__name__, e)
            time.sleep(1.5)
    print("     !!! ", err)
    return None


def main():
    cookie_file, out_json = sys.argv[1], sys.argv[2]
    roots = sys.argv[3:] or ["1512", "848", "1356"]
    cookie = io.open(cookie_file, encoding="utf-8").read().strip()

    seen, out = set(), {}
    queue = [(r, None) for r in roots]
    while queue:
        cid, parent = queue.pop(0)
        if cid in seen:
            continue
        seen.add(cid)
        j = fetch(cookie, cid)
        if not j or j.get("retCode") != 0:
            print("!! fail", cid, (j or {}).get("retMsg"))
            continue
        r = j.get("result") or {}
        ci = r.get("catInfo") or {}
        attrs = []
        for aid, a in (r.get("attrInfo") or {}).items():
            vals = [v.get("attr_value") for v in (a.get("attr_value") or []) if v.get("attr_value")]
            if vals:
                attrs.append({"name": a.get("attr_name"), "values": vals})
        brands = [b.get("brand_name") for b in (r.get("filterBrand") or []) if b.get("brand_name")]
        out[cid] = {"name": ci.get("cat_name"), "parent": ci.get("parent_id"), "attrs": attrs,
                    "brands": brands, "total": r.get("total")}
        for ch in (r.get("childListData") or []):
            if isinstance(ch, dict):
                chid = str(ch.get("cat_id") or ch.get("id") or "")
            else:
                chid = str(ch)
            chid = chid.strip()
            if chid and chid not in seen:
                queue.append((chid, cid))
        print("  %-8s %-22s attrs=%-2d brands=%-4d children=%d" % (
            cid, (ci.get("cat_name") or "")[:20], len(attrs), len(brands), len(r.get("childListData") or [])))
        time.sleep(0.25)
    json.dump(out, io.open(out_json, "w", encoding="utf-8"), ensure_ascii=False)
    print("\n共 %d 个类目 -> %s" % (len(out), out_json))


if __name__ == "__main__":
    main()
