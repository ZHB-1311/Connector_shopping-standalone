<template>
  <DataTable
    :key="tableKey"
    ref="tableComp"
    :data="treeData"
    :loading="loading"
    :show-pager="false"
    height="calc(100vh - 250px)"
    row-key="id"
    :tree-props="{ children: 'children' }"
    :default-expand-all="expandAll"
    @row-click="onRowClick"
  >
    <template #toolbar>
      <span class="title">商品分类</span>
      <span class="summary">
        一级分类 <b>{{ topCount }}</b> 个 · 二级分类 <b>{{ subCount }}</b> 个
        <em>LEVEL / 产品数 取自 sp_goods_cate，与 nshop 同结构</em>
      </span>
      <div class="ops">
        <el-input v-model="keyword" class="kw" placeholder="搜索分类名 / ID" clearable :prefix-icon="Search" />
        <el-button :icon="expandAll ? Fold : Expand" @click="toggleExpandAll">
          {{ expandAll ? '收起全部' : '展开全部' }}
        </el-button>
        <el-button :icon="Refresh" :loading="numLoading" @click="updateNum">更新产品数</el-button>
        <el-button type="primary" :icon="Plus" @click="openForm(null, 0)">添加一级分类</el-button>
      </div>
    </template>

    <!-- 分类：树列（展开箭头 + 添加子类 + ID + 主分类徽标 + 名称 + 子类数） -->
    <el-table-column label="分类" min-width="360">
      <template #default="{ row }">
        <span class="cate-cell">
          <el-button class="add-child" link type="primary" :icon="Plus" title="在该分类下新增子分类"
            @click.stop="openForm(null, row.id)" />
          <span class="cid" :title="'分类 ID：' + row.id">{{ row.id }}</span>
          <el-tag v-if="Number(row.level) === 1" class="badge-main" size="small" effect="dark" disable-transitions>
            主分类
          </el-tag>
          <span class="cname">{{ row.name }}</span>
          <el-tag v-if="hasKids(row)" class="badge-kids" size="small" type="success" effect="light" round
            disable-transitions>
            {{ kidCount(row) }}个子类
          </el-tag>
          <span v-if="row.sub_name" class="sub-name">{{ row.sub_name }}</span>
        </span>
      </template>
    </el-table-column>

    <!-- LEVEL：分类层级（1 一级 / 2 二级 / 3 三级） -->
    <el-table-column label="LEVEL" width="112" align="center">
      <template #default="{ row }">
        <span class="lv">
          <b>{{ row.level }}</b>
          <em>{{ levelText(row.level) }}</em>
        </span>
      </template>
    </el-table-column>

    <el-table-column label="产品数" width="100" align="center">
      <template #default="{ row }"><span class="num">{{ Number(row.amount) || 0 }}</span></template>
    </el-table-column>

    <el-table-column label="排序" width="120" align="center">
      <template #default="{ row }">
        <span class="cell-stop" @click.stop>
          <el-input-number :model-value="Number(row.sort) || 0" size="small" :controls="false" :min="0"
            style="width:88px" @change="(v) => saveSort(row, v)" />
        </span>
      </template>
    </el-table-column>

    <el-table-column label="是否显示" width="92" align="center">
      <template #default="{ row }">
        <span class="cell-stop" @click.stop>
          <el-switch :model-value="Number(row.status) === 1" @change="() => toggleStatus(row)" />
        </span>
      </template>
    </el-table-column>

    <!-- 商品图显示：关闭后该分类下商品图链接拼 _nophotos，前台加载 404 不显示真图 -->
    <el-table-column label="商品图" width="92" align="center">
      <template #default="{ row }">
        <span class="cell-stop" @click.stop>
          <el-switch :model-value="Number(row.goods_pic_show ?? 1) === 1" @change="() => toggleGoodsPic(row)" />
        </span>
      </template>
    </el-table-column>

    <el-table-column label="操作" width="140" align="center" fixed="right">
      <template #default="{ row }">
        <span class="cell-stop" @click.stop>
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </span>
      </template>
    </el-table-column>

    <template #empty>
      <el-empty :description="keyword.trim() ? '没有匹配的分类' : '暂无分类'" :image-size="70" />
    </template>
  </DataTable>

  <!-- 新增/编辑 -->
  <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 商品分类'" width="640px" destroy-on-close>
    <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
      <el-form-item label="上级分类" prop="pid">
        <el-tree-select v-model="form.pid" :data="treeSelectData" check-strictly :render-after-expand="false"
          style="width:100%" placeholder="不选 = 一级分类" />
      </el-form-item>
      <el-form-item label="分类名" prop="name"><el-input v-model="form.name" /></el-form-item>
      <el-form-item label="副标题" prop="sub_name"><el-input v-model="form.sub_name" /></el-form-item>
      <el-form-item label="描述" prop="desc"><el-input v-model="form.desc" type="textarea" :rows="2" /></el-form-item>
      <el-form-item label="图标URL" prop="icon"><el-input v-model="form.icon" /></el-form-item>
      <el-form-item label="大图URL" prop="big_pic"><el-input v-model="form.big_pic" /></el-form-item>
      <el-form-item label="排序" prop="sort">
        <el-input-number v-model="form.sort" :min="0" />
        <span style="margin-left:8px;color:#909399;font-size:12.5px">越小越靠前；新建默认 100（同级末尾）</span>
      </el-form-item>
      <el-form-item label="推荐" prop="is_recommend">
        <el-select v-model="form.is_recommend" style="width:100%">
          <el-option label="推荐" :value="1" />
          <el-option label="普通" :value="2" />
        </el-select>
      </el-form-item>
      <el-form-item label="状态" prop="status">
        <el-select v-model="form.status" style="width:100%">
          <el-option label="显示" :value="1" />
          <el-option label="隐藏" :value="2" />
        </el-select>
      </el-form-item>
      <el-form-item label="可用于交易模块">
        <el-switch v-model="form.market_enabled" :active-value="1" :inactive-value="0" />
        <span class="form-hint">关闭后不出现在供应求购发布选择器与分类页</span>
      </el-form-item>
      <el-form-item label="发布需图片">
        <el-switch v-model="form.market_pic_required" :active-value="1" :inactive-value="0" />
        <span class="form-hint">该分类下发布出售/求购时至少上传 1 张图</span>
      </el-form-item>
      <el-form-item label="商品图显示">
        <el-switch v-model="form.goods_pic_show" :active-value="1" :inactive-value="0" />
        <span class="form-hint">关闭后该分类下商品图链接拼 _nophotos，前台图片不显示</span>
      </el-form-item>
      <el-form-item label="SEO标题" prop="seo_title"><el-input v-model="form.seo_title" /></el-form-item>
      <el-form-item label="SEO描述" prop="seo_desc"><el-input v-model="form.seo_desc" /></el-form-item>
      <el-form-item label="SEO关键词" prop="seo_keywords"><el-input v-model="form.seo_keywords" /></el-form-item>
    </el-form>
    <!-- 只读的库内身份字段：与 sp_goods_cate 一一对应，方便和 nshop 核对 -->
    <div v-if="editing" class="form-meta">
      <span>ID <b>{{ form.id }}</b></span>
      <span>PID <b>{{ form.pid }}</b></span>
      <span>LEVEL <b>{{ form.level }}</b>（{{ levelText(form.level) }}）</span>
    </div>
    <template #footer>
      <el-button @click="dialogVisible = false">取消</el-button>
      <el-button type="primary" :loading="saving" @click="save">保存</el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, nextTick } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Refresh, Search, Expand, Fold } from '@element-plus/icons-vue'
