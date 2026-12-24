<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">{{ title }}</span>
      <div class="ops">
        <el-button type="primary" :icon="Refresh" @click="load">重新加载</el-button>
        <el-button type="success" :loading="saving" @click="save">保存配置</el-button>
      </div>
    </div>
    <el-form v-loading="loading" ref="formRef" :model="form" label-width="180px" class="set-form">
      <template v-if="schema.__flat === true">
        <el-form-item v-for="f in flatFields" :key="f.key" :label="f.label">
          <el-select v-if="f.component === 'el-select'" v-model="form[f.key]" v-bind="omitOptions(f.props)">
            <el-option v-for="opt in optList(f.props)" :key="opt.value" :label="opt.label" :value="opt.value" />
          </el-select>
          <component v-else :is="f.component" v-model="form[f.key]" v-bind="f.props" />
          <div v-if="f.hint" class="hint">{{ f.hint }}</div>
        </el-form-item>
      </template>
      <template v-else>
        <template v-for="(group, gKey) in schema" :key="gKey">
          <el-divider v-if="Object.keys(schema).length > 1" content-position="left">
            <el-tag size="small">{{ groupLabel[gKey] || gKey }}</el-tag>
          </el-divider>
          <el-form-item v-for="f in fieldsOf(group)" :key="gKey + '.' + f.key" :label="f.label">
            <el-select v-if="f.component === 'el-select'" v-model="form[gKey + '__' + f.key]" v-bind="omitOptions(f.props)">
              <el-option v-for="opt in optList(f.props)" :key="opt.value" :label="opt.label" :value="opt.value" />
            </el-select>
            <component v-else :is="f.component" v-model="form[gKey + '__' + f.key]" v-bind="f.props" />
            <div v-if="f.hint" class="hint">{{ f.hint }}</div>
          </el-form-item>
        </template>
      </template>
      <el-form-item v-if="!Object.keys(schema).length && !loading">
        <el-empty description="无配置项" :image-size="60" />
      </el-form-item>
    </el-form>
  </el-card>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'

const props = defineProps({
  endpoint: { type: String, required: true }, // 如 /admin/system/sms
  title: { type: String, default: '系统配置' },
  // 字段定义：{ groupName: [...] } 为分组模式；{ __flat: true, fields: [...] } 为扁平模式
  schema: { type: Object, default: () => ({}) },
  // 分组的中文名映射
  groupLabel: { type: Object, default: () => ({}) }
})

const loading = ref(false)
const saving = ref(false)
const form = reactive({})
const formRef = ref()

const flatFields = computed(() => {
  // 扁平模式下使用页面声明的 fields；未声明时由 flattenIntoForm 按后端返回自动生成
  return props.schema.fields || []
})

function fieldsOf(group) {
  return Array.isArray(group) ? group : []
}

// el-select 的选项数组：从 props.options 取
function optList(p) {
  if (!p) return []
  return Array.isArray(p.options) ? p.options : []
}

// 渲染 el-select 时把 options 从 props 中剔除（el-select 不接受 options prop）
function omitOptions(p) {
  if (!p || !p.options) return p || {}
  const { options, ...rest } = p
  return rest
}

// flattenIntoForm：把后端配置拍平成表单字段；页面已声明 fields 时保留自定义标签与组件，并把 parse:'json' 的字段转成可编辑的 JSON 文本
function flattenIntoForm(data) {
  for (const k of Object.keys(form)) delete form[k]
  if (data == null || typeof data !== 'object') return
  const groups = Object.keys(data)
  if (groups.length === 0) return
  const declaredFields = Array.isArray(props.schema.fields) ? props.schema.fields : []
  const declaredFlat = props.schema.__flat === true && declaredFields.length > 0
  const isFlat = declaredFlat || groups.every((g) => data[g] == null || typeof data[g] !== 'object')
  if (isFlat) {
    props.schema.__flat = true
    if (!declaredFlat) {
      props.schema.fields = groups.map((k) => ({
        key: k,
        label: k,
        component: 'el-input',
        props: { type: 'text', style: 'width:100%;max-width:480px' }
      }))
    }
    const fields = props.schema.fields || []
    const jsonKeys = new Set(fields.filter((f) => f.parse === 'json').map((f) => f.key))
    const numberKeys = new Set(fields.filter((f) => f.component === 'el-input-number').map((f) => f.key))
    for (const k of groups) {
      const v = data[k]
      if (jsonKeys.has(k)) form[k] = JSON.stringify(v ?? [], null, 2)
      else if (numberKeys.has(k)) form[k] = Number(v ?? 0)
      else form[k] = v != null && typeof v === 'object' ? '' : String(v ?? '')
    }
    for (const f of fields) {
      if (form[f.key] === undefined) form[f.key] = f.parse === 'json' ? '[]' : ''
    }
    return
  }
  // 嵌套：每 group 一组对象
  for (const g of groups) {
    const sub = data[g]
    if (sub == null || typeof sub !== 'object') {
      form[g] = String(sub ?? '')
      continue
    }
    for (const fk of Object.keys(sub)) {
      form[g + '__' + fk] = String(sub[fk] ?? '')
    }
  }
}

// packForSubmit：按表单字段组装提交体；扁平模式只提交声明的 key，避免把 JSON 配置误写回字符串
function packForSubmit() {
  const out = {}
  if (props.schema.__flat === true && props.schema.fields) {
    for (const f of props.schema.fields) {
      const raw = form[f.key] ?? ''
      if (f.parse === 'json') {
        try {
          out[f.key] = JSON.parse(raw || '[]')
        } catch (e) {
          ElMessage.error(`${f.label} 不是合法 JSON，已取消保存`)
          throw e
        }
      } else {
        out[f.key] = raw
      }
    }
    return out
  }
  // 按分组重构：form 里 key 形如 group__field
  for (const k of Object.keys(form)) {
    const sep = k.indexOf('__')
    if (sep > 0) {
      const g = k.slice(0, sep)
      const fk = k.slice(sep + 2)
      if (!out[g]) out[g] = {}
      out[g][fk] = form[k]
    } else {
      out[k] = form[k]
    }
  }
  return out
}

async function load() {
  loading.value = true
  try {
    const res = await request.get(props.endpoint)
    flattenIntoForm(res)
  } catch (e) { /* 拦截器已提示 */ } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  try {
    const payload = packForSubmit()
    await request.post(props.endpoint, payload)
    ElMessage.success('保存成功')
  } catch (e) {} finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.set-form { max-width: 900px; }
.hint { color: #909399; font-size: 12.5px; line-height: 1.4; margin-top: 4px; }
</style>
