<template>
    <div class="container box-height products pro-active" :id="'p' + floor" :data-gid="detail.id" ref="rootEl">
      <div class="detail clearfix">
        <!-- 左侧：图 + 资料 -->
        <div class="pro-left" :id="'lh' + floor">
          <div class="detailMn">
            <div class="detailSec">
              <div class="detailInfo">
                <div class="detailInfo_l is-multiImg">
                  <div class="detailImg">
                    <div class="slide">
                      <ul class="slide_imgs">
                        <li style="display: flex">
                          <div v-if="Number(detail.is_discount) === 1" class="tagimg">促销</div>
                          <img
                            v-if="mainImg && !mainImgFailed"
                            class="js-img"
                            :src="mainImg"
                            :alt="detail.name"
                            title="点击查看大图"
                            @click="openViewer"
                            @error="onMainImgError"
                          />
                          <!-- 无图占位：复用实图 no1.jpg 占位；不可点开大图（用 :src 绑定避免被 Vite 当作模块导入） -->
                          <img v-else class="js-img gd-noimg" :src="noImgPh" :alt="detail.name" />
                        </li>
                      </ul>
                      <div class="slide_ftr">
                        <a class="prev" href="javascript:;" @click.prevent="prevImg">
                          <i class="slide_prev layui-icon">&#xe603;</i>
                        </a>
                        <i class="slide_next layui-icon next" @click="nextImg">&#xe602;</i>

                        <div class="slide_page">
                          <ul class="page-box">
                            <li
                              v-for="(img, i) in images"
                              :key="i"
                              :data-index="i"
                              :class="{ 'is-active': i === activeImg }"
                              @click="activeImg = i"
                            >
                              <div><img :src="img" :alt="`${detail.name}-${i + 1}`" @error="onThumbError" /></div>
                            </li>
                          </ul>
                        </div>

                        <div class="picts">温馨提醒：图片仅供参考，商品以实物为准</div>
                      </div>

                      <div class="left-bnt">
                        <button
                          type="button"
                          style="float: left"
                          class="btn btn-primary bjdbnt coll"
                          :class="{ 'is-on': favorite }"
                          @click="collect"
                        >
                          <i class="fas fa-star"></i> {{ favorite ? '已收藏' : '收藏' }}
                        </button>
                        <button
                          type="button"
                          style="float: left"
                          title="加入对比栏，与其它商品对比参数"
                          class="btn btn-primary bjdbnt replace-bnt"
                          :class="{ 'is-on': inCompareList }"
                          @click="toggleCompare"
                        >
                          <i class="fas fa-columns"></i> 对比
                        </button>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- 商品资料 -->
                <div class="detailKys">
                  <h1 class="detailHd detailHd--name" style="padding: 8px 0">
                    <!-- 名称可点复制 + 右侧复制图标：与「商品料号」同一套交互（复制成功图标变绿 1.6s + 顶部 toast） -->
                    <span class="detailHd_cap copy-txt" @click="copyText(detail.name, 'name')">{{ detail.name }}<font v-if="selectedPin">{{ pinSuffix }}</font></span>
                  </h1>

                  <table id="detail_kyTab">
                    <tbody>
                      <tr>
                        <th width="80">商品料号</th>
                        <td class="ty">
                          <span class="copy-txt" @click="copyText(skuEff, 'sku')">{{ skuEff || '--' }}</span>
                          <i
                            title="复制商品信息"
                            class="layui-icon copy-sku"
                            :class="{ 'is-copied': copiedKey === 'sku' }"
                            @click="copyText(copyTextValue, 'sku')"
                            >&#xe630;</i
                          >
                        </td>
                      </tr>

                      <!-- 供应商代码：仅管理员/员工可见，普通用户看不到 -->
                      <tr v-if="isAdmin">
                        <th width="80">供应商代码</th>
                        <td>
                          <NuxtLink :to="storeUrl" target="_blank">{{ detail.code || '--' }}</NuxtLink>
                        </td>
                      </tr>
                      <!-- 盖楼码：不再按登录态隐藏，未登录与登录看到一致（接口对匿名也返回 glm） -->
                      <tr v-if="isAdmin">
                        <th width="80">盖楼码</th>
                        <td>{{ detail.glm || '--' }}</td>
                      </tr>

                      <tr v-if="Number(detail.is_open) === 1 && Number(detail.is_copy) !== 1">
                        <th width="80">品牌名称</th>
                        <td>
                          <NuxtLink :to="storeUrl" target="_blank">{{ detail.sellername || detail.bname }}</NuxtLink>
                        </td>
                      </tr>

                      <tr>
                        <th width="80">商品编号</th>
                        <td>{{ detail.pcode || '--' }}</td>
                      </tr>
                      <tr>
                        <th width="80">包装方式</th>
                        <!-- 包装方式可点复制：复用商品料号的 copyText 和 .copy-txt，复制成功弹「复制成功」toast -->
                        <td><span class="copy-txt" @click="copyText(packaging, 'pack')">{{ packaging }}</span></td>
                      </tr>
                      <tr>
                        <th width="80">商品重量</th>
                        <td>{{ weightGramText || '---' }}</td>
                      </tr>
                      <!-- 浏览次数：同样放开登录限制，保证未登录/登录看到的商品资料行一致 -->
                      <tr>
                        <th width="80">浏览次数</th>
                        <td>{{ detail.views || '---' }}</td>
                      </tr>
                    </tbody>
                  </table>

                  <textarea style="width: 1px; height: 1px" :value="copyTextValue" readonly />

                  <div class="pdf2">
                    <a v-if="dataSheetUrl" target="_blank" class="pdf" :href="dataSheetUrl">
                      <i class="fas fa-file-pdf"></i>数据手册
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Pin 位分类 -->
          <div v-if="pins.length" class="detailSec2">
            <div class="pintitle">按Pin位/脚位分类</div>
            <div class="pinbox">
              <ul>
                <li
                  v-for="(pin, i) in pins"
                  :key="i"
                  class="addpin"
                  :data-name="pin.name"
                  :data-no="pin.no"
                  :class="{ act: selectedPinIndex === i }"
                  @click="selectPin(i)"
                >
                  <a href="javascript:;" class="">{{ pin.name }}</a>
                </li>
              </ul>
            </div>
            <div class="clear"></div>
          </div>

          <!-- 参数信息 -->
          <div class="detailSec2">
            <div class="pintitle">参数信息</div>
            <div class="picsbx">
              <template v-if="attrs.length">
                <table class="mt10 picbx1">
                  <thead>
                    <tr>
                      <th width="240" class="is-1">参数</th>
                      <th class="is-2">参数值</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(a, i) in attrCols[0]" :key="i">
                      <th class="is-1">{{ a.name }}</th>
                      <td class="is-2">{{ a.value }}</td>
                    </tr>
                  </tbody>
                </table>

                <table v-if="attrCols[1].length" class="mt10 picbx1">
                  <thead>
                    <tr>
                      <th width="240" class="is-1">参数</th>
                      <th class="is-2">参数值</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(a, i) in attrCols[1]" :key="i">
                      <th class="is-1">{{ a.name }}</th>
                      <td class="is-2">{{ a.value }}</td>
                    </tr>
                  </tbody>
                </table>
              </template>

              <div v-else class="noarr">
                <div class="txt"><i class="fas fa-gift"></i> <span>参数完善中</span></div>
              </div>
            </div>
            <div class="clear"></div>
          </div>
        </div>

        <!-- 右侧：价格 / 库存 / 购买 -->
        <div class="detailSide" :id="'ph' + floor">
          <!-- 楼层角标：盖楼码相同即为同一「楼」，此处显示当前是第几层 -->
          <div v-if="totalFloors > 1" class="loug">{{ floor }}F</div>
          <div class="detailSec">
            <!-- 自营清仓信息区（价格区上方） -->
            <div v-if="clearance" class="clr-info">
              <div class="clr-info__hd">
                <span class="clr-info__tag">平台自营清仓</span>
                <span class="clr-info__rate">
                  <b>{{ clearanceRateNumber }}</b><i>折</i>
                </span>
              </div>
              <div class="clr-info__price">
                <span class="clr-info__now">¥{{ clearance.clearance_price }}<em v-if="clearance.quantity_text">/{{ clearance.quantity_text }}</em></span>
                <span v-if="Number(clearance.original_price) > 0" class="clr-info__old">¥{{ clearance.original_price }}</span>
                <span v-if="Number(clearance.saved) > 0" class="clr-info__save">省 ¥{{ clearance.saved }}</span>
              </div>
              <div v-if="clearance.reason || clearance.condition_desc || clearance.defect_desc" class="clr-info__meta">
                <p v-if="clearance.reason" class="clr-info__row"><em>清仓原因</em>{{ clearance.reason }}</p>
                <p v-if="clearance.condition_desc" class="clr-info__row"><em>成色说明</em>{{ clearance.condition_desc }}</p>
                <p v-if="clearance.defect_desc" class="clr-info__row"><em>瑕疵说明</em>{{ clearance.defect_desc }}</p>
              </div>
              <details v-if="hasAfterSales" class="clr-info__after">
                <summary>售后规则</summary>
                <p v-if="clearance.after_sales.return"><em>退货</em>{{ clearance.after_sales.return }}</p>
                <p v-if="clearance.after_sales.exchange"><em>换货</em>{{ clearance.after_sales.exchange }}</p>
                <p v-if="clearance.after_sales.warranty"><em>保修</em>{{ clearance.after_sales.warranty }}</p>
                <p v-if="clearance.after_sales.extra"><em>其他</em>{{ clearance.after_sales.extra }}</p>
                <p class="clr-info__note">清仓商品售后以客服审核为准</p>
              </details>
              <p v-if="clearance.sold_out" class="clr-info__state is-out">已售罄，暂时无法购买</p>
              <p v-else-if="Number(clearance.allow_purchase) !== 1" class="clr-info__state is-pause">暂停销售</p>
            </div>
            <div class="mintitle mintitle--price">
              <div class="price-title">最新价格</div>
              <!-- 对齐旧站：管理员点 ⓘ 显示/隐藏当前今日价格与历史最高价（普通用户整块不渲染） -->
              <template v-if="isAdmin">
                <button
                  type="button"
                  class="price-toggle"
                  :class="{ 'is-on': priceShow }"
                  :aria-expanded="priceShow ? 'true' : 'false'"
                  :title="priceShow ? '隐藏今日价格/历史最高价' : '显示今日价格/历史最高价'"
                  @click.stop="priceShow = !priceShow"
                >i</button>
                <span v-if="priceShow" class="price-cur">
                  <em>今日价格</em><b>￥{{ priceBaseEff }}</b>
                  <em>历史最高价</em><b>￥{{ highestPriceEff }}</b>
                </span>
              </template>
            </div>
            <div class="detailPri">
              <table>
                <thead>
                  <tr>
                    <th class="td-num">价格梯度</th>
                    <th class="td-num1">{{ Number(detail.zhekou) > 1 ? '折扣价' : '单价' }}</th>
                    <th v-if="Number(detail.zhekou) > 1 || Number(detail.is_discount) === 1 || clearance" class="td-num22">原价</th>
                  </tr>
                </thead>
                <tbody class="kprice">
                  <tr
                    v-for="(p, i) in listpriceEff"
                    :key="i"
                    :data-step="p.number"
                    :data-price="p.price"
                    :class="{ 'text-warning': Number(p.number) <= qty }"
                  >
                    <td class="td-num">
                      <a href="javascript:void(0);" class="text-bold" :data-pristep="p.number" @click="qty = Number(p.number)">{{ p.num }}</a>
                    </td>
                    <td>{{ Number(p.price) > 0 ? '￥' + money(p.price) : '面议' }}</td>
                    <td v-if="Number(detail.zhekou) > 1" style="text-decoration: line-through; color: #888">
                      {{ Number(p.price) > 0 ? '￥' + money(Number(detail.zhekou) * Number(p.price)) : '' }}
                    </td>
                    <td
                      v-else-if="Number(detail.is_discount) === 1"
                      style="text-decoration: line-through; color: #888"
                    >
                      {{ Number(p.price) > 0 ? '￥' + money(Number(p.price) * 1.5) : '' }}
                    </td>
                    <td v-else-if="clearance" style="text-decoration: line-through; color: #888">
                      {{ Number(p.price_original) > 0 ? '￥' + money(p.price_original) : '' }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="mintitle">库存数量</div>
            <div class="detailPri">
              <table class="stock-table">
                <thead>
                  <tr>
                    <th class="td-num2">信息</th>
                    <th class="td-num3">数值（PCS）</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td class="td-num2">深圳仓</td>
                    <td class="td-num3">{{ stock || 0 }}PCS</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="mintitle mt20">
              购买数量<span v-if="detail.bzs">({{ detail.bzs }}个/{{ detail.bzdw }},最小购买起订量{{ moq }}个)</span
              ><span v-else>(最小购买起订量{{ moq }}个)</span>
            </div>

            <div class="detailAdd" id="detailAdd_hasPrice" style="display: block">
              <table>
                <tbody>
                  <tr>
                    <td>
                      <div class="detailAdd_box">
                        <div class="c-toolTip" style="display: none"></div>
                        <input type="hidden" :value="moq" />
                        <input type="hidden" :value="stock" />
                        <input v-model.number="qty" type="text" class="detailAdd_num" @change="onQtyInput" />
                        <button type="button" class="detailAdd_add" @click="changeQty(1)">+</button>
                        <button type="button" class="detailAdd_minus" @click="changeQty(-1)">-</button>
                      </div>
                    </td>
                    <td style="width: 100%">
                      <div class="detailAdd_ky">
                        <p>
                          <em class="text-muted">单价：</em
                          ><span class="text-bold text-warning"
                            >￥<em>{{ unitPrice > 0 ? money(unitPrice) : '面议' }}</em></span
                          >
                        </p>
                        <p>
                          <em class="text-muted">总价：</em
                          ><span
                            >￥<em>{{ unitPrice > 0 ? money(qty * Number(money(unitPrice))) : '面议' }}</em></span
                          >
                        </p>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>

              <div class="numikx">
                <span class="bb1">购买起订量:{{ moq }}个</span>
                <span v-if="detail.bzs" class="bb2">{{ detail.bzs }}个/{{ detail.bzdw }}</span>
              </div>

              <!-- 按「当前选中价 + 清仓可购买谓词」判断：面议只能咨询；清仓售罄/暂停销售禁用交易 -->
              <div v-if="unitPrice > 0 && canBuy" class="detailAdd_op clearfix">
                <button type="button" class="btn btn-primary is-add addCart" :disabled="adding" @click="addCart($event)">
                  加入购物车
                </button>
                <button type="button" class="btn btn-primary-bd is-buy" :disabled="adding" @click="buyNow">
                  立即购买
                </button>
              </div>
              <div v-else-if="unitPrice > 0 && !canBuy" class="detailAdd_op clearfix">
                <button type="button" class="btn btn-primary is-add" disabled>{{ buyBlockedText }}</button>
              </div>
              <div v-else class="detailAdd_op clearfix">
                <button type="button" class="btn btn-primary is-add" @click="consult">在线咨询</button>
                <button type="button" class="btn btn-primary-bd is-buy" @click="consult">在线咨询</button>
              </div>
            </div>

            <div class="right-note">
              <i class="fas fa-volume-up"></i> 近期成交 <span>{{ detail.sales || 0 }}</span> 单
            </div>

            <div v-if="isAdmin" class="viewbnt">
              <button type="button" class="btn btn-primary bjdbnt addCart" :disabled="addingInfo" @click="addInfoSheet($event)">
                <i class="fas fa-qrcode"></i> 加入信息单
              </button>
              <button type="button" class="btn btn-primary bjdbnt addPoster" :disabled="addingPoster" @click="addPoster($event)">
                <i class="fas fa-plus-circle"></i>加入海报
              </button>
            </div>
          </div>

          <!-- 替代料号 -->
          <div v-if="rskus.length" class="detailSec2">
            <div class="pintitle2">替代料号</div>
            <div class="pinbox" style="padding: 10px 0 0 10px">
              <div class="tag-cloud">
                <ul>
                  <li v-for="(p, i) in rskus" :key="i" class="rlist" :title="p">{{ p }}</li>
                </ul>
              </div>
            </div>
            <div class="clear"></div>
          </div>
        </div>
      </div>

      <!-- 底部 Tab -->
      <div id="detail_tabSec" class="detailSec" style="width: 100%; float: left">
        <h1 class="detailHd-tab">
          <a
            data-index="5"
            href="javascript:;"
            class="detailHd_cap"
            :class="{ 'is-active': activeTab === 5 }"
            @click.prevent="activeTab = 5"
            >PDF工程图</a
          >
          <a
            data-index="1"
            href="javascript:;"
            class="detailHd_cap"
            :class="{ 'is-active': activeTab === 1 }"
            @click.prevent="activeTab = 1"
            >资料下载</a
          >
          <a
            data-index="2"
            href="javascript:;"
            class="detailHd_cap"
            :class="{ 'is-active': activeTab === 2 }"
            @click.prevent="activeTab = 2"
            >产品详情</a
          >
          <a
            v-if="isAdmin"
            href="javascript:;"
            class="editcont"
            :class="{ 'is-active-bnt': contentEditing }"
            title="编辑产品详情内容"
            @click.prevent="toggleContentEdit"
            ><i class="layui-icon">&#xe642;</i></a
          >
          <a data-index="3" href="javascript:;" class="detailHd_cap" style="display: none">累计评价</a>
          <a
            v-if="isAdmin"
            data-index="4"
            href="javascript:;"
            class="fr unk"
            :class="{ 'is-active-bnt': activeTab === 9 }"
            title="商品信息修改"
            @click.prevent="toggleEditTab"
            ><i class="layui-icon">&#xe642;</i></a
          >
          <!-- 放大查看：PDF工程图页签右侧入口，所有人可见，点开新标签看工程图 -->
          <div v-if="activeTab === 5 && pdfUrl" class="bnt-pdf">
            <a :href="pdfUrl" target="_blank" rel="noopener">放大查看</a>
          </div>
        </h1>

        <div class="detailTab" id="similar">
          <div
            data-section="5"
            class="detailQues detailTab_itm"
            :class="{ 'is-active': activeTab === 5 }"
            style="min-height: 300px"
          >
            <template v-if="pdfUrl">
              <!-- 会员:完整阅读器,可下载/打印 -->
              <iframe v-if="isMember && isPdf" :src="pdfFrameUrl" class="pdf-frame" />
              <a v-else-if="isMember" :href="pdfUrl" target="_blank"><img :src="pdfUrl" class="pdf-img" /></a>
              <!-- 普通用户:PDF.js 画布只读预览——只有画面没有工具栏,禁右键,不给下载 -->
              <div v-else class="pdf-readonly">
                <div class="pdf-readonly__bar">
                  <span class="pdf-readonly__meta num">第 {{ pdfPage }} / {{ pdfTotal || '-' }} 页</span>
                  <span class="pdf-readonly__acts">
                    <button type="button" :disabled="pdfPage <= 1" @click="pdfPage--">上一页</button>
                    <button type="button" :disabled="pdfPage >= pdfTotal" @click="pdfPage++">下一页</button>
                  </span>
                  <!-- 预览失败时才给一句红字提示（正常状态不再显示任何文案） -->
                  <span v-if="pdfErr" class="pdf-readonly__tip is-err">预览失败: {{ pdfErr }}</span>
                </div>
                <canvas ref="pdfCanvas" class="pdf-readonly__canvas" @contextmenu.prevent />
              </div>
            </template>
            <p v-else class="gd-tabs__empty">该型号暂未上传工程图</p>
          </div>

          <div
            data-section="1"
            class="detailQues detailTab_itm"
            :class="{ 'is-active': activeTab === 1 }"
          >
            <div class="detailMedia detailMedia--lg">
              <table>
                <tbody>
                  <tr v-if="downloadPdf">
                    <th width="80">PDF产品图</th>
                    <td><a :href="downloadPdf" target="_blank" download @click="onDownloadClick($event, 'ppdf')">下载</a></td>
                  </tr>
                  <tr v-if="detail.img2d">
                    <th width="70">2D图</th>
                    <td><a :href="detail.img2d" target="_blank" download @click="onDownloadClick($event, '2d')">下载</a></td>
                  </tr>
                  <tr v-if="detail.img3d">
                    <th width="70">3D图</th>
                    <td><a :href="detail.img3d" target="_blank" download @click="onDownloadClick($event, '3d')">下载</a></td>
                  </tr>
                  <tr v-if="img3dlist.length">
                    <th width="70">3D多图</th>
                    <td>
                      <a
                        v-for="(li, i) in img3dlist"
                        :key="i"
                        :href="li"
                        target="_blank"
                        download
                        @click="onDownloadClick($event, '3d')"
                        style="float: left; margin-bottom: 2px; margin-right: 3px"
                        >{{ fileName(li) }}</a
                      >
                    </td>
                  </tr>
                  <tr v-if="sgsUrl">
                    <th width="70">完整SGS</th>
                    <td><a :href="sgsUrl" target="_blank" download @click="onDownloadClick($event, 'sgs')">下载</a></td>
                  </tr>
                  <tr v-if="comUrl">
                    <th width="70">完整承认书</th>
                    <td><a :href="comUrl" target="_blank" download @click="onDownloadClick($event, 'comimg')">下载</a></td>
                  </tr>
                </tbody>
              </table>
              <p v-if="!hasDownloads" class="gd-tabs__empty">该型号暂无可下载资料</p>
            </div>
          </div>

          <div
            data-section="2"
            class="detailSpec detailTab_itm"
            :class="{ 'is-active': activeTab === 2 }"
          >
            <div v-html="contentHtml"></div>
            <div v-if="isAdmin && contentEditing" class="content-editor">
              <div
                ref="contentEditableEl"
                class="edit-content-rich"
                contenteditable="true"
                v-html="editForm.content"
              ></div>
              <p class="content-editor__acts">
                <button type="button" class="btn btn-primary" :disabled="saving" @click="submitContent">
                  {{ saving ? '提交中...' : '确定修改' }}
                </button>
              </p>
            </div>
          </div>

          <!-- 商品信息修改（仅管理员/运维可见）：版面与 test 旧站保持一致 -->
          <div
            v-if="isAdmin"
            data-section="9"
            class="detailQues detailTab_itm edit-panel"
            :class="{ 'is-active': activeTab === 9 }"
          >
            <div class="edit-form">
              <div class="edit-body">
              <!-- 左栏：供应商信息（对应 test 的 table.ta1） -->
              <div class="edit-col edit-col-l">
                <div class="edit-row">
                  <label class="check_label">公司名称</label>
                  <input v-model="editForm.company" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row">
                  <label class="check_label">公司名称二</label>
                  <input v-model="editForm.company1" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row">
                  <label class="check_label">公司地址</label>
                  <input v-model="editForm.address" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row">
                  <label class="check_label">公司网址</label>
                  <input v-model="editForm.web" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row">
                  <label class="check_label">简码</label>
                  <input v-model="editForm.code" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row">
                  <label class="check_label">联系人1</label>
                  <input v-model="editForm.contacts" type="text" class="edit-input edit-input-mid" />
                  <label class="check_label">手机号1</label>
                  <input v-model="editForm.phone" type="text" class="edit-input edit-input-mid" />
                </div>
                <div class="edit-row">
                  <label class="check_label">联系人2</label>
                  <input v-model="editForm.contacts1" type="text" class="edit-input edit-input-mid" />
                  <label class="check_label">手机号2</label>
                  <input v-model="editForm.phone1" type="text" class="edit-input edit-input-mid" />
                </div>
                <div class="edit-row">
                  <label class="check_label">电话</label>
                  <input v-model="editForm.tel" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row">
                  <label class="check_label">传真</label>
                  <input v-model="editForm.fax" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row">
                  <label class="check_label">QQ</label>
                  <input v-model="editForm.qq" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row">
                  <label class="check_label">邮箱</label>
                  <input v-model="editForm.email" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row edit-row-auto">
                  <label class="check_label">备注</label>
                  <textarea v-model="editForm.beizhu" class="beizhu" />
                </div>

                <!-- 多图上传：贴左栏底部（margin-top:auto），与右栏「最新更新时间」同一水平线 -->
                <div class="edit-row edit-row-auto edit-upload">
                  <label class="check_label">报价图表上传</label>
                  <div class="upload-box">
                    <button type="button" class="upload-add" :disabled="uploading" @click="pickImages">
                      {{ uploading ? '上传中...' : '+ 图表上传' }}
                    </button>
                    <div class="upload-list">
                      <div v-for="(im, i) in editForm.imglist" :key="i" class="upload-item">
                        <a href="javascript:;" title="点击查看大图" @click.prevent="openViewerAt(im)"><img :src="im" alt="报价图表" /></a>
                        <button type="button" class="upload-del" @click="removeImage(i)">删除</button>
                      </div>
                    </div>
                    <input
                      ref="imgFileInput"
                      type="file"
                      accept="image/*"
                      multiple
                      class="img-file"
                      @change="onImagesPicked"
                    />
                  </div>
                </div>
              </div>

              <!-- 右栏：商品信息（对应 test 的 table.ta2） -->
              <div class="edit-col edit-col-r">
                <div class="edit-row">
                  <label class="check_label">产品规格/名称</label>
                  <input v-model="editForm.name" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row">
                  <label class="check_label">产品料号</label>
                  <input v-model="editForm.sku" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row">
                  <label class="check_label">原厂料号</label>
                  <input v-model="editForm.osku" type="text" class="edit-input edit-input-wide" />
                </div>
                <div class="edit-row">
                  <label class="check_label">今日价格</label>
                  <input v-model="editForm.price" type="text" class="edit-input edit-input-mid" />
                  <!-- ed-help：价格梯度口径说明；hover 或键盘聚焦弹出气泡（web 无 ElementPlus，用纯 CSS 实现） -->
                  <span class="ed-help" tabindex="0">
                    ?
                    <span class="ed-help__tip">梯度按最高价算<br />最高价=0，按今日价格算</span>
                  </span>
                  <label class="check_label">历史最高价</label>
                  <input v-model="editForm.highest_price" type="text" class="edit-input edit-input-mid" />
                </div>
                <div class="edit-row edit-row-auto">
                  <label class="check_label">价格梯度</label>
                  <div class="ladder-box">
                    <div v-for="(t, i) in editForm.listprice" :key="i" class="ladder-row">
                      <input v-model="t.num" type="text" class="ladder-num" placeholder="数量，如 100+" />
                      <span class="ladder-x">×</span>
                      <input v-model="t.price" type="text" class="ladder-price" placeholder="单价" />
                      <button type="button" class="ladder-del" @click="editForm.listprice.splice(i, 1)">删除</button>
                    </div>
                    <div class="ladder-actions">
                      <button type="button" class="ladder-add" @click="addLadderRow">+ 新增一阶</button>


                      <button type="button" class="ladder-recalc" @click="recalcLadder">按今日价/最高价重算</button>
                    </div>
                  </div>
                </div>
                <div class="edit-row">
                  <label class="check_label">最小包装数</label>
                  <input v-model="editForm.bzs" type="text" class="edit-input edit-input-mid" />
                  <label class="check_label">包装方式</label>
                  <select v-model="editForm.bzdw" class="edit-select">
                    <option v-for="u in bzdwOptions" :key="u" :value="u">{{ u }}</option>
                  </select>
                </div>
                <div class="edit-row">
                  <label class="check_label">产品库存</label>
                  <input v-model="editForm.stock" type="text" class="edit-input edit-input-mid" />
                  <label class="check_label">最小起订量</label>
                  <input v-model="editForm.moq" type="text" class="edit-input edit-input-mid" />
                </div>
                <div class="edit-row">
                  <label class="check_label">产能</label>
                  <input v-model="editForm.cost_price" type="text" class="edit-input edit-input-mid" />
                  <label class="check_label">生产起订量</label>
                  <input v-model="editForm.scmoq" type="text" class="edit-input edit-input-mid" />
                </div>
                <div class="edit-row">
                  <label class="check_label">配件材质</label>
                  <input v-model="editForm.caizhi" type="text" class="edit-input edit-input-mid" />
                  <label class="check_label">产品重量</label>
                  <input v-model="editForm.weight" type="text" class="edit-input edit-input-mid" />
                </div>
                <div class="edit-row">
                  <label class="check_label">已出货数量</label>
                  <input v-model="editForm.sales" type="text" class="edit-input edit-input-mid" />
                  <label class="check_label">交期</label>
                  <input v-model="editForm.original_price" type="text" class="edit-input edit-input-mid" />
                </div>
                <div class="edit-row edit-row-auto">
                  <label class="check_label">替代品牌料号</label>
                  <div class="rsku-box">
                    <label v-if="isFloorFirst" class="rsku-all">
                      <input v-model="editForm.is_rsku" type="checkbox" />
                      批量增加料号
                    </label>
                    <div
                      v-for="(r, i) in editForm.rskuRows"
                      :key="i"
                      class="rsku-item"
                      :class="{ 'is-hidden': r.hidden }"
                    >
                      <label class="rsku-show" :title="r.hidden ? '前台已隐藏，勾选可恢复显示' : '前台显示中，勾选即隐藏'">
                        <input v-model="r.hidden" type="checkbox" />{{ r.hidden ? '已隐藏' : '显示中' }}
                      </label>
                      <input v-model="r.model" type="text" class="rname" placeholder="请输入替代料号" />
                      <button type="button" class="rsku-del" @click="editForm.rskuRows.splice(i, 1)">删除</button>
                    </div>
                    <button
                      type="button"
                      class="rsku-add"
                      @click="editForm.rskuRows.push({ model: '', hidden: false })"
                    >
                      + 添加型号
                    </button>
                  </div>
                </div>
                <div class="edit-row edit-row-auto">
                  <label class="check_label">商品推荐</label>
                  <div class="edit-recommend">
                    <label><input v-model="editForm.is_hot" type="checkbox" /> 热卖</label>
                    <label><input v-model="editForm.is_recommend" type="checkbox" /> 推荐</label>
                    <label><input v-model="editForm.is_new" type="checkbox" /> 新品</label>
                    <label><input v-model="editForm.is_free" type="checkbox" /> 免费赠送</label>
                    <label><input v-model="editForm.is_discount" type="checkbox" /> 促销打折</label>
                  </div>
                </div>
                <div class="edit-row">
                  <label class="check_label">最新更新时间</label>
                  <span class="edit-static">{{ lastUpdateTime }}</span>
                </div>
              </div>
              </div>
              <div class="clear"></div>

              <!-- 大类规格（ruleData） -->
              <table v-if="ruleItemsClass.length" class="layui-table edit-rule-table">
                <colgroup>
                  <col style="width: 150px" />
                  <col />
                </colgroup>
                <thead>
                  <tr>
                    <th class="edit-spec-big">大类规格名</th>
                    <th class="edit-spec-big">
                      大类规格值
                      <span class="xkst" @click="ruleOpenClass = !ruleOpenClass">展开</span>
                    </th>
                  </tr>
                </thead>
                <tbody v-show="ruleOpenClass">
                  <tr v-for="it in ruleItemsClass" :key="it.id">
                    <td>{{ it.title }}</td>
                    <td>
                      <label v-for="v in it.values" :key="v.id" class="chkspan">
                        <input v-model="editForm.ruleChecked[v.id]" type="checkbox" /> {{ v.value }}
                      </label>
                    </td>
                  </tr>
                </tbody>
              </table>

              <!-- 子类规格（ruleData1） -->
              <table v-if="ruleItemsSub.length" class="layui-table edit-rule-table">
                <colgroup>
                  <col style="width: 150px" />
                  <col />
                </colgroup>
                <thead>
                  <tr>
                    <th class="edit-spec-sub">子类规格名</th>
                    <th class="edit-spec-sub">
                      子类规格值
                      <span class="xkst" @click="ruleOpenSub = !ruleOpenSub">展开</span>
                    </th>
                  </tr>
                </thead>
                <tbody v-show="ruleOpenSub">
                  <tr v-for="it in ruleItemsSub" :key="it.id">
                    <td>{{ it.title }}</td>
                    <td>
                      <label v-for="v in it.values" :key="v.id" class="chkspan">
                        <input v-model="editForm.ruleChecked[v.id]" type="checkbox" /> {{ v.value }}
                      </label>
                    </td>
                  </tr>
                </tbody>
              </table>

              <div class="clearfix"></div>
              <p class="w100p">
                <button type="button" class="mess_sub" :disabled="saving" @click="submitEdit">
                  {{ saving ? '提交中...' : '确定修改' }}
                </button>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>

  <!-- 图片查看器：点击图廊放大，支持缩放 / 旋转 / 拖拽 -->
  <Teleport to="body">
    <div v-if="viewerOpen" class="gd-viewer" @click="closeViewer">
      <button type="button" class="gd-viewer__close" aria-label="关闭" @click.stop="closeViewer">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
      </button>

      <div
        class="gd-viewer__stage"
        :class="{ 'is-grabbing': viewerDragging }"
        @click.stop
        @wheel.prevent="onViewerWheel"
        @mousedown="onViewerDown"
        @dblclick="resetViewer"
      >
        <img
          v-if="viewerSrc"
          class="gd-viewer__img"
          :src="viewerSrc"
          :alt="detail.name"
          :style="viewerStyle"
          draggable="false"
        >
        <span v-else class="gd-viewer__ph">暂无图片</span>
      </div>

      <div class="gd-viewer__sku">
        <b>商品料号：</b>
        <em class="sku">{{ detail.sku || '—' }}</em>
      </div>

      <div class="gd-viewer__bar" @click.stop>
        <button type="button" class="gd-viewer__act" aria-label="放大" title="放大" :disabled="viewerZoom >= 5" @click="zoomViewer(0.25)">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.7" cy="10.7" r="7.7" fill="none" stroke="currentColor" stroke-width="2.3" /><path d="M6.9 10.7h7.6M10.7 6.9v7.6" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /><path d="m16.5 16.5 4.6 4.6" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /></svg>
        </button>

        <button type="button" class="gd-viewer__act" aria-label="缩小" title="缩小" :disabled="viewerZoom <= 0.25" @click="zoomViewer(-0.25)">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.7" cy="10.7" r="7.7" fill="none" stroke="currentColor" stroke-width="2.3" /><path d="M6.9 10.7h7.6" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /><path d="m16.5 16.5 4.6 4.6" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /></svg>
        </button>

        <button type="button" class="gd-viewer__act" aria-label="复位" title="复位" @click="resetViewer">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.4 9V5.8A2.4 2.4 0 0 1 4.8 3.4h3.2" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /><path d="M16 3.4h3.2A2.4 2.4 0 0 1 21.6 5.8V9" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /><path d="M21.6 15v3.2a2.4 2.4 0 0 1-2.4 2.4H16" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /><path d="M8 20.6H4.8A2.4 2.4 0 0 1 2.4 18.2V15" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /><rect x="8.8" y="8.8" width="6.4" height="6.4" rx="0.6" fill="currentColor" /></svg>
        </button>

        <button type="button" class="gd-viewer__act" aria-label="向左旋转" title="左旋转" @click="rotateViewer(-90)">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.71 6.35A8 8 0 1 1 4.57 14.97" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /><path d="M7.71 6.35 5.74 7.73" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /><path d="M7.06 9.61 2.79 9.80 4.42 5.85Z" fill="currentColor" /></svg>
        </button>

        <button type="button" class="gd-viewer__act" aria-label="向右旋转" title="右旋转" @click="rotateViewer(90)">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16.89 6.35A8 8 0 1 0 20.03 14.97" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /><path d="M16.89 6.35 18.86 7.73" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" /><path d="M17.54 9.61 21.81 9.80 20.18 5.85Z" fill="currentColor" /></svg>
        </button>

      </div>

    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { apiPost, firstImage, imageList, money } from '~/composables/useApi'
import { addCompare, updateCompare, inCompare, useCompareVisible } from '~/composables/useCompare'
import { sortSpecsForPanel } from '~/composables/specSort'

/**
 * 盖楼单层商品块：把原商品详情页里「一件商品」的完整展示与交互抽成组件，
 * 由 pages/goods/[id].vue 按同一盖楼码(glm)平铺多份，效果与 test 旧站一致。
 */
const props = defineProps<{
  detail: any
  floor: number
  totalFloors: number
  isAdmin: boolean
  /** 是否会员(VIP 分组或付费会员卡生效中):控制「资料下载」页签的毛玻璃锁定态 */
  isVip: boolean
  loggedIn: boolean
  isFloorFirst: boolean
  /** 搜索结果带过来的 PIN 名称/料号：进入详情即选中该 PIN 位（定位到对应 sku） */
  initPin?: string
  loginRedirect: string
}>()

const emit = defineEmits<{
  (e: 'refresh'): void
  /** link：可选的「跳转链接」文案（如「开通会员」），点击直达 to */
  (e: 'toast', msg: string, link?: { text: string; to: string }): void
}>()

const { refresh: refreshCart } = useCart()
const { load: loadSite } = useSite()

const id = computed(() => Number(props.detail?.id || 0))

/* showToast:弹出顶部轻提示；$link 可带一个紧跟文案的跳转链接（如「开通会员」） */
function showToast(msg: string, link?: { text: string; to: string }) {
  emit('toast', msg, link)
}

/* storage/public/<型号目录> 匹配到的图片/PDF 素材（后端实时匹配） */
const mediaPdfs = computed<any[]>(() => {
  const list = (props.detail as any)?.mediaPdfs
  return Array.isArray(list) ? list : []
})
const images = computed<string[]>(() => {
  const d: any = props.detail || {}
  const base = imageList(d.slider_image)
  // 普通用户：只展示带水印主图（logoimg），不展示 storage/public 无水印素材
  if (!props.isAdmin) {
    const wm = String(d.logoimg || '').trim()
    return wm ? [wm] : base
  }
  // 管理员/员工与旧站一致：只看商品轮播图（无水印原图），不追加素材图
  return base
})
// 参数表里不展示自动生成项：品牌←所属供应商、品牌归属地←品牌属地、包装方式←包装单位
const AUTO_PARAM_NAMES = ['品牌', '品牌归属地', '品牌属地', '产地', '包装/方式', '包装方式', '包装单位']
// 参数信息表：先过滤自动生成项，再按统一规则排序，然后由 attrCols 拆成左右两列
const attrs = computed<any[]>(() => {
  // 从详情接口读参数数组，空值兜底成空数组
  const list = props.detail?.goodsAttr || []
  // 过滤品牌/品牌归属地/包装方式等自动生成项（它们在商品副信息行展示）
  const visible = list.filter((a: any) => !AUTO_PARAM_NAMES.includes(String(a?.name ?? '').trim()))
  // 用统一排序器按参数名 A-Z 排列，详情页顺序与筛选面板一致
  return sortSpecsForPanel(visible)
})
const contentHtml = computed(() => props.detail?.goodsContent?.content || '<p class="muted">暂无详情</p>')
const listprice = computed<any[]>(() => props.detail?.listprice || [])
const pins = computed<any[]>(() => (Array.isArray(props.detail?.pin) ? props.detail.pin : []))
const rskus = computed<string[]>(() => (Array.isArray(props.detail?.rskus) ? props.detail.rskus : []))
const img3dlist = computed<string[]>(() => {
  const d: any = props.detail || {}
  const list = props.isAdmin ? d.img3dlist_raw || d.img3dlist : d.img3dlist
  return Array.isArray(list) ? list : []
})
/* SGS / 承认书：普通用户拿水印地址，staff 用接口另给的 *_raw 原图（避免编辑表单把水印地址存回库） */
const sgsUrl = computed<string>(() => {
  const d: any = props.detail || {}
  return String((props.isAdmin ? d.sgsimg_raw || d.sgsimg : d.sgsimg) || '')
})
const comUrl = computed<string>(() => {
  const d: any = props.detail || {}
  return String((props.isAdmin ? d.comimg_raw || d.comimg : d.comimg) || '')
})

const moq = computed(() => Number(props.detail?.moq || 1))
const stock = computed(() => Number(props.detail?.stock || 0))

/* 「今日价格」用库内原始价（未乘 price1）：多楼层接口给 price_base，清仓时折前原值在 price_original */
const priceBase = computed(() => {
  const d: any = props.detail || {}
  return money(d.price_base ?? d.price_original ?? d.price)
})

/* 自营清仓（后端 ClearanceService 已把 listprice/price 换成折后价） */
const clearance = computed<any | null>(() => {
  const c = props.detail?.clearance
  return c && c.active ? c : null
})
const canBuy = computed(() => {
  if (!clearance.value) return true
  return Number(clearance.value.allow_purchase) === 1 && Number(clearance.value.stock) > 0
})
const buyBlockedText = computed(() => {
  if (!clearance.value) return '暂不可购买'
  return Number(clearance.value.stock) <= 0 ? '已售罄' : '暂停销售'
})
const hasAfterSales = computed(() => {
  const a = clearance.value?.after_sales
  if (!a) return false
  return !!(a.return || a.exchange || a.warranty || a.extra)
})
const clearanceRateNumber = computed(() =>
  String(clearance.value?.discount_text || '').replace(/折/g, '').trim()
)

const activeImg = ref(0)
const activeTab = ref(5)
/* 管理员编辑图标（右下角）：与 test 旧站一致，点开编辑面板，再点回到 PDF 工程图 */
function toggleEditTab() {
  activeTab.value = activeTab.value === 9 ? 5 : 9
}

/* 管理员「产品详情」铅笔：在 产品详情 页内展开内容编辑器（与 test 旧站 .editcont 一致） */
const contentEditing = ref(false)
const contentEditableEl = ref<HTMLElement | null>(null)
function toggleContentEdit() {
  activeTab.value = 2
  contentEditing.value = !contentEditing.value
}
async function submitContent() {
  const el = contentEditableEl.value
  if (!props.isAdmin || !el) return
  const cont = el.innerHTML
  editForm.content = cont
  saving.value = true
  try {
    await apiPost('/api/goods/ajaxsubmitcont', { id: id.value, cont })
    showToast('详情已更新')
    contentEditing.value = false
    emit('refresh')
  } catch (e: any) {
    if (import.meta.client) alert(e?.message || '修改失败')
  } finally {
    saving.value = false
  }
}
const qty = ref(moq.value)
const adding = ref(false)

/* ---------- 按 Pin 位/脚位分类 ----------
   对齐 test 旧站 goods.js 的 .addpin 逻辑：选中某个 pin 位后，标题追加 pin 名、
   商品料号换成该 pin 的编号、最新价格换成该 pin 自带的价格梯度并按数量重算单价/总价，
   图廊切到该 pin 对应的缩略图（后台「轮播图 ↔ PIN」绑定的图优先，否则文件名等于该编号）；
   再点同一个 pin 取消选择并全部还原。
   加入购物车/信息单时带上 pin 名（后端据此取该 pin 的 sku 与价格）。
   身份用下标而非 name/编号：同一商品可能有多条同名 pin（如「测试」），旧站也是逐个按钮独立高亮。 */
const selectedPinIndex = ref(-1)
const selectedPin = computed<any>(() => pins.value[selectedPinIndex.value] || null)
const pinName = computed(() => String(selectedPin.value?.name ?? ''))
const pinSuffix = computed(() => (pinName.value ? ' ' + pinName.value : ''))
const skuEff = computed(() => (selectedPin.value ? String(selectedPin.value.no ?? '') : String(props.detail?.sku || '')))

/* priceBaseEff：选中 PIN 时优先显示该 PIN 的今日价，没填就退回商品级今日价 */
const priceBaseEff = computed(() => {
  // 取出当前选中的 PIN，没选中时是 null
  const pin = selectedPin.value
  // 从 PIN 上取今日价，新字段不存在时当空串
  const v = String(pin?.price ?? '')
  // PIN 有正数今日价就格式化显示，否则用商品级 priceBase
  return v !== '' && Number(v) > 0 ? money(v) : priceBase.value
})
/* highestPriceEff：选中 PIN 时用该 PIN 的历史最高价，没填退回商品级；都没有显示横线 */
const highestPriceEff = computed(() => {
  // 取出当前选中的 PIN，没选中时是 null
  const pin = selectedPin.value
  // PIN 自己的历史最高价（新字段，老数据没有就是 undefined）
  const pinHigh = pin?.highest_price
  // PIN 有正数历史最高价就用它，否则退回商品明细的
  const v = Number(pinHigh) > 0 ? pinHigh : props.detail?.highest_price
  // 有正数就格式化，没有就显示占位符
  return Number(v) > 0 ? money(v) : '--'
})

/* pin 自带价格梯度：把 "10+" 归一成 number=10，与 detail.listprice 同构。
   null 表示「没有选中 pin」，空数组表示「选中的 pin 一档价都没填」 */
const pinPriceList = computed<any[] | null>(() => {
  const pin = pins.value[selectedPinIndex.value]
  if (!pin) return null
  const attr = pin.attr
  if (!Array.isArray(attr) || !attr.length) return []
  return attr.map((a: any) => {
    const num = String(a?.num ?? '')
    return { num, number: Number(num.replace(/[^\d.]/g, '')) || 0, price: a?.price }
  })
})

/* 梯度里「没填价」的档：按站点既有的「按最高价」算法反推显示（对齐 app/common.php::buildHighestLadder）：
   以数量最大的那个有价档为锚，base = round(锚价 / 2.2, 2)，空档价 = round(base × 该档乘数, e)，
   乘数按数量递增依次为 2.5 / 2.4 / 2.3 / 2.2，精度 e = base > 0.5 ? 2 : 3。
   已填的档一律保持原值不动；整条梯度一个价都没有时不反推（保持面议）。 */
function fillLadder(list: any[]): any[] {
  if (!Array.isArray(list) || !list.length) return list
  const mult = [2.5, 2.4, 2.3, 2.2]
  const val = (t: any) => Number(t?.price || 0)
  if (list.every((t) => val(t) > 0)) return list
  let anchorIdx = -1
  list.forEach((t, i) => {
    if (val(t) > 0) anchorIdx = i
  })
  if (anchorIdx < 0) return list
  const base = Math.round((val(list[anchorIdx]) / 2.2) * 100) / 100
  const pow = Math.pow(10, base > 0.5 ? 2 : 3)
  return list.map((t, i) => {
    if (val(t) > 0) return t
    return { ...t, price: String(Math.round(base * (mult[i] ?? mult[mult.length - 1]) * pow) / pow) }
  })
}
const listpriceEff = computed<any[]>(() => {
  const pin = pinPriceList.value
  // 选中 pin：只用该 pin 自己的梯度（一档没填 → 整列面议，不退回商品梯度）
  if (pin !== null) return fillLadder(pin)
  return fillLadder(listprice.value)
})

/* 旧站按「缩略图文件名 == pin 编号」切换主图，无匹配则不动。
   new 侧再加一层：后台「轮播图 ↔ PIN」显式绑定的 pin.img 优先（图名与料号往往对不上，
   旧站那套约定在新库只有极少数商品成立），绑定图找不到时仍按文件名兜底。 */
const pinImgBackup = ref<number | null>(null)
function imgStem(u: any): string {
  const seg = String(u || '').split('?')[0].split('/').pop() || ''
  let name = seg
  try {
    name = decodeURIComponent(seg)
  } catch (e) { /* 非法百分号编码：按原样比较 */ }
  // 水印缓存地址会带 _watermark 后缀（img_1.jpg ↔ img_1_watermark.jpg），比对时剥掉
  return name.replace(/\.[^/.]+$/, '').replace(/_watermark$/, '')
}
function findImgIndex(target: any): number {
  const t = imgStem(target)
  if (!t) return -1
  return images.value.findIndex((src) => imgStem(src) === t)
}
function syncPinImage() {
  const pin = pins.value[selectedPinIndex.value]
  if (!pin) return
  // ① 后台绑定的图；② 文件名 == PIN 料号（旧站口径）
  let idx = pin.img ? findImgIndex(pin.img) : -1
  if (idx < 0 && skuEff.value) idx = findImgIndex(skuEff.value)
  if (idx < 0) return
  if (pinImgBackup.value === null) pinImgBackup.value = activeImg.value
  activeImg.value = idx
}
function selectPin(i: number) {
  if (selectedPinIndex.value === i) {
    selectedPinIndex.value = -1
    if (pinImgBackup.value !== null) {
      activeImg.value = pinImgBackup.value
      pinImgBackup.value = null
    }
    return
  }
  selectedPinIndex.value = i
  syncPinImage()
}

/* 搜索命中 pin.no / pin.rsku 时，前台 URL 带 ?pin=<名称或料号>，进页面即选中该 PIN 位。
   先按料号精确匹配（唯一性最好），再退回按名称匹配（同名 pin 取第一个）。 */
const initPinValue = String(props.initPin || '').trim().toLowerCase()
if (initPinValue) {
  const sameNo = pins.value.findIndex((p: any) => String(p?.no ?? '').trim().toLowerCase() === initPinValue)
  const idx = sameNo >= 0
    ? sameNo
    : pins.value.findIndex((p: any) => String(p?.name ?? '').trim().toLowerCase() === initPinValue)
  if (idx >= 0) selectPin(idx)
}

// noImgPh：无图时的占位图，复用旧站实图（用动态 :src 绑定，避免被 Vite 当作模块导入）
const noImgPh = '/statics/home/default/image/no1.jpg'

const mainImg = computed(() => images.value[activeImg.value] || firstImage(props.detail?.slider_image))

/* ---------- 图廊：放大镜 / 图片兜底 ---------- */
const zoomOn = ref(false)
const zoomOrigin = ref('50% 50%')
const mainImgFailed = ref(false)
const altFail = ref<Record<number, boolean>>({})
watch(mainImg, () => {
  mainImgFailed.value = false
})
function onMainImgError() {
  // 历史商品图可能 404（storage/Product 已缺失）：自动切到下一张可用图，
  // 全部失败才显示占位。
  if (activeImg.value < images.value.length - 1) {
    activeImg.value += 1
    return
  }
  mainImgFailed.value = true
}
function onThumbError(e: Event) {
  const img = e.target as HTMLImageElement
  const btn = img.closest('.gd-thumb') as HTMLElement | null
  if (btn) btn.style.display = 'none'
  else img.style.visibility = 'hidden'
}
function onZoomMove(e: MouseEvent) {
  const el = e.currentTarget as HTMLElement
  const r = el.getBoundingClientRect()
  const x = Math.min(100, Math.max(0, ((e.clientX - r.left) / r.width) * 100))
  const y = Math.min(100, Math.max(0, ((e.clientY - r.top) / r.height) * 100))
  zoomOrigin.value = `${x}% ${y}%`
}

/* ---------- 图片查看器：点击放大 + 缩放 + 左右旋转 + 拖拽平移 ---------- */
const viewerOpen = ref(false)
const viewerRotate = ref(0)
const viewerZoom = ref(1)
const viewerPanX = ref(0)
const viewerPanY = ref(0)
const viewerDragging = ref(false)
const ZOOM_MIN = 0.25
const ZOOM_MAX = 5
/* 旋转 90/270 度时图片被转置，先按 0.66 缩一档避免超出舞台 */
const viewerFit = computed(() => (Math.abs(viewerRotate.value) % 180 === 90 ? 0.66 : 1))
const viewerStyle = computed(() => ({
  transform: `translate(${viewerPanX.value}px, ${viewerPanY.value}px) rotate(${viewerRotate.value}deg) scale(${viewerFit.value * viewerZoom.value})`
}))

const viewerSrc = ref('')
function openViewer() {
  if (!mainImg.value || mainImgFailed.value) return
  viewerSrc.value = mainImg.value
  resetViewer()
  viewerOpen.value = true
}
/* 指定图片放大（用于多图 imglist 缩略图点击查看） */
function openViewerAt(url: string) {
  if (!url) return
  viewerSrc.value = url
  resetViewer()
  viewerOpen.value = true
}
function closeViewer() {
  viewerOpen.value = false
  viewerSrc.value = ''
  onViewerUp()
  resetViewer()
}
function rotateViewer(deg: number) {
  viewerRotate.value += deg
}
function zoomViewer(delta: number) {
  const next = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, Number((viewerZoom.value + delta).toFixed(2))))
  viewerZoom.value = next
}
function resetViewer() {
  viewerRotate.value = 0
  viewerZoom.value = 1
  viewerPanX.value = 0
  viewerPanY.value = 0
  viewerDragging.value = false
}
function onViewerWheel(e: WheelEvent) {
  zoomViewer(e.deltaY < 0 ? 0.2 : -0.2)
}
let dragStart: { x: number; y: number; px: number; py: number } | null = null
/* 拖动用 window 级监听：鼠标移出舞台/移出浏览器窗口也能继续拖，同旧站 viewer 的随手拖动 */
function onViewerDown(e: MouseEvent) {
  if (e.button !== 0) return
  e.preventDefault()
  dragStart = { x: e.clientX, y: e.clientY, px: viewerPanX.value, py: viewerPanY.value }
  viewerDragging.value = true
  window.addEventListener('mousemove', onViewerMove)
  window.addEventListener('mouseup', onViewerUp)
}
function onViewerMove(e: MouseEvent) {
  if (!dragStart) return
  viewerPanX.value = dragStart.px + (e.clientX - dragStart.x)
  viewerPanY.value = dragStart.py + (e.clientY - dragStart.y)
}
function onViewerUp() {
  dragStart = null
  viewerDragging.value = false
  window.removeEventListener('mousemove', onViewerMove)
  window.removeEventListener('mouseup', onViewerUp)
}
function onViewerKey(e: KeyboardEvent) {
  if (!viewerOpen.value) return
  if (e.key === 'Escape') closeViewer()
  else if (e.key === 'ArrowLeft') rotateViewer(-90)
  else if (e.key === 'ArrowRight') rotateViewer(90)
  else if (e.key === '+' || e.key === '=') zoomViewer(0.25)
  else if (e.key === '-' || e.key === '_') zoomViewer(-0.25)
  else if (e.key === '0') resetViewer()
}

