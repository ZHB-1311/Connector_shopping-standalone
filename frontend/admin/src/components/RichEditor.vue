<template>
  <div class="rich-editor">
    <div class="re-toolbar">
      <button type="button" title="加粗" @click="cmd('bold')"><b>B</b></button>
      <button type="button" title="斜体" @click="cmd('italic')"><i>I</i></button>
      <button type="button" title="下划线" @click="cmd('underline')"><u>U</u></button>
      <button type="button" title="删除线" @click="cmd('strikeThrough')"><s>S</s></button>
      <span class="sep" />
      <button type="button" title="标题" @click="cmd('formatBlock', 'h2')">H2</button>
      <button type="button" title="小标题" @click="cmd('formatBlock', 'h3')">H3</button>
      <button type="button" title="正文" @click="cmd('formatBlock', 'p')">正文</button>
      <button type="button" :class="{ active: indentEnabled }" title="一键给所有段落首行空两格，再点一次取消" @click="toggleIndent">首行缩进</button>
      <span class="sep" />
      <button type="button" title="无序列表" @click="cmd('insertUnorderedList')">• 列表</button>
      <button type="button" title="有序列表" @click="cmd('insertOrderedList')">1. 列表</button>
      <span class="sep" />
      <button type="button" title="左对齐" @click="cmd('justifyLeft')">左</button>
      <button type="button" title="居中" @click="cmd('justifyCenter')">中</button>
      <button type="button" title="右对齐" @click="cmd('justifyRight')">右</button>
      <span class="sep" />
      <button type="button" title="插入链接" @click="insertLink">链接</button>
      <button v-if="image" type="button" title="插入图片" @click="pickImage">图片</button>
      <span class="sep" />
      <button type="button" title="清除格式" @click="cmd('removeFormat')">清除格式</button>
      <button type="button" :class="{ active: sourceMode }" title="HTML 源码" @click="toggleSource">&lt;/&gt;</button>
    </div>
    <textarea v-if="sourceMode" v-model="sourceText" class="re-source" :style="{ height: height + 'px' }"
      @input="onSourceInput" />
    <div v-else ref="bodyRef" class="re-body" contenteditable="true" :style="{ height: height + 'px' }"
      @input="onInput" @blur="onInput" @paste="onPaste" @click="onEditorClick" @scroll="hideImgActions" />
    <div v-if="imgActionVisible" class="img-actions" :style="imgActionStyle">
      <button type="button" @click="replaceSelectedImg">替换</button>
      <button type="button" @click="removeSelectedImg">删除</button>
    </div>
    <input v-if="image" ref="fileRef" type="file" accept="image/*" class="hidden-file" @change="onFileChange">
  </div>
</template>

<script setup>
import { ref, onMounted, watch, nextTick } from 'vue'
import { ElMessage } from 'element-plus'
import request from '@/utils/request'

// 轻量富文本：contenteditable + document.execCommand，不引入额外依赖。
// v-model 绑定 HTML 字符串（前台协议页用 v-html 渲染）。
const props = defineProps({
  modelValue: { type: String, default: '' },
  height: { type: Number, default: 420 },
  // 关闭图片按钮（公告本期不支持图片上传）
  image: { type: Boolean, default: true }
})
const emit = defineEmits(['update:modelValue'])

const bodyRef = ref()
const fileRef = ref()
const sourceMode = ref(false)
const sourceText = ref('')
// 段落选择器：contenteditable 回车生成的段落可能是 p 或 div，两种都要覆盖；h2/h3 标题不参与缩进
const PARA_SELECTOR = 'p, div'
// 首行缩进开关：记录是否已给全文段落加过缩进，决定按钮高亮和下次点击的方向
const indentEnabled = ref(false)
// 当前点中的图片节点、浮条是否显示、浮条定位；只存在内存，不写进保存的 HTML
const selectedImg = ref(null)
const imgActionVisible = ref(false)
const imgActionStyle = ref({})
// 标识这次选文件是「替换选中图片」还是「插入新图片」
const replaceMode = ref(false)

