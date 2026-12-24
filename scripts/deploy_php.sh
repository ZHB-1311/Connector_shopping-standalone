#!/usr/bin/env bash
# deploy_php.sh —— 同步 PHP 文件到服务器并清 opcache（安全顺序：上传 /tmp → 服务器 php -l 全过 → 备份原件 → 落位 → kill -USR2）
# 用法: [本地·Git Bash] bash scripts/deploy_php.sh [--dry] <文件...>   （相对仓库根，如 app/common.php）
#       --dry 只打印将执行的动作，不碰服务器
set -euo pipefail
SSH_HOST=${SSH_HOST:-ssh_host_required}
WEB_SERVICE=${WEB_SERVICE:-web}
cd "$(dirname "$0")/.."

DRY=0; FILES=()
for a in "$@"; do
  case "$a" in
    --dry) DRY=1 ;;
    -h|--help) grep '^#' "$0" | sed 's/^#\ \?//'; exit 0 ;;
    *) FILES+=("$a") ;;
  esac
done
[ ${#FILES[@]} -gt 0 ] || { echo "用法: bash scripts/deploy_php.sh [--dry] <文件...>"; exit 1; }
for f in "${FILES[@]}"; do [ -f "$f" ] || { echo "本地不存在: $f"; exit 1; }; done

ROOT=/www/wwwroot/connector_shopping
STAGE=/tmp/php_deploy_$(date +%Y%m%d_%H%M%S)

echo "==> [1/4] 上传到服务器临时目录 $STAGE（此时尚不影响线上）"
if [ "$DRY" = 1 ]; then
  printf '    （dry）将上传 %d 个文件: %s\n' "${#FILES[@]}" "${FILES[*]}"
else
  ssh "$SSH_HOST" "mkdir -p $STAGE"
  for f in "${FILES[@]}"; do
    # 拍平相对路径作为临时文件名，避免在 /tmp 里重建目录树
    scp -q "$f" "$SSH_HOST:$STAGE/$(echo "$f" | tr '/' '_')"
  done
fi

echo "==> [2/4] 服务器 php -l 语法校验（PHP 8.2，任一失败立即中止）"
if [ "$DRY" = 1 ]; then
  printf '    （dry）将校验: %s\n' "${FILES[*]}"
else
  ssh "$SSH_HOST" 'bash -s' -- "$STAGE" "${FILES[@]}" <<'REMOTE'
set -e
STAGE=$1; shift
PHP=/www/server/php/82/bin/php
for f in "$@"; do
  flat="$STAGE/$(echo "$f" | tr '/' '_')"
  "$PHP" -l "$flat" || { echo "语法校验失败: $f"; exit 1; }
done
echo "语法校验全部通过"
REMOTE
fi

echo "==> [3/4] 备份线上原件 → 落位"
if [ "$DRY" = 1 ]; then
  printf '    （dry）将备份到 /www/wwwroot/backups/php_before_<ts>/ 并覆盖:\n'; printf '      %s\n' "${FILES[@]}"
else
  ssh "$SSH_HOST" 'bash -s' -- "$STAGE" "${FILES[@]}" <<'REMOTE'
set -e
STAGE=$1; shift
ROOT=/www/wwwroot/connector_shopping
TS=$(date +%Y%m%d_%H%M%S)
BAK=/www/wwwroot/backups/php_before_$TS
mkdir -p "$BAK"
for f in "$@"; do
  flat="$STAGE/$(echo "$f" | tr '/' '_')"
  if [ -f "$ROOT/$f" ]; then
    mkdir -p "$BAK/$(dirname "$f")"
    cp -p "$ROOT/$f" "$BAK/$f"
    echo "已备份: $f"
  else
    echo "线上无此文件（新文件，无需备份）: $f"
  fi
  mkdir -p "$ROOT/$(dirname "$f")"
  cp -p "$flat" "$ROOT/$f"
  chown www:www "$ROOT/$f"
  echo "已落位: $f"
done
rm -rf "$STAGE"
echo "$BAK" > /tmp/php_deploy_last_backup
echo "备份目录: $BAK"
REMOTE
fi

echo "==> [4/4] 清 opcache（php-fpm 8.2 master kill -USR2）"
if [ "$DRY" = 1 ]; then
  echo "    （dry）将执行 kill -USR2"
else
  ssh "$SSH_HOST" 'bash -s' <<'REMOTE'
PID=$(ps -eo pid,cmd | grep "php-fpm: master process (/www/server/php/82" | grep -v grep | awk "{print \$1}")
if [ -z "$PID" ]; then echo "未找到 php-fpm 8.2 master"; exit 1; fi
kill -USR2 $PID
echo "已向 php-fpm 8.2 master (pid=$PID) 发送 USR2（优雅重载，无停机）"
REMOTE
fi

if [ "$DRY" = 1 ]; then
  echo "==> dry 结束（未做任何改动）"
else
  echo "==> 完成。回滚：覆盖 /tmp/php_deploy_last_backup 记录的目录内容回对应路径，再手动 kill -USR2"
fi
