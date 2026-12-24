<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">积分商品</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openGoodsForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="商品名" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column label="图片" width="90">
        <template #default="{ row }">
          <el-image v-if="row.image" :src="row.image" fit="cover" style="width:56px;height:56px" preview-teleported />
          <span v-else>-</span>
        </template>
      </el-table-column>
      <el-table-column prop="name" label="商品名" min-width="200" show-overflow-tooltip />
      <el-table-column prop="cate_id" label="分类ID" width="90" />
      <el-table-column prop="integral" label="所需积分" width="110" />
      <el-table-column prop="stock" label="库存" width="80" />
      <el-table-column prop="sales" label="已兑" width="80" />
      <el-table-column prop="is_show" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="row.is_show === 1 ? 'success' : 'info'">{{ row.is_show === 1 ? '上架' : '下架' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <el-table-column label="操作" width="150" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openGoodsForm(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 积分商品'" width="560px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="100px" :rules="formRules">
        <el-form-item label="商品名" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="图片" prop="image">
          <ImageUploader :model-value="form.image ? [form.image] : []" :limit="1" :multiple="false"
            @update:model-value="(v) => form.image = v[0] || ''" />
        </el-form-item>
        <el-form-item label="分类" prop="cate_id">
          <el-select v-model="form.cate_id" style="width:100%" placeholder="请选择（在系统设置-积分商城分类维护）">
            <el-option v-for="c in cateOptions" :key="c.value" :label="c.label" :value="c.value" />
          </el-select>
        </el-form-item>
        <el-form-item label="简介" prop="sdesc"><el-input v-model="form.sdesc" placeholder="列表卡片显示的一句话" /></el-form-item>
        <el-form-item label="详情" prop="desc"><el-input v-model="form.desc" type="textarea" :rows="3" /></el-form-item>
        <el-form-item label="所需积分" prop="integral"><el-input-number v-model="form.integral" :controls="false" :min="0" style="width:100%" /></el-form-item>
        <el-form-item label="库存" prop="stock"><el-input-number v-model="form.stock" :controls="false" :min="0" style="width:100%" /></el-form-item>
        <el-form-item label="每人限购" prop="once_buy_limit"><el-input-number v-model="form.once_buy_limit" :controls="false" :min="0" style="width:100%" /></el-form-item>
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
import ImageUploader from '@/components/ImageUploader.vue'
import request from '@/utils/request'

// 字段与 addons/integral/service/IntegralGoodsService.php 的 add/edit 入参保持一致；
// price 后端固定写 0，is_show/check_status 由后端赋值，均不提交
const fields = [
  { key: 'name', label: '商品名', type: 'text', required: true },
  { key: 'image', label: '图片', type: 'text', required: true },
  { key: 'cate_id', label: '分类', type: 'number', required: true, default: 1 },
  { key: 'sdesc', label: '简介', type: 'text', default: '' },
  { key: 'desc', label: '详情', type: 'text', default: '' },
  { key: 'integral', label: '所需积分', type: 'number', required: true },
  { key: 'stock', label: '库存', type: 'number', required: true, default: 0 },
  { key: 'once_buy_limit', label: '每人限购', type: 'number', default: 0 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm: openCrudForm, save, remove
} = useCrudPage({
  listUrl: '/addons/integral/admin.goods/index',
  addUrl: '/addons/integral/admin.goods/add',
  editUrl: '/addons/integral/admin.goods/edit',
  delUrl: '/addons/integral/admin.goods/del',
  delMethod: 'query',
  searchKey: 'name',
  formFields: fields
})

const cateOptions = ref([])

// loadCateOptions：拉取 base.intcate 解析出的分类下拉， cate_id 是 sp_integral_activity 的必填列
async function loadCateOptions() {
  try {
    const res = await request.get('/addons/integral/admin.goods/getCate')
    cateOptions.value = Array.isArray(res) ? res : (res?.data || [])
  } catch (e) { cateOptions.value = [] }
}

// openGoodsForm：打开新增/编辑弹窗；列表返回 desctxt 而后端入参叫 desc，编辑时做一次映射
function openGoodsForm(row) {
  openCrudForm(row)
  if (row && row.desctxt !== undefined) form.desc = row.desctxt || ''
}

onMounted(loadCateOptions)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
