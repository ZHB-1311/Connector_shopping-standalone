<template>
  <!-- ================= 右侧浮动工具栏 ================= -->
  <div class="ft-dock">
    <template v-if="loggedIn">
      <NuxtLink v-if="isStaff" class="ft-item" to="/poster" title="我的海报">
        <span class="ft-item__ico">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.6" /><circle cx="9" cy="10" r="1.6" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="m4.5 17 4.6-4.2 3.4 3 3-2.6 4 3.8" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </span>
        <span class="ft-item__txt">海报</span>
        <span v-show="posterCount > 0" class="ft-item__badge"><font id="postercount">{{ posterCount }}</font></span>
      </NuxtLink>

      <NuxtLink v-if="isStaff" class="ft-item" to="/cart?type=2" title="信息单">
        <span class="ft-item__ico">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 3.5h8l4 4v13h-12z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /><path d="M14.5 3.5v4h4M9.5 12.5h5M9.5 16h3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
        </span>
        <span class="ft-item__txt">信息单</span>
        <span v-show="type2Cart > 0" class="ft-item__badge"><font id="cartType2Count">{{ type2Cart }}</font></span>
      </NuxtLink>
    </template>

    <button class="ft-item" :class="{ 'is-on': sidebarOpen }" type="button" title="在线客服" @click="sidebarOpen = !sidebarOpen">
      <span class="ft-item__ico">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 13v-1.2a7.5 7.5 0 0 1 15 0V13" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /><rect x="3" y="12.6" width="3.4" height="5.4" rx="1.4" fill="none" stroke="currentColor" stroke-width="1.6" /><rect x="17.6" y="12.6" width="3.4" height="5.4" rx="1.4" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="M19.3 18v.6a2.4 2.4 0 0 1-2.4 2.4H13" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
      </span>
      <span class="ft-item__txt">客服</span>
      <!-- 客服有新消息时显示未读角标 -->
      <span v-show="chatUnread > 0" class="ft-item__badge">{{ chatUnread > 99 ? '99+' : chatUnread }}</span>
    </button>

    <button class="ft-item" type="button" title="回到顶部" @click="backTop">
      <span class="ft-item__ico">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19.5V5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /><path d="m6 10.5 6-6 6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
      </span>
      <span class="ft-item__txt">顶部</span>
    </button>
  </div>

  <!-- 快捷服务侧栏 -->
  <div class="ft-side" :class="{ show: sidebarOpen }">
    <div class="ft-side__hd">
      <h3>快捷服务</h3>
      <button class="ft-side__close" type="button" aria-label="关闭" @click="sidebarOpen = false">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
      </button>
    </div>

    <div class="ft-side__body">
      <a class="ft-svc" href="/addons/chat/index.index/index" target="_blank" rel="noopener">
        <span class="ft-svc__ico ft-svc__ico--chat">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 15.5a2 2 0 0 1-2 2H8l-4 3V5.5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /><path d="M8.5 9h7M8.5 12.5h4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
        </span>
        <span class="ft-svc__info">
          <span class="ft-svc__ttl">在线客服</span>
          <span class="ft-svc__desc">点击开始在线咨询</span>
        </span>
        <!-- 未读角标：客服有回复时提示用户 -->
        <span v-if="chatUnread > 0" class="ft-svc__badge">{{ chatUnread > 99 ? '99+' : chatUnread }}</span>
        <span class="ft-svc__arrow">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </span>
      </a>

      <template v-for="c in cus" :key="c.id">
        <div v-if="Number(c.type) === 1" class="ft-svc">
          <span class="ft-svc__ico ft-svc__ico--chat">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 15.5a2 2 0 0 1-2 2H8l-4 3V5.5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /><path d="M8.5 9h7M8.5 12.5h4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
          </span>
          <span class="ft-svc__info">
            <span class="ft-svc__ttl">{{ c.name }}</span>
            <span class="ft-svc__desc">点击开始在线咨询</span>
          </span>
        </div>

        <button v-else-if="Number(c.type) === 2" class="ft-svc" type="button" @click="openQr(c)">
          <span class="ft-svc__ico ft-svc__ico--wx">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.3 4C5.3 4 2 6.7 2 10c0 1.9 1.1 3.6 2.9 4.7l-.7 2.2 2.5-1.3c.7.2 1.5.3 2.3.3h.5a5.3 5.3 0 0 1-.2-1.3c0-3 3-5.5 6.6-5.5h.5C15.7 6.4 12.8 4 9.3 4Zm-2.5 3.4a.9.9 0 1 1 0 1.8.9.9 0 0 1 0-1.8Zm5 0a.9.9 0 1 1 0 1.8.9.9 0 0 1 0-1.8Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M22 15.1c0-2.8-2.8-5-6.2-5s-6.2 2.2-6.2 5 2.8 5 6.2 5c.7 0 1.4-.1 2-.3l2.1 1.1-.6-1.8c1.6-1 2.7-2.4 2.7-4Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /></svg>
          </span>
          <span class="ft-svc__info">
            <span class="ft-svc__ttl">{{ c.name }}</span>
            <span class="ft-svc__desc">扫码添加微信</span>
          </span>
          <span class="ft-svc__arrow">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </span>
        </button>

        <button v-else-if="Number(c.type) === 3" class="ft-svc" type="button" @click="openQr(c)">
          <span class="ft-svc__ico ft-svc__ico--qq">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5c3.3 0 5.6 2.3 5.6 5.6 0 1.4.3 2 .9 3 .7 1.2 1.3 2.1 1.3 3.3 0 1.2-.7 1.8-1.6 1.8-.7 0-1.2-.3-1.6-.8-.4 1.1-1.4 2-2.6 2.4l.6 1.2h-5.2l.6-1.2c-1.2-.4-2.2-1.3-2.6-2.4-.4.5-.9.8-1.6.8-.9 0-1.6-.6-1.6-1.8 0-1.2.6-2.1 1.3-3.3.6-1 .9-1.6.9-3 0-3.3 2.3-5.6 5.6-5.6Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
          </span>
          <span class="ft-svc__info">
            <span class="ft-svc__ttl">{{ c.name }}</span>
            <span class="ft-svc__desc">点击联系 QQ 客服</span>
          </span>
          <span class="ft-svc__arrow">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </span>
        </button>

        <a v-else-if="Number(c.type) === 4" class="ft-svc" :href="`tel:${c.url}`">
          <span class="ft-svc__ico ft-svc__ico--tel">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 4h3l1.6 4-2 1.4a12 12 0 0 0 6.5 6.5l1.4-2 4 1.6v3a1.5 1.5 0 0 1-1.6 1.5C11.6 19.4 4.6 12.4 4 6.6A1.5 1.5 0 0 1 5.5 4Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /></svg>
          </span>
          <span class="ft-svc__info">
            <span class="ft-svc__ttl">{{ c.name }}</span>
            <span class="ft-svc__desc">{{ c.url }}</span>
          </span>
        </a>

        <a v-else-if="Number(c.type) === 5" class="ft-svc" :href="`mailto:${c.url}`">
          <span class="ft-svc__ico ft-svc__ico--mail">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.7" /><path d="m3.6 6.6 8.4 6.2 8.4-6.2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
          </span>
          <span class="ft-svc__info">
            <span class="ft-svc__ttl">{{ c.name }}</span>
            <span class="ft-svc__desc">{{ c.url }}</span>
          </span>
        </a>
      </template>
    </div>

    <div class="ft-side__ft">工作时间：周一至周六 8:30-18:00</div>
  </div>

  <!-- 二维码弹层 -->
  <div v-if="qrShow" class="ft-qr-mask" @click="qrShow = 0" />
  <div v-for="c in qrList" :key="'qr' + c.id" class="ft-qr" :style="{ display: qrShow === c.id ? 'block' : 'none' }">
    <button class="ft-qr__close" type="button" aria-label="关闭" @click="qrShow = 0">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
    </button>
    <h4 class="ft-qr__ttl">{{ Number(c.type) === 2 ? '微信客服' : 'QQ 客服' }}</h4>
    <div class="ft-qr__box">
      <img :src="c.img" :alt="c.name" />
    </div>
    <p class="ft-qr__tip">{{ Number(c.type) === 2 ? '扫码添加微信客服' : '扫码添加 QQ 客服' }}</p>
    <p v-if="Number(c.type) === 3 && c.url" class="ft-qr__sub">或直接添加 QQ：{{ c.url }}</p>
  </div>

  <div class="clear"></div>

  <!-- ================= Dark Prestige Footer ================= -->
  <footer class="dk-foot">
    <!-- 服务保障带 -->
    <div class="dk-foot__band">
      <div class="container dk-band">
        <span v-for="s in promises" :key="s.text" class="dk-band__item">
          <span class="dk-band__ico" v-html="s.icon"></span>
          <em class="dk-band__text">{{ s.text }}</em>
        </span>
      </div>
    </div>

    <!-- 核心内容区 -->
    <div class="container dk-foot__main">
      <!-- --foot-cols 用一级分类数量控制列数；至少留 4 列，避免首屏 footlist 未加载时列数抖动 -->
      <div class="dk-foot__grid" :style="{ '--foot-cols': Math.max(footColumns.length, 4) }">
        <!-- 一：品牌与联系 -->
        <div class="dk-brand">
          <NuxtLink to="/" class="dk-brand__logo" aria-label="电子元器件之家">
            <img :src="img('logo.png')" alt="电子元器件之家" />
          </NuxtLink>
          <p class="dk-brand__slogan">全球连接器现货极速交付</p>

          <a class="dk-brand__tel" :href="telLink">{{ telText }}</a>
          <p class="dk-brand__telcap">全国服务热线</p>

          <ul class="dk-brand__meta">
            <li>
              <span class="dk-brand__ico">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="M12 7v5.2l3.4 2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
              </span>
              <span class="dk-brand__label">工作时间</span>
              <span class="dk-brand__val">周一至周六 8:30-18:00</span>
            </li>
            <li>
              <span class="dk-brand__ico">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="m3.6 6.6 8.4 6.2 8.4-6.2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
              </span>
              <span class="dk-brand__label">邮箱</span>
              <a class="dk-brand__val dk-brand__val--link" :href="`mailto:${emailText}`">{{ emailText }}</a>
            </li>
            <li>
              <span class="dk-brand__ico">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /><circle cx="12" cy="10" r="2.6" fill="none" stroke="currentColor" stroke-width="1.6" /></svg>
              </span>
              <span class="dk-brand__label">地址</span>
              <span class="dk-brand__val">{{ addressText }}</span>
            </li>
          </ul>
        </div>

        <!-- 二 / 三：购物指南 等（数据驱动） -->
        <nav v-for="ft in footColumns" :key="ft.id" class="dk-links">
          <h3 class="dk-links__title">{{ ft.name }}</h3>
          <ul class="dk-links__list">
            <li v-for="fts in ft.list" :key="fts.id">
              <NuxtLink :to="`/help/${fts.id}`" :title="fts.title" target="_blank">{{ fts.title }}</NuxtLink>
            </li>
          </ul>
        </nav>

        <!-- 四：二维码 -->
        <div class="dk-qr">
          <div class="dk-qr__box">
            <img v-if="qrPic" :src="qrPic" :alt="qrName || '专属客服二维码'" loading="lazy" @error="onQrError" />
            <span v-else class="dk-qr__ph">暂无二维码</span>
            <span v-if="qrPic" class="dk-qr__wechat" aria-hidden="true">
              <svg viewBox="0 0 32 32">
                <path
                  fill="currentColor"
                  d="M12.4 5C7.2 5 3 8.4 3 12.6c0 2.4 1.4 4.5 3.6 5.9l-.9 2.7 3.1-1.6c.9.3 1.9.4 2.9.4h.6a6.6 6.6 0 0 1-.2-1.6c0-3.8 3.7-6.9 8.3-6.9h.6C20.3 8 16.7 5 12.4 5Zm-3.1 4.2a1.1 1.1 0 1 1 0 2.2 1.1 1.1 0 0 1 0-2.2Zm6.2 0a1.1 1.1 0 1 1 0 2.2 1.1 1.1 0 0 1 0-2.2Z"
                />
                <path
                  fill="currentColor"
                  d="M29 19.1c0-3.5-3.5-6.3-7.8-6.3s-7.8 2.8-7.8 6.3 3.5 6.3 7.8 6.3c.9 0 1.7-.1 2.5-.3l2.6 1.4-.7-2.3c1.9-1.2 3.4-3 3.4-5.1Zm-10.4-1a.9.9 0 1 1 0-1.9.9.9 0 0 1 0 1.9Zm5.2 0a.9.9 0 1 1 0-1.9.9.9 0 0 1 0 1.9Z"
                />
              </svg>
            </span>
          </div>
          <p class="dk-qr__tip">扫码添加专属客服</p>
          <p class="dk-qr__sub">一对一选型 · 现货报价</p>
        </div>
      </div>
    </div>

    <!-- 版权与资质 -->
    <div class="dk-foot__bottom">
      <div class="container">
        <div v-if="links.length" class="dk-friend">
          <span class="dk-friend__label">友情链接</span>
          <a
            v-for="l in links"
            :key="l.id"
            :href="l.url"
            :target="Number(l.target) === 1 ? '_blank' : '_self'"
            rel="noopener"
          >{{ l.name }}</a>
        </div>

        <div class="dk-legal">
          <p class="dk-legal__copy">
            <span>Copyright &copy; {{ year }} {{ conf.website_title || '电子元器件之家' }}</span>
            <a v-if="conf.icp_no" href="http://beian.miit.gov.cn" target="_blank" rel="noopener">{{ conf.icp_no }}</a>
          </p>
          <div class="dk-cert">
            <img
              v-for="n in ['1.png', '2.png', '3.png', '4.png']"
              :key="n"
              :src="img(n)"
              alt="资质认证"
              loading="lazy"
              @error="onCertError"
            />
          </div>
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
const { loggedIn, user } = useAuth()
const { config, cus, links, footlist, adv, conf, load } = useSite()
const year = new Date().getFullYear()
const sidebarOpen = ref(false)
const qrShow = ref(0)
const img = (n: string) => `/statics/home/default/image/${n}`

