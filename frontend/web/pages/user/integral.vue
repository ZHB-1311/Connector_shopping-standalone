<template>
  <div class="content_detail uc-stack">
    <!-- 页头 -->
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">我的积分</h1>
        <p class="uc-head__sub">积分获取与消耗明细</p>
      </div>
      <div class="uc-head__acts">
        <NuxtLink class="u-btn is-primary" to="/integral">去积分商城兑换</NuxtLink>
      </div>
    </section>

    <!-- 积分卡 -->
    <section class="uc-card in-panel">
      <div class="in-panel__glow" aria-hidden="true"></div>
      <div class="in-panel__body">
        <div class="in-panel__main">
          <span class="in-panel__label">当前可用积分</span>
          <span class="in-panel__num uc-num">{{ user?.integral ?? 0 }}</span>
        </div>
        <span class="in-panel__hint">积分可在积分商城兑换商品</span>
      </div>
    </section>

    <!-- 明细 -->
    <section class="uc-card">
      <header class="uc-card__hd">
        <h2>积分明细</h2>
        <span class="uc-cnt">{{ list.length }} 条</span>
      </header>
      <div class="uc-card__bd uc-card__bd--flush">
        <table v-if="list.length" class="uc-table">
          <thead>
            <tr>
              <th>时间</th>
              <th>类型</th>
              <th>积分</th>
              <th>说明</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in list" :key="r.id">
              <td class="uc-num">{{ r.create_time }}</td>
              <td>
                <span class="uc-badge" :class="Number(r.integral ?? r.num) >= 0 ? 'uc-badge--info' : 'uc-badge--muted'">
                  {{ r.type_txt || r.type }}
                </span>
              </td>
              <td>
                <span class="in-amt" :class="Number(r.integral ?? r.num) >= 0 ? 'is-in' : 'is-out'">
                  {{ Number(r.integral ?? r.num) >= 0 ? '+' : '' }}{{ r.integral ?? r.num }}
                </span>
              </td>
              <td class="uc-muted">{{ r.remark || r.desc || '-' }}</td>
            </tr>
          </tbody>
        </table>
        <div v-else class="uc-empty">
          <span class="uc-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4.2 14.3 9l5.2.7-3.8 3.6.9 5.2-4.6-2.5-4.6 2.5.9-5.2L4.5 9.7 9.7 9z" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" /></svg>
          </span>
          <p>暂无积分记录</p>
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
const { user, fetchUser } = useAuth()
const page = computed(() => Number(route.query.page || 1))
const list = ref<any[]>([])
const lastPage = ref(1)

async function load() {
  try {
    await fetchUser()
    const d = await apiGet<any>('/api/webIntegral/myList', { page: page.value, limit: 20 })
    const p = d.list || d
    list.value = p?.data || []
    lastPage.value = p?.last_page || 1
  } catch {
    list.value = []
  }
}
function go(p: number) {
  router.push({ query: { page: p } })
}
useHead({ title: '我的积分 - 电子元器件之家' })
await load()
watch(page, load)
</script>

<style scoped>
.in-panel {
  position: relative;
  overflow: hidden;
  border: 0;
  background: linear-gradient(130deg, #0b1f33 0%, #14304f 55%, #1b3f68 100%);
  box-shadow: 0 12px 30px rgba(11, 31, 51, 0.18);
}
.in-panel__glow {
  position: absolute;
  top: -70px;
  right: -50px;
  width: 260px;
  height: 260px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(10, 111, 214, 0.45), transparent 68%);
  pointer-events: none;
}
.in-panel__body {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  padding: 26px 26px 24px;
}
.in-panel__main {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
}
.in-panel__label {
  color: var(--c-dark-muted);
  font-size: 13px;
  letter-spacing: 0.02em;
}
.in-panel__num {
  color: #fff;
  font-size: 42.5px;
  font-weight: 700;
  line-height: 1;
  letter-spacing: -0.02em;
}
.in-panel__hint {
  flex: 0 0 auto;
  padding: 6px 14px;
  border-radius: var(--r-pill);
  background: rgba(255, 255, 255, 0.1);
  color: var(--c-dark-ink);
  font-size: 13px;
}
.in-amt {
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
.in-amt.is-in {
  color: var(--c-green);
}
.in-amt.is-out {
  color: var(--c-hot);
}

/* 响应式 */
@media (max-width: 980px) {
  /* 页头竖排 */
  .uc-head {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  .uc-head__acts {
    width: 100%;
    flex-wrap: wrap;
    justify-content: flex-start;
  }
}
@media (max-width: 760px) {
  /* 积分卡内容竖排、数字缩小；明细表横向滚动 */
  .in-panel__body {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
    padding: 20px 18px;
  }
  .in-panel__num {
    font-size: 32.5px;
  }
  .in-panel__glow {
    width: 180px;
    height: 180px;
  }
  .uc-card__bd--flush {
    overflow-x: auto;
  }
  .uc-table {
    min-width: 520px;
  }
}
</style>
