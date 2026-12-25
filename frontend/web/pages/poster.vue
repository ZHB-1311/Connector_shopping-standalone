<template>
  <div class="ps-page">
    <!-- 大图预览弹窗 -->
    <div class="preview-modal" :class="{ active: modalActive }" @click.self="closePreview">
      <div class="preview-modal-content">
        <div class="preview-modal-header">
          <div class="preview-modal-title">海报预览</div>
          <button class="preview-modal-close" @click="closePreview">&times;</button>
        </div>
        <div class="preview-modal-body">
          <!-- 大图预览直接展示「下载出来的那张图」：内容是 html2canvas 截图结果，
               不再克隆 DOM，所以预览效果就是实际下载效果 -->
          <div v-if="previewLoading" class="preview-modal-loading">正在生成预览…</div>
          <template v-else-if="modalImg">
            <!-- 缩放工具条：100% = 适应窗口；点图片本身在「适应」与 200% 之间切换 -->
            <div class="preview-zoom-bar">
              <button type="button" class="pt-btn" :disabled="previewZoom <= 0.5" @click="zoomPreview(-0.5)">缩小</button>
              <span class="preview-zoom-val">{{ Math.round(previewZoom * 100) }}%</span>
              <button type="button" class="pt-btn" :disabled="previewZoom >= 4" @click="zoomPreview(0.5)">放大</button>
              <button type="button" class="pt-btn" :disabled="previewZoom === 1" @click="resetPreviewZoom">适应窗口</button>
            </div>
            <img
              ref="previewImg"
              class="preview-modal-poster"
              :class="{ 'is-zoomed': previewZoom > 1 }"
              :style="previewImgStyle"
              :src="modalImg"
              alt="海报预览"
              @load="onPreviewImgLoad"
              @click="togglePreviewZoom"
            />
          </template>
        </div>
      </div>
    </div>

    <!-- 价格编辑弹窗 -->
    <div v-if="priceEditDialogVisible" class="ps-mask" @click.self="priceEditDialogVisible = false">
      <div class="ps-dialog">
        <div class="ps-dialog-title">编辑产品价格</div>
        <div class="ps-dialog-body">
          <div class="ps-drow"><label>产品名称</label><span>{{ currentEditProduct.name }}</span></div>
          <div class="ps-drow"><label>SKU</label><span>{{ currentEditProduct.sku }}</span></div>
          <div class="ps-drow"><label>价格</label><input v-model.number="currentEditProduct.price" type="number" min="0" step="0.01" class="ps-input" /></div>
        </div>
        <div class="ps-dialog-footer">
          <button class="pt-btn" @click="priceEditDialogVisible = false">取消</button>
          <button class="pt-btn pt-btn--primary" @click="savePriceEdit">确认</button>
        </div>
      </div>
    </div>

    <div class="container">
      <div class="ps-header"><span>智能海报生成器</span></div>

      <div class="main-content">
        <!-- 左：配置 -->
        <div class="config-panel">
          <div class="pt-tabs">
            <button type="button" class="pt-tab" :class="{ on: activeTab === 'basic' }" @click="activeTab = 'basic'">基本配置</button>
            <button type="button" class="pt-tab" :class="{ on: activeTab === 'products' }" @click="activeTab = 'products'">产品选择</button>
          </div>

          <!-- 基本配置：海报长什么样 -->
          <div v-show="activeTab === 'basic'">
            <section class="pd-sec">
              <h4 class="pd-sec-head"><i class="pd-num">1</i>画布与模板</h4>
              <div class="fm-item">
                <label>海报宽度</label>
                <div class="fm-ctl">
                  <input v-model.number="form.posterWidth" type="range" min="600" max="2480" step="50" class="pt-range" />
                  <input v-model.number="form.posterWidth" type="number" min="600" max="2480" class="pt-num-in" />
                  <span class="pd-unit">px</span>
                </div>
              </div>
              <div class="fm-item">
                <label>海报高度</label>
                <div class="fm-ctl">
                  <input v-model.number="form.posterHeight" type="range" min="800" max="3588" step="50" class="pt-range" />
                  <input v-model.number="form.posterHeight" type="number" min="800" max="3588" class="pt-num-in" />
                  <span class="pd-unit">px</span>
                </div>
              </div>
              <div class="fm-item">
                <label>海报样式</label>
                <div class="fm-ctl fm-ctl-block">
                  <select v-model="form.style" class="pt-input">
                    <option v-for="s in styles" :key="s.value" :value="s.value">{{ s.label }}</option>
                  </select>
                  <div class="style-preview">
                    <div
                      v-for="s in styles"
                      :key="s.value"
                      class="style-option"
                      :class="{ active: form.style === s.value }"
                      :style="{ background: s.preview }"
                      @click="form.style = s.value"
                    >
                      <div class="style-label">{{ s.label }}</div>
                    </div>
                  </div>
                </div>
              </div>
            </section>

            <section class="pd-sec">
              <h4 class="pd-sec-head"><i class="pd-num">2</i>标题与文案</h4>
              <div class="fm-item">
                <label>海报标题</label>
                <div class="fm-ctl"><input v-model="form.name" type="text" class="pt-input" placeholder="输入海报标题" /></div>
              </div>
              <div class="fm-item">
                <label>副标题</label>
                <div class="fm-ctl"><input v-model="form.subtitle" type="text" class="pt-input" placeholder="输入副标题" /></div>
              </div>
              <div class="fm-item">
                <label>分组标题</label>
                <div class="fm-ctl">
                  <input v-model="cuname" type="text" class="pt-input" placeholder="默认「海报产品」" />
                  <span class="pd-tip">商品没有分类名时，用它作分组标题</span>
                </div>
              </div>
              <div class="fm-item fm-item-top">
                <label>底部信息</label>
                <div class="fm-ctl"><textarea v-model="form.footer" rows="3" class="pt-textarea" placeholder="输入底部联系信息"></textarea></div>
              </div>
              <div class="fm-item">
                <label>二维码图片</label>
                <div class="fm-ctl">
                  <label class="ps-file"><input type="file" accept="image/*" @change="onQrUpload" /><span>选择图片</span></label>
                  <img v-if="form.qrCode" :src="form.qrCode" class="ps-qr" />
                  <button v-if="form.qrCode" class="pt-btn" @click="form.qrCode = ''">清除</button>
                </div>
              </div>
            </section>

            <section class="pd-sec">
              <h4 class="pd-sec-head"><i class="pd-num">3</i>字体大小</h4>
              <div class="fm-item">
                <label>主标题</label>
                <div class="fm-ctl"><input v-model.number="form.titleFontSize" type="range" min="12" max="72" step="2" class="pt-range" /><input v-model.number="form.titleFontSize" type="number" class="pt-num-in" /></div>
              </div>
              <div class="fm-item">
                <label>副标题</label>
                <div class="fm-ctl"><input v-model.number="form.subtitleFontSize" type="range" min="10" max="48" step="2" class="pt-range" /><input v-model.number="form.subtitleFontSize" type="number" class="pt-num-in" /></div>
              </div>
              <div class="fm-item">
                <label>头部联系方式</label>
                <div class="fm-ctl"><input v-model.number="form.lianxisize" type="range" min="10" max="48" step="2" class="pt-range" /><input v-model.number="form.lianxisize" type="number" class="pt-num-in" /></div>
              </div>
              <div class="fm-item">
                <label>底部信息</label>
                <div class="fm-ctl"><input v-model.number="form.footerFontSize" type="range" min="8" max="36" step="2" class="pt-range" /><input v-model.number="form.footerFontSize" type="number" class="pt-num-in" /></div>
              </div>
              <div class="fm-item">
                <label>料号</label>
                <div class="fm-ctl"><input v-model.number="form.skuFontSize" type="range" min="14" max="30" step="1" class="pt-range" /><input v-model.number="form.skuFontSize" type="number" class="pt-num-in" /></div>
              </div>
              <div class="fm-item">
                <label>产品名</label>
                <div class="fm-ctl"><input v-model.number="form.nameFontSize" type="range" min="14" max="30" step="1" class="pt-range" /><input v-model.number="form.nameFontSize" type="number" class="pt-num-in" /></div>
              </div>
            </section>

            <section class="pd-sec">
              <h4 class="pd-sec-head"><i class="pd-num">4</i>版式与产品区</h4>
              <div class="fm-item">
                <label>头部高度</label>
                <div class="fm-ctl"><input v-model.number="form.topHeight" type="range" min="100" max="580" step="10" class="pt-range" /><input v-model.number="form.topHeight" type="number" class="pt-num-in" /></div>
              </div>
              <div class="fm-item">
                <label>产品区域高度</label>
                <div class="fm-ctl"><input v-model.number="form.contentHeight" type="range" min="500" max="2988" step="10" class="pt-range" /><input v-model.number="form.contentHeight" type="number" class="pt-num-in" /></div>
              </div>
              <div class="fm-item">
                <label>底部高度</label>
                <div class="fm-ctl"><input v-model.number="form.bottomHeight" type="range" min="100" max="640" step="10" class="pt-range" /><input v-model.number="form.bottomHeight" type="number" class="pt-num-in" /></div>
              </div>
              <div class="fm-item">
                <label>每行产品数</label>
                <div class="fm-ctl"><input v-model.number="form.columns" type="range" min="2" max="7" step="1" class="pt-range" /><input v-model.number="form.columns" type="number" class="pt-num-in" /></div>
              </div>
              <div class="fm-item">
                <label>产品间距</label>
                <div class="fm-ctl"><input v-model.number="form.gap" type="range" min="5" max="60" step="5" class="pt-range" /><input v-model.number="form.gap" type="number" class="pt-num-in" /></div>
              </div>
              <!-- 「产品高度 / 图片高度」已移除：图片区固定为原图比例 935:650（≈1.44），
                   高度由卡片宽度自动算出（列数一变就跟着变），铺满且不裁图，无需再手动调 -->
            </section>
          </div>

          <!-- 产品选择：筛选 → 挑商品 → 加入海报 → 已保存 -->
          <div v-show="activeTab === 'products'">
            <section class="pd-sec">
              <h4 class="pd-sec-head">
                <i class="pd-num">1</i>筛选商品
                <span class="pd-sec-sub">两个条件同时生效（取交集）</span>
                <button class="pd-link" :disabled="!hasFilter" @click="clearFilter"><i class="layui-icon layui-icon-refresh"></i> 清空筛选</button>
              </h4>
              <div class="fm-item">
                <label>商品分类</label>
                <div class="fm-ctl fm-ctl-cate">
                  <!-- 商品分类级联：点输入框展开「一级 → 二级」两列面板（替代原来的两个原生下拉），
                       点一级 = 按整棵子树筛，点二级 = 精确到子分类；选中后立即筛选并收起面板 -->
                  <div class="cc" :class="{ 'is-open': cateOpen }">
                    <button type="button" class="cc-trigger" @click="toggleCate">
                      <span class="cc-trigger-text" :class="{ 'is-empty': !cateLabel }">{{ cateLabel || '请选择商品分类' }}</span>
                      <i class="layui-icon layui-icon-up cc-trigger-arrow"></i>
                    </button>
                    <!-- 点面板外面任何地方收起（透明遮罩，避免给整页加全局点击监听） -->
                    <div v-if="cateOpen" class="cc-mask" @click="cateOpen = false"></div>
                    <div v-if="cateOpen" class="cc-panel">
                      <!-- 左列：一级分类，悬停切换右列 -->
                      <div class="cc-col cc-col-l1">
                        <button
                          v-for="c in cateLevel1"
                          :key="c.id"
                          type="button"
                          class="cc-item"
                          :class="{ 'is-hover': cateHoverId === c.id }"
                          @mouseenter="cateHoverId = c.id"
                          @click="pickCate(c.id, 0)"
                        >
                          <span class="cc-dot" :class="{ 'is-on': cateId1 === c.id && !cateId2 }"></span>
                          <span class="cc-name">{{ c.name }}</span>
                          <i v-if="childrenOf(c.id).length" class="layui-icon layui-icon-right cc-next"></i>
                        </button>
                      </div>
                      <!-- 右列：当前一级分类的二级分类（只列真实子分类；只按一级筛直接点左列那一项） -->
                      <div class="cc-col cc-col-l2">
                        <template v-if="cateHoverId">
                          <button
                            v-for="c in childrenOf(cateHoverId)"
                            :key="c.id"
                            type="button"
                            class="cc-item"
                            :class="{ 'is-hover': cateId2 === c.id }"
                            @click="pickCate(cateHoverId, c.id)"
                          >
                            <span class="cc-dot" :class="{ 'is-on': cateId2 === c.id }"></span>
                            <span class="cc-name">{{ c.name }}</span>
                          </button>
                          <!-- 该一级分类没有子分类时右列会空着，给一句提示 -->
                          <div v-if="!childrenOf(cateHoverId).length" class="cc-tip">该分类下没有二级分类，点左侧分类即可筛选</div>
                        </template>
                        <div v-else class="cc-tip">请在左侧选择一级分类</div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="fm-item">
                <label>按供应商</label>
                <div class="fm-ctl">
                  <!-- 供应商可搜索下拉：外观对齐旧站 el-cascader filterable（输入框 + 勾选列表） -->
                  <div class="cc seller-select" :class="{ 'is-open': sellerOpen }">
                    <div class="seller-input-wrap">
                      <input
                        v-model="sellerKeyword"
                        type="text"
                        class="seller-input"
                        placeholder="请选择供应商"
                        @focus="openSeller"
                        @input="onSellerInput"
                        @keydown.down.prevent="moveSeller(1)"
                        @keydown.up.prevent="moveSeller(-1)"
                        @keydown.enter.prevent="pickActiveSeller"
                        @keydown.esc="closeSeller"
                      />
                      <!-- 有内容时显示清空按钮，替代原来的「全部供应商」选项 -->
                      <button v-if="sellerKeyword" type="button" class="seller-clear" title="清空供应商" @mousedown.prevent @click="clearSeller">&times;</button>
                      <i class="layui-icon layui-icon-up seller-arrow"></i>
                    </div>
                    <!-- 点列表外任何地方收起 -->
                    <div v-if="sellerOpen" class="cc-mask" @mousedown.prevent="closeSeller"></div>
                    <div v-if="sellerOpen" class="seller-drop">
                      <button
                        v-for="(s, idx) in filteredSellers"
                        :key="s.id"
                        type="button"
                        class="seller-option"
                        :class="{ 'is-active': sellerActive === idx, 'is-selected': sellerId === Number(s.id) }"
                        @mousedown.prevent
                        @mouseenter="sellerActive = idx"
                        @click="pickSeller(Number(s.id))"
                      >
                        <span class="seller-option-name">{{ s.name }}</span>
                        <i v-if="sellerId === Number(s.id)" class="layui-icon layui-icon-ok seller-option-check"></i>
                      </button>
                      <div v-if="!filteredSellers.length" class="seller-empty">没有匹配的供应商</div>
                    </div>
                  </div>
                  <button class="pt-btn" :disabled="!sellerId && !appliedSellerId" @click="applySellerInfo">
                    {{ appliedSellerId ? '取消套用供应商信息' : '套用供应商信息' }}
                  </button>
                </div>
              </div>
              <div class="pd-result" v-if="hasFilter">
                <span class="pd-result-cond">
                  <template v-if="categoryLabel">分类「{{ categoryLabel }}」</template>
                  <template v-if="categoryLabel && sellerLabel"> ∩ </template>
                  <template v-if="sellerLabel">供应商「{{ sellerLabel }}」</template>
                </span>
                <span class="pd-result-num">共 <b>{{ fmtNum(totalProducts) }}</b> 个商品</span>
              </div>
              <div class="pd-result pd-result-empty" v-else>未设置筛选条件，选择商品分类或供应商后开始挑商品</div>
              <div class="fm-item fm-item-price">
                <label>价格显示</label>
                <div class="fm-ctl">
                  <div class="pt-radio-group">
                    <label class="pt-radio"><input v-model.number="price" type="radio" :value="1" />不显示</label>
                    <label class="pt-radio"><input v-model.number="price" type="radio" :value="3" />模式一</label>
                    <label class="pt-radio"><input v-model.number="price" type="radio" :value="2" />模式二</label>
                  </div>
                  <span class="pd-tip">选好后，商品网格与海报都会按这个模式显示价格</span>
                </div>
              </div>
            </section>

            <section class="pd-sec">
              <h4 class="pd-sec-head">
                <i class="pd-num">2</i>选择商品
                <span class="pd-sec-sub">
                  已选 <b class="pd-em">{{ selectedProducts.length }}</b> 个
                  <template v-if="mergeStack && mergedAwayCount > 0">· 海报上 {{ posterProducts.length }} 个（已合并 {{ mergedAwayCount }} 个同型号）</template>
                </span>
              </h4>

              <div class="product-grid" v-if="categoryProducts.length > 0">
                <div
                  v-for="product in categoryProducts"
                  :key="product.id"
                  class="product-card"
                  :class="{ selected: isProductSelected(product) }"
                  @click="toggleProductSelection(product)"
                >
                  <div class="product-image"><img :src="product.image || ''" :alt="product.name" /></div>
                  <div class="product-info">
                    <div class="product-name">{{ product.name }}</div>
                    <div class="product-sku">SKU: {{ product.sku }}</div>
                    <div v-if="price != 1" class="product-price">
                      <span>价格: {{ product.price || 0 }}元</span>
                      <span class="price-edit-btn" @click.stop="openPriceEditor(product)"><i class="layui-icon layui-icon-edit"></i> 编辑</span>
                    </div>
                  </div>
                  <div class="remove-btn" @click.stop="removeSelectedProduct1(product)"><i class="layui-icon layui-icon-close"></i></div>
                </div>
              </div>
              <div class="pt-empty" v-else-if="hasFilter">该筛选下没有商品</div>
              <div class="pt-empty" v-else>先在上面设置筛选条件</div>

              <div class="pagination" v-if="categoryProducts.length > 0">
                <button class="pt-btn" :disabled="currentPage <= 1" @click="turnPage(-1)">上一页</button>
                <span class="pt-pageinfo">第 {{ currentPage }} / {{ maxPage }} 页</span>
                <button class="pt-btn" :disabled="currentPage >= maxPage" @click="turnPage(1)">下一页</button>
                <span class="pt-pagesize">
                  每页
                  <select v-model.number="pageSize" class="pt-select-sm" @change="onPageSizeChange">
                    <option v-for="n in PAGE_SIZES" :key="n" :value="n">{{ n }}</option>
                  </select>
                  个
                </span>
              </div>

              <div class="pd-actions">
                <button class="pt-btn pd-quick-btn" :disabled="!categoryProducts.length" title="把当前页商品全部加入已选" @click="addProductsByScope('page')">
                  <i class="layui-icon layui-icon-add-1"></i> 添加本页全部（{{ Math.min(pageSize, categoryProducts.length) }}）
                </button>
                <button class="pt-btn pd-quick-btn" :disabled="!hasFilter" title="按当前分类/供应商把全部商品加入已选" @click="addProductsByScope('all')">
                  <i class="layui-icon layui-icon-add-1"></i> 添加分类全部（{{ fmtNum(Math.min(ADD_LIMIT, totalProducts)) }}）
                </button>
                <button
                  class="pt-btn pd-quick-btn"
                  :class="{ 'is-on': mergeStack }"
                  :disabled="!selectedProducts.length"
                  :title="mergeStack ? '点击取消叠层，恢复全部已选商品' : '点击合并同型号，海报上每个型号只留一条'"
                  @click="toggleMergeStack"
                >
                  <i class="layui-icon layui-icon-add-1"></i> 全部合并叠层
                </button>
                <button class="pt-btn pt-btn--danger pd-clear-btn" :disabled="!selectedProducts.length" @click="clearSelected">
                  <i class="layui-icon layui-icon-delete"></i> 清空已选
                </button>
              </div>
            </section>

          </div>
        </div>

        <!-- 右：预览 -->
        <div class="preview-panel">
          <h3 class="preview-title"><i class="layui-icon layui-icon-picture"></i><span>海报预览</span></h3>

          <!-- 按「商品名称 / 料号」在**已加入海报**的商品里搜索；定位 = 跳到它所在的那一页并高亮（同悬停效果） -->
          <div class="ps-search">
            <div class="ps-search-box">
              <i class="layui-icon layui-icon-search"></i>
              <input
                v-model="searchKeyword"
                type="text"
                class="ps-search-in"
                placeholder="搜索已加入海报的商品：名称 / 料号"
                @focus="searchOpen = true"
                @input="searchOpen = true"
                @keyup.enter="locateFirstMatch"
                @keyup.esc="closeSearch"
                @blur="onSearchBlur"
              />
              <button v-if="searchKeyword" type="button" class="ps-search-x" title="清空" @mousedown.prevent="clearSearch">&times;</button>
            </div>
            <button type="button" class="pt-btn pt-btn--primary" :disabled="!searchResults.length" @click="locateFirstMatch">定位</button>
            <button v-if="locatedProduct" type="button" class="pt-btn" @click="clearLocate">取消定位</button>
            <span v-if="searchKeyword.trim()" class="ps-search-num">匹配 {{ searchResults.length }} 个</span>

            <div class="ps-search-list" v-if="searchListVisible">
              <div v-if="!searchResults.length" class="ps-search-empty">
                <span v-if="searchHiddenCount > 0">
                  「{{ searchKeyword.trim() }}」匹配到 {{ searchHiddenCount }} 个商品，但被「合并同型号（叠层）」合并隐藏了，取消勾选后可定位
                </span>
                <span v-else>海报里没有匹配「{{ searchKeyword.trim() }}」的商品</span>
              </div>
              <button
                v-for="r in searchResults.slice(0, 30)"
                :key="r.id"
                type="button"
                class="ps-search-row"
                :class="{ on: locatedProduct && locatedProduct.id === r.id }"
                @mousedown.prevent="locateProduct(r.product)"
              >
                <img class="ps-search-thumb" :src="r.product.image || ''" :alt="r.product.name" />
                <span class="ps-search-txt">
                  <b>{{ r.product.name || '（未设置商品名）' }}</b>
                  <i>{{ r.product.sku || '-' }}</i>
                </span>
                <span class="ps-search-meta">
                  <em>编号 {{ r.no }}</em>
                  <u>第 {{ r.page }} 页</u>
                </span>
              </button>
              <div v-if="searchResults.length > 30" class="ps-search-more">
                另有 {{ searchResults.length - 30 }} 个匹配，输入更多关键字缩小范围
              </div>
            </div>
          </div>

          <div class="mini-preview">
            <div class="mini-preview-wrap" @mouseover="onPosterHover" @mouseleave="onPosterLeave">
              <div class="mini-preview-container">
                <div
                  class="mini-poster"
                  :class="form.style"
                  :style="{
                    transform: 'scale(' + miniScale + ')',
                    transformOrigin: 'top left',
                    width: form.posterWidth + 'px',
                    height: form.posterHeight + 'px',
                    position: 'absolute',
                    top: 0,
                    left: 0
                  }"
                >
                  <PosterBody
                    :form="form"
                    :groups="currentPosterGroups"
                    :price="price"
                    :cuname="cuname"
                    :header-background="headerBackground"
                    :header-text-color="headerTextColor"
                    :header-text-shadow="headerTextShadow"
                    :header-divider-color="headerDividerColor"
                    :footer-background="footerBackground"
                    :footer-text-color="footerTextColor"
                    :footer-divider-color="footerDividerColor"
                    :get-glm-number="getGlmNumber"
                  />
                </div>
              </div>
              <!-- 海报上直接操作：覆盖层在缩放之外，不进入导出用的隐藏真实尺寸副本 -->
              <div v-if="overlayProduct" class="poster-focus" :class="{ 'is-locate': locatedFocus }" :style="focusStyle"></div>
              <div v-if="overlayProduct" class="poster-acts" :style="actsStyle">
                <button class="pt-btn pt-btn--primary" @click="editOverlayProduct">改价</button>
                <button class="pt-btn pt-btn--danger" @click="deleteOverlayProduct">删除</button>
              </div>

              <!-- 悬停/定位到的商品详情：贴在海报左侧放大展示（pointer-events:none，不抢鼠标） -->
              <div v-if="overlayProduct" class="poster-hover-card" :style="{ top: hoverCardTop + 'px' }">
                <div class="phc-img">
                  <img :src="overlayProduct.image || ''" :alt="overlayProduct.name" />
                </div>
                <div class="phc-body">
                  <div class="phc-name">{{ overlayProduct.name || '（未设置商品名）' }}</div>
                  <div class="phc-row">
                    <span>海报编号</span><b>{{ getGlmNumber(overlayProduct.id) }}</b>
                  </div>
                  <div v-if="overlayProduct.glm" class="phc-row">
                    <span>型号</span><b>{{ overlayProduct.glm }}</b>
                  </div>
                  <div class="phc-row">
                    <span>料号</span><b>{{ overlayProduct.sku || '-' }}</b>
                  </div>
                  <div class="phc-row">
                    <span>价格</span><b class="phc-price">￥{{ overlayProduct.price || 0 }}</b>
                    <i v-if="price === 1" class="phc-note">海报上不显示</i>
                  </div>
                  <div v-if="overlayProduct.bzs" class="phc-row">
                    <span>包装</span><b>{{ overlayProduct.bzs }} 个/{{ overlayProduct.bzdw || '-' }}</b>
                  </div>
                  <div v-if="overlayProduct.cate_name" class="phc-row">
                    <span>分类</span><b>{{ overlayProduct.cate_name }}</b>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="pt-pager" v-if="totalPosterPages > 1">
            <span>第 {{ currentPosterPage }} 页 / 共 {{ totalPosterPages }} 页 ({{ currentPosterProducts.length }} 个产品)</span>
            <button class="pt-btn" :disabled="currentPosterPage <= 1" @click="handlePosterPageChange(currentPosterPage - 1)">上一页</button>
            <button class="pt-btn" :disabled="currentPosterPage >= totalPosterPages" @click="handlePosterPageChange(currentPosterPage + 1)">下一页</button>
          </div>

          <div class="controls">
            <button class="pt-btn pt-btn--danger" :disabled="loading" @click="downloadCurrentPoster">{{ loading ? '生成中...' : '下载当前页' }}</button>
            <button class="pt-btn pt-btn--danger" @click="view">大图预览</button>
            <button class="pt-btn pt-btn--danger" :disabled="batchGenerateLoading" @click="generateAllPosters">{{ batchGenerateLoading ? (batchPage ? `生成中… ${batchPage}/${batchTotal} 页` : '准备图片中…') : '批量生成所有页' }}</button>
          </div>

          <!-- 隐藏的真实尺寸海报（导出用） -->
          <div class="preview-container">
            <div ref="posterEl" class="poster" :class="form.style" :style="{ width: form.posterWidth + 'px', height: form.posterHeight + 'px' }">
              <PosterBody
                :form="form"
                :groups="currentPosterGroups"
                :price="price"
                :cuname="cuname"
                :header-background="headerBackground"
                :header-text-color="headerTextColor"
                :header-text-shadow="headerTextShadow"
                :header-divider-color="headerDividerColor"
                :footer-background="footerBackground"
                :footer-text-color="footerTextColor"
                :footer-divider-color="footerDividerColor"
                :get-glm-number="getGlmNumber"
              />
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
usePageCss('poster')
definePageMeta({ middleware: 'staff' })
// 站点头部/页脚/浮动栏的配置（含「海报」「信息单」角标数）：增删海报商品后要重拉一次
const { load: loadSite } = useSite()
useHead({ title: '海报生成页面 - 电子元器件之家' })

