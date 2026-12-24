<template>
  <div class="goods-editor-page">
    <!-- 页头：标题 + 最新盖楼码（对齐旧后台编辑器顶部的标题行） -->
    <div class="ed-head">
      <span class="ed-head__title">{{ mode === 'edit' ? '编辑商品' : '新增商品' }}</span>
      <span class="editor-latest-glm">最新盖楼码：<b>{{ latestGlm || '-' }}</b></span>
    </div>
    <el-form ref="formRef" v-loading="loading" :model="form" label-width="92px" :rules="rules" class="ed-form"
      @submit.prevent>
      <div class="ed-layout">
        <div ref="bodyRef" class="ed-body">
          <!-- ① 基本信息 -->
          <section :ref="(el) => setSection('base', el)" class="ed-sec">
            <div class="ed-sec__bd">
              <!-- 对齐旧后台「商品编辑」的字段排布：整行三个输入框在前，其余两列一组 -->
              <div class="ed-old">
                <el-form-item label="产品名称" prop="name" class="span-2"><el-input v-model="form.name" /></el-form-item>
                <el-form-item label="产品料号" prop="sku" class="span-2"><el-input v-model="form.sku" /></el-form-item>
                <el-form-item label="原厂料号" class="span-2"><el-input v-model="form.osku" /></el-form-item>
                <!-- 以下为旧后台没有、但本编辑器需要保留的字段，按同样式追加 -->
                <el-form-item label="盖楼码" class="span-2"><el-input v-model="form.glm" /></el-form-item>
                <el-form-item label="所属供应商" class="span-2"><SellerSelect v-model="form.seller_id" style="width:100%" /></el-form-item>
                <el-form-item label="商品分类" prop="cate_path" class="span-2">
                  <el-cascader v-model="form.cate_path" :options="base.cate" :props="cascaderProps" clearable
                    style="width:100%" />
                </el-form-item>
                <el-form-item label="品牌属地" class="span-2">
                  <el-select v-model="form.shudi">
                    <el-option label="进口品牌" :value="1" />
                    <el-option label="国产品牌" :value="2" />
                    <el-option label="台产品牌" :value="3" />
                  </el-select>
                </el-form-item>
                <el-form-item label="生产周期"><el-input v-model="form.spu" /></el-form-item>
              </div>
            </div>
          </section>

          <!-- ② 价格与库存：价格 / 阶梯 / 库存 / 包装 / 生产 / 统计，按语义分成小卡 -->
          <section :ref="(el) => setSection('price', el)" class="ed-sec">
            <div class="ed-sec__bd">
              <div class="ed-duo">
                <!-- 左半：价格精度阶梯；右半：图片附件 -->
                <div class="ed-duo__left">
                  <div class="ed-sub">
                    <div class="ed-sub__hd">价格精度</div>
                    <!-- 左：阶梯价；右：参考价三件套 -->
                    <div class="ed-ladder-duo">
                      <div class="ed-ladder">
                  <div v-for="(row, i) in form.listprice" :key="i" class="ed-ladder__row">
                    <el-input v-model="row.num" placeholder="请输入数量" />
                    <span class="ed-ladder__x">×</span>
                    <el-input v-model="row.price" placeholder="请输入价格" />
                    <el-button link type="danger" size="small" @click="form.listprice.splice(i, 1)">删除</el-button>
                  </div>
                  <div v-if="!form.listprice.length" class="ed-tip">还没有阶梯价，点「按今日价/最高价重算」或「+ 新增一阶」</div>
                  <!-- 操作用一条分隔线压在下部，与上面的输入框视觉分开 -->
                  <div class="ed-ladder__ops">
                    <el-button type="primary" plain size="small" @click="addPriceRow">+ 新增一阶</el-button>
                    <el-button size="small" @click="recalcListprice">按今日价/最高价重算</el-button>
                  </div>
                </div>

                      <!-- 右：今日价/最高价/批量上浮，与阶梯价首行平行，样式同字段信息 -->
                      <div class="ed-ladder-side ed-old">
                        <el-form-item label="今日价格">
                          <!-- 问号放标签里，不占输入框宽度；输入框独占整行不被挤压 -->
                          <template #label>
                            <span>今日价格</span>
                            <el-tooltip placement="top-start" raw-content :content="LADDER_FORMULA" trigger="hover">
                              <span class="ed-help">?</span>
                            </el-tooltip>
                          </template>
                          <el-input-number v-model="form.price" :controls="false" :min="0" :precision="2" />
                        </el-form-item>
                        <el-form-item label="历史最高价">
                          <el-input-number v-model="form.highest_price" :controls="false" :min="0" :precision="2" />
                        </el-form-item>
                        <el-form-item label="批量价格上浮">
                          <el-input-number v-model="form.zhekou" :controls="false" :precision="2" style="width:100%" />
                        </el-form-item>
                      </div>
                    </div>
                  </div>

                  <!-- 左下：字段信息（价格三件套+库存包装等全部单行字段） -->
                  <div class="ed-sub">
                    <div class="ed-sub__hd">字段信息</div>
                    <div class="ed-old">
                <!-- 字段顺序与旧后台一致；体积/浏览量为追加的剩余字段 -->
                <el-form-item label="最小包装数">
                  <el-input-number v-model="form.bzs" :controls="false" :min="0" />
                </el-form-item>
                <el-form-item label="包装方式">
                  <el-select v-model="form.bzdw" placeholder="请选择" clearable>
                    <el-option v-for="u in PACK_UNITS" :key="u" :label="u" :value="u" />
                  </el-select>
                </el-form-item>
                <el-form-item label="产品库存">
                  <el-input-number v-model="form.stock" :controls="false" :min="0" />
                </el-form-item>
                <el-form-item label="最小起订量">
                  <el-input-number v-model="form.moq" :controls="false" :min="0" />
                </el-form-item>
                <el-form-item label="产能"><el-input v-model="form.cost_price" /></el-form-item>
                <el-form-item label="生产起订量">
                  <el-input-number v-model="form.scmoq" :controls="false" :min="0" />
                </el-form-item>
                <el-form-item label="配件材质"><el-input v-model="form.caizhi" /></el-form-item>
                <el-form-item label="产品重量">
                  <el-input-number v-model="form.weight" :controls="false" :min="0" :precision="6" />
                </el-form-item>
                <el-form-item label="体积">
                  <el-input-number v-model="form.volume" :controls="false" :min="0" :precision="2" />
                </el-form-item>
                <el-form-item label="浏览量">
                  <el-input-number v-model="form.views" :controls="false" :min="0" />
                </el-form-item>
                <el-form-item label="已出货数量">
                  <el-input-number v-model="form.sales" :controls="false" :min="0" />
                </el-form-item>
                <el-form-item label="交期"><el-input v-model="form.original_price" /></el-form-item>

                <el-form-item label="替代品牌料号" class="is-full">
                  <div class="ed-rsku">
                    <div v-for="(r, i) in form.rskuRows" :key="i" class="ed-rsku__row" :class="{ 'is-hidden': r.hidden }">
                      <el-checkbox v-model="r.hidden" size="small">{{ r.hidden ? '已隐藏' : '显示中' }}</el-checkbox>
                      <el-input v-model="r.model" size="small" placeholder="请输入替代料号" />
                      <el-button link type="danger" size="small" @click="form.rskuRows.splice(i, 1)">删除</el-button>
                    </div>
                    <div class="ed-rsku__foot">
                      <el-button link type="primary" size="small" @click="form.rskuRows.push({ model: '', hidden: false })">
                        + 添加型号
                      </el-button>
                      <span class="ed-tip">勾上「已隐藏」= 该料号前台不显示</span>
                    </div>
                  </div>
                </el-form-item>

                <el-form-item label="商品推荐" class="is-full">
                  <div class="ed-switches">
                    <el-checkbox :model-value="form.is_hot === 1" @change="(c) => (form.is_hot = c ? 1 : 2)">热卖</el-checkbox>
                    <el-checkbox :model-value="form.is_recommend === 1" @change="(c) => (form.is_recommend = c ? 1 : 2)">推荐</el-checkbox>
                    <el-checkbox :model-value="form.is_new === 1" @change="(c) => (form.is_new = c ? 1 : 2)">新品</el-checkbox>
                    <el-checkbox :model-value="form.is_free === 1" @change="(c) => (form.is_free = c ? 1 : 0)">免费赠送</el-checkbox>
                    <el-checkbox :model-value="form.is_discount === 1" @change="(c) => (form.is_discount = c ? 1 : 0)">促销打折</el-checkbox>
                  </div>
                </el-form-item>

                <!-- 商品详情：紧跟商品推荐，文本框高度与右栏图片附件齐平 -->
                <el-form-item label="商品详情" class="is-full ed-detail">
                  <el-input v-model="form.content" type="textarea" :rows="16" placeholder="支持 HTML 内容" />
                </el-form-item>

                <!-- 最后更新时间：仅编辑已有商品时展示，只读 -->
                <el-form-item v-if="mode === 'edit'" label="最后更新时间" class="is-full">
                  <span class="ed-old__time">{{ form.update_time || '—' }}</span>
                </el-form-item>
                  </div>
                </div>
              </div>

                <!-- 右半：图片附件 -->
                <div class="ed-duo__right">
                  <div class="ed-sub">
                    <div class="ed-sub__hd">图片附件</div>
                    <div class="ed-media">
                      <div class="ed-media__card">
                        <div class="ed-media__hd">轮播图<span class="ed-media__hint">用户端主图，第一张作列表图</span></div>
                        <ImageUploader v-model="form.slider_image" />
                      </div>
                      <div class="ed-media__card">
                        <div class="ed-media__hd">3D图<span class="ed-media__hint">可多张，可拖拽排序</span></div>
                        <FileListUploader v-model="form.img3dlist" :accept="D3_ACCEPT" tip="上传 .step/.stp/.iges/.igs 等" sortable />
                      </div>
                      <div class="ed-media__card">
                        <div class="ed-media__hd">2D图</div>
                        <FileUploader v-model="form.img2d" :accept="ATTACH_ACCEPT" tip="上传文件" />
                      </div>
                      <div class="ed-media__card">
                        <div class="ed-media__hd">完整SGS图</div>
                        <FileUploader v-model="form.sgsimg" :accept="ATTACH_ACCEPT" tip="上传文件" />
                      </div>
                      <div class="ed-media__card">
                        <div class="ed-media__hd">完整承诺书</div>
                        <FileUploader v-model="form.comimg" :accept="ATTACH_ACCEPT" tip="上传文件" />
                      </div>
                      <div class="ed-media__card">
                        <div class="ed-media__hd">PDF产品图</div>
                        <FileUploader v-model="form.ppdf" accept=".pdf" tip="上传PDF" />
                      </div>
                      <div class="ed-media__card">
                        <div class="ed-media__hd">报价图表<span class="ed-media__hint">前台「编辑」面板里展示，可多张</span></div>
                        <ImageUploader v-model="form.imglist" />
                      </div>
                      <div class="ed-media__card">
                        <div class="ed-media__hd">商品视频</div>
                        <el-input v-model="form.video_src" placeholder="视频地址" />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- ③ PIN 位：多PIN卡片 + 轮播图绑定（绑定是 PIN 的附属信息，不在图片区） -->
          <section :ref="(el) => setSection('pin', el)" class="ed-sec">
            <div class="ed-sec__bd">
              <div class="ed-sec__bar">
                <el-button icon="Plus" @click="addPin">添加PIN</el-button>
                <el-button type="danger" plain @click="addPins">批量生成PIN</el-button>
              </div>

              <div v-if="form.pin.length" class="pin-grid">
                <div v-for="(p, pi) in form.pin" :key="pi" class="pin-item">
                  <div class="pin-head">
                    <span class="pin-head__idx">#{{ pi + 1 }}</span>
                    <el-input v-model="p.name" size="small" placeholder="Pin位名称" />
                    <span class="pin-del" title="删除该 PIN 位" @click="delPin(pi)">删除</span>
                  </div>
                  <div class="pin-no">
                    <label>料号</label>
                    <el-input v-model="p.no" size="small" placeholder="Pin位料号" />
                  </div>
                  <!-- 每个 PIN 自己的今日价/历史最高价：一组一个格子，两列并排，标签在上输入框在下 -->
                  <div class="pin-main-price">
                    <div class="pin-price-field">
                      <label>今日价格</label>
                      <el-input v-model="p.price" size="small" placeholder="今日价格" />
                    </div>
                    <div class="pin-price-field">
                      <label>历史最高价</label>
                      <el-input v-model="p.highest_price" size="small" placeholder="历史最高价" />
                    </div>
                  </div>
                  <div class="pin-tiers">
                    <div class="pin-tiers__hd"><span>数量</span><span>价格</span></div>
                    <div v-for="(t, ti) in p.attr" :key="ti" class="pin-tier">
                      <el-input v-model="t.num" size="small" placeholder="数量" />
                      <el-input v-model="t.price" size="small" placeholder="价格" />
                    </div>
                  </div>
                </div>
              </div>

              <!-- 轮播图 ↔ PIN 绑定：把每张轮播图指给某个 PIN，前台点 PIN 时切图 -->
              <div v-if="form.pin.length && form.slider_image.length" class="ed-sub">
                <div class="ed-sub__hd">
                  轮播图 ↔ PIN 绑定
                  <div class="ed-sub__ops">
                    <el-button link type="primary" size="small" @click="autoBindByNo()">按料号自动匹配</el-button>
                  </div>
                </div>
                <div class="pin-img-bind">
                  <div v-for="(img, ii) in form.slider_image" :key="ii" class="pin-img-row">
                    <img class="pin-img-thumb" :src="img" :alt="`轮播图${ii + 1}`" />
                    <span class="pin-img-name" :title="img">{{ imgName(img) }}</span>
                    <el-select :model-value="pinIdxOfImg(img)" size="small" style="width:200px"
                      @change="(v) => bindImg(img, v)">
                      <el-option label="不绑定" :value="-1" />
                      <el-option v-for="(p, pi) in form.pin" :key="pi" :label="pinLabel(p, pi)" :value="pi" />
                    </el-select>
                  </div>
                  <div class="ed-tip">
                    绑定后前台点该 PIN 位，图廊切到这张图；未绑定时按「图片文件名 == PIN 料号」兜底
                    （如料号 ABC → ABC_img2.jpg）。
                  </div>
                </div>
              </div>
              <div v-else-if="form.pin.length" class="ed-tip">上传轮播图后，可以在这里给每个 PIN 位指定对应图片。</div>
            </div>
          </section>

          <!-- ⑤ 规格与参数：无规格模板时整区隐藏，不留空卡片 -->
          <section v-if="specGroups.length" :ref="(el) => setSection('spec', el)" class="ed-sec">
            <div class="ed-sec__bd">
              <div class="ed-sub">
                <!-- 规格名 → 规格值 复选框矩阵：勾选即商品的「已选规格值」（只有一份，来自子分类模板） -->
                <div v-for="grp in specGroups" :key="grp.key" class="ed-spec-grp" :class="`is-${grp.key}`">
                  <div class="ed-spec-grp__hd">
                    规格<span v-if="specTplCateName" class="ed-spec-grp__tpl">· {{ specTplCateName }}</span>
                  </div>
                  <!-- 规格项多时（一级模板聚合后可达数百项）按名字过滤 / 只看已选，表格限高滚动 -->
                  <div class="ed-spec-bar">
                    <el-input v-model="specItemKeyword" size="small" clearable placeholder="按规格名过滤" style="width:200px" />
                    <el-checkbox v-model="specOnlyPicked" size="small">只看已选</el-checkbox>
                    <span class="ed-tip">{{ specItemsShown.length }} / {{ specItems.length }} 项</span>
                  </div>
                  <el-table :data="specItemsShown" size="small" border style="width:100%" max-height="520">
                    <el-table-column :label="grp.name + '规格名'" width="180" label-class-name="spec-grp-label">
                      <template #default="{ row }">
                        <div class="spec-title" :class="{ 'is-sub': grp.key === 'sub' }">{{ row.title }}</div>
                      </template>
                    </el-table-column>
                    <el-table-column :label="grp.name + '规格值'" label-class-name="spec-grp-label">
                      <template #default="{ row }">
                        <el-input v-if="(row.values || []).length > 30" v-model="specFilter[row.id]" size="small"
                          clearable placeholder="过滤规格值" style="width:200px;margin-bottom:6px" />
                        <div class="spec-vals" :class="{ 'is-tall': (row.values || []).length > 30 }">
                          <el-checkbox v-for="v in visibleValues(row)" :key="v.id"
                            :model-value="isPicked(v.id)" @change="(c) => togglePick(v, c, row.title)">{{ v.value }}</el-checkbox>
                          <span v-if="!visibleValues(row).length" class="ed-tip">无匹配</span>
                        </div>
                      </template>
                    </el-table-column>
                  </el-table>
                </div>
              </div>
            </div>
          </section>

          <!-- ⑥ 内容与 SEO -->
          <section :ref="(el) => setSection('content', el)" class="ed-sec">
            <div class="ed-sec__bd">
              <div class="ed-grid">
                <el-form-item label="SEO标题"><el-input v-model="form.seo_title" /></el-form-item>
                <el-form-item label="SEO关键词"><el-input v-model="form.seo_keywords" /></el-form-item>
                <el-form-item label="SEO描述">
                  <el-input v-model="form.seo_desc" type="textarea" :rows="1" />
                </el-form-item>
              </div>
            </div>
          </section>

          <!-- ⑦ 上架与邮费：左=上架/标签，右=邮费设置 -->
          <section :ref="(el) => setSection('promo', el)" class="ed-sec">
            <div class="ed-sec__bd">
              <div class="ed-duo">
                <div class="ed-duo__left">
                  <div class="ed-sub">
                    <div class="ed-sub__hd">上架设置</div>
                    <div class="ed-row">
                      <el-form-item label="是否上架" prop="is_show">
                        <el-radio-group v-model="form.is_show">
                          <el-radio :value="1">上架</el-radio>
                          <el-radio :value="2">下架</el-radio>
                        </el-radio-group>
                      </el-form-item>
                      <el-form-item label="客户标签">
                        <el-select v-model="form.label_id" multiple clearable placeholder="请选择" style="width:200px">
                          <el-option v-for="l in base.label" :key="l.value" :label="l.name" :value="l.value" />
                        </el-select>
                      </el-form-item>
                      <!-- 数据来源：写 sp_goods.Product_Source，默认自营(1) -->
                      <el-form-item label="数据来源">
                        <el-input v-model.number="form.Product_Source" type="number" :min="0" :max="3"
                          placeholder="输入数字" style="width:200px" />
                      </el-form-item>
                    </div>
                  </div>
                </div>
                <div class="ed-duo__right">
                  <div class="ed-sub">
                    <div class="ed-sub__hd">邮费设置</div>
                    <div class="ed-row">
                      <el-form-item label="邮费设置">
                        <el-radio-group v-model="form.freight">
                          <el-radio :value="0">包邮</el-radio>
                          <el-radio :value="1">自定义</el-radio>
                        </el-radio-group>
                      </el-form-item>
                      <el-form-item label="运费模板">
                        <el-select v-model="form.shipping_tpl_id" clearable style="width:200px">
                          <el-option v-for="t in base.tpl" :key="t.id" :label="t.name" :value="t.id" />
                        </el-select>
                      </el-form-item>
                    </div>
                    <el-form-item v-if="Number(form.freight) === 1" label="邮费">
                      <el-input-number v-model="form.postage" :controls="false" :min="0" :precision="2" />
                    </el-form-item>
                  </div>
                </div>
              </div>
            </div>
          </section>
        </div>
      </div>
    </el-form>

    <!-- 吸底操作栏：始终可见，不用滚到底才能保存；按钮靠左 -->
    <div class="ed-footer">
      <div class="ed-footer__ops">
        <el-button @click="emit('close')">取消</el-button>
        <el-button type="primary" :loading="saving" @click="submit">保存</el-button>
      </div>
      <span class="ed-footer__hint">
        <template v-if="mode === 'edit'">正在编辑 #{{ form.id }}</template>
        <template v-else>新增商品</template>
      </span>
    </div>

    <!-- 批量生成PIN -->
    <el-dialog v-model="isAddPins" title="批量生成PIN" width="480px" append-to-body>
      <div class="pin-gen">
        <div class="pin-gen__row">
          <label>生成方式</label>
          <el-radio-group v-model="pinForm.mode" size="small">
            <el-radio-button value="count">按个数</el-radio-button>
            <el-radio-button value="end">按结束号</el-radio-button>
          </el-radio-group>
        </div>
        <div class="pin-gen__row">
          <label>起始编号</label>
          <el-input v-model="pinForm.start" size="small" placeholder="如 1" />
          <span class="pin-gen__tip">从第几号开始，可填负数</span>
        </div>
        <div class="pin-gen__row">
          <label>编号间隔</label>
          <el-input v-model="pinForm.step" size="small" placeholder="如 1 或 2" />
          <span class="pin-gen__tip">填 1 生成 1、2、3；填 2 生成 1、3、5；负数递减</span>
        </div>
        <div class="pin-gen__row" v-if="pinForm.mode === 'count'">
          <label>生成个数</label>
          <el-input v-model="pinForm.count" size="small" placeholder="如 9" />
          <span class="pin-gen__tip">一共生成几个 PIN 位，最多 500 个</span>
        </div>
        <div class="pin-gen__row" v-else>
          <label>结束编号</label>
          <el-input v-model="pinForm.end" size="small" placeholder="如 19" />
          <span class="pin-gen__tip">填最后要生成的编号，自动算出个数</span>
        </div>
        <div class="pin-gen__row">
          <label>名称后缀</label>
          <el-input v-model="pinForm.suffix" size="small" placeholder="如 A（生成 1A、3A）" />
        </div>
        <div class="pin-gen__row">
          <label>料号模板</label>
          <el-input v-model="pinForm.sku" size="small" placeholder="如 PNR-##-X" />
          <span class="pin-gen__tip"># 会替换成编号（自动补两位）；## 固定补两位</span>
        </div>
        <div class="pin-gen__preview" v-if="pinPreview.total">
          <div class="pin-gen__preview-hd">预览（共 {{ pinPreview.total }} 个）：</div>
          <div v-for="(r, i) in pinPreview.rows" :key="i" class="pin-gen__preview-row">{{ r.name }} → {{ r.no }}</div>
          <div v-if="pinPreview.total > pinPreview.rows.length" class="pin-gen__preview-row">…（其余省略）</div>
        </div>
      </div>
      <template #footer>
        <el-button @click="isAddPins = false">取消</el-button>
        <el-button type="primary" @click="addPinc">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, nextTick, onBeforeUnmount, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import request from '@/utils/request'