/* ---------- 技术参数：两列键值对表格 ---------- */
const attrRows = computed<any[][]>(() => {
  const list = attrs.value
  const rows: any[][] = []
  for (let i = 0; i < list.length; i += 2) rows.push(list.slice(i, i + 2))
  return rows
})
/* 参数信息：拆成左右两列展示（左列多一个） */
const attrCols = computed<any[][]>(() => {
  const list = attrs.value
  const half = Math.ceil(list.length / 2)
  return [list.slice(0, half), list.slice(half)]
})

/* ---------- 复制反馈 ---------- */
const copiedKey = ref('')
let copyTimer: ReturnType<typeof setTimeout> | null = null

/* ---------- 参数 Bento / 阶梯价 / 合计翻滚 ---------- */
const fmtNum = (n: any) => Number(n || 0).toLocaleString()

const weightGramText = computed(() => {
  const n = Number((props.detail as any)?.weight || 0)
  if (!n) return ''
  const g = n * 1000
  return (Number.isInteger(g) ? String(g) : g.toFixed(3).replace(/0+$/, '').replace(/\.$/, '')) + '克'
})

const specCards = computed(() => {
  const d: any = props.detail || {}
  return [
    { k: '包装方式', v: packaging.value },
    { k: '商品重量', v: weightGramText.value || '—' },
    { k: '计量单位', v: d.unit || 'PCS' },
    { k: '浏览次数', v: fmtNum(d.views) },
    { k: '近期成交', v: `${fmtNum(d.sales)} 单` },
    { k: '累计收藏', v: fmtNum(d.collects) }
  ]
})

