<template>
  <!-- 联系我们：紧凑双列联系信息 + 快捷入口，缺失字段显示「暂未填写」 -->
  <StoreModuleCard id="contact" title="联系我们" subtitle="在线咨询与联系方式">
    <dl class="sm-contact__rows">
      <div class="sm-contact__row">
        <dt>联系人</dt>
        <dd>{{ contactText }}</dd>
      </div>
      <div class="sm-contact__row">
        <dt>电话</dt>
        <dd>
          <a v-if="tels" :href="`tel:${tels.split(' / ')[0]}`">{{ tels }}</a>
          <span v-else class="sm-contact__none">暂未填写</span>
        </dd>
      </div>
      <div class="sm-contact__row">
        <dt>QQ</dt>
        <dd>
          <span v-if="info?.qq" class="num">{{ info.qq }}</span>
          <span v-else class="sm-contact__none">暂未填写</span>
        </dd>
      </div>
      <div class="sm-contact__row">
        <dt>邮箱</dt>
        <dd>
          <a v-if="info?.email" :href="`mailto:${info.email}`">{{ info.email }}</a>
          <span v-else class="sm-contact__none">暂未填写</span>
        </dd>
      </div>
      <div class="sm-contact__row">
        <dt>官网</dt>
        <dd>
          <a v-if="hasWeb" :href="webUrl" target="_blank" rel="noopener nofollow">{{ info.web }}</a>
          <span v-else class="sm-contact__none">暂未填写</span>
        </dd>
      </div>
      <div class="sm-contact__row">
        <dt>地址</dt>
        <dd>{{ info?.address || '暂未填写' }}</dd>
      </div>
      <div class="sm-contact__row">
        <dt>成立时间</dt>
        <dd>
          <span v-if="info?.cdate" class="num">{{ info.cdate }}</span>
          <span v-else class="sm-contact__none">暂未填写</span>
        </dd>
      </div>
    </dl>
    <div class="sm-contact__ops">
      <NuxtLink class="sm-contact__btn sm-contact__btn--main" :to="`/store/${id}/product`">进入产品中心</NuxtLink>
      <a v-if="hasWeb" class="sm-contact__btn" :href="webUrl" target="_blank" rel="noopener noreferrer">访问官方网站</a>
      <NuxtLink class="sm-contact__btn" :to="`/store/${id}/about`">返回店铺首页</NuxtLink>
    </div>
  </StoreModuleCard>
</template>

<script setup lang="ts">
// StoreModuleContact：商户端「联系方式与官网」模块的前台展示，只做展示与跳转
import StoreModuleCard from '~/components/store-modules/StoreModuleCard.vue'

// props：id 用来拼产品中心链接，info 为店铺详情
const props = defineProps<{
  // id：店铺 id
  id: number
  // info：店铺详情对象
  info?: any
}>()

// contactText：主联系人与备用联系人合并展示，都为空时显示暂未填写
const contactText = computed(() => {
  // 主联系人去空白
  const a = String(props.info?.contacts || '').trim()
  // 备用联系人去空白
  const b = String(props.info?.contacts1 || '').trim()
  // 用斜杠连接，空数组回落到占位文案
  return [a, b].filter(Boolean).join(' / ') || '暂未填写'
})

// tels：主电话 + 备用电话合并展示
const tels = computed(() => {
  // 主电话取 phone 或旧字段 tel
  const a = String(props.info?.phone || props.info?.tel || '').trim()
  // 备用电话单独取
  const b = String(props.info?.phone1 || '').trim()
  // 用斜杠拼接，空值过滤
  return [a, b].filter(Boolean).join(' / ')
})

// hasWeb：是否有可用的官网地址
const hasWeb = computed(() => {
  // 去空白后的官网
  const w = String(props.info?.web || '').trim()
  // 必须是 http(s) 或常见域名形式
  return /^(https?:\/\/|[\w-]+(\.[\w-]+)+)/i.test(w)
})

// webUrl：官网地址补 http 前缀
const webUrl = computed(() => {
  // 去空白
  const w = String(props.info?.web || '').trim()
  // 空串兜底
  if (!w) return '#'
  // 已是 http(s) 原样返回，否则补 https://
  return /^https?:\/\//i.test(w) ? w : `https://${w}`
})
</script>

<style scoped>
.sm-contact__rows { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 20px; margin: 0; }
.sm-contact__row { display: flex; gap: 10px; padding: 9px 2px; border-bottom: 1px dashed #e4eaf1; }
.sm-contact__row:last-child { border-bottom: 0; }
.sm-contact__row dt { flex: 0 0 60px; color: #8b98a9; font-size: 12.5px; }
.sm-contact__row dd { flex: 1; min-width: 0; margin: 0; color: #16324d; font-size: 13.5px; word-break: break-all; }
.sm-contact__row a { color: #0094e7; text-decoration: none; }
.sm-contact__row a:hover { color: #007fc7; }
.sm-contact__none { color: #a8b4c2; }
.sm-contact__ops { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-top: 12px; }
.sm-contact__btn { display: inline-flex; align-items: center; justify-content: center; min-width: 120px; height: 34px; padding: 0 16px; border: 1px solid #dbe4ee; border-radius: 4px; color: #3d5063; font-size: 12.5px; font-weight: 600; text-decoration: none; transition: var(--ease); }
.sm-contact__btn:hover { border-color: #0094e7; color: #0094e7; }
.sm-contact__btn--main { border-color: #0094e7; background: #0094e7; color: #fff; }
.sm-contact__btn--main:hover { border-color: #007fc7; background: #007fc7; color: #fff; }
@media (max-width: 900px) {
  .sm-contact__rows { grid-template-columns: 1fr; gap: 0; }
}
</style>