import DataTable from '@/components/DataTable.vue'
import request from '@/utils/request'
import { pickList } from '@/utils/list'

const list = ref([])
const loading = ref(false)
const numLoading = ref(false)
const dialogVisible = ref(false)
const editing = ref(false)
const saving = ref(false)
const form = reactive({})
const formRef = ref()
const tableComp = ref()
const keyword = ref('')
const expandAll = ref(false)
// el-table 的 default-expand-all 只在挂载时生效，「展开/收起全部」与搜索靠换 key 重挂载
const tableKey = ref(0)

const formRules = {
  name: [{ required: true, message: '请填写分类名', trigger: 'blur' }]
}

const topCount = computed(() => list.value.length)
const subCount = computed(() => list.value.reduce((n, c) => n + (c.children || []).length, 0))

// id -> { 分类名, 子类数 }：筛选后行上的 children 只是过滤结果，计数要用原始树
const index = computed(() => {
  const map = {}
  const walk = (nodes) => {
    for (const n of nodes || []) {
      map[n.id] = { name: n.name, kids: (n.children || []).length }
      if (n.children?.length) walk(n.children)
    }
  }
  walk(list.value)
  return map
})
function kidCount(row) { return index.value[row.id]?.kids ?? 0 }
function hasKids(row) { return kidCount(row) > 0 }

