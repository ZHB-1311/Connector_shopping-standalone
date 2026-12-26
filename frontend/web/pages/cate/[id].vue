<template>
  <div class="container box-height goods_cate">
    <!-- 快速筛选弹窗：由筛选卡片的「更多」打开，打开时定位到该筛选项（对齐立创） -->
    <QuickFilter
      v-model:open="quickOpen"
      :focus-key="quickFocusKey"
      :attrs="attrs"
      :brand-item="brandItem"
      :selected-map="selectedAttrMap"
      :selected-sellers="selectedSellerIds"
      :brand-id="filters.brand_id"
      @apply="onQuickApply"
    />
    <!-- ===== 分类头部：一级分类标题卡 + 二级分类快捷入口 ===== -->
    <header class="ct-head">
      <div class="ct-head__main">
        <h1 class="ct-head__title">{{ cateName(cateInfo?.name || (isAll ? '全部产品' : '商品分类')) }}</h1>
        <button
          type="button"
          class="ct-head__count ct-head__count--btn"
          title="清空全部筛选条件并回到第 1 页"
          @click="resetFromCount"
        >共 <b class="num">{{ baseTotal || total }}</b> 个型号</button>
      </div>

      <div v-if="subCates.length" class="ct-subpanel">
        <div class="ct-subpanel__hd">
          <span class="ct-subpanel__label">子类目</span>
          <span class="ct-subpanel__hint">共 {{ subCates.length }} 个</span>
        </div>
        <div class="ct-subpanel__grid">
          <NuxtLink
            v-for="vo in subCates"
            :key="'p' + vo.id"
            class="ct-subpanel__item"
            :class="{ 'is-on': Number(vo.id) === cateId, 'is-empty': !Number(vo.num) }"
            :title="`${vo.name}（${vo.num} 个型号）`"
            :to="`/cate/${vo.id}`"
          >
            <span class="nm">{{ vo.name }}</span><span class="num">{{ vo.num }}</span>
          </NuxtLink>
        </div>
      </div>
    </header>

    <!-- ===== 粘性工具栏 ===== -->
    <div class="ct-toolbar">
      <div class="ct-toolbar__sort">
        <button
          v-for="s in sortOptions"
          :key="s.name"
          type="button"
          class="ct-pill"
          :class="{ 'is-on': sortname === s.name }"
          @click="setSort(s.name)"
        >
          {{ s.label }}
          <svg
            class="ct-pill__arrow"
            :class="{ 'is-asc': sortname === s.name && sorttype === 'asc' }"
            viewBox="0 0 24 24"
            aria-hidden="true"
          >
            <path d="M12 5v14M7 12l5 7 5-7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </button>
        <button
          type="button"
          class="ct-pill ct-pill--price"
          :class="{ 'is-on': sortname === 'price' }"
          @click="togglePrice"
        >
          价格
          <svg
            class="ct-pill__arrow"
            :class="{ 'is-asc': sortname === 'price' && sorttype === 'asc' }"
            viewBox="0 0 24 24"
            aria-hidden="true"
          >
            <path d="M12 5v14M7 12l5 7 5-7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </button>
        <!-- 替代品「展开/合并」：与排序胶囊同款样式；按钮文字＝点击后要做的动作（展开态写「替代品合并」，点了再写「替代品展开」） -->
        <button
          type="button"
          class="ct-pill"
          :class="{ 'is-on': mergeAlts }"
          :title="mergeAlts ? '当前按盖楼码合并，点击展开全部替代品' : '点击合并同盖楼码的替代品，只显示第一件'"
          @click="toggleMergeAlts"
        >{{ mergeAlts ? '替代品合并' : '替代品展开' }}</button>
        <!-- 数量常显（展开/合并两种状态都有）：展开态=全部条数；合并态后端 total 即按盖楼码分组后的组数，数字随状态自动变化 -->
        <span class="ct-head__count">共 <b class="num">{{ total }}</b> 条</span>
      </div>

      <div class="ct-toolbar__tools">
        <button
          v-for="t in tagFilters"
          :key="t.name"
          type="button"
          class="ct-tag"
          :class="{ 'is-on': sortname === t.name }"
          @click="toggleTag(t.name)"
        >{{ t.label }}</button>

        <label class="ct-switch" :class="{ 'is-on': filters.stock === 1 }">
          <input type="checkbox" :checked="filters.stock === 1" @change="toggleStock">
          <span class="ct-switch__track"><span class="ct-switch__thumb" /></span>
          <span class="ct-switch__label">仅显示有货</span>
        </label>

        <div class="ct-seg" role="group" aria-label="视图切换">
          <button
            type="button"
            class="ct-seg__btn"
            :class="{ 'is-on': viewMode === 'grid' }"
            aria-label="图片视图"
            @click="viewMode = 'grid'"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.6" /><rect x="13.5" y="3.5" width="7" height="7" rx="1.6" /><rect x="3.5" y="13.5" width="7" height="7" rx="1.6" /><rect x="13.5" y="13.5" width="7" height="7" rx="1.6" /></svg>
          </button>
          <button
            type="button"
            class="ct-seg__btn"
            :class="{ 'is-on': viewMode === 'table' }"
            aria-label="列表视图"
            @click="viewMode = 'table'"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
          </button>
        </div>

        <div class="ct-search">
          <svg class="ct-search__ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          <input v-model="resKeyword" type="text" placeholder="搜索" autocomplete="off" @keyup.enter="searchInResult">
          <button v-if="resKeyword" type="button" class="ct-search__clear" aria-label="清空" @click="clearSearch">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7 7 17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
          </button>
        </div>
      </div>

      <!-- 日期筛选独占一行：选完写回 URL，由 watch 重拉商品列表，按 sp_goods.create_time 过滤 -->
      <div v-if="dateFilterShow" class="ct-daterow">
        <span class="ct-daterow__label">按添加时间筛选</span>
        <span class="ct-date__box" :class="{ 'is-on': !!startDate || !!endDate }">
          <input class="ct-date__input" :type="startInputType" :value="startDate" placeholder="开始日期" :max="endDate" aria-label="开始日期" @click="focusDateInput('start', $event)" @blur="blurDateInput('start')" @change="applyDateRange('start', $event)">
          <span class="ct-date__sep">~</span>
          <input class="ct-date__input" :type="endInputType" :value="endDate" placeholder="结束日期" :min="startDate" aria-label="结束日期" @click="focusDateInput('end', $event)" @blur="blurDateInput('end')" @change="applyDateRange('end', $event)">
          <button v-if="startDate || endDate" type="button" class="ct-date__clear" title="清除日期筛选" @click="clearDateRange">×</button>
        </span>
        <span v-if="startDate || endDate" class="ct-daterow__hint">已筛选：{{ startDate || '不限' }} ~ {{ endDate || '不限' }}</span>
      </div>
    </div>

    <div class="ct-body">
      <!-- ===== 筛选条件（对齐 test 站：卡片 + 纵向可搜索列表，上下堆叠） ===== -->
      <aside class="ct-filters">
        <div class="ct-filters__head">
          <span>筛选条件</span>
          <button v-if="hasFilters || filters.minprice || filters.maxprice || filters.bnum" type="button" class="ct-filters__clear" @click="resetFilters">清空</button>
        </div>

        <div class="ct-filters__row">
        <!-- 品牌：数据源 = 后台「商品规格」页该分类模板里的品牌规格值（后台填什么这里就展示什么）；
             点击筛的是该规格值绑定的供应商（seller_id），商品按自己的 seller_id 归属 -->
        <section v-if="brandCardVisible" class="ct-group ct-group--opts">
          <div class="ct-group__bar">
            <h2 class="ct-group__title">品牌</h2>
            <button type="button" class="ct-group__more" @click="openQuick('brand')">更多</button>
          </div>
          <div class="ct-group__search">
            <input v-model="groupKw.brand" type="text" placeholder="搜索品牌">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          </div>
          <div class="ct-group__list" @scroll="onCardScroll($event, 'brand')">
            <a
              v-for="v in shownBrandValues"
              :key="v.id"
              href="javascript:;"
              class="ct-opt-row"
              :class="{ 'is-on': isSellerOn(v), 'is-off': isSellerOff(v) }"
              :title="v.rule_value && v.rule_value !== v.value ? `后台规格值：${v.rule_value}` : v.value"
              @click="onBrandClick(v)"
            >
              <span class="ct-opt-row__tick" aria-hidden="true"></span>
              <span class="ct-opt-row__val">{{ v.value }}</span>
            </a>
            <p v-if="!shownBrandValues.length" class="ct-group__empty">没有匹配的品牌</p>
          </div>
        </section>

        <!-- 属性筛选（「品牌归属地」由 applyMeta 提到最前，落在原「产地」卡的位置） -->
        <section v-for="a in visibleAttrs" :key="a.id" class="ct-group ct-group--opts">
          <div class="ct-group__bar">
            <h2 class="ct-group__title">{{ a.title }}</h2>
            <button type="button" class="ct-group__more" @click="openQuick('a' + a.id)">更多</button>
          </div>
          <div class="ct-group__search">
            <input v-model="groupKw['attr' + a.id]" type="text" placeholder="搜索">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          </div>
          <div class="ct-group__list" @scroll="onCardScroll($event, 'attr' + a.id)">
            <a
              v-for="v in shownAttrValues(a)"
              :key="v.id"
              href="javascript:;"
              class="ct-opt-row"
              :class="{ 'is-on': isAttrOn(a.id, v.id), 'is-off': isAttrOff(a, v) }"
              @click="onAttrClick(a, v)"
            >
              <span class="ct-opt-row__tick" aria-hidden="true"></span>
              <span class="ct-opt-row__val">{{ v.value }}</span>
            </a>
          </div>
        </section>

        <p v-if="!brandCardVisible && !visibleAttrs.length" class="ct-filters__empty">该分类暂无可筛选条件</p>
        </div>
      </aside>

      <!-- ===== 右侧：商品列表 ===== -->
      <main ref="listRef" class="ct-main" :class="{ 'is-busy': loading }">
        <!-- 已选条件 -->
        <div v-if="hasFilters || filters.minprice || filters.maxprice || filters.bnum" class="ct-chips">
          <span v-if="filters.brand_id" class="ct-chip">品牌：{{ brandName }}<em @click="toggleBrand(filters.brand_id)">×</em></span>
          <span v-for="v in selectedBrands" :key="'brand' + v.id" class="ct-chip">
            品牌：{{ v.value }}<em @click="removeBrand(v)">×</em>
          </span>
          <span v-if="filters.minprice || filters.maxprice" class="ct-chip">
            价格：{{ filters.minprice || 0 }} - {{ filters.maxprice || '不限' }}
            <em @click="pushQuery({ minprice: 0, maxprice: 0, page: 1 })">×</em>
          </span>
          <span v-if="filters.bnum" class="ct-chip">
            需求数量：{{ filters.bnum }}
            <em @click="pushQuery({ bnum: 0, page: 1 })">×</em>
          </span>
          <span v-for="c in selectedAttrChips" :key="c.itemId + ':' + c.valId" class="ct-chip">
            {{ c.title }}：{{ c.item }}<em @click="removeAttrVal(c.itemId, c.valId)">×</em>
          </span>
        </div>

        <!-- 空态 -->
        <div v-if="!list.length" class="ct-empty">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
          <p>没有找到符合条件的商品</p>
        </div>

        <!-- 列表视图：单行七列（图 / 料号·名称·副信息·工具 / 参数 / 优惠券 / 价格 / 库存 / 操作），
             购买数量已并入操作列（步进器+小计在按钮上方），行高 172px 容纳合并后的纵向内容 -->
        <div v-else-if="viewMode === 'table'" class="ct-list" :class="{ 'is-coupon-off': !couponColShow }">
          <div class="ct-list__head">
            <span class="ct-list__hc ct-list__hc--media"></span>
            <span class="ct-list__hc ct-list__hc--info">商品信息</span>
            <span class="ct-list__hc">参数</span>
            <span class="ct-list__hc">优惠券</span>
            <span class="ct-list__hc">价格</span>
            <span class="ct-list__hc">库存</span>
            <span class="ct-list__hc ct-list__hc--acts">操作</span>
          </div>
          <article
            v-for="g in list"
            :key="g.id"
            class="ct-row"
            :class="{ 'is-hasstaff': isStaffRow }"
          >
            <NuxtLink class="ct-row__media" :to="`/goods/${g.id}`">
              <img v-if="g._img" :src="g._img" :alt="g.sku" loading="lazy" decoding="async">
              <span v-else class="ct-noimg">暂无图片</span>
            </NuxtLink>
            <CardStaffActions :goods="g" />

            <!-- ① 信息列：料号 → 商品名 → 副信息（品牌/编码/包装/类目）→（贴底）工具行 -->
            <div class="ct-row__info">
              <p class="ct-row__sku">
                <span class="ct-row__brandk">商品料号:</span>
                <NuxtLink class="ct-row__title" :to="`/goods/${g.id}`" :title="g.sku">{{ g.sku || '—' }}</NuxtLink>
              </p>
              <p class="ct-row__name" :title="g.name"><span class="ct-row__brandk">商品名称:</span>{{ g.name || '—' }}</p>

              <!-- 副信息：品牌 / 商品编码 / 包装 / 类目 / 描述 -->
              <div class="ct-row__meta2">
                <p v-if="brandRowOf(g)" class="ct-row__line" :title="brandRowOf(g)">
                  <span class="ct-row__brandk">品牌:</span>{{ brandRowOf(g) }}
                </p>
                <p class="ct-row__line" :title="g.pcode || '--'">
                  <span class="ct-row__brandk">商品编号:</span>{{ g.pcode || '--' }}
                </p>
                <p v-if="catePathOf(g)" class="ct-row__line ct-row__line--wide" :title="catePathOf(g)">
                  <span class="ct-row__brandk">类目:</span>{{ catePathOf(g) }}
                </p>
                <p v-if="g.sub_name" class="ct-row__line" :title="g.sub_name">
                  <span class="ct-row__brandk">描述:</span>{{ g.sub_name }}
                </p>
              </div>

              <!-- 工具行（贴信息列底部）：收藏 / 数据手册 / 复制料号 / 替代料 / 对比，弱化为文字链 -->
              <div class="ct-row__tools">
                <button type="button" class="ct-tool" :class="{ 'is-on': !!collected[g.id] }" @click="collect(g)">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                  {{ collected[g.id] ? '已收藏' : '收藏' }}
                </button>
                <a v-if="g.epdf" class="ct-tool" :href="g.epdf" target="_blank" rel="noopener" title="数据手册（PDF）">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm7 1.5V9h5.5L13 3.5Z"/></svg>
                  数据手册
                </a>
                <button v-else type="button" class="ct-tool is-disabled" disabled>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm7 1.5V9h5.5L13 3.5Z"/></svg>
                  数据手册
                </button>
                <button type="button" class="ct-tool" :disabled="!g.sku" @click="copySku(g)">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9 1h9a2 2 0 0 1 2 2v12h-2V3H9V1Zm-4 4h9a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Zm0 2v14h9V7H5Z"/></svg>
                  复制料号
                </button>
                <!-- 替代料：跳该商品详情（返回会自动还原列表与滚动位置） -->
                <NuxtLink
                  v-if="Number(g.low) > 1"
                  class="ct-tool ct-row__alt"
                  :to="`/goods/${g.id}`"
                  :title="`同型号（盖楼码 ${g.glm || '—'}）共有 ${g.low} 个商品，点击查看替代料详情`"
                >替代料({{ Number(g.low) - 1 }})</NuxtLink>
                <!-- 对比：加入/移出底部对比栏，已在栏里高亮 -->
                <button
                  type="button"
                  class="ct-tool"
                  :class="{ 'is-on': hydrated && rowInCompare(g.id) }"
                  :title="hydrated && rowInCompare(g.id) ? '已在对比栏，点击移除' : '加入对比栏'"
                  @click="toggleCompareRow(g)"
                >{{ hydrated && rowInCompare(g.id) ? '已对比' : '对比' }}</button>
              </div>
            </div>

            <!-- ② 参数：双列排布，最多 10 项（5 行 × 2 列），品牌已在副信息行展示故排除 -->
            <ul class="ct-params">
              <li v-for="(a, i) in paramRows(g)" :key="i" class="ct-params__row" :title="`${a.name}：${a.value}`">
                <em>{{ a.name }}:</em><span class="ct-params__val">{{ a.value }}</span>
              </li>
              <li v-if="!paramRows(g).length && !g.sub_name" class="ct-params__na">—</li>
            </ul>

            <!-- 优惠券：独立一列（与搜索页 /search 同构、对齐竞品布局）——
                 有可领券才渲染胶囊，下面带门槛小字；无券显示 — 占位，列宽恒定不挤压价格列 -->
            <div class="ct-row__coupon">
              <template v-if="claimableCoupon">
                <button
                  type="button"
                  class="ct-cpn__btn"
                  :disabled="couponBusy"
                  :title="`满${claimableCoupon.threshold_amount || 0}可用，点击领取`"
                  @click="claimCoupon(claimableCoupon)"
                >
                  <b v-if="Number(claimableCoupon.type) === 2">{{ Number(claimableCoupon.discount) * 10 }}折</b>
                  <b v-else>¥{{ claimableCoupon.amount }}</b>
                  券
                </button>
                <i v-if="Number(claimableCoupon.is_threshold) === 1" class="ct-row__cpn-th">满{{ claimableCoupon.threshold_amount }}可用</i>
              </template>
              <span v-else class="ct-params__na">—</span>
            </div>

            <!-- 价格：当前档位+单价 + 余下阶梯，共四档；只有第四档（批量价）标红，其余灰；档位号用 tierNum 归一避免「100++」 -->
            <div class="ct-row__price">
              <div class="ct-lad" :class="{ 'is-hot': tierNum(rowUnitTier(g).tier) === hotTierNum(g) }">
                <span class="ct-lad__q">{{ rowTierLabel(g) }}</span>
                <b class="ct-lad__p num">{{ rowUnitText(g) }}</b>
              </div>
              <div v-for="(t, i) in ladderTail(g)" :key="i" class="ct-lad" :class="{ 'is-hot': tierNum(t) === hotTierNum(g) }">
                <span class="ct-lad__q">{{ tierNum(t) }}+</span>
                <b class="ct-lad__p num">¥{{ t.price }}</b>
              </div>
              <p v-if="!ladderTail(g).length && !(g.listprice || []).length" class="ct-params__na">面议</p>
              <p v-if="g.clearance" class="ct-row__clr">
                清仓 {{ g.clearance.discount_text }}
                <s v-if="g.pricex_original">¥{{ g.pricex_original }}</s>
              </p>
            </div>

            <!-- 库存 + 包装规格：发货提示 → 现货数量 → 包装规格 -->
            <div class="ct-row__stock">
              <p class="ct-row__delivery">现货最快4小时发货</p>
              <span class="ct-row__stocknum num" :title="stockText(g)"><em class="ct-row__stocklabel">现货数量:</em>{{ fmtNum(g.stock) }}</span>
              <span v-if="packUnitText(g)" class="ct-row__packunit">包装:{{ packUnitText(g) }}</span>
            </div>

            <!-- 操作：购买数量（步进器在上、小计在下）并入本列并置于按钮上方，原按钮与已售整体下移 -->
            <div class="ct-row__acts">
              <div class="ct-row__qty">
                <div class="ct-stepper">
                  <button type="button" aria-label="减少" @click="decQty(g)">−</button>
                  <input v-model.number="qty[g.id]" type="text">
                  <button type="button" aria-label="增加" @click="incQty(g)">+</button>
                </div>
                <p class="ct-row__total">
                  <span>小计:</span>
                  <b class="num" :class="{ 'is-face': rowTotalOf(g) <= 0 }">{{ rowTotalText(g) }}</b>
                </p>
              </div>
              <button type="button" class="ct-btn ct-btn--primary" @click="addCart(g, $event)">加入购物车</button>
              <button type="button" class="ct-btn ct-btn--ghost" @click="buyNow(g)">立即采购</button>
              <p v-if="Number(g.sales) > 0" class="ct-row__sold">已售 {{ fmtNum(g.sales) }}+</p>
            </div>
          </article>
        </div>

        <!-- 网格视图：旧站式紧凑卡片（大图 + 名称/料号/价格/包装） -->
        <div v-else class="pt-grid">
          <ProductTile v-for="g in list" :key="g.id" :goods="g" show-staff />
        </div>

        <Pagination
          v-if="list.length"
          :page="Math.min(page, effLastPage)"
          :last-page="effLastPage"
          :size="pageSize"
          :sizes="PAGE_SIZES"
          @change="go"
          @size-change="changeSize"
        />
        <!-- 免费页数用尽：红色「开通会员」链接引导浏览全部 -->
        <div v-if="vipLocked" class="pg-vip-tip">
          <a href="/vip" class="pg-vip-link">开通会员</a>浏览全部商品数据
        </div>
      </main>
    </div>

    <div class="pc-more-goods"></div>
  </div>

  <div class="c-tlBox_list c-sp" id="c-tlBox_his2" :class="{ 'is-show': box === 'supply' }">
    <h2><i class="icon-arr-dr layui-icon" @click="box = ''">&#xe65a;</i><span>供应产品</span></h2>
    <ul id="c-tlBox_hisLst">
      <li v-for="r in supplylist" :key="r.id">
        <div class="c-tlBox_pro"><div class="c-tlBox_proInfo"><p><NuxtLink :to="`/supply/${r.id}`">{{ r.title }}</NuxtLink></p></div></div>
      </li>
    </ul>
  </div>

  <div class="c-tlBox_list c-sp" id="c-tlBox_his3" :class="{ 'is-show': box === 'purchase' }">
    <h2><i class="icon-arr-dr layui-icon" @click="box = ''">&#xe65a;</i><span>求购产品</span></h2>
    <ul id="c-tlBox_hisLst">
      <li v-for="r in purchaselist" :key="r.id">
        <div class="c-tlBox_pro"><div class="c-tlBox_proInfo"><p><NuxtLink :to="`/purchase/${r.id}`">{{ r.title }}</NuxtLink></p></div></div>
      </li>
    </ul>
  </div>

  <div class="c-tlBox_list" id="c-tlBox_his" :class="{ 'is-show': box === 'rec' }">
    <h2><i class="icon-arr-dr layui-icon" @click="box = ''">&#xe65a;</i><span>推荐产品</span></h2>
    <ul id="c-tlBox_hisLst">
      <li v-for="r in recList" :key="r.id">
        <div class="c-tlBox_pro">
          <div class="c-tlBox_proImg"><img v-if="r._img" :src="r._img" :alt="r.sku" loading="lazy" decoding="async"></div>
          <div class="c-tlBox_proInfo">
            <p><NuxtLink :to="`/goods/${r.goods_id || r.id}`">{{ r.sku }}</NuxtLink></p>
            <p><span class="text-muted">库存：</span><span class="text-danger">{{ r.stock ?? '--' }}</span></p>
          </div>
        </div>
      </li>
    </ul>
  </div>

  <div class="c-tlBox_list" id="c-tlBox_his1" :class="{ 'is-show': box === 'hot' }">
    <h2><i class="icon-arr-dr layui-icon" @click="box = ''">&#xe65a;</i><span>热销产品</span></h2>
    <ul id="c-tlBox_hisLst">
      <li v-for="r in hotSale" :key="r.id">
        <div class="c-tlBox_pro">
          <div class="c-tlBox_proImg"><img v-if="r._img" :src="r._img" :alt="r.sku" loading="lazy" decoding="async"></div>
          <div class="c-tlBox_proInfo">
            <p><NuxtLink :to="`/goods/${r.id}`">{{ r.sku }}</NuxtLink></p>
            <p><span class="text-muted">库存：</span><span class="text-danger">{{ r.stock ?? '--' }}</span></p>
          </div>
        </div>
      </li>
    </ul>
  </div>

  <!-- 底部对比栏 + 对比表弹窗：列表行点「对比」往这里的状态写数据（Teleport 到 body，自动吸底） -->
  <CompareBar @toast="toast" />
