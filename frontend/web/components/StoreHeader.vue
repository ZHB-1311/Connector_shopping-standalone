<template>
  <section class="sb">
    <!-- 品牌信息条：左侧 Logo + 店名；右侧同一行放 关注店铺 · 商家店铺 · 进入品牌官网 -->
    <div class="sb-info">
      <div class="sb-info__logo">
        <img v-if="logo && !logoFail" :src="logo" :alt="name" @error="logoFail = true">
        <span v-else class="sb-info__ph">{{ (name || '?').slice(0, 1) }}</span>
      </div>

      <div class="sb-info__main">
        <div class="sb-info__top">
          <h1 class="sb-info__name" :title="name">{{ name || '店铺' }}</h1>

          <div class="sb-acts">
            <button class="sb-link" :class="{ 'is-on': isFollow }" type="button" @click="onFollow">
              {{ isFollow ? '已关注' : '关注店铺' }}
            </button>
            <NuxtLink class="sb-link" :to="otherTo">{{ otherLabel }}</NuxtLink>
            <a v-if="webUrl" class="sb-link" href="javascript:;" @click.prevent="openWeb">进入品牌官网 &gt;</a>
          </div>
        </div>

        <p v-if="desc" class="sb-info__desc" :class="{ 'is-open': descOpen }">{{ desc }}</p>
        <p v-else class="sb-info__desc is-empty">该店铺还没有填写店铺简介</p>

        <button v-if="descLong" class="sb-info__more" type="button" @click="descOpen = !descOpen">
          {{ descOpen ? '收起介绍' : '展示更多介绍' }}
          <svg class="sb-info__more-ico" :class="{ 'is-open': descOpen }" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </button>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
// 店铺页公共头部：品牌信息条 + 「商家目录 / 商家店铺」切换 + 关注按钮。
// 数据来自 useStoreDetail（与页面壳共用同一 asyncData key，不会重复请求）。
const props = defineProps<{ active: 'desc' | 'shop' }>()

const route = useRoute()
const { id, info, isFollow, refreshStoreDetail } = await useStoreDetail()
const { loggedIn } = useAuth()

// otherTo / otherLabel：商家目录页给「商家店铺」入口，商家店铺页给「商家目录」入口，保证两个页面能互相切换
const otherLabel = computed(() => (props.active === 'desc' ? '商家店铺' : '产品中心'))
const otherTo = computed(() => (props.active === 'desc' ? `/store/${id.value}/about` : `/store/${id.value}/product`))
const logoFail = ref(false)
const descOpen = ref(false)

const name = computed(() => String(info.value?.name || '').trim())
const logo = computed(() => String(info.value?.shop_logo || '').trim())
const desc = computed(() => String(info.value?.desc || '').replace(/<[^>]+>/g, '').trim())
// 简介超过 90 字才给「展示更多介绍」按钮，短简介直接全展示
const descLong = computed(() => desc.value.length > 90)

// webUrl：后台填的官网可能是裸域名（www.xxx.com），补上协议再用
const webUrl = computed(() => {
  const w = String(info.value?.web || '').trim()
  if (!w) return ''
  return /^https?:\/\//i.test(w) ? w : `https://${w}`
})

// openWeb：点「进入品牌官网」先提示外链风险，确认后新窗口打开（对齐参考站口径）
function openWeb() {
  const w = webUrl.value
  if (!w) return
  if (!import.meta.client) return
  if (window.confirm(`温馨提示\n即将跳转到第三方网站，请注意您的账号和财产安全。\n${w}`)) {
    window.open(w, '_blank', 'noopener')
  }
}

// onFollow：点「关注店铺」切换关注状态；未登录先去登录再回本页
async function onFollow() {
  if (!loggedIn.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
    return
  }
  try {
    await apiPost('/api/webStore/follow', { seller_id: id.value, type: isFollow.value ? 2 : 1 })
    await refreshStoreDetail()
  } catch (e: any) {
    if (import.meta.client) alert(e?.message || '操作失败')
  }
}
</script>

<style scoped>
.sb {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

/* ---------- 品牌信息条 ---------- */
.sb-info {
  display: flex;
  align-items: center;
  gap: 20px;
  padding: 18px 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sb-info__logo {
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 168px;
  height: 100px;
  padding-right: 20px;
  border-right: 1px solid var(--c-line-2);
}
.sb-info__logo img {
  max-width: 148px;
  max-height: 88px;
  object-fit: contain;
  display: block;
}
.sb-info__ph {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 88px;
  height: 88px;
  border-radius: var(--r-md);
  background: linear-gradient(135deg, var(--c-accent-soft), var(--c-blue-soft));
  color: var(--c-accent);
  font-size: 34.5px;
  font-weight: 700;
}
.sb-info__main {
  flex: 1 1 auto;
  min-width: 0;
}
.sb-info__top {
  display: flex;
  align-items: baseline;
  gap: 14px;
  flex-wrap: wrap;
}
.sb-info__name {
  margin: 0;
  color: var(--c-ink);
  font-size: 21.5px;
  font-weight: 600;
  line-height: 1.4;
}
.sb-info__desc {
  display: -webkit-box;
  overflow: hidden;
  margin: 10px 0 0;
  color: var(--c-muted);
  font-size: 14px;
  line-height: 1.9;
  word-break: break-word;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}
.sb-info__desc.is-open {
  -webkit-line-clamp: unset;
  display: block;
}
.sb-info__desc.is-empty {
  color: var(--c-label);
}
.sb-info__more {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-top: 6px;
  padding: 0;
  border: 0;
  background: none;
  color: var(--c-accent);
  font-family: inherit;
  font-size: 13px;
  cursor: pointer;
}
.sb-info__more-ico {
  width: 13px;
  height: 13px;
  transition: transform 0.2s ease;
}
.sb-info__more-ico.is-open {
  transform: rotate(180deg);
}

/* ---------- 标题行右侧：关注店铺 · 商家店铺/商家目录 · 进入品牌官网 ---------- */
.sb-acts {
  display: flex;
  align-items: center;
  gap: 18px;
  margin-left: auto;
  flex: 0 0 auto;
}
/* sb-link：右侧三个入口统一用纯文字链接，与店名同一行、靠卡片右边 */
.sb-link {
  padding: 0;
  border: 0;
  background: none;
  color: var(--c-accent);
  font-family: inherit;
  font-size: 13.5px;
  white-space: nowrap;
  text-decoration: none;
  cursor: pointer;
  transition: var(--ease);
}
.sb-link:hover {
  color: var(--c-accent-dark);
  text-decoration: underline;
}
/* 已关注：灰掉，避免和主色入口抢视觉 */
.sb-link.is-on {
  color: var(--c-muted);
}

@media (max-width: 760px) {
  .sb-info {
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px;
  }
  .sb-info__logo {
    width: 100%;
    height: auto;
    padding: 0 0 10px;
    border-right: 0;
    border-bottom: 1px solid var(--c-line-2);
  }
  .sb-info__logo img {
    max-height: 64px;
  }
  .sb-info__name {
    font-size: 18.5px;
  }
  /* 窄屏：右侧三个入口整组落到店名下面一行，靠左排 */
  .sb-acts {
    width: 100%;
    margin-left: 0;
    padding-top: 6px;
    gap: 14px;
  }
}
</style>