const qrList = computed(() => cus.value.filter((c: any) => [2, 3].includes(Number(c.type))))
// 海报 / 信息单：仅 管理员(1) / 运维(2) 可用
const isStaff = computed(() => [1, 2].includes(Number(user.value?.group_id || 0)))
const posterCount = computed(() => Number(config.value?.posterCount || user.value?.poster_count || 0))
const type2Cart = computed(() => Number(config.value?.type2Cart || 0))

function openQr(c: any) {
  qrShow.value = c.id
}

function backTop() {
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}

/* ---------- Dark Prestige Footer ---------- */
const promises = [
  {
    text: '品种齐全，购物轻松',
    icon: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7.5" height="7.5" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.5"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.5"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.5"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>'
  },
  {
    text: '多仓直发，极速配送',
    icon: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 7.5h10v8h-10z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="M12.5 10.5h4l3 3v2h-7z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="6.5" cy="17.5" r="1.8" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="16.5" cy="17.5" r="1.8" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>'
  },
  {
    text: '正品行货，精致服务',
    icon: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v5.5c0 4.3-3 8-7 9.5-4-1.5-7-5.2-7-9.5V6z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="m8.8 12 2.2 2.2 4.2-4.4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>'
  },
  {
    text: '天天低价，畅选无忧',
    icon: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 3H4.6a1.6 1.6 0 0 0-1.6 1.6V11l9.4 9.4a1.6 1.6 0 0 0 2.3 0l6.5-6.5a1.6 1.6 0 0 0 0-2.3z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="7.6" cy="7.6" r="1.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>'
  }
]

