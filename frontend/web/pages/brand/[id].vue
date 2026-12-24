<template>
  <div class="container">
    <div class="l-brand m-wrap clearfix">
      <div class="l-brand_side">
        <div class="brand_logo">
          <NuxtLink class="brand_logoImg" :to="`/brand/${id}`">
            <img v-if="info?.icon" :alt="info?.name" :src="info?.icon">
            <span v-else class="brand-logo-ph">{{ (info?.name || '?').charAt(0) }}</span>
          </NuxtLink>
          <NuxtLink :to="`/brand/${id}`">
            <p class="brand_logoTit">{{ info?.name || '品牌' }}<template v-if="info?.enname">({{ info.enname }})</template></p>
          </NuxtLink>
        </div>
        <NuxtLink class="brand_link is-active" data-page="home" :to="`/brand/${id}`">关于品牌<i class="iconfont icon-arr-r"></i></NuxtLink>
      </div>

      <div class="l-brand_main">
        <div class="brand_intro">
          <h2>品牌介绍</h2>
          <div class="brand_introWrd">
            <div class="info">
              <p>{{ info?.desc }}</p>
              <p v-if="!info" style="color: #999">品牌不存在或已删除</p>
            </div>
          </div>
          <div class="brand_introMr" style="display: none;">
            <a class="look-more" href="javascript:"><span>展开更多</span><i class="iconfont icon-arr-d"></i></a>
          </div>
        </div>
        <div class="brand_pros">
          <form id="filter_form" @submit.prevent="applySearch">
            <div id="filter_params" style="height: 0;"></div>
            <div class="listHd_wrp" id="listHd_wrp">
              <div class="listHd" style="width: 948px;">
                <div class="listHd_rgt fr">
                  <div class="listSrh">
                    <input id="filter-keyword-input" v-model="keyword" placeholder="从结果中搜索" type="text" @keyup.enter="applySearch">
                    <button class="iconfont icon-sou" type="submit"></button>
                  </div>
                  <span class="fl" style="vertical-align: middle;">共 <em class="fs-14" list-total-num="">{{ keyword ? filteredList.length : total }}</em> 条</span>
                </div>
              </div>
              <div class="listHd_fixH" style="width: 968px;">
                <div class="listScroll-fix" id="list_sclTable_fix">
                  <table class="listTable" id="list_table_fix"></table>
                </div>
              </div>
            </div>
          </form>
          <div class="pt-grid brand-grid">
            <ProductTile v-for="g in filteredList" :key="g.id" :goods="g" />
          </div>

          <div v-if="!list.length" class="no-jres">
            <div class="no-box"><span>该品牌暂无商品</span></div>
          </div>

          <div class="pc-more-goods">
            <div v-if="lastPage > 1" class="list_pagination" id="list_pageWrp">
              <div class="pagination" id="list_pagination">
                <ul class="pagination">
                  <li :class="{ disabled: page <= 1 }"><a href="javascript:;" @click="go(page - 1)">上一页</a></li>
                  <li v-for="p in pageList" :key="p" :class="{ active: p === page }"><a href="javascript:;" @click="go(p)">{{ p }}</a></li>
                  <li :class="{ disabled: page >= lastPage }"><a href="javascript:;" @click="go(page + 1)">下一页</a></li>
                </ul>
              </div>
              <div id="numData"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
usePageCss('brand')

const route = useRoute()
const router = useRouter()
const id = computed(() => Number(route.params.id))
const page = computed(() => Number(route.query.page || 1))

const info = ref<any>(null)
const list = ref<any[]>([])
const total = ref(0)
const lastPage = ref(1)
const keyword = ref('')

function applySearch() {
  if (import.meta.client) {
    document.getElementById('list_sclTable')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

const filteredList = computed<any[]>(() => {
  const k = keyword.value.trim().toLowerCase()
  if (!k) return list.value
  return list.value.filter((g) => String(g.name || '').toLowerCase().includes(k) || String(g.sku || '').toLowerCase().includes(k))
})

const pageList = computed<number[]>(() => {
  const last = lastPage.value || 1
  const cur = page.value
  let start = Math.max(1, cur - 3)
  const end = Math.min(last, start + 6)
  start = Math.max(1, end - 6)
  const arr: number[] = []
  for (let i = start; i <= end; i++) arr.push(i)
  return arr
})

async function load() {
  try {
    const d = await apiGet<any>('/api/webBrand/info', { id: id.value, limit: 40, order: 'id desc', page: page.value })
    info.value = d.info
    const p = d.list
    list.value = p?.data || []
    total.value = p?.total || 0
    lastPage.value = p?.last_page || 1
    useHead({ title: `${info.value?.name || '品牌'} - 电子元器件之家` })
  } catch {
    list.value = []
  }
}
function go(p: number) {
  if (p < 1 || p > (lastPage.value || 1)) return
  router.push({ query: { page: p } })
}
await load()
watch([id, page], load)
</script>

<style scoped>
.brand-logo-ph {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  min-height: 96px;
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: 40.5px;
  font-weight: 700;
  border-radius: var(--r-xs);
}

.brand-grid { margin-top: 12px; }

/* ---------- 响应式（窄屏适配，桌面端不变） ---------- */
@media (max-width: 980px) {
  /* 侧栏与主区由左右浮动改为上下堆叠 */
  .l-brand_side,
  .l-brand_main {
    float: none;
    width: 100%;
  }
  .l-brand_side { margin-bottom: 16px; }
  /* 表头/固定表头内联宽度收为自适应（内联样式需 !important 覆盖） */
  .listHd,
  .listHd_fixH { width: 100% !important; }
  /* 商品表格允许横向滚动 */
  .listScroll { overflow-x: auto; }
  .listTable { min-width: 720px; }
}
@media (max-width: 760px) {
  /* 搜索框与计数换行、搜索框占满整行 */
  .listHd_rgt { float: none; height: auto; }
  .listHd_rgt .listSrh { float: none; width: 100%; box-sizing: border-box; }
  .listSrh > input { width: 100%; box-sizing: border-box; }
  /* 分页区宽度改为自适应 */
  .pc-more-goods { width: auto; margin-left: 0; }
  .brand_intro { padding: 10px 14px 16px; }
}
@media (max-width: 480px) {
  .brand_logoTit { font-size: 14.5px; }
  .brand_logoImg { height: 52px; line-height: 52px; }
  .listTable { min-width: 640px; }
}
</style>
