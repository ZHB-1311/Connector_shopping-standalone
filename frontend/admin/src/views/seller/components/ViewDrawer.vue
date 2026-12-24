<template>
  <el-drawer
    v-model="visible"
    title="商户详情"
    size="800px"
    destroy-on-close
    :close-on-click-modal="false"
    @closed="emit('closed')"
  >
    <el-tabs v-model="activeName" class="detail-tabs">
      <!-- 基本信息 -->
      <el-tab-pane label="基本信息" name="first">
        <el-descriptions :column="2" border>
          <el-descriptions-item label="商户Logo">
            <el-image
              v-if="baseInfo.shop_logo"
              :src="baseInfo.shop_logo"
              style="width: 30px; height: 30px"
              fit="cover"
              :preview-src-list="[baseInfo.shop_logo]"
              preview-teleported
            />
            <span v-else>—</span>
          </el-descriptions-item>
          <el-descriptions-item label="商户名称">{{ baseInfo.name }}</el-descriptions-item>
          <el-descriptions-item label="经营类目">{{ baseInfo.cate_name || '—' }}</el-descriptions-item>
          <el-descriptions-item label="商户类型">{{ baseInfo.type_name || '—' }}</el-descriptions-item>
          <el-descriptions-item label="经营类型">
            <el-tag v-if="baseInfo.apply_type == 1" type="success">个人</el-tag>
            <el-tag v-else-if="baseInfo.apply_type == 2" type="danger">企业</el-tag>
            <span v-else>—</span>
          </el-descriptions-item>
          <el-descriptions-item label="状态">
            <el-tag v-if="baseInfo.status == 1" type="success">正常</el-tag>
            <el-tag v-else-if="baseInfo.status == 2" type="danger">禁用</el-tag>
            <span v-else>—</span>
          </el-descriptions-item>
          <el-descriptions-item label="入驻时间">{{ baseInfo.create_time }}</el-descriptions-item>
          <el-descriptions-item label="计算费率">{{ baseInfo.rate }}%</el-descriptions-item>
        </el-descriptions>
      </el-tab-pane>

      <!-- 认证信息 -->
      <el-tab-pane label="认证信息" name="second">
        <div class="section-title">联系人信息</div>
        <el-descriptions :column="2" border>
          <el-descriptions-item label="联系人">{{ baseInfo.contacts }}</el-descriptions-item>
          <el-descriptions-item label="电话">{{ baseInfo.phone }}</el-descriptions-item>
          <el-descriptions-item label="地址" :span="2">{{ baseInfo.address }}</el-descriptions-item>
        </el-descriptions>
        <div class="section-title">审核信息</div>
        <el-descriptions :column="1" border>
          <el-descriptions-item v-if="baseInfo.apply_type == 1" label="身份证正面">
            <el-image
              :src="baseInfo.id_card_front"
              style="width: 60px; height: 60px"
              fit="cover"
              :preview-src-list="[baseInfo.id_card_front]"
              preview-teleported
            />
          </el-descriptions-item>
          <el-descriptions-item v-if="baseInfo.apply_type == 1" label="身份证反面">
            <el-image
              :src="baseInfo.id_card_back"
              style="width: 60px; height: 60px"
              fit="cover"
              :preview-src-list="[baseInfo.id_card_back]"
              preview-teleported
            />
          </el-descriptions-item>
          <el-descriptions-item v-if="baseInfo.apply_type == 2" label="营业执照">
            <el-image
              :src="baseInfo.business_pic"
              style="width: 60px; height: 60px"
              fit="cover"
              :preview-src-list="[baseInfo.business_pic]"
              preview-teleported
            />
          </el-descriptions-item>
        </el-descriptions>
      </el-tab-pane>

      <!-- 结算账户 -->
      <el-tab-pane label="结算账户" name="third">
        <el-descriptions :column="1" border>
          <el-descriptions-item label="开户银行">{{ baseInfo.bank_name }}</el-descriptions-item>
          <el-descriptions-item label="银行卡号">{{ baseInfo.bank_no }}</el-descriptions-item>
          <el-descriptions-item label="支行名">{{ baseInfo.bank_sub_name }}</el-descriptions-item>
        </el-descriptions>
      </el-tab-pane>

      <!-- 账户信息 -->
      <el-tab-pane label="账户信息" name="fourth">
        <div class="section-title">资产概况</div>
        <div class="money-list">
          <div class="money-item">
            <div class="m-title">已提现(元) / 可提现(元)</div>
            <div class="money">{{ baseInfo.settle_amount }} / {{ baseInfo.left_amount }}</div>
          </div>
          <div class="money-item">
            <div class="m-title">结算费率(%)</div>
            <div class="money">{{ baseInfo.rate }}</div>
          </div>
        </div>
        <div class="section-title">提现记录</div>
        <el-table :data="tableData" border stripe>
          <el-table-column prop="id" label="ID" width="80" />
          <el-table-column prop="amount" label="提现金额" />
          <el-table-column prop="create_time" label="提现时间" />
          <el-table-column label="状态" width="120">
            <template #default="{ row }">
              <el-tag v-if="row.status == 1">待审核</el-tag>
              <el-tag v-else-if="row.status == 2" type="warning">打款中</el-tag>
              <el-tag v-else-if="row.status == 3" type="success">打款完成</el-tag>
              <el-tag v-else-if="row.status == 4" type="danger">审核拒绝</el-tag>
            </template>
          </el-table-column>
        </el-table>
        <el-pagination
          class="pager"
          background
          layout="total, prev, pager, next"
          :total="page.total"
          :page-size="searchForm.limit"
          :current-page="searchForm.page"
          @current-change="onPageChange"
        />
      </el-tab-pane>
    </el-tabs>
  </el-drawer>
