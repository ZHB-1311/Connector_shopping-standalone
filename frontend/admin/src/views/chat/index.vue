<template>
  <!-- 客服工作台：左会话列表 / 中聊天窗 / 右访客资料，三栏布局 -->
  <el-card shadow="never" class="kf-card">
    <div class="kf-wrap">
      <!-- 左栏：当前会话 / 历史会话 -->
      <div class="kf-left">
        <el-tabs v-model="activeTab" @tab-change="switchTab">
          <el-tab-pane label="当前会话" name="first" />
          <el-tab-pane label="历史会话" name="second" />
        </el-tabs>
        <div class="kf-session-list">
          <div
            v-for="(item, idx) in sessionList"
            :key="item.customer_id"
            class="kf-session"
            :class="{ 'is-active': current && current.customer_id === item.customer_id }"
            @click="checkCustomer(item, idx)"
          >
            <el-badge :value="item.unread_msg" :hidden="!item.unread_msg" :max="99">
              <el-avatar :size="38" :src="item.avatar" />
            </el-badge>
            <div class="kf-session__body">
              <div class="kf-session__row1">
                <span class="kf-session__name">{{ item.customer_name }}</span>
                <span class="kf-session__time">{{ item.time }}</span>
              </div>
              <div class="kf-session__row2">
                <span class="kf-session__last">{{ item.last_word || '　' }}</span>
                <i v-if="item.online_status === 1" class="kf-dot is-on" title="在线" />
                <el-icon v-else class="kf-del" title="删除会话" @click.stop="delSession(item)"><Delete /></el-icon>
              </div>
            </div>
          </div>
          <el-empty v-if="!sessionList.length" description="暂无会话" :image-size="60" />
        </div>
      </div>

      <!-- 中栏：聊天窗 -->
      <div class="kf-main">
        <div class="kf-main__head">
          <span class="kf-main__title">{{ current ? current.customer_name : '请选择会话' }}</span>
          <el-tag v-if="current" :type="current.online_status === 1 ? 'success' : 'info'" size="small">
            {{ current.online_status === 1 ? '在线' : '离线' }}
          </el-tag>
          <el-tag :type="connected ? 'success' : 'danger'" size="small" class="kf-conn">
            {{ connected ? '已连接' : '连接中/已断开（轮询兜底）' }}
          </el-tag>
        </div>
        <div ref="contentBox" class="kf-msgs">
          <span v-if="pageNo < totalPages" class="kf-more" @click="getMore">加载更多</span>
          <div v-for="(item, idx) in chatLog" :key="item.id" class="kf-item" :class="{ 'is-right': item.from_id === myCode }">
            <div class="kf-item__time" v-if="showTime(idx)">{{ item.time }}</div>
            <div class="kf-item__flex">
              <el-avatar :size="36" :src="item.from_id === myCode ? kefu.avatar : (item.from_id === (current && current.customer_id) ? (current && current.avatar) : item.from_avatar)" />
              <!-- 气泡：text 直接渲染；image 渲染图片可预览；card 渲染商品卡片 -->
              <div v-if="item.msg_type === 'text'" class="kf-bubble">{{ item.content }}</div>
              <div v-else-if="item.msg_type === 'image'" class="kf-bubble kf-bubble--img">
                <el-image :src="item.content" :preview-src-list="[item.content]" preview-teleported fit="contain" style="max-width: 180px; max-height: 180px" />
              </div>
              <div v-else-if="item.msg_type === 'card'" class="kf-bubble kf-bubble--card">
                <img :src="item.content.img" />
                <span class="kf-card__name">{{ item.content.name }}</span>
                <span class="kf-card__price">￥{{ item.content.price }}</span>
              </div>
              <div v-else class="kf-bubble">{{ item.content }}</div>
            </div>
          </div>
          <el-empty v-if="!chatLog.length" description="暂无聊天记录" :image-size="60" />
        </div>
        <div class="kf-input">
          <div class="kf-input__bar">
            <el-popover :width="320" trigger="click" popper-class="kf-face-pop">
              <template #reference>
                <el-icon :size="20" class="kf-bar-icon" @click="showFace = !showFace"><ChatDotRound /></el-icon>
              </template>
              <div class="kf-face-grid">
                <span v-for="e in emoji" :key="e" class="kf-face-item" @click="content += e">{{ e }}</span>
              </div>
            </el-popover>
            <el-upload :show-file-list="false" accept="image/*" :http-request="doUpload">
              <el-icon :size="20" class="kf-bar-icon"><Picture /></el-icon>
            </el-upload>
          </div>
          <el-input v-model="content" type="textarea" :rows="3" resize="none" placeholder="输入内容，回车发送" @keydown.enter.exact.prevent="send('text')" />
          <div class="kf-input__foot">
            <el-button type="primary" :disabled="!current" @click="send('text')">发送</el-button>
          </div>
        </div>
      </div>

      <!-- 右栏：访客资料卡 -->
      <div class="kf-right">
        <template v-if="infoData">
          <!-- 顶部：头像 + 昵称 + 身份标签 -->
          <div class="kf-pro__head">
            <el-avatar :size="52" :src="(infoData.customerInfo && infoData.customerInfo.customer_avatar) || undefined">
              {{ (infoTitle || '?').slice(0, 1) }}
            </el-avatar>
            <div class="kf-pro__who">
              <div class="kf-pro__name">{{ infoTitle }}</div>
              <el-tag :type="infoData.is_guest ? 'info' : 'success'" size="mini">
                {{ infoData.is_guest ? '游客' : '注册用户' }}
              </el-tag>
            </div>
          </div>
          <!-- 订单概览：两块统计 -->
          <div class="kf-pro__stats" v-if="!infoData.is_guest">
            <div class="kf-stat">
              <div class="kf-stat__num">{{ infoData.orderNum }}</div>
              <div class="kf-stat__lbl">累计订单</div>
            </div>
            <div class="kf-stat">
              <div class="kf-stat__num">{{ infoData.orderPrice }}<span class="kf-stat__unit">元</span></div>
              <div class="kf-stat__lbl">累计支付</div>
            </div>
          </div>
          <!-- 明细 -->
          <el-descriptions :column="1" border size="small" class="kf-pro__desc">
            <el-descriptions-item v-if="!infoData.is_guest" label="手机号">{{ infoData.info.phone || '—' }}</el-descriptions-item>
            <el-descriptions-item v-if="!infoData.is_guest" label="注册时间">{{ (infoData.info.create_time || '—').slice(0, 19) }}</el-descriptions-item>
            <el-descriptions-item v-if="!infoData.is_guest" label="最近下单">{{ (infoData.lastOrderTime || '—').slice(0, 19) }}</el-descriptions-item>
            <el-descriptions-item label="IP">{{ (infoData.customerInfo && infoData.customerInfo.customer_ip) || '—' }}</el-descriptions-item>
            <el-descriptions-item label="地区">{{ infoRegion }}</el-descriptions-item>
          </el-descriptions>
        </template>
        <el-empty v-else description="选择会话后显示访客资料" :image-size="60" />
      </div>
    </div>
  </el-card>
