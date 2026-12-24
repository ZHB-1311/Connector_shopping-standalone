<template>
  <div class="m-page goods-form-page">
    <div class="form-head">
      <h2>{{ mode === 'edit' ? '编辑商品' : '添加商品' }}</h2>
      <div class="form-head__ops">
        <el-button @click="goBack">返回</el-button>
        <el-button type="primary" :loading="saving" @click="submit">保存</el-button>
      </div>
    </div>

    <div class="m-panel">
    <el-form ref="formRef" v-loading="loading" :model="form" label-width="110px" :rules="rules">
      <!-- 单列平铺：字段顺序与旧后台商品编辑页一致（图片/附件区沿用新方案） -->
      <div ref="bodyRef" class="ed-body">
        <el-form-item label="商品名称" prop="name"><el-input v-model="form.name" style="width:500px" /></el-form-item>
        <el-form-item label="产品料号" prop="sku"><el-input v-model="form.sku" style="width:500px" /></el-form-item>
        <el-form-item label="商品分类" prop="cate_path">
          <el-cascader v-model="form.cate_path" :options="base.cate" :props="cascaderProps"
            style="width:700px" clearable />
        </el-form-item>
        <el-form-item label="所属供应商">
          <span class="ro-text">{{ sellerName }}</span>
        </el-form-item>
        <el-form-item label="品牌属地">
          <el-select v-model="form.shudi" style="width:300px">
            <el-option label="进口品牌" :value="1" />
            <el-option label="国产品牌" :value="2" />
            <el-option label="台产品牌" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="盖楼码"><el-input v-model="form.glm" style="width:300px" /></el-form-item>
        <el-form-item label="替代料号" prop="rsku">
          <el-input v-model="form.rsku" type="textarea" :rows="6" style="width:300px"
            placeholder="请输入替代料号" />
          <div class="ed-tip">多个替代料号回车换行，一行一个产品</div>
        </el-form-item>
        <el-form-item label="产品原料号"><el-input v-model="form.osku" style="width:500px" /></el-form-item>

        <!-- 多PIN位管理 -->
        <el-form-item label="多PIN位管理">
          <div style="width:100%">
            <el-button icon="Plus" @click="addPin">添加PIN</el-button>
            <el-button type="danger" @click="addPins">批量生成PIN</el-button>
            <div v-if="form.pin.length" class="pin-list">
              <div class="pin-copy" @click="copyPin">复制到其他PIN位</div>
              <div class="pin-grid">
                <div v-for="(p, pi) in form.pin" :key="pi" class="pin-item">
                  <div class="pin-head">
                    <el-input v-model="p.name" size="small" placeholder="Pin位名称" />
                    <span class="pin-del" @click="delPin(pi)">删除</span>
                  </div>
                  <el-input v-model="p.no" size="small" placeholder="Pin位料号" />
                  <div v-for="(t, ti) in p.attr" :key="ti" class="pin-tier">
                    <el-input v-model="t.num" size="small" placeholder="数量" />
                    <el-input v-model="t.price" size="small" placeholder="价格" />
                  </div>
                </div>
              </div>
            </div>
          </div>
        </el-form-item>

        <!-- 价格 -->
        <el-form-item label="批量价格">
          <div style="width:100%">
            <el-table :data="form.listprice" style="width:100%">
              <el-table-column label="数量" width="180">
                <template #default="{ row }">
                  <el-input v-model="row.num" placeholder="请输入数量" />
                </template>
              </el-table-column>
              <el-table-column label="价格" width="180">
                <template #default="{ row }">
                  <el-input v-model="row.price" placeholder="请输入价格" />
                </template>
              </el-table-column>
              <el-table-column label="操作">
                <template #default="{ $index }">
                  <el-button link type="danger" size="small" @click="form.listprice.splice($index, 1)">删除</el-button>
                </template>
              </el-table-column>
            </el-table>
            <el-button link type="primary" style="margin-top:6px" @click="addPriceRow">+ 新增一行</el-button>
            <el-button link type="primary" style="margin-top:6px;margin-left:12px" @click="recalcListprice">按售价/最高价重算</el-button>
            <el-tooltip placement="top-start" raw-content :content="LADDER_FORMULA" trigger="hover">
              <span class="ed-help">?</span>
            </el-tooltip>
          </div>
        </el-form-item>
        <el-form-item label="批量价格上浮">
          <el-input-number v-model="form.zhekou" :controls="false" :precision="2" style="width:150px" />
          <el-tooltip placement="top-start" title="价格上浮说明"
            content="输入数值，如输入1.1，则商品批量价格会乘以1.1" trigger="hover">
            <span class="ed-help">?</span>
          </el-tooltip>
        </el-form-item>
        <el-form-item label="今日价格">
          <el-input-number v-model="form.price" :controls="false" :min="0" :precision="2" style="width:300px" />
        </el-form-item>
        <el-form-item label="历史最高价">
          <el-input-number v-model="form.highest_price" :controls="false" :min="0" :precision="2" style="width:300px" />
        </el-form-item>
        <el-form-item label="库存">
          <el-input-number v-model="form.stock" :controls="false" :min="0" style="width:200px" />
        </el-form-item>
        <el-form-item label="生产起订量">
          <el-input-number v-model="form.scmoq" :controls="false" :min="0" style="width:200px" />
        </el-form-item>
        <el-form-item label="最少起订量">
          <el-input-number v-model="form.moq" :controls="false" :min="0" style="width:200px" />
        </el-form-item>
        <el-form-item label="最小包装数量">
          <el-input-number v-model="form.bzs" :controls="false" :min="0" style="width:150px" />
        </el-form-item>
        <el-form-item label="包装单位">
          <el-select v-model="form.bzdw" placeholder="请选择" style="width:150px" clearable>
            <el-option v-for="u in PACK_UNITS" :key="u" :label="u" :value="u" />
          </el-select>
        </el-form-item>
        <el-form-item label="交期"><el-input v-model="form.original_price" style="width:300px" /></el-form-item>
        <el-form-item label="产量"><el-input v-model="form.cost_price" style="width:300px" /></el-form-item>
        <el-form-item label="生产周期"><el-input v-model="form.spu" style="width:300px" /></el-form-item>
        <el-form-item label="重量(kg)">
          <el-input-number v-model="form.weight" :controls="false" :min="0" :precision="6" style="width:200px" />
        </el-form-item>
        <el-form-item label="体积">
          <el-input-number v-model="form.volume" :controls="false" :min="0" :precision="2" style="width:200px" />
        </el-form-item>
        <el-form-item label="材质"><el-input v-model="form.caizhi" style="width:300px" /></el-form-item>
        <el-form-item label="销量">
          <el-input-number v-model="form.sales" :controls="false" :min="0" style="width:200px" />
        </el-form-item>
        <el-form-item label="浏览量">
          <el-input-number v-model="form.views" :controls="false" :min="0" style="width:200px" />
        </el-form-item>

        <!-- 图片/附件（沿用新方案，不按旧后台排布） -->
        <el-divider content-position="left">图片/附件</el-divider>
        <el-form-item label="轮播图"><ImageUploader v-model="form.slider_image" /></el-form-item>
        <el-form-item label="轮播图 ↔ PIN">
          <div class="pin-img-bind">
            <template v-if="form.slider_image.length">
              <div v-for="(img, ii) in form.slider_image" :key="ii" class="pin-img-row">
                <img class="pin-img-thumb" :src="img" :alt="`轮播图${ii + 1}`" />
                <span class="pin-img-name" :title="img">{{ imgName(img) }}</span>
                <el-select
                  :model-value="pinIdxOfImg(img)"
                  size="small"
                  style="width:200px"
                  @change="(v) => bindImg(img, v)"
                >
                  <el-option label="不绑定" :value="-1" />
                  <el-option v-for="(p, pi) in form.pin" :key="pi" :label="pinLabel(p, pi)" :value="pi" />
                </el-select>
              </div>
              <div class="pin-img-bind__tip">
                绑定后买/员工在前台点该 PIN 位，图廊切到这张图；未绑定时前台按「图片文件名 == PIN 料号」兜底。
                <el-link type="primary" :underline="false" @click="autoBindByNo">按料号自动匹配</el-link>
                （把文件名以该 PIN 料号开头的图绑上，如料号 ABC → ABC_img2.jpg）
              </div>
            </template>
            <div v-else class="pin-img-bind__tip">先在上面上传轮播图，再给 PIN 位指定对应图片。</div>
          </div>
        </el-form-item>
        <el-form-item label="3D图集">
          <FileListUploader v-model="form.img3dlist" :accept="ATTACH_ACCEPT" tip="上传图片/工程图（可拖拽排序）" sortable />
        </el-form-item>
        <el-form-item label="2D图"><FileUploader v-model="form.img2d" :accept="ATTACH_ACCEPT" tip="上传文件" /></el-form-item>
        <el-form-item label="3D图"><FileUploader v-model="form.img3d" :accept="ATTACH_ACCEPT" tip="上传文件" /></el-form-item>
        <el-form-item label="完整SGS图"><FileUploader v-model="form.sgsimg" :accept="ATTACH_ACCEPT" tip="上传文件" /></el-form-item>
        <el-form-item label="完整承诺书"><FileUploader v-model="form.comimg" :accept="ATTACH_ACCEPT" tip="上传文件" /></el-form-item>
        <el-form-item label="PDF产品图"><FileUploader v-model="form.ppdf" accept=".pdf" tip="上传PDF" /></el-form-item>
        <el-form-item label="商品视频"><el-input v-model="form.video_src" style="width:500px" /></el-form-item>

        <!-- 规格 -->
        <el-divider content-position="left">规格</el-divider>
        <el-form-item label="选择规格">
          <el-cascader v-model="specPath" :options="specCateOptions" :props="specCascaderProps"
            style="width:500px" clearable placeholder="先一级分类，再子类目"
            :disabled="!pickedCateIds.size" @change="onSpecCateChange" />
          <div class="ed-tip" style="margin-left:10px">
            <template v-if="!pickedCateIds.size">先选上面的「商品分类」，规格只能从已选分类里挑</template>
            <template v-else-if="!specCateOptions.length">已选分类里没有规格模板</template>
            <template v-else>只能选商品分类里已选的分类；大类取一级分类模板，子类取子类目模板</template>
          </div>
        </el-form-item>
        <!-- 大类/子类规格名 → 规格值 复选框矩阵：勾选即商品的「已选规格值」 -->
        <el-form-item v-for="grp in specGroups" :key="grp.key" label="">
          <div style="width:100%">
            <div v-if="grp.key === 'main'" class="ed-tip" style="margin-bottom:4px">
              「包装/方式」不在这里勾，它取上面的「包装单位」，分类页筛选也按它算
            </div>
            <el-table :data="grp.items" size="small" border style="width:100%">
              <el-table-column :label="grp.name + '规格名'" width="200" label-class-name="spec-grp-label">
                <template #default="{ row }">
                  <div class="spec-title" :class="{ 'is-sub': grp.key === 'sub' }">{{ row.title }}</div>
                </template>
              </el-table-column>
              <el-table-column :label="grp.name + '规格值'" label-class-name="spec-grp-label">
                <template #default="{ row }">
                  <el-input v-if="(row.values || []).length > 30" v-model="specFilter[row.id]" size="small"
                    clearable placeholder="过滤规格值" style="width:200px;margin-bottom:6px" />
                  <div class="spec-vals" :class="{ 'is-tall': (row.values || []).length > 30 }">
                    <el-checkbox v-for="v in visibleValues(row)" :key="v.id"
                      :model-value="isPicked(v.id)" @change="(c) => togglePick(v, c, row.title)">{{ v.value }}</el-checkbox>
                    <span v-if="!visibleValues(row).length" class="ed-tip">无匹配</span>
                  </div>
                </template>
              </el-table-column>
            </el-table>
          </div>
        </el-form-item>
        <el-form-item label="已选规格值">
          <div style="width:100%">
            <el-tag v-for="r in visibleSelected" :key="r.id" closable size="small"
              :type="isForeignPick(r.id) ? 'warning' : ''"
              :title="isForeignPick(r.id) ? '不属于当前规格分类，建议点 × 移除' : ''"
              style="margin:0 6px 6px 0" @close="removePick(r.id)">{{ r.name || ('#' + r.id) }}</el-tag>
            <span v-if="!visibleSelected.length" class="ed-tip">未选择</span>
            <div v-if="foreignPicks.length" class="ed-tip" style="color:#e6a23c">
              橙色 {{ foreignPicks.length }} 个不属于当前规格分类（规格分类改过或历史挂错树），建议点 × 移除后再保存
            </div>
            <div v-if="specGroups.length === 0" class="ed-tip">
              当前分类没有规格模板（或模板无规格项），上面的已选值保存时会原样保留。
            </div>
          </div>
        </el-form-item>

        <!-- 详情 -->
        <el-divider content-position="left">商品详情</el-divider>
        <el-form-item label="商品详情">
          <el-input v-model="form.content" type="textarea" :rows="16" placeholder="支持 HTML 内容" />
        </el-form-item>

        <!-- 邮费 -->
        <el-divider content-position="left">邮费设置</el-divider>
        <el-form-item label="邮费设置">
          <el-radio-group v-model="form.freight">
            <el-radio :value="0">包邮</el-radio>
            <el-radio :value="1">自定义</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item v-if="Number(form.freight) === 1" label="邮费">
          <el-input-number v-model="form.postage" :controls="false" :min="0" :precision="2" style="width:200px" />
        </el-form-item>
        <el-form-item label="运费模板">
          <el-select v-model="form.shipping_tpl_id" clearable style="width:320px">
            <el-option v-for="t in base.tpl" :key="t.id" :label="t.name" :value="t.id" />
          </el-select>
        </el-form-item>

        <!-- SEO -->
        <el-divider content-position="left">SEO</el-divider>
        <el-form-item label="seo标题"><el-input v-model="form.seo_title" /></el-form-item>
        <el-form-item label="seo关键词"><el-input v-model="form.seo_keywords" /></el-form-item>
        <el-form-item label="seo描述"><el-input v-model="form.seo_desc" type="textarea" :rows="3" /></el-form-item>

        <!-- 商品参数：由上面的「规格」勾选派生（规格是唯一真源），这里不再手填 -->
        <el-divider content-position="left">商品参数</el-divider>
        <el-form-item label="参数信息">
          <div style="width:100%">
            <el-table v-if="derivedRows.length" :data="derivedRows" size="small" border style="width:720px">
              <el-table-column prop="name" label="参数" width="220" />
              <el-table-column prop="value" label="参数值" />
            </el-table>
            <span v-else style="color:#909399">勾选上方「规格」后，这里会自动生成参数</span>
            <div class="ed-tip">由「规格」勾选派生，只读；品牌、品牌归属地、包装方式由上方对应字段自动生成，无需在参数里填写</div>
          </div>
        </el-form-item>
        <el-form-item v-for="(row, i) in attrRows" :key="i" :label="i === 0 ? '附加参数' : ''">
          <el-input v-model="row.name" placeholder="参数名（规格里没有的）" style="width:220px" />
          <el-input v-model="row.value" placeholder="参数值" style="width:320px;margin-left:8px" />
          <el-button link type="danger" @click="attrRows.splice(i, 1)">删除</el-button>
        </el-form-item>
        <el-form-item label="">
          <el-button link type="primary" @click="attrRows.push({ name: '', value: '' })">+ 添加附加参数</el-button>
          <span style="margin-left:10px;color:#909399">参数信息由「规格」自动生成；只有规格里没有的参数才在这里补（不要填品牌/品牌归属地/包装）</span>
        </el-form-item>

        <!-- 商品推荐 / 标签 / 上架 -->
        <el-form-item label="商品推荐">
          <el-switch v-model="form.is_hot" :active-value="1" :inactive-value="2" active-text="热门" />
          <el-switch v-model="form.is_recommend" :active-value="1" :inactive-value="2" active-text="推荐" style="margin-left:16px" />
          <el-switch v-model="form.is_new" :active-value="1" :inactive-value="2" active-text="新品" style="margin-left:16px" />
          <el-switch v-model="form.is_free" :active-value="1" :inactive-value="0" active-text="免运费" style="margin-left:16px" />
          <el-switch v-model="form.is_discount" :active-value="1" :inactive-value="0" active-text="参与折扣" style="margin-left:16px" />
        </el-form-item>
        <el-form-item label="客户标签">
          <el-select v-model="form.label_id" multiple clearable placeholder="请选择" style="width:500px">
            <el-option v-for="l in base.label" :key="l.value" :label="l.name" :value="l.value" />
          </el-select>
        </el-form-item>
        <el-form-item label="是否上架" prop="is_show">
          <el-radio-group v-model="form.is_show">
            <el-radio :value="1">上架</el-radio>
            <el-radio :value="2">下架</el-radio>
          </el-radio-group>
        </el-form-item>
      </div>
    </el-form>
    </div>

    <div class="form-foot">
      <el-button @click="goBack">取消</el-button>
      <el-button type="primary" :loading="saving" @click="submit">保存</el-button>
    </div>

    <!-- 批量生成PIN -->
    <el-dialog v-model="isAddPins" title="批量生成PIN" width="30%" append-to-body>
      <div class="pin-gen">
        <el-input v-model="pinForm.pnum" placeholder="生成数量" />
        <span class="pin-gen__tip">如 1-9（可选后缀：1-9A）</span>
        <el-input v-model="pinForm.psku" placeholder="生成Sku" />
        <span class="pin-gen__tip">Sku 中 # 会被替换为编号</span>
      </div>
      <template #footer>
        <el-button @click="isAddPins = false">取消</el-button>
        <el-button type="primary" @click="addPinc">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, nextTick, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import request from '@/utils/request'
