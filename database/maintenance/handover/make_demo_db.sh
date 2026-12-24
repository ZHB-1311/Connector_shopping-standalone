#!/usr/bin/env bash
# ---------------------------------------------------------------------------
# 生成「脱敏演示库」并导出交接用的 SQL dump + 演示资源清单
#
# 安全边界：
#   * 对线上库 nshop_tp8_v2 只读（mysqldump / SELECT），不执行任何写操作；
#   * 只在 mysql 容器里新建/删除演示库 nshop_tp8_demo（名字白名单校验）；
#   * 商户联系方式、身份证/银行/执照、用户手机/邮箱、支付与短信密钥全部脱敏或清空。
#
# 用法（服务器 root）：
#   bash database/etl/handover/make_demo_db.sh
# 产物：
#   /www/wwwroot/backups/connector_shopping/database/nshop_tp8_demo_<时间戳>.sql.gz
#   /tmp/handover_demo_storage.tar.gz   （演示数据里引用到的 /storage 文件，≤5MB/个，不含 PDF）
# ---------------------------------------------------------------------------
set -euo pipefail

APP_DIR=${APP_DIR:-/www/wwwroot/connector_shopping}
OUT_DIR=${OUT_DIR:-/www/wwwroot/backups/connector_shopping/database}
CONTAINER=${CONTAINER:-mysql8-new}
SRC_DB=${SRC_DB:-nshop_tp8_v2}
DEMO_DB=${DEMO_DB:-nshop_tp8_demo}
HASH_ADMIN=${HASH_ADMIN:-920af0f62e61d2305660fa3abf62b44ca2589124}    # Demo@2026
HASH_MERCHANT=${HASH_MERCHANT:-26b3a9d12621e0fa460a4fdd64de6492b799c5b5} # Demo@2026 + salt=demo
MAX_FILE_MB=${MAX_FILE_MB:-5}
STAMP=$(date +%Y%m%d_%H%M%S)
WORK=$(mktemp -d /tmp/demo_db.XXXXXX)
trap 'rm -rf "$WORK"' EXIT
mkdir -p "$OUT_DIR"

case "$DEMO_DB" in
  nshop_tp8_demo*) ;;
  *) echo "拒绝操作非演示库: $DEMO_DB" >&2; exit 1 ;;
esac
[ "$DEMO_DB" = "$SRC_DB" ] && { echo "演示库不能等于线上库" >&2; exit 1; }

DBPASS=$(grep -iE '^ *PASSWORD' "$APP_DIR/.env" | head -1 | cut -d= -f2- | tr -d ' \r')
DBUSER=$(grep -iE '^ *USERNAME' "$APP_DIR/.env" | head -1 | cut -d= -f2- | tr -d ' \r')

M()    { docker exec -e MYSQL_PWD="$DBPASS" -i "$CONTAINER" mysql -u"$DBUSER" --default-character-set=utf8mb4 "$@"; }
DUMP() { docker exec -e MYSQL_PWD="$DBPASS" -i "$CONTAINER" mysqldump -u"$DBUSER" --default-character-set=utf8mb4 --skip-triggers --set-gtid-purged=OFF "$@"; }

