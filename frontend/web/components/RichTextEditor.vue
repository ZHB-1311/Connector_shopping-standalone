<template>
  <div class="rt">
    <div class="rt-bar">
      <select class="rt-sel" title="字号" @change="onFontSize">
        <option value="2">小</option>
        <option value="3" selected>正常</option>
        <option value="4">大</option>
        <option value="5">特大</option>
      </select>
      <select class="rt-sel rt-sel--font" title="字体" @change="onFontName">
        <option value="宋体">宋体</option>
        <option value="微软雅黑">微软雅黑</option>
        <option value="Arial">Arial</option>
      </select>
      <span class="rt-sep"></span>
      <button v-for="m in marks" :key="m.cmd" type="button" class="rt-btn" :title="m.title" @mousedown.prevent="exec(m.cmd)">{{ m.label }}</button>
      <span class="rt-sep"></span>
      <button v-for="a in aligns" :key="a.cmd" type="button" class="rt-btn" :title="a.title" @mousedown.prevent="exec(a.cmd)">{{ a.label }}</button>
      <span class="rt-sep"></span>
      <button v-for="l in lists" :key="l.cmd" type="button" class="rt-btn" :title="l.title" @mousedown.prevent="exec(l.cmd)">{{ l.label }}</button>
      <span class="rt-sep"></span>
      <button type="button" class="rt-btn rt-btn--wide" title="清除格式" @mousedown.prevent="exec('removeFormat')">清除格式</button>
    </div>
    <div ref="editor" class="rt-body" contenteditable="true" data-placeholder="请填写补充说明，如交期、包装、验货要求等" @input="emitValue" @paste.prevent="onPaste"></div>
  </div>
</template>

<script setup lang="ts">
// RichTextEditor：轻量富文本编辑器，用于采购单「补充说明」；不引第三方依赖，靠浏览器原生编辑命令完成排版
// 接收父组件保存的 HTML 字符串
const props = defineProps<{ modelValue?: string }>()
// 内容变化时把 HTML 交给父组件，父组件再随表单一起提交
const emit = defineEmits<{ (e: 'update:modelValue', v: string): void }>()
// 指向可编辑区域，所有格式命令都作用在它上面
const editor = ref<HTMLElement | null>(null)
// 常用行内样式按钮；用 mousedown.prevent 是为了不丢掉当前选区
const marks = [
  { cmd: 'bold', label: 'B', title: '加粗' },
  { cmd: 'italic', label: 'I', title: '斜体' },
  { cmd: 'underline', label: 'U', title: '下划线' },
  { cmd: 'strikeThrough', label: 'S', title: '删除线' },
  { cmd: 'superscript', label: 'X²', title: '上标' },
  { cmd: 'subscript', label: 'X₂', title: '下标' }
]
// 对齐按钮，对应截图工具条里的左中右三档
const aligns = [
  { cmd: 'justifyLeft', label: '左', title: '左对齐' },
  { cmd: 'justifyCenter', label: '中', title: '居中' },
  { cmd: 'justifyRight', label: '右', title: '右对齐' }
]
// 列表按钮，采购说明里常用来列交期与验收条件
const lists = [
  { cmd: 'insertUnorderedList', label: '• 列表', title: '无序列表' },
  { cmd: 'insertOrderedList', label: '1. 列表', title: '有序列表' }
]

// exec：对当前选区执行一条格式命令，执行完立刻把 HTML 同步给父组件
function exec(cmd: string, value?: string) {
  // SSR 阶段没有 document，直接退出，避免服务渲染报错
  if (!import.meta.client) return
  // 编辑区还没挂载时也不能执行命令
  if (!editor.value) return
  // 先把焦点还给编辑区，否则按钮点击后选区会丢失
  editor.value.focus()
  // 浏览器原生命令，value 是字号/字体这类附加参数
  document.execCommand(cmd, false, value)
  // 把最新 HTML 抛给父组件，保持 v-model 同步
  emitValue()
}

// onFontSize：字号下拉变化时执行 fontSize 命令
function onFontSize(ev: Event) {
  // 从 select 上取出选中的字号档位
  const v = (ev.target as HTMLSelectElement).value
  // 交给 exec 统一处理焦点与同步
  exec('fontSize', v)
}

// onFontName：字体下拉变化时执行 fontName 命令
function onFontName(ev: Event) {
  // 从 select 上取出选中的字体名
  const v = (ev.target as HTMLSelectElement).value
  // 交给 exec 统一处理焦点与同步
  exec('fontName', v)
}

// onPaste：粘贴时只保留纯文本，防止把外部网页的样式和脚本一起带进来
function onPaste(ev: ClipboardEvent) {
  // SSR 用不到粘贴，直接退出
  if (!import.meta.client) return
  // 读剪贴板里的纯文本
  const text = ev.clipboardData?.getData('text/plain') || ''
  // 以纯文本方式插入，浏览器不会解析其中的 HTML 标签
  document.execCommand('insertText', false, text)
  // 插入后同步给父组件
  emitValue()
}

// emitValue：读取编辑区 HTML 并抛给父组件
function emitValue() {
  // 编辑区未挂载时抛空串
  emit('update:modelValue', editor.value?.innerHTML || '')
}

// 首次挂载时把父组件已有的内容写进编辑区（编辑态回显靠这一步）
onMounted(() => {
  // props.modelValue 可能是老数据里的纯文本，直接塞进 innerHTML 由浏览器转义显示
  if (editor.value) editor.value.innerHTML = props.modelValue || ''
})

// 外部重置表单时同步编辑区，但内容一致就跳过，避免打字时光标跳到开头
watch(() => props.modelValue, (v) => {
  // 编辑区不存在或内容已经一致就不处理
  if (!editor.value || editor.value.innerHTML === v) return
  // 不一致才整体替换，主要用于编辑页首次加载和「清空」操作
  editor.value.innerHTML = v || ''
})
</script>

<style scoped>
.rt { border: 1px solid var(--c-line); border-radius: var(--r-sm); overflow: hidden; background: var(--c-card); }
.rt-bar { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; padding: 7px 9px; border-bottom: 1px solid var(--c-line); background: var(--c-bg); }
.rt-sel { height: 28px; padding: 0 6px; border: 1px solid var(--c-line); border-radius: var(--r-xs); background: var(--c-card); color: var(--c-ink-2); font-family: inherit; font-size: 12.5px; }
.rt-sel--font { width: 96px; }
.rt-btn { min-width: 28px; height: 28px; padding: 0 7px; border: 1px solid transparent; border-radius: var(--r-xs); background: transparent; color: var(--c-ink-2); font-family: inherit; font-size: 13px; cursor: pointer; }
.rt-btn:hover { border-color: var(--c-line); background: var(--c-card); color: var(--c-accent); }
.rt-btn--wide { min-width: 56px; }
.rt-sep { width: 1px; height: 18px; margin: 0 4px; background: var(--c-line); }
.rt-body { min-height: 150px; padding: 10px 12px; outline: none; color: var(--c-ink); font-size: 14px; line-height: 1.8; }
.rt-body:empty::before { content: attr(data-placeholder); color: var(--c-label); }
</style>
