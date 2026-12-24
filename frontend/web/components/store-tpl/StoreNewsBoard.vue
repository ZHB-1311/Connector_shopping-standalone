<template>
  <!-- 行业动态：左侧一张大图卡（首条资讯）+ 右侧资讯列表
       资讯表没有封面图字段，大图卡用店铺实景图打底，标题压在遮罩上 -->
  <div class="snb">
    <NuxtLink v-if="feature" class="snb__feat" :to="linkOf(feature.id)">
      <span v-if="bg" class="snb__featbg" :style="{ backgroundImage: `url('${bg}')` }" />
      <span class="snb__featmask" />
      <span class="snb__featbody">
        <em class="snb__tag">企业动态</em>
        <b class="snb__feattl">{{ feature.title }}</b>
        <span class="snb__featmeta num">{{ dateOf(feature) }}</span>
      </span>
    </NuxtLink>

    <ul class="snb__list">
      <li v-for="it in rest" :key="it.id" class="snb__item">
        <NuxtLink class="snb__link" :to="linkOf(it.id)">
          <span class="snb__date num">{{ dateOf(it) }}</span>
          <span class="snb__txt">
            <b class="snb__ttl" :title="it.title">{{ it.title }}</b>
            <i v-if="it.desc" class="snb__desc">{{ it.desc }}</i>
          </span>
          <svg class="snb__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M12 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </NuxtLink>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
// StoreNewsBoard：官网模板的「行业动态」区块（1 大 + N 小）。
// 只接收整好的资讯数组，跳转地址由 baseTo 拼出来，避免组件里耦合路由结构
interface NewsItem {
  // id：资讯 id
  id: number
  // title：标题
  title: string
  // desc：摘要
  desc?: string
  // create_time：发布时间（后端返回 'YYYY-MM-DD HH:mm:ss'）
  create_time?: string
  // views：阅读数，可选
  views?: number
}

const props = withDefaults(
  defineProps<{
    // items：资讯数组，第一条做大图卡，其余进列表
    items: NewsItem[]
    // baseTo：资讯详情所在列表页，如 /store/12/news，点击拼成 ?news-id=xx
    baseTo: string
    // bg：大图卡底图（一般传店铺实景图）
    bg?: string
    // max：列表最多展示几条（不含大图卡）
    max?: number
  }>(),
  // 默认右侧放 4 条，配合左侧大卡高度比较平衡
  { max: 4 }
)

// feature：第一条资讯，没有数据时为 null
const feature = computed<NewsItem | null>(() => props.items[0] || null)
// rest：其余资讯，按 max 截断
const rest = computed<NewsItem[]>(() => props.items.slice(1, 1 + props.max))

// linkOf：拼资讯详情地址，详情页靠 news-id 查询参数区分
function linkOf(id: number): string {
  return `${props.baseTo}?news-id=${id}`
}

// dateOf：只取日期部分，后端时间串前 10 位即 YYYY-MM-DD
function dateOf(it: NewsItem): string {
  return String(it.create_time || '').slice(0, 10) || '—'
}
</script>

<style scoped>
.snb { display: grid; grid-template-columns: 1.05fr 1fr; gap: 20px; }

/* 大图卡 */
.snb__feat { position: relative; display: block; overflow: hidden; min-height: 300px; border-radius: var(--r-md); background: linear-gradient(150deg, #12324f, #0b1f33); text-decoration: none; }
.snb__featbg { position: absolute; inset: 0; background-position: center; background-size: cover; transition: transform .5s ease; }
.snb__feat:hover .snb__featbg { transform: scale(1.05); }
.snb__featmask { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(6, 20, 34, .1) 0%, rgba(6, 20, 34, .72) 62%, rgba(6, 20, 34, .92) 100%); }
.snb__featbody { position: absolute; right: 22px; bottom: 22px; left: 22px; display: flex; flex-direction: column; gap: 10px; }
.snb__tag { align-self: flex-start; padding: 3px 10px; border-radius: var(--r-pill); background: var(--c-accent); color: #fff; font-size: 12px; font-style: normal; }
.snb__feattl { display: -webkit-box; overflow: hidden; color: #fff; font-size: var(--fs-md); font-weight: 700; line-height: 1.5; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
.snb__featmeta { color: var(--c-dark-ink); font-size: 12.5px; }

/* 列表：日期在左，标题摘要在中，箭头在右 */
.snb__list { display: flex; flex-direction: column; margin: 0; padding: 0; list-style: none; }
.snb__item + .snb__item { border-top: 1px solid var(--c-line-2); }
.snb__link { display: flex; align-items: center; gap: 14px; padding: 14px 6px; text-decoration: none; transition: var(--ease); }
.snb__link:hover { background: var(--c-accent-soft); }
.snb__date { flex: 0 0 auto; color: var(--c-label); font-size: 12.5px; }
.snb__txt { flex: 1 1 auto; min-width: 0; }
.snb__ttl { display: block; overflow: hidden; color: var(--c-ink-2); font-size: var(--fs-sm); font-weight: 600; white-space: nowrap; text-overflow: ellipsis; }
.snb__link:hover .snb__ttl { color: var(--c-accent); }
.snb__desc { display: -webkit-box; overflow: hidden; margin-top: 4px; color: var(--c-label); font-size: 12.5px; font-style: normal; line-height: 1.6; -webkit-box-orient: vertical; -webkit-line-clamp: 1; }
.snb__arrow { flex: 0 0 auto; width: 16px; height: 16px; color: var(--c-label); transition: var(--ease); }
.snb__link:hover .snb__arrow { color: var(--c-accent); transform: translateX(2px); }

@media (max-width: 1000px) {
  .snb { grid-template-columns: 1fr; }
  .snb__feat { min-height: 220px; }
}
</style>