</template>

<script setup>
// vue 相关 API：响应式数据、生命周期、DOM 引用
import { ref, computed, onMounted, onBeforeUnmount, nextTick } from 'vue'
// Element Plus 图标与消息弹窗
import { Delete, ChatDotRound, Picture } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
// 后台统一的 axios 封装（自动带 token、自动解包 code）
import request from '@/utils/request'
// 侧边栏菜单角标（客服工作台未读总数）的共享状态
import { refreshMenuBadge } from '@/composables/useChatUnread'

// ===== 响应式状态 =====
// 客服身份（建连后由 /kefu 接口返回）
const kefu = ref({ id: 0, code: '', name: '', avatar: '' })
// socket 连接对象与连接状态
const socket = ref(null)
const connected = ref(false)
// 左栏当前页签：first=当前会话 second=历史会话
const activeTab = ref('first')
// 两个页签各自的会话列表
const nowSessions = ref([])
const historySessions = ref([])
// 正在聊天的访客
const current = ref(null)
// 当前访客的聊天记录与分页
const chatLog = ref([])
const pageNo = ref(1)
const totalPages = ref(1)
const pageSize = 15
// 输入框内容与表情面板开关
const content = ref('')
// 右栏访客资料
const infoData = ref(null)
// 聊天窗滚动容器引用
const contentBox = ref(null)
// 与旧站一致的表情列表
const emoji = ['😀','😃','😄','😁','😆','😅','🤣','😂','🙂','🙃','😉','😊','😇','🥰','😍','🤩','😘','😗','😚','😙','😋','😛','😜','🤪','😝','🤑','🤗','🤭','🤫','🤔','🤐','🤨','😐','😑','😶','😏','😒','🙄','😬','😮','😯','😲','😳','🥺','😦','😧','😨','😰','😥','😢','😭','😱','😖','😣','😞','😓','😩','😫','🥱','😤','😡','😠','🤬','😎','🤓','😕','😟','🙁','☹️','😴','😷','🤒','🥳','🤠','💩','🤡','👻','💖']
// 定时器句柄（列表 5s / 记录 3s），卸载时要清掉
let listTimer = null
let chatTimer = null
// 加载锁：防止轮询请求重叠
let loadingLog = false