const activeTierIndex = computed(() => {
  let idx = -1
  listpriceEff.value.forEach((t: any, i: number) => {
    if (Number(t.number) <= qty.value) idx = i
  })
  return idx
})
const activeTierNum = computed(() => {
  const t = listpriceEff.value[activeTierIndex.value]
  return t?.num || `${moq.value} 个起`
})

const origPrice = computed(() => {
  const d: any = props.detail || {}
  const base = unitPrice.value
  if (!(base > 0)) return ''
  // 清仓：原价取当前梯度档的 price_original（后端给出的折前价）
  if (clearance.value) {
    const tier = listpriceEff.value.find((t: any) => Number(t.number) <= qty.value)
      || listpriceEff.value[listpriceEff.value.length - 1]
    return tier?.price_original ? money(Number(tier.price_original)) : ''
  }
  if (Number(d.zhekou) > 1) return money(base * Number(d.zhekou))
  if (Number(d.is_discount) === 1) return money(base * 1.5)
  return ''
})

// 总价按「向上舍后的阶梯单价 × 数量」算，与购物车/结算页口径一致（0.08×10=0.80，不是 0.075×10=0.75）
const totalPrice = computed(() => (unitPrice.value > 0 ? qty.value * Number(money(unitPrice.value)) : 0))
const shownTotal = ref(0)
const moreOps = ref(false)