const activeTab = ref('products')
const loading = ref(false)
const batchGenerateLoading = ref(false)
// 批量导出的进度（第几页 / 共几页），只在生成期间有值
const batchPage = ref(0)
const batchTotal = ref(0)
const posterEl = ref<HTMLElement | null>(null)

const categories = ref<any[]>([])
const selectedCategory = ref<number>(0)
// 级联选择器的选中值：cateId1=一级分类 id，cateId2=二级分类 id（0 表示「该级全部」）
const cateId1 = ref<number>(0)
const cateId2 = ref<number>(0)
// cateOpen / cateHoverId：级联面板是否展开、左列当前悬停（即右列展示）的一级分类 id
const cateOpen = ref(false)
const cateHoverId = ref<number>(0)
const seller = ref<any[]>([])
const sellerId = ref<number>(0)
// sellerOpen：供应商下拉列表是否展开
const sellerOpen = ref(false)
// sellerKeyword：供应商输入框里的文字（选中后显示供应商名，输入时作为搜索词）
const sellerKeyword = ref('')
// sellerActive：键盘上下键高亮位置，对应 filteredSellers 的下标；-1=无高亮
const sellerActive = ref(-1)
// filteredSellers：按输入关键字过滤后的供应商列表；输入为空或正好等于已选名称时显示全部
const filteredSellers = computed(() => {
  // 去空白并转小写，搜索不区分大小写
  const kw = sellerKeyword.value.trim().toLowerCase()
  // 已选供应商的名称，用来判断输入框是不是「只回显选中项」的状态
  const selectedName = (sellerLabel.value || '').toLowerCase()
  // 没输关键字，或文字就是当前选中的供应商名：显示完整列表
  if (!kw || kw === selectedName) return seller.value
  // 否则只保留名称包含关键字的供应商
  return seller.value.filter((s: any) => (s.name || '').toLowerCase().includes(kw))
})
// openSeller：输入框获得焦点时展开下拉列表，并清掉上一次的键盘高亮
function openSeller() {
  // 展开列表
  sellerOpen.value = true
  // 每次展开都从无高亮开始，避免上次残留
  sellerActive.value = -1
}
// onSellerInput：输入文字时保持列表展开并重置键盘高亮；把文字删空等于清空供应商筛选
function onSellerInput() {
  // 边输入边展开
  sellerOpen.value = true
  // 输入变化后原来的高亮位置已失效
  sellerActive.value = -1
  // 输入框被删空且之前选了供应商：回到不按供应商筛选并重新取商品
  if (!sellerKeyword.value.trim() && sellerId.value) {
    // 供应商筛选 id 归零
    sellerId.value = 0
    // 重新按当前分类条件取商品
    onFilterChange()
  }
}
// closeSeller：收起下拉列表，并把输入框文字还原成当前选中的供应商名（未选则清空）
function closeSeller() {
  // 收起列表
  sellerOpen.value = false
  // 清掉键盘高亮
  sellerActive.value = -1
  // 输入框回显已选供应商名；没选供应商就显示占位提示
  sellerKeyword.value = sellerId.value ? sellerLabel.value : ''
}
// moveSeller：键盘上下键在过滤后的供应商列表里移动高亮项
function moveSeller(delta: number) {
  // 先确保列表是展开的
  if (!sellerOpen.value) sellerOpen.value = true
  // 可选项数量就是过滤后的供应商数量
  const total = filteredSellers.value.length
  // 没有可选项就不移动
  if (total <= 0) return
  // 从当前高亮加偏移量算出下一项
  let next = sellerActive.value + delta
  // 没有高亮时按方向从首项/末项开始
  if (sellerActive.value < 0) next = delta > 0 ? 0 : total - 1
  // 不能小于首项
  if (next < 0) next = 0
  // 不能超过末项
  if (next > total - 1) next = total - 1
  // 写回高亮位置
  sellerActive.value = next
}
// pickActiveSeller：回车时选中当前高亮项；没高亮就选第一条匹配的供应商
function pickActiveSeller() {
  // 高亮在某个供应商上：取对应供应商并选中
  if (sellerActive.value >= 0 && filteredSellers.value[sellerActive.value]) {
    // 选中高亮项
    pickSeller(Number(filteredSellers.value[sellerActive.value].id))
    // 结束
    return
  }
  // 没高亮但有匹配项时直接选第一条
  const first = filteredSellers.value[0]
  // 有匹配就选中
  if (first) pickSeller(Number(first.id))
}
// clearSeller：点输入框右侧 × 时清空已选供应商、恢复不按供应商筛选并收起列表
function clearSeller() {
  // 供应商筛选 id 归零
  sellerId.value = 0
  // 清空输入框文字
  sellerKeyword.value = ''
  // 清掉键盘高亮
  sellerActive.value = -1
  // 收起下拉列表
  sellerOpen.value = false
  // 重新按剩余筛选条件取商品（分类还在就继续按分类筛）
  onFilterChange()
}
// pickSeller：点某个供应商时写回 sellerId、输入框回显名称、收起列表并重新筛选商品
async function pickSeller(id: number) {
  // 转成数字，0 表示不按供应商筛选
  sellerId.value = Number(id) || 0
  // 选完立即收起列表
  sellerOpen.value = false
  // 清掉键盘高亮
  sellerActive.value = -1
  // 输入框回显选中的供应商名，清空筛选时恢复占位提示
  sellerKeyword.value = sellerId.value ? sellerLabel.value : ''
  // 复用原有筛选逻辑：重取总数与当前页商品
  await onFilterChange()
}
// 商品分类与按供应商取交集；只选一个时按该条件单独筛
const hasFilter = computed(() => !!(selectedCategory.value || sellerId.value))