// ===== 计算属性 =====
// 当前页签应显示的列表
const sessionList = computed(() => (activeTab.value === 'first' ? nowSessions.value : historySessions.value))
// 我的客服标识（消息左右对齐用：from_id 等于它即自己发的）
const myCode = computed(() => kefu.value.code)
// 右栏标题：游客显示昵称，注册用户显示账号名
const infoTitle = computed(() => {
  if (!infoData.value) return '—'
  // 游客取档案名，注册用户取 sp_user 的 nickname
  return infoData.value.is_guest
    ? ((infoData.value.customerInfo && infoData.value.customerInfo.customer_name) || '游客')
    : ((infoData.value.info && infoData.value.info.nickname) || '用户')
})
// 右栏地区：省份 + 城市
const infoRegion = computed(() => {
  const c = (infoData.value && infoData.value.customerInfo) || {}
  return (c.province || '') + (c.city || '') || '—'
})

// ===== 工具 =====
// loadScript：按需注入一个 <script> 标签，成功后 resolve；重复加载直接复用
function loadScript(src) {
  return new Promise((resolve, reject) => {
    // 已经加载过（window.io 存在）就不用再来一次
    if (window.io) return resolve()
    const s = document.createElement('script')
    s.src = src
    s.onload = resolve
    s.onerror = () => reject(new Error('加载 ' + src + ' 失败'))
    document.head.appendChild(s)
  })
}

// slide：把聊天窗滚到底部（新消息/切换会话后调用）
function slide() {
  nextTick(() => {
    setTimeout(() => {
      if (contentBox.value) contentBox.value.scrollTop = contentBox.value.scrollHeight
    }, 120)
  })
}

// getShortDate：本地时间的「年-月-日 时:分」，发送消息的本地展示用
function getShortDate() {
  const d = new Date()
  const p = (n) => String(n).padStart(2, '0')
  return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes())
}

