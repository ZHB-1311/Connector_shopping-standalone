#!/usr/bin/env bash
# ---------------------------------------------------------------------------
# 导出「全量数据库」供交接使用（只读线上库）
#
# 与 make_demo_db.sh 的区别：不做任何脱敏、不裁剪数据，导出线上库的全部真实数据。
# 仅排除三类与业务无关的表：
#   * 历史备份表（名字含 _bak_ 或以 bak 开头，如 sp_goods_rsku_bak_20261026）
#   * ETL 中转表 sp_rule_hq_stage
#
# 用法（服务器 root）：
#   bash database/etl/handover/export_full_db.sh
# 产物：
#   /www/wwwroot/backups/connector_shopping/database/full_nshop_tp8_v2_<时间戳>.sql.gz
#
# ⚠ 产物含真实用户手机号/地址/订单、商户资料，以及 sp_sys_setting 里的
#   支付/短信/微信密钥。交付前请确认接收方可信；必要时先在后台更换这些密钥。
# ---------------------------------------------------------------------------
set -euo pipefail

APP_DIR=${APP_DIR:-/www/wwwroot/connector_shopping}
OUT_DIR=${OUT_DIR:-/www/wwwroot/backups/connector_shopping/database}
CONTAINER=${CONTAINER:-mysql8-new}
SRC_DB=${SRC_DB:-nshop_tp8_v2}
STAMP=$(date +%Y%m%d_%H%M%S)
WORK=$(mktemp -d /tmp/full_db.XXXXXX)
trap 'rm -rf "$WORK"' EXIT
mkdir -p "$OUT_DIR"
OUT="$OUT_DIR/full_${SRC_DB}_${STAMP}.sql.gz"

DBPASS=$(grep -iE '^ *PASSWORD' "$APP_DIR/.env" | head -1 | cut -d= -f2- | tr -d ' \r')
DBUSER=$(grep -iE '^ *USERNAME' "$APP_DIR/.env" | head -1 | cut -d= -f2- | tr -d ' \r')
M() { docker exec -e MYSQL_PWD="$DBPASS" -i "$CONTAINER" mysql -u"$DBUSER" --default-character-set=utf8mb4 "$@"; }

echo "[1/3] 取表清单（排除历史备份表与 ETL 中转表）"
TABLES=$(M -N -e "SELECT table_name FROM information_schema.tables
  WHERE table_schema='$SRC_DB'
    AND table_name NOT LIKE '%_bak_%'
    AND table_name NOT LIKE 'bak%'
    AND table_name NOT IN ('sp_rule_hq_stage')
  ORDER BY table_name")
COUNT=$(echo "$TABLES" | wc -l)
echo "      tables=$COUNT"

echo "[2/3] mysqldump 全量导出"
# 注意：不能用 --databases 参数（它后面只能跟库名）。改为导出表清单，
# 再手工补 CREATE DATABASE / USE，效果等价且能排除个别表。
# shellcheck disable=SC2086
docker exec -e MYSQL_PWD="$DBPASS" -i "$CONTAINER" mysqldump -u"$DBUSER" \
  --default-character-set=utf8mb4 --single-transaction --quick \
  --skip-triggers --set-gtid-purged=OFF --no-tablespaces \
  "$SRC_DB" $TABLES > "$WORK/dump.sql"

{
  echo "SET NAMES utf8mb4;"
  echo "SET FOREIGN_KEY_CHECKS=0;"
  echo "CREATE DATABASE IF NOT EXISTS \`$SRC_DB\` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;"
  echo "USE \`$SRC_DB\`;"
  cat "$WORK/dump.sql"
} | gzip -c > "$OUT"

echo "[3/3] 校验"
gzip -t "$OUT"
GZ_CREATES=$(gzip -dc "$OUT" | grep -c '^CREATE TABLE' || true)
SIZE=$(du -h "$OUT" | cut -f1)
echo "      file=$OUT"
echo "      size=$SIZE"
echo "      create_table_in_dump=$GZ_CREATES (期望 $COUNT)"
[ "$GZ_CREATES" -eq "$COUNT" ] || { echo "表数量不一致，请检查" >&2; exit 1; }
echo "OK"
