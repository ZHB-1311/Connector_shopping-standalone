<template>
  <el-dialog
    v-model="visible"
    title="添加商户"
    width="720px"
    :close-on-click-modal="false"
    destroy-on-close
    @closed="reset"
  >
    <el-form ref="formRef" :model="form" :rules="rules" label-width="100px">
      <el-row :gutter="12">
        <el-col :span="12">
          <el-form-item label="简码" prop="code">
            <el-input v-model="form.code" placeholder="请输入简码" />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="商户名称" prop="name">
            <el-input v-model="form.name" placeholder="请输入商户名称" />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="副标题">
            <el-input v-model="form.fname" placeholder="展示用简称/品牌名，留空则前台显示商户名称" />
          </el-form-item>
        </el-col>

        <el-col :span="12">
          <el-form-item label="是否显示">
            <el-select v-model="form.open" placeholder="请选择" style="width: 100%">
              <el-option label="显示" :value="0" />
              <el-option label="不显示" :value="1" />
            </el-select>
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="控制属性">
            <el-select v-model="form.is_con" placeholder="请选择" style="width: 100%">
              <el-option label="半控制" :value="0" />
              <el-option label="完全控制" :value="1" />
              <el-option label="不控制" :value="2" />
            </el-select>
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="商户类型">
            <el-select v-model="form.type_id" placeholder="请选择" style="width: 100%">
              <el-option v-for="t in typeList" :key="t.id" :label="t.name" :value="t.id" />
            </el-select>
          </el-form-item>
        </el-col>

        <el-col :span="12">
          <el-form-item label="是否真实">
            <el-select v-model="form.is_xn" placeholder="请选择" style="width: 100%">
              <el-option label="真实" :value="0" />
              <el-option label="虚拟" :value="1" />
            </el-select>
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="是否推荐">
            <el-select v-model="form.isT" placeholder="请选择" style="width: 100%">
              <el-option label="推荐" :value="1" />
              <el-option label="不推荐" :value="0" />
            </el-select>
          </el-form-item>
        </el-col>

        <el-col :span="24">
          <el-form-item label="网址">
            <el-input v-model="form.web" placeholder="请输入网址" />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="商户简介">
            <el-input v-model="form.desc" type="textarea" :rows="4" placeholder="请输入商户简介" />
          </el-form-item>
        </el-col>

        <el-col :span="12">
          <el-form-item label="联系人">
            <el-input v-model="form.contacts" placeholder="请输入联系人" />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="电话">
            <el-input v-model="form.phone" placeholder="请输入电话" />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="联系地址">
            <el-input v-model="form.address" placeholder="请输入联系地址" />
          </el-form-item>
        </el-col>

        <el-col :span="12">
          <el-form-item label="账户名" prop="account">
            <el-input v-model="form.account" placeholder="请输入账户名" />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="密码" prop="password">
            <el-input v-model="form.password" placeholder="请输入密码" show-password />
          </el-form-item>
        </el-col>
        <!-- 商户数据来源：写 sp_seller.product_source，默认自营(1) -->
        <el-col :span="12">
          <el-form-item label="数据来源">
            <el-input v-model.number="form.product_source" type="number" :min="0" :max="3"
              placeholder="输入数字" style="width: 100%" />
          </el-form-item>
        </el-col>
      </el-row>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取 消</el-button>
      <el-button type="primary" :loading="loading" @click="submit">确 定</el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { ElMessage } from 'element-plus'
import request from '@/utils/request'

const emit = defineEmits(['success', 'closed'])

// typeList：商户类型下拉的候选值，由父级「商户管理」页传入（来源 /admin/seller/index 的 res.type，
// 即 sp_seller_type 的 id/name）；父级没传时为空数组，下拉自动没有选项
const props = defineProps({
  typeList: { type: Array, default: () => [] }
})

const visible = ref(false)
const loading = ref(false)
const formRef = ref()

// 字段与 test 旧后台的「添加商户」保持一致：
// 简码 / 商户名称 / 是否显示 / 控制属性 / 是否真实 / 是否推荐 / 网址 / 商户简介 /
// 联系人 / 电话 / 联系地址 / 账户名 / 密码（账户名、密码落 sp_seller_user）
const form = reactive({
  code: '',
  name: '',
  fname: '',
  type_id: '',      // 商户类型，落 sp_seller.type_id
  open: '',
  is_con: '',
  is_xn: '',
  isT: '',
  web: '',
  desc: '',
  contacts: '',
  phone: '',
  address: '',
  account: '',
  password: '',
  product_source: 1
})
const rules = {
  code: [{ required: true, message: '请输入简码', trigger: 'blur' }],
  name: [{ required: true, message: '请输入商户名称', trigger: 'blur' }],
  account: [{ required: true, message: '请输入账户名', trigger: 'blur' }],
  password: [{ required: true, message: '请输入密码', trigger: 'blur' }]
}

function reset() {
  Object.assign(form, {
    code: '', name: '', fname: '',type_id: '', open: '', is_con: '', is_xn: '', isT: '',
    web: '', desc: '', contacts: '', phone: '', address: '', account: '', password: '', product_source: 1
  })
  formRef.value?.clearValidate()
}
function open() {
  visible.value = true
}

async function submit() {
  try {
    await formRef.value?.validate()
  } catch (e) { return }
  loading.value = true
  try {
    const payload = { ...form }
    // 四个下拉未选时不下发，交给后端用默认值（显示 / 半控制 / 真实 / 不推荐）
    for (const k of ['open', 'is_con', 'is_xn', 'isT','type_id']) {
      if (payload[k] === '' || payload[k] === null) delete payload[k]
    }
    await request.post('/admin/seller/add', payload)
    ElMessage.success('商户创建成功')
    visible.value = false
    emit('success')
  } catch (e) { /* 拦截器已提示 */ } finally {
    loading.value = false
  }
}

defineExpose({ open })
</script>
