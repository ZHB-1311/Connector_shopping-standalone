<template>
  <!-- 诚信档案：紧凑横排卡片（身份 / 评分 / 档案明细三栏），减少纵向占用 -->
  <StoreModuleCard title="诚信档案" subtitle="平台认证商家信息">
    <div class="sm-profile">
      <!-- 身份区 -->
      <div class="sm-profile__shop">
        <span class="sm-profile__logo">
          <img v-if="logo && !logoFail" :src="logo" :alt="info?.name" @error="logoFail = true">
          <span v-else class="sm-profile__ph">{{ (info?.name || '?').slice(0, 1) }}</span>
        </span>
        <div class="sm-profile__txt">
          <h3 class="sm-profile__name" :title="info?.name">{{ info?.name || '—' }}</h3>
          <div class="sm-profile__tags">
            <span class="sm-profile__type">{{ shopType }}</span>
            <span class="sm-profile__verify">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v5.5c0 4.3-3 8-7 9.5-4-1.5-7-5.2-7-9.5V6z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /><path d="m8.8 12 2.2 2.2 4.2-4.4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
              {{ isCompany ? '已核验营业执照' : '已实名认证' }}
            </span>
          </div>
        </div>
      </div>

      <!-- 评分区 -->
      <div class="sm-profile__score">
        <div class="sm-profile__score-item"><b class="num">{{ fmtScore(info?.score) }}</b><span>综合评分</span></div>
        <div class="sm-profile__score-item"><b class="num">{{ fmtScore(info?.desc_match) }}</b><span>描述相符</span></div>
        <div class="sm-profile__score-item"><b class="num">{{ fmtScore(info?.seller_service) }}</b><span>服务态度</span></div>
        <div class="sm-profile__score-item"><b class="num">{{ fmtScore(info?.express_service) }}</b><span>物流服务</span></div>
      </div>

      <!-- 明细区 -->
      <dl class="sm-profile__meta">
        <div class="sm-profile__meta-row">
          <dt>关注 / 浏览</dt>
          <dd><span class="num">{{ info?.follow_num || 0 }}</span> 人关注 · <span class="num">{{ info?.view || 0 }}</span> 次浏览</dd>
        </div>
        <div v-if="info?.create_time" class="sm-profile__meta-row">
          <dt>入驻时间</dt>
          <dd class="num">{{ String(info.create_time).slice(0, 10) }}</dd>
        </div>
        <div class="sm-profile__meta-row">
          <dt>主营范围</dt>
          <dd>{{ info?.ys || info?.cname || '电子元器件' }}</dd>
        </div>
        <div class="sm-profile__meta-row">
          <dt>所在地</dt>
          <dd>{{ info?.address || '暂未填写' }}</dd>
        </div>
      </dl>
    </div>
  </StoreModuleCard>
</template>

<script setup lang="ts">
// StoreModuleProfile：店铺「诚信档案」展示组件，含身份、评分与档案明细
import StoreModuleCard from '~/components/store-modules/StoreModuleCard.vue'

// props：info 为店铺详情，字段含 shop_logo/name/score/type_id 等
const props = defineProps<{ info?: any }>()

// logoFail：图片加载失败标志，失败后回退成店名首字占位
const logoFail = ref(false)

// logo：店铺 LOGO 地址，去空白
const logo = computed(() => String(props.info?.shop_logo || '').trim())
// isCompany：type_id=2 为企业用户
const isCompany = computed(() => Number(props.info?.type_id) === 2)
// shopType：企业用户 / 个人用户
const shopType = computed(() => (isCompany.value ? '企业用户' : '个人用户'))

// fmtScore：评分格式化，非法值或非正数显示暂无，避免破折号显得残缺
function fmtScore(v: any) {
  // 转数字
  const n = Number(v)
  // 有限且大于 0 才保留一位小数
  return Number.isFinite(n) && n > 0 ? n.toFixed(1) : '暂无'
}
</script>

<style scoped>
.sm-profile { display: grid; grid-template-columns: 1.1fr 1fr 1.4fr; gap: 14px; align-items: center; }
.sm-profile__shop { display: flex; align-items: center; gap: 10px; min-width: 0; }
.sm-profile__logo { display: inline-flex; flex: 0 0 auto; align-items: center; justify-content: center; width: 48px; height: 48px; overflow: hidden; border: 1px solid #e4eaf1; border-radius: 6px; background: #f7f9fc; }
.sm-profile__logo img { display: block; width: 100%; height: 100%; object-fit: contain; }
.sm-profile__ph { display: inline-flex; align-items: center; justify-content: center; width: 100%; height: 100%; background: linear-gradient(135deg, #e9f1fc, #dbeafe); color: #0b78c8; font-size: 20px; font-weight: 700; }
.sm-profile__txt { min-width: 0; }
.sm-profile__name { overflow: hidden; margin: 0 0 5px; color: #16324d; font-size: 15px; font-weight: 700; line-height: 1.35; white-space: nowrap; text-overflow: ellipsis; }
.sm-profile__tags { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.sm-profile__type { padding: 1px 7px; border-radius: 3px; background: #eaf6fe; color: #0094e7; font-size: 11.5px; }
.sm-profile__verify { display: inline-flex; align-items: center; gap: 3px; color: #0f8a4d; font-size: 11.5px; }
.sm-profile__verify svg { flex: 0 0 auto; width: 13px; height: 13px; }
.sm-profile__score { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px; }
.sm-profile__score-item { display: flex; flex-direction: column; align-items: center; gap: 1px; padding: 7px 2px; border-radius: 4px; background: #f5f9fd; white-space: nowrap; }
.sm-profile__score-item b { color: #c2410c; font-family: var(--font-mono); font-size: 15px; font-weight: 700; line-height: 1.2; }
.sm-profile__score-item span { color: #8b98a9; font-size: 11px; }
.sm-profile__meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 3px 12px; margin: 0; }
.sm-profile__meta-row { display: flex; gap: 6px; font-size: 12.5px; line-height: 1.6; }
.sm-profile__meta-row dt { flex: 0 0 auto; color: #8b98a9; }
.sm-profile__meta-row dd { flex: 1; min-width: 0; overflow: hidden; margin: 0; color: #5a6b80; white-space: nowrap; text-overflow: ellipsis; }
@media (max-width: 1100px) {
  .sm-profile { grid-template-columns: 1fr 1fr; }
  .sm-profile__meta { grid-column: 1 / -1; grid-template-columns: repeat(4, minmax(0, 1fr)); }
}
@media (max-width: 760px) {
  .sm-profile { grid-template-columns: 1fr; gap: 10px; }
  .sm-profile__score { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .sm-profile__meta { grid-template-columns: 1fr; }
}
</style>
