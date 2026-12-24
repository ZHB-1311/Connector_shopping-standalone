# -*- coding: utf-8 -*-
"""
rebuild_watermark.py —— 从旧站多张工程图还原旧站水印层（mosaic 重建）

原理：旧站所有工程图都烙着同一张水印图（整图缩放铺满画布），但每张图的
内容遮挡位置不同、水印相位也不同。把多张图的水印「干净观测像素」配准到
统一网格后取中位数，就能还原出水印原件（墨量图）。

用法：
  python rebuild_watermark.py download   # 下载全部工程图到 _mosaic/src/
  python rebuild_watermark.py build      # 配准 + 拼版 + 输出水印层与验证图
"""
import json
import os
import sys
import urllib.parse
import urllib.request
import concurrent.futures

import numpy as np
from PIL import Image, ImageFilter
from numpy.lib.stride_tricks import sliding_window_view

HERE = os.path.dirname(os.path.abspath(__file__))
SRC = os.path.join(HERE, '_mosaic', 'src')
OUT = os.path.join(HERE, '_mosaic')
REF = os.path.join(HERE, '_tmp_tex', 'old.jpg')   # 1123x794 参考图（验证用）
BASE = '/storage/Product/'
# 工程图 的 UTF-8 字节，用于数据库 LIKE 匹配（本脚本只用现成清单，不再查库）
URLS_FILE = os.path.join(OUT, 'urls.txt')


# load_urls：读取 urls.txt（兼容「纯路径每行一个」与「slider_image JSON 行」两种格式）
def load_urls():
    seen = []
    with open(URLS_FILE, encoding='utf-8') as f:
        for line in f:
            line = line.strip()
            if not line:
                continue
            cands = []
            if line.startswith('['):
                try:
                    cands = json.loads(line)
                except Exception:
                    continue
            else:
                cands = [line]
            for u in cands:
                # 只取「xxx工程图.jpg」这种文件，且旧站文件系统是大写 Product
                if u.endswith('.jpg') and '工程图' in u and u not in seen:
                    seen.append(u.replace('/storage/product/', '/storage/Product/'))
    return seen


# fetch_one：下载单张图（URL 对路径做百分号编码）
def fetch_one(idx_url):
    idx, path = idx_url
    dst = os.path.join(SRC, f'd{idx:02d}.jpg')
    if os.path.exists(dst) and os.path.getsize(dst) > 10000:
        return dst, 'cached'
    url = BASE + urllib.parse.quote(path[len('/storage/Product/'):])
    try:
        urllib.request.urlretrieve(url, dst)
        return dst, 'ok'
    except Exception as e:
        if os.path.exists(dst):
            os.remove(dst)
        return dst, f'FAIL {type(e).__name__}'


# cmd_download：并发下载全部图纸并清点尺寸
def cmd_download():
    os.makedirs(SRC, exist_ok=True)
    urls = load_urls()
    print('urls:', len(urls))
    with concurrent.futures.ThreadPoolExecutor(max_workers=6) as ex:
        for dst, st in ex.map(fetch_one, list(enumerate(urls))):
            name = os.path.basename(dst)
            if st.startswith('FAIL'):
                print(' ', st, name)
    sizes = {}
    for fn in sorted(os.listdir(SRC)):
        try:
            sz = Image.open(os.path.join(SRC, fn)).size
        except Exception:
            continue
        sizes.setdefault(sz, []).append(fn)
    for sz, fns in sorted(sizes.items(), key=lambda kv: -len(kv[1])):
        print(sz, len(fns))


# ink_and_mask：从一张图纸提取「墨量图 ℓ(0~1)」与「干净观测掩码」
# 墨量按旧站墨色 194 归一：ℓ = (255-v)/61；浅灰且不贴近深色内容才算水印观测
def ink_and_mask(path, near=4):
    im = np.array(Image.open(path).convert('RGB')).astype(np.int32)
    v = im.min(axis=2)
    r, g, b = im[:, :, 0], im[:, :, 1], im[:, :, 2]
    grayish = (np.abs(r - g) < 14) & (np.abs(g - b) < 14) & (np.abs(r - b) < 14)
    dark = v < 120
    near_dark = sliding_window_view(np.pad(dark, near), (near * 2 + 1, near * 2 + 1)).any(axis=(2, 3))
    mask = grayish & (v > 185) & (v < 253) & ~near_dark
    ell = np.clip((255.0 - v) / 61.0, 0, 1)
    return ell.astype(np.float32), mask


