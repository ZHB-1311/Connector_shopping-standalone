<template>
  <div class="br-page">
    <div class="br-bar">
      <div class="container br-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="br-bar__sep">&gt;</span>
        <span class="br-bar__cur">宣传栏</span>
      </div>
    </div>

    <div class="container br-wrap">
      <!-- ============ 页头 + 搜索 ============ -->
      <header class="br-hero">
        <div class="br-hero__txt">
          <p class="br-hero__eyebrow">BRANDS</p>
          <h1 class="br-hero__ttl">宣传栏</h1>
          <p class="br-hero__sub">2000+ 国内外知名品牌 · 原厂授权 · 现货直发</p>
        </div>

        <form class="br-hero__srh" @submit.prevent="applySearch">
          <span class="br-hero__srhico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          </span>
          <input
            id="bd_srhKeyword"
            v-model="keyword"
            type="text"
            class="br-hero__input"
            placeholder="输入品牌名称 / 英文名筛选"
            maxlength="50"
          />
          <button v-if="keyword" class="br-hero__clear" type="button" aria-label="清空" @click="keyword = ''">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          </button>
          <button id="bd_srhSub" class="br-hero__btn" type="submit">搜索</button>
        </form>
      </header>

      <!-- ============ 推荐品牌 ============ -->
      <section class="br-sec">
        <header class="br-sec__hd">
          <h2 class="u-section-title">推荐品牌</h2>
          <span class="br-sec__hint">按收录热度排序</span>
        </header>

        <div v-if="flatRecommend.length" class="br-grid">
          <NuxtLink v-for="b in flatRecommend" :key="b.id" class="br-card" :to="`/brand/${b.id}`" target="_blank">
            <span class="br-card__pic">
              <img v-if="!logoFail[b.id]" :src="b.icon || noPic" :alt="b.name" loading="lazy" @error="logoFail[b.id] = true" />
              <span v-else class="br-card__ph">{{ initials(b.name) }}</span>
            </span>
            <span class="br-card__name">{{ b.name }}</span>
            <span v-if="b.enname" class="br-card__en">{{ b.enname }}</span>
          </NuxtLink>
        </div>
        <p v-else class="br-empty">暂无推荐品牌</p>
      </section>

      <!-- ============ 所有品牌 A-Z ============ -->
      <section class="br-sec">
        <header class="br-sec__hd">
          <h2 class="u-section-title">所有品牌 A-Z</h2>
          <span class="br-sec__hint">
            <template v-if="keyword.trim()">筛选「{{ keyword.trim() }}」命中 {{ hitCount }} 个</template>
            <template v-else>共 {{ totalCount }} 个品牌</template>
          </span>
        </header>

        <div class="br-index">
          <span class="br-index__k">按字母索引</span>
          <a
            v-for="l in letters"
            :key="l"
            class="br-index__l"
            :class="{ 'is-on': activeLetter === l }"
            href="javascript:void(0);"
            @click="gotoLetter(l)"
          >{{ l }}</a>
          <a
            class="br-index__l"
            :class="{ 'is-on': activeLetter === 'Oth' }"
            href="javascript:void(0);"
            @click="gotoLetter('Oth')"
          >#</a>
        </div>

        <div id="bandList" class="br-list">
          <div v-for="(arr, key) in alist" :id="`id_${key}`" v-show="sectionVisible(arr)" :key="key" class="br-group">
            <h3 class="br-group__hd">
              <span class="br-group__l">{{ key }}</span>
              <span class="br-group__n">{{ filteredBrands(arr).length }}</span>
            </h3>
            <div class="br-group__body">
              <NuxtLink
                v-for="ps in filteredBrands(arr)"
                :key="ps.id"
                class="br-item"
                :to="`/brand/${ps.id}`"
                target="_blank"
                :title="`${ps.name} / ${ps.enname || ''}`"
              >
                <span class="br-item__name">{{ ps.name }}</span>
                <span v-if="ps.enname" class="br-item__en">{{ ps.enname }}</span>
                <span class="br-item__num num">{{ ps.num }}</span>
              </NuxtLink>
            </div>
          </div>

          <div v-if="!hasHit" class="br-empty">
            <p>没有匹配「{{ keyword.trim() }}」的品牌</p>
            <button class="br-empty__btn" type="button" @click="keyword = ''">清空筛选</button>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
usePageCss('brand')
useHead({ title: '品牌大全 - 电子元器件之家' })

