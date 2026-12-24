<template>
  <div class="sup-page">
    <!-- 实时通知栏 -->
    <div v-show="noticeOpen" class="real-time-notice sup-notice">
      <div class="container sup-notice__in">
        <div class="sup-notice__txt">
          <svg class="sup-notice__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5a5.6 5.6 0 0 0-5.6 5.6v3.3L5 16.5h14l-1.4-4.1V9.1A5.6 5.6 0 0 0 12 3.5Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /><path d="M9.8 19.2a2.4 2.4 0 0 0 4.4 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
          <span id="noticeText">平台公告：双十一采购节即将开启，提前锁定优惠价格！</span>
        </div>
        <button id="closeNotice" class="sup-notice__close" @click="noticeOpen = false">&times;</button>
      </div>
    </div>

    <!-- 快速对比栏 -->
    <div id="compareBar" class="compare-bar sup-compare">
      <div class="compare-content sup-compare__in">
        <div class="sup-compare__txt">
          已选择 <span id="compareCount" class="num">0</span> 个产品进行对比
          <span id="compareTotal" class="sup-compare__total"></span>
        </div>
        <div class="compare-actions sup-compare__acts">
          <button class="clear-compare-btn sup-btn sup-btn--ghost" id="clearCompareBtn">清空</button>
          <button class="compare-btn sup-btn sup-btn--primary" id="compareBtn">开始对比 (<span id="compareBtnCount">0</span>)</button>
        </div>
      </div>
    </div>

    <div class="container">
      <!-- 顶部区域 -->
      <div class="mian_top_t sup-hero">
        <div class="mat_to_t sup-hero__in">
          <div class="mk_p_l sup-hero__banner">
            <div id="net_box" class="ren_sli_der sup-banner">
              <div class="img on sup-banner__slide">
                <a href="javascript:;" target="_blank" class="sup-banner__link">
                  <img :src="img('supply.jpg')" alt="供应求购" @error="bannerFail = true">
                  <span v-if="bannerFail" class="sup-banner__ph">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 7.5h10v8h-10z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M12.5 10.5h4l3 3v2h-7z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><circle cx="6.5" cy="17.5" r="1.8" fill="none" stroke="currentColor" stroke-width="1.5" /><circle cx="16.5" cy="17.5" r="1.8" fill="none" stroke="currentColor" stroke-width="1.5" /></svg>
                    供应 · 求购 · 一站对接
                  </span>
                </a>
              </div>
              <ul id="net_txt" class="ren_wnum sup-banner__dots">
                <span class="">&nbsp;</span>
                <span class="on">&nbsp;</span>
              </ul>
            </div>
          </div>
          <div class="mk_p_r sup-hero__side">
            <div class="mk_p_rp1 sup-cta sup-cta--buy">
              <span>我是采购商</span>
              <NuxtLink v-if="loggedIn" to="/user/purchase">免费发布采购需求</NuxtLink>
              <a v-else id="open-modal" href="javascript:;" @click="showPublish = true">免费发布采购需求</a>
            </div>
            <div class="mk_p_rp2 sup-cta sup-cta--sell">
              <span>我是供应商</span>
              <NuxtLink target="_blank" :to="loggedIn ? '/user/supply' : '/login'">加入供应商</NuxtLink>
            </div>
            <div class="mk_p_rp3 sup-cta sup-cta--flow">
              <span>采购流程</span>
              <em><i class="ouy_pdo1">1</i><i>30秒发布采购信息</i></em>
              <em><i class="ouy_pdo1">2</i><i>1小时匹配供应商报价</i></em>
              <em><i class="ouy_pdo1">3</i><i>选择报价供应商，洽谈采购</i></em>
            </div>
          </div>
        </div>
      </div>

      <!-- 最新采购和供应 -->
      <div class="supply-today sup-today">
        <div class="content container sup-today__in">
          <div class="mian_top_c sup-cols">
            <div class="mian_top_c_left sup-cols__col">
              <div class="mian_top_c_lef_top sup-cols__hd">
                <span>最新采购</span>
                <NuxtLink class="more sup-more" to="/purchase">更多</NuxtLink>
              </div>
              <div id="liScroll1" class="mian_top_c_lef_cet s11 sup-cols__body">
                <dl id="item1" class="sup-list">
                  <dd v-for="p in plist" :key="p.id" class="sup-list__row">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0">
                      <tbody><tr>
                        <td width="193" height="30" align="left" valign="middle">
                          <span class="ouy_po1 sup-list__ttl"><NuxtLink :to="`/purchase/${p.id}`" :title="p.title" target="_blank">{{ p.title }}</NuxtLink></span>
                        </td>
                        <td width="110" height="30" align="left" valign="middle">
                          <span class="ouy_po2 sup-list__tag"><template v-if="p.date"><i>{{ p.date }}后</i>过期</template><template v-else>已过期</template></span>
                        </td>
                        <td width="130" height="30" align="left" valign="middle"><em class="ouy_po3 sup-list__date">{{ p.ctime }} 发布</em></td>
                        <td width="92" height="30" align="left" valign="middle"><NuxtLink :to="`/purchase/${p.id}`" class="ouy_po4 sup-list__go">立即报价</NuxtLink></td>
                      </tr></tbody>
                    </table>
                  </dd>
                </dl>
                <dl id="item1_cp"></dl>
              </div>
            </div>
            <div class="mian_top_c_right sup-cols__col">
              <div class="mian_top_c_lef_top mian_top_c_lef_topu sup-cols__hd">
                <span>最新供应</span>
                <NuxtLink class="more sup-more" to="/supply">更多</NuxtLink>
              </div>
              <div id="liScroll" class="mian_top_c_lef_cet s12 sup-cols__body">
                <dl id="item" class="sup-list">
                  <dd v-for="p in list" :key="p.id" class="sup-list__row">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0">
                      <tbody><tr>
                        <td width="215" height="30" align="left" valign="middle">
                          <span class="ouy_po1 sup-list__ttl" :title="p.title"><NuxtLink :to="`/supply/${p.id}`" target="_blank">{{ p.title }}</NuxtLink></span>
                        </td>
                        <td width="150" height="30" align="left" valign="middle">
                          <em class="ouy_po3 sup-list__price">{{ Number(p.price) > 0 ? `${p.price}/${p.unit}` : '面议' }}</em>
                        </td>
                        <td width="160" height="30" align="left" valign="middle">
                          <span class="ouy_po2 sup-list__tag"><i>{{ (p.ctime || '').slice(0, 10) }}</i> 日报价</span>
                        </td>
                      </tr></tbody>
                    </table>
                  </dd>
                </dl>
                <dl id="item_cp"></dl>
              </div>
            </div>
          </div>
        </div>
        <a v-if="gg1 && Number(gg1.status) === 1" class="sup-ad" :href="gg1.target_url || 'javascript:;'" target="_blank" :title="gg1.name">
          <img :src="gg1.pic_url" :alt="gg1.name">
        </a>
      </div>

      <!-- 搜索功能区域 -->
      <div class="search-container sup-search">
        <div class="search-box1 sup-search__box">
          <input id="searchInput" v-model.trim="keyword" class="search-input sup-input sup-input--xl" type="text" placeholder="搜索产品、供应商、品牌...">
          <button id="searchBtn" class="search-btn sup-btn sup-btn--primary" @click="goSearch">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
            搜索
          </button>
        </div>

        <div class="quick-search-tags sup-quick" style="display: none">
          <div v-for="t in ['电容', '电阻', '集成电路', '传感器', '连接器', '继电器', '变压器', 'PCB板']" :key="t" class="search-tag sup-quick__tag" :data-keyword="t">{{ t }}</div>
        </div>

        <div class="advanced-filter-section sup-filter">
          <div id="toggleFilter" class="filter-toggle sup-filter__toggle" @click="filterOpen = !filterOpen">
            <svg class="sup-filter__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6.5h16M7 12h10M10 17.5h4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
            <span>高级筛选</span>
            <svg class="sup-filter__arrow" :class="{ 'is-open': filterOpen }" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9.5 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </div>

          <div v-show="filterOpen" id="filterContent" class="filter-content sup-filter__body">
            <div class="filter-grid sup-filter__grid">
              <div class="filter-group sup-field">
                <label>产品分类</label>
                <select id="filterCategory" v-model="filter.category" class="sup-select">
                  <option value="">全部分类</option>
                  <option v-for="c in parentCategories" :key="c.id" :value="c.id">{{ cateName(c.name) }}</option>
                </select>
              </div>
              <div class="filter-group sup-field">
                <label>价格范围</label>
                <div class="price-range sup-range">
                  <input id="minPrice" v-model="filter.min" class="sup-input" type="number" placeholder="最低价">
                  <span>至</span>
                  <input id="maxPrice" v-model="filter.max" class="sup-input" type="number" placeholder="最高价">
                </div>
              </div>
              <div class="filter-group sup-field">
                <label>供应商等级</label>
                <div class="checkbox-group sup-checks">
                  <label class="checkbox-item sup-check"><input v-model="filter.levels" type="checkbox" name="supplierLevel" value="vip"> 金牌</label>
                  <label class="checkbox-item sup-check"><input v-model="filter.levels" type="checkbox" name="supplierLevel" value="verified"> 认证</label>
                  <label class="checkbox-item sup-check"><input v-model="filter.levels" type="checkbox" name="supplierLevel" value="new"> 新入驻</label>
                </div>
              </div>
              <div class="filter-group sup-field">
                <label>发货地区</label>
                <select id="filterRegion" v-model="filter.region" class="sup-select">
                  <option value="">全部地区</option>
                  <option v-for="c in city" :key="c.name" :value="c.name">{{ c.name }}</option>
                </select>
              </div>
              <div class="filter-group sup-field">
                <label>库存状态</label>
                <div class="checkbox-group sup-checks">
                  <label class="checkbox-item sup-check"><input v-model="filter.stock" type="checkbox" name="stockStatus" value="in_stock"> 有现货</label>
                  <label class="checkbox-item sup-check"><input v-model="filter.stock" type="checkbox" name="stockStatus" value="shortage"> 货源紧张</label>
                </div>
              </div>
              <div class="filter-group sup-field">
                <label>交易方式</label>
                <div class="checkbox-group sup-checks">
                  <label class="checkbox-item sup-check"><input v-model="filter.trade" type="checkbox" name="tradeType" value="sample"> 样品支持</label>
                  <label class="checkbox-item sup-check"><input v-model="filter.trade" type="checkbox" name="tradeType" value="inspection"> 支持验货</label>
                </div>
              </div>
            </div>

            <div class="filter-actions sup-filter__acts">
              <button class="reset-btn sup-btn sup-btn--ghost" @click="resetFilter">重置筛选</button>
              <button class="apply-btn sup-btn sup-btn--primary" @click="applyFilter">应用筛选</button>
            </div>
          </div>
        </div>

        <div id="resultsInfo" class="search-results-info sup-results" style="display: none;">
          <div class="results-count">找到 <span id="resultsCount">0</span> 个相关产品</div>
        </div>
      </div>

      <div class="clear"></div>

      <!-- 采购需求分析工具 -->
      <div class="procurement-tool sup-block">
        <h4 class="sup-block__hd">
          <svg class="sup-block__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5.5M4 19h16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /><path d="M7.5 15.5l3.4-4 3 2.6 4.6-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
          采购需求分析工具
        </h4>
        <p class="sup-block__desc">快速分析您的采购需求，获取最优采购方案建议</p>
        <div class="tool-inputs sup-tools">
          <div class="sup-field">
            <label>采购预算（元）</label>
            <input id="budgetInput" class="search-input sup-input" type="number" placeholder="输入预算金额">
          </div>
          <div class="sup-field">
            <label>采购数量</label>
            <input id="quantityInput" class="search-input sup-input" type="number" placeholder="输入采购数量">
          </div>
          <div class="sup-field">
            <label>产品类别</label>
            <select id="productTypeInput" class="search-input sup-select">
              <option value="">选择产品类别</option>
              <option v-for="c in parentCategories" :key="c.id" :value="c.id">{{ cateName(c.name) }}</option>
            </select>
          </div>
        </div>
        <div class="sup-center">
          <button id="analyzeBtn" class="search-btn sup-btn sup-btn--primary sup-btn--lg">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
            开始分析
          </button>
        </div>
        <div id="analysisResult" class="tool-result sup-toolresult">
          <h5>分析结果</h5>
          <div id="analysisContent"></div>
        </div>
      </div>

      <!-- 批量议价功能 -->
      <div class="bulk-negotiation sup-block" style="display: none">
        <h4 class="sup-block__hd">
          <svg class="sup-block__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 6.5h15v9h-9l-4 3.2v-3.2h-2z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /><path d="M8.5 10.5h7" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
          批量议价
        </h4>
        <div class="negotiation-form sup-negotiate">
          <input id="targetPrice" class="search-input sup-input" type="number" placeholder="目标价格（元）">
          <input id="bulkQuantity" class="search-input sup-input" type="number" placeholder="采购数量">
          <select id="negotiationType" class="search-input sup-select">
            <option value="email">邮件议价</option>
            <option value="phone">电话沟通</option>
            <option value="online">在线洽谈</option>
          </select>
          <button id="startNegotiation" class="search-btn sup-btn sup-btn--primary">发起议价</button>
        </div>
      </div>
      <div class="clear"></div>

      <!-- 采购需求匹配度分析 -->
      <div id="matchAnalysis" class="match-analysis sup-block" style="display: none;">
        <h4 class="sup-block__hd">
          <svg class="sup-block__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5.5M4 19h16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /><path d="M7.5 15.5l3.4-4 3 2.6 4.6-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
          需求匹配分析
        </h4>
        <div class="match-score sup-match">
          <div class="score-circle sup-match__circle" data-score="85"><span class="score-value">85%</span></div>
          <div class="match-details sup-match__detail">
            <p class="sup-match__ttl">与您的采购需求匹配度较高</p>
            <ul class="sup-match__list">
              <li>✓ 价格符合预算</li>
              <li>✓ 供应商信誉良好</li>
              <li>✓ 交货期满足要求</li>
              <li>✓ 质量认证齐全</li>
            </ul>
          </div>
        </div>
      </div>

      <!-- 实时数据仪表板 -->
      <div class="data-dashboard sup-dash">
        <div class="dashboard-card sup-dash__card" data-metric="totalTransactions">
          <div class="dashboard-label">今日成交额</div>
          <div class="dashboard-value">¥ 2,450,000</div>
          <div class="dashboard-change positive">+12.5%</div>
        </div>
        <div class="dashboard-card sup-dash__card" data-metric="activeSuppliers">
          <div class="dashboard-label">活跃供应商</div>
          <div class="dashboard-value">1,248</div>
          <div class="dashboard-change positive">+3.2%</div>
        </div>
        <div class="dashboard-card sup-dash__card" data-metric="pendingQuotes">
          <div class="dashboard-label">待处理报价</div>
          <div class="dashboard-value">342</div>
          <div class="dashboard-change negative">-5.1%</div>
        </div>
        <div class="dashboard-card sup-dash__card" data-metric="avgResponseTime">
          <div class="dashboard-label">平均响应时间</div>
          <div class="dashboard-value">28<span class="sup-dash__unit">分钟</span></div>
          <div class="dashboard-change positive">-15%</div>
        </div>
      </div>

      <!-- 图表区域 -->
      <div class="chart-container sup-charts">
        <div class="chart-box sup-charts__box"><h2>2024年月度成交数据</h2><canvas id="monthlyChart"></canvas></div>
        <div class="chart-box sup-charts__box"><h2>近30天日度成交趋势</h2><canvas id="dailyChart"></canvas></div>
        <div class="chart-box2 sup-charts__box sup-charts__box--sm"><h2>产品类别成交占比</h2><canvas id="categoryChart"></canvas></div>
      </div>

      <div class="clear"></div>

      <!-- 供应商排行榜 / 品类热度榜 -->
      <div class="ranking-container sup-rank">
        <div class="supplier-ranking sup-rank__supplier">
          <h3 class="sup-block__hd sup-block__hd--sm">
            <svg class="sup-block__ico sup-block__ico--gold" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4h8v4.5a4 4 0 0 1-8 0z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /><path d="M8 5.5H5.5V7A2.5 2.5 0 0 0 8 9.5M16 5.5h2.5V7A2.5 2.5 0 0 1 16 9.5M10 12.5v3M14 12.5v3M8 18.5h8" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
            本月供应商排行榜
            <button id="refreshRanking" class="sup-refresh">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.5a8 8 0 1 0-2.6 6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /><path d="M20 6v5.5h-5.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
              刷新
            </button>
          </h3>
          <div class="progress-container sup-rank__meta">
            <div class="sup-rank__metain">
              <span>更新于：<span id="rankingUpdateTime">刚刚</span></span>
              <span>数据统计周期：本月</span>
            </div>
          </div>
          <table class="ranking-table sup-table">
            <thead>
              <tr><th width="60">排名</th><th>供应商</th><th width="120">成交额</th><th width="100">响应速度</th><th width="80">信誉</th></tr>
            </thead>
            <tbody id="rankingBody"></tbody>
          </table>
        </div>

        <div class="category-hot-rank sup-rank__hot">
          <h3 class="sup-block__hd sup-block__hd--sm">
            <svg class="sup-block__ico sup-block__ico--hot" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22c3.9 0 6.5-2.6 6.5-6.2 0-2.5-1.4-4.4-2.6-5.9-1.1-1.4-2.1-2.6-2.1-4.3 0-.9.3-1.7.8-2.4-3.1.7-5.6 3-5.6 6 0 1.2.3 2.1.8 2.9-1 .2-2-.5-2.6-1.4-.7 1.1-1.1 2.4-1.1 3.8C5.9 19.1 8.3 22 12 22Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
            热门供应品类
            <button id="refreshCategoryRank" class="sup-refresh">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.5a8 8 0 1 0-2.6 6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /><path d="M20 6v5.5h-5.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
              刷新
            </button>
          </h3>
          <div class="category-filter sup-rank__filter">
            <div class="sup-seg">
              <button class="filter-btn sup-seg__btn active" data-period="month">本月</button>
              <button class="filter-btn sup-seg__btn" data-period="quarter">本季</button>
              <button class="filter-btn sup-seg__btn" data-period="year">本年</button>
            </div>
          </div>
          <div id="categoryRankBody" class="hot-category-list sup-hotlist"></div>
        </div>
      </div>

      <!-- 供应商风险评估系统 -->
      <div class="risk-assessment sup-block" style="display: none">
        <h4 class="sup-block__hd">
          <svg class="sup-block__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v5.5c0 4.3-3 8-7 9.5-4-1.5-7-5.2-7-9.5V6z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /><path d="M12 9v4M12 16h.01" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
          供应商风险评估
        </h4>
        <div class="risk-indicators sup-risk">
          <div class="risk-item sup-risk__item" data-risk="delivery"><span>交货准时率</span><div class="risk-progress" data-value="92"></div></div>
          <div class="risk-item sup-risk__item" data-risk="quality"><span>质量合格率</span><div class="risk-progress" data-value="98"></div></div>
          <div class="risk-item sup-risk__item" data-risk="price"><span>价格稳定性</span><div class="risk-progress" data-value="85"></div></div>
          <div class="risk-item sup-risk__item" data-risk="response"><span>服务响应度</span><div class="risk-progress" data-value="88"></div></div>
        </div>
      </div>

      <div class="clear"></div>

      <!-- 价格趋势分析 -->
      <div class="price-trend sup-block" style="display: none">
        <h4 class="sup-block__hd">
          <svg class="sup-block__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5.5M4 19h16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /><path d="M7.5 15.5l3.4-4 3 2.6 4.6-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
          价格趋势分析
        </h4>
        <div class="trend-selector sup-field">
          <select id="trendPeriod" class="search-input sup-select">
            <option value="7d">近7天</option>
            <option value="30d">近30天</option>
            <option value="90d">近90天</option>
            <option value="180d">近180天</option>
          </select>
        </div>
        <canvas id="priceTrendChart" class="sup-trendcanvas"></canvas>
        <div id="trendInsights" class="trend-insights sup-insights"><p>分析中...</p></div>
      </div>

      <!-- 样品申请管理 -->
      <div class="sample-management sup-block" style="display: none">
        <h4 class="sup-block__hd">
          <svg class="sup-block__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3.5h8v4l3.5 8.2A3 3 0 0 1 16.8 20H7.2a3 3 0 0 1-2.7-4.3L8 7.5z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /><path d="M7 12h10" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
          样品中心
        </h4>
        <div class="sample-actions sup-samples">
          <button class="sample-btn sup-btn" data-action="apply" id="applySampleBtn">申请样品</button>
          <button class="sample-btn sup-btn" data-action="track" id="trackSampleBtn">跟踪样品</button>
          <button class="sample-btn sup-btn" data-action="history" id="sampleHistoryBtn">历史记录</button>
          <button class="sample-btn sup-btn" data-action="guide" id="sampleGuideBtn">申请指南</button>
        </div>
      </div>

      <!-- 采购交流社区 -->
      <div class="procurement-community sup-block">
        <h4 class="sup-block__hd">
          <svg class="sup-block__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 15.5a2 2 0 0 1-2 2H8l-4 3V5.5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /><path d="M8.5 9h7M8.5 12.5h4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
          采购交流圈
        </h4>
        <div class="community-posts sup-posts">
          <div class="post sup-post">
            <div class="post-header sup-post__hd"><span class="user sup-post__user">张先生（电子制造）</span><span class="time sup-post__time">2小时前</span></div>
            <div class="post-content sup-post__body">
              <p>急需100K的STM32F103C8T6，交期要求2周内，有稳定资源的供应商请联系！</p>
              <div class="tabbox sup-post__tags"><span>集成电路</span><span>紧急采购</span></div>
            </div>
          </div>
          <div class="post sup-post">
            <div class="post-header sup-post__hd"><span class="user sup-post__user">李女士（设备厂商）</span><span class="time sup-post__time">5小时前</span></div>
            <div class="post-content sup-post__body">
              <p>寻找高质量的USB Type-C连接器供应商，要求通过USB-IF认证，月需求50K</p>
              <div class="tabbox sup-post__tags"><span>连接器</span><span>认证要求</span></div>
            </div>
          </div>
        </div>
        <div class="sup-center">
          <button id="postNewQuestion" class="search-btn sup-btn sup-btn--primary">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5.5v13M5.5 12h13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
            发布新问题
          </button>
        </div>
      </div>
      <div class="clear"></div>

      <!-- 协作看板 -->
      <div class="collaboration-board sup-block" style="display: none">
        <h4 class="sup-block__hd">
          <svg class="sup-block__ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.7" /><path d="M9.5 4.5v15M3.5 10h17" fill="none" stroke="currentColor" stroke-width="1.7" /></svg>
          协作看板
        </h4>
        <div class="board-columns sup-board">
          <div class="column sup-board__col">
            <h5>待报价 (2)</h5>
            <div class="card sup-board__card" draggable="true" data-id="rfq-001"><div class="sup-board__ttl">RFQ-001</div><div class="sup-board__sub">电容器 100μF</div></div>
            <div class="card sup-board__card" draggable="true" data-id="rfq-002"><div class="sup-board__ttl">RFQ-002</div><div class="sup-board__sub">电阻器 10KΩ</div></div>
          </div>
          <div class="column sup-board__col">
            <h5>报价中 (1)</h5>
            <div class="card sup-board__card" draggable="true" data-id="rfq-003"><div class="sup-board__ttl">RFQ-003</div><div class="sup-board__sub">传感器模块</div></div>
          </div>
          <div class="column sup-board__col">
            <h5>已成交 (1)</h5>
            <div class="card sup-board__card" draggable="true" data-id="rfq-004"><div class="sup-board__ttl">RFQ-004</div><div class="sup-board__sub">PCB板 1000片</div></div>
          </div>
        </div>
      </div>

      <!-- 供应分类 -->
      <div class="supply-demand-container sup-cates">
        <div class="supply-section sup-cates__sec">
          <div class="section-header sup-cates__hd">
            <h2><span class="icon-supply sup-cates__ico"></span>供应分类</h2>
            <p>实时价格 · 趋势洞察 · 优质货源</p>
          </div>
          <div class="category-grid sup-cates__grid">
            <div class="main-category-card sup-cates__card">
              <div class="category-header sup-cates__cardhd">
                <span class="hot sup-cates__hot">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22c3.9 0 6.5-2.6 6.5-6.2 0-2.5-1.4-4.4-2.6-5.9-1.1-1.4-2.1-2.6-2.1-4.3 0-.9.3-1.7.8-2.4-3.1.7-5.6 3-5.6 6 0 1.2.3 2.1.8 2.9-1 .2-2-.5-2.6-1.4-.7 1.1-1.1 2.4-1.1 3.8C5.9 19.1 8.3 22 12 22Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
                </span>
                <div class="category-info sup-cates__info">
                  <NuxtLink to="/supply"><h3>热门分类</h3></NuxtLink>
                  <span class="badge sup-badge">实时</span>
                </div>
              </div>
              <div class="subcategories sup-cates__subs">
                <NuxtLink v-for="s in scate" :key="s.id" :to="`/supply?cid=${s.id}`" :title="s.name" class="subcategory-item sup-cates__sub">
                  <span>{{ s.name }}</span>
                  <span class="arrow-right sup-cates__arrow"></span>
                </NuxtLink>
              </div>
            </div>
          </div>
        </div>

        <div class="demand-section sup-cates__sec">
          <div class="section-header sup-cates__hd">
            <h2><span class="icon-demand sup-cates__ico"></span>求购分类</h2>
            <p>快速匹配 · 精准对接 · 海量买家</p>
          </div>
          <div class="category-grid sup-cates__grid">
            <div class="main-category-card sup-cates__card">
              <div class="category-header sup-cates__cardhd">
                <span class="hot sup-cates__hot">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22c3.9 0 6.5-2.6 6.5-6.2 0-2.5-1.4-4.4-2.6-5.9-1.1-1.4-2.1-2.6-2.1-4.3 0-.9.3-1.7.8-2.4-3.1.7-5.6 3-5.6 6 0 1.2.3 2.1.8 2.9-1 .2-2-.5-2.6-1.4-.7 1.1-1.1 2.4-1.1 3.8C5.9 19.1 8.3 22 12 22Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
                </span>
                <div class="category-info sup-cates__info">
                  <NuxtLink to="/purchase"><h3>热门分类</h3></NuxtLink>
                  <span class="badge sup-badge">实时</span>
                </div>
              </div>
              <div class="subcategories sup-cates__subs">
                <NuxtLink v-for="s in pcate" :key="s.id" :to="`/purchase?cid=${s.id}`" :title="s.name" class="subcategory-item sup-cates__sub">
                  <span>{{ s.name }}</span>
                  <span class="arrow-right sup-cates__arrow"></span>
                </NuxtLink>
              </div>
            </div>
          </div>
        </div>

        <div class="ad-banner sup-ad2" style="display: none">
          <a v-if="gg2" :href="gg2.target_url || 'javascript:;'" target="_blank" :title="gg2.name">
            <img :src="gg2.pic_url" :alt="gg2.name">
          </a>
        </div>
      </div>

      <!-- 个性化推荐增强 -->
      <div class="personalized-recommendations sup-block">
        <h4 class="sup-block__hd">
          <svg class="sup-block__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4.5l2.4 5 5.6.7-4.1 3.9 1 5.4-4.9-2.7-4.9 2.7 1-5.4L4 10.2l5.6-.7z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
          为您推荐
        </h4>
        <div class="recommendation-tabs sup-seg sup-seg--wrap">
          <button class="tab-btn sup-seg__btn active" data-type="browsing">浏览历史</button>
          <button class="tab-btn sup-seg__btn" data-type="purchase">采购偏好</button>
          <button class="tab-btn sup-seg__btn" data-type="similar">相似用户</button>
          <button class="tab-btn sup-seg__btn" data-type="hot">热门趋势</button>
        </div>
        <div id="personalizedRecommendations"></div>
      </div>
    </div>

    <div class="clear"></div>

    <!-- 批量采购计算器 -->
    <div id="batchCalculator" class="batch-calculator sup-calc">
      <div id="toggleCalculatorBtn" class="calculator-toggle sup-calc__toggle">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6.5h16M7 12h10M10 17.5h4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
        计算器
      </div>
      <h4 class="sup-calc__hd">批量采购计算器</h4>
      <div class="sup-field sup-calc__field">
        <label>单价（元）</label>
        <input id="unitPrice" class="search-input sup-input" type="number" placeholder="输入单价" value="0.85">
      </div>
      <div class="sup-field sup-calc__field">
        <label>采购数量</label>
        <input id="purchaseQuantity" class="search-input sup-input" type="number" placeholder="输入数量" value="1000">
      </div>
      <div class="sup-field sup-calc__field">
        <label>折扣 (%)</label>
        <input id="discountRate" class="search-input sup-input" type="number" placeholder="输入折扣" value="0" min="0" max="100">
      </div>
      <div class="sup-field sup-calc__field">
        <label>运费（元）</label>
        <input id="shippingCost" class="search-input sup-input" type="number" placeholder="输入运费" value="0">
      </div>
      <button id="calculateBtn" class="search-btn sup-btn sup-btn--primary sup-btn--block">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3.5" width="14" height="17" rx="2" fill="none" stroke="currentColor" stroke-width="1.7" /><path d="M8.5 7.5h7M8.5 12h1.5M12 12h1.5M15.5 12H17M8.5 15.5h1.5M12 15.5h1.5M15.5 15.5H17" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
        计算总价
      </button>
    </div>

    <!-- 消息通知按钮 -->
    <div class="notification-floating sup-note">
      <div class="notification-btn sup-note__btn" @click="noticePanel = !noticePanel">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5a5.6 5.6 0 0 0-5.6 5.6v3.3L5 16.5h14l-1.4-4.1V9.1A5.6 5.6 0 0 0 12 3.5Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /><path d="M9.8 19.2a2.4 2.4 0 0 0 4.4 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
        <div class="notification-badge sup-note__badge">3</div>
      </div>
    </div>

    <div id="notificationPanel" class="notification-panel sup-notepanel" :style="{ display: noticePanel ? 'block' : 'none' }">
      <div class="notification-header sup-notepanel__hd">
        <div class="sup-notepanel__ttl">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5a5.6 5.6 0 0 0-5.6 5.6v3.3L5 16.5h14l-1.4-4.1V9.1A5.6 5.6 0 0 0 12 3.5Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /><path d="M9.8 19.2a2.4 2.4 0 0 0 4.4 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
          <span>消息通知</span>
        </div>
        <button class="notification-btn1 sup-notepanel__close" @click="noticePanel = false">&times;</button>
      </div>
      <div class="notification-list sup-notepanel__list"></div>
    </div>

    <!-- 发布需求弹窗 -->
    <div id="modal" class="modal-overlay sup-modal" :style="{ display: showPublish ? 'block' : 'none' }">
      <div class="modal-content sup-modal__box">
        <span class="modal-close sup-modal__close" @click="showPublish = false">×</span>
        <dl v-if="!loggedIn" class="llj sup-tip">
          <span class="note"> 您还未登录，为了方便您查看管理采购信息，请点击 <NuxtLink to="/login">登录</NuxtLink> / <NuxtLink to="/register">注册</NuxtLink> </span>
        </dl>
        <h3 class="sup-modal__ttl">发布需求信息</h3>
        <form id="demandForm" class="sup-form" autocomplete="off" @submit.prevent="submitPublish">
          <dl class="llj sup-form__row">
            <label class="lbl">需求标题</label>
            <input v-model.trim="form.title" class="llinp sup-input" type="text" name="title" required>
          </dl>
          <dl class="llj sup-form__row">
            <label class="lbl">需求内容</label>
            <textarea v-model.trim="form.details" class="loi sup-textarea" name="details" required></textarea>
          </dl>
          <dl class="llj sup-form__row">
            <label class="lbl">需求分类</label>
            <select v-model="form.parent_id" class="sle2 sup-select" name="parent_id" required @change="loadSubCates">
              <option value="">请选择一级分类...</option>
              <option v-for="c in parentCategories" :key="c.id" :value="c.id">{{ cateName(c.name) }}</option>
            </select>
          </dl>
          <dl class="llj sup-form__row">
            <label class="lbl">二级分类</label>
            <select v-model="form.category_id" class="sle2 sup-select" name="category_id" :disabled="!subCates.length">
              <option value="">请先选择一级分类</option>
              <option v-for="c in subCates" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
          </dl>
          <dl class="llj sup-form__row">
            <label class="lbl">手机号<span class="sup-form__req">（保密）</span></label>
            <input v-model.trim="form.mobile" class="llinp sup-input" type="text" name="mobile" maxlength="11" placeholder="对外保密" required>
          </dl>
          <dl class="llj sup-form__row">
            <button type="submit" class="sub1 sup-btn sup-btn--primary sup-btn--block">提交审核</button>
          </dl>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