// 页脚帮助栏目：按后台「帮助中心」的一级分类全部展示，不再截断成 4 栏
const footColumns = computed(() => {
  // footlist 由 /api/webCommon/config 返回，接口异常时兜底为空数组
  return footlist.value || []
})

const telText = computed(() => String(conf.value?.tel || '').trim())
const telLink = computed(() => `tel:${telText.value.replace(/[^\d+]/g, '')}`)
const emailText = computed(() => String(conf.value?.email || '').trim())
const addressText = computed(() => String(conf.value?.address || '').trim())

// 微信客服二维码优先取客服配置里的微信项，退化到页脚广告位
const qrPic = computed(() => {
  const wx = (cus.value || []).find((c: any) => Number(c.type) === 2 && String(c.img || '').trim())
  if (wx) return wx.img
  const a = adv.value?.[5]
  return a && Number(a.status) === 1 ? a.pic_url : ''
})
const qrName = computed(() => {
  const wx = (cus.value || []).find((c: any) => Number(c.type) === 2 && String(c.img || '').trim())
  return wx?.name || ''
})

function onQrError(e: Event) {
  const el = e.target as HTMLImageElement
  el.style.visibility = 'hidden'
}
function onCertError(e: Event) {
  const el = e.target as HTMLImageElement
  el.style.visibility = 'hidden'
}

