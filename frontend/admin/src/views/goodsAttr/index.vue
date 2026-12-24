<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">商品属性模板</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="模板名称" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="模板名称" min-width="200" show-overflow-tooltip />
      <el-table-column prop="cid" label="分类ID" width="100">
        <template #default="{ row }">{{ cateName(row.cid) }}</template>
      </el-table-column>
      <el-table-column prop="value" label="属性值(JSON)" min-width="280" show-overflow-tooltip>
        <template #default="{ row }">
          <span style="color:#909399">{{ String(row.value || '').slice(0, 80) }}{{ (row.value || '').length > 80 ? '…' : '' }}</span>
        </template>
      </el-table-column>
      <el-table-column prop="sort" label="排序" width="90" />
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 商品属性模板'" width="640px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="模板名称" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="所属分类" prop="cid">
          <el-select v-model="form.cid" style="width:100%" placeholder="选择分类">
            <el-option v-for="c in cates" :key="c.id" :label="c.name" :value="c.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="排序" prop="sort"><el-input-number v-model="form.sort" :min="0" /></el-form-item>
        <el-form-item label="属性值" prop="value">
          <el-input v-model="form.value" type="textarea" :rows="8" placeholder='JSON，例如 [{"name":"颜色","values":["红","蓝"]}]' />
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
import { ref, onMounted } from 'vue'
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
import { useCrudPage } from '@/composables/useCrudPage'
import request from '@/utils/request'

const fields = [
  { key: 'name', label: '模板名称', type: 'text', required: true },
  { key: 'cid', label: '所属分类', type: 'number', required: true, default: 0 },
  { key: 'sort', label: '排序', type: 'number', required: true, default: 0 },
  { key: 'value', label: '属性值', type: 'text', required: true, default: '' }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/admin/goodsAttr/index',
  addUrl: '/admin/goodsAttr/add',
  editUrl: '/admin/goodsAttr/edit',
  delUrl: '/admin/goodsAttr/del',
  delMethod: 'query',
  searchKey: 'name',
  formFields: fields
})

const cates = ref([])
function cateName(id) {
  const c = cates.value.find((x) => x.id === id)
  return c ? c.name : (id || '-')
}
onMounted(async () => {
  // useCrudPage 已自动调用 load()，这里只补充拉取分类
  try {
    const res = await request.get('/admin/goodsCate/index', { params: { page: 1, limit: 200 } })
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    cates.value = arr
  } catch (e) { /* ignore */ }
})
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