usePageCss('supply')
const router = useRouter()
const { loggedIn } = useAuth()

const img = (n: string) => `/statics/home/default/image/${n}`
const bannerFail = ref(false)

const list = ref<any[]>([])
const plist = ref<any[]>([])
const parentCategories = ref<any[]>([])
// 分类名改写统一走公共 composable：普通用户隐藏字母前缀，员工侧看原名
const cateName = useCateName()
const scate = ref<any[]>([])
const pcate = ref<any[]>([])
const city = ref<any[]>([])
const gg1 = ref<any>(null)
const gg2 = ref<any>(null)

const noticeOpen = ref(true)
const noticePanel = ref(false)
const filterOpen = ref(false)
const keyword = ref('')
const filter = reactive<{ category: any; min: any; max: any; region: any; levels: string[]; stock: string[]; trade: string[] }>({
  category: '', min: '', max: '', region: '', levels: [], stock: [], trade: []
})

async function load() {
  try {
    const d = await apiGet<any>('/api/webSupply/index', { limit: 20 })
    list.value = d.list?.data || []
    plist.value = d.plist || []
    parentCategories.value = d.parentCategories || []
    scate.value = d.scate || []
    pcate.value = d.pcate || []
    city.value = d.city || []
    gg1.value = d.gg1 || null
    gg2.value = d.gg2 || null
  } catch {
    list.value = []
  }
}