import { toFormBody } from '@/utils/formBody'
import { useUserStore } from '@/store/user'
import ImageUploader from '@/components/ImageUploader.vue'
import FileUploader from '@/components/FileUploader.vue'
import FileListUploader from '@/components/FileListUploader.vue'

// 「图片/附件」类字段可上传的类型，与后端 app/admin/config/images.php 的 ext ∪ files 白名单保持一致
const ATTACH_ACCEPT = 'image/*,.pdf,.dwg,.dxf,.igs,.iges,.stp,.step,.stl,.obj,.3mf,.x_t,.sldprt,.sldasm,'
  + '.zip,.rar,.7z,.doc,.docx,.xls,.xlsx'

// 包装单位固定选项（对齐旧后台商品编辑页）
const PACK_UNITS = ['编带', '吸塑盘', '袋装', '管装', '盒装', '箱装', '捆', '卷', '本', '--']

// 商户端商品新增/编辑：字段顺序与后台商品编辑页一致（单列），保存走 /merchant/goods/add|edit。
const route = useRoute()
const router = useRouter()
const userStore = useUserStore()
const sellerName = computed(() => userStore.userInfo?.seller_name || userStore.name || '当前商户')

const bodyRef = ref()
const loading = ref(false)
const saving = ref(false)
const mode = ref(route.path.includes('/add') ? 'add' : 'edit')
const goodsId = computed(() => Number(route.query.id || 0))
const formRef = ref()
// brands/attr 接口早就不下发（编辑器不用），别再挂着等它们
const base = reactive({ rule: [], cate: [], label: [], tpl: [], price1: 1, price100: 1, price1000: 1, price10000: 1 })
const ruleDetail = ref(null)
const ruleDetail1 = ref(null)
const attrRows = ref([])
// 商品原有的 attrs：用来拆出「规格项没覆盖到的附加参数」
const rawAttrs = ref([])

