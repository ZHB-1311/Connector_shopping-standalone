<template>
  <div class="order-page">
    <!-- ① KPI 概览卡：随当前筛选条件联动，对账先看这里 -->
    <el-row :gutter="12" class="kpi-row">
      <el-col v-for="card in kpiCards" :key="card.key" :xs="12" :sm="12" :md="6">
        <el-card shadow="hover" class="kpi-card" :class="{ 'is-clickable': card.filter }" @click="onKpiClick(card)">
          <div class="kpi-label">{{ card.label }}</div>
          <div class="kpi-value" :style="{ color: card.color }">{{ card.value }}</div>
          <div class="kpi-sub">{{ card.sub }}</div>
        </el-card>
      </el-col>
    </el-row>

    <el-card shadow="never" class="main-card">
      <!-- ② 查询区：常用条件常驻，其余收进「更多筛选」 -->
      <div class="filter">
        <div class="filter-row">
          <el-input v-model="query.keyword" class="f-keyword" placeholder="订单号 / 收货人 / 手机号" clearable
            :prefix-icon="Search" @keyup.enter="reload" @clear="reload" />
          <el-select v-model="quickRange" class="f-date" placeholder="下单时间" @change="onQuickRangeChange">
            <el-option v-for="r in QUICK_RANGES" :key="r.key" :label="r.label" :value="r.key" />
            <el-option label="自定义区间" value="custom" />
          </el-select>
          <el-date-picker v-if="quickRange === 'custom'" v-model="dateRange" type="daterange" value-format="YYYY-MM-DD"
            range-separator="至" start-placeholder="开始" end-placeholder="结束" class="f-range" @change="reload" />
          <el-select v-model="query.source" class="f-source" placeholder="订单来源" clearable @change="reload">
            <el-option v-for="(t, k) in ORDER_SOURCE" :key="k" :label="t" :value="k" />
          </el-select>
          <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
          <el-button :icon="Refresh" @click="resetQuery">重置</el-button>
        </div>

        <!-- 更多筛选：折叠时完全隐藏，减少首屏噪音 -->
        <div class="filter-row more">
          <!-- 商户下拉：复用 SellerSelect（内部走 /admin/seller/list，名称与简码可搜，自带清空） -->
          <SellerSelect v-model="filtersSeller" class="f-seller" />
          <el-input v-model="query.user_id" class="f-small" placeholder="用户ID" clearable @keyup.enter="reload" @clear="reload" />
          <el-select v-model="query.pay_status" class="f-small" placeholder="支付状态" clearable @change="reload">
            <el-option v-for="(t, k) in PAY_STATUS" :key="k" :label="t" :value="k" />
          </el-select>
          <el-select v-model="query.pay_way" class="f-small" placeholder="支付方式" clearable @change="reload">
            <el-option v-for="(t, k) in PAY_WAY" :key="k" :label="t" :value="k" />
          </el-select>
          <el-select v-model="query.status" class="f-small" placeholder="订单状态" clearable @change="onStatusChange">
            <el-option v-for="(t, k) in ORDER_STATUS" :key="k" :label="t" :value="String(k)" />
          </el-select>
          <el-checkbox v-model="onlyRefunding" class="f-check" @change="reload">仅看退款中</el-checkbox>
        </div>
      </div>

      <!-- ③ 状态页签：徽标数字来自 summary 接口，不用额外拉列表 -->
      <el-tabs v-model="activeTab" class="status-tabs" @tab-change="onTabChange">
        <el-tab-pane v-for="tab in statusTabs" :key="tab.key" :name="tab.key">
          <template #label>
            <span class="tab-label">
              {{ tab.label }}
              <span v-if="tab.count > 0" class="tab-badge" :class="tab.badgeClass">{{ tab.count }}</span>
            </span>
          </template>
        </el-tab-pane>
      </el-tabs>

      <!-- ④ 批量操作条：有勾选才出现，避免常驻占位 -->
      <div v-if="selection.length" class="batch-bar">
        <span class="batch-tip">已选 <b>{{ selection.length }}</b> 单</span>
        <el-button type="warning" size="small" :icon="Van" @click="openBatchExpress">批量发货</el-button>
        <el-button type="success" size="small" :icon="CircleCheck" @click="batchComplete">批量完成</el-button>
        <el-button type="primary" size="small" :icon="Download" :loading="exporting" @click="doExport(selectionIds)">导出所选</el-button>
        <el-button type="danger" size="small" :icon="Delete" @click="batchRemove">批量删除</el-button>
        <el-button link size="small" @click="tableRef?.clearSelection()">取消选择</el-button>
      </div>

      <!-- ⑤ 订单表：rows 用展开行看商品明细，不用开抽屉 -->
      <DataTable ref="tableRef" :data="list" :loading="loading" :total="total" :page="page" :page-size="pageSize"
        :page-sizes="[20, 50, 100]" height="calc(100vh - 430px)" show-pager @change="onPageChange"
        @selection-change="onSelectionChange">
        <el-table-column type="selection" width="42" fixed="left" :selectable="canSelect" />
        <el-table-column type="expand" width="32">
          <template #default="{ row }">
            <!-- 展开内容：商品明细 + 快速动作 -->
            <div class="expand-box">
              <el-table :data="row.detail || []" size="small" border class="expand-table">
                <el-table-column prop="goods_name" label="商品" min-width="220" show-overflow-tooltip />
                <el-table-column prop="sku" label="料号" min-width="140" show-overflow-tooltip>
                  <template #default="{ row: g }">{{ g.sku || '-' }}</template>
                </el-table-column>
                <el-table-column prop="rule" label="规格" min-width="110" show-overflow-tooltip>
                  <template #default="{ row: g }">{{ g.rule || '-' }}</template>
                </el-table-column>
                <el-table-column label="单价" width="90" align="right">
                  <template #default="{ row: g }">¥{{ fmtNum(g.price) }}</template>
                </el-table-column>
                <el-table-column prop="cart_num" label="数量" width="70" align="right" />
                <el-table-column label="小计" width="100" align="right">
                  <template #default="{ row: g }">¥{{ fmtNum(Number(g.price) * Number(g.cart_num)) }}</template>
                </el-table-column>
                <el-table-column label="已退" width="70" align="right">
                  <template #default="{ row: g }">{{ g.refunded_num || 0 }}</template>
                </el-table-column>
              </el-table>
              <div class="expand-meta">
                <span>收货：{{ row.receiver_name || '-' }} {{ row.receiver_phone || '' }}</span>
                <span>地址：{{ row.receiver_area || '-' }}</span>
                <span v-if="row.remark" class="expand-remark">备注：{{ row.remark }}</span>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="order_no" label="订单号" min-width="180" fixed="left" show-overflow-tooltip>
          <template #default="{ row }">
            <div class="order-no">
              <span>{{ row.order_no }}</span>
              <el-tag v-if="isRefunding(row)" type="danger" size="small" effect="plain">退款中</el-tag>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="收货人" min-width="140" show-overflow-tooltip>
          <template #default="{ row }">
            <div>{{ row.receiver_name || '-' }}</div>
            <div class="sub">{{ row.receiver_phone || '' }}</div>
          </template>
        </el-table-column>
        <el-table-column label="商品" min-width="170" show-overflow-tooltip>
          <template #default="{ row }">{{ goodsSummary(row) }}</template>
        </el-table-column>
        <el-table-column prop="total_num" label="数量" width="64" align="right" />
        <el-table-column label="实付" width="105" align="right">
          <template #default="{ row }">
            <span class="money">¥{{ fmtNum(row.pay_price) }}</span>
            <div v-if="Number(row.order_price) !== Number(row.pay_price)" class="sub">原 ¥{{ fmtNum(row.order_price) }}</div>
          </template>
        </el-table-column>
        <el-table-column label="支付" width="110">
          <template #default="{ row }">
            <el-tag :type="payStatusTag(row.pay_status)" effect="light" size="small">{{ row.pay_status }}</el-tag>
            <div class="sub">{{ row.pay_way || '-' }}</div>
          </template>
        </el-table-column>
        <el-table-column label="订单状态" width="100">
          <template #default="{ row }">
            <el-tag :type="orderStatusTag(row.status)" effect="light" size="small">{{ row.status_txt }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="类型" width="90">
          <template #default="{ row }">
            {{ row.order_txt || '-' }}
            <div class="sub">{{ ORDER_SOURCE[row.source] || row.source || '-' }}</div>
          </template>
        </el-table-column>
        <el-table-column prop="create_time" label="下单时间" width="150" />
        <el-table-column label="操作" width="260" fixed="right">
          <template #default="{ row }">
            <el-button link type="primary" @click="openDetail(row)">详情</el-button>
            <el-button v-if="Number(row.status) === 3 && !isRefunding(row)" link type="warning" @click="openExpress(row)">发货</el-button>
            <el-button v-if="isRefunding(row)" link type="danger" @click="openRefundAudit(row)">审核退款</el-button>
            <el-button v-if="[4, 5].includes(Number(row.status))" link type="success" @click="complete(row)">完成</el-button>
            <el-button v-if="canCancelRefund(row)" link type="danger" @click="cancelRefund(row)">取消订单</el-button>
            <el-button link type="info" @click="openLog(row)">记录</el-button>
            <el-button link type="danger" :disabled="!canDelete(row)" @click="remove(row)">删除</el-button>
          </template>
        </el-table-column>
        <template #empty><el-empty description="暂无订单" :image-size="70" /></template>
      </DataTable>
    </el-card>

    <!-- 详情抽屉：状态时间轴 + 金额拆解 + 商品明细 -->
    <el-drawer v-model="detailVisible" title="订单详情" size="720px" destroy-on-close>
      <div v-loading="detailLoading">
        <template v-if="detail">
          <div class="d-head">
            <div>
              <div class="d-no">{{ detail.info.order_no }}</div>
              <div class="sub">下单 {{ detail.info.create_time }}</div>
            </div>
            <el-tag :type="orderStatusTag(detail.info.status)" effect="dark">{{ detail.info.status_txt }}</el-tag>
          </div>

          <!-- 状态时间轴：直观看出卡在哪个环节 -->
          <el-steps :active="stepActive" finish-status="success" align-center class="d-steps">
            <el-step title="下单" :description="detail.info.create_time || ''" />
            <el-step title="支付" :description="detail.info.pay_time || '未支付'" />
            <el-step title="发货" :description="detail.info.delivery_time || '未发货'" />
            <el-step title="收货" :description="detail.info.received_time || '未收货'" />
          </el-steps>

          <!-- 金额拆解：对账口径一眼看清 -->
          <div class="d-section-title">金额</div>
          <div class="d-money">
            <div v-for="m in moneyItems" :key="m.label" class="d-money-item">
              <span class="sub">{{ m.label }}</span>
              <b :class="{ minus: m.minus }">{{ m.minus ? '-' : '' }}¥{{ fmtNum(m.value) }}</b>
            </div>
          </div>

          <div class="d-section-title">收货与物流</div>
          <el-descriptions :column="2" border size="small">
            <el-descriptions-item label="收货人">{{ addr.user_name || '-' }}</el-descriptions-item>
            <el-descriptions-item label="电话">{{ addr.phone || '-' }}</el-descriptions-item>
            <el-descriptions-item label="地址" :span="2">
              {{ addr.province }}{{ addr.city }}{{ addr.county }} {{ addr.detail }}
            </el-descriptions-item>
            <el-descriptions-item label="物流公司">{{ detail.info.delivery_name || '-' }}</el-descriptions-item>
            <el-descriptions-item label="快递单号">{{ detail.info.delivery_no || '-' }}</el-descriptions-item>
            <el-descriptions-item label="用户备注" :span="2">{{ detail.info.remark || '-' }}</el-descriptions-item>
            <el-descriptions-item v-if="refundNum > 0" label="退款" :span="2">
              <el-tag type="danger" size="small">已退 {{ refundNum }} 件 / ¥{{ fmtNum(detail.refund.price) }}</el-tag>
            </el-descriptions-item>
          </el-descriptions>

          <div class="d-section-title">运费补差（超重 / 偏远 / 多次发货）</div>
          <el-table :data="freightAdjusts" border size="small">
            <el-table-column prop="id" label="ID" width="60" />
            <el-table-column label="类型" width="70">
              <template #default="{ row }">{{ Number(row.adjust_type) === 2 ? '退还' : '补收' }}</template>
            </el-table-column>
            <el-table-column label="金额" width="90" align="right">
              <template #default="{ row }">¥{{ fmtNum(row.amount) }}</template>
            </el-table-column>
            <el-table-column prop="reason" label="原因" min-width="120" show-overflow-tooltip />
            <el-table-column label="状态" width="80">
              <template #default="{ row }">{{ ({ 1: '待处理', 2: '已完成', 3: '已取消' })[Number(row.status)] || row.status }}</template>
            </el-table-column>
            <el-table-column prop="pay_order_no" label="补差单号" min-width="150" show-overflow-tooltip />
            <el-table-column label="操作" width="140">
              <template #default="{ row }">
                <el-button v-if="Number(row.status) === 1" link type="primary" @click="finishFreightAdjust(row, 2)">完成</el-button>
                <el-button v-if="Number(row.status) === 1" link type="danger" @click="finishFreightAdjust(row, 3)">取消</el-button>
              </template>
            </el-table-column>
          </el-table>
          <el-form inline size="small" class="mb">
            <el-form-item label="补差金额">
              <el-input-number v-model="adjustForm.amount" :min="0" :precision="2" :controls="false" style="width:110px" />
            </el-form-item>
            <el-form-item label="类型">
              <el-select v-model="adjustForm.adjust_type" style="width:100px">
                <el-option label="补收" :value="1" />
                <el-option label="退还" :value="2" />
              </el-select>
            </el-form-item>
            <el-form-item label="原因">
              <el-input v-model="adjustForm.reason" placeholder="超重/偏远/多次发货" style="width:160px" />
            </el-form-item>
            <el-form-item>
              <el-button type="primary" :loading="adjustSaving" @click="createFreightAdjust">新增补差</el-button>
            </el-form-item>
          </el-form>

          <div class="d-section-title">商品明细</div>
          <el-table :data="detail.info.detail" border size="small">
            <el-table-column prop="goods_name" label="商品" min-width="180" show-overflow-tooltip />
            <el-table-column prop="rule" label="规格" min-width="100" show-overflow-tooltip />
            <el-table-column label="单价" width="90" align="right">
              <template #default="{ row }">¥{{ fmtNum(row.price) }}</template>
            </el-table-column>
            <el-table-column prop="cart_num" label="数量" width="64" align="right" />
            <el-table-column label="小计" width="95" align="right">
              <template #default="{ row }">¥{{ fmtNum(Number(row.price) * Number(row.cart_num)) }}</template>
            </el-table-column>
            <el-table-column label="已退" width="64" align="right">
              <template #default="{ row }">{{ row.refunded_num || 0 }}</template>
            </el-table-column>
          </el-table>
        </template>
      </div>
    </el-drawer>

    <!-- 发货弹窗：单条与批量共用，批量时填一次快递信息套用到全部 -->
    <el-dialog v-model="expressVisible" :title="expressMode === 'batch' ? `批量发货（${expressIds.length} 单）` : '订单发货'"
      width="460px" destroy-on-close>
      <el-alert v-if="expressMode === 'batch'" type="info" :closable="false" class="mb"
        title="所有订单将使用同一快递公司与单号；若有订单存在未处理售后会单独提示失败。" />
      <el-form label-width="90px">
        <el-form-item label="发货方式">
          <el-radio-group v-model="expressForm.type">
            <el-radio :value="1">快递物流</el-radio>
            <el-radio :value="2">无需物流</el-radio>
          </el-radio-group>
        </el-form-item>
        <template v-if="expressForm.type === 1">
          <el-form-item label="快递公司">
            <el-select v-model="expressForm.delivery_code" placeholder="选择快递公司" filterable style="width:100%" @change="onExpressChange">
              <el-option v-for="e in expressList" :key="e.code" :label="e.name" :value="e.code" />
            </el-select>
          </el-form-item>
          <el-form-item label="快递单号">
            <el-input v-model="expressForm.delivery_no" placeholder="填写快递单号" @keyup.enter="submitExpress" />
          </el-form-item>
        </template>
        <el-alert v-if="expressFailed.length" type="warning" :closable="false" class="mb">
          <div v-for="f in expressFailed" :key="f.order_id">订单 #{{ f.order_id }}：{{ f.msg }}</div>
        </el-alert>
        <el-form-item>
          <el-button type="primary" :loading="expressSubmitting" @click="submitExpress">确认发货</el-button>
        </el-form-item>
      </el-form>
    </el-dialog>

    <!-- 状态记录弹窗 -->
    <el-dialog v-model="logVisible" title="订单状态记录" width="660px" destroy-on-close>
      <el-table :data="logList" border size="small" max-height="420">
        <el-table-column prop="msg" label="事件" min-width="150" />
        <el-table-column label="状态变化" width="170">
          <template #default="{ row }">
            {{ ORDER_STATUS[row.original_status] || row.original_status }} → {{ ORDER_STATUS[row.new_status] || row.new_status }}
          </template>
        </el-table-column>
        <el-table-column prop="operator_name" label="操作人" width="110">
          <template #default="{ row }">{{ row.operator_name || '-' }}</template>
        </el-table-column>
        <el-table-column prop="create_time" label="时间" width="150" />
      </el-table>
    </el-dialog>

    <!-- 退款审核弹窗：直接对用户的退款申请做同意 / 拒绝，不必跳到售后订单页 -->
    <el-dialog v-model="refundAuditVisible" title="退款审核" width="640px" destroy-on-close>
      <div v-loading="refundAuditLoading">
        <el-descriptions v-if="refundAudit" :column="2" border size="small">
          <el-descriptions-item label="订单号">{{ refundAudit.info?.order_no }}</el-descriptions-item>
          <el-descriptions-item label="退款单号">{{ refundAudit.refund?.refund_order_no }}</el-descriptions-item>
          <el-descriptions-item label="退款类型">{{ Number(refundAudit.refund?.refund_type) === 1 ? '仅退款' : '退货退款' }}</el-descriptions-item>
          <el-descriptions-item label="退款金额">¥{{ fmtNum(refundAudit.refund?.refund_price) }}</el-descriptions-item>
          <el-descriptions-item label="退款数量">{{ refundAudit.refund?.refund_num }}</el-descriptions-item>
          <el-descriptions-item label="当前环节">{{ refundAudit.refund?.step_txt }}</el-descriptions-item>
          <el-descriptions-item label="申请原因" :span="2">{{ refundAudit.refund?.apply_refund_reason }}</el-descriptions-item>
          <el-descriptions-item label="备注" :span="2">{{ refundAudit.refund?.remark || '-' }}</el-descriptions-item>
          <el-descriptions-item label="退款凭证" :span="2">
            <template v-if="refundAudit.imgJson?.length">
              <el-image v-for="(u, i) in refundAudit.imgJson" :key="i" :src="u" style="width:72px;height:72px;margin:2px" fit="cover"
                :preview-src-list="refundAudit.imgJson" preview-teleported />
            </template>
            <span v-else style="color:#909399">无</span>
          </el-descriptions-item>
        </el-descriptions>
      </div>
      <template #footer>
        <el-button @click="refundAuditVisible = false">取消</el-button>
        <el-button type="danger" :loading="refundAuditSaving" @click="rejectRefundAudit">拒绝退款</el-button>
        <el-button type="primary" :loading="refundAuditSaving" @click="approveRefundAudit">
          {{ refundAudit?.refund?.refund_type == 2 && Number(refundAudit?.refund?.step) === 2 ? '同意退货' : '同意退款' }}
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
// 本页字典与后端 config/order.php 保持一致，避免前后端口径漂移
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  Search, Refresh, Download, Delete, Van, CircleCheck
} from '@element-plus/icons-vue'
import request from '@/utils/request'
// 发货后立即刷新侧边栏「订单管理」的待发货角标
import { refreshOrderBadge } from '@/composables/useOrderBadge'
import DataTable from '@/components/DataTable.vue'
import SellerSelect from '@/components/SellerSelect.vue'

