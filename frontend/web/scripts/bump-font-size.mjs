// bump-font-size.mjs：把 frontend/web 里所有 font-size 的 px 值统一加一个步进，
// 用于「全站字体整体大一点」。默认只预览（dry run），加 --apply 才真正写回文件。
// 用法（在 frontend/web 下执行）：
//   node scripts/bump-font-size.mjs --step 0.8            只统计，不写文件
//   node scripts/bump-font-size.mjs --step 0.8 --apply    真正写回
import { readdir, readFile, writeFile } from 'node:fs/promises';
import { join, extname } from 'node:path';

const ROOT = process.cwd();
const args = process.argv.slice(2);
const APPLY = args.includes('--apply');
const stepIdx = args.indexOf('--step');
const STEP = stepIdx >= 0 ? parseFloat(args[stepIdx + 1]) : 1;

// 扫描范围：页面/组件/布局 + 全局样式；token-bridge 在 public 下，单独列出
const DIRS = ['pages', 'components', 'layouts', 'assets/css'];
const EXTRA = ['public/token-bridge.css'];

// walkDir：递归收集目录下所有 .vue / .css 文件（脚本只处理这两类样式载体，跳过依赖与构建目录）
async function walkDir(dir, out = []) {
  let items;
  try { items = await readdir(dir, { withFileTypes: true }); } catch { return out; }
  for (const it of items) {
    const p = join(dir, it.name);
    if (it.isDirectory()) { if (it.name !== 'node_modules' && it.name !== '.nuxt') await walkDir(p, out); }
    else if (['.vue', '.css'].includes(extname(it.name))) out.push(p);
  }
  return out;
}

// bumpInText：给文本里每个 font-size: Npx 加 STEP 并返回「旧值→新值」映射；
// 值为 0 的不动（0 是隐藏/占位语义，放大就成了可见元素）
function bumpInText(text) {
  const map = new Map();
  const next = text.replace(/(font-size\s*:\s*)(\d+(?:\.\d+)?)px/g, (m, head, num) => {
    const v = parseFloat(num);
    if (v === 0) return m;
    const nv = Math.round((v + STEP) * 100) / 100;
    map.set(`${num}px`, `${nv}px`);
    return `${head}${nv}px`;
  });
  return { next, map };
}

const files = [];
for (const d of DIRS) await walkDir(join(ROOT, d), files);
for (const f of EXTRA) files.push(join(ROOT, f));

// main：逐文件统计（--apply 时写回），最后打印总处数与字号映射表供核对
async function main() {
  let total = 0, changedFiles = 0;
  const allMap = new Map();
  for (const f of files) {
    const src = await readFile(f, 'utf8');
    const { next, map } = bumpInText(src);
    if (!map.size) continue;
    changedFiles++;
    total += [...src.matchAll(/(font-size\s*:\s*)(\d+(?:\.\d+)?)px/g)].filter(m => parseFloat(m[2]) !== 0).length;
    for (const [k, v] of map) allMap.set(k, v);
    if (APPLY) await writeFile(f, next, 'utf8');
    console.log(`${APPLY ? '写入' : '待改'} ${f.replace(ROOT, '').replace(/\\/g, '/')}`);
  }
  console.log(`\n候选 ${files.length} 个，命中 ${changedFiles} 个，共 ${total} 处，步进 +${STEP}px`);
  console.log('映射：' + [...allMap].sort((a, b) => parseFloat(a[0]) - parseFloat(b[0])).map(([k, v]) => `${k}->${v}`).join(' '));
  if (!APPLY) console.log('\n预览模式，未写文件。确认后加 --apply 再跑。');
}
main();