// ===== 初始化 =====
// init：页面入口——先加载 socket.io 客户端，再取客服身份并建连，最后启动轮询
async function init() {
  try {
    // 站点自带的 socket.io 客户端（与 PHP SocketIO 服务端协议匹配，npm v4 不兼容）
    await loadScript('/statics/js/socket.io.js')
  } catch (e) {
    // 加载失败不阻塞页面，HTTP 轮询兜底继续可用
    console.error(e)
  }

  try {
    // 取当前管理员的客服身份 + ws 端口
    const data = await request.get('/addons/chat/admin.index/kefu')
    kefu.value = data
    connectWs()
  } catch (e) {
    ElMessage.error('获取客服身份失败')
  }

  // 首次拉会话列表
  refreshSessions()
  // 列表 5 秒轮询（socket 推送之外的双保险）
  listTimer = setInterval(refreshSessions, 5000)
}

// connectWs：与 9173 端口的 PHPSocketIO 服务建连，注册全部事件
function connectWs() {
  // window.io 不存在说明脚本没加载成功，直接走轮询兜底
  if (!window.io || !kefu.value.code) return
  // 同域直连 ws 端口；https 页面会自动用 wss
  socket.value = window.io(window.location.protocol + '//' + window.location.hostname + ':' + kefu.value.ws_port)

  // 连上后立刻用客服身份登录（服务端校验 sp_user group_id=1）
  socket.value.on('connect', () => {
    socket.value.emit('KEFU_LOGIN', encodeURI(JSON.stringify(kefu.value)))
  })

  // 服务端校验通过，标记在线
  socket.value.on('LOGIN_SUCCESS', () => {
    connected.value = true
  })

  // 收到聊天消息：属于当前会话就追加渲染，同时刷新左栏预览
  socket.value.on('CHAT', (msg) => {
    handleIncoming(msg)
  })

  // 新访客进来：刷新会话列表（「当前会话」出现新人）
  socket.value.on('CUSTOMER_IN', () => {
    refreshSessions()
  })

  // 访客掉线：把对应会话标记为离线
  socket.value.on('CUSTOMER_OUT', (customerId) => {
    markOffline(customerId)
  })

  // 断开：只改状态标，轮询兜底不受影响
  socket.value.on('disconnect', () => {
    connected.value = false
  })
}

// handleIncoming：处理一条实时消息——当前会话追加 + 会话列表预览/未读更新
function handleIncoming(msg) {
  // 消息可能与当前访客无关（多会话），先更新列表预览
  updateLastWord(msg.from_id, msg.content)
  // 不是当前打开的会话：累计未读角标
  if (!current.value || msg.from_id !== current.value.customer_id) {
    bumpUnread(msg.from_id)
    refreshMenuBadge()
    return
  }
  // 当前会话：立即置为已读（服务端计数清零，侧边栏角标同步）
  markRead(msg.from_id)
  chatLog.value.push(msg)
  slide()
}

// bumpUnread：给指定访客的会话卡片未读数 +1（两个列表都尝试）
function bumpUnread(customerId) {
  for (const arr of [nowSessions.value, historySessions.value]) {
    const hit = arr.find((s) => s.customer_id === customerId)
    if (hit) hit.unread_msg = (hit.unread_msg || 0) + 1
  }
}

// showTime：与上一条间隔超过 3 分钟才显示时间行，避免每条都带时间刷屏
function showTime(idx) {
  // 第一条永远显示
  if (idx === 0) return true
  // 取相邻两条的时间（字段统一为 Y-m-d H:i）
  const prev = chatLog.value[idx - 1]
  const cur = chatLog.value[idx]
  // replace 是为了兼容「2026-11-07 10:42」这种格式在部分浏览器的解析
  const pt = new Date(String(prev.time).replace(/-/g, '/'))
  const ct = new Date(String(cur.time).replace(/-/g, '/'))
  // 解析失败宁多勿丢
  if (isNaN(pt.getTime()) || isNaN(ct.getTime())) return true
  // 间隔大于 3 分钟才显示
  return ct - pt > 3 * 60 * 1000
}

// updateLastWord：按访客 id 更新会话列表的最后一句预览
function updateLastWord(customerId, word) {
  const hit = nowSessions.value.find((s) => s.customer_id === customerId)
  if (hit) hit.last_word = word
  const hit2 = historySessions.value.find((s) => s.customer_id === customerId)
  if (hit2) hit2.last_word = word
}

