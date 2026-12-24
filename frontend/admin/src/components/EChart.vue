<template>
  <div ref="el" class="e-chart" :style="{ width: '100%', height }"></div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, onActivated, onDeactivated, watch, nextTick } from 'vue'
import * as echarts from 'echarts'

// 通用 ECharts 容器：传 option 即可，自动初始化/更新/自适应宽度，兼容 keep-alive 标签缓存。
const props = defineProps({
  option: { type: Object, default: () => ({}) },
  height: { type: String, default: '300px' }
})

const el = ref()
let chart = null

function render() {
  if (!el.value) return
  if (!chart) chart = echarts.init(el.value)
  chart.setOption(props.option || {}, true)
}
function resize() { if (chart) chart.resize() }

onMounted(() => { nextTick(render); window.addEventListener('resize', resize) })
onActivated(() => { nextTick(() => { render(); resize() }) })
onDeactivated(() => { /* 保留实例，激活时 resize */ })
onBeforeUnmount(() => {
  window.removeEventListener('resize', resize)
  if (chart) { chart.dispose(); chart = null }
})
watch(() => props.option, () => render(), { deep: true })
</script>

<style scoped>
.e-chart { min-height: 120px; }
</style>