# fft_corr：FFT 互相关（全平移一次算完），返回相关图（循环卷积，需留意回绕）
def fft_corr(a, b):
    H = max(a.shape[0], b.shape[0]) + 600
    W = max(a.shape[1], b.shape[1]) + 600
    fa = np.fft.rfft2(a, (H, W))
    fb = np.fft.rfft2(b, (H, W))
    c = np.fft.irfft2(fa * np.conj(fb), (H, W))
    return c[:a.shape[0], :a.shape[1]]


# register：把 image 的墨量/掩码配准到基准 (dx,dy)
# 先用二值墨足迹 FFT 相关找粗峰，再在 ±4px 内用掩码 NCC 细化
def register(ell, mask, ref_ell, ref_mask, max_shift=260):
    bin_ink = (ell > 0.15).astype(np.float32)
    bin_ref = (ref_ell > 0.15).astype(np.float32)
    c = fft_corr(bin_ref, bin_ink)
    # 取全图 top 峰（排除回绕假峰：折回半周期外的峰直接丢弃）
    cand = []
    top = np.argpartition(c.ravel(), -6)[-6:]
    best = None
    for flat in top:
        dy, dx = np.unravel_index(flat, c.shape)
        if dy > c.shape[0] // 2: dy -= c.shape[0]
        if dx > c.shape[1] // 2: dx -= c.shape[1]
        if abs(dy) > max_shift or abs(dx) > max_shift:
            continue
        cand.append((float(c[dy, dx]), int(dx), int(dy)))
    cand.sort(reverse=True)
    # 细化：前 3 个粗峰附近 ±4px 用掩码 NCC
    out = None
    for _, dx0, dy0 in cand[:3]:
        for dy in range(dy0 - 4, dy0 + 5):
            for dx in range(dx0 - 4, dx0 + 5):
                both = ref_mask & np.roll(np.roll(mask, dy, axis=0), dx, axis=1)
                n = int(both.sum())
                if n < 3000:
                    continue
                x = ref_ell[both]
                y = np.roll(np.roll(ell, dy, axis=0), dx, axis=1)[both]
                if x.std() < 1e-6 or y.std() < 1e-6:
                    continue
                cc = float(np.corrcoef(x, y)[0, 1])
                if out is None or cc > out[0]:
                    out = (cc, dx, dy, n)
    return out


