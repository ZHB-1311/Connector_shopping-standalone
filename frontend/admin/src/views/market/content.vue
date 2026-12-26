<template>
  <div class="mk-page">
    <el-card shadow="never">
      <!-- 分类导航 -->
      <div class="mk-nav">
        <el-radio-group v-model="tab" @change="onTab">
          <el-radio-button label="sale">用户出售</el-radio-button>
          <el-radio-button label="purchase">用户求购</el-radio-button>
          <el-radio-button label="clearance">商城清仓</el-radio-button>
        </el-radio-group>
        <div v-if="tab === 'clearance'" class="mk-nav__ops">
          <el-button type="primary" :icon="Plus" @click="openClearanceForm()">新增清仓</el-button>
          <el-button :icon="Refresh" @click="reloadClearance">刷新</el-button>
        </div>
      </div>

      <!-- 筛选区 -->
      <div v-if="tab !== 'clearance'" class="mk-filter">
        <div class="mk-field mk-field--grow">
          <span class="mk-field__label">关键词</span>
          <el-input v-model="filters.keyword" placeholder="标题 / 型号 / 品牌" clearable @keyup.enter="reload" />
        </div>
        <div class="mk-field">
          <span class="mk-field__label">分类ID</span>
          <el-input v-model="filters.cate_id" placeholder="不限" clearable style="width: 100px" @keyup.enter="reload" />
        </div>
        <div class="mk-field">
          <span class="mk-field__label">发布人UID</span>
          <el-input v-model="filters.uid" placeholder="不限" clearable style="width: 110px" @keyup.enter="reload" />
        </div>
        <div v-if="tab !== 'purchase'" class="mk-field">
          <span class="mk-field__label">状态</span>
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 120px" @change="reload">
            <el-option v-for="s in statusOptions" :key="s.value" :label="s.label" :value="s.value" />
          </el-select>
        </div>
        <div class="mk-field">
          <span class="mk-field__label">发布时间</span>
          <el-date-picker v-model="dateRange" type="daterange" value-format="YYYY-MM-DD" start-placeholder="开始" end-placeholder="结束" style="width: 240px" @change="reload" />
        </div>
        <div class="mk-filter__ops">
          <el-button type="primary" @click="reload">查询</el-button>
          <el-button @click="reset">重置</el-button>
        </div>
      </div>

      <div v-else class="mk-filter">
        <div class="mk-field mk-field--grow">
          <span class="mk-field__label">关键词</span>
          <el-input v-model="cKeyword" placeholder="商品名称 / 料号" clearable @keyup.enter="reloadClearance" @clear="reloadClearance" />
        </div>
        <div class="mk-field">
          <span class="mk-field__label">状态</span>
          <el-select v-model="cStatus" placeholder="全部状态" clearable style="width: 130px" @change="reloadClearance">
            <el-option label="已启用" value="enabled" />
            <el-option label="已停用" value="disabled" />
            <el-option label="暂停购买" value="paused" />
          </el-select>
        </div>
        <div class="mk-filter__ops">
          <el-button type="primary" @click="reloadClearance">查询</el-button>
        </div>
      </div>

      <el-tabs v-if="tab === 'purchase'" v-model="purchaseTab" class="ptabs" @tab-change="onPurchaseTab">
        <el-tab-pane label="全部" name="all" />
        <el-tab-pane label="待审" name="wait" />
        <el-tab-pane label="开放中" name="open" />
        <el-tab-pane label="已关闭" name="closed" />
        <el-tab-pane label="已成交" name="done" />
        <el-tab-pane label="违规下架" name="violation" />
        <el-tab-pane label="回收站" name="recycle" />
      </el-tabs>

      <el-table v-if="tab !== 'clearance'" v-loading="loading" :data="list" border stripe :height="tab === 'purchase' ? 'calc(100vh - 370px)' : 'calc(100vh - 315px)'">
        <el-table-column prop="id" label="ID" width="80" />
        <!-- 图片列：展示首图，点击可放大预览；无图显示占位，不留空白格 -->
        <el-table-column label="图片" width="76" align="center">
          <template #default="{ row }">
            <el-image
              v-if="row.image"
              :src="row.image"
              :preview-src-list="[row.image]"
              preview-teleported
              fit="contain"
              class="mk-thumb"
            />
            <span v-else class="mk-thumb__empty">无</span>
          </template>
        </el-table-column>
        <el-table-column prop="biz_type_text" label="类型" width="92">
          <template #default="{ row }"><el-tag size="small" :type="row.biz_type === 'sale' ? 'primary' : 'success'">{{ row.biz_type_text }}</el-tag></template>
        </el-table-column>
        <el-table-column label="信息" min-width="260">
          <template #default="{ row }">
            <div class="ttl" :title="row.title">{{ row.title }}</div>
            <div class="sub">{{ row.sku || '—' }}<template v-if="row.brand"> · {{ row.brand }}</template></div>
          </template>
        </el-table-column>
        <el-table-column prop="cate_name" label="分类" width="130" show-overflow-tooltip />
        <el-table-column label="数量" width="100">
          <template #default="{ row }">{{ row.qty }}{{ row.unit }}</template>
        </el-table-column>
        <el-table-column prop="price_text" label="价格 / 预算" width="160" show-overflow-tooltip />
        <el-table-column label="状态" width="110">
          <template #default="{ row }"><el-tag size="small" :type="statusType(row.status)">{{ row.status_text }}</el-tag></template>
        </el-table-column>
        <el-table-column label="浏览/收藏" width="110">
          <template #default="{ row }">{{ row.views }} / {{ row.collect_count }}</template>
        </el-table-column>
        <el-table-column prop="publisher" label="发布人" width="160" show-overflow-tooltip />
        <el-table-column prop="creat_time" label="发布时间" width="165" />
        <el-table-column label="操作" width="360" fixed="right">
          <template #default="{ row }">
            <el-button link type="primary" @click="openDetail(row)">详情</el-button>
            <el-button link type="primary" @click="openEdit(row)">编辑</el-button>
            <el-button v-if="row.status === 1 || row.status === 4" link type="warning" @click="openOff(row)">下架</el-button>
            <el-button v-if="row.biz_type !== 'purchase' && (row.status === 4 || row.status === 5)" link type="success" @click="restore(row)">恢复</el-button>
            <template v-if="row.biz_type === 'purchase'">
              <el-button v-if="row.status === 0 || row.status === 1" link type="warning" @click="purchaseAct(row, 'close')">关闭</el-button>
              <el-button v-if="[0, 2, 3, 4, 5].includes(Number(row.status))" link type="success" @click="purchaseAct(row, 'reopen')">开放</el-button>
              <el-button v-if="Number(row.status) === 9" link type="success" @click="purchaseAct(row, 'restore')">恢复</el-button>
              <el-button v-if="Number(row.status) === 9" link type="danger" @click="purchaseAct(row, 'forceDelete')">永久删除</el-button>
              <el-button v-if="Number(row.status) !== 9" link type="info" @click="purchaseAct(row, 'recycle')">回收站</el-button>
              <el-button v-if="row.status === 1" link @click="mark(row)">标记成交</el-button>
            </template>
            <el-button v-if="row.biz_type === 'sale' && row.status === 1" link @click="mark(row)">标记售出</el-button>
          </template>
        </el-table-column>
      </el-table>

      <template v-else>
        <el-table v-loading="cLoading" :data="cList" border stripe height="calc(100vh - 315px)">
          <el-table-column prop="goods_id" label="商品ID" width="90" />
          <el-table-column label="商品" min-width="260">
            <template #default="{ row }">
              <div class="goods-cell">
                <img v-if="row.image" :src="row.image" class="goods-cell__img" alt="" />
                <div>
                  <div class="goods-cell__name">{{ row.goods_name || '（商品已删除）' }}</div>
                  <div class="goods-cell__sku">{{ row.goods_sku }}</div>
                </div>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="折扣" width="90">
            <template #default="{ row }">
              <el-tag type="danger" effect="dark">{{ row.discount_text }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="清仓价 / 原价" width="150">
            <template #default="{ row }">
              <span class="price">¥{{ row.clearance_price }}</span>
              <span class="price-old">¥{{ row.original_price }}</span>
            </template>
          </el-table-column>
          <el-table-column label="库存" width="90">
            <template #default="{ row }">
              <el-tag :type="Number(row.goods_stock) > 0 ? 'success' : 'info'">{{ row.goods_stock }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="状态" width="260">
            <template #default="{ row }">
              <div class="switches">
                <el-tooltip content="启用（彻底退出清仓）" placement="top">
                  <el-switch v-model="row.is_enabled" :active-value="1" :inactive-value="0" active-text="启用" @change="(v) => toggleClearance(row, 'is_enabled', v)" />
                </el-tooltip>
                <el-switch v-model="row.is_show" :active-value="1" :inactive-value="0" active-text="展示" @change="(v) => toggleClearance(row, 'is_show', v)" />
                <el-switch v-model="row.allow_purchase" :active-value="1" :inactive-value="0" active-text="可买" @change="(v) => toggleClearance(row, 'allow_purchase', v)" />
                <el-switch v-model="row.is_featured" :active-value="1" :inactive-value="0" active-text="精选" @change="(v) => toggleClearance(row, 'is_featured', v)" />
              </div>
            </template>
          </el-table-column>
          <el-table-column prop="updated_at" label="更新时间" width="170" />
          <el-table-column label="操作" width="150" fixed="right">
            <template #default="{ row }">
              <el-button link type="primary" @click="openClearanceForm(row)">编辑</el-button>
              <el-button link type="danger" @click="removeClearance(row)">解除关联</el-button>
            </template>
          </el-table-column>
          <template #empty><el-empty description="暂无清仓配置" :image-size="70" /></template>
        </el-table>

        <el-pagination
          class="pager"
          background
          layout="total, sizes, prev, pager, next"
          :total="cTotal"
          :page-size="cPageSize"
          :current-page="cPage"
          :page-sizes="[10, 20, 50, 100]"
          @size-change="(s) => { cPageSize = s; cPage = 1; loadClearance() }"
          @current-change="(p) => { cPage = p; loadClearance() }"
        />
      </template>

      <el-pagination v-if="tab !== 'clearance'" class="pager" v-model:current-page="page" v-model:page-size="pageSize"
        :total="total" :page-sizes="[20, 50, 100]" layout="total, sizes, prev, pager, next" @size-change="load" @current-change="load" />
    </el-card>

    <!-- 详情 -->
    <el-dialog v-model="detailVisible" title="信息详情（含全部联系方式）" width="820px" destroy-on-close>
      <el-descriptions v-if="detail" :column="2" border size="small">
        <el-descriptions-item label="ID">{{ detail.id }}</el-descriptions-item>
        <el-descriptions-item label="类型">{{ detail.biz_type === 'sale' ? '用户出售' : '用户求购' }}</el-descriptions-item>
        <el-descriptions-item label="标题" :span="2">{{ detail.title }}</el-descriptions-item>
        <el-descriptions-item label="商品名 / 型号">{{ detail.product_name || '-' }} / {{ detail.sku || detail.model || '-' }}</el-descriptions-item>
        <el-descriptions-item label="品牌">{{ detail.brand || '-' }}</el-descriptions-item>
        <el-descriptions-item label="分类">{{ detail.cate_name || '-' }}</el-descriptions-item>
        <el-descriptions-item label="数量">{{ detail.qty || detail.num }}{{ detail.unit || '个' }}</el-descriptions-item>
        <el-descriptions-item label="价格 / 预算" :span="2">{{ detail.price_text || budgetText(detail) }}</el-descriptions-item>
        <el-descriptions-item label="状态">{{ detail.status_text }}</el-descriptions-item>
        <el-descriptions-item label="浏览 / 收藏">{{ detail.views || 0 }} / {{ detail.collect_count || 0 }}</el-descriptions-item>
        <el-descriptions-item label="发布人">#{{ detail.uid }}</el-descriptions-item>
        <el-descriptions-item label="下架原因">{{ detail.off_reason || '-' }}</el-descriptions-item>
        <el-descriptions-item label="描述" :span="2"><span class="pre">{{ detail.miaoshu || detail.note || '-' }}</span></el-descriptions-item>
        <el-descriptions-item label="联系方式" :span="2">
          <div v-if="detail.contacts?.length" class="contacts">
            <el-tag v-for="c in detail.contacts" :key="c.type" :type="Number(c.is_public) === 1 ? 'success' : 'info'" size="small">
              {{ c.type_text || contactLabel(c.type) }}：{{ c.value }} {{ Number(c.is_public) === 1 ? '（公开）' : '（未公开）' }}
            </el-tag>
          </div>
          <span v-else>-</span>
        </el-descriptions-item>
      </el-descriptions>
    </el-dialog>

    <!-- 编辑 -->
    <el-dialog v-model="editVisible" :title="`编辑${tab === 'purchase' ? '求购' : '出售'}信息`" width="720px" destroy-on-close>
      <el-form v-if="editForm" :model="editForm" label-width="110px">
        <el-form-item label="标题"><el-input v-model="editForm.title" /></el-form-item>
        <el-form-item v-if="tab === 'purchase'" label="商品名称"><el-input v-model="editForm.product_name" /></el-form-item>
        <el-form-item :label="tab === 'purchase' ? '型号' : '料号/型号'">
          <el-input v-model="editForm.sku" />
        </el-form-item>
        <el-form-item label="品牌"><el-input v-model="editForm.brand" /></el-form-item>
        <el-form-item label="分类ID"><el-input v-model="editForm.cate_id" /></el-form-item>
        <el-form-item label="数量">
          <el-input-number v-model="editForm.num" :min="1" />
          <el-select v-model="editForm.unit" style="width: 100px; margin-left: 8px">
            <el-option v-for="u in units" :key="u" :label="u" :value="u" />
          </el-select>
        </el-form-item>
        <template v-if="tab === 'sale'">
          <el-form-item label="成色">
            <el-radio-group v-model="editForm.type">
              <el-radio :label="0">全新</el-radio>
              <el-radio :label="1">二手</el-radio>
            </el-radio-group>
          </el-form-item>
          <el-form-item label="报价方式">
            <el-radio-group v-model="editForm.quote_type">
              <el-radio :label="1">单价</el-radio>
              <el-radio :label="2">整批总价</el-radio>
              <el-radio :label="3">面议</el-radio>
            </el-radio-group>
          </el-form-item>
          <el-form-item v-if="editForm.quote_type !== 3" label="价格">
            <el-input-number v-model="editForm.price" :min="0" :precision="2" :step="0.01" />
            <el-select v-if="editForm.quote_type === 1" v-model="editForm.price_unit" style="width: 100px; margin-left: 8px">
              <el-option v-for="u in units" :key="u" :label="u" :value="u" />
            </el-select>
          </el-form-item>
          <el-form-item label="部分交易">
            <el-select v-model="editForm.partial_trade" style="width: 130px">
              <el-option label="仅整批" :value="0" />
              <el-option label="可部分" :value="1" />
            </el-select>
            <el-input-number v-if="editForm.partial_trade === 1" v-model="editForm.min_qty" :min="1" style="margin-left: 8px" />
            <span v-if="editForm.partial_trade === 1" class="unit-tip">最低起订量</span>
          </el-form-item>
        </template>
        <template v-else>
          <el-form-item label="成色要求">
            <el-select v-model="editForm.condition_require" style="width: 150px">
              <el-option label="不限" :value="3" />
              <el-option label="全新" :value="1" />
              <el-option label="二手" :value="2" />
            </el-select>
          </el-form-item>
          <el-form-item label="预算下限"><el-input-number v-model="editForm.budget_min" :min="0" :precision="2" /></el-form-item>
          <el-form-item label="预算上限"><el-input-number v-model="editForm.budget_max" :min="0" :precision="2" /></el-form-item>
          <el-form-item label="联系人"><el-input v-model="editForm.name" /></el-form-item>
        </template>
        <el-form-item label="描述">
          <el-input v-model="editForm.description" type="textarea" :rows="4" maxlength="2000" show-word-limit />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="editVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="saveEdit">保存</el-button>
      </template>
    </el-dialog>

    <!-- 下架 -->
    <el-dialog v-model="offVisible" title="违规下架" width="460px" destroy-on-close>
      <p class="off-tip">下架将通知发布者，原因至少 5 个字。</p>
      <el-input v-model="offReason" type="textarea" :rows="3" maxlength="255" show-word-limit placeholder="填写下架原因" />
      <template #footer>
        <el-button @click="offVisible = false">取消</el-button>
        <el-button type="danger" :loading="saving" @click="doOff">确认下架</el-button>
      </template>
    </el-dialog>

    <!-- 清仓配置 -->
    <el-dialog v-model="cDialogVisible" :title="cForm.id ? '编辑清仓配置' : '新增清仓配置'" width="760px" destroy-on-close>
      <el-form ref="cFormRef" :model="cForm" label-width="110px">
        <el-form-item label="关联商品" required>
          <div v-if="cForm.id" class="picked">
            <img v-if="cPickedGoods.image" :src="cPickedGoods.image" class="picked__img" alt="" />
            <div>
              <div>{{ cPickedGoods.name }}</div>
              <div class="muted">{{ cPickedGoods.sku }} · 库存 {{ cPickedGoods.stock }}</div>
            </div>
          </div>
          <div v-else class="picker">
            <el-input v-model="cGoodsKeyword" placeholder="输入商品名称 / 料号搜索" style="width: 320px" @keyup.enter="searchClearanceGoods" />
            <el-button :icon="Search" @click="searchClearanceGoods">搜索</el-button>
            <el-select v-model="cForm.goods_id" filterable placeholder="选择商品" style="width: 100%; margin-top: 8px" @change="onPickClearanceGoods">
              <el-option v-for="g in cGoodsOptions" :key="g.id" :label="`${g.name}（${g.sku}）`" :value="g.id" />
            </el-select>
          </div>
        </el-form-item>

        <el-form-item label="折扣" required>
          <el-input-number v-model="cDiscountZhe" :min="0.1" :max="10" :step="0.5" :precision="1" />
          <span class="hint">折（7 = 7 折；也支持 7.5 折）</span>
        </el-form-item>
        <el-form-item label="清仓原因" required>
          <el-input v-model="cForm.reason" maxlength="100" show-word-limit placeholder="5–100 字" />
        </el-form-item>
        <el-form-item label="成色说明" required>
          <el-input v-model="cForm.condition_desc" maxlength="100" show-word-limit placeholder="2–100 字，如：全新未拆封" />
        </el-form-item>
        <el-form-item label="瑕疵说明">
          <el-input v-model="cForm.defect_desc" type="textarea" :rows="2" maxlength="300" show-word-limit placeholder="选填，≤300 字" />
        </el-form-item>

        <el-form-item label="售后规则">
          <div class="after">
            <div class="after__row">
              <span>退货</span>
              <el-input v-model="cAfterSales.return" placeholder="如：支持 7 天无理由退货，需保持原包装" />
            </div>
            <div class="after__row">
              <span>换货</span>
              <el-input v-model="cAfterSales.exchange" placeholder="如：非质量问题不支持换货" />
            </div>
            <div class="after__row">
              <span>保修</span>
              <el-input v-model="cAfterSales.warranty" placeholder="如：保修 3 个月，人为损坏除外" />
            </div>
            <div class="after__row">
              <span>其他</span>
              <el-input v-model="cAfterSales.extra" placeholder="如：清仓商品不开具发票" />
            </div>
            <div class="after__tpl">
              <el-button size="small" @click="fillClearanceTpl('standard')">填充标准模板</el-button>
              <el-button size="small" @click="fillClearanceTpl('nosale')">不退不换模板</el-button>
            </div>
          </div>
        </el-form-item>

        <el-form-item label="开关">
          <el-checkbox v-model="cForm.is_enabled" :true-value="1" :false-value="0">启用</el-checkbox>
          <el-checkbox v-model="cForm.is_show" :true-value="1" :false-value="0">展示（关闭后详情 404）</el-checkbox>
          <el-checkbox v-model="cForm.allow_purchase" :true-value="1" :false-value="0">允许购买</el-checkbox>
          <el-checkbox v-model="cForm.is_featured" :true-value="1" :false-value="0">精选</el-checkbox>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="cDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="cSaving" @click="saveClearance">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'
import { toFormBody } from '@/utils/formBody'

const tab = ref('sale')
const purchaseTab = ref('all')
const list = ref([])
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const loading = ref(false)
const filters = reactive({ keyword: '', cate_id: '', uid: '', status: '' })
const dateRange = ref([])
const units = ['颗', '个', '片', '盘', '卷', '盒', '包', '管', '托', '批']

const statusOptions = computed(() => tab.value === 'purchase'
  ? [
      { label: '求购中', value: 1 }, { label: '已成交', value: 2 }, { label: '已关闭', value: 4 },
      { label: '违规下架', value: 5 }, { label: '回收站', value: 9 },
    ]
  : [
      { label: '在售', value: 1 }, { label: '已售出', value: 3 }, { label: '已下架', value: 4 },
      { label: '违规下架', value: 5 },
    ])

const detailVisible = ref(false)
const detail = ref(null)
const editVisible = ref(false)
const editForm = ref(null)
const saving = ref(false)
const offVisible = ref(false)
const offReason = ref('')
const offRow = ref(null)

function params() {
  return {
    tab: tab.value,
    page: page.value,
    limit: pageSize.value,
    ...filters,
    sub_tab: tab.value === 'purchase' ? purchaseTab.value : '',
    date_from: dateRange.value?.[0] || '',
    date_to: dateRange.value?.[1] || '',
  }
}

async function load() {
  if (tab.value === 'clearance') return
  loading.value = true
  try {
    const d = await request.get('/admin/market/content', { params: params() })
    list.value = d.list || []
    total.value = Number(d.total || 0)
  } catch (e) {
    list.value = []
  } finally {
    loading.value = false
  }
}
function reload() {
  page.value = 1
  load()
}
function reset() {
  Object.assign(filters, { keyword: '', cate_id: '', uid: '', status: '' })
  dateRange.value = []
  reload()
}
function onTab(v) {
  if (v === 'clearance') {
    cPage.value = 1
    loadClearance()
    return
  }
  page.value = 1
  filters.status = ''
  if (v === 'purchase') purchaseTab.value = 'all'
  load()
}
function onPurchaseTab() {
  page.value = 1
  filters.status = ''
  load()
}

async function fetchDetail(row) {
  const d = await request.get('/admin/market/detail', { params: { biz_type: row.biz_type, id: row.id } })
  return d
}
async function openDetail(row) {
  try {
    detail.value = await fetchDetail(row)
    detailVisible.value = true
  } catch (e) {}
}

async function openEdit(row) {
  try {
    const d = await fetchDetail(row)
    detail.value = d
    editForm.value = {
      id: d.id,
      biz_type: d.biz_type,
      title: d.title || '',
      product_name: d.product_name || '',
      sku: d.sku || d.model || '',
      brand: d.brand || '',
      cate_id: d.cate_id || '',
      num: Number(d.num || d.qty || 1),
      unit: d.unit || '个',
      condition_require: Number(d.condition_require || 3),
      type: Number(d.type ?? 1),
      partial_trade: Number(d.partial_trade || 0),
      min_qty: Number(d.min_qty || 1),
      quote_type: Number(d.quote_type || 1),
      price: Number(d.price || 0),
      price_unit: d.price_unit || d.unit || '个',
      budget_min: d.budget_min != null ? Number(d.budget_min) : 0,
      budget_max: d.budget_max != null ? Number(d.budget_max) : 0,
      name: d.name || '',
      description: d.miaoshu || d.note || '',
      // 原样回传，避免后台编辑丢图/丢联系方式
      pics: d.pics || [],
      tech_files: d.tech_files || [],
      contacts: (d.contacts || []).map((c) => ({ type: Number(c.type), value: c.value, is_public: Number(c.is_public) })),
      province: d.province || '',
      city: d.city || '',
      county: d.county || '',
      content: d.content || '',
      quoteTypeRaw: d.quote_type,
    }
    editVisible.value = true
  } catch (e) {}
}

async function saveEdit() {
  const f = editForm.value
  saving.value = true
  try {
    const body = { ...f, cate_id: String(f.cate_id || '') }
    if (f.biz_type === 'purchase') {
      body.qty = f.num
      body.model = f.sku
      body.note = f.description
      body.content = f.content || f.description
    } else {
      body.miaoshu = f.description
      body.price = f.quote_type === 3 ? 0 : f.price
      body.price_unit = f.quote_type === 1 ? f.price_unit : ''
    }
    await request.post('/admin/market/edit', toFormBody(body))
    ElMessage.success('保存成功')
    editVisible.value = false
    await load()
  } catch (e) {
  } finally {
    saving.value = false
  }
}

function openOff(row) {
  offRow.value = row
  offReason.value = ''
  offVisible.value = true
}
async function doOff() {
  if ((offReason.value || '').trim().length < 5) {
    ElMessage.warning('下架原因至少 5 个字')
    return
  }
  saving.value = true
  try {
    await request.post('/admin/market/off', { biz_type: offRow.value.biz_type, id: offRow.value.id, reason: offReason.value })
    ElMessage.success('已下架')
    offVisible.value = false
    await load()
  } catch (e) {
  } finally {
    saving.value = false
  }
}

async function restore(row) {
  try {
    await ElMessageBox.confirm('确认恢复该信息为公开状态？', '恢复', { type: 'warning' })
    await request.post('/admin/market/restore', { biz_type: row.biz_type, id: row.id, reason: '管理员恢复' })
    ElMessage.success('已恢复')
    await load()
  } catch (e) {}
}

async function mark(row) {
  try {
    await ElMessageBox.confirm(row.biz_type === 'sale' ? '确认标记为已售出？' : '确认标记为已成交？', '提示', { type: 'warning' })
    await request.post('/admin/market/mark', { biz_type: row.biz_type, id: row.id })
    ElMessage.success('操作成功')
    await load()
  } catch (e) {}
}

async function purchaseAct(row, action) {
  const meta = {
    close: ['确认关闭该需求？', '操作成功'],
    reopen: ['确认重新开放？', '操作成功'],
    recycle: ['确认移入回收站？', '已移入回收站'],
    restore: ['确认从回收站恢复？', '已恢复'],
    forceDelete: ['将永久删除该需求及其联系方式，无法恢复。确认？', '已永久删除'],
  }
  const [tip, ok] = meta[action] || ['确认操作？', '操作成功']
  try {
    await ElMessageBox.confirm(tip, action === 'forceDelete' ? '永久删除' : '提示', {
      type: action === 'forceDelete' ? 'error' : 'warning',
    })
    await request.post('/admin/market/purchaseAct', { id: row.id, action })
    ElMessage.success(ok)
    await load()
  } catch (e) {}
}

function statusType(s) {
  const v = Number(s)
  if (v === 1) return 'success'
  if (v === 3 || v === 2) return 'info'
  if (v === 4 || v === 9) return 'info'
  if (v === 5) return 'danger'
  return 'info'
}
function budgetText(d) {
  const min = d.budget_min
  const max = d.budget_max
  if (min == null && max == null) return '面议'
  if (min != null && max != null) return `¥${min} – ¥${max}`
  return min != null ? `≥ ¥${min}` : `≤ ¥${max}`
}
function contactLabel(t) {
  return { 1: '手机', 2: '微信', 3: 'QQ', 4: '邮箱' }[Number(t)] || '联系'
}

/* ============================ 商城清仓 ============================ */
const cList = ref([])
const cLoading = ref(false)
const cTotal = ref(0)
const cPage = ref(1)
const cPageSize = ref(20)
const cKeyword = ref('')
const cStatus = ref('')

const cDialogVisible = ref(false)
const cSaving = ref(false)
const cFormRef = ref()
const cForm = reactive({
  id: 0,
  goods_id: '',
  is_enabled: 1,
  is_show: 1,
  allow_purchase: 1,
  is_featured: 0,
  reason: '',
  condition_desc: '',
  defect_desc: ''
})
const cAfterSales = reactive({ return: '', exchange: '', warranty: '', extra: '' })
const cDiscountZhe = ref(7)
const cGoodsKeyword = ref('')
const cGoodsOptions = ref([])
const cPickedGoods = reactive({ name: '', sku: '', stock: 0, image: '' })

const cDiscountRate = computed(() => Number((Number(cDiscountZhe.value) / 10).toFixed(4)))

async function loadClearance() {
  cLoading.value = true
  try {
    const res = await request.get('/admin/clearance/index', {
      params: { page: cPage.value, limit: cPageSize.value, keyword: cKeyword.value, status: cStatus.value }
    })
    cList.value = res.list || []
    cTotal.value = res.total || 0
  } catch (e) {
    cList.value = []
  } finally {
    cLoading.value = false
  }
}
function reloadClearance() {
  cPage.value = 1
  loadClearance()
}

async function searchClearanceGoods() {
  const res = await request.get('/admin/clearance/goodsSearch', { params: { keyword: cGoodsKeyword.value, limit: 30 } })
  cGoodsOptions.value = Array.isArray(res) ? res : res.list || []
}
function onPickClearanceGoods(id) {
  const g = cGoodsOptions.value.find((x) => Number(x.id) === Number(id))
  Object.assign(cPickedGoods, g || { name: '', sku: '', stock: 0, image: '' })
}

function openClearanceForm(row = null) {
  Object.assign(cForm, {
    id: row?.id || 0,
    goods_id: row?.goods_id || '',
    is_enabled: row ? Number(row.is_enabled) : 1,
    is_show: row ? Number(row.is_show) : 1,
    allow_purchase: row ? Number(row.allow_purchase) : 1,
    is_featured: row ? Number(row.is_featured) : 0,
    reason: row?.reason || '',
    condition_desc: row?.condition_desc || '',
    defect_desc: row?.defect_desc || ''
  })
  cDiscountZhe.value = row ? Number(row.discount_rate) * 10 : 7
  const a = row?.after_sales || {}
  cAfterSales.return = a.return || ''
  cAfterSales.exchange = a.exchange || ''
  cAfterSales.warranty = a.warranty || ''
  cAfterSales.extra = a.extra || ''
  Object.assign(cPickedGoods, {
    name: row?.goods_name || '',
    sku: row?.goods_sku || '',
    stock: row?.goods_stock || 0,
    image: row?.image || ''
  })
  cGoodsOptions.value = []
  cGoodsKeyword.value = ''
  cDialogVisible.value = true
}

function fillClearanceTpl(type) {
  if (type === 'standard') {
    cAfterSales.return = '支持 7 天无理由退货，需保持原包装'
    cAfterSales.exchange = '非质量问题不支持换货'
    cAfterSales.warranty = '保修 3 个月，人为损坏除外'
    cAfterSales.extra = '清仓商品不开具发票'
  } else {
    cAfterSales.return = '清仓商品不支持退货'
    cAfterSales.exchange = '清仓商品不支持换货'
    cAfterSales.warranty = '无保修'
    cAfterSales.extra = '清仓商品不开具发票'
  }
}

async function saveClearance() {
  if (!cForm.goods_id) return ElMessage.warning('请选择关联商品')
  if (!cForm.reason || cForm.reason.length < 5) return ElMessage.warning('清仓原因需 5–100 字')
  if (!cForm.condition_desc) return ElMessage.warning('请填写成色说明')
  cSaving.value = true
  try {
    const payload = {
      id: cForm.id || undefined,
      goods_id: cForm.goods_id,
      discount_rate: cDiscountRate.value,
      reason: cForm.reason,
      condition_desc: cForm.condition_desc,
      defect_desc: cForm.defect_desc,
      is_enabled: cForm.is_enabled,
      is_show: cForm.is_show,
      allow_purchase: cForm.allow_purchase,
      is_featured: cForm.is_featured,
      after_sales: JSON.stringify({
        return: cAfterSales.return,
        exchange: cAfterSales.exchange,
        warranty: cAfterSales.warranty,
        extra: cAfterSales.extra
      })
    }
    await request.post('/admin/clearance/save', payload)
    ElMessage.success('保存成功')
    cDialogVisible.value = false
    loadClearance()
  } catch (e) {
    /* request 已提示 */
  } finally {
    cSaving.value = false
  }
}

async function toggleClearance(row, field, value) {
  try {
    await request.post('/admin/clearance/toggle', { id: row.id, field, value })
    ElMessage.success('已更新')
  } catch (e) {
    row[field] = value ? 0 : 1
  }
}

async function removeClearance(row) {
  try {
    await ElMessageBox.confirm('解除关联后该商品退出清仓，配置保留可重新添加。确认？', '提示', { type: 'warning' })
    await request.post('/admin/clearance/delete', { id: row.id })
    ElMessage.success('已解除关联')
    loadClearance()
  } catch (e) { /* 取消 */ }
}

onMounted(() => {
  if (tab.value === 'clearance') loadClearance()
  else load()
})
</script>

<style scoped>
.mk-page { padding: 0; }
.mk-nav {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-bottom: 12px;
  border-bottom: 1px solid #ebeef5;
  margin-bottom: 12px;
}
.mk-nav__ops { display: flex; align-items: center; gap: 8px; }
.mk-filter {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px 16px;
  padding: 12px 14px;
  margin-bottom: 12px;
  background: #f7f9fc;
  border: 1px solid #ebeef5;
  border-radius: 6px;
}
.mk-field { display: flex; align-items: center; gap: 8px; }
.mk-field--grow { flex: 1 1 240px; min-width: 200px; }
.mk-field--grow :deep(.el-input) { flex: 1; }
.mk-field__label { flex: none; font-size: 13.5px; color: #606266; }
.mk-filter__ops { display: flex; align-items: center; gap: 8px; margin-left: auto; }
.ptabs { margin-bottom: 4px; }
.title { font-size: 16.5px; font-weight: 600; }
.ttl { font-weight: 600; color: #1f2d3d; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sub { font-size: 12.5px; color: #909399; font-family: monospace; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
.contacts { display: flex; flex-direction: column; gap: 6px; align-items: flex-start; }
.pre { white-space: pre-wrap; }
.off-tip { margin: 0 0 10px; color: #909399; font-size: 13.5px; }
.unit-tip { margin-left: 8px; color: #909399; font-size: 12.5px; }
.goods-cell { display: flex; align-items: center; gap: 10px; }
.goods-cell__img { width: 38px; height: 38px; object-fit: contain; border: 1px solid #eee; border-radius: 4px; }
.goods-cell__name { font-size: 13.5px; color: #303133; line-height: 1.4; }
.goods-cell__sku { font-size: 12.5px; color: #909399; }
.mk-thumb { width: 44px; height: 44px; border: 1px solid #eee; border-radius: 4px; background: #fafafa; }
.mk-thumb__empty { color: #c0c4cc; font-size: 12.5px; }
.price { color: #e74c3c; font-weight: 700; margin-right: 8px; }
.price-old { color: #909399; text-decoration: line-through; font-size: 12.5px; }
.switches { display: flex; gap: 10px; flex-wrap: wrap; }
.switches :deep(.el-switch) { height: 22px; }
.picked { display: flex; align-items: center; gap: 10px; }
.picked__img { width: 44px; height: 44px; object-fit: contain; border: 1px solid #eee; border-radius: 4px; }
.picker { width: 100%; }
.muted { color: #909399; font-size: 12.5px; }
.hint { margin-left: 10px; color: #909399; font-size: 12.5px; }
.after { width: 100%; display: flex; flex-direction: column; gap: 8px; }
.after__row { display: flex; align-items: center; gap: 10px; }
.after__row > span { width: 46px; color: #606266; font-size: 13.5px; flex: none; }
.after__tpl { padding-left: 56px; }
</style>