</template>

<script setup>
import { ref, reactive } from 'vue'
import request from '@/utils/request'
import { pickList, pickTotal } from '@/utils/list'

const emit = defineEmits(['closed'])

const visible = ref(false)
const activeName = ref('first')
const baseInfo = ref({})
const tableData = ref([])
const searchForm = reactive({ id: 0, page: 1, limit: 10 })
const page = reactive({ total: 0 })

async function getDetail() {
  try {
    const res = await request.get('/admin/seller/detail', { params: { ...searchForm } })
    baseInfo.value = res?.baseInfo || {}
    tableData.value = pickList(res?.log)
    page.total = pickTotal(res?.log, tableData.value.length)
  } catch (e) { /* 拦截器已提示 */ }
}

function open(row) {
  searchForm.id = row.id
  searchForm.page = 1
  activeName.value = 'first'
  visible.value = true
  getDetail()
}

function onPageChange(p) {
  searchForm.page = p
  getDetail()
}

defineExpose({ open })
</script>

<style scoped>
.detail-tabs :deep(.el-tabs__content) {
  padding-top: 6px;
}
.section-title {
  margin: 4px 0 12px;
  padding-left: 10px;
  border-left: 3px solid var(--el-color-primary);
  color: var(--el-text-color-primary);
  font-size: 14.5px;
  font-weight: 600;
}
.section-title:not(:first-child) {
  margin-top: 18px;
}
.money-list {
  display: flex;
  gap: 16px;
  margin-bottom: 8px;
}
.money-item {
  flex: 1 1 0;
  padding: 14px 16px;
  border-radius: 8px;
  background: var(--el-fill-color-light);
}
.m-title {
  color: var(--el-text-color-secondary);
  font-size: 13px;
}
.money {
  margin-top: 6px;
  color: var(--el-color-primary);
  font-family: 'JetBrains Mono', monospace;
  font-size: 20.5px;
  font-weight: 700;
}
.pager {
  margin-top: 12px;
  display: flex;
  justify-content: flex-end;
}
</style>