const { data } = await useAsyncData('brand-index', async () => {
  try {
    return await apiGet<any>('/api/webBrand/index')
  } catch {
    return {}
  }
})

const letters = computed<string[]>(() => data.value?.letter || [])
const tlist = computed<any[][]>(() => data.value?.tlist || [])
const alist = computed<Record<string, any[]>>(() => data.value?.alist || {})
const keyword = ref('')
const noPic = '/statics/home/default/image/no-pic.jpg'
const activeLetter = ref('')
/* logo 404 时降级为品牌首字母，避免破图 */
const logoFail = ref<Record<number, boolean>>({})
function initials(name: string): string {
  const s = String(name || '').trim()
  return s ? s.slice(0, 2).toUpperCase() : '?'
}

const flatRecommend = computed<any[]>(() => tlist.value.flat())
const otherKey = computed<string>(() => Object.keys(alist.value).find((k) => !letters.value.includes(k)) || '')

const hitCount = computed(() =>
  Object.values(alist.value).reduce((n, arr) => n + filteredBrands(arr as any[]).length, 0)
)
const totalCount = computed(() => Object.values(alist.value).reduce((n, arr) => n + (arr as any[]).length, 0))
const hasHit = computed(() => (keyword.value.trim() ? hitCount.value > 0 : true))

watch(letters, (v) => {
  if (!v.length) return
  if (!activeLetter.value || !v.includes(activeLetter.value)) activeLetter.value = v[0]
}, { immediate: true })