import { toFormBody } from '@/utils/formBody'
import ImageUploader from '@/components/ImageUploader.vue'
import FileUploader from '@/components/FileUploader.vue'
import FileListUploader from '@/components/FileListUploader.vue'
import SellerSelect from '@/components/SellerSelect.vue'

// 「图片/附件」类字段可上传的类型，与后端 app/admin/config/images.php 的 ext ∪ files 白名单保持一致
const ATTACH_ACCEPT = 'image/*,.pdf,.dwg,.dxf,.igs,.iges,.stp,.step,.stl,.obj,.3mf,.x_t,.sldprt,.sldasm,'

// D3_ACCEPT：3D图允许的扩展名，包含 CAD 交换格式两套写法（.stp/.step、.igs/.iges）与常见实体格式
const D3_ACCEPT = '.step,.stp,.iges,.igs,.dwg,.dxf,.stl,.obj,.3mf,.x_t,.sldprt,.sldasm'
  + '.zip,.rar,.7z,.doc,.docx,.xls,.xlsx'

// 包装单位固定选项（对齐旧后台商品编辑页）
const PACK_UNITS = ['编带', '吸塑盘', '袋装', '管装', '盒装', '箱装', '捆', '卷', '本', '--']

// 商品新增/编辑编辑器：字段顺序对齐旧后台商品编辑页（单列），图片/附件区沿用新方案。
// 列复用口径（与旧后台一致）：交期→original_price、产量→cost_price、生产周期→spu；
// 「所属供应商」用 seller_id（旧后台无品牌可编辑项）；商品类型/副标题/单位/品牌/isbrand/isxian 不在表单上，
// 但会随表单原样回传，避免历史值被清空。
// 对接 /admin/goods/add|edit（GET 取参数、POST 提交）与 /admin/goodsRule/edit。
// defineOptions：给组件固定名字，便于调试（keep-alive 缓存的是外层路由页 GoodsEditRoute，不是这里）
defineOptions({ name: 'GoodsEdit' })
const props = defineProps({
  // row：编辑时传入的商品行（含 id），新增时不传
  row: { type: Object, default: null },
  // latestGlm：父组件商品列表接口下发的最新盖楼码，仅用于标题展示；空值时模板回退显示 '-'
  latestGlm: { type: [String, Number], default: '' },
  // cateVersion：分类页新增/改分类后递增；编辑器收到变化只刷新 base.cate，不动 form
  cateVersion: { type: Number, default: 0 }
})
// close：点「取消」或保存成功时通知路由页收起本页签并回到商品管理
const emit = defineEmits(['close'])

