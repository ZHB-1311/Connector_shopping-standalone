<template>
  <div class="m-page">
    <div class="cards">
      <div v-for="c in cards" :key="c.label" class="card">
        <div class="card__head">
          <span class="card__label">{{ c.label }}</span>
          <span class="card__icon" :style="{ background: c.bg, color: c.color }">
            <el-icon><component :is="c.icon" /></el-icon>
          </span>
        </div>
        <div class="card__value">{{ c.value }}</div>
        <div class="card__foot">
          <span>环比 {{ c.ratio }}</span>
        </div>
      </div>
    </div>

    <div class="m-panel chart-panel">
      <div class="panel-head">
        <h3>近 15 日订单趋势</h3>
        <span class="sub">订单量 / 销售额</span>
      </div>
      <div v-loading="loading" class="chart">
        <div v-for="(day, i) in timeline" :key="day" class="bar-col">
          <div class="bar-wrap">
            <div class="bar bar--num" :style="{ height: barHeight(numData[i], maxNum) }" :title="`订单量 ${numData[i] || 0}`" />
            <div class="bar bar--amount" :style="{ height: barHeight(amountData[i], maxAmount) }" :title="`销售额 ${amountData[i] || 0}`" />
          </div>
          <div class="bar-label">{{ day.slice(5) }}</div>
        </div>
        <el-empty v-if="!timeline.length && !loading" description="暂无数据" :image-size="60" />
      </div>
      <div class="legend">
        <span><i class="dot dot--num" />订单量</span>
        <span><i class="dot dot--amount" />销售额</span>
      </div>
    </div>

    <div class="m-panel tips">
      <h3>快捷入口</h3>
      <div class="quick">
        <el-button type="primary" @click="$router.push('/goods/index')">商品管理</el-button>
        <el-button @click="$router.push('/goods/add')">添加商品</el-button>
        <el-button @click="$router.push('/goods/index?tab=5')">回收站</el-button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { Money, Wallet, TrendCharts, ShoppingCart } from '@element-plus/icons-vue'
import request from '@/utils/request'

const loading = ref(false)
const sell = ref({})
const order = ref({})
const timeline = ref([])
const numData = ref([])
const amountData = ref([])

const cards = computed(() => [
  { label: '今日销售额', value: money(sell.value.yesterdayData), ratio: ratio(sell.value.dayRatio), icon: Money, bg: '#ecf5ff', color: '#409eff' },
  { label: '本月销售额', value: money(sell.value.monthData), ratio: ratio(sell.value.weekRatio), icon: TrendCharts, bg: '#f0f9eb', color: '#67c23a' },
  { label: '今日订单量', value: num(order.value.yesterdayData), ratio: ratio(order.value.dayRatio), icon: ShoppingCart, bg: '#fdf6ec', color: '#e6a23c' },
  { label: '本月订单量', value: num(order.value.monthData), ratio: ratio(order.value.weekRatio), icon: Wallet, bg: '#f4f4f5', color: '#909399' }
])

const maxNum = computed(() => Math.max(1, ...numData.value.map((n) => Number(n) || 0)))
const maxAmount = computed(() => Math.max(1, ...amountData.value.map((n) => Number(n) || 0)))

function money(v) { return '¥' + Number(v || 0).toFixed(2) }
function num(v) { return Number(v || 0) }
function ratio(v) { return v === '--' || v === null || v === undefined ? '--' : v + '%' }
function barHeight(v, max) {
  const h = Math.round((Number(v) || 0) / max * 100)
  return (h < 2 && Number(v) > 0 ? 2 : h) + '%'
}

async function load() {
  loading.value = true
  try {
    const d = await request.get('/merchant/index/home')
    sell.value = d?.sellData || {}
    order.value = d?.orderData || {}
    const chart = d?.orderChartsData || {}
    timeline.value = chart.timeLine || []
    numData.value = chart.numData || []
    amountData.value = chart.amountData || []
  } catch (e) { /* 拦截器已提示 */ } finally { loading.value = false }
}
onMounted(load)
</script>

<style scoped>
.cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.card { background: #fff; border: 1px solid var(--m-border); border-radius: 3px; padding: 14px 16px; }
.card__head { display: flex; align-items: center; justify-content: space-between; }
.card__label { color: #606266; }
.card__icon { width: 34px; height: 34px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-size: 18px; }
.card__value { font-size: 26px; font-weight: 600; margin-top: 8px; color: #303133; }
.card__foot { margin-top: 6px; color: #909399; font-size: 12px; }

.chart-panel { margin-top: 12px; }
.panel-head { display: flex; align-items: baseline; gap: 10px; }
.panel-head h3, .tips h3 { margin: 0 0 10px; font-size: 15px; color: #303133; }
.sub { color: #909399; font-size: 12px; }
.chart { display: flex; align-items: flex-end; gap: 8px; height: 220px; padding: 10px 4px 0; border-bottom: 1px solid #ebeef5; position: relative; }
.bar-col { flex: 1; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; min-width: 0; }
.bar-wrap { width: 100%; height: 100%; display: flex; align-items: flex-end; justify-content: center; gap: 3px; }
.bar { width: 38%; max-width: 14px; border-radius: 2px 2px 0 0; transition: height .3s; }
.bar--num { background: #409eff; }
.bar--amount { background: #a0cfff; }
.bar-label { font-size: 11px; color: #909399; margin-top: 6px; white-space: nowrap; transform: scale(.92); }
.legend { display: flex; gap: 16px; justify-content: flex-end; color: #909399; font-size: 12px; margin-top: 8px; }
.dot { display: inline-block; width: 8px; height: 8px; border-radius: 2px; margin-right: 5px; }
.dot--num { background: #409eff; }
.dot--amount { background: #a0cfff; }
.tips { margin-top: 12px; }
.quick { display: flex; gap: 10px; }
</style>