</template>

<script setup lang="ts">
usePageCss('goods_cate', 'index')
import { onBeforeUnmount, onMounted, nextTick } from 'vue'
import { addCompare, removeCompare, useCompare, useCompareVisible } from '~/composables/useCompare'
import { sortSpecsForPanel } from '~/composables/specSort'
const route = useRoute()
const router = useRouter()
const id = computed(() => {
  const n = Number(route.params.id)
  return Number.isFinite(n) ? n : 0
})
const isAll = computed(() => !id.value)

const cateInfo = ref<any>(null)
const firstCates = ref<any[]>([])
const subCates = ref<any[]>([])
const brands = ref<any[]>([])
const sellers = ref<any[]>([])
const attrs = ref<any[]>([])
// 「品牌」筛选项（后台「商品规格」页该分类模板里的品牌规格项；每值带绑定的 seller_id）
const brandItem = ref<any>(null)
// 动态筛选计数（立创式）：itemId -> { valId: count }，由 /api/webCate/goods 返回
const facets = ref<Record<string, Record<string, number>> | null>(null)
const recList = ref<any[]>([])
const hotSale = ref<any[]>([])
const purchaselist = ref<any[]>([])
const supplylist = ref<any[]>([])
const cateId = ref(0)
const oneNum = ref(0)

const list = ref<any[]>([])
const total = ref(0)
// baseTotal：分类（一级分类）的总型号数，取接口的未合并总数，合并态下头部数字保持不变
const baseTotal = ref(0)
const loading = ref(false)
const lastPage = ref(1)

/* 替代品「展开 / 合并」：合并交给服务端按 glm 分组，前端只负责传参和记状态 */
// mergeAlts：是否处于合并态；默认展开（与旧站一致），点按钮合并后 URL 带 merge=1
const mergeAlts = computed(() => Number(route.query.merge) === 1)
// toggleMergeAlts：工具栏按钮切换合并/展开，并回到第 1 页（合并后总页数会变，停在旧页可能越界）
function toggleMergeAlts() {
  pushQuery({ merge: mergeAlts.value ? 0 : 1, page: 1 })
}
/* 商品展示模块锚点：翻页后滚动到这里而不是回到页首 */
const listRef = ref<HTMLElement | null>(null)

/* ===== 视图模式：只在当前页面有效，进新分类一律回到网格 ===== */
// 不再读写 cookie：服务端与客户端首帧都从 grid 开始，既避免 hydration 结构错位，也不把上一次的列表视图带过去
const viewMode = ref<'grid' | 'table'>('grid') // 初始值固定为网格，工具栏高亮与列表/网格分支都读这个 ref

/* ===== 对比栏状态：只在客户端挂载后参与渲染，避免 SSR/客户端首帧不一致 ===== */
// compareList：setup 顶层只取一次全局状态（useCompare 内部会注册 watch，
// 绝不能在模板渲染函数里反复调 inCompare，否则每行每次渲染都会新注册一个 watch）
const compareList = useCompare()
// hydrated：客户端挂载完成标记；挂载前一律按「未选中」渲染，文本/类名两端一致
const hydrated = ref(false)
onMounted(() => { hydrated.value = true })
// rowInCompare：判断某行是否已在对比栏（纯读取，不注册监听）
function rowInCompare(id: number): boolean {
  return compareList.value.some((i) => Number(i.id) === Number(id))
}
const zhedieOpen = ref(false)
const toolboxOpen = ref(false)
const box = ref('')
const resKeyword = ref('')
const priceForm = reactive({ minprice: '', maxprice: '', bnum: '' })
const qty = reactive<Record<number, number>>({})
const priceTip = ref(0)
/* 各筛选分组的搜索关键词（对齐 test 站卡片内的搜索框） */
const groupKw = reactive<Record<string, string>>({})

/* 卡片「更多」：打开快速筛选弹窗并定位到该筛选项（对齐立创；key 与弹窗分栏键一致） */
const quickOpen = ref(false)
const quickFocusKey = ref('')
function openQuick(key: string) {
  quickFocusKey.value = key
  quickOpen.value = true
}
/* 弹窗「应用筛选」：一次性写入品牌（供应商 id 多选）/属性筛选 */
function onQuickApply(p: { attrMap: Record<string, string[]>; brandIds: number[] }) {
  quickOpen.value = false
  const cur: Record<string, string[]> = {}
  for (const [k, list] of Object.entries(p.attrMap || {})) {
    if (Array.isArray(list) && list.length) cur[k] = [...list]
  }
  pushQuery({
    brand_id: 0,
    seller_id: (p.brandIds || []).filter((x) => Number(x) > 0).join(','),
    attr: buildAttrStr(cur),
    page: 1
  })
}

function filterBy(list: any[], kw: string, key: string) {
  const k = String(kw || '').trim().toLowerCase()
  if (!k) return list || []
  return (list || []).filter((it) => String(it?.[key] ?? '').toLowerCase().includes(k))
}

/* 按 name 字母 A-Z 排序：拉丁字母在前、中文/其他在后，大小写不敏感，数字按数值比较 */
function sortByName(list: any[]) {
  return [...(list || [])].sort((a, b) => {
    const x = String(a?.name ?? '').trim()
    const y = String(b?.name ?? '').trim()
    if (!x) return 1
    if (!y) return -1
    return x.localeCompare(y, 'en', { sensitivity: 'base', numeric: true })
  })
}

// 规格值不再截断成固定 8 个：卡片里**首屏渲染 CARD_CHUNK 个，滚到底部自动追加**，
// 可以一直往下拉（478 线对板针座有 5678 个规格值、单项最多 1000 个，全量渲染会把页面撑到 1.3MB+）
const CARD_CHUNK = 30
const cardLimit = reactive<Record<string, number>>({})
function cardShown(key: string, list: any[]) {
  return list.slice(0, cardLimit[key] ?? CARD_CHUNK)
}
function onCardScroll(e: Event, key: string) {
  const el = e.target as HTMLElement
  if (!el) return
  if (el.scrollTop + el.clientHeight >= el.scrollHeight - 40) {
    cardLimit[key] = (cardLimit[key] ?? CARD_CHUNK) + CARD_CHUNK
  }
}
// 搜索词变了就回到首屏数量
watch(groupKw, () => {
  Object.keys(cardLimit).forEach((k) => delete cardLimit[k])
}, { deep: true })