function goSearch() {
  router.push({ path: '/search', query: keyword.value ? { keyword: keyword.value } : {} })
}
function applyFilter() {
  const q: Record<string, any> = {}
  if (keyword.value) q.keyword = keyword.value
  if (filter.category) q.cid = filter.category
  if (filter.min) q.minprice = filter.min
  if (filter.max) q.maxprice = filter.max
  router.push({ path: '/search', query: q })
}
function resetFilter() {
  filter.category = ''
  filter.min = ''
  filter.max = ''
  filter.region = ''
  filter.levels = []
  filter.stock = []
  filter.trade = []
}

const showPublish = ref(false)
const subCates = ref<any[]>([])
const form = reactive({ title: '', details: '', parent_id: '', category_id: '', mobile: '' })

async function loadSubCates() {
  form.category_id = ''
  subCates.value = []
  if (!form.parent_id) return
  try {
    const d = await apiGet<any>('/api/webSupply/getSubCategories', { parent_id: form.parent_id })
    subCates.value = Array.isArray(d) ? d : d?.list || []
  } catch {
    subCates.value = []
  }
}

async function submitPublish() {
  try {
    const r: any = await apiPost('/api/webPurchase/fasesave', {
      title: form.title,
      details: form.details,
      parent_id: form.parent_id,
      category_id: form.category_id || form.parent_id,
      mobile: form.mobile
    })
    if (import.meta.client) alert(r?.msg || '需求提交成功，等待审核')
    showPublish.value = false
    form.title = ''
    form.details = ''
    form.parent_id = ''
    form.category_id = ''
    form.mobile = ''
    subCates.value = []
  } catch (e: any) {
    if (import.meta.client) alert(e?.message || '提交失败')
  }
}