/* ---------- 客服未读角标 ---------- */
// 原理：聊天页把「已读水位」（身份:最大已读消息id）写在 localStorage['chatReadId']，
// 这里 15 秒一轮问聊天插件「水位之后还有几条发给我的」，>0 就在客服入口挂角标
const chatUnread = ref(0)
let chatTimer: ReturnType<typeof setInterval> | null = null

// chatWatermark：读取本地已读水位；没聊过返回空，表示无需查询
function chatWatermark(): { cid: string; after: number } {
  if (!import.meta.client) return { cid: '', after: 0 }
  // 取聊天页写入的水位串
  const raw = localStorage.getItem('chatReadId') || ''
  // 格式「身份:水位」，lastIndexOf 防止身份里含冒号（游客 id 不会，但稳妥）
  const i = raw.lastIndexOf(':')
  if (i <= 0) return { cid: '', after: 0 }
  // 拆出身份与水位
  return { cid: raw.slice(0, i), after: Number(raw.slice(i + 1)) || 0 }
}

// pollChatUnread：查询未读数并更新角标
async function pollChatUnread() {
  if (!import.meta.client) return
  // 读本地水位
  const { cid, after } = chatWatermark()
  // 没聊过（无水位）就不查，省请求
  if (!cid) {
    chatUnread.value = 0
    return
  }
  try {
    // 交给服务端按同一身份口径计数；身份对不上时服务端会返回 0
    const res: any = await $fetch('/addons/chat/index.Index/unread', { query: { cid, after } })
    chatUnread.value = Number(res?.data?.count || 0)
  } catch {
    // 静默失败，下一轮再查
  }
}

