<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">砍价商品</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="商品名" clearable style="width:240px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="商品名" min-width="200" show-overflow-tooltip />
      <el-table-column prop="price" label="原价" width="100">
        <template #default="{ row }">¥{{ row.price || 0 }}</template>
      </el-table-column>
      <el-table-column prop="floor_price" label="底价" width="100">
        <template #default="{ row }">¥{{ row.floor_price || 0 }}</template>
      </el-table-column>
      <el-table-column prop="bargain_num" label="砍价次数" width="100" />
      <el-table-column prop="sales" label="已砍" width="80" />
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="statusTag(row.status)" size="small">{{ statusLabel(row.status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <el-table-column label="操作" width="150" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 砍价商品'" width="560px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="100px" :rules="formRules">
        <el-form-item label="商品名" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="商品ID" prop="goods_id"><el-input-number v-model="form.goods_id" :controls="false" :min="0" style="width:100%" /></el-form-item>
        <el-form-item label="原价" prop="price"><el-input-number v-model="form.price" :controls="false" :min="0" :precision="2" style="width:100%" /></el-form-item>
        <el-form-item label="底价" prop="floor_price"><el-input-number v-model="form.floor_price" :controls="false" :min="0" :precision="2" style="width:100%" /></el-form-item>
        <el-form-item label="砍价次数" prop="bargain_num"><el-input-number v-model="form.bargain_num" :controls="false" :min="0" style="width:100%" /></el-form-item>
        <el-form-item label="开始时间" prop="start_time">
          <el-date-picker v-model="form.start_time" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" style="width:100%" />
        </el-form-item>
        <el-form-item label="结束时间" prop="end_time">
          <el-date-picker v-model="form.end_time" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" style="width:100%" />
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="进行中" :value="1" />
            <el-option label="未开始" :value="2" />
            <el-option label="已结束" :value="3" />
          </el-select>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="save">保存</el-button>
      </template>
    </el-dialog>
  </el-card>
</template>

<script setup>
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
import { useCrudPage } from '@/composables/useCrudPage'

const fields = [
  { key: 'name', label: '商品名', type: 'text', required: true },
  { key: 'goods_id', label: '商品ID', type: 'number', required: true, default: 0 },
  { key: 'price', label: '原价', type: 'number', required: true, default: 0 },
  { key: 'floor_price', label: '底价', type: 'number', required: true, default: 0 },
  { key: 'bargain_num', label: '砍价次数', type: 'number', required: true, default: 0 },
  { key: 'start_time', label: '开始时间', type: 'datetime', required: true },
  { key: 'end_time', label: '结束时间', type: 'datetime', required: true },
  { key: 'status', label: '状态', type: 'select', required: true, default: 1 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/addons/bargain/admin.goods/index',
  addUrl: '/addons/bargain/admin.goods/add',
  editUrl: '/addons/bargain/admin.goods/edit',
  delUrl: '/addons/bargain/admin.goods/del',
  delMethod: 'query',
  searchKey: 'name',
  formFields: fields
})

function statusLabel(s) {
  return ({ 1: '进行中', 2: '未开始', 3: '已结束' })[s] || s
}
function statusTag(s) {
  return s === 1 ? 'success' : 'info'
}
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
