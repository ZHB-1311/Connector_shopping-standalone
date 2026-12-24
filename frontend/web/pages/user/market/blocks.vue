<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">我的屏蔽</h1>
        <p class="uc-head__sub">被您屏蔽的用户发布的出售/求购信息将不再显示</p>
      </div>
      <div class="uc-head__acts"><span class="uc-cnt">共 {{ total }} 人</span></div>
    </section>

    <section class="uc-card">
      <div class="uc-card__bd uc-card__bd--flush">
        <table v-if="list.length" class="uc-table">
          <thead>
            <tr>
              <th>用户</th>
              <th style="width: 180px">手机号</th>
              <th style="width: 190px">屏蔽时间</th>
              <th style="width: 140px">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="b in list" :key="b.id">
              <td>
                <div class="blk-user">
                  <img v-if="b.avatar" :src="b.avatar" alt="" />
                  <span v-else class="blk-avatar">{{ (b.nickname || '#').slice(0, 1) }}</span>
                  <span>{{ b.nickname || ('用户 #' + b.blocked_user_id) }}</span>
                </div>
              </td>
              <td class="uc-num uc-muted">{{ b.mobile || '—' }}</td>
              <td class="uc-num uc-muted">{{ b.created_at }}</td>
              <td><button class="u-btn" type="button" @click="unblock(b)">解除屏蔽</button></td>
            </tr>
          </tbody>
        </table>
        <div v-else class="uc-empty">
          <span class="uc-empty__ico">🚫</span>
          <p>{{ loading ? '加载中…' : '还没有屏蔽任何用户' }}</p>
        </div>
      </div>
      <footer v-if="lastPage > 1" class="uc-card__ft uc-pager">
        <Pagination :page="page" :last-page="lastPage" @change="go" />
      </footer>
    </section>
  </div>
</template>

<script setup lang="ts">
import { apiGet, apiPost } from '~/composables/useApi'

definePageMeta({ middleware: 'auth' })

const route = useRoute()
const router = useRouter()
const page = computed(() => Math.max(1, Number(route.query.page || 1)))
const list = ref<any[]>([])
const total = ref(0)
const lastPage = ref(1)
const loading = ref(false)

async function load() {
  loading.value = true
  try {
    const d: any = await apiGet('/api/webMarket/blockMyList', { page: page.value, limit: 20 })
    list.value = d.list || []
    total.value = Number(d.total || 0)
    lastPage.value = Number(d.last_page || 1)
  } catch {
    list.value = []
  } finally {
    loading.value = false
  }
}
function go(p: number) {
  router.push({ query: { ...route.query, page: p } })
}
async function unblock(b: any) {
  if (!confirm('确定解除屏蔽？解除后该用户的信息会重新出现在列表中。')) return
  try {
    await apiPost('/api/webMarket/blockRemove', { blocked_user_id: b.blocked_user_id })
    await load()
  } catch (e: any) {
    alert(e?.message || '操作失败')
  }
}

useHead({ title: '我的屏蔽 - 电子元器件之家', meta: [{ name: 'robots', content: 'noindex,follow' }] })
await load()
watch(() => route.query, load)
</script>

<style scoped>
.blk-user { display: flex; align-items: center; gap: 10px; }
.blk-user img, .blk-avatar { width: 30px; height: 30px; border-radius: 50%; object-fit: cover; }
.blk-avatar { display: grid; place-items: center; background: var(--c-accent-soft); color: var(--c-accent-dark); font-size: 13.5px; }
@media (max-width: 760px) { .uc-card__bd--flush { overflow-x: auto; } .uc-table { min-width: 700px; } }
</style>
