<template>
  <el-drawer
    v-model="visible"
    title="编辑商户"
    size="800px"
    destroy-on-close
    :close-on-click-modal="false"
    @closed="emit('closed')"
  >
    <el-form ref="formRef" :model="form" label-width="110px" class="edit-form">
      <!-- 字段与分段对齐 test 旧后台：基础信息 + 账号信息 两段 -->
      <div class="section-title">商户基础信息</div>
      <el-row :gutter="12">
        <el-col :span="24">
          <el-form-item label="商户名称">
            <el-input v-model="form.name" />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="副标题">
            <el-input v-model="form.fname" placeholder="展示用简称/品牌名，留空则前台显示商户名称" />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="简码">
            <el-input v-model="form.code" />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="商户类型">
            <el-select v-model="form.type_id" placeholder="选择商户类型" clearable style="width: 100%">
              <el-option v-for="t in typeList" :key="t.id" :label="t.name" :value="t.id" />
            </el-select>
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="经营类型">
            <el-select v-model="form.apply_type" placeholder="请选择" clearable style="width: 100%">
              <el-option label="个人" :value="1" />
              <el-option label="商家" :value="2" />
            </el-select>
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="是否显示">
            <el-select v-model="form.open" placeholder="请选择" clearable style="width: 100%">
              <el-option label="显示" :value="0" />
              <el-option label="不显示" :value="1" />
            </el-select>
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="控制属性">
            <el-select v-model="form.is_con" placeholder="请选择" clearable style="width: 100%">
              <el-option label="半控制" :value="0" />
              <el-option label="完全控制" :value="1" />
              <el-option label="不控制" :value="2" />
            </el-select>
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="是否真实">
            <el-select v-model="form.is_xn" placeholder="请选择" clearable style="width: 100%">
              <el-option label="真实" :value="0" />
              <el-option label="虚拟" :value="1" />
            </el-select>
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="是否推荐">
            <el-select v-model="form.isT" placeholder="请选择" clearable style="width: 100%">
              <el-option label="推荐" :value="1" />
              <el-option label="不推荐" :value="0" />
            </el-select>
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="结算费率(%)">
            <el-input v-model="form.rate" type="number" />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="网址">
            <el-input v-model="form.web" />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="联系地址">
            <el-input v-model="form.address" type="textarea" :rows="3" />
          </el-form-item>
        </el-col>
      </el-row>

      <div class="section-title">账号信息</div>
      <el-row :gutter="12">
        <el-col :span="12">
          <el-form-item label="联系人">
            <el-input v-model="form.contacts" />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="手机号">
            <el-input v-model="form.phone" />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="登录账号">
            <!-- 登录账号已固定等于简码，这里只读展示，避免写出两套账号 -->
            <el-input :model-value="form.login_account || '（保存后将按简码生成）'" disabled />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="密码">
            <el-input v-model="form.password" placeholder="输入则为修改" show-password />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="状态">
            <el-radio-group v-model="form.status">
              <el-radio :label="1">正常</el-radio>
              <el-radio :label="2">禁用</el-radio>
            </el-radio-group>
          </el-form-item>
        </el-col>
      </el-row>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取 消</el-button>
      <el-button type="primary" :loading="loading" @click="submit">确 定</el-button>
    </template>
  </el-drawer>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { ElMessage } from 'element-plus'
import request from '@/utils/request'

defineProps({
  typeList: { type: Array, default: () => [] },
  cateList: { type: Array, default: () => [] }
})
const emit = defineEmits(['success', 'closed'])

const visible = ref(false)
const loading = ref(false)
const formRef = ref()

// 只保留 test 旧后台「编辑商户」用到的字段：
// 公司名称二(name1) / 联系人二(contacts1) / 手机二(phone1) / 电话(tel) / 传真(fax) / QQ(qq) / 邮箱(email)
// 已从表单移除。后端 editSeller 用 updateById($param) 只更新「提交上来的列」，
// 因此这些列的历史值不会被清空，只是后台不再可编辑。
const form = reactive({
  id: 0,
  name: '',
  fname: '',
  code: '',
  type_id: '',
  apply_type: '',
  open: '',
  is_con: '',
  is_xn: '',
  isT: '',
  rate: '',
  web: '',
  address: '',
  contacts: '',
  phone: '',
  login_account: '',
  password: '',
  status: ''
})

function open(row) {
  Object.assign(form, {
    id: row.id ?? 0,
    name: row.name ?? '',
    fname: row.fname ?? '',
    code: row.code ?? '',
    type_id: row.type_id ?? '',
    apply_type: row.apply_type ?? '',
    open: row.open ?? '',
    is_con: row.is_con ?? '',
    is_xn: row.is_xn ?? '',
    isT: row.isT ?? '',
    rate: row.rate ?? '',
    web: row.web ?? '',
    address: row.address ?? '',
    contacts: row.contacts ?? '',
    phone: row.phone ?? '',
    login_account: row.login_account ?? row.code ?? '',
    password: '',
    status: row.status ?? ''
  })
  visible.value = true
}

async function submit() {
  loading.value = true
  try {
    const res = await request.post('/admin/seller/edit', { ...form })
    ElMessage.success(res?.msg || '保存成功')
    visible.value = false
    emit('success')
  } catch (e) { /* 拦截器已提示 */ } finally {
    loading.value = false
  }
}

defineExpose({ open })
</script>

<style scoped>
.section-title {
  margin: 4px 0 14px;
  padding-left: 10px;
  border-left: 3px solid var(--el-color-primary);
  color: var(--el-text-color-primary);
  font-size: 14.5px;
  font-weight: 600;
}
.section-title:not(:first-child) {
  margin-top: 18px;
}
.edit-form :deep(.el-form-item) {
  margin-bottom: 14px;
}
</style>