# cmd_build：主流程——选尺寸组 → 逐图配准 → 墨量均值拼版 → 清理补洞 → 输出
def cmd_build():
    # 1. 按尺寸分组，取最大的一组（同尺寸 = 同缩放比，平移配准即可）
    groups = {}
    for fn in sorted(os.listdir(SRC)):
        p = os.path.join(SRC, fn)
        try:
            sz = Image.open(p).size
        except Exception:
            continue
        groups.setdefault(sz, []).append(p)
    if not groups:
        print('no images'); return
    size, files = max(groups.items(), key=lambda kv: len(kv[1]))
    print(f'using size {size}: {len(files)} images')

    # 2. 基准 = 干净像素最多的一张
    datas = []
    for p in files:
        ell, mask = ink_and_mask(p)
        datas.append([p, ell, mask, int(mask.sum())])
    datas.sort(key=lambda d: -d[3])
    ref = datas[0]
    print('ref:', os.path.basename(ref[0]), 'clean', ref[3])

    ref_ell, ref_mask = ref[1], ref[2]
    H, W = ref_ell.shape
    sum_ell = np.zeros((H, W), np.float64)
    sum_sq = np.zeros((H, W), np.float64)
    cnt = np.zeros((H, W), np.int32)
    kept, dropped = 0, 0
    for p, ell, mask, _ in datas:
        r = register(ell, mask, ref_ell, ref_mask)
        if r is None or r[0] < 0.45:
            dropped += 1
            print(f'  drop {os.path.basename(p)}: {r}')
            continue
        cc, dx, dy, n = r
        kept += 1
        e = np.roll(np.roll(ell, dy, axis=0), dx, axis=1).astype(np.float64)
        m = np.roll(np.roll(mask, dy, axis=0), dx, axis=1)
        sum_ell += np.where(m, e, 0)
        sum_sq += np.where(m, e * e, 0)
        cnt += m
        print(f'  ok  {os.path.basename(p)}: corr={cc:.3f} shift=({dx},{dy}) n={n}')
    print(f'kept {kept}, dropped {dropped}')
    if kept < 3:
        print('too few usable images'); return

    # 3. 墨量均值 + 标准差（质量参考）
    mean = np.where(cnt > 0, sum_ell / np.maximum(cnt, 1), 0)
    var = np.where(cnt > 0, np.maximum(sum_sq / np.maximum(cnt, 1) - mean ** 2, 0), 0)
    print('观测>=2 的像素: %d, >=1: %d' % (int((cnt >= 2).sum()), int((cnt >= 1).sum())))

    # 4. 清噪：无观测区域归零；弱噪声(α<0.07)归零；3×3 中值去块
    ink = np.where(cnt > 0, mean, 0).astype(np.float32)
    ink[ink < 0.07] = 0
    ink = np.array(Image.fromarray((ink * 255).astype(np.uint8)).filter(ImageFilter.MedianFilter(3))) / 255.0
    ink[ink < 0.07] = 0
    Image.fromarray((ink * 255).astype(np.uint8)).save(os.path.join(OUT, 'mosaic_ink.png'))
    Image.fromarray(np.clip(cnt * 40, 0, 255).astype(np.uint8)).save(os.path.join(OUT, 'coverage.png'))
    print('mosaic_ink.png / coverage.png saved')

    # 5. 成品：1871x1323 RGBA（RGB=墨色194, alpha=墨量）——可整体替换 fr_watermark.png
    tile = np.zeros((H, W, 4), np.uint8)
    tile[:, :, 0:3] = 194
    tile[:, :, 3] = np.clip(ink * 255, 0, 255).astype(np.uint8)
    Image.fromarray(tile, 'RGBA').resize((1871, 1323), Image.LANCZOS).save(
        os.path.join(HERE, 'old_site_watermark_tile.png'))
    print('old_site_watermark_tile.png saved')

    # 6. 验证样张：0.6 倍铺白底（与 1123x794 参考图同几何）
    wm = Image.open(os.path.join(HERE, 'old_site_watermark_tile.png'))
    demo = wm.resize((1123, 794), Image.LANCZOS)
    bg = Image.new('RGB', demo.size, (255, 255, 255))
    bg.paste(demo, mask=demo.split()[3])
    bg.save(os.path.join(OUT, 'rebuild_demo.jpg'), quality=85)
    print('rebuild_demo.jpg saved')


