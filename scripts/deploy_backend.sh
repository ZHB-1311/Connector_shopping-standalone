#!/usr/bin/env bash
# deploy_backend.sh —— 构建 frontend/admin 并部署 public/backend（index.html 最后落位实现无缝切换；历史 chunk 从不删除）
# 用法: [本地·Git Bash] bash scripts/deploy_backend.sh [--no-build]
set -euo pipefail
SSH_HOST=${SSH_HOST:-ssh_host_required}
WEB_SERVICE=${WEB_SERVICE:-web}
cd "$(dirname "$0")/.."

NOBUILD=0; [ "${1:-}" = "--no-build" ] && NOBUILD=1
TS=$(date +%Y%m%d_%H%M%S)

if [ "$NOBUILD" = 0 ]; then
  echo "==> [1/6] 本地构建 frontend/admin"
  (cd frontend/admin && npm.cmd run build)
fi
[ -f frontend/admin/dist/index.html ] || { echo "frontend/admin/dist/index.html 不存在，先构建"; exit 1; }

echo "==> [2/6] 用 dist 覆盖 public/backend（合并式 cp，不删历史 chunk）"
cp -r frontend/admin/dist/. public/backend/

echo "==> [3/6] 打包并上传（index.html 单独传，保证最后落位）"
PKG=/tmp/backend_noindex_$TS.tar.gz
tar -czf "$PKG" -C public/backend --exclude=index.html .
scp -q "$PKG" "$SSH_HOST:/tmp/"
scp -q public/backend/index.html "$SSH_HOST:/tmp/backend_index_$TS.html"

echo "==> [4/6] 服务器：备份旧 index.html（chunk 都在，index.html 就是切换开关）→ 解压 → index.html 最后落位"
ssh "$SSH_HOST" 'bash -s' -- "backend_noindex_$TS.tar.gz" "backend_index_$TS.html" <<'REMOTE'
set -e
DEST=/www/wwwroot/connector_shopping/public/backend
BAK=/www/wwwroot/backups/connector_shopping/backend_static
mkdir -p "$BAK"
cp -p "$DEST/index.html" "$BAK/index_before_$(date +%Y%m%d_%H%M%S).html"
cd "$DEST"
tar -xzf /tmp/$1
mv /tmp/$2 index.html
chown -R www:www "$DEST"
rm -f /tmp/$1 /tmp/$2
echo "已落位，入口指向新 chunk"
echo "回滚: 用 $BAK 里最新一个 index_before_*.html 覆盖 $DEST/index.html（旧 chunk 未删，直接可回）"
REMOTE

echo "==> [5/6] 构建产物入库（惯例 git add -f -u：只暂存已跟踪文件，入口 js/index-*.js 一直不跟踪）"
git add -f -u public/backend && echo "已暂存 public/backend 的跟踪文件变化，记得与本次源码改动一起 commit"

echo "==> [6/6] 完成 —— 提醒运营强刷后台（入口 chunk 名已变）"
