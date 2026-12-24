<template>
  <div>
    <SettingsPanel ref="panelRef" endpoint="/admin/system/sms" title="短信设置" :sections="sections" />

    <el-dialog v-model="testVisible" title="测试发送短信" width="540px">
      <el-form :model="testForm" label-width="100px">
        <el-form-item label="测试手机号">
          <el-input v-model="testForm.phone" placeholder="请输入接收测试短信的手机号" style="width:320px" />
        </el-form-item>
        <el-form-item label="测试模板">
          <el-select v-model="testForm.template" style="width:320px">
            <el-option v-for="t in testTemplates" :key="t.value" :label="t.label" :value="t.value" />
          </el-select>
        </el-form-item>
        <el-form-item label="验证码">
          <el-input v-model="testForm.code" placeholder="请输入测试验证码" style="width:320px">
            <template #append>
              <el-button @click="randomCode">随机生成</el-button>
            </template>
          </el-input>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="testVisible = false">取消</el-button>
        <el-button type="primary" :loading="testLoading" @click="doTestSend">发送测试</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { ElMessage } from 'element-plus'
import request from '@/utils/request'
import SettingsPanel from '@/components/SettingsPanel.vue'

const panelRef = ref()

const testVisible = ref(false)
const testLoading = ref(false)
const testForm = ref({ phone: '', template: 'com', code: '' })

const testTemplates = [
  { label: '通用模板', value: 'com' },
  { label: '用户登录', value: 'login' },
  { label: '用户注册', value: 'reg' },
  { label: '密码找回', value: 'forget' },
  { label: '手机号码绑定', value: 'bind' },
  { label: '入驻通过', value: 'join_pass' },
  { label: '入驻拒绝', value: 'join_reject' }
]

function randomCode() {
  testForm.value.code = String(Math.floor(100000 + Math.random() * 900000))
}

function openTest() {
  testForm.value = { phone: '', template: 'com', code: '' }
  randomCode()
  testVisible.value = true
}

async function doTestSend() {
  if (!testForm.value.phone) return ElMessage.error('请输入测试手机号')
  if (!testForm.value.code) return ElMessage.error('请输入验证码')
  const provider = panelRef.value?.getForm('sms')?.sms_provider || 'ali'
  testLoading.value = true
  try {
    await request.post('/admin/system/testSms', {
      phone: testForm.value.phone,
      template: testForm.value.template,
      code: testForm.value.code,
      provider
    })
    ElMessage.success('测试发送成功，请查收短信')
    testVisible.value = false
  } catch (e) { /* 拦截器已提示 */ } finally {
    testLoading.value = false
  }
}

// 校验与旧站一致：按当前服务商校验必填项
function validateSms(payload) {
  if (payload.sms_provider === 'ali') {
    if (!payload.access_key_id) return '请填写阿里云AccessKey ID'
    if (!payload.access_key_secret) return '请填写阿里云AccessKey Secret'
  } else if (payload.sms_provider === 'tencent') {
    if (!payload.tencent_secret_id) return '请填写腾讯云SecretId'
    if (!payload.tencent_secret_key) return '请填写腾讯云SecretKey'
    if (!payload.tencent_sms_app_id) return '请填写腾讯云短信应用ID'
  }
  if (!payload.sign_name) return '请填写短信签名'
  return true
}

const sections = [
  {
    key: 'sms',
    label: '短信配置',
    labelWidth: '120px',
    fields: [
      {
        key: 'sms_provider', label: '短信服务商', type: 'radio',
        options: [{ label: '阿里云短信', value: 'ali' }, { label: '腾讯云短信', value: 'tencent' }]
      },
      { key: 'access_key_id', label: 'AccessKey ID', width: 500, placeholder: '请输入阿里云AccessKey ID', showIf: { key: 'sms_provider', value: 'ali' } },
      { key: 'access_key_secret', label: 'AccessKey Secret', type: 'password', width: 500, placeholder: '请输入阿里云AccessKey Secret', showIf: { key: 'sms_provider', value: 'ali' } },
      { key: 'tencent_secret_id', label: 'SecretId', width: 500, placeholder: '请输入腾讯云SecretId', showIf: { key: 'sms_provider', value: 'tencent' } },
      { key: 'tencent_secret_key', label: 'SecretKey', type: 'password', width: 500, placeholder: '请输入腾讯云SecretKey', showIf: { key: 'sms_provider', value: 'tencent' } },
      { key: 'tencent_sms_app_id', label: '短信应用ID', width: 500, placeholder: '请输入腾讯云短信应用SdkAppId', showIf: { key: 'sms_provider', value: 'tencent' } },
      {
        key: 'tencent_region', label: '地域', type: 'select', width: 500, placeholder: '请选择地域',
        showIf: { key: 'sms_provider', value: 'tencent' },
        options: [
          { label: '华南地区(广州)', value: 'ap-guangzhou' },
          { label: '华东地区(上海)', value: 'ap-shanghai' },
          { label: '华北地区(北京)', value: 'ap-beijing' },
          { label: '西南地区(成都)', value: 'ap-chengdu' },
          { label: '港澳台地区(中国香港)', value: 'ap-hongkong' }
        ]
      },
      { key: 'sign_name', label: '短信签名', width: 500, placeholder: '请输入短信签名' }
    ],
    beforeSave: validateSms,
    extra: { text: '测试发送', onClick: openTest }
  },
  {
    key: 'templates',
    label: '模板设置',
    labelWidth: '180px',
    fields: [
      { key: 'com_sms_code', label: '通用模板CODE', width: 500 },
      { key: 'login_sms_code', label: '用户登录模板CODE', width: 500, hint: '支持「模板CODE,有效分钟数」，如 2591633,30' },
      { key: 'reg_sms_code', label: '用户注册模板CODE', width: 500 },
      { key: 'forget_sms_code', label: '密码找回模板CODE', width: 500 },
      { key: 'bind_sms_code', label: '手机号码绑定模板CODE', width: 500 },
      { key: 'join_pass_code', label: '入驻通过模板CODE', width: 500 },
      { key: 'join_reject_code', label: '入驻拒绝模板CODE', width: 500 },
      { key: 'mer_sms_code', label: '供应商登录模板CODE', width: 500 }
    ]
  },
  {
    key: 'usage',
    label: '使用说明',
    noSave: true,
    fields: [],
    tips: [
      '<b>阿里云短信</b>：先在阿里云控制台开通短信服务并申请签名与模板，AccessKey 在「访问控制」中获取；购买地址 https://www.aliyun.com/acts/alicomcloud/new-discount',
      '<b>腾讯云短信</b>：控制台 https://console.cloud.tencent.com/smsv2 获取 SecretId / SecretKey / SdkAppId；签名与模板需审核通过（一般 1-2 个工作日）。',
      '测试发送前请先保存配置；短信发送频率有限制，请勿频繁发送测试短信。',
      '切换服务商后，需要重新配置对应的模板 CODE。'
    ]
  }
]
</script>
