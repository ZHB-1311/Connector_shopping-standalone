<template>
  <el-dialog
    v-model="visible"
    title="产品导入"
    width="720px"
    :close-on-click-modal="false"
    destroy-on-close
    @closed="reset"
  >
    <el-alert
      type="info"
      :closable="false"
      show-icon
      title="把 Excel 和图片放在同一个文件夹里，再点「选择文件夹」"
    >
      <template #default>
        <div class="tip">
          <p>① <b>商品分类</b> 必填（格式「一级分类id|二级分类id」）。留空或填错，这一行就不导入，原因写在下方日志里。导入的商品自动归属当前商户。</p>
          <p>② 在 Excel 旁边建一个<b>以商品料号命名的子文件夹</b>（如 <code>批量上传测试123/</code>），把图片放进去，
            文件名只写用途就行：<code>img.jpg</code>＝轮播图、<code>3D图集.jpg</code>＝3D图集。
            <el-link type="primary" :underline="false" @click="showRules = !showRules">
              {{ showRules ? '收起命名规则' : '查看全部命名规则' }}
            </el-link>
          </p>
          <p class="tip-note">图片<b>必须放进这样的子文件夹</b>里，平铺在 Excel 旁边的图片不会导入。
            文件名前面的料号加不加都行、写错也没关系（归属只看文件夹）。</p>
          <p>③ 表里同一个 SKU 只导第一行；库里已存在的 SKU 按下面「库内已有同一 SKU」的选择处理（默认跳过，跳过就什么都不改）。</p>

          <div v-if="showRules" class="rules">
            <table class="rule-table">
              <tr><th>这是什么图</th><th>文件名（放进以料号命名的子文件夹里时）</th><th>几张</th></tr>
              <tr><td>轮播图（商品主图）</td><td><code>img.jpg</code>、<code>img2.jpg</code></td><td>可多张</td></tr>
              <tr><td>3D图集</td><td><code>3D图集.jpg</code>、<code>3D图集2.jpg</code></td><td>可多张</td></tr>
              <tr><td>2D图</td><td><code>2D图.jpg</code></td><td>只能一张</td></tr>
              <tr><td>3D图</td><td><code>3D图.stp</code></td><td>只能一张</td></tr>
              <tr><td>完整SGS图</td><td><code>SGS图.pdf</code></td><td>只能一张</td></tr>
              <tr><td>完整承诺书</td><td><code>承诺书.pdf</code></td><td>只能一张</td></tr>
              <tr><td>PDF产品图</td><td><code>PDF.pdf</code></td><td>只能一张</td></tr>
            </table>
            <p class="rules-note">
              文件名前面的「料号」不用写：文件放进以商品料号命名的子文件夹里，名字只写用途就行；写上前缀也不影响（写错也认，归属只看文件夹）。
              平铺在 Excel 旁边的图片不导入。
              图片格式 jpg / jpeg / png / gif / webp / bmp 都可以；名字里的用途必须是上面这几个词，否则会被忽略。
              多张的按名字里的数字从小到大排（不写数字的最前）。没有的文件不用做。
            </p>
          </div>
        </div>
      </template>
    </el-alert>

    <div class="pick-row">
      <el-button type="primary" :icon="FolderOpened" :disabled="importing" @click="folderInput?.click()">
        选择文件夹
      </el-button>
      <!-- 文件夹选择用 webkitdirectory，不弹「允许此网站查看文件」权限框（showDirectoryPicker 每次都要问） -->
      <input ref="folderInput" type="file" webkitdirectory directory multiple style="display:none" @change="onFolderPicked" />
      <el-button :icon="Download" :loading="downloading" @click="downloadTemplate">
        下载模板
      </el-button>
      <span v-if="excelName" class="pick-file">
        已选择：<b>{{ excelName }}</b>
        <span class="size">{{ humanSize(fileSize) }}</span>
      </span>
      <span v-else class="pick-file pick-file--empty">尚未选择文件夹</span>
    </div>

    <div v-if="excelName" class="res-row">
      <span class="res-label">资源文件：</span>
      <el-tag v-if="resourceFiles.length" type="success" effect="plain">
        {{ resourceFiles.length }} 个（{{ humanSize(resourceSize) }}）
      </el-tag>
      <el-tag v-else type="warning" effect="plain">未发现图片/资料（只导 Excel 数据）</el-tag>
      <el-tag v-if="flatIgnored" type="danger" effect="plain">已忽略平铺的 {{ flatIgnored }} 个图片</el-tag>
      <template v-if="uploadStats">
        <el-tag type="success" effect="dark">已上传 {{ uploadStats.stored }}</el-tag>
        <el-tag v-if="uploadStats.failed" type="danger" effect="dark">失败 {{ uploadStats.failed }}</el-tag>
      </template>
      <span class="res-hint">按文件名识别 SKU 与用途，导入前先上传</span>
    </div>

    <el-progress
      v-if="importing"
      class="imp-progress"
      :percentage="progressPercent"
      :status="progressStatus"
    />
    <p v-if="importing && progressMsg" class="progress-msg">{{ progressMsg }}</p>

    <div class="dup-row">
      <span class="source-label">库内已有同一 SKU：</span>
      <el-radio-group v-model="dupAction" :disabled="importing">
        <el-radio value="skip">跳过</el-radio>
        <el-radio value="update">更新</el-radio>
      </el-radio-group>
      <span class="dup-hint">
        {{ dupAction === 'skip' ? '不改已有数据和资源' : '按 Excel 覆盖数据，图片换成本次上传的这批' }}
      </span>
    </div>

    <div v-if="summary" class="summary">
      <el-tag type="success" effect="dark">新增 {{ summary.inserted }}</el-tag>
      <el-tag v-if="summary.updated" type="warning" effect="dark">更新 {{ summary.updated }}</el-tag>
      <el-tag type="info">跳过 {{ summary.skipped }}</el-tag>
      <el-tag type="danger">失败 {{ summary.failed }}</el-tag>
      <span class="summary-total">共 {{ summary.total }} 行</span>
    </div>

    <div v-if="log.length" class="log-wrap">
      <div class="log-head">
        <span>导入日志</span>
        <el-button link type="primary" @click="copyLog">复制日志</el-button>
      </div>
      <div ref="logBox" class="log-box">
        <div v-for="(l, i) in log" :key="i" class="log-line" :class="'is-' + l.status">
          <span class="log-row">第{{ l.row }}行</span>
          <span class="log-sku">{{ l.sku || '-' }}</span>
          <span class="log-name">{{ l.name }}</span>
          <span class="log-msg">{{ l.msg }}</span>
        </div>
      </div>
    </div>

    <template #footer>
      <el-button :disabled="importing" @click="visible = false">关 闭</el-button>
      <el-button type="primary" :loading="importing" :disabled="!excelFile" @click="confirmImport">
        {{ importing ? '导入中…' : '开始导入' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, nextTick } from 'vue'
import { ElMessage } from 'element-plus'
import { FolderOpened, Download } from '@element-plus/icons-vue'
import request from '@/utils/request'

const emit = defineEmits(['success', 'closed'])

const visible = defineModel({ type: Boolean, default: false })
const importing = ref(false)
const downloading = ref(false)
const excelFile = ref(null)
const excelName = ref('')
const fileSize = ref(0)

// 库内已有同一 SKU 时：skip=跳过（数据不动，只补空）/ update=更新（数据覆盖 + 资源合并）；默认跳过
const dupAction = ref('skip')
// 命名规则默认收起，需要时再展开（省地方）
const showRules = ref(false)

// 与 Excel 同文件夹的图片/资料：{ file: File, path: '子目录/文件名' }
const resourceFiles = ref([])
const resourceSize = ref(0)
const progressPercent = ref(0)
const progressMsg = ref('')
const progressStatus = ref('')
// 资源上传结果统计（{ stored, failed }），导入完成后展示
const uploadStats = ref(null)
// 平铺在所选文件夹根下、被忽略的图片数（这类图片不导入）
const flatIgnored = ref(0)
// folderInput：隐藏的 <input webkitdirectory>，点「选择文件夹」时由它唤起系统选目录对话框
const folderInput = ref(null)
// 本次上传成功的资源清单（后端据此清理「没入库商品」的那些文件；不进响应式）
let uploadedItems = []

const log = ref([])
const summary = ref(null)
const logBox = ref()

// 一次请求最多带多少个资源文件 / 总体积（服务端 post_max_size=50M，留足余量）
const UPLOAD_BATCH = 10
const UPLOAD_BATCH_BYTES = 30 * 1024 * 1024
// 资源文件（按名识别）允许的扩展名
const RESOURCE_EXT = /\.(jpe?g|png|gif|webp|bmp|pdf|dwg|dxf|igs|iges|stp|step)$/i

function open() {
  visible.value = true
}
function reset() {
  excelFile.value = null
  excelName.value = ''
  fileSize.value = 0
  resourceFiles.value = []
  resourceSize.value = 0
  uploadStats.value = null
  flatIgnored.value = 0
  uploadedItems = []
  progressPercent.value = 0
  progressMsg.value = ''
  progressStatus.value = ''
  dupAction.value = 'skip'
  showRules.value = false
  log.value = []
  summary.value = null
  importing.value = false
}

function humanSize(n) {
  if (!n) return ''
  if (n < 1024) return n + ' B'
  if (n < 1024 * 1024) return (n / 1024).toFixed(1) + ' KB'
  return (n / 1024 / 1024).toFixed(2) + ' MB'
}

/**
 * onFolderPicked：用 <input webkitdirectory> 选整个文件夹后解析出 Excel 与资源文件。
 * 不用 showDirectoryPicker：那个 API 每次都要弹「是否允许此网站查看和复制文件」，无法默认允许；
 * webkitdirectory 只走系统选目录对话框，不会再弹权限框。
 * **只收子目录里的文件**：归属只看子目录名（= 商品料号），平铺在 Excel 旁边的图片不导入。
 */
function onFolderPicked(e) {
  // 本次选中的全部文件（含各级子目录，相对路径在 webkitRelativePath 里）
  // 过滤掉 Office 打开文件时生成的 ~$ 锁文件（只有 100 多字节，不是真 Excel）和隐藏文件
  const files = Array.from(e.target.files || []).filter((f) => !/^~\$/.test(f.name) && !f.name.startsWith('.'))
  // 清空 input.value，否则再次选同一个文件夹不会触发 change
  e.target.value = ''
  if (!files.length) return

  // relOf：去掉第一段（用户选中的根文件夹名），剩下的才是「料号文件夹/文件名」
  const relOf = (f) => {
    const p = String(f.webkitRelativePath || f.name)
    const i = p.indexOf('/')
    return i < 0 ? '' : p.slice(i + 1)
  }

  // 找 Excel：优先名字带「商品信息」的，否则取第一个 .xlsx/.xls
  let excel = files.find((f) => /\.xlsx?$/i.test(f.name) && /商品信息/.test(f.name))
  if (!excel) excel = files.find((f) => /\.xlsx?$/i.test(f.name))
  if (!excel) {
    ElMessage.error('所选文件夹里没有 Excel 文件（.xlsx/.xls）')
    return
  }
  excelFile.value = excel
  excelName.value = excel.name
  fileSize.value = excel.size
  log.value = []
  summary.value = null

  // 资源文件：必须在「料号子文件夹」里；平铺在根目录的图片跳过并计数
  flatIgnored.value = 0
  const list = []
  for (const f of files) {
    if (f === excel) continue
    if (!RESOURCE_EXT.test(f.name)) continue
    const rel = relOf(f)
    if (rel === '' || rel.indexOf('/') < 0) {
      flatIgnored.value++
      continue
    }
    list.push({ file: f, path: rel })
  }
  resourceFiles.value = list
  resourceSize.value = list.reduce((s, it) => s + (it.file.size || 0), 0)
  if (flatIgnored.value) {
    ElMessage.warning(
      `有 ${flatIgnored.value} 个图片平铺在文件夹里，不会导入：请新建一个以商品料号命名的子文件夹，把它们放进去`
    )
  }
}

/**
 * 先上传资源文件（分批），返回失败清单；后端的 INSERT 靠目录里的文件回填字段，
 * 所以资源必须在 Excel 导入之前落盘。
 */
async function uploadResources() {
  const list = resourceFiles.value
  if (!list.length) return []
  const failures = []
  let done = 0
  let stored = 0
  progressStatus.value = ''
  while (done < list.length) {
    // 按「最多 10 个 / 最多 30MB」攒一批，避免撞上服务端 post_max_size
    const batch = []
    let bytes = 0
    for (let i = done; i < list.length; i++) {
      const size = list[i].file.size || 0
      if (batch.length && (batch.length >= UPLOAD_BATCH || bytes + size > UPLOAD_BATCH_BYTES)) break
      batch.push(list[i])
      bytes += size
    }
    const fd = new FormData()
    for (const it of batch) fd.append('files[]', it.file, it.file.name)
    // manifest = 与 files 同序的相对路径：后端据此按「所在子目录」判断文件属于哪个商品（前缀可随意）
    fd.append('manifest', JSON.stringify(batch.map((it) => it.path)))
    try {
      // request 拦截器只回传 data：{ stored:[…], failed:[{name,msg}], stored_count, failed_count }
      const res = await request.post('/merchant/goods/uploadImportResource', fd)
      const bad = Array.isArray(res?.failed) ? res.failed : []
      for (const f of bad) failures.push(`${f.name}：${f.msg}`)
      if (Array.isArray(res?.stored)) uploadedItems.push(...res.stored)
      stored += Number(res?.stored_count ?? (Array.isArray(res?.stored) ? res.stored.length : 0)) || 0
    } catch (e) {
      for (const it of batch) failures.push(`${it.path}：上传失败（${e?.message || '请求异常'}）`)
    }
    done += batch.length
    progressPercent.value = Math.round((done / list.length) * 50) // 上传占前 50%
    progressMsg.value = `正在上传资源 ${done}/${list.length} …`
  }
  uploadStats.value = { stored, failed: failures.length }
  return failures
}

async function confirmImport() {
  if (!excelFile.value) {
    ElMessage.warning('请先选择文件夹')
    return
  }
  let source = 0

  importing.value = true
  log.value = []
  summary.value = null
  progressPercent.value = 0
  progressMsg.value = ''
  progressStatus.value = ''
  try {
    // 1) 资源文件先落盘（后端导入时按目录里的文件回填图片/资料字段）
    const uploadFailures = await uploadResources()
    progressPercent.value = 50

    // 2) Excel
    progressMsg.value = '正在导入商品数据…'
    const fd = new FormData()
    fd.append('file', excelFile.value)
    fd.append('product_source', source)
    // 上传清单：后端会把「没有入库商品」的资源文件清掉（失败行的资源不该留在服务器上）
    fd.append('uploaded', JSON.stringify(uploadedItems))
    fd.append('dup_action', dupAction.value)
    const res = await request.post('/merchant/goods/importProducts', fd)
    log.value = Array.isArray(res?.log) ? res.log : []
    summary.value = res?.summary || null
    if (uploadFailures.length) {
      for (const f of uploadFailures.slice(0, 20)) {
        log.value.unshift({ row: '-', sku: '', name: '资源上传', status: 'failed', msg: f })
      }
      if (uploadFailures.length > 20) {
        log.value.unshift({
          row: '-', sku: '', name: '资源上传',
          status: 'failed',
          msg: `另有 ${uploadFailures.length - 20} 个资源文件上传失败，此处不再逐条列出`
        })
      }
    }
    progressPercent.value = 100
    progressStatus.value = uploadFailures.length ? 'warning' : 'success'
    progressMsg.value = uploadFailures.length
      ? `导入完成，但有 ${uploadFailures.length} 个资源文件上传失败`
      : '导入完成'

    const s = summary.value || {}
    // 资源上传结果单独报出来：不再出现「导入成功但图片没上去」这种看不清的情况
    const us = uploadStats.value
    let resTip = ''
    if (us) {
      resTip = `，资源成功 ${us.stored} / 失败 ${us.failed}`
      if (us.failed) ElMessage.warning(`有 ${us.failed} 个资源文件上传失败，详见下方日志`)
    }
    ElMessage.success(
      `导入完成：新增 ${s.inserted || 0}，更新 ${s.updated || 0}，跳过 ${s.skipped || 0}，失败 ${s.failed || 0}${resTip}`
    )
    emit('success')
    await nextTick()
    if (logBox.value) logBox.value.scrollTop = 0
  } catch (e) {
    progressStatus.value = 'exception'
    progressMsg.value = e?.message || '导入失败'
    // 错误提示由 request 拦截器给出
  } finally {
    importing.value = false
  }
}

async function copyLog() {
  const text = log.value
    .map((l) => `第${l.row}行\t${l.sku}\t${l.name}\t${l.msg}`)
    .join('\n')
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
.tip { font-size: 12px; color: #303133; }
.tip p { margin: 0 0 3px; line-height: 1.65; }
.tip code { background: #f5f7fa; padding: 0 4px; border-radius: 3px; color: #c0392b; }
.rules { margin: 6px 0 2px; }
.rule-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.rule-table th, .rule-table td { border: 1px solid #e4e7ed; padding: 2px 6px; text-align: left; }
.rule-table th { background: #f5f7fa; font-weight: 600; color: #606266; }
.rule-table td:last-child { white-space: nowrap; }
.rules-note { margin: 4px 0 0; color: #909399; font-size: 12px; }
.tip-note { color: #909399; }
.pick-row { display: flex; align-items: center; gap: 12px; margin: 10px 0 8px; }
.pick-file { font-size: 13px; color: #606266; }
.pick-file b { color: #1f6feb; }
.pick-file--empty { color: #a8abb2; }
.pick-file .size { color: #909399; margin-left: 6px; font-size: 12px; }

.dup-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 8px 0 0; }
.dup-hint { font-size: 12px; color: #909399; }
.res-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; }
.res-label { font-size: 13px; color: #606266; }
.res-hint { font-size: 12px; color: #909399; }

.imp-progress { margin: 4px 0 0; }
.progress-msg { margin: 6px 0 0; font-size: 12px; color: #606266; }

.source-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.source-label { font-size: 13px; color: #606266; }
.source-input { width: 220px; }

.summary { display: flex; align-items: center; gap: 8px; margin-top: 14px; }
.summary-total { font-size: 12px; color: #909399; }

.log-wrap { margin-top: 12px; border: 1px solid #ebeef5; border-radius: 6px; overflow: hidden; }
.log-head {
  display: flex; align-items: center; justify-content: space-between;
  padding: 6px 10px; background: #f5f7fa; font-size: 13px; color: #606266;
}
.log-box { max-height: 260px; overflow: auto; font-family: Consolas, Monaco, monospace; font-size: 12px; }
.log-line { display: flex; gap: 8px; padding: 4px 10px; border-top: 1px solid #f2f6fc; }
.log-row { width: 58px; color: #909399; flex-shrink: 0; }
.log-sku { width: 150px; color: #303133; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex-shrink: 0; }
.log-name { flex: 1; color: #606266; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.log-msg { flex-shrink: 0; }
.is-inserted .log-msg { color: #67c23a; }
.is-skipped .log-msg { color: #909399; }
.is-failed .log-msg { color: #f56c6c; }
</style>