// flyToCart：复用通用飞入动画，加入成功后把主图飞到对应角标
const { flyToCart } = useFlyToCart()

const addingInfo = ref(false)
async function addInfoSheet(e?: Event) {
  // 先留住按钮元素：事件派发结束后 currentTarget 会变 null，动画就取不到起点
  const source = e?.currentTarget
  const d: any = props.detail || {}
  if (!d.id) return
  addingInfo.value = true
  try {
    await apiPost('/api/cart/add', { goods_id: d.id, num: qty.value || moq.value, name: pinName.value, type: 2 })
    showToast('已加入信息单')
    await loadSite(true)
    // 成功后把主图从按钮飞到右侧「信息单」角标
    flyToCart(source, String(mainImg.value || ''), '.ft-item[title="信息单"]')
  } catch (e: any) {
    showToast(e?.message || '加入信息单失败')
  } finally {
    addingInfo.value = false
  }
}

/* 加入海报：写入 saved_products，可在 /poster 生成海报；已加入过则提示「已在海报中」 */
const addingPoster = ref(false)
async function addPoster(e?: Event) {
  // 先留住按钮元素：事件派发结束后 currentTarget 会变 null，动画就取不到起点
  const source = e?.currentTarget
  const d: any = props.detail || {}
  if (!d.id) return
  addingPoster.value = true
  try {
    const res: any = await apiPost('/api/goods/addPoster', { id: d.id })
    await loadSite(true)
    showToast(res?.exists ? '该商品已在海报中' : '已加入海报')
    // 这次确实新增了海报条目才播动画，重复加入不播
    if (!res?.exists) flyToCart(source, String(mainImg.value || ''), '.ft-item[title="我的海报"]')
  } catch (e: any) {
    showToast(e?.message || '加入海报失败')
  } finally {
    addingPoster.value = false
  }
}

const hasDownloads = computed(() => {
  const d: any = props.detail || {}
  return !!(
    downloadPdf.value ||
    d.img2d ||
    d.img3d ||
    d.sgsimg ||
    d.comimg ||
    img3dlist.value.length
  )
})

const rootEl = ref<HTMLElement | null>(null)

onMounted(() => {
  /* SSR 首屏渲染的图片若在 hydration 前就已加载失败，error 事件不会被 Vue 捕获，
     这里主动补发一次 error，让占位兜底生效（含延迟失败的情况） */
  const sweep = () => {
    const scope: ParentNode = rootEl.value || document
    scope.querySelectorAll<HTMLImageElement>('.gd-gallery__img, .gd-thumb img, .gd-alt__pic img').forEach((el) => {
      if (el.complete && el.naturalWidth === 0) el.dispatchEvent(new Event('error'))
    })
  }
  sweep()
  setTimeout(sweep, 1500)
  setTimeout(sweep, 4000)

  window.addEventListener('keydown', onViewerKey)
})

watch(viewerOpen, (v) => {
  if (import.meta.client) document.body.style.overflow = v ? 'hidden' : ''
})

onUnmounted(() => {
  if (import.meta.client) {
    window.removeEventListener('keydown', onViewerKey)
    document.body.style.overflow = ''
    if (copyTimer) clearTimeout(copyTimer)
    if (toastTimer) clearTimeout(toastTimer)
    if (pdfPrefetchTimer) clearTimeout(pdfPrefetchTimer)
  }
})

// storeUrl：供应商代码/品牌名的跳转地址，直连管理员专用的商家目录页 /store/:id/catalog（带关注/官网入口 + 商品筛选）
const storeUrl = computed(() => {
  // 商品详情没带 seller_id 时兜底成 0，避免拼出 /store/undefined/catalog
  const sellerId = Number(props.detail?.seller_id || 0)
  // 拼上 /catalog：新页固定用带关注店铺与进入官网的店铺头
  return `/store/${sellerId}/catalog`
})


/* isMember:资料下载是否解锁——管理员/运维或会员(VIP 分组/付费会员卡生效中)直接可见,普通用户看毛玻璃 */
const isMember = computed(() => props.isAdmin || props.isVip)

/* onDownloadClick：资料下载按钮点击时触发；非会员拦下下载弹会员提示，会员放行并异步记一笔下载记录 */
function onDownloadClick(e: Event | undefined, type: string) {
  // 非会员先拦掉 <a download> 的跳转与下载
  if (!isMember.value) {
    // 阻止默认下载行为
    e?.preventDefault?.()
    // 弹顶部提示，带「开通会员」跳转链接
    showToast('开通会员后可下载全部资料', { text: '开通会员', to: '/vip' })
    // 非会员不记录，直接结束
    return
  }
  // 会员/管理员放行下载，同时异步补写下载记录
  logDown(type)
}

// logDown：异步补写资料下载记录，失败不影响用户正常下载
async function logDown(type: string) {
  // 取当前商品ID，用于写 sp_down.pid
  const goodsId = Number(props.detail?.id || 0)
  // 没有商品ID就不记录，避免写入脏数据
  if (!goodsId) return
  // try/catch 保证接口失败不打断浏览器下载
  try {
    // 调用 API 补写后台下载记录
    await apiPost('/api/goods/downLog', { goods_id: goodsId, type })
  } catch (e) {
    // 记录失败不打扰用户，下载优先
  }
}

/* 资料下载：管理员/运维用原始 PDF(ppdf)，普通用户用水印版(epdf) */
const downloadPdf = computed(() => {
  const d: any = props.detail || {}
  return props.isAdmin ? d.ppdf || d.epdf || '' : d.epdf || ''
})

const pdfUrl = computed(() => {
  const d = props.detail || {}
  if (props.isAdmin) {
    // 优先素材目录里的「工程图」（storage/public，线上存在且已做 URL 编码）
    const eng = mediaPdfs.value.find((p: any) => /工程图/.test(p.name || ''))
    if (eng?.url) return eng.url
    // 其次商品自带 PDF（ppdf/epdf，storage/Product）
    const own = d.ppdf || d.epdf || ''
    if (own) return own
    // 最后退到素材目录里的「产品图」或第一份
    const first = mediaPdfs.value.find((p: any) => /产品图/.test(p.name || '')) || mediaPdfs.value[0]
    return first?.url || ''
  }
  // 普通用户：仅水印版工程图
  return d.epdf || ''
})
const dataSheetUrl = computed(() => pdfUrl.value)

/* ==================== 普通用户 PDF 只读预览(PDF.js 画布:只看不下载) ==================== */
// pdfCanvas:只读预览画布 DOM
const pdfCanvas = ref<HTMLCanvasElement | null>(null)
// pdfPage/pdfTotal:当前页与总页数
const pdfPage = ref(1)
const pdfTotal = ref(0)
// pdfErr:画布预览失败原因(显示在工具条上,便于排查)
const pdfErr = ref('')
// pdfDoc:已加载的 PDF 文档对象(脚本内部持有,不暴露给模板)
let pdfDoc: any = null
// pdfRenderSeq:渲染序号,防止快速切换商品/页码时旧渲染覆盖新结果
let pdfRenderSeq = 0

// loadReadonlyPdf:非会员按需加载 PDF.js 并渲染当前页;动态引入,不影响 SSR
async function loadReadonlyPdf() {
  if (import.meta.server) return
  // 会员或没有工程图时不走画布分支
  if (isMember.value || !pdfUrl.value) return
  const seq = ++pdfRenderSeq
  try {
    // 动态引入 pdfjs,worker 指向打包产物,避免跨域与版本不匹配
    const pdfjs: any = await import('pdfjs-dist')
    pdfjs.GlobalWorkerOptions.workerSrc = new URL('pdfjs-dist/build/pdf.worker.min.mjs', import.meta.url).toString()
    const doc = await pdfjs.getDocument({ url: pdfUrl.value }).promise
    // 期间用户已切走(换商品/换页签)则丢弃本次加载
    if (seq !== pdfRenderSeq) { doc.destroy(); return }
    pdfDoc = doc
    pdfTotal.value = doc.numPages
    if (pdfPage.value > doc.numPages) pdfPage.value = 1
    await renderPdfPage()
  } catch (e: any) {
    // 加载失败(网络/worker)也显示原因
    pdfErr.value = String(e?.message || e || 'load failed').slice(0, 120)
  }
}

// renderPdfPage:把当前页画到 canvas,宽度自适应容器并按设备像素比提升清晰度
async function renderPdfPage() {
  if (!pdfDoc || !pdfCanvas.value) return
  const seq = ++pdfRenderSeq
  try {
    const page = await pdfDoc.getPage(pdfPage.value)
    const base = page.getViewport({ scale: 1 })
    const wrapW = (pdfCanvas.value.parentElement as HTMLElement | null)?.clientWidth || 800
    const scale = Math.min(wrapW / base.width, 1.6)
    const viewport = page.getViewport({ scale })
    const dpr = window.devicePixelRatio || 1
    pdfCanvas.value.width = viewport.width * dpr
    pdfCanvas.value.height = viewport.height * dpr
    pdfCanvas.value.style.width = viewport.width + 'px'
    pdfCanvas.value.style.height = viewport.height + 'px'
    const ctx = pdfCanvas.value.getContext('2d') as CanvasRenderingContext2D
    // v4 的 render 返回 RenderTask,渲染异常在 task.promise 上,必须显式等待才能捕获
    const task = page.render({ canvasContext: ctx, viewport })
    await task.promise
  } catch (e: any) {
    // 渲染失败把原因显示到页码旁,便于发现与排查(如 worker/版本不兼容)
    pdfErr.value = String(e?.message || e || 'render failed').slice(0, 120)
  }
}

// 翻页后重渲染当前页
watch(pdfPage, () => { renderPdfPage() })

// 页签切到「PDF工程图」且非会员且有图时,懒加载画布预览
watch(() => [activeTab.value, isMember.value, pdfUrl.value] as const, ([tab, member, url]) => {
  if (tab === 5 && !member && url) loadReadonlyPdf()
}, { immediate: true })

// 组件卸载时释放 PDF 文档句柄
onUnmounted(() => {
  if (pdfDoc) {
    try { pdfDoc.destroy() } catch { /* 忽略释放异常 */ }
    pdfDoc = null
  }
})

/* 工程图 iframe：加 #view=FitH 让 PDF 默认按宽度铺满阅读器 */
const pdfFrameUrl = computed(() => (pdfUrl.value ? `${pdfUrl.value}#view=FitH` : ''))
const isPdf = computed(() => {
  const ext = String(props.detail?.ext || '').toLowerCase()
  return ext === 'pdf' || /\.pdf($|\?)/i.test(pdfUrl.value)
})

/* PDF 预取（整体思路）：详情页打开 3 秒后，后台静默请求一次工程图 PDF 地址——
   服务端对从未被访问过的 PDF 要现场合成水印（实测约 5 秒）再慢速下发，
   提前拉进浏览器 HTTP 缓存后，用户点「PDF工程图」页签几乎秒开；失败无副作用，点开时照常加载 */

