<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">文章管理</span>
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
      <el-table-column prop="img" label="封面" width="80">
        <template #default="{ row }">
          <el-image v-if="row.img" :src="row.img" style="width:48px;height:32px" fit="cover" :preview-src-list="[row.img]" preview-teleported />
        </template>
      </el-table-column>
      <el-table-column prop="title" label="标题" min-width="240" show-overflow-tooltip />
      <el-table-column prop="cate_id" label="分类" width="140">
        <template #default="{ row }">{{ cateName(row.cate_id) }}</template>
      </el-table-column>
      <el-table-column prop="views" label="浏览" width="90" />
      <el-table-column prop="pos" label="推荐位" width="100">
        <template #default="{ row }">
          <el-tag v-if="row.pos" type="warning">推荐</el-tag>
          <span v-else style="color:#909399">-</span>
        </template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '上架' : '下架' }}</el-tag>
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 文章'" width="760px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="标题" prop="title"><el-input v-model="form.title" /></el-form-item>
        <el-form-item label="分类" prop="cate_id">
          <el-select v-model="form.cate_id" style="width:100%" placeholder="选择分类">
            <el-option v-for="c in cates" :key="c.id" :label="c.name" :value="c.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="封面图" prop="img"><el-input v-model="form.img" placeholder="图片URL" /></el-form-item>
        <el-form-item label="描述" prop="desc"><el-input v-model="form.desc" type="textarea" :rows="2" /></el-form-item>
        <el-form-item label="内容" prop="content">
          <el-input v-model="form.content" type="textarea" :rows="8" placeholder="支持HTML" />
        </el-form-item>
        <el-form-item label="标签" prop="tag"><el-input v-model="form.tag" placeholder="多个用逗号分隔" /></el-form-item>
        <el-form-item label="SEO标题" prop="seo_title"><el-input v-model="form.seo_title" /></el-form-item>
        <el-form-item label="SEO描述" prop="seo_desc"><el-input v-model="form.seo_desc" /></el-form-item>
        <el-form-item label="SEO关键词" prop="seo_keywords"><el-input v-model="form.seo_keywords" /></el-form-item>
        <el-form-item label="推荐位" prop="pos">
          <el-select v-model="form.pos" style="width:100%">
            <el-option label="普通" :value="0" />
            <el-option label="推荐" :value="1" />
          </el-select>
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="上架" :value="1" />
            <el-option label="下架" :value="2" />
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
import { ref, onMounted } from 'vue'
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
import { useCrudPage } from '@/composables/useCrudPage'
import request from '@/utils/request'

const fields = [
  { key: 'title', label: '标题', type: 'text', required: true },
  { key: 'cate_id', label: '分类', type: 'number', required: true, default: 0 },
  { key: 'img', label: '封面图', type: 'text', required: true, default: '' },
  { key: 'desc', label: '描述', type: 'text', required: true, default: '' },
  { key: 'content', label: '内容', type: 'text', required: true, default: '' },
  { key: 'tag', label: '标签', type: 'text', required: true, default: '' },
  { key: 'seo_title', label: 'SEO标题', type: 'text', required: true, default: '' },
  { key: 'seo_desc', label: 'SEO描述', type: 'text', required: true, default: '' },
  { key: 'seo_keywords', label: 'SEO关键词', type: 'text', required: true, default: '' },
  { key: 'pos', label: '推荐位', type: 'number', required: true, default: 0 },
  { key: 'status', label: '状态', type: 'select', required: true, default: 1 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/admin/article/index',
  addUrl: '/admin/article/add',
  editUrl: '/admin/article/edit',
  delUrl: '/admin/article/del',
  delMethod: 'query',
  searchKey: 'title',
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
    const res = await request.get('/admin/articleCate/index', { params: { page: 1, limit: 200 } })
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
