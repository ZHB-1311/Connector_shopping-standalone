<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">历史 BOM</h1>
        <p class="uc-head__sub">已上传的 BOM 配单记录，可再次打开查看</p>
      </div>
      <div class="uc-head__acts">
        <span class="uc-cnt">{{ list.length }} 条</span>
        <NuxtLink class="u-btn is-primary" to="/bom?new=1">上传新 BOM</NuxtLink>
      </div>
    </section>

    <section class="uc-card">
      <div class="uc-card__bd uc-card__bd--flush">
        <table v-if="list.length" class="uc-table">
          <thead>
            <tr>
              <th style="width: 64px">序号</th>
              <th>BOM 名称</th>
              <th>BOM 编号</th>
              <th style="width: 170px">创建时间</th>
              <th style="width: 150px">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(b, i) in list" :key="b.id">
              <td class="uc-num uc-muted">{{ i + 1 }}</td>
              <td :title="b.name || b.oname">{{ b.name || b.oname || '—' }}</td>
              <td class="sku">{{ b.bh || '—' }}</td>
              <td class="uc-num uc-muted">{{ b.create_time }}</td>
              <td class="uc-col-act">
                <NuxtLink class="u-btn" :to="`/bom?bom=${b.bh}`">查看</NuxtLink>
                <button class="u-btn bm-del" type="button" @click="del(b)">删除</button>
              </td>
            </tr>
          </tbody>
        </table>

        <div v-else class="uc-empty">
          <span class="uc-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6.5h11M8 12h11M8 17.5h11" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /><circle cx="4.6" cy="6.5" r="1.2" fill="currentColor" /><circle cx="4.6" cy="12" r="1.2" fill="currentColor" /><circle cx="4.6" cy="17.5" r="1.2" fill="currentColor" /></svg>
          </span>
          <p>暂无 BOM 记录</p>
          <NuxtLink class="u-btn" to="/bom?new=1">上传 BOM 配单</NuxtLink>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const list = ref<any[]>([])

async function load() {
  try {
    const d = await apiGet<any>('/api/webBom/myList')
    const p = d.list || d
    list.value = p?.data || (Array.isArray(p) ? p : [])
  } catch {
    list.value = []
  }
}
async function del(b: any) {
  if (!confirm('确定删除该 BOM？')) return
  try {
    await apiGet('/api/webBom/myDel', { id: b.id })
    await load()
  } catch (e: any) {
    alert(e?.message || '删除失败')
  }
}
useHead({ title: '我的BOM - 电子元器件之家' })
await load()
</script>

<style scoped>
.bm-del:hover {
  border-color: var(--c-hot);
  color: var(--c-hot);
}

/* 响应式 */
@media (max-width: 980px) {
  /* 页头改为竖排，操作区左对齐 */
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
  /* 收小页头内边距，表格容器允许横向滚动 */
  .uc-head {
    padding: 15px 16px;
  }
  .uc-card__bd--flush {
    overflow-x: auto;
  }
  .uc-table {
    min-width: 560px;
  }
}
</style>