// 立创式动态筛选：facets 存在时用「满足其余全部条件」的商品数覆盖后端给的静态计数。
function displayValues(a: any) {
  const list = filterBy(a.values, groupKw['attr' + a.id], 'value')
  const fac = facets.value && facets.value[String(a.id)]
  if (!fac) return list
  return list.map((v: any) => ({ ...v, count: Number(fac[String(v.id)] ?? 0) }))
}
// 某选项在当前条件下不可选（无商品；已选中的保留可点，便于取消）
function isAttrOff(a: any, v: any) {
  if (isAttrOn(a.id, v.id)) return false
  return v.count != null && Number(v.count) <= 0
}
function onAttrClick(a: any, v: any) {
  if (isAttrOff(a, v)) return
  toggleAttr(a, v)
}
// 卡片里**不展示无商品的选项**（灰色无值的一律清掉，省得刷一屏恒灰的值）；
// 已选中的例外——留着才点得掉。要看到全部值（含无货的）走卡片右上「更多」→ 快速筛选弹窗，
// 弹窗里有「隐藏不可选」开关可切换。
function cardAttrValues(a: any) {
  return displayValues(a).filter((v: any) => isAttrOn(a.id, v.id) || Number(v?.count ?? 0) > 0)
}
// 某规格项在卡片里一个可用值都没有 → 整项隐藏（不再出现"整栏全灰"的卡片）
const visibleAttrs = computed(() => attrs.value.filter((a: any) => cardAttrValues(a).length > 0))
function shownAttrValues(a: any) {
  return cardShown('attr' + a.id, cardAttrValues(a))
}

/* ---- 品牌：URL 用 seller_id（逗号串，多选）；列表来自本分类有商品的供应商（同名供应商合并成一条） ---- */
const selectedSellerIds = computed<string[]>(() =>
  String(route.query.seller_id || '').split(',').map((s) => s.trim()).filter(Boolean)
)
// 一个品牌条目可能对应多个供应商（同名合并），筛选时整组一起勾/取消
function brandIds(v: any): string[] {
  const raw = Array.isArray(v?.seller_ids) && v.seller_ids.length ? v.seller_ids : [v?.seller_id]
  return raw.map((x: any) => String(x)).filter((x: string) => x && x !== '0')
}
// 卡片里首屏 30 个、滚到底自动追加（后端已按商品数从多到少排）；
// 与规格值同一口径：无商品的品牌清掉（已选中的留着，便于取消），整卡都没货的就不再显示
const brandCardValues = computed(() =>
  filterBy(brandItem.value?.values || [], groupKw.brand, 'value')
    .filter((v: any) => isSellerOn(v) || Number(v?.count || 0) > 0)
)
const shownBrandValues = computed(() => cardShown('brand', brandCardValues.value))
// 搜索品牌时不隐藏整卡（否则搜不到就没了搜索框）
const brandCardVisible = computed(() =>
  !!brandItem.value && (brandCardValues.value.length > 0 || !!String(groupKw.brand || '').trim())
)
function isSellerOn(v: any) {
  return brandIds(v).some((id) => selectedSellerIds.value.includes(id))
}
// 该分类下没有商品 → 标灰不可点（已选中的保留可点，便于取消）
function isSellerOff(v: any) {
  if (isSellerOn(v)) return false
  return Number(v?.count || 0) <= 0
}
function onBrandClick(v: any) {
  const ids = brandIds(v)
  if (!ids.length || isSellerOff(v)) return
  const has = ids.some((id) => selectedSellerIds.value.includes(id))
  const cur = has
    ? selectedSellerIds.value.filter((x) => !ids.includes(x))
    : [...selectedSellerIds.value, ...ids.filter((id) => !selectedSellerIds.value.includes(id))]
  pushQuery({ seller_id: cur.join(','), page: 1 })
}
// 移除整组（同名供应商一起移除）
function removeBrand(v: any) {
  const ids = brandIds(v)
  pushQuery({ seller_id: selectedSellerIds.value.filter((x) => !ids.includes(x)).join(','), page: 1 })
}
// chips：每个已选品牌一条（不是每个供应商一条）
const selectedBrands = computed(() => (brandItem.value?.values || []).filter((v: any) => isSellerOn(v)))

const page = computed(() => Number(route.query.page || 1))
// PAGE_SIZES：URL 的 limit 候选项由后台「分页选项」下发；没配到时仍按 72/102/126
const PAGE_SIZES = computed(() => {
  // 从公共配置取候选项，兼容未到达或异常值
  const raw = Array.isArray(conf.value?.page_size_options) ? conf.value.page_size_options : [72, 102, 126]
  // 统一转数字并过滤 5~1000，1000 会排在 126 后面
  const cleaned = raw.map((v: any) => Number(v)).filter((n: number) => Number.isInteger(n) && n >= 5 && n <= 1000)
  // 去重排序后返回，空数组时退回默认三档
  return cleaned.length ? Array.from(new Set(cleaned)).sort((a, b) => a - b) : [72, 102, 126]
})
// defaultSize：后台给分类商品配的默认条数；没配按 72
const defaultSize = computed(() => {
  // 公共配置里取数字，异常值兜底 72
  const n = Number(conf.value?.page_size || 72)
  // 必须在候选项里，否则按 72
  return PAGE_SIZES.value.includes(n) ? n : 72
})
const pageSize = computed(() => {
  // URL 传了 limit 就取数字，没传按 0 兜底
  const n = Number(route.query.limit || 0)
  // URL 里有合法档位就用用户选择的
  if (PAGE_SIZES.value.includes(n)) return n
  // 没传就用后台配置的默认值，界面与接口保持一致
  return defaultSize.value
})
const sortname = computed(() => String(route.query.sortname || 'comprehensive'))
const sorttype = computed(() => String(route.query.sorttype || 'desc'))
const filters = computed(() => ({
  brand_id: Number(route.query.brand_id || 0),
  seller_id: String(route.query.seller_id || ''),
  minprice: Number(route.query.minprice || 0),
  maxprice: Number(route.query.maxprice || 0),
  bnum: Number(route.query.bnum || 0),
  stock: Number(route.query.stock || 0),
  // 开始日期来自 URL，空串表示不限；buildGoodsParams 会把 filters 整包发给接口
  start_date: String(route.query.start_date || ''),
  // 结束日期同理，交给后端做 create_time 的闭开区间过滤
  end_date: String(route.query.end_date || '')
}))

// hasFilters：把日期也纳入「有筛选」判断，选了日期后侧栏才出现「清空」按钮
const hasFilters = computed(() => !!(filters.value.brand_id || selectedSellerIds.value.length || Object.keys(selectedAttrMap.value).length || filters.value.start_date || filters.value.end_date))
const brandName = computed(() => brands.value.find((b) => Number(b.id) === filters.value.brand_id)?.name || '')

/* 排序（可升/降序，带箭头） */
const sortOptions = [
  { name: 'comprehensive', label: '综合' },
  { name: 'sales', label: '销量' },
  { name: 'views', label: '浏览量' },
  { name: 'id', label: '时间' }
]
/* 筛选标签（点击=按该标记筛选，再次点击取消） */
const tagFilters = [
  { name: 'is_recommend', label: '推荐' },
  { name: 'is_new', label: '新品发布' },
  { name: 'is_free', label: '免费赠送' },
  { name: 'is_discount', label: '降价促销' }
]

// 属性筛选：URL 里以 attr=itemId:v1|v2,itemId2:v3 形式保存（同参数多值=OR）
const selectedAttrMap = computed<Record<string, string[]>>(() => {
  const raw = String(route.query.attr || '')
  const out: Record<string, string[]> = {}
  if (!raw) return out
  for (const seg of raw.split(',')) {
    const [k, vs] = seg.split(':')
    if (!k || !vs) continue
    const list = vs.split('|').filter(Boolean)
    if (list.length) out[k] = list
  }
  return out
})
const selectedAttrChips = computed(() => {
  const out: Array<{ itemId: string; valId: string; title: string; item: string }> = []
  for (const [itemId, valIds] of Object.entries(selectedAttrMap.value)) {
    const a = attrs.value.find((x) => String(x.id) === itemId)
    for (const valId of valIds) {
      const v = a?.values?.find((vv: any) => String(vv.id) === valId)
      out.push({ itemId, valId, title: a?.title || '属性', item: v?.value || '' })
    }
  }
  return out
})
function isAttrOn(itemId: any, valId: any) {
  return (selectedAttrMap.value[String(itemId)] || []).includes(String(valId))
}
function toggleAttr(a: any, v: any) {
  const cur: Record<string, string[]> = {}
  for (const [k, list] of Object.entries(selectedAttrMap.value)) cur[k] = [...list]
  const key = String(a.id)
  const vid = String(v.id)
  const list = cur[key] ? [...cur[key]] : []
  const idx = list.indexOf(vid)
  if (idx >= 0) list.splice(idx, 1)
  else list.push(vid)
  if (list.length) cur[key] = list
  else delete cur[key]
  pushQuery({ attr: buildAttrStr(cur), page: 1 })
}
function removeAttrVal(itemId: string, valId: string) {
  const cur: Record<string, string[]> = {}
  for (const [k, list] of Object.entries(selectedAttrMap.value)) cur[k] = [...list]
  const list = (cur[itemId] || []).filter((x) => x !== valId)
  if (list.length) cur[itemId] = list
  else delete cur[itemId]
  pushQuery({ attr: buildAttrStr(cur), page: 1 })
}
function buildAttrStr(map: Record<string, string[]>) {
  return Object.entries(map)
    .filter(([, list]) => list.length)
    .map(([k, list]) => `${k}:${list.join('|')}`)
    .join(',')
}

function priceOf(g: any): number {
  const n = Number(g?.pricex ?? g?.price ?? 0)
  return Number.isFinite(n) ? n : 0
}
/* 清仓角标：只取数字部分（7折 → 7） */
function rateNum(text: any): string {
  return String(text || '').replace(/折/g, '').trim()
}
/* 品牌 / 包装：列表接口字段可能缺失，做了兜底 */
function brandOf(g: any): string {
  return String(g?.sellername || g?.brand_name || g?.bname || '').trim()
}
function packOf(g: any): string {
  const bzs = g?.bzs ? `${g.bzs}PCS/` : ''
  const bzdw = String(g?.bzdw || '').trim()
  return bzdw ? bzdw : ''
}
// packUnitText：库存列包装文案——把最小包装数与包装方式拼成「1000/袋装」，缺项时不留孤立斜杠
function packUnitText(g: any): string {
  // 包装数量必须是正数才显示，0 或空值按「没有」处理，避免出现 0/袋装
  const bzs = Number(g?.bzs || 0) > 0 ? String(g.bzs).trim() : ''
  // 包装方式先去空格；后台占位符 -- / - 也按「没有」处理
  const bzdw = String(g?.bzdw || '').trim()
  // 两边都有值时用 / 连接，这是这次要的新格式
  if (bzs && bzdw && bzdw !== '--' && bzdw !== '-') return `${bzs}/${bzdw}`
  // 只有数量时直接返回数量，不留下尾部斜杠
  if (bzs) return bzs
  // 只有方式且不是占位符时返回方式，不留下头部斜杠
  return bzdw === '--' || bzdw === '-' ? '' : bzdw
} // 函数结束，模板里 packUnitText(g) 为空时整行不渲染
// compareLadderOf：把列表行的价格梯度压成对比表要的形状——[{num:'1',price:'0.075'},...]；
// num 统一去掉尾部「+」（列表接口是「10」、详情接口可能是「10+」，展示时再拼回「+」），
// price 为 0 或缺失时存空串，由对比表显示「面议」
function compareLadderOf(g: any): Array<{ num: string; price: string }> {
  // 列表接口的梯度数组，字段缺失时按空数组处理，避免 .map 报错
  const list = Array.isArray(g?.listprice) ? g.listprice : []
  // 逐档映射成 { num, price }；Number(t.price) > 0 才认为这一档有价
  return list.map((t: any) => ({
    num: String(t?.num ?? '').replace(/\+/g, '').trim(), // 档位号（去掉「+」，如「1,000+」→「1,000」）
    price: Number(t?.price) > 0 ? String(t.price) : '' // 档价：有价保留原字符串，无价存空串
  }))
}

