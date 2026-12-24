<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">消息中心</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">发送消息</el-button>
        <el-input v-model="keyword" placeholder="标题/用户ID" clearable style="width:220px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <!-- row-key 必须写：编辑时 openForm(row) 拿到的行要回填 priority/expire_time，缺 row-key 的代理行会读成 undefined，保存时被覆盖成默认值 -->
    <el-table v-loading="loading" :data="list" row-key="id" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="user_id" label="用户ID" width="90" />
      <el-table-column prop="title" label="标题" min-width="200" show-overflow-tooltip />
      <el-table-column prop="sender_name" label="发送人" width="120" />
      <el-table-column prop="message_type" label="类型" width="100">
        <template #default="{ row }">
          <el-tag size="small">{{ typeLabel(row.message_type) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="is_broadcast" label="广播" width="80">
        <template #default="{ row }">
          <el-tag v-if="row.is_broadcast === 1" type="warning" size="small">广播</el-tag>
          <span v-else style="color:#909399">单发</span>
        </template>
      </el-table-column>
      <el-table-column prop="is_read" label="已读" width="80">
        <template #default="{ row }">
          <el-tag :type="row.is_read === 1 ? 'success' : 'info'" size="small">{{ row.is_read === 1 ? '已读' : '未读' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="priority" label="优先级" width="90">
        <template #default="{ row }">{{ ['', '普通', '重要', '紧急'][row.priority] || row.priority }}</template>
      </el-table-column>
      <el-table-column prop="created_at" label="发送时间" width="170" />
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '发送') + ' · 消息'" width="640px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="100px" :rules="formRules">
        <el-form-item label="用户ID" prop="user_id">
          <el-input-number v-model="form.user_id" :min="0" placeholder="0=广播给所有用户" style="width:100%" />
          <div style="color:#909399;font-size:12.5px">填 0 表示广播消息（is_broadcast 自动置 1）</div>
        </el-form-item>
        <el-form-item label="标题" prop="title"><el-input v-model="form.title" /></el-form-item>
        <el-form-item label="内容" prop="content">
          <el-input v-model="form.content" type="textarea" :rows="6" />
        </el-form-item>
        <el-form-item label="类型" prop="message_type">
          <el-select v-model="form.message_type" style="width:100%">
            <el-option label="系统" value="system" />
            <el-option label="订单" value="order" />
            <el-option label="营销" value="marketing" />
            <el-option label="通知" value="notice" />
          </el-select>
        </el-form-item>
        <el-form-item label="优先级" prop="priority">
          <el-select v-model="form.priority" style="width:100%">
            <el-option label="普通" :value="1" />
            <el-option label="重要" :value="2" />
            <el-option label="紧急" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="过期时间" prop="expire_time">
          <el-date-picker v-model="form.expire_time" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" style="width:100%" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="save">发送</el-button>
      </template>
    </el-dialog>
  </el-card>
</template>

<script setup>
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
import { useCrudPage } from '@/composables/useCrudPage'

const fields = [
  { key: 'user_id', label: '用户ID', type: 'number', required: true, default: 0 },
  { key: 'title', label: '标题', type: 'text', required: true },
  { key: 'content', label: '内容', type: 'text', required: true, default: '' },
  { key: 'message_type', label: '类型', type: 'text', required: true, default: 'system' },
  { key: 'priority', label: '优先级', type: 'number', required: true, default: 1 },
  // 过期时间非必填：不填表示永不过期（后端 empty 时写 NULL）
  { key: 'expire_time', label: '过期时间', type: 'text', required: false, default: '' }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/admin/message/index',
  addUrl: '/admin/message/add',
  editUrl: '/admin/message/edit',
  delUrl: '/admin/message/del',
  delMethod: 'query',
  searchKey: 'title',
  formFields: fields
})

const typeMap = { system: '系统', order: '订单', marketing: '营销', notice: '通知' }
const typeLabel = (t) => typeMap[t] || t || '-'
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
