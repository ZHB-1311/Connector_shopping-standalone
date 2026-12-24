<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">签到奖励设置</span>
      <el-button type="success" :loading="saving" @click="save">保存配置</el-button>
    </div>
    <el-form v-loading="loading" :model="form" label-width="160px" class="set-form">
      <el-form-item label="开启签到">
        <el-select v-model="form.sign_open" style="width:200px">
          <el-option label="开启" value="1" />
          <el-option label="关闭" value="0" />
        </el-select>
      </el-form-item>
      <el-form-item label="签到周期（天）">
        <el-input-number v-model="form.sign_day" :min="1" :max="30" />
        <span class="hint">设置后下方“每日赠送”自动生成对应天数</span>
      </el-form-item>
      <el-form-item label="每日赠送">
        <div v-for="(row, i) in form.sign_day_table" :key="i" class="row">
          <span class="day-label">{{ row.day }}</span>
          <el-input-number v-model="row.value" :min="0" />
          <span class="unit">积分</span>
        </div>
        <div v-if="!form.sign_day_table.length" class="hint">请先设置签到周期天数</div>
      </el-form-item>
      <el-form-item label="连续签到奖励">
        <div v-for="(row, i) in form.continuous_reward" :key="i" class="row">
          <span class="day-label">连续第 {{ row.day }} 天</span>
          <el-input-number v-model="row.value" :min="0" />
          <span class="unit">积分</span>
          <el-button link type="danger" @click="form.continuous_reward.splice(i, 1)">删除</el-button>
        </div>
        <el-button link type="primary" @click="addContinuous">+ 添加连续奖励</el-button>
      </el-form-item>
    </el-form>
  </el-card>
</template>

<script setup>
import { ref, reactive, watch, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import request from '@/utils/request'

const loading = ref(false)
const saving = ref(false)
const form = reactive({ sign_open: '1', sign_day: 7, sign_day_table: [], continuous_reward: [] })

// loadSign：拉取签到配置；数组字段由后端 json_decode 成数组，直接绑定到表格行
async function load() {
  loading.value = true
  try {
    const d = await request.get('/addons/integral/admin.index/sign') || {}
    form.sign_open = d.sign_open != null ? String(d.sign_open) : '1'
    form.sign_day = Number(d.sign_day ?? 7)
    form.sign_day_table = Array.isArray(d.sign_day_table)
      ? d.sign_day_table.map((x, i) => ({ day: `第${i + 1}天`, value: Number(x?.value ?? 0) }))
      : []
    form.continuous_reward = Array.isArray(d.continuous_reward)
      ? d.continuous_reward.map((x) => ({ day: Number(x?.day ?? 0), value: Number(x?.value ?? 0) }))
      : []
  } catch (e) { /* 拦截器已提示 */ } finally { loading.value = false }
}

// syncDayRows：签到周期变化时，每日赠送表格自动增减行数，避免手动维护
watch(() => form.sign_day, (n) => {
  const want = Number(n) || 0
  const have = form.sign_day_table.length
  if (want > have) {
    for (let i = have; i < want; i++) form.sign_day_table.push({ day: `第${i + 1}天`, value: 0 })
  } else if (want < have) {
    form.sign_day_table.length = want
  }
})

// addContinuous：新增一条连续签到奖励（天数默认当前最大+1）
function addContinuous() {
  const max = form.continuous_reward.reduce((m, r) => Math.max(m, Number(r.day) || 0), 0)
  form.continuous_reward.push({ day: max + 1, value: 0 })
}

// saveSign：把表格数据还原成后端期望的数组后提交，sign() 会再 json_encode 入库
async function save() {
  saving.value = true
  try {
    const payload = {
      sign_open: form.sign_open,
      sign_day: form.sign_day,
      sign_day_table: form.sign_day_table.map((r) => ({ day: r.day, value: r.value })),
      continuous_reward: form.continuous_reward.map((r) => ({ day: r.day, value: r.value }))
    }
    await request.post('/addons/integral/admin.index/sign', payload)
    ElMessage.success('保存成功')
  } catch (e) { /* 拦截器已提示 */ } finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; margin-right: auto; }
.set-form { max-width: 720px; }
.row { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
.day-label { width: 88px; color: #606266; }
.unit { color: #909399; }
.hint { color: #909399; font-size: 12.5px; margin-left: 8px; }
</style>
