<template>
  <!-- ================= 首屏：主轮播 + 活动推广位 + 用户/公告/快捷入口 ================= -->
  <section class="ix-hero">
    <div class="container ix-hero__grid">

      <nav ref="navRef" class="ix-cats">
        <div class="ix-cats__head">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          <h2>全部分类</h2>
        </div>

        <ul class="ix-cats__list">
          <!-- 首屏平铺核心分类 + 按可用高度补足的后续分类（不重复），均支持悬浮展开子分类 -->
          <li
            v-for="vo in cateShow"
            :key="vo.id"
            class="ix-cats__item"
            :class="{ 'is-open': activeCate === vo.id }"
            @mouseenter="openCate(vo.id)"
            @mouseleave="closeCate"
          >
            <NuxtLink class="ix-cats__link" :to="`/cate/${vo.id}`">
              <span class="ix-cats__icon" v-html="cateIcon(cateName(vo.name))"></span>
              <span class="ix-cats__name">{{ cateName(vo.name) }}</span>
              <span class="ix-cats__tag num">{{ Number(vo.amount || 0) }}</span>
            </NuxtLink>

            <div v-if="vo.children && vo.children.length" class="ix-cats__menu">
              <div class="ix-cats__menuhead">
                <NuxtLink :to="`/cate/${vo.id}`">{{ cateName(vo.name) }}</NuxtLink>
                <span class="ix-cats__menucount">{{ Number(vo.amount || 0) }} 款现货</span>
              </div>
              <ul class="ix-cats__sub">
                <li v-for="v in vo.children" :key="v.id">
                  <NuxtLink :to="`/cate/${v.id}`">{{ v.name }}</NuxtLink>
                </li>
              </ul>
            </div>
          </li>
        </ul>

        <div v-if="cateRest.length" class="ix-cats__more">
          <NuxtLink class="ix-cats__morelink" to="/cate/cates">
            <span>查看更多分类</span>
            <span class="ix-cats__morecount num">+{{ cateRest.length }}</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </NuxtLink>
          <div class="ix-cats__all">
            <NuxtLink v-for="v in cateRest" :key="v.id" :to="`/cate/${v.id}`" class="ix-cats__allitem">
              <span class="ix-cats__icon" v-html="cateIcon(cateName(v.name))"></span>
              <span class="ix-cats__name">{{ cateName(v.name) }}</span>
              <span class="ix-cats__tag num">{{ Number(v.amount || 0) }}</span>
            </NuxtLink>
          </div>
        </div>
      </nav>

      <!-- 左：主 Banner 轮播（后台「网站轮播」，无图时用内置文案） -->
      <div
        class="ix-carousel"
        @mouseenter="bannerPaused = true"
        @mouseleave="bannerPaused = false"
      >
        <div class="ix-carousel__slides">
          <div
            v-for="(b, bi) in bannerSlides"
            :key="bi"
            class="ix-slide"
            :class="{ 'is-active': bi === bannerIdx }"
            :aria-hidden="bi !== bannerIdx"
          >
            <!-- 图片轮播 -->
            <a
              v-if="b.kind === 'image'"
              class="ix-slide__pic"
              :href="b.to"
              :target="b.external ? '_blank' : '_self'"
              rel="noopener"
            >
              <img :src="b.img" :alt="b.title || '轮播图'" :data-slide="bi" @error="onBannerImgError($event, bi)" />
            </a>

            <!-- 内置文案轮播：电路网格背景 + 主标语 -->
            <div v-else class="ix-slide__body">
              <svg class="ix-slide__art" viewBox="0 0 1200 480" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <defs>
                  <linearGradient id="ixc-trace" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#ffffff" stop-opacity=".28" />
                    <stop offset="100%" stop-color="#ffffff" stop-opacity=".06" />
                  </linearGradient>
                  <radialGradient id="ixc-glow" cx="78%" cy="30%" r="55%">
                    <stop offset="0%" stop-color="#ffffff" stop-opacity=".22" />
                    <stop offset="100%" stop-color="#ffffff" stop-opacity="0" />
                  </radialGradient>
                </defs>
                <g stroke="url(#ixc-trace)" fill="none" stroke-width="1.6" stroke-linecap="round">
                  <path d="M110 60h190l70 70h240" />
                  <path d="M110 150h130l60 60h310l60-60h190" />
                  <path d="M110 300h210l80-80h300" />
                  <path d="M110 420h170l90 70h350l90-70h170" />
                  <path d="M990 60v120l-70 70v130" />
                  <path d="M1090 120v160l-80 80v120" />
                </g>
                <g fill="#ffffff" fill-opacity=".55">
                  <circle cx="110" cy="60" r="4" /><circle cx="610" cy="130" r="4" />
                  <circle cx="110" cy="300" r="4" /><circle cx="990" cy="60" r="4" />
                  <circle cx="1090" cy="120" r="4" /><circle cx="390" cy="490" r="4" />
                </g>
                <g stroke="url(#ixc-trace)" fill="none" stroke-width="1.4">
                  <rect x="620" y="90" width="92" height="82" rx="8" />
                  <rect x="480" y="380" width="120" height="90" rx="8" />
                  <rect x="830" y="330" width="82" height="82" rx="8" />
                </g>
                <circle cx="940" cy="150" r="270" fill="url(#ixc-glow)" />
              </svg>

              <div class="ix-slide__inner">
                <span class="ix-slide__eyebrow">{{ b.eyebrow }}</span>
                <component :is="bi === 0 ? 'h1' : 'div'" class="ix-slide__title" v-html="b.title" />
                <p class="ix-slide__desc">{{ b.desc }}</p>

                <div class="ix-slide__cta">
                  <NuxtLink class="ix-slide__btn" :to="b.primaryTo">
                    {{ b.primaryText }}
                    <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                  </NuxtLink>
                  <NuxtLink class="ix-slide__btn is-ghost" :to="b.ghostTo">{{ b.ghostText }}</NuxtLink>
                </div>

                <div class="ix-slide__stats">
                  <template v-for="(s, si) in b.stats" :key="si">
                    <span v-if="si" class="ix-slide__sep" aria-hidden="true" />
                    <div class="ix-slide__stat">
                      <b>{{ s.num }}<sup>{{ s.sup }}</sup></b>
                      <span>{{ s.label }}</span>
                    </div>
                  </template>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- 左右切换箭头 -->
        <button class="ix-carousel__nav is-prev" type="button" aria-label="上一张" @click="prevBanner">
          <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </button>
        <button class="ix-carousel__nav is-next" type="button" aria-label="下一张" @click="nextBanner">
          <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </button>

        <!-- 底部指示点 -->
        <div class="ix-carousel__dots">
          <button
            v-for="(b, bi) in bannerSlides"
            :key="bi"
            type="button"
            class="ix-carousel__dot"
            :class="{ 'is-active': bi === bannerIdx }"
            :aria-label="`切换到第 ${bi + 1} 屏`"
            @click="goBanner(bi)"
          />
        </div>
      </div>

      <!-- 中：活动推广位 x3 -->
      <div class="ix-promos">
        <NuxtLink
          v-for="(p, pi) in promoCards"
          :key="p.title"
          class="ix-promo"
          :class="`is-t${pi % 3}`"
          :to="p.to"
        >
          <span class="ix-promo__ico" v-html="p.icon"></span>
          <span class="ix-promo__txt">
            <b>{{ p.title }}</b>
            <em>{{ p.desc }}</em>
          </span>
          <span class="ix-promo__go">
            立即查看
            <svg width="12" height="12" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </span>
        </NuxtLink>
      </div>

      <!-- 右：用户面板（欢迎语 / 公告 tabs / 快捷入口） -->
      <aside class="ix-panel">
        <div class="ix-panel__user">
          <span class="ix-panel__avatar">
            <!-- 头像：登录且后端返回了 avatar 地址时显示真实头像，否则保留默认小人图标 -->
            <img v-if="loggedIn && user?.avatar" :src="user.avatar" alt="" />
            <svg v-else width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8.6" r="3.7" fill="none" stroke="currentColor" stroke-width="1.7" /><path d="M4.8 20c.6-3.6 3.7-5.6 7.2-5.6s6.6 2 7.2 5.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
          </span>
          <div class="ix-panel__hello">
            <p class="ix-panel__hi">
              hi，<b>{{ loggedIn ? (user?.nickname || user?.name || '会员') : '欢迎来到' }}</b>
              <a v-if="loggedIn" class="ix-panel__logout" href="javascript:;" @click="logout('/')">退出</a>
            </p>
            <p class="ix-panel__sub">{{ loggedIn ? '会员中心已就绪' : '电子元器件之家 · 登录享专属价格' }}</p>
          </div>
        </div>

        <div class="ix-panel__links">
          <template v-if="loggedIn">
            <NuxtLink to="/user/order">我的订单</NuxtLink>
            <i aria-hidden="true"></i>
            <NuxtLink to="/user/purchase">我的采购</NuxtLink>
            <i aria-hidden="true"></i>
            <NuxtLink to="/user">用户中心</NuxtLink>
          </template>
          <template v-else>
            <NuxtLink class="ix-panel__btn" to="/login">登录</NuxtLink>
            <NuxtLink class="ix-panel__btn is-reg" to="/register">注册</NuxtLink>
          </template>
        </div>

        <div class="ix-panel__notice">
          <div class="ix-tabs">
            <button
              v-for="t in panelTabs"
              :key="t.key"
              type="button"
              class="ix-tabs__item"
              :class="{ 'is-active': panelTab === t.key }"
              @click="panelTab = t.key"
            >{{ t.label }}</button>
            <NuxtLink class="ix-tabs__more" to="/article">
              更多
              <svg width="11" height="11" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </NuxtLink>
          </div>
          <ul class="ix-panel__newslist">
            <li v-for="n in panelNews" :key="n.id">
              <NuxtLink :to="n.to" rel="nofollow" :title="n.title">{{ n.title }}</NuxtLink>
            </li>
          </ul>
        </div>

        <ul class="ix-grid">
          <li v-for="q in panelQuickVisible" :key="q.text">
            <NuxtLink :to="q.to">
              <span class="ix-grid__ico" :style="{ color: q.color, background: q.bg }" v-html="q.icon"></span>
              <span class="ix-grid__txt">{{ q.text }}</span>
            </NuxtLink>
          </li>
        </ul>
      </aside>
    </div>
  </section>
  <div class="clear"></div>

  <!-- 爆款推荐 -->
  <section class="hot-rec">
    <div class="container">
      <header class="hot-rec__head">
        <div class="hot-rec__lead">
          <h2 class="hot-rec__title">爆款推荐</h2>
          <div class="hot-rec__tabs">
            <button
              v-for="a in cArray"
              :key="a.cid"
              class="hot-tab"
              :class="{ 'is-active': activeCid === a.cid }"
              type="button"
              @click="activeCid = a.cid"
            >{{ a.name }}</button>
          </div>
        </div>
        <div class="hot-rec__sort">
          <label for="hot-sort">排序</label>
          <select id="hot-sort" v-model="hotSort">
            <option value="default">默认</option>
            <option value="sales-desc">销量优先</option>
            <option value="price-asc">价格从低到高</option>
            <option value="price-desc">价格从高到低</option>
          </select>
        </div>
      </header>

      <div v-if="hotList.length" class="hot-grid">
        <div v-for="l in hotList" :key="l.id" class="hot-card">
          <span v-if="hotBadge(l)" class="hot-card__badge" :class="`is-${hotBadge(l) === '热销' ? 'hot' : 'stock'}`">{{ hotBadge(l) }}</span>

          <NuxtLink class="hot-card__media" :to="`/goods/${l.id}`" :title="l.name">
            <img v-if="l.pic" :src="cardImage(l)" :alt="l.name" loading="lazy" @error="onHotImgError">
            <svg v-else class="hot-card__ph" viewBox="0 0 100 100" aria-hidden="true">
              <rect x="12" y="20" width="76" height="60" rx="8" fill="none" stroke="#cbd5e1" stroke-width="2" />
              <circle cx="36" cy="42" r="7" fill="none" stroke="#cbd5e1" stroke-width="2" />
              <path d="M18 72l20-20 14 14 12-12 20 20" fill="none" stroke="#cbd5e1" stroke-width="2" stroke-linejoin="round" />
            </svg>
          </NuxtLink>

          <div class="hot-card__body">
            <NuxtLink class="hot-card__name" :to="`/goods/${l.id}`" :title="l.name">{{ l.name }}</NuxtLink>
            <p class="hot-card__sku sku">{{ l.sku }}</p>
          </div>

          <div class="hot-card__foot">
            <span class="hot-card__price num">
              <template v-if="Number(l.price) > 0"><i>￥</i>{{ l.price }}</template>
              <template v-else>面议</template>
            </span>
            <NuxtLink class="hot-card__add" :to="`/goods/${l.id}`" :aria-label="`查看 ${l.name}`">
              <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                <path d="M3 4h2.2l2.3 11.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 2-1.6L21 7H6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                <circle cx="10" cy="20" r="1.6" fill="currentColor" />
                <circle cx="17.5" cy="20" r="1.6" fill="currentColor" />
              </svg>
            </NuxtLink>
          </div>

          <div class="hot-card__ghost">
            <NuxtLink class="hot-ghost is-primary" :to="`/goods/${l.id}`">查看详情</NuxtLink>
            <NuxtLink class="hot-ghost" :to="`/goods/${l.id}`">查看规格书</NuxtLink>
          </div>
        </div>
      </div>
      <div v-else class="hot-grid">
        <div v-for="n in 12" :key="n" class="hot-card is-skeleton">
          <div class="skeleton hot-card__media"></div>
          <div class="hot-card__body">
            <div class="skeleton" style="height:16px;width:80%"></div>
            <div class="skeleton" style="height:12px;width:50%;margin-top:8px"></div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <div class="clear"></div>


  <!-- 动态集市流：热门采购 / 热门供应 -->
  <section class="mk-flow">
    <div class="container">
      <div class="mk-flow__grid">
        <!-- 热门采购 -->
        <div class="mk-col">
          <header class="mk-col__head">
            <div class="mk-col__ttl">
              <span class="mk-col__bar is-buy"></span>
              <h2>热门采购</h2>
              <span class="mk-col__cnt num">{{ purlist.length }}</span>
            </div>
            <NuxtLink class="mk-col__pub" :to="loggedIn ? '/user/purchase' : '/login'">
              我要发布
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </NuxtLink>
          </header>

          <ul v-if="purlist.length" class="mk-list">
            <li v-for="p in purlist.slice(0, 6)" :key="p.id" class="mk-item">
              <NuxtLink class="mk-item__link" :to="`/purchase/${p.id}`">
                <span class="mk-item__sku sku">{{ purSku(p) || '暂无料号' }}</span>
                <div class="mk-item__body">
                  <p class="mk-item__name" :title="p.title">{{ p.title }}</p>
                  <div class="mk-item__tags">
                    <span class="mk-tag">数量 <b class="num">{{ p.num }}</b></span>
                    <span v-if="p.ctime" class="mk-tag">截止 <b class="num">{{ p.ctime }}</b></span>
                    <span v-if="isUrgent(p.ctime)" class="mk-tag mk-tag--urgent"><i></i>急</span>
                  </div>
                </div>
                <span class="mk-item__act mk-item__act--quote">
                  立即报价
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </span>
              </NuxtLink>
            </li>
          </ul>
          <ul v-else class="mk-list">
            <li v-for="i in 6" :key="i" class="mk-item mk-item--skel"><span class="skeleton" /></li>
          </ul>

          <NuxtLink class="mk-more" to="/purchase">
            <span>查看更多采购</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </NuxtLink>
        </div>

        <!-- 热门供应 -->
        <div class="mk-col">
          <header class="mk-col__head">
            <div class="mk-col__ttl">
              <span class="mk-col__bar is-sell"></span>
              <h2>热门供应</h2>
              <span class="mk-col__cnt num">{{ suplist.length }}</span>
            </div>
            <NuxtLink class="mk-col__pub" :to="loggedIn ? '/user/supply' : '/login'">
              我要发布
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </NuxtLink>
          </header>

          <ul v-if="suplist.length" class="mk-list">
            <li v-for="p in suplist.slice(0, 6)" :key="p.id" class="mk-item">
              <NuxtLink class="mk-item__link" :to="`/supply/${p.id}`">
                <span class="mk-item__sku sku">{{ supSku(p) }}</span>
                <div class="mk-item__body">
                  <p class="mk-item__name" :title="p.title">{{ p.title }}</p>
                  <div class="mk-item__tags">
                    <span class="mk-tag">数量 <b class="num">{{ p.num }}</b></span>
                    <span v-if="Number(p.price) > 0" class="mk-tag mk-tag--stock">现货</span>
                    <span v-else class="mk-tag">期货</span>
                  </div>
                </div>
                <span class="mk-item__act">
                  <span v-if="Number(p.price) > 0" class="mk-price num"><i>¥</i>{{ money(p.price) }}</span>
                  <span v-else class="mk-price mk-price--ask">面议</span>
                  <em>查看</em>
                </span>
              </NuxtLink>
            </li>
          </ul>
          <ul v-else class="mk-list">
            <li v-for="i in 6" :key="i" class="mk-item mk-item--skel"><span class="skeleton" /></li>
          </ul>

          <NuxtLink class="mk-more" to="/supply/list">
            <span>查看更多供应</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </NuxtLink>
        </div>
      </div>
    </div>
  </section>
  <div class="clear"></div>

  <!-- 实时数据信任墙：最新成交 / 品牌商 / 最新入驻会员 -->
  <section class="tw-wall">
    <div class="container">
      <div class="tw-wall__grid">
        <!-- 最新成交：垂直无缝走马灯 -->
        <article class="tw-card tw-card--deal">
          <header class="tw-card__head">
            <h2 class="tw-card__ttl"><b>最新成交</b><span>真实 · 诚信 · 可靠</span></h2>
            <span class="tw-live"><i></i>实时</span>
          </header>
          <div class="tw-marquee">
            <div class="tw-marquee__track" :style="{ '--dur': dealDuration }">
              <div v-for="(b, k) in dealLoop" :key="k" class="tw-deal">
                <span class="tw-deal__tel sku">{{ b.tel }}</span>
                <span class="tw-deal__mid">刚刚采购了 <b class="sku">{{ b.sku }}</b></span>
                <span class="tw-deal__qty">数量 <b class="num">{{ b.num }}</b> PCS</span>
                <span class="tw-deal__amt num">¥{{ b.price }}</span>
              </div>
            </div>
          </div>
        </article>

        <!-- 品牌商 -->
        <article class="tw-card">
          <header class="tw-card__head">
            <h2 class="tw-card__ttl"><b>品牌商</b></h2>
            <NuxtLink class="tw-card__more" to="/apply">成为商家</NuxtLink>
          </header>
          <ul v-if="storelist.length" class="tw-list">
            <li v-for="b in storelist.slice(0, 7)" :key="b.id" class="tw-row">
              <NuxtLink class="tw-row__link" :to="`/store/${b.id}`">
                <span class="tw-row__logo">{{ (b.name || '商').slice(0, 1) }}</span>
                <span class="tw-row__main">
                  <span class="tw-row__name" :title="b.name">{{ b.name }}</span>
                  <span class="tw-row__meta sku">入驻 {{ fmtDate(b.create_time) }}</span>
                </span>
                <svg class="tw-row__go" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
              </NuxtLink>
            </li>
          </ul>
          <div v-else class="tw-empty">暂无入驻商家</div>
        </article>

        <!-- 最新入驻会员 -->
        <article class="tw-card">
          <header class="tw-card__head">
            <h2 class="tw-card__ttl"><b>最新入驻会员</b></h2>
            <NuxtLink class="tw-card__more" to="/register">成为会员</NuxtLink>
          </header>
          <ul v-if="brandlist.length" class="tw-list">
            <li v-for="b in brandlist.slice(0, 7)" :key="b.id" class="tw-row">
              <span class="tw-row__link tw-row__link--static">
                <span class="tw-row__ava">{{ (b.nickname || '会').slice(0, 1) }}</span>
                <span class="tw-row__main">
                  <span class="tw-row__name" :title="b.nickname">{{ b.nickname }}</span>
                  <span class="tw-row__meta sku">{{ b.name }}</span>
                </span>
              </span>
            </li>
          </ul>
          <div v-else class="tw-empty">暂无入驻会员</div>
        </article>
      </div>
    </div>
  </section>
  <div class="clear"></div>

  <template v-if="adv[4] && Number(adv[4].status) === 1">
    <a :href="adv[4].target_url || 'javascript:;'" target="_blank" :title="adv[4].name">
      <img style="margin:30px auto 0 auto" :src="adv[4].pic_url" :alt="adv[4].name" />
    </a>
  </template>
  <div class="clear"></div>

  <!-- 热门品牌 / 合作伙伴：无限流光轨道 -->
  <section
    class="brand-flow"
    id="index6"
    :style="{ '--gx': glow.x + '%', '--gy': glow.y + '%' }"
    @mousemove="onBrandMove"
  >
    <div class="brand-flow__glow" aria-hidden="true">
      <span class="brand-flow__blob is-a" :style="blobA" />
      <span class="brand-flow__blob is-b" :style="blobB" />
    </div>
    <div class="container brand-flow__inner">
      <header class="brand-flow__head">
        <div class="brand-flow__tabs">
          <button
            class="brand-flow__tab"
            :class="{ 'is-active': brandFocus === 1 }"
            type="button"
            @click="brandFocus = 1"
          >热门品牌</button>
          <button
            class="brand-flow__tab"
            :class="{ 'is-active': brandFocus === 2 }"
            type="button"
            @click="brandFocus = 2"
          >合作伙伴</button>
        </div>
        <NuxtLink class="brand-flow__more" to="/partner">
          MORE
          <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true">
            <path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </NuxtLink>
      </header>

      <div v-if="hotbrand.length" class="brand-row" :class="{ 'is-dim': brandFocus !== 1 }">
        <div class="brand-track">
          <a
            v-for="(b, i) in marqueeA"
            :key="`ba${i}`"
            class="brand-badge"
            :href="b.url || 'javascript:;'"
            target="_blank"
            rel="noopener"
            :title="b.name"
            :style="{ '--brand': brandColor(b.name) }"
          >
            <img :src="b.pic" :alt="b.name" loading="lazy" width="120" height="36" @error="onBrandImgError($event, b.name)">
          </a>
        </div>
      </div>

      <div v-if="huoban.length" class="brand-row brand-row--reverse" :class="{ 'is-dim': brandFocus !== 2 }">
        <div class="brand-track">
          <a
            v-for="(b, i) in marqueeB"
            :key="`bb${i}`"
            class="brand-badge"
            :href="b.url || 'javascript:;'"
            target="_blank"
            rel="noopener"
            :title="b.name"
            :style="{ '--brand': brandColor(b.name) }"
          >
            <img :src="b.pic" :alt="b.name" loading="lazy" width="120" height="36" @error="onBrandImgError($event, b.name)">
          </a>
        </div>
      </div>
    </div>
  </section>
  <div class="clear"></div>


  <!-- 行业新闻：杂志头版 -->
  <section class="news-mag" id="index7">
    <div class="container">
      <header class="news-mag__head">
        <h2 class="news-mag__title">行业新闻</h2>
        <NuxtLink class="news-mag__more" to="/article">
          MORE
          <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true">
            <path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </NuxtLink>
      </header>

      <div v-if="newsHero" class="news-mag__grid">
        <NuxtLink class="news-hero" :to="`/article/${newsHero.id}`">
          <div class="news-hero__media">
            <img :src="newsHero.img || noPic" :alt="newsHero.title" @error="onNewsImgError">
            <span class="news-hero__tag">头条</span>
          </div>
          <div class="news-hero__shade">
            <h3 class="news-hero__title">{{ newsHero.title }}</h3>
            <p class="news-hero__desc">{{ newsHero.desc }}</p>
            <div class="news-hero__meta">
              <span class="news-hero__cate">{{ newsHero.cate_name || '行业新闻' }}</span>
              <time class="news-hero__time">{{ fmtDate(newsHero.create_time) }}</time>
              <span class="news-hero__src">来源：电子元器件之家</span>
            </div>
          </div>
        </NuxtLink>

        <ul class="news-side">
          <li v-for="n in newsSide" :key="n.id" class="news-side__item">
            <NuxtLink class="news-side__link" :to="`/article/${n.id}`">
              <span class="news-side__thumb">
                <img :src="n.img || noPic" :alt="n.title" loading="lazy" @error="onNewsImgError">
              </span>
              <span class="news-side__title" :title="n.title">{{ n.title }}</span>
              <span class="news-side__cate">{{ n.cate_name || '行业新闻' }}</span>
              <time class="news-side__time">{{ fmtDate(n.create_time) }}</time>
            </NuxtLink>
          </li>
        </ul>
      </div>
      <div v-else class="news-mag__empty">暂无新闻</div>
    </div>
  </section>
  <div class="clear"></div>

