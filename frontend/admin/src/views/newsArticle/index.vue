<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">新闻文章</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openNewsForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="标题" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <!-- 表格外包一层：原生 drag 事件委托在这里统一处理，不用给每个列绑事件 -->
    <div @dragover.prevent @drop="onTableDrop">
      <el-table ref="tableRef" v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)"
        :row-class-name="rowClassName" @dragstart="onRowDragStart" @dragend="dragId = -1">
        <!-- 拖动手柄列：⠿ 仅作可拖动的视觉提示，实际整行都可拖 -->
        <el-table-column width="52" align="center" label="排序">
          <template #default>
            <span class="drag-handle" title="按住行内任意位置拖动排序">⠿</span>
          </template>
        </el-table-column>
        <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="img" label="封面" width="80">
        <template #default="{ row }">
          <el-image v-if="row.img" :src="row.img" style="width:48px;height:32px" fit="cover" :preview-src-list="[row.img]" preview-teleported />
        </template>
      </el-table-column>
      <el-table-column prop="title" label="标题" min-width="240" show-overflow-tooltip>
        <template #default="{ row }">
          <a class="title-link" :href="`/article/${row.id}`" target="_blank" rel="noopener" draggable="false">{{ row.title }}</a>
        </template>
      </el-table-column>
      <el-table-column prop="views" label="浏览" width="90" />
      <el-table-column prop="pos" label="置顶" width="100">
        <template #default="{ row }">
          <el-tag v-if="row.pos === 1" type="danger" effect="dark">已置顶</el-tag>
          <span v-else style="color:#909399">-</span>
        </template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="row.status === 0 ? 'success' : 'info'">{{ row.status === 0 ? '已发布' : '已隐藏' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <el-table-column label="操作" width="220" fixed="right">
        <template #default="{ row }">
          <el-button link type="warning" @click="toggleTop(row)">{{ row.pos === 1 ? '取消置顶' : '置顶' }}</el-button>
          <el-button link type="primary" @click="openNewsForm(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
      </el-table>
    </div>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />
    <!-- 内容编辑弹窗：加宽到 1100px 并上移，给正文富文本留出接近 135 编辑器的可视面积 -->
    <el-dialog v-model="dialogVisible" class="news-dialog" :title="(editing ? '编辑' : '新增') + ' · 新闻文章'" width="1100px" top="5vh" destroy-on-close :close-on-click-modal="false">
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="标题" prop="title"><el-input v-model="form.title" /></el-form-item>
        <!-- 封面图：复用单文件上传组件，运营选图即可，不再手填 URL；存的仍是同一份 URL 字符串 -->
        <el-form-item label="封面图" prop="img">
          <FileUploader v-model="form.img" accept="image/*" tip="上传封面图" />
        </el-form-item>
        <el-form-item label="描述" prop="desc"><el-input v-model="form.desc" type="textarea" :rows="2" /></el-form-item>
        <!-- 正文：复用公告页的 RichEditor（工具栏 + 500px 大编辑区 + HTML 源码切换） -->
        <el-form-item label="内容" prop="content">
          <RichEditor v-model="form.content" :height="500" :image="true" />
          <p class="editor-hint">支持标题、加粗、列表、对齐、链接与插图；点「&lt;/&gt;」可切换 HTML 源码。</p>
        </el-form-item>
        <el-form-item label="标签" prop="tag"><el-input v-model="form.tag" placeholder="多个用逗号分隔" /></el-form-item>
        <el-form-item label="SEO标题" prop="seo_title"><el-input v-model="form.seo_title" /></el-form-item>
        <el-form-item label="SEO描述" prop="seo_desc"><el-input v-model="form.seo_desc" /></el-form-item>
        <el-form-item label="SEO关键词" prop="seo_keywords"><el-input v-model="form.seo_keywords" /></el-form-item>
        <el-form-item label="推荐位" prop="pos">
          <el-select v-model="form.pos" style="width:100%">
            <el-option label="普通" :value="0" />
            <el-option label="推荐" :value="1" />
          </el-select>
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="发布（前台可见）" :value="0" />
            <el-option label="隐藏（前台不显示）" :value="1" />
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
// 导入 vue 的 ref / watch / nextTick：拖动状态、列表渲染后给行加可拖属性
import { ref, watch, nextTick } from 'vue'
// 导入请求工具：置顶与排序是两个独立接口，不在通用增删改壳里
import request from '@/utils/request'
// 导入消息提示：保存结果给运营反馈
import { ElMessage } from 'element-plus'
// 导入图标：新增、查询、刷新三个按钮用
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
// 导入通用增删改壳：列表/分页/弹窗/保存/删除都由它提供，本页只固定分类
import { useCrudPage } from '@/composables/useCrudPage'
// 导入现成的轻量富文本编辑器：公告页已在用，v-model 直接收发 HTML 字符串，避免重复造轮子
import RichEditor from '@/components/RichEditor.vue'
// 导入通用单文件上传组件：v-model 绑定 URL 字符串，与 form.img 的存量格式一致
import FileUploader from '@/components/FileUploader.vue'

// 固定新闻分类为 2（行业新闻）：前台 /article 的新闻就是这个分类，写死避免选错
const NEWS_CATE_ID = 2
// dragId：当前正被拖动的文章 id，-1 表示没有拖动
const dragId = ref(-1)
// tableRef：拿到 el-table 实例，列表渲染后给每一行 tr 加上原生 draggable
const tableRef = ref(null)

// 提交字段清单：与后端 /admin/article/add|edit 接收参数一一对应
const fields = [
  // 标题：必填，对应 sp_article.title
  { key: 'title', label: '标题', type: 'text', required: true },
  // 分类：必填但不在弹窗显示，默认行业新闻，保存时由 openNewsForm 再强制一次
  { key: 'cate_id', label: '分类', type: 'number', required: true, default: NEWS_CATE_ID },
  // 封面：必填，对应 sp_article.img
  { key: 'img', label: '封面图', type: 'text', required: true, default: '' },
  // 描述：必填，对应 sp_article.desc
  { key: 'desc', label: '描述', type: 'text', required: true, default: '' },
  // 正文：必填，后端 ArticleValidate 只强校验 title 与 content
  { key: 'content', label: '内容', type: 'text', required: true, default: '' },
  // 标签：选填，默认空串；数据库该列 NOT NULL，空串可以正常入库
  { key: 'tag', label: '标签', type: 'text', required: false, default: '' },
  // SEO 标题：选填，默认空串避免后端缺参
  { key: 'seo_title', label: 'SEO标题', type: 'text', required: false, default: '' },
  // SEO 描述：选填，默认空串避免后端缺参
  { key: 'seo_desc', label: 'SEO描述', type: 'text', required: false, default: '' },
  // SEO 关键词：选填，默认空串避免后端缺参
  { key: 'seo_keywords', label: 'SEO关键词', type: 'text', required: false, default: '' },
  // 推荐位：默认普通 0，1 为置顶推荐
  { key: 'pos', label: '推荐位', type: 'number', required: true, default: 0 },
  // 状态：前台列表只查 status=0，所以默认「发布」而不是旧后台页的 1
  { key: 'status', label: '状态', type: 'number', required: true, default: 0 }
]

// 解构通用壳：表格、分页、搜索框、弹窗与保存/删除方法全部来自它
const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  // 列表仍走文章接口，query 带 cate_id=2，后端 ArticleService::getList 已支持过滤
  listUrl: '/admin/article/index?cate_id=2',
  // 新增复用原文章接口，不需要写新后端
  addUrl: '/admin/article/add',
  // 编辑复用原文章接口
  editUrl: '/admin/article/edit',
  // 删除复用原文章接口
  delUrl: '/admin/article/del',
  // 走 GET ?id=...，对齐 useCrudPage 的 query 删除模式
  delMethod: 'query',
  // 顶部搜索框的关键字送到后端 title 参数做模糊匹配
  searchKey: 'title',
  // 把字段清单交给通用壳生成校验规则与提交数据
  formFields: fields
})