onMounted(() => {
  load()
  // 立即查一次，再 15 秒一轮
  pollChatUnread()
  chatTimer = setInterval(pollChatUnread, 15000)
  // 回到本页时立刻刷新一次
  document.addEventListener('visibilitychange', pollChatUnread)
  // 聊天页更新水位时跨标签页同步角标
  window.addEventListener('storage', pollChatUnread)
})
onBeforeUnmount(() => {
  // 清理定时器与监听
  if (chatTimer) clearInterval(chatTimer)
  document.removeEventListener('visibilitychange', pollChatUnread)
  window.removeEventListener('storage', pollChatUnread)
})
</script>

<style scoped>
/* ==================== 右侧浮动工具栏 ==================== */
.ft-dock {
  position: fixed;
  right: 0;
  top: 50%;
  z-index: 1200;
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 6px 0;
  transform: translateY(-50%);
  border-radius: var(--r-md) 0 0 var(--r-md);
  background: var(--c-card);
  box-shadow: 0 10px 34px rgba(11, 31, 51, 0.16);
}
.ft-item {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 3px;
  width: 62px;
  padding: 10px 4px;
  border: 0;
  background: transparent;
  color: var(--c-muted);
  font-family: inherit;
  font-size: 12px;
  text-decoration: none;
  cursor: pointer;
  transition: var(--ease);
}
.ft-item + .ft-item::before {
  content: '';
  position: absolute;
  left: 12px;
  right: 12px;
  top: 0;
  height: 1px;
  background: var(--c-line-2);
}
.ft-item__ico {
  display: inline-flex;
  width: 22px;
  height: 22px;
  color: var(--c-label);
  transition: var(--ease);
}
.ft-item__ico svg {
  width: 100%;
  height: 100%;
}
.ft-item__txt {
  line-height: 1.2;
}
.ft-item:hover,
.ft-item.is-on {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ft-item:hover .ft-item__ico,
.ft-item.is-on .ft-item__ico {
  color: var(--c-accent);
}
.ft-item__badge {
  position: absolute;
  top: 4px;
  right: 10px;
  min-width: 17px;
  height: 17px;
  padding: 0 4px;
  border-radius: var(--r-pill);
  background: var(--c-hot);
  color: #fff;
  font-size: 11px;
  font-weight: 600;
  line-height: 17px;
  text-align: center;
  font-variant-numeric: tabular-nums;
  box-shadow: 0 2px 6px rgba(217, 45, 32, 0.4);
}
.ft-item__badge font {
  font-size: inherit;
}

/* ---------- 快捷服务侧栏 ---------- */
.ft-side {
  position: fixed;
  right: -360px;
  top: 50%;
  z-index: 1210;
  width: 340px;
  max-width: calc(100vw - 70px);
  transform: translateY(-50%);
  border: 1px solid var(--c-line);
  border-right: 0;
  border-radius: var(--r-md) 0 0 var(--r-md);
  background: var(--c-card);
  box-shadow: -14px 0 46px rgba(11, 31, 51, 0.18);
  opacity: 0;
  visibility: hidden;
  overflow: hidden;
  transition: right 0.28s cubic-bezier(0.22, 0.61, 0.36, 1), opacity 0.24s ease, visibility 0.24s;
}
.ft-side.show {
  right: 0;
  opacity: 1;
  visibility: visible;
}
.ft-side__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 15px 18px;
  background: linear-gradient(135deg, var(--c-accent), var(--c-accent-dark));
  color: #fff;
}
.ft-side__hd h3 {
  margin: 0;
  padding: 0;
  border: 0;
  color: #fff;
  font-size: 15.5px;
  font-weight: 700;
}
.ft-side__close {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 26px;
  height: 26px;
  border: 0;
  border-radius: var(--r-sm);
  background: rgba(255, 255, 255, 0.14);
  color: #fff;
  cursor: pointer;
  transition: var(--ease);
}
.ft-side__close svg {
  width: 14px;
  height: 14px;
}
.ft-side__close:hover {
  background: rgba(255, 255, 255, 0.28);
  transform: none;
}
.ft-side__body {
  max-height: 56vh;
  padding: 8px;
  overflow-y: auto;
}
.ft-side__ft {
  padding: 11px 18px;
  border-top: 1px solid var(--c-line-2);
  border-radius: 0;
  background: var(--c-bg);
  color: var(--c-label);
  font-size: 12px;
}

