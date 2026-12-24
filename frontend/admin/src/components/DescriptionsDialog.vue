<template>
  <el-dialog :model-value="modelValue" :title="title" :width="width" destroy-on-close
    @update:model-value="(v) => emit('update:modelValue', v)">
    <el-descriptions v-if="data" :column="column" border>
      <el-descriptions-item v-for="f in fields" :key="f.prop" :label="f.label" :span="f.span || 1">
        <template v-if="f.type === 'images'">
          <el-image v-for="(u, i) in asList(resolve(f))" :key="i" :src="u"
            style="width:80px;height:80px;margin:2px" fit="cover"
            :preview-src-list="asList(resolve(f))" preview-teleported />
          <span v-if="!asList(resolve(f)).length">-</span>
        </template>
        <el-image v-else-if="f.type === 'image'" :src="resolve(f)" style="width:80px;height:80px"
          fit="cover" :preview-src-list="[resolve(f)]" preview-teleported />
        <el-tag v-else-if="f.type === 'tag'" :type="f.tagType ? f.tagType(data) : ''">
          {{ resolve(f) }}
        </el-tag>
        <span v-else-if="f.type === 'money'">¥{{ resolve(f) }}</span>
        <span v-else>{{ resolve(f) }}</span>
      </el-descriptions-item>
    </el-descriptions>
  </el-dialog>
</template>

<script setup>
// 通用详情弹窗：按 fields 配置渲染 el-descriptions。
// fields: [{ label, prop, span?, type?: 'text'|'money'|'image'|'images'|'tag',
//            formatter?(data), tagType?(data) }]
// 可被任意列表页复用（商品、订单、用户详情等）。
const props = defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, default: '详情' },
  width: { type: String, default: '760px' },
  column: { type: Number, default: 2 },
  data: { type: Object, default: null },
  fields: { type: Array, default: () => [] }
})
const emit = defineEmits(['update:modelValue'])

function resolve(f) {
  const v = f.formatter ? f.formatter(props.data) : props.data?.[f.prop]
  return v === undefined || v === null || v === '' ? '-' : v
}
function asList(v) {
  if (Array.isArray(v)) return v
  if (typeof v === 'string' && v && v !== '-') return v.split(',').filter(Boolean)
  return []
}
</script>
