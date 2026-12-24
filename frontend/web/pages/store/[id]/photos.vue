<template>
  <div class="container sph">
    <section class="sph-card">
      <header class="sph-card__hd">
        <h2 class="u-section-title">公司相册</h2>
        <span class="sph-card__hint">{{ photos.length ? `共 ${photos.length} 张` : '' }}</span>
      </header>

      <ul v-if="photos.length" class="sph-list">
        <li v-for="(p, i) in photos" :key="i" class="sph-item">
          <button class="sph-item__btn" type="button" @click="lightbox = p">
            <img v-if="!imgFail[i]" :src="p" alt="公司相册" loading="lazy" @error="imgFail[i] = true" />
            <span v-else class="sph-item__ph">
              <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="13" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><circle cx="9" cy="10.5" r="1.6" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="m4.5 17 4.6-4.2 3.4 3 3-2.6 4 3.8" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </span>
          </button>
        </li>
      </ul>
      <p v-else class="sph-empty">该店铺暂未上传相册</p>
    </section>

    <div v-if="lightbox" class="sph-lb" @click="lightbox = ''">
      <img :src="lightbox" alt="相册预览" />
    </div>
  </div>
</template>

<script setup lang="ts">
// 品牌专区/行业期刊仅 管理员(group_id=1)/运维(2) 可见
definePageMeta({ middleware: 'staff', storeSite: true })
const route = useRoute()
const id = computed(() => Number(route.params.id))

const { data } = await useAsyncData(`store-photos-${id.value}`, async () => {
  try {
    return await apiGet<any>('/api/webStore/photos', { id: id.value })
  } catch {
    return {}
  }
})

const photos = computed<string[]>(() => {
  const info = data.value?.info
  const s = info?.spics
  if (Array.isArray(s) && s.length) return s.filter(Boolean)
  const p = info?.shop_pic
  if (Array.isArray(p) && p.length) return p.filter(Boolean)
  if (typeof p === 'string' && p) return [p]
  return []
})

const imgFail = ref<Record<number, boolean>>({})
const lightbox = ref('')
</script>

<style scoped>
.sph {
  min-width: 0;
  padding: 16px 0 30px;
}
.sph-card {
  padding: 22px 24px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sph-card__hd {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  margin-bottom: 16px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--c-line-2);
}
.sph-card__hd .u-section-title {
  font-size: 18.5px;
  padding-left: 12px;
}
.sph-card__hd .u-section-title::before {
  width: 3px;
  height: 18px;
}
.sph-card__hint {
  margin-left: auto;
  color: var(--c-label);
  font-size: 13px;
}

.sph-list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 14px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.sph-item__btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  aspect-ratio: 4 / 3;
  padding: 0;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
  cursor: zoom-in;
  overflow: hidden;
  transition: var(--ease);
}
.sph-item__btn:hover {
  border-color: var(--c-accent);
  box-shadow: var(--sh-soft);
}
.sph-item__btn img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transition: transform 0.4s ease;
}
.sph-item__btn:hover img {
  transform: scale(1.05);
}
.sph-item__ph {
  display: inline-flex;
  width: 34px;
  height: 34px;
  color: var(--c-label);
  opacity: 0.45;
}
.sph-item__ph svg {
  width: 100%;
  height: 100%;
}

.sph-empty {
  margin: 0;
  padding: 70px 0;
  color: var(--c-label);
  font-size: 14px;
  text-align: center;
}

.sph-lb {
  position: fixed;
  inset: 0;
  z-index: 99999;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px;
  background: rgba(0, 0, 0, 0.82);
  cursor: zoom-out;
}
.sph-lb img {
  max-width: 92vw;
  max-height: 92vh;
  object-fit: contain;
  border-radius: var(--r-xs);
  background: #fff;
}

@media (max-width: 760px) {
  .sph-card {
    padding: 16px;
  }
  .sph-list {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }
}
</style>