// ORDER_STATUS：订单状态字典，key 为数据库 status 数字，与 config/order.php 一致
const ORDER_STATUS = { 1: '待确认', 2: '待支付', 3: '待发货', 4: '待收货', 5: '部分发货', 6: '交易完成', 7: '已取消', 8: '已关闭', 9: '库存不足' }
// PAY_STATUS：支付状态字典
const PAY_STATUS = { 1: '待支付', 2: '已支付', 3: '已退款', 4: '部分退款', 5: '部分支付', 6: '支付异常' }
// PAY_WAY：支付方式字典
const PAY_WAY = { 1: '微信', 2: '支付宝', 3: '余额' }
// ORDER_SOURCE：订单来源字典，对应 sp_order.source
const ORDER_SOURCE = { PC: 'PC端', H5: '移动端' }

// QUICK_RANGES：下单时间快捷选项，value 在 dayRange 里按天数换算成起止日期
const QUICK_RANGES = [
  { key: 'today', label: '今天', days: 0 },
  { key: 'yesterday', label: '昨天', days: -1 },
  { key: 'last7', label: '近 7 天', days: 6 },
  { key: 'last30', label: '近 30 天', days: 29 },
  { key: 'month', label: '本月', days: 'month' },
  { key: 'all', label: '全部时间', days: null }
]

