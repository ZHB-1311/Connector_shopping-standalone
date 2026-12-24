<template>
  <el-card shadow="never" class="settings-panel">
    <div class="sp-bar">
      <span class="sp-title">{{ title }}</span>
      <div class="sp-ops">
        <el-button :icon="Refresh" :loading="loading" @click="load">重新加载</el-button>
      </div>
    </div>

    <div v-loading="loading">
      <el-tabs v-if="sections.length > 1" v-model="activeKey">
        <el-tab-pane v-for="sec in sections" :key="sec.key" :label="sec.label" :name="sec.key">
          <!-- component：整块自定义面板（如缓存设置），设置后不再渲染通用表单 -->
          <component v-if="sec.component" :is="sec.component" />
          <SettingsSection v-else :section="sec" :form="forms[sec.key]" :saving="!!savingMap[sec.key]"
            @save="save(sec)" />
        </el-tab-pane>
      </el-tabs>
      <!-- 单段页面同样支持自定义组件 -->
      <component v-else-if="sections.length && sections[0].component" :is="sections[0].component" />
      <SettingsSection v-else-if="sections.length" :section="sections[0]" :form="forms[sections[0].key]"
        :saving="!!savingMap[sections[0].key]" @save="save(sections[0])" />
      <el-empty v-else description="无配置项" :image-size="60" />
    </div>
  </el-card>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'
import SettingsSection from './SettingsSection.vue'

// 设置页通用壳：按 sections 渲染（多段 → el-tabs，单段 → 卡片），每段独立保存。
//
// section = {
//   key, label, labelWidth?, saveText?, noSave?, tips?: string[],
//   component?: Component,     // 整块自定义面板（如缓存设置），设置后不再渲染通用表单
//   dataKey?: string,          // 从接口返回的哪个分组取数据（缺省 = key）
//   scalar?: boolean,          // 接口返回 data[key] 是字符串（如协议/站内信），映射到 content 字段
//   fields: [{ key, label, type?, options?, width?, rows?, hint?, suffix?, showIf?, valueType? }],
//   beforeSave?(payload): string|true,   // 返回字符串则中止并提示
//   transformPayload?(form): object      // 自定义提交体（如协议要带 type）
// }
//
// 只提交本段 fields 里的 key：避免把 base.default_price_mode 一起提交
// （后端 SystemService::saveSystem 见到它会重算全库 13 万商品的 listprice）。
const props = defineProps({
  endpoint: { type: String, required: true },
  title: { type: String, default: '系统配置' },
  sections: { type: Array, default: () => [] }
})

const loading = ref(false)
const activeKey = ref(props.sections[0]?.key || '')
const forms = reactive({})
const savingMap = reactive({})

for (const sec of props.sections) {
  forms[sec.key] = {}
  savingMap[sec.key] = false
}

function resolveSource(data, sec) {
  if (sec.scalar) return { content: data[sec.key] ?? '' }
  const k = sec.dataKey || sec.key
  const v = data?.[k]
  // 站内信模板接口在无数据时返回 []，按空分组处理，不能回落到整棵 data
  if (Array.isArray(v)) return {}
  if (v && typeof v === 'object') return v
  return data || {}
}

function fillForm(sec, source) {
  const target = forms[sec.key]
  for (const k of Object.keys(target)) delete target[k]
  for (const f of sec.fields || []) {
    let v = source?.[f.key]
    if (f.valueType === 'number') {
      if (v === '' || v === null || v === undefined) {
        v = undefined
      } else {
        const n = Number(v)
        v = Number.isNaN(n) ? undefined : n
      }
    } else {
      v = v === null || v === undefined ? '' : String(v)
    }
    // 后端没配过的新字段用登记表默认值回填，避免下拉框显示「请选择」
    if (v === undefined || v === '') {
      if (f.default !== undefined) v = f.default
    }
    target[f.key] = v
  }
}

async function load() {
  loading.value = true
  try {
    const data = await request.get(props.endpoint)
    for (const sec of props.sections) {
      fillForm(sec, resolveSource(data, sec))
    }
  } catch (e) { /* 拦截器已提示 */ } finally {
    loading.value = false
  }
}

function buildPayload(sec) {
  const form = forms[sec.key]
  if (sec.transformPayload) return sec.transformPayload(form)
  const out = {}
  for (const f of sec.fields || []) {
    out[f.key] = form[f.key] === undefined ? '' : form[f.key]
  }
  return out
}

async function save(sec) {
  const payload = buildPayload(sec)
  if (sec.beforeSave) {
    const res = sec.beforeSave(payload)
    if (typeof res === 'string' && res) {
      ElMessage.error(res)
      return
    }
  }
  savingMap[sec.key] = true
  try {
    await request.post(props.endpoint, payload)
    ElMessage.success('保存成功')
    // 页签自定义保存后回调（分页设置用它刷新全局缓存）
    if (sec.afterSave) sec.afterSave()
  } catch (e) { /* 拦截器已提示 */ } finally {
    savingMap[sec.key] = false
  }
}

function getForm(key) {
  return forms[key]
}

defineExpose({ load, getForm })

onMounted(load)
</script>

<style scoped>
.sp-bar { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
.sp-title { font-size: 16.5px; font-weight: 600; color: #303133; }
.sp-ops { margin-left: auto; display: flex; gap: 8px; }
</style>
