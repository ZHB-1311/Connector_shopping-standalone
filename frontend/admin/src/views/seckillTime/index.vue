<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">秒杀时段</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-alert type="info" :closable="false" show-icon style="margin-bottom:12px"
      title="时段按「开始时刻 + 持续时长」定义，各时段之间不能重叠；前台秒杀页按这些时段展示场次。" />
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 260px)">
      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column label="时段" min-width="160">
        <template #default="{ row }">{{ hourText(row.start_hour) }} - {{ hourText(Number(row.start_hour) + Number(row.continue_hour)) }}</template>
      </el-table-column>
      <el-table-column label="开始时刻" width="110">
        <template #default="{ row }">{{ hourText(row.start_hour) }}</template>
      </el-table-column>
      <el-table-column label="持续时长" width="100">
        <template #default="{ row }">{{ row.continue_hour }} 小时</template>
      </el-table-column>
      <el-table-column label="结束时刻" width="110">
        <template #default="{ row }">{{ hourText(Number(row.start_hour) + Number(row.continue_hour)) }}</template>
      </el-table-column>
      <el-table-column prop="sort" label="排序" width="80" />
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="Number(row.status) === 1 ? 'success' : 'info'" size="small">
            {{ Number(row.status) === 1 ? '有效' : '无效' }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="150" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无时段，请先新增" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page"
      @current-change="(p)=>{page=p; load()}" />

    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 秒杀时段'" width="480px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="90px" :rules="formRules">
        <el-form-item label="开始时刻" prop="start_hour">
          <el-select v-model="form.start_hour" style="width:100%" filterable>
            <el-option v-for="h in 24" :key="h-1" :label="hourText(h-1)" :value="h-1" />
          </el-select>
        </el-form-item>
        <el-form-item label="持续时长" prop="continue_hour">
          <el-select v-model="form.continue_hour" style="width:100%">
            <el-option v-for="h in 24" :key="h" :label="`${h} 小时`" :value="h" />
          </el-select>
          <div class="tip" v-if="endText">结束时刻：{{ endText }}（与其它已启用时段重叠时后端会拒绝）</div>
        </el-form-item>
        <el-form-item label="排序" prop="sort">
          <el-input-number v-model="form.sort" :controls="false" :min="1" :max="10" style="width:100%" />
          <div class="tip">1-10，数字越大越靠前</div>
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-switch v-model="form.status" :active-value="1" :inactive-value="2"
            active-text="有效" inactive-text="无效" />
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
import { computed } from 'vue'
import { Plus, Refresh } from '@element-plus/icons-vue'
import { useCrudPage } from '@/composables/useCrudPage'

// hourText：把 0-23 的小时数格式化成「HH:00」展示文本
const hourText = (h) => `${String(h).padStart(2, '0')}:00`

const fields = [
  { key: 'start_hour', label: '开始时刻', type: 'number', required: true, default: 8 },
  { key: 'continue_hour', label: '持续时长', type: 'number', required: true, default: 2 },
  { key: 'sort', label: '排序', type: 'number', default: 1 },
  { key: 'status', label: '状态', type: 'number', default: 1 }
]

const {
  list, loading, total, page, pageSize,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/addons/seckill/admin.seckillTime/index',
  listMethod: 'get',
  addUrl: '/addons/seckill/admin.seckillTime/add',
  editUrl: '/addons/seckill/admin.seckillTime/edit',
  delUrl: '/addons/seckill/admin.seckillTime/del',
  delMethod: 'query',
  formFields: fields
})

// endText：根据当前表单的开始时刻与持续时长，实时算出结束时刻展示文本
const endText = computed(() =>
  dialogVisible.value ? hourText(Number(form.start_hour || 0) + Number(form.continue_hour || 0)) : ''
)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
.tip { font-size: 12px; color: #909399; line-height: 1.6; margin-top: 4px; }
</style>