// 列表数据与分页状态
const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
// list 当页数据行，供展开行与勾选使用
const tableRef = ref()
// selection：当前勾选的订单行，批量操作条据此显示
const selection = ref([])

// 查询条件对象；keyword 同时匹配订单号/收货人/手机号
const query = reactive({
  keyword: '', seller_id: '', user_id: '', status: '', pay_status: '', pay_way: '', source: ''
})
// quickRange：时间快捷项 key；custom 时才显示日期选择器
const quickRange = ref('all')
// dateRange：实际生效的起止日期数组，空数组表示不限时间
const dateRange = ref(null)
// showMore：是否展开「更多筛选」
const showMore = ref(false)
// onlyRefunding：只看有进行中退款的订单
const onlyRefunding = ref(false)
// activeTab：当前状态页签 key，'' 表示全部
const activeTab = ref('')
// summary：概览统计结果，来自 /admin/order/summary
const summary = ref(null)
// exporting：导出进行中
const exporting = ref(false)

// 商户筛选：SellerSelect 把选中值写回这里（它用的是数字 id，与 query.seller_id 用 String 存需转换）
const filtersSeller = computed({
  // 读取：接口要字符串，组件能接受字符串
  get: () => query.seller_id,
  // 写入：清空时给 ''，选中时统一转字符串，与 buildQuery 的口径一致
  set: (v) => {
    query.seller_id = v == null ? '' : String(v)
    reload()
  }
})

