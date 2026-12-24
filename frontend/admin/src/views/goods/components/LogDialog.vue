<template>
  <el-dialog :model-value="modelValue" title="商品操作日志" width="1040px" destroy-on-close
    @update:model-value="(v) => emit('update:modelValue', v)">
    <!-- 筛选：类型 / 商户 / SKU / 时间范围 -->
    <div class="log-filter">
      <div class="field">
        <label>操作类型</label>
        <el-select v-model="filters.type" placeholder="全部类型" clearable style="width:100%">
          <el-option v-for="(label, val) in types" :key="val" :label="label" :value="Number(val)" />
        </el-select>
      </div>
      <div class="field">
        <label>商户</label>
        <SellerSelect v-model="filters.seller_id" />
      </div>
      <div class="field">
        <label>SKU</label>
        <el-input v-model="filters.goods_sku" placeholder="SKU / 料号" clearable @keyup.enter="reload" />
      </div>
      <div class="field field--wide">
        <label>操作时间</label>
        <el-date-picker v-model="dateRange" type="daterange" value-format="YYYY-MM-DD"
          range-separator="~" start-placeholder="开始" end-placeholder="结束" style="width:100%" />
      </div>
      <div class="field field--ops">
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="resetFilters">重置</el-button>
      </div>
    </div>

    <DataTable :data="list" :loading="loading" :total="total" :page="page" :page-size="pageSize"
      height="50vh" empty-text="暂无消息" @change="onPagerChange">
      <template #toolbar>
        <span class="unread">未读：{{ unread }}</span>
        <div class="ops">
          <el-button size="small" @click="markAll">全部已读</el-button>
          <el-dropdown size="small" @command="clean">
            <el-button size="small">清理日志<el-icon><ArrowDown /></el-icon></el-button>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item :command="1">清理 30 天前</el-dropdown-item>
                <el-dropdown-item :command="3">清理 90 天前</el-dropdown-item>
                <el-dropdown-item :command="6">清理 180 天前</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </template>

      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column prop="seller_name" label="商户" width="140" show-overflow-tooltip>
        <template #default="{ row }">{{ row.seller_name || '-' }}</template>
      </el-table-column>
      <el-table-column prop="goods_name" label="商品" min-width="150" show-overflow-tooltip>
        <template #default="{ row }">{{ row.goods_name || '-' }}</template>
      </el-table-column>
      <el-table-column prop="sku" label="SKU" width="140" show-overflow-tooltip />
      <el-table-column prop="content" label="变动内容" min-width="170" show-overflow-tooltip />
      <el-table-column label="类型" width="110">
        <template #default="{ row }">{{ row.type_name || row.type }}</template>
      </el-table-column>
      <el-table-column label="时间" width="170">
        <template #default="{ row }">{{ fmtTime(row.ctime) }}</template>
      </el-table-column>
      <el-table-column label="状态" width="80">
        <template #default="{ row }">
          <el-tag :type="row.is_new ? 'danger' : 'info'" size="small">{{ row.is_new ? '未读' : '已读' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="120" fixed="right">
        <template #default="{ row }">
          <el-button v-if="row.is_new" link type="primary" @click="markOne(row)">已读</el-button>
          <el-button link type="danger" @click="removeOne(row)">删除</el-button>
        </template>
      </el-table-column>
    </DataTable>
  </el-dialog>
</template>

<script setup>
import { ref, reactive, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { ArrowDown, Search, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'
import DataTable from '@/components/DataTable.vue'
import SellerSelect from '@/components/SellerSelect.vue'

// 商品操作日志弹窗（sp_seller_log）。可被商品页复用。
const props = defineProps({
  modelValue: { type: Boolean, default: false }
})
const emit = defineEmits(['update:modelValue'])

const list = ref([])
const total = ref(0)
const unread = ref(0)
const loading = ref(false)
const page = ref(1)
const pageSize = ref(20)

// 类型下拉的选项（中文名）由后端 listlog 下发，避免与 config/logtype.php 漂移
const types = ref({})
const filters = reactive({ type: '', seller_id: '', goods_sku: '' })
const dateRange = ref([])

function fmtTime(t) {
  if (!t) return '-'
  const d = new Date(String(t).replace(/-/g, '/'))
  if (isNaN(d.getTime())) return t
  const p = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`
}

function buildParams() {
  return {
    page: page.value,
    limit: pageSize.value,
    type: filters.type === '' || filters.type === null ? '' : filters.type,
    seller_id: filters.seller_id ?? '',
    goods_sku: filters.goods_sku || '',
    start_date: dateRange.value?.[0] || '',
    end_date: dateRange.value?.[1] || ''
  }
}

async function load() {
  loading.value = true
  try {
    const res = await request.post('/admin/goods/listlog', buildParams())
    list.value = res?.list || res?.data || []
    total.value = Number(res?.total || list.value.length)
    unread.value = Number(res?.unread_count || 0)
    if (res?.types && typeof res.types === 'object') types.value = res.types
  } catch (e) { list.value = []; total.value = 0 } finally { loading.value = false }
}

function onPagerChange(p, s) { page.value = p; pageSize.value = s; load() }
function reload() { page.value = 1; load() }
function resetFilters() {
  filters.type = ''
  filters.seller_id = ''
  filters.goods_sku = ''
  dateRange.value = []
  reload()
}

async function markOne(row) {
  try { await request.post('/admin/goods/markAsRead', { id: row.id }); load() } catch (e) {}
}
async function markAll() {
  try { await request.post('/admin/goods/markAllAsRead', {}); ElMessage.success('已全部标记已读'); load() } catch (e) {}
}
async function removeOne(row) {
  try { await ElMessageBox.confirm('确定删除该条日志？', '提示', { type: 'warning' }) } catch (e) { return }
  try { await request.post('/admin/goods/batchDeleteMessages', { ids: [row.id] }); load() } catch (e) {}
}
async function clean(range) {
  const label = { 1: '30 天前', 3: '90 天前', 6: '180 天前' }[range]
  try { await ElMessageBox.confirm(`确定清理 ${label} 的日志？`, '危险操作', { type: 'warning' }) } catch (e) { return }
  try {
    await request.post('/admin/goods/deleteMessagesByTime', { time_range: range })
    ElMessage.success('清理完成')
    reload()
  } catch (e) {}
}

watch(() => props.modelValue, (v) => { if (v) { resetFilters() } })
</script>

<style scoped>
.unread { font-size: 14.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }

.log-filter {
  display: grid;
  grid-template-columns: 170px 220px 200px minmax(240px, 1fr) auto;
  gap: 12px;
  align-items: end;
  padding-bottom: 12px;
  margin-bottom: 4px;
  border-bottom: 1px solid #ebeef5;
}
.log-filter .field { display: flex; flex-direction: column; gap: 6px; }
.log-filter .field label { font-size: 12.5px; color: #909399; }
.log-filter .field--ops { display: flex; flex-direction: row; gap: 8px; }

@media (max-width: 1100px) {
  .log-filter { grid-template-columns: repeat(2, minmax(180px, 1fr)); }
}
</style>