# cmd_patch：利用水印内部「同一文字重复出现」的特性补洞
# 自相关找重复向量 v → 洞像素 p 若兄弟副本 p+v 处有干净墨量，则克隆过来
def cmd_patch():
    src = os.path.join(OUT, 'd43_ink.png')
    ink = np.array(Image.open(src)).astype(np.float32) / 255.0
    obs = ink > 0  # 有观测（非排除区）
    H, W = ink.shape

    # 1. 自相关找重复向量：二值墨足迹自相关（全尺寸补零，长向量不回绕）
    B = (ink > 0.15).astype(np.float32)
    H2, W2 = 2 * H, 2 * W
    FB = np.fft.rfft2(B, (H2, W2))
    c = np.fft.irfft2(FB * np.conj(FB), (H2, W2))
    c[:60, :] = 0; c[-60:, :] = 0; c[:, :60] = 0; c[:, -60:] = 0  # 压掉主峰邻域
    order = np.argsort(c.ravel())[::-1][:2000]
    peaks = []
    seen = []
    for flat in order:
        dy, dx = np.unravel_index(flat, c.shape)
        if dy > H2 // 2: dy -= H2
        if dx > W2 // 2: dx -= W2
        if abs(dy) > H - 10 or abs(dx) > W - 10:
            continue
        if any(abs(dy - sy) < 80 and abs(dx - sx) < 80 for sy, sx in seen):
            continue
        # 向量有效性用「墨量 NCC」判定：真重复=同字形逐像素对应，NCC 高
        Bs = np.roll(np.roll(B, dy, axis=0), dx, axis=1)
        both = (B > 0) & (Bs > 0)
        if both.sum() < 5000:
            continue
        ncc = float(np.corrcoef(ink[both], np.roll(np.roll(ink, dy, axis=0), dx, axis=1)[both])[0, 1])
        if ncc < 0.55:
            continue
        peaks.append((ncc, int(dx), int(dy)))
        seen.append((dy, dx))
        if len(peaks) >= 4:
            break
    print('重复向量候选(NCC≥0.55):', [(round(s, 2), dx, dy) for s, dx, dy in peaks])

    # 2. 只补「真洞」：观测墨迹 8px 邻域内、且未观测的像素（防止把整幅错位副本盖进空白区）
    inked_obs = obs & (ink > 0.10)
    near_ink = sliding_window_view(np.pad(inked_obs, 8), (17, 17)).any(axis=(2, 3))
    hole_base = (~obs) & near_ink
    filled = 0
    for score, dx, dy in peaks:
        donor = np.roll(np.roll(ink, dy, axis=0), dx, axis=1)
        donor_obs = np.roll(np.roll(obs, dy, axis=0), dx, axis=1)
        hole = hole_base & donor_obs & (donor > 0.10)
        ink[hole] = donor[hole]
        obs = obs | hole
        hole_base = hole_base & ~hole
        filled += int(hole.sum())
        print(f'  v=({dx},{dy}) 补 {int(hole.sum())} px (累计 {filled})')

    # 3. 清噪 + 中值滤波
    ink[ink < 0.07] = 0
    ink = np.array(Image.fromarray((ink * 255).astype(np.uint8)).filter(ImageFilter.MedianFilter(3))).astype(np.float32) / 255.0
    ink[ink < 0.07] = 0
    Image.fromarray((ink * 255).astype(np.uint8)).save(os.path.join(OUT, 'd43_patched.png'))
    print('d43_patched.png saved')

    # 4. 成品母版（3508x2480 原生）与工作版（1871x1323，可整体替换 fr_watermark.png）
    for out_name, sz in (('old_site_watermark_master.png', None), ('old_site_watermark_tile.png', (1871, 1323))):
        tile = np.zeros((H, W, 4), np.uint8)
        tile[:, :, 0:3] = 194
        tile[:, :, 3] = np.clip(ink * 255, 0, 255).astype(np.uint8)
        img = Image.fromarray(tile, 'RGBA')
        if sz:
            img = img.resize(sz, Image.LANCZOS)
        img.save(os.path.join(HERE, out_name))
        print(out_name, 'saved', img.size)

    # 5. 验证样张：0.6 倍铺白底（与 1123x794 参考图同几何）
    wm = Image.open(os.path.join(HERE, 'old_site_watermark_tile.png'))
    demo = wm.resize((1123, 794), Image.LANCZOS)
    bg = Image.new('RGB', demo.size, (255, 255, 255))
    bg.paste(demo, mask=demo.split()[3])
    bg.save(os.path.join(OUT, 'rebuild_demo.jpg'), quality=85)
    print('rebuild_demo.jpg saved')


# cmd_extract：从指定图纸提取「墨量图」(ink = (255-v)/61，背景0) —— patch 的输入
def cmd_extract():
    src = sys.argv[2] if len(sys.argv) > 2 else os.path.join(SRC, 'd43.jpg')
    dst = sys.argv[3] if len(sys.argv) > 3 else os.path.join(OUT, 'd43_ink.png')
    im = np.array(Image.open(src).convert('RGB')).astype(np.int32)
    v = im.min(axis=2)
    r, g, b = im[:, :, 0], im[:, :, 1], im[:, :, 2]
    grayish = (np.abs(r - g) < 14) & (np.abs(g - b) < 14) & (np.abs(r - b) < 14)
    dark = v < 120
    near_dark = sliding_window_view(np.pad(dark, 6), (13, 13)).any(axis=(2, 3))
    m = grayish & (v > 140) & (v < 253) & ~near_dark
    ink = np.where(m, np.clip((255.0 - v) / 61.0, 0, 1), 0)
    Image.fromarray((ink * 255).astype(np.uint8)).save(dst)
    print(dst, 'saved, ink px:', int((ink > 0.07).sum()))