// 详情抽屉
const detailVisible = ref(false)
const detailLoading = ref(false)
const detail = ref(null)
// 运费补差（超重/偏远/多次发货）：列表、新增表单与保存状态
const freightAdjusts = ref([])
const adjustSaving = ref(false)
const adjustForm = reactive({ amount: 0, adjust_type: 1, reason: '' })
// addr：收货地址，接口可能不返回，兜底空对象避免模板取值报错
const addr = computed(() => detail.value?.info?.address || {})
// refundNum：详情里的已退件数
const refundNum = computed(() => Number(detail.value?.refund?.num || 0))

// 发货弹窗状态；expressMode 区分单条 / 批量，expressIds 是要发货的订单 id
const expressVisible = ref(false)
const expressMode = ref('single')
const expressIds = ref([])
const expressSubmitting = ref(false)
const expressFailed = ref([])
const expressList = ref([])
const expressForm = reactive({ type: 1, delivery_code: '', delivery_name: '', delivery_no: '' })

// 状态记录弹窗
const logVisible = ref(false)
const logList = ref([])

// 退款审核弹窗：openRefundAudit 打开并加载退款详情，approve/reject 提交审核结果
const refundAuditVisible = ref(false)
const refundAuditLoading = ref(false)
const refundAuditSaving = ref(false)
const refundAudit = ref(null)
const refundAuditRow = ref(null)

// kpiCards：顶部四张卡；value 取自 summary，未加载时显示 '-'
const kpiCards = computed(() => {
  const s = summary.value || {}
  const byStatus = s.by_status || {}
  // 待发货单数
  const unDelivery = byStatus[3]?.count || 0
  // 待发货金额
  const unDeliveryAmount = byStatus[3]?.amount || 0
  return [
    {
      key: 'unDelivery',
      label: '待发货',
      value: unDelivery + ' 单',
      sub: `金额 ¥${fmtNum(unDeliveryAmount)}`,
      color: '#E6A23C',
      // 点击卡片直接切到待发货页签
      filter: { tab: '3' }
    },
    {
      key: 'today',
      label: '今日成交',
      value: '¥' + fmtNum(s.today?.amount || 0),
      sub: `${s.today?.count || 0} 单已支付`,
      color: '#67C23A',
      filter: null
    },
    {
      key: 'month',
      label: '本月成交',
      value: '¥' + fmtNum(s.month?.amount || 0),
      sub: `${s.month?.count || 0} 单已支付`,
      color: '#409EFF',
      filter: null
    },
    {
      key: 'refunding',
      label: '退款中',
      value: (s.refunding_count || 0) + ' 单',
      sub: '点击只看售后订单',
      color: '#F56C6C',
      // 点击卡片勾选「仅看退款中」
      filter: { refunding: true }
    }
  ]
})

// statusTabs：状态页签定义；count 取自 summary.by_status
const statusTabs = computed(() => {
  const byStatus = summary.value?.by_status || {}
  // 除「全部」外的页签
  const defs = [
    { key: '1', label: '待确认', badgeClass: 'gray' },
    { key: '2', label: '待支付', badgeClass: 'gray' },
    { key: '3', label: '待发货', badgeClass: 'orange' },
    { key: '4', label: '待收货', badgeClass: 'blue' },
    { key: '6', label: '交易完成', badgeClass: 'green' },
    { key: '7', label: '已取消', badgeClass: 'gray' },
    { key: '8', label: '已关闭', badgeClass: 'gray' }
  ]
  return [
    { key: '', label: '全部', count: summary.value?.total_count || 0, badgeClass: 'gray' },
    ...defs.map((d) => ({ ...d, count: byStatus[d.key]?.count || 0 }))
  ]
})

