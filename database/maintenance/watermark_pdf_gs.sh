#!/bin/bash
# 补做 PDF 水印（root 定时任务）：ghostscript 修复 + PHP 盖 fr_watermark.png
#
# 背景：本站的 php-fpm 禁用了 exec 等进程函数、open_basedir 也不含 /usr/bin，
# PHP 无法调用 ghostscript；而免费版 FPDI 读不了约 1/3 的存量 PDF（压缩交叉引用表/加密/xref
# 损坏）。运行时策略是「FPDI 失败 → 把原文件复制进 watermark_image_cache（等于打上"待补"标记）」
# 让用户先拿到文件；本脚本再把缓存里这些「与原文件逐字节相同」的 PDF 处理成水印版并覆盖。
#
# 处理方式（与运行时同一张水印图，不再画字）：
#   1) ghostscript -sDEVICE=pdfwrite 把源 PDF 无损重写一遍（修好压缩 xref/损坏结构，FPDI 才能解析）
#   2) 调 PHP CLI 脚本 stamp_pdf.php 用 FPDI+TCPDF 把 database/etl/watermark/fr_watermark.png 叠上去
#
# 幂等：产出必然与源文件逐字节不同，下次运行自动跳过。
# 手工执行：bash watermark_pdf_gs.sh [每次最大处理数，默认 40]
set -u

ROOT=/www/wwwroot/connector_shopping
STORAGE="$ROOT/public/storage"
CACHE="$STORAGE/watermark_image_cache"
GS=/usr/bin/gs
LOCK=/tmp/watermark_pdf_gs.lock
LOG="$ROOT/runtime/watermark_pdf_gs.log"
MAX="${1:-40}"

# 水印改为「叠旧站水印图」：图片在 database/etl/watermark/fr_watermark.png，
# 由 PHP CLI 用 FPDI+TCPDF 盖上（与站点运行时同一套代码/同一张图）。
PHP=/www/server/php/82/bin/php
STAMP="$ROOT/database/etl/watermark/stamp_pdf.php"

[ -x "$GS" ] || exit 0
[ -d "$CACHE" ] || exit 0
mkdir -p "$ROOT/runtime"

# 防重叠
exec 9>"$LOCK"
flock -n 9 || exit 0

log() { echo "[$(date '+%F %T')] $*" >> "$LOG"; }

# 日志防爆：gs 的 openjpeg 警告会直接写进日志，曾把文件灌到 709MB。
# 超过 20MB 就原地清空（保留 inode，正在写日志的进程不会丢句柄）
if [ -f "$LOG" ] && [ "$(stat -c %s "$LOG" 2>/dev/null || echo 0)" -gt 20971520 ]; then
  : > "$LOG"
fi

# GS_TIMEOUT：单次 gs 调用超时秒数（原为 180s）；超时会被 SIGTERM 杀掉，gs 来不及删自己的临时文件
GS_TIMEOUT="${GS_TIMEOUT:-60}"

# gs 的中间临时文件默认落在 /tmp（根分区只有 50G，曾被 gs_* 撑爆导致 MySQL 无法建临时表 → 分类页 500）。
# 这里把 TMPDIR 指到 runtime 下的独立目录（同一 /www 大分区，493G 可用），并每次运行前清掉超 30 分钟的残留。
GS_TMP="$ROOT/runtime/gs_tmp"
mkdir -p "$GS_TMP"
find "$GS_TMP" -maxdepth 1 -name 'gs_*' -mmin +30 -delete 2>/dev/null
export TMPDIR="$GS_TMP"

# 根分区剩余不足 500MB 时直接退出本轮，避免再次把系统盘写满
FREE_KB=$(df -Pk / | awk 'NR==2{print $4}')
if [ "${FREE_KB:-0}" -lt 512000 ]; then
    log "根分区可用不足 500MB（${FREE_KB}KB），跳过本轮"
    exit 0
fi

# gs_watermark：把 <源 PDF> 打成水印版写到 <输出>，失败时自动「先修复再打水印」
# 为什么需要两遍：部分 PDF 自身 q/Q 不平衡（gs 警告 "unbalanced q/Q operators"），
# 直接注入 BeginPage 水印会崩在 /invalidaccess in --.beginpage--；
# 先用同一套 pdfwrite 无损重写一遍把 q/Q 配平，第二遍就能正常打水印（实测 PJ-307C 两遍法 OK）
gs_watermark() {
    local src="$1" out="$2"
    local fix="$out.fix.$$.pdf"

    # 第一步：ghostscript 无损重写，修好压缩 xref / 轻微损坏（否则免费版 FPDI 解析不了）
    timeout "$GS_TIMEOUT" "$GS" -q -dNOPAUSE -dBATCH -dSAFER -sDEVICE=pdfwrite         -sOutputFile="$fix" -f "$src" >>"$LOG" 2>&1
    if [ ! -s "$fix" ]; then
        rm -f "$fix"
        return 1
    fi

    # 第二步：PHP CLI 盖上 fr_watermark.png（与运行时同一张水印图）
    if timeout "$GS_TIMEOUT" "$PHP" "$STAMP" "$fix" "$out" >>"$LOG" 2>&1 && [ -s "$out" ]; then
        rm -f "$fix"
        return 0
    fi

    rm -f "$fix"
    return 1
}

candidates=0; updated=0; failed=0
while IFS= read -r -d '' cache; do
    [ "$updated" -ge "$MAX" ] && break
    rel="${cache#$CACHE/}"
    src="$STORAGE/$rel"
    if [ ! -f "$src" ]; then
        # 缓存 PDF 名为 <name>_watermark.pdf（与源目录里的原 PDF 区分），反推原图：
        # product/303254/datasheet_watermark.pdf -> product/303254/datasheet.pdf
        case "$rel" in
            */*) d="${rel%/*}"; b="${rel##*/}" ;;
            *)   d="";          b="$rel" ;;
        esac
        stem="${b%.*}"
        ext="${b##*.}"
        case "$stem" in
            *_watermark)
                cand="${stem%_watermark}.$ext"
                if [ -n "$d" ]; then cand="$d/$cand"; fi
                if [ -f "$STORAGE/$cand" ]; then src="$STORAGE/$cand"; fi
                ;;
        esac
    fi
    [ -f "$src" ] || continue
    # 只处理「缓存与原文件完全相同」的（= FPDI 失败后的回退副本）
    cmp -s "$src" "$cache" || continue
    candidates=$((candidates + 1))

    tmp="$cache.gs.$$.pdf"
    if gs_watermark "$src" "$tmp"; then
        if [ -s "$tmp" ]; then
            mv -f "$tmp" "$cache"
            chown www:www "$cache" 2>/dev/null
            updated=$((updated + 1))
        else
            rm -f "$tmp"; failed=$((failed + 1)); log "gs 产出为空: $rel"
        fi
    else
        rm -f "$tmp"; failed=$((failed + 1)); log "gs 失败: $rel"
    fi
done < <(find "$CACHE" -type f -iname '*.pdf' -print0 2>/dev/null)

[ "$candidates" -gt 0 ] && log "candidates=$candidates updated=$updated failed=$failed"
exit 0