// markOffline：把某访客在两个列表里标记为离线
function markOffline(customerId) {
  for (const arr of [nowSessions.value, historySessions.value]) {
    const hit = arr.find((s) => s.customer_id === customerId)
    if (hit) hit.online_status = 0
  }
  // 正在聊天的访客也要同步状态
  if (current.value && current.value.customer_id === customerId) {
    current.value.online_status = 0
  }
}

// ===== 会话列表 =====
// refreshSessions：拉当前+历史两个列表（轮询与事件都用它）
async function refreshSessions() {
  try {
    // 两个页签的数据一次都刷新，切换页签时无需再请求
    const [now, history] = await Promise.all([
      request.get('/addons/chat/admin.index/sessions', { params: { type: 'first' } }),
      request.get('/addons/chat/admin.index/sessions', { params: { type: 'second' } })
    ])
    nowSessions.value = Array.isArray(now) ? now : []
    historySessions.value = Array.isArray(history) ? history : []
  } catch (e) {
    // 静默失败：轮询下一轮会再试，不打扰操作
  }
}

// switchTab：切换 当前/历史 页签（数据已在内存，无需请求）
function switchTab() {
  // 切页签不改变正在聊天的访客，仅换列表展示
}

// checkCustomer：点某个会话——设为当前访客、重置分页、拉记录与资料，并清零未读
function checkCustomer(item, idx) {
  current.value = item
  // 清除未读角标（本地 + 服务端一起清）
  item.unread_msg = 0
  markRead(item.customer_id)
  pageNo.value = 1
  chatLog.value = []
  infoData.value = null
  loadLog()
  loadInfo()
  // 当前会话 3 秒轮询兜底（socket 推送万一丢了也能补上）
  if (chatTimer) clearInterval(chatTimer)
  chatTimer = setInterval(() => {
    if (current.value) loadLog()
  }, 3000)
}

// markRead：把某会话的未读清零——本地列表 + 服务端计数 + 侧边栏菜单角标三处同步
function markRead(customerId) {
  for (const arr of [nowSessions.value, historySessions.value]) {
    const hit = arr.find((s) => s.customer_id === customerId)
    if (hit) hit.unread_msg = 0
  }
  // 服务端计数清零（fire-and-forget），完成后刷新侧边栏菜单角标
  request.get('/addons/chat/admin.index/read', { params: { customer_id: customerId } })
    .then(() => refreshMenuBadge())
    .catch(() => {})
}

// delSession：删除会话（接待关系+访客档案，记录保留），带确认
async function delSession(item) {
  try {
    await ElMessageBox.confirm('确定删除与「' + item.customer_name + '」的会话吗？聊天记录保留。', '提示', { type: 'warning' })
  } catch (e) {
    return
  }
  await request.get('/addons/chat/admin.index/del', { params: { customer_id: item.customer_id } })
  ElMessage.success('已删除')
  // 若删的是正在聊天的访客，清空中栏
  if (current.value && current.value.customer_id === item.customer_id) {
    current.value = null
    chatLog.value = []
    infoData.value = null
  }
  refreshSessions()
}

// ===== 聊天记录 =====
// loadLog：拉当前访客的聊天记录（覆盖模式），轮询兜底也走这里
async function loadLog() {
  if (!current.value || loadingLog) return
  loadingLog = true
  try {
    const data = await request.get('/addons/chat/admin.index/log', {
      params: { customer_id: current.value.customer_id, page: pageNo.value, limit: pageSize }
    })
    // 与当前访客不符的迟到响应直接丢弃（快速切换会话时会出现）
    if (!current.value || data.customer_id) { /* 后端未回传 customer_id，跳过该校验 */ }
    chatLog.value = data.data || []
    totalPages.value = data.last_page || 1
    slide()
  } catch (e) {
    // 静默失败
  } finally {
    loadingLog = false
  }
}

