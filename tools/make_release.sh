#!/usr/bin/env bash
# ---------------------------------------------------------------------------
# 生成交接用发布包（在本地开发机执行，不动服务器）
#
# 包含：PHP 源码、前端构建产物（public/backend|merchant|statics）、
#       Nuxt 部署产物（frontend-web-deploy/.output）、vendor、前端源码
# 排除：.env、.git、node_modules、构建中间物、运行时缓存、public/storage 资源、
#       本地调试脚本
#
# 用法：
#   bash tools/make_release.sh                  # 输出到 /d/project
#   OUT=/d/other bash tools/make_release.sh
#
# 若 $OUT/db/*.sql.gz 存在，会一并放进包内 db/ 目录（数据库单独传输时可忽略）。
# ---------------------------------------------------------------------------
set -euo pipefail

SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT=${OUT:-/d/project}
STAMP=$(date +%Y%m%d_%H%M%S)
NAME="connector_shopping_release_${STAMP}"
STAGE=$(mktemp -d)
trap 'rm -rf "$STAGE"' EXIT
mkdir -p "$OUT"

echo "[1/4] 收集文件 -> $STAGE"
tar -cf - -C "$SRC" \
  --exclude='./.git' --exclude='./.zcode' --exclude='./.idea' --exclude='./.vscode' \
  --exclude='./.codeartsdoer' --exclude='./.zcodeignore' --exclude='./.security' \
  --exclude='./.env' --exclude='*/.env' --exclude='*/.env.*' \
  --exclude='./.user.ini' --exclude='*/.user.ini' --exclude='./public/.user.ini' \
  --exclude='./runtime' \
  --exclude='*/node_modules' \
  --exclude='./frontend/web/.output' --exclude='./frontend/web/.nuxt' \
  --exclude='./frontend/admin/dist' --exclude='./frontend/merchant/dist' \
  --exclude='./frontend-web-deploy/.output.bak*' \
  --exclude='./public/storage' \
  --exclude='./public/logs' --exclude='./public/img_cache' --exclude='./public/runtime' \
  --exclude='./public/sitemap' --exclude='./public/qrcode' --exclude='./public/update' \
  --exclude='./public/backend/seed_q.html' \
  --exclude='*.log' --exclude='__pycache__' --exclude='*.pyc' --exclude='*.bak*' \
  --exclude='./public/f1.php' --exclude='./public/1.txt' \
  --exclude='./public/postage_error.txt' \
  --exclude='./public/1688.xls' --exclude='./public/1699.csv' \
  . | tar -xf - -C "$STAGE"

echo "[2/4] 补运行时目录骨架"
for d in runtime public/runtime public/logs public/img_cache public/sitemap public/qrcode public/update \
         public/storage/product public/storage/bom public/storage/watermark_image_cache public/storage/local; do
  mkdir -p "$STAGE/$d"
  : > "$STAGE/$d/.keep"
done

echo "[3/4] 写 VERSION.txt / 附带数据库"
{
  echo "release : $NAME"
  echo "commit  : $(git -C "$SRC" rev-parse --short HEAD)"
  echo "branch  : $(git -C "$SRC" rev-parse --abbrev-ref HEAD)"
  echo "built_at: $(date '+%F %T')"
} > "$STAGE/VERSION.txt"

if ls "$OUT"/db/*.sql.gz >/dev/null 2>&1; then
  mkdir -p "$STAGE/db"
  cp "$OUT"/db/*.sql.gz "$STAGE/db/"
  echo "      已附带数据库: $(ls "$OUT"/db/*.sql.gz | xargs -n1 basename | tr '\n' ' ')"
fi

echo "[4/4] 打包"
PKG="$OUT/${NAME}.tar.gz"
tar -czf "$PKG" -C "$STAGE" .

echo
echo "完成: $PKG ($(du -h "$PKG" | cut -f1))"
echo "条目数: $(tar -tzf "$PKG" | wc -l)"