// pdfPrefetchTimer：预取用的定时器句柄；离开详情页时要清掉，避免已关闭的页面还在发请求
let pdfPrefetchTimer: ReturnType<typeof setTimeout> | null = null
// pdfPrefetched：已预取过的地址；地址没变就不重复下载（同一详情只预取一次）
let pdfPrefetched = ''

// schedulePdfPrefetch：pdfUrl 就绪或变化时（重新）安排 3 秒后的预取；
// 服务端渲染阶段直接返回——fetch 和定时器只能跑在浏览器里
function schedulePdfPrefetch() {
  // 只在浏览器端执行，SSR 不跑
  if (!import.meta.client) return
  // pdfUrl 变化时先取消上一轮还没触发的定时器，避免拿旧地址预取
  if (pdfPrefetchTimer) clearTimeout(pdfPrefetchTimer)
  // 商品没配工程图 PDF 时什么都不做
  if (!pdfUrl.value) return
  // 延迟 3 秒再发：避开页面首屏（详情接口、主图冷合成）抢带宽的窗口
  pdfPrefetchTimer = setTimeout(() => {
    // 触发时再核对一次地址，防止定时期间详情已切换成别的商品
    if (!pdfUrl.value || pdfUrl.value === pdfPrefetched) return
    // 记录本次预取的地址，下次不再重复下载
    pdfPrefetched = pdfUrl.value
    // 静默预取：响应体不使用，浏览器会把它写进 HTTP 缓存；出错吞掉即可
    fetch(pdfUrl.value).catch(() => {})
  }, 3000)
}

// pdfUrl 一变（进入详情/切换商品）就重新安排预取；immediate 让首次进入详情也生效
watch(pdfUrl, schedulePdfPrefetch, { immediate: true })

const packaging = computed(() => {
  const d = props.detail || {}
  if (d.bzdw) return (d.bzs ? `${d.bzs}PCS/` : '') + d.bzdw
  return '--'
})

/* copyTextValue：商品料号复制按钮写进剪贴板的文本，格式对齐 test 旧站隐藏 textarea（一行一条、无空行）。
   取页面显示值而非接口原始值：名称带 pin 后缀、料号用 skuEff、含税价格用当前数量档的 unitPrice 兜底 detail.price */
const copyTextValue = computed(() => {
  const d: any = props.detail || {}
  const price = unitPrice.value > 0 ? unitPrice.value : (d.price || '')
  return [
    `名称: ${d.name || ''}${pinSuffix.value || ''}`,
    `料号: ${skuEff.value || ''}`,
    `最小起订：${d.moq || ''}`,
    `交期：${d.original_price || ''}`,
    `包装方式：${packaging.value}`,
    `含税价格: ${price}`
  ].join('\n')
})

// 数量对应的阶梯单价（取满足数量的最高档）；选中 pin 位时按该 pin 的梯度算。
//   1) 命中档有价 → 用它；
//   2) 命中档没填（数量低于最低档则从最低档起）→ 往数量更大的方向找第一个有价的档；
//   3) 该方向都没有 → 往数量更小的方向找最近的有价档；
//   4) 整条梯度一个价都没有 → 0（显示「面议」）。商品自身的梯度后端已保证有价；
//      选中的 pin 一档没填就是要显示面议，所以这里不再回退商品价
const unitPrice = computed(() => {
  const list = listpriceEff.value
  let hit = -1
  list.forEach((t: any, i: number) => {
    if (Number(t.number) <= qty.value) hit = i
  })
  const at = Number(list[hit >= 0 ? hit : 0]?.price || 0)
  if (at > 0) return at
  const start = hit >= 0 ? hit : 0
  for (let i = start + 1; i < list.length; i++) {
    const p = Number(list[i].price || 0)
    if (p > 0) return p
  }
  for (let i = start - 1; i >= 0; i--) {
    const p = Number(list[i].price || 0)
    if (p > 0) return p
  }
  return 0
})

/* 合计数字翻滚（在 unitPrice 之后定义，避免 immediate watch 触发 TDZ） */
watch(
  totalPrice,
  (to, from) => {
    if (!import.meta.client) {
      shownTotal.value = Number(to || 0)
      return
    }
    const start = Number(from || 0)
    const end = Number(to || 0)
    if (start === end) {
      shownTotal.value = end
      return
    }
    const t0 = performance.now()
    const step = (t: number) => {
      const p = Math.min(1, (t - t0) / 320)
      const e = 1 - Math.pow(1 - p, 3)
      shownTotal.value = start + (end - start) * e
      if (p < 1) requestAnimationFrame(step)
      else shownTotal.value = end
    }
    requestAnimationFrame(step)
  },
  { immediate: true }
)

function prevImg() {
  if (!images.value.length) return
  activeImg.value = (activeImg.value - 1 + images.value.length) % images.value.length
}
function nextImg() {
  if (!images.value.length) return
  activeImg.value = (activeImg.value + 1) % images.value.length
}

function changeQty(delta: number) {
  const next = Number(qty.value || moq.value) + delta
  qty.value = Math.max(moq.value, stock.value > 0 ? Math.min(next, stock.value) : next)
}
function onQtyInput(e: any) {
  let n = Number(e?.target?.value) || moq.value
  if (n < moq.value) n = moq.value
  if (stock.value > 0 && n > stock.value) n = stock.value
  qty.value = n
}

async function copyText(text: any, key = '') {
  const val = String(text ?? '')
  if (!import.meta.client || !val) return
  let ok = false
  // 优先用异步剪贴板 API（仅 https/localhost 可用），失败则回退到 execCommand
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(val)
      ok = true
    }
  } catch {
    ok = false
  }
  if (!ok) {
    try {
      const ta = document.createElement('textarea')
      ta.value = val
      ta.setAttribute('readonly', '')
      ta.style.position = 'fixed'
      ta.style.top = '-9999px'
      document.body.appendChild(ta)
      ta.select()
      ok = document.execCommand('copy')
      document.body.removeChild(ta)
    } catch {
      ok = false
    }
  }
  if (key) {
    copiedKey.value = ok ? key : ''
    if (copyTimer) clearTimeout(copyTimer)
    copyTimer = setTimeout(() => (copiedKey.value = ''), 1600)
  }
  showToast(ok ? '复制成功' : '复制失败，请手动选择复制')
}

/* 收藏状态：由父级按楼层注入 detail.favorite，操作后本地即时更新 */
const favorite = ref(false)
watch(
  () => props.detail?.favorite,
  (v: any) => {
    favorite.value = !!v
  },
  { immediate: true }
)

async function collect() {
  if (!props.loggedIn) return navigateTo(`/login?redirect=${encodeURIComponent(props.loginRedirect)}`)
  const d: any = props.detail || {}
  try {
    if (favorite.value) {
      await apiPost('/api/userCollect/removeByGoodsId', { goods_id: id.value })
      favorite.value = false
      showToast('已取消收藏')
    } else {
      await apiPost('/api/userCollect/add', {
        goods_id: id.value,
        goods_name: d.name || '',
        goods_pic: firstImage(d.slider_image) || firstImage(d.logoimg) || '/statics/home/default/image/no-pic.jpg',
        price: Number(d.price || 0)
      })
      favorite.value = true
      showToast('收藏成功')
    }
  } catch (e: any) {
    showToast(e?.message || '操作失败，请稍后重试')
  }
}

// inCompareList：当前楼层商品是否已在对比栏（控制「对比」按钮高亮）
const inCompareList = computed(() => inCompare(Number(id.value)))