</template>

<script setup lang="ts">
usePageCss('index')
useHead({ title: '电子元器件之家 - 连接器现货供应平台' })

const { loggedIn, user, logout } = useAuth()
const { load } = useSite()

// 管理员(group_id=1)/运维(2) 看原图，普通用户看水印缓存图（与商品详情页同口径）
const isStaff = computed(() => [1, 2].includes(Number(user.value?.group_id || 0)))

// 分类名改写统一走公共 composable：普通用户隐藏字母前缀，员工侧看原名
const cateName = useCateName()

function cardImage(g: any): string {
  if (isStaff.value) {
    const raw = firstImage(g?.slider_image)
    if (raw) return raw
  }
  return String(g?.pic || '')
}

const { data } = await useAsyncData('home', async () => {
  try {
    return await apiGet<any>('/api/home/index')
  } catch {
    return {}
  }
})

// 热门品牌 / 合作伙伴：走独立接口 /api/webPartner/index（sp_partner，type=1/2）
const { data: partnerData } = await useAsyncData('home-partner', async () => {
  try {
    return await apiGet<any>('/api/webPartner/index')
  } catch {
    return {}
  }
})

// 首页轮播的装修块后台数据（position=4, sub_position=2=PC）：优先覆盖，没有回退旧 sp_website_block(slider)
const { data: decoBanner } = await useAsyncData('home-deco-banner', async () => {
  try {
    return await apiGet<any>('/api/webDecoration/index?position=4&sub_position=2')
  } catch {
    return { list: [] }
  }
})


