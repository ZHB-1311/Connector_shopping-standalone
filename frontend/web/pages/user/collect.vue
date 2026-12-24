<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">我的收藏</h1>
        <p class="uc-head__sub">收藏的商品会在这里汇总，方便快速下单</p>
      </div>
      <div class="uc-head__acts">
        <span class="uc-cnt">{{ list.length }} 件</span>
      </div>
    </section>

    <section class="uc-card">
      <div class="uc-card__bd">
        <div v-if="!list.length" class="uc-empty">
          <span class="uc-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-7-9.4A4.1 4.1 0 0 1 12 7.6a4.1 4.1 0 0 1 7 3c0 5-7 9.4-7 9.4Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /></svg>
          </span>
          <p>还没有收藏任何商品</p>
          <NuxtLink class="u-btn" to="/cate/cates">去逛逛</NuxtLink>
        </div>

        <div v-else class="cl-grid">
          <article v-for="c in list" :key="c.id" class="cl">
            <NuxtLink class="cl__pic" :to="`/goods/${c.goods_id}`" target="_blank">
              <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.4" /><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" /></svg>
              <img :src="firstImage(c.goods_pic || c.image)" :alt="c.goods_name || c.name" />
            </NuxtLink>
            <div class="cl__body">
              <NuxtLink class="cl__name" :to="`/goods/${c.goods_id}`" target="_blank" :title="c.goods_name || c.name">
                {{ c.goods_name || c.name }}
              </NuxtLink>
              <div class="cl__acts">
                <NuxtLink class="u-btn is-primary" :to="`/goods/${c.goods_id}`" target="_blank">立即购买</NuxtLink>
                <button class="u-btn cl__del" type="button" @click="remove(c)">取消收藏</button>
              </div>
            </div>
          </article>
        </div>
      </div>
      <footer v-if="lastPage > 1" class="uc-card__ft uc-pager">
        <Pagination :page="page" :last-page="lastPage" @change="go" />
      </footer>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const route = useRoute()
const router = useRouter()
const page = computed(() => Number(route.query.page || 1))
const list = ref<any[]>([])
const lastPage = ref(1)

async function load() {
  try {
    const d = await apiGet<any>('/api/userCollect/myCollect', { page: page.value, limit: 20 })
    const p = d.list || d
    list.value = p?.data || []
    lastPage.value = p?.last_page || 1
  } catch {
    list.value = []
  }
}
async function remove(c: any) {
  if (!confirm('确认取消收藏该商品？')) return
  try {
    await apiGet('/api/userCollect/remove', { id: c.id })
    list.value = list.value.filter((x) => x.id !== c.id)
  } catch (e: any) {
    alert(e?.message || '操作失败')
  }
}
function go(p: number) {
  router.push({ query: { page: p } })
}
useHead({ title: '我的收藏 - 电子元器件之家' })
await load()
watch(page, load)
</script>

<style scoped>
.cl-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}
.cl {
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  transition: border-color 0.22s ease, box-shadow 0.22s ease, transform 0.22s ease;
}
.cl:hover {
  border-color: #d3e2f2;
  box-shadow: var(--sh-soft-hover);
  transform: translateY(-2px);
}
.cl__pic {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 4 / 3;
  overflow: hidden;
  background: var(--c-bg);
  color: var(--c-line);
}
.cl__pic svg {
  width: 40px;
  height: 40px;
}
.cl__pic img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.35s ease;
}
.cl:hover .cl__pic img {
  transform: scale(1.04);
}
.cl__body {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 14px 16px 16px;
}
.cl__name {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  min-height: 38px;
  color: var(--c-ink-2);
  font-size: 14px;
  font-weight: 500;
  line-height: 1.45;
  text-decoration: none;
  transition: color 0.2s ease;
}
.cl__name:hover {
  color: var(--c-accent);
}
.cl__acts {
  display: flex;
  align-items: center;
  gap: 8px;
}
.cl__acts .u-btn {
  flex: 1 1 auto;
  height: 32px;
  padding: 0 10px;
  font-size: 13px;
}
.cl__del:hover {
  border-color: var(--c-hot);
  color: var(--c-hot);
}

@media (max-width: 1100px) {
  .cl-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