const cascaderProps = { value: 'id', label: 'name', children: 'children', multiple: true, checkStrictly: true, emitPath: true }
const tiers = [['10+', 10], ['100+', 100], ['1000+', 1000], ['10000+', 10000]]

// 「批量价格」的运算口径，与后端 app/common.php::dataPrice() 保持一致
const LADDER_FORMULA = [
  '阶梯价格运算公式（改「今日价格」或「历史最高价」后四档自动重算，无需点按钮；也可点「按售价/最高价重算」手动触发）：<br/>',
  '· 历史最高价有值时，优先以它为最高档（10000+），前三档反推：<br/>',
  '&nbsp;&nbsp;基准 = 历史最高价 ÷ 2.2（四舍五入 2 位小数；基准 ≤ 0.5 时保留 3 位）<br/>',
  '&nbsp;&nbsp;10+ = 基准 × 2.5&nbsp;&nbsp;100+ = 基准 × 2.4&nbsp;&nbsp;1000+ = 基准 × 2.3&nbsp;&nbsp;10000+ = 历史最高价<br/>',
  '· 历史最高价为空（0）时，以今日价格为基准：<br/>',
  '&nbsp;&nbsp;10+ = 今日价 × 2.5&nbsp;&nbsp;100+ = × 2.4&nbsp;&nbsp;1000+ = × 2.3&nbsp;&nbsp;10000+ = × 2.2<br/>',
  '（倍率 2.5 / 2.4 / 2.3 / 2.2 来自「设置 - 基础」，可调整）<br/>',
  '（注：手工改过某档价格后，再动「今日价格/历史最高价」会按公式整体覆盖这四档；只想微调某一档时，请在改完价格之后再调）'
].join('')

