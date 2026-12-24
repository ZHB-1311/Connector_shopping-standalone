<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">热销品牌管理</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="品牌名称" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>

    <!-- 表格：展示 sp_hot_brand 的可编辑字段；logo 有缩略图与预览，状态用标签区分显示/隐藏 -->
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column prop="name" label="品牌名称" min-width="180" show-overflow-tooltip />
      <el-table-column prop="code" label="首字母" width="80" />
      <el-table-column prop="link" label="外链" min-width="180" show-overflow-tooltip />
      <el-table-column label="Logo" width="80">
        <template #default="{ row }">
          <el-image v-if="row.logo" :src="row.logo" style="width:48px;height:28px" fit="contain"
            :preview-src-list="[row.logo]" preview-teleported />
        </template>
      </el-table-column>
      <!-- 工商信息：来自企查查名录（source=11），列表只读展示，编辑弹窗不提交，不会覆盖导入值 -->
      <el-table-column prop="business_performance" label="经营状态" width="90" show-overflow-tooltip />
      <el-table-column prop="legal_representative" label="法定代表人" width="110" show-overflow-tooltip />
      <el-table-column label="省/市/县" min-width="170" show-overflow-tooltip :formatter="areaText" />
      <el-table-column prop="industry" label="所属行业" min-width="140" show-overflow-tooltip />
      <el-table-column prop="type_of_business" label="企业类型" min-width="160" show-overflow-tooltip />
      <el-table-column prop="registered_capital" label="注册资本" width="110" show-overflow-tooltip />
      <el-table-column prop="establishment_date" label="成立日期" width="110" />
      <el-table-column prop="phone" label="更多电话" min-width="130" show-overflow-tooltip />
      <el-table-column prop="email" label="更多邮箱" min-width="220" show-overflow-tooltip />
      <el-table-column prop="unified_social_credit_code" label="统一社会信用代码" width="190" show-overflow-tooltip />
      <el-table-column prop="taxpayer_identification_number" label="纳税人识别号" width="190" show-overflow-tooltip />
      <el-table-column prop="business_registration_number" label="工商注册号" width="150" show-overflow-tooltip />
      <el-table-column prop="registered_address" label="注册地址" min-width="240" show-overflow-tooltip />
      <el-table-column prop="business_scope" label="经营范围" min-width="240" show-overflow-tooltip />
      <el-table-column prop="sort" label="排序" width="80" />
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '显示' : '隐藏' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="update_time" label="更新时间" width="170" />
      <el-table-column label="操作" width="130" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />

    <!-- 弹窗：新增/编辑共用一套表单；首字母留空时后端按名称自动推导 -->
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 热销品牌'" width="560px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="100px" :rules="formRules">
        <el-form-item label="品牌名称" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="首字母" prop="code">
          <el-input v-model="form.code" maxlength="1" placeholder="留空则按品牌名称自动推导" />
        </el-form-item>
        <el-form-item label="品牌链接" prop="link"><el-input v-model="form.link" placeholder="https://" /></el-form-item>
        <el-form-item label="状态" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="显示" :value="1" />
            <el-option label="隐藏" :value="2" />
          </el-select>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="save">保存</el-button>
      </template>
    </el-dialog>
  </el-card>
</template>

<script setup>
// 引入三个图标，分别用于新增、查询、刷新按钮
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
// 复用通用 CRUD composable，列表/分页/弹窗/保存/删除的状态与方法都由它提供
import { useCrudPage } from '@/composables/useCrudPage'

// fields：弹窗要提交的字段清单，key 必须与后端白名单列名严格一致
// 注意：summary/logo/sort 已移出弹窗，编辑时后端会保留原值不被空值覆盖
const fields = [
  // 品牌名必填，前台 A-Z 列表直接展示它
  { key: 'name', label: '品牌名称', type: 'text', required: true },
  // 首字母可手填，留空时后端按品牌名称自动推导，默认给空串便于判断“没填”
  { key: 'code', label: '首字母', type: 'text', default: '' },
  // 外链是前台品牌名的点击目标
  { key: 'link', label: '品牌链接', type: 'text' },
  // 状态 1 显示 2 隐藏，隐藏后前台列表不再出现
  { key: 'status', label: '状态', type: 'select', required: true, default: 1 }
]

// areaText：表格「省/市/县」列用的格式化器，把三个字段拼成一行可读地址
function areaText(row) {
  // 先过滤空值：避免出现「广东省 /  / 罗湖区」这种多余分隔符，也防止 null 被拼成字符串 "null"
  return [row.province, row.city, row.county].filter(Boolean).join(' / ')
// 三段全空时返回空串，单元格显示空白
}

// 从 composable 取出页面需要的状态与方法；四个接口路径对应新建的 HotBrand 控制器
// delMethod=query 表示删除走 GET ?id=，searchKey=name 对应后端读取的 post.name
const {
  // 表格行数据
  list,
  // 表格加载态
  loading,
  // 总条数，供分页组件显示
  total,
  // 当前页码
  page,
  // 每页条数
  pageSize,
  // 顶部搜索框双向绑定的关键字
  keyword,
  // 弹窗开关
  dialogVisible,
  // 是否编辑态，决定弹窗标题和提交接口
  editing,
  // 保存按钮的加载态
  saving,
  // 弹窗表单数据对象
  form,
  // el-form 实例，保存前调用 validate
  formRef,
  // 由 fields.required 自动生成的校验规则
  formRules,
  // 重新拉取当前页
  load,
  // 回到第一页并拉取
  reload,
  // 打开弹窗：传行数据为编辑，不传为新增
  openForm,
  // 提交表单，内部自动选择新增或编辑接口
  save,
  // 删除一行，内部先弹确认框
  remove
} = useCrudPage({
  // 列表接口：POST，body 带 page/limit/name
  listUrl: '/admin/hotBrand/index',
  // 新增接口：POST
  addUrl: '/admin/hotBrand/add',
  // 编辑接口：POST
  editUrl: '/admin/hotBrand/edit',
  // 删除接口：GET ?id=
  delUrl: '/admin/hotBrand/del',
  // 删除方式：查询参数传 id
  delMethod: 'query',
  // 搜索关键字的字段名
  searchKey: 'name',
  // 提交字段清单
  formFields: fields
})
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