const currentPage = ref(1)
// PAGE_SIZES：每页条数下拉，把原来的 48 改成 42，和海报单页容量对齐
const PAGE_SIZES = [24, 42, 96, 200]
// ADD_LIMIT：「添加分类全部」的单次上限，沿用原来的 2500，不改逻辑
const ADD_LIMIT = 2500
// pageSize：默认每页 42 条，「添加本页全部」按钮数量跟着它走，最后一页取剩余条数
const pageSize = ref(42)
// addScope：保留原变量，两个添加按钮只是把范围写回它，再复用原 addProducts
const addScope = ref<'page' | 'all'>('page')
const price = ref(1)
const cuname = ref('海报产品')
const totalProducts = ref(0)
const maxPage = computed(() => Math.max(1, Math.ceil(totalProducts.value / pageSize.value)))

const categoryProducts = ref<any[]>([])
const selectedProducts = ref<any[]>([])

const currentPosterPage = ref(1)

const priceEditDialogVisible = ref(false)
const currentEditProduct = ref<any>({})
const currentEditIndex = ref(-1)

const modalActive = ref(false)
// modalImg：大图预览弹窗里显示的图片（= 下载导出的那张截图的 dataURL）
const modalImg = ref('')
const previewLoading = ref(false)
// 预览缩放：1 = 适应窗口；previewBase 是「适应窗口」时的显示尺寸，放大以它为基准
const previewImg = ref<HTMLImageElement | null>(null)
const previewZoom = ref(1)
const previewBase = ref({ w: 0, h: 0 })
// previewImgStyle：放大后给图片显式宽高（并解除 max-width/max-height 限制），由外层容器滚动查看
const previewImgStyle = computed(() => {
  if (previewZoom.value === 1 || !previewBase.value.w) return {}
  return {
    width: Math.round(previewBase.value.w * previewZoom.value) + 'px',
    maxWidth: 'none',
    maxHeight: 'none'
  }
})
// onPreviewImgLoad：图片加载完量一次「适应窗口」的显示宽高，作为缩放基准
function onPreviewImgLoad() {
  const el = previewImg.value
  if (!el) return
  const rect = el.getBoundingClientRect()
  previewBase.value = { w: rect.width, h: rect.height }
}
// zoomPreview：按 0.5 步长缩放（0.5×–4×），1× 即适应窗口
function zoomPreview(delta: number) {
  previewZoom.value = Math.min(4, Math.max(0.5, Math.round((previewZoom.value + delta) * 10) / 10))
}
// togglePreviewZoom：点图片本体，在「适应窗口」与 200% 之间切换
function togglePreviewZoom() {
  previewZoom.value = previewZoom.value > 1 ? 1 : 2
}
// resetPreviewZoom：回到适应窗口
function resetPreviewZoom() {
  previewZoom.value = 1
}

const form = reactive({
  style: 'style9',
  name: '深圳市华宇创精密电子有限公司',
  subtitle: '专注电子连接器二十年，用心做好每一款产品 欢迎代理商|生产工厂|同行来电合作',
  columns: 6,
  gap: 18,
  posterWidth: 2480,
  posterHeight: 3588,
  topHeight: 426,
  contentHeight: 2988,
  bottomHeight: 300,
  footer: '公司地址：深圳市宝安区西乡街道水库路111号星宏科技园A栋 | 电话：0755-27575531  | 邮箱：twhoau@163.com',
  titleFontSize: 72,
  skuFontSize: 16,
  nameFontSize: 14,
  subtitleFontSize: 48,
  lianxisize: 40,
  footerFontSize: 32,
  qrCode: '',
  phone: '',
  email: '',
  website: '',
  mobile: '',
  address: ''
})

const styles = ref([
  { value: 'style9', label: '模板一', preview: 'linear-gradient(135deg, #ff7d00 0%, #c98f1a 100%)' },
  { value: 'style0', label: '模板二', preview: 'linear-gradient(135deg, #6fbcff 0%, #1a6fc9 100%)' },
  { value: 'style2', label: '供应商模板', preview: 'linear-gradient(135deg, #f5f7fa 0%, #e4e7ed 100%)' }
])

// 旧站「迷你预览」是固定 620×900 的框，海报按 620/画布宽 等比缩放
const MINI_W = 620
const miniScale = computed(() => MINI_W / form.posterWidth)

function toast(msg: string) {
  const el = document.createElement('div')
  el.textContent = msg
  el.style.cssText =
    'position:fixed;left:50%;top:18%;transform:translateX(-50%);background:rgba(17,24,39,.86);color:#fff;padding:11px 20px;border-radius:8px;z-index:99999;font-size:14.5px;max-width:80%;box-shadow:0 10px 30px rgba(0,0,0,.25)'
  document.body.appendChild(el)
  setTimeout(() => el.remove(), 2000)
}

async function api(url: string, params?: Record<string, any>) {
  return await $fetch<any>(url, { params })
}

// ---------- 分类 / 供应商 ----------
// 商品分类用「级联选择器」：点输入框展开两列面板，左列一级、右列二级；
// 点一级 = 按整棵子树筛，点二级 = 精确到子分类。
// cateLevel1：一级分类列表
const cateLevel1 = computed(() => (categories.value || []).map((c: any) => ({ id: Number(c.id), name: c.name })))
// childrenOf：按一级分类 id 取它的子分类（接口是「一级 + children」两层结构）
function childrenOf(id: number) {
  const hit = (categories.value || []).find((c: any) => Number(c.id) === Number(id))
  return ((hit && hit.children) || []).map((ch: any) => ({ id: Number(ch.id), name: ch.name }))
}
// cateNameOf：按一级分类 id 取名称（触发器回显用）
function cateNameOf(id: number) {
  return cateLevel1.value.find((c) => c.id === Number(id))?.name || ''
}
// cateLevel2：当前选中一级分类下的子分类（用于回显二级名称）
const cateLevel2 = computed(() => childrenOf(cateId1.value))
// cate2Name：二级分类名，结果条回显优先用它
const cate2Name = computed(() => cateLevel2.value.find((c) => c.id === Number(cateId2.value))?.name || '')
// cateLabel：触发器上显示的分类路径；未选一级时为空 → 退化成占位文案「请选择商品分类」
const cateLabel = computed(() => {
  if (!cateId1.value) return ''
  const l1 = cateNameOf(cateId1.value)
  if (!cateId2.value) return l1
  return [l1, cate2Name.value].filter(Boolean).join(' / ')
})
// toggleCate：点输入框展开/收起面板；展开时把右列定位到当前已选的一级分类
function toggleCate() {
  cateOpen.value = !cateOpen.value
  if (cateOpen.value) cateHoverId.value = Number(cateId1.value) || 0
}
// pickCate：选中一级（id2=0，按整棵子树筛）或二级分类；立即收起面板并重新筛选
function pickCate(id1: number, id2: number) {
  cateId1.value = Number(id1) || 0
  cateId2.value = Number(id2) || 0
  selectedCategory.value = cateId2.value || cateId1.value
  cateOpen.value = false
  onFilterChange()
}

// 结果条上回显当前筛选条件（分类名 / 供应商名），免得还要往回看两个下拉
const categoryLabel = computed(() => {
  if (!selectedCategory.value) return ''
  if (cate2Name.value) return cate2Name.value
  const l1 = cateLevel1.value.find((c) => c.id === Number(selectedCategory.value))
  return l1 ? `${l1.name}（全部）` : ''
})
const sellerLabel = computed(() => {
  const hit = seller.value.find((s) => Number(s.id) === Number(sellerId.value))
  return hit ? hit.name : ''
})
function fmtNum(n: number | string) {
  const v = Number(n || 0)
  return Number.isFinite(v) ? v.toLocaleString('en-US') : String(n)
}

async function fetchCategories() {
  try {
    const res = await api('/index/index/cate')
    categories.value = res?.data || []
  } catch (e) {
    toast('获取分类失败')
  }
}

async function fetchSellers() {
  try {
    const res = await api('/index/index/sellerlist')
    seller.value = res?.data || []
  } catch (e) {
    toast('获取供应商列表失败')
  }
}

// 筛选条件（分类/供应商）变化：回到第 1 页重取
async function onFilterChange() {
  selectedCategory.value = Number(selectedCategory.value) || 0
  sellerId.value = Number(sellerId.value) || 0
  currentPage.value = 1
  if (!hasFilter.value) {
    categoryProducts.value = []
    totalProducts.value = 0
    return
  }
  await Promise.all([fetchTotal(), fetchProducts()])
}