const form = reactive({
  id: null, type: 1,
  name: '', sub_name: '', sku: '', osku: '', glm: '', spu: '', brand_id: '',
  cate_path: [], unit: 'PCS', shudi: 1,
  price: 0, highest_price: 0, cost_price: '', original_price: '',
  stock: 0, sales: 0, views: 0, moq: 0, scmoq: 0, weight: 0, volume: 0, zhekou: 1,
  bzs: 0, bzdw: '', caizhi: '',
  video_src: '', is_show: 1, seller_id: 0, rsku: '',
  isbrand: 0, isxian: 0,
  slider_image: [], img3dlist: [],
  logoimg: '', epdf: '', ppdf: '', img2d: '', img3d: '', sgsimg: '', comimg: '',
  gid: 0, content: '',
  freight: 0, postage: 0, shipping_tpl_id: '',
  seo_title: '', seo_keywords: '', seo_desc: '',
  is_hot: 2, is_recommend: 2, is_new: 2, is_free: 0, is_discount: 0, label_id: [],
  attr_tpl_id: '',
  listprice: [], pin: []
})

const rules = {
  name: [{ required: true, message: '请输入商品名称', trigger: 'blur' }],
  sku: [{ required: true, message: '请输入料号', trigger: 'blur' }],
  cate_path: [{ required: true, message: '请选择商品分类', trigger: 'change' }],
  is_show: [{ required: true, message: '请选择是否上架', trigger: 'change' }]
}

// 商品已选规格值（[{id: val_id, name: val_name, title: 规格项名}]）：来自编辑接口的 ids，保存时原样作为 rule_ids 提交
const selectedRules = ref([])

// 由顶部字段自动生成的参数项：品牌←所属供应商、品牌归属地←品牌属地、包装方式←包装单位。
// 它们只读展示，不进「附加参数」，也不在「规格」矩阵里勾选。
const AUTO_PARAM_NAMES = ['品牌', '品牌归属地', '品牌属地', '产地', '包装/方式', '包装方式', '包装单位']
const isAutoParamName = (name) => AUTO_PARAM_NAMES.includes(String(name ?? '').trim())

// 参数信息：由「规格」勾选派生（规格项名 -> 选中值，同一项多个值用「、」连接）。
// 规格是唯一真源，参数只是它的投影——不再让运营在另一个区块手填一遍。
const derivedRows = computed(() => {
  const byTitle = new Map()
  for (const r of selectedRules.value) {
    const title = String(r.title || '').trim()
    const value = String(r.name || '').trim()
    if (!title || !value) continue
    // 品牌/品牌属地/产地/包装方式都不在参数里展示（品牌归属地例外：只读表继续显示）
    if (isAutoParamName(title) && title !== '品牌归属地') continue
    if (!byTitle.has(title)) byTitle.set(title, [])
    if (!byTitle.get(title).includes(value)) byTitle.get(title).push(value)
  }
  return [...byTitle].map(([name, vals]) => ({ name, value: vals.join('、') }))
})

// 「附加参数」= 原 attrs 里规格项没覆盖的那些行；被规格覆盖的行交给上面派生展示，
// 保存时也不再写进 attrs，避免同一参数两份数据各说各话（漂移）。
function applyAttrSplit() {
  const names = new Set(derivedRows.value.map((r) => r.name))
  attrRows.value = rawAttrs.value
    .filter((r) => r.name && !names.has(r.name) && !isAutoParamName(r.name))
    .map((r) => ({ ...r }))
}

// 规格矩阵分组：ruleData=主分类模板（旧后台叫「大类」）、ruleData1=子类分类模板（「子类」）
const specGroups = computed(() => {
  const out = []
  // 品牌/品牌归属地/包装方式由顶部字段自动生成（分类页筛选也按它们算），
  // 留在这里只会让人以为勾了有用——保存时会被覆盖
  const keep = (items) => (items || []).filter((it) => !isAutoParamName(it.title))
  const main = keep(ruleDetail.value?.items)
  const sub = keep(ruleDetail1.value?.items)
  if (main.length) out.push({ key: 'main', name: '大类', items: main })
  if (sub.length) out.push({ key: 'sub', name: '子类', items: sub })
  return out
})
// 规格项选项很多时（如品牌项上百个）给每行的值列表加过滤 + 限高滚动
const specFilter = reactive({})

