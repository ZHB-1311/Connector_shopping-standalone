<template>
  <!-- 审核专用页：只拉后台「待审核」页签(type=6)，通过/拒绝都走现成的 /admin/goods/examine -->
  <el-card shadow="never">
    <div class="bar">
      <span class="title">新商品审核</span>
      <div class="ops">
        <el-input v-model="keyword" placeholder="商品名" clearable style="width:200px" @keyup.enter="load(1)" />
        <el-button :icon="Search" @click="load(1)">查询</el-button>
        <el-button :icon="Refresh" @click="load()">刷新</el-button>
      </div>
    </div>

    <el-table v-loading="loading" :data="list" border height="calc(100vh - 230px)">
      <el-table-column label="商品" min-width="280">
        <template #default="{ row }">
          <div class="gcell">
            <el-image v-if="firstImage(row)" :src="firstImage(row)" class="thumb" fit="cover"
              :preview-src-list="images(row)" preview-teleported />
            <div v-else class="thumb-ph"><el-icon><Picture /></el-icon></div>
            <div>
              <div class="gname">{{ row.name }}</div>
              <div class="gmeta">SKU：{{ row.sku || '-' }} ｜ 商户ID：{{ row.seller_id }} ｜ 提交：{{ row.create_time }}</div>
            </div>
          </div>
        </template>
      </el-table-column>
      <el-table-column prop="price" label="售价" width="100" align="right" />
      <el-table-column prop="stock" label="库存" width="80" align="center" />
      <el-table-column label="状态" width="90" align="center">
        <template #default><el-tag type="warning" size="small">待审核</el-tag></template>
      </el-table-column>
      <el-table-column label="操作" width="190" fixed="right" align="center">
        <template #default="{ row }">
          <el-button link type="success" @click="examine(row, 1)">通过并上架</el-button>
          <el-button link type="danger" @click="examine(row, 2)">拒绝</el-button>
          <el-button link type="primary" @click="openDetail(row)">查看资料</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无待审核商品" :image-size="70" /></template>
    </el-table>

    <el-pagination class="pager" background layout="total, prev, pager, next" :total="total"
      :page-size="pageSize" :current-page="page" @current-change="(p) => { page = p; load() }" />
  </el-card>
</template>

<script setup>
import { ref, onMounted } from 'vue'                      // 引入响应式状态与页面生命周期钩子
import { ElMessage, ElMessageBox } from 'element-plus'    // 引入消息提示与确认/输入框
import { Search, Refresh, Picture } from '@element-plus/icons-vue' // 引入按钮图标与无图占位图标
import { useRouter } from 'vue-router'                    // 引入路由，用于跳到商品完整资料页
import request from '@/utils/request'                     // 引入统一请求封装（已自动解包外层 data）
import { pickList, pickTotal } from '@/utils/list'        // 引入列表解析工具，兼容后端多种分页返回结构

const router = useRouter()          // 拿到路由实例，供「查看资料」跳转使用
const list = ref([])                // 待审核商品列表
const total = ref(0)                // 分页总数
const page = ref(1)                 // 当前页码
const pageSize = ref(20)            // 每页条数
const keyword = ref('')             // 商品名搜索词，回车或点查询触发重新加载
const loading = ref(false)          // 表格遮罩状态，防止重复点击

// firstImage：从 slider_image 的 JSON 字符串里取第一张图；后端存的是 JSON 数组字符串
function firstImage(row) {
  try {                                              // 老数据可能不是合法 JSON，先容错
    const arr = JSON.parse(row.slider_image || '[]') // 把字符串解析成数组
    return Array.isArray(arr) ? (arr[0] || '') : ''  // 是数组才取第一张，否则返回空串让占位图顶上
  } catch (e) {                                      // 解析失败说明是脏数据
    return ''                                        // 不显示图，避免整张表渲染报错
  }
}

// images：把同一份图片数组交给 el-image 做大图预览，同样做 JSON 容错
function images(row) {
  try {                                              // 与 firstImage 同样的容错理由
    const arr = JSON.parse(row.slider_image || '[]') // 解析图片数组
    return Array.isArray(arr) ? arr : []             // 非数组返回空，预览列表就不会崩
  } catch (e) {                                      // 脏数据兜底
    return []                                        // 返回空数组
  }
}