function currentHtml() {
  return bodyRef.value ? bodyRef.value.innerHTML : ''
}

onMounted(() => {
  if (bodyRef.value) bodyRef.value.innerHTML = props.modelValue || ''
})

// 外部换数据（重新加载/切换 tab）时才回写，避免输入过程中光标跳动
watch(() => props.modelValue, (v) => {
  const val = v || ''
  // 外部换数据时同步按钮高亮：内容里已有 text-indent 就认为已开启
  indentEnabled.value = /text-indent\s*:/i.test(val)
  if (sourceMode.value) {
    if (sourceText.value !== val) sourceText.value = val
    return
  }
  if (bodyRef.value && bodyRef.value.innerHTML !== val) bodyRef.value.innerHTML = val
  // 外部换数据时收起浮条，避免它指向已被替换掉的旧图片节点
  hideImgActions()
})

function onInput() {
  emit('update:modelValue', currentHtml())
}

// onPaste：粘贴时洗掉网页带来的黄色高亮/背景色，避免编辑区刺眼、保存后前台也带黄框
function onPaste(e) {
  // 拦下浏览器默认粘贴，先清洗再自己插入
  e.preventDefault()
  // 剪贴板里若直接是图片文件（截图或复制图片本身），走上传转存，不进入 HTML 清洗分支
  const imageFile = Array.from(e.clipboardData?.items || [])
    // 只挑图片类型，其它文件交给浏览器默认行为处理
    .find((item) => item.type.startsWith('image/'))
    // 从 DataTransferItem 取出真正的 File 对象
    ?.getAsFile()
  // 找到图片文件就异步上传并插入，然后结束本次粘贴
  if (imageFile) {
    // 复用上传函数把图片存到本站，拿到稳定地址
    uploadAndInsert(imageFile)
    // 不继续走后面的 text/html 清洗逻辑
    return
  }
  // 优先取剪贴板里的 HTML；从记事本等纯文本来源复制时没有 HTML
  const html = e.clipboardData?.getData('text/html')
  // 没有 HTML 时退化为纯文本插入，保留用户复制的换行
  if (!html) {
    // 取纯文本，取不到就当空串，避免插入 undefined
    const text = e.clipboardData?.getData('text/plain') || ''
    // insertText 会把换行转成编辑器能识别的 <br>/<p>，不需要自己拼 HTML
    document.execCommand('insertText', false, text)
    // 插入后立即同步 v-model，保证表单拿到最新内容
    onInput()
    // 纯文本分支到此结束，不再走下面的 HTML 清洗
    return
  }
  // 用 DOMParser 解析成 DOM，才能逐个元素剔除内联样式
  const doc = new DOMParser().parseFromString(html, 'text/html')
  // 遍历所有带 style 的元素（网页高亮通常写在内联 style 上）
  doc.body.querySelectorAll('[style]').forEach((el) => {
    // 按分号拆成一条条样式声明，方便逐条筛选
    const styles = el.getAttribute('style').split(';')
    // 过滤掉 background 系列和文字高亮色，保留字号/加粗/颜色等正常格式
    const kept = styles.filter((s) => !/^\s*(background|highlight|-webkit-text-fill-color)\b/i.test(s))
    // 还有保留项就写回元素
    if (kept.length) el.setAttribute('style', kept.join(';'))
    // 样式被全部洗掉时移除空属性，避免残留脏标记
    else el.removeAttribute('style')
  })
  // 处理 <mark> 标签：浏览器默认给它黄色背景
  doc.body.querySelectorAll('mark').forEach((el) => {
    // 先固定子节点列表，replaceWith 过程中 live NodeList 会变化
    const children = Array.from(el.childNodes)
    // 用子节点替换 mark 本身，文字和内部标签都保留
    el.replaceWith(...children)
  })
  // 处理粘贴图文里的图片：补回懒加载真地址、去掉 Referer 绕开防盗链、丢掉无地址空图
  doc.body.querySelectorAll('img').forEach((el) => {
    // 网页懒加载把真地址放在这些属性里，src 往往只是 1x1 占位图
    const lazySrc = el.getAttribute('data-src') || el.getAttribute('data-original') || el.getAttribute('data-echo') || ''
    // 有懒加载真地址就覆盖 src，没有就沿用原来的地址
    const src = lazySrc || el.getAttribute('src') || ''
    // 两个都没有时再取 srcset 的第一段地址兜底
    const finalSrc = src || (el.getAttribute('srcset') || '').trim().split(/\s+/)[0]
    // 三种来源都没有地址就删掉这个空图，避免编辑区出现 broken icon
    if (!finalSrc) {
      // 只移除图片节点，旁边的文字不受影响
      el.remove()
      // 这张图处理完毕
      return
    }
    // 把拿到的真实地址写回 src
    el.setAttribute('src', finalSrc)
    // 去掉 Referer：图床防盗链多半靠它判断，不带 Referer 通常就能正常显示
    el.setAttribute('referrerpolicy', 'no-referrer')
    // 清掉懒加载属性和 srcset，避免保存后 HTML 里残留无用标记
    el.removeAttribute('data-src')
    el.removeAttribute('data-original')
    el.removeAttribute('data-echo')
    el.removeAttribute('srcset')
    // 限制宽度，防止大图撑破编辑区（这条内联样式保存后前台也生效）
    el.style.maxWidth = '100%'
  })
  // 把清洗后的 HTML 插到当前光标处
  document.execCommand('insertHTML', false, doc.body.innerHTML)
  // 同步 v-model，让保存按钮拿到的是去黄框后的内容
  onInput()
}

