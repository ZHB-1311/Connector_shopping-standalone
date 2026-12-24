<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">广告管理</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="标题" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="pic_url" label="图片" width="120">
        <template #default="{ row }">
          <el-image v-if="row.pic_url" :src="row.pic_url" style="width:80px;height:40px" fit="cover" />
        </template>
      </el-table-column>
      <el-table-column prop="name" label="标题" min-width="160" show-overflow-tooltip />
      <el-table-column prop="pos" label="广告位置" min-width="120" show-overflow-tooltip />
      <el-table-column prop="position" label="位置" width="90">
        <template #default>PC</template>
      </el-table-column>
      <el-table-column prop="type" label="链接方式" width="100">
        <template #default="{ row }">{{ row.type === 1 ? '商品' : '自定义' }}</template>
      </el-table-column>
      <el-table-column prop="target_url" label="链接地址" min-width="200" show-overflow-tooltip />
      <el-table-column prop="sort" label="排序" width="80" />
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '显示' : '隐藏' }}</el-tag>
        </template>
      </el-table-column>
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 广告'" width="580px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="标题" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="广告位置" prop="pos"><el-input v-model="form.pos" placeholder="如 home_banner" /></el-form-item>
        <el-form-item label="建议尺寸" prop="size"><el-input v-model="form.size" placeholder="如 750x300" /></el-form-item>
        <el-form-item label="位置" prop="position">
          <el-select v-model="form.position" style="width:100%">
            <el-option label="PC" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="链接方式" prop="type">
          <el-select v-model="form.type" style="width:100%">
            <el-option label="指向商品" :value="1" />
            <el-option label="自定义" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="链接地址" prop="target_url"><el-input v-model="form.target_url" /></el-form-item>
        <el-form-item label="图片地址" prop="pic_url"><el-input v-model="form.pic_url" placeholder="图片URL" /></el-form-item>
        <el-form-item label="排序值" prop="sort"><el-input-number v-model="form.sort" :controls="false" style="width:100%" /></el-form-item>
        <el-form-item label="是否显示" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="显示" :value="1" />
            <el-option label="隐藏" :value="2" />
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
  { key: 'name', label: '标题', type: 'text', required: true },
  { key: 'pos', label: '广告位置', type: 'text', required: true },
  { key: 'size', label: '建议尺寸', type: 'text' },
  { key: 'position', label: '位置', type: 'select', required: true, default: 2 },
  { key: 'type', label: '链接方式', type: 'select', required: true, default: 2 },
  { key: 'target_url', label: '链接地址', type: 'text' },
  { key: 'pic_url', label: '图片地址', type: 'text' },
  { key: 'sort', label: '排序值', type: 'number', default: 0 },
  { key: 'status', label: '是否显示', type: 'select', required: true, default: 1 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/admin/adv/index',
  addUrl: '/admin/adv/add',
  editUrl: '/admin/adv/edit',
  delUrl: '/admin/adv/del',
  delMethod: 'query',
  searchKey: 'name',
  formFields: fields
})
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