// toggleCompare：点「对比」把当前楼层商品加入底部对比栏；已在栏里就用最新资料刷新那一格
function toggleCompare() {
  // 只要点了「对比」就先展开对比栏，保证能重新唤出（加成功或已存在都展开）
  useCompareVisible().value = true
  // 从楼层 detail 抽一份最新快照：名称/料号/品牌/图/手册/类目/封装/描述/参数
  const d: any = props.detail || {}
  // 描述：把详情 HTML 去标签、压空白后截 120 字，够对比表展示又不至于太长
  const desc = String(d.content || '')
    .replace(/<[^>]+>/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
    .slice(0, 120)
  // 类目：取面包屑路径的最后一个（叶子分类）名称
  const cate = Array.isArray(d.catePath) && d.catePath.length ? d.catePath[d.catePath.length - 1]?.name || '' : ''
  // 组装快照对象，加入与刷新两条路共用这一份数据
  const snapshot = {
    id: Number(id.value),
    name: String(d.name || ''),
    sku: String(skuEff.value || d.sku || ''),
    sellerId: Number(d.seller_id || 0),
    brand: String(d.sellername || d.bname || ''),
    ladder: listpriceEff.value.map((p: any) => ({ num: String(p?.num ?? p?.number ?? '').replace(/\+/g, '').trim(), price: Number(p?.price) > 0 ? String(p.price) : '' })), // ①价格：取当前生效梯度（含 pin/兜底补价），对比表逐档展示；无价档存空串显示面议
    stock: stock.value, // ②库存：复用本组件 stock 计算属性（detail.stock 转数字）
    image: mainImg.value || firstImage(d.slider_image) || firstImage(d.logoimg) || '',
    pdf: dataSheetUrl.value || '',
    cate,
    pack: packaging.value === '--' ? '' : String(packaging.value),
    originalPrice: String(d.original_price || ''), // 交期行数据：商品原价
    moq: String(d.moq || ''), // 起订量行数据
    weight: String(d.weight || ''), // 商品毛重行数据
    desc,
    attrs: (attrs.value || []).map((a: any) => ({ name: String(a?.name ?? ''), value: String(a?.value ?? '') }))
  }
  // 已在栏里：不重复占格，而是用最新快照覆盖旧值，封装/描述跟库里保持一致
  if (inCompareList.value) {
    updateCompare(snapshot)
    showToast('对比栏商品已存在（资料已按最新刷新）')
    return
  }
  // 不在栏里：尝试追加，并按返回值给对应提示
  const res = addCompare(snapshot)
  if (res === 'full') showToast('对比栏已满（最多 8 个），请先移除后再添加')
  else showToast('已加入对比栏')
}

function validateQty(): boolean {
  if (qty.value < moq.value) {
    if (import.meta.client) alert(`购买数量不可小于起订量 ${moq.value}`)
    return false
  }
  if (stock.value > 0 && qty.value > stock.value) {
    if (import.meta.client) alert('购买数量超过库存，请重新选择')
    return false
  }
  return true
}

async function submitCart(): Promise<boolean> {
  if (!props.loggedIn) {
    await navigateTo(`/login?redirect=${encodeURIComponent(props.loginRedirect)}`)
    return false
  }
  if (!props.detail || !validateQty()) return false
  adding.value = true
  try {
    await apiPost('/api/cart/add', {
      goods_id: props.detail.id,
      num: qty.value,
      name: pinName.value
    })
    await refreshCart()
    return true
  } catch (e: any) {
    if (import.meta.client) alert(e?.message || '加入购物车失败')
    return false
  } finally {
    adding.value = false
  }
}

/* 加入购物车：留在当前页（旧逻辑会直接跳到购物车，属于误跳），只给一次轻提示 */
async function addCart(e?: Event) {
  // 先留住按钮元素：事件派发结束后 currentTarget 会变 null，动画就取不到起点
  const source = e?.currentTarget
  if (!(await submitCart())) return
  if (import.meta.client) {
    showToast('已加入购物车')
    // 成功后把主图从按钮飞到页头购物车图标
    flyToCart(source, String(mainImg.value || ''), '.hd-cart__ico')
  }
}

/* 立即购买：直接进购物车结算 */
async function buyNow() {
  if (await submitCart()) await navigateTo('/cart')
}

function consult() {
  if (import.meta.client) alert('请联系客服')
}

function fileName(path: string) {
  if (!path) return ''
  const parts = String(path).split('/')
  return parts[parts.length - 1]
}

// ===== 商品信息修改：仅 管理员(group_id=1) / 运维(group_id=2) 可见 =====
const bzdwOptions = ['编带', '吸塑盘', '袋装', '管装', '盒装', '箱装', '捆', '卷', '本', '--']

const editForm = reactive<any>({
  seller_id: 0,
  brand_id: 0,
  company: '', company1: '', address: '', web: '', code: '',
  contacts: '', phone: '', contacts1: '', phone1: '', tel: '', fax: '', qq: '', email: '',
  name: '', sku: '', osku: '', beizhu: '',
  price: '', original_price: '', cost_price: '', sales: '', stock: '', moq: '', scmoq: '',
  bzs: '', bzdw: '', caizhi: '', weight: '',
  is_hot: false, is_recommend: false, is_new: false, is_free: false, is_discount: false,
  is_rsku: false,
  gid: 0,
  imglist: [] as string[],
  rskuRows: [] as { model: string; hidden: boolean }[],
  /* 价格梯度（数量档 + 单价）与历史最高价：仅管理员可改，保存走 ajaxsubmit */
  listprice: [] as { num: string; price: string }[],
  highest_price: '',
  ruleChecked: {} as Record<string, boolean>,
  content: ''
})

/* 「最新价格」标题旁的 ⓘ：显示/隐藏当前今日价格与历史最高价（仅管理员可见） */
const priceShow = ref(false)

/* 价格梯度：四档默认档位（与后台「批量价格」一致） */
const defaultLadderNums = ['10+', '100+', '1000+', '10000+']
function blankLadder() {
  return defaultLadderNums.map((num) => ({ num, price: '' }))
}
function addLadderRow() {
  editForm.listprice.push({ num: '', price: '' })
}
// removeImage：删除报价图表第 index 张，先二次确认防误点（用原生 confirm，与 submitEdit 里「批量增加料号」的确认口径保持一致）
function removeImage(index: number) {
  if (!confirm('确定要删除这张报价图表吗？')) return
  editForm.imglist.splice(index, 1)
}
/* 与后端 app/common.php::dataPrice() 同算法：最高价优先，否则今日价 × 2.5/2.4/2.3/2.2 */
function recalcLadder() {
  const price = Number(editForm.price) || 0
  const highest = Number(editForm.highest_price) || 0
  const mult = [2.5, 2.4, 2.3, 2.2]
  if (highest > 0) {
    const bp = Math.round((highest / 2.2) * 100) / 100
    const e = bp > 0.5 ? 2 : 3
    editForm.listprice = defaultLadderNums.map((num, i) => ({
      num,
      price: i === 3 ? String(highest) : String(Number((bp * mult[i]).toFixed(e)))
    }))
    return
  }
  if (price > 0) {
    editForm.listprice = defaultLadderNums.map((num, i) => ({
      num,
      price: String(Number((price * mult[i]).toFixed(3)))
    }))
  }
}

const ruleItems = computed<any[]>(() => {
  const d: any = props.detail || {}
  const out: any[] = []
  for (const rd of [d.ruleData, d.ruleData1]) {
    if (rd && Array.isArray(rd.items)) out.push(...rd.items)
  }
  return out
})

function syncEditForm() {
  const d: any = props.detail
  if (!d) return
  const s = d.sellerInfo || {}
  Object.assign(editForm, {
    seller_id: s.id || d.seller_id || 0,
    brand_id: d.brand_id || 0,
    company: s.name || '', company1: s.name1 || '', address: s.address || '', web: s.web || '', code: s.code || '',
    contacts: s.contacts || '', phone: s.phone || '', contacts1: s.contacts1 || '', phone1: s.phone1 || '',
    tel: s.tel || '', fax: s.fax || '', qq: s.qq || '', email: s.email || '',
    name: d.name || '', sku: d.sku || '', osku: d.osku || '', beizhu: d.beizhu || '',
    price: d.price_base ?? d.price ?? '', original_price: d.original_price || '', cost_price: d.cost_price || '',
    sales: d.sales || '', stock: d.stock || '', moq: d.moq || '', scmoq: d.scmoq || '',
    bzs: d.bzs || '', bzdw: d.bzdw || '', caizhi: d.caizhi || '', weight: d.weight || '',
    is_hot: Number(d.is_hot) === 1, is_recommend: Number(d.is_recommend) === 1,
    is_new: Number(d.is_new) === 1, is_free: Number(d.is_free) === 1, is_discount: Number(d.is_discount) === 1,
    // 「料号增加」默认不勾：勾上才把本组料号追加到同盖楼码的其它型号
    is_rsku: false,
    gid: Number(d.gid_stored) || 0,
    imglist: Array.isArray(d.imglist) ? d.imglist.slice() : [],
    rskuRows: Array.isArray(d.rsku_list) ? d.rsku_list.map((r: any) => ({ model: r.model, hidden: !!r.hidden })) : [],
    listprice:
      Array.isArray(d.listprice) && d.listprice.length
        ? d.listprice.map((p: any) => ({ num: String(p?.num ?? ''), price: String(p?.price ?? '') }))
        : blankLadder(),
    highest_price: d.highest_price != null ? String(d.highest_price) : '',
    content: d.goodsContent?.content || ''
  })
  const ca = d.checkarray || {}
  const rc: Record<string, boolean> = {}
  for (const it of ruleItems.value) {
    const arr = ca[it.id] || []
    for (const v of it.values || []) {
      if (arr.includes(v.value)) rc[v.id] = true
    }
  }
  editForm.ruleChecked = rc
}

watch(() => props.detail, syncEditForm, { immediate: true })

const saving = ref(false)
/* 大类 / 子类规格表默认收起（对应 test 的「展开」） */
const ruleOpenClass = ref(false)
const ruleOpenSub = ref(false)
const ruleItemsClass = computed<any[]>(() => {
  const d: any = props.detail || {}
  return d.ruleData && Array.isArray(d.ruleData.items) ? d.ruleData.items : []
})
const ruleItemsSub = computed<any[]>(() => {
  const d: any = props.detail || {}
  return d.ruleData1 && Array.isArray(d.ruleData1.items) ? d.ruleData1.items : []
})

/* 多图：本地选择文件上传（替代手写链接），成功后将返回地址追加到 imglist */
const imgFileInput = ref<HTMLInputElement | null>(null)
const uploading = ref(false)
function pickImages() {
  if (uploading.value) return
  imgFileInput.value?.click()
}
async function onImagesPicked(e: Event) {
  const input = e.target as HTMLInputElement
  const files = Array.from(input.files || [])
  if (!files.length) return
  uploading.value = true
  try {
    for (const file of files) {
      const fd = new FormData()
      fd.append('file', file)
      const res = await $fetch<any>('/api/common/uploadFile', { method: 'POST', body: fd })
      const url = res?.data?.url
      if (url) {
        editForm.imglist.push(String(url).replace(/^https?:\/\/[^/]+/, ''))
      } else {
        showToast(res?.msg || '上传失败')
      }
    }
  } catch {
    showToast('上传失败')
  } finally {
    uploading.value = false
    input.value = ''
  }
}

/* 最新更新时间：update_time 有效则用它，否则回退 create_time */
const lastUpdateTime = computed(() => {
  const d: any = props.detail || {}
  const up = String(d.update_time || '')
  if (up && up !== '1970-01-01 00:00:00') return up
  return String(d.create_time || '') || '--'
})

async function submitEdit() {
  if (!props.isAdmin) return
  // 「料号增加」只追加，不覆盖其它型号原有的替代料号；保存前把影响范围讲清楚
  if (import.meta.client && editForm.is_rsku) {
    const names = editForm.rskuRows.map((r: any) => String(r.model || '').trim()).filter((x: string) => !!x)
    const list = names.length ? names.join('、') : '（当前为空）'
    if (
      !confirm(
        `已勾选[批量增加料号]：\n这 ${names.length} 条替代料号（${list}）\n将增加到盖楼码的全部 ${props.totalFloors} 个型号`
      )
    )
      return
  }
  saving.value = true
  try {
    const rule: Record<string, string> = {}
    for (const it of ruleItems.value) {
      for (const v of it.values || []) {
        if (editForm.ruleChecked[v.id]) rule[v.id] = v.value
      }
    }
    const payload: any = {
      id: id.value,
      seller_id: editForm.seller_id,
      brand_id: editForm.brand_id,
      company: editForm.company, company1: editForm.company1, address: editForm.address,
      web: editForm.web, code: editForm.code,
      contacts: editForm.contacts, phone: editForm.phone, contacts1: editForm.contacts1, phone1: editForm.phone1,
      tel: editForm.tel, fax: editForm.fax, qq: editForm.qq, email: editForm.email,
      name: editForm.name, sku: editForm.sku, osku: editForm.osku, beizhu: editForm.beizhu,
      price: editForm.price, original_price: editForm.original_price, cost_price: editForm.cost_price,
      sales: editForm.sales, stock: editForm.stock, moq: editForm.moq, scmoq: editForm.scmoq,
      bzs: editForm.bzs, bzdw: editForm.bzdw, caizhi: editForm.caizhi, weight: editForm.weight,
      is_hot: editForm.is_hot ? 1 : 2,
      is_recommend: editForm.is_recommend ? 1 : 2,
      is_new: editForm.is_new ? 1 : 2,
      is_free: editForm.is_free ? 1 : 0,
      is_discount: editForm.is_discount ? 1 : 0,
      gid: editForm.gid,
      imglist: editForm.imglist.filter((x: string) => !!x),
      rsku: editForm.rskuRows.map((r: any) => r.model).filter((x: string) => !!x),
      rsku_hidden: editForm.rskuRows.filter((r: any) => r.hidden).map((r: any) => r.model).filter((x: string) => !!x),
      /* 价格梯度：number 由 num 里的数字得出（后端保存时也会重算，这里给个一致值） */
      listprice: editForm.listprice
        .map((t: any) => ({
          num: String(t.num || '').trim(),
          number: Number(String(t.num || '').replace(/[^\d.]/g, '')) || 0,
          price: String(t.price ?? '').trim()
        }))
        .filter((t: any) => t.num && t.price !== ''),
      highest_price: editForm.highest_price,
      rule
    }
    if (editForm.is_rsku) payload.is_rsku = 1
    await apiPost('/api/goods/ajaxsubmit', payload)
    if (import.meta.client) {
      showToast('更新成功')
      // 对齐 test 旧站：保存成功后重载页面（旧站为 layer.msg 后 location.href = location.href），
      // 由商品页顶部重新呈现；scrollRestoration 置 manual 防止浏览器还原滚动位置而仍停在表单处
      setTimeout(() => {
        if ('scrollRestoration' in window.history) window.history.scrollRestoration = 'manual'
        window.location.reload()
      }, 1000)
    }
  } catch (e: any) {
    if (import.meta.client) alert(e?.message || '修改失败')
  } finally {
    saving.value = false
  }
}

let toastTimer: ReturnType<typeof setTimeout> | null = null

/* 供父级悬浮操作舱调用/读取 */
defineExpose({ buyNow, unitPrice, moq, qty })
</script>

<style scoped>
/* 大屏（≥1600px）容器收窄为 1200px 居中：全局容器此时会拉宽到 1560px，
   商品摘要卡内资料列被拉宽后右侧留大片空白，内容观感偏左。
   token-bridge.css 用 max-width: var(--max) !important 控制容器宽度，
   故这里在页面根上覆盖 --max（自定义属性随继承生效），并以同等 !important 兜底，仅影响本页。 */
@media (min-width: 1600px) {
  .goods-detail-page {
    --max: 1200px;
  }
  .goods-detail-page .container {
    max-width: 1200px !important;
  }
}
/* 参数信息：固定表格布局，参数/参数值各占一半，左右两表完全一致 */
.detailSec2 .picsbx .picbx1 { table-layout: fixed; }
.detailSec2 .picsbx .picbx1 th.is-1 { width: 50%; }
/* 顶部留白统一收窄：左右两列必须同值（24px → 8px），否则商品名称与主图错位；
   带上 .detailInfo_l.is-multiImg 才能压过线上 goods.css 的 .detailInfo_l.is-multiImg .detailImg 权重 */
.detailInfo .detailInfo_l.is-multiImg .detailImg,
.detailInfo .detailKys {
  padding-top: 8px;
}
/* detailMedia--lg：「资料下载」页签内的资料表字号放大   goods.css:213/216 把资料名（th）和「下载」按钮（a）都钉在 12px，读起来偏小；
   这里统一提到 14px，并把按钮内边距、资料名的行距按同比例放大，避免字大了还挤在一起。
   选择器带 .detailMedia--lg，不影响其它用到 .detailMedia 的地方 */
/* 普通用户 PDF 只读预览:画布 + 简易翻页条,无工具栏无下载按钮 */
.pdf-readonly {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  padding: 12px;
}
.pdf-readonly__bar {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  width: 100%;
  padding: 8px 12px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #f7f9fc;
}
.pdf-readonly__meta {
  color: var(--c-ink-2);
  font-size: 12.5px;
}
.pdf-readonly__acts button {
  height: 28px;
  padding: 0 12px;
  margin-right: 6px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  background: #fff;
  color: var(--c-ink-2);
  font-size: 12.5px;
  cursor: pointer;
}
.pdf-readonly__acts button:disabled {
  color: var(--c-line);
  cursor: not-allowed;
}
.pdf-readonly__tip {
  margin-left: auto;
  color: var(--c-muted);
  font-size: 12px;
}
/* 预览失败时文案变得更醒目，避免被当成普通说明忽略 */
.pdf-readonly__tip.is-err {
  color: var(--c-hot);
}
.pdf-readonly__canvas {
  max-width: 100%;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  user-select: none;
}
.detailSec .detailMedia--lg > table > tbody > tr > th {
  padding: 6px 12px;
  font-size: 14px;
}
.detailSec .detailMedia--lg > table > tbody > tr > td {
  padding: 6px 0;
  font-size: 14px;
}
.detailSec .detailMedia--lg > table > tbody > tr > td a {
  font-size: 14px;
  line-height: 20px;
  padding: 4px 28px;
}
/* detailHd--name：商品名称标题的字号与行高
   bootstrap.min.css 给 h1 设了 font-size:calc(1.375rem + 1.5vw)，宽屏能算到 40px+，文字框比标题盒还高，
   goods.css 画在 .detailHd 上的 border-bottom 就压到名字中间。这里把字号钉回 18px；
   行高给 24px 让盒子收得住 18px 文字，模板里 padding:8px 0 再撑出上下留白，分割线就落在名称下方 */
.detailKys .detailHd--name {
  font-size: 18px;
  line-height: 24px;
  /* goods.css 的 height:70px 交给 flex 自行撑满 padding，否则 24px 行盒 + 16px 内边距会被截成 17px */
  display: flex;
  align-items: center;
  /* insetDivider：压掉 goods.css 在 .detailHd 上画的通宽 border-bottom，
     改由 ::after 在标题内左右各缩进 20px 画分割线，实现立创式「不连到边缘」效果 */
  border-bottom: none;
}
.detailKys .detailHd--name::after {
  content: '';
  position: absolute;
  left: 0;
  right: 20px;
  bottom: 0;
  border-bottom: 1px solid var(--c-line);
}
.detailKys .detailHd--name .detailHd_cap {
  line-height: 24px;
}
/* 轮播主图/缩略图：按原始比例显示，避免被拉伸（全局 goods.css 设了 width/height:100%）。
   主图改为自适应尺寸、不再撑满容器：撑满 + object-fit:contain 会留下留白，
   border-radius 只能切到留白，照片四角看着仍是直角（img 上其实已有 10px 圆角）；
   尺寸收到照片本身后圆角才真正落在画面上。 */
.detailImg .slide_imgs > li {
  /* 内联 display:flex 让 img 尺寸收回到照片本身（见下条规则）；
     align-items 不能保持默认 stretch，否则图片又被拉满高度、object-fit 再留白 */
  align-items: center;
  justify-content: center;
}
.detailImg .slide_imgs > li > img {
  display: block;
  width: auto;
  height: auto;
  max-width: 94%;
  max-height: 94%;
  object-fit: contain;
  background: #fff;
  border-radius: var(--r-md);
}
/* 缩略图框：沿用旧主题 5px 圆角，统一到令牌并显式声明裁剪 */
.detailImg .slide_page .page-box li div {
  border-radius: var(--r-sm);
  overflow: hidden;
}
.detailImg .slide_page .page-box li div img {
  object-fit: contain;
  background: #fff;
  border-radius: var(--r-sm);
}
/* PDF 工程图：铺满编辑区（宽度 100%，高度撑满可视区域） */
.pdf-frame {
  display: block;
  width: 100%;
  height: max(720px, calc(100vh - 180px));
  border: 0;
}
.pdf-img {
  display: block;
  width: 100%;
  height: auto;
}
/* 放大查看：旧主题把 .bnt-pdf 绝对定位且页签栏 overflow:hidden，容易被裁掉；改回文档流靠右稳显 */
.bnt-pdf {
  position: static;
  float: right;
  margin: -6px 16px 0 auto;
}
/* 仅限制图文详情内图片，勿影响主图（.slide_imgs>li>img 需保持 max-width:94%） */
.detailSpec :deep(img) {
  max-width: 100%;
}
/* 收藏 / 对比 / 加入信息单 / 加入海报：统一小描边按钮，图标颜色随按钮（含 hover） */
.left-bnt :deep(.btn.bjdbnt),
.viewbnt :deep(.btn.bjdbnt) {
  display: inline-block;
  width: auto;
  min-width: 96px;
  height: 36px;
  padding: 0 18px;
  line-height: 34px;
  background: #fff !important;
  border: 1px solid #dcdcdc !important;
  color: #666 !important;
  border-radius: var(--r-xs);
  font-size: 14.5px;
  text-decoration: none;
  box-sizing: border-box;
}
/* 「对比」按钮已加入对比栏时高亮为主题蓝（与收藏激活态同款提权写法） */
.left-bnt :deep(.btn.bjdbnt.replace-bnt.is-on),
.left-bnt .btn.bjdbnt.replace-bnt.is-on {
  background: var(--c-accent) !important;
  border-color: var(--c-accent) !important;
  color: #fff !important;
}
.left-bnt :deep(.btn.bjdbnt i),
.viewbnt :deep(.btn.bjdbnt i) {
  color: inherit !important;
  font-size: 13.5px;
  margin-right: 5px;
}
.left-bnt :deep(.btn.bjdbnt:hover),
.viewbnt :deep(.btn.bjdbnt:hover) {
  border-color: var(--c-accent) !important;
  color: var(--c-accent) !important;
  background: #fff !important;
}
.viewbnt :deep(.btn.bjdbnt) {
  margin-right: 10px;
}

/* 商品料号一键复制：可点文本 + 复制成功态 */
.copy-txt {
  cursor: pointer;
}
.copy-txt:hover {
  color: var(--c-accent);
}
/* 复制图标与商品料号文本保持间距，避免贴在一起 */
.copy-sku {
  margin-left: 6px;
  font-size: 14px;
  color: var(--c-label);
  cursor: pointer;
  vertical-align: middle;
  transition: color 0.16s ease;
}
.copy-sku:hover {
  color: var(--c-accent);
}
.copy-sku.is-copied {
  color: var(--c-green) !important;
}

/* detailHd__copy：标题后的复制图标，垂直居中；默认灰、hover 蓝、复制成功走上面的绿色态 */
.detailHd__copy {
  margin-left: 8px;
  font-size: 16px;
  vertical-align: middle;
  color: var(--c-label);
  cursor: pointer;
  transition: color 0.16s ease;
}
.detailHd__copy:hover {
  color: var(--c-accent);
}

/* ed-help：圆形「?」提示按钮；气泡绝对定位在按钮下方，hover / 键盘聚焦才淡入 */
.ed-help {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 15px;
  height: 15px;
  margin: 0 2px;
  border: 1px solid #b9c4d0;
  border-radius: 50%;
  color: #7a8797;
  font-size: 11.5px;
  line-height: 1;
  cursor: help;
  vertical-align: middle;
}
/* ed-help__tip：气泡本体，两行文案由模板里的 <br> 换行；小三角用 ::after 画 */
.ed-help__tip {
  position: absolute;
  top: calc(100% + 8px);
  left: 50%;
  transform: translateX(-50%);
  padding: 8px 10px;
  border-radius: 6px;
  background: rgba(38, 50, 65, 0.95);
  color: #fff;
  font-size: 13px;
  font-weight: 400;
  line-height: 1.6;
  white-space: nowrap;
  opacity: 0;
  visibility: hidden;
  transition: opacity 0.16s ease;
  z-index: 40;
}
.ed-help__tip::after {
  content: '';
  position: absolute;
  bottom: 100%;
  left: 50%;
  margin-left: -5px;
  border: 5px solid transparent;
  border-bottom-color: rgba(38, 50, 65, 0.95);
}
.ed-help:hover .ed-help__tip,
.ed-help:focus-visible .ed-help__tip {
  opacity: 1;
  visibility: visible;
}

/* 管理员「产品详情」内容编辑器 */
.content-editor {
  margin-top: 16px;
  padding-top: 16px;
  border-top: 1px dashed var(--c-line);
}
.content-editor__acts {
  margin: 10px 0 0;
  text-align: center;
}
.edit-content-rich {
  background: #fff;
  border: 1px solid #dcdfe6;
  border-radius: var(--r-xs);
  font-size: 14.5px;
  line-height: 1.75;
  min-height: 240px;
  outline: none;
  padding: 10px 12px;
}
.edit-content-rich:focus {
  border-color: var(--c-accent);
}
.edit-content-rich img {
  max-width: 100%;
}

/* 管理员「商品信息修改」：版面与 test 旧站（.editBox + table.ta1/ta2）保持一致。
   这里刻意复刻旧站的色值与尺寸（红标签 #d40e0e、输入框边框 #dedede、确定修改 #06C 等），
   属于「还原旧站观感」的刻意例外，未套用站点设计令牌。
   两栏用 flex 行实现（旧站是浮动表格行，套在现有全局 table 样式下会错位）。 */
.edit-panel {
  padding: 30px;
}
.edit-form {
  background: #fff;
}
/* 两栏用 flex 且等高：左栏被撑到右栏高度，多图上传靠 margin-top:auto 贴底 */
.edit-body {
  display: flex;
  align-items: stretch;
  gap: 20px;
}
.edit-col {
  float: none;
}
.edit-col-l {
  display: flex;
  flex: 0 0 480px;
  flex-direction: column;
  width: 480px;
  margin-right: 0;
}
.edit-col-r {
  flex: 0 0 550px;
  width: 550px;
}
/* 固定行高在 flex 竖排里不被压缩 */
.edit-col-l > .edit-row {
  flex: 0 0 auto;
}
.edit-row {
  display: flex;
  align-items: center;
  height: 35px;
}
.edit-row.edit-row-auto {
  height: auto;
  align-items: flex-start;
  padding: 5px 0;
}
.check_label {
  flex: 0 0 100px;
  margin-right: 10px;
  color: #d40e0e;
  font-size: 13.5px;
  line-height: 1.4;
  text-align: right;
}
.edit-input {
  box-sizing: border-box;
  flex: 0 0 auto;
  height: 30px;
  padding: 0 10px;
  border: 1px solid #dedede;
  color: #757575;
  font-size: 13.5px;
}
.edit-col-l .edit-input-wide {
  width: 370px;
}
.edit-col-l .edit-input-mid {
  flex: 1 1 0;
  width: auto;
  min-width: 0;
}
.edit-col-r .edit-input-wide {
  width: 399px;
}
.edit-col-r .edit-input-mid {
  flex: 1 1 0;
  width: auto;
  min-width: 0;
}
.edit-select {
  box-sizing: border-box;
  flex: 1 1 0;
  min-width: 0;
  height: 30px;
  padding: 0 8px;
  border: 1px solid #dedede;
  border-radius: 4px;
  background: #fff;
  color: #757575;
  font-size: 13.5px;
}
.edit-static {
  overflow: hidden;
  color: #757575;
  font-size: 13.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.beizhu {
  box-sizing: border-box;
  width: 370px;
  height: 150px;
  padding: 5px;
  border: 1px solid #dcdcdc;
  color: #757575;
  font-size: 13.5px;
  line-height: 18px;
  resize: vertical;
}
.rsku-box {
  flex: 1 1 auto;
  min-width: 0;
}
/* 「料号增加」：虚线框圈出，文案写明只追加到同盖楼码的其它型号 */
.rsku-all {
  display: block;
  margin-bottom: 6px;
  padding: 4px 8px;
  border: 1px dashed #d40e0e;
  border-radius: 3px;
  color: #d40e0e;
  font-size: 13.5px;
  line-height: 18px;
  cursor: pointer;
}
.rsku-all input {
  margin: 0 4px 0 0;
  vertical-align: -1px;
}

/* 价格梯度编辑（管理员）：数量 × 单价逐档一行 */
.ladder-box {
  flex: 1 1 auto;
  min-width: 0;
}
.ladder-row {
  display: flex;
  align-items: center;
  margin-bottom: 5px;
}
.ladder-num {
  box-sizing: border-box;
  width: 150px;
  height: 28px;
  padding: 0 8px;
  border: 1px solid #dcdcdc;
  border-radius: 3px;
  color: #757575;
  font-size: 13.5px;
}
.ladder-x {
  margin: 0 6px;
  color: #999;
  font-size: 12.5px;
}
.ladder-price {
  box-sizing: border-box;
  width: 120px;
  height: 28px;
  padding: 0 8px;
  border: 1px solid #dcdcdc;
  border-radius: 3px;
  color: #757575;
  font-size: 13.5px;
}
.ladder-del {
  width: auto;
  height: 24px;
  margin-left: 8px;
  padding: 0 8px;
  border: 1px solid #ff4d4f;
  border-radius: 3px;
  background: #fff;
  color: #ff4d4f;
  font-size: 12.5px;
  line-height: 22px;
  cursor: pointer;
}
.ladder-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  margin-top: 6px;
}
.ladder-add,
.ladder-recalc {
  width: auto;
  height: 26px;
  padding: 0 10px;
  border: 1px dashed #409eff;
  border-radius: 3px;
  background: #fff;
  color: #409eff;
  font-size: 12.5px;
  line-height: 24px;
  cursor: pointer;
}
.ladder-recalc {
  border-style: solid;
  border-color: #67c23a;
  color: #3f8f2e;
}
.ladder-high {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: #666;
  font-size: 12.5px;
}
.ladder-tip {
  margin: 6px 0 0;
  color: #999;
  font-size: 12.5px;
  line-height: 18px;
}
/* 替代品牌料号 */
.edit-ta2 tr.rlc .rsku-cell {
  padding: 4px 0;
}
.rsku-item {
  display: flex;
  align-items: center;
  margin-bottom: 5px;
}
/* 勾选框带状态文字（勾上=前台隐藏，沿用旧站语义），隐藏行整行置灰+删除线 */
.rsku-show {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  width: 72px;
  margin-right: 6px;
  color: #409eff;
  font-size: 12.5px;
  cursor: pointer;
}
.rsku-show input {
  width: 14px;
  height: 14px;
  margin: 0 4px 0 0;
}
.rsku-item.is-hidden .rsku-show {
  color: #bbb;
}
.rsku-item.is-hidden .rname {
  color: #bbb;
  text-decoration: line-through;
}
.rname {
  box-sizing: border-box;
  width: 300px;
  height: 28px;
  padding: 0 8px;
  border: 1px solid #dcdfe6;
  border-radius: 4px;
  font-size: 13.5px;
}
.rsku-del {
  width: auto;
  height: 24px;
  margin-left: 8px;
  padding: 0 8px;
  border: 1px solid #ff4d4f;
  border-radius: 3px;
  background: #fff;
  color: #ff4d4f;
  font-size: 12.5px;
  line-height: 22px;
  cursor: pointer;
}
.rsku-add {
  width: auto;
  height: 26px;
  margin-top: 5px;
  padding: 0 10px;
  border: 1px dashed #409eff;
  border-radius: 3px;
  background: #fff;
  color: #409eff;
  font-size: 12.5px;
  line-height: 24px;
  cursor: pointer;
}
/* 商品推荐 */
.edit-recommend label {
  display: inline-block;
  margin-right: 14px;
  color: #333;
  font-size: 13.5px;
  cursor: pointer;
}
.edit-recommend input[type='checkbox'] {
  width: 14px;
  height: 14px;
  margin: 0 3px 0 0;
  vertical-align: -2px;
}
/* 多图上传：沿用上方表单的标签 + 26px 虚线描边按钮 + 100px 小图块 */
.edit-upload {
  width: 100%;
  margin-top: auto; /* 推到左栏底部：与右栏「最新更新时间」齐平 */
}
.upload-box {
  flex: 1 1 auto;
  min-width: 0;
}
/* 与「+ 新增一梯 / + 添加型号」完全同尺寸同色 */
.upload-add {
  width: auto;
  height: 26px;
  padding: 0 10px;
  border: 1px dashed #409eff;
  border-radius: 3px;
  background: #fff;
  color: #409eff;
  font-size: 12.5px;
  line-height: 24px;
  cursor: pointer;
}
.upload-add:hover:not(:disabled) {
  background: #ecf5ff;
}
.upload-add:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.upload-list {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 8px;
}
.upload-item {
  width: 100px;
}
.upload-item img {
  display: block;
  width: 100px;
  height: 100px;
  border: 1px solid #dedede;
  border-radius: 3px;
  background: #fff;
  object-fit: cover;
}
/* 删除：白底红框，与价格梯度/替代料号的「删除」一致 */
.upload-del {
  display: block;
  width: 100%;
  height: 22px;
  margin-top: 4px;
  padding: 0;
  border: 1px solid #ff4d4f;
  border-radius: 3px;
  background: #fff;
  color: #ff4d4f;
  font-size: 12px;
  line-height: 20px;
  cursor: pointer;
}
.upload-del:hover {
  background: #ff4d4f;
  color: #fff;
}
.img-file {
  display: none;
}
/* 大类 / 子类规格 */
.edit-rule-table {
  margin-top: 10px;
}
/* 与表单其它标签/输入框一致（13.5px），颜色沿用原来的红/蓝区分 */
.edit-spec-big {
  color: #ff0000;
  font-size: 13.5px;
}
.edit-spec-sub {
  color: #0e01bf;
  font-size: 13.5px;
}
.edit-rule-table .chkspan {
  margin-right: 15px;
  color: #000;
  font-size: 12.5px;
}
.edit-rule-table .chkspan input {
  width: 16px;
  height: 16px;
  margin: -2px 3px 0 0;
}
.xkst {
  margin-left: 8px;
  padding: 1px 8px;
  border-radius: 3px;
  background: #f2f2f2;
  color: #666;
  font-size: 12.5px;
  cursor: pointer;
}
.xkst:hover {
  background: var(--c-accent);
  color: #fff;
}
/* 确定修改 */
.w100p {
  float: left;
  width: 100%;
  margin-top: 20px;
  text-align: center;
}
.mess_sub {
  width: 150px;
  padding: 5px 20px;
  border: 0;
  background: #06c;
  color: #fff;
  font-size: 14.5px;
  text-align: center;
  cursor: pointer;
}
.mess_sub:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.clear {
  clear: both;
}

/* 侧边工具栏：收起后仍保留「展开」入口（goods_cate.css 里 .zhankai 是 display:none） */
.zhankai { display: block; }
.zhankai:hover { background: var(--c-accent-dark); }
.toolbox-unfold { left: 0; border-radius: 0 var(--r-sm) var(--r-sm) 0; }
.toolbox-funsItm { border-radius: 0 var(--r-sm) var(--r-sm) 0; }
/* ---------- 图廊占位（无图 / 主图全部加载失败） ---------- */
/* 尺寸沿用 goods.css 的 .slide_imgs>li>img（width/height 100%、max 94%），这里只补观感修正 */
.gd-noimg {
  cursor: default;
  object-fit: contain;
  background: #fff;
}
/* ---------- 盖楼导航：固定在左侧，仅多层时出现 ---------- */
.gd-floors {
  position: fixed;
  left: 14px;
  top: 50%;
  z-index: 900;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  max-height: 74vh;
  padding: 8px 6px;
  overflow-y: auto;
  transform: translateY(-50%);
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-card);
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.14);
}
.gd-floors::-webkit-scrollbar {
  width: 4px;
}
.gd-floors::-webkit-scrollbar-thumb {
  border-radius: 2px;
  background: var(--c-line);
}
.gd-floors__cap {
  padding: 2px 0 5px;
  color: var(--c-label);
  font-size: 11px;
  line-height: 1.25;
  text-align: center;
}
.gd-floors__item {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 30px;
  border-radius: var(--r-pill);
  color: var(--c-muted);
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
  font-variant-numeric: tabular-nums;
  transition: background 0.2s ease, color 0.2s ease;
}
.gd-floors__item:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.gd-floors__item.is-active {
  background: var(--c-accent);
  color: #fff;
  box-shadow: 0 4px 12px rgba(10, 111, 214, 0.3);
}
@media (max-width: 1500px) {
  .gd-floors {
    display: none;
  }
}
/* ---------- Tab 空态 ---------- */
.gd-tabs__empty {
  padding: 40px 0;
  margin: 0;
  color: var(--c-label);
  font-size: 14px;
  text-align: center;
}
/* ---------- 悬浮操作舱 / 图片查看器 / 站内轻提示 ---------- */
/* ---------- 悬浮操作舱 ---------- */
.gd-dock {
  position: fixed;
  left: 50%;
  bottom: 22px;
  z-index: 90;
  display: flex;
  align-items: center;
  gap: 14px;
  max-width: 760px;
  padding: 10px 12px 10px 20px;
  border-radius: var(--r-pill);
  background: rgba(255, 255, 255, 0.96);
  box-shadow: 0 16px 44px rgba(15, 23, 42, 0.18);
  backdrop-filter: saturate(1.6) blur(12px);
  transform: translateX(-50%);
}
.gd-dock__name {
  overflow: hidden;
  max-width: 260px;
  color: var(--c-ink);
  font-size: 14.5px;
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.gd-dock__meta {
  flex: 0 0 auto;
  font-size: 12.5px;
}
.gd-dock__price {
  flex: 0 0 auto;
  margin-left: auto;
  color: var(--c-price);
  font-size: 20.5px;
  font-weight: 700;
}
.gd-dock__price i {
  margin-right: 1px;
  font-size: 12.5px;
  font-style: normal;
}
.gd-dock__btn {
  flex: 0 0 auto;
  height: 40px;
  padding: 0 26px;
  border: 0;
  border-radius: var(--r-pill);
  background: linear-gradient(135deg, #1d6fe8, var(--c-accent));
  color: #fff;
  font-size: 14.5px;
  font-weight: 600;
  cursor: pointer;
  box-shadow: 0 6px 16px rgba(0, 148, 232, 0.3);
  transition: var(--ease, all 0.2s ease-in-out);
}
.gd-dock__btn:hover:not(:disabled) {
  transform: translateY(-1px);
}
.gd-dock__btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.gd-dock-enter-active,
.gd-dock-leave-active {
  transition: opacity 0.24s ease, transform 0.24s ease;
}
.gd-dock-enter-from,
.gd-dock-leave-to {
  opacity: 0;
  transform: translate(-50%, 16px);
}

/* ---------- 图片查看器 ---------- */
.gd-viewer {
  position: fixed;
  inset: 0;
  z-index: 3000;
  background: rgba(8, 14, 24, 0.92);
  backdrop-filter: blur(4px);
  -webkit-backdrop-filter: blur(4px);
}
.gd-viewer__close {
  position: absolute;
  z-index: 3;
  top: 22px;
  right: 24px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  padding: 0;
  border: 1px solid rgba(226, 232, 240, 0.24);
  border-radius: 50%;
  background: rgba(248, 250, 252, 0.08);
  color: #e2e8f0;
  cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease;
}
.gd-viewer__close:hover {
  background: var(--c-accent);
  border-color: var(--c-accent);
  color: #fff;
}
.gd-viewer__close svg {
  width: 17px;
  height: 17px;
}
/* 舞台铺满整屏：图片可在任意位置自由拖动，料号/按键作为浮层压在其上 */
.gd-viewer__stage {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  cursor: zoom-in;
  user-select: none;
}
.gd-viewer__stage.is-grabbing {
  cursor: grabbing;
}
.gd-viewer__img {
  max-width: 100%;
  max-height: calc(100% - 200px);
  object-fit: contain;
  transition: transform 0.28s cubic-bezier(0.22, 0.61, 0.36, 1);
  will-change: transform;
}
/* 拖拽过程中去掉过渡，避免跟手延迟 */
.gd-viewer__stage.is-grabbing .gd-viewer__img {
  transition: none;
}
.gd-viewer__ph {
  color: rgba(148, 163, 184, 0.9);
  font-size: 14.5px;
}
.gd-viewer__bar {
  position: absolute;
  z-index: 2;
  left: 50%;
  bottom: 18px;
  transform: translateX(-50%);
  display: flex;
  align-items: center;
  gap: 2px;
  padding: 4px 8px;
  border-radius: 11px;
  background: rgba(0, 0, 0, 0.55);
  backdrop-filter: blur(6px);
  -webkit-backdrop-filter: blur(6px);
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.35);
}
.gd-viewer__act {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 40px;
  padding: 0;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: #f1f5f9;
  font-family: inherit;
  cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease;
}
.gd-viewer__act:hover:not(:disabled) {
  background: rgba(255, 255, 255, 0.16);
  color: #fff;
}
.gd-viewer__act:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}
.gd-viewer__act svg {
  width: 26px;
  height: 26px;
}
.gd-viewer__sku {
  position: absolute;
  z-index: 2;
  left: 50%;
  bottom: 92px;
  transform: translateX(-50%);
  display: inline-flex;
  align-items: baseline;
  gap: 10px;
  padding: 0 8px;
  white-space: nowrap;
  pointer-events: none;
  text-shadow: 0 1px 3px rgba(0, 0, 0, 0.65);
}
.gd-viewer__sku b {
  color: #e8eef6;
  font-size: 20.5px;
  font-weight: 400;
}
.gd-viewer__sku em {
  color: #fff;
  font-size: 20.5px;
  font-style: normal;
  font-weight: 400;
}