function clearFilter() {
  selectedCategory.value = 0
  // 级联选择器也要回到「全部」，否则触发器上还显示着旧分类
  cateId1.value = 0
  cateId2.value = 0
  cateOpen.value = false
  sellerId.value = 0
  // 清空供应商搜索框文字并收起列表，避免输入框还留着旧供应商名
  sellerKeyword.value = ''
  // 收起供应商下拉
  sellerOpen.value = false
  // 清掉键盘高亮
  sellerActive.value = -1
  currentPage.value = 1
  categoryProducts.value = []
  totalProducts.value = 0
  toast('已清空筛选条件')
}

async function fetchTotal() {
  if (!hasFilter.value) {
    totalProducts.value = 0
    return
  }
  try {
    const res = await api('/index/index/productFilterCount', { id: selectedCategory.value, seller_id: sellerId.value })
    totalProducts.value = Number(res?.data || 0)
  } catch (e) {
    totalProducts.value = categoryProducts.value.length
  }
}

async function fetchProducts() {
  if (!hasFilter.value) {
    categoryProducts.value = []
    return
  }
  try {
    const res = await api('/index/index/productFilter', {
      id: selectedCategory.value,
      seller_id: sellerId.value,
      page: currentPage.value,
      limit: pageSize.value
    })
    categoryProducts.value = res?.data || []
  } catch (e) {
    toast('获取产品失败')
    categoryProducts.value = []
  }
}

function turnPage(delta: number) {
  const p = Math.min(Math.max(1, currentPage.value + delta), maxPage.value)
  if (p === currentPage.value) return
  currentPage.value = p
  fetchProducts()
}

function onPageSizeChange() {
  currentPage.value = 1
  fetchProducts()
}

// appliedSellerId：当前已套用到海报上的供应商 id；0 表示未套用（按钮显示「套用供应商信息」）
const appliedSellerId = ref<number>(0)
// sellerInfoBaseline：套用前海报文案/样式的快照；点「取消套用」时用它原样恢复
const sellerInfoBaseline = ref<any>(null)

// snapshotSellerFields：只拷贝套用会改的字段，作为取消套用时恢复用的快照
function snapshotSellerFields() {
  // 逐个拷字段，避免把 reactive 表单整体存进快照
  return {
    // 海报主标题（公司名）
    name: form.name,
    // 副标题
    subtitle: form.subtitle,
    // 电话
    phone: form.phone,
    // 邮箱
    email: form.email,
    // 网址
    website: form.website,
    // 地址
    address: form.address,
    // 海报模板
    style: form.style
  }
}

// applySellerInfo：点「套用供应商信息」时切换——未套用就拉取供应商并写入海报，已套用就恢复套用前快照
async function applySellerInfo() {
  // 已处于套用状态：把快照写回表单并清状态，按钮变回「套用供应商信息」
  if (appliedSellerId.value) {
    // 有快照才恢复，避免异常情况下把表单清空
    if (sellerInfoBaseline.value) {
      // 把快照里的字段一次性写回 reactive 表单
      Object.assign(form, sellerInfoBaseline.value)
    }
    // 清掉快照和已套用 id，按钮状态回到未套用
    sellerInfoBaseline.value = null
    // 标记为未套用
    appliedSellerId.value = 0
    // 提示用户已还原
    toast('已取消套用供应商信息')
    // 结束，不再发请求
    return
  }
  // 没选供应商时无法套用
  if (!sellerId.value) {
    toast('请先选择供应商')
    return
  }
  try {
    // 拉取供应商信息（接口 code=1 时数据在 data）
    const info = await api('/index/index/getSellerInfo', { id: sellerId.value })
    // 取不到时用空对象兜底，下面每个字段都有默认值
    const sellerInfo = info?.data || {}
    // 成功拿到数据后再保存快照，失败不会污染快照
    sellerInfoBaseline.value = snapshotSellerFields()
    // 写入公司名
    form.name = sellerInfo.name || ''
    // 写入电话
    form.phone = sellerInfo.phone || ''
    // 写入邮箱
    form.email = sellerInfo.email || ''
    // 写入网址
    form.website = sellerInfo.website || ''
    // 写入地址
    form.address = sellerInfo.address || ''
    // 生成供应商副标题
    form.subtitle = `${sellerInfo.name || '供应商'}产品目录 - 欢迎代理商|生产工厂|同行来电合作`
    // 切到供应商模板样式
    form.style = 'style2'
    // 记下当前套用的供应商 id，按钮随之显示「取消套用供应商信息」
    appliedSellerId.value = sellerId.value
    // 提示已套用
    toast(`已套用供应商信息：${form.name || '（该供应商无名称）'}`)
  } catch (e) {
    // 请求失败只提示，不改任何表单字段
    toast('获取供应商信息失败')
  }
}

// ---------- 打开页面时载入「加入海报」的商品 ----------
// 运营/管理员在商品卡片上点「加入海报」会把商品存到服务器（saved_products），
// 打开本页时自动载入成已选；未登录或接口异常静默忽略，不打扰手工挑商品的人。
async function loadSavedProducts() {
  try {
    const res = await apiGet<any>('/api/goods/savedProducts')
    const list = Array.isArray(res) ? res : []
    if (!list.length) return
    const has = new Set(selectedProducts.value.map((p: any) => p.id))
    let added = 0
    list.forEach((p: any) => {
      if (p && p.id && !has.has(p.id)) {
        selectedProducts.value.push(p)
        has.add(p.id)
        added++
      }
    })
    if (added > 0) toast(`已载入 ${added} 个「加入海报」的商品`)
  } catch (e) {
    /* 未登录 / 接口异常：忽略 */
  }
}

// ---------- 已选产品 ----------
function isProductSelected(product: any) {
  return selectedProducts.value.some((p) => p.id === product.id)
}

function toggleProductSelection(product: any) {
  const idx = selectedProducts.value.findIndex((p) => p.id === product.id)
  if (idx >= 0) selectedProducts.value.splice(idx, 1)
  else selectedProducts.value.push({ ...product })
}

async function removeSelectedProduct1(product: any) {
  const index = selectedProducts.value.findIndex((p) => p.id === product.id)
  if (index >= 0) selectedProducts.value.splice(index, 1)
  const idx1 = categoryProducts.value.findIndex((p) => p.id === product.id)
  if (idx1 >= 0) categoryProducts.value.splice(idx1, 1)
  // 取消已选同样视为「移出海报」：服务器记录删掉，角标跟着减
  if (index >= 0) {
    try {
      await apiPost('/api/goods/removePoster', { id: product.id })
      await loadSite(true)
    } catch (e) {
      /* ignore */
    }
  }
}

// addProducts：把「本页」或「当前筛选下全部」商品加入已选；本页按当前分页整页加入，数量和按钮显示一致
async function addProducts() {
  // 默认取当前页已经渲染出来的商品列表
  let list = categoryProducts.value
  // 记录是否因为总数超过上限而被截断，稍后提示里要说明
  let capped = false
  // 只有「添加分类全部」才走重新拉全量的老逻辑
  if (addScope.value === 'all') {
    try {
      // 按当前分类/供应商请求，单次最多 ADD_LIMIT 条，和原来的「全部」完全一致
      const res = await api('/index/index/productFilter', {
        // 分类 id 沿用当前筛选，不另起一套口径
        id: selectedCategory.value,
        // 供应商 id 同样沿用当前筛选
        seller_id: sellerId.value,
        // 全量从第 1 页开始取
        page: 1,
        // 单次上限仍是原来的 ADD_LIMIT
        limit: ADD_LIMIT
      })
      // 用接口返回的全量列表覆盖本页列表
      list = res?.data || []
      // 筛选总数大于单次上限时，提示用户只取了前 ADD_LIMIT 条
      capped = totalProducts.value > ADD_LIMIT
    } catch (e) {
      // 接口失败直接提示并退出，不改动已选商品
      toast('获取产品失败')
      // 提前结束，避免继续用旧列表误加
      return
    }
  }
  // 「本页」直接用当前页列表：满页等于每页下拉值，末页就是剩余条数，和按钮上显示的数量一致
  // 计数器：本次真正新增了多少条
  let added = 0
  // 用 Set 记录已存在的 id，避免重复加入
  const has = new Set(selectedProducts.value.map((p) => p.id))
  // 逐个把不在已选里的商品追加进去
  list.forEach((product: any) => {
    // id 没出现过才算新增
    if (!has.has(product.id)) {
      // 复制一份再存，避免和商品网格里的对象互相影响
      selectedProducts.value.push({ ...product })
      // 同步写进 Set，防止同一批里后面重复
      has.add(product.id)
      // 新增计数加一
      added++
    }
  })
  // 最终提示：新增条数 + 被上限截断的说明
  toast(
    `已添加 ${added} 个产品` +
      // 只有「全部」被 ADD_LIMIT 截断时才补这句
      (capped ? `（该筛选共 ${fmtNum(totalProducts.value)} 个，仅取前 ${fmtNum(ADD_LIMIT)} 个）` : '')
  )
}

// addProductsByScope：两个添加类按钮共用；先记下本次范围，再复用原来的 addProducts 逻辑
async function addProductsByScope(scope: 'page' | 'all') {
  // 把按钮传来的「本页 / 分类全部」写回原变量，老逻辑照旧按它分支
  addScope.value = scope
  // 等待原添加流程跑完（含接口请求、去重和 toast）
  await addProducts()
}

// 「全部合并叠层」是一个状态开关：开=海报同型号只留一条，关=恢复完整已选，商品本身不会被删
const mergeStack = ref(false)
// toggleMergeStack：点按钮时翻转叠层状态；已选为空时按钮禁用，不会误触
function toggleMergeStack() {
  // 没有已选商品时直接退出，避免禁用状态下还出现「已合并」的空状态
  if (!selectedProducts.value.length) return
  // 取反即可，海报分组、分页、导出都读 posterProducts，会自动跟着变
  mergeStack.value = !mergeStack.value
}

// 同 glm（同型号不同叠层）只留一条，保留 id 最小的
function dedupeStack(list: any[]) {
  const merged: any[] = []
  const seen = new Map<string, any>()
  list.forEach((product) => {
    const glm = (product.glm || '').toString()
    if (glm === '') {
      merged.push(product)
      return
    }
    if (!seen.has(glm)) {
      seen.set(glm, product)
      merged.push(product)
      return
    }
    const cur = seen.get(glm)!
    if (product.id < cur.id) {
      const idx = merged.indexOf(cur)
      if (idx >= 0) merged[idx] = product
      seen.set(glm, product)
    }
  })
  return merged
}

// 已选（原始，不合并）与真正排到海报上的（合并后）分开：
// 海报预览、分页、导出全部走 posterProducts，所以合并只影响呈现，不动已选数据
const posterProducts = computed(() => (mergeStack.value ? dedupeStack(selectedProducts.value) : selectedProducts.value))
const mergedAwayCount = computed(() => selectedProducts.value.length - posterProducts.value.length)

// 删除 = 移出海报：本地移除的同时删掉服务器 saved_products 里那条，
// 并重拉站点配置刷新右侧浮动栏的「海报」角标（角标数就来自它）
async function removeSelectedProduct(index: number, id: any) {
  selectedProducts.value.splice(index, 1)
  try {
    await apiPost('/api/goods/removePoster', { id })
    await loadSite(true)
  } catch (e) {
    /* ignore */
  }
}

// clearSelected：清空已选并同步服务器；同时把叠层开关复位，避免禁用态还亮着
async function clearSelected() {
  // 没有已选商品时什么都不做
  if (!selectedProducts.value.length) return
  // 二次确认，避免误点把服务器记录也清掉
  if (!confirm('确定清空已选的商品？\n\n这会同时把它们从服务器的「已加入海报」列表里移除，下次打开本页不会再自动带进来。')) return
  // 本地先清空，界面立刻响应
  selectedProducts.value = []
  // 清空后叠层开关回到关闭，避免禁用状态下还显示「已合并」
  mergeStack.value = false
  // 海报页码回到第 1 页
  currentPosterPage.value = 1
  // 清掉搜索定位高亮，免得指向已不存在的商品
  locatedProduct.value = null
  try {
    await apiPost('/api/goods/clearSavedProducts')
    await loadSite(true)
    toast('已清空海报商品')
  } catch (e) {
    toast('清空失败，请重试')
  }
}

// ---------- 价格编辑 ----------
function openPriceEditor(product: any, index = -1) {
  currentEditProduct.value = product
  currentEditIndex.value = index
  priceEditDialogVisible.value = true
}

function savePriceEdit() {
  if (currentEditIndex.value >= 0) {
    selectedProducts.value[currentEditIndex.value].price = currentEditProduct.value.price
  }
  const inCate = categoryProducts.value.find((p) => p.id === currentEditProduct.value.id)
  if (inCate) inCate.price = currentEditProduct.value.price
  toast('价格更新成功')
  priceEditDialogVisible.value = false
}

// ---------- 海报上直接改价 / 删除 ----------
// 预览海报是 0.25 缩放的 2480 画布，按钮若放进海报内部会一并缩小到看不见，
// 因此覆盖层放在缩放之外，按 hover 到的 .plist 的视觉矩形定位；导出用的是隐藏的真实尺寸副本，不受影响。
// 覆盖层有两个来源：鼠标悬停（hoverProduct）与「搜索定位」（locatedProduct），悬停时优先显示悬停的。
const hoverProduct = ref<any>(null)
const hoverRect = ref({ x: 0, y: 0, w: 0, h: 0 })
const ACTS_W = 92