// 当前规格分类（大类/子类模板）里出现的规格值 id：用来识别「不属于当前分类」的历史已选值
// （例如商品分类是按键开关、旧规格值却来自连接器树——规格分类改过或历史挂错树）
const specValIds = computed(() => {
  const s = new Set()
  for (const grp of specGroups.value) {
    for (const it of grp.items || []) for (const v of it.values || []) s.add(Number(v.id))
  }
  return s
})
const isForeignPick = (valId) => specValIds.value.size > 0 && !specValIds.value.has(Number(valId))
// 品牌/品牌归属地/包装方式的已选值由顶部字段自动生成，不当作规格勾选展示成标签，
// 否则会被下面的「不属于当前规格分类」告警误伤（保存时它们仍会随 rule_ids 一起提交）
const visibleSelected = computed(() => selectedRules.value.filter((r) => !isAutoParamName(r.title)))
const foreignPicks = computed(() => visibleSelected.value.filter((r) => isForeignPick(r.id)))

const isPicked = (valId) => selectedRules.value.some((r) => r.id === valId)

function togglePick(opt, checked, title) {
  const id = opt?.id
  if (id === undefined || id === null) return
  if (checked) {
    // title 带上规格项名，「参数信息」才能由规格实时派生出来
    if (!isPicked(id)) selectedRules.value = [...selectedRules.value, { id, name: opt.value ?? '', title: title ?? '' }]
  } else {
    selectedRules.value = selectedRules.value.filter((r) => r.id !== id)
  }
}
function removePick(id) {
  selectedRules.value = selectedRules.value.filter((r) => r.id !== id)
}
function visibleValues(item) {
  const all = item?.values || []
  const kw = String(specFilter[item?.id] || '').trim().toLowerCase()
  if (!kw) return all
  return all.filter((v) => String(v.value ?? '').toLowerCase().includes(kw))
}

function jsonParse(v, fallback) {
  if (Array.isArray(v)) return v
  if (typeof v === 'string' && v) {
    try { const p = JSON.parse(v); return p ?? fallback } catch (e) { return fallback }
  }
  return fallback
}

function parseRsku(v) {
  if (!v) return ''
  return String(v).replace(/^\|/, '').replace(/\|$/, '').split('|').join('\n')
}

// label_id 后端存逗号分隔字符串，表单用数组
function parseLabelIds(v) {
  if (Array.isArray(v)) return v
  if (!v) return []
  return String(v).split(',').filter(Boolean).map((x) => (/^\d+$/.test(x) ? Number(x) : x))
}

// —— 多PIN位管理 ——
const isAddPins = ref(false)
const pinForm = reactive({ pnum: '', psku: '' })
const blankPin = () => ({ name: '', no: '', attr: tiers.map(([num]) => ({ num, price: '' })), img: '' })

function addPin() {
  form.pin.push(blankPin())
}
function addPins() {
  isAddPins.value = true
  pinForm.psku = form.sku
}
function delPin(i) {
  form.pin.splice(i, 1)
}
// 把第一个 PIN 位各档的数量/价格复制到其余 PIN 位
function copyPin() {
  const first = form.pin[0]
  if (!first) return
  form.pin.forEach((p, i) => {
    if (i === 0) return
    p.attr.forEach((t, ti) => {
      t.num = first.attr[ti]?.num ?? t.num
      t.price = first.attr[ti]?.price ?? ''
    })
  })
  ElMessage.success('已复制到其他PIN位')
}
// —— 轮播图 ↔ PIN 绑定 ——
// 图与 PIN 一一对应：绑定存在 pin.img（sp_goods.pin 是 text JSON，加键不需改表）；
// 前台点该 PIN 位时按 pin.img 找缩略图并切换（未绑定时退回「文件名 == PIN 料号」）。
function imgName(u) {
  const seg = String(u || '').split('?')[0].split('/').pop() || ''
  try {
    return decodeURIComponent(seg)
  } catch (e) {
    return seg
  }
}
function sameImg(a, b) {
  return imgName(a).replace(/\.[^/.]+$/, '') === imgName(b).replace(/\.[^/.]+$/, '')
}
function pinLabel(p, i) {
  const name = String(p?.name ?? '').trim() || '(未命名)'
  return p?.no ? `${name} · ${p.no}` : name
}
function pinIdxOfImg(img) {
  return form.pin.findIndex((p) => p.img && sameImg(p.img, img))
}
function bindImg(img, pi) {
  // 一张图只跟一个 PIN 走：换绑时先把指向这张图的旧绑定清掉
  form.pin.forEach((p) => {
    if (p.img && sameImg(p.img, img)) p.img = ''
  })
  if (pi >= 0 && form.pin[pi]) form.pin[pi].img = img
}
/**
 * 图片文件名（去扩展名、去水印后缀）是否属于某个 PIN 料号：
 *   文件名 == 料号             → 命中（老口径）
 *   文件名以「料号 + 下划线」开头 → 命中（运营习惯把料号当文件名前缀，如 料号 ABC → ABC_img2.jpg）
 * 分隔符**只认下划线 `_`**：这样「料号 ABC」不会误配到「ABC-3D」「ABC1_img」这类（那是别的料号）。
 */
