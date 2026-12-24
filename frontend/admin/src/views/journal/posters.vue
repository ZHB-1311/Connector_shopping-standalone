<template>
  <DataTable :data="list" :loading="loading" :total="total" :page="page" :page-size="pageSize"
    :row-class-name="rowCls" @change="onPagerChange">
    <template #toolbar>
      <span class="title">海报列表</span>
      <div class="ops">
        <el-select v-model="query.jid" placeholder="全部期刊" clearable filterable style="width:220px" @change="reload">
          <el-option v-for="j in journals" :key="j.id" :label="j.name + ' (ID:' + j.id + ') 海报数：' + (j.poster_count || 0)" :value="j.id" />
        </el-select>
        <el-input v-model="query.name" placeholder="海报名称/公司名" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button :type="query.dup === 'img' ? 'primary' : 'default'" @click="toggleDup('img')">图片重复</el-button>
        <el-button :type="query.dup === 'name' ? 'primary' : 'default'" @click="toggleDup('name')">名称重复</el-button>
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
        <span class="dup-hint">点「图片重复/名称重复」只看重复项；点列表里彩色标签可高亮同组</span>
      </div>
    </template>

    <el-table-column prop="jid" label="期刊ID" width="90" />
    <el-table-column prop="jname" label="期刊" min-width="180" show-overflow-tooltip />
    <el-table-column label="图片" width="104">
      <template #default="{ row }">
        <div class="poster-img" :style="imgStyle(row)">
          <el-image v-if="row.img" :src="thumbSrc(row)" style="width:64px;height:64px" fit="cover"
            :preview-src-list="[row.img]" preview-teleported lazy @error="onImgErr(row)" />
          <span v-else style="color:#c0c4cc">-</span>
        </div>
      </template>
    </el-table-column>
    <el-table-column prop="txt" label="名称" min-width="200" show-overflow-tooltip />
    <el-table-column label="重复提示" min-width="220">
      <template #default="{ row }">
        <div class="dup-tags">
          <span v-if="row.img_total >= 2" class="dup-tag" :class="{ on: isHL(row,'img') }"
            :style="{ '--c': IMG_COLOR }" @click="toggleHL('img', row.nimg)">
            <i class="dot" :style="{ background: IMG_COLOR }"></i>图片重复 ×{{ row.img_total }}
          </span>
          <span v-if="row.name_total >= 2" class="dup-tag" :class="{ on: isHL(row,'name') }"
            :style="{ '--c': NAME_COLOR }" @click="toggleHL('name', row.ntxt)">
            <i class="dot" :style="{ background: NAME_COLOR }"></i>名称重复 ×{{ row.name_total }}
          </span>
          <span v-if="row.img_total < 2 && row.name_total < 2" class="dup-none">无重复</span>
        </div>
      </template>
    </el-table-column>
    <el-table-column label="时间" width="160">
      <template #default="{ row }">{{ fmtTime(row.time) }}</template>
    </el-table-column>
    <el-table-column label="操作" width="240" fixed="right">
      <template #default="{ row }">
        <el-button link type="primary" @click="renamePoster(row)">重命名</el-button>
        <el-button link type="warning" @click="openMove(row, 'mv')">移动</el-button>
        <el-button link type="success" @click="openMove(row, 'cp')">复制</el-button>
        <el-button link type="danger" @click="deletePoster(row)">删除</el-button>
      </template>
    </el-table-column>
  </DataTable>

  <el-dialog v-model="moveVisible" :title="moveMode === 'mv' ? '移动到其他期刊' : '复制到其他期刊'" width="420px">
    <el-select v-model="moveTarget" placeholder="请选择目标期刊" filterable style="width:100%">
      <el-option v-for="j in targetJournals" :key="j.id" :label="j.name + ' (ID:' + j.id + ')'" :value="j.id" />
    </el-select>
    <template #footer>
      <el-button @click="moveVisible = false">取消</el-button>
      <el-button type="primary" :loading="moving" @click="confirmMove">确定</el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { Search, Refresh } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'
import { pickList, pickTotal } from '@/utils/list'
import { toThumb } from '@/utils/img'
import DataTable from '@/components/DataTable.vue'

const journals = ref([])
const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const query = reactive({ jid: '', name: '', dup: '' })

const moveVisible = ref(false)
const moving = ref(false)
const moveMode = ref('mv')
const moveTarget = ref('')
const currentPoster = ref(null)
const targetJournals = computed(() => journals.value.filter((j) => Number(j.id) !== Number(currentPoster.value?.jid)))

// 重复类型固定配色：图片重复统一蓝色，名称重复统一红色，降低辨识成本
const IMG_COLOR = '#409eff'
const NAME_COLOR = '#f56c6c'
const failed = new Set()                     // 缩略图加载失败的 key，回退原图