function onPosterHover(e: MouseEvent) {
  const el = (e.target as HTMLElement)?.closest?.('.mini-poster .plist') as HTMLElement | null
  if (!el) return
  const id = Number(el.getAttribute('data-id'))
  const product = currentPosterProducts.value.find((p: any) => p.id === id)
  if (!product) return
  const wrap = (e.currentTarget as HTMLElement).getBoundingClientRect()
  const r = el.getBoundingClientRect()
  hoverProduct.value = product
  hoverRect.value = {
    x: Math.round(r.left - wrap.left),
    y: Math.round(r.top - wrap.top),
    w: Math.round(r.width),
    h: Math.round(r.height)
  }
}
function onPosterLeave() {
  hoverProduct.value = null
}
const overlayProduct = computed(() => hoverProduct.value || locatedProduct.value)
// 定位（非悬停）时高亮用橙色虚线，和蓝色实线的悬停区分开
const locatedFocus = computed(() => !hoverProduct.value && !!locatedProduct.value)
const overlayRect = computed(() => (hoverProduct.value ? hoverRect.value : locatedRect.value))
const focusStyle = computed(() => ({
  left: overlayRect.value.x + 'px',
  top: overlayRect.value.y + 'px',
  width: overlayRect.value.w + 'px',
  height: overlayRect.value.h + 'px'
}))
const actsStyle = computed(() => ({
  left: Math.max(0, Math.min(overlayRect.value.x, MINI_W - ACTS_W)) + 'px',
  top: Math.max(0, overlayRect.value.y + 2) + 'px'
}))
// 详情浮窗跟着商品所在行，纵向夹在海报范围内，避免超出海报上下边界
const CARD_MAX_H = 360
const hoverCardTop = computed(() => {
  const posterH = form.posterHeight * miniScale.value
  return Math.round(Math.max(0, Math.min(overlayRect.value.y, Math.max(0, posterH - CARD_MAX_H))))
})
function editOverlayProduct() {
  const p = overlayProduct.value
  if (!p) return
  openPriceEditor(p, selectedProducts.value.findIndex((x) => x.id === p.id))
}
function deleteOverlayProduct() {
  const p = overlayProduct.value
  if (!p) return
  const i = selectedProducts.value.findIndex((x) => x.id === p.id)
  if (i >= 0) removeSelectedProduct(i, p.id)
  if (locatedProduct.value && locatedProduct.value.id === p.id) locatedProduct.value = null
  hoverProduct.value = null
}

// ---------- 搜索并定位（只在已加入海报的商品里找，命中后跳到它所在页并高亮） ----------
const searchKeyword = ref('')
const searchOpen = ref(false)
const locatedProduct = ref<any>(null)
const locatedRect = ref({ x: 0, y: 0, w: 0, h: 0 })

// 商品 id → 海报页码（合并后的呈现顺序），定位与结果列表都用它
const posterPageMap = computed(() => {
  const map = new Map<any, number>()
  posterPages.value.forEach((groups, i) => {
    ;(groups || []).forEach((g: any) => {
      ;(g.products || []).forEach((p: any) => {
        if (!map.has(p.id)) map.set(p.id, i + 1)
      })
    })
  })
  return map
})
function findPosterPageOf(id: any) {
  return posterPageMap.value.get(id) || 1
}

function matchKeyword(product: any, kw: string) {
  return (product.name || '').toLowerCase().includes(kw) || (product.sku || '').toLowerCase().includes(kw)
}

const searchResults = computed(() => {
  const kw = searchKeyword.value.trim().toLowerCase()
  if (!kw) return []
  return posterProducts.value
    .filter((p: any) => matchKeyword(p, kw))
    .map((p: any) => ({ id: p.id, product: p, page: findPosterPageOf(p.id), no: getGlmNumber(p.id) }))
})

// 命中但被「合并同型号（叠层）」合并掉的：提醒用户取消勾选后即可定位
const searchHiddenCount = computed(() => {
  const kw = searchKeyword.value.trim().toLowerCase()
  if (!kw || !mergeStack.value) return 0
  const visible = new Set(posterProducts.value.map((p: any) => p.id))
  return selectedProducts.value.filter((p: any) => !visible.has(p.id) && matchKeyword(p, kw)).length
})

const searchListVisible = computed(() => searchOpen.value && !!searchKeyword.value.trim())

function onSearchBlur() {
  // 结果行用 @mousedown.prevent，不会触发 blur；这里的延时只为「点到别处」时收起列表
  setTimeout(() => (searchOpen.value = false), 120)
}
function closeSearch() {
  searchOpen.value = false
}
function clearSearch() {
  searchKeyword.value = ''
  searchOpen.value = false
}
function clearLocate() {
  locatedProduct.value = null
}

// 定位：把该商品所在页切过来，再按它渲染出来的 .plist 位置画高亮（矩形同样在缩放之外）
async function locateProduct(product: any) {
  if (!product) return
  locatedProduct.value = product
  searchOpen.value = false
  await resyncLocated()
  toast(`已定位到「${product.sku || product.name || ''}」（第 ${findPosterPageOf(product.id)} 页 / 编号 ${getGlmNumber(product.id)}）`)
}
function locateFirstMatch() {
  if (!searchResults.value.length) {
    toast(searchHiddenCount.value > 0 ? '匹配到的商品被「合并同型号」隐藏了' : '海报里没有匹配的商品')
    return
  }
  locateProduct(searchResults.value[0].product)
}
async function resyncLocated() {
  const p = locatedProduct.value
  if (!p) return
  if (!posterProducts.value.some((x: any) => x.id === p.id)) {
    locatedProduct.value = null
    return
  }
  const page = findPosterPageOf(p.id)
  if (page !== currentPosterPage.value) currentPosterPage.value = page
  await nextTick()
  measureLocated(p.id)
}
function measureLocated(id: any) {
  const wrap = document.querySelector('.mini-preview-wrap') as HTMLElement | null
  const el = document.querySelector(`.mini-poster .plist[data-id="${id}"]`) as HTMLElement | null
  if (!wrap || !el) return
  const wr = wrap.getBoundingClientRect()
  const r = el.getBoundingClientRect()
  locatedRect.value = {
    x: Math.round(r.left - wr.left),
    y: Math.round(r.top - wr.top),
    w: Math.round(r.width),
    h: Math.round(r.height)
  }
}
// 版式/分页变化后，定位的商品可能换页或换位置，跟着重算（watch 见文件末尾，posterPages 声明之后）
function onWindowResize() {
  if (locatedProduct.value) measureLocated(locatedProduct.value.id)
}

// ---------- 分组 / 分页 ----------
const groupedProducts = computed(() => {
  if (!posterProducts.value || posterProducts.value.length === 0) return []
  const groups: Record<string, any> = {}
  posterProducts.value.forEach((product) => {
    const key = product.cate_id + (product.is_main_category ? '_main' : '')
    if (!groups[key]) groups[key] = { cate_name: product.cate_name, products: [], is_main_category: !!product.is_main_category, product_count: 0 }
    groups[key].products.push(product)
    groups[key].product_count++
  })
  return Object.values(groups).sort((a: any, b: any) => {
    if (!a.is_main_category && b.is_main_category) return 1
    if (a.is_main_category && !b.is_main_category) return -1
    return b.product_count - a.product_count
  })
})

// cardHeight：卡片实际高度（分页要用）。图片区固定为原图比例 935:650（≈1.44）后，
// 卡片高度不再由滑杆决定，而是「卡片宽 ÷ 1.44 + 文字区固定高」随列数变化，
// 所以这里按与 CSS 相同的公式算一份（改卡片样式时两处要同步）：
//   图片区 = 卡片宽 / (935/650)；文字区 = 料号(1.3em) + 商品名 2 行(2.5em) + 包装(1.3em)
//   + 三个 2px 外边距 + 三个 6px 行间距 + 卡片 8px 下内边距
const IMG_RATIO = 935 / 650
const cardHeight = computed(() => {
  const cols = Math.max(2, Number(form.columns) || 6)
  const gap = Number(form.gap) || 0
  const contentWidth = (Number(form.posterWidth) || 2480) - 60 // 内容区左右各 30px 内边距
  const cardWidth = (contentWidth - (cols - 1) * gap) / cols
  const textHeight =
    1.3 * (Number(form.skuFontSize) || 16) +
    2.5 * (Number(form.nameFontSize) || 14) +
    1.3 * 12.5 +
    3 * 2 +
    3 * 6 +
    8
  return Math.round(cardWidth / IMG_RATIO + textHeight)
})

// contentAvailHeight：内容区真实可用高度，与 PosterBody 里的 --content-h 同口径：
// 海报总高 − 页头高 − 页脚高（模板一/二被主题写死成 426 / 302，其余模板用表单里的值）
const contentAvailHeight = computed(() => {
  const fixedHeader = form.style === 'style9' || form.style === 'style0'
  const top = fixedHeader ? 426 : Number(form.topHeight) || 0
  const bom = fixedHeader ? 302 : Number(form.bottomHeight) || 0
  return Math.max(0, (Number(form.posterHeight) || 0) - top - bom)
})

const productsPerPosterPage = computed(() => {
  const columns = form.columns
  const rowHeight = cardHeight.value + form.gap
  // 内容区上下各 30px 内边距
  const availableHeight = contentAvailHeight.value - 60
  const rows = Math.max(1, Math.floor(availableHeight / rowHeight))
  return columns * rows
})

const totalPosterPages = computed(() => {
  const columns = form.columns
  if (selectedProducts.value.length === 0) return 1
  const perPage = productsPerPosterPage.value
  const threshold = Math.floor(perPage * 1)
  let totalPages = 0
  let currentPageCount = 0
  let currentPageGroups: string[] = []
  let currentPageGroupCount = 0

  const processGroup = (group: any) => {
    let remaining = [...group.products]
    while (remaining.length > 0) {
      if (currentPageGroupCount >= 3) {
        totalPages++
        currentPageCount = 0
        currentPageGroups = []
        currentPageGroupCount = 0
        continue
      }
      const capacity = perPage - currentPageCount
      if (capacity <= 0) {
        totalPages++
        currentPageCount = 0
        currentPageGroups = []
        currentPageGroupCount = 0
        continue
      }
      let takeCount = Math.min(capacity, remaining.length)
      if (currentPageCount > 0 && currentPageCount + takeCount > threshold && remaining.length > takeCount) {
        const remainingInRow = columns - (currentPageCount % columns)
        if (remainingInRow < columns && takeCount > remainingInRow) takeCount = remainingInRow
      }
      if (takeCount > 0 && !currentPageGroups.includes(group.cate_name)) {
        currentPageGroupCount++
        currentPageGroups.push(group.cate_name)
      }
      currentPageCount += takeCount
      remaining = remaining.slice(takeCount)
      if (remaining.length === 0) break
      if (currentPageCount >= perPage || (currentPageCount >= threshold && remaining.length > 0)) {
        totalPages++
        currentPageCount = 0
        currentPageGroups = []
        currentPageGroupCount = 0
      }
    }
  }

  for (const group of groupedProducts.value) processGroup(group)
  if (currentPageCount > 0) totalPages++
  return Math.max(1, totalPages)
})

// 分页算法：把（合并后的）呈现商品切成若干页。抽成独立 computed 是为了让「搜索定位」能算出某商品在第几页；
// 切页规则与原来的 currentPosterGroups 逐字一致，只是把 allPages 暴露出来。
const posterPages = computed<any[][]>(() => {
  if (groupedProducts.value.length === 0) return [[]]
  const perPage = productsPerPosterPage.value
  const threshold = Math.floor(perPage * 1)
  const columns = form.columns
  const maxGroupsPerPage = 3

  if (selectedProducts.value.length <= perPage && groupedProducts.value.length <= maxGroupsPerPage) {
    return [groupedProducts.value.map((g: any) => ({ cate_name: g.cate_name, products: g.products }))]
  }

  const allPages: any[] = []
  let currentPageGroups: any[] = []
  let currentPageProductCount = 0
  let currentPageGroupCount = 0

  for (const group of groupedProducts.value as any[]) {
    let remaining = [...group.products]
    while (remaining.length > 0) {
      if (currentPageGroupCount >= maxGroupsPerPage) {
        allPages.push([...currentPageGroups])
        currentPageGroups = []
        currentPageProductCount = 0
        currentPageGroupCount = 0
      }
      if (currentPageProductCount >= perPage) {
        allPages.push([...currentPageGroups])
        currentPageGroups = []
        currentPageProductCount = 0
        currentPageGroupCount = 0
      }
      const remainingCapacity = perPage - currentPageProductCount
      if (currentPageProductCount >= threshold && currentPageProductCount > 0) {
        allPages.push([...currentPageGroups])
        currentPageGroups = []
        currentPageProductCount = 0
        currentPageGroupCount = 0
        continue
      }
      let takeCount = Math.min(remainingCapacity, remaining.length)
      if (currentPageProductCount > 0) {
        const pos = currentPageProductCount % columns
        if (pos > 0) {
          const remainingInRow = columns - pos
          if (remainingCapacity <= remainingInRow) {
            allPages.push([...currentPageGroups])
            currentPageGroups = []
            currentPageProductCount = 0
            currentPageGroupCount = 0
            continue
          }
          takeCount = Math.min(takeCount, remainingCapacity - remainingInRow)
        }
      }
      if (takeCount === 0) {
        allPages.push([...currentPageGroups])
        currentPageGroups = []
        currentPageProductCount = 0
        currentPageGroupCount = 0
        continue
      }
      const forPage = remaining.slice(0, takeCount)
      const isNew = !currentPageGroups.some((g) => g.cate_name === group.cate_name)
      if (isNew) {
        currentPageGroupCount++
        currentPageGroups.push({ cate_name: group.cate_name, products: forPage })
      } else {
        const existing = currentPageGroups.find((g) => g.cate_name === group.cate_name)
        if (existing) existing.products.push(...forPage)
      }
      currentPageProductCount += forPage.length
      remaining = remaining.slice(takeCount)
      if (remaining.length === 0) break
      if (currentPageProductCount >= threshold && remaining.length > 0) {
        allPages.push([...currentPageGroups])
        currentPageGroups = []
        currentPageProductCount = 0
        currentPageGroupCount = 0
      }
    }
  }
  if (currentPageGroups.length > 0) allPages.push(currentPageGroups)
  if (allPages.length === 0) allPages.push([])
  return allPages
})

const currentPosterGroups = computed(() => {
  const pages = posterPages.value
  const idx = Math.min(currentPosterPage.value - 1, pages.length - 1)
  return pages[idx] || []
})

const currentPosterProducts = computed(() => currentPosterGroups.value.flatMap((g: any) => g.products))