function stemUnderNo(stem, no) {
  if (!no || !stem) return false
  if (stem === no) return true
  if (!stem.startsWith(no)) return false
  return stem.charAt(no.length) === '_'
}
function autoBindByNo() {
  let hit = 0
  let missed = 0
  form.slider_image.forEach((img) => {
    const stem = imgName(img).replace(/\.[^/.]+$/, '')
    // 多个料号都能命中时取**最长**的那个（更具体），例如同时存在 ABC 与 ABC_FPC
    let pi = -1
    let bestLen = -1
    form.pin.forEach((p, i) => {
      const no = String(p.no || '').trim()
      if (no && no.length > bestLen && stemUnderNo(stem, no)) {
        pi = i
        bestLen = no.length
      }
    })
    if (pi >= 0) {
      bindImg(img, pi)
      hit++
    } else {
      missed++
    }
  })
  if (hit) {
    ElMessage.success(`按料号匹配：已绑定 ${hit} 张${missed ? `，${missed} 张没找到对应 PIN 位` : ''}`)
  } else {
    ElMessage.warning(form.pin.length ? '没有文件名以某个 PIN 料号开头的图片（如料号 ABC → ABC_img2.jpg）' : '还没有 PIN 位，先添加 PIN 位')
  }
}
// 按「生成数量 1-9（可带后缀）」批量生成 PIN 位；生成Sku 中的 # 用编号替换
// 与旧后台 addPinc 行为一致：名字用未补零编号+后缀，料号按区间最大值的位数补零（<10 补成两位）
function addPinc() {
  const range = String(pinForm.pnum || '').trim()
  const sku = String(pinForm.psku || '').trim()
  if (!range || !sku) { ElMessage.error('PIN码范围和SKU不能为空'); return }
  const parts = range.includes('-') ? range.split('-') : []
  isAddPins.value = false
  if (!parts.length) return
  const start = parseInt(parts[0], 10)
  const end = parseInt(parts[1], 10)
  if (Number.isNaN(start) || Number.isNaN(end)) { ElMessage.error('PIN码范围格式应为 1-9'); return }
  if (end > 99) { ElMessage.error('pin不能大于99个'); return }
  const suffix = parts[2] ? parts[2].trim() : ''
  const width = String(Math.max(start, end)).length
  for (let i = start; i <= end; i++) {
    const pad = String(i).padStart(width, '0')
    const pin = blankPin()
    pin.name = String(i) + suffix
    pin.no = sku.includes('#') ? sku.replace(/#/g, i < 10 ? '0' + i : pad) : sku
    form.pin.push(pin)
  }
}

// —— 价格 ——
const listpriceRule = { num: '', number: 0, price: '' }

function addPriceRow() {
  form.listprice.push(JSON.parse(JSON.stringify(listpriceRule)))
}

async function loadBase() {
  const res = mode.value === 'edit'
    ? await request.get('/merchant/goods/edit', { params: { id: goodsId.value } })
    : await request.get('/merchant/goods/add')
  Object.assign(base, {
    rule: res.rule || [], cate: res.cate || [],
    label: res.label || [], tpl: res.tpl || [],
    price1: res.price1 ?? 1, price100: res.price100 ?? 1,
    price1000: res.price1000 ?? 1, price10000: res.price10000 ?? 1
  })
  return res
}

function fillForm(info) {
  Object.assign(form, {
    id: info.id, type: Number(info.type || 1),
    name: info.name || '', sub_name: info.sub_name || '', sku: info.sku || '',
    osku: info.osku || '', glm: info.glm || '', spu: info.spu || '', brand_id: info.brand_id || '',
    cate_path: [], unit: info.unit || 'PCS', shudi: Number(info.shudi || 1),
    price: Number(info.price || 0), highest_price: Number(info.highest_price || 0),
    // 交期/产量在旧后台分别落在 original_price/cost_price（可能是文本），这里原样保留
    cost_price: info.cost_price ?? '', original_price: info.original_price ?? '',
    stock: Number(info.stock || 0), sales: Number(info.sales || 0), views: Number(info.views || 0),
    moq: Number(info.moq || 0), scmoq: Number(info.scmoq || 0),
    weight: Number(info.weight || 0), volume: Number(info.volume || 0), zhekou: Number(info.zhekou || 1),
    bzs: Number(info.bzs || 0), bzdw: info.bzdw || '', caizhi: info.caizhi || '',
    video_src: info.video_src || '', is_show: Number(info.is_show || 2), seller_id: Number(info.seller_id || 0),
    rsku: parseRsku(info.rsku),
    isbrand: Number(info.isbrand || 0), isxian: Number(info.isxian || 0),
    slider_image: jsonParse(info.slider_image, []), img3dlist: jsonParse(info.img3dlist, []),
    // logoimg（用户端展示图）与 epdf（水印资料 PDF）均由后端自动生成，此处仅原样回传以免历史值被清空；
    // 资料 PDF 只保留可编辑的「PDF产品图」(ppdf) 一栏，epdf 由后端取 ppdf 合成水印
    logoimg: info.logoimg || '', epdf: info.epdf || '', ppdf: info.ppdf || '',
    img2d: info.img2d || '', img3d: info.img3d || '', sgsimg: info.sgsimg || '', comimg: info.comimg || '',
    gid: Number(info.gid || 0), content: '',
    freight: Number(info.freight || 0), postage: Number(info.postage || 0),
    shipping_tpl_id: info.shipping_tpl_id || '',
    seo_title: info.seo_title || '', seo_keywords: info.seo_keywords || '', seo_desc: info.seo_desc || '',
    is_hot: Number(info.is_hot ?? 2), is_recommend: Number(info.is_recommend ?? 2),
    is_new: Number(info.is_new ?? 2), is_free: Number(info.is_free || 0),
    is_discount: Number(info.is_discount || 0), label_id: parseLabelIds(info.user_label ?? info.label_id),
    attr_tpl_id: '',
    listprice: jsonParse(info.listprice, []),
    pin: jsonParse(info.pin, [])
  })
  // 替换料号（旧后台）与用户标签都为逗号分隔，取其一
  if (!form.label_id.length) form.label_id = parseLabelIds(info.label_id)
  if (!form.listprice.length) form.listprice = defaultListprice()
  form.pin = form.pin.map((p) => ({
    name: p.name ?? '', no: p.no ?? '',
    attr: tiers.map(([num], i) => ({ num: (p.attr || [])[i]?.num ?? num, price: String((p.attr || [])[i]?.price ?? '') })),
    img: p.img ?? ''
  }))
}

function defaultListprice() {
  return tiers.map(([num, number]) => ({ num, number, price: '0' }))
}

async function open() {
  loading.value = true
  suppressCateWatch = true
  suppressLadderWatch = true
  mode.value = route.path.includes('/add') ? 'add' : 'edit'
  selectedRules.value = []
  attrRows.value = []
  rawAttrs.value = []
  ruleDetail.value = null
  ruleDetail1.value = null
  specPath.value = []
  try {
    const res = await loadBase()
    if (mode.value === 'edit') {
      const info = res.info || {}
      fillForm(info)
      form.cate_path = res.goods_cate || []
      form.content = res.content?.content || ''
      rawAttrs.value = (res.attrData || []).map((r) => ({ name: r.name, value: r.value }))
      selectedRules.value = (res.ids || []).map((r) => ({ id: r.id, name: r.name, title: r.title || '' }))
      // 规格模板由「商品分类」派生（商品上的 gid 可能挂错树，如分类是按键开关却挂着连接器模板）；
      // 该分类没有模板时回退接口给的 ruleData/ruleData1，且不改写 gid
      specPath.value = initSpecPath()
      await loadSpecTpls(res)
    } else {
      fillForm({ is_show: 1, unit: 'PCS', shudi: 1 })
      form.gid = 0
    }
  } catch (e) { /* ignore */ } finally {
    loading.value = false
    suppressCateWatch = false
    suppressLadderWatch = false
    nextTick(() => { if (bodyRef.value) bodyRef.value.scrollTop = 0 })
  }
}

// 商品分类变化：重算可选规格范围；当前规格选择已不在分类里就按新分类重设
watch(() => (form.cate_path || []).map((p) => (p || []).join('/')).join('|'), async () => {
  if (suppressCateWatch) return
  if (!specPathValid()) {
    specPath.value = initSpecPath()
    await loadSpecTpls()
  }
})

// 规格可选范围：由「商品分类」决定，先一级分类、子类目挂在一级下（级联选择）
// —— 商品分类选了 按键开关 + 按键开关/轻触开关，规格里就只能选这两个，不再是全站模板的扁平列表
const specPath = ref([])
const specCascaderProps = { value: 'id', label: 'name', children: 'children', checkStrictly: true, emitPath: true }
// 打开弹窗回填表单时抑制「商品分类变化」的 watch，避免重复装载规格模板
let suppressCateWatch = false
// 回填表单时抑制「批量价格自动重算」，避免打开弹窗就把库里存着的阶梯覆盖掉
let suppressLadderWatch = false

// 商品分类里已选的分类 id（商品分类值是路径数组，路径上的节点都算已选）
const pickedCateIds = computed(() => {
  const s = new Set()
  for (const p of form.cate_path || []) for (const id of p || []) s.add(Number(id))
  return s
})

// cid（类目 id）→ 规格模板 id：接口的 rule 是全量模板，带 cid；当前 1:1（227 模板 / 227 个 cid）
const tplByCid = computed(() => {
  const m = new Map()
  for (const r of base.rule || []) {
    const cid = Number(r.cid ?? 0)
    if (cid) m.set(cid, Number(r.id))
  }
  return m
})

// 分类树裁剪到本商品已选的分类；没有规格模板的分类置灰（不可能挡住下级：无模板的父分类其子分类也无模板）
const specCateOptions = computed(() => pruneCate(base.cate, pickedCateIds.value))

function pruneCate(nodes, picked) {
  const out = []
  for (const n of nodes || []) {
    const kids = pruneCate(n.children, picked)
    const self = picked.has(Number(n.id))
    if (!self && !kids.length) continue
    const node = { id: n.id, name: n.name }
    if (kids.length) node.children = kids
    if (!self || !tplByCid.value.has(Number(n.id))) node.disabled = true
    out.push(node)
  }
  return out
}

// 打开编辑时：从商品分类派生要用的规格路径（取最深的一条，且尽量落在有模板的节点上）
function initSpecPath() {
  const paths = (form.cate_path || []).filter((p) => Array.isArray(p) && p.length).map((p) => p.map(Number))
  if (!paths.length) return []
  const tpl = tplByCid.value
  let best = null
  for (const p of paths) {
    let cand = p
    for (let i = p.length; i > 0; i--) {
      if (tpl.has(p[i - 1])) { cand = p.slice(0, i); break }
    }
    if (!best || cand.length > best.length) best = cand
  }
  return best
}

function specPathValid() {
  const p = specPath.value || []
  return p.length > 0 && p.every((id) => pickedCateIds.value.has(Number(id)))
}

async function fetchRuleTpl(tplId) {
  if (!tplId) return null
  try {
    const res = await request.get('/merchant/goodsRule/tpl', { params: { id: tplId } })
    return res && res.items ? res : null
  } catch (e) { return null }
}

// 按当前规格路径装载模板：大类 = 一级分类模板、子类 = 子类目模板；form.gid 仍是大类模板 id（后端契约不变）
async function loadSpecTpls(fallback) {
  const p = specPath.value || []
  const mainTpl = p.length ? tplByCid.value.get(Number(p[0])) : 0
  const subTpl = p.length > 1 ? tplByCid.value.get(Number(p[p.length - 1])) : 0
  ruleDetail.value = null
  ruleDetail1.value = null
  if (mainTpl) {
    form.gid = mainTpl
    ruleDetail.value = await fetchRuleTpl(mainTpl)
    if (subTpl && subTpl !== mainTpl) ruleDetail1.value = await fetchRuleTpl(subTpl)
  } else if (fallback) {
    // 该分类没有规格模板：沿用接口给的模板，且不改写 gid，避免把历史 gid 清成 0
    ruleDetail.value = fallback.ruleData?.items ? fallback.ruleData : null
    ruleDetail1.value = fallback.ruleData1?.items ? fallback.ruleData1 : null
  }
  applyAttrSplit()
}

function onSpecCateChange() {
  // 换规格分类时不清空已选规格值（旧分类的值仍以标签显示、可手动移除），只换模板
  loadSpecTpls()
}

function ladder() {
  const p = Number(form.price) || 0
  const h = Number(form.highest_price) || 0
  if (h > 0) {
    const bp = Math.round((h / 2.2) * 100) / 100
    const e = bp > 0.5 ? 2 : 3
    const mult = [2.5, 2.4, 2.3]
    return tiers.map(([num, n], i) => ({
      num, number: n,
      price: i === 3 ? String(h) : String(Number((bp * mult[i]).toFixed(e)))
    }))
  }
  const mult = [base.price1, base.price100, base.price1000, base.price10000]
  return tiers.map(([num, n], i) => ({ num, number: n, price: String(Number((p * (mult[i] ?? 1)).toFixed(3))) }))
}

function recalcListprice() {
  form.listprice = ladder()
}

// 今日价格 / 历史最高价 一改，批量价格立即跟着重算（不用再点「按售价/最高价重算」）
// 同步 watch：回填时用 suppressLadderWatch 挡住，人工改动才触发
watch(() => [form.price, form.highest_price], () => {
  if (suppressLadderWatch) return
  recalcListprice()
}, { flush: 'sync' })

async function submit() {
  try { await formRef.value.validate() } catch (e) { return }
  const autoName = attrRows.value.map((r) => String(r.name || '').trim()).find((n) => n && isAutoParamName(n))
  if (autoName) {
    ElMessage.error(`「${autoName}」由上方字段自动生成（品牌←所属供应商、品牌归属地←品牌属地、包装方式←包装单位），请从附加参数中删除后再保存`)
    return
  }
  saving.value = true
  try {
    const payload = {
      type: form.type,
      name: form.name, sub_name: form.sub_name, sku: form.sku, osku: form.osku, glm: form.glm, spu: form.spu,
      brand_id: form.brand_id || 0,
      cate_id: form.cate_path,
      unit: form.unit, shudi: form.shudi,
      price: form.price, highest_price: form.highest_price,
      cost_price: form.cost_price, original_price: form.original_price,
      stock: form.stock, sales: form.sales, views: form.views, moq: form.moq, scmoq: form.scmoq,
      weight: form.weight, volume: form.volume, zhekou: form.zhekou,
      bzs: form.bzs, bzdw: form.bzdw, caizhi: form.caizhi,
      video_src: form.video_src, is_show: form.is_show, seller_id: form.seller_id,
      rsku: form.rsku,
      isbrand: form.isbrand, isxian: form.isxian,
      slider_image: form.slider_image, img3dlist: form.img3dlist,
      // epdf 仍随表单回传：ppdf 有值时后端会用 ppdf 重新合成 epdf（水印）覆盖它；
      // ppdf 为空时回传的 epdf 会被后端双字段对齐回填到 ppdf，避免历史资料被清空
      logoimg: form.logoimg, epdf: form.epdf, ppdf: form.ppdf,
      img2d: form.img2d, img3d: form.img3d, sgsimg: form.sgsimg, comimg: form.comimg,
      gid: form.gid || 0,
      rule_ids: selectedRules.value.length ? selectedRules.value : [{ id: '', name: '' }],
      content: form.content,
      freight: form.freight, postage: form.postage, shipping_tpl_id: form.shipping_tpl_id || 0,
      seo_title: form.seo_title, seo_keywords: form.seo_keywords, seo_desc: form.seo_desc,
      is_hot: form.is_hot, is_recommend: form.is_recommend, is_new: form.is_new,
      is_free: form.is_free, is_discount: form.is_discount,
      // 后端把 label_id 写进 user_label（逗号分隔字符串），这里与旧后台一致提交逗号串
      label_id: Array.isArray(form.label_id) ? form.label_id.join(',') : form.label_id,
      attr_tpl_id: form.attr_tpl_id || '',
      attr_item: attrRows.value.map((r) => r.name),
      attr_value: attrRows.value.map((r) => r.value),
      listprice: form.listprice,
      pin: form.pin
    }
    const url = mode.value === 'edit' ? '/merchant/goods/edit' : '/merchant/goods/add'
    if (mode.value === 'edit') payload.id = form.id
    await request.post(url, toFormBody(payload))
    ElMessage.success(mode.value === 'edit' ? '保存成功' : '新增成功')
    router.push('/goods/index')
  } catch (e) { /* 拦截器已提示 */ } finally {
    saving.value = false
  }
}

function goBack() { router.push('/goods/index') }

onMounted(open)
</script>

<style scoped>
.goods-form-page { padding-bottom: 70px; }
.form-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.form-head h2 { margin: 0; font-size: 16px; font-weight: 600; color: #303133; }
.form-head__ops { display: flex; gap: 8px; }
.form-foot {
  position: fixed; left: 200px; right: 0; bottom: 0; z-index: 20;
  display: flex; justify-content: center; gap: 10px; padding: 10px;
  background: #fff; border-top: 1px solid var(--m-border);
}
.ro-text { color: #606266; }
/* 单列滚动容器（字段顺序对齐旧后台） */
.ed-body { position: relative; padding-right: 10px; }
.ed-tip { color: #909399; font-size: 12px; line-height: 1.5; margin-top: 4px; }
/* 规格值复选框区：选项多时限高可滚动 */
.spec-vals { display: flex; flex-wrap: wrap; gap: 4px 14px; align-items: center; }
.spec-vals.is-tall { max-height: 132px; overflow-y: auto; }
/* 「规格名」列高亮：一眼看出这一行是哪个规格项（大类蓝、子类橙，与表头呼应） */
.spec-title { display: inline-block; max-width: 100%; padding: 3px 8px; border-radius: 4px;
  font-size: 13px; font-weight: 600; line-height: 1.4; word-break: break-all;
  color: var(--el-color-primary); background: var(--el-color-primary-light-9);
  border-left: 3px solid var(--el-color-primary); }
.spec-title.is-sub { color: #b88230; background: #fdf6ec; border-left-color: #e6a23c; }
:deep(.spec-grp-label) { font-weight: 700; }
.ed-help { display: inline-block; width: 16px; height: 16px; margin-left: 8px; border-radius: 50%;
  border: 1px solid #c0c4cc; color: #909399; font-size: 12px; line-height: 14px; text-align: center; cursor: help; }

/* 轮播图 ↔ PIN 绑定：一行一张图，右侧选它对应的 PIN 位 */
.pin-img-bind { width: 100%; max-width: 620px; }
.pin-img-row { display: flex; align-items: center; gap: 8px; padding: 3px 0; }
.pin-img-thumb { flex: none; width: 40px; height: 40px; object-fit: contain; border: 1px solid #ebeef5;
  border-radius: 4px; background: #fafafa; }
.pin-img-name { flex: 1; min-width: 0; font-size: 12px; color: #606266;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pin-img-bind__tip { margin-top: 4px; color: #909399; font-size: 12px; line-height: 1.6; }

/* 多PIN位管理：卡片并列自动换行，每档「数量/价格」并排两列 */
.pin-list { margin-top: 10px; }
.pin-copy { color: var(--el-color-primary); font-size: 12px; cursor: pointer; margin-bottom: 6px; }
.pin-grid { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-start; }
.pin-item { box-sizing: border-box; width: 300px; border: 1px solid #ebeef5; border-radius: 4px;
  padding: 10px 10px 6px; }
.pin-item :deep(.el-input) { margin-bottom: 6px; }
.pin-head { display: flex; align-items: center; gap: 8px; }
.pin-head :deep(.el-input) { flex: 1; min-width: 0; }
.pin-head .pin-del { flex: none; }
.pin-tier { display: flex; gap: 6px; }
.pin-tier :deep(.el-input) { flex: 1; min-width: 0; }
.pin-del { color: #f56c6c; font-size: 12px; cursor: pointer; white-space: nowrap; }

.pin-gen { display: flex; flex-direction: column; gap: 6px; }
.pin-gen__tip { color: #909399; font-size: 12px; margin-bottom: 6px; }
</style>
