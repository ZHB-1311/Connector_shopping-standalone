#!/usr/bin/env bash
# smoke.sh —— 部署后冒烟：反爬三步（docs/topics/anti-scrape-token.md）+ /backend/ 探活；只读、可随时跑
# 用法: [本地·Git Bash] bash scripts/smoke.sh [http://127.0.0.1:8000]
set -u
BASE="${1:-${SMOKE_BASE:-http://127.0.0.1:8000}}"
H=/tmp/smoke_headers.txt
HTML=/tmp/smoke_home.html
PASS=0; FAIL=0

say() { echo ""; echo "== $1 =="; }

say "① 无 token 请求 /api/home/index —— 预期返回 403（反爬还活着）"
R1=$(curl -s "$BASE/api/home/index" | head -c 200)
echo "  $R1"
case "$R1" in
  *'"code":403'*) echo "  ✓ 通过"; PASS=$((PASS+1));;
  *) echo "  ✗ 异常：无 token 没被 403 挡住（反爬失效或接口形态变了）"; FAIL=$((FAIL+1));;
esac

say "② 用首页签发的 cookie token 请求 /api/home/index —— 预期 HTTP 200"
curl -s -D "$H" -o /dev/null "$BASE/"
TK=$(grep -o 'web_api_tk=[^;]*' "$H" | head -1 | cut -d= -f2)
if [ -z "${TK:-}" ]; then
  echo "  ✗ 首页响应里没有 web_api_tk cookie（Nuxt 中间件没签？）"; FAIL=$((FAIL+1))
else
  CODE=$(curl -s -o /dev/null -w '%{http_code}' -H "x-csrf-token: $TK" "$BASE/api/home/index")
  echo "  HTTP $CODE"
  case "$CODE" in
    200) echo "  ✓ 通过"; PASS=$((PASS+1));;
    *) echo "  ✗ 带 token 仍非 200（坑 1/2：.env 密钥位置或 runtimeConfig 声明，见 anti-scrape-token.md）"; FAIL=$((FAIL+1));;
  esac
fi

say "③ 首页 SSR —— 预期 __NUXT_DATA__ payload 里没有 403 且 hot-card > 0"
curl -s "$BASE/" -o "$HTML"
NUXT=$(grep -o '__NUXT_DATA__.\{0,200\}' "$HTML" | head -1)
echo "  ${NUXT:0:160}"
case "$NUXT" in
  *403*) echo "  ✗ SSR payload 出现 403（坑 3：SSR token 没带或没走 'ssr' 标记）"; FAIL=$((FAIL+1));;
  "")    echo "  ✗ 没抓到 __NUXT_DATA__（页面可能渲染失败）"; FAIL=$((FAIL+1));;
  *)     echo "  ✓ payload 未见 403"; PASS=$((PASS+1));;
esac
HC=$(grep -o 'class="hot-card"' "$HTML" | wc -l)
echo "  hot-card 数量: $HC"
if [ "${HC:-0}" -gt 0 ]; then echo "  ✓ 商品卡在渲染"; PASS=$((PASS+1)); else echo "  ✗ 没有 hot-card（首页结构变了或数据空）"; FAIL=$((FAIL+1)); fi

say "④ 后台入口 /backend/ —— 预期 HTTP 200"
CODE=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/backend/")
echo "  HTTP $CODE"
case "$CODE" in
  200) echo "  ✓ 通过"; PASS=$((PASS+1));;
  *)   echo "  ✗ 非 200（vhost 排除 /admin 或 static 资源出问题了？）"; FAIL=$((FAIL+1));;
esac

echo ""
echo "冒烟结果: 通过 $PASS / 失败 $FAIL"
[ "${FAIL:-0}" -eq 0 ] || exit 1