// toggleIndent：点工具栏「首行缩进」时，一键给全文段落加/去首行两格；写进内联 style，保存后前台也生效
function toggleIndent() {
  // 源码模式下操作不到 DOM，先提示用户切回普通模式，避免点了没反应
  if (sourceMode.value) {
    // 给用户明确提示，说明该按钮只在普通编辑模式可用
    ElMessage.warning('请先点 </> 切回普通编辑模式')
    // 直接结束，不改变任何内容
    return
  }
  // 编辑区可能还没渲染出来，没有引用就什么都不做
  if (!bodyRef.value) return
  // 取出所有正文段落；contenteditable 里回车生成的标签可能是 p 或 div，两种都要覆盖
  const paras = bodyRef.value.querySelectorAll(PARA_SELECTOR)
  // 没有任何段落时提示用户先分段，避免误以为按钮坏了
  if (!paras.length) {
    // 用轻提示告诉用户原因
    ElMessage.info('请先用回车把正文分段，再点首行缩进')
    // 提前退出
    return
  }
  // 根据按钮当前状态决定动作：已开启就取消，未开启就加上
  const enable = !indentEnabled.value
  // 逐段处理，保证每一段都被覆盖到
  paras.forEach((p) => {
    // 开启时用 2em：em 跟着字号走，中文排版下恰好等于当前字号的「两个字符」宽
    if (enable) p.style.textIndent = '2em'
    // 取消时移除该内联样式，段落恢复原来的缩进
    else p.style.removeProperty('text-indent')
  })
  // 更新按钮高亮状态，让用户一眼看出当前是否已经缩进
  indentEnabled.value = enable
  // 把带缩进的 HTML 同步给 v-model，保存时才会写进数据库
  onInput()
}

// uploadAndInsert：把图片上传到附件接口，拿到本站地址后插到光标处；失败时明确提示，不静默吞掉
async function uploadAndInsert(file) {
  // 组装 multipart 表单，字段名 file 与后端 Attachment::upload 一致
  const fd = new FormData()
  // 把图片文件放进表单
  fd.append('file', file)
  // 上传接口可能返回失败，用 try 包住避免未捕获异常
  try {
    // 大图在弱上行可能超过全局 30 秒，放宽到 10 分钟
    const res = await request.post('/admin/attachment/upload', fd, { timeout: 10 * 60 * 1000 })
    // 后端没返回 url 时不要插入，否则又是一张坏图
    if (!res?.url) {
      // 明确告诉用户上传结果
      ElMessage.error('图片上传失败：接口未返回地址')
      // 提前退出
      return
    }
    // 插入本站图片地址，并限制宽度不撑破编辑区
    document.execCommand('insertHTML', false, `<img src="${res.url}" style="max-width:100%" />`)
    // 同步 v-model，保证保存时这张图能写进数据库
    onInput()
  } catch (err) {
    // 请求拦截器已经弹过错误提示，这里不重复打扰用户
  }
}