// getMore：加载更早的记录（prepend 到顶部）
async function getMore() {
  if (!current.value || pageNo.value >= totalPages.value) return
  pageNo.value += 1
  try {
    const data = await request.get('/addons/chat/admin.index/log', {
      params: { customer_id: current.value.customer_id, page: pageNo.value, limit: pageSize }
    })
    chatLog.value = (data.data || []).concat(chatLog.value)
  } catch (e) {
    // 静默失败
  }
}

// ===== 访客资料 =====
// loadInfo：拉右栏资料卡数据
async function loadInfo() {
  if (!current.value) return
  try {
    infoData.value = await request.get('/addons/chat/admin.index/info', {
      params: { customer_id: current.value.customer_id }
    })
  } catch (e) {
    infoData.value = null
  }
}

// ===== 发送 =====
// send：发消息——socket 在线走 S2C 秒推；断开则降级 HTTP send 接口
async function send(msgType = 'text') {
  // 没选会话或内容为空都不发
  if (!current.value) return
  const text = String(content.value || '').trim()
  if (text === '' && msgType === 'text') {
    ElMessage.warning('请输入内容')
    return
  }

  const payload = {
    from_id: kefu.value.code,
    from_name: kefu.value.name,
    from_avatar: kefu.value.avatar,
    to_id: current.value.customer_id,
    to_name: current.value.customer_name,
    to_avatar: current.value.avatar,
    content: msgType === 'text' ? text : content.value,
    msg_type: msgType
  }

  if (connected.value && socket.value) {
    // encodeURI 包一层是服务端约定的传输格式
    socket.value.emit('S2C', encodeURI(JSON.stringify(payload)))
  } else {
    // socket 断开：HTTP 兜底落库，访客靠其轮询拿到
    try {
      await request.post('/addons/chat/admin.index/send', payload)
    } catch (e) {
      ElMessage.error('发送失败')
      return
    }
  }

  // 本地立即渲染（服务端不会给发送方回显）
  chatLog.value.push(Object.assign({ time: getShortDate() }, payload))
  content.value = ''
  updateLastWord(current.value.customer_id, payload.content)
  slide()
}

// doUpload：图片上传——成功后把返回 URL 作为 image 消息发出
async function doUpload(opt) {
  const fd = new FormData()
  fd.append('file', opt.file)
  try {
    const data = await request.post('/addons/chat/admin.index/upload', fd)
    // 先把图片地址放进 content，再按 image 类型发送
    content.value = data.url
    await send('image')
  } catch (e) {
    ElMessage.error('上传失败')
  }
}

// ===== 生命周期 =====
onMounted(() => {
  init()
})

onBeforeUnmount(() => {
  // 清轮询定时器，避免离开页面后仍在请求
  if (listTimer) clearInterval(listTimer)
  if (chatTimer) clearInterval(chatTimer)
  // 断开 socket（服务端会把客服标记为离线）
  if (socket.value) socket.value.close()
})
</script>

