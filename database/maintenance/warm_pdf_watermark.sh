#!/bin/bash
# 提前为「超过实时水印上限」的 PDF 生成水印缓存（root 执行）
#
# 背景：WatermarkService::$pdfMaxBytes = 20MB，超过就回退成「把原文件复制进缓存」，
# 用户第一次下载拿到的是无水印原文件；之后才由 watermark_pdf_gs.sh 定时补做。
# 而 cache 文件只在「有人请求过」时才存在，所以从没被请求过的超限 PDF 连候选都进不了队列
# → 第一次下载必然无水印。本脚本直接按源文件扫描，提前把缓存生成好，用户一次拿到就是水印版。
#
# 用法：bash warm_pdf_watermark.sh <批次号> [最小字节数，默认 20971520] [最多处理个数，默认 200]
#   例：bash warm_pdf_watermark.sh 20261109_101829_270
# 幂等：缓存已存在且与源文件不同（= 已打水印）就跳过；可反复重跑。
set -u

ROOT=/www/wwwroot/connector_shopping
STORAGE="$ROOT/public/storage"
CACHE="$STORAGE/watermark_image_cache"
GS=/usr/bin/gs
LOG="$ROOT/runtime/warm_pdf_watermark.log"
BATCH="${1:-}"
MIN="${2:-20971520}"
MAX="${3:-200}"

[ -n "$BATCH" ] || { echo "用法: bash warm_pdf_watermark.sh <批次号> [最小字节数] [最多处理个数]"; exit 2; }
TASKS="$ROOT/runtime/crawler_import/$BATCH/tasks.jsonl"
[ -f "$TASKS" ] || { echo "找不到任务清单: $TASKS"; exit 2; }
[ -x "$GS" ] || { echo "没有 ghostscript"; exit 2; }

# 与定时任务同款水印参数（每页 45° 平铺灰色 WWW.CONNECTOR-SHOPPING.COM）
PS='<< /BeginPage { gsave 0.8 setgray /Helvetica-Bold findfont 28 scalefont setfont 45 rotate -1100 130 1100 { /yy exch def -1100 yy moveto (WWW.CONNECTOR-SHOPPING.COM  WWW.CONNECTOR-SHOPPING.COM  WWW.CONNECTOR-SHOPPING.COM  WWW.CONNECTOR-SHOPPING.COM  WWW.CONNECTOR-SHOPPING.COM  WWW.CONNECTOR-SHOPPING.COM  WWW.CONNECTOR-SHOPPING.COM  WWW.CONNECTOR-SHOPPING.COM  WWW.CONNECTOR-SHOPPING.COM  WWW.CONNECTOR-SHOPPING.COM  WWW.CONNECTOR-SHOPPING.COM  WWW.CONNECTOR-SHOPPING.COM) show } for grestore } bind >> setpagedevice'

log() { echo "[$(date '+%F %T')] $*" >> "$LOG"; }

# gs_watermark：打水印，失败时先无损重写修复（q/Q 不平衡的 PDF）再打
gs_watermark() {
    local src="$1" out="$2"
    timeout "${GS_TIMEOUT:-900}" "$GS" -q -dNOPAUSE -dBATCH -dSAFER -dAutoRotatePages=/None \
        -sDEVICE=pdfwrite -sOutputFile="$out" -c "$PS" -f "$src" >>"$LOG" 2>&1 && return 0
    local fix="$out.fix.$$.pdf"
    timeout "${GS_TIMEOUT:-900}" "$GS" -q -dNOPAUSE -dBATCH -dSAFER -sDEVICE=pdfwrite -sOutputFile="$fix" -f "$src" >>"$LOG" 2>&1
    if [ -s "$fix" ]; then
        timeout "${GS_TIMEOUT:-900}" "$GS" -q -dNOPAUSE -dBATCH -dSAFER -dAutoRotatePages=/None \
            -sDEVICE=pdfwrite -sOutputFile="$out" -c "$PS" -f "$fix" >>"$LOG" 2>&1 && { rm -f "$fix"; return 0; }
    fi
    rm -f "$fix"; return 1
}

done_n=0; skip_n=0; fail_n=0; scan_n=0
log "=== 开始 批次=$BATCH 阈值=${MIN}字节 上限=$MAX 个"

# 从 tasks.jsonl 里取 PDF 任务的 SKU（只认 type=pdf 的行）
while IFS= read -r sku; do
    [ -n "$sku" ] || continue
    src="$STORAGE/product/$sku/datasheet.pdf"
    [ -f "$src" ] || continue
    size=$(stat -c %s "$src" 2>/dev/null || echo 0)
    [ "$size" -ge "$MIN" ] || continue          # 只在超过实时上限的里挑
    scan_n=$((scan_n + 1))

    cache="$CACHE/product/$sku/datasheet_watermark.pdf"
    if [ -f "$cache" ] && ! cmp -s "$src" "$cache"; then
        skip_n=$((skip_n + 1)); continue         # 已有水印版 → 跳过（幂等）
    fi
    [ "$done_n" -ge "$MAX" ] && break

    mkdir -p "$CACHE/product/$sku"
    tmp="$cache.warm.$$.pdf"
    if gs_watermark "$src" "$tmp" && [ -s "$tmp" ]; then
        mv -f "$tmp" "$cache"
        chown www:www "$cache" 2>/dev/null
        chown www:www "$CACHE/product/$sku" 2>/dev/null
        done_n=$((done_n + 1))
        log "OK  $sku ($size 字节)"
    else
        rm -f "$tmp"; fail_n=$((fail_n + 1)); log "FAIL $sku ($size 字节)"
    fi
done < <(python3 -c "
import json,sys
seen=set()
for ln in open('$TASKS',encoding='utf-8'):
    ln=ln.strip()
    if not ln: continue
    t=json.loads(ln)
    if t.get('type')=='pdf':
        s=t.get('sku','')
        if s and s not in seen:
            seen.add(s); print(s)
" 2>/dev/null)

log "=== 结束 超限总数=$scan_n 新生成=$done_n 已存在=$skip_n 失败=$fail_n"
echo "超限 PDF=$scan_n  新生成=$done_n  已存在=$skip_n  失败=$fail_n  （日志 $LOG）"