const glmGroupedProducts = computed(() => {
  if (!posterProducts.value || posterProducts.value.length === 0) return []
  const groups: Record<string, any> = {}
  posterProducts.value.forEach((product) => {
    const glm = product.glm || ''
    if (glm === '') {
      groups[`empty_glm_${product.id}`] = { glm: '', products: [product], count: 1 }
    } else {
      if (!groups[glm]) groups[glm] = { glm, products: [], count: 0 }
      groups[glm].products.push(product)
      groups[glm].count++
    }
  })
  return Object.values(groups)
})

const glmNumberMap = computed(() => {
  const map: Record<string, string> = {}
  let groupIndex = 1
  ;(glmGroupedProducts.value as any[]).forEach((group) => {
    if (group.products.length === 1) map[group.products[0].id] = `${groupIndex}`
    else group.products.forEach((p: any, i: number) => (map[p.id] = `${groupIndex}-${i + 1}`))
    groupIndex++
  })
  return map
})

function getGlmNumber(id: any) {
  return glmNumberMap.value[id] || '0-0'
}

function handlePosterPageChange(page: number) {
  const valid = Math.max(1, Math.min(page, totalPosterPages.value))
  currentPosterPage.value = valid
  hoverProduct.value = null
  // 手动翻页后，搜索定位的高亮只在「目标商品还在这一页」时保留，否则收起
  const located = locatedProduct.value
  if (located) {
    if (findPosterPageOf(located.id) !== valid) locatedProduct.value = null
    else nextTick(() => measureLocated(located.id))
  }
}

// ---------- 样式 ----------
const headerBackground = computed(() => {
  switch (form.style) {
    case 'style0':
      return '#1c4b83'
    case 'style1':
      return 'linear-gradient(135deg, #0f4c81 0%, #1a6fc9 100%)'
    case 'style2':
      return '#ffffff'
    default:
      return '#0f4c81'
  }
})
const headerTextColor = computed(() => (['style1'].includes(form.style) ? '#fff' : '#333'))
const headerTextShadow = computed(() => (['style1'].includes(form.style) ? '2px 2px 4px rgba(0,0,0,0.3)' : 'none'))
const headerDividerColor = computed(() => (['style1'].includes(form.style) ? 'rgba(255,255,255,0.5)' : 'rgba(0,0,0,0.1)'))
const footerBackground = computed(() => {
  switch (form.style) {
    case 'style1':
      return 'rgba(0,0,0,0.8)'
    case 'style2':
      return '#ffffff'
    default:
      return 'rgba(0,0,0,0.8)'
  }
})
const footerTextColor = computed(() => (['style1'].includes(form.style) ? '#fff' : '#333'))
const footerDividerColor = computed(() => (['style1'].includes(form.style) ? 'rgba(255,255,255,0.3)' : 'rgba(0,0,0,0.1)'))

// ---------- 二维码 ----------
async function onQrUpload(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (!file) return
  const fd = new FormData()
  fd.append('file', file)
  try {
    const res = await $fetch<any>('/api/common/uploadFile', { method: 'POST', body: fd })
    const url = res?.data?.url
    if (url) form.qrCode = url
    else toast(res?.msg || '上传失败')
  } catch (err) {
    toast('上传失败')
  }
}

// ---------- 大图预览 ----------
// view：大图预览。原来是把预览 DOM 克隆进弹窗，页面字体/图片裁切会跟导出图不一样；
// 现在直接跑一次导出用的 html2canvas，把结果图显示出来 —— 预览看到的就是下载到的
async function view() {
  if (currentPosterProducts.value.length === 0) {
    toast('当前页没有产品')
    return
  }
  if (!posterEl.value) return
  previewLoading.value = true
  modalImg.value = ''
  modalActive.value = true
  // 每次打开都回到「适应窗口」，并清掉上一次量到的基准尺寸
  previewZoom.value = 1
  previewBase.value = { w: 0, h: 0 }
  try {
    const canvas = await renderPosterCanvas()
    modalImg.value = canvas.toDataURL('image/jpeg', 0.95)
  } catch (err: any) {
    toast('预览生成失败: ' + (err?.message || err))
    modalActive.value = false
  } finally {
    previewLoading.value = false
  }
}
function closePreview() {
  modalActive.value = false
  previewZoom.value = 1
}

// ---------- 导出 ----------
// html2canvas 默认 imageTimeout=15s：批量时一页 48 张图经常来不及，超时后它会把没加载完的图
// 直接画成空白（线上表现为「海报上没商品图」）。所以导出一律 imageTimeout:0（不放弃、一直等），
// 再配合「先预热 + 等解码」保证绘制时每张图都已就绪。
const H2C_OPTS = { scale: 1, logging: false, useCORS: true, backgroundColor: null, imageTimeout: 0 } as const

// 把待画的所有图片先并发加载进浏览器缓存（限并发 6），避免截图时边下边画
async function preloadImages(urls: (string | undefined)[], concurrency = 6) {
  const list = Array.from(new Set(urls.filter(Boolean) as string[]))
  if (list.length === 0) return
  let cursor = 0
  const worker = async () => {
    while (cursor < list.length) {
      const url = list[cursor++]
      await new Promise<void>((resolve) => {
        const img = new Image()
        img.onload = () => {
          // decode 完成才代表「能立刻画出来」，否则 html2canvas 画到未解码的图就是空白
          if (typeof img.decode === 'function') img.decode().then(() => resolve()).catch(() => resolve())
          else resolve()
        }
        img.onerror = () => resolve()
        img.src = url
      })
    }
  }
  await Promise.all(Array.from({ length: Math.min(concurrency, list.length) }, () => worker()))
}

// 等这一页的图片真正可用：complete + naturalWidth>0，再等 decode 完成
async function waitImages(root: HTMLElement) {
  const imgs = Array.from(root.querySelectorAll('img')) as HTMLImageElement[]
  await Promise.all(
    imgs.map(async (img) => {
      if (!img.getAttribute('src')) return
      const ready = () => img.complete && img.naturalWidth > 0
      if (!ready()) {
        await new Promise<void>((resolve) => {
          let settled = false
          const done = () => {
            if (settled) return
            settled = true
            resolve()
          }
          img.addEventListener('load', done, { once: true })
          img.addEventListener('error', done, { once: true })
          // 已经 complete 但 naturalWidth=0（上次加载失败）→ 重设 src 强制重取一次
          if (img.complete) {
            const src = img.src
            img.src = ''
            img.src = src
          }
          setTimeout(done, 20000)
        })
      }
      if (typeof img.decode === 'function') await img.decode().catch(() => {})
    })
  )
}

// renderPosterCanvas：把隐藏的真实尺寸海报（.preview-container .poster，导出专用那份）截成 canvas。
// 大图预览和「下载当前页」都走它，保证两者是同一张图（预览即下载效果）。
async function renderPosterCanvas() {
  const { default: html2canvas } = await import('html2canvas')
  await preloadImages(currentPosterProducts.value.map((p: any) => p.image))
  if (posterEl.value) await waitImages(posterEl.value)
  // 给浏览器一点时间把背景图（商品图现在是 background-image）真正画进合成层
  await new Promise((r) => setTimeout(r, 300))
  return await html2canvas(posterEl.value as HTMLElement, H2C_OPTS)
}

async function downloadCurrentPoster() {
  if (currentPosterProducts.value.length === 0) {
    toast('当前页没有产品')
    return
  }
  if (!posterEl.value) return
  loading.value = true
  try {
    const canvas = await renderPosterCanvas()
    const link = document.createElement('a')
    link.download = `${form.name || 'poster'}_${currentPosterPage.value}.jpg`
    link.href = canvas.toDataURL('image/jpeg', 0.95)
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    toast('海报下载成功')
  } catch (err: any) {
    toast('海报生成失败: ' + (err?.message || err))
  } finally {
    loading.value = false
  }
}

async function generateAllPosters() {
  if (selectedProducts.value.length === 0) {
    toast('请至少选择一个产品')
    return
  }
  if (!posterEl.value) return
  batchGenerateLoading.value = true
  try {
    const { default: html2canvas } = await import('html2canvas')
    const { default: JSZip } = await import('jszip')
    const zip = new JSZip()
    const folder = zip.folder('posters')!
    const original = currentPosterPage.value
    batchTotal.value = totalPosterPages.value
    // 先把所有页要用的商品图一次性预热进缓存：之后逐页截图都能命中缓存，
    // 不会再出现「图还没加载完就画下来 → 海报上没商品图」
    await preloadImages(posterProducts.value.map((p: any) => p.image))
    for (let page = 1; page <= totalPosterPages.value; page++) {
      batchPage.value = page
      currentPosterPage.value = page
      await nextTick()
      await waitImages(posterEl.value)
      await new Promise((r) => setTimeout(r, 150))
      const canvas = await html2canvas(posterEl.value, H2C_OPTS)
      const data = canvas.toDataURL('image/jpeg', 0.9).split(',')[1]
      folder.file(`${form.name || 'poster'}_${page}.jpg`, data, { base64: true })
    }
    currentPosterPage.value = original
    const content = await zip.generateAsync({ type: 'blob' })
    const link = document.createElement('a')
    link.href = URL.createObjectURL(content)
    link.download = `${form.name || 'posters'}.zip`
    link.click()
    toast(`成功生成${totalPosterPages.value}页海报`)
  } catch (err: any) {
    toast('生成Zip失败: ' + (err?.message || err))
  } finally {
    batchGenerateLoading.value = false
    batchPage.value = 0
  }
}

// ---------- 拖拽排序（仅在预览海报上进行）----------
let previewSortable: any = null

async function initPreviewSortable() {
  const content = document.querySelector('.mini-preview .content')
  if (!content) return
  const { default: Sortable } = await import('sortablejs')
  if (previewSortable) previewSortable.destroy()
  previewSortable = new Sortable(content, {
    animation: 150,
    ghostClass: 'sortable-ghost',
    handle: '.plist',
    filter: '.cate-header',
    draggable: '.plist',
    onEnd: (evt: any) => {
      if (evt.oldIndex === evt.newIndex) return
      const pageBefore = currentPosterPage.value
      const els = Array.from(content.querySelectorAll('.plist'))
      const ids = els.map((el) => parseInt(el.getAttribute('data-id') || '0'))
      // 按「本页可见商品在已选里的原始位置」作为槽位，把拖拽后的顺序写回这些槽位。
      // 这样勾了「合并同型号」时（可见商品比槽位少）也不会错位，被合并掉的不受影响。
      const all = [...selectedProducts.value]
      const slots = ids
        .map((id) => all.findIndex((p) => p.id === id))
        .filter((i) => i >= 0)
        .sort((a, b) => a - b)
      const moved = ids.map((id) => all.find((p) => p.id === id)).filter(Boolean) as any[]
      const next = [...all]
      slots.forEach((slot, i) => {
        if (moved[i]) next[slot] = moved[i]
      })
      selectedProducts.value = next
      currentPosterPage.value = pageBefore
      toast(`第${pageBefore}页产品顺序已更新`)
    }
  })
}

watch(
  selectedProducts,
  () => {
    hoverProduct.value = null
    nextTick(() => {
      initPreviewSortable()
    })
  },
  { deep: true }
)

watch(totalPosterPages, (n) => {
  if (currentPosterPage.value > n) currentPosterPage.value = Math.max(1, n)
})

// 版式（列数/间距/尺寸）或分页变化后，定位的商品可能换页或换位置，跟着重算
watch(posterPages, () => {
  if (locatedProduct.value) resyncLocated()
})

onMounted(async () => {
  fetchCategories()
  fetchSellers()
  loadSavedProducts()
  setTimeout(() => {
    initPreviewSortable()
  }, 500)
  window.addEventListener('resize', onWindowResize)
})

onUnmounted(() => {
  window.removeEventListener('resize', onWindowResize)
})
</script>

<style scoped>
/* 版面复刻旧站 app/index/view/default/index/poster.html：
   .main-content / .config-panel / .preview-panel / .mini-preview* / .product-* /
   .batch-controls / .selected-* / .controls 等类名与样式来自页面级 poster.css（只读，不改）。
   这里只补「旧站用 Element Plus、本页用原生控件」的观感差异。 */
.ps-page {
  padding: 16px 0 40px;
}

/* 标题条（旧站为 .header，避免与站点全局 .header 冲突改用自有类名） */
.ps-header {
  display: flex;
  align-items: center;
  margin: 0 0 16px;
  padding-left: 12px;
  border-left: 4px solid #409eff;
}
.ps-header span {
  font-size: 20.5px;
  font-weight: 700;
  color: #303133;
}

/* 两栏：左配置自适应，右预览固定 640px */
.ps-page .main-content {
  align-items: flex-start;
  padding: 0 0 20px;
}
.ps-page .config-panel {
  min-width: 0;
}
.ps-page .preview-panel {
  flex: none;
}
.ps-page .preview-title {
  margin: 0 0 16px;
  font-size: 17.5px;
  font-weight: 700;
}