/* ---------- 站内轻提示 ---------- */
.gd-toast {
  position: fixed;
  left: 50%;
  top: 96px;
  z-index: 3200;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px 12px 14px;
  transform: translateX(-50%);
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-card);
  box-shadow: 0 16px 40px rgba(15, 23, 42, 0.16);
  color: var(--c-ink);
  font-size: 14px;
  font-weight: 500;
}
.gd-toast > svg {
  width: 18px;
  height: 18px;
  flex: 0 0 auto;
  color: var(--c-green);
}
.gd-toast__link {
  padding-left: 10px;
  border-left: 1px solid var(--c-line);
  /* 跳转链接统一用站点主红色，和普通说明文字区分开 */
  color: var(--c-hot);
  font-size: 13.5px;
  font-weight: 700;
  text-decoration: none;
}
.gd-toast__link:hover {
  text-decoration: underline;
}
.gd-toast-enter-active,
.gd-toast-leave-active {
  transition: opacity 0.24s ease, transform 0.24s ease;
}
.gd-toast-enter-from,
.gd-toast-leave-to {
  opacity: 0;
  transform: translateX(-50%) translateY(-10px);
}
/* ===== 右侧购买面板：布局不变，重绘为新版卡片风格 ===== */
.detailSide .detailSec,
.detailSide .detailSec2 {
  padding: 16px;
  margin-bottom: 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
}
/* detailSide：旧主题 goods.css:132 给它刷了整块白底 + 15px 圆角 + 10px 上内边距，
   与本页给 .detailSec 加的白卡叠成了「白底包白卡」，上下各多露出一条白色边；
   这里只保留布局，白底/圆角/最小高度全交给内部 .detailSec */