/* ---------- 左侧分类导航 ---------- */
const cateAll = computed(() =>
  (data.value?.cate || []).filter(
    (c: any) => String(c?.name || '').trim() && !/默认分类/.test(String(c.name))
  )
)
/* 首屏只平铺 8-10 个核心分类，其余收进「查看更多分类」 */
const cateTop = computed(() => cateAll.value.slice(0, 10))

/* 左栏分类列表按可用高度继续展示后续分类（保证不重复），剩余收进「查看更多分类」 */
const navRef = ref<HTMLElement | null>(null)
const cateFillCount = ref(0)
const cateFill = computed(() => cateAll.value.slice(10, 10 + cateFillCount.value))
const cateRest = computed(() => cateAll.value.slice(10 + cateFillCount.value))
/* 实际渲染的左侧分类：核心 + 补足，统一支持悬浮子分类 */
const cateShow = computed(() => [...cateTop.value, ...cateFill.value])
function calcCateFill() {
  const el = navRef.value
  if (!el) return
  const list = el.querySelector<HTMLElement>('.ix-cats__list')
  const head = el.querySelector<HTMLElement>('.ix-cats__head')
  const more = el.querySelector<HTMLElement>('.ix-cats__more')
  const link = el.querySelector<HTMLElement>('.ix-cats__link')
  if (!list || !head || !link) return
  const itemH = link.offsetHeight || 40
  const ls = getComputedStyle(list)
  const padY = (parseFloat(ls.paddingTop) || 0) + (parseFloat(ls.paddingBottom) || 0)
  const moreH = more ? more.offsetHeight : 0
  const avail = el.clientHeight - head.offsetHeight - moreH - padY
  const slots = Math.floor(avail / itemH)
  cateFillCount.value = Math.max(0, slots - cateTop.value.length)
}
onMounted(() => {
  calcCateFill()
  window.addEventListener('resize', calcCateFill)
})
onBeforeUnmount(() => {
  window.removeEventListener('resize', calcCateFill)
})

/* 分类线性图标：按关键词匹配，未命中用通用芯片图标 */
const ICON_CHIP = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9.5 3v3.5M14.5 3v3.5M9.5 17.5V21M14.5 17.5V21M3 9.5h3.5M3 14.5h3.5M17.5 9.5H21M17.5 14.5H21" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
const ICON_USB = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="9" width="13" height="6" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M16 10.5h3.4A1.6 1.6 0 0 1 21 12.1v.8a1.6 1.6 0 0 1-1.6 1.6H16" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M6.4 9V7.2M10 9V7.2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
const ICON_CARD = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9.6 6h4.8v4H9.6z" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M9 13.6h1.6M13.4 13.6H15M9 16.6h1.6M13.4 16.6H15" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
const ICON_DISPLAY = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="6.5" width="19" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M7 10v3M10 10v3M14 10v3M17 10v3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
const ICON_NET = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="8" width="16" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 8V5.4M12 8V5.4M16 8V5.4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M9 12.6h6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
const ICON_CABLE = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 7h6.8a3.5 3.5 0 0 1 0 7H9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><rect x="3" y="4.6" width="3.6" height="4.8" rx="1" fill="none" stroke="currentColor" stroke-width="1.5"/><rect x="5.6" y="11.6" width="3.6" height="4.8" rx="1" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M15.5 10.5H20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
const ICON_AUDIO = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 13.2v-1.2a7 7 0 0 1 14 0v1.2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><rect x="3" y="12.6" width="4" height="6.6" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.6"/><rect x="17" y="12.6" width="4" height="6.6" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>'
const ICON_PIN = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="9.6" width="16" height="4.8" rx="1.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M7.5 9.6V5.6M11 9.6V5.6M14.5 9.6V5.6M18 9.6V5.6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M8 14.4v4M12 14.4v4M16 14.4v4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
const ICON_DSUB = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.2 8.6h15.6A1.6 1.6 0 0 1 21.4 10.2v3.6a1.6 1.6 0 0 1-1.6 1.6H4.2a1.6 1.6 0 0 1-1.6-1.6v-3.6A1.6 1.6 0 0 1 4.2 8.6Z" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="7.4" cy="12" r="1.1" fill="currentColor"/><circle cx="12" cy="12" r="1.1" fill="currentColor"/><circle cx="16.6" cy="12" r="1.1" fill="currentColor"/></svg>'
const ICON_POWER = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="7.6" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M12 3.2v4.4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><circle cx="12" cy="12" r="1.8" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>'
const ICON_BATTERY = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.6" y="7" width="17" height="10" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M21.4 10.6v2.8" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M6.4 10.4v3.2M9.8 10.4v3.2M13.2 10.4v3.2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
const ICON_SWITCH = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="8" width="18" height="8" rx="4" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="15.4" cy="12" r="2.4" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>'
const ICON_HDD = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="16.6" cy="15" r="1.6" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M6 9h9M6 12h6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
const ICON_RF = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21v-8.4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M6 9.6a7 7 0 0 1 12 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M8.7 12.1a4.5 4.5 0 0 1 6.6 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><circle cx="12" cy="14.4" r="1.4" fill="currentColor"/></svg>'

const CATE_ICON_RULES: [RegExp, string][] = [
  [/TYPE\s*-?\s*C|USB|MICRO|MINI|LIGHTNING|雷电/i, ICON_USB],
  [/卡座|SIM|TF|SD|记忆|卡槽/i, ICON_CARD],
  [/HDMI|高清|VGA|DVI|DISPLAY|DP|视频/i, ICON_DISPLAY],
  [/网络|网口|RJ45|水晶|LAN/i, ICON_NET],
  [/FPC|FFC|排线|线束|线材|连接线|CABLE/i, ICON_CABLE],
  [/耳机|音频|AUDIO|JACK|3\.5/i, ICON_AUDIO],
  [/wafer|排针|排母|针座|PIN|插针/i, ICON_PIN],
  [/D-?SUB|DSUB|DB\d|航空/i, ICON_DSUB],
  [/DC|电源|POWER/i, ICON_POWER],
  [/BAT|电池|纽扣/i, ICON_BATTERY],
  [/开关|按键|轻触|拨动/i, ICON_SWITCH],
  [/SATA|硬盘|硬盘座/i, ICON_HDD],
  [/SMA|BNC|射频|天线|RF|同轴/i, ICON_RF]
]
function cateIcon(name: string): string {
  const s = String(name || '')
  for (const [re, icon] of CATE_ICON_RULES) if (re.test(s)) return icon
  return ICON_CHIP
}

/* 分类悬浮展开子分类（离开延时关闭，避免斜向移动时闪断） */
const activeCate = ref<number | null>(null)
let cateCloseTimer: ReturnType<typeof setTimeout> | null = null
function openCate(id: number) {
  if (cateCloseTimer) { clearTimeout(cateCloseTimer); cateCloseTimer = null }
  activeCate.value = id
}
function closeCate() {
  if (cateCloseTimer) clearTimeout(cateCloseTimer)
  cateCloseTimer = setTimeout(() => { activeCate.value = null }, 150)
}

/* ---------- 首屏 Banner 轮播 ---------- */
/* 本地兜底图：数据库里的 /storage 图片在本地缺失时替换，避免轮播/品牌墙出现破图 */
const HOME_FALLBACK = '/statics/home/default/image/home'
const bannerFallbacks = [
  `${HOME_FALLBACK}/banner-1.jpg`,
  `${HOME_FALLBACK}/banner-2.jpg`,
  `${HOME_FALLBACK}/banner-3.jpg`
]
const productPlaceholder = `${HOME_FALLBACK}/product-placeholder.jpg`
function onBannerImgError(e: Event, index: number) {
  const el = e.target as HTMLImageElement
  if (el.dataset.fallback) return
  el.dataset.fallback = '1'
  el.src = bannerFallbacks[index % bannerFallbacks.length]
}

const banners = [
  {
    eyebrow: 'CONNECTOR · IN STOCK · 现货直发',
    title: '全球连接器<br />现货极速交付',
    desc: '2000+ 型号现货库存 · 原厂正品保障 · 当日下单当日发 · 支持 BOM 一键配单',
    primaryText: '立即选型',
    primaryTo: '/cate/cates',
    ghostText: '上传 BOM 配单',
    ghostTo: '/bom',
    stats: [
      { num: '2000', sup: '+', label: '现货型号' },
      { num: '45', sup: '+', label: '合作品牌' },
      { num: '24', sup: 'h', label: '极速发货' }
    ]
  },
  {
    eyebrow: 'BOM · 智能配单 · 在线比价',
    title: '上传 BOM 清单<br />智能配单报价',
    desc: '整单秒级解析 · 多仓现货自动匹配 · 缺料智能推荐替代型号 · 报价单在线导出',
    primaryText: '上传 BOM',
    primaryTo: '/bom',
    ghostText: '浏览产品目录',
    ghostTo: '/cate/cates',
    stats: [
      { num: '30', sup: 's', label: '清单解析' },
      { num: '98', sup: '%', label: '现货匹配' },
      { num: '1', sup: 'v1', label: '专属报价' }
    ]
  },
  {
    eyebrow: 'ORIGINAL · 原厂正品 · 假一赔十',
    title: '45+ 原厂品牌<br />全程可溯源',
    desc: '原厂授权渠道 · 数据手册齐全 · 样品与批量同价 · 支持一站式选型与替代',
    primaryText: '品牌专区',
    primaryTo: '/store',
    ghostText: '行业期刊',
    ghostTo: '/journal',
    // 品牌专区 / 行业期刊仅管理员、运维可见
    staff: true,
    stats: [
      { num: '45', sup: '+', label: '授权品牌' },
      { num: '100', sup: '%', label: '正品保障' },
      { num: '24', sup: 'h', label: '在线响应' }
    ]
  }
]
const bannerIdx = ref(0)
const bannerPaused = ref(false)
let bannerTimer: ReturnType<typeof setInterval> | null = null
function goBanner(i: number) {
  const len = bannerSlides.value.length || 1
  bannerIdx.value = ((i % len) + len) % len
}
function nextBanner() {
  goBanner(bannerIdx.value + 1)
}
function prevBanner() {
  goBanner(bannerIdx.value - 1)
}