// brandRowOf：列表视图的「品牌」行取值——品牌在 arrs 里是一个参数项，这里直接从 arrs 的「品牌」项取，
// 取不到再退回 brand_name / bname（参数列已把「品牌」排除，不会重复）
function brandRowOf(g: any): string {
  const arrs = Array.isArray(g?.arrs) ? g.arrs : []
  const hit = arrs.find((a: any) => String(a?.name || '').trim() === '品牌')
  return String(hit?.value || g?.brand_name || g?.bname || '').trim()
}
// tierNum：把阶梯档位号归一成数字——接口给的是 "10+" / "1,000+" 这类字符串，先去非数字再 parseInt
function tierNum(t: any): number {
  const n = parseInt(String(t?.num ?? '').replace(/[^\d]/g, ''), 10)
  return Number.isFinite(n) ? n : 0
}
// rowUnitTier：按当前购买数量解析「生效档位 + 生效单价 + 档位下标」——单价计算与价格列首行的档位标签
// 共用这一份逻辑，避免两处各写一套导致标签和价格对不上。规则与详情页 GoodsFloor.unitPrice 一致：
// ① 命中「档位号 ≤ 数量」的最高档且有价→用它；② 命中档无价向更小数量档找；③ 再向更大数量档找；④ 全无价回退接口价（无档位）
function rowUnitTier(g: any): { idx: number; tier: any; price: number } {
  // 阶梯表缺失：没有档位概念，直接回退接口价
  const list = Array.isArray(g?.listprice) ? g.listprice : []
  if (!list.length) return { idx: -1, tier: null, price: priceOf(g) }
  // 当前数量：用户没填就按起订量，再兜底 1
  const n = Number(qty[g.id] ?? g.moq ?? 1)
  // 找「档位号 ≤ 数量」的最高档下标（tierNum 把 "1,000+" 这类档位号归一成数字）
  let idx = -1
  list.forEach((t: any, i: number) => {
    if (tierNum(t) <= n) idx = i
  })
  // 有价档的判断：price 必须是大于 0 的数字
  const priced = (t: any) => Number(t?.price) > 0
  // 命中档无价就往更小数量档找（采购更少反而有标价时的兜底）
  for (let i = idx; i >= 0; i--) if (priced(list[i])) return { idx: i, tier: list[i], price: Number(list[i].price) }
  // 再往更大数量档找有价的
  for (let i = idx + 1; i < list.length; i++) if (priced(list[i])) return { idx: i, tier: list[i], price: Number(list[i].price) }
  // 全表无价：回退接口价，档位信息置空
  return { idx: -1, tier: null, price: priceOf(g) }
}
// rowUnitPrice：当前生效单价——从 rowUnitTier 取结果，保证与档位标签永远出自同一次解析
function rowUnitPrice(g: any): number {
  return rowUnitTier(g).price
}
// rowTierLabel：价格列首行的档位标签，跟随当前数量（买 500 显示「500+」而不是写死的「1+」），
// 与下方灰色阶梯档形成「哪档在我身上生效」的对照；没有命中档位（走接口价兜底）时回退「1+」
function rowTierLabel(g: any): string {
  // 取生效档位；档位号归一成数字，脏数据（0）也回退 1+，避免渲染出「0+」
  const n = tierNum(rowUnitTier(g).tier)
  return n > 0 ? `${n}+` : '1+'
}
// rowTotalOf：本行总额 = 数量 × 阶梯单价；返回 0 表示面议（文案由 rowTotalText 决定）
function rowTotalOf(g: any): number {
  const n = Number(qty[g.id] ?? g.moq ?? 1)
  const p = rowUnitPrice(g)
  if (!(n > 0) || !(p > 0)) return 0
  return n * p
}
// rowTotalText：总额显示文案——有价「¥xx.xx」，无价显示「面议」
function rowTotalText(g: any): string {
  const t = rowTotalOf(g)
  return t > 0 ? `¥${t.toFixed(2)}` : '面议'
}
// rowUnitText：价格列首行「1+」对应的单价文案——取当前数量命中的阶梯价，全无价显示「面议」，
// 让用户一眼看到「我买这个数量要多少钱」，而不是只看到一堆阶梯数字不知道哪个生效
function rowUnitText(g: any): string {
  const p = rowUnitPrice(g)
  return p > 0 ? `¥${p}` : '面议'
}
// ladderTail：价格列首行之外的阶梯档，最多 3 档（连首行共 4 档）；优先展示比当前档更大的数量档（更低价，引导加量采购）
function ladderTail(g: any): any[] {
  // 先取接口的梯度数组，字段缺失时按空数组处理，避免 .slice 报错
  const list = Array.isArray(g?.listprice) ? g.listprice : []
  // 当前生效档的下标，由数量解析出来；用它把当前档从灰档里排除，避免同一档一红一灰重复出现
  const hit = rowUnitTier(g).idx
  // 没有命中档（走接口价兜底）：从第 2 档起取 3 档，凑满四档展示
  if (hit < 0) return list.slice(1, 4)
  // 取比当前档更大的所有档；当前已是最大档时改取更小的档
  const upper = list.slice(hit + 1)
  // 最多留 3 档，和首行加起来正好四档
  return (upper.length ? upper : list.slice(0, hit)).slice(0, 3)
}
// hotTierNum：四档里最后一档（批量价）的档位号；首行和灰档都用它跟自身档位号比对，决定谁标红
function hotTierNum(g: any): number {
  // 先兜底成数组；空梯度返回 0，此时首行的 tierNum 也是 0，首行自动标红，不至于一处红都没有
  const list = Array.isArray(g?.listprice) ? g.listprice : []
  // 取末档并用 tierNum 归一成数字（接口给的是「1,000+」这类字符串）
  return list.length ? tierNum(list[list.length - 1]) : 0
}
// paramRows：参数列最多显示 10 项（5 行 × 2 列）；按「品牌归属地/包装方式置顶、其余按拼音首字母 A-Z」排序
function paramRows(g: any): any[] {
  // 读卡片自带的参数数组，空值兜底成空数组，避免 undefined 报错
  const arrs = Array.isArray(g?.arrs) ? g.arrs : []
  // 过滤掉品牌（信息列已展示）和空值参数（不占坑位）
  const list = arrs.filter((a: any) => String(a?.name ?? '').trim() !== '品牌' && String(a?.value ?? '').trim() !== '')
  // 复用统一排序器：固定项置顶、其余按拼音首字母 A-Z，与筛选卡片顺序一致
  return sortSpecsForPanel(list).slice(0, 10)
}
// claimableCoupon：可领取的券——已领的券在列表里没有任何信息价值，直接不渲染，避免「已领」胶囊常驻制造噪音
const claimableCoupon = computed(() => {
  if (!coupons.value.length) return null
  return coupons.value.find((c: any) => Number(c.received) !== 1) || null
})
// isStaffRow：当前登录人是否是员工/运维（group_id 1 管理员、2 运维）——员工行的图片下方会浮出
// 「加入信息单 / 加入海报」，行底要预留高度，否则会压住「立即采购」按钮（与 CardStaffActions 同一判断口径）
const { user } = useAuth()
const isStaffRow = computed(() => [1, 2].includes(Number(user.value?.group_id || 0)))
// 分类名改写统一走公共 composable：普通用户隐藏字母前缀，员工侧看原名
const cateName = useCateName()
// conf：站点公开配置，含后台「会员配置」下发的免费浏览页数；load 主动触发一次，确保首屏就能拿到限制值
const { conf, load: loadSite } = useSite()
loadSite()
// freePageLimit：后台设置的展示翻页数量，0 表示不限制
const freePageLimit = computed(() => Number(conf.value?.free_view_pages || 0))
// couponColShow：券列显隐完全由后台「其他设置」控制，1=显示、2=隐藏；配置未到时按显示兜底
const couponColShow = computed(() => {
  // 公共配置还没到达、或后台没下发这个键时，先按显示处理
  if (!conf.value || conf.value.coupon_col_show === undefined) {
    // 返回 true 表示保留券列，避免首屏先隐藏再弹出来
    return true
  } // 配置缺失分支结束，下面处理后台明确下发值的情况
  // 后台 1=显示、2=隐藏，其余异常值也按显示兜底，避免整列被误隐藏
  return Number(conf.value.coupon_col_show) !== 2
}) // 计算属性定义结束；模板里 couponColShow 会自动解包成布尔值
// dateFilterShow：是否显示「添加时间」筛选，完全由后台「其他设置 → 商品列表日期筛选」控制
const dateFilterShow = computed(() => {
  // 只有明确下发 2（隐藏）才关掉，避免配置还没到时控件先闪一下又消失
  return Number(conf.value?.cate_date_filter_open ?? 1) !== 2
})
// startDate：URL 上的开始日期（YYYY-MM-DD），没有就是空串
const startDate = computed(() => String(route.query.start_date || ''))
// endDate：URL 上的结束日期（YYYY-MM-DD），没有就是空串
const endDate = computed(() => String(route.query.end_date || ''))
// startFocused：开始日期框是否正在编辑，用来决定显示中文占位还是原生日期控件
const startFocused = ref(false)
// endFocused：结束日期框是否正在编辑，口径与开始日期一致
const endFocused = ref(false)
// startInputType：有值或正在编辑时用 date，否则用 text 显示「开始日期」占位
const startInputType = computed(() => (startDate.value || startFocused.value) ? 'date' : 'text')
// endInputType：结束日期框的输入类型，逻辑与开始日期一致
const endInputType = computed(() => (endDate.value || endFocused.value) ? 'date' : 'text')
// focusDateInput：点日期框时切到原生 date 并唤起日历，避开浏览器难看的 yyyy/mm/日 占位
function focusDateInput(which: 'start' | 'end', e: Event) {
  // 标记正在编辑，让 computed 保持 date 类型，不被重渲染打回 text
  if (which === 'start') startFocused.value = true
  else endFocused.value = true
  // 立即把 DOM 的 type 改成 date，保证同一次点击就能拿到日期选择器
  const el = e.target as HTMLInputElement
  el.type = 'date'
  try {
    // 新版浏览器用 showPicker 直接弹日历，老浏览器靠原生 date 图标
    el.showPicker()
  } catch {
    // 浏览器不支持或拦截时保持原生行为，不影响选日期
  }
}
// blurDateInput：失焦后若没选日期就切回 text，继续显示简洁的中文占位
function blurDateInput(which: 'start' | 'end') {
  // 只改编辑标记，最终显示由上面的 computed 根据 URL 值决定
  if (which === 'start') startFocused.value = false
  else endFocused.value = false
}
// applyDateRange：日期框 change 时把起止写回 URL 并回第 1 页；起止倒置自动交换，避免筛出空列表
function applyDateRange(which: 'start' | 'end', e: Event) {
  // 从原生日期输入框取新值，格式固定 YYYY-MM-DD
  const val = (e.target as HTMLInputElement).value
  // 另一边沿用 URL 里已有的值，这样只改一边也不会丢掉另一边
  let start = which === 'start' ? val : startDate.value
  // 结束值同理：改开始时保持原结束值，改结束时用新值
  let end = which === 'end' ? val : endDate.value
  // 两边都有且开始晚于结束时交换，保证区间合法
  if (start && end && start > end) [start, end] = [end, start]
  // 值和 URL 完全一致就不跳，避免 router 报重复导航
  if (start === startDate.value && end === endDate.value) return
  // 写回 URL；cateLink 会自动删掉空串，等于取消该侧筛选
  pushQuery({ start_date: start, end_date: end, page: 1 })
}
// clearDateRange：点日期框右侧的 × 清掉整段日期，回到第 1 页
function clearDateRange() {
  // 空串经 cateLink 过滤后不会留在 URL 上，列表恢复不带日期条件
  pushQuery({ start_date: '', end_date: '', page: 1 })
}
// canBrowseAll：员工(1/2)、VIP 分组(3) 或付费会员(svip=1) 可浏览全部页数
const canBrowseAll = computed(() => [1, 2, 3].includes(Number(user.value?.group_id || 0)) || Number(user.value?.svip || 0) === 1)
// effLastPage：受限用户把可见末页钳到免费页数，会员保持真实末页
const effLastPage = computed(() => {
  // 取免费页数限制，0 表示不限制
  const lim = freePageLimit.value
  // 有限制且非会员时取真实末页与限制数的较小值，否则用真实末页
  return lim > 0 && !canBrowseAll.value ? Math.min(lastPage.value || 1, lim) : (lastPage.value || 1)
})
// vipLocked：真实末页超过免费页数且当前用户受限，用于显示「开通会员」引导
const vipLocked = computed(() => freePageLimit.value > 0 && !canBrowseAll.value && (lastPage.value || 1) > freePageLimit.value)
// copySku：点「复制料号」把 sku 写入剪贴板（HTTPS 用 Clipboard API，否则回退 textarea 选中复制），成功后 toast 提示。
// 结果内搜索时 sku 可能带关键词高亮标签，先剥掉标签再复制，避免粘出 HTML
async function copySku(g: any) {
  const text = String(g?.sku || '').replace(/<[^>]*>/g, '').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&').trim()
  if (!text) return
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(text)
    } else {
      const ta = document.createElement('textarea')
      ta.value = text
      ta.setAttribute('readonly', '')
      ta.style.position = 'fixed'
      ta.style.opacity = '0'
      document.body.appendChild(ta)
      ta.select()
      document.execCommand('copy')
      document.body.removeChild(ta)
    }
    toast(`已复制料号 ${text}`)
  } catch {
    toast('复制失败，请手动选中料号复制', 'error')
  }
}
/* ===== 列表视图：供应商 / 类目 / 收藏 ===== */
function sellerOf(g: any): string {
  return String(g?.sellername || '').trim()
}
/* 类目：一级 > 二级（cate_pname / cate_name 由后端 forDate 补出） */
function catePathOf(g: any): string {
  // cate_pname 是一级分类名，普通用户要去掉字母前缀；cate_name 是二级名，保持原样
  const l1 = cateName(String(g?.cate_pname || '').trim())
  const l2 = String(g?.cate_name || '').trim()
  if (l1 && l2 && l1 !== l2) return `${l1} > ${l2}`
  return l2 || l1
}
/* 收藏状态：列表接口不带收藏态，初始一律「收藏」，点过之后本地即时切换 */
const collected = reactive<Record<number, boolean>>({})
const { loggedIn } = useAuth()

async function collect(g: any) {
  if (!loggedIn.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
    return
  }
  try {
    if (collected[g.id]) {
      await apiPost('/api/userCollect/removeByGoodsId', { goods_id: g.id })
      collected[g.id] = false
      toast('已取消收藏')
    } else {
      await apiPost('/api/userCollect/add', {
        goods_id: g.id,
        goods_name: g.name || g.sku || '',
        goods_pic: g._img || '/statics/home/default/image/no-pic.jpg',
        price: Number(g.price || priceOf(g) || 0)
      })
      collected[g.id] = true
      toast('收藏成功')
    }
  } catch (e: any) {
    toast(e?.message || '操作失败，请稍后重试', 'error')
  }
}
function stockLevel(g: any): string {
  const s = Number(g?.stock)
  if (!Number.isFinite(s) || s <= 0) return 'is-out'
  return s < 100 ? 'is-low' : 'is-in'
}
function stockText(g: any): string {
  const lv = stockLevel(g)
  return lv === 'is-in' ? '现货' : (lv === 'is-low' ? '紧张' : '无货')
}
// fmtNum：大数千分位格式化（45183 → 45,183）——库存/销量这类大数字加千分位后一眼可读，
// 也和包装数「1000+」这种档位写法在视觉上区分开；null/undefined/空串/非数字统一回退 '--'（保持旧 ?? '--' 语义，不渲染 NaN/0）
function fmtNum(v: any): string {
  // null/undefined/空串要最先拦下：Number(null) 是 0，直接转会把「无数据」错显示成 0
  if (v === null || v === undefined || String(v).trim() === '') return '--'
  // 再转数字，兜住非数字字符串
  const n = Number(v)
  // 非法数字统一显示占位符
  if (!Number.isFinite(n)) return '--'
  // 整数千分位；库存/销量不存在小数与负数，直接按整数处理
  return n.toLocaleString('en-US')
}
function incQty(g: any) {
  const cur = Number(qty[g.id] || 0)
  qty[g.id] = cur + 1
}
function decQty(g: any) {
  const min = Number(g.moq || 1)
  const cur = Number(qty[g.id] || min)
  qty[g.id] = cur <= min ? min : cur - 1
}

function applyMeta(d: any) {
  cateInfo.value = d.cateInfo || null
  firstCates.value = d.first_cate_list || []
  subCates.value = d.second_level_cate_list || []
  // 品牌/供应商不再截断（对齐立创：候选值全部可筛）；列表本身可滚动，仅保留一个安全上限防极端卡顿
  // 品牌按字母 A-Z 展示（拉丁字母在前、中文等在后；大小写不敏感，含数字按数值比）
  brands.value = sortByName(d.gblist || []).slice(0, 500)
  sellers.value = (d.gslist || []).slice(0, 500)
  // 品牌项由后端单独标出（is_brand）：它筛的是 seller_id（供应商），不是规格值 id
  const arrList = Array.isArray(d.arrlist) ? d.arrlist : []
  brandItem.value = arrList.find((a: any) => a.is_brand || a.title === '品牌') || null
  // 从接口数组里剔除品牌项，品牌单独用卡片渲染且永远排第一
  const specs = arrList.filter((a: any) => !(a.is_brand || a.title === '品牌'))
  // 对剩余规格项统一排序：品牌归属地 → 包装/方式 → 其余按拼音首字母 A-Z
  attrs.value = sortSpecsForPanel(specs)
  cateId.value = Number(d.cate_id || 0)
  oneNum.value = Number(d.oneNum || 0)
  recList.value = (d.rec || []).map((r: any) => ({ ...r, _img: firstImage(r.slider_image) }))
  hotSale.value = (d.hotSale || []).map((r: any) => ({ ...r, _img: firstImage(r.slider_image) }))
  purchaselist.value = d.purchaselist || []
  supplylist.value = d.supplylist || []
  useHead({ title: `${cateName(cateInfo.value?.name || (isAll.value ? '全部产品' : '商品分类'))} - 电子元器件之家` })
}

