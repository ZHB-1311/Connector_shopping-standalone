<template>
  <el-dialog
    v-model="visible"
    :title="isEdit ? '编辑公告' : '新增公告'"
    width="880px"
    top="6vh"
    destroy-on-close
    @closed="reset"
  >
    <div v-loading="loading">
      <el-form ref="formRef" :model="form" :rules="rules" label-width="72px">
        <el-form-item label="标题" prop="title">
          <el-input v-model="form.title" placeholder="请输入公告标题" clearable />
        </el-form-item>
        <el-form-item label="正文" prop="content">
          <RichEditor v-model="form.content" :height="420" />
          <p class="hint">支持标题、加粗、对齐、列表、链接与图片；不支持视频。</p>
        </el-form-item>
      </el-form>
    </div>
    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="saving" @click="save">
        {{ isEdit ? '保存' : '立即发布' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import RichEditor from '@/components/RichEditor.vue'
import request from '@/utils/request'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  row: { type: Object, default: null }
})
const emit = defineEmits(['update:modelValue', 'saved'])

const visible = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v)
})
const isEdit = computed(() => !!(props.row && props.row.id))

const formRef = ref()
const loading = ref(false)
const saving = ref(false)
const form = reactive({ title: '', content: '' })
const rules = {
  title: [{ required: true, message: '请输入公告标题', trigger: 'blur' }]
}

watch(
  () => props.modelValue,
  (open) => {
    if (open) load()
  }
)

async function load() {
  form.title = ''
  form.content = ''
  if (!isEdit.value) return
  loading.value = true
  try {
    const d = await request.get('/admin/announcement/detail', { params: { id: props.row.id } })
    form.title = d.title || ''
    form.content = d.content || ''
  } catch {
    /* 拦截器已提示 */
  } finally {
    loading.value = false
  }
}

async function save() {
  if (saving.value) return
  const ok = await formRef.value?.validate().catch(() => false)
  if (!ok) return
  if (!String(form.title || '').trim()) {
    ElMessage.warning('请输入公告标题')
    return
  }

  saving.value = true
  try {
    if (isEdit.value) {
      await request.post('/admin/announcement/edit', {
        id: props.row.id,
        title: form.title,
        content: form.content
      })
      ElMessage.success('保存成功')
    } else {
      await request.post('/admin/announcement/add', {
        title: form.title,
        content: form.content
      })
      ElMessage.success('发布成功')
    }
    visible.value = false
    emit('saved')
  } catch {
    /* 失败保留编辑内容，拦截器已提示 */
  } finally {
    saving.value = false
  }
}

function reset() {
  form.title = ''
  form.content = ''
  formRef.value?.clearValidate()
}
</script>

<style scoped>
.hint {
  margin: 6px 0 0;
  color: #909399;
  font-size: 12.5px;
  line-height: 1.5;
}
</style>