/* 主 Banner 轮播数据源：优先用后台「网站轮播」(position=PC) 的图片，无则用内置文案 */
function resolveImg(u: string): string {
  const s = String(u || '').trim()
  if (!s) return ''
  if (/^(https?:)?\/\//i.test(s) || s.startsWith('data:')) return s
  return s.startsWith('/') ? s : '/' + s
}
const bannerSlides = computed<any[]>(() => {
  // 优先用后台「Logo墙管理」里首页轮播(position=4)的数据
  const deco = (decoBanner.value?.list || []).filter((f: any) => String(f?.pic_url || '').trim())
  if (deco.length) {
    return deco.map((f: any) => {
      const to = String(f.target_url || '').trim() || '/'
      return {
        kind: 'image',
        img: resolveImg(f.pic_url),
        title: String(f.name || '').trim(),
        to,
        external: /^https?:\/\//i.test(to)
      }
    })
  }
  // 否则回退旧的 sp_website_block(slider, position=2) 数据
  const list = (data.value?.flash || []).filter((f: any) => String(f?.pic_url || '').trim())
  if (list.length) {
    return list.map((f: any) => {
      const to = String(f.target_url || '').trim() || '/'
      return {
        kind: 'image',
        img: resolveImg(f.pic_url),
        title: String(f.name || '').trim(),
        to,
        external: /^https?:\/\//i.test(to)
      }
    })
  }
  return banners.filter((b) => !b.staff || isStaff.value).map((b) => ({ kind: 'slogan', ...b }))
})
const hasPicSlides = computed(() => bannerSlides.value.some((b) => b.kind === 'image'))
const adv = computed(() => data.value?.adv || [])
const news = computed(() => data.value?.news || [])
const purlist = computed(() => data.value?.purlist || [])
const suplist = computed(() => data.value?.suplist || [])
const storelist = computed(() => (data.value?.storelist || []).filter((b: any) => String(b?.name || '').trim()))
const brandlist = computed(() => (data.value?.brandlist || []).filter((b: any) => String(b?.name || '').trim()))
const recent = computed(() => data.value?.array || [])

/* ---------- 动态集市流：料号提取 / 紧急标记 ---------- */
function codeFrom(text: any): string {
  const m = String(text || '').match(/HYC[\s\-_A-Za-z0-9]*/i)
  return m ? m[0].trim() : ''
}
/* 采购料号取自 product JSON 的首个 productname（旧数据里才是真实料号） */
function purSku(p: any): string {
  const raw = p?.product
  if (raw) {
    try {
      const arr = typeof raw === 'string' ? JSON.parse(raw) : raw
      const first = Array.isArray(arr) ? arr[0] : null
      const name = String(first?.productname || '').trim()
      if (name) return name
    } catch {
      /* ignore */
    }
  }
  return codeFrom(p?.title)
}
/* 供应没有独立料号字段，从标题里抓 HYC 编码，退化到首个字母型号词 */
function supSku(p: any): string {
  const code = codeFrom(p?.title)
  if (code) return code
  const m = String(p?.title || '').match(/[A-Za-z][A-Za-z0-9\-.]+/)
  return m ? m[0] : '—'
}
/* 距截止日 7 天内视为「急」 */
function isUrgent(ctime: any): boolean {
  const s = String(ctime || '').slice(0, 10)
  if (!/^\d{4}-\d{2}-\d{2}$/.test(s)) return false
  const days = (new Date(`${s}T00:00:00`).getTime() - Date.now()) / 86400000
  return days >= 0 && days <= 7
}

/* ---------- 信任墙：成交流水（垂直无缝走马灯） ---------- */
const dealList = computed<any[]>(() => (recent.value || []).slice(0, 24))
const dealLoop = computed<any[]>(() =>
  dealList.value.length > 1 ? [...dealList.value, ...dealList.value] : dealList.value
)
const dealDuration = computed(() => `${Math.max(16, dealList.value.length * 1.6)}s`)
// 首页轨道：数据来自 sp_partner（hot=type1 热门品牌 / partner=type2 合作伙伴）
const hotbrand = computed(() => (partnerData.value?.hot || []).filter((b: any) => String(b?.name || '').trim()))
const huoban = computed(() => (partnerData.value?.partner || []).filter((b: any) => String(b?.name || '').trim()))
const companyNews = computed(() => data.value?.companyNews || [])

/* ---------- 首屏中列：活动推广位 x3（固定活动卡，后台广告位尺寸不匹配，不读取） ---------- */
const promoCards = [
  {
    title: '新人专享礼包',
    desc: '注册即领优惠券',
    to: '/register',
    icon: '<svg width="32" height="32" viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="8" width="17" height="12.5" rx="2" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 12h17M12 8v12.5M12 8s-1-4-3.8-4A2.1 2.1 0 0 0 6 6.1C6 7.5 7.8 8 12 8Zm0 0s1-4 3.8-4A2.1 2.1 0 0 1 18 6.1C18 7.5 16.2 8 12 8Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>'
  },
  {
    title: 'BOM 一键配单',
    desc: '整单秒级报价',
    to: '/bom',
    icon: '<svg width="32" height="32" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3.5" width="16" height="17" rx="2" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M8 8h8M8 12h8M8 16h5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M15.5 19.5l1.8 1.8 3.2-3.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>'
  },
  {
    title: '供应商入驻',
    desc: '直达全国采购商',
    to: '/apply',
    icon: '<svg width="32" height="32" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20.5V9l8-5.5L20 9v11.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M9.5 20.5v-6h5v6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M2.5 20.5h19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>'
  }
]

/* ---------- 首屏右侧：快捷入口（2x3 彩色图标网格） ---------- */
const panelQuick = [
  {
    to: '/user/order',
    text: '我的订单',
    color: '#0a6fd6',
    bg: '#e9f1fc',
    icon: '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="3.5" width="15" height="17" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9 3.5h6v3H9z" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M8.5 11h7M8.5 14.5h7M8.5 18h4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
  },
  {
    to: '/bom',
    text: 'BOM 配单',
    color: '#0e9f6e',
    bg: '#e2f6ef',
    icon: '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3.5" width="16" height="17" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 8h8M8 12h8M8 16h5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
  },
  {
    to: '/coupon',
    text: '领优惠券',
    color: '#f59e0b',
    bg: '#fdf3e0',
    icon: '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8.5V6.5h18v2a2.5 2.5 0 0 0 0 5v2H3v-2a2.5 2.5 0 0 0 0-5Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9.5 8v6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-dasharray="2 2.4" stroke-linecap="round"/></svg>'
  },
  {
    to: '/seckill',
    text: '超值折扣',
    color: '#e02020',
    bg: '#fdecec',
    icon: '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 3H4.6A1.6 1.6 0 0 0 3 4.6V11l9.4 9.4a1.6 1.6 0 0 0 2.3 0l6.5-6.5a1.6 1.6 0 0 0 0-2.3z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="7.6" cy="7.6" r="1.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>'
  },
  {
    to: '/store',
    text: '品牌专区',
    // 品牌专区仅管理员、运维可见
    staff: true,
    color: '#7c3aed',
    bg: '#f1ebfd',
    icon: '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5 5.2 4h13.6L20 9.5M4 9.5V20h16V9.5M4 9.5h16M9.5 20v-6h5v6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>'
  },
  {
    to: '/apply',
    text: '供应商入驻',
    color: '#0891b2',
    bg: '#e0f4f9',
    icon: '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20.5V9l8-5.5L20 9v11.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9.5 20.5v-6h5v6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>'
  }
]

const panelQuickVisible = computed(() => panelQuick.filter((q: any) => !q.staff || isStaff.value))

const noticeList = computed<any[]>(() =>
  (news.value || []).filter((n: any) => String(n?.title || '').trim())
)

/* ---------- 右侧面板公告 tabs：活动 / 公告 / 新闻 ---------- */
const panelTabs = [
  { key: 'act', label: '活动' },
  { key: 'notice', label: '公告' },
  { key: 'news', label: '新闻' }
] as const
type PanelTabKey = (typeof panelTabs)[number]['key']
const panelTab = ref<PanelTabKey>('notice')
const actItems = [
  { id: 'a1', title: '新人注册即领优惠券大礼包', to: '/register' },
  { id: 'a2', title: '超值折扣专场 · 现货限时直降', to: '/seckill' },
  { id: 'a3', title: '供应商入驻免费开通商铺', to: '/apply' },
  { id: 'a4', title: 'BOM 智能配单整单秒级报价', to: '/bom' }
]
const panelNews = computed<any[]>(() => {
  if (panelTab.value === 'act') return actItems
  const src = panelTab.value === 'news' ? companyNews.value : noticeList.value
  return src
    .filter((n: any) => String(n?.title || '').trim())
    .slice(0, 4)
    .map((n: any) => ({ id: n.id, title: n.title, to: `/article/${n.id}` }))
})

/* ---------- 热门品牌 / 合作伙伴：无限流光轨道 ---------- */
const noPic = '/statics/home/default/image/no-pic.jpg'

const brandFocus = ref(1)
// 双向无缝滚动：列表复制一份，轨道位移 50% 即可无缝衔接
const marqueeA = computed(() => [...hotbrand.value, ...hotbrand.value])
const marqueeB = computed(() => [...huoban.value, ...huoban.value])

// 品牌主色映射表（命中即用品牌色发光，未命中用名称哈希取色）
const BRAND_COLORS: Record<string, string> = {
  '3M': '#ff0000',
  LEMO: '#0057b8',
  AMPHENOL: '#e4002b',
  MOLEX: '#00a3e0',
  TE: '#f97316',
  JAE: '#005bac',
  HIROSE: '#e60012',
  JST: '#003d7c',
  'HUBER+SUHNER': '#e30613',
  PHOENIXCONTACT: '#009999',
  WAGO: '#f4a300',
  WEIDMULLER: '#e2001a',
  BELDEN: '#e4002b',
  ITT: '#0033a0',
  SMK: '#e60012',
  YAMAICHI: '#0068b7',
  GLENAIR: '#1b3a6b',
  CARLISLE: '#c8102e',
  'I-PEX': '#e60012',
  FUJIKURA: '#005bac',
  HOSIDEN: '#00447c',
  LOTES: '#0a5da6',
  LEAR: '#0f2a5c',
  DELPHI: '#005eb8',
  BIZLINK: '#0067b1',
  BEL: '#c8102e',
  COMMSCOPE: '#005eb8',
  '京瓷': '#da0f1e',
  '康普': '#005eb8',
  '中航光电': '#005bac',
  '得润电子': '#005bac',
  '华硕': '#00539b',
  '富士康': '#0066b3',
  '广达电子': '#005bac',
  '同洲': '#1e5aa8',
  '康冠': '#c8102e',
  '航盛': '#0067b1',
  '富士通': '#e60012',
  '海尔': '#0053a0',
  'GOSPELL': '#c8102e',
  '小霸王': '#d0202f',
  'TELTONIKA': '#0054a6',
  '视源股份': '#005bac',
  '光宝科技': '#0067b1',
  '新大陆集团': '#005bac',
  'TCL': '#e60012',
  '海信': '#00843d',
  '美的': '#00a0e9'
}
function brandColor(name: string): string {
  const key = String(name || '').trim().toUpperCase().replace(/\s+/g, '')
  if (BRAND_COLORS[key]) return BRAND_COLORS[key]
  let h = 0
  for (let i = 0; i < key.length; i++) h = (h * 31 + key.charCodeAt(i)) % 360
  return `hsl(${h} 82% 56%)`
}
/* 品牌 Logo 缺失时生成同名 SVG 字标兜底（仍以图片显示，避免徽章空白） */
const brandFallbackCache = new Map<string, string>()
function escapeXml(s: string): string {
  return s.replace(/[<>&'"]/g, (c) => ({ '<': '&lt;', '>': '&gt;', '&': '&amp;', "'": '&apos;', '"': '&quot;' }[c] as string))
}
function brandFallback(name: string): string {
  const key = String(name || '').trim() || '品牌'
  const cached = brandFallbackCache.get(key)
  if (cached) return cached
  const len = key.length
  const fs = len <= 4 ? 36 : len <= 7 ? 30 : len <= 10 ? 24 : 19
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="240" height="72" viewBox="0 0 240 72"><text x="120" y="46" text-anchor="middle" font-family="'Microsoft YaHei','PingFang SC',Arial,sans-serif" font-size="${fs}" font-weight="700" fill="${brandColor(key)}">${escapeXml(key)}</text></svg>`
  const url = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`
  brandFallbackCache.set(key, url)
  return url
}
function onBrandImgError(e: Event, name: string) {
  const el = e.target as HTMLImageElement
  if (el.dataset.fallback) {
    el.style.visibility = 'hidden'
    return
  }
  el.dataset.fallback = '1'
  el.src = brandFallback(name)
}

const glow = reactive({ x: 50, y: 50 })
function onBrandMove(e: MouseEvent) {
  const el = e.currentTarget as HTMLElement
  const r = el.getBoundingClientRect()
  glow.x = Math.round(((e.clientX - r.left) / r.width) * 100)
  glow.y = Math.round(((e.clientY - r.top) / r.height) * 100)
}
const blobA = computed(() => ({
  transform: `translate3d(${(glow.x - 50) * 0.7}px, ${(glow.y - 50) * 0.5}px, 0)`
}))
const blobB = computed(() => ({
  transform: `translate3d(${(50 - glow.x) * 0.6}px, ${(50 - glow.y) * 0.55}px, 0)`
}))

/* ---------- 行业新闻：杂志头版 ---------- */
const newsHero = computed<any>(() => companyNews.value[0] || null)
const newsSide = computed<any[]>(() => companyNews.value.slice(1, 6))
function fmtDate(v: any): string {
  const s = String(v || '')
  return s.length >= 10 ? s.slice(5, 10) : s
}
function onNewsImgError(e: Event) {
  const el = e.target as HTMLImageElement
  if (el.dataset.fallback) {
    el.style.visibility = 'hidden'
    return
  }
  el.dataset.fallback = '1'
  el.src = noPic
}

const cArray = computed(() => {
  const arr = data.value?.c_array
  if (!arr) return []
  return Object.values(arr).filter((b: any) => b?.glist?.length)
})
const activeCid = ref<number>(0)

watch(cArray, (v) => {
  if (v.length && !activeCid.value) activeCid.value = v[0].cid
}, { immediate: true })

/* ---------- 爆款推荐：分类 / 排序 / 卡片 ---------- */
type HotSort = 'default' | 'sales-desc' | 'price-asc' | 'price-desc'
const hotSort = ref<HotSort>('default')

const activeHotGroup = computed<any>(() =>
  cArray.value.find((a: any) => a.cid === activeCid.value) || cArray.value[0]
)

/* 爆款推荐只展示两排（桌面 6 列 -> 最多 12 个） */
const HOT_MAX = 12
const hotList = computed<any[]>(() => {
  const list = [...(activeHotGroup.value?.glist || [])]
  const priceOf = (v: any) => {
    const n = Number(v)
    return Number.isFinite(n) && n > 0 ? n : null
  }
  let sorted: any[]
  switch (hotSort.value) {
    case 'sales-desc':
      sorted = list.sort((a, b) => Number(b.sales || 0) - Number(a.sales || 0))
      break
    case 'price-asc':
      sorted = list.sort((a, b) => (priceOf(a.price) ?? Infinity) - (priceOf(b.price) ?? Infinity))
      break
    case 'price-desc':
      sorted = list.sort((a, b) => {
        const av = priceOf(a.price)
        const bv = priceOf(b.price)
        if (av === null) return 1
        if (bv === null) return -1
        return bv - av
      })
      break
    default:
      sorted = list
  }
  return sorted.slice(0, HOT_MAX)
})



function hotBadge(l: any): string {
  const sales = Number(l.sales || 0)
  if (sales >= 5000) return '热销'
  if (sales > 0) return '现货'
  return ''
}
function onHotImgError(e: Event) {
  const img = e.target as HTMLImageElement
  if (img.dataset.fallback) {
    img.style.display = 'none'
    return
  }
  img.dataset.fallback = '1'
  img.src = productPlaceholder
}

onMounted(() => {
  load()
  /* SSR 输出的 <img> 可能在 Vue 水合前就已 404，@error 监听不到；水合后再补一次兜底 */
  nextTick(() => {
    document.querySelectorAll<HTMLImageElement>('.ix-carousel .ix-slide__pic img').forEach((el) => {
      if (el.complete && el.naturalWidth === 0) onBannerImgError({ target: el } as any, Number(el.dataset.slide || 0))
    })
    document.querySelectorAll<HTMLImageElement>('.brand-badge img').forEach((el) => {
      if (el.complete && el.naturalWidth === 0) onBrandImgError({ target: el } as any, el.alt || el.title || '')
    })
    document.querySelectorAll<HTMLImageElement>('.hot-card__media img').forEach((el) => {
      if (el.complete && el.naturalWidth === 0) onHotImgError({ target: el } as any)
    })
  })
  bannerTimer = setInterval(() => {
    if (!bannerPaused.value && bannerSlides.value.length > 1) nextBanner()
  }, 4000)
})
onUnmounted(() => {
  if (bannerTimer) clearInterval(bannerTimer)
})
</script>

<style scoped>
/* ================= 首屏：主轮播 + 活动推广位 + 用户面板 ================= */
.ix-hero {
  padding: 12px 0 0;
  background: #fff;
}
.ix-hero__grid {
  display: grid;
  grid-template-columns: 208px minmax(0, 1fr) 232px 288px;
  gap: 12px;
  align-items: stretch;
}

.ix-cats {
  position: relative;
  z-index: 30;
  display: flex;
  flex-direction: column;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: none;
}
.ix-cats__head {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 48px;
  padding: 0 16px;
  border-radius: var(--r-md) var(--r-md) 0 0;
  border-bottom: 1px solid var(--c-line);
  background: var(--c-card);
  color: var(--c-ink);
}
.ix-cats__head svg {
  width: 16px;
  height: 16px;
  flex: 0 0 auto;
  color: var(--c-muted);
}
.ix-cats__head svg [stroke] {
  stroke-width: 1.7;
}
/* 与顶部导航项（.hd-nav__link，15.5px/500）同规格：--fs-sm 就是 15.5px */
.ix-cats__head h2 {
  margin: 0;
  font-size: var(--fs-sm);
  font-weight: 500;
  letter-spacing: 0;
}
.ix-cats__list {
  flex: 1 1 auto;
  margin: 0;
  padding: 6px 8px;
  list-style: none;
}
.ix-cats__item {
  position: relative;
}
.ix-cats__link {
  display: flex;
  align-items: center;
  gap: 10px;
  height: 40px;
  padding: 0 10px;
  border-radius: var(--r-sm);
  color: var(--c-muted);                 /* 原 var(--c-ink-2)：降一档，向公告的灰靠拢 */
  -webkit-font-smoothing: antialiased;   /* 灰度抗锯齿替代 ClearType，笔画更细；角标数字一并继承 */
  font-size: 14.5px;                     /* 原 var(--fs-sm)=15.5px：分类名再小一号，比角标(--fs-xs)大 1px */
  text-decoration: none;
  transition: background 0.2s ease, color 0.2s ease;
}
.ix-cats__icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 18px;
  height: 18px;
  color: var(--c-dark-muted);
  transition: color 0.2s ease;
}
.ix-cats__icon svg {
  width: 100%;
  height: 100%;
  display: block;
}
/* 图标线宽归一（同一套图标语言） */
.ix-cats__icon svg [stroke] {
  stroke-width: 1.6;
}
.ix-cats__name {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
  /* 拉丁字母/数字也交给中文字体：全站字体栈里 Segoe UI 排在微软雅黑前，TYPE C/HDMI/FPC 会用机械感西文字形 */
  font-family: 'Microsoft YaHei', 'PingFang SC', 'Hiragino Sans GB', sans-serif;
}
.ix-cats__tag {
  flex: 0 0 auto;
  padding: 2px 8px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: var(--fs-xs);
  line-height: 1.5;
  transition: background 0.2s ease, color 0.2s ease;
}
.ix-cats__item.is-open .ix-cats__link,
.ix-cats__link:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-weight: 600;
}
.ix-cats__item.is-open .ix-cats__icon,
.ix-cats__link:hover .ix-cats__icon {
  color: var(--c-accent);
}
.ix-cats__item.is-open .ix-cats__tag,
.ix-cats__link:hover .ix-cats__tag {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}

/* 二级菜单：向右平滑滑出 */
.ix-cats__menu {
  position: absolute;
  top: -6px;
  left: calc(100% + 8px);
  z-index: 60;
  width: 620px;
  padding: 18px 20px 20px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: 0 20px 50px rgba(15, 23, 42, 0.14);
  opacity: 0;
  visibility: hidden;
  transform: translateX(-12px);
  transition: opacity 0.24s ease, transform 0.24s cubic-bezier(0.22, 0.61, 0.36, 1), visibility 0.24s;
}
.ix-cats__item.is-open .ix-cats__menu {
  opacity: 1;
  visibility: visible;
  transform: translateX(0);
}
.ix-cats__menuhead {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 14px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--c-line-2);
}
.ix-cats__menuhead a {
  color: var(--c-ink);
  font-size: 16.5px;
  font-weight: 700;
  text-decoration: none;
}
.ix-cats__menuhead a:hover {
  color: var(--c-accent);
}
.ix-cats__menucount {
  color: var(--c-dark-muted);
  font-size: 12.5px;
}
.ix-cats__sub {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 4px 10px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.ix-cats__sub a {
  display: block;
  padding: 7px 10px;
  border-radius: var(--r-sm);
  color: #475569;
  font-size: 13.5px;
  text-decoration: none;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
  transition: background 0.18s ease, color 0.18s ease;
}
.ix-cats__sub a:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}

