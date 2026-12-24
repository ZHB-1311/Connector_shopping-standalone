<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">供应管理</h1>
        <p class="uc-head__sub">我发布的供应信息</p>
      </div>
      <div class="uc-head__acts">
        <span class="uc-cnt">{{ list.length }} 条</span>
        <NuxtLink class="u-btn is-primary" to="/user/supply/edit">发布供应</NuxtLink>
      </div>
    </section>

    <section class="uc-card">
      <div class="uc-card__bd uc-card__bd--flush">
        <table v-if="list.length" class="uc-table">
          <thead>
            <tr>
              <th>标题</th>
              <th style="width: 170px">发布时间</th>
              <th style="width: 120px">状态</th>
              <th style="width: 150px">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="s in list" :key="s.id">
              <td>
                <NuxtLink class="uc-link" :to="`/supply/${s.id}`" target="_blank" :title="s.title">{{ s.title }}</NuxtLink>
              </td>
              <td class="uc-num uc-muted">{{ s.creat_time || (s.ctime || '').slice(0, 10) }}</td>
              <td><span class="uc-badge" :class="badgeOf(s.status)">{{ statusText(s.status) }}</span></td>
              <td class="uc-col-act">
                <NuxtLink class="u-btn" :to="`/user/supply/edit?id=${s.id}`">编辑</NuxtLink>
                <button class="u-btn su-del" type="button" @click="del(s)">删除</button>
              </td>
            </tr>
          </tbody>
        </table>

        <div v-else class="uc-empty">
          <span class="uc-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 8.5 12 4.2l8.5 4.3-8.5 4.3z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M3.5 8.5v7.3L12 20l8.5-4.2V8.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /></svg>
          </span>
          <p>暂无供应信息</p>
          <NuxtLink class="u-btn" to="/user/supply/edit">发布第一条供应</NuxtLink>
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

function statusText(s: any) {
  return { 1: '审核通过', 2: '已成交', 3: '审核未通过' }[Number(s)] || '待审核'
}
function badgeOf(s: any) {
  const v = Number(s)
  if (v === 1) return 'uc-badge--ok'
  if (v === 2) return 'uc-badge--info'
  if (v === 3) return 'uc-badge--hot'
  return 'uc-badge--wait'
}

async function load() {
  try {
    const d = await apiGet<any>('/api/webSupply/myList', { page: page.value, limit: 10 })
    const p = d.list || d
    list.value = p?.data || []
    lastPage.value = p?.last_page || 1
  } catch {
    list.value = []
  }
}
async function del(s: any) {
  if (!confirm('确认删除该供应信息？')) return
  try {
    await apiGet('/api/webSupply/myDel', { id: s.id })
    await load()
  } catch (e: any) {
    alert(e?.message || '删除失败')
  }
}
function go(p: number) {
  router.push({ query: { page: p } })
}
useHead({ title: '供货管理 - 电子元器件之家' })
await load()
watch(page, load)
</script>

<style scoped>
.uc-link {
  color: var(--c-ink-2);
  font-weight: 500;
  text-decoration: none;
  transition: color 0.2s ease;
}
.uc-link:hover {
  color: var(--c-accent);
}
.su-del:hover {
  border-color: var(--c-hot);
  color: var(--c-hot);
}

/* 响应式：窄屏页头操作区换行 */
@media (max-width: 980px) {
  .uc-head {
    flex-wrap: wrap;
  }
}
/* 响应式：表格外层横向滚动，保证列不被挤压 */
@media (max-width: 760px) {
  .uc-card__bd--flush {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }
  .uc-table {
    min-width: 560px;
  }
  .uc-card__ft {
    padding-left: 14px;
    padding-right: 14px;
  }
}
/* 响应式：进一步收小单元格内边距 */
@media (max-width: 480px) {
  .uc-table th,
  .uc-table td {
    padding: 10px;
  }
}
</style>