function levelText(lv) {
  return { 1: '一级', 2: '二级', 3: '三级' }[Number(lv)] || '未知'
}

// 搜索：命中的一级分类保留全部子类；否则只保留命中的子类
const treeData = computed(() => {
  const kw = keyword.value.trim().toLowerCase()
  if (!kw) return list.value
  const hit = (n) => String(n.name || '').toLowerCase().includes(kw) || String(n.id) === kw
  const out = []
  for (const top of list.value) {
    if (hit(top)) { out.push(top); continue }
    const kids = (top.children || []).filter(hit)
    if (kids.length) out.push({ ...top, children: kids })
  }
  return out
})

const treeSelectData = computed(() => {
  const excludeId = editing.value ? form.id : null
  const strip = (nodes) => {
    const out = []
    for (const n of nodes || []) {
      if (excludeId != null && n.id === excludeId) continue
      const item = {
        value: n.id,
        label: `${n.name}（PID ${n.pid} · LEVEL ${n.level}）`
      }
      if (n.children?.length) item.children = strip(n.children)
      out.push(item)
    }
    return out
  }
  return [{ value: 0, label: '不选 = 一级分类（PID 0 · LEVEL 1）' }, ...strip(list.value)]
})

// 展开状态：点行/点名称切换单个；搜索与「展开全部」靠重挂载整体展开
function onRowClick(row) {
  if (!hasKids(row)) return
  tableComp.value?.table?.toggleRowExpansion(row)
}

function toggleExpandAll() {
  expandAll.value = !expandAll.value
  tableKey.value++
}

watch(keyword, (v) => {
  expandAll.value = !!v.trim()
  tableKey.value++
})