/* 查看更多分类 */
.ix-cats__more {
  position: relative;
  margin: 4px 8px 8px;
}
.ix-cats__morelink {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 44px;
  padding: 0 12px;
  border-radius: var(--r-sm);
  background: var(--c-bg);
  color: var(--c-muted);
  font-size: 13.5px;
  text-decoration: none;
  transition: background 0.2s ease, color 0.2s ease;
}
.ix-cats__morelink > span:first-child {
  flex: 1 1 auto;
}
.ix-cats__morecount {
  padding: 1px 8px;
  border-radius: var(--r-pill);
  background: var(--c-dark-ink);
  color: var(--c-muted);
  font-size: 11.5px;
  line-height: 1.65;
}
.ix-cats__morelink svg {
  width: 15px;
  height: 15px;
  transition: transform 0.2s ease;
}
.ix-cats__morelink:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ix-cats__morelink:hover svg {
  transform: translateX(3px);
}
.ix-cats__all {
  position: absolute;
  bottom: 0;
  left: calc(100% + 8px);
  z-index: 60;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 4px 10px;
  width: 560px;
  padding: 14px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: 0 20px 50px rgba(15, 23, 42, 0.14);
  opacity: 0;
  visibility: hidden;
  transform: translateX(-12px);
  transition: opacity 0.24s ease, transform 0.24s cubic-bezier(0.22, 0.61, 0.36, 1), visibility 0.24s;
}
.ix-cats__more:hover .ix-cats__all {
  opacity: 1;
  visibility: visible;
  transform: translateX(0);
}
.ix-cats__allitem {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 8px 10px;
  border-radius: var(--r-sm);
  color: #475569;
  font-size: 13.5px;
  text-decoration: none;
  transition: background 0.18s ease, color 0.18s ease;
}
.ix-cats__allitem .ix-cats__icon {
  width: 16px;
  height: 16px;
}
.ix-cats__allitem .ix-cats__name {
  flex: 1 1 auto;
}
.ix-cats__allitem:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ix-cats__allitem:hover .ix-cats__icon {
  color: var(--c-accent);
}

/* ---------- 中：Bento 便当盒 ---------- */