// moneyItems：详情里的金额拆解项
const moneyItems = computed(() => {
  const i = detail.value?.info || {}
  // 优惠合计 = 会员 + 店铺券 + 平台券 + 积分
  const discount = Number(i.vip_discount || 0) + Number(i.coupon_amount || 0)
    + Number(i.platform_coupon_amount || 0) + Number(i.integral_discount || 0)
  return [
    { label: '商品金额', value: i.order_price, minus: false },
    { label: '优惠合计', value: discount, minus: true },
    { label: '邮费', value: i.pay_postage || i.postage || 0, minus: false },
    { label: '实付金额', value: i.pay_price, minus: false },
    { label: '已退款', value: i.refunded_price || 0, minus: true }
  ]
})

// stepActive：时间轴当前进度（0 下单 / 1 已支付 / 2 已发货 / 3 已收货）
const stepActive = computed(() => {
  const i = detail.value?.info || {}
  if (i.received_time) return 4
  if (i.delivery_time) return 3
  if (i.pay_time) return 2
  return 1
})

// fmtNum：金额统一保留两位小数；空值显示 0.00，避免出现 NaN
function fmtNum(v) {
  // 先转数字，非数字按 0 处理
  const n = Number(v || 0)
  // 非有限数（NaN/Infinity）直接归零
  return (Number.isFinite(n) ? n : 0).toFixed(2)
}

// dayRange：把快捷选项换算成 [开始日期, 结束日期] 字符串数组；返回 null 表示不限时间
function dayRange(key) {
  const preset = QUICK_RANGES.find((r) => r.key === key)
  // 找不到或显式 null 时表示不限时间
  if (!preset || preset.days === null) return null
  // 按本地时间格式化 YYYY-MM-DD，避免 toISOString 的时区偏移
  const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
  const now = new Date()
  if (preset.days === 'month') {
    // 本月：从 1 号到今天
    const first = new Date(now.getFullYear(), now.getMonth(), 1)
    return [fmt(first), fmt(now)]
  }
  // 按天数往前推：today=0 只含今天；yesterday=-1 只含昨天；last7=6 含今天共 7 天
  if (preset.days < 0) {
    const d = new Date(now.getFullYear(), now.getMonth(), now.getDate() + preset.days)
    return [fmt(d), fmt(d)]
  }
  const start = new Date(now.getFullYear(), now.getMonth(), now.getDate() - preset.days)
  return [fmt(start), fmt(now)]
}

// onQuickRangeChange：切换时间快捷项时更新 dateRange 并重新查询；选「自定义」只显示日期框不查询
function onQuickRangeChange(key) {
  if (key === 'custom') {
    // 自定义：清空以等待用户选区间
    dateRange.value = null
    return
  }
  dateRange.value = dayRange(key)
  reload()
}

// buildQuery：把筛选条件拼成后端 buildWhere 认识的参数对象，列表 / 统计 / 导出共用
function buildQuery() {
  const body = {}
  // 关键词只在有值时传，避免空串影响后端
  if (query.keyword) body.keyword = query.keyword.trim()
  if (query.user_id) body.user_id = query.user_id
  if (query.seller_id) body.seller_id = query.seller_id
  if (query.source) body.source = query.source
  // 状态类字段只在选中时传
  if (query.status !== '') body.status = query.status
  if (query.pay_status !== '') body.pay_status = query.pay_status
  if (query.pay_way !== '') body.pay_way = query.pay_way
  // 仅看退款中：后端有该条件时才生效，传 1 表示开启
  if (onlyRefunding.value) body.refunding = 1
  // 表单 POST 无法直接传数组，用 create_time[0] / create_time[1]，PHP 会还原成数组
  if (dateRange.value && dateRange.value.length === 2) {
    body['create_time[0]'] = dateRange.value[0]
    body['create_time[1]'] = dateRange.value[1]
  }
  return body
}

