<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">用户日志</span>
      <span class="hint">按用户查看购物车、资料下载与浏览历史；勾选商品后点「生成信息单」</span>
      <div class="ops">
        <el-button type="primary" :icon="Document" :disabled="activeTab === 'site' || (!selectedRows.length && !lastSheetIds.length) || addingInfo"
          :loading="addingInfo" @click="openInfoSheet">
          生成信息单{{ selectedRows.length ? '（' + selectedRows.length + '）' : '' }}
        </el-button>
      </div>
    </div>

    <el-tabs v-model="activeTab" class="tabs" @tab-change="onTabChange">
      <el-tab-pane label="购物车" name="cart" />
      <el-tab-pane label="下载记录" name="down" />
      <el-tab-pane label="浏览历史" name="footprint" />
      <el-tab-pane label="网站访问" name="site" />
    </el-tabs>

    <div class="filters">
      <el-input v-model="filters.userId" placeholder="用户ID（精确）" clearable style="width:150px"
        @keyup.enter="reload" @clear="reload" />
      <el-input v-model="filters.keyword" :placeholder="activeTab === 'site' ? '昵称 / 手机号 / 用户名 / IP' : '昵称 / 手机号 / 用户名'"
        clearable :style="{ width: activeTab === 'site' ? '250px' : '210px' }"
        @keyup.enter="reload" @clear="reload" />
      <el-input v-if="activeTab !== 'site'" v-model="filters.goodsId" placeholder="商品ID（精确）" clearable style="width:150px"
        @keyup.enter="reload" @clear="reload" />
      <el-date-picker v-model="filters.time" type="datetimerange" value-format="YYYY-MM-DD HH:mm:ss"
        range-separator="~" start-placeholder="开始时间" end-placeholder="结束时间" style="width:330px" />
      <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
      <el-button :icon="Refresh" @click="resetFilters">重置</el-button>
    </div>

    <el-table :key="activeTab" v-loading="loading" :data="list" border stripe height="calc(100vh - 330px)"
      @selection-change="onSelectionChange">
      <el-table-column v-if="activeTab !== 'site'" type="selection" width="50" />
      <template v-if="activeTab === 'cart'">
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column prop="user_id" label="用户ID" width="90" />
        <el-table-column prop="nickname" label="昵称" width="130" show-overflow-tooltip />
        <el-table-column label="商品图" width="90">
          <template #default="{ row }">
            <el-image v-if="cartImage(row)" :src="cartImage(row)" :preview-src-list="[cartImage(row)]"
              fit="cover" class="thumb" />
            <span v-else class="sub">-</span>
          </template>
        </el-table-column>
        <el-table-column label="商品" min-width="280">
          <template #default="{ row }">
            <a class="g-link" :href="goodsFrontUrl(row.goods_id)" target="_blank" rel="noopener"
              :title="row.goods_name || row.title">{{ row.goods_name || row.title || '-' }}</a>
            <div class="sub">料号 {{ row.goods_sku || row.sku || '-' }}</div>
          </template>
        </el-table-column>
        <el-table-column prop="price" label="单价" width="100">
          <template #default="{ row }">¥{{ row.price || 0 }}</template>
        </el-table-column>
        <el-table-column prop="create_time" label="加购时间" width="170" />
      </template>

      <template v-else-if="activeTab === 'down'">
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column prop="user_id" label="用户ID" width="90" />
        <el-table-column prop="nickname" label="昵称" width="130" show-overflow-tooltip />
        <el-table-column prop="phone" label="手机号" width="130" />
        <el-table-column label="商品图" width="90">
          <template #default="{ row }">
            <el-image v-if="cartImage(row)" :src="cartImage(row)" :preview-src-list="[cartImage(row)]"
              fit="cover" class="thumb" />
            <span v-else class="sub">-</span>
          </template>
        </el-table-column>
        <el-table-column label="商品" min-width="280">
          <template #default="{ row }">
            <a class="g-link" :href="goodsFrontUrl(row.goods_id || row.pid)" target="_blank" rel="noopener"
              :title="row.goods_name || '-'">{{ row.goods_name || '-' }}</a>
            <div class="sub">料号 {{ row.goods_sku || row.sku || '-' }}</div>
          </template>
        </el-table-column>
        <el-table-column prop="proid" label="资料类型" width="120">
          <template #default="{ row }">
            <el-tag size="small" type="info">{{ downTypeLabel(row.proid) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="time_text" label="下载时间" width="180">
          <template #default="{ row }">{{ row.time_text || '-' }}</template>
        </el-table-column>
      </template>

      <template v-else-if="activeTab === 'footprint'">
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column prop="user_id" label="用户ID" width="90" />
        <el-table-column prop="nickname" label="昵称" width="130" show-overflow-tooltip />
        <el-table-column label="商品图" width="90">
          <template #default="{ row }">
            <el-image v-if="cartImage(row)" :src="cartImage(row)" :preview-src-list="[cartImage(row)]"
              fit="cover" class="thumb" />
            <span v-else class="sub">-</span>
          </template>
        </el-table-column>
        <el-table-column label="商品" min-width="280">
          <template #default="{ row }">
            <a class="g-link" :href="goodsFrontUrl(row.goods_id)" target="_blank" rel="noopener"
              :title="row.goods_name || '-'">{{ row.goods_name || ('商品ID ' + row.goods_id) }}</a>
            <div class="sub">料号 {{ row.goods_sku || row.sku || '-' }}</div>
          </template>
        </el-table-column>
        <el-table-column prop="count" label="访问次数" width="100" />
        <el-table-column prop="ip" label="IP" width="130" />
        <el-table-column prop="date" label="访问日期" width="120" />
        <el-table-column prop="create_time" label="首次访问" width="170" />
        <el-table-column prop="update_time" label="最近访问" width="170" />
      </template>

      <template v-else>
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column prop="user_id" label="用户ID" width="90" />
        <el-table-column label="访问者" min-width="200">
          <template #default="{ row }">
            <span v-if="Number(row.user_id) > 0">{{ row.nickname || row.username || row.phone || ('用户 ' + row.user_id) }}</span>
            <el-tag v-else size="small" type="info">游客</el-tag>
            <div v-if="Number(row.user_id) > 0" class="sub">{{ row.username || '-' }} / {{ row.phone || '-' }}</div>
          </template>
        </el-table-column>
        <el-table-column prop="ip" label="IP" width="140" />
        <el-table-column prop="count" label="访问次数" width="100" />
        <el-table-column prop="path" label="最近访问页面" min-width="220" show-overflow-tooltip />
        <el-table-column prop="date" label="访问日期" width="120" />
        <el-table-column prop="create_time" label="首次访问" width="170" />
        <el-table-column prop="update_time" label="最近访问" width="170" />
        <el-table-column prop="user_agent" label="浏览器UA" min-width="220" show-overflow-tooltip />
      </template>

      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>

    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="onSizeChange" @current-change="onPageChange" />

    <!-- 生成信息单弹窗：仿前台信息单界面，数据来自后台独立 type=5 -->
    <el-dialog v-model="sheetVisible" title="生成信息单" width="1100px" top="4vh"
      :close-on-click-modal="false" destroy-on-close>
      <div v-loading="sheetLoading" class="sheet-wrap">
        <div class="sheet-left">
          <div class="sheet-doctabs">
            <el-radio-group v-model="sheetDocType" size="small">
              <el-radio-button :value="2">报价单</el-radio-button>
              <el-radio-button :value="3">样品单</el-radio-button>
              <el-radio-button :value="4">采购单</el-radio-button>
            </el-radio-group>
          </div>
          <div class="sheet-head">
            <span class="sheet-title">信息单 <em>{{ sheetList.length }} 件商品</em></span>
            <label class="sheet-checkall">
              <el-checkbox v-model="sheetAll" :indeterminate="sheetSome" @change="onSheetAll">全选</el-checkbox>
            </label>
          </div>
          <div v-if="sheetList.length" class="sheet-thead">
            <span>商品信息</span>
            <span>单价</span>
            <span>数量</span>
            <span>总价</span>
          </div>
          <div v-if="sheetList.length" class="sheet-list">
            <div v-for="r in sheetList" :key="r.id" class="sheet-row">
              <el-checkbox v-model="sheetSelected" :value="r.id" />
              <el-image v-if="cartImage(r)" :src="cartImage(r)" fit="cover" class="sheet-pic" />
              <span v-else class="sheet-pic sheet-ph">无图</span>
              <div class="sheet-info">
                <a class="g-link" :href="goodsFrontUrl(r.goods_id)" target="_blank" rel="noopener">{{ r.goods_name || r.title }}</a>
                <div class="sub">{{ r.goods_sku || r.sku || '-' }}</div>
              </div>
              <el-input-number v-model="r.price" :min="0" :precision="2" :controls="false" class="sheet-price"
                @change="saveSheetItem(r)" />
              <el-input-number v-model="r.goods_num" :min="1" :precision="0" class="sheet-num"
                @change="saveSheetItem(r)" />
              <span class="sheet-amount">¥{{ roundTotal(sheetRowTotal(r)).toFixed(1) }}</span>
            </div>
          </div>
          <el-empty v-else description="暂无商品，请先勾选日志并点「生成信息单」" :image-size="60" />
        </div>
        <div class="sheet-right">
          <div class="sheet-form-title">{{ sheetDocTitle }}信息</div>
          <div class="sheet-rowstat"><span>已选件数</span><b>{{ sheetSelected.length }}</b></div>
          <div class="sheet-rowstat"><span>累计金额</span><b class="amount">¥{{ sheetTotal }}</b></div>
          <el-form label-position="top" class="sheet-form">
            <el-form-item label="公司名称"><el-input v-model="sheetForm.name" placeholder="输入公司名" /></el-form-item>
            <el-form-item v-if="sheetDocType === 4" label="订单编号"><el-input v-model="sheetForm.po" /></el-form-item>
            <el-form-item :label="sheetDocType === 3 ? '申请人' : '联系人'"><el-input v-model="sheetForm.username" /></el-form-item>
            <el-form-item label="联系电话"><el-input v-model="sheetForm.tel" /></el-form-item>
            <el-form-item label="传真电话"><el-input v-model="sheetForm.fax" /></el-form-item>
            <el-form-item label="联系地址"><el-input v-model="sheetForm.address" type="textarea" :rows="2" /></el-form-item>
            <el-form-item v-if="sheetDocType !== 4" label="网络联系方式"><el-input v-model="sheetForm.po" /></el-form-item>
            <template v-if="sheetDocType === 2">
              <el-form-item label="交货地址"><el-input v-model="sheetForm.address1" type="textarea" :rows="2" /></el-form-item>
              <el-form-item label="付款地址"><el-input v-model="sheetForm.address2" type="textarea" :rows="2" /></el-form-item>
            </template>
            <template v-if="sheetDocType === 4">
              <el-form-item label="税务选项">
                <el-select v-model="sheetForm.tax" clearable placeholder="--请选择--">
                  <el-option label="含13%增值税" value="1" />
                  <el-option label="未税" value="2" />
                  <el-option label="含税普通发票" value="3" />
                </el-select>
              </el-form-item>
              <el-form-item label="付款选项">
                <el-select v-model="sheetForm.pay" clearable placeholder="--请选择--">
                  <el-option label="款到发货" value="1" />
                  <el-option label="货到验收合格后支付全款" value="2" />
                  <el-option label="合同生效后3天内预付70%，验收后7个工作日内付尾款" value="3" />
                  <el-option label="其他 月结30天" value="4" />
                  <el-option label="其他 月结60天" value="5" />
                </el-select>
              </el-form-item>
              <el-form-item label="收货地址"><el-input v-model="sheetForm.address1" type="textarea" :rows="2" /></el-form-item>
            </template>
            <el-form-item label="模板">
              <el-radio-group v-model="sheetForm.ctype">
                <el-radio :value="1">模板一</el-radio>
                <el-radio :value="2">模板二</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-form>
          <el-button type="primary" class="sheet-gen" :disabled="!sheetSelected.length || sheetSaving"
            :loading="sheetSaving" @click="generateInfoSheet">生成{{ sheetDocTitle }}</el-button>
        </div>
      </div>
    </el-dialog>
  </el-card>
</template>

<script setup>
// 引入 Vue 的响应式 API 与挂载钩子，页面状态和初始化都靠它们
import { ref, reactive, computed, onMounted } from 'vue'
// 引入 Element Plus 的查询/重置/生成信息单图标，按钮上显示
import { Search, Refresh, Document } from '@element-plus/icons-vue'
// 引入消息提示，写入成功或失败后给用户反馈结果
import { ElMessage } from 'element-plus'
// 引入统一请求封装：拦截器已剥掉外层 code/data，只返回业务数据
import request from '@/utils/request'
// 引入列表解析工具，兼容后端分页的多种嵌套形态
import { pickList, pickTotal } from '@/utils/list'

// 当前选中的日志类型：cart=购物车 / down=下载记录 / footprint=浏览足迹 / site=网站访问
const activeTab = ref('cart')
// 表格数据，每次查询成功后整体替换
const list = ref([])
// 表格加载状态，防止重复点击查询
const loading = ref(false)
// 数据总条数，后端分页返回
const total = ref(0)
// 当前页码，切筛选条件或 Tab 时重置为 1
const page = ref(1)
// 每页条数，可切换 10/20/50/100
const pageSize = ref(20)
// 表格里勾选的行，用于批量加入信息单；切 Tab/翻页/重查时清空
const selectedRows = ref([])
// 上次成功生成的信息单行ID，弹窗关闭后仍可重开且不重复写库
const lastSheetIds = ref([])
// 上次生成时的勾选指纹，用来判断勾选是否变化
const lastSelectedKey = ref('')
// 批量加入请求中，防止重复点击
const addingInfo = ref(false)
// 筛选条件对象，四个字段分别对应四种输入控件
const filters = reactive({
  // 用户ID，精确匹配三类日志的用户字段
  userId: '',
  // 用户关键词，模糊匹配昵称/手机号/用户名
  keyword: '',
  // 商品ID，精确匹配三类日志的商品字段
  goodsId: '',
  // 时间范围，Element Plus 返回长度为 2 的字符串数组
  time: []
})

// buildBody：把当前筛选条件拼成 URLSearchParams，后端才能按 param 读取
function buildBody() {
  // 用 URLSearchParams 而非普通对象，request 拦截器就不会二次转换它
  const body = new URLSearchParams()
  // 页码
  body.append('page', page.value)
  // 每页条数
  body.append('limit', pageSize.value)
  // 日志类型，决定后端查哪张表
  body.append('type', activeTab.value)
  // 填了用户ID才传，避免空串进 SQL
  if (filters.userId) body.append('user_id', filters.userId)
  // 填了关键词才传
  if (filters.keyword) body.append('keyword', filters.keyword)
  // 填了商品ID才传；网站访问没有商品维度，不传
  if (filters.goodsId && activeTab.value !== 'site') body.append('goods_id', filters.goodsId)
  // 时间范围选满两端才传
  if (Array.isArray(filters.time) && filters.time.length === 2) {
    // 用方括号形式，PHP 才会解析成 time[0] / time[1]
    body.append('time[0]', filters.time[0])
    // 结束时间
    body.append('time[1]', filters.time[1])
  }
  // 返回拼好的请求体
  return body
}

// load：按当前 Tab 与筛选条件请求后端，结果写入表格和分页
async function load() {
  // 打开加载遮罩
  loading.value = true
  // 重查后旧行对象已失效，先清空勾选，避免误加到别的记录上
  selectedRows.value = []
  // 旧的弹窗数据也失效，清掉后下次点击按新勾选重新写入
  lastSheetIds.value = []
  // 勾选指纹同步清空
  lastSelectedKey.value = ''
  // try/finally 保证请求失败时也能关掉遮罩
  try {
    // 发 POST 请求，URLSearchParams 会被 axios 原样发送为表单编码
    const res = await request.post('/admin/userLog/index', buildBody())
    // 用工具函数取列表，兼容后端嵌套分页
    list.value = pickList(res)
    // 用工具函数取总数，取不到时用当前页条数兜底
    total.value = pickTotal(res, list.value.length)
  } catch (e) {
    // 失败时清空列表，避免展示上一次筛选的旧数据
    list.value = []
    // 总数也清零
    total.value = 0
  } finally {
    // 关闭加载遮罩
    loading.value = false
  }
}

// selectionKey：把当前勾选按「用户ID+商品ID」排序拼成指纹，用来判断勾选是否变化
function selectionKey() {
  // 收集去重后的键
  const keys = []
  // 遍历勾选行
  for (const row of selectedRows.value) {
    // 缺ID就跳过
    if (!row.user_id || !row.goods_id) continue
    // 拼出去重用的键
    const key = row.user_id + '_' + row.goods_id
    // 同一用户同一商品只记一次
    if (!keys.includes(key)) keys.push(key)
  }
  // 排序后拼接，避免勾选顺序不同被误判为变化
  return keys.sort().join(',')
}

// onSelectionChange：表格勾选变化时记录当前选中的行；勾选变化就清掉上次弹窗结果
function onSelectionChange(rows) {
  // el-table 回传的是行对象数组，直接保存引用即可
  selectedRows.value = rows
  // 指纹和上次不同就清掉旧弹窗ID，下次点击按新勾选重新写入
  if (selectionKey() !== lastSelectedKey.value) lastSheetIds.value = []
}

// addInfoSheet：把勾选的日志记录批量写入后台信息单（type=5），返回本次写入的行ID给弹窗精确取数
async function addInfoSheet() {
  // 没勾选任何行就提示并退出，不发请求
  if (!selectedRows.value.length) {
    // 提示并返回空数组，调用方据此不打开弹窗
    ElMessage.warning('请先勾选要生成的记录')
    return []
  }
  // 按「用户ID+商品ID」去重：同一用户多次勾选同一商品只写入一次
  const seen = new Set()
  // 整理成后端需要的 {user_id, goods_id} 数组
  const items = []
  // 遍历勾选的行
  for (const row of selectedRows.value) {
    // 用户ID和商品ID缺一就跳过，避免后端写入脏数据
    if (!row.user_id || !row.goods_id) continue
    // 拼出去重用的键
    const key = row.user_id + '_' + row.goods_id
    // 已出现过就跳过
    if (seen.has(key)) continue
    // 记下这个键
    seen.add(key)
    // 收集一条待写入项
    items.push({ user_id: Number(row.user_id), goods_id: Number(row.goods_id) })
  }
  // 去重后没有有效项就提示
  if (!items.length) {
    // 提示并返回空数组
    ElMessage.warning('勾选的记录缺少商品ID')
    return []
  }
  // 一次最多 100 条，和后端限制保持一致
  if (items.length > 100) {
    // 提示并返回空数组
    ElMessage.warning('一次最多生成 100 个商品，请缩小勾选范围')
    return []
  }
  // 打开提交中状态
  addingInfo.value = true
  // try/finally 保证失败也能恢复按钮
  try {
    // 发批量写入请求，items 用 JSON 字符串传（后台接口是表单编码）
    const res = await request.post('/admin/userLog/addInfoSheet', {
      // 序列化成 JSON，后端再解码
      items: JSON.stringify(items)
    })
    // 成功条数
    const ok = res?.ok || 0
    // 失败条数
    const fail = res?.fail || 0
    // 本次写入的信息单行ID，弹窗只取这些行，避免混入历史数据
    const ids = Array.isArray(res?.ids) ? res.ids : []
    // 只要有成功就提示成功数，失败一并带出来
    if (ok) ElMessage.success(`已写入 ${ok} 个商品${fail ? '，' + fail + ' 个失败' : ''}`)
    // 全失败就给警告，并带上第一条失败原因
    else ElMessage.warning(`写入失败${fail ? '：' + (res?.errors?.[0] || fail + ' 个') : ''}`)
    // 没有成功或后端没回行ID，就不打开弹窗
    if (!ok || !ids.length) return []
    // 返回行ID供弹窗精确取数；勾选保留，关闭弹窗后仍可重开
    return ids
  } catch (e) {
    // 拦截器已经提示过错误，这里不重复弹
    return []
  } finally {
    // 恢复按钮可点
    addingInfo.value = false
  }
}

// reload：点查询或清空输入框时调用，回到第 1 页再查
function reload() {
  // 重置页码
  page.value = 1
  // 重新加载
  load()
}

// resetFilters：点重置时把四个筛选条件清空并重新查询
function resetFilters() {
  // 清用户ID
  filters.userId = ''
  // 清关键词
  filters.keyword = ''
  // 清商品ID
  filters.goodsId = ''
  // 清时间范围
  filters.time = []
  // 回到第 1 页重新查
  reload()
}

// onTabChange：切换 Tab 时回到第 1 页并重查，避免新 Tab 停在上个 Tab 的页码
function onTabChange() {
  // 重置页码
  page.value = 1
  // 按新类型加载
  load()
}

// onSizeChange：改每页条数时回到第 1 页再查
function onSizeChange(size) {
  // 写入新的每页条数
  pageSize.value = size
  // 回到第 1 页
  page.value = 1
  // 重新加载
  load()
}

// onPageChange：翻页时只改页码并加载
function onPageChange(p) {
  // 写入新页码
  page.value = p
  // 重新加载
  load()
}

// cartTypeLabel：把购物车的 type 数字翻成运营看得懂的单据类型
function cartTypeLabel(t) {
  // 用对象映射，未命中就显示「其他」
  return ({ 1: '商品单', 2: '报价单', 3: '样品单', 4: '采购单' })[t] || '其他'
}

// cartTypeTag：按单据类型返回 element-plus 标签配色
function cartTypeTag(t) {
  // 商品单用主色，报价/样品/采购用不同颜色便于区分
  return ({ 1: 'primary', 2: 'warning', 3: 'success', 4: 'info' })[t] || 'info'
}

// downTypeLabel：把下载记录的 proid 代码翻成资料名称
function downTypeLabel(p) {
  // 前端写死映射，和商品下载接口里的 type 取值一致
  return ({ ppdf: '产品图PDF', '2d': '2D图', '3d': '3D图', sgs: 'SGS报告', comimg: '承诺书' })[p] || p || '-'
}

// firstImage：从轮播图 JSON 字符串里取第一张，给足迹列表做缩略图
function firstImage(raw) {
  // 空值直接返回空串，el-image 不会渲染
  if (!raw) return ''
  // 用 try 包住，老数据可能不是合法 JSON
  try {
    // 解析成数组
    const arr = JSON.parse(raw)
    // 是数组且有元素就取第一张
    return Array.isArray(arr) && arr.length ? arr[0] : ''
  } catch (e) {
    // 不是 JSON 就按逗号分隔取第一段兜底（整行是一个兜底意图）
    return String(raw).split(',')[0] || ''
  }
}

// cartImage：购物车行取封面图；优先用行上的 images，其次从商品轮播图取第一张
function cartImage(row) {
  // 行上有图片就直接用
  if (row.images) return row.images
  // 否则从商品轮播图 JSON 里取
  return firstImage(row.goods_image)
}

// goodsFrontUrl：商品ID拼成前台详情页地址，和后台商品列表的商品名链接保持一致
function goodsFrontUrl(id) {
  // 取当前站点域名（window.location.origin）
  const origin = location.origin
  // Nuxt 文件是 pages/goods/[id].vue，真实路由不带 .vue
  return origin + '/goods/' + id
}

// ============ 生成信息单弹窗（后台独立 type=5） ============
// 弹窗开关
const sheetVisible = ref(false)
// 弹窗加载中
const sheetLoading = ref(false)
// 导出中
const sheetSaving = ref(false)
// 当前导出的单据类型：2 报价单 / 3 样品单 / 4 采购单
const sheetDocType = ref(2)
// sheetDocTitle：把单据类型翻成标题，供表单标题和按钮文案使用
const sheetDocTitle = computed(() => ({ 2: '报价单', 3: '样品单', 4: '采购单' })[sheetDocType.value] || '报价单')
// 弹窗里的商品列表
const sheetList = ref([])
// 弹窗里勾选的商品ID
const sheetSelected = ref([])
// 全选状态
const sheetAll = ref(false)
// 半选状态
const sheetSome = ref(false)
// 报价单表单
const sheetForm = reactive({
  // 公司名称
  name: '',
  // 联系人
  username: '',
  // 联系电话
  tel: '',
  // 传真
  fax: '',
  // 联系地址
  address: '',
  // 网络联系方式
  po: '',
  // 交货地址
  address1: '',
  // 付款地址
  address2: '',
  // 税务选项，仅导出使用不入库
  tax: '',
  // 付款选项，仅导出使用不入库
  pay: '',
  // 模板
  ctype: 1
})

// roundTotal：金额四舍五入到一位小数，去掉浮点尾数，只用于显示
function roundTotal(n) {
  // 先乘 10 取整再除回，避免 19.200000000000003 这种尾数
  return Math.round((Number(n) || 0) * 10) / 10
}

// sheetRowTotal：按当前单价×数量算单行小计，供列表展示与合计共用
function sheetRowTotal(row) {
  // 字符串数字先转 Number 再相乘，避免拼成字符串
  return Number(row.price || 0) * Number(row.goods_num || 0)
}

// sheetTotal：按勾选行的「单价 × 数量」累计金额，给右侧报价单信息展示
const sheetTotal = computed(() => {
  // 只累加勾选的行
  const picked = sheetList.value.filter((r) => sheetSelected.value.includes(r.id))
  // 逐行算小计再求和，四舍五入保留一位小数
  return roundTotal(picked.reduce((sum, r) => sum + sheetRowTotal(r), 0)).toFixed(1)
})

// saveSheetItem：后台弹窗里改单价或数量时保存，并同步该行小计
async function saveSheetItem(row) {
  // 用 URLSearchParams 组装表单编码请求体
  const body = new URLSearchParams()
  // 写入行ID
  body.append('id', row.id)
  // 写入修改后的单价
  body.append('price', String(row.price ?? 0))
  // 写入修改后的数量
  body.append('num', String(row.goods_num ?? 1))
  // try/catch 避免保存失败时抛错中断页面
  try {
    // 发保存请求，后端同步重算小计
    await request.post('/admin/userLog/saveInfoSheetItem', body)
    // 成功后同步本地小计，界面立即刷新
    row.total_amount = sheetRowTotal(row)
    // 提示运营已保存
    ElMessage.success('已保存')
  } catch (e) {
    // 请求拦截器已提示错误，这里不重复弹
  }
}

// showSheet：按信息单行ID打开弹窗并回填表单，不写入数据，首次生成和重复打开共用
async function showSheet(ids) {
  // 打开弹窗
  sheetVisible.value = true
  // 打开加载态
  sheetLoading.value = true
  // try/finally 保证失败也能关掉加载态
  try {
    // 按给定的行ID请求列表，同时取上次保存的表单
    const res = await request.post('/admin/userLog/infoSheetList', { ids: ids.join(',') })
    // 写入列表
    sheetList.value = Array.isArray(res?.list) ? res.list : []
    // 默认全选所有商品
    sheetSelected.value = sheetList.value.map((r) => r.id)
    // 回填上次保存的表单
    const f = res?.form || {}
    // 逐字段回填，空值给默认
    sheetForm.name = f.name || ''
    sheetForm.username = f.username || ''
    sheetForm.tel = f.tel || ''
    sheetForm.fax = f.fax || ''
    sheetForm.address = f.address || ''
    sheetForm.po = f.po || ''
    sheetForm.address1 = f.address1 || ''
    sheetForm.address2 = f.address2 || ''
    sheetForm.ctype = Number(f.ctype || 1)
    // 税务选项不入库，每次打开都清空
    sheetForm.tax = ''
    // 付款选项不入库，每次打开都清空
    sheetForm.pay = ''
    // 同步全选状态
    syncSheetAll()
  } catch (e) {
    // 失败时清空列表
    sheetList.value = []
    sheetSelected.value = []
  } finally {
    // 关掉加载态
    sheetLoading.value = false
  }
}

// openInfoSheet：点「生成信息单」时优先重开上次弹窗，勾选变化才重新写入并打开
async function openInfoSheet() {
  // 已有上次生成结果就直接重开，避免重复写入 type=5
  if (lastSheetIds.value.length) {
    // 按旧ID打开弹窗
    await showSheet(lastSheetIds.value)
    // 结束本次点击，不再写入
    return
  }
  // 记录本次勾选指纹，供下次判断是否变化
  const key = selectionKey()
  // 先写入信息单，拿到本次写入的行ID；写入失败时返回空数组
  const ids = await addInfoSheet()
  // 没有可用行ID就不打开弹窗
  if (!ids.length) return
  // 记住本次结果，关闭弹窗后按钮还能重开
  lastSheetIds.value = ids
  // 记住本次勾选指纹
  lastSelectedKey.value = key
  // 按本次ID打开弹窗
  await showSheet(ids)
}

// syncSheetAll：根据勾选数量同步「全选」与半选状态，让表头复选框反映当前选择
function syncSheetAll() {
  // 总数
  const total = sheetList.value.length
  // 勾选中数
  const picked = sheetSelected.value.length
  // 全选：有数据且全部勾选
  sheetAll.value = total > 0 && picked === total
  // 半选：勾了部分
  sheetSome.value = picked > 0 && picked < total
}

// onSheetAll：点表头「全选」时，把当前页所有商品设为选中或取消
function onSheetAll(val) {
  // 勾选就取全部ID，取消就清空
  sheetSelected.value = val ? sheetList.value.map((r) => r.id) : []
  // 同步半选状态
  syncSheetAll()
}

// generateInfoSheet：按勾选商品与表单导出报价单 Excel；复用前台模板，数据来自后台 type=5
async function generateInfoSheet() {
  // 没勾商品就提示
  if (!sheetSelected.value.length) return ElMessage.warning('请先勾选要生成的商品')
  // 打开导出中状态
  sheetSaving.value = true
  // 组装请求体，用 URLSearchParams 传表单编码
  const body = new URLSearchParams()
  // 勾选的商品ID，逗号串
  body.append('ids', sheetSelected.value.join(','))
  // 关联的用户ID
  body.append('user_id', filters.userId || '')
  // 写入当前选中的单据类型，后端据此选模板
  body.append('docType', String(sheetDocType.value))
  // 逐项写入表单字段
  for (const key of Object.keys(sheetForm)) {
    // 每项转成字符串
    body.append(key, String(sheetForm[key]))
  }
  // try/finally 保证按钮恢复
  try {
    // 用原生 fetch 下载：公共 request 拦截器会拆 JSON，不适合 blob 文件流
    const resp = await fetch('/admin/userLog/exportInfoSheet', {
      // POST 提交表单数据
      method: 'POST',
      // 带 JWT token，和 request 拦截器保持一致
      headers: {
        // 后台 token
        Authorization: 'Bearer ' + (localStorage.getItem('backend_token') || ''),
        // 表单编码
        'Content-Type': 'application/x-www-form-urlencoded'
      },
      // 请求体
      body
    })
    // HTTP 错误直接抛，交给下面的 catch 提示
    if (!resp.ok) throw new Error('导出失败（HTTP ' + resp.status + '）')
    // 先从响应头判断是不是 JSON 错误（业务错误时后端返回 JSON）
    const ctype = resp.headers.get('content-type') || ''
    // JSON 说明出错了，读出来取 msg
    if (ctype.includes('application/json')) {
      // 解析错误体
      const err = await resp.json()
      // 弹出后端给的错误文案
      throw new Error(err?.msg || '导出失败')
    }
    // 正常情况拿二进制流
    const blob = await resp.blob()
    // 从响应头取文件名，取不到就用默认名
    const disposition = resp.headers.get('content-disposition') || ''
    // 优先匹配 RFC5987 编码的 filename*，里面是 URL 编码后的中文名
    const utf8Match = disposition.match(/filename\*=UTF-8''([^;]+)/i)
    // 再兼容旧的 filename= 写法
    const plainMatch = disposition.match(/filename=\"?([^\";]+)\"?/i)
    // 默认名先按当前单据类型拼好
    let fname = '华宇创-' + sheetDocTitle.value + '.xls'
    // 有编码名就优先用它，浏览器能正确显示中文
    if (utf8Match) fname = decodeURIComponent(utf8Match[1].trim())
    // 没有编码名就退回普通 filename
    else if (plainMatch) fname = decodeURIComponent(plainMatch[1])
    // 创建临时下载链接
    const url = URL.createObjectURL(blob)
    // 用 a 标签触发下载
    const a = document.createElement('a')
    // 设置下载链接
    a.href = url
    // 设置文件名
    a.download = fname
    // 触发点击
    a.click()
    // 释放临时 URL
    URL.revokeObjectURL(url)
    // 提示成功
    ElMessage.success('报价单已生成')
    // 导出成功关掉弹窗
    sheetVisible.value = false
  } catch (e) {
    // 网络错误和 JSON 业务错误都在这里提示
    ElMessage.error(e?.message || '导出失败')
  } finally {
    // 恢复按钮
    sheetSaving.value = false
  }
}

// 页面挂载后立即加载第一页购物车数据
onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.title { font-size: 16.5px; font-weight: 600; }
.hint { font-size: 12.5px; color: #909399; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.tabs { margin-top: 4px; }
.filters { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 12px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
.cell-goods { display: flex; align-items: center; gap: 8px; }
.thumb { width: 40px; height: 40px; flex: none; border-radius: 4px; }
.sub { font-size: 12px; color: #909399; }
.g-link { color: #2563eb; text-decoration: none; font-weight: 600; }
.g-link:hover { text-decoration: underline; }
.sheet-wrap { display: flex; gap: 16px; min-height: 460px; }
.sheet-left { flex: 1; min-width: 0; }
.sheet-right { width: 300px; flex: none; border-left: 1px solid #e5e7eb; padding-left: 16px; }
.sheet-doctabs { margin-bottom: 10px; }
.sheet-head { display: flex; align-items: center; justify-content: space-between; padding: 6px 0 12px; }
.sheet-title { font-size: 16px; font-weight: 600; }
.sheet-title em { font-size: 12px; font-style: normal; color: #909399; font-weight: 400; margin-left: 4px; }
.sheet-thead { display: flex; align-items: center; gap: 10px; padding: 0 8px 6px; color: #909399; font-size: 12px; }
.sheet-thead span:first-child { flex: 1; }
.sheet-thead span:nth-child(2) { width: 86px; text-align: right; }
.sheet-thead span:nth-child(3) { width: 92px; text-align: center; }
.sheet-thead span:nth-child(4) { width: 70px; text-align: right; }
.sheet-list { display: flex; flex-direction: column; gap: 8px; }
.sheet-row { display: flex; align-items: center; gap: 10px; padding: 8px; border: 1px solid #e5e7eb; border-radius: 6px; }
.sheet-pic { width: 52px; height: 52px; flex: none; border-radius: 4px; }
.sheet-ph { display: flex; align-items: center; justify-content: center; font-size: 11px; color: #909399; background: #f3f4f6; }
.sheet-info { flex: 1; min-width: 0; }
.sheet-price { width: 86px; }
.sheet-price :deep(.el-input__wrapper) { box-shadow: none; background: transparent; }
.sheet-price :deep(.el-input__inner) { text-align: right; color: #e11d48; }
.sheet-price:hover :deep(.el-input__wrapper),
.sheet-price:focus-within :deep(.el-input__wrapper) { box-shadow: 0 0 0 1px #dcdfe6 inset; background: #fff; }
.sheet-num { width: 92px; }
.sheet-amount { width: 80px; text-align: right; color: #e11d48; font-size: 15px; font-weight: 700; }
.sheet-form-title { font-size: 15px; font-weight: 600; margin-bottom: 10px; }
.sheet-rowstat { display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #606266; padding: 4px 0; }
.sheet-rowstat b { font-size: 15px; }
.sheet-rowstat b.amount { color: #e11d48; }
.sheet-form :deep(.el-form-item) { margin-bottom: 10px; }
.sheet-form :deep(.el-form-item__label) { padding-bottom: 2px; }
.sheet-gen { width: 100%; margin-top: 6px; }
</style>