// load：拉取待审核列表；tab_type=6 是后端约定的「待审核」页签，内部按 status=1 过滤
async function load(targetPage) {
  if (targetPage) page.value = targetPage            // 搜索时回到第 1 页，避免停在第 N 页没结果
  loading.value = true                               // 打开遮罩，防止用户连点
  try {
    const res = await request.post('/admin/goods/index', { // 复用后台现成列表接口，不新建 endpoint
      page: page.value,                              // 当前页码
      limit: pageSize.value,                         // 每页条数
      tab_type: 6,                                   // 6=待审核，后端只返回 status=1 的商品
      type: 1,                                       // 商品类型 1=普通商品，与现有商品页一致
      name: keyword.value,                           // 商品名关键词
      sku: '',                                       // 不按 SKU 筛
      glm: '',                                       // 不按型号筛
      seller_id: '',                                 // 不按商户筛
      cate_id: '',                                   // 不按分类筛
      start_time: '',                                // 不按开始时间筛
      end_time: '',                                  // 不按结束时间筛
      sort: 0                                        // 0=默认按更新时间倒序，最新提交的在最上面
    })
    list.value = pickList(res)                       // 用工具函数从返回结构里取出数组
    total.value = pickTotal(res, list.value.length)  // 取总数，取不到就用当前页条数兜底
  } catch (e) {                                      // 接口异常时清空，避免显示旧数据误导审核
    list.value = []                                  // 清空列表
    total.value = 0                                  // 总数归零
  } finally {                                        // 无论成功失败都要关遮罩
    loading.value = false                            // 关闭遮罩
  }
}

// examine：审核单个商品；type=1 通过并自动上架，type=2 拒绝且必须填理由（理由会回显给商户）
async function examine(row, type) {
  let remark = ''                                    // 审核意见，通过时留空
  if (type === 2) {                                  // 拒绝分支：必须收集理由
    try {                                            // 用 prompt 弹窗收集
      const input = await ElMessageBox.prompt('请输入拒绝原因（会展示给商户）', '审核拒绝', { // 弹出输入框
        confirmButtonText: '确认拒绝',                // 确认按钮文案
        cancelButtonText: '取消',                    // 取消按钮文案
        inputValidator: (v) => (v && v.trim() ? true : '原因不能为空') // 去空格后不能为空
      })
      remark = input.value.trim()                    // 取用户输入并去掉首尾空格
    } catch (e) {                                    // 用户点了取消或关闭
      return                                         // 直接退出，不发请求
    }
  } else {                                           // 通过分支：二次确认防止误点
    try {                                            // 确认弹窗
      await ElMessageBox.confirm(`确定审核通过「${row.name}」？通过后将立即上架。`, '提示', { type: 'warning' }) // 弹确认框
    } catch (e) {                                    // 用户取消
      return                                         // 不发请求
    }
  }
  try {                                              // 统一提交审核结果
    await request.post('/admin/goods/examine', { id: row.id, type, remark }) // 复用后台已有审核接口
    ElMessage.success(type === 1 ? '已通过并上架' : '已拒绝')                // 给出操作反馈
    load()                                           // 刷新列表，审核掉的商品从待审里消失
  } catch (e) {}                                     // 请求封装已弹错误提示，这里不重复处理
}

// openDetail：跳到后台商品编辑页查看完整资料（只看别点保存，避免误改商户商品）
function openDetail(row) {
  router.push('/goods/edit?id=' + row.id)            // 复用已有路由，不重复写详情弹窗
}

onMounted(() => load())                              // 页面挂载后自动拉第一页数据
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.gcell { display: flex; align-items: center; gap: 10px; }
.thumb { width: 46px; height: 46px; flex: none; border-radius: 4px; }
.thumb-ph { width: 46px; height: 46px; flex: none; display: grid; place-items: center; background: #f5f7fa; border-radius: 4px; }
.gname { font-weight: 600; }
.gmeta { color: #909399; font-size: 12px; }
.pager { margin-top: 12px; justify-content: flex-end; }
</style>