// 分区清单：左导航按这个顺序渲染，key 同时是 IntersectionObserver 的观察锚点
const SECTIONS = [
  { key: 'base', label: '基本信息' },
  { key: 'price', label: '价格与库存' },
  { key: 'pin', label: 'PIN 位管理' },
  { key: 'media', label: '图片与附件' },
  { key: 'spec', label: '规格与参数' },
  { key: 'content', label: '内容与 SEO' },
  { key: 'ship', label: '邮费与配送' },
  { key: 'promo', label: '推荐与标签' }
]

const bodyRef = ref()
const loading = ref(false)
const saving = ref(false)
const mode = ref('add')
const formRef = ref()
// brands/attr 接口早就不下发（编辑器不用），别再挂着等它们
const base = reactive({ rule: [], cate: [], label: [], tpl: [], price1: 1, price100: 1, price1000: 1, price10000: 1 })
const ruleDetail = ref(null)
const attrRows = ref([])
// 商品原有的 attrs：用来拆出「规格项没覆盖到的附加参数」
const rawAttrs = ref([])

// —— 左锚点导航 ——
const activeSection = ref('base')
// navCollapsed：左导航是否整条隐藏；默认收起（内容区占满全宽），摘要条右侧的「☰ 展开导航」可展开
const navCollapsed = ref(true)
const sectionEls = new Map()
let sectionObserver = null

// setSection：template 里 :ref 的回调，登记每个分区根元素，供滚动定位与观察使用
function setSection(key, el) {
  if (el) sectionEls.set(key, el)
  else sectionEls.delete(key)
}

// scrollToSection：点左导航时平滑滚到该分区顶部；先手写高亮，避免滚动途中高亮来回跳。
// 用「分区相对滚动容器的偏移」定位，不能直接用 offsetTop（它相对 offsetParent，不是滚动容器）
function scrollToSection(key) {
  const el = sectionEls.get(key)
  if (!el) return
  activeSection.value = key
  const body = bodyRef.value
  if (!body) { el.scrollIntoView({ behavior: 'smooth', block: 'start' }); return }
  const top = el.getBoundingClientRect().top - body.getBoundingClientRect().top + body.scrollTop - 8
  body.scrollTo({ top: Math.max(top, 0), behavior: 'smooth' })
}

// observeSections：观察滚动容器内各分区，取「最靠上的可见分区」作左导航高亮；必须在弹窗渲染后调用
function observeSections() {
  disconnectSections()
  const body = bodyRef.value
  if (!body || typeof IntersectionObserver === 'undefined') return
  sectionObserver = new IntersectionObserver(() => {
    // 不读 entries（同一批里各分区的 intersecting 与顺序都不稳定），
    // 直接按当前各分区的实际位置找「渲染在容器顶部之下、离顶部最近」的那个
    const bodyTop = body.getBoundingClientRect().top
    let bestKey = ''
    let bestTop = Infinity
    sectionEls.forEach((el, key) => {
      const rel = el.getBoundingClientRect().top - bodyTop
      // 允许 24px 容差：分区刚滚出顶部一点点时仍算当前区
      if (rel > -24 && rel < bestTop) { bestTop = rel; bestKey = key }
    })
    if (bestKey) activeSection.value = bestKey
  }, { root: body, threshold: [0, 0.25, 0.5, 0.75, 1] })
  sectionEls.forEach((el) => sectionObserver.observe(el))
}

// disconnectSections：弹窗销毁/重开前断开观察器，避免持有已卸载 DOM
function disconnectSections() {
  if (sectionObserver) { sectionObserver.disconnect(); sectionObserver = null }
}

// sectionBadge：左导航角标——PIN 区显示 PIN 数、规格区显示已选规格值数，便于不滚过去也知道有没有内容
function sectionBadge(key) {
  if (key === 'pin') return form.pin.length || ''
  if (key === 'spec') return visibleSelected.value.length || ''
  return ''
}

// catePathText：摘要条里的分类路径，取最深的一条路径拼成「A / B」
const catePathText = computed(() => {
  const nameOf = (id, nodes) => {
    for (const n of nodes || []) {
      if (String(n.id) === String(id)) return n.name
      const r = nameOf(id, n.children)
      if (r) return r
    }
    return ''
  }
  let best = []
  for (const p of form.cate_path || []) {
    if (Array.isArray(p) && p.length > best.length) best = p
  }
  if (!best.length) return '未分类'
  return best.map((id) => nameOf(id, base.cate)).filter(Boolean).join(' / ') || '未分类'
})

// 表单字段 → 所属分区：校验失败时据此滚到出错的卡片
const FIELD_SECTION = {
  name: 'base', sku: 'base', cate_path: 'base', rsku: 'base',
  is_show: 'promo'
}

const cascaderProps = { value: 'id', label: 'name', children: 'children', multiple: true, checkStrictly: true, emitPath: true }
const tiers = [['10+', 10], ['100+', 100], ['1000+', 1000], ['10000+', 10000]]

// 「批量价格」的运算口径，与后端 app/common.php::dataPrice() 保持一致
const LADDER_FORMULA = [
  '阶梯价格运算公式（改「今日价格」或「历史最高价」后四档自动重算，无需点按钮；也可点「按售价/最高价重算」手动触发）：<br/>',
  '· 历史最高价有值时，优先以它为最高档（10000+），前三档反推：<br/>',
  '&nbsp;&nbsp;基准 = 历史最高价 ÷ 2.2（四舍五入 2 位小数；基准 ≤ 0.5 时保留 3 位）<br/>',
  '&nbsp;&nbsp;10+ = 基准 × 2.5&nbsp;&nbsp;100+ = 基准 × 2.4&nbsp;&nbsp;1000+ = 基准 × 2.3&nbsp;&nbsp;10000+ = 历史最高价<br/>',
  '· 历史最高价为空（0）时，以今日价格为基准：<br/>',
  '&nbsp;&nbsp;10+ = 今日价 × 2.5&nbsp;&nbsp;100+ = × 2.4&nbsp;&nbsp;1000+ = × 2.3&nbsp;&nbsp;10000+ = × 2.2<br/>',
  '（倍率 2.5 / 2.4 / 2.3 / 2.2 来自「设置 - 基础」，可调整）<br/>',
  '（注：手工改过某档价格后，再动「今日价格/历史最高价」会按公式整体覆盖这四档；只想微调某一档时，请在改完价格之后再调）'
].join('')

const form = reactive({
  id: null, type: 1,
  name: '', sub_name: '', sku: '', osku: '', glm: '', spu: '', brand_id: '',
  cate_path: [], unit: 'PCS', shudi: 1,
  price: 0, highest_price: 0, cost_price: '', original_price: '',
  stock: 0, sales: 0, views: 0, moq: 0, scmoq: 0, weight: 0, volume: 0, zhekou: 1,
  bzs: 0, bzdw: '', caizhi: '',
  video_src: '', is_show: 1, seller_id: 0, rskuRows: [],
  isbrand: 0, isxian: 0, Product_Source: 1,
  slider_image: [], img3dlist: [], imglist: [],
  logoimg: '', epdf: '', ppdf: '', img2d: '', img3d: '', sgsimg: '', comimg: '',
  gid: 0, content: '',
  freight: 0, postage: 0, shipping_tpl_id: '',
  seo_title: '', seo_keywords: '', seo_desc: '',
  is_hot: 2, is_recommend: 2, is_new: 2, is_free: 0, is_discount: 0, label_id: [],
  attr_tpl_id: '',
  update_time: '',
  listprice: [], pin: []
})

const rules = {
  name: [{ required: true, message: '请输入商品名称', trigger: 'blur' }],
  sku: [{ required: true, message: '请输入料号', trigger: 'blur' }],
  cate_path: [{ required: true, message: '请选择商品分类', trigger: 'change' }],
  is_show: [{ required: true, message: '请选择是否上架', trigger: 'change' }]
}

// 商品已选规格值（[{id: val_id, name: val_name, title: 规格项名}]）：来自编辑接口的 ids，保存时原样作为 rule_ids 提交
const selectedRules = ref([])

// 由顶部字段自动生成的参数项：品牌←所属供应商、品牌归属地←品牌属地、包装方式←包装单位。
// 它们只读展示，不进「附加参数」，也不在「规格」矩阵里勾选。
const AUTO_PARAM_NAMES = ['品牌', '品牌归属地', '品牌属地', '产地', '包装/方式', '包装方式', '包装单位']
const isAutoParamName = (name) => AUTO_PARAM_NAMES.includes(String(name ?? '').trim())

// 参数信息：由「规格」勾选派生（规格项名 -> 选中值，同一项多个值用「、」连接）。
// 规格是唯一真源，参数只是它的投影——不再让运营在另一个区块手填一遍。
const derivedRows = computed(() => {
  const byTitle = new Map()
  for (const r of selectedRules.value) {
    const title = String(r.title || '').trim()
    const value = String(r.name || '').trim()
    if (!title || !value) continue
    // 品牌/品牌属地/产地/包装方式都不在参数里展示（品牌归属地例外：只读表继续显示）
    if (isAutoParamName(title) && title !== '品牌归属地') continue
    if (!byTitle.has(title)) byTitle.set(title, [])
    if (!byTitle.get(title).includes(value)) byTitle.get(title).push(value)
  }
  return [...byTitle].map(([name, vals]) => ({ name, value: vals.join('、') }))
})

// 「附加参数」= 原 attrs 里规格项没覆盖的那些行；被规格覆盖的行交给上面派生展示，
// 保存时也不再写进 attrs，避免同一参数两份数据各说各话（漂移）。
function applyAttrSplit() {
  const names = new Set(derivedRows.value.map((r) => r.name))
  attrRows.value = rawAttrs.value
    .filter((r) => r.name && !names.has(r.name) && !isAutoParamName(r.name))
    .map((r) => ({ ...r }))
}

// 规格矩阵：只有一份——按商品主分类（最深的那个有模板的分类）自动匹配的规格模板。
// 有子分类就只用子分类模板，不叠加一级分类的规格（一级模板里那些项本身就是子分类聚合来的，重复勾没意义）。
const specItems = computed(() => (ruleDetail.value?.items || []).filter((it) => !isAutoParamName(it.title)))