// keyOf：用 期刊ID+海报下标 唯一定位一张海报
function keyOf(row) { return row.jid + '_' + row.idx }
// thumbSrc：展示用 220px 缩略图；失败过则直接用原图
function thumbSrc(row) { return failed.has(keyOf(row)) ? row.img : toThumb(row.img) }
function onImgErr(row) { failed.add(keyOf(row)) }
// hl：当前高亮的「类型+键」，点彩色标签只高亮同组，方便对照
const hl = reactive({ type: '', key: '' })
function toggleHL(type, key) {
  if (hl.type === type && hl.key === key) { hl.type = ''; hl.key = '' }
  else { hl.type = type; hl.key = key }
}
function isHL(row, type) {
  if (hl.type !== type) return false
  return (type === 'img' ? row.nimg : row.ntxt) === hl.key
}
// rowCls：被高亮的同组行加底色（图片重复=蓝、名称重复=红）
function rowCls({ row }) {
  if (hl.type && isHL(row, 'img')) return 'dup-hl dup-img'
  if (hl.type && isHL(row, 'name')) return 'dup-hl dup-name'
  return ''
}
// imgStyle：图片本身重复时给图框描蓝色边，即使没点标签也能看出成组
function imgStyle(row) {
  if (row.img_total >= 2) return { borderColor: IMG_COLOR, boxShadow: '0 0 0 2px ' + IMG_COLOR + '22' }
  return {}
}

async function loadJournals() {
  try {
    const res = await request.get('/admin/journal/cate')
    journals.value = pickList(res)
  } catch (e) {
    journals.value = []
  }
}

async function load() {
  loading.value = true
  try {
    const params = { page: page.value, limit: pageSize.value }
    if (query.jid !== '' && query.jid != null) params.jid = query.jid
    if (query.name) params.name = query.name
    if (query.dup) params.dup = query.dup
    const res = await request.get('/admin/journal/posterList', { params })
    list.value = pickList(res)
    total.value = Number(pickTotal(res, 0))
  } catch (e) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

function reload() { page.value = 1; load() }
function onPagerChange(p, s) {
  if (s !== undefined && s !== null) pageSize.value = s
  page.value = p
  load()
}
function toggleDup(d) { query.dup = query.dup === d ? '' : d; reload() }
function fmtTime(t) {
  if (!t) return '-'
  const n = Number(t)
  if (!n) return String(t)
  const d = new Date(n * 1000)
  const p = (x) => String(x).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(d.getHours())}:${p(d.getMinutes())}`
}

async function renamePoster(p) {
  let val
  try {
    const r = await ElMessageBox.prompt('请输入新的名称', '重命名海报', { inputValue: p.txt || '' })
    val = (r.value || '').trim()
  } catch (e) { return }
  if (!val) { ElMessage.warning('名称不能为空'); return }
  try {
    await request.post('/admin/journal/posterRename', { jid: p.jid, idx: p.idx, txt: val })
    ElMessage.success('已重命名')
    load()
  } catch (e) { /* ignore */ }
}

async function deletePoster(p) {
  try { await ElMessageBox.confirm('确定要删除该海报吗？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.post('/admin/journal/posterDelete', { jid: p.jid, idx: p.idx })
    ElMessage.success('已删除')
    load()
  } catch (e) { /* ignore */ }
}

function openMove(p, mode) {
  currentPoster.value = p
  moveMode.value = mode
  moveTarget.value = ''
  moveVisible.value = true
}

async function confirmMove() {
  if (!moveTarget.value) { ElMessage.warning('请选择目标期刊'); return }
  moving.value = true
  try {
    const url = moveMode.value === 'mv' ? '/admin/journal/posterMove' : '/admin/journal/posterCopy'
    await request.post(url, { jid: currentPoster.value.jid, idx: currentPoster.value.idx, target_jid: moveTarget.value })
    ElMessage.success(moveMode.value === 'mv' ? '已移动' : '已复制')
    moveVisible.value = false
    load()
  } catch (e) { /* ignore */ } finally {
    moving.value = false
  }
}

onMounted(() => { loadJournals(); load() })
</script>

<style scoped>
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.poster-img { width: 64px; height: 64px; border: 2px solid transparent; border-radius: 6px; overflow: hidden; box-sizing: border-box; }
.poster-img :deep(.el-image) { width: 60px; height: 60px; }
.dup-tags { display: flex; flex-wrap: wrap; gap: 6px; }
.dup-tag { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 10px; font-size: 12px; cursor: pointer; border: 1px solid var(--c); color: #333; background: #fff; user-select: none; }
.dup-tag .dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.dup-tag.on { background: var(--c); color: #fff; }
.dup-none { color: #c0c4cc; font-size: 12px; }
.dup-hint { color: #909399; font-size: 12px; margin-left: 4px; }
:deep(.el-table .dup-hl.dup-img) { background: #ecf3ff !important; }
:deep(.el-table .dup-hl.dup-name) { background: #fef0f0 !important; }
</style>
