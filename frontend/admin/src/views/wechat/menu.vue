<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">公众号菜单</span>
      <div class="ops">
        <el-button type="primary" :loading="saving" @click="save">保存</el-button>
        <el-button :icon="Refresh" :loading="loading" @click="load">刷新</el-button>
      </div>
    </div>
    <el-form v-loading="loading" label-width="100px">
      <el-card v-for="(menu, i) in menus" :key="i" shadow="never" class="menu-card">
        <template #header><span style="font-weight:600">菜单{{ i + 1 }}</span></template>
        <el-form-item label="菜单名">
          <el-input v-model="menu.name" placeholder="一级菜单名（最多16字节）" style="max-width:320px" />
        </el-form-item>
        <el-form-item label="类型">
          <el-select v-model="menu.type" style="width:160px">
            <el-option label="view（跳转链接）" :value="1" />
            <el-option label="click（点击推事件）" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="menu.type === 1" label="链接">
          <el-input v-model="menu.url" placeholder="http(s)://" style="max-width:480px" />
        </el-form-item>
        <el-form-item v-if="menu.type === 2" label="关键词">
          <el-input v-model="menu.key" placeholder="事件 Key" style="max-width:320px" />
        </el-form-item>

        <el-divider content-position="left">
          <span style="font-size:13.5px;color:#909399">二级菜单（2-5个）</span>
        </el-divider>
        <el-collapse v-if="menu.sub.length" v-model="collapseActives[i]">
          <el-collapse-item v-for="(sub, j) in menu.sub" :key="j" :name="j" :title="'子菜单' + (j + 1)">
            <el-form-item label="菜单名">
              <el-input v-model="sub.name" placeholder="二级菜单名" style="max-width:320px" />
            </el-form-item>
            <el-form-item label="类型">
              <el-select v-model="sub.type" style="width:160px">
                <el-option label="view（跳转链接）" :value="1" />
                <el-option label="click（点击推事件）" :value="2" />
              </el-select>
            </el-form-item>
            <el-form-item v-if="sub.type === 1" label="链接">
              <el-input v-model="sub.url" placeholder="http(s)://" style="max-width:480px" />
            </el-form-item>
            <el-form-item v-if="sub.type === 2" label="关键词">
              <el-input v-model="sub.key" placeholder="事件 Key" style="max-width:320px" />
            </el-form-item>
            <el-form-item>
              <el-button type="danger" link @click="menu.sub.splice(j, 1)">删除该子菜单</el-button>
            </el-form-item>
          </el-collapse-item>
        </el-collapse>
        <div v-else style="color:#909399;font-size:13.5px;padding:8px 0">暂无二级菜单</div>
        <el-button size="small" :icon="Plus" @click="addSub(menu)">添加二级菜单</el-button>
      </el-card>
    </el-form>
  </el-card>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Refresh, Plus } from '@element-plus/icons-vue'
import request from '@/utils/request'

const loading = ref(false)
const saving = ref(false)
const menus = ref([
  { name: '', type: 1, url: '', key: '', sub: [] },
  { name: '', type: 1, url: '', key: '', sub: [] },
  { name: '', type: 1, url: '', key: '', sub: [] }
])
const collapseActives = ref([[], [], []])

async function load() {
  loading.value = true
  try {
    const res = await request.get('/addons/wechat/admin.index/menu')
    if (res && Array.isArray(res)) {
      menus.value = res.map(m => ({ ...m, sub: m.sub || [] }))
      // 同步 collapseActives 长度，避免 menus 超过初始 3 项时 v-model 访问 undefined
      const n = menus.value.length
      collapseActives.value = Array.from({ length: n }, (_, i) =>
        Array.from({ length: menus.value[i].sub?.length || 0 }, (_, j) => j)
      )
    }
  } catch (e) {} finally { loading.value = false }
}

async function save() {
  saving.value = true
  try {
    await request.post('/addons/wechat/admin.index/menu', { menu: menus.value })
    ElMessage.success('保存成功')
  } catch (e) {} finally { saving.value = false }
}

function addSub(menu) {
  if (menu.sub.length >= 5) { ElMessage.warning('最多5个二级菜单'); return }
  menu.sub.push({ name: '', type: 1, url: '', key: '' })
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
.menu-card { margin-bottom: 16px; }
</style>
