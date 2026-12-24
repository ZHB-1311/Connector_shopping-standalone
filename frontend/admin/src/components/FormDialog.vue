<template>
  <el-dialog :model-value="modelValue" :title="title" :width="width" destroy-on-close
    @update:model-value="(v) => emit('update:modelValue', v)">
    <el-form ref="formRef" :model="model" :rules="rules" :label-width="labelWidth">
      <el-form-item v-for="f in visibleFields" :key="f.key" :label="f.label" :prop="f.key">
        <el-input v-if="f.type === 'textarea'" v-model="model[f.key]" type="textarea"
          :rows="f.rows || 3" :placeholder="f.placeholder" />
        <el-input-number v-else-if="f.type === 'number'" v-model="model[f.key]" :controls="false"
          style="width:100%" :min="f.min" :max="f.max" :precision="f.precision" />
        <el-select v-else-if="f.type === 'select'" v-model="model[f.key]" style="width:100%"
          :placeholder="f.placeholder || '请选择'" clearable>
          <el-option v-for="op in resolveOptions(f)" :key="op.value" :label="op.label" :value="op.value" />
        </el-select>
        <el-switch v-else-if="f.type === 'switch'" v-model="model[f.key]"
          :active-value="f.activeValue ?? 1" :inactive-value="f.inactiveValue ?? 0" />
        <el-date-picker v-else-if="f.type === 'date' || f.type === 'datetime'"
          v-model="model[f.key]" :type="f.type === 'datetime' ? 'datetime' : 'date'"
          :value-format="f.valueFormat || (f.type === 'datetime' ? 'YYYY-MM-DD HH:mm:ss' : 'YYYY-MM-DD')"
          style="width:100%" :placeholder="f.placeholder || '请选择'" />
        <el-input v-else-if="f.type === 'password'" v-model="model[f.key]" type="password"
          show-password :placeholder="f.placeholder" />
        <el-input v-else v-model="model[f.key]" :placeholder="f.placeholder" />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="emit('update:modelValue', false)">取消</el-button>
      <el-button type="primary" :loading="loading" @click="emit('submit')">{{ submitText }}</el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, default: '' },
  width: { type: String, default: '640px' },
  labelWidth: { type: String, default: '100px' },
  model: { type: Object, required: true },
  fields: { type: Array, default: () => [] },
  rules: { type: Object, default: () => ({}) },
  loading: { type: Boolean, default: false },
  editing: { type: Boolean, default: false },
  submitText: { type: String, default: '保存' }
})
const emit = defineEmits(['update:modelValue', 'submit'])

const formRef = ref()

// 编辑时可按字段 hideOnEdit 隐藏（如密码）
const visibleFields = computed(() => props.fields.filter((f) => !(props.editing && f.hideOnEdit)))

// options 支持数组，或返回数组的函数（可读取外部响应式数据，如分类列表）
function resolveOptions(f) {
  const raw = typeof f.options === 'function' ? f.options() : f.options
  return (raw || []).map((x) => (Array.isArray(x) ? { label: x[1], value: x[0] } : x))
}

// 供父级 formRef 调用：composable 的 save() 会执行 formRef.value.validate()
defineExpose({
  validate: () => formRef.value?.validate(),
  resetFields: () => formRef.value?.resetFields()
})
</script>