/* ---------- 服务条目 ---------- */
.ft-svc {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  padding: 11px 12px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  font-family: inherit;
  text-align: left;
  text-decoration: none;
  cursor: pointer;
  transition: var(--ease);
}
.ft-svc + .ft-svc {
  border-bottom: 0;
}
.ft-svc:hover {
  background: var(--c-bg);
}
.ft-svc__ico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 38px;
  height: 38px;
  margin: 0;
  border-radius: var(--r-sm);
  color: #fff;
}
.ft-svc__ico svg {
  width: 20px;
  height: 20px;
}
.ft-svc__ico--chat {
  background: linear-gradient(135deg, var(--c-accent), var(--c-accent-dark));
}
.ft-svc__ico--wx {
  background: #07c160;
}
.ft-svc__ico--qq {
  background: #12b7f5;
}
.ft-svc__ico--tel {
  background: var(--c-hot);
}
.ft-svc__ico--mail {
  background: #7c5cd6;
}
.ft-svc__info {
  display: flex;
  flex-direction: column;
  gap: 3px;
  flex: 1 1 auto;
  min-width: 0;
}
.ft-svc__ttl {
  overflow: hidden;
  color: var(--c-ink);
  font-size: 14px;
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ft-svc__desc {
  overflow: hidden;
  margin: 0;
  color: var(--c-label);
  font-size: 12.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ft-svc__badge {
  flex: 0 0 auto;
  min-width: 17px;
  height: 17px;
  padding: 0 4px;
  border-radius: var(--r-pill);
  background: var(--c-hot);
  color: #fff;
  font-size: 11px;
  font-weight: 600;
  line-height: 17px;
  text-align: center;
  font-variant-numeric: tabular-nums;
  box-shadow: 0 2px 6px rgba(217, 45, 32, 0.4);
}
.ft-svc__arrow {
  display: inline-flex;
  flex: 0 0 auto;
  width: 15px;
  height: 15px;
  color: var(--c-line);
  transition: var(--ease);
}
.ft-svc__arrow svg {
  width: 100%;
  height: 100%;
}
.ft-svc:hover .ft-svc__arrow {
  color: var(--c-accent);
  transform: translateX(2px);
}

/* ---------- 二维码弹层 ---------- */
/* 旧主题的 .qrcode-popup 已不再复用，定位/遮罩全部由这里自己给 */
.ft-qr-mask {
  position: fixed;
  inset: 0;
  z-index: 1300;
  background: rgba(8, 14, 24, 0.48);
  backdrop-filter: blur(2px);
  -webkit-backdrop-filter: blur(2px);
}
.ft-qr {
  position: fixed;
  left: 50%;
  top: 50%;
  z-index: 1310;
  width: 300px;
  transform: translate(-50%, -50%);
  padding: 24px 24px 20px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: 0 22px 60px rgba(11, 31, 51, 0.24);
  text-align: center;
}
.ft-qr__close {
  position: absolute;
  top: 12px;
  right: 14px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 26px;
  height: 26px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-label);
  cursor: pointer;
  transition: var(--ease);
}
.ft-qr__close svg {
  width: 14px;
  height: 14px;
}
.ft-qr__close:hover {
  background: var(--c-hot-soft);
  color: var(--c-hot);
}
.ft-qr__ttl {
  margin: 0 0 16px;
  color: var(--c-ink);
  font-size: 15.5px;
  font-weight: 700;
}
.ft-qr__box {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 170px;
  height: 170px;
  padding: 8px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
}
.ft-qr__box img {
  display: block;
  width: 100%;
  height: 100%;
  margin: 0;
  object-fit: contain;
}
.ft-qr__tip {
  margin: 14px 0 0;
  color: var(--c-muted);
  font-size: 13px;
}
.ft-qr__sub {
  margin: 5px 0 0;
  color: var(--c-label);
  font-size: 12.5px;
}

/* ==================== Dark Prestige Footer ==================== */
.dk-foot {
  /* 复用全局深色区令牌，保证页脚与其它深色模块一致 */
  --dk-bg: var(--c-dark, var(--c-ink));
  --dk-line: var(--c-dark-line, rgba(148, 163, 184, 0.16));
  --dk-ink: var(--c-dark-ink);
  --dk-muted: var(--c-dark-muted);
  --dk-dim: var(--c-dark-dim, var(--c-muted));
  --dk-accent: var(--c-accent-light);

  position: relative;
  margin-top: 40px;
  background: var(--dk-bg);
  color: var(--dk-ink);
  font-size: 14px;
  line-height: 1.7;
  isolation: isolate;
}
.dk-foot::before {
  content: '';
  position: absolute;
  inset: 0;
  background:
    radial-gradient(60% 120% at 12% 0%, rgba(56, 189, 248, 0.1), transparent 70%),
    radial-gradient(50% 100% at 92% 100%, rgba(124, 58, 237, 0.1), transparent 70%);
  pointer-events: none;
}
.dk-foot a {
  color: inherit;
  text-decoration: none;
}
.dk-foot .container {
  position: relative;
  z-index: 1;
}

/* ---------- 服务保障带 ---------- */
.dk-foot__band {
  border-bottom: 1px solid var(--dk-line);
}
.dk-band {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
  padding-top: 22px;
  padding-bottom: 22px;
}
.dk-band__item {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  color: var(--dk-muted);
  transition: color 0.25s ease;
}
.dk-band__item:hover {
  color: var(--dk-ink);
}
.dk-band__ico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 26px;
  height: 26px;
}
.dk-band__ico svg {
  width: 100%;
  height: 100%;
  display: block;
}
.dk-band__text {
  font-style: normal;
  font-size: 13.5px;
  letter-spacing: 1px;
}