// openNewsForm：点新增/编辑时打开弹窗，并保证分类只能是行业新闻
function openNewsForm(row) {
  // 先调用通用壳填表单初值并打开弹窗
  openForm(row)
  // 再把分类覆盖为 2，即使旧数据里 cate_id 异常也不会被改回其它分类
  form.cate_id = NEWS_CATE_ID
}

// rowClassName：给每行加带文章 id 的 class，drop 事件靠它识别落在哪一行
function rowClassName({ row }) {
  // 返回形如 article-row-152 的 class 名
  return `article-row-${row.id}`
}

// onRowDragStart：整行拖动开始时，从事件所在行解析出文章 id 并记下
function onRowDragStart(e) {
  // 从事件目标向上找到表格行
  const tr = e.target.closest('tr')
  // 从行的 class 里解析文章 id，和 rowClassName 约定一致
  const m = tr?.className.match(/article-row-(\d+)/)
  // 解析不到就放弃，避免误拖表头
  if (!m) {
    // 阻止默认拖动，防止浏览器拖文字造成选中高亮
    e.preventDefault()
    // 直接退出
    return
  }
  // 记下源文章 id
  dragId.value = Number(m[1])
  // 告诉浏览器这是移动操作，不是复制
  e.dataTransfer.effectAllowed = 'move'
  // 兼容部分浏览器：不设置 data 就不会触发 drag
  e.dataTransfer.setData('text/plain', m[1])
}