useHead({ title: '供应商品 - 电子元器件B2B平台' })
await load()
</script>

<style scoped>
/* =========================================================
   供应&求购：仅视觉重做（结构/数据/交互保持不变），
   全部改用全局设计令牌，与全站白卡 + 令牌体系对齐。
   ========================================================= */
.sup-page {
  padding-bottom: 40px;
  background: var(--c-bg);
}

/* ---------- 通用件 ---------- */
.sup-page .sup-center {
  margin-top: 16px;
  text-align: center;
}
.sup-page .sup-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  height: 38px;
  padding: 0 20px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-muted);
  font-family: inherit;
  font-size: 14px;
  font-weight: 500;
  line-height: 1;
  cursor: pointer;
  transition: var(--ease);
}
.sup-page .sup-btn svg {
  width: 15px;
  height: 15px;
  flex: 0 0 auto;
}
.sup-page .sup-btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.sup-page .sup-btn--primary {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
  font-weight: 600;
}
.sup-page .sup-btn--primary:hover {
  border-color: var(--c-accent-dark);
  background: var(--c-accent-dark);
  color: #fff;
}
.sup-page .sup-btn--ghost {
  background: var(--c-bg);
}
.sup-page .sup-btn--lg {
  height: 42px;
  padding: 0 34px;
  font-size: 14.5px;
}
.sup-page .sup-btn--block {
  width: 100%;
}

