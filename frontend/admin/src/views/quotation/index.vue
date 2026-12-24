<template>
  <DataTable :data="list" :loading="loading" :total="total" :page="page" :page-size="pageSize"
    @change="onPagerChange">
    <template #toolbar>
      <span class="title">报价单管理</span>
      <div class="ops">
        <el-input v-model="keyword" placeholder="报价单号 / 供应商" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-select v-model="status" placeholder="全部状态" clearable style="width:130px" @change="reload">
          <el-option v-for="(t, v) in statusMap" :key="v" :label="t.label" :value="Number(v)" />
        </el-select>
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </template>

    <el-table-column prop="id" label="ID" width="70" />
    <el-table-column prop="quotation_no" label="报价单号" min-width="170" show-overflow-tooltip />
    <el-table-column prop="purchase_title" label="关联求购" min-width="180" show-overflow-tooltip />
    <el-table-column prop="supplier_name" label="供应商" min-width="160" show-overflow-tooltip />
    <el-table-column prop="supplier_phone" label="联系电话" width="130" />
    <el-table-column prop="total_amount" label="报价总额" width="110">
      <template #default="{ row }">￥{{ row.total_amount }}</template>
    </el-table-column>
    <el-table-column prop="status" label="状态" width="100">
      <template #default="{ row }">
        <el-tag :type="statusMap[row.status]?.type || 'info'">{{ statusMap[row.status]?.label || '未知' }}</el-tag>
      </template>
    </el-table-column>
    <el-table-column prop="created_at" label="创建时间" width="170" />
    <el-table-column label="操作" width="200" fixed="right">
      <template #default="{ row }">
        <el-button link type="primary" @click="openDetail(row)">详情</el-button>
        <el-button v-if="row.status === 1" link type="success" @click="check(row, 2)">确认</el-button>
        <el-button v-if="row.status === 1" link type="warning" @click="check(row, 3)">拒绝</el-button>
        <el-button link type="danger" @click="remove(row)">删除</el-button>
      </template>
    </el-table-column>
  </DataTable>

  <el-dialog v-model="detailVisible" title="报价单详情" width="1000px">
    <el-descriptions :column="2" border>
      <el-descriptions-item label="报价单号">{{ info?.quotation_no }}</el-descriptions-item>
      <el-descriptions-item label="供应商">{{ info?.supplier_name }}</el-descriptions-item>
      <el-descriptions-item label="联系人">{{ info?.supplier_contact }}</el-descriptions-item>
      <el-descriptions-item label="联系电话">{{ info?.supplier_phone }}</el-descriptions-item>
      <el-descriptions-item label="邮箱">{{ info?.supplier_email }}</el-descriptions-item>
      <el-descriptions-item label="付款方式">{{ info?.payment_terms }}</el-descriptions-item>
      <el-descriptions-item label="含税">{{ info?.tax_included ? '是' : '否' }}</el-descriptions-item>
      <el-descriptions-item label="含运费">{{ info?.freight_included ? '是' : '否' }}</el-descriptions-item>
      <el-descriptions-item label="交货天数">{{ info?.delivery_days }}</el-descriptions-item>
      <el-descriptions-item label="有效期至">{{ info?.valid_until }}</el-descriptions-item>
      <el-descriptions-item label="总金额">￥{{ info?.total_amount }}</el-descriptions-item>
      <el-descriptions-item label="大写金额">{{ info?.amount_in_words }}</el-descriptions-item>
      <el-descriptions-item label="备注" :span="2">{{ info?.remarks || '--' }}</el-descriptions-item>
    </el-descriptions>
    <el-table :data="info?.products || []" border stripe style="margin-top: 12px">
      <el-table-column type="index" label="#" width="60" />
      <el-table-column prop="product_name" label="产品名称" min-width="180" show-overflow-tooltip />
      <el-table-column prop="category_name" label="分类" width="120" />
      <el-table-column prop="unit" label="单位" width="80" />
      <el-table-column prop="quantity" label="数量" width="80" />
      <el-table-column prop="unit_price" label="单价" width="100" />
      <el-table-column prop="amount" label="金额" width="110" />
      <el-table-column prop="remarks" label="备注" min-width="140" show-overflow-tooltip />
    </el-table>
    <div v-if="info?.attachments?.length" style="margin-top: 12px">
      <div style="font-weight: 600; margin-bottom: 6px">附件</div>
      <el-link v-for="a in info.attachments" :key="a.id" :href="a.file_path" target="_blank" style="margin-right: 16px">
        {{ a.file_name }}
      </el-link>
    </div>
  </el-dialog>
</template>

<script setup>
import { ref } from 'vue'
import { Search, Refresh } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'
import { pickList, pickTotal } from '@/utils/list'
import DataTable from '@/components/DataTable.vue'

const statusMap = {
  0: { label: '待提交', type: 'info' },
  1: { label: '待确认', type: 'warning' },
  2: { label: '已确认', type: 'success' },
  3: { label: '已拒绝', type: 'danger' }
}

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const keyword = ref('')
const status = ref('')
const detailVisible = ref(false)
const info = ref(null)

async function load() {
  loading.value = true
  try {
    const d = await request.post('/admin/quotation/index', {
      page: page.value, limit: pageSize.value, keyword: keyword.value, status: status.value
    })
    list.value = pickList(d)
    total.value = pickTotal(d)
  } finally {
    loading.value = false
  }
}
function reload() { page.value = 1; load() }
function onPagerChange(p, s) { page.value = p; pageSize.value = s; load() }
async function openDetail(row) {
  const d = await request.get('/admin/quotation/detail', { params: { id: row.id } })
  info.value = d?.info || null
  detailVisible.value = true
}
async function check(row, s) {
  await request.post('/admin/quotation/check', { id: row.id, status: s })
  ElMessage.success('操作成功')
  load()
}
async function remove(row) {
  await ElMessageBox.confirm('确认删除该报价单？', '提示', { type: 'warning' })
  await request.post('/admin/quotation/del', { id: row.id })
  ElMessage.success('删除成功')
  load()
}
load()
</script>

<style scoped>
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
</style>