async function loadMeta() {
  const key = 'M:' + id.value
  const hit = cacheGet(key)
  if (hit) {
    applyMeta(hit)
    return
  }
  try {
    const d = await apiGet<any>('/api/webCate/index', { id: id.value, level: 1, limit: 20 })
    cacheSet(key, d)
    applyMeta(d)
  } catch {
    /* ignore */
  }
}

function buildGoodsParams() {
  const params: Record<string, any> = {
    id: id.value,
    page: page.value,
    limit: pageSize.value,
    sortname: sortname.value,
    sorttype: sorttype.value,
    isxian: Number(route.query.isxian || 0),
    search: String(route.query.search || ''),
    // merge=1：服务端按盖楼码分组，total 与 last_page 都按组数算
    merge: mergeAlts.value ? 1 : 0,
    ...filters.value
  }
  const utObj: Record<string, any> = {}
  for (const [itemId, valIds] of Object.entries(selectedAttrMap.value)) {
    const a = attrs.value.find((x) => String(x.id) === itemId)
    if (!a) continue
    const names: string[] = []
    const ids: string[] = []
    for (const valId of valIds) {
      const v = a?.values?.find((vv: any) => String(vv.id) === valId)
      if (!v) continue
      names.push(v.value)
      // 面板项的 id 可能与商品落库的 val_id 分属「本模板 / 父模板」两份同项，
      // 后端已归好等价 id 集合（v.ids），一起提交才能命中商品。
      const eq = Array.isArray(v.ids) && v.ids.length ? v.ids : [String(v.id)]
      for (const one of eq) ids.push(String(one))
    }
    if (ids.length) utObj[itemId] = { title: [a.title], name: names, id: ids }
  }
  if (Object.keys(utObj).length) params.ut = JSON.stringify(utObj)
  return params
}

function applyGoods(d: any) {
  const p = d?.list
  list.value = p?.data || []
  total.value = p?.total || 0
  // total_all：合并态下后端额外返回的未合并总数；展开态没有该字段，退回 total
  baseTotal.value = Number(d?.total_all || p?.total || 0)
  lastPage.value = p?.last_page || 1
  facets.value = d?.facets?.attrs || null
  for (const g of list.value) {
    g._img = firstImage(g.slider_image)
    if (qty[g.id] == null) qty[g.id] = Number(g.moq || 1)
  }
}

// 按 URL 缓存响应（模块级，跨页面卸载复用）：浏览器前进/后退命中缓存即可秒回，不再闪加载
async function loadGoods() {
  const key = 'G:' + route.fullPath
  const hit = cacheGet(key)
  if (hit) {
    applyGoods(hit)
    return
  }
  loading.value = true
  try {
    const d = await apiGet<any>('/api/webCate/goods', buildGoodsParams())
    cacheSet(key, d)
    applyGoods(d)
  } catch {
    list.value = []
  } finally {
    loading.value = false
  }
}

function cateLink(patch: Record<string, any> = {}) {
  const q: Record<string, any> = { ...route.query, ...patch }
  Object.keys(q).forEach((k) => {
    if (q[k] === 0 || q[k] === '' || q[k] == null) delete q[k]
  })
  return { path: route.path, query: q }
}

function pushQuery(patch: Record<string, any>) {
  router.push(cateLink(patch))
}

/* 点击排序：未选中→默认降序；已选中→切换升/降序 */
function setSort(name: string) {
  if (name === 'price') {
    togglePrice()
    return
  }
  const nextType = sortname.value === name && sorttype.value === 'desc' ? 'asc' : 'desc'
  pushQuery({ sortname: name, sorttype: nextType, page: 1 })
}
function togglePrice() {
  const next = sortname.value === 'price' && sorttype.value === 'asc' ? 'desc' : 'asc'
  pushQuery({ sortname: 'price', sorttype: next, page: 1 })
}
/* 标记筛选（推荐/新品/免费/促销）：再次点击取消，回到综合 */
function toggleTag(name: string) {
  pushQuery({ sortname: sortname.value === name ? 'comprehensive' : name, page: 1 })
}
function toggleBrand(v: number) {
  pushQuery({ brand_id: filters.value.brand_id === v ? 0 : v, page: 1 })
}
function toggleStock(e: Event) {
  pushQuery({ stock: (e.target as HTMLInputElement).checked ? 1 : 0, page: 1 })
}
function applyPrice() {
  pushQuery({
    minprice: Number(priceForm.minprice || 0),
    maxprice: Number(priceForm.maxprice || 0),
    bnum: Number(priceForm.bnum || 0),
    page: 1
  })
}
function resetPrice() {
  priceForm.minprice = ''
  priceForm.maxprice = ''
  priceForm.bnum = ''
  pushQuery({ minprice: 0, maxprice: 0, bnum: 0, page: 1 })
}
function resetFilters() {
  priceForm.minprice = ''
  priceForm.maxprice = ''
  priceForm.bnum = ''
  // 日期一起清掉：空串会被 cateLink 从 URL 删掉，对应查询条件随之取消
  pushQuery({ brand_id: 0, seller_id: 0, attr: 0, minprice: 0, maxprice: 0, bnum: 0, start_date: '', end_date: '', page: 1 })
}

// resetFromCount：点头部「共 X 个型号」按钮时，清空全部筛选条件与本地输入状态并回到第 1 页。
// 由该按钮的 click 触发，效果是把 URL 里的筛选参数全部移除（写 0 会被 cateLink 删掉），watch(route.fullPath) 随后自动重拉列表；
// 约束：priceForm/resKeyword/groupKw 不受 URL 控制，必须在这里同步清，否则界面会残留已清掉的筛选词（清 groupKw 会顺带触发 watch 把卡片显示数量归位）。
function resetFromCount() {
  priceForm.minprice = ''
  priceForm.maxprice = ''
  priceForm.bnum = ''
  resKeyword.value = ''
  Object.keys(groupKw).forEach((k) => delete groupKw[k])
  pushQuery({
    brand_id: 0, seller_id: 0, attr: 0,
    minprice: 0, maxprice: 0, bnum: 0,
    stock: 0, search: 0, isxian: 0,
    sortname: 0, sorttype: 0, merge: 0, limit: 0,
    // 日期筛选也属于筛选条件，点「共 X 个型号」时一并清掉
    start_date: 0, end_date: 0,
    page: 1
  })
}

/* 切每页条数：回到第 1 页；等于后台默认值时不写进 URL（pushQuery 会把 0 删掉） */
function changeSize(n: number) {
  pushQuery({ limit: n === defaultSize.value ? 0 : n, page: 1 })
}
function go(p: number) {
  // 超出可见末页就不翻（受限用户翻不到免费页数之后）
  if (p < 1 || p > effLastPage.value) return
  pushQuery({ page: p })
  if (import.meta.client && listRef.value) {
    const top = listRef.value.getBoundingClientRect().top + window.pageYOffset - 76
    window.scrollTo({ top, behavior: 'smooth' })
  }
}
// searchInResult：结果内小搜索。先按全站搜索口径问一次，命中唯一商品（料号全等/pin 唯一）时直接进详情，
// 否则把关键词写进 URL，由列表接口在「当前分类」范围内用同一套全文条件筛选。
// limit 必须 >1：后端「唯一命中跳详情」是按本页行数==1 判定的，传 1 会让任意有结果的关键词都跳走。
async function searchInResult() {
  const kw = resKeyword.value.trim()
  if (!kw) return
  try {
    const d = await apiGet<any>('/api/webCate/search', { keywords: kw, cid: id.value, limit: 5 })
    if (d?.goods_id) {
      const pin = String(d.pin || '').trim()
      await navigateTo(`/goods/${d.goods_id}${pin ? `?pin=${encodeURIComponent(pin)}` : ''}`)
      return
    }
  } catch {
    /* 唯一命中判定失败不影响正常筛选，继续走列表 */
  }
  pushQuery({ search: kw, page: 1 })
}
function clearSearch() {
  resKeyword.value = ''
  pushQuery({ search: 0, page: 1 })
}

const { addToCart } = useCart()
// flyToCart：复用通用飞入动画，列表行加购成功后把红色角标飞到页头购物车
const { flyToCart } = useFlyToCart()

async function addCart(g: any, e?: Event) {
  // 先留住按钮元素：事件派发结束后 currentTarget 会变 null，动画就取不到起点
  const source = e?.currentTarget
  const r = await addToCart(g, qty[g.id] ?? Number(g.moq || 1))
  if (!r.ok) {
    if (r.msg) toast(r.msg, 'error')
    return false
  }
  toast('已加入购物车')
  // 成功后飞红色角标到购物车，图片字段仅做兜底，飞行体本身不用图片
  flyToCart(source, String(g._img || g.pic || ''), '.hd-cart__ico')
  return true
}
async function buyNow(g: any) {
  if (await addCart(g)) await navigateTo('/cart')
}

/* 领券：列表视图新增「领券」列，拉取可领券；点领券领取第一张未领的券 */
const coupons = ref<any[]>([])
const couponBusy = ref(false)
// loadCoupons：拉取领券中心列表（GET /api/webCoupon/index），成功存入 coupons
async function loadCoupons() {
  try {
    const d = await apiGet<any>('/api/webCoupon/index', {})
    coupons.value = Array.isArray(d) ? d : (d?.list || [])
  } catch {
    coupons.value = []
  }
}
// firstCoupon：优先取第一张「未领取」的券，没有则取第一张（列表视图已改用 claimableCoupon 只取未领的）
const firstCoupon = computed(() => {
  const list = coupons.value
  if (!list.length) return null
  return list.find((c: any) => Number(c.received) === 0) || list[0]
})
// claimCoupon：点「领券」调领取接口；未登录先跳登录页，领取后本地标记 received=1
async function claimCoupon(c: any) {
  if (!loggedIn.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
    return
  }
  if (couponBusy.value || Number(c.received) === 1) return
  couponBusy.value = true
  try {
    await apiPost('/addons/coupon/api.userCoupon/receive', { id: c.id })
    c.received = 1
    toast('领取成功')
  } catch (e: any) {
    toast(e?.message || '领取失败', 'error')
  } finally {
    couponBusy.value = false
  }
}
loadCoupons()

// 离开分类页时把当前滚动高度存进 sessionStorage，键用完整 URL，避免不同筛选/分页互相串
function saveScroll() {
  // 只在浏览器端执行，服务端没有 window
  if (!import.meta.client) return
  // 把纵向滚动距离转成字符串写进 sessionStorage，键带上完整路由（含筛选/分页）
  sessionStorage.setItem('cate-scroll:' + route.fullPath, String(window.scrollY))
}

// 返回分类页且列表已渲染后，滚回离开前的位置
function restoreScroll() {
  // 只在浏览器端执行
  if (!import.meta.client) return
  // 读回之前存的滚动高度，没有就当 0
  const y = Number(sessionStorage.getItem('cate-scroll:' + route.fullPath) || '0')
  // 大于 0 才滚（首屏本来就在顶部）；等下一帧 DOM 画好再滚，定位才准
  if (y > 0) nextTick(() => window.scrollTo(0, y))
}

// 组件被卸载（跳去详情页或其它页）时，自动存档滚动位置
onBeforeUnmount(saveScroll)

// toggleCompareRow：列表行点「对比」——不在栏里就加入并展开底部栏，已在栏里就移除
function toggleCompareRow(g: any) {
  // 先展开底部对比栏，保证加进去能立刻看到（共享开关，仅本页点才弹）
  useCompareVisible().value = true
  // 用行数据 g 现抽一份对比快照：名称/料号/供应商/品牌/图/手册/类目/封装/描述/参数
  const item = {
    id: Number(g.id), // 商品 id，转数字好和栏里已有项比对
    name: String(g.name || ''), // 商品名
    sku: String(g.sku || ''), // 料号
    sellerId: Number(g.seller_id || 0), // 供应商 id
    brand: brandOf(g), // 品牌名（列表接口品牌在 arrs 或 sellername 上；底部对比栏仍用它）
    ladder: compareLadderOf(g), // ①价格：对比表「价格」行逐档展示完整梯度（1+/10+/100+…）
    stock: Number(g.stock || 0), // ②库存：列表行的库存数字，接口缺字段时兜底 0，避免对比表出现 NaN
    image: g._img || '', // 主图
    pdf: String(g.epdf || ''), // 数据手册 PDF
    cate: catePathOf(g) || '', // 类目路径
    pack: packOf(g), // 包装
    desc: String(g.sub_name || ''), // 描述
    // 参数投影：arrs 里每项取 name/value，正好是对比表要的列
    attrs: (g.arrs || []).map((a: any) => ({ name: String(a?.name ?? ''), value: String(a?.value ?? '') }))
  }
  // 已经在对比栏：点一下就移出，并提示
  if (rowInCompare(g.id)) {
    removeCompare(g.id) // 按 id 从全局对比栏移除
    toast('已移出对比栏') // 轻提示
  } else {
    // 不在栏里：尝试追加，按返回值给对应提示
    const res = addCompare(item) // 追加，返回 added / exists / full
    if (res === 'full') toast('对比栏已满（最多 8 个），请先移除后再添加', 'error') // 满了报错
    else if (res === 'exists') toast('对比栏已存在该商品') // 已在（双保险，inCompare 已拦）
    else toast('已加入对比栏') // 成功
  }
}

// 同步 URL 上的 search 参数到输入框（刷新/分享链接带关键词时自动回填）
resKeyword.value = String(route.query.search || '')

// 面板与商品列表相互独立，可并发请求（带筛选时 ut 依赖面板的 attrs，需先取面板）
if (Object.keys(selectedAttrMap.value).length) {
  await loadMeta()
  await loadGoods()
} else {
  await Promise.all([loadMeta(), loadGoods()])
}
// 列表渲染后还原跳详情前的滚动位置（与 onBeforeUnmount 的 saveScroll 配对）
restoreScroll()

// 只在分类 id 变化时重拉面板（品牌/产地规格/规格项），筛选/翻页只重拉列表，
// 避免每次点筛选都重建整个筛选面板（数百节点）造成卡顿。
let __lastCateId = id.value
watch(
  () => route.fullPath,
  async () => {
    // URL 变化时同步搜索输入框（浏览器前进/后退、其他页面跳转带 search 参数进来）
    resKeyword.value = String(route.query.search || '')
    if (id.value !== __lastCateId) {
      __lastCateId = id.value
      // 换分类时强制回到网格：Nuxt 复用同一页面组件实例，ref 不会自己重置
      viewMode.value = 'grid'
      await loadMeta()
    }
    await loadGoods()
  }
)
</script>