// specGroups：矩阵分组壳（表格模板按 grp.items 渲染），现在恒为一份，name 留空让表头显示「规格名 / 规格值」
const specGroups = computed(() => (specItems.value.length ? [{ key: 'main', name: '', items: specItems.value }] : []))

// specItemKeyword / specOnlyPicked：一级模板聚合后规格项可达数百项（只挂一级分类的商品会遇到），
// 按规格名过滤 + 只看已选，免得在一长串里找
const specItemKeyword = ref('')
const specOnlyPicked = ref(false)
// 规格项选项很多时（如品牌项上百个）给每行的值列表加过滤 + 限高滚动
const specFilter = reactive({})

// 当前规格分类（大类/子类模板）里出现的规格值 id：用来识别「不属于当前分类」的历史已选值
// （例如商品分类是按键开关、旧规格值却来自连接器树——规格分类改过或历史挂错树）
const specValIds = computed(() => {
  const s = new Set()
  for (const grp of specGroups.value) {
    for (const it of grp.items || []) for (const v of it.values || []) s.add(Number(v.id))
  }
  return s
})
const isForeignPick = (valId) => specValIds.value.size > 0 && !specValIds.value.has(Number(valId))
// 品牌/品牌归属地/包装方式的已选值由顶部字段自动生成，不当作规格勾选展示成标签，
// 否则会被下面的「不属于当前规格分类」告警误伤（保存时它们仍会随 rule_ids 一起提交）
const visibleSelected = computed(() => selectedRules.value.filter((r) => !isAutoParamName(r.title)))
const foreignPicks = computed(() => visibleSelected.value.filter((r) => isForeignPick(r.id)))

const isPicked = (valId) => selectedRules.value.some((r) => r.id === valId)

// specItemsShown：规格矩阵实际渲染的行 = 关键词过滤 + 只看已选
const specItemsShown = computed(() => {
  const kw = String(specItemKeyword.value || '').trim().toLowerCase()
  return specItems.value.filter((it) => {
    if (kw && !String(it.title || '').toLowerCase().includes(kw)) return false
    if (!specOnlyPicked.value) return true
    return (it.values || []).some((v) => isPicked(v.id))
  })
})

function togglePick(opt, checked, title) {
  const id = opt?.id
  if (id === undefined || id === null) return
  if (checked) {
    // title 带上规格项名，「参数信息」才能由规格实时派生出来
    if (!isPicked(id)) selectedRules.value = [...selectedRules.value, { id, name: opt.value ?? '', title: title ?? '' }]
  } else {
    selectedRules.value = selectedRules.value.filter((r) => r.id !== id)
  }
}
function removePick(id) {
  selectedRules.value = selectedRules.value.filter((r) => r.id !== id)
}
function visibleValues(item) {
  const all = item?.values || []
  const kw = String(specFilter[item?.id] || '').trim().toLowerCase()
  if (!kw) return all
  return all.filter((v) => String(v.value ?? '').toLowerCase().includes(kw))
}

function jsonParse(v, fallback) {
  if (Array.isArray(v)) return v
  if (typeof v === 'string' && v) {
    try { const p = JSON.parse(v); return p ?? fallback } catch (e) { return fallback }
  }
  return fallback
}

/* 替代料号：后端存 |a|b|，编辑器按行展示（勾选=前台隐藏） */
function rskuList(v) {
  if (Array.isArray(v)) return v.map((x) => String(x || '').trim()).filter(Boolean)
  if (!v) return []
  return String(v).replace(/^\|/, '').replace(/\|$/, '').split(/[|\r\n]+/).map((x) => x.trim()).filter(Boolean)
}
function parseRskuRows(rsku, hidden) {
  const hiddenSet = new Set(rskuList(hidden))
  return rskuList(rsku).map((model) => ({ model, hidden: hiddenSet.has(model) }))
}

// label_id 后端存逗号分隔字符串，表单用数组
function parseLabelIds(v) {
  if (Array.isArray(v)) return v
  if (!v) return []
  return String(v).split(',').filter(Boolean).map((x) => (/^\d+$/.test(x) ? Number(x) : x))
}

// —— 多PIN位管理 ——
const isAddPins = ref(false)
// 单次最多生成的 PIN 个数，防止手滑填超大数字把界面卡死
const PIN_GEN_MAX = 500
// pinForm：弹窗输入；start=首项a1，step=公差d，count=项数n，end=末值an(按末值模式用)，suffix=名称后缀，sku=料号模板
const pinForm = reactive({
  // 首项 a1：数列第一个编号，字符串存方便原样校验；如 1 或 -2
  start: '1',
  // 公差 d：相邻两项的差，1=连续、2=隔一个、可为负
  step: '1',
  // 项数 n：要生成几个 PIN，1~PIN_GEN_MAX
  count: '9',
  // 生成方式：count=按数量；end=按末值反推数量
  mode: 'count',
  // 末值 an：仅 mode=end 时有效，如 19
  end: '',
  // 名称后缀：拼在编号后，如 A → 1A、3A
  suffix: '',
  // 料号模板：# 替换为编号、## 固定补零到两位，如 PNR-##-X
  sku: ''
})
// blankPin：新建一个空 PIN 卡片；price/highest_price 是这个 PIN 自己的今日价与历史最高价
const blankPin = () => ({
  // PIN 名称留空，等运营填
  name: '',
  // PIN 料号留空，用于图片自动绑定
  no: '',
  // 今日价格：批量导入的 PIN 价格落在这里
  price: '',
  // 历史最高价：有值时梯度优先按它反推
  highest_price: '',
  // 四档梯度，档位沿用商品主价格的 tiers
  attr: tiers.map(([num]) => ({ num, price: '' })),
  // 绑定的轮播图地址
  img: ''
})

// addPin：点「添加PIN」时往 PIN 列表追加一张空卡片
function addPin() {
  // 追加一张空白 PIN 卡片
  form.pin.push(blankPin())
}
// addPins：点「批量生成PIN」时打开弹窗，并把当前商品料号预填进料号模板输入框
function addPins() {
  // 打开批量生成弹窗
  isAddPins.value = true
  // 预填商品料号，运营可改；字段名必须与 buildPinSeq 读取的 sku 一致
  pinForm.sku = form.sku
}
// delPin：点某张 PIN 卡片的「删除」时按下标移除该 PIN
function delPin(i) {
  // 从 PIN 列表移除这一项
  form.pin.splice(i, 1)
}
// —— 轮播图 ↔ PIN 绑定 ——
// 图与 PIN 一一对应：绑定存在 pin.img（sp_goods.pin 是 text JSON，加键不需改表）；
// 前台点该 PIN 位时按 pin.img 找缩略图并切换（未绑定时退回「文件名 == PIN 料号」）。
function imgName(u) {
  const seg = String(u || '').split('?')[0].split('/').pop() || ''
  try {
    return decodeURIComponent(seg)
  } catch (e) {
    return seg
  }
}
function sameImg(a, b) {
  return imgName(a).replace(/\.[^/.]+$/, '') === imgName(b).replace(/\.[^/.]+$/, '')
}
function pinLabel(p, i) {
  const name = String(p?.name ?? '').trim() || '(未命名)'
  return p?.no ? `${name} · ${p.no}` : name
}
function pinIdxOfImg(img) {
  return form.pin.findIndex((p) => p.img && sameImg(p.img, img))
}
function bindImg(img, pi) {
  // 一张图只跟一个 PIN 走：换绑时先把指向这张图的旧绑定清掉
  form.pin.forEach((p) => {
    if (p.img && sameImg(p.img, img)) p.img = ''
  })
  if (pi >= 0 && form.pin[pi]) form.pin[pi].img = img
}
/**
 * 图片文件名（去扩展名、去水印后缀）是否属于某个 PIN 料号：
 *   文件名 == 料号             → 命中（老口径）
 *   文件名以「料号 + 下划线」开头 → 命中（运营习惯把料号当文件名前缀，如 料号 ABC → ABC_img2.jpg）
 * 分隔符**只认下划线 `_`**：这样「料号 ABC」不会误配到「ABC-3D」「ABC1_img」这类（那是别的料号）。
 */
function stemUnderNo(stem, no) {
  if (!no || !stem) return false
  if (stem === no) return true
  if (!stem.startsWith(no)) return false
  return stem.charAt(no.length) === '_'
}
// autoBindByNo：把文件名命中 PIN 料号的轮播图绑到对应 PIN 位
//   opts.silent = true：自动触发，不弹提示，不打断上传操作
//   opts.onlyUnbound = true：只处理还没绑定的图，避免覆盖运营手工指定的绑定
function autoBindByNo(opts = {}) {
  // 取出两个开关；模板上点按钮时传空对象 = 「弹提示 + 全部重绑」
  const silent = opts.silent === true
  const onlyUnbound = opts.onlyUnbound === true
  // 统计命中与未命中张数，用于提示文案
  let hit = 0
  let missed = 0
  form.slider_image.forEach((img) => {
    // 自动识别模式下跳过已经绑定的图
    if (onlyUnbound && pinIdxOfImg(img) >= 0) return
    // 去掉扩展名后的文件名主体，作为料号匹配的输入
    const stem = imgName(img).replace(/\.[^/.]+$/, '')
    // 多个料号都能命中时取**最长**的那个（更具体），例如同时存在 ABC 与 ABC_FPC
    let pi = -1
    let bestLen = -1
    form.pin.forEach((p, i) => {
      // 料号可能带空格，先 trim
      const no = String(p.no || '').trim()
      // 料号非空、比当前最优更长、且文件名以它开头（或等于它）才算命中
      if (no && no.length > bestLen && stemUnderNo(stem, no)) {
        pi = i
        bestLen = no.length
      }
    })
    // 命中就写绑定并计数
    if (pi >= 0) {
      bindImg(img, pi)
      hit++
    } else {
      // 没命中只计数，界面不动
      missed++
    }
  })
  // 自动触发模式到此为止，不弹任何提示
  if (silent) return
  if (hit) {
    ElMessage.success(`按料号匹配：已绑定 ${hit} 张${missed ? `，${missed} 张没找到对应 PIN 位` : ''}`)
  } else {
    ElMessage.warning(form.pin.length ? '没有文件名以某个 PIN 料号开头的图片（如料号 ABC → ABC_img2.jpg）' : '还没有 PIN 位，先添加 PIN 位')
  }
}
// 监听轮播图数组：上传/删除/换序都会换数组，捕获后自动按文件名识别 PIN 料号并绑定
// 只在「图还没绑定」时动手，运营手工指定的绑定不会被冲掉
watch(() => form.slider_image, () => {
  autoBindByNo({ silent: true, onlyUnbound: true })
}, { deep: false })
// padNum：把整数左补零到指定宽度；负数把负号留在最前面，避免 "0-1" 这种错值
function padNum(val, width) {
  // 先记下是否为负，补零时不能把负号算进位数
  const neg = val < 0
  // 取绝对值补零：String(-1).padStart(3,'0') 会得到 "0-1"，必须先取绝对值
  const digits = String(Math.abs(val)).padStart(width, '0')
  // 负数把负号拼回最前面，正数直接返回补零结果
  return neg ? '-' + digits : digits
}