# cmd_compose：把提取母版按「缩放 k + 画布居中 + 右下偏移」重新构图
# 用法: python rebuild_watermark.py compose [k] [dx] [dy]  —— k 字体倍数, dx/dy 为 1871 画布系的偏移 px
def cmd_compose():
    k = float(sys.argv[2]) if len(sys.argv) > 2 else 1.35
    dx = int(sys.argv[3]) if len(sys.argv) > 3 else 40
    dy = int(sys.argv[4]) if len(sys.argv) > 4 else 35
    m = np.array(Image.open(os.path.join(HERE, 'old_site_watermark_master.png')))
    H, W = m.shape[:2]                      # 3508 x 2480
    alpha = m[:, :, 3]

    # 1. 裁出墨迹包围盒（alpha>40 滤掉边缘噪点）
    ys, xs = np.where(alpha > 40)
    x0, y0, x1, y1 = xs.min(), ys.min(), xs.max() + 1, ys.max() + 1
    patch = m[y0:y1, x0:x1]
    pw, ph = x1 - x0, y1 - y0
    print(f'母版墨迹bbox: ({x0},{y0})-({x1},{y1})  {pw}x{ph}')

    # 2. 按倍数放大字形（LANCZOS；RGB 已是统一墨色194，只有 alpha 在变）
    nw, nh = int(round(pw * k)), int(round(ph * k))
    patch_s = np.array(Image.fromarray(patch).resize((nw, nh), Image.LANCZOS))

    # 3. 贴到新画布：中心对齐画布中心，再叠加右下偏移（1871 系参数 ×1.875 到母版系）
    canvas = np.zeros((H, W, 4), np.uint8)
    canvas[:, :, 0:3] = 194
    ox = int(round((W - nw) / 2 + dx * W / 1871))
    oy = int(round((H - nh) / 2 + dy * H / 1323))
    sx0, sy0 = max(0, -ox), max(0, -oy)          # 源图被画布左边/上边裁掉的量
    dx0, dy0 = max(0, ox), max(0, oy)            # 落到画布的起点（可为负→裁切）
    cw = min(nw - sx0, W - dx0)
    ch = min(nh - sy0, H - dy0)
    canvas[dy0:dy0 + ch, dx0:dx0 + cw] = patch_s[sy0:sy0 + ch, sx0:sx0 + cw]
    print(f'缩放后 {nw}x{nh}，画布起点 ({ox},{oy})（负=边缘裁切）')

    # 4. 输出母版与工作版（fr_watermark.png 同名同比例，服务器可直接替换）
    Image.fromarray(canvas, 'RGBA').save(os.path.join(HERE, 'old_site_watermark_master.png'))
    tile = Image.fromarray(canvas, 'RGBA').resize((1871, 1323), Image.LANCZOS)
    tile.save(os.path.join(HERE, 'fr_watermark.png'))

    # 5. 白底样张（1123x794，与旧站工程图同几何）便于直接目检
    bg = Image.new('RGB', (1123, 794), (255, 255, 255))
    bg.paste(tile.resize((1123, 794), Image.LANCZOS), mask=tile.resize((1123, 794), Image.LANCZOS).split()[3])
    bg.save(os.path.join(OUT, 'compose_demo.jpg'), quality=90)
    print('old_site_watermark_master.png / fr_watermark.png / _mosaic/compose_demo.jpg saved')


if __name__ == '__main__':
    cmd = sys.argv[1] if len(sys.argv) > 1 else ''
    if cmd == 'download':
        cmd_download()
    elif cmd == 'build':
        cmd_build()
    elif cmd == 'patch':
        cmd_patch()
    elif cmd == 'extract':
        cmd_extract()
    elif cmd == 'compose':
        cmd_compose()
    else:
        print(__doc__)
