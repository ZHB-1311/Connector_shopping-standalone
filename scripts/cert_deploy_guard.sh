#!/bin/bash
# cert_deploy_guard.sh：宝塔续期后补部署证书。
# 背景：宝塔 8.2 的 acme_v2.py 续期成功后，用 sub_all_cert 比较签发者字符串决定是否部署；
# Let's Encrypt 在 YR1/YR2 之间轮换时会被误判为「不同品牌」而跳过部署，
# 结果新证书只落在 vhost/letsencrypt/，Apache 仍在用旧证书直到期。
# 本脚本在每日续期任务之后运行：仅当「源证书更晚到期」且「包含站点主域名」时，
# 才把 letsencrypt 下的证书同步到 vhost/cert 并优雅重载 Apache。
# 用法：bash cert_deploy_guard.sh（无参数，可放心重复执行）

set -u

# 需要守护的站点（宝塔里的站点名 = 证书目录名）；域名互换后无需改动
SITES="${CERT_SITES:-}"
# 宝塔的两个证书目录：letsencrypt 是续期落盘处，cert 是站点实际引用处
LE_DIR="/www/server/panel/vhost/letsencrypt"
CERT_DIR="/www/server/panel/vhost/cert"
# 备份与日志目录
BAK_DIR="/www/wwwroot/backups/cert_guard"
TS=$(date +%Y%m%d_%H%M%S)

mkdir -p "$BAK_DIR"
changed=0

# 取证书到期时间的 epoch 秒；解析失败返回 0，避免误部署
cert_end_epoch() {
  local f="$1"
  local d
  d=$(openssl x509 -noout -enddate -in "$f" 2>/dev/null | cut -d= -f2)
  [ -n "$d" ] || { echo 0; return; }
  date -d "$d" +%s 2>/dev/null || echo 0
}

for site in $SITES; do
  src_pem="$LE_DIR/$site/fullchain.pem"
  src_key="$LE_DIR/$site/privkey.pem"
  dst_pem="$CERT_DIR/$site/fullchain.pem"
  dst_key="$CERT_DIR/$site/privkey.pem"

  # 源或目标缺失就跳过，不做任何推断
  [ -s "$src_pem" ] && [ -s "$src_key" ] && [ -s "$dst_pem" ] || continue

  # 源证书必须真的包含该站点主域名，防止把别的订单（比如少域名/错域名）部署上去
  openssl x509 -noout -checkhost "$site" -in "$src_pem" >/dev/null 2>&1 || continue

  src_end=$(cert_end_epoch "$src_pem")
  dst_end=$(cert_end_epoch "$dst_pem")

  # 只有源证书更晚到期才需要同步；相同或更早就什么都不做（幂等）
  if [ "$src_end" -gt "$dst_end" ]; then
    mkdir -p "$BAK_DIR/$site"
    cp -a "$dst_pem" "$BAK_DIR/$site/fullchain.pem.$TS"
    cp -a "$dst_key" "$BAK_DIR/$site/privkey.pem.$TS"
    cp -a "$src_pem" "$dst_pem"
    cp -a "$src_key" "$dst_key"
    chmod 644 "$dst_pem" "$dst_key"
    echo "$(date '+%F %T') deployed site=$site src_end=$src_end dst_end=$dst_end" >> "$BAK_DIR/guard.log"
    changed=1
  fi
done

# 有站点换证才校验并重载；httpd -t 失败则保持原配置不动
if [ "$changed" = 1 ]; then
  if httpd -t >/dev/null 2>&1; then
    httpd -k graceful
    echo "$(date '+%F %T') reloaded httpd" >> "$BAK_DIR/guard.log"
  else
    echo "$(date '+%F %T') WARN httpd -t failed, skip reload" >> "$BAK_DIR/guard.log"
  fi
fi

exit 0