// onEditorClick：点编辑区时判断是否点中图片，是则记下节点并把「替换/删除」浮条贴到图片上方
function onEditorClick(e) {
  // 点的是文字或空白处就收起浮条
  if (e.target?.tagName !== 'IMG') {
    // 收起并清理状态
    hideImgActions()
    // 结束
    return
  }
  // 记下被点中的图片，供替换/删除使用
  selectedImg.value = e.target
  // 取图片在页面上的位置，浮条用 fixed 定位
  const rect = e.target.getBoundingClientRect()
  // 左边缘与图片对齐，上边缘放到图片上方；贴顶时下限留 4px 防止超出屏幕
  imgActionStyle.value = { left: `${rect.left}px`, top: `${Math.max(rect.top - 34, 4)}px` }
  // 显示浮条
  imgActionVisible.value = true
}

// hideImgActions：收起浮条并清掉选中引用和替换标记，滚动/切换/点空白处时调用
function hideImgActions() {
  // 隐藏浮条
  imgActionVisible.value = false
  // 清空图片引用，避免误操作已移除的节点
  selectedImg.value = null
  // 复位替换标记，防止下次插入新图被误判成替换
  replaceMode.value = false
}

// removeSelectedImg：点浮条「删除」时移除选中的图片，并同步表单
function removeSelectedImg() {
  // 没有选中图片就只收起浮条，避免空指针
  if (!selectedImg.value) return hideImgActions()
  // 从编辑区 DOM 里移除这张图片
  selectedImg.value.remove()
  // 收起浮条并清理状态
  hideImgActions()
  // 同步 v-model，保存后这张图才会真的从正文里消失
  onInput()
}

// replaceSelectedImg：点浮条「替换」时打开选文件框，上传后把这张图换成新地址
function replaceSelectedImg() {
  // 没有选中图片就退出
  if (!selectedImg.value) return
  // 打上替换标记，让 onFileChange 走替换分支而不是插入新图
  replaceMode.value = true
  // 复用工具栏「图片」用的隐藏文件输入框
  fileRef.value?.click()
}

function onSourceInput() {
  emit('update:modelValue', sourceText.value)
  if (bodyRef.value) bodyRef.value.innerHTML = sourceText.value
}

function cmd(command, arg) {
  if (sourceMode.value) return
  if (bodyRef.value) bodyRef.value.focus()
  document.execCommand(command, false, arg || null)
  onInput()
}

function insertLink() {
  if (sourceMode.value) return
  const url = window.prompt('请输入链接地址（含 http:// 或 https://）', 'https://')
  if (!url) return
  cmd('createLink', url)
}

function pickImage() {
  if (sourceMode.value) return
  fileRef.value?.click()
}

// onFileChange：用户选完文件后分流——替换模式换当前图，普通模式插入新图
async function onFileChange(e) {
  // 取选中的第一个文件
  const file = e.target.files?.[0]
  // 清空 value，保证连续选同一个文件也能再次触发 change
  e.target.value = ''
  // 没选文件就直接退出
  if (!file) return
  // 替换模式：上传后改当前图片的地址
  if (replaceMode.value && selectedImg.value) {
    // 调用替换上传函数
    await uploadAndReplace(file)
    // 结束，不再插入新图
    return
  }
  // 普通模式：上传后插入到光标处
  await uploadAndInsert(file)
}