// load：拉取订单列表；refreshSummary 为 true 时同时刷新概览统计
async function load() {
  loading.value = true
  try {
    const body = { ...buildQuery(), page: page.value, limit: pageSize.value }
    const res = await request.post('/admin/order/index', body)
    // 后端现返回 { list, total, ... }；旧版返回数组，两种都兼容
    if (Array.isArray(res)) {
      list.value = res
      total.value = res.length
    } else {
      list.value = res?.list || res?.rows || []
      total.value = Number(res?.total || 0)
    }
  } catch (e) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

// loadSummary：拉取概览统计；失败不报错，仅让 KPI 显示 '-'
async function loadSummary() {
  try {
    const res = await request.get('/admin/order/summary', { params: buildQuery() })
    summary.value = res || null
  } catch (e) {
    summary.value = null
  }
}

// refreshAll：列表与统计一起刷新；任何会改变订单的操作后都调它
function refreshAll() {
  load()
  loadSummary()
}

// reload：查询按钮用，回到第一页再加载
function reload() {
  page.value = 1
  refreshAll()
}

// onPageChange：分页组件回调，统一处理翻页与改每页条数
function onPageChange(p, size) {
  page.value = p
  pageSize.value = size
  load()
}

// onTabChange：点击状态页签时把 key 写进查询条件并重新查询；'' 表示全部
function onTabChange(key) {
  query.status = key
  reload()
}

// onStatusChange：「更多筛选」里的订单状态下拉与页签保持同步
function onStatusChange(v) {
  activeTab.value = v || ''
  reload()
}

// onKpiClick：点击 KPI 卡直接切到对应筛选；无 filter 的卡片不响应
function onKpiClick(card) {
  if (!card.filter) return
  if (card.filter.refunding) {
    onlyRefunding.value = true
    showMore.value = true
    reload()
    return
  }
  query.status = card.filter.tab
  activeTab.value = card.filter.tab
  reload()
}

// resetQuery：清空全部筛选条件并重新加载
function resetQuery() {
  query.keyword = ''
  query.seller_id = ''
  query.user_id = ''
  query.status = ''
  query.pay_status = ''
  query.pay_way = ''
  query.source = ''
  quickRange.value = 'all'
  dateRange.value = null
  onlyRefunding.value = false
  activeTab.value = ''
  reload()
}



// goodsSummary：列表商品摘要：首个商品名 + 「等N种」
function goodsSummary(row) {
  const d = Array.isArray(row.detail) ? row.detail : []
  // 没有明细时显示占位符
  if (!d.length) return '-'
  return d[0].goods_name + (d.length > 1 ? ` 等${d.length}种` : '')
}

// isRefunding：该订单是否还有进行中的退款申请（refund_status=1 来自后端）
function isRefunding(row) {
  return Number(row.refund_status) === 1
}

// canSelect：批量勾选是否可用；已取消 / 已关闭的订单不参与批量操作
function canSelect(row) {
  return ![7, 8].includes(Number(row.status))
}

// canDelete：与后端 delOrder 的规则保持一致，前端先置灰给出可预期反馈
function canDelete(row) {
  // 已发货 / 待收货 / 部分发货 / 退款中 都不允许删除
  if ([3, 4, 5].includes(Number(row.status))) return false
  return !isRefunding(row)
}

// canCancelRefund：是否显示「取消订单」按钮——已支付且仍处于待发货/待收货/部分发货，且没有退款在途
function canCancelRefund(row) {
  // 只有已支付的订单才能原路退款
  if (row.pay_status !== '已支付') return false
  // 只允许待发货(3) / 待收货(4) / 部分发货(5) 阶段取消
  if (![3, 4, 5].includes(Number(row.status))) return false
  // 有进行中退款 / 退款审批中的订单交给退款管理处理，避免重复退款
  if (isRefunding(row) || Number(row.refund_status) === 2) return false
  return true
}

// cancelRefund：后台取消已支付订单并原路退款（复用整单退款流程）
async function cancelRefund(row) {
  try {
    await ElMessageBox.confirm(
      `确认取消订单 ${row.order_no} 并原路退还实付金额 ¥${fmtNum(row.pay_price)}？取消后订单将关闭并恢复库存，操作不可撤销。`,
      '取消订单并退款',
      { type: 'warning', confirmButtonText: '确认取消并退款', cancelButtonText: '再想想' }
    )
  } catch (e) { return }
  try {
    await request.post('/admin/order/cancel', { order_id: row.id, reason: '后台取消订单退款' })
    ElMessage.success('已取消订单并发起退款')
    refreshAll()
  } catch (e) { /* 失败提示已统一处理 */ }
}

// openRefundAudit：打开退款审核弹窗并按订单 id + 退款单 id 加载用户申请详情
async function openRefundAudit(row) {
  // 记住当前订单行，提交审核时要用订单 id 与退款单 id
  refundAuditRow.value = row
  // 先清空旧详情，避免切换订单时短暂显示上一单的信息
  refundAudit.value = null
  // 打开弹窗并进入加载态
  refundAuditVisible.value = true
  refundAuditLoading.value = true
  try {
    // 后端 detail 接口需要订单 id（id）与退款单 id（refund）两个参数
    const res = await request.get('/admin/refund/detail', { params: { id: row.id, refund: row.refund_id } })
    // 接口返回 { code, data: { info, refund, imgJson } }，request 已解包 data
    refundAudit.value = res?.refund ? res : null
  } catch (e) {
    // 加载失败时关闭弹窗，request 已统一提示错误
    refundAuditVisible.value = false
  } finally {
    // 无论成功与否都结束加载态
    refundAuditLoading.value = false
  }
}

// approveRefundAudit：同意退款；退货退款的「平台确认」环节先走 checkRefundGoods，其余走 checkRefundMoney
async function approveRefundAudit() {
  // 取当前审核的退款单 id
  const refundId = refundAuditRow.value?.refund_id
  // 取退款类型与当前环节，决定调用哪个审核接口
  const r = refundAudit.value?.refund || {}
  if (!refundId) return
  // 二次确认，避免误点直接把钱退出去
  try {
    // 按环节给出不同确认文案
    await ElMessageBox.confirm(
      `确认${Number(r.refund_type) === 2 && Number(r.step) === 2 ? '同意退货' : '同意退款'} ${refundAuditRow.value.order_no}，退款 ¥${fmtNum(r.refund_price)}？`,
      '退款审核', { type: 'warning', confirmButtonText: '确认同意', cancelButtonText: '再想想' }
    )
  } catch (e) { return }
  // 进入提交态，防重复点击
  refundAuditSaving.value = true
  try {
    // 退货退款且处于「平台确认」环节：先同意退货，等用户寄回后再审退款金额
    if (Number(r.refund_type) === 2 && Number(r.step) === 2) {
      await request.post('/admin/refund/checkRefundGoods', { id: refundId, status: 1 })
      ElMessage.success('已同意退货，等待用户寄回')
    } else {
      // 仅退款或退货退款的「平台审核」环节：直接同意并执行原路退款
      await request.post('/admin/refund/checkRefundMoney', { id: refundId, status: 1 })
      ElMessage.success('已同意退款')
    }
    // 关闭弹窗并刷新列表与统计
    refundAuditVisible.value = false
    refreshAll()
  } catch (e) { /* 失败提示已统一处理 */ } finally {
    // 结束提交态
    refundAuditSaving.value = false
  }
}

// rejectRefundAudit：拒绝用户退款申请，需填写拒绝原因
async function rejectRefundAudit() {
  // 让运营填写拒绝原因，后端要求非空
  let reason = ''
  try {
    // 用 ElMessageBox.prompt 收集拒绝原因
    const input = await ElMessageBox.prompt('请输入拒绝原因（将展示给用户）', '拒绝退款', {
      confirmButtonText: '确认拒绝', cancelButtonText: '取消', inputPlaceholder: '如：商品已发货且无质量问题'
    })
    // 读取用户输入并去掉首尾空格
    reason = (input.value || '').trim()
    // 原因为空时提示并中止
    if (!reason) {
      ElMessage.warning('请填写拒绝原因')
      return
    }
  } catch (e) { return }
  // 进入提交态，防重复点击
  refundAuditSaving.value = true
  try {
    // 调用退款审核接口，status=0 表示拒绝，refund_reason 为拒绝原因
    await request.post('/admin/refund/checkRefundMoney', {
      id: refundAuditRow.value?.refund_id, status: 0, refund_reason: reason
    })
    // 提示结果并关闭弹窗
    ElMessage.success('已拒绝退款')
    refundAuditVisible.value = false
    // 刷新列表与统计
    refreshAll()
  } catch (e) { /* 失败提示已统一处理 */ } finally {
    // 结束提交态
    refundAuditSaving.value = false
  }
}

// payStatusTag：支付状态对应的标签颜色（后端返回中文文本，按文本反查）
function payStatusTag(s) {
  const textMap = { '待支付': 'info', '已支付': 'success', '已退款': 'danger', '部分退款': 'warning', '部分支付': 'info', '支付异常': 'danger' }
  return textMap[s] || 'info'
}

// orderStatusTag：订单状态对应的标签颜色
function orderStatusTag(s) {
  const map = { 1: 'info', 2: 'danger', 3: 'warning', 4: 'primary', 5: 'warning', 6: 'success', 7: 'info', 8: 'info', 9: 'danger' }
  return map[Number(s)] || 'info'
}

// onSelectionChange：表格勾选变化时同步到 selection，供批量操作条使用
function onSelectionChange(rows) {
  selection.value = rows
}

// openDetail：打开详情抽屉并拉完整详情（含明细 / 地址 / 退款）
async function openDetail(row) {
  detailLoading.value = true
  detailVisible.value = true
  detail.value = null
  try {
    const res = await request.get('/admin/order/detail', { params: { id: row.id } })
    detail.value = res
    await loadFreightAdjusts(row.id)
  } catch (e) {
    detailVisible.value = false
  } finally {
    detailLoading.value = false
  }
}

// loadFreightAdjusts：加载当前订单的运费补差记录
async function loadFreightAdjusts(orderId) {
  try {
    const d = await request.get('/admin/order/adjustFreightList', { params: { order_id: orderId } })
    freightAdjusts.value = Array.isArray(d) ? d : (d?.list || [])
  } catch {
    freightAdjusts.value = []
  }
}

// createFreightAdjust：为当前订单新增一笔补差记录（补收/退还）
async function createFreightAdjust() {
  if (!detail.value?.info?.id) return
  if (!Number(adjustForm.amount)) {
    ElMessage.warning('请填写补差金额')
    return
  }
  adjustSaving.value = true
  try {
    await request.post('/admin/order/adjustFreightCreate', {
      order_id: detail.value.info.id,
      adjust_type: adjustForm.adjust_type,
      amount: adjustForm.amount,
      reason: adjustForm.reason
    })
    ElMessage.success('已新增补差记录')
    adjustForm.amount = 0
    adjustForm.reason = ''
    await loadFreightAdjusts(detail.value.info.id)
  } finally {
    adjustSaving.value = false
  }
}

// finishFreightAdjust：运营确认补差完成或取消
async function finishFreightAdjust(row, status) {
  await request.post('/admin/order/adjustFreightFinish', { id: row.id, status })
  await loadFreightAdjusts(detail.value?.info?.id)
}

// openExpress：打开发货弹窗（单条），并拉取快递公司列表
async function openExpress(row) {
  expressMode.value = 'single'
  expressIds.value = [row.id]
  await prepareExpress()
}

// openBatchExpress：打开发货弹窗（批量），快递信息一次填完套用到全部订单
async function openBatchExpress() {
  // 只对「待发货」的订单批量发货，其余状态后端会逐单报错
  const ids = selectionIds.value.filter((id) => {
    const row = list.value.find((r) => Number(r.id) === Number(id))
    return row && Number(row.status) === 3 && !isRefunding(row)
  })
  if (!ids.length) {
    ElMessage.warning('所选订单中没有可发货的「待发货」订单')
    return
  }
  expressMode.value = 'batch'
  expressIds.value = ids
  await prepareExpress()
}

// prepareExpress：重置发货表单并拉快递公司列表（单条 / 批量共用）
async function prepareExpress() {
  expressForm.type = 1
  expressForm.delivery_code = ''
  expressForm.delivery_name = ''
  expressForm.delivery_no = ''
  expressFailed.value = []
  try {
    const res = await request.get('/admin/order/express', { params: { id: expressIds.value[0] } })
    expressList.value = Array.isArray(res?.express) ? res.express : []
  } catch (e) {
    expressList.value = []
  }
  expressVisible.value = true
}

// onExpressChange：选中快递公司后同步名称，后端保存需要 code + name
function onExpressChange(code) {
  const hit = expressList.value.find((e) => e.code === code)
  expressForm.delivery_name = hit ? hit.name : ''
}

// submitExpress：提交发货；批量走 batchExpress，单条走 express
async function submitExpress() {
  if (expressForm.type === 1 && !expressForm.delivery_code) {
    ElMessage.warning('请选择快递公司')
    return
  }
  if (expressForm.type === 1 && !expressForm.delivery_no.trim()) {
    ElMessage.warning('请填写快递单号')
    return
  }
  expressSubmitting.value = true
  expressFailed.value = []
  try {
    const base = {
      type: expressForm.type,
      delivery_code: expressForm.delivery_code,
      delivery_name: expressForm.delivery_name,
      delivery_no: expressForm.delivery_no.trim(),
      split_order: 0
    }
    if (expressMode.value === 'batch') {
      // 批量接口逐单处理，返回成功/失败明细
      const res = await request.post('/admin/order/batchExpress', { ...base, order_ids: expressIds.value.join(',') })
      expressFailed.value = res?.failed || []
      const okCount = res?.success?.length || 0
      if (okCount > 0) ElMessage.success(`成功发货 ${okCount} 单`)
      // 有失败时不关弹窗，让用户看到失败原因
      if (!expressFailed.value.length) expressVisible.value = false
    } else {
      await request.post('/admin/order/express', { ...base, order_id: expressIds.value[0] })
      ElMessage.success('发货成功')
      expressVisible.value = false
    }
    tableRef.value?.clearSelection()
    refreshAll()
    // 发货会减少待发货单数，让侧边栏角标立即跟上
    refreshOrderBadge()
  } catch (e) {
    // request 已统一提示错误
  } finally {
    expressSubmitting.value = false
  }
}

// complete：把待收货 / 部分发货订单标记为交易完成
async function complete(row) {
  try {
    await ElMessageBox.confirm(`确认将订单 ${row.order_no} 标记为「交易完成」？`, '完成订单', { type: 'warning' })
  } catch (e) { return }
  try {
    await request.get('/admin/order/complete', { params: { id: row.id } })
    ElMessage.success('操作成功')
    refreshAll()
  } catch (e) { /* 失败提示已统一处理 */ }
}

// batchComplete：批量完成；只处理待收货 / 部分发货的单，逐单调用
async function batchComplete() {
  const rows = selection.value.filter((r) => [4, 5].includes(Number(r.status)))
  if (!rows.length) {
    ElMessage.warning('所选订单中没有「待收货 / 部分发货」的订单')
    return
  }
  try {
    await ElMessageBox.confirm(`确认将所选的 ${rows.length} 单标记为「交易完成」？`, '批量完成', { type: 'warning' })
  } catch (e) { return }
  let ok = 0
  let fail = 0
  // 串行执行，避免瞬间并发打满后端
  for (const r of rows) {
    try {
      await request.get('/admin/order/complete', { params: { id: r.id } })
      ok++
    } catch (e) {
      fail++
    }
  }
  ElMessage[fail ? 'warning' : 'success'](`完成 ${ok} 单${fail ? `，失败 ${fail} 单` : ''}`)
  tableRef.value?.clearSelection()
  refreshAll()
}

// openLog：打开订单状态变更记录
async function openLog(row) {
  try {
    const res = await request.get('/admin/order/log', { params: { id: row.id } })
    logList.value = Array.isArray(res) ? res : (res?.data || res?.list || [])
    logVisible.value = true
  } catch (e) { /* 失败提示已统一处理 */ }
}

// remove：删除单个订单（后端拦截已发货 / 退款中的单）
async function remove(row) {
  if (!canDelete(row)) {
    ElMessage.warning('已发货或退款中的订单不能删除')
    return
  }
  try {
    await ElMessageBox.confirm(`确定删除订单 ${row.order_no}？删除后将从列表中隐藏。`, '删除订单', { type: 'warning' })
  } catch (e) { return }
  try {
    await request.get('/admin/order/del', { params: { id: row.id } })
    ElMessage.success('删除成功')
    refreshAll()
  } catch (e) { /* 失败提示已统一处理 */ }
}

// batchRemove：批量删除；后端逐单校验，返回被跳过的原因
async function batchRemove() {
  const ids = selectionIds.value
  if (!ids.length) return
  try {
    await ElMessageBox.confirm(`确定删除所选的 ${ids.length} 单？已发货或退款中的订单会自动跳过。`, '批量删除', { type: 'warning' })
  } catch (e) { return }
  try {
    const res = await request.get('/admin/order/del', { params: { ids: ids.join(',') } })
    const deleted = (res?.deleted || []).length
    ElMessage.success(`已删除 ${deleted} 单`)
    tableRef.value?.clearSelection()
    refreshAll()
  } catch (e) { /* 失败提示已统一处理 */ }
}

// selectionIds：当前勾选订单的 id 数组
const selectionIds = computed(() => selection.value.map((r) => r.id))

// doExport：按当前筛选导出全部订单为 CSV；接口每页 5000 条，超过时按返回的页数循环拉取
async function doExport(ids) {
  exporting.value = true
  try {
    const base = buildQuery()
    // 勾选导出时按 id 逐个拉取（后端无 ids 参数，改用订单号精确筛选）
    const firstParams = { ...base, step: 1, excel_page: 1 }
    const first = await request.get('/admin/order/export', { params: firstParams })
    // 两种情况：直接返回二维数组，或返回 { total, total_page } 表示分多页
    let rows = Array.isArray(first) ? first : []
    const totalPage = Number(first?.total_page || 1)
    for (let p = 2; p <= totalPage; p++) {
      const pageRows = await request.get('/admin/order/export', { params: { ...base, excel_page: p } })
      if (Array.isArray(pageRows)) rows = rows.concat(pageRows.slice(1))
    }
    if (!rows.length || rows.length <= 1) {
      ElMessage.warning('当前筛选没有可导出的数据')
      return
    }
    const header = rows[0]
    let body = rows.slice(1)
    // 勾选了具体订单时，只保留这些订单号的行
    if (Array.isArray(ids) && ids.length) {
      const noSet = new Set(selection.value.map((r) => r.order_no))
      body = body.filter((r) => noSet.has(r[0]))
    }
    // 每个单元格包引号并转义内部引号，避免逗号/换行破坏 CSV 结构
    const lines = [header, ...body].map((r) =>
      r.map((c) => '"' + String(c == null ? '' : c).replace(/"/g, '""') + '"').join(','))
    // \uFEFF 前缀让 Excel 按 UTF-8 识别中文
    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' })
    const a = document.createElement('a')
    a.href = URL.createObjectURL(blob)
    a.download = 'orders_' + new Date().toISOString().slice(0, 10) + '.csv'
    a.click()
    URL.revokeObjectURL(a.href)
    ElMessage.success(`已导出 ${body.length} 行`)
  } catch (e) { /* 失败提示已统一处理 */ } finally {
    exporting.value = false
  }
}

// onMounted：首次进入同时拉列表与统计，并预载商户下拉
onMounted(() => {
  refreshAll()
})
</script>

<style scoped>
.order-page { padding: 0; }
/* KPI 卡 */
.kpi-row { margin-bottom: 4px; }
.kpi-card { margin-bottom: 12px; border-radius: 8px; }
.kpi-card.is-clickable { cursor: pointer; }
.kpi-card.is-clickable:hover { border-color: #409EFF; }
.kpi-label { color: #909399; font-size: 13px; }
.kpi-value { font-size: 22px; font-weight: 600; margin-top: 6px; }
.kpi-sub { color: #909399; font-size: 12px; margin-top: 4px; }

/* 主卡与筛选区 */
.main-card { border-radius: 8px; }
.filter { display: flex; flex-direction: column; gap: 10px; margin-bottom: 4px; }
.filter-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.f-keyword { width: 260px; }
.f-date { width: 130px; }
.f-range { width: 240px; }
.f-source { width: 120px; }
.f-seller { width: 230px; }
/* SellerSelect 内部写死了内联 width:180px，这里用 :deep 覆盖成与筛选栏一致的宽度 */
.f-seller :deep(.el-select) { width: 100% !important; }
.f-small { width: 120px; }
.f-check { margin-left: 4px; }
.f-toggle { display: inline-flex; align-items: center; gap: 2px; margin-left: auto; }
.more { padding-top: 8px; border-top: 1px dashed #ebeef5; }

/* 状态页签 */
.status-tabs :deep(.el-tabs__header) { margin-bottom: 8px; }
.tab-label { display: inline-flex; align-items: center; gap: 6px; }
.tab-badge { min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px; font-size: 11.5px; line-height: 18px; text-align: center; background: #f0f2f5; color: #606266; }
.tab-badge.orange { background: #fdf6ec; color: #e6a23c; }
.tab-badge.blue { background: #ecf5ff; color: #409eff; }
.tab-badge.green { background: #f0f9eb; color: #67c23a; }
.tab-badge.gray { background: #f4f4f5; color: #909399; }

/* 批量操作条 */
.batch-bar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; padding: 8px 12px; margin-bottom: 10px; background: #f4f8ff; border: 1px solid #d9ecff; border-radius: 6px; }
.batch-tip { font-size: 13px; color: #606266; }

/* 表格内的细节 */
.order-no { display: flex; align-items: center; gap: 6px; }
.sub { color: #909399; font-size: 12px; line-height: 1.5; }
.money { font-weight: 600; color: #303133; }

/* 展开行 */
.expand-box { padding: 4px 16px 12px 48px; background: #fafbfc; }
.expand-table { margin-bottom: 8px; }
.expand-meta { display: flex; gap: 20px; flex-wrap: wrap; font-size: 12.5px; color: #606266; }
.expand-remark { color: #e6a23c; }

/* 详情抽屉 */
.d-head { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 16px; }
.d-no { font-size: 16px; font-weight: 600; }
.d-steps { margin: 4px 0 18px; }
.d-section-title { font-size: 13.5px; font-weight: 600; color: #303133; margin: 18px 0 10px; padding-left: 8px; border-left: 3px solid #409EFF; }
.d-money { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; }
.d-money-item { display: flex; flex-direction: column; gap: 4px; padding: 10px 12px; background: #fafbfc; border-radius: 6px; }
.d-money-item b { font-size: 15px; }
.d-money-item b.minus { color: #e6a23c; }
.mb { margin-bottom: 12px; }
</style>