function match(b: any): boolean {
  const k = keyword.value.trim().toLowerCase()
  if (!k) return true
  return String(b.name || '').toLowerCase().includes(k) || String(b.enname || '').toLowerCase().includes(k)
}
function filteredBrands(arr: any[]): any[] {
  return (arr || []).filter(match)
}
function sectionVisible(arr: any[]): boolean {
  if (!keyword.value.trim()) return true
  return filteredBrands(arr).length > 0
}
function applySearch() {
  if (import.meta.client) {
    document.getElementById('bandList')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}
function gotoLetter(l: string) {
  activeLetter.value = l
  if (!import.meta.client) return
  const key = l === 'Oth' ? otherKey.value : l
  if (!key) return
  document.getElementById(`id_${key}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}
</script>

<style scoped>
/* ==================== 宣传栏 / 品牌大全 ==================== */
.br-page {
  padding-bottom: 48px;
  background: var(--c-bg);
}

/* ---------- 面包屑 ---------- */
.br-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.br-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.br-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.br-bar__in a:hover {
  color: var(--c-accent);
}
.br-bar__sep {
  color: var(--c-line);
}
.br-bar__cur {
  color: var(--c-muted);
}

.br-wrap {
  margin-top: 20px;
}

/* ---------- 页头 ---------- */
.br-hero {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  flex-wrap: wrap;
  padding: 24px 26px;
  margin-bottom: 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.br-hero__eyebrow {
  margin: 0 0 4px;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 11.5px;
  letter-spacing: 0.16em;
}
.br-hero__ttl {
  margin: 0 0 6px;
  color: var(--c-ink);
  font-size: 24.5px;
  font-weight: 800;
  letter-spacing: -0.01em;
}
.br-hero__sub {
  margin: 0;
  color: var(--c-muted);
  font-size: 14px;
}
.br-hero__srh {
  position: relative;
  display: flex;
  align-items: center;
  width: 380px;
  max-width: 100%;
  height: 46px;
  padding: 0 4px 0 40px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-bg);
  transition: var(--ease);
}
.br-hero__srh:focus-within {
  border-color: var(--c-accent);
  background: #fff;
  box-shadow: 0 0 0 3px rgba(10, 111, 214, 0.12);
}
.br-hero__srhico {
  position: absolute;
  left: 15px;
  display: inline-flex;
  width: 17px;
  height: 17px;
  color: var(--c-label);
}
.br-hero__srhico svg {
  width: 100%;
  height: 100%;
}
.br-hero__input {
  flex: 1 1 auto;
  min-width: 0;
  height: 100%;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--c-ink);
  font-family: inherit;
  font-size: 14.5px;
}
.br-hero__clear {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 22px;
  height: 22px;
  margin-right: 4px;
  border: 0;
  border-radius: 50%;
  background: var(--c-line-2);
  color: var(--c-label);
  cursor: pointer;
}
.br-hero__clear svg {
  width: 12px;
  height: 12px;
}
.br-hero__clear:hover {
  background: var(--c-line);
  color: var(--c-muted);
}
.br-hero__btn {
  flex: 0 0 auto;
  height: 38px;
  padding: 0 22px;
  border: 0;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  font-family: inherit;
  font-size: 14.5px;
  font-weight: 600;
  cursor: pointer;
  transition: var(--ease);
}
.br-hero__btn:hover {
  background: var(--c-accent-dark);
}

/* ---------- 区块 ---------- */
.br-sec {
  padding: 22px 24px 24px;
  margin-bottom: 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.br-sec__hd {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  margin-bottom: 20px;
}
.br-sec__hint {
  color: var(--c-label);
  font-size: 13px;
}

/* ---------- 推荐品牌网格 ---------- */
.br-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 14px;
}
.br-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 16px 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  text-decoration: none;
  transition: var(--ease);
}
.br-card:hover {
  border-color: var(--c-accent-light);
  box-shadow: var(--sh-soft-hover);
  transform: translateY(-2px);
}
.br-card__pic {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 62px;
  border-radius: var(--r-xs);
  background: var(--c-bg);
  overflow: hidden;
}
.br-card__pic img {
  max-width: 82%;
  max-height: 76%;
  object-fit: contain;
  display: block;
}
.br-card__ph {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: var(--r-xs);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-family: var(--font-mono);
  font-size: 13.5px;
  font-weight: 700;
  letter-spacing: 0.02em;
}
.br-card__name {
  max-width: 100%;
  overflow: hidden;
  color: var(--c-ink);
  font-size: 13.5px;
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.br-card:hover .br-card__name {
  color: var(--c-accent);
}
.br-card__en {
  max-width: 100%;
  overflow: hidden;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 11px;
  white-space: nowrap;
  text-overflow: ellipsis;
}

/* ---------- 字母索引 ---------- */
.br-index {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
  padding: 12px 14px;
  margin-bottom: 18px;
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.br-index__k {
  margin-right: 6px;
  color: var(--c-label);
  font-size: 13px;
}
.br-index__l {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 28px;
  height: 28px;
  padding: 0 6px;
  border: 1px solid transparent;
  border-radius: var(--r-xs);
  color: var(--c-muted);
  font-family: var(--font-mono);
  font-size: 13.5px;
  text-decoration: none;
  transition: var(--ease);
}
.br-index__l:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
  background: #fff;
}
.br-index__l.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}

/* ---------- 品牌分组 ---------- */
.br-group + .br-group {
  margin-top: 18px;
  padding-top: 18px;
  border-top: 1px solid var(--c-line-2);
}
.br-group__hd {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 12px;
}
.br-group__l {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 26px;
  height: 26px;
  padding: 0 7px;
  border-radius: var(--r-xs);
  background: var(--c-accent);
  color: #fff;
  font-family: var(--font-mono);
  font-size: 13.5px;
  font-weight: 700;
}
.br-group__n {
  padding: 1px 8px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-label);
  font-size: 12px;
}
.br-group__body {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 2px 14px;
}
.br-item {
  display: flex;
  align-items: baseline;
  gap: 6px;
  min-width: 0;
  padding: 7px 8px;
  border-radius: var(--r-xs);
  color: var(--c-muted);
  font-size: 13.5px;
  text-decoration: none;
  transition: var(--ease);
}
.br-item:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.br-item__name {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.br-item__en {
  flex: 0 1 auto;
  overflow: hidden;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 11px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.br-item__num {
  flex: 0 0 auto;
  margin-left: auto;
  color: var(--c-label);
  font-size: 12px;
}

/* ---------- 空态 ---------- */
.br-empty {
  padding: 60px 0;
  color: var(--c-label);
  font-size: 14.5px;
  text-align: center;
}
.br-empty p {
  margin: 0 0 12px;
}
.br-empty__btn {
  height: 34px;
  padding: 0 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  background: var(--c-card);
  color: var(--c-muted);
  font-family: inherit;
  font-size: 13.5px;
  cursor: pointer;
  transition: var(--ease);
}
.br-empty__btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}

/* ---------- 响应式 ---------- */
@media (max-width: 1400px) {
  .br-grid {
    grid-template-columns: repeat(5, minmax(0, 1fr));
  }
  .br-group__body {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}
@media (max-width: 1100px) {
  .br-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
  .br-group__body {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 760px) {
  .br-hero {
    padding: 18px;
  }
  .br-hero__srh {
    width: 100%;
  }
  .br-sec {
    padding: 18px;
  }
  .br-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
  .br-group__body {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 480px) {
  .br-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .br-group__body {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