.sup-page .sup-input,
.sup-page .sup-select,
.sup-page .sup-textarea {
  width: 100%;
  height: 40px;
  padding: 0 14px;
  border: 1.5px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-ink);
  font-family: inherit;
  font-size: 14px;
  outline: none;
  transition: var(--ease);
}
.sup-page .sup-textarea {
  height: auto;
  min-height: 110px;
  padding: 10px 14px;
  line-height: 1.7;
  resize: vertical;
}
.sup-page .sup-input:hover,
.sup-page .sup-select:hover,
.sup-page .sup-textarea:hover {
  border-color: #bcd6f0;
}
.sup-page .sup-input:focus,
.sup-page .sup-select:focus,
.sup-page .sup-textarea:focus {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 4px rgba(10, 111, 214, 0.1);
}
.sup-page .sup-input::placeholder,
.sup-page .sup-textarea::placeholder {
  color: #a7b4c4;
}
.sup-page .sup-input--xl {
  height: 46px;
  font-size: 15px;
}

.sup-page .sup-field label {
  display: block;
  margin-bottom: 7px;
  color: var(--c-muted);
  font-size: 13px;
  font-weight: 500;
}

/* 统一卡片块 */
.sup-page .sup-block {
  margin-bottom: 16px;
  padding: 22px 24px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sup-page .sup-block__hd {
  display: flex;
  align-items: center;
  gap: 9px;
  margin: 0 0 16px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--c-line-2);
  color: var(--c-ink);
  font-size: 16.5px;
  font-weight: 700;
}
.sup-page .sup-block__hd--sm {
  font-size: 15.5px;
  margin-bottom: 12px;
}
.sup-page .sup-block__ico {
  width: 18px;
  height: 18px;
  flex: 0 0 auto;
  color: var(--c-accent);
}
.sup-page .sup-block__ico--gold {
  color: #d9a406;
}
.sup-page .sup-block__ico--hot {
  color: var(--c-hot);
}
.sup-page .sup-block__desc {
  margin: -6px 0 16px;
  color: var(--c-label);
  font-size: 13.5px;
}
.sup-page .sup-refresh {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  height: 28px;
  margin-left: auto;
  padding: 0 12px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-card);
  color: var(--c-label);
  font-family: inherit;
  font-size: 12.5px;
  cursor: pointer;
  transition: var(--ease);
}
.sup-page .sup-refresh svg {
  width: 13px;
  height: 13px;
}
.sup-page .sup-refresh:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}