echo "[1/6] 建库并复制表结构（排除历史备份表/中转表）"
M -e "DROP DATABASE IF EXISTS \`$DEMO_DB\`; CREATE DATABASE \`$DEMO_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;"
TABLES=$(M -N -e "SELECT table_name FROM information_schema.tables
  WHERE table_schema='$SRC_DB'
    AND table_name NOT LIKE '%_bak_%'
    AND table_name NOT LIKE 'bak%'
    AND table_name NOT IN ('sp_rule_hq_stage')
  ORDER BY table_name")
# shellcheck disable=SC2086
DUMP --no-data "$SRC_DB" $TABLES > "$WORK/schema.sql"
M "$DEMO_DB" < "$WORK/schema.sql"
echo "      tables=$(echo "$TABLES" | wc -l)"

echo "[2/6] 复制基础数据（菜单/设置/分类/品牌/规格/商户/地区/内容）"
BASE_TABLES="sp_admin_node sp_sys_setting sp_goods_cate sp_goods_brands
sp_goods_rule_tpl sp_goods_rule_item sp_goods_rule_option
sp_seller sp_seller_user sp_seller_node sp_seller_type sp_seller_role
sp_set_city sp_set_express sp_shipping_templates
sp_article sp_article_cate sp_journal sp_journal_cate sp_announcement
sp_website_block sp_user_group sp_partner sp_hot_search
sp_integral_activity sp_integral_sign sp_user_agreement sp_clearance
sp_com_images sp_com_images_cate sp_cate_source_map sp_plugins"
for t in $BASE_TABLES; do
  M -e "INSERT INTO \`$DEMO_DB\`.\`$t\` SELECT * FROM \`$SRC_DB\`.\`$t\`"
done

echo "[3/6] 挑选演示商品（连接器/端子/按键开关三大树，每子类 2 个）"
# sp_goods 有 STORED GENERATED / INVISIBLE 列（composite_score/search_text/search_norm），不能写，需显式列名
GOODS_NAMES=$(M -N -e "SET SESSION group_concat_max_len=1000000;
  SELECT GROUP_CONCAT(CONCAT('\`', column_name, '\`') ORDER BY ordinal_position)
  FROM information_schema.columns WHERE table_schema='$SRC_DB' AND table_name='sp_goods'
    AND extra NOT LIKE '%GENERATED%' AND extra NOT LIKE '%INVISIBLE%'")
GOODS_COLS=$(M -N -e "SET SESSION group_concat_max_len=1000000;
  SELECT GROUP_CONCAT(CONCAT('g.\`', column_name, '\`') ORDER BY ordinal_position)
  FROM information_schema.columns WHERE table_schema='$SRC_DB' AND table_name='sp_goods'
    AND extra NOT LIKE '%GENERATED%' AND extra NOT LIKE '%INVISIBLE%'")
[ -n "$GOODS_NAMES" ] || { echo "读取 sp_goods 列名失败" >&2; exit 1; }
cat > "$WORK/demo_goods.sql" <<'SQL'
CREATE TABLE `__DEMO__`.`_demo_goods_ids` (`id` int NOT NULL PRIMARY KEY);
INSERT INTO `__DEMO__`.`_demo_goods_ids`
SELECT t.id FROM (
  SELECT g.id, ROW_NUMBER() OVER (PARTITION BY g.cate_id ORDER BY g.id) rn
  FROM `__SRC__`.`sp_goods` g
  JOIN `__SRC__`.`sp_goods_cate` c ON c.id = g.cate_id
  WHERE g.is_del = 2 AND g.status = 2 AND c.pid IN (409, 390, 370)
) t WHERE t.rn <= 2;
INSERT INTO `__DEMO__`.`sp_goods` (__GOODS_NAMES__)
SELECT __GOODS_COLS__ FROM `__SRC__`.`sp_goods` g
JOIN `__DEMO__`.`_demo_goods_ids` d ON d.id = g.id;
INSERT INTO `__DEMO__`.`sp_goods_rule_selected`
SELECT r.* FROM `__SRC__`.`sp_goods_rule_selected` r
JOIN `__DEMO__`.`_demo_goods_ids` d ON d.id = r.goods_id;
SQL
sed -e "s/__SRC__/$SRC_DB/g" -e "s/__DEMO__/$DEMO_DB/g" \
    -e "s/__GOODS_NAMES__/$GOODS_NAMES/g" -e "s/__GOODS_COLS__/$GOODS_COLS/g" \
    "$WORK/demo_goods.sql" | M

echo "[4/6] 脱敏（商户/用户/支付/短信/微信/联系方式）+ 演示账号"
cat > "$WORK/sanitize.sql" <<'SQL'
-- 商户：联系方式、身份证、银行、执照、图片全部清空或替换
UPDATE `__DEMO__`.`sp_seller` SET
  `name`   = CONCAT('演示商户', LPAD(`id`, 3, '0')),
  `fname`  = CONCAT('演示商户', LPAD(`id`, 3, '0')),
  `name1`  = '',
  `code`   = CONCAT('DEMO', LPAD(`id`, 3, '0')),
  `contacts` = '演示联系人', `contacts1` = '',
  `phone` = '00000000000', `phone1` = '',
  `tel` = '', `fax` = '', `qq` = '', `web` = '',
  `email` = 'demo@example.com',
  `address` = '演示地址',
  `desc` = '演示商户简介',
  `shop_logo` = '', `shop_pic` = '', `spics` = '', `honor` = '',
  `id_card_no` = '', `id_card_front` = '', `id_card_back` = '', `business_pic` = '',
  `bank_name` = '', `bank_no` = '', `bank_sub_name` = '',
  `poser_lianxi1` = '00000000000', `poser_lianxi2` = '',
  `poser_wechat1` = '', `poser_wechat2` = '', `poser_shop` = '',
  `poser_shopname` = '演示商户', `poser_address` = '演示地址',
  `poser_email` = 'demo@example.com', `poser_tel` = '', `poser_fax` = '', `poser_auth` = '';

-- 商户后台账号：只保留 1 个，密码统一 Demo@2026（salt=demo）
DELETE FROM `__DEMO__`.`sp_seller_user` WHERE `seller_id` <> 1;
UPDATE `__DEMO__`.`sp_seller_user` SET
  `account` = 'demo', `code` = 'DEMO001', `nickname` = '演示商户',
  `password` = '__HASH_M__', `salt` = 'demo',
  `last_login_ip` = '', `last_login_agent` = '';

-- 前台用户：全部清掉，只留 1 个管理员 + 1 个买家（密码 Demo@2026）
DELETE FROM `__DEMO__`.`sp_user`;
INSERT INTO `__DEMO__`.`sp_user`
  (`code`,`group_id`,`nickname`,`username`,`email`,`password`,`phone`,`status`,`register_time`,`create_time`,`update_time`)
VALUES
  ('DEMOADMIN', 1, '演示管理员', 'demo',  'demo@example.com',  '__HASH_A__', '13800000000', 1, NOW(), NOW(), NOW()),
  ('DEMOBUYER', 4, '演示买家',   'buyer', 'buyer@example.com', '__HASH_A__', '13900000000', 1, NOW(), NOW(), NOW());

-- 系统设置：密钥/支付/短信全部清空，站点信息换成演示值
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '' WHERE `type` = 'alipay';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = ''
  WHERE `type` = 'sms' AND `key` IN ('access_key_id','access_key_secret','tencent_secret_id','tencent_secret_key','tencent_sms_app_id');
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '演示商城' WHERE `type` = 'sms' AND `key` = 'sign_name';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = ''
  WHERE `type` = 'wechat_pay' AND `key` IN ('wechat_pay_mchid','wechat_pay_key','wechat_pay_cert','wechat_pay_pem','wechat_pay_app_id','wechat_pay_appId');
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '2' WHERE `type` = 'wechat_pay' AND `key` = 'wechat_pay_open';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = ''
  WHERE `type` = 'wechat' AND `key` IN ('wechat_appid','wechat_app_secret','wechat_token');
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = ''
  WHERE `type` = 'express' AND `key` IN ('app_key','app_secret','app_code');
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = ''
  WHERE `type` IN ('store_oss','store_qiniu','store_tencent');
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '演示商城'
  WHERE `type` = 'base' AND `key` IN ('website_title','website_key');
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '演示环境（本地）'
  WHERE `type` = 'base' AND `key` = 'website_desc';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = 'http://localhost:8080'
  WHERE `type` = 'base' AND `key` = 'website_url';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = 'http://localhost:8080'
  WHERE `type` = 'base' AND `key` = 'h5_domain';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = ''
  WHERE `type` = 'base' AND `key` IN ('icp_no','police_no','census_code');
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '0000-00000000'
  WHERE `type` = 'base' AND `key` = 'tel';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = 'demo@example.com'
  WHERE `type` = 'base' AND `key` = 'email';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '演示地址'
  WHERE `type` = 'base' AND `key` = 'address';

-- 海报/退货地址里的联系方式
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '00000000000'
  WHERE `type` = 'poster' AND `key` IN ('poser_lianxi1','poser_lianxi2','poser_tel','poser_fax');
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = 'demo@example.com'
  WHERE `type` = 'poster' AND `key` = 'poser_email';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = ''
  WHERE `type` = 'poster' AND `key` IN ('poser_wechat1','poser_wechat2','poser_shop','poser_auth');
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '演示地址'
  WHERE `type` = 'poster' AND `key` = 'poser_address';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '演示商城'
  WHERE `type` = 'poster' AND `key` = 'poser_shopname';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '演示用户'
  WHERE `type` = 'shop_refund' AND `key` = 'receive_user';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '00000000000'
  WHERE `type` = 'shop_refund' AND `key` = 'receive_phone';
UPDATE `__DEMO__`.`sp_sys_setting` SET `value` = '演示地址'
  WHERE `type` = 'shop_refund' AND `key` = 'receive_address';

-- 演示商品：datasheet / 2D / 3D / SGS / 承认书 / 视频不在交付范围，清空避免死链
UPDATE `__DEMO__`.`sp_goods` SET
  `epdf` = '', `ppdf` = '', `img2d` = '', `img3d` = '', `img3dlist` = '[]',
  `sgsimg` = '', `comimg` = '', `video_src` = '', `media` = NULL
WHERE `id` IN (SELECT `id` FROM `__DEMO__`.`_demo_goods_ids`);
SQL
sed -e "s/__DEMO__/$DEMO_DB/g" -e "s/__HASH_A__/$HASH_ADMIN/g" -e "s/__HASH_M__/$HASH_MERCHANT/g" \
    "$WORK/sanitize.sql" | M

echo "[5/6] 导出 dump"
OUT_SQL="$OUT_DIR/nshop_tp8_demo_${STAMP}.sql.gz"
DUMP --single-transaction --quick --databases "$DEMO_DB" \
     --ignore-table="$DEMO_DB._demo_goods_ids" > "$WORK/demo.sql"
gzip -c "$WORK/demo.sql" > "$OUT_SQL"

echo "[6/6] 收集演示数据引用到的 /storage 文件（≤${MAX_FILE_MB}MB，不含 PDF）"
python3 - "$WORK/demo.sql" "$WORK/refs.txt" <<'PY'
import re, sys, urllib.parse
src, out = sys.argv[1], sys.argv[2]
data = open(src, 'r', encoding='utf-8', errors='ignore').read()
paths = set()
for m in re.finditer(r'"(/storage/[^"]+)"', data):
    paths.add(urllib.parse.unquote(m.group(1)))
for m in re.finditer(r"'(/storage/[^']+)'", data):
    paths.add(urllib.parse.unquote(m.group(1)))
clean = set()
for p in paths:
    p = p.strip().rstrip('.,;')
    if not p.startswith('/storage/'):
        continue
    low = p.lower()
    if low.endswith(('.pdf', '.zip', '.rar', '.7z', '.dwg', '.dxf', '.igs', '.iges', '.stp', '.step')):
        continue
    clean.add(p)
open(out, 'w', encoding='utf-8').write('\n'.join(sorted(clean)) + '\n')
print(f"      refs={len(clean)}")
PY

: > "$WORK/tar_list.txt"
WEB_ROOT="$APP_DIR/public"
while IFS= read -r p; do
  rel="${p#/}"
  f="$WEB_ROOT/$rel"
  [ -f "$f" ] || continue
  sz=$(stat -c %s "$f")
  [ "$sz" -gt $((MAX_FILE_MB * 1024 * 1024)) ] && continue
  echo "$rel" >> "$WORK/tar_list.txt"
done < "$WORK/refs.txt"
echo "      files=$(wc -l < "$WORK/tar_list.txt")"
tar -czf /tmp/handover_demo_storage.tar.gz -C "$WEB_ROOT" --files-from="$WORK/tar_list.txt"

echo
echo "完成："
ls -lh "$OUT_SQL" /tmp/handover_demo_storage.tar.gz
echo "演示库统计："
M -N -e "SELECT 'goods', COUNT(*) FROM \`$DEMO_DB\`.sp_goods
  UNION ALL SELECT 'rule_selected', COUNT(*) FROM \`$DEMO_DB\`.sp_goods_rule_selected
  UNION ALL SELECT 'sellers', COUNT(*) FROM \`$DEMO_DB\`.sp_seller
  UNION ALL SELECT 'users', COUNT(*) FROM \`$DEMO_DB\`.sp_user
  UNION ALL SELECT 'settings', COUNT(*) FROM \`$DEMO_DB\`.sp_sys_setting"
echo
echo "临时库 \`$DEMO_DB\` 已保留，确认 dump 无误后执行："
echo "  docker exec -e MYSQL_PWD=*** $CONTAINER mysql -u$DBUSER -e 'DROP DATABASE \`$DEMO_DB\`'"
