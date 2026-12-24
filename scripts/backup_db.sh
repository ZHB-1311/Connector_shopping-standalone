#!/usr/bin/env bash
# backup_db.sh —— 备份 nshop_tp8_v2（docker 容器 mysql8-new）到 /www/wwwroot/backups/connector_shopping/database/
# 用法: [本地·Git Bash] bash scripts/backup_db.sh            # 整库（--single-transaction，不锁表）
#       [本地·Git Bash] bash scripts/backup_db.sh sp_seller  # 指定表（可多个；首跑验证建议先拿小表试）
# 密码取容器自身的 MYSQL_ROOT_PASSWORD 环境变量，任何密码都不落脚本/仓库
set -euo pipefail
SSH_HOST=${SSH_HOST:-ssh_host_required}
WEB_SERVICE=${WEB_SERVICE:-web}

TS=$(date +%Y%m%d_%H%M%S)

ssh "$SSH_HOST" 'bash -s' -- "$TS" "$@" <<'REMOTE'
set -e
TS=$1; shift
DEST=/www/wwwroot/backups/connector_shopping/database
mkdir -p "$DEST"
if [ $# -gt 0 ]; then
  TABLES=$(printf '%s ' "$@")
  NAME="tables_${TS}.sql.gz"
else
  TABLES=""
  NAME="full_${TS}.sql.gz"
fi
echo "==> mysqldump 开始（目标 $DEST/$NAME）..."
# 密码用容器内 env；--single-transaction 保证 InnoDB 一致性且不锁写
docker exec mysql8-new sh -c "exec mysqldump -uroot -p\"\$MYSQL_ROOT_PASSWORD\" --single-transaction --triggers --routines --default-character-set=utf8mb4 nshop_tp8_v2 $TABLES" | gzip > "$DEST/$NAME"
SIZE=$(du -h "$DEST/$NAME" | cut -f1)
# 校验：gzip 完整 + 内容里确实有建表语句（防空/密码错的静默产物）
if gzip -t "$DEST/$NAME" && zcat "$DEST/$NAME" | grep -q 'CREATE TABLE'; then
  echo "备份完成: $DEST/$NAME（$SIZE）"
else
  echo "备份异常（gzip 损坏或内容为空——检查容器 env 是否有 MYSQL_ROOT_PASSWORD）: $DEST/$NAME"
  exit 1
fi
REMOTE