.detailSide {
  background: transparent;
  border-radius: 0;
  padding-top: 0;
  min-height: 0;
}
.detailSide .loug {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 8px;
  padding: 2px 12px;
  border-radius: var(--r-pill);
  /* 楼层角标与 test 旧站一致：当前楼层用红色标识 */
  background: var(--c-hot);
  color: #fff;
  font-size: 12.5px;
  font-weight: 700;
}
.detailSide .mintitle {
  margin: 0 0 10px;
  padding-left: 10px;
  border-left: 3px solid var(--c-accent);
  color: var(--c-ink);
  font-size: 14.5px;
  font-weight: 700;
  line-height: 1.3;
}
/* mt20：给「购买数量」这类紧跟上一块的小标题留一点呼吸，只补 4px——
   原来 10px 会把「库存数量」表格和「购买数量」标题拉得太开 */
.detailSide .mintitle.mt20 {
  margin-top: 4px;
}

/* 「最新价格」标题后的当前价格（仅管理员，对齐旧站的内联显示） */
.mintitle--price {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 2px 6px;
}
.price-title {
  flex: 0 0 auto;
  white-space: nowrap;
}
.price-toggle {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 16px;
  height: 16px;
  padding: 0;
  border: 1px solid #b9c4d0;
  border-radius: 50%;
  background: #fff;
  color: #7a8797;
  font-size: 11.5px;
  font-style: italic;
  line-height: 14px;
  text-align: center;
  cursor: pointer;
}
.price-toggle:hover,
.price-toggle.is-on {
  border-color: #409eff;
  color: #409eff;
}
.price-cur {
  display: inline-flex;
  flex: 1 0 100%;
  flex-wrap: nowrap;
  align-items: baseline;
  gap: 4px;
  color: #8b98a9;
  font-size: 12.5px;
  font-weight: 400;
  line-height: 20px;
  white-space: nowrap;
}
.price-cur em {
  font-style: normal;
}
.price-cur b {
  margin-right: 8px;
  color: #d40e0e;
  font-size: 14.5px;
  font-weight: 700;
}
/* alignPriceCur：让「今日价格/历史最高价」行与「最新价格」标题共用同一条左缘。
   旧 goods.css 的 .mintitle{text-indent:20px} 会被 .price-title 和 .price-cur 里的 em/b 各自继承，
   单靠负 margin 只会让两行各偏一边；这里在 flex 容器上把 20px 缩进换成等量左内边距并清零 text-indent，
   标题与 ⓘ 的视觉位置不变，第二行文字回到标题同一竖线 */
.detailSide .mintitle.mintitle--price {
  text-indent: 0;
  padding-left: 30px;
}
/* alignPriceCurRow：清掉负 margin 与旧主题 .mintitle span{margin-left:10px}，让第二行贴齐容器左缘 */
.detailSide .mintitle--price .price-cur {
  margin-left: 0;
}
/* alignPriceHead：价格梯度表头右对齐，让「价格梯度」标签右端与下方 10+/100+ 右端同一竖线
   （「单价」表头本就与 ￥ 数值同列） */
.detailSide .detailPri thead th.td-num {
  text-align: right;
}
/* alignPriWidth：清掉旧 goods.css 的 width:90%+margin-left:5%（整表右移 5%），
   表格左缘回到卡片内边距，再用 padding-left 把整块推到接近「今日价格」数值的位置（可微调） */
.detailSide .detailPri {
  width: 100%;
  margin-left: 0;
  padding-left: 12px;
}
.detailSide .pintitle2 {
  margin-bottom: 10px;
  padding-left: 10px;
  border-left: 3px solid var(--c-accent);
  color: var(--c-ink);
  font-size: 14.5px;
  font-weight: 700;
}
/* 价格 / 库存表 */
.detailSide .detailPri table {
  width: 100%;
  border-collapse: collapse;
  overflow: hidden;
  table-layout: fixed;
}
/* alignPriCols：价格梯度表与库存数量表共用同一套列宽（左列 52.5% 右对齐、右列 47.5% 左对齐），
   使「单价/￥1.53」与「数值（PCS）/45153PCS」从同一条竖线起排，同时左列 10+/100+ 与 深圳仓 也收在同一条线 */
.detailSide .detailPri thead th:first-child,
.detailSide .detailPri tbody td:first-child { width: 52.5%; }
/* alignPriThirdCol：带「原价」的三列表里把原价列收窄到 72px，给中间单价列留 70px；
   否则 52.5% + 旧主题 110px 会把单价列挤到 32px，数字压到原价列上 */
.detailSide .detailPri thead th.td-num22 { width: 72px; }
.detailSide .detailPri tbody td { white-space: normal; word-break: break-word; }
.detailSide .detailPri thead th {
  padding: 8px 10px;
  border: 0;
  background: var(--c-bg);
  color: var(--c-muted);
  font-size: 13px;
  font-weight: 600;
  text-align: left;
}
.detailSide .detailPri thead th:first-child {
  border-radius: var(--r-sm) 0 0 var(--r-sm);
}
.detailSide .detailPri thead th:last-child {
  border-radius: 0 var(--r-sm) var(--r-sm) 0;
}
.detailSide .detailPri tbody td {
  padding: 9px 10px;
  border-bottom: 1px dashed var(--c-line-2);
  color: var(--c-ink-2);
  font-size: 13.5px;
}
.detailSide .detailPri tbody tr:last-child td {
  border-bottom: 0;
}
/* 库存数量表：左列（信息/广东仓）左对齐、右列（数值/PCS 数）紧跟在左列右侧，
   两列都左对齐而不是各贴一边——50/50 分宽会让中间空出一大块。
   旧主题给 .td-num2 / .td-num3 设了「右对齐+30px 左内边距」/「左对齐+60px 左内边距」，
   而本页 thead th 是 10px 左对齐，两行会错位，这里一并压掉 */
.detailSide .detailPri .stock-table th,
.detailSide .detailPri .stock-table td {
  padding: 8px 10px;
}
/* 左列宽度取 52.5%，与上方「价格梯度」列同宽；
   表头「信息」和数据「广东仓」都右对齐，一起收在 1057 这条线上（与 10+/100+ 右端同一列） */
.detailSide .detailPri .stock-table .td-num2 {
  width: 52.5%;
  white-space: nowrap;
  text-align: right;
}
/* 右列从「单价」列同一个起点开始（多 10px 左内边距），表头与数值一起左对齐 */
.detailSide .detailPri .stock-table .td-num3 {
  width: auto;
  padding-left: 10px;
  text-align: left;
}
.detailSide .detailPri tbody tr.text-warning td {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.detailSide .detailPri tbody tr.text-warning td:first-child {
  border-radius: var(--r-sm) 0 0 var(--r-sm);
}
.detailSide .detailPri tbody tr.text-warning td:last-child {
  border-radius: 0 var(--r-sm) var(--r-sm) 0;
}
.detailSide .detailPri a {
  color: var(--c-accent);
  text-decoration: none;
}
/* 购买数量 */
.detailSide .detailAdd {
  margin-top: 6px;
  padding: 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-bg);
}
.detailSide .detailAdd table {
  width: 100%;
}
.detailSide .detailAdd_box {
  display: inline-flex;
  align-items: center;
  height: 38px;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
}
.detailSide .detailAdd_num {
  width: 64px;
  height: 100%;
  /* goods.css 的 padding:0 14px 会挤占 64px 输入框的内容区 */
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-size: 14.5px;
  text-align: center;
  outline: 0;
}
.detailSide .detailAdd_add,
.detailSide .detailAdd_minus {
  /* goods.css 把 +/- 定位成 absolute（飞到卡片角落），这里恢复文档流内排布 */
  position: static;
  width: 34px;
  height: 100%;
  border: 0;
  background: #fff;
  color: var(--c-muted);
  font-size: 16.5px;
  cursor: pointer;
  transition: background 0.18s ease, color 0.18s ease;
}
.detailSide .detailAdd_add:hover,
.detailSide .detailAdd_minus:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.detailSide .detailAdd_ky p {
  margin: 0 0 5px;
  font-size: 13.5px;
}
.detailSide .detailAdd_ky p:last-child {
  margin-bottom: 0;
}
.detailSide .numikx {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 10px;
}
.detailSide .numikx span {
  padding: 2px 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  color: var(--c-muted);
  font-size: 12.5px;
}
.detailSide .detailAdd_op {
  display: flex;
  gap: 10px;
  /* 旧 goods.css 给 .detailAdd_op 定宽 320px，右栏（28.75%）下按钮行会冲出卡片，必须拉回自适应 */
  width: auto;
  margin-top: 12px;
  padding-top: 0;
}
.detailSide .detailAdd_op .btn {
  flex: 1 1 0;
  height: 42px;
  /* goods.css 的 padding:0 / line-height:48px 会残留，这里显式收回 */
  padding: 0;
  line-height: 1.2;
  border: 0;
  border-radius: var(--r-pill);
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: transform 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
}
.detailSide .detailAdd_op .is-add {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.detailSide .detailAdd_op .is-add:hover {
  background: #d6ebff;
}
.detailSide .detailAdd_op .is-buy {
  background: linear-gradient(135deg, #1d6fe8, var(--c-accent));
  color: #fff;
  box-shadow: 0 8px 18px rgba(10, 111, 214, 0.28);
}
.detailSide .detailAdd_op .is-buy:hover {
  transform: translateY(-1px);
  box-shadow: 0 12px 24px rgba(10, 111, 214, 0.34);
}
.detailSide .right-note {
  margin-top: 12px;
  padding: 8px 12px;
  border-radius: var(--r-sm);
  background: var(--c-bg);
  color: var(--c-muted);
  font-size: 13px;
}
.detailSide .right-note span {
  color: var(--c-hot);
  font-weight: 700;
}
/* 加入信息单 / 加入海报（nowrap+margin-right:0+padding 收窄：窄栏下「加入信息单」不再折行，间距统一交给 gap）；
   padding-left:0 用于抵消主题 goods.css 的 .viewbnt{padding-left:20px}，否则整排按钮比上方「加入购物车/立即购买」右移 20px 不对齐 */
.detailSide .viewbnt {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: 12px;
  padding-left: 0;
}
.detailSide .viewbnt .btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  flex: 1 1 0;
  height: 38px;
  margin-right: 0;
  padding: 0 12px;
  white-space: nowrap;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  color: var(--c-muted) !important;
  font-size: 14px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease;
}
.detailSide .viewbnt .btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent) !important;
}
.detailSide .viewbnt .btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
/* 收藏按钮激活态（goods.css 的 .bjdbnt 用了 !important 强制色，这里同步提权） */
.goods-detail-page .coll.is-on {
  background: var(--c-accent) !important;
  color: #fff !important;
}

/* ---------- 商品不存在：空态卡片 ---------- */
.gd-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  max-width: 560px;
  margin: 80px auto;
  padding: 48px 28px 44px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: 0 8px 30px rgba(15, 23, 42, 0.06);
  text-align: center;
}
.gd-empty__ico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 72px;
  height: 72px;
  margin-bottom: 18px;
  border-radius: 50%;
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.gd-empty__ico svg {
  width: 38px;
  height: 38px;
}
.gd-empty__title {
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: 20.5px;
  font-weight: 700;
}
.gd-empty__desc {
  margin: 0 0 24px;
  color: var(--c-label);
  font-size: 14px;
}
.gd-empty__acts {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 12px;
}
.gd-empty__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 40px;
  padding: 0 26px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  color: var(--c-muted);
  font-size: 14.5px;
  text-decoration: none;
  transition: all 0.2s ease;
}
.gd-empty__btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.gd-empty__btn--primary {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}
.gd-empty__btn--primary:hover {
  border-color: var(--c-accent-dark);
  background: var(--c-accent-dark);
  color: #fff;
}
@media (max-width: 900px) {
  .gd-empty {
    margin: 40px 12px;
    padding: 36px 18px 32px;
  }
}

@media (max-width: 900px) {
  .gd-dock {
    left: 12px;
    right: 12px;
    max-width: none;
    transform: none;
    border-radius: var(--r-md);
  }
  .gd-dock-enter-from,
  .gd-dock-leave-to {
    transform: translateY(16px);
  }
}
/* 盖楼平铺：每层商品块都要完整可见，并包含内部浮动（否则块高被 .box-height 压到 1000px，
   底部 PDF 区溢出到下一层，造成楼层重叠）。goods.css 的 .products{display:none}/.pro-active
   仅用于单块显隐，这里统一改为 flow-root。 */
.container.box-height.products.pro-active {
  display: flow-root !important;
}

/* 自营清仓信息区（价格区上方；沿用旧主题观感，但色值走设计令牌） */
.clr-info {
  margin: 0 0 14px;
  padding: 12px 14px;
  border: 1px solid rgba(231, 76, 60, 0.35);
  border-radius: var(--r-sm);
  background: rgba(231, 76, 60, 0.05);
}
.clr-info__hd {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
}
.clr-info__tag {
  padding: 3px 9px;
  border: 1px solid rgba(231, 76, 60, 0.28);
  border-radius: var(--r-pill);
  background: rgba(231, 76, 60, 0.08);
  color: var(--c-hot);
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.02em;
}
/* 折扣与对应价格梯度档位合成一个徽标：「7折/10000+」 */
.clr-info__rate {
  display: inline-flex;
  align-items: baseline;
  margin-left: auto;
  padding: 6px 14px 7px;
  border-radius: var(--r-pill);
  background: var(--c-hot);
  color: #fff;
  line-height: 1;
  box-shadow: var(--sh-soft);
}
.clr-info__rate b {
  font-size: 24.5px;
  font-weight: 800;
  letter-spacing: -0.02em;
}
.clr-info__rate i {
  margin-left: 1px;
  font-size: 13px;
  font-style: normal;
  font-weight: 700;
}
.clr-info__price {
  display: flex;
  align-items: baseline;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 2px;
}
.clr-info__now {
  color: var(--c-price);
  font-size: 26.5px;
  font-weight: 800;
  line-height: 1.1;
}
/* 价格对应的价格梯度档位：「¥1.883/10000+」 */
.clr-info__now em {
  margin-left: 1px;
  color: var(--c-label);
  font-size: 13.5px;
  font-style: normal;
  font-weight: 600;
  letter-spacing: 0;
}
.clr-info__old {
  color: var(--c-label);
  font-size: 13px;
  text-decoration: line-through;
}
.clr-info__save {
  padding: 1px 8px;
  border-radius: var(--r-xs);
  background: rgba(231, 76, 60, 0.12);
  color: var(--c-hot);
  font-size: 12px;
  font-weight: 600;
}
.clr-info__meta {
  margin-top: 9px;
  padding-top: 8px;
  border-top: 1px dashed rgba(231, 76, 60, 0.22);
}
.clr-info__row {
  margin: 4px 0;
  color: var(--c-ink-2);
  font-size: 13px;
  line-height: 1.7;
}
.clr-info__row em,
.clr-info__after p em {
  margin-right: 6px;
  color: var(--c-label);
  font-style: normal;
}
.clr-info__after {
  margin-top: 8px;
  padding-top: 8px;
  border-top: 1px dashed rgba(231, 76, 60, 0.25);
}
.clr-info__after summary {
  color: var(--c-accent);
  font-size: 13px;
  cursor: pointer;
}
.clr-info__after p {
  margin: 5px 0 0;
  color: var(--c-ink-2);
  font-size: 13px;
  line-height: 1.7;
}
.clr-info__note {
  color: var(--c-label) !important;
  font-size: 12px !important;
}
.clr-info__state {
  margin: 8px 0 0;
  padding: 6px 10px;
  border-radius: var(--r-xs);
  font-size: 13px;
  font-weight: 600;
  text-align: center;
}
.clr-info__state.is-out {
  background: var(--c-line-2);
  color: var(--c-label);
}
.clr-info__state.is-pause {
  background: rgba(231, 76, 60, 0.12);
  color: var(--c-hot);
}
</style>