// uploadAndReplace：上传新图片并替换选中的那张，成功后收起浮条并同步表单
async function uploadAndReplace(file) {
  // 组装 multipart 表单，字段名与后端一致
  const fd = new FormData()
  // 放入新图片
  fd.append('file', file)
  // 上传失败由拦截器或下面的提示处理
  try {
    // 大图在弱上行可能超过 30 秒，放宽到 10 分钟
    const res = await request.post('/admin/attachment/upload', fd, { timeout: 10 * 60 * 1000 })
    // 没拿到地址就别改原图，避免换成坏图
    if (!res?.url) {
      // 明确提示上传失败
      ElMessage.error('图片上传失败：接口未返回地址')
      // 提前退出
      return
    }
    // 把新地址写到选中的图片上
    selectedImg.value.src = res.url
    // 收起浮条并清理状态
    hideImgActions()
    // 同步 v-model，保存后前台才是新图
    onInput()
  } catch (err) {
    // 请求拦截器已经弹过错误提示，这里不重复打扰
  }
}

async function toggleSource() {
  // 切换模式前收起图片浮条，避免它悬在源码编辑框上
  hideImgActions()
  if (!sourceMode.value) {
    sourceText.value = currentHtml()
    sourceMode.value = true
    return
  }
  sourceMode.value = false
  await nextTick()
  if (bodyRef.value) bodyRef.value.innerHTML = sourceText.value
  emit('update:modelValue', sourceText.value)
}
</script>

<style scoped>
.rich-editor { border: 1px solid #dcdfe6; border-radius: 4px; width: 100%; max-width: 900px; background: #fff; }
.re-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 2px; padding: 6px 8px;
  border-bottom: 1px solid #ebeef5; background: #fafafa; }
.re-toolbar button { min-width: 28px; height: 26px; padding: 0 7px; border: 1px solid transparent;
  border-radius: 3px; background: transparent; color: #606266; font-size: 12.5px; cursor: pointer; }
.re-toolbar button:hover { background: #ecf5ff; border-color: #b3d8ff; color: #409eff; }
.re-toolbar button.active { background: #409eff; border-color: #409eff; color: #fff; }
.sep { width: 1px; height: 16px; margin: 0 5px; background: #dcdfe6; }
.re-body { padding: 10px 12px; overflow-y: auto; outline: none; font-size: 14.5px; line-height: 1.7; color: #303133; }
/* 兜底：存量内容里已有的背景高亮在编辑区不显示，避免旧数据继续刺眼 */
.re-body :deep([style*="background"]) { background: transparent !important; }
/* 兜底：mark 标签的浏览器默认黄底也屏蔽，文字颜色回归正文 */
.re-body :deep(mark) { background: transparent !important; color: inherit !important; }
.re-body :deep(img) { max-width: 100%; }
/* 图片 hover 提示可点击：纯 CSS 不写进 HTML，避免保存后图片带蓝框 */
.re-body :deep(img:hover) { outline: 2px solid #409eff; cursor: pointer; }
/* 图片操作条：fixed 贴在被点图片上方，深色底在各类图片上都看清 */
.img-actions { position: fixed; z-index: 3000; display: flex; gap: 4px; padding: 4px; border-radius: 4px;
  background: rgba(0,0,0,.75); box-shadow: 0 2px 8px rgba(0,0,0,.2); }
/* 操作条按钮：白字小号，hover 高亮 */
.img-actions button { padding: 2px 9px; border: 0; border-radius: 3px; background: transparent;
  color: #fff; font-size: 12px; cursor: pointer; }
/* 替换按钮 hover 用主色 */
.img-actions button:first-child:hover { background: #409eff; }
/* 删除按钮 hover 用红色，提示这是破坏性操作 */
.img-actions button:last-child:hover { background: #f56c6c; }
.re-source { display: block; width: 100%; box-sizing: border-box; padding: 10px 12px; border: 0;
  outline: none; resize: vertical; font-family: Consolas, Monaco, monospace; font-size: 12.5px; line-height: 1.6; }
.hidden-file { display: none; }
</style>