// buildPinSeq：按等差数列生成 PIN 卡片；返回 { ok, err, list }，校验不过时 list 为空
function buildPinSeq() {
  // 首项原始值：trim 掉前后空格，空串靠后面的正则拦住
  const startRaw = String(pinForm.start ?? '').trim()
  // 公差原始值：同上
  const stepRaw = String(pinForm.step ?? '').trim()
  // 数量原始值：同上
  const countRaw = String(pinForm.count ?? '').trim()
  // 末值原始值：仅按末值模式用到
  const endRaw = String(pinForm.end ?? '').trim()
  // 名称后缀：前后空格没意义，trim 一下
  const suffix = String(pinForm.suffix ?? '').trim()
  // 料号模板：不能为空，否则生成的 PIN 没料号可用
  const sku = String(pinForm.sku ?? '').trim()
  // 首项和公差都必须是整数（允许开头的负号），如 1、-2
  if (!/^-?\d+$/.test(startRaw) || !/^-?\d+$/.test(stepRaw)) {
    // 校验失败：返回错误信息给弹窗
    return { ok: false, err: '起始编号和编号间隔必须是整数（可带负号，如 -2）' }
  }
  // 首项转成真正的数字，后面做加法用
  const start = Number(startRaw)
  // 公差转成真正的数字
  const step = Number(stepRaw)
  // 声明最终数量，两种模式算出来的值都放这里
  let count
  // 按末值模式：用 a_n = a1 + (n-1)·d 反推 n
  if (pinForm.mode === 'end') {
    // 结束编号也必须是整数
    if (!/^-?\d+$/.test(endRaw)) {
      // 校验失败
      return { ok: false, err: '结束编号必须是整数（可带负号）' }
    }
    // 结束编号转成数字
    const end = Number(endRaw)
    // 编号间隔为 0 时数列是常数，永远到不了另一个结束编号，没法反推
    if (step === 0) {
      // 提示改用按个数模式
      return { ok: false, err: '编号间隔为 0 时不能按结束号生成，请改用「按个数」' }
    }
    // 首末差：注意间隔为正只能往上走、为负只能往下走
    const span = end - start
    // 方向相反或除不尽，说明结束编号不在这个数列上
    if (span * step < 0 || span % step !== 0) {
      // 返回错误并说明判定条件
      return { ok: false, err: '结束编号生成不了：请确认它与起始编号的差能被编号间隔整除' }
    }
    // n = (a_n - a1)/d + 1，这就是公式的反解
    count = span / step + 1
  } else {
    // 按个数模式：个数必须是纯数字整数字符串
    if (!/^\d+$/.test(countRaw)) {
      // 校验失败
      return { ok: false, err: '生成个数必须是 1~' + PIN_GEN_MAX + ' 的整数' }
    }
    // 个数转成数字
    count = Number(countRaw)
  }
  // 两种模式都要过数量上限校验（1~MAX 的整数）
  if (!Number.isInteger(count) || count < 1 || count > PIN_GEN_MAX) {
    // 返回错误
    return { ok: false, err: '生成个数必须在 1~' + PIN_GEN_MAX + ' 之间' }
  }
  // 料号模板为空直接拒绝
  if (!sku) {
    // 返回错误
    return { ok: false, err: '料号模板不能为空' }
  }
  // 自动补零宽度从 2 开始，沿用旧后台「<10 补成两位」的习惯
  let autoWidth = 2
  // 遍历 n 项找最大位数
  for (let i = 0; i < count; i++) {
    // 第 i 项（i 从 0 开始）对应公式里的第 i+1 项
    const val = start + i * step
    // 用绝对值的字符串长度比较，负数不会被负号多算一位
    autoWidth = Math.max(autoWidth, String(Math.abs(val)).length)
  }
  // 结果数组
  const list = []
  // 逐项生成 PIN 卡片
  for (let i = 0; i < count; i++) {
    // 当前项 = 首项 + i×公差
    const val = start + i * step
    // 新建一张空白 PIN 卡片
    const pin = blankPin()
    // 名称用不补零的编号 + 后缀，沿用旧后台习惯（如 1A、3A）
    pin.name = String(val) + suffix
    // 料号：每个 # 段按自身长度补零；单个 # 用自动宽度
    pin.no = sku.replace(/#+/g, (m) => padNum(val, m.length > 1 ? m.length : autoWidth))
    // 收进结果
    list.push(pin)
  }
  // 校验通过，返回结果
  return { ok: true, err: '', list }
}

// pinPreview：弹窗实时预览，只显示前 5 项和总数，避免一次性列出几百行
const pinPreview = computed(() => {
  // 复用同一个生成函数，保证预览和真正生成的结果完全一致
  const r = buildPinSeq()
  // 校验不过就返回空预览；打字过程中的中间态不弹错（点确定时才弹）
  if (!r.ok) return { total: 0, rows: [] }
  // 只取前 5 项做预览
  const rows = r.list.slice(0, 5).map((p) => ({ name: p.name, no: p.no }))
  // 返回总数和预览行，模板里据此显示「其余省略」
  return { total: r.list.length, rows }
})

// addPinc：点「确定」时按等差数列生成 PIN 并追加到列表；失败只弹提示不关闭弹窗
function addPinc() {
  // 调用生成函数拿结果
  const r = buildPinSeq()
  // 校验失败：弹错误提示，弹窗保持打开方便修改
  if (!r.ok) { ElMessage.error(r.err); return }
  // 校验通过：把所有生成的 PIN 追加到现有列表末尾
  form.pin.push(...r.list)
  // 追加成功后关闭弹窗
  isAddPins.value = false
  // 给个成功提示，明确生成了几个
  ElMessage.success(`已生成 ${r.list.length} 个 PIN`)
}

// —— 价格 ——
const listpriceRule = { num: '', number: 0, price: '' }

function addPriceRow() {
  form.listprice.push(JSON.parse(JSON.stringify(listpriceRule)))
}

async function loadBase() {
  const res = mode.value === 'edit'
    ? await request.get('/admin/goods/edit', { params: { id: props.row?.id } })
    : await request.get('/admin/goods/add')
  Object.assign(base, {
    rule: res.rule || [], cate: res.cate || [],
    label: res.label || [], tpl: res.tpl || [],
    price1: res.price1 ?? 1, price100: res.price100 ?? 1,
    price1000: res.price1000 ?? 1, price10000: res.price10000 ?? 1
  })
  return res
}

// refreshCate：分类页改完后只重拉分类树写回 base.cate，不清空用户填到一半的商品表单
async function refreshCate() {
  // 先声明接口返回结果；新增和编辑走不同接口，但都带分类树
  let res
  // 编辑态按商品 id 拉详情接口，里面包含最新分类树
  if (mode.value === 'edit') {
    // 带上当前商品 id 请求编辑接口，只为了拿 res.cate
    res = await request.get('/admin/goods/edit', { params: { id: props.row?.id } })
  // 新增态没有 id，请求新增接口即可拿到分类树
  } else {
    // 请求新增接口，只为了拿 res.cate
    res = await request.get('/admin/goods/add')
  }
  // 只替换分类下拉数据；rule、label、price1 等配置继续用页面里已有的值
  base.cate = res.cate || []
}

function fillForm(info) {
  Object.assign(form, {
    id: info.id, type: Number(info.type || 1),
    name: info.name || '', sub_name: info.sub_name || '', sku: info.sku || '',
    osku: info.osku || '', glm: info.glm || '', spu: info.spu || '', brand_id: info.brand_id || '',
    cate_path: [], unit: info.unit || 'PCS', shudi: Number(info.shudi || 1),
    price: Number(info.price || 0), highest_price: Number(info.highest_price || 0),
    // 交期/产量在旧后台分别落在 original_price/cost_price（可能是文本），这里原样保留
    cost_price: info.cost_price ?? '', original_price: info.original_price ?? '',
    stock: Number(info.stock || 0), sales: Number(info.sales || 0), views: Number(info.views || 0),
    moq: Number(info.moq || 0), scmoq: Number(info.scmoq || 0),
    weight: Number(info.weight || 0), volume: Number(info.volume || 0), zhekou: Number(info.zhekou || 1),
    bzs: Number(info.bzs || 0), bzdw: info.bzdw || '', caizhi: info.caizhi || '',
    video_src: info.video_src || '', is_show: Number(info.is_show || 2), seller_id: Number(info.seller_id || 0),
    rskuRows: parseRskuRows(info.rsku, info.rsku_hidden),
    isbrand: Number(info.isbrand || 0), isxian: Number(info.isxian || 0), Product_Source: Number(info.Product_Source ?? 1),
    slider_image: jsonParse(info.slider_image, []), img3dlist: jsonParse(info.img3dlist, []),
    // 报价图表（前台编辑面板里的「报价图表上传」）就是 imglist，多张图片
    imglist: jsonParse(info.imglist, []),
    // logoimg（用户端展示图）与 epdf（水印资料 PDF）均由后端自动生成，此处仅原样回传以免历史值被清空；
    // 资料 PDF 只保留可编辑的「PDF产品图」(ppdf) 一栏，epdf 由后端取 ppdf 合成水印
    logoimg: info.logoimg || '', epdf: info.epdf || '', ppdf: info.ppdf || '',
    img2d: info.img2d || '', img3d: info.img3d || '', sgsimg: info.sgsimg || '', comimg: info.comimg || '',
    gid: Number(info.gid || 0), content: '',
    freight: Number(info.freight || 0), postage: Number(info.postage || 0),
    shipping_tpl_id: info.shipping_tpl_id || '',
    seo_title: info.seo_title || '', seo_keywords: info.seo_keywords || '', seo_desc: info.seo_desc || '',
    is_hot: Number(info.is_hot ?? 2), is_recommend: Number(info.is_recommend ?? 2),
    is_new: Number(info.is_new ?? 2), is_free: Number(info.is_free || 0),
    is_discount: Number(info.is_discount || 0), label_id: parseLabelIds(info.user_label ?? info.label_id),
    attr_tpl_id: '',
    // 最后更新时间仅用于界面展示，不参与提交
    update_time: info.update_time || '',
    listprice: jsonParse(info.listprice, []),
    pin: jsonParse(info.pin, [])
  })
  // 替换料号（旧后台）与用户标签都为逗号分隔，取其一
  // 老「3D图」是单值字段（img3d）：并进「3D图」多文件列表，保存时 img3d 清空（等于把老值迁到 img3dlist）
  if (form.img3d && !form.img3dlist.includes(form.img3d)) {
    form.img3dlist.push(form.img3d)
  }
  if (!form.label_id.length) form.label_id = parseLabelIds(info.label_id)
  if (!form.listprice.length) form.listprice = defaultListprice()
  // 回填 PIN：老数据没有新键时留空，前台会退回商品级价格显示
  form.pin = form.pin.map((p) => ({
    // PIN 名称，老数据没有就空串
    name: p.name ?? '',
    // PIN 料号，老数据没有就空串
    no: p.no ?? '',
    // 今日价格：老 PIN 没有这个键时留空
    price: String(p.price ?? ''),
    // 历史最高价：老 PIN 没有这个键时留空
    highest_price: String(p.highest_price ?? ''),
    // 四档梯度：缺档用默认数量补齐，价格保持库里的字符串
    attr: tiers.map(([num], i) => ({ num: (p.attr || [])[i]?.num ?? num, price: String((p.attr || [])[i]?.price ?? '') })),
    // 绑定的轮播图，老数据没有就空串
    img: p.img ?? ''
  }))
}

function defaultListprice() {
  return tiers.map(([num, number]) => ({ num, number, price: '0' }))
}

async function open() {
  loading.value = true
  suppressCateWatch = true
  suppressLadderWatch = true
  suppressPinLadderWatch = true
  mode.value = props.row ? 'edit' : 'add'
  selectedRules.value = []
  attrRows.value = []
  rawAttrs.value = []
  ruleDetail.value = null
  specItemKeyword.value = ''
  try {
    const res = await loadBase()
    if (mode.value === 'edit') {
      const info = res.info || {}
      fillForm(info)
      form.cate_path = res.goods_cate || []
      form.content = res.content?.content || ''
      rawAttrs.value = (res.attrData || []).map((r) => ({ name: r.name, value: r.value }))
      selectedRules.value = (res.ids || []).map((r) => ({ id: r.id, name: r.name, title: r.title || '' }))
      // 规格模板由「商品分类」自动派生（商品上的 gid 可能挂错树，如分类是按键开关却挂着连接器模板）；
      // 该分类没有模板时回退接口给的 ruleData，且不改写 gid
      await loadSpecTpl(res, { rebuildAttrs: true })
    } else {
      fillForm({ is_show: 1, unit: 'PCS', shudi: 1 })
      form.gid = 0
    }
  } catch (e) { /* ignore */ } finally {
    loading.value = false
    suppressCateWatch = false
    suppressLadderWatch = false
    suppressPinLadderWatch = false
    // 等 DOM 渲染完再滚回顶部并挂观察器，否则 sectionEls 还是空的
    nextTick(() => {
      if (bodyRef.value) bodyRef.value.scrollTop = 0
      activeSection.value = 'base'
      observeSections()
    })
  }
}

// 商品分类变化：规格模板跟着主分类自动换；不清空已选规格值（旧分类的值以橙色标签保留，可手删）。
// 这里不重建「附加参数」，否则运营刚补的行会被冲掉（只在打开弹窗时重建）
watch(() => (form.cate_path || []).map((p) => (p || []).join('/')).join('|'), async () => {
  if (suppressCateWatch) return
  await loadSpecTpl()
})

// 打开弹窗回填表单时抑制「商品分类变化」的 watch，避免重复装载规格模板
let suppressCateWatch = false
// 回填表单时抑制「批量价格自动重算」，避免打开弹窗就把库里存着的阶梯覆盖掉
let suppressLadderWatch = false
// 回填表单时抑制「PIN 梯度自动重算」，避免打开弹窗就把库里存着的 PIN 档位覆盖掉
let suppressPinLadderWatch = false

// primaryCatePath：主分类路径 = cate_path 最后一条。
// 后端 buildGoodsCateIds 也是拿最后一条写 sp_goods.cate_id / cate_pid，两边口径必须一致
const primaryCatePath = computed(() => {
  const paths = (form.cate_path || []).filter((p) => Array.isArray(p) && p.length)
  return paths.length ? paths[paths.length - 1].map(Number) : []
})

// tplByCid：cid（类目 id）→ 规格模板 id。注意 goods_rule_tpl.cid 可能是单值数字，
// 也可能是 JSON 数组字符串（模板挂多个分类）——JSON 字符串直接 Number() 会得 NaN，
// 导致二级分类模板匹配不上而错误回退到一级模板（规格值又多又慢）
const tplByCid = computed(() => {
  const m = new Map()
  for (const r of base.rule || []) {
    const raw = r.cid
    let cids = []
    if (typeof raw === 'string' && raw.trim().startsWith('[')) {
      try { cids = JSON.parse(raw) } catch { cids = [] }
    } else {
      const n = Number(raw)
      if (n) cids = [n]
    }
    for (const c of cids) {
      const cid = Number(c)
      if (cid) m.set(cid, Number(r.id))
    }
  }
  return m
})

// cateNameMap：分类 id → 名称，只为在界面上写清「现在用的是哪个分类的规格模板」
const cateNameMap = computed(() => {
  const m = new Map()
  // walkCate：递归把分类树拍平成 id→name，供模板名展示用
  const walkCate = (nodes) => {
    for (const n of nodes || []) {
      m.set(Number(n.id), n.name)
      walkCate(n.children)
    }
  }
  walkCate(base.cate)
  return m
})

// specTplCid：规格模板取「最深的那个分类」——从主分类路径末尾往前找，第一个有模板的就是它。
// 规则（2026-11-05 确认）：有子分类就只用子分类的规格，不叠加一级分类的规格；
// 只有商品本身只挂一级、或子分类压根没有模板时，才退到一级模板
const specTplCid = computed(() => {
  const p = primaryCatePath.value
  for (let i = p.length - 1; i >= 0; i--) {
    if (tplByCid.value.get(p[i])) return p[i]
  }
  return 0
})

// specTplId：当前商品实际使用的规格模板，0 = 分类链上没有模板（界面给提示，不改写 gid）
const specTplId = computed(() => (specTplCid.value ? tplByCid.value.get(specTplCid.value) : 0))

// specTplCateName：界面上显示「规格 · 轻触开关」，一眼知道规格项用的是哪个分类的模板
const specTplCateName = computed(() => (specTplId.value ? (cateNameMap.value.get(specTplCid.value) || '') : ''))

// fetchRuleTpl：按模板 id 拉「规格项 + 规格值」；失败返回 null（界面走"没有模板"分支）
async function fetchRuleTpl(tplId) {
  if (!tplId) return null
  try {
    const res = await request.get('/admin/goodsRule/edit', { params: { id: tplId } })
    return res && res.items ? res : null
  } catch (e) { return null }
}

// loadSpecTpl：按主分类装载唯一一份规格模板，并把已选规格值收敛到这份模板的等价选项上。
// 必须在 form.cate_path 赋值之后调用（specTplId 依赖商品分类）；rebuildAttrs 只在打开弹窗时为 true
async function loadSpecTpl(fallback, { rebuildAttrs = false } = {}) {
  ruleDetail.value = null
  const tplId = specTplId.value
  if (tplId) {
    form.gid = tplId
    ruleDetail.value = await fetchRuleTpl(tplId)
  } else if (fallback) {
    // 该分类没有规格模板：沿用接口给的模板，且不改写 gid，避免把历史 gid 清成 0
    ruleDetail.value = fallback.ruleData?.items ? fallback.ruleData : null
  }
  normalizeSelected()
  if (rebuildAttrs) applyAttrSplit()
}

// normalizeSelected：把已选规格值换成「当前规格模板」里的等价选项，同一个值只留一条。
// 历史数据常把同一个值同时挂在父模板和子模板（两份 option id 不同）；不归一会被标成
// 「不属于当前规格分类」的橙色标签，而保存时又会被删掉。按「规格项名 + 值文本」精确匹配，
// 匹配不到的（模板里确实没这个值）原样保留，交给界面的橙色提示。
function normalizeSelected() {
  const items = ruleDetail.value?.items || []
  if (!items.length || !selectedRules.value.length) return
  const keyOf = (title, value) => String(title || '').trim() + '\u0000' + String(value || '').trim()
  const map = new Map()
  for (const it of items) {
    for (const v of it.values || []) {
      const k = keyOf(it.title, v.value)
      if (!map.has(k)) map.set(k, { id: v.id, name: v.value ?? '', title: it.title || '' })
    }
  }
  const out = []
  const seen = new Set()
  for (const r of selectedRules.value) {
    const next = map.get(keyOf(r.title, r.name)) || { id: r.id, name: r.name, title: r.title || '' }
    if (seen.has(next.id)) continue
    seen.add(next.id)
    out.push(next)
  }
  selectedRules.value = out
}

function ladder() {
  const p = Number(form.price) || 0
  const h = Number(form.highest_price) || 0
  if (h > 0) {
    const bp = Math.round((h / 2.2) * 100) / 100
    const e = bp > 0.5 ? 2 : 3
    const mult = [2.5, 2.4, 2.3]
    return tiers.map(([num, n], i) => ({
      num, number: n,
      price: i === 3 ? String(h) : String(Number((bp * mult[i]).toFixed(e)))
    }))
  }
  const mult = [base.price1, base.price100, base.price1000, base.price10000]
  return tiers.map(([num, n], i) => ({ num, number: n, price: String(Number((p * (mult[i] ?? 1)).toFixed(3))) }))
}

function recalcListprice() {
  form.listprice = ladder()
}

// 今日价格 / 历史最高价 一改，批量价格立即跟着重算（不用再点「按售价/最高价重算」）
// 同步 watch：回填时用 suppressLadderWatch 挡住，人工改动才触发
watch(() => [form.price, form.highest_price], () => {
  if (suppressLadderWatch) return
  recalcListprice()
}, { flush: 'sync' })

// recalcPinLadder：按某个 PIN 的今日价/历史最高价反推它的四档梯度，算法与商品主价格 ladder() 一致
function recalcPinLadder(p) {
  // 取今日价格，空串当 0
  const today = Number(p.price) || 0
  // 取历史最高价，空串当 0
  const high = Number(p.highest_price) || 0
  // 两个价都没填就不动，保留运营手工填的档位
  if (today <= 0 && high <= 0) return
  // 历史最高价有值时优先按它反推
  if (high > 0) {
    // 基准价 = 最高价 / 2.2，保留两位小数
    const bp = Math.round((high / 2.2) * 100) / 100
    // 基准很小时用三位精度
    const e = bp > 0.5 ? 2 : 3
    // 前三档乘数
    const mult = [2.5, 2.4, 2.3]
    // 逐档写回：末档直接取历史最高价
    p.attr.forEach((t, i) => {
      t.price = i === 3 ? String(high) : String(Number((bp * mult[i]).toFixed(e)))
    })
    return
  }
  // 没有最高价时按今日价乘站点倍率（后台「设置-基础」可改）
  const mult = [base.price1, base.price100, base.price1000, base.price10000]
  // 逐档写回，保留三位小数
  p.attr.forEach((t, i) => {
    t.price = String(Number((today * (mult[i] ?? 1)).toFixed(3)))
  })
}

// watch：任一 PIN 的今日价/最高价变化就重算它的梯度；同步触发，界面立刻更新
watch(() => form.pin.map((p) => `${p.price}|${p.highest_price}`).join(';'), () => {
  // 回填表单时跳过，避免覆盖库里已存的档位
  if (suppressPinLadderWatch) return
  // 逐个 PIN 重算
  form.pin.forEach(recalcPinLadder)
}, { flush: 'sync' })

async function submit() {
  // validate 失败回调带 invalidFields：滚到第一个出错字段所属分区，并提示分区名
  try { await formRef.value.validate() } catch (invalidFields) { focusFirstInvalid(invalidFields); return }
  const autoName = attrRows.value.map((r) => String(r.name || '').trim()).find((n) => n && isAutoParamName(n))
  if (autoName) {
    scrollToSection('spec')
    ElMessage.error(`「${autoName}」由上方字段自动生成（品牌←所属供应商、品牌归属地←品牌属地、包装方式←包装单位），请从附加参数中删除后再保存`)
    return
  }
  saving.value = true
  try {
    const payload = {
      type: form.type,
      name: form.name, sub_name: form.sub_name, sku: form.sku, osku: form.osku, glm: form.glm, spu: form.spu,
      brand_id: form.brand_id || 0,
      cate_id: form.cate_path,
      unit: form.unit, shudi: form.shudi,
      price: form.price, highest_price: form.highest_price,
      cost_price: form.cost_price, original_price: form.original_price,
      stock: form.stock, sales: form.sales, views: form.views, moq: form.moq, scmoq: form.scmoq,
      weight: form.weight, volume: form.volume, zhekou: form.zhekou,
      bzs: form.bzs, bzdw: form.bzdw, caizhi: form.caizhi,
      video_src: form.video_src, is_show: form.is_show, seller_id: form.seller_id,
      rsku: form.rskuRows.map((r) => String(r.model || '').trim()).filter(Boolean).join('\n'),
      rsku_hidden: form.rskuRows
        .filter((r) => r.hidden)
        .map((r) => String(r.model || '').trim())
        .filter(Boolean)
        .join('\n'),
      isbrand: form.isbrand, isxian: form.isxian, Product_Source: form.Product_Source,
      slider_image: form.slider_image, img3dlist: form.img3dlist,
      // 报价图表（前台编辑面板的「报价图表上传」）
      imglist: form.imglist,
      // epdf 仍随表单回传：ppdf 有值时后端会用 ppdf 重新合成 epdf（水印）覆盖它；
      // ppdf 为空时回传的 epdf 会被后端双字段对齐回填到 ppdf，避免历史资料被清空
      logoimg: form.logoimg, epdf: form.epdf, ppdf: form.ppdf,
      // 3D 只有一个字段了：老 img3d 已在载入时并进 img3dlist，这里清空它，避免前台「3D图」「3D多图」重复
      img2d: form.img2d, img3d: '', sgsimg: form.sgsimg, comimg: form.comimg,
      gid: form.gid || 0,
      rule_ids: selectedRules.value.length ? selectedRules.value : [{ id: '', name: '' }],
      content: form.content,
      freight: form.freight, postage: form.postage, shipping_tpl_id: form.shipping_tpl_id || 0,
      seo_title: form.seo_title, seo_keywords: form.seo_keywords, seo_desc: form.seo_desc,
      is_hot: form.is_hot, is_recommend: form.is_recommend, is_new: form.is_new,
      is_free: form.is_free, is_discount: form.is_discount,
      // 后端把 label_id 写进 user_label（逗号分隔字符串），这里与旧后台一致提交逗号串
      label_id: Array.isArray(form.label_id) ? form.label_id.join(',') : form.label_id,
      attr_tpl_id: form.attr_tpl_id || '',
      attr_item: attrRows.value.map((r) => r.name),
      attr_value: attrRows.value.map((r) => r.value),
      listprice: form.listprice,
      pin: form.pin
    }
    const url = mode.value === 'edit' ? '/admin/goods/edit' : '/admin/goods/add'
    if (mode.value === 'edit') payload.id = form.id
    await request.post(url, toFormBody(payload))
    ElMessage.success(mode.value === 'edit' ? '保存成功' : '新增成功')
    // 带 saved 标记：路由页据此在下次进入时丢弃 keep-alive 里的旧表单
    emit('close', { saved: true })
  } catch (e) { /* 拦截器已提示 */ } finally {
    saving.value = false
  }
}

// focusFirstInvalid：保存时校验没过——取第一个出错字段，滚到它所在分区并提示分区名，
// 否则字段分散在 8 个卡片里，用户只能靠红色小字自己翻找
function focusFirstInvalid(invalidFields) {
  const keys = invalidFields && typeof invalidFields === 'object' ? Object.keys(invalidFields) : []
  if (!keys.length) return
  const key = keys[0]
  const sec = FIELD_SECTION[key] || 'base'
  scrollToSection(sec)
  const label = SECTIONS.find((s) => s.key === sec)?.label || '表单'
  ElMessage.warning(`请检查「${label}」：${keys.length} 项未填写`)
}

// 路由页挂载即加载；row 变化（同一页面切到另一个 id）也重新加载
onMounted(open)
watch(() => props.row, () => open())
// 分类版本号变化：商品页从 keep-alive 切回来后发现分类改过，就只刷新分类下拉
watch(() => props.cateVersion, async (val, oldVal) => {
  // 版本号为 0 或与上次相同就不刷新；0 → 时间戳是首次真实变更，必须放行
  if (!val || val === oldVal) return
  // 用 try 包住请求，失败时不影响用户继续编辑其它字段
  try {
    // 只刷分类树，不清空 form 里已经填的内容
    await refreshCate()
  } catch (e) {
    // 静默失败：保留旧分类选项，下次切回来还能再试
    /* ignore */
  }
})
onBeforeUnmount(disconnectSections)
</script>

<style scoped>
/* ============ 布局骨架：左导航 + 右分区滚动 ============ */
/* ============ 布局骨架：整页里顶栏 + 表单 + 吸底操作栏，只有分区区内部滚动 ============ */
.ed-form { display: flex; flex-direction: column; flex: 1; min-height: 0; height: auto; }
/* 基本信息/SEO 等常规标签统一 14px 加大字号（不破坏布局，仅字号） */
.ed-form :deep(.el-form-item__label) { font-size: 14px; }
/* align-items:stretch 让 ed-body 撑满表单剩余高度，滚动只发生在 body 内部 */
.ed-layout { display: flex; align-items: stretch; gap: 16px; flex: 1; min-height: 0; }

/* 摘要条：滚出第一屏后仍能看到在编辑哪个商品 */
.ed-summary {
  display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
  padding: 8px 12px; margin-bottom: 12px;
  background: #f5f7fa; border-radius: 6px; font-size: 13.5px;
}
.ed-summary__name { max-width: 46vw; font-weight: 600; color: #1f2d3d;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
/* 料号紧跟在名称后面靠左，等宽字体 + 浅底，便于逐个字符核对 */
.ed-summary__sku {
  padding: 1px 8px; border-radius: 4px; background: #eef2f7;
  font-family: ui-monospace, Consolas, monospace; font-size: 12.5px; color: #52606d;
}
.ed-summary__cate { color: #606266; }

/* 左锚点导航 */
.ed-nav {
  flex: none; width: 160px; padding: 6px; position: sticky; top: 0;
  background: #fafbfc; border: 1px solid #ebeef5; border-radius: 8px;
  display: flex; flex-direction: column; gap: 2px;
}
.ed-nav__item {
  display: flex; align-items: center; justify-content: space-between; gap: 6px;
  padding: 9px 12px; border: 0; border-radius: 6px; background: transparent;
  color: #606266; font-size: 13.5px; text-align: left; cursor: pointer; transition: all .15s;
}
.ed-nav__item:hover { background: #ecf5ff; color: var(--el-color-primary); }
.ed-nav__item.active { background: var(--el-color-primary); color: #fff; font-weight: 600; }
.ed-nav__badge {
  min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px;
  background: rgba(0, 0, 0, .08); font-size: 11.5px; line-height: 18px; text-align: center;
}
.ed-nav__item.active .ed-nav__badge { background: rgba(255, 255, 255, .3); }
/* 收起/展开开关：固定在导航第一行，整个箭头就是按钮 */
.ed-nav__toggle {
  display: flex; align-items: center; justify-content: center;
  height: 28px; margin-bottom: 4px; border: 0; border-radius: 6px;
  background: transparent; color: #909399; font-size: 14px; cursor: pointer; transition: all .15s;
}
.ed-nav__toggle:hover { background: #ecf5ff; color: var(--el-color-primary); }

/* 摘要条末端的「☰ 展开导航」：只在导航收起后出现，左对齐后方的剩余空间由 margin-left:auto 顶到右侧 */
.ed-summary__navbtn {
  margin-left: auto; padding: 4px 10px; border: 1px solid var(--el-border-color);
  border-radius: 4px; background: #fff; color: var(--el-color-primary);
  font-size: 12.5px; cursor: pointer; transition: all .15s;
}
.ed-summary__navbtn:hover { border-color: var(--el-color-primary); background: #ecf5ff; }

/* 右侧分区滚动容器：高度撑满，自己滚 */
/* 分区滚动容器：撑满 flex 高度，只在自己内部滚，操作栏固定不动 */
.ed-body { flex: 1; min-width: 0; min-height: 0; overflow-y: auto; padding-right: 10px; scroll-behavior: smooth; }

/* ============ 分区卡片 ============ */
.ed-sec { background: #fff; border: 1px solid #ebeef5; border-radius: 8px; margin-bottom: 6px; }
.ed-sec__hd { padding: 8px 12px 6px; border-bottom: 1px solid #f0f2f5; }
.ed-sec__hd h3 { margin: 0; font-size: 14px; font-weight: 600; color: #1f2d3d; }
.ed-sec__hd p { margin: 2px 0 0; font-size: 12px; color: #909399; line-height: 1.4; }
.ed-sec__hd .req { color: var(--el-color-danger); font-style: normal; }
.ed-sec__bd { padding: 6px 12px 2px; }
.ed-sec__bar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }

/* 卡片内小节：价格/库存/阶梯等分组，用左侧竖线区分，不套盒子避免边框叠边框 */
.ed-sub { margin-bottom: 6px; }
.ed-sub__hd {
  display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
  margin-bottom: 6px; padding-left: 8px; border-left: 3px solid var(--el-color-primary);
  font-size: 13px; font-weight: 600; color: #409eff; line-height: 16px;
}
.ed-sub__ops { display: flex; align-items: center; gap: 4px; margin-left: auto; font-weight: 400; }

/* ============ 旧后台风格两列布局 ============ */
/* ed-old：标签在左(小字)、输入框吃满整列；auto-fill 多列铺满整行，间距压到最小，密到极致 */
.ed-old { display: grid; grid-template-columns: repeat(auto-fill, minmax(172px, 1fr)); column-gap: 10px; row-gap: 0; align-items: start; }
.ed-old .is-full { grid-column: 1 / -1; }
/* span-2：跨两列，给名称/料号/分类这类需要更长输入框的字段 */
.ed-old .span-2 { grid-column: span 2; }
/* 标签在左、单行不换行，控件撑满剩余列宽，不浪费一点横向空间 */
.ed-old :deep(.el-form-item) { display: flex; flex-direction: row; align-items: flex-start; margin-bottom: 3px; min-width: 0; }
.ed-old :deep(.el-form-item__label) { flex: none; width: 92px; text-align: right; justify-content: flex-end; line-height: 28px; padding: 0 8px 0 0; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ed-old :deep(.el-form-item__content) { flex: 1; min-width: 0; line-height: 28px; }
.ed-old :deep(.el-input),
.ed-old :deep(.el-select),
.ed-old :deep(.el-cascader),
.ed-old :deep(.el-input-number) { width: 100%; }
/* 控件高度压到 28px，进一步压缩竖向占用 */
.ed-old :deep(.el-input__wrapper),
.ed-old :deep(.el-select__wrapper) { min-height: 28px; }
.ed-old :deep(.el-input-number .el-input__wrapper) { padding-left: 6px; padding-right: 6px; }
.ed-old__time { color: #606266; font-size: 12.5px; line-height: 28px; }

/* ============ 自适应字段网格 ============ */
/* 用 auto-fill 自适应：宽屏 3~4 列、窄屏 2 列，右边缘永远齐平（替换旧的 300px 定宽补丁） */
.ed-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 0 20px; }
.ed-grid .span-2 { grid-column: span 2; }
/* row-start：钉在第 1 列的换行锚点——上游格子占满上一行后，它必然另起一行（最小包装数量/重量用） */
.ed-grid .row-start { grid-column: 1; }
.ed-grid :deep(.el-form-item__label) { white-space: nowrap; }
/* 格子里的控件铺满格子宽度，不再强制 180px */
.ed-grid :deep(.el-input),
.ed-grid :deep(.el-select),
.ed-grid :deep(.el-cascader),
.ed-grid :deep(.el-input-number) { width: 100%; }
.ed-grid :deep(.el-input__wrapper),
.ed-grid :deep(.el-select__wrapper) { min-height: 32px; }
/* 不进网格的整行字段（替代料号、商品详情、SEO描述等） */
.ed-item--wide { display: block; }
.ed-item--wide :deep(.el-input),
.ed-item--wide :deep(.el-textarea) { width: 100%; }
.ed-switches { display: flex; flex-wrap: wrap; gap: 8px 20px; }

/* ============ 基础信息：替代料号 ============ */
.ed-rsku { display: flex; flex-direction: column; gap: 6px; width: 100%; max-width: 680px; }
.ed-rsku__row { display: flex; align-items: center; gap: 8px; }
.ed-rsku__row :deep(.el-input) { flex: 1; min-width: 0; }
.ed-rsku__row.is-hidden :deep(.el-input__inner) { color: #bbb; text-decoration: line-through; }
.ed-rsku__row :deep(.el-checkbox) { width: 76px; flex: none; }
.ed-rsku__foot { display: flex; align-items: center; gap: 10px; }
.ed-rsku__foot .ed-tip { margin-top: 0; }

.ed-tip { color: #909399; font-size: 12.5px; line-height: 1.5; margin-top: 4px; }
.ed-tip.is-warn { color: #e6a23c; }
.ed-help { display: inline-block; width: 16px; height: 16px; margin-left: 6px; border-radius: 50%;
  border: 1px solid #c0c4cc; color: #909399; font-size: 12.5px; line-height: 14px; text-align: center; cursor: help; flex: none; }

/* ============ 阶梯价：批量价格与 PIN 阶梯用同一套视觉 ============ */
/* ed-duo：价格精度与图片附件各占一半 */
.ed-duo { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 16px; align-items: start; }
.ed-duo .ed-media { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
/* 价格精度内部：左阶梯价、右参考价三件套 */
.ed-ladder-duo { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 12px; align-items: start; }
/* 参考价三件套：沿用字段信息同款列宽（158px 自适应），输入框宽度与产品库存等一致 */
.ed-ladder-side { display: grid; grid-template-columns: repeat(auto-fill, minmax(158px, 1fr)); column-gap: 8px; }
.ed-ladder-side :deep(.el-form-item) { grid-column: 1; margin-bottom: 6px; }
/* 上架/邮费半栏：两个字段并排同一行 */
.ed-row { display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-start; }
.ed-row :deep(.el-form-item) { margin-bottom: 0; }
/* 商品详情文本框高度与右侧图片附件列底边齐平 */
.ed-detail :deep(.el-textarea__inner) { min-height: 100px !important; height: 100px; }
.ed-ladder { max-width: none; }
.ed-ladder__hd, .ed-ladder__row { display: grid; gap: 8px; align-items: center; }
.ed-ladder__hd { grid-template-columns: 1fr 20px 1fr; font-size: 12.5px; color: #909399; margin-bottom: 4px; }
.ed-ladder__row { grid-template-columns: 1fr 20px 1fr 56px; margin-bottom: 6px; }
/* 阶梯价中间的「×」分隔符，对齐旧后台「数量 × 价格」的视觉 */
.ed-ladder__x { text-align: center; color: #909399; }
/* 阶梯操作条：用上边线和渐变把「改价」与「增删/重算」分开，按钮统一尺寸 */
.ed-ladder__ops {
  display: flex; align-items: center; gap: 8px;
  margin-top: 10px; padding-top: 10px; border-top: 1px dashed #ebeef5;
}

/* ============ PIN 卡片 ============ */
.pin-grid { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-start; }
.pin-item {
  box-sizing: border-box; width: 320px; padding: 10px 12px 8px;
  border: 1px solid #ebeef5; border-radius: 6px; background: #fcfcfd;
  transition: border-color .15s, box-shadow .15s;
}
.pin-item:hover { border-color: var(--el-color-primary-light-7); box-shadow: 0 2px 8px rgba(0, 0, 0, .06); }
.pin-head { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
.pin-head__idx { flex: none; font-size: 12.5px; color: #909399; font-variant-numeric: tabular-nums; }
.pin-head :deep(.el-input) { flex: 1; min-width: 0; }
/* 删除按钮 hover 才明显，降低误点 */
.pin-del { flex: none; font-size: 12.5px; color: #c0c4cc; cursor: pointer; white-space: nowrap; transition: color .15s; }
.pin-item:hover .pin-del { color: #f56c6c; }
.pin-no { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
.pin-no label { flex: none; width: 32px; font-size: 12.5px; color: #909399; }
.pin-no :deep(.el-input) { flex: 1; min-width: 0; }
/* PIN 今日价/历史最高价：两个字段左右并排，每列内部标签在上、输入框在下；minmax(0,1fr) 防止长内容撑破列 */
.pin-main-price { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 4px 10px; margin-bottom: 6px; }
.pin-price-field { min-width: 0; }
.pin-price-field label { display: block; font-size: 12.5px; color: #909399; margin-bottom: 2px; }
.pin-price-field :deep(.el-input) { width: 100%; min-width: 0; }
.pin-tiers { padding-top: 8px; border-top: 1px dashed #ebeef5; }
.pin-tiers__hd { display: grid; grid-template-columns: 1fr 1fr; gap: 8px;
  font-size: 12.5px; color: #909399; margin-bottom: 4px; }
.pin-tier { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; align-items: center; margin-bottom: 6px; }
.pin-tier :deep(.el-input) { min-width: 0; }

/* 轮播图 ↔ PIN 绑定 */
.pin-img-bind { width: 100%; max-width: 680px; }
.pin-img-row { display: flex; align-items: center; gap: 8px; padding: 4px 0; border-bottom: 1px dashed #f2f3f5; }
.pin-img-thumb { flex: none; width: 40px; height: 40px; object-fit: contain; border: 1px solid #ebeef5;
  border-radius: 4px; background: #fafafa; }
.pin-img-name { flex: 1; min-width: 0; font-size: 12.5px; color: #606266;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* ============ 图片/附件：2 列等高卡片 ============ */
.ed-media { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; align-items: stretch; }
.ed-media__card {
  display: flex; flex-direction: column; min-height: 92px;
  padding: 10px 12px; border: 1px solid #ebeef5; border-radius: 6px; background: #fcfcfd;
}
.ed-media__hd { display: flex; align-items: baseline; gap: 8px; margin-bottom: 8px;
  font-size: 13.5px; font-weight: 600; color: #303133; }
.ed-media__hint { font-weight: 400; font-size: 12.5px; color: #909399; }

/* ed-duo 内媒体卡片压紧，右栏总高与左栏（价格精度+字段信息）对齐 */
.ed-duo .ed-media { gap: 8px; }
.ed-duo .ed-media__card { min-height: 0; padding: 6px 10px; }
.ed-duo .ed-media__hd { margin-bottom: 4px; font-size: 14px; }
.ed-duo .ed-media__hint { font-size: 11.5px; }
.ed-duo .ed-media__card :deep(.el-upload--picture-card),
.ed-duo .ed-media__card :deep(.el-upload-dragger) { width: 100%; height: 56px; }
.ed-duo .ed-media__card :deep(.el-icon--upload) { font-size: 22px; margin-bottom: 0; }
.ed-duo .ed-media__card :deep(.el-upload-dragger .el-upload__text),
.ed-duo .ed-media__card :deep(.el-upload__text) { font-size: 11px; margin-top: 0; line-height: 1.4; }
.ed-duo .ed-media__card :deep(.el-icon.upload-icon) { display: none; }
/* 3D图多文件卡片：上传格铺满整行、提示文字允许折行，避免长扩展名串溢出 */
.ed-duo .ed-media__card :deep(.file-list-uploader .el-upload) { display: block; width: 100%; }
.ed-duo .ed-media__card :deep(.file-list-uploader .add) { width: 100%; height: auto; min-height: 56px; padding: 6px 4px; }
.ed-duo .ed-media__card :deep(.file-list-uploader .tip) { width: 100%; word-break: break-all; }

/* ============ 规格 ============ */
/* 规格矩阵工具栏：规格名过滤 + 只看已选（一级模板聚合后项很多时用） */
.ed-spec-bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 8px; }
.ed-spec-bar .ed-tip { margin-top: 0; }
.ed-spec-empty {
  padding: 20px; margin-bottom: 12px; text-align: center; font-size: 13px; color: #909399;
  background: #fafbfc; border: 1px dashed #e4e7ed; border-radius: 6px;
}
.ed-spec-grp { margin-bottom: 14px; }
.ed-spec-grp__hd { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; margin-bottom: 6px;
  font-size: 13.5px; font-weight: 600; color: #606266; }
.ed-spec-grp__hd .ed-tip { margin-top: 0; }
/* 规格标题后的分类名：「规格 · 记忆卡座」里的后半截，弱化处理 */
.ed-spec-grp__tpl { margin-left: 4px; font-weight: 400; color: #909399; }
.ed-spec-grp.is-main .ed-spec-grp__hd { color: var(--el-color-primary); }
.ed-spec-grp.is-sub .ed-spec-grp__hd { color: #e6a23c; }
/* 规格值复选框区：选项多时限高可滚动 */
.spec-vals { display: flex; flex-wrap: wrap; gap: 4px 14px; align-items: center; }
.spec-vals.is-tall { max-height: 132px; overflow-y: auto; }
/* 「规格名」列高亮：一眼看出这一行是哪个规格项（大类蓝、子类橙，与表头呼应） */
.spec-title { display: inline-block; max-width: 100%; padding: 3px 8px; border-radius: 4px;
  font-size: 13.5px; font-weight: 600; line-height: 1.4; word-break: break-all;
  color: var(--el-color-primary); background: var(--el-color-primary-light-9);
  border-left: 3px solid var(--el-color-primary); }
.spec-title.is-sub { color: #b88230; background: #fdf6ec; border-left-color: #e6a23c; }
:deep(.spec-grp-label) { font-weight: 700; }
.ed-picked { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; width: 100%; }
.ed-picked__tag { margin: 0; }
.ed-picked .ed-tip { flex-basis: 100%; margin-top: 2px; }

/* 附加参数 */
.ed-attr { display: flex; flex-direction: column; gap: 8px; max-width: 720px; align-items: flex-start; }
.ed-attr__row { display: flex; align-items: center; gap: 8px; width: 100%; }
.ed-attr__row :deep(.el-input:first-child) { flex: 0 0 240px; }
.ed-attr__row :deep(.el-input:nth-child(2)) { flex: 1; min-width: 0; }

/* ============ 底部操作栏（按钮靠左，编辑状态文字放右侧；样式在下方非 scoped 块） ============ */

/* 批量生成 PIN 子弹窗 */
.pin-gen { display: flex; flex-direction: column; gap: 10px; }
.pin-gen__row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.pin-gen__row > label { flex: 0 0 76px; color: #606266; font-size: 13px; }
.pin-gen__row > .el-input { flex: 1; min-width: 180px; }
.pin-gen__tip { color: #909399; font-size: 12.5px; flex-basis: 100%; padding-left: 84px; }
.pin-gen__preview { margin-top: 4px; padding: 8px 10px; background: #f5f7fa; border-radius: 4px; font-size: 12.5px; color: #606266; }
.pin-gen__preview-hd { font-weight: 600; margin-bottom: 4px; }
.pin-gen__preview-row { line-height: 20px; }

/* 2 列时不能用 span-2（会把整行占满变成 1 列） */
@media (max-width: 1100px) {
  .ed-grid .span-2 { grid-column: auto; }
}

/* 窄屏（<1280）：导航收起成横向，图片区单列 */
@media (max-width: 1280px) {
  .ed-layout { flex-direction: column; }
  .ed-nav { position: static; width: 100%; flex-direction: row; flex-wrap: wrap; }
  .ed-media { grid-template-columns: 1fr; }
}
</style>

<style>
/* 整页编辑器：铺满页签下方的内容区，顶栏与吸底操作栏固定，只有中间分区区滚动 */
.goods-editor-page { display: flex; flex-direction: column; height: 100%; min-height: 0; background: #fff; }
/* 页头：标题 + 最新盖楼码（对齐旧后台编辑器顶部那一行） */
.goods-editor-page .ed-head {
  flex: none; display: flex; align-items: center; gap: 12px;
  padding: 10px 16px 8px; border-bottom: 1px solid #ebeef5;
}
.goods-editor-page .ed-head__title { font-size: 16px; font-weight: 600; color: #1f2d3d; }
.goods-editor-page .editor-latest-glm { font-size: 13px; color: #909399; }
.goods-editor-page .editor-latest-glm b { color: #303133; }
/* 表单区：左右留出与页头一致的留白，底部不留白（操作栏自己带上边框） */
.goods-editor-page .ed-form { padding: 8px 16px 0; }
/* 吸底操作栏：不参与滚动，白底 + 顶部分隔线 */
.goods-editor-page .ed-footer {
  flex: none; display: flex; align-items: center; justify-content: space-between; gap: 12px;
  padding: 10px 16px; border-top: 1px solid #ebeef5; background: #fff;
}
.goods-editor-page .ed-footer__hint { font-size: 12.5px; color: #909399; }
.goods-editor-page .ed-footer__ops { display: flex; gap: 8px; }
</style>