/* ---- 海报内搜索定位 ---- */
.ps-search {
  position: relative;
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  margin: 0 0 14px;
  padding: 10px 12px;
  background: #f7f9fc;
  border: 1px solid #e6ebf2;
  border-radius: 6px;
}
.ps-search-box {
  display: flex;
  align-items: center;
  flex: 1 1 220px;
  min-width: 180px;
  height: 32px;
  padding: 0 8px;
  box-sizing: border-box;
  background: #fff;
  border: 1px solid #dcdfe6;
  border-radius: 4px;
}
.ps-search-box:focus-within {
  border-color: #409eff;
}
.ps-search-box > i {
  flex: none;
  margin-right: 6px;
  font-size: 14.5px;
  color: #a8abb2;
}
.ps-search-in {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  background: none;
  font-size: 13.5px;
  color: #303133;
}
.ps-search-x {
  flex: none;
  padding: 0 2px;
  border: none;
  background: none;
  font-size: 16.5px;
  line-height: 1;
  color: #c0c4cc;
  cursor: pointer;
}
.ps-search-x:hover {
  color: #909399;
}
.ps-search-num {
  font-size: 12.5px;
  color: #909399;
}
.ps-search-list {
  position: absolute;
  left: 12px;
  right: 12px;
  top: calc(100% - 8px);
  z-index: 8;
  max-height: 300px;
  overflow-y: auto;
  padding: 4px;
  background: #fff;
  border: 1px solid #e0e6ef;
  border-radius: 6px;
  box-shadow: 0 12px 28px rgba(15, 40, 70, 0.16);
}
.ps-search-empty {
  padding: 12px;
  font-size: 12.5px;
  line-height: 1.6;
  color: #909399;
}
.ps-search-row {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  padding: 6px;
  border: none;
  background: none;
  border-radius: 4px;
  text-align: left;
  font-size: 12.5px;
  color: #5b6570;
  cursor: pointer;
}
.ps-search-row:hover,
.ps-search-row.on {
  background: #f0f7ff;
}
.ps-search-thumb {
  flex: none;
  width: 34px;
  height: 34px;
  object-fit: contain;
  background: #f5f7fa;
  border: 1px solid #eef2f6;
  border-radius: 3px;
}
.ps-search-txt {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}
.ps-search-txt b {
  font-size: 12.5px;
  font-weight: 600;
  color: #1f2329;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ps-search-txt i {
  font-style: normal;
  font-size: 11.5px;
  color: #909399;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ps-search-meta {
  flex: none;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 2px;
  font-size: 11.5px;
  color: #909399;
}
.ps-search-meta em {
  font-style: normal;
  font-weight: 600;
  color: #409eff;
}
.ps-search-meta u {
  text-decoration: none;
}
.ps-search-more {
  padding: 6px 12px;
  font-size: 11.5px;
  color: #909399;
}

/* ---- Tab（el-tabs 下划线式）---- */
.pt-tabs {
  display: flex;
  border-bottom: 2px solid #e4e7ed;
  margin-bottom: 20px;
}
.pt-tab {
  position: relative;
  margin-right: 32px;
  padding: 0 4px 10px;
  border: none;
  background: none;
  font-size: 15.5px;
  color: #303133;
  cursor: pointer;
}
.pt-tab:hover {
  color: #409eff;
}
.pt-tab.on {
  color: #409eff;
}
.pt-tab.on::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: -2px;
  height: 2px;
  background: #409eff;
}

/* ---- 表单行（el-form label-width 120 + 控件占满）---- */
.fm-item {
  display: flex;
  align-items: center;
  margin-bottom: 18px;
}
.fm-item-top {
  align-items: flex-start;
}
.fm-item > label {
  flex: none;
  width: 140px;
  padding-right: 12px;
  box-sizing: border-box;
  text-align: right;
  font-size: 14.5px;
  font-weight: 700;
  color: #606266;
}
.fm-ctl {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 10px;
}
.fm-ctl-block {
  display: block;
}
/* 一行里控件 + 按钮：输入框可压缩，按钮不换行不被挤扁 */
.fm-ctl .pt-input {
  min-width: 0;
}
.fm-ctl > .pt-btn {
  flex: none;
  white-space: nowrap;
}
/* ---- 商品分类级联选择器（点输入框展开「一级 → 二级」两列面板）---- */
.cc {
  position: relative;
  flex: 1 1 0;
  min-width: 0;
}
.cc-trigger {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  height: 32px;
  padding: 0 10px;
  background: #fff;
  border: 1px solid #dcdfe6;
  border-radius: var(--r-sm);
  cursor: pointer;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.cc-trigger:hover {
  border-color: #c0c4cc;
}
.cc.is-open .cc-trigger {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 3px rgba(10, 111, 214, 0.12);
}
.cc-trigger-text {
  flex: 1;
  min-width: 0;
  text-align: left;
  font-size: 13.5px;
  color: #303133;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.cc-trigger-text.is-empty {
  color: #a8abb2;
}
.cc-trigger-arrow {
  flex: none;
  font-size: 12px;
  color: #a8abb2;
  transition: transform 0.2s;
}
.cc.is-open .cc-trigger-arrow {
  transform: rotate(180deg);
}
/* 点面板外收起用的透明遮罩（低于面板、高于页面其它内容） */
.cc-mask {
  position: fixed;
  inset: 0;
  z-index: 30;
}
.cc-panel {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  z-index: 31;
  display: flex;
  background: #fff;
  border: 1px solid #e4e7ed;
  border-radius: var(--r-sm);
  box-shadow: var(--sh-hover);
  overflow: hidden;
}
.cc-col {
  width: 240px;
  max-height: 300px;
  overflow-y: auto;
  padding: 6px 0;
}
/* 右列与左列之间只一条细线，观感同后台级联面板 */
.cc-col-l2 {
  border-left: 1px solid #e4e7ed;
}
.cc-item {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  padding: 0 10px;
  height: 34px;
  background: none;
  border: 0;
  cursor: pointer;
  text-align: left;
  font-size: 13.5px;
  color: #303133;
}
.cc-item.is-hover {
  background: #f5f7fa;
}
.cc-item.is-hover .cc-name {
  color: var(--c-accent);
  font-weight: 600;
}
.cc-name {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
/* 单选圆点：未选中是空心灰圈，选中填充主色并带白心 */
.cc-dot {
  flex: none;
  width: 14px;
  height: 14px;
  border: 1px solid #dcdfe6;
  border-radius: 50%;
  box-sizing: border-box;
  background: #fff;
}
.cc-dot.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent);
  box-shadow: inset 0 0 0 3px #fff;
}
.cc-next {
  flex: none;
  font-size: 12px;
  color: #c0c4cc;
}
.cc-tip {
  padding: 10px;
  font-size: 13px;
  color: #a8abb2;
}
/* ---- 供应商可搜索下拉（外观对齐旧站 el-cascader filterable）---- */
/* 只做相对定位；抬高 z-index 只放在「下拉展开时」，否则会影响商品分类级联面板的层级 */
.seller-input-wrap {
  position: relative;
}
/* 供应商下拉展开时把输入框抬到遮罩之上，保证还能继续点击/输入 */
.seller-select.is-open .seller-input-wrap {
  z-index: 32;
}
.seller-input {
  width: 100%;
  height: 32px;
  padding: 0 50px 0 11px;
  border: 1px solid #dcdfe6;
  border-radius: var(--r-sm);
  background: #fff;
  outline: none;
  box-sizing: border-box;
  font-size: 14.5px;
  color: #303133;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.seller-input::placeholder {
  color: #c0c4cc;
}
.seller-input:hover {
  border-color: #c0c4cc;
}
.seller-input:focus,
.cc.is-open .seller-input {
  border-color: #409eff;
  box-shadow: 0 0 0 3px rgba(64, 158, 255, 0.12);
}
/* 右侧箭头：旧站是向上小箭头，列表展开时旋转 180° */
.seller-arrow {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  font-size: 12px;
  color: #c0c4cc;
  pointer-events: none;
  transition: transform 0.2s;
}
/* 清空按钮：放在箭头左边，有内容时才出现 */
.seller-clear {
  position: absolute;
  right: 26px;
  top: 50%;
  transform: translateY(-50%);
  width: 18px;
  height: 18px;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: #c0c4cc;
  color: #fff;
  font-size: 14px;
  line-height: 18px;
  text-align: center;
  cursor: pointer;
}
.seller-clear:hover {
  background: #909399;
}
.cc.is-open .seller-arrow {
  transform: translateY(-50%) rotate(180deg);
}
/* 下拉列表：白底、圆角、投影，最大高 300px 可滚动 */
.seller-drop {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  z-index: 31;
  min-width: 100%;
  max-height: 300px;
  overflow-y: auto;
  padding: 6px 0;
  background: #fff;
  border: 1px solid #e4e7ed;
  border-radius: var(--r-sm);
  box-shadow: 0 6px 18px rgba(15, 40, 70, 0.14);
  box-sizing: border-box;
}
/* 选项行：名称左对齐，勾选图标居右 */
.seller-option {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  width: 100%;
  height: 34px;
  padding: 0 12px;
  border: 0;
  background: none;
  cursor: pointer;
  text-align: left;
  box-sizing: border-box;
  font-size: 13.5px;
  color: #303133;
}
.seller-option.is-active {
  background: #f5f7fa;
}
/* 已选项：文字变主色加粗，右侧显示对勾（对齐旧站 el-cascader 选中态） */
.seller-option.is-selected .seller-option-name {
  color: #409eff;
  font-weight: 700;
}
.seller-option-name {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.seller-option-check {
  flex: none;
  font-size: 13px;
  color: #409eff;
}
.seller-empty {
  padding: 10px 12px;
  font-size: 13px;
  color: #a8abb2;
}

/* ---- 分区卡片：一区一件事（筛选 / 挑商品 / 已保存）---- */
.pd-sec {
  background: #fff;
  border: 1px solid #e6ebf2;
  border-radius: 6px;
  padding: 14px 16px;
  margin-bottom: 14px;
}
.pd-sec:last-child {
  margin-bottom: 0;
}
.pd-sec-head {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 14px;
  font-size: 14.5px;
  font-weight: 700;
  color: #1f2329;
  line-height: 18px;
}
.pd-num {
  flex: none;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #409eff;
  color: #fff;
  font-size: 12.5px;
  font-style: normal;
  font-weight: 700;
  text-align: center;
  line-height: 18px;
}
.pd-sec-sub {
  font-weight: 400;
  font-size: 12.5px;
  color: #8f959e;
}
/* 卡片标题右侧的文字按钮（如「清空筛选」） */
.pd-link {
  margin-left: auto;
  flex: none;
  padding: 0;
  border: 0;
  background: none;
  color: #409eff;
  font-size: 12.5px;
  font-weight: 400;
  cursor: pointer;
}
.pd-link:hover {
  color: #66b1ff;
}
.pd-link:disabled {
  color: #c0c4cc;
  cursor: not-allowed;
}
.pd-em {
  color: #409eff;
  font-size: 14.5px;
}
.pd-unit {
  flex: none;
  font-size: 12.5px;
  color: #909399;
}
.pd-tip {
  flex: none;
  font-size: 12.5px;
  color: #909399;
}

/* ---- 筛选结果条 ---- */
.pd-result {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-top: 12px;
  padding: 9px 12px;
  background: #f4f9ff;
  border: 1px solid #dcebfb;
  border-radius: 4px;
  font-size: 13.5px;
  color: #5b6570;
}
.pd-result-cond {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.pd-result-num {
  flex: none;
}

/* 价格显示（在产品选择 → 筛选商品区）：与上面的筛选结果条用虚线隔开 */
.fm-item-price {
  margin-top: 16px;
  margin-bottom: 0;
  padding-top: 14px;
  border-top: 1px dashed #e4e7ed;
}
/* 左栏窄：三档单选不参与收缩（否则文字被压成竖排），提示文字单独占一行 */
.fm-item-price .fm-ctl {
  flex-wrap: wrap;
}
.fm-item-price .pt-radio-group,
.fm-item-price .pt-radio {
  flex: none;
}
.fm-item-price .pt-radio {
  white-space: nowrap;
}
.fm-item-price .pd-tip {
  flex: 1 1 100%;
  margin-top: 2px;
}
.pd-result-num b {
  color: #409eff;
  font-size: 17.5px;
  line-height: 1;
}
.pd-result-empty {
  justify-content: flex-start;
  background: #fafbfc;
  border-color: #eceff3;
  color: #a7adb5;
}

/* ---- 卡片底部操作条 ---- */
.pd-actions {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: nowrap;
  overflow-x: auto;
  margin-top: 12px;
  padding-top: 12px;
  padding-bottom: 2px;
  border-top: 1px solid #eef2f6;
}
/* 四个按钮都不压缩；左栏变窄时整行横向滚动，保证「清空已选」始终在同一行 */
.pd-actions .pt-btn {
  flex: none;
  white-space: nowrap;
  padding: 0 10px;
  font-size: 13.5px;
}
.pd-actions-flat {
  margin-top: 0;
  padding-top: 0;
  border-top: 0;
}
/* 「全部合并叠层」做成按钮：默认白底灰边，开启后主色实底表示当前是叠层状态 */
.pd-quick-btn.is-on {
  background: #409eff;
  border-color: #409eff;
  color: #fff;
}
.pd-quick-btn.is-on:hover {
  background: #66b1ff;
  border-color: #66b1ff;
  color: #fff;
}

/* ---- 控件（el-input / el-input-number 观感）---- */
.pt-input,
.pt-textarea {
  width: 100%;
  height: 32px;
  border: 1px solid #dcdfe6;
  border-radius: 4px;
  padding: 0 11px;
  font-size: 14.5px;
  color: #606266;
  background: #fff;
  outline: none;
  box-sizing: border-box;
}
.pt-input:focus,
.pt-textarea:focus {
  border-color: #409eff;
}
.pt-textarea {
  height: auto;
  padding: 6px 11px;
  line-height: 1.5;
  resize: vertical;
}
.pt-range {
  flex: 1;
  min-width: 0;
  accent-color: #409eff;
}
.pt-num-in {
  flex: none;
  width: 100px;
  height: 32px;
  border: 1px solid #dcdfe6;
  border-radius: 4px;
  padding: 0 8px;
  font-size: 14.5px;
  color: #606266;
  outline: none;
  box-sizing: border-box;
}
.pt-num-in:focus {
  border-color: #409eff;
}

/* ---- 单选组（el-radio）---- */
.pt-radio-group {
  display: flex;
  align-items: center;
  gap: 24px;
}
.pt-radio {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 14.5px;
  color: #606266;
  cursor: pointer;
}
.pt-radio input {
  width: 14px;
  height: 14px;
  accent-color: #409eff;
  cursor: pointer;
}

/* ---- 按钮（el-button）---- */
.pt-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  height: 32px;
  padding: 0 15px;
  border: 1px solid #dcdfe6;
  border-radius: 4px;
  background: #fff;
  color: #606266;
  font-size: 14.5px;
  line-height: 1;
  cursor: pointer;
  transition: all 0.15s;
}
.pt-btn:hover {
  border-color: #409eff;
  color: #409eff;
  background: #ecf5ff;
}
.pt-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.pt-btn--primary {
  background: #409eff;
  border-color: #409eff;
  color: #fff;
}
.pt-btn--primary:hover {
  background: #66b1ff;
  border-color: #66b1ff;
  color: #fff;
}
.pt-btn--danger {
  background: #f56c6c;
  border-color: #f56c6c;
  color: #fff;
}
.pt-btn--danger:hover {
  background: #f78989;
  border-color: #f78989;
  color: #fff;
}


/* 预览区三个按钮：等宽铺开（旧站 .controls .el-button{width:150px}） */
.controls {
  margin-top: 20px;
}
.controls .pt-btn {
  width: 150px;
}

/* ---- 产品网格：旧站写死 850px 宽，容器只有 ~500px，改为自适应 ---- */
.config-panel .product-grid {
  width: auto;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  max-height: 460px;
  padding: 2px;
}
.config-panel .product-card {
  width: auto;
}
.config-panel .product-image {
  background: #f5f7fa;
}
.config-panel .product-name {
  font-size: 13.5px;
}
.config-panel .product-sku {
  font-size: 12.5px;
}
.config-panel .product-price {
  font-size: 12.5px;
  color: #606266;
  margin-top: 4px;
}
.config-panel .remove-btn {
  margin-left: auto;
}

/* 分页条（旧站 .pagination 里放 el-pagination）：位于商品网格下方 */
.pagination {
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.pt-pageinfo {
  font-size: 13.5px;
  color: #606266;
}
.pt-pagesize {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 13.5px;
  color: #606266;
}
.pt-select-sm {
  height: 32px;
  border: 1px solid #dcdfe6;
  border-radius: 4px;
  padding: 0 6px;
  font-size: 13.5px;
  color: #606266;
  background: #fff;
  outline: none;
  cursor: pointer;
}
.pt-select-sm:focus {
  border-color: #409eff;
}
/* 添加产品：按钮 + 范围下拉贴在一起 */
.pt-addgroup {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

/* 预览舞台：固定 620×900（旧站内联尺寸），海报按 620/画布宽 缩放 */
.mini-preview {
  display: flex;
  justify-content: center;
}
.mini-preview-wrap {
  position: relative;
  display: inline-block;
  line-height: 0;
}
.mini-preview-container {
  width: 620px;
  height: 900px;
  border: 2px solid #ddd;
  background: #fff;
  overflow: hidden;
  position: relative;
}
/* 海报上 hover 到的商品：描边 + 改价/删除（覆盖层不参与缩放，不进导出） */
.poster-focus {
  position: absolute;
  pointer-events: none;
  border: 2px solid #409eff;
  border-radius: 2px;
  box-shadow: 0 0 0 2px rgba(64, 158, 255, 0.25);
}
/* 搜索定位的高亮（鼠标没悬停时）用橙色虚线，与悬停的蓝色实线区分 */
.poster-focus.is-locate {
  border: 2px dashed #ff8f00;
  box-shadow: 0 0 0 2px rgba(255, 143, 0, 0.2);
}
.poster-acts {
  position: absolute;
  display: flex;
  gap: 4px;
  z-index: 3;
}
.poster-acts .pt-btn {
  height: 24px;
  padding: 0 8px;
  font-size: 12.5px;
  border-radius: 3px;
}
/* 悬停商品详情：贴在海报左侧，pointer-events:none 保证不抢鼠标、不会造成悬停抖动 */
.poster-hover-card {
  position: absolute;
  right: calc(100% + 12px);
  z-index: 4;
  width: 260px;
  max-height: 360px;
  overflow: hidden;
  pointer-events: none;
  background: #fff;
  border: 1px solid #dfe5ec;
  border-radius: 6px;
  box-shadow: 0 10px 28px rgba(15, 40, 70, 0.18);
  line-height: 1.4;
  font-size: 12.5px;
  color: #5b6570;
}
.phc-img {
  height: 176px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f5f7fa;
  border-bottom: 1px solid #eef2f6;
}
.phc-img img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}
.phc-body {
  padding: 10px 12px 12px;
}
.phc-name {
  font-size: 13.5px;
  font-weight: 700;
  color: #1f2329;
  line-height: 1.35;
  margin-bottom: 8px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.phc-row {
  display: flex;
  align-items: baseline;
  gap: 8px;
  margin-top: 4px;
}
.phc-row > span {
  flex: none;
  width: 52px;
  color: #8f959e;
}
.phc-row > b {
  min-width: 0;
  font-weight: 600;
  color: #1f2329;
  word-break: break-all;
}
.phc-price {
  color: #e4393c !important;
  font-size: 13.5px;
}
.phc-note {
  flex: none;
  font-style: normal;
  font-size: 11.5px;
  color: #c0c4cc;
}

/* 底部海报分页 */
.pt-pager {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  flex-wrap: wrap;
  margin-top: 14px;
  font-size: 13.5px;
  color: #606266;
}

/* ---- 价格编辑弹窗 ---- */
.ps-mask {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.5);
  z-index: 9998;
  display: flex;
  align-items: center;
  justify-content: center;
}
.ps-dialog {
  background: #fff;
  border-radius: 4px;
  width: 420px;
  max-width: calc(100vw - 32px);
  padding: 20px;
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.2);
}
.ps-dialog-title {
  font-size: 16.5px;
  font-weight: 700;
  color: #303133;
  margin-bottom: 16px;
}
.ps-drow {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 12px;
  font-size: 13.5px;
  color: #606266;
}
.ps-drow label {
  flex: none;
  width: 70px;
  text-align: right;
  color: #606266;
}
.ps-dialog .ps-input {
  flex: 1;
  min-width: 0;
  height: 32px;
  border: 1px solid #dcdfe6;
  border-radius: 4px;
  padding: 0 10px;
  font-size: 14.5px;
  color: #606266;
  outline: none;
  box-sizing: border-box;
}
.ps-dialog .ps-input:focus {
  border-color: #409eff;
}
.ps-dialog-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 8px;
}