/* ---------- 核心内容区 ---------- */
.dk-foot__main {
  padding-top: 44px;
  padding-bottom: 36px;
}
.dk-foot__grid {
  display: grid;
  grid-template-columns: 320px repeat(var(--foot-cols, 4), minmax(0, 1fr)) 190px;
  gap: 32px;
}

/* 一：品牌与联系 */
.dk-brand__logo {
  display: inline-block;
}
/* Logo 保持图片原始颜色，不做反相/去色处理 */
.dk-brand__logo img {
  display: block;
  width: 208px;
  height: auto;
}
.dk-brand__slogan {
  margin: 12px 0 0;
  color: var(--dk-muted);
  font-size: 13.5px;
  letter-spacing: 0.04em;
}
.dk-brand__tel {
  display: inline-block;
  margin-top: 18px;
  color: #fff;
  font-family: var(--font-mono);
  font-size: 29.5px;
  font-weight: 700;
  letter-spacing: -0.01em;
  font-variant-numeric: tabular-nums;
  line-height: 1.15;
  transition: color 0.25s ease;
}
.dk-brand__tel:hover {
  color: var(--dk-accent);
}
.dk-brand__telcap {
  margin: 6px 0 0;
  color: var(--dk-dim);
  font-size: 12.5px;
  letter-spacing: 0.12em;
}
.dk-brand__meta {
  margin: 22px 0 0;
  padding: 0;
  list-style: none;
}
.dk-brand__meta li {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin-bottom: 9px;
  color: var(--dk-muted);
  font-size: 13px;
  line-height: 1.6;
}
.dk-brand__meta li:last-child {
  margin-bottom: 0;
}
.dk-brand__meta .dk-brand__ico {
  width: 15px;
  height: 15px;
  margin-top: 3px;
  color: var(--dk-dim);
}
.dk-brand__label {
  flex: 0 0 auto;
  color: var(--dk-dim);
}
.dk-brand__val {
  color: var(--dk-muted);
  word-break: break-all;
}
.dk-brand__val--link:hover {
  color: var(--dk-accent);
}