/* 分段控件 */
.sup-page .sup-seg {
  display: inline-flex;
  gap: 4px;
  padding: 3px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.sup-page .sup-seg--wrap {
  flex-wrap: wrap;
}
.sup-page .sup-seg__btn {
  height: 30px;
  padding: 0 16px;
  border: 0;
  border-radius: var(--r-xs);
  background: transparent;
  color: var(--c-muted);
  font-family: inherit;
  font-size: 13px;
  cursor: pointer;
  transition: var(--ease);
}
.sup-page .sup-seg__btn:hover {
  color: var(--c-accent);
}
.sup-page .sup-seg__btn.active {
  background: var(--c-card);
  color: var(--c-accent);
  font-weight: 600;
  box-shadow: var(--sh-soft);
}

/* ---------- 公告条 ---------- */
.sup-page .sup-notice {
  padding: 0;
  border-bottom: 1px solid var(--c-warn-soft);
  background: var(--c-warn-soft);
}
.sup-page .sup-notice__in {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  height: 40px;
}
.sup-page .sup-notice__txt {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  overflow: hidden;
  color: var(--c-warn);
  font-size: 13.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.sup-page .sup-notice__ico {
  width: 16px;
  height: 16px;
  flex: 0 0 auto;
}
.sup-page .sup-notice__close {
  flex: 0 0 auto;
  border: 0;
  background: none;
  color: var(--c-warn);
  font-size: 18.5px;
  line-height: 1;
  cursor: pointer;
  opacity: 0.7;
  transition: var(--ease);
}
.sup-page .sup-notice__close:hover {
  opacity: 1;
}

/* ---------- 对比栏 ---------- */
.sup-page .sup-compare {
  border-top: 1px solid var(--c-line);
  background: var(--c-card);
  box-shadow: 0 -8px 28px rgba(11, 31, 51, 0.1);
}
.sup-page .sup-compare__in {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  max-width: 1200px;
  margin: 0 auto;
  padding: 14px 20px;
}
.sup-page .sup-compare__txt {
  color: var(--c-muted);
  font-size: 14px;
}
.sup-page .sup-compare__txt .num {
  color: var(--c-accent);
  font-weight: 700;
}
.sup-page .sup-compare__total {
  margin-left: 16px;
  color: var(--c-price);
}
.sup-page .sup-compare__acts {
  display: flex;
  gap: 10px;
}

/* ---------- 顶部 Hero ---------- */
.sup-page .sup-hero {
  margin-bottom: 16px;
  background: transparent;
}
.sup-page .sup-hero__in {
  height: auto;
  margin: 16px auto 0;
}
.sup-page .sup-hero__banner {
  float: left;
  width: calc(100% - 325px);
  height: auto;
}
.sup-page .sup-banner {
  position: relative;
  width: 100%;
  height: 340px;
  margin: 0;
  overflow: hidden;
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sup-page .sup-banner__slide {
  display: block;
}
.sup-page .sup-banner__link {
  position: relative;
  display: block;
  width: 100%;
  height: 100%;
  background: linear-gradient(120deg, var(--c-accent-soft), var(--c-blue-soft));
}
.sup-page .sup-banner__link img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
/* 旧主题给该图写死了 865×348，需更高优先级压掉 */
.sup-page .sup-banner .sup-banner__link img {
  width: 100%;
  height: 100%;
}
.sup-page .sup-banner__ph {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  color: var(--c-accent);
  font-size: 16.5px;
  font-weight: 700;
  letter-spacing: 0.06em;
}
.sup-page .sup-banner__ph svg {
  width: 46px;
  height: 46px;
}
.sup-page .sup-banner__dots {
  position: absolute;
  left: 50%;
  bottom: 14px;
  display: flex;
  gap: 7px;
  margin: 0;
  padding: 0;
  transform: translateX(-50%);
  list-style: none;
}
.sup-page .sup-banner__dots span {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.6);
  cursor: pointer;
}
.sup-page .sup-banner__dots span.on {
  width: 20px;
  border-radius: var(--r-pill);
  background: #fff;
}

.sup-page .sup-hero__side {
  float: right;
  width: 305px;
  padding: 0;
}
.sup-page .sup-cta {
  position: relative;
  height: auto;
  padding: 16px 20px;
  margin-bottom: 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sup-page .sup-cta span {
  display: block;
  height: auto;
  padding: 0;
  margin-bottom: 10px;
  color: var(--c-ink);
  font-size: 15.5px;
  font-weight: 700;
  text-align: left;
}
.sup-page .sup-cta a {
  display: block;
  width: auto;
  height: 36px;
  margin: 0;
  border-radius: var(--r-sm);
  color: #fff;
  font-size: 14px;
  font-weight: 600;
  line-height: 36px;
  text-align: center;
  transition: var(--ease);
}
.sup-page .sup-cta--buy a {
  background: var(--c-accent);
}
.sup-page .sup-cta--buy a:hover {
  background: var(--c-accent-dark);
}
.sup-page .sup-cta--sell a {
  background: var(--c-green);
}
.sup-page .sup-cta--sell a:hover {
  background: #0b6c3c;
}
.sup-page .sup-cta--flow {
  padding-bottom: 14px;
}
.sup-page .sup-cta--flow span {
  margin-bottom: 12px;
}
.sup-page .sup-cta--flow em {
  display: flex;
  align-items: center;
  gap: 8px;
  height: auto;
  margin-top: 8px;
  color: var(--c-muted);
  font-size: 13px;
  font-style: normal;
}
.sup-page .sup-cta--flow em i {
  float: none;
  font-style: normal;
}
.sup-page .sup-cta--flow em i.ouy_pdo1 {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 18px;
  height: 18px;
  margin-right: 0;
  border-radius: 50%;
  background: var(--c-accent);
  color: #fff;
  font-size: 11.5px;
  font-weight: 700;
  line-height: 18px;
}

/* ---------- 最新采购 / 最新供应 ---------- */
.sup-page .sup-today {
  margin-bottom: 16px;
  background: transparent;
}
.sup-page .sup-today__in {
  width: auto;
}
.sup-page .sup-cols {
  display: flex;
  gap: 16px;
  height: auto;
}
.sup-page .sup-cols__col {
  float: none;
  width: calc(50% - 8px);
  min-width: 0;
}
.sup-page .sup-cols__hd {
  display: flex;
  align-items: center;
  gap: 10px;
  height: auto;
  padding: 0 0 14px;
  margin-bottom: 0;
  border-bottom: 1px solid var(--c-line-2);
  background: transparent;
}
.sup-page .sup-cols__hd > span {
  float: none;
  padding: 0;
  background: none;
  color: var(--c-ink);
  font-size: 15.5px;
  font-style: normal;
  font-weight: 700;
}
.sup-page .sup-cols__hd > span::before {
  content: '';
  display: inline-block;
  width: 3px;
  height: 15px;
  margin-right: 8px;
  border-radius: 2px;
  background: var(--c-accent);
  vertical-align: -2px;
}
.sup-page .sup-cols__hd .sup-more {
  float: none;
  margin-left: auto;
  color: var(--c-accent);
  font-size: 13px;
  font-weight: 400;
  text-decoration: none;
}
.sup-page .sup-cols__hd .sup-more:hover {
  color: var(--c-accent-dark);
  font-weight: 400;
}
.sup-page .sup-cols__body {
  height: 300px;
  padding: 6px 0 0;
  background: transparent;
  overflow: hidden;
}
.sup-page .sup-list {
  margin: 0;
  overflow: visible;
}
.sup-page .sup-list__row {
  height: auto;
  padding: 9px 0;
  border-bottom: 1px dashed var(--c-line-2);
  transition: var(--ease);
}
.sup-page .sup-list__row:last-child {
  border-bottom: 0;
}
.sup-page .sup-list__row:hover {
  background: var(--c-bg);
}
.sup-page .sup-list__ttl,
.sup-page .sup-list__ttl a {
  display: block;
  width: auto;
  height: 22px;
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 14px;
  line-height: 22px;
  white-space: nowrap;
  text-overflow: ellipsis;
  text-decoration: none;
}
.sup-page .sup-list__row:hover .sup-list__ttl a {
  color: var(--c-accent);
}
.sup-page .sup-list__tag {
  display: block;
  width: auto;
  height: 22px;
  margin: 0;
  color: var(--c-label);
  font-size: 12.5px;
  line-height: 22px;
  text-align: right;
  white-space: nowrap;
}
.sup-page .sup-list__tag i {
  color: var(--c-warn);
  font-style: normal;
}
.sup-page .sup-list__date,
.sup-page .sup-list__price {
  display: block;
  width: auto;
  height: 22px;
  margin: 0;
  color: var(--c-label);
  font-size: 12.5px;
  line-height: 22px;
  white-space: nowrap;
}
.sup-page .sup-list__price {
  color: var(--c-price);
  font-size: 13.5px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
.sup-page .sup-list__go {
  display: block;
  width: 76px;
  height: 26px;
  margin: 0 auto;
  border: 1px solid var(--c-accent);
  border-radius: var(--r-pill);
  background: var(--c-card);
  color: var(--c-accent);
  font-size: 12.5px;
  line-height: 24px;
  text-align: center;
  text-decoration: none;
  transition: var(--ease);
}
.sup-page .sup-list__row:hover .sup-list__go {
  background: var(--c-accent);
  color: #fff;
}
.sup-page .sup-ad {
  display: block;
  margin: 16px 0 0;
}
.sup-page .sup-ad img {
  display: block;
  width: 100%;
  margin: 0 auto 0;
  border-radius: var(--r-md);
}

/* ---------- 搜索 ---------- */
.sup-page .sup-search {
  margin: 0 0 16px;
  padding: 22px 24px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sup-page .sup-search__box {
  display: flex;
  gap: 10px;
}
.sup-page .sup-search__box .sup-btn--primary {
  height: 46px;
  padding: 0 32px;
  font-size: 15px;
}
.sup-page .sup-quick {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 14px;
}
.sup-page .sup-quick__tag {
  padding: 4px 14px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 13px;
  cursor: pointer;
  transition: var(--ease);
}
.sup-page .sup-quick__tag:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}

.sup-page .sup-filter {
  display: block;
  margin-top: 16px;
  padding: 0;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-bg);
}
.sup-page .sup-filter__toggle {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 13px 18px;
  color: var(--c-muted);
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  user-select: none;
}
.sup-page .sup-filter__ico {
  width: 16px;
  height: 16px;
  color: var(--c-accent);
}
.sup-page .sup-filter__arrow {
  width: 13px;
  height: 13px;
  margin-left: auto;
  color: var(--c-label);
  transition: transform 0.22s ease;
}
.sup-page .sup-filter__arrow.is-open {
  transform: rotate(180deg);
}
.sup-page .sup-filter__body {
  display: block;
  margin: 0;
  padding: 18px;
  border-top: 1px solid var(--c-line);
  background: var(--c-card);
  border-radius: 0 0 var(--r-md) var(--r-md);
}
.sup-page .sup-filter__grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 16px 20px;
}
.sup-page .sup-filter__acts {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid var(--c-line-2);
}
.sup-page .sup-range {
  display: flex;
  align-items: center;
  gap: 8px;
}
.sup-page .sup-range span {
  flex: 0 0 auto;
  color: var(--c-label);
  font-size: 13px;
}
.sup-page .sup-checks {
  display: flex;
  gap: 18px;
  flex-wrap: wrap;
}
.sup-page .sup-check {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--c-muted);
  font-size: 13.5px;
  cursor: pointer;
}
.sup-page .sup-check input {
  width: 15px;
  height: 15px;
  accent-color: var(--c-accent);
}
.sup-page .sup-results {
  margin-top: 14px;
  padding: 10px 14px;
  border-radius: var(--r-sm);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: 13.5px;
}

/* ---------- 工具类块（分析/议价/匹配） ---------- */
.sup-page .sup-tools {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 16px;
  margin: 0 0 4px;
}
.sup-page .sup-toolresult {
  margin-top: 16px;
  padding: 16px;
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.sup-page .sup-toolresult h5 {
  margin: 0 0 10px;
  color: var(--c-ink);
  font-size: 14.5px;
}
.sup-page .sup-negotiate {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 12px;
  align-items: center;
}
.sup-page .sup-match {
  display: flex;
  align-items: center;
  gap: 28px;
  flex-wrap: wrap;
}
.sup-page .sup-match__circle {
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 110px;
  height: 110px;
  border-radius: 50%;
  background: conic-gradient(var(--c-green) 0 85%, var(--c-line-2) 85% 100%);
  position: relative;
}
.sup-page .sup-match__circle::after {
  content: '';
  position: absolute;
  inset: 9px;
  border-radius: 50%;
  background: var(--c-card);
}
.sup-page .sup-match__circle .score-value {
  position: relative;
  z-index: 1;
  color: var(--c-green);
  font-family: var(--font-mono);
  font-size: 22.5px;
  font-weight: 700;
}
.sup-page .sup-match__ttl {
  margin: 0 0 12px;
  color: var(--c-ink);
  font-size: 15px;
  font-weight: 600;
}
.sup-page .sup-match__list {
  margin: 0;
  padding: 0;
  list-style: none;
}
.sup-page .sup-match__list li {
  margin-bottom: 7px;
  color: var(--c-green);
  font-size: 14px;
}
.sup-page .sup-match__list li::before {
  content: none;
}

/* ---------- 数据仪表板 ---------- */
.sup-page .sup-dash {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 16px;
  margin: 0 0 16px;
}
.sup-page .sup-dash__card {
  position: relative;
  overflow: hidden;
  padding: 20px 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
  color: var(--c-ink);
  cursor: default;
  transition: var(--ease);
}
.sup-page .sup-dash__card::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 3px;
  height: auto;
  transform: none;
  animation: none;
  background: var(--c-accent);
}
.sup-page .sup-dash__card:hover {
  transform: translateY(-2px);
  box-shadow: var(--sh-soft-hover);
}
.sup-page .sup-dash__card .dashboard-label {
  color: var(--c-label);
  font-size: 13px;
  opacity: 1;
}
.sup-page .sup-dash__card .dashboard-value {
  margin: 8px 0 0;
  color: var(--c-ink);
  font-family: var(--font-mono);
  font-size: 26.5px;
  font-weight: 700;
  letter-spacing: -0.01em;
}
.sup-page .sup-dash__unit {
  margin-left: 3px;
  color: var(--c-label);
  font-size: 13.5px;
  font-family: inherit;
}
.sup-page .sup-dash__card .dashboard-change {
  position: absolute;
  top: 18px;
  right: 18px;
  padding: 2px 9px;
  border-radius: var(--r-pill);
  font-size: 12px;
  font-weight: 600;
}
.sup-page .sup-dash__card .dashboard-change.positive {
  background: var(--c-green-soft);
  color: var(--c-green);
}
.sup-page .sup-dash__card .dashboard-change.negative {
  background: var(--c-hot-soft);
  color: var(--c-hot);
}

/* ---------- 图表 ---------- */
.sup-page .sup-charts {
  display: flex;
  gap: 16px;
  float: none;
  width: auto;
  margin-bottom: 16px;
  padding: 0;
  background: transparent;
}
.sup-page .sup-charts__box {
  float: none;
  flex: 1 1 0;
  width: auto;
  min-width: 0;
  margin: 0;
  padding: 20px 22px 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sup-page .sup-charts__box--sm {
  flex: 0 0 280px;
}
.sup-page .sup-charts__box h2 {
  margin: 0 0 14px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--c-line-2);
  color: var(--c-ink);
  font-size: 15px;
  font-weight: 700;
}
.sup-page .sup-charts__box canvas {
  display: block;
  width: 100% !important;
  height: 190px !important;
  border-radius: var(--r-sm);
  background: var(--c-bg);
}

/* ---------- 排行榜 ---------- */
.sup-page .sup-rank {
  display: flex;
  gap: 16px;
  margin: 0 0 16px;
}
.sup-page .sup-rank__supplier,
.sup-page .sup-rank__hot {
  padding: 22px 24px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sup-page .sup-rank__supplier {
  flex: 2 1 0;
  min-width: 0;
}
.sup-page .sup-rank__hot {
  flex: 1 1 0;
  min-width: 300px;
}
.sup-page .sup-rank__meta {
  margin-bottom: 4px;
}
.sup-page .sup-rank__metain {
  display: flex;
  justify-content: space-between;
  color: var(--c-label);
  font-size: 12.5px;
}
.sup-page .sup-rank__filter {
  margin-bottom: 14px;
}
.sup-page .sup-hotlist {
  max-height: 420px;
  overflow-y: auto;
}
.sup-page .sup-table {
  width: 100%;
  margin-top: 12px;
  border-collapse: collapse;
}
.sup-page .sup-table th {
  padding: 11px 12px;
  border-bottom: 1px solid var(--c-line);
  background: var(--c-bg);
  color: var(--c-muted);
  font-size: 13px;
  font-weight: 600;
  text-align: left;
}
.sup-page .sup-table th:first-child {
  border-radius: var(--r-xs) 0 0 var(--r-xs);
}
.sup-page .sup-table th:last-child {
  border-radius: 0 var(--r-xs) var(--r-xs) 0;
}
.sup-page .sup-table td {
  padding: 12px;
  border-bottom: 1px solid var(--c-line-2);
  color: var(--c-muted);
  font-size: 13.5px;
}
.sup-page .sup-table tbody tr:hover {
  background: var(--c-bg);
}

/* ---------- 风险 ---------- */
.sup-page .sup-risk {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 14px;
  margin-top: 0;
}
.sup-page .sup-risk__item {
  padding: 15px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.sup-page .sup-risk__item:hover {
  transform: none;
  box-shadow: none;
}
.sup-page .sup-risk__item > span {
  color: var(--c-muted);
  font-size: 13.5px;
}
.sup-page .sup-risk__item .risk-progress {
  height: 6px;
  margin-top: 10px;
  border-radius: var(--r-pill);
  background: var(--c-line);
}
.sup-page .sup-risk__item .risk-progress::after {
  border-radius: var(--r-pill);
}

/* ---------- 价格趋势 / 样品 ---------- */
.sup-page .sup-trendcanvas {
  display: block;
  width: 100% !important;
  height: 240px !important;
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.sup-page .sup-insights {
  margin-top: 14px;
  padding: 12px 16px;
  border-left: 3px solid var(--c-green);
  border-radius: var(--r-sm);
  background: var(--c-green-soft);
  color: var(--c-green);
  font-size: 13.5px;
}
.sup-page .sup-insights p {
  margin: 0;
}
.sup-page .sup-samples {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

/* ---------- 交流圈 ---------- */
/* 旧主题给这两块写死了 49% 浮动 + 536px 最小高 + 内部固定滚动区，收敛为自然高度 */
.sup-page .procurement-community {
  min-height: 0;
  margin-top: 0;
  margin-bottom: 16px;
}
.sup-page .sup-posts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 14px;
  height: auto;
  overflow: visible;
}
.sup-page .sup-post {
  padding: 16px 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
  transition: var(--ease);
}
.sup-page .sup-post:hover {
  border-color: var(--c-accent);
  background: var(--c-card);
}
.sup-page .sup-post__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 10px;
}
.sup-page .sup-post__user {
  color: var(--c-ink);
  font-size: 14px;
  font-weight: 600;
}
.sup-page .sup-post__time {
  color: var(--c-label);
  font-size: 12.5px;
}
.sup-page .sup-post__body p {
  margin: 0 0 10px;
  color: var(--c-muted);
  font-size: 14px;
  line-height: 1.75;
}
.sup-page .sup-post__tags {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}
.sup-page .sup-post__tags span {
  padding: 2px 10px;
  border-radius: var(--r-pill);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: 12px;
}

/* ---------- 协作看板 ---------- */
.sup-page .sup-board {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 14px;
}
.sup-page .sup-board__col {
  padding: 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.sup-page .sup-board__col h5 {
  margin: 0 0 12px;
  color: var(--c-muted);
  font-size: 13.5px;
  font-weight: 600;
}
.sup-page .sup-board__card {
  padding: 12px 14px;
  margin-bottom: 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
  cursor: grab;
}
.sup-page .sup-board__ttl {
  color: var(--c-ink);
  font-size: 14px;
  font-weight: 600;
}
.sup-page .sup-board__sub {
  margin-top: 4px;
  color: var(--c-label);
  font-size: 12.5px;
}

/* ---------- 供应/求购分类 ---------- */
.sup-page .sup-cates {
  display: flex;
  gap: 16px;
  margin: 0 0 16px;
}
.sup-page .sup-cates__sec {
  flex: 1 1 0;
  min-width: 300px;
  padding: 22px 24px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sup-page .sup-cates__hd {
  margin-bottom: 16px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--c-line-2);
}
.sup-page .sup-cates__hd h2 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 6px;
  color: var(--c-ink);
  font-size: 16.5px;
  font-weight: 700;
}
.sup-page .sup-cates__hd p {
  margin: 0;
  color: var(--c-label);
  font-size: 13px;
}
.sup-page .sup-cates__ico {
  display: inline-block;
  width: 4px;
  height: 15px;
  margin-right: 0;
  border-radius: 2px;
  background: var(--c-accent);
}
.sup-page .sup-cates__grid {
  display: block;
}
.sup-page .sup-cates__card {
  min-height: 0;
  border: 0;
  border-radius: 0;
  background: transparent;
  overflow: visible;
}
.sup-page .sup-cates__card:hover {
  transform: none;
  box-shadow: none;
}
.sup-page .sup-cates__cardhd {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
}
.sup-page .sup-cates__hot {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 26px;
  height: 26px;
  border-radius: var(--r-sm);
  background: var(--c-hot-soft);
  color: var(--c-hot);
}
.sup-page .sup-cates__hot svg {
  width: 14px;
  height: 14px;
}
.sup-page .sup-cates__info h3 {
  margin: 0;
  color: var(--c-ink);
  font-size: 15px;
  font-weight: 700;
}
.sup-page .sup-cates__info a {
  text-decoration: none;
}
.sup-page .sup-cates__info a:hover h3 {
  color: var(--c-accent);
}
.sup-page .sup-badge {
  display: inline-block;
  padding: 1px 9px;
  border-radius: var(--r-pill);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: 11.5px;
}
.sup-page .sup-cates__subs {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  float: none;
  padding: 0;
  background: transparent;
}
.sup-page .sup-cates__sub {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  float: none;
  width: auto;
  max-width: 100%;
  padding: 6px 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-card);
  color: var(--c-muted);
  font-size: 13px;
  text-decoration: none;
  transition: var(--ease);
}
.sup-page .sup-cates__sub:hover {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.sup-page .sup-cates__sub > span:first-child {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.sup-page .sup-cates__arrow {
  display: none;
}
.sup-page .sup-ad2 img {
  display: block;
  width: 100%;
  border-radius: var(--r-md);
}

/* ---------- 批量计算器 ---------- */
.sup-page .sup-calc {
  padding: 20px;
  border: 1px solid var(--c-line);
  border-radius: 0 var(--r-md) var(--r-md) 0;
  background: var(--c-card);
  box-shadow: 0 12px 40px rgba(11, 31, 51, 0.16);
}
.sup-page .sup-calc__toggle {
  position: absolute;
  right: -60px;
  top: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  width: 40px;
  height: 150px;
  transform: translateY(-50%);
  border-radius: 0 var(--r-md) var(--r-md) 0;
  background: var(--c-accent);
  color: #fff;
  font-size: 13.5px;
  writing-mode: vertical-rl;
  text-orientation: mixed;
  cursor: pointer;
  transition: var(--ease);
}
.sup-page .sup-calc__toggle svg {
  width: 15px;
  height: 15px;
  writing-mode: horizontal-tb;
}
.sup-page .sup-calc__toggle:hover {
  background: var(--c-accent-dark);
}
.sup-page .sup-calc__hd {
  margin: 0 0 16px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--c-line-2);
  color: var(--c-ink);
  font-size: 15.5px;
  font-weight: 700;
}
.sup-page .sup-calc__field {
  margin-bottom: 14px;
}

/* ---------- 消息通知 ---------- */
.sup-page .sup-note__btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 46px;
  height: 46px;
  border-radius: 50%;
  background: var(--c-accent);
  color: #fff;
  cursor: pointer;
  box-shadow: 0 6px 20px rgba(10, 111, 214, 0.35);
  transition: var(--ease);
}
.sup-page .sup-note__btn svg {
  width: 21px;
  height: 21px;
}
.sup-page .sup-note__btn:hover {
  transform: scale(1.06);
  background: var(--c-accent-dark);
}
.sup-page .sup-note__badge {
  position: absolute;
  top: -3px;
  right: -3px;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 19px;
  height: 19px;
  border-radius: 50%;
  background: var(--c-hot);
  color: #fff;
  font-size: 11.5px;
  font-weight: 700;
}
.sup-page .sup-notepanel {
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: 0 16px 44px rgba(11, 31, 51, 0.18);
}
.sup-page .sup-notepanel__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 18px;
  background: var(--c-accent);
  color: #fff;
}
.sup-page .sup-notepanel__ttl {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14.5px;
  font-weight: 600;
}
.sup-page .sup-notepanel__ttl svg {
  width: 16px;
  height: 16px;
}
.sup-page .sup-notepanel__close {
  border: 0;
  background: none;
  color: #fff;
  font-size: 20.5px;
  line-height: 1;
  cursor: pointer;
  opacity: 0.8;
}
.sup-page .sup-notepanel__close:hover {
  opacity: 1;
}
.sup-page .sup-notepanel__list {
  max-height: 360px;
  overflow-y: auto;
}

/* ---------- 发布弹窗 ---------- */
.sup-page .sup-modal {
  background: rgba(11, 31, 51, 0.55);
}
.sup-page .sup-modal__box {
  position: relative;
  top: 0;
  width: 520px;
  max-width: calc(100vw - 32px);
  margin: 6vh auto;
  padding: 26px 28px 28px;
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: 0 24px 64px rgba(11, 31, 51, 0.28);
}
.sup-page .sup-modal__close {
  position: absolute;
  top: 14px;
  right: 18px;
  color: var(--c-label);
  font-size: 22.5px;
  line-height: 1;
  cursor: pointer;
  transition: var(--ease);
}
.sup-page .sup-modal__close:hover {
  color: var(--c-hot);
}
.sup-page .sup-modal__ttl {
  margin: 0 0 20px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--c-line-2);
  color: var(--c-ink);
  font-size: 17.5px;
  font-weight: 700;
  text-align: center;
}
.sup-page .sup-tip {
  margin-bottom: 14px;
  padding: 10px 14px;
  border-radius: var(--r-sm);
  background: var(--c-warn-soft);
  color: var(--c-warn);
  font-size: 13px;
}
.sup-page .sup-tip a {
  color: var(--c-accent);
  font-weight: 600;
}
.sup-page .sup-tip .note {
  display: block;
  width: auto;
}
.sup-page .sup-form__row {
  margin-bottom: 16px;
}
.sup-page .sup-form__row .lbl {
  display: block;
  margin-bottom: 7px;
  color: var(--c-muted);
  font-size: 13px;
  font-weight: 500;
}
.sup-page .sup-form__req {
  color: var(--c-hot);
}