/* 二维码上传 */
.ps-file {
  position: relative;
  display: inline-flex;
  align-items: center;
  height: 32px;
  padding: 0 14px;
  border: 1px dashed #b9c4cf;
  border-radius: 4px;
  font-size: 13.5px;
  color: #606266;
  cursor: pointer;
  background: #fff;
}
.ps-file input {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: pointer;
}
.ps-file:hover {
  border-color: #409eff;
  color: #409eff;
}
.ps-qr {
  width: 56px;
  height: 56px;
  object-fit: contain;
  border: 1px solid #eef2f6;
  border-radius: 4px;
}

/* 大图预览：弹窗里放的是「导出用的那张截图」，默认按视口等比缩放，可放大查看 */
.preview-modal-body {
  display: block;
  overflow: auto;
  max-height: calc(100vh - 120px);
  padding: 12px 16px 16px;
  text-align: center;
}
/* 缩放工具条：吸在内容顶部，放大滚动后也能随时点回「适应窗口」 */
.preview-zoom-bar {
  position: sticky;
  top: 0;
  z-index: 2;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 0 0 10px;
  background: #fff;
}
.preview-zoom-val {
  min-width: 56px;
  font-size: 13px;
  font-weight: 600;
  color: #303133;
}
.preview-modal-poster {
  display: block;
  width: auto;
  max-width: 100%;
  max-height: calc(100vh - 180px);
  margin: 0 auto;
  object-fit: contain;
  cursor: zoom-in;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.25);
}
.preview-modal-poster.is-zoomed {
  cursor: zoom-out;
}
.preview-modal-loading {
  padding: 60px 80px;
  font-size: 14px;
  color: #606266;
}

/* 海报卡片：固定图片框 —— 料号/商品名/包装三行都是固定行高，
   图片区（.pimg flex:1）高度就恒定了，cover 的放大倍率每张卡一致 */
/* 商品区铺满「页头与页脚之间的剩余高度」：主题把模板一/二的 .content 高度写死成 auto，
   卡片行下面就会空一大片；这里用 PosterBody 实测的 --content-h 撑满，并让 align-content
   把多余高度摊到行与行之间（行高不变，只是行距变大），页尾不再留白。
   选择器多加 .poster/.mini-poster 一层是为了压过主题 `.style9 .content{height:auto!important}` */
.ps-page :deep(.poster .content),
.ps-page :deep(.mini-poster .content) {
  height: var(--content-h, auto) !important;
  box-sizing: border-box;
  align-content: start;
}

.ps-page :deep(.plist) {
  box-sizing: border-box;
  /* 卡片高度不再写死：图片区按 1.44 比例撑开，卡片高度 = 图片区 + 文字区，自动一致 */
  height: auto;
  /* 图片要贴到卡片边缘，所以左右不留内边距；文字区靠下面 .psku/.pname 自己补 padding */
  padding: 0 0 8px;
  white-space: normal;
  gap: 6px;
  /* .mini-preview-wrap 的 line-height:0（消 inline 间隙用）会被继承进来，
     导致预览里的文字行高度算成 0、料号看不见（导出图却正常）——补一个明确的 line-height */
  line-height: 1.35;
}
.ps-page :deep(.pimg) {
  background: #fff;
  /* 圆角交给 .plist 的 overflow:hidden 去裁，图片区自己不再画白边 */
  border-radius: 0;
  padding: 0;
  /* 图片区固定成原图比例 935:650（≈1.44）：高度 = 卡片宽 / 1.44，列数一变自动跟着变。
     比例一致时 background-size:cover 等于原图直接铺满，不再上下裁掉商品；
     写死 flex:none 是为了不再被 .plist 的剩余高度影响（那样每张卡的高度会不一致） */
  flex: none;
  width: 100%;
  /* 主题给 .pimg 写了 height:180px，会让 aspect-ratio 失效，必须改回 auto 由比例算高度 */
  height: auto;
  aspect-ratio: 935 / 650;
  min-height: 0;
}
/* pimg-img：绝对定位铺满图片区。图片区已是 1.44 比例，cover 基本不裁；
   html2canvas 不支持 object-fit，所以这里必须用背景图 */
.ps-page :deep(.pimg-img) {
  position: absolute;
  inset: 0;
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
}
/* 序号徽章：深蓝圆点直接压在商品图上（多字符如「1-1」自动变胶囊，单数字是正圆） */
.ps-page :deep(.tag) {
  top: 6px;
  left: 6px;
  z-index: 2;
  display: flex;
  align-items: center;
  justify-content: center;
  width: auto;
  min-width: 26px;
  height: 26px;
  padding: 0 7px;
  line-height: 1;
  font-size: 13px;
  font-weight: 700;
  color: #fff;
  /* 深蓝底 + 白字：压在任意颜色商品图上都读得清，也不随照片颜色变化 */
  background: #3d5a73;
  border-radius: 999px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
}
/* 包装数/包装方式：改为卡片文字区右下角的一行灰字（对齐参考图「1200个/编带」），
   主题里它是 position:absolute 压在图片右下，这里必须改回 static 才会参与卡片纵向布局 */
.ps-page :deep(.pbzd) {
  position: static;
  align-self: flex-end;
  max-width: 100%;
  margin-top: 2px;
  /* 固定单行高度：没有包装数的卡也占位，避免图片区被撑高 */
  height: 1.3em;
  padding: 0 8px;
  line-height: 1.3;
  font-size: 12.5px;
  /* 用 inherit + 透明度：深色模板继承白字、浅色模板继承黑字，都能看清 */
  color: inherit;
  opacity: 0.72;
  background: none;
  border-radius: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
/* 料号是选型主键：加粗、不参与收缩；商品名给两行，超出才省略（原来是单行硬裁）。
   这三行（料号/商品名/包装）都用固定行高：文字区高度锁死，图片区（.pimg flex:1）才会
   每张卡都一样高，否则名称一行/两行、有没有包装数都会让商品图忽大忽小 */
.ps-page :deep(.psku) {
  flex: none;
  height: 1.3em;
  margin-top: 2px;
  /* .plist 左右内边距已归零（让图片贴边），文字靠这里补回留白 */
  padding: 0 8px;
  line-height: 1.3;
  font-weight: 700;
  letter-spacing: 0.2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.ps-page :deep(.pname) {
  flex: none;
  /* 固定 2 行高（2 × line-height 1.25）：只有一行名称的卡也占同样高度 */
  height: 2.5em;
  padding: 0 8px;
  line-height: 1.25;
  margin-top: 2px;
  opacity: 0.9;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  word-break: break-all;
}
/* 价格：模式一（图片价签）缩小一点少遮商品图；模式二（纯文字价）加深色底，浅色模板上也能看清 */
.ps-page :deep(.tag-price) {
  width: 66px;
  height: 70px;
  line-height: 50px;
  font-size: 12.5px;
}
.ps-page :deep(.tag-price3) {
  line-height: 1;
  padding: 2px 8px;
  font-size: 13.5px;
  font-weight: 700;
  color: #fff;
  background: rgba(0, 0, 0, 0.55);
  border-radius: 4px;
}
.ps-page :deep(.style9 .tag-price3) {
  color: #d40e0e;
  background: rgba(0, 0, 0, 0.06);
}

/* 窄屏：两栏纵向堆叠，表单标签上移 */
@media (max-width: 1100px) {
  .ps-page .main-content {
    display: block;
  }
  .ps-page .config-panel {
    padding-right: 0;
  }
  .ps-page .preview-panel {
    width: auto;
    margin-top: 20px;
    padding-top: 20px;
    padding-left: 0;
    border-top: 1px solid #ebeef5;
    border-left: 0;
  }
  .mini-preview {
    justify-content: flex-start;
    overflow-x: auto;
  }
  .fm-item {
    display: block;
  }
  .fm-item > label {
    display: block;
    width: auto;
    padding-right: 0;
    margin-bottom: 6px;
    text-align: left;
  }
  .pd-sec {
    padding: 12px;
  }
  .pd-result {
    align-items: flex-start;
    flex-direction: column;
    gap: 4px;
  }
  .controls .pt-btn {
    width: auto;
    flex: 1;
  }
  /* 窄屏两栏堆叠后海报贴左，详情浮窗改挂到海报右侧 */
  .poster-hover-card {
    right: auto;
    left: calc(100% + 12px);
  }
}
</style>
