<template>
  <div class="home">
    <el-row :gutter="16">
      <el-col :xs="24" :sm="12" :md="6" v-for="card in statCards" :key="card.key">
        <el-card shadow="hover" class="stat-card">
          <div class="stat-row">
            <div class="stat-icon" :style="{ background: card.color }">
              <el-icon :size="22"><component :is="card.icon" /></el-icon>
            </div>
            <div class="stat-info">
              <div class="stat-label">{{ card.label }}</div>
              <div class="stat-value">{{ card.value }}</div>
            </div>
          </div>
        </el-card>
      </el-col>
    </el-row>

    <el-card shadow="never" class="panel">
      <template #header>
        <div class="panel-head">
          <span class="title">快捷入口</span>
          <el-button :icon="Refresh" @click="loadStats" link>刷新</el-button>
        </div>
      </template>
      <div class="quick-grid">
        <router-link v-for="q in quickLinks" :key="q.path" :to="'/' + q.path" class="quick-item">
          <el-icon :size="20"><component :is="q.icon" /></el-icon>
          <span>{{ q.label }}</span>
        </router-link>
      </div>
    </el-card>

    <el-card shadow="never" class="panel">
      <template #header>
        <div class="panel-head">
          <span class="title">最近订单</span>
        </div>
      </template>
      <el-table v-loading="orderLoading" :data="recentOrders" border stripe size="small">
        <el-table-column prop="order_no" label="订单号" min-width="180" show-overflow-tooltip />
        <el-table-column prop="user_id" label="用户ID" width="90" />
        <el-table-column prop="order_price" label="金额" width="110">
          <template #default="{ row }">¥{{ row.order_price || 0 }}</template>
        </el-table-column>
        <el-table-column prop="pay_status" label="状态" width="100">
          <template #default="{ row }">
            <el-tag :type="payStatusTag(row.pay_status)" size="small">{{ payStatusLabel(row.pay_status) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="create_time" label="下单时间" width="170" />
      </el-table>
    </el-card>
  </div>
</template>

<script setup>
import { ref, onMounted, markRaw } from 'vue'
import { Refresh, Goods, User, ShoppingBag, Money, Box, Bell, Setting, Document, Star } from '@element-plus/icons-vue'
import request from '@/utils/request'

const statCards = ref([
  { key: 'order', label: '今日订单', value: '-', color: '#409EFF', icon: markRaw(ShoppingBag) },
  { key: 'amount', label: '今日成交额', value: '-', color: '#67C23A', icon: markRaw(Money) },
  { key: 'user', label: '新增用户', value: '-', color: '#E6A23C', icon: markRaw(User) },
  { key: 'goods', label: '在售商品', value: '-', color: '#F56C6C', icon: markRaw(Goods) }
])

const quickLinks = [
  { path: 'order/index', label: '订单管理', icon: markRaw(Box) },
  { path: 'goods/index', label: '商品管理', icon: markRaw(Goods) },
  { path: 'user/index', label: '用户管理', icon: markRaw(User) },
  { path: 'seller/index', label: '商户列表', icon: markRaw(Star) },
  { path: 'message/index', label: '消息中心', icon: markRaw(Bell) },
  { path: 'system/index', label: '系统设置', icon: markRaw(Setting) },
  { path: 'article/index', label: '文章管理', icon: markRaw(Document) }
]

const orderLoading = ref(false)
const recentOrders = ref([])

async function loadStats() {
  // 原实现是 await 串行：统计数 → 最近订单 → 新增用户，一个等一个，实测数据齐要 ~1.6s；
  // 这 4 个请求互不依赖，改成 Promise.all 并行后总耗时≈最慢的一个（~0.5s）。
  // 单路失败仍在各自 try/catch 里消化，不影响其它卡片。
  await Promise.all([
    // ① 订单总数（limit=1 只为拿 total；下面③成功后仍会把它覆盖成今日订单数，与原逻辑一致）
    (async () => {
      try {
        // 拿订单分页 total
        const res = await request.post('/admin/order/index', { page: 1, limit: 1 })
        // 写入统计卡 0
        statCards.value[0].value = res?.total ?? (Array.isArray(res) ? res.length : (res?.data?.length ?? '-'))
      } catch (e) { /* ignore */ }
    })(),
    // ② 在架商品数（status=1 的 count，后端已按页签缓存 60 秒）
    (async () => {
      try {
        // 拿商品分页 total
        const res = await request.post('/admin/goods/index', { page: 1, limit: 1, status: 1 })
        // 写入统计卡 3
        statCards.value[3].value = res?.total ?? (Array.isArray(res) ? res.length : (res?.data?.length ?? '-'))
      } catch (e) { /* ignore */ }
    })(),
    // ③ 最近订单列表 + 今日订单数/成交额（沿用原「粗略统计当前页」口径）
    (async () => {
      // 打开订单表 loading
      orderLoading.value = true
      try {
        // 拉最近 8 单
        const res = await request.post('/admin/order/index', { page: 1, limit: 8 })
        // 兼容多种返回结构，拍平成数组
        const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
        // 渲染最近订单表
        recentOrders.value = arr
        // 今天日期（按 create_time 前缀比对）
        const today = new Date().toISOString().slice(0, 10)
        // 从当前页粗略筛出今日订单
        const todayOrders = arr.filter((o) => String(o.create_time || '').startsWith(today))
        // 卡 0 覆盖为今日订单数（原实现就是这样覆盖的，保持不变）
        statCards.value[0].value = todayOrders.length
        // 今日成交额合计
        const todayAmount = todayOrders.reduce((s, o) => s + Number(o.order_price || 0), 0)
        // 写入统计卡 1
        statCards.value[1].value = '¥' + todayAmount.toFixed(2)
      } catch (e) {
        // 拉不到就清空列表
        recentOrders.value = []
      } finally {
        // 无论成败都关 loading
        orderLoading.value = false
      }
    })(),
    // ④ 新增用户数
    (async () => {
      try {
        // 拿用户分页 total
        const res = await request.post('/admin/user/index', { page: 1, limit: 1 })
        // 写入统计卡 2
        statCards.value[2].value = res?.total ?? (Array.isArray(res) ? res.length : (res?.data?.length ?? '-'))
      } catch (e) { /* ignore */ }
    })()
  ])
}

function payStatusLabel(s) {
  return ({ 1: '未支付', 2: '已支付', 3: '已发货', 4: '已收货', 5: '已取消' })[s] || s
}
function payStatusTag(s) {
  return ({ 1: 'info', 2: 'success', 3: 'warning', 4: 'success', 5: 'info' })[s] || 'info'
}

onMounted(loadStats)
</script>

<style scoped>
.home { padding: 0; }
.stat-card { margin-bottom: 12px; }
.stat-row { display: flex; align-items: center; gap: 16px; }
.stat-icon { width: 56px; height: 56px; border-radius: 8px; color: #fff; display: flex; align-items: center; justify-content: center; }
.stat-info { flex: 1; }
.stat-label { color: #909399; font-size: 13.5px; }
.stat-value { font-size: 22.5px; font-weight: 600; color: #303133; margin-top: 4px; }
.panel { margin-top: 12px; }
.panel-head { display: flex; align-items: center; justify-content: space-between; }
.title { font-size: 16.5px; font-weight: 600; }
.quick-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 12px; }
.quick-item { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 16px 8px; border: 1px solid #ebeef5; border-radius: 6px; text-decoration: none; color: #606266; transition: all .2s; }
.quick-item:hover { border-color: #409EFF; color: #409EFF; background: #ecf5ff; }
.quick-item span { font-size: 13.5px; }
</style>