/* ---------- 响应式 ---------- */
@media (max-width: 1200px) {
  .sup-page .sup-hero__banner {
    float: none;
    width: 100%;
  }
  .sup-page .sup-hero__side {
    float: none;
    width: 100%;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 10px;
    margin-top: 12px;
  }
  .sup-page .sup-cta {
    margin-bottom: 0;
  }
  .sup-page .sup-cols {
    flex-direction: column;
  }
  .sup-page .sup-cols__col {
    width: 100%;
  }
  .sup-page .sup-cols__body {
    height: auto;
    max-height: 340px;
  }
  .sup-page .sup-cates {
    flex-direction: column;
  }
  .sup-page .sup-charts {
    flex-wrap: wrap;
  }
  .sup-page .sup-charts__box--sm {
    flex: 1 1 100%;
  }
  .sup-page .sup-rank {
    flex-direction: column;
  }
  .sup-page .sup-rank__hot {
    min-width: 0;
  }
}
@media (max-width: 760px) {
  .sup-page .sup-block,
  .sup-page .sup-search,
  .sup-page .sup-rank__supplier,
  .sup-page .sup-rank__hot,
  .sup-page .sup-cates__sec {
    padding: 16px;
  }
  .sup-page .sup-search__box {
    flex-direction: column;
  }
  .sup-page .sup-search__box .sup-btn--primary {
    width: 100%;
  }
  .sup-page .sup-charts__box canvas {
    height: 150px !important;
  }
  .sup-page .sup-calc {
    display: none;
  }
  .sup-page .sup-compare__in {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
