<template>
  <el-dialog
    v-model="visible"
    title="产品导出"
    width="720px"
    :close-on-click-modal="false"
    destroy-on-close
    @closed="reset"
  >
    <el-alert
      type="info"
      :closable="false"
      show-icon
      title="选择存放位置后，将写入一张「商品信息.xlsx」和每个 SKU 的资源文件夹"
    >
      <template #default>
        <div class="tip">
          资源来自 <code>/storage/product/&lt;SKU&gt;/</code> 子目录，
          会按原目录结构写入所选文件夹下的同名 <code>&lt;SKU&gt;</code> 子文件夹。<br />
          已选中 <b>{{ count }}</b> 件商品。
        </div>
      </template>
    </el-alert>

    <div class="pick-row">
      <el-button type="primary" :icon="FolderOpened" :disabled="exporting" @click="pickFolder">
        选择存放位置
      </el-button>
      <span v-if="dirName" class="pick-file">已选择：<b>{{ dirName }}</b></span>
      <span v-else class="pick-file pick-file--empty">尚未选择存放位置</span>
    </div>

    <div v-if="exporting || summary" class="progress-wrap">
      <el-progress :percentage="percent" :status="progressStatus" />
      <p class="progress-msg">{{ progressMsg }}</p>
    </div>

    <div v-if="log.length" class="log-wrap">
      <div class="log-head">
        <span>导出日志</span>
        <el-button link type="primary" @click="copyLog">复制日志</el-button>
      </div>
      <div ref="logBox" class="log-box">
        <div v-for="(l, i) in log" :key="i" class="log-line" :class="'is-' + l.status">
          <span class="log-msg">{{ l.msg }}</span>
        </div>
      </div>
    </div>

    <template #footer>
      <el-button :disabled="exporting" @click="visible = false">关 闭</el-button>
      <el-button
        type="primary"
        :loading="exporting"
        :disabled="!dirHandle"
        @click="startExport"
      >
        {{ exporting ? '导出中…' : '开始导出' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, computed, nextTick } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { FolderOpened } from '@element-plus/icons-vue'
import request from '@/utils/request'

const props = defineProps({
  ids: { type: String, default: '' }
})
const emit = defineEmits(['success', 'closed'])

const visible = defineModel({ type: Boolean, default: false })
const exporting = ref(false)
const dirHandle = ref(null)
const dirName = ref('')

const percent = ref(0)
const progressMsg = ref('')
const progressStatus = ref('')
const log = ref([])
const summary = ref(null)
const logBox = ref()

let cancelled = false

const count = computed(() => (props.ids ? props.ids.split(',').filter(Boolean).length : 0))

function open() {
  visible.value = true
}
function reset() {
  exporting.value = false
  dirHandle.value = null
  dirName.value = ''
  percent.value = 0
  progressMsg.value = ''
  progressStatus.value = ''
  log.value = []
  summary.value = null
  cancelled = false
}

function addLog(status, msg) {
  log.value.push({ status, msg })
}

async function pickFolder() {
  if (!window.showDirectoryPicker) {
    ElMessage.error('当前浏览器不支持文件夹选择，请使用 Chrome / Edge')
    return
  }
  try {
    dirHandle.value = await window.showDirectoryPicker({ mode: 'readwrite' })
    dirName.value = dirHandle.value.name
  } catch (e) {
    // 用户取消
  }
}

async function getDir(root, parts) {
  let dir = root
  for (const part of parts) {
    dir = await dir.getDirectoryHandle(part, { create: true })
  }
  return dir
}

async function writeInto(root, dirParts, fileName, blob) {
  const dir = await getDir(root, dirParts)
  const fh = await dir.getFileHandle(fileName, { create: true })
  const w = await fh.createWritable()
  await w.write(blob)
  await w.close()
}

function splitPath(p) {
  return String(p || '')
    .replace(/\\/g, '/')
    .split('/')
    .filter((s) => s !== '' && s !== '.')
}

async function fetchBlob(url) {
  const resp = await fetch(url, { credentials: 'same-origin' })
  if (!resp.ok) throw new Error('HTTP ' + resp.status)
  return await resp.blob()
}

async function startExport() {
  if (!dirHandle.value) {
    ElMessage.warning('请先选择存放位置')
    return
  }
  exporting.value = true
  cancelled = false
  log.value = []
  summary.value = null
  percent.value = 0
  progressMsg.value = '正在获取导出清单…'
  progressStatus.value = ''

  try {
    // 1. 清单
    const manifest = await request.post('/admin/goods/exportManifest', { id: props.ids })
    const skus = Array.isArray(manifest?.skus) ? manifest.skus : []
    const excelName = manifest?.excel_name || '商品信息.xlsx'
    const fileCount = Number(manifest?.file_count || 0)

    if (fileCount > 2000) {
      try {
        await ElMessageBox.confirm(
          `本次将导出 ${skus.length} 个商品、${fileCount} 个资源文件，文件较多可能耗时较长，确定继续？`,
          '文件较多',
          { type: 'warning' }
        )
      } catch (e) {
        exporting.value = false
        progressMsg.value = '已取消'
        return
      }
    }

    // 供应商ID 写不出来的行（商户没有简码 / 没有商户）：直接报在日志里
    const warnings = Array.isArray(manifest?.warnings) ? manifest.warnings : []
    if (warnings.length) {
      const shown = warnings.slice(0, 20)
      for (const w of shown) addLog('fail', w)
      if (warnings.length > shown.length) {
        addLog('fail', `……另有 ${warnings.length - shown.length} 个商品的供应商ID 为空，此处不再逐条列出`)
      }
      ElMessage.warning(`${warnings.length} 个商品的供应商ID 列写不出来（详见导出日志）`)
    }

    // 2. Excel
    progressMsg.value = '正在写入 Excel…'
    const resp = await request.get('/admin/goods/exportProductExcel', {
      params: { id: props.ids },
      responseType: 'blob'
    })
    if (resp && resp.type && resp.type.indexOf('application/json') !== -1) {
      const text = await resp.text()
      throw new Error('生成 Excel 失败：' + text)
    }
    await writeInto(dirHandle.value, [], excelName, resp)
    addLog('ok', `已写入 ${excelName}`)

    // 3. 各 SKU 资源
    let written = 0
    let missing = 0
    const total = fileCount || 1
    for (const item of skus) {
      if (cancelled) break
      const sku = String(item.sku || '')
      const skuParts = splitPath(sku)
      const files = Array.isArray(item.files) ? item.files : []
      if (!files.length) {
        missing++
        addLog('warn', `${sku}：无资源文件`)
        continue
      }
      let ok = 0
      for (const f of files) {
        if (cancelled) break
        try {
          const url = '/storage/' + splitPath(f.path).join('/')
          const blob = await fetchBlob(url)
          const relParts = splitPath(f.rel || f.name)
          const fileName = relParts.pop()
          await writeInto(dirHandle.value, skuParts.concat(relParts), fileName, blob)
          ok++
        } catch (e) {
          addLog('fail', `${sku}/${f.rel || f.name}：写入失败（${e.message}）`)
        }
        written++
        percent.value = Math.min(100, Math.round((written / total) * 100))
        progressMsg.value = `正在写入资源 ${written}/${fileCount} …`
      }
      addLog('ok', `${sku}：写入 ${ok}/${files.length} 个资源文件`)
    }

    summary.value = { goods: skus.length, files: fileCount, written, missing }
    progressStatus.value = cancelled ? 'warning' : 'success'
    percent.value = 100
    progressMsg.value = cancelled
      ? `已取消：已写入 ${written} 个文件`
      : `导出完成：${skus.length} 个商品，${written} 个资源文件${missing ? `，${missing} 个 SKU 无资源` : ''}`
    if (!cancelled) ElMessage.success('导出完成')
    emit('success')
    await nextTick()
    if (logBox.value) logBox.value.scrollTop = logBox.value.scrollHeight
  } catch (e) {
    progressStatus.value = 'exception'
    progressMsg.value = e?.message || '导出失败'
    addLog('fail', progressMsg.value)
    ElMessage.error(progressMsg.value)
  } finally {
    exporting.value = false
  }
}

async function copyLog() {
  const text = log.value.map((l) => l.msg).join('\n')
  try {
    await navigator.clipboard.writeText(text)
    ElMessage.success('日志已复制')
  } catch (e) {
    ElMessage.error('复制失败')
  }
}

defineExpose({ open })
</script>

<style scoped>
.tip { line-height: 1.7; font-size: 12.5px; }
.tip code { background: #f5f7fa; padding: 0 4px; border-radius: 3px; }
.pick-row { display: flex; align-items: center; gap: 12px; margin: 14px 0 10px; }
.pick-file { font-size: 13.5px; color: #606266; }
.pick-file b { color: #1f6feb; }
.pick-file--empty { color: #a8abb2; }

.progress-wrap { margin-top: 10px; }
.progress-msg { margin: 8px 0 0; font-size: 13.5px; color: #606266; }

.log-wrap { margin-top: 12px; border: 1px solid #ebeef5; border-radius: 6px; overflow: hidden; }
.log-head {
  display: flex; align-items: center; justify-content: space-between;
  padding: 6px 10px; background: #f5f7fa; font-size: 13.5px; color: #606266;
}
.log-box { max-height: 240px; overflow: auto; font-family: Consolas, Monaco, monospace; font-size: 12.5px; }
.log-line { padding: 4px 10px; border-top: 1px solid #f2f6fc; }
.is-ok .log-msg { color: #67c23a; }
.is-warn .log-msg { color: #e6a23c; }
.is-fail .log-msg { color: #f56c6c; }
</style>