/* ---------- 左：主轮播 ---------- */
.ix-carousel {
  position: relative;
  min-height: 416px;
  border-radius: var(--r-md);
  overflow: hidden;
  background: linear-gradient(128deg, #0757a8 0%, #0a6fd6 52%, #2f8fe4 100%);
  box-shadow: 0 10px 30px rgba(7, 66, 133, 0.14);
}
.ix-carousel__slides {
  position: absolute;
  inset: 0;
}
.ix-slide {
  position: absolute;
  inset: 0;
  opacity: 0;
  visibility: hidden;
  transform: scale(1.015);
  transition: opacity 0.55s ease, transform 0.55s ease, visibility 0.55s;
}
.ix-slide.is-active {
  opacity: 1;
  visibility: visible;
  transform: scale(1);
}
.ix-slide__pic {
  display: block;
  width: 100%;
  height: 100%;
  text-decoration: none;
}
.ix-slide__pic img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.ix-slide__body {
  position: relative;
  height: 100%;
  color: #fff;
}
.ix-slide__art {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
}
.ix-slide__inner {
  position: relative;
  z-index: 1;
  height: 100%;
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 13px;
  padding: 42px 52px;
}
.ix-slide__eyebrow {
  font-size: 13.5px;
  letter-spacing: 0.32em;
  text-transform: uppercase;
  opacity: 0.86;
}
.ix-slide__title {
  margin: 0;
  font-size: 46.5px;
  line-height: 1.16;
  font-weight: 800;
  letter-spacing: 0.01em;
  text-shadow: 0 6px 24px rgba(3, 37, 84, 0.35);
}
.ix-slide__desc {
  margin: 0;
  max-width: 580px;
  font-size: 15.5px;
  line-height: 1.7;
  opacity: 0.92;
}
.ix-slide__cta {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 8px;
}
.ix-slide__btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 12px 28px;
  border-radius: 999px;
  background: #fff;
  color: var(--c-accent-dark);
  font-size: 15.5px;
  font-weight: 700;
  text-decoration: none;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.ix-slide__btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 26px rgba(3, 30, 70, 0.28);
  color: var(--c-accent-dark);
}
.ix-slide__btn.is-ghost {
  background: rgba(255, 255, 255, 0.14);
  border: 1px solid rgba(255, 255, 255, 0.5);
  color: #fff;
}
.ix-slide__btn.is-ghost:hover {
  background: rgba(255, 255, 255, 0.24);
  color: #fff;
  box-shadow: none;
}
.ix-slide__stats {
  display: flex;
  align-items: center;
  gap: 22px;
  margin-top: 10px;
}
.ix-slide__stat {
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.ix-slide__stat b {
  font-size: 22.5px;
  font-weight: 800;
  line-height: 1.1;
}
.ix-slide__stat b sup {
  font-size: 12.5px;
  margin-left: 1px;
}
.ix-slide__stat span {
  font-size: 12.5px;
  opacity: 0.82;
}
.ix-slide__sep {
  width: 1px;
  height: 30px;
  background: rgba(255, 255, 255, 0.32);
}

/* 轮播箭头 / 指示点 */
.ix-carousel__nav {
  position: absolute;
  top: 50%;
  z-index: 3;
  transform: translateY(-50%);
  width: 38px;
  height: 38px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 0;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.22);
  color: #fff;
  cursor: pointer;
  backdrop-filter: blur(4px);
  transition: background 0.2s ease;
}
.ix-carousel__nav:hover {
  background: rgba(255, 255, 255, 0.42);
}
.ix-carousel__nav.is-prev {
  left: 14px;
}
.ix-carousel__nav.is-next {
  right: 14px;
}
.ix-carousel__dots {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 13px;
  z-index: 3;
  display: flex;
  justify-content: center;
  gap: 8px;
}
.ix-carousel__dot {
  width: 8px;
  height: 8px;
  padding: 0;
  border: 0;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.45);
  cursor: pointer;
  transition: width 0.25s ease, background 0.25s ease;
}
.ix-carousel__dot:hover {
  background: rgba(255, 255, 255, 0.75);
}
.ix-carousel__dot.is-active {
  width: 22px;
  background: #fff;
}