async function load() {
  loading.value = true
  try {
    const res = await request.post('/admin/goodsCate/index', { page: 1, limit: 9999 })
    list.value = pickList(res)
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function fillForm(row, presetPid) {
  const d = {
    pid: presetPid !== undefined ? presetPid : 0,
    name: '', sub_name: '', desc: '', icon: '', big_pic: '',
    sort: 100, is_recommend: 2, status: 1,
    market_enabled: 1, market_pic_required: 0, goods_pic_show: 1,
    seo_title: '', seo_desc: '', seo_keywords: '',
    level: presetPid ? '' : 1
  }
  if (row) {
    for (const k of Object.keys(d)) if (row[k] !== undefined) d[k] = row[k]
    d.id = row.id
  }
  for (const k of Object.keys(form)) delete form[k]
  Object.assign(form, d)
}

function openForm(row, presetPid) {
  editing.value = !!row
  fillForm(row || null, presetPid)
  dialogVisible.value = true
}

async function save() {
  try { await formRef.value?.validate() } catch (e) { return }
  saving.value = true
  try {
    const url = editing.value ? '/admin/goodsCate/edit' : '/admin/goodsCate/add'
    await request.post(url, { ...form })
    ElMessage.success(editing.value ? '保存成功' : '新增成功')
    // 分类新增/改名成功后写版本号：商品编辑器切回来时据此只刷新分类下拉，不清空正在填的表单
    localStorage.setItem('admin_cate_version', String(Date.now()))
    dialogVisible.value = false
    load()
  } catch (e) {} finally { saving.value = false }
}

function payloadOf(row) {
  return {
    id: row.id, pid: row.pid, name: row.name, sub_name: row.sub_name, desc: row.desc,
    icon: row.icon, big_pic: row.big_pic, sort: row.sort, is_recommend: row.is_recommend,
    status: row.status, seo_title: row.seo_title, seo_desc: row.seo_desc, seo_keywords: row.seo_keywords,
    market_enabled: row.market_enabled ?? 1, market_pic_required: row.market_pic_required ?? 0,
    goods_pic_show: row.goods_pic_show ?? 1
  }
}

async function toggleStatus(row) {
  const next = Number(row.status) === 1 ? 2 : 1
  try {
    await request.post('/admin/goodsCate/edit', { ...payloadOf(row), status: next })
    // 后端会同步改下级显示状态；这里不整表重载，免得展开状态被重置
    row.status = next
    const cascade = (nodes) => {
      for (const n of nodes || []) {
        n.status = next
        if (n.children?.length) cascade(n.children)
      }
    }
    if (Number(row.level) === 1) cascade(row.children)
    ElMessage.success(next === 1 ? '已设为显示' : '已设为隐藏')
  } catch (e) { load() }
}

// toggleGoodsPic：点表格「商品图」开关时翻转该分类的商品图显示状态；保存后前台图片链接会拼 _nophotos 让图不显示
async function toggleGoodsPic(row) {
  // 先算下一状态：当前为 1（显示）就切成 0（不显示），否则切回 1
  const next = Number(row.goods_pic_show ?? 1) === 1 ? 0 : 1
  try {
    // 必须带完整 payload，否则 edit 接口会把没提交的字段按空值处理
    await request.post('/admin/goodsCate/edit', { ...payloadOf(row), goods_pic_show: next })
    // 本地立即回写开关状态，避免整表重载把树展开状态重置
    row.goods_pic_show = next
    // 提示运营操作已生效
    ElMessage.success(next === 1 ? '商品图已显示' : '商品图已关闭')
  } catch (e) {
    // 保存失败就重新拉列表，把开关恢复成库里的真实值
    load()
  }
}

async function remove(row) {
  if (!row) return
  const tip = kidCount(row) > 0
    ? `该分类下有 ${kidCount(row)} 个子分类，确定一并删除？`
    : '确定删除该分类？'
  try { await ElMessageBox.confirm(tip, '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.get('/admin/goodsCate/del', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
  } catch (e) {}
}

async function saveSort(row, sort) {
  try {
    await request.post('/admin/goodsCate/cateSortUpdate', { id: row.id, sort })
    row.sort = sort
    ElMessage.success('排序已更新')
  } catch (e) {}
}

async function updateNum() {
  numLoading.value = true
  try {
    await request.post('/admin/goodsCate/updateNum')
    ElMessage.success('产品数已更新')
    await load()
    await nextTick()
    tableKey.value++ // 立即反映到已展开的树
  } catch (e) {} finally { numLoading.value = false }
}

onMounted(load)
</script>

<style scoped>
.title { font-size: 16.5px; font-weight: 600; }
.summary { font-size: 13.5px; color: #909399; }
.summary b { color: #1f6feb; }
.summary em { font-style: normal; margin-left: 8px; color: #c0c4cc; }
.ops { margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap; }
.kw { width: 220px; }

/* 树列：+ / ID / 主分类徽标 / 名称 / 子类数 */
.cate-cell { display: inline-flex; align-items: center; gap: 6px; min-width: 0; }
.add-child { padding: 0 2px; height: auto; }
.cid {
  min-width: 40px; text-align: right; color: #909399; font-size: 12.5px;
  font-variant-numeric: tabular-nums; flex: none;
}
.badge-main { flex: none; }
.cname { color: #1f2d3d; font-weight: 600; }
.sub-name { color: #c0c4cc; font-size: 12.5px; }
.badge-kids { flex: none; }

.lv { display: inline-flex; align-items: baseline; gap: 6px; }
.lv b { font-variant-numeric: tabular-nums; color: #1f6feb; }
.lv em { font-style: normal; font-size: 12.5px; color: #909399; }

.num { font-variant-numeric: tabular-nums; color: #1f6feb; font-weight: 600; }

/* 一级分类行：左侧主色竖条（对齐参考稿） */
:deep(.el-table__row--level-0 > td:first-child) { box-shadow: inset 3px 0 0 #1f6feb; }

.form-meta {
  margin-top: -4px; padding: 10px 12px; background: #f5f7fa; border-radius: 6px;
  display: flex; gap: 22px; font-size: 12.5px; color: #909399;
}
.form-meta b { color: #1f6feb; font-variant-numeric: tabular-nums; }
.form-hint { margin-left: 10px; font-size: 12.5px; color: #909399; }
</style>