/* 二 / 三：链接栏 */
.dk-links__title {
  position: relative;
  margin: 0 0 16px;
  padding-bottom: 10px;
  color: #fff;
  font-size: 15.5px;
  font-weight: 700;
  letter-spacing: 0.02em;
}
.dk-links__title::after {
  content: '';
  position: absolute;
  left: 0;
  bottom: 0;
  width: 22px;
  height: 2px;
  border-radius: 2px;
  background: var(--dk-accent);
}
.dk-links__list {
  margin: 0;
  padding: 0;
  list-style: none;
}
.dk-links__list li {
  line-height: 2.5;
}
.dk-links__list a {
  position: relative;
  display: inline-block;
  max-width: 100%;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
  vertical-align: bottom;
  color: var(--dk-muted);
  font-size: 13.5px;
  transition: color 0.25s ease;
}
.dk-links__list a::after {
  content: '';
  position: absolute;
  left: 0;
  bottom: 2px;
  width: 100%;
  height: 1px;
  background: var(--dk-accent);
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.28s cubic-bezier(0.22, 0.61, 0.36, 1);
}
.dk-links__list a:hover {
  color: #fff;
}
.dk-links__list a:hover::after {
  transform: scaleX(1);
}

/* 四：二维码 */
.dk-qr {
  text-align: center;
}
.dk-qr__box {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 148px;
  height: 148px;
  padding: 10px;
  border: 1px solid rgba(226, 232, 240, 0.28);
  border-radius: var(--r-md);
  background: rgba(248, 250, 252, 0.06);
  backdrop-filter: blur(6px);
  transition: border-color 0.25s ease, background 0.25s ease;
}
.dk-qr__box:hover {
  border-color: rgba(226, 232, 240, 0.5);
  background: rgba(248, 250, 252, 0.1);
}
.dk-qr__box img {
  display: block;
  width: 100%;
  height: 100%;
  border-radius: var(--r-sm);
  object-fit: contain;
  background: #fff;
}
.dk-qr__ph {
  color: var(--dk-dim);
  font-size: 12.5px;
}
.dk-qr__wechat {
  position: absolute;
  right: -8px;
  bottom: -8px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 50%;
  border: 2px solid var(--dk-bg);
  background: #07c160;
  color: #fff;
  box-shadow: 0 6px 16px rgba(7, 193, 96, 0.4);
}
.dk-qr__wechat svg {
  width: 19px;
  height: 19px;
  display: block;
}
.dk-qr__tip {
  margin: 14px 0 0;
  color: var(--dk-ink);
  font-size: 13px;
  font-weight: 600;
}
.dk-qr__sub {
  margin: 4px 0 0;
  color: var(--dk-dim);
  font-size: 12px;
}

/* ---------- 版权与资质 ---------- */
.dk-foot__bottom {
  border-top: 1px solid var(--dk-line);
  padding: 18px 0 22px;
}
.dk-friend {
  display: flex;
  align-items: baseline;
  gap: 12px;
  flex-wrap: wrap;
  padding-bottom: 14px;
  border-bottom: 1px solid rgba(148, 163, 184, 0.09);
}
.dk-friend__label {
  flex: 0 0 auto;
  color: var(--dk-dim);
  font-size: 12px;
}
.dk-friend a {
  color: var(--dk-dim);
  font-size: 12px;
  transition: color 0.25s ease;
}
.dk-friend a:hover {
  color: var(--dk-muted);
}

.dk-legal {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  flex-wrap: wrap;
  padding-top: 16px;
}
.dk-legal__copy {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  margin: 0;
  color: var(--dk-dim);
  font-size: 13px;
}
.dk-legal__copy a {
  color: var(--dk-dim);
  transition: color 0.25s ease;
}
.dk-legal__copy a:hover {
  color: var(--dk-muted);
}

/* 资质认证：保持图片原始颜色，不做反相/去色处理 */
.dk-cert {
  display: flex;
  align-items: center;
  gap: 18px;
  flex-wrap: wrap;
}
.dk-cert img {
  display: block;
  height: 34px;
  width: auto;
}

/* ---------- 响应式 ---------- */
@media (max-width: 1400px) {
  .dk-foot__grid {
    /* auto-fit + 最小 130px：栏目多时自动换行，不会把第 5 栏挤进二维码位置 */
    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    row-gap: 34px;
  }
  .dk-brand {
    grid-column: 1 / -1;
  }
  .dk-qr {
    grid-column: 1 / -1;
  }
}
@media (max-width: 900px) {
  .dk-foot__grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .dk-qr {
    grid-column: 1 / -1;
  }
  .dk-band {
    justify-content: flex-start;
    gap: 14px 28px;
  }
  .dk-legal {
    justify-content: flex-start;
  }
}
@media (max-width: 560px) {
  .dk-foot__grid {
    grid-template-columns: 1fr;
  }
  .dk-brand__tel {
    font-size: 25.5px;
  }
  .ft-item {
    width: 52px;
    padding: 8px 2px;
  }
  .ft-item__txt {
    display: none;
  }
}
</style>