/* ---------- 中：活动推广位 x3 ---------- */
.ix-promos {
  display: grid;
  grid-template-rows: repeat(3, minmax(0, 1fr));
  gap: 12px;
  min-height: 416px;
}
.ix-promo {
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 7px;
  padding: 16px 20px;
  border-radius: var(--r-md);
  overflow: hidden;
  color: #fff;
  text-decoration: none;
  transition: transform 0.25s ease, box-shadow 0.25s ease;
}
.ix-promo:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 26px rgba(10, 60, 120, 0.18);
  color: #fff;
}
.ix-promo.is-t0 {
  background: linear-gradient(135deg, #ffa63d 0%, #ff6a3c 100%);
}
.ix-promo.is-t1 {
  background: linear-gradient(135deg, #22a7f0 0%, #0a6fd6 100%);
}
.ix-promo.is-t2 {
  background: linear-gradient(135deg, #16c09b 0%, #0a8f74 100%);
}
.ix-promo__ico {
  display: inline-flex;
  width: 32px;
  height: 32px;
}
.ix-promo__txt b {
  display: block;
  font-size: 19.5px;
  font-weight: 800;
  letter-spacing: 0.01em;
}
.ix-promo__txt em {
  display: block;
  margin-top: 2px;
  font-size: 12.5px;
  font-style: normal;
  opacity: 0.9;
}
.ix-promo__go {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  margin-top: 4px;
  font-size: 12.5px;
  opacity: 0.94;
}

/* ---------- 右：用户面板 ---------- */
.ix-panel {
  display: flex;
  flex-direction: column;
  gap: 13px;
  min-height: 416px;
  padding: 16px 16px 14px;
  background: #fff;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  box-shadow: 0 8px 24px rgba(15, 40, 80, 0.06);
}
.ix-panel__user {
  display: flex;
  align-items: center;
  gap: 10px;
}
.ix-panel__avatar {
  flex: 0 0 auto;
  width: 46px;
  height: 46px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
/* 真实头像铺满圆形容器：超出裁成圆形，加载失败由 app.vue 全局兜底打 is-imgfail 隐藏 */
.ix-panel__avatar img {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  object-fit: cover;
}
.ix-panel__hi {
  margin: 0;
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  font-size: 14.5px;
  color: var(--c-ink);
}
.ix-panel__hi b {
  max-width: 128px;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ix-panel__logout {
  flex: 0 0 auto;
  font-size: 12.5px;
  color: #e02020;
}
.ix-panel__logout:hover {
  text-decoration: underline;
}
.ix-panel__sub {
  margin: 3px 0 0;
  font-size: 12.5px;
  color: var(--c-muted);
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ix-panel__links {
  display: flex;
  align-items: center;
  gap: 12px;
  padding-bottom: 12px;
  border-bottom: 1px dashed var(--c-line);
}
.ix-panel__links > a {
  font-size: 13.5px;
  color: #45566b;
  text-decoration: none;
  transition: color 0.2s ease;
}
.ix-panel__links > a:hover {
  color: var(--c-accent);
}
.ix-panel__links > i {
  width: 1px;
  height: 12px;
  background: var(--c-line);
}
.ix-panel__btn {
  flex: 1;
  text-align: center;
  padding: 8px 0;
  border-radius: 999px;
  background: var(--c-accent);
  color: #fff !important;
  font-size: 13.5px;
  font-weight: 600;
  transition: background 0.2s ease;
}
.ix-panel__btn:hover {
  background: var(--c-accent-dark);
}
.ix-panel__btn.is-reg {
  background: #fff;
  border: 1px solid var(--c-accent);
  color: var(--c-accent) !important;
}
.ix-panel__btn.is-reg:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent) !important;
}

/* 公告 tabs */
.ix-panel__notice {
  min-width: 0;
}
.ix-tabs {
  display: flex;
  align-items: center;
  gap: 16px;
  padding-bottom: 8px;
  border-bottom: 1px solid var(--c-line);
}
.ix-tabs__item {
  position: relative;
  padding: 0 1px 7px;
  border: 0;
  background: none;
  cursor: pointer;
  font-family: inherit;
  font-size: 14.5px;
  color: var(--c-muted);
  transition: color 0.2s ease;
}
.ix-tabs__item:hover {
  color: var(--c-accent);
}
.ix-tabs__item.is-active {
  color: var(--c-accent);
  font-weight: 700;
}
.ix-tabs__item.is-active::after {
  content: '';
  position: absolute;
  left: 50%;
  bottom: -1px;
  transform: translateX(-50%);
  width: 26px;
  height: 2px;
  border-radius: 2px;
  background: var(--c-accent);
}
.ix-tabs__more {
  margin-left: auto;
  display: inline-flex;
  align-items: center;
  gap: 2px;
  font-size: 12.5px;
  color: var(--c-label);
  text-decoration: none;
}
.ix-tabs__more:hover {
  color: var(--c-accent);
}
.ix-panel__newslist {
  list-style: none;
  margin: 10px 0 0;
  padding: 0;
  display: grid;
  gap: 9px;
  overflow: hidden;
}
.ix-panel__newslist li {
  min-width: 0;
}
.ix-panel__newslist a {
  display: block;
  font-size: 13.5px;
  color: #45566b;
  text-decoration: none;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  transition: color 0.2s ease;
}
.ix-panel__newslist a:hover {
  color: var(--c-accent);
}

/* 快捷入口 2x3 */
.ix-grid {
  list-style: none;
  margin: auto 0 0;
  padding: 13px 0 2px;
  border-top: 1px dashed var(--c-line);
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px 8px;
}
.ix-grid a {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  font-size: 12.5px;
  color: #45566b;
  text-decoration: none;
}
.ix-grid__ico {
  width: 38px;
  height: 38px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
  transition: transform 0.2s ease;
}
.ix-grid__ico svg {
  width: 20px;
  height: 20px;
  display: block;
}
.ix-grid a:hover .ix-grid__ico {
  transform: translateY(-2px);
}
.ix-grid a:hover .ix-grid__txt {
  color: var(--c-accent);
}
.ix-grid__txt {
  white-space: nowrap;
  transition: color 0.2s ease;
}

/* ---------- 响应式 ---------- */
@media (max-width: 1400px) {
  .ix-hero__grid {
    grid-template-columns: 196px minmax(0, 1fr) 216px 272px;
  }
  .ix-slide__inner {
    padding: 34px 40px;
  }
  .ix-slide__title {
    font-size: 38.5px;
  }
}
@media (max-width: 1200px) {
  .ix-hero__grid {
    grid-template-columns: 200px minmax(0, 1fr) 288px;
  }
  .ix-cats {
    grid-row: 1 / span 2;
  }
  .ix-promos {
    grid-column: 2;
    grid-row: 2;
    grid-template-rows: none;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    min-height: 128px;
  }
  .ix-panel {
    grid-column: 3;
    grid-row: 1 / span 2;
  }
}
@media (max-width: 900px) {
  .ix-hero__grid {
    grid-template-columns: minmax(0, 1fr);
  }
  .ix-cats {
    display: none;
  }
  .ix-carousel {
    min-height: 340px;
  }
  .ix-slide__inner {
    padding: 26px 28px;
  }
  .ix-slide__title {
    font-size: 30.5px;
  }
  .ix-slide__stats {
    display: none;
  }
  .ix-promos {
    grid-column: 1;
    grid-row: auto;
  }
  .ix-panel {
    grid-column: 1;
    grid-row: auto;
    min-height: 0;
  }
}
@media (max-width: 560px) {
  .ix-slide__title {
    font-size: 24.5px;
  }
  .ix-slide__desc {
    font-size: 13.5px;
  }
  .ix-slide__btn {
    padding: 10px 20px;
    font-size: 14.5px;
  }
  .ix-promos {
    grid-template-columns: minmax(0, 1fr);
  }
  .ix-promo {
    padding: 14px 18px;
  }
  .ix-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

/* ================= 爆款推荐（item 7 / 8 设计语言） ================= */
.hot-rec {
  background: var(--c-bg);
  padding: 16px 0 16px;
  margin-top: 12px;
}

.hot-rec__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 12px;
}
.hot-rec__title {
  position: relative;
  margin: 0;
  padding-left: 14px;
  font-size: 24.5px;
  font-weight: 800;
  letter-spacing: -0.01em;
  color: var(--c-ink);
}
.hot-rec__title::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 4px;
  height: 22px;
  border-radius: var(--r-xs);
  background: var(--c-accent);
}
.hot-rec__lead {
  display: flex;
  align-items: center;
  gap: 20px;
  flex-wrap: wrap;
  min-width: 0;
}
.hot-rec__tabs {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.hot-tab {
  border: 0;
  cursor: pointer;
  padding: 8px 18px;
  border-radius: var(--r-pill);
  background: #fff;
  color: var(--c-muted);
  font-size: 14.5px;
  font-family: inherit;
  box-shadow: var(--sh-card, 0 4px 24px rgba(15, 23, 42, 0.04));
  transition: var(--ease, all 0.2s ease-in-out);
}
.hot-tab:hover {
  color: var(--c-accent);
  transform: translateY(-1px);
}
.hot-tab.is-active {
  background: var(--c-accent);
  color: #fff;
  box-shadow: 0 8px 20px rgba(0, 148, 232, 0.28);
}
.hot-rec__sort {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14.5px;
  color: var(--c-muted);
}
.hot-rec__sort select {
  height: 38px;
  padding: 0 14px;
  border: 0;
  border-radius: var(--r-sm);
  background: #fff;
  color: var(--c-ink);
  font-size: 14.5px;
  font-family: inherit;
  cursor: pointer;
  box-shadow: var(--sh-card, 0 4px 24px rgba(15, 23, 42, 0.04));
  transition: var(--ease, all 0.2s ease-in-out);
}
.hot-rec__sort select:focus {
  outline: 2px solid var(--c-accent);
  outline-offset: 1px;
}

.hot-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 14px;
}
@media (max-width: 1500px) {
  .hot-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}
@media (max-width: 1100px) {
  .hot-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 760px) {
  .hot-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 480px) {
  .hot-grid { grid-template-columns: 1fr; }
}

.hot-card {
  position: relative;
  display: flex;
  flex-direction: column;
  padding: 0;
  border: 1px solid transparent;
  border-radius: var(--r-md, 16px);
  background: var(--c-card, #fff);
  box-shadow: var(--sh-card, 0 4px 24px rgba(15, 23, 42, 0.04));
  transition: var(--ease, all 0.2s ease-in-out);
  overflow: hidden;
}
.hot-card:hover {
  border-color: var(--c-accent);
  transform: translateY(-6px);
  box-shadow: var(--sh-hover, 0 18px 40px rgba(15, 23, 42, 0.12));
}

.hot-card__badge {
  position: absolute;
  top: 6px;
  right: 6px;
  z-index: 2;
  padding: 3px 10px;
  border-radius: var(--r-pill);
  font-size: 12.5px;
  font-weight: 600;
  line-height: 1.5;
  color: #fff;
  backdrop-filter: blur(4px);
}
.hot-card__badge.is-hot {
  background: linear-gradient(135deg, rgba(245, 34, 45, 0.92), rgba(255, 122, 69, 0.8));
}
.hot-card__badge.is-stock {
  background: linear-gradient(135deg, rgba(24, 144, 255, 0.92), rgba(0, 148, 232, 0.78));
}

.hot-card__media {
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 4 / 3;
  margin-bottom: 4px;
  border-radius: var(--r-sm);
  background: #fff;
  overflow: hidden;
}
.hot-card__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: var(--ease, all 0.2s ease-in-out);
}
.hot-card:hover .hot-card__media img {
  transform: scale(1.05);
}
.hot-card__ph {
  width: 62%;
  height: 62%;
}

.hot-card__body {
  flex: 1 1 auto;
  min-height: 0;
}
.hot-card__name {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  padding-left: 6px;
  font-family: 'Microsoft YaHei', 'PingFang SC', 'Hiragino Sans GB', sans-serif;
  font-size: 14.5px;
  font-weight: 400;
  line-height: 1.3;
  letter-spacing: 0;
  color: var(--c-muted);
  -webkit-font-smoothing: antialiased;
  text-decoration: none;
}
.hot-card__name:hover {
  color: var(--c-accent);
}
.hot-card__sku {
  margin: 1px 0 0;
  padding-left: 6px;
  font-family: var(--font-mono);
  font-size: 13px;
  letter-spacing: 0.01em;
  color: var(--c-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.hot-card__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-top: 0;
  padding-top: 0;
  border-top: 1px solid var(--c-line);
}
.hot-card__price {
  font-size: 22.5px;
  font-weight: 800;
  line-height: 1;
  color: var(--c-price);
}
.hot-card__price i {
  margin-right: 1px;
  font-size: 14.5px;
  font-style: normal;
}
.hot-card__add {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 34px;
  height: 34px;
  margin-right: 8px;
  border-radius: 50%;
  background: var(--c-price-soft);
  color: var(--c-price);
  transition: var(--ease, all 0.2s ease-in-out);
}
.hot-card__add:hover {
  background: var(--c-price);
  color: #fff;
}

.hot-card__ghost {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  display: flex;
  gap: 8px;
  padding: 12px;
  background: linear-gradient(to top, rgba(255, 255, 255, 0.98), rgba(255, 255, 255, 0.86));
  backdrop-filter: blur(6px);
  transform: translateY(110%);
  opacity: 0;
  transition: var(--ease, all 0.2s ease-in-out);
}
.hot-card:hover .hot-card__ghost {
  transform: translateY(0);
  opacity: 1;
}
.hot-ghost {
  flex: 1 1 0;
  padding: 8px 10px;
  border: 1px solid var(--c-accent);
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-accent);
  font-size: 13.5px;
  font-weight: 600;
  text-align: center;
  text-decoration: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.hot-ghost:hover {
  background: var(--c-accent-soft);
}
.hot-ghost.is-primary {
  background: var(--c-accent);
  border-color: var(--c-accent);
  color: #fff;
}
.hot-ghost.is-primary:hover {
  background: #0082cc;
}

.hot-card.is-skeleton {
  pointer-events: none;
}

/* ================= 热门品牌 / 合作伙伴：无限流光轨道 ================= */
.brand-flow {
  position: relative;
  margin-top: 12px;
  padding: 20px 0 20px;
  overflow: hidden;
  background: var(--c-ink);
  isolation: isolate;
}
/* 微弱网格线 */
.brand-flow::before {
  content: '';
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(148, 163, 184, 0.07) 1px, transparent 1px),
    linear-gradient(90deg, rgba(148, 163, 184, 0.07) 1px, transparent 1px);
  background-size: 56px 56px;
  mask-image: radial-gradient(120% 100% at 50% 0%, #000 30%, transparent 100%);
  -webkit-mask-image: radial-gradient(120% 100% at 50% 0%, #000 30%, transparent 100%);
  pointer-events: none;
}
/* 背景光晕（跟随鼠标偏移） */
.brand-flow__glow {
  position: absolute;
  inset: 0;
  z-index: 0;
  pointer-events: none;
}
.brand-flow__blob {
  position: absolute;
  width: 560px;
  height: 560px;
  border-radius: 50%;
  filter: blur(96px);
  opacity: 0.5;
  transition: transform 0.6s cubic-bezier(0.22, 0.61, 0.36, 1);
  will-change: transform;
}
.brand-flow__blob.is-a {
  top: -180px;
  left: 4%;
  background: radial-gradient(circle, rgba(0, 148, 232, 0.85), transparent 68%);
}
.brand-flow__blob.is-b {
  right: 2%;
  bottom: -240px;
  background: radial-gradient(circle, rgba(124, 58, 237, 0.7), transparent 68%);
}
.brand-flow__inner {
  position: relative;
  z-index: 1;
}

.brand-flow__head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}
.brand-flow__tabs {
  display: flex;
  align-items: baseline;
  gap: 28px;
}
.brand-flow__tab {
  padding: 0 0 6px;
  border: 0;
  border-bottom: 3px solid transparent;
  background: none;
  color: rgba(226, 232, 240, 0.5);
  font-family: inherit;
  font-size: 32.5px;
  font-weight: 800;
  letter-spacing: -0.02em;
  line-height: 1.1;
  cursor: pointer;
  transition: color 0.2s ease, border-color 0.2s ease;
}
.brand-flow__tab:hover {
  color: rgba(226, 232, 240, 0.85);
}
.brand-flow__tab.is-active {
  color: #fff;
  border-bottom-color: var(--c-accent);
}
.brand-flow__more {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding-bottom: 8px;
  color: rgba(203, 213, 225, 0.8);
  font-size: 14.5px;
  font-weight: 600;
  letter-spacing: 0.08em;
  text-decoration: none;
  transition: color 0.2s ease, gap 0.2s ease;
}
.brand-flow__more:hover {
  gap: 10px;
  color: #fff;
}

.brand-row {
  position: relative;
  overflow: hidden;
  padding: 6px 0;
  mask-image: linear-gradient(to right, transparent, #000 10%, #000 90%, transparent);
  -webkit-mask-image: linear-gradient(to right, transparent, #000 10%, #000 90%, transparent);
  transition: opacity 0.3s ease, filter 0.3s ease;
}
.brand-row + .brand-row {
  margin-top: 18px;
}
.brand-row.is-dim {
  opacity: 0.5;
}
.brand-row.is-dim:hover {
  opacity: 1;
}
.brand-track {
  display: flex;
  width: max-content;
  animation: brand-flow-left 48s linear infinite;
}
.brand-row--reverse .brand-track {
  animation-name: brand-flow-right;
  animation-duration: 56s;
}
/* 悬停暂停整条轨道 */
.brand-row:hover .brand-track {
  animation-play-state: paused;
}
@keyframes brand-flow-left {
  from { transform: translate3d(0, 0, 0); }
  to { transform: translate3d(-50%, 0, 0); }
}
@keyframes brand-flow-right {
  from { transform: translate3d(-50%, 0, 0); }
  to { transform: translate3d(0, 0, 0); }
}
@media (prefers-reduced-motion: reduce) {
  .brand-track { animation: none; }
}

.brand-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  height: 68px;
  min-width: 132px;
  margin-right: 16px;
  padding: 0 26px;
  border: 1px solid rgba(255, 255, 255, 0.4);
  border-radius: var(--r-pill);
  background: rgba(255, 255, 255, 0.9);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  box-shadow: 0 8px 22px rgba(2, 6, 23, 0.35);
  text-decoration: none;
  transition: transform 0.25s ease, box-shadow 0.25s ease, opacity 0.25s ease, filter 0.25s ease;
  will-change: transform;
}
.brand-badge img {
  display: block;
  max-width: 120px;
  height: 36px;
  object-fit: contain;
}
/* 徽章只呈现 Logo（字标本身即品牌名），品牌名通过 title/alt 提供 */
.brand-badge:hover {
  transform: scale(1.09);
  box-shadow:
    0 0 0 2px color-mix(in srgb, var(--brand, var(--c-accent)) 78%, transparent),
    0 16px 40px color-mix(in srgb, var(--brand, var(--c-accent)) 62%, transparent);
}
/* 聚焦效应：悬停某徽章时，同轨道其它徽章变暗模糊 */
.brand-row:has(.brand-badge:hover) .brand-badge:not(:hover) {
  opacity: 0.3;
  filter: blur(2px);
}

/* ================= 行业新闻：杂志头版 ================= */
.news-mag {
  margin-top: 12px;
  padding: 12px 0 12px;
  background: var(--c-bg);
}
.news-mag__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 8px;
}
.news-mag__title {
  position: relative;
  margin: 0;
  padding-left: 14px;
  font-size: 24.5px;
  font-weight: 800;
  letter-spacing: -0.01em;
  color: var(--c-ink);
}
.news-mag__title::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 4px;
  height: 22px;
  border-radius: var(--r-xs);
  background: var(--c-accent);
}
.news-mag__more {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--c-muted);
  font-size: 14.5px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-decoration: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.news-mag__more:hover {
  gap: 10px;
  color: var(--c-accent);
}
.news-mag__grid {
  display: grid;
  grid-template-columns: minmax(0, 40%) minmax(0, 1fr);
  gap: 16px;
}
@media (max-width: 900px) {
  .news-mag__grid { grid-template-columns: 1fr; }
}
.news-mag__empty {
  padding: 60px 0;
  text-align: center;
  color: var(--c-label);
}

/* 头条：16:9 大图 + 底部深色渐变遮罩 */
.news-hero {
  position: relative;
  display: flex;
  flex-direction: column;
  border-radius: var(--r-md, 16px);
  background: #fff;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
  overflow: hidden;
  text-decoration: none;
}
.news-hero__media {
  position: relative;
  flex: 1 1 auto;
  min-height: 180px;
  aspect-ratio: 2 / 1;
  background: var(--c-dark-ink);
  overflow: hidden;
}
.news-hero__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.5s ease;
}
.news-hero:hover .news-hero__media img {
  transform: scale(1.04);
}
.news-hero__tag {
  position: absolute;
  top: 10px;
  left: 10px;
  z-index: 2;
  padding: 3px 10px;
  border-radius: var(--r-pill);
  background: linear-gradient(135deg, var(--c-hot), #ff7a45);
  color: #fff;
  font-size: 12.5px;
  font-weight: 700;
  letter-spacing: 0.06em;
  box-shadow: 0 6px 16px rgba(245, 34, 45, 0.4);
}
.news-hero__shade {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  padding: 70px 16px 14px;
  background: linear-gradient(
    to top,
    rgba(2, 6, 23, 0.98) 0%,
    rgba(2, 6, 23, 0.96) 55%,
    rgba(2, 6, 23, 0.82) 78%,
    rgba(2, 6, 23, 0.34) 94%,
    transparent 100%
  );
  color: #fff;
}
.news-hero__title {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin: 0;
  font-size: 17.5px;
  font-weight: 800;
  line-height: 1.35;
  letter-spacing: -0.01em;
  color: #fff;
  text-shadow: 0 2px 12px rgba(0, 0, 0, 0.65);
}
.news-hero:hover .news-hero__title {
  color: #9fd8ff;
}
.news-hero__desc {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin: 6px 0 0;
  color: rgba(226, 232, 240, 0.86);
  font-size: 12.5px;
  line-height: 1.5;
}
.news-hero__meta {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 8px;
  color: rgba(203, 213, 225, 0.9);
  font-size: 12px;
}
.news-hero__cate {
  padding: 2px 10px;
  border: 1px solid rgba(255, 255, 255, 0.28);
  border-radius: var(--r-pill);
  font-weight: 600;
}

/* 右侧列表 */
.news-side {
  display: flex;
  flex-direction: column;
  margin: 0;
  padding: 4px 14px;
  list-style: none;
  border-radius: var(--r-md, 16px);
  background: #fff;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
}
.news-side__item + .news-side__item {
  border-top: 1px solid var(--c-line-2);
}
.news-side__link {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 6px 0;
  text-decoration: none;
}
.news-side__thumb {
  flex: 0 0 auto;
  width: 40px;
  height: 40px;
  border-radius: var(--r-sm);
  background: var(--c-line-2);
  overflow: hidden;
}
.news-side__thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.35s ease;
}
.news-side__link:hover .news-side__thumb img {
  transform: scale(1.12);
}
.news-side__title {
  flex: 1 1 auto;
  min-width: 0;
  white-space: nowrap;
  overflow: hidden;
  color: var(--c-ink);
  font-size: 14px;
  font-weight: 600;
  transition: var(--ease, all 0.2s ease-in-out);
}
.news-side__link:hover .news-side__title {
  color: var(--c-accent);
}
.news-side__cate {
  flex: 0 0 auto;
  padding: 1px 8px;
  border-radius: var(--r-pill);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: 12.5px;
  font-weight: 600;
  white-space: nowrap;
}
.news-side__time {
  flex: 0 0 auto;
  width: 44px;
  text-align: right;
  color: var(--c-label);
  font-size: 13px;
  font-variant-numeric: tabular-nums;
}

/* ================= 动态集市流：热门采购 / 热门供应 ================= */
.mk-flow {
  margin-top: 12px;
}
.mk-flow__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}
.mk-col {
  display: flex;
  flex-direction: column;
  padding: 12px 16px 8px;
  border-radius: var(--r-md, 16px);
  background: var(--c-card, #fff);
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
}
.mk-col__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-bottom: 8px;
  border-bottom: 1px solid var(--c-line);
}
.mk-col__ttl {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}
.mk-col__bar {
  width: 4px;
  height: 17px;
  border-radius: 2px;
  background: var(--c-accent);
}
.mk-col__bar.is-sell {
  background: var(--c-price);
}
.mk-col__ttl h2 {
  margin: 0;
  color: var(--c-ink);
  font-size: 18.5px;
  font-weight: 700;
  letter-spacing: 0.01em;
}
.mk-col__cnt {
  padding: 1px 9px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 12.5px;
  line-height: 1.7;
}
.mk-col__pub {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  flex: 0 0 auto;
  color: var(--c-accent);
  font-size: 13.5px;
  text-decoration: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.mk-col__pub svg {
  width: 13px;
  height: 13px;
  transition: transform 0.2s ease;
}
.mk-col__pub:hover svg {
  transform: translateX(3px);
}
.mk-list {
  flex: 1 1 auto;
  margin: 4px 0 0;
  padding: 0;
  list-style: none;
}
.mk-item {
  border-radius: var(--r-sm);
  transition: background 0.2s ease, box-shadow 0.24s ease, transform 0.24s ease;
}
.mk-item:hover {
  background: #fff;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  transform: translateY(-2px);
}
.mk-item + .mk-item {
  border-top: 1px solid #f6f8fb;
}
.mk-item:hover + .mk-item,
.mk-item:hover {
  border-top-color: transparent;
}
.mk-item__link {
  display: grid;
  grid-template-columns: 118px minmax(0, 1fr) auto;
  align-items: center;
  gap: 10px;
  padding: 4px 10px;
  text-decoration: none;
}
.mk-item__sku {
  overflow: hidden;
  color: var(--c-ink);
  font-size: 13.5px;
  font-weight: 700;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.mk-item__body {
  min-width: 0;
}
.mk-item__name {
  margin: 0 0 3px;
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 14.5px;
  font-weight: 500;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.mk-item__tags {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
}
.mk-tag {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 0 7px;
  border-radius: var(--r-xs);
  background: var(--c-bg);
  color: var(--c-label);
  font-size: 12.5px;
  line-height: 1.5;
}
.mk-tag b {
  color: var(--c-muted);
  font-weight: 600;
}
.mk-tag--urgent {
  background: var(--c-hot-soft);
  color: var(--c-hot);
  font-weight: 600;
}
.mk-tag--urgent i {
  width: 5px;
  height: 5px;
  border-radius: 50%;
  background: currentColor;
}
.mk-tag--stock {
  background: var(--c-green-soft);
  color: var(--c-green);
  font-weight: 600;
}
.mk-item__act {
  display: inline-flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 2px;
  flex: 0 0 auto;
  color: var(--c-label);
}
.mk-item__act--quote {
  flex-direction: row;
  align-items: center;
  gap: 3px;
  padding: 6px 12px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  color: var(--c-muted);
  font-size: 13px;
  white-space: nowrap;
  transition: var(--ease, all 0.2s ease-in-out);
}
.mk-item__act--quote svg {
  width: 12px;
  height: 12px;
}
.mk-item:hover .mk-item__act--quote {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.mk-price {
  color: var(--c-price);
  font-size: 19.5px;
  font-weight: 700;
  line-height: 1.2;
}
.mk-price i {
  margin-right: 1px;
  font-size: 12.5px;
  font-style: normal;
  font-weight: 600;
}
.mk-price--ask {
  color: var(--c-label);
  font-size: 14.5px;
  font-weight: 600;
}
.mk-item__act em {
  color: var(--c-label);
  font-size: 12.5px;
  font-style: normal;
}
.mk-item--skel {
  padding: 13px 12px;
  border-top: 1px solid #f6f8fb;
}
.mk-item--skel .skeleton {
  display: block;
  height: 32px;
}
.mk-more {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  height: 30px;
  margin-top: 8px;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  color: var(--c-muted);
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.mk-more::before {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(120deg, var(--c-accent), #35b0f0);
  transform: translateX(-101%);
  transition: transform 0.32s cubic-bezier(0.22, 0.61, 0.36, 1);
}
.mk-more span,
.mk-more svg {
  position: relative;
  z-index: 1;
}
.mk-more svg {
  width: 14px;
  height: 14px;
  transition: transform 0.24s ease;
}
.mk-more:hover {
  border-color: transparent;
  color: #fff;
}
.mk-more:hover::before {
  transform: translateX(0);
}
.mk-more:hover svg {
  transform: translateX(3px);
}

/* ================= 实时数据信任墙 ================= */
.tw-wall {
  margin-top: 11px;
}
.tw-wall__grid {
  display: grid;
  grid-template-columns: minmax(0, 4fr) minmax(0, 3fr) minmax(0, 3fr);
  gap: 20px;
}
.tw-card {
  display: flex;
  flex-direction: column;
  min-width: 0;
  padding: 10px 14px;
  border-radius: var(--r-md, 16px);
  background: var(--c-card, #fff);
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
  transition: box-shadow 0.24s ease;
}
.tw-card:hover {
  box-shadow: var(--sh-soft-hover, 0 12px 32px rgba(0, 0, 0, 0.08));
}
.tw-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-bottom: 8px;
  border-bottom: 1px solid var(--c-line);
}
.tw-card__ttl {
  display: flex;
  align-items: baseline;
  gap: 8px;
  margin: 0;
  min-width: 0;
}
.tw-card__ttl b {
  color: var(--c-ink);
  font-size: 17.5px;
  font-weight: 700;
}
.tw-card__ttl span {
  color: var(--c-label);
  font-size: 12.5px;
}
.tw-card__more {
  flex: 0 0 auto;
  color: var(--c-accent);
  font-size: 13px;
  text-decoration: none;
}
.tw-card__more:hover {
  text-decoration: underline;
}
.tw-live {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  flex: 0 0 auto;
  color: var(--c-green);
  font-size: 12.5px;
  font-weight: 600;
}
.tw-live i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
  box-shadow: 0 0 0 0 rgba(15, 157, 88, 0.55);
  animation: tw-pulse 1.8s ease-out infinite;
}
@keyframes tw-pulse {
  0% { box-shadow: 0 0 0 0 rgba(15, 157, 88, 0.5); }
  70% { box-shadow: 0 0 0 7px rgba(15, 157, 88, 0); }
  100% { box-shadow: 0 0 0 0 rgba(15, 157, 88, 0); }
}
/* 成交流水：垂直无缝滚动 */
.tw-marquee {
  position: relative;
  flex: 1 1 auto;
  height: 230px;
  margin-top: 6px;
  overflow: hidden;
  -webkit-mask-image: linear-gradient(180deg, transparent, #000 26px, #000 calc(100% - 26px), transparent);
  mask-image: linear-gradient(180deg, transparent, #000 26px, #000 calc(100% - 26px), transparent);
}
.tw-marquee__track {
  display: flex;
  flex-direction: column;
  animation: tw-roll var(--dur, 24s) linear infinite;
}
.tw-marquee:hover .tw-marquee__track {
  animation-play-state: paused;
}
@keyframes tw-roll {
  from { transform: translateY(0); }
  to { transform: translateY(-50%); }
}
.tw-deal {
  display: grid;
  grid-template-columns: 92px minmax(0, 1fr) auto;
  grid-template-areas:
    'tel mid mid'
    'tel qty amt';
  align-items: center;
  gap: 2px 10px;
  padding: 5px 10px;
  border-radius: var(--r-sm);
  transition: background 0.2s ease;
}
.tw-deal:hover {
  background: var(--c-bg);
}
.tw-deal__tel {
  grid-area: tel;
  color: var(--c-muted);
  font-size: 13px;
  font-weight: 600;
}
.tw-deal__mid {
  grid-area: mid;
  overflow: hidden;
  color: var(--c-label);
  font-size: 13px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.tw-deal__mid b {
  color: var(--c-ink-2);
  font-weight: 600;
}
.tw-deal__qty {
  grid-area: qty;
  color: var(--c-label);
  font-size: 12.5px;
}
.tw-deal__qty b {
  color: var(--c-muted);
  font-weight: 600;
}
.tw-deal__amt {
  grid-area: amt;
  justify-self: end;
  color: var(--c-price);
  font-size: 14.5px;
  font-weight: 700;
}
/* 品牌商 / 会员列表 */
.tw-list {
  flex: 1 1 auto;
  margin: 5px 0 0;
  padding: 0;
  list-style: none;
}
.tw-row + .tw-row {
  border-top: 1px solid #f6f8fb;
}
.tw-row__link {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 4px 8px;
  border-radius: var(--r-sm);
  color: inherit;
  text-decoration: none;
  transition: background 0.2s ease;
}
.tw-row__link:hover {
  background: var(--c-bg);
}
.tw-row__link--static {
  cursor: default;
}
.tw-row__link--static:hover {
  background: transparent;
}
.tw-row__logo,
.tw-row__ava {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 28px;
  height: 28px;
  border-radius: var(--r-sm);
  font-size: 13px;
  font-weight: 700;
}
.tw-row__logo {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.tw-row__ava {
  border-radius: 50%;
  background: var(--c-blue-soft);
  color: #4e73df;
}
.tw-row__main {
  display: flex;
  flex-direction: column;
  gap: 1px;
  min-width: 0;
  flex: 1 1 auto;
}
.tw-row__name {
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 14px;
  font-weight: 500;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.tw-row__meta {
  color: var(--c-label);
  font-size: 12px;
}
.tw-row__go {
  flex: 0 0 auto;
  width: 14px;
  height: 14px;
  color: var(--c-line);
  transition: transform 0.2s ease, color 0.2s ease;
}
.tw-row__link:hover .tw-row__go {
  color: var(--c-accent);
  transform: translateX(3px);
}
.tw-empty {
  padding: 28px 0;
  color: var(--c-label);
  font-size: 13.5px;
  text-align: center;
}

@media (max-width: 1200px) {
  .mk-flow__grid,
  .tw-wall__grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
@media (max-width: 640px) {
  .mk-item__link {
    grid-template-columns: minmax(0, 1fr) auto;
  }
  .mk-item__sku {
    grid-column: 1 / -1;
  }
}
</style>