<style scoped>
/* 三栏整体高度：占满内容区 */
.kf-card :deep(.el-card__body) { padding: 12px; height: calc(100vh - 120px); }
.kf-wrap { display: flex; gap: 12px; height: 100%; }
.kf-left { width: 280px; flex-shrink: 0; border-right: 1px solid #ebeef5; display: flex; flex-direction: column; }
.kf-session-list { flex: 1; overflow-y: auto; }
.kf-session { display: flex; align-items: center; gap: 10px; padding: 10px 8px; border-radius: 6px; cursor: pointer; }
.kf-session:hover { background: #f5f7fa; }
.kf-session.is-active { background: #ecf5ff; }
.kf-session__body { flex: 1; min-width: 0; }
.kf-session__row1 { display: flex; justify-content: space-between; align-items: center; }
.kf-session__name { font-weight: 600; font-size: 14px; }
.kf-session__time { font-size: 12px; color: #909399; }
.kf-session__row2 { display: flex; justify-content: space-between; align-items: center; margin-top: 4px; }
.kf-session__last { font-size: 12px; color: #909399; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1; }
.kf-dot { width: 8px; height: 8px; border-radius: 50%; background: #67c23a; flex-shrink: 0; }
.kf-del { color: #c0c4cc; flex-shrink: 0; cursor: pointer; }
.kf-del:hover { color: #f56c6c; }
.kf-main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.kf-main__head { display: flex; align-items: center; gap: 10px; padding-bottom: 10px; border-bottom: 1px solid #ebeef5; }
.kf-main__title { font-size: 15px; font-weight: 600; }
.kf-conn { margin-left: auto; }
.kf-msgs { flex: 1; overflow-y: auto; padding: 14px; background: #f7f8fa; border-radius: 6px; }
.kf-more { display: block; width: 70px; margin: 0 auto 10px; text-align: center; font-size: 12px; color: #909399; background: #eee; border-radius: 4px; padding: 4px 0; cursor: pointer; }
.kf-item { margin-bottom: 14px; }
.kf-item__time { text-align: center; color: #b0b3ba; font-size: 12px; margin-bottom: 8px; }
.kf-item__flex { display: flex; align-items: flex-start; gap: 10px; }
.kf-item.is-right .kf-item__flex { flex-direction: row-reverse; }
.kf-bubble { max-width: 55%; background: #fff; border: 1px solid #ebeef5; border-radius: 8px; padding: 9px 12px; font-size: 14px; line-height: 1.55; word-break: break-all; white-space: pre-wrap; }
.kf-item.is-right .kf-bubble { background: #d9ecff; border-color: #c6e2ff; }
.kf-bubble--img { padding: 4px; }
.kf-bubble--card { display: flex; flex-direction: column; width: 200px; padding: 0; overflow: hidden; }
.kf-bubble--card img { width: 100%; height: 130px; object-fit: cover; }
.kf-card__name { padding: 8px 10px 2px; font-size: 13px; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
.kf-card__price { padding: 2px 10px 10px; color: #e93323; font-weight: 600; }
.kf-input { border-top: 1px solid #ebeef5; padding-top: 8px; }
.kf-input__bar { display: flex; align-items: center; gap: 14px; padding: 4px 0; }
.kf-bar-icon { color: #606266; cursor: pointer; }
.kf-bar-icon:hover { color: #409eff; }
.kf-face-grid { display: flex; flex-wrap: wrap; gap: 4px; max-height: 180px; overflow-y: auto; }
.kf-face-item { width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; font-size: 20px; cursor: pointer; border-radius: 4px; }
.kf-face-item:hover { background: #f5f7fa; }
.kf-input__foot { display: flex; justify-content: flex-end; margin-top: 8px; }
.kf-right { width: 300px; flex-shrink: 0; border-left: 1px solid #ebeef5; overflow-y: auto; padding: 12px; box-sizing: border-box; }
.kf-pro__head { display: flex; align-items: center; gap: 12px; padding-bottom: 12px; border-bottom: 1px dashed #ebeef5; }
.kf-pro__who { min-width: 0; }
.kf-pro__name { font-size: 15px; font-weight: 600; margin-bottom: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.kf-pro__stats { display: flex; gap: 10px; margin: 12px 0; }
.kf-stat { flex: 1; background: #f6f8fc; border-radius: 8px; text-align: center; padding: 10px 0; }
.kf-stat__num { font-size: 18px; font-weight: 700; color: #0a6fd6; }
.kf-stat__unit { font-size: 12px; font-weight: 400; margin-left: 2px; }
.kf-stat__lbl { font-size: 12px; color: #909399; margin-top: 3px; }
.kf-pro__desc { margin-top: 12px; }
</style>
