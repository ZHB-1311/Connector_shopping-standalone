#!/usr/bin/env bash
# deploy_web.sh —— 构建 Nuxt 前台并部署到服务器 frontend-web-deploy/.output，重启 web 服务后自动冒烟
# 用法: [本地·Git Bash] bash scripts/deploy_web.sh [--no-build]   （--no-build 跳过构建，直接部署现有 .output）
set -euo pipefail
SSH_HOST=${SSH_HOST:-ssh_host_required}
WEB_SERVICE=${WEB_SERVICE:-web}
cd "$(dirname "$0")/.."

NOBUILD=0; [ "${1:-}" = "--no-build" ] && NOBUILD=1
PKG=/tmp/web_output_$(date +%Y%m%d_%H%M%S).tar.gz

if [ "$NOBUILD" = 0 ]; then
  echo "==> [1/6] 本地构建 frontend/web（需几分钟）"
  (cd frontend/web && npm.cmd run build)
fi
[ -d frontend/web/.output ] || { echo "frontend/web/.output 不存在，先构建"; exit 1; }

echo "==> [2/6] 打包 .output"
tar -czf "$PKG" -C frontend/web/.output .

echo "==> [3/6] 上传（$(du -h "$PKG" | cut -f1)）"
scp -q "$PKG" "$SSH_HOST:/tmp/"

echo "==> [4/6] 服务器：备份旧产物 → 换目录 → chown → 重启 web 服务"
ssh "$SSH_HOST" 'bash -s' -- "$(basename "$PKG")" <<'REMOTE'
set -e
PKG=/tmp/$1
DEPLOY=/www/wwwroot/connector_shopping/frontend-web-deploy
BAKD=/www/wwwroot/backups/frontend_web
mkdir -p "$BAKD"
tar -czf "$BAKD/output_before_$(date +%Y%m%d_%H%M%S).tar.gz" -C "$DEPLOY" .output
cd "$DEPLOY"
rm -rf .output.old
mv .output .output.old
mkdir .output
tar -xzf "$PKG" -C .output
# Windows 打包会带 197108 之类无效属主，统一交给 root（由 web 服务统一启动）
chown -R root:root .output
rm -f "$PKG"
systemctl restart "$WEB_SERVICE"
sleep 2
echo "服务状态: $(systemctl is-active "$WEB_SERVICE")"
echo "回滚: cd $DEPLOY && rm -rf .output && mv .output.old .output && systemctl restart "$WEB_SERVICE""
REMOTE

echo "==> [5/6] 冒烟"
sleep 3
bash scripts/smoke.sh

echo "==> [6/6] 部署完成"
