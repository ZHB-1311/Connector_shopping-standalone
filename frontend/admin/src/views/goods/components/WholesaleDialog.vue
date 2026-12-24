<template>
  <FormDialog v-model="visible" :title="`设置批发价 · ${goodsName}`" width="560px"
    :model="form" :fields="fields" :loading="saving" @submit="save" />
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { ElMessage } from 'element-plus'
import request from '@/utils/request'
import FormDialog from '@/components/FormDialog.vue'

// 商品批发价设置弹窗：打开时拉取 getWholesaleInfo，提交 setWholesalePrice。
const props = defineProps({
  modelValue: { type: Boolean, default: false },
  goodsId: { type: [Number, String], default: 0 },
  goodsName: { type: String, default: '' }
})
const emit = defineEmits(['update:modelValue', 'saved'])

const visible = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v)
})

const saving = ref(false)
const form = reactive({
  id: 0, is_wholesale: 0, min_quantity: 0, wprice: 0,
  promotion_ctime: '', promotion_dtime: '', wholesale_note: ''
})

const fields = [
  { key: 'is_wholesale', label: '是否批发', type: 'switch', activeValue: 1, inactiveValue: 0 },
  { key: 'min_quantity', label: '起订量', type: 'number', min: 0 },
  { key: 'wprice', label: '批发价', type: 'number', min: 0, precision: 2 },
  { key: 'promotion_ctime', label: '开始时间', type: 'datetime' },
  { key: 'promotion_dtime', label: '结束时间', type: 'datetime' },
  { key: 'wholesale_note', label: '批发说明', type: 'textarea' }
]

watch(() => props.modelValue, async (v) => {
  if (!v) return
  Object.assign(form, {
    id: props.goodsId, is_wholesale: 0, min_quantity: 0, wprice: 0,
    promotion_ctime: '', promotion_dtime: '', wholesale_note: ''
  })
  if (!props.goodsId) return
  try {
    const res = await request.get('/admin/goods/getWholesaleInfo', { params: { id: props.goodsId } })
    if (res) Object.assign(form, res)
  } catch (e) { /* ignore */ }
})

async function save() {
  saving.value = true
  try {
    await request.post('/admin/goods/setWholesalePrice', { ...form })
    ElMessage.success('保存成功')
    visible.value = false
    emit('saved')
  } catch (e) { /* ignore */ } finally {
    saving.value = false
  }
}
</script>