// 监听列表变化：每次列表重新渲染后给每一行加上原生 draggable，实现整行可拖
watch(list, async () => {
  // 等 DOM 渲染完成再操作，否则拿到的还是旧行
  await nextTick()
  // 从表格实例里取出所有数据行
  const rows = tableRef.value?.$el?.querySelectorAll('.el-table__body-wrapper tbody tr') || []
  // 逐行设置可拖动；row 上有 rowClassName 加的 article-row-{id}，dragstart 会委托到表格上
  rows.forEach((tr) => { tr.draggable = true })
})

// onTableDrop：松手时找到目标行，把源文章移到该位置并保存新顺序
async function onTableDrop(e) {
  // 没在拖动就什么都不做
  if (dragId.value < 0) return
  // 从事件目标向上找到表格行
  const tr = e.target.closest('tr')
  // 没找到行就直接退出
  if (!tr) return
  // 从行的 class 里解析出目标文章 id
  const m = tr.className.match(/article-row-(\d+)/)
  // 解析失败就退出
  if (!m) return
  // 转成数字
  const targetId = Number(m[1])
  // 源和目标相同就忽略
  if (targetId === dragId.value) return
  // 复制当前页列表，避免直接改原数组
  const next = list.value.slice()
  // 找源下标
  const fromIdx = next.findIndex((r) => r.id === dragId.value)
  // 找目标下标
  const toIdx = next.findIndex((r) => r.id === targetId)
  // 两边都要找到才继续
  if (fromIdx < 0 || toIdx < 0) return
  // 先取出源元素
  const [moved] = next.splice(fromIdx, 1)
  // 再插到目标位置
  next.splice(toIdx, 0, moved)
  // 乐观更新界面
  list.value = next
  // 清空拖动状态
  dragId.value = -1
  // 保存新顺序
  await saveSort(next)
}

// saveSort：把当前页 id 顺序发给后端重排，失败就重拉真实顺序
async function saveSort(rows) {
  // 只把 id 按顺序取出来
  const ids = rows.map((r) => r.id)
  try {
    // 带上页码和每页条数，后端据此算出本页在全局的位置
    await request.post('/admin/article/saveSort', {
      // 文章 id 顺序数组
      ids,
      // 固定行业新闻分类
      cate_id: NEWS_CATE_ID,
      // 当前页码
      page: page.value,
      // 每页条数
      limit: pageSize.value
    })
    // 成功提示
    ElMessage.success('排序已保存')
  } catch (e) {
    // 失败回滚：重新拉取真实顺序
    load()
  }
}

// toggleTop：切换置顶状态，成功后重拉列表让顺序立即反映变化
async function toggleTop(row) {
  // 算出目标状态：当前是 1 就改回 0，否则设为 1
  const next = row.pos === 1 ? 0 : 1
  try {
    // 调后端置顶接口
    await request.post('/admin/article/top', { id: row.id, pos: next })
    // 成功提示
    ElMessage.success(next ? '已置顶' : '已取消置顶')
    // 重拉列表，置顶文章排到最前
    load()
  } catch (e) {
    // 失败由请求拦截器提示，这里不重复弹窗
  }
}
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
/* 弹窗本体限高：内容区再大也不顶出屏幕，超出部分在弹窗内滚动 */
.news-dialog :deep(.el-dialog__body) { padding-top: 8px; max-height: calc(100vh - 190px); overflow-y: auto; }
/* 编辑器下方提示：与业务字段说明同色，不抢正文注意力 */
.editor-hint { margin: 6px 0 2px; color: #909399; font-size: 12.5px; line-height: 1.5; }
/* 标题列链接：蓝色、无下划线，未访问与已访问同色，避免点过之后变紫影响阅读 */
.title-link { color: #409eff; text-decoration: none; }
/* 悬停加下划线，明确告诉运营这一列可以点击 */
.title-link:hover { text-decoration: underline; }
/* 拖动手柄：灰色小图标，鼠标显示可抓取 */
.drag-handle { display: inline-block; cursor: grab; color: #909399; font-size: 16px; line-height: 1; }
/* 拖动中的手柄：光标变成抓取中 */
.drag-handle:active { cursor: grabbing; }
</style>