<style scoped>
/* 免费页数用尽后的会员引导：居中 + 红色链接 */
.pg-vip-tip { text-align: center; margin: 16px 0; font-size: 14px; color: #666; }
.pg-vip-link { color: #e1251b; font-weight: 600; }
.pg-vip-link:hover { text-decoration: underline; }

/* ===== 分类头部（一级分类）===== */
.ct-head {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-bottom: 12px;
}
/* 一级分类标题卡：左侧主色竖条 + 右侧型号数胶囊，浅蓝渐变底衬托层级 */
.ct-head__main {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  padding: 18px 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: linear-gradient(135deg, var(--c-card) 0%, var(--c-accent-soft) 100%);
  box-shadow: var(--sh-soft);
}
.ct-head__title {
  position: relative;
  margin: 0;
  padding-left: 14px;
  color: var(--c-ink-2);
  font-size: 24px;
  font-weight: 500;
  line-height: 1.35;
  letter-spacing: 0.02em;
}
.ct-head__title::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  width: 4px;
  height: 22px;
  transform: translateY(-50%);
  border-radius: 2px;
  background: var(--c-accent);
}
.ct-head__count {
  padding: 4px 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-card);
  color: var(--c-muted);
  font-size: 13.5px;
}
.ct-head__count b {
  color: var(--c-accent);
  font-size: 16px;
  font-weight: 700;
}
/* 头部型号数胶囊按钮：沿用原外观，只补字体继承与交互态；焦点环复用 main.css 的全局 button:focus-visible */
.ct-head__count--btn {
  appearance: none;
  font-family: inherit;
  line-height: inherit;
  cursor: pointer;
  transition: border-color .2s, color .2s, box-shadow .2s;
}
.ct-head__count--btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
  box-shadow: 0 0 0 3px rgba(10, 111, 214, .12);
}
/* 「· 已合并同盖楼码」小尾巴：只在合并态出现，弱化显示 */
.ct-head__count em {
  margin-left: 4px;
  color: var(--c-muted);
  font-style: normal;
  font-size: 12.5px;
}
/* 二级分类：白卡分组 + 每项白底细描边（不用灰底），文字取中灰蓝，整体偏淡不抢眼 */
.ct-subpanel {
  padding: 12px 14px 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.ct-subpanel__hd {
  display: flex;
  align-items: baseline;
  gap: 10px;
  margin-bottom: 10px;
  padding-bottom: 8px;
  border-bottom: 1px dashed var(--c-line-2);
}
.ct-subpanel__label {
  color: var(--c-muted);
  font-size: 15px;
  font-weight: 600;
}
.ct-subpanel__label::before {
  content: '';
  display: inline-block;
  width: 3px;
  height: 13px;
  margin-right: 8px;
  border-radius: 2px;
  background: var(--c-accent-light);
  vertical-align: -1px;
}
.ct-subpanel__hint {
  color: var(--c-label);
  font-size: 13px;
}
.ct-subpanel__grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
  gap: 8px;
  max-height: 330px;
  overflow-y: auto;
}
.ct-subpanel__item {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  padding: 9px 12px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-muted);
  font-size: 15px;
  font-weight: 400;
  text-decoration: none;
  transition: var(--ease);
}
.ct-subpanel__item .nm { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ct-subpanel__item .num {
  flex: 0 0 auto;
  padding: 1px 8px;
  border-radius: var(--r-pill);
  background: rgba(10, 111, 214, 0.06);
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 12.5px;
}
.ct-subpanel__item:hover {
  background: rgba(10, 111, 214, 0.06);
  color: var(--c-accent);
}
.ct-subpanel__item:hover .num { background: #fff; color: var(--c-accent); }
.ct-subpanel__item.is-empty { color: var(--c-label); }
.ct-subpanel__item.is-empty .num { color: var(--c-line); }
.ct-subpanel__item.is-on {
  background: var(--c-accent);
  color: #fff;
  font-weight: 600;
}
.ct-subpanel__item.is-on .num {
  background: rgba(255, 255, 255, 0.22);
  color: #fff;
}
@media (max-width: 720px) {
  .ct-head__main { padding: 14px 16px; }
  .ct-head__title { font-size: 21px; }
  .ct-subpanel__grid { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); max-height: 300px; }
}

/* ===== 粘性工具栏 ===== */
.ct-toolbar {
  position: sticky;
  top: 0;
  z-index: 20;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 16px;
  padding: 10px 16px;
  border-radius: var(--r-md);
  background: rgba(255, 255, 255, 0.94);
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
  backdrop-filter: saturate(1.6) blur(10px);
}
.ct-toolbar__sort {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}
.ct-pill {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  height: 32px;
  padding: 0 14px;
  border: 0;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 14px;
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-pill:hover {
  background: var(--c-line-2);
  color: var(--c-ink-2);
}
.ct-pill.is-on {
  background: var(--c-accent);
  color: #fff;
}
.ct-pill__arrow {
  width: 12px;
  height: 12px;
  opacity: 0.45;
  transition: transform 0.2s ease, opacity 0.2s ease;
}
.ct-pill.is-on .ct-pill__arrow {
  opacity: 1;
}
.ct-pill__arrow.is-asc {
  transform: rotate(180deg);
}
.ct-toolbar__tools {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.ct-tag {
  height: 30px;
  padding: 0 14px;
  border: 1px solid #ffe0c2;
  border-radius: var(--r-pill);
  background: var(--c-warn-soft);
  color: #d46b08;
  font-size: 13.5px;
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-tag.is-on {
  background: var(--c-warn);
  border-color: var(--c-warn);
  color: #fff;
}
.ct-switch {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  cursor: pointer;
  user-select: none;
}
.ct-switch input {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
}
.ct-switch__track {
  position: relative;
  width: 36px;
  height: 20px;
  border-radius: var(--r-pill);
  background: var(--c-line);
  transition: background 0.2s ease;
}
.ct-switch__thumb {
  position: absolute;
  top: 2px;
  left: 2px;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: #fff;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
  transition: transform 0.2s ease;
}
.ct-switch.is-on .ct-switch__track {
  background: var(--c-accent);
}
.ct-switch.is-on .ct-switch__thumb {
  transform: translateX(16px);
}
.ct-switch__label {
  color: var(--c-muted);
  font-size: 13.5px;
}
.ct-seg {
  display: inline-flex;
  padding: 3px;
  border-radius: var(--r-sm);
  background: var(--c-line-2);
}
.ct-seg__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 26px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-label);
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-seg__btn svg {
  width: 15px;
  height: 15px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.7;
}
.ct-seg__btn.is-on {
  background: #fff;
  color: var(--c-accent);
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
}
.ct-search {
  position: relative;
  display: flex;
  align-items: center;
  width: 230px;
  height: 36px;
  padding: 0 10px 0 13px;
  border: 1.5px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.ct-search:hover {
  border-color: #bcd6f0;
}
.ct-search:focus-within {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 4px rgba(10, 111, 214, 0.1);
}
.ct-search__ico {
  flex: 0 0 auto;
  width: 15px;
  height: 15px;
  color: var(--c-label);
  transition: color 0.2s ease;
}
.ct-search:focus-within .ct-search__ico {
  color: var(--c-accent);
}
.ct-search input {
  flex: 1 1 auto;
  min-width: 0;
  height: 100%;
  padding: 0 8px;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-family: inherit;
  font-size: 13.5px;
}
.ct-search input::placeholder {
  color: #a7b4c4;
}
/* 焦点态只由 .ct-search:focus-within 的外圈承担。输入框自身要清掉全局的方形 outline
   和 token-bridge.css:355 的 3px 浅蓝 box-shadow 光环（否则会在胶囊内部画出一圈贴边的方框，显得割裂） */
.ct-search input:focus,
.ct-search input:focus-visible {
  outline: none;
  box-shadow: none;
}
.ct-search__clear {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 20px;
  height: 20px;
  border: 0;
  border-radius: 50%;
  background: var(--c-line-2);
  color: var(--c-muted);
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-search__clear:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ct-search__clear svg {
  width: 12px;
  height: 12px;
}

/* 日期筛选独占一行：工具栏下方单独一条，不与排序/标签争位置 */
.ct-daterow {
  display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
  margin-top: -6px; margin-bottom: 16px; padding: 10px 16px;
  border-radius: var(--r-md); background: var(--c-card); box-shadow: var(--sh-soft);
}
.ct-daterow__label { color: var(--c-ink-2); font-size: var(--fs-xs); font-weight: 600; white-space: nowrap; }
.ct-daterow__hint { color: var(--c-accent); font-size: var(--fs-xs); }
.ct-date__box {
  display: inline-flex; align-items: center; height: 32px;
  padding: 0 10px 0 12px; border: 1px solid var(--c-line);
  border-radius: var(--r-pill); background: var(--c-card); transition: var(--ease);
  flex: 0 0 auto;
}
.ct-date__box:hover { border-color: var(--c-accent-light); }
.ct-date__box.is-on,
.ct-date__box:focus-within { border-color: var(--c-accent); }
.ct-date__input {
  width: 116px; height: 100%; border: 0; outline: 0; box-shadow: none;
  background: transparent; color: var(--c-ink-2);
  font-family: inherit; font-size: var(--fs-xs);
  flex: 0 0 auto;
}
/* 压掉全局与 token-bridge 给 input 画的方框/光环，焦点态只由外层胶囊承担 */
.ct-date__box input:focus,
.ct-date__box input:focus-visible { outline: none; box-shadow: none; }
.ct-date__sep { color: var(--c-label); padding: 0 6px; font-size: var(--fs-xs); }
.ct-date__clear {
  display: inline-flex; align-items: center; justify-content: center;
  width: 18px; height: 18px; margin-left: 1px; border: 0; border-radius: 50%;
  background: var(--c-line-2); color: var(--c-muted);
  font-size: var(--fs-sm); line-height: 1; cursor: pointer;
}
.ct-date__clear:hover { background: var(--c-accent-soft); color: var(--c-accent); }

/* ===== 主体：筛选在上、列表在下（上下布局，对齐 test 站） ===== */
.ct-body {
  display: block;
}

/* ===== 顶部筛选区 ===== */
.ct-filters {
  position: relative;
  display: block;
  margin-bottom: 16px;
  padding: 14px 16px;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
}
.ct-filters__head {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  margin-bottom: 10px;
  color: var(--c-ink);
  font-size: 14.5px;
  font-weight: 700;
}
.ct-filters__head > span { margin-right: auto; }
/* 筛选卡片：宽度自适应（200~300px），整行横向滚动 */
.ct-filters__row {
  display: flex;
  flex-wrap: nowrap;
  align-items: stretch;
  gap: 10px;
  overflow-x: auto;
  padding-bottom: 4px;
}
.ct-filters__row::-webkit-scrollbar {
  height: 5px;
}
.ct-filters__row::-webkit-scrollbar-thumb {
  border-radius: 3px;
  background: var(--c-line);
}
.ct-filters__clear {
  border: 0;
  background: transparent;
  color: var(--c-accent);
  font-size: 13px;
  cursor: pointer;
}
.ct-filters__empty {
  flex: 0 0 100%;
  width: 100%;
  margin: 0;
  color: var(--c-label);
  font-size: 13px;
}
.ct-group {
  display: flex;
  flex-direction: column;
  flex: 1 1 200px;
  min-width: 200px;
  max-width: 300px;
  padding: 10px 12px;
  border: 1px solid #dfd9d9;
  border-radius: 10px;
  background: #fcfcfc;
}
.ct-group__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}
.ct-group__head svg {
  width: 13px;
  height: 13px;
  color: var(--c-label);
  transition: transform 0.24s ease;
}
.ct-group.is-open .ct-group__head svg {
  transform: rotate(180deg);
}
.ct-group__body {
  padding: 10px 0 0;
}
.ct-group__title {
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: 14px;
  font-weight: 700;
}
.ct-group__search {
  position: relative;
  margin-bottom: 8px;
}
.ct-group__search input {
  width: 100%;
  height: 32px;
  padding: 0 30px 0 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  color: var(--c-ink-2);
  font-size: 13.5px;
  outline: 0;
}
.ct-group__search input:focus {
  border-color: var(--c-accent);
}
.ct-group__search svg {
  position: absolute;
  right: 9px;
  top: 50%;
  width: 14px;
  height: 14px;
  transform: translateY(-50%);
  color: var(--c-label);
  pointer-events: none;
}
.ct-group__list {
  flex: 1 1 auto;
  max-height: 190px;
  overflow-y: auto;
}
.ct-group__list::-webkit-scrollbar {
  width: 4px;
}
.ct-group__list::-webkit-scrollbar-thumb {
  border-radius: 2px;
  background: var(--c-line);
}
/* 规格值：一行多列，宽度自适应（去掉计数后一屏可看更多数据） */
.ct-group--opts .ct-group__list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(88px, 1fr));
  gap: 2px 4px;
  align-content: start;
  max-height: 210px;
}
.ct-group--opts .ct-opt-row {
  padding: 5px 8px;
}
/* 品牌：名称可能较长，两列自适应 */
.ct-group:not(.ct-group--opts) .ct-group__list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
  gap: 2px 4px;
  align-content: start;
}
.ct-opt-row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 7px 10px;
  border-radius: var(--r-sm);
  color: var(--c-muted);
  font-size: 13.5px;
  text-decoration: none;
  cursor: pointer;
  transition: background 0.15s ease, color 0.15s ease;
}
.ct-opt-row:hover {
  background: var(--c-bg);
  color: var(--c-accent);
}
/* 当前条件下无商品的选项：保留展示但标灰、不可点（对齐参考站的 "-"） */
.ct-opt-row.is-off {
  opacity: 0.4;
  cursor: not-allowed;
}
.ct-opt-row.is-off:hover {
  background: none;
  color: inherit;
}
.ct-opt-row.is-on {
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-weight: 600;
}
.ct-opt-row input[type='checkbox'] {
  width: 14px;
  height: 14px;
}
.ct-opt-row__tick {
  flex: 0 0 auto;
  width: 14px;
  height: 14px;
  border: 1px solid var(--c-line, #dcdfe6);
  border-radius: 3px;
  position: relative;
  transition: background 0.15s ease, border-color 0.15s ease;
}
.ct-opt-row.is-on .ct-opt-row__tick {
  background: var(--c-accent);
  border-color: var(--c-accent);
}
.ct-opt-row.is-on .ct-opt-row__tick::after {
  content: '';
  position: absolute;
  left: 4px;
  top: 1px;
  width: 3px;
  height: 7px;
  border: solid #fff;
  border-width: 0 2px 2px 0;
  transform: rotate(45deg);
}
.ct-opt-row__val {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ct-opt-row__num {
  flex: 0 0 auto;
  color: var(--c-label, #9aa0aa);
  font-size: 12.5px;
  font-style: normal;
}
.ct-opt-row.is-on .ct-opt-row__num {
  color: var(--c-accent);
}
/* 规格值折叠：展开/收起按钮 */
/* 卡片头：标题 + 「更多」（打开快速筛选弹窗并定位到该筛选项，对齐立创） */
.ct-group__bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 8px;
}
.ct-group__bar .ct-group__title {
  margin: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ct-group__more {
  flex: 0 0 auto;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--c-accent);
  font-size: 13px;
  line-height: 1;
  cursor: pointer;
}
.ct-group__more:hover {
  text-decoration: underline;
}
.ct-opt-row__name {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ct-group__empty {
  margin: 6px 0 0;
  color: var(--c-label);
  font-size: 13px;
  text-align: center;
}
.ct-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.ct-opt {
  padding: 4px 12px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  color: #646a73;
  font-size: 13.5px;
  line-height: 20px;
  text-decoration: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-opt:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.ct-opt.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}
.ct-range {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 8px;
}
.ct-range input,
.ct-range__full {
  width: 100%;
  height: 34px;
  padding: 0 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
  color: var(--c-ink-2);
  font-size: 13.5px;
  outline: 0;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-range input:focus,
.ct-range__full:focus {
  border-color: var(--c-accent);
  background: #fff;
}
.ct-range__sep {
  color: var(--c-line);
}
.ct-range__full {
  margin-bottom: 8px;
}
.ct-range__acts {
  display: flex;
  gap: 8px;
}
.ct-range__acts .ct-btn {
  flex: 1 1 0;
  height: 32px;
}

/* 供应商下拉 */
.ct-picker {
  position: relative;
}
.ct-picker__trigger {
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: 36px;
  padding: 0 12px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
  color: var(--c-ink-2);
  font-size: 13.5px;
  cursor: pointer;
}
.ct-picker__trigger .is-ph {
  color: var(--c-label);
}
.ct-picker__trigger svg {
  width: 13px;
  height: 13px;
  color: var(--c-label);
}
.ct-picker__panel {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  right: 0;
  z-index: 40;
  padding: 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  box-shadow: 0 14px 36px rgba(15, 23, 42, 0.14);
}
.ct-picker__search {
  display: flex;
  align-items: center;
  gap: 6px;
  height: 32px;
  padding: 0 10px;
  margin-bottom: 8px;
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.ct-picker__search svg {
  width: 13px;
  height: 13px;
  color: var(--c-label);
}
.ct-picker__search input {
  flex: 1 1 auto;
  min-width: 0;
  border: 0;
  outline: 0;
  background: transparent;
  font-size: 13.5px;
}
.ct-picker__list {
  max-height: 220px;
  margin: 0;
  padding: 0;
  list-style: none;
  overflow-y: auto;
}
.ct-picker__item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 7px 8px;
  border-radius: var(--r-sm);
  color: var(--c-muted);
  font-size: 13.5px;
  cursor: pointer;
}
.ct-picker__item:hover {
  background: var(--c-bg);
}
.ct-picker__item.is-on {
  color: var(--c-accent);
  font-weight: 600;
}
.ct-picker__name {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ct-picker__empty {
  padding: 14px 0;
  color: var(--c-label);
  font-size: 13px;
  text-align: center;
}

/* ===== 右侧商品区 ===== */
.ct-main {
  min-width: 0;
}
.ct-main.is-busy .pt-grid,
.ct-main.is-busy .ct-list {
  opacity: 0.45;
  transition: opacity 0.15s ease;
}
/* 无图占位（避免 src="" 触发对当前页面的无效请求） */
.ct-noimg {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  color: var(--c-label, #9aa0aa);
  font-size: 12.5px;
  background: var(--c-bg, #f7f8fa);
}
.ct-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 14px;
}
.ct-chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 12px;
  border: 1px solid #cfe8ff;
  border-radius: var(--r-pill);
  background: var(--c-accent-soft);
  color: #055888;
  font-size: 13.5px;
  line-height: 18px;
}
.ct-chip em {
  font-style: normal;
  color: var(--c-label);
  cursor: pointer;
}
.ct-chip em:hover {
  color: var(--c-accent);
}

/* 通用按钮 */
.ct-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 34px;
  padding: 0 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  color: var(--c-muted);
  font-size: 14px;
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.ct-btn--primary {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}
.ct-btn--primary:hover {
  border-color: var(--c-accent-dark);
  background: var(--c-accent-dark);
  color: #fff;
}
.ct-btn--ghost {
  border-color: #cfe8ff;
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ct-btn--ghost:hover {
  border-color: var(--c-accent);
}

/* 库存点 */
.ct-stock {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 13px;
}
.ct-stock i {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--c-line);
}
.ct-stock.is-in {
  color: var(--c-green);
}
.ct-stock.is-in i {
  background: var(--c-green);
}
.ct-stock.is-low {
  color: var(--c-warn);
}
.ct-stock.is-low i {
  background: var(--c-warn);
}
.ct-stock.is-out {
  color: var(--c-label);
}

/* 步进器 */
.ct-stepper {
  display: inline-flex;
  align-items: center;
  height: 34px;
  border-radius: var(--r-sm);
  background: var(--c-line-2);
  overflow: hidden;
}
.ct-stepper button {
  width: 30px;
  height: 100%;
  border: 0;
  background: transparent;
  color: var(--c-muted);
  font-size: 15.5px;
  cursor: pointer;
  transition: background 0.15s ease;
}
.ct-stepper button:hover {
  background: var(--c-line-2);
  color: var(--c-accent);
}
.ct-stepper input {
  width: 44px;
  height: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-family: var(--font-mono);
  font-size: 14px;
  text-align: center;
}
.ct-stepper--sm {
  height: 30px;
}
.ct-stepper--sm button {
  width: 26px;
}
.ct-stepper--sm input {
  width: 36px;
}

/* 价格 */
.ct-price {
  position: relative;
  display: inline-flex;
  align-items: baseline;
  color: var(--c-price);
}
.ct-price__cur {
  font-size: 12.5px;
}
.ct-price b {
  font-size: 18.5px;
  font-weight: 700;
  line-height: 1;
}
.ct-price__from {
  margin-left: 2px;
  color: var(--c-label);
  font-size: 11.5px;
}
.ct-tip {
  position: absolute;
  left: 0;
  bottom: calc(100% + 8px);
  z-index: 30;
  min-width: 132px;
  padding: 8px 12px;
  border-radius: var(--r-sm);
  background: rgba(17, 24, 39, 0.94);
  color: #fff;
  font-size: 12.5px;
  white-space: nowrap;
}
.ct-tip::after {
  content: '';
  position: absolute;
  left: 16px;
  top: 100%;
  border: 5px solid transparent;
  border-top-color: rgba(17, 24, 39, 0.94);
}
.ct-tip__row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  line-height: 20px;
}

/* ===== 列表视图：固定 172px 行高的七列单行栅格 =====
   图 187 | 料号/名称/副信息/工具 | 参数（双列）| 优惠券 | 价格 | 库存 | 操作（数量+按钮+已售）
   购买数量并入操作列：步进器+小计在上、按钮与已售依次下移；行高 172px 保证「已售」不被裁 */
.ct-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.ct-list__head,
.ct-row {
  display: grid;
  grid-template-columns:
    187px                 /* 图：横版框填满 150 行的内容区（高 130 × 470/326.73 ≈ 187） */
    minmax(0, 1fr)        /* 商品信息 */
    minmax(0, 1.18fr)     /* 参数（双列） */
    112px                 /* 优惠券（右侧四列等宽，表头间距才均匀） */
    112px                 /* 价格 */
    112px                 /* 库存 */
    112px;                /* 操作：按钮 92px + 步进器 + 已售行放得下 */
  column-gap: 28px;       /* 列间距拉大到 28px（原始 16px） */
  position: relative;
}
.ct-list__head {
  align-items: end;
  padding: 0 16px 8px;
  color: var(--c-label);
  font-size: 12.5px;
  font-weight: 600;
  letter-spacing: 0.2px;
  border-bottom: 1px solid var(--c-line);
}
/* 右侧四列表头统一居中，配合等宽列让间距看起来一致 */
.ct-list__hc:nth-child(n+4) {
  text-align: center;
}
/* 优惠券表头改为左对齐，与券内容列 align-items:flex-start 对齐 */
.ct-list__hc:nth-child(4) {
  text-align: left;
}
/* 券列隐藏：栅格从七列缩为六列，价格/库存/操作依次左移一格 */
.ct-list.is-coupon-off .ct-list__head,
.ct-list.is-coupon-off .ct-row {
  grid-template-columns:
    187px
    minmax(0, 1fr)
    minmax(0, 1.18fr)
    112px
    112px
    112px;
}
/* 表头第 4 格与每行券格一起隐藏；display:none 不改 DOM 序号，其余表头居中规则不受影响 */
.ct-list.is-coupon-off .ct-list__hc:nth-child(4),
.ct-list.is-coupon-off .ct-row__coupon { display: none; }
/* 宽屏下把后面三列重新摆到第 4/5/6 格 */
.ct-list.is-coupon-off .ct-row__price { grid-area: 1 / 4; }
.ct-list.is-coupon-off .ct-row__stock { grid-area: 1 / 5; }
.ct-list.is-coupon-off .ct-row__acts { grid-area: 1 / 6; }

.ct-row {
  /* 固定行高：合并数量到操作列后纵向内容变多，172px 才能完整放下且行高一致 */
  height: 172px;
  box-sizing: border-box;
  grid-template-rows: minmax(0, 1fr);
  align-items: stretch;
  padding: 10px 16px;
  border: 1px solid var(--c-line);   /* 原 overflow:hidden 已删，浮层才能溢出到行右边外 */
  border-radius: var(--r-sm);
  background: #fff;
  transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
  /* content-visibility:auto 自带 paint containment 会裁掉溢出的员工浮层，改用 layout/style 隔离保住性能 */
  contain: layout style;
}
.ct-row:hover {
  background: var(--c-bg);
  border-color: var(--c-accent);
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.07);
}

/* ---- 分区摆位（单行，各列纵向铺满） ---- */
.ct-row__media   { grid-area: 1 / 1; }
.ct-row__info    { grid-area: 1 / 2; }
.ct-params       { grid-area: 1 / 3; }
.ct-row__coupon  { grid-area: 1 / 4; }
.ct-row__price   { grid-area: 1 / 5; }
.ct-row__stock   { grid-area: 1 / 6; }
.ct-row__acts    { grid-area: 1 / 7; }

/* 员工浮层：移到行右侧容器留白里、竖排居中；绝对定位不参与栅格，不改变行高 */
.ct-row > .ct-staff {
  top: 50%;
  left: calc(100% + 8px);   /* 从行右边缘往外 8px，借 container 两侧留白显示 */
  right: auto;
  bottom: auto;
  transform: translateY(-50%);
  width: auto;
  flex-direction: column;   /* 两个按钮竖排，不占行内宽度 */
  justify-content: center;
  gap: 6px;
  padding: 6px;
  border-radius: var(--r-xs);
  background: rgba(255, 255, 255, 0.94);
  box-shadow: 0 1px 6px rgba(15, 23, 42, 0.12);
}
/* 员工浮层两按钮等宽：竖排时「加入海报」不再比「加入信息单」窄，右边对齐 */
.ct-row > .ct-staff :deep(.ct-staff__btn) {
  width: 92px;   /* 「加入信息单」5 字 + padding 在 13px 下约 87px，92px 容得下且 loading 态「加入中…」不变形 */
}

/* ---- 图片：横版框（470:326.73 竞品同款比例）放大到填满 150 行的内容区：宽 187 → 高自动 ≈130。
     白底 + 细边框；方图用 cover 铺满横框（居中裁掉上下背景），配合 multiply 让图自带白底与容器融合 */
.ct-row__media {
  position: relative;
  display: block;
  align-self: center;
  box-sizing: border-box;
  width: 187px;
  aspect-ratio: 470 / 326.73;    /* 框比例：470×326.73，宽定 187 → 高自动 ≈130（正好填满内容区） */
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  overflow: hidden;
  background: #fff;
}
.ct-row__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;             /* 方图进横框：等比放大铺满、居中裁剪，产品横向完整 */
  mix-blend-mode: multiply;
  transition: transform 0.28s ease;
}
.ct-row:hover .ct-row__media img {
  transform: scale(1.05);
}

/* ① 商品信息列：料号 → 商品名 → 副信息 →（绝对贴底）工具行；底部留白给工具行，副信息超出裁掉 */
.ct-row__info {
  position: relative;   /* 工具行绝对定位的参照 */
  display: flex;
  min-width: 0;
  min-height: 0;
  flex-direction: column;
  padding-bottom: 30px;  /* 给贴底工具行留高度，副信息不再压到它 */
  overflow: visible;   /* 原 hidden 会裁掉绝对贴底的工具行，放开让按钮完整显示 */
}
/* 料号行：标签和链接同一行；链接占满剩余宽度，长料号在行内省略而不是撑破信息列 */
.ct-row__sku {
  display: flex;
  min-width: 0;
  align-items: baseline;
  margin: 0;
}
.ct-row__sku .ct-row__brandk {
  flex: 0 0 auto;
}
.ct-row__sku .ct-row__title {
  min-width: 0;
  flex: 1 1 auto;
}
.ct-row__title {
  color: var(--c-ink-2);
  font-size: 15.5px;
  font-weight: 700;
  line-height: 1.35;
  text-decoration: none;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-row__title:hover {
  color: var(--c-accent);
}
/* 商品名：固定一行 + 省略号 */
.ct-row__name {
  margin: 3px 0 0;
  color: var(--c-ink-2);
  font-size: 13.5px;
  line-height: 1.45;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-row__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px 10px;
  margin: 6px 0 0;
}
.ct-row__seller {
  max-width: 170px;
  padding: 1px 8px;
  border-radius: var(--r-xs);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: 12.5px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-row__code {
  max-width: 140px;
  color: var(--c-label);
  font-size: 12.5px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-row__pack {
  color: var(--c-label);
  font-size: 12.5px;
}
.ct-row__cate {
  margin: 6px 0 0;
  color: var(--c-label);
  font-size: 13px;
  line-height: 1.5;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
/* 品牌行（取自 arrs 的「品牌」项） */
.ct-row__brand {
  margin: 4px 0 0;
  color: var(--c-ink-2);
  font-size: 13px;
  line-height: 1.5;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-row__brandk {
  color: var(--c-label);
}

/* 副信息：品牌 / 编码 / 包装 / 类目 / 描述；允许 flex 压缩，内容超高时裁掉尾部（有 title 兜底），
   把固定高度让给工具行，避免「替代料 / 已对比」按钮被挤出 */
.ct-row__meta2 {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  column-gap: 16px;
  row-gap: 4px;
  min-width: 0;
  min-height: 0;
  flex: 1 1 auto;   /* 由副信息承担压缩，工具行不再被挤 */
  margin-top: 9px;
  overflow: hidden;
}
.ct-row__line {
  margin: 0;
  color: var(--c-ink-2);
  font-size: 14px;
  line-height: 20px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
/* 类目是长文本，跨满两列，避免在半列宽里被截成一串省略号 */
.ct-row__line--wide {
  grid-column: 1 / -1;
}
.ct-row__brandk {
  display: inline-block;
  min-width: 28px;
  margin-right: 6px;
  color: var(--c-label);
  font-size: 12px;
}

/* 工具行：绝对贴信息列底部、置顶，按钮完整可见不被父级或副信息裁切 */
.ct-row__tools {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  z-index: 2;          /* 盖在副信息之上，避免被压住 */
  display: flex;
  flex-wrap: nowrap;
  align-items: center;
  gap: 0 2px;
  min-width: 0;
  padding-top: 4px;
}
.ct-tool {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  padding: 2px 6px;
  border: 1px solid transparent;
  border-radius: var(--r-xs);
  background: transparent;
  color: var(--c-label);
  font-size: 12.5px;
  line-height: 20px;
  cursor: pointer;
  text-decoration: none;
  white-space: nowrap;
}
.ct-tool:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.ct-tool.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ct-tool.is-disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.ct-tool svg {
  width: 13px;
  height: 13px;
  flex: 0 0 auto;
}
/* 替代料(N)：可点，跳商品详情——用主题色文字做轻强调（不带填充底色），
   与 .is-on 的「已激活」胶囊态区分开：底色填充只给「用户主动勾选/开启」的状态用 */
.ct-row__alt {
  border-color: transparent;
  background: transparent;
  color: var(--c-accent);
}
.ct-row__alt:hover {
  color: var(--c-accent);
}

/* 参数：双列排布，最多 10 项 = 5 行 × 2 列；值列固定 68px 让两组真正靠近，不再被 1fr 撑开。
   标签列用 auto 自适应宽度（取该列最长标签），保证「额定电流」这类 4-5 字标签永不截断，
   超长值走 ellipsis + title 兜底；em 再加 max-width 兜底超长标签 */
.ct-params {
  display: grid;
  grid-template-columns: auto minmax(0, 68px) auto minmax(0, 1fr);
  align-content: start;
  column-gap: 4px;
  row-gap: 4px;
  min-width: 0;
  min-height: 0;
  margin: 0;
  padding: 0;
  list-style: none;
  overflow: hidden;
}
/* 参数单行：用 display:contents 让「名称」「值」两个子元素直接落进上面的 4 列网格 */
.ct-params__row {
  display: contents;
}
.ct-params__row em {
  max-width: 84px;               /* 兜底：个别超长参数名最多显示 ~6 字，超出省略，完整名看行 title */
  color: var(--c-label);
  font-size: 14px;
  font-style: normal;
  line-height: 20px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-params__val {
  min-width: 0;
  color: var(--c-ink-2);
  font-size: 14px;
  line-height: 20px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-params__na {
  margin: 0;
  color: var(--c-label);
  font-size: 13px;
}
/* 行内字段名小标签（阶梯价 / 库存），让卡片自带列名，不依赖表头 */
.ct-col-label {
  margin: 0 0 4px;
  color: var(--c-label);
  font-size: 12px;
  font-weight: 600;
  line-height: 1.4;
}

/* ③-1 优惠券列：与搜索页 /search 同构——有可领券显示胶囊 + 门槛小字，无券显示 — 占位；
   纵向居中让券胶囊在 150px 行高里视觉居中，与左右列的顶对齐数字形成节奏区隔 */
.ct-row__coupon {
  display: flex;
  min-width: 0;
  min-height: 0;
  flex-direction: column;
  align-items: flex-start;
  justify-content: flex-start;   /* 顶对齐，券与其他列第一行齐平 */
  gap: 4px;
  overflow: hidden;
}
/* 门槛小字：「满100可用」，比胶囊更弱一档 */
.ct-row__cpn-th {
  color: var(--c-label);
  font-size: 12px;
  font-style: normal;
  line-height: 20px;
  white-space: nowrap;
}
/* 券胶囊在独立列里不再需要为价格列预留的上边距 */
.ct-row__coupon .ct-cpn__btn {
  margin-top: 0;
}
/* ③ 价格列：四档梯度纵向排布、顶对齐；档间 4px 拉开，4×18 + 3×4 = 84px 仍放得下 */
.ct-row__price {
  display: flex;
  min-width: 0;
  min-height: 0;
  flex-direction: column;
  gap: 4px;
  overflow: hidden;
}
.ct-lad {
  display: flex;
  align-items: baseline;
  justify-content: flex-start;
  gap: 6px;
  color: var(--c-label);
  font-size: 14px;
  line-height: 20px;
}
/* 档位标签定宽：首行可能是「1000+」这类 5 字符档位（跟随当前数量），40px 放大字号后仍不挤压价格数字 */
.ct-lad__q {
  flex: 0 0 40px;
  color: var(--c-label);
  font-size: 13px;
}
.ct-lad__p {
  color: var(--c-ink-2);
  font-weight: 600;
}
/* 前三档统一灰：当前档只作参考，中间档不跟主价抢注意力 */
.ct-lad .ct-lad__p {
  color: var(--c-label);
  font-weight: 500;
}
/* 第四档（批量价）热红细体：唯一强调色；档位不足四档时末档自动顶上 */
.ct-lad.is-hot .ct-lad__p {
  color: var(--c-hot);
  font-size: 17px;
  font-weight: 400; /* 细体：靠红色和字号强调，不再加粗 */
  letter-spacing: -0.2px;
}

/* ④ 库存：发货提示 → 现货数量 → 包装规格，顶对齐；三行之间 4px 拉开 */
.ct-row__stock {
  display: flex;
  min-height: 0;
  flex-direction: column;
  gap: 4px;
  overflow: hidden;
}
/* 发货提示：12px 绿色小字，与库存数字、参数行统一 20px 行高 */
.ct-row__delivery {
  margin: 0;
  color: var(--c-green);
  font-size: 12px;
  line-height: 20px;
  white-space: nowrap;
}
.ct-row__stocknum {
  display: inline-flex;
  align-items: center;
  color: var(--c-ink-2);
  font-size: 14px;
  font-weight: 600;
  line-height: 20px;
}
/* 标签取代原圆点：更小更淡，避免「现货数量 12,345」把 92px 库存列挤爆 */
.ct-row__stocklabel {
  margin-right: 3px;
  color: var(--c-label);
  font-size: 12px;
  font-style: normal;
  font-weight: 400;
}
/* 包装规格：比库存数更小更淡，再配模板里的「包装:」前缀，用 1000/袋装 与库存数明确分成两层信息 */
.ct-row__packunit {
  color: var(--c-label);
  font-size: 13px;
  line-height: 20px;
  white-space: nowrap;
  opacity: 0.85;
}
/* 领券：价格列内联小胶囊（不再绝对定位压价），只在有「未领取」的券时出现 */
.ct-cpn__btn {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 1px;
  height: 18px;
  margin-top: 4px;
  padding: 0 7px;
  border: 1px solid var(--c-hot);
  border-radius: var(--r-pill);
  background: var(--c-hot-soft);
  color: var(--c-hot);
  font-size: 11.5px;
  line-height: 1;
  cursor: pointer;
  white-space: nowrap;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-cpn__btn b {
  font-weight: 700;
}
.ct-cpn__btn:hover:not(:disabled) {
  background: var(--c-hot);
  color: #fff;
}
.ct-cpn__btn:disabled {
  opacity: 0.55;
  cursor: default;
}

/* ⑤ 数量（已在操作列内）：步进器在上、小计在下，gap 与按钮一致 */
.ct-row__qty {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
/* 步进器高度与按钮一致（34px），宽度铺满操作列 */
.ct-row__qty .ct-stepper {
  width: 100%;
  height: 34px;
}
.ct-row__qty .ct-stepper button {
  width: 24px;
}
.ct-row__qty .ct-stepper input {
  width: 100%;
  min-width: 0;
}
/* 小计：灰色标签 + 深色数字（不再是热红，避免与单价抢红） */
.ct-row__total {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 4px;
  margin: 0;
  font-size: 12px;
  line-height: 18px;
  white-space: nowrap;
}
.ct-row__total span {
  color: var(--c-label);
}
.ct-row__total b {
  color: var(--c-ink);
  font-size: 13.5px;
  font-weight: 700;
}
.ct-row__total b.is-face {
  color: var(--c-label);
  font-weight: 500;
}
/* ⑥ 操作：数量块 → 加入购物车 → 立即采购 → 已售，纵向依次下移；gap 收窄到 3px 让四行塞进 172px 行高 */
.ct-row__acts {
  display: flex;
  min-height: 0;
  flex-direction: column;
  justify-content: flex-start;
  gap: 3px;
  overflow: hidden;
}
/* 已售：跟着「立即采购」走，不单独占一行按钮高度；去掉上边距省出 2px 防裁切 */
.ct-row__sold {
  margin: 0;
  color: var(--c-label);
  font-size: 12px;
  line-height: 1.4;
  text-align: center;
}
.ct-row__acts .ct-btn {
  width: 100%;
  height: 34px;
  padding: 0 8px;
  font-size: 13.5px;
  opacity: 0.92;
}
.ct-row:hover .ct-row__acts .ct-btn {
  opacity: 1;
}

/* 网格视图卡片样式在 components/ProductTile.vue；网格容器 .pt-grid 在 assets/css/main.css */

/* 空态 */
.ct-empty {
  padding: 80px 0;
  color: var(--c-label);
  text-align: center;
}
.ct-empty svg {
  width: 42px;
  height: 42px;
  margin-bottom: 12px;
  color: var(--c-line);
}
.ct-empty p {
  margin: 0;
  font-size: 14.5px;
}

@media (max-width: 1280px) {
  .ct-list__head {
    display: none;
  }
  /* 窄屏：图（左，贯穿）|「料号/名称/副信息/工具/参数/价格/操作」（右，单列竖排）。
     行高放开为自适应——窄屏宽度不够，强行 164px 会把内容全裁掉 */
  .ct-row {
    display: grid;
    grid-template-columns: 88px minmax(0, 1fr);
    grid-template-rows: repeat(7, auto);
    column-gap: 14px;
    row-gap: 8px;
    align-items: start;
    height: auto;
    overflow: visible;
  }
  /* 宽屏的 grid-area 摆位在窄屏全部作废，改为统一落在第 2 列 */
  .ct-row__info,
  .ct-params,
  .ct-row__coupon,
  .ct-row__price,
  .ct-row__stock,
  .ct-row__acts {
    grid-area: auto;
    grid-column: 2;
  }
  .ct-row__media {
    grid-area: 1 / 1 / 8 / 2;
    width: 88px;
    height: auto;
    aspect-ratio: 470 / 326.73;  /* 窄屏同款横版比例：宽 88 → 高 ≈61 */
    align-self: start;
  }
  .ct-row__info {
    grid-row: 1;
    padding-bottom: 0;   /* 窄屏高度自适应，不需要给贴底工具行留白 */
    overflow: visible;
  }
  .ct-params {
    grid-row: 2;
    grid-template-columns: auto minmax(0, 1fr);
    overflow: visible;
  }
  /* 窄屏右栏变宽，两列网格会把「品牌 / 编码」拉得过开；改回单行自动换行 */
  .ct-row__meta2 {
    display: flex;
    flex-wrap: wrap;
    gap: 2px 16px;
  }
  .ct-row__line,
  .ct-row__line--wide {
    flex: 0 1 auto;
    grid-column: auto;
  }
  .ct-row__tools {
    position: static;    /* 窄屏恢复流式，跟在副信息后面 */
    margin-top: 4px;
    padding-top: 0;
  }
  /* 券列窄屏改横排：胶囊 + 门槛小字并排，跟在参数后面不占整行；
     justify-content 要改回 flex-start——基础样式的 center 在纵排是垂直居中、横排会变成水平居中 */
  .ct-row__coupon {
    grid-row: 3;
    flex-direction: row;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-start;
    gap: 0 8px;
    overflow: visible;
  }
  .ct-row__price {
    grid-row: 4;
    flex-direction: row;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 0 10px;
    overflow: visible;
  }
  .ct-cpn__btn {
    align-self: center;
    margin-top: 0;
  }
  .ct-row__stock {
    display: none;
  }
  .ct-row__acts {
    grid-row: 5;
    flex-direction: row;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-start;
    gap: 10px;
    overflow: visible;
  }
  /* 窄屏券列隐藏后只留信息/参数/价格/操作四行，图片跨满，避免空行 */
  .ct-list.is-coupon-off .ct-row { grid-template-rows: repeat(5, auto); }
  .ct-list.is-coupon-off .ct-row__media { grid-area: 1 / 1 / 6 / 2; }
  .ct-list.is-coupon-off .ct-row__price { grid-area: 3 / 2; }
  .ct-list.is-coupon-off .ct-row__acts { grid-area: 4 / 2; }
  /* 窄屏数量块占整行、横排；按钮另起一行 */
  .ct-row__acts .ct-row__qty {
    flex: 0 0 100%;
    flex-direction: row;
    align-items: center;
    gap: 10px;
  }
  .ct-row__acts .ct-row__qty .ct-stepper {
    width: auto;
  }
  .ct-row__acts .ct-row__qty .ct-stepper input {
    width: 56px;
  }
  .ct-row__acts .ct-btn {
    width: auto;
    flex: 0 0 auto;
    padding: 0 18px;
  }
  .ct-row__sold {
    width: auto;
    margin: 0;
    text-align: left;
  }
  .ct-row > .ct-staff {
    top: auto;
    left: auto;
    right: 6px;
    bottom: 6px;
    transform: none;
    width: auto;
    flex-direction: row;
  }
}
/* 1280–1400px 时 container 右侧留白不足，浮层回行内右下角，避免被视口裁切（列表宽度不变） */
@media (min-width: 1280px) and (max-width: 1400px) {
  .ct-row > .ct-staff {
    top: auto;
    left: auto;
    right: 6px;
    bottom: 6px;
    transform: none;
    flex-direction: row;
  }
}
@media (max-width: 1200px) {
  .ct-filters {
    position: static;
  }
}

/* 自营清仓标识（列表卡片） */
.ct-row__clr {
  margin: 3px 0 0;
  color: var(--c-hot);
  font-size: 12px;
  font-weight: 600;
}
.ct-row__clr s {
  margin-left: 4px;
  color: var(--c-label);
  font-weight: 400;
}
.ct-clr-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 54px;
  height: 57px;
  margin-left: 6px;
  background: url('/img/clearance-badge.png') center / 100% 100% no-repeat;
  color: #fff;
  line-height: 1;
  vertical-align: -11px;
}
.ct-clr-badge b {
  font-size: 21.5px;
  font-weight: 800;
  letter-spacing: -0.03em;
  text-shadow: 0 1px 2px rgba(150, 28, 8, 0.4);
}
.ct-clr-badge i {
  margin: 8px 0 0 1px;
  font-size: 10.5px;
  font-style: normal;
  font-weight: 700;
  text-shadow: 0 1px 2px rgba(150, 28, 8, 0.4);
}
</style>
