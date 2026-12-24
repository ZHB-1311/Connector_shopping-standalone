<template>
  <el-dialog
    v-model="visible"
    title="产品导入"
    width="780px"
    :close-on-click-modal="false"
    destroy-on-close
    @closed="onDialogClosed"
  >
    <!-- 自定义头部：加「最小化」按钮——导入转后台后可收成悬浮卡，不挡其他操作 -->
    <template #header>
      <div class="dlg-head">
        <span class="dlg-title">产品导入</span>
        <span class="dlg-head-actions">
          <el-button link type="primary" :icon="Minus" @click="minimize">最小化</el-button>
        </span>
      </div>
    </template>
    <!-- 拖拽区：把整个文件夹拖进来即可，等价于点「选择文件夹」 -->
    <div class="import-drop" @dragover.prevent="onDragOver" @dragleave.prevent="onDragLeave" @drop.prevent="onDropFiles">
      <!-- 拖拽悬停时盖一层提示，避免用户以为要精确拖到某个按钮上 -->
      <div v-if="dragging" class="drop-mask">
        <el-icon class="drop-icon"><FolderOpened /></el-icon>
        <span>松开鼠标，自动读取这个文件夹（Excel + 各料号子目录）</span>
      </div>
    <!-- ===== 数据来源切换（标准模板为默认） ===== -->
    <div class="mode-row">
      <span class="mode-label">数据来源：</span>
      <el-radio-group v-model="mode" :disabled="importing || precheckLoading">
        <el-radio value="standard">标准模板</el-radio>
        <el-radio value="crawler">爬虫数据</el-radio>
      </el-radio-group>
    </div>

    <!-- ==================== 标准模板说明（常驻） ==================== -->
    <el-alert v-if="mode === 'standard'" type="info" :closable="false" show-icon
      title="把 Excel 和图片放在同一个文件夹里，再点「选择文件夹」">
      <template #default>
        <div class="tip">
          <p>① <b>供应商</b> 和 <b>商品分类</b> 必填。留空或填错，这一行就不导入，原因写在下方日志里。</p>
          <p>② 在 Excel 旁边建一个<b>以商品料号命名的子文件夹</b>（如 <code>批量上传测试123/</code>），把图片放进去，
            文件名只写用途就行：<code>img.jpg</code>＝轮播图、<code>3D图.step</code>＝3D图。
            <el-link type="primary" :underline="false" @click="showRules = !showRules">
              {{ showRules ? '收起命名规则' : '查看全部命名规则' }}
            </el-link>
          </p>
          <p class="tip-note">图片<b>必须放进这样的子文件夹</b>里，平铺在 Excel 旁边的图片不会导入。
            文件名前面的料号加不加都行、写错也没关系（归属只看文件夹）。
            3D 等大文件可以把这个料号目录压成 <code>料号.zip</code> 放在 Excel 旁边，上传体积约小 5 倍。</p>
          <p>③ 表里同一个 SKU 只导第一行；库里已存在的 SKU 按下面「库内已有同一 SKU」的选择处理（默认跳过，跳过就什么都不改）。</p>

          <div v-if="showRules" class="rules">
            <table class="rule-table">
              <tr><th>这是什么图</th><th>文件名（放进以料号命名的子文件夹里时）</th><th>几张</th></tr>
              <tr><td>轮播图（商品主图）</td><td>任意 <code>.png/.jpg/.jpeg</code>（名字等于 PIN 料号会自动绑该 PIN）</td><td>可多张</td></tr>
              <tr><td>2D图</td><td><code>2D图.jpg</code></td><td>只能一张</td></tr>
              <tr><td>3D图</td><td><code>3D图.step</code>，或直接用 <code>.step/.stp/.iges/.igs/.dwg/.dxf</code></td><td>可多张</td></tr>
              <tr><td>完整SGS图</td><td><code>完整SGS图.pdf</code></td><td>只能一张</td></tr>
              <tr><td>完整承诺书</td><td><code>完整承诺书.pdf</code></td><td>只能一张</td></tr>
              <tr><td>PDF产品图</td><td>其它任意 <code>.pdf</code></td><td>只能一张</td></tr>
              <tr><td>报价图表</td><td><code>备注图1.jpg</code>、<code>备注图2.jpg</code></td><td>可多张</td></tr>
            </table>
            <p class="rules-note">
              文件名前面的「料号」不用写：文件放进以商品料号命名的子文件夹里，名字只写用途就行；写上前缀也不影响（写错也认，归属只看文件夹）。
              平铺在 Excel 旁边的图片不导入。
              识别顺序：先看文件名关键字（完整SGS图 / 完整承诺书 / 2D图 / 3D图 / 备注图），再看后缀（.pdf→PDF产品图、.step/.stp/.iges/.igs→3D图、.png/.jpg/.jpeg→轮播图）；都不满足的文件会被忽略。
              多张的按名字里的数字从小到大排（不写数字的最前）。没有的文件不用做。
            </p>
          </div>
        </div>
      </template>
    </el-alert>

    <!-- ==================== 爬虫数据说明（常驻） ==================== -->
    <el-alert v-else type="info" :closable="false" show-icon
      title="把爬虫导出的 Excel 放在本地，点「选择文件」——每次导入一个 Excel，文件里全部 sheet 一起导">
      <template #default>
        <div class="tip">
          <p>① <b>商户、分类、参数规格先预检再导入</b>：选好文件系统先列出「商城没有的」清单，勾选后导入时自动创建
            （商户：名称=品牌名、简码=缩写+序号、登录账号=简码、初始密码=简码+123；公司名称/logo/网址/简介随 Excel 回填，只填空）。
            不勾新建也能导——商品照常入库，只是不挂商户/不进筛选，日志可追溯。</p>
          <p>② <b>不用准备本地图片</b>：商品图与数据手册 PDF 由<b>服务器自动下载</b>到 <code>/storage/product/&lt;型号&gt;/</code>。
            ≤100 行小批量图片当场下好；大批量与 PDF 走后台队列（每分钟一批，导入后点「刷新进度」查看）。下载失败不阻断导入，重导（选「更新」）即补。</p>
          <p>③ <b>价格自动落库</b>：数量最高一档价 ×0.95 写入最高价，前台梯度自动生成；参数自动写入并尽力匹配分类规格模板；
            单次建议 ≤1 万行，数据入库约 1–3 分钟。
            <el-link type="primary" :underline="false" @click="showFields = !showFields">
              {{ showFields ? '收起字段对应表' : '查看字段对应表' }}
            </el-link>
          </p>
          <p>④ 同一型号只导第一行；库里已存在的型号按下面「库内已有同一 SKU」的选择处理（默认跳过）。</p>

          <div v-if="showFields" class="rules">
            <table class="rule-table">
              <tr><th>Excel 列</th><th>落库字段 / 去向</th></tr>
              <tr><td>商品编号</td><td><code>rsku</code> + <code>rsku_hidden</code>，竖线包裹 <code>|C277696|</code>（打头）</td></tr>
              <tr><td>型号</td><td><code>sku</code>（产品料号，重复判断键）</td></tr>
              <tr><td>品牌</td><td>匹配 <code>sp_seller.name</code>（决定 seller_id）＋ 匹配 <code>sp_goods_brands</code> → <code>brand_id</code> ＋ <code>attrs</code> 首项</td></tr>
              <tr><td>公司名称</td><td><code>sp_seller.fname</code>（副标题，只填空）</td></tr>
              <tr><td>公司logo</td><td><code>sp_seller.shop_logo</code>（只填空）</td></tr>
              <tr><td>品牌网址</td><td><code>sp_seller.web</code>（只填空）</td></tr>
              <tr><td>品牌简介</td><td><code>sp_seller.desc</code>（只填空）</td></tr>
              <tr><td>类目</td><td><code>cate_id / cate_pid / cate_ids</code>（来源映射表 → 叶子同名兜底 → 预检可新建）</td></tr>
              <tr><td>商品描述</td><td><code>name</code>，并同步 <code>seo_title / seo_keywords / seo_desc</code></td></tr>
              <tr><td>库存</td><td><code>stock</code></td></tr>
              <tr><td>近期销量</td><td><code>sales</code></td></tr>
              <tr><td>最小起订</td><td><code>moq</code></td></tr>
              <tr><td>包装方式</td><td><code>bzdw</code>（同时并入商品参数；规格项按分类模板自动匹配：可能叫「包装方式 / 封装方式 / 包装单位」等，值认不出统一归「编带」）</td></tr>
              <tr><td>包装规格</td><td><code>bzs</code>（提取数字，如 6000袋 → 6000）</td></tr>
              <tr><td>单价</td><td><code>price</code> 兜底（正常以梯度最大数量档为准）</td></tr>
              <tr><td>价格梯度</td><td><code>highest_price</code> = 数量最高一档价 × 0.95；<code>listprice</code> 留空由前台生成梯度</td></tr>
              <tr><td>毛重</td><td><code>weight</code>（kg，提取数值）</td></tr>
              <tr><td>图片链接</td><td>服务器下载 <code>/storage/product/&lt;型号&gt;/img_1.jpg</code> → <code>slider_image</code> + <code>logoimg</code>(水印) + <code>media</code></td></tr>
              <tr><td>数据手册PDF链接</td><td>后台队列下载 <code>datasheet.pdf</code> → <code>epdf</code>（<code>ppdf</code> 同值）</td></tr>
              <tr><td>参数</td><td><code>attrs</code>（品牌首项）＋ 尽力匹配 <code>sp_goods_rule_selected</code>（前台筛选）</td></tr>
            </table>
            <p class="rules-note">每行同时固定写入：Product_Source（弹窗选择）、status=2、is_show=1、is_del=2、type=1、unit='PCS'、code（型号首字母）。</p>
          </div>
        </div>
      </template>
    </el-alert>

    <!-- ===== 选择文件 / 文件夹 + 下载模板 ===== -->
    <div class="pick-row">
      <el-button v-if="mode === 'standard'" type="primary" :icon="FolderOpened" :disabled="importing" @click="folderInput?.click()">
        选择文件夹
      </el-button>
      <el-button v-else type="primary" :icon="Document" :disabled="importing || precheckLoading" @click="$refs.crawlerFileInput.click()">
        选择文件
      </el-button>
      <input ref="crawlerFileInput" type="file" accept=".xlsx" style="display:none" @change="onCrawlerFilePicked" />
      <!-- 文件夹选择用 webkitdirectory，不弹「允许此网站查看文件」权限框（File System Access 的 showDirectoryPicker 每次都要问） -->
      <input ref="folderInput" type="file" webkitdirectory directory multiple style="display:none" @change="onFolderPicked" />
      <el-button :icon="Download" :loading="downloading" @click="downloadTemplate">下载模板</el-button>
      <span v-if="excelName" class="pick-file">
        已选择：<b>{{ excelName }}</b>
        <span class="size">{{ humanSize(fileSize) }}</span>
      </span>
      <span v-else class="pick-file pick-file--empty">{{ mode === 'standard' ? '尚未选择文件夹' : '尚未选择文件（.xlsx）' }}</span>
    </div>

    <!-- 标准模式：资源文件统计（原有逻辑） -->
    <div v-if="mode === 'standard' && excelName" class="res-row">
      <span class="res-label">资源文件：</span>
      <el-tag v-if="resourceFiles.length" type="success" effect="plain">
        {{ resourceFiles.length }} 个（{{ humanSize(resourceSize) }}）
      </el-tag>
      <el-tag v-else type="warning" effect="plain">未发现图片/资料（只导 Excel 数据）</el-tag>
      <el-tag v-if="flatIgnored" type="danger" effect="plain">已忽略平铺的 {{ flatIgnored }} 个图片</el-tag>
      <template v-if="uploadStats">
        <el-tag type="success" effect="dark">已上传 {{ uploadStats.stored }}</el-tag>
        <el-tag v-if="uploadStats.failed" type="danger" effect="dark">失败 {{ uploadStats.failed }}</el-tag>
      </template>
      <span class="res-hint">按文件名识别 SKU 与用途，导入前先上传</span>
    </div>

    <!-- 爬虫模式：三步预检向导 -->
    <div v-if="mode === 'crawler' && (precheckLoading || precheckError)" class="precheck-state">
      <el-icon class="is-loading" v-if="precheckLoading"><Loading /></el-icon>
      <span v-if="precheckLoading">正在预检（解析 Excel 并与商城比对，大文件需要一点时间）…</span>
      <span v-else class="precheck-error">{{ precheckError }}
        <el-button link type="primary" @click="runPrecheck">重试</el-button>
      </span>
    </div>

    <div v-if="mode === 'crawler' && precheck && wizardStep >= 1 && !jobFinished" class="wizard">
      <el-steps :active="wizardStep - 1" simple finish-status="success" class="wizard-steps">
        <el-step title="① 商户" />
        <el-step title="② 分类" />
        <el-step title="③ 参数规格" />
      </el-steps>

      <!-- 步骤 1：商户（无缺失时只显示「全部匹配」，不出现新建说明与按钮） -->
      <div v-show="wizardStep === 1" class="wiz-body">
        <p class="wiz-tip">
          共 {{ precheck.brands.matched + precheck.brands.missing.length }} 个品牌：{{ precheck.brands.matched }} 个已匹配现有商户直接导入<template v-if="precheck.brands.missing.length">；<b>未匹配 {{ precheck.brands.missing.length }} 个</b>，勾选即自动创建（名称=品牌名、简码=缩写+序号可改）：</template><template v-else> ✓</template>
        </p>
        <div v-if="!precheck.brands.missing.length" class="wiz-none">没有缺失商户，无需新建 ✓</div>
        <div v-for="(s, i) in sellerChoices" :key="s.brand" class="wiz-line">
          <el-checkbox v-model="s.create">新建商户</el-checkbox>
          <span class="wiz-brand">{{ s.brand }}</span>
          <span class="wiz-hint">简码</span>
          <el-input v-model="s.code" class="wiz-code" size="small" maxlength="20" :disabled="!s.create" />
          <span class="wiz-rows">{{ s.rows }} 行</span>
        </div>

        <!-- 新建商户的数据来源（sp_seller.product_source）：只在这一步显示，商户来源可与商品来源不同 -->
        <div v-if="sellerChoices.some((s) => s.create)" class="seller-source">
          <span class="wiz-hint">新建商户的数据来源 <b>product_source</b>：</span>
          <el-input v-model="sellerProductSource" class="wiz-source-input" size="small" placeholder="如 1 / 2 / 8" />
          <span class="wiz-hint">（写入 sp_seller.product_source，便于追溯；商品本身用下方「是否为人工操作」那个值）</span>
        </div>
      </div>

      <!-- 步骤 2：分类（无缺失时只显示「全部匹配」） -->
      <div v-show="wizardStep === 2" class="wiz-body">
        <p class="wiz-tip">
          共 {{ precheck.cates.matched.length + precheck.cates.missing.length }} 个类目路径：{{ precheck.cates.matched.length }} 个已匹配（{{ matchedCateNames }}）<template v-if="precheck.cates.missing.length">；<b>未匹配 {{ precheck.cates.missing.length }} 个</b>，勾选即自动创建（挂到对应一级分类下，并写入来源映射下次直接命中）：</template><template v-else>，全部匹配 ✓</template>
        </p>
        <div v-if="!precheck.cates.missing.length" class="wiz-none">没有缺失分类，无需新建 ✓</div>
        <div v-for="c in cateChoices" :key="c.path" class="wiz-line">
          <el-checkbox v-model="c.create" :disabled="!c.parent_id">
            {{ c.parent_id ? '新建分类' : '无法自动创建（一级分类不存在，请先在后台建）' }}
          </el-checkbox>
          <span class="wiz-brand">{{ c.path }}</span>
          <span class="wiz-rows">{{ c.rows }} 行</span>
        </div>
      </div>

      <!-- 步骤 3：参数规格（从可编辑勾选数据渲染，全部带空值兜底防渲染崩溃） -->
      <div v-show="wizardStep === 3" class="wiz-body">
        <!-- 包装方式单独高亮：按分类模板匹配项名（包装方式/封装方式/包装单位…），与下面通用列表互斥避免重复 -->
        <div v-if="packItems.length || packValues.length" class="wiz-pack">
          <p class="wiz-pack-head">包装方式（按分类自动匹配项名，值认不出统一归「编带」，单独列出便于核对）</p>
          <div v-for="it in packItems" :key="'pi' + it.cate_id + it.title" class="wiz-line">
            <el-checkbox v-model="it.create">新建规格项（连同缺失值）</el-checkbox>
            <span class="wiz-brand">{{ it.title }}</span>
            <span class="wiz-hint">缺 {{ (it.values || []).length }} 个值：{{ (it.values || []).slice(0, 3).join('、') }}{{ (it.values || []).length > 3 ? '…' : '' }}</span>
          </div>
          <div v-for="v in packValues" :key="'pv' + v.cate_id + v.title + v.value" class="wiz-line">
            <el-checkbox v-model="v.create">补规格值</el-checkbox>
            <span class="wiz-brand">{{ v.title }}</span>
            <span class="wiz-hint">→ {{ v.value }}</span>
          </div>
        </div>
        <template v-for="g in specGroups" :key="g.cate_id">
          <p class="wiz-tip">
            分类 <b>{{ g.cate_name }}</b>：参数对匹配 <b>{{ g.matched }}/{{ g.total }}</b>
            <template v-if="!g.items.length && !g.values.length">，全部匹配 ✓</template>
          </p>
          <div v-for="it in g.items" :key="'i' + it.cate_id + it.title" class="wiz-line">
            <el-checkbox v-model="it.create">新建规格项（连同缺失值）</el-checkbox>
            <span class="wiz-brand">{{ it.title }}</span>
            <span class="wiz-hint">缺 {{ (it.values || []).length }} 个值：{{ (it.values || []).slice(0, 3).join('、') }}{{ (it.values || []).length > 3 ? '…' : '' }}</span>
          </div>
          <div v-for="v in g.values" :key="'v' + v.cate_id + v.title + v.value" class="wiz-line">
            <el-checkbox v-model="v.create">补规格值</el-checkbox>
            <span class="wiz-brand">{{ v.title }}</span>
            <span class="wiz-hint">→ {{ v.value }}</span>
          </div>
        </template>
        <p class="wiz-none" v-if="!precheck.specs.length">
          这份数据没有可用于参数预检的类目（{{ precheck.cates.missing.length }} 个类目都还没匹配到商城分类）。
          先把第 ② 步的类目建好/匹配上，导入时参数仍会写入商品参数（详情页可见），只是不进前台筛选。
        </p>
        <p class="wiz-none" v-else>不新建的项/值：参数仍写入商品参数（详情页可见），只是不进前台筛选。</p>
      </div>

      <!-- 向导按钮：当前步有缺失才出现「不新建」分支；作业进行中禁用防重复提交 -->
      <div class="wiz-actions">
        <el-button v-if="curStepHasMissing" :disabled="importing || jobRunning" @click="skipCreateAndNext">{{ wizardStep === 3 ? '不新建，开始导入' : '不新建，下一步' }}</el-button>
        <el-button type="primary" :disabled="importing || jobRunning" @click="createAndNext">{{ createBtnLabel }}</el-button>
      </div>
    </div>

    <!-- 爬虫模式：盖楼码勾选，预检给出的起止号供运营核对后再勾 -->
    <div v-if="mode === 'crawler' && !jobFinished && precheck && precheck.glm" class="glm-row">
      <el-checkbox v-model="addGlm">添加盖楼码（按行顺序递增）</el-checkbox>
      <span class="glm-hint">
        当前最大 {{ precheck.glm.current }}；本次 {{ precheck.glm.count }} 行 → {{ precheck.glm.start }} ~ {{ precheck.glm.end }}
      </span>
    </div>

    <!-- 导入进度（两种模式共用） -->
    <el-progress v-if="importing" class="imp-progress" :percentage="progressPercent" :status="progressStatus" />
    <p v-if="importing && progressMsg" class="progress-msg">{{ progressMsg }}</p>

    <!-- 爬虫模式：PDF 下载勾选（仅爬虫模式显示） -->
    <div v-if="mode === 'crawler' && !jobFinished" class="pdf-row">
      <el-checkbox v-model="downloadPdf" :disabled="importing">同时下载PDF数据手册</el-checkbox>
      <span class="res-hint">不勾 = 只导数据，PDF 以后再补（重导选「更新」即补）</span>
    </div>

    <div v-if="!jobFinished" class="source-row">
      <span class="source-label">是否为人工操作？</span>
      <el-radio-group v-model="isManual" :disabled="importing">
        <el-radio :value="true">是（Product_Source = 1）</el-radio>
        <el-radio :value="false">否</el-radio>
      </el-radio-group>
      <el-input
        v-if="isManual === false"
        v-model="customSource"
        class="source-input"
        placeholder="填写 Product_Source 的值"
        :disabled="importing"
      />
    </div>

    <div v-if="!jobFinished" class="dup-row">
      <span class="source-label">库内已有同一 {{ mode === 'crawler' ? '型号' : 'SKU' }}：</span>
      <el-radio-group v-model="dupAction" :disabled="importing">
        <el-radio value="skip">跳过</el-radio>
        <el-radio value="update">更新</el-radio>
      </el-radio-group>
      <span class="dup-hint">
        {{ mode === 'crawler'
          ? (dupAction === 'skip' ? '不改已有数据（不下载重复资源）' : '按爬虫数据覆盖：名称/价格/库存/包装/参数等，规格整组替换')
          : (dupAction === 'skip' ? '不改已有数据和资源' : '按 Excel 覆盖数据，图片换成本次上传的这批') }}
      </span>
    </div>

    <div v-if="summary" class="summary">
      <el-tag type="success" effect="dark">新增 {{ summary.inserted }}</el-tag>
      <el-tag v-if="summary.updated" type="warning" effect="dark">更新 {{ summary.updated }}</el-tag>
      <el-tag type="info">跳过 {{ summary.skipped }}</el-tag>
      <el-tag type="danger">失败 {{ summary.failed }}</el-tag>
      <span class="summary-total">共 {{ summary.total }} 行</span>
      <!-- 导入完给出直达链接：优先跳到新增的第一件商品，没有新增就跳更新/跳过的那件 -->
      <el-link v-if="firstGoodsId" type="primary" :underline="false" :href="goodsUrl(firstGoodsId)" target="_blank" class="summary-total">查看商品 →</el-link>
    </div>

    <!-- 爬虫模式：后台作业 + 资源下载进度（分项进度条 + 最近完成列表） -->
    <div v-if="mode === 'crawler' && batchId" class="batch-panel">
      <div class="batch-row">
        <span class="res-label">后台进度（批次 {{ batchId }}）：</span>
        <!-- 状态文案由 jobOutcome 统一判断：行/资源有失败时不会再显示「完成」 -->
        <el-tag :type="jobOutcome.type" effect="plain">{{ jobOutcome.text }}</el-tag>
        <template v-if="batchProgress && (batchProgress.inserted || batchProgress.failed)">
          <el-tag type="success" effect="plain">已入库 {{ batchProgress.inserted }}</el-tag>
          <el-tag v-if="batchProgress.failed" type="danger" effect="plain">失败 {{ batchProgress.failed }}</el-tag>
        </template>
        <el-button link type="primary" @click="pollProgress(true)">刷新进度</el-button>
        <el-button v-if="batchProgress && Number(batchProgress.pending) > 0 && !batchProgress.stopped && !stopRequested" link type="danger" :loading="stopping" @click="stopDownloads">停止下载</el-button>
        <el-tag v-if="batchProgress && (batchProgress.stopped || stopRequested)" type="info" effect="plain">{{ batchProgress.stopped ? '已停止下载' : '正在停止…' }}</el-tag>
      </div>
      <div v-if="batchProgress && batchProgress.total" class="res-progress">
        <div v-if="batchProgress.total_img" class="res-line">
          <span class="res-lab">图片下载</span>
          <el-progress class="res-bar" :percentage="pctOf(batchProgress.ok_img, batchProgress.total_img)" :stroke-width="8" :show-text="false" />
          <span class="res-num">{{ batchProgress.ok_img }}/{{ batchProgress.total_img }} 张<template v-if="batchProgress.fail_img">（失败 {{ batchProgress.fail_img }}）</template></span>
        </div>
        <div v-if="batchProgress.total_pdf" class="res-line">
          <span class="res-lab">PDF 下载</span>
          <el-progress class="res-bar" :percentage="pctOf(batchProgress.ok_pdf, batchProgress.total_pdf)" :stroke-width="8" :show-text="false" />
          <span class="res-num">{{ batchProgress.ok_pdf }}/{{ batchProgress.total_pdf }} 个<template v-if="batchProgress.fail_pdf">（失败 {{ batchProgress.fail_pdf }}）</template></span>
        </div>
        <div v-if="batchProgress.cancelled" class="res-recent">已取消 {{ batchProgress.cancelled }} 个资源下载（半截文件已清理）</div>
        <div v-if="recentText" class="res-recent">最近完成：{{ recentText }}</div>
      </div>
    </div>

    <div v-if="log.length" class="log-wrap">
      <div class="log-head">
        <span>导入日志</span>
        <el-button link type="primary" @click="copyLog">复制日志</el-button>
      </div>
      <div ref="logBox" class="log-box">
        <div v-for="(l, i) in log" :key="i" class="log-line" :class="'is-' + l.status">
          <!-- 序号 -->
          <span class="log-row">{{ l.row }}</span>
          <!-- 「查看」紧跟序号：一眼就能点到对应商品，不用横向滚到最右边 -->
          <el-link v-if="l.goods_id" class="log-link" type="primary" :underline="false" :href="goodsUrl(l.goods_id)" target="_blank">查看</el-link>
          <span class="log-sku">{{ l.sku || '-' }}</span>
          <span class="log-name">{{ l.name }}</span>
          <span class="log-msg">{{ l.msg }}</span>
        </div>
      </div>
    </div>
    </div><!-- /.import-drop -->

    <template #footer>
      <!-- 底部改为三段布局：重新导入固定在最左，关闭/开始导入靠右 -->
      <div class="dlg-foot">
        <!-- 导过一次后，右侧不再保留「已导入」这种占位按钮，只留关闭；要重导点左边这个 -->
        <el-button v-if="importLocked && mode === 'standard'" link type="primary" class="foot-left" @click="allowReimport">重新导入</el-button>
        <!-- 把右侧按钮推到一起 -->
        <div class="foot-right">
          <el-button :disabled="importing" @click="closeOrMinimize">关 闭</el-button>
          <!-- 导过之后彻底隐藏主按钮（只保留关闭），避免误以为还能再点一次 -->
          <!-- 爬虫模式进入向导后也隐藏：入口只保留向导第③步的两个按钮，避免双入口混淆 -->
          <el-button
            v-if="!importLocked && !(mode === 'crawler' && wizardStep >= 1)"
            type="primary"
            :loading="importing || precheckLoading"
            :disabled="!excelFile || jobRunning"
            @click="mainAction"
          >
            {{ mainActionLabel }}
          </el-button>
        </div>
      </div>
    </template>
  </el-dialog>

  <!-- 最小化后的悬浮进度卡：固定右下角，不挡任何操作；点击展开回到弹窗 -->
  <teleport to="body">
    <div v-if="minimized" class="mini-widget" @click="expand">
      <div class="mini-head">
        <!-- 标题统一叫「批量导入」，状态后缀跟作业阶段走，完成后不再写「进行中」 -->
        <span class="mini-title">批量导入·{{ miniTitle }}</span>
        <span class="mini-batch">{{ batchId }}</span>
      </div>
      <div class="mini-stage">
        <!-- 与弹窗内一致：用 jobOutcome 判断，失败/部分失败不会显示「完成」 -->
        <el-tag size="small" :type="jobOutcome.type" effect="plain">
          {{ jobOutcome.text }}
        </el-tag>
        <el-tag v-if="batchProgress && (batchProgress.inserted || batchProgress.failed)" size="small" :type="batchProgress.failed ? 'warning' : 'success'" effect="plain">
          已入库 {{ batchProgress.inserted }}<template v-if="batchProgress.failed">·失败 {{ batchProgress.failed }}</template>
        </el-tag>
      </div>
      <div v-if="batchProgress && batchProgress.total && !jobFinished" class="mini-bars">
        <div v-if="batchProgress.total_img" class="mini-line">
          <span class="mini-lab">图片</span>
          <el-progress class="mini-bar" :percentage="pctOf(batchProgress.ok_img, batchProgress.total_img)" :stroke-width="6" :show-text="false" />
          <span class="mini-num">{{ batchProgress.ok_img }}/{{ batchProgress.total_img }}</span>
        </div>
        <div v-if="batchProgress.total_pdf" class="mini-line">
          <span class="mini-lab">PDF</span>
          <el-progress class="mini-bar" :percentage="pctOf(batchProgress.ok_pdf, batchProgress.total_pdf)" :stroke-width="6" :show-text="false" />
          <span class="mini-num">{{ batchProgress.ok_pdf }}/{{ batchProgress.total_pdf }}</span>
        </div>
      </div>
      <div class="mini-foot">点击展开详情</div>
    </div>
  </teleport>
</template>

<script setup>
import { ref, computed, nextTick, onBeforeUnmount } from 'vue'
import { ElMessage } from 'element-plus'
import { FolderOpened, Download, Document, Loading, Minus } from '@element-plus/icons-vue'
import request from '@/utils/request'
// withRetry：上传失败（网络抖动/5xx）自动重试，避免整批白传
import { withRetry } from '@/utils/retry'

const emit = defineEmits(['success', 'closed'])

const visible = defineModel({ type: Boolean, default: false })

// 数据来源：standard=标准模板（原逻辑） / crawler=爬虫数据（预检+自动下载资源）
const mode = ref('standard')
const importing = ref(false)
const downloading = ref(false)
const excelFile = ref(null)
const excelName = ref('')
const fileSize = ref(0)

const isManual = ref(true)
const customSource = ref('')
// 库内已有同一 SKU 时：skip=跳过（数据不动）/ update=更新（数据覆盖）；默认跳过
const dupAction = ref('skip')
// 命名规则默认收起（标准模式）；字段对应表默认收起（爬虫模式）
const showRules = ref(false)
const showFields = ref(false)

// 爬虫模式：PDF 是否一并下载（默认勾选）
const downloadPdf = ref(true)
// addGlm：是否按行顺序给本次导入商品递增写入盖楼码
const addGlm = ref(false)
// stopping：停止下载按钮的提交中状态，防连点
const stopping = ref(false)
// stopRequested：前端已提交停止请求，等 worker 落定期间也隐藏按钮
const stopRequested = ref(false)

// ---- 标准模式专用状态（原逻辑不动） ----
const resourceFiles = ref([])
const resourceSize = ref(0)
const flatIgnored = ref(0)
const uploadStats = ref(null)
// folderInput：隐藏的 <input webkitdirectory>，点「选择文件夹」时由它唤起系统选目录对话框
const folderInput = ref(null)
let uploadedItems = []

// ---- 爬虫模式状态 ----
const precheckLoading = ref(false)
const precheckError = ref('')
const precheck = ref(null)      // 后端预检结果
const wizardStep = ref(0)       // 0=未开始 1=商户 2=分类 3=参数规格
const sellerChoices = ref([])   // [{brand, abbr, code, rows, create}]
// 新建商户的数据来源（sp_seller.product_source，独立于商品来源；默认跟随商品来源）
const sellerProductSource = ref('')
const cateChoices = ref([])     // [{path, leaf, parent_name, parent_id, rows, create}]
const specChoices = ref({ items: [], values: [] })  // {items:[{cate_id,cate_name,title,values,create}], values:[{cate_id,cate_name,title,value,create}]}
const batchId = ref('')
const batchProgress = ref(null)
let pollTimer = null
// 后台导入作业状态：queued→running→done/failed；提交请求只建作业立即返回，
// 实际导入由服务器 cron worker 消化（php-fpm request_terminate_timeout ~102s 杀长请求，同步跑不可行）
const jobStage = ref('')      // '' | queued | running | done | failed
const jobDetail = ref('')
const jobError = ref('')
const jobDoneHandled = ref(false)
const resFailTipShown = ref(false)   // 资源失败补齐提示只弹一次
// 最小化状态：弹窗收成右下角悬浮卡，后台作业/轮询继续，不挡其他操作
const minimized = ref(false)

/**
 * minimize：收起弹窗为悬浮卡。
 * ⚠ 不走 visible=false 的 reset：@closed 里按 minimized 分流，状态与轮询全部保留
 */
function minimize() {
  minimized.value = true
  visible.value = false
}

/** expand：从悬浮卡展开回弹窗 */
function expand() {
  minimized.value = false
  visible.value = true
}

/**
 * closeOrMinimize：点「关闭」时——后台还有活（作业未完/资源在下载）就转最小化，
 * 真正空闲才彻底关闭（关闭=销毁状态）
 */
function closeOrMinimize() {
  // 后台有活 = 作业在排队/执行中，或资源还有未下载完的 → 转最小化（不销毁状态）
  const busy = jobRunning.value || (batchId.value !== '' && (batchProgress.value?.pending ?? 0) > 0)
  if (mode.value === 'crawler' && batchId.value && busy) {
    ElMessage.info('导入转后台继续执行，右下角悬浮卡可随时查看进度')
    minimize()
    return
  }
  visible.value = false
}

/** 弹窗关闭回调：最小化不销毁状态（悬浮卡还在用），真关闭才 reset */
function onDialogClosed() {
  if (minimized.value) {
    return
  }
  reset()
}
// 作业排队/执行中：主按钮禁用，防止重复提交
const jobRunning = computed(() => jobStage.value === 'queued' || jobStage.value === 'running')

// jobFinished：后台作业是否已经进入终态（完成/失败/取消）
const jobFinished = computed(() => {
  // 只有这三个状态算结束；排队和执行中保持 false，向导与选项照常显示
  return ['done', 'failed', 'cancelled'].includes(jobStage.value)
})
// miniTitle：悬浮卡标题的状态后缀，不能再固定写「后台进行中」
const miniTitle = computed(() => {
  // 排队中给运营看「排队中」
  if (jobStage.value === 'queued') return '排队中'
  // 执行中给运营看「进行中」
  if (jobStage.value === 'running') return '进行中'
  // 失败直接标失败，避免和成功标签混在一起
  if (jobStage.value === 'failed') return '失败'
  // 完成后标「已完成」，资源若还在下载由 jobOutcome 另行提示
  if (jobStage.value === 'done') return '已完成'
  // 其它未知状态兜底为「进行中」
  return '进行中'
})

// jobOutcome：把「作业阶段 + 行导入结果 + 资源下载结果」合成一句准确的结论
// 目的：不能只要 worker 跑完就显示「数据导入完成」——行全部失败、或图片/PDF 大量下载失败时
// 都要如实提示，避免运营以为数据已经好了
const jobOutcome = computed(() => {
  // 先取当前阶段，空串表示还没拿到进度
  const stage = jobStage.value
  // 排队中：还没开始
  if (stage === 'queued') return { type: 'warning', text: '排队中' }
  // 执行中：优先显示后端给的细分文案（如「正在写入第 320/18110 行」）
  if (stage === 'running') return { type: 'warning', text: jobDetail.value || '导入中' }
  // 失败 / 取消：直接透传原因
  if (stage === 'failed') return { type: 'danger', text: '导入失败：' + (jobError.value || '未知错误') }
  if (stage === 'cancelled') return { type: 'info', text: '已取消' }
  // 还没拿到 done 就保持中性提示，绝不提前说「完成」
  if (stage !== 'done') return { type: 'info', text: '等待后台开始…' }

  // —— 以下是 stage === 'done'：worker 跑完了，但要看结果才知道算不算成功 ——
  // 行级统计：新增 + 更新 = 真正入库的行数
  const rowOk = Number(batchProgress.value?.summary?.inserted || 0) + Number(batchProgress.value?.summary?.updated || 0)
  // 行级失败数
  const rowFail = Number(batchProgress.value?.summary?.failed || 0)
  // 资源（图片/PDF）失败数
  const resFail = Number(batchProgress.value?.done_fail || 0)
  // 资源还没下完的数量（>0 说明资源队列仍在跑）
  const resPending = Number(batchProgress.value?.pending || 0)

  // 一行都没入库但存在失败行 → 这是失败，不是完成
  if (rowOk === 0 && rowFail > 0) return { type: 'danger', text: `导入失败：${rowFail} 行全部未入库` }
  // 有部分行失败 → 部分成功
  if (rowFail > 0) return { type: 'warning', text: `部分成功：入库 ${rowOk} 行，失败 ${rowFail} 行` }
  // 手动停止优先显示：明确是人为中断，不是资源失败
  if (batchProgress.value?.stopped || stopRequested.value) {
    // 请求已发出但 worker 还没落定 → 先说正在停止，不提前报完成
    if (!batchProgress.value?.stopped) return { type: 'info', text: '已提交停止请求，正在中断剩余下载…' }
    // 已取消数量由 worker 写入 progress，前端只做展示
    const cancelled = Number(batchProgress.value?.cancelled || 0)
    return { type: 'info', text: `数据已入库，资源下载已停止（${cancelled} 个未下载）` }
  }
  // 资源还在下载 → 不要说全部完成
  if (resPending > 0) return { type: 'warning', text: `数据已入库，资源还剩 ${resPending} 个在下载` }
  // 资源有失败 → 如实提示
  if (resFail > 0) return { type: 'warning', text: `数据已入库，${resFail} 个资源下载失败` }
  // 行和资源都无失败才算真正完成
  return { type: 'success', text: '数据导入完成' }
})

const progressPercent = ref(0)
const progressMsg = ref('')
const progressStatus = ref('')

const log = ref([])
const summary = ref(null)
// importedOnce：本次所选文件夹已经导入过；用来锁住「开始导入」按钮，防止运营连点重复提交
const importedOnce = ref(false)
// importLocked：标准模式导过一次、或爬虫作业已经跑完 → 主按钮锁死；重新选文件/文件夹才会解锁
const importLocked = computed(() => importedOnce.value || jobStage.value === 'done')

// goodsUrl：拼前台商品详情地址（后台与前台同域，用 location.origin 让测试站也能用）
function goodsUrl(id) {
  // 前台路由是 /goods/:id（对应 frontend/web/pages/goods/[id].vue）
  return `${location.origin}/goods/${id}`
}
// allowReimport：运营明确要拿同一份文件夹再导一遍时，解除「已导入」锁
function allowReimport() {
  // 只解前端锁，图标/汇总保留，方便对照
  importedOnce.value = false
}
// firstGoodsId：日志里第一个带 id 的商品（优先新增行），给汇总区的「查看商品」按钮用
const firstGoodsId = computed(() => {
  // 先找新增成功的行
  const inserted = log.value.find((l) => l.status === 'inserted' && l.goods_id)
  // 没有新增就退回任意带 id 的行（更新/跳过）
  const any = inserted || log.value.find((l) => l.goods_id)
  // 都没有就返回 0，按钮不渲染
  return any ? any.goods_id : 0
})
const logBox = ref()
const crawlerFileInput = ref()

// 一次请求最多带多少个资源文件 / 总体积——标准模式用
// UPLOAD_BATCH：单批文件个数上限；服务端 max_file_uploads=20，取 10 留余量
const UPLOAD_BATCH = 10
// UPLOAD_BATCH_BYTES：单批体积上限 8MB——体积小一点，弱上行也能在
// php-fpm 的 request_terminate_timeout 内传完，避免整批超时白传
const UPLOAD_BATCH_BYTES = 8 * 1024 * 1024
// UPLOAD_CONCURRENCY：同时上传几批；2~3 批能盖住单请求的往返+服务端处理耗时，
// 再多只会抢同一条上行带宽，反而互相拖慢
const UPLOAD_CONCURRENCY = 3
// 资源文件（按名识别）允许的扩展名——标准模式用
// 资源文件（按名识别）允许的扩展名——zip 表示「料号.zip」整包，服务端会解压归档
const RESOURCE_EXT = /\.(jpe?g|png|gif|webp|bmp|pdf|dwg|dxf|igs|iges|stp|step|zip)$/i
// GZIP_EXT：文本型工程图后缀——浏览器端先用 gzip 压一遍（实测 .igs 能小 5 倍左右），
// 服务端收到 .gz 再解开。jpg/pdf 本身已压缩，压了几乎不变，不在此列。
const GZIP_EXT = /\.(igs|iges|step|stp|dxf|stl|obj|3mf)$/i
// GZIP_MIN_SIZE：小于这个体积不值得压（压缩头开销 + 浏览器算力），直接原样上传
const GZIP_MIN_SIZE = 256 * 1024

// 底部主按钮文案：标准模式「开始导入」；爬虫模式先预检后导入
const mainActionLabel = computed(() => {
  if (jobRunning.value) return '后台导入中…'
  if (importing.value) return '导入中…'
  if (mode.value === 'crawler' && wizardStep.value === 0) return '开始预检'
  return '开始导入'
})

// 已匹配分类名汇总（预检步骤 2 顶部提示用，最多列 3 个）
const matchedCateNames = computed(() => {
  const list = (precheck.value?.cates?.matched || []).map((c) => `${c.cate_name}(${c.cate_id})`)
  return list.length ? list.slice(0, 3).join('、') + (list.length > 3 ? ' 等' : '') : '无'
})

// 当前向导步骤有没有「可新建的缺失项」：决定是否显示「不新建」按钮与新建文案
const curStepHasMissing = computed(() => {
  if (!precheck.value) return false
  if (wizardStep.value === 1) return (precheck.value.brands?.missing || []).length > 0
  if (wizardStep.value === 2) return (precheck.value.cates?.missing || []).length > 0
  return specChoices.value.items.length > 0 || specChoices.value.values.length > 0
})

// 主按钮文案：全部匹配时去掉「新建勾选项」字样，避免「都匹配了还能新建」的误会
const createBtnLabel = computed(() => {
  const last = wizardStep.value >= 3
  if (!curStepHasMissing.value) return last ? '开始导入' : '下一步'
  return last ? '新建勾选项，开始导入' : '新建勾选项，下一步'
})

// 规格预检分组（步骤 3 展示用）：从可编辑勾选数据(specChoices)组装，勾选状态与展示同源，
// 避免模板里直接访问后端字段导致 undefined 崩溃（页面变灰问题的根因）
const specGroups = computed(() => {
  const groups = []
  const byId = {}
  for (const g of (precheck.value?.specs || [])) {
    const gr = { cate_id: g.cate_id, cate_name: g.cate_name, matched: g.matched, total: g.total, items: [], values: [] }
    byId[g.cate_id] = gr
    groups.push(gr)
  }
  for (const it of specChoices.value.items) {
    if (byId[it.cate_id] && !isPackTitle(it.title)) byId[it.cate_id].items.push(it)
  }
  for (const v of specChoices.value.values) {
    if (byId[v.cate_id] && !isPackTitle(v.title)) byId[v.cate_id].values.push(v)
  }
  return groups
})

// 是否包装类规格项标题（包装方式/封装方式/包装单位/包装/方式 等；不含 bzs 的「包装规格/包装数」）
function isPackTitle(t) {
  return /包装|封装|pack/i.test(t || '')
}
// 预检里把包装方式类条目单独抽出来高亮（与 specGroups 互斥，避免重复）
const packItems = computed(() => specChoices.value.items.filter((i) => isPackTitle(i.title)))
const packValues = computed(() => specChoices.value.values.filter((v) => isPackTitle(v.title)))

function open() {
  visible.value = true
}

function reset() {
  mode.value = 'standard'
  excelFile.value = null
  excelName.value = ''
  fileSize.value = 0
  resourceFiles.value = []
  resourceSize.value = 0
  uploadStats.value = null
  flatIgnored.value = 0
  uploadedItems = []
  progressPercent.value = 0
  progressMsg.value = ''
  progressStatus.value = ''
  isManual.value = true
  customSource.value = ''
  dupAction.value = 'skip'
  showRules.value = false
  showFields.value = false
  downloadPdf.value = true
  // 盖楼码勾选跟随整体重置，避免换模式后残留
  addGlm.value = false
  // 停止下载状态跟随整体重置
  stopping.value = false
  stopRequested.value = false
  precheckLoading.value = false
  precheckError.value = ''
  precheck.value = null
  wizardStep.value = 0
  sellerChoices.value = []
  sellerProductSource.value = ''
  cateChoices.value = []
  specChoices.value = { items: [], values: [] }
  batchId.value = ''
  batchProgress.value = null
  jobStage.value = ''
  jobDetail.value = ''
  jobError.value = ''
  jobDoneHandled.value = false
  resFailTipShown.value = false
  minimized.value = false
  stopPolling()
  log.value = []
  summary.value = null
  importing.value = false
  if (crawlerFileInput.value) crawlerFileInput.value.value = ''
}

function humanSize(n) {
  if (!n) return ''
  if (n < 1024) return n + ' B'
  if (n < 1024 * 1024) return (n / 1024).toFixed(1) + ' KB'
  return (n / 1024 / 1024).toFixed(2) + ' MB'
}

/** 下载模板：跟随数据来源——标准模板 / 爬虫数据模板 */
async function downloadTemplate() {
  downloading.value = true
  const url = mode.value === 'standard' ? '/admin/goods/importTemplate' : '/admin/goods/crawlerTemplate'
  const saveName = mode.value === 'standard' ? '商品信息模板.xlsx' : '爬虫数据模板.xlsx'
  try {
    const resp = await request.get(url, { responseType: 'blob' })
    if (resp && resp.type && resp.type.indexOf('application/json') !== -1) {
      const text = await resp.text()
      throw new Error('下载模板失败：' + text)
    }
    const url2 = URL.createObjectURL(resp)
    const a = document.createElement('a')
    a.href = url2
    a.download = saveName
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    // 延迟释放 blob 地址：点完立刻 revoke 会让部分浏览器（Edge）在下载排队阶段取消，
    // 表现就是「无法下载 / 没有权限」；60 秒后回收足够安全
    setTimeout(() => URL.revokeObjectURL(url2), 60000)
  } catch (e) {
    ElMessage.error(e?.message || '下载模板失败')
  } finally {
    downloading.value = false
  }
}

/**
 * onFolderPicked：用 <input webkitdirectory> 选整个文件夹后解析出 Excel 与资源文件。
 * 为什么不用 showDirectoryPicker：那个 API 每次都要弹「是否允许此网站查看和复制文件」，
 * 无法默认允许；webkitdirectory 只走系统选目录对话框，不会再弹权限框。
 */
// applyPickedFiles：选文件夹 / 拖文件夹共用的一套解析逻辑
// items = [{ file, rel }]，rel 是相对所选根目录的路径（如 HYC45D-100/a.jpg）
async function applyPickedFiles(items) {
  // 过滤 Office 锁文件（~$xxx.xlsx）与隐藏文件，避免被当成真 Excel
  const files = items.filter((it) => !/^~\$/.test(it.file.name) && !it.file.name.startsWith('.'))
  // 一个可用文件都没有就结束
  if (!files.length) return

  // 找 Excel：优先名字带「商品信息」的，否则取第一个 .xlsx/.xls
  let hit = files.find((it) => /\.xlsx?$/i.test(it.file.name) && /商品信息/.test(it.file.name))
  // 没找到就退而求其次，取任意一个 Excel
  if (!hit) hit = files.find((it) => /\.xlsx?$/i.test(it.file.name))
  // 整个文件夹都没有 Excel 就没法导，提示后退出
  if (!hit) {
    ElMessage.error('所选文件夹里没有 Excel 文件（.xlsx/.xls）')
    return
  }
  // 记下 Excel 文件对象，导入时要用
  const excel = hit.file
  // 写进响应式状态，界面上显示「已选择：xxx.xlsx」
  excelFile.value = excel
  excelName.value = excel.name
  fileSize.value = excel.size
  // 换了新的文件夹 → 解锁「开始导入」（上一批已经导完的状态不再适用）
  importedOnce.value = false
  // 换了新文件夹，清掉上一次的日志与汇总
  log.value = []
  summary.value = null

  // 资源文件：必须在「料号子文件夹」里；平铺在根目录的图片跳过并计数
  flatIgnored.value = 0
  // 收集待上传的资源（含相对路径，后端据此判断归属）
  const list = []
  for (const it of files) {
    // Excel 本身不算资源
    if (it.file === excel) continue
    // 扩展名不在资源白名单里的忽略（如 Excel 的缩略图）
    if (!RESOURCE_EXT.test(it.file.name)) continue
    // zip 可以平铺在根目录：包名本身就是料号（如 HYC45D-05FPCXX-100.zip）
    const isZip = /\.zip$/i.test(it.file.name)
    // rel 里没有 / 说明平铺在根目录：普通图片不导入，zip 例外
    if (it.rel === '' || it.rel.indexOf('/') < 0) {
      // 非 zip 的平铺文件按原规则忽略并计数
      if (!isZip) {
        flatIgnored.value++
        continue
      }
      // zip 用文件名当 path，后端据此取料号
      list.push({ file: it.file, path: it.file.name })
      continue
    }
    // 合格：收进资源列表
    list.push({ file: it.file, path: it.rel })
  }
  resourceFiles.value = list
  resourceSize.value = list.reduce((s, it) => s + (it.file.size || 0), 0)
  if (flatIgnored.value) {
    ElMessage.warning(
      `有 ${flatIgnored.value} 个图片平铺在文件夹里，不会导入：请新建一个以商品料号命名的子文件夹，把它们放进去`
    )
  }
  // 爬虫模式只吃 Excel：重置上次作业状态并立刻预检
  if (mode.value === 'crawler') {
    precheck.value = null
    wizardStep.value = 0
    batchId.value = ''
    batchProgress.value = null
    jobStage.value = ''
    jobDetail.value = ''
    jobError.value = ''
    jobDoneHandled.value = false
    stopPolling()
    await runPrecheck()
  }
}

function onFolderPicked(e) {
  // 本次选中的全部文件（含各级子目录，相对路径在 webkitRelativePath 里）
  const files = Array.from(e.target.files || [])
  // 清空 input.value，否则再次选同一个文件夹不会触发 change
  e.target.value = ''
  // relOf：去掉第一段（用户选中的根文件夹名），剩下的才是「料号文件夹/文件名」
  const relOf = (f) => {
    // webkitRelativePath 形如 批量上传/HYC45D-100/a.jpg
    const p = String(f.webkitRelativePath || f.name)
    // 找第一个 / 的位置
    const i = p.indexOf('/')
    // 没有 / 说明是根目录下的文件，相对路径为空
    return i < 0 ? '' : p.slice(i + 1)
  }
  // 统一成 { file, rel } 后交给公共逻辑
  applyPickedFiles(files.map((f) => ({ file: f, rel: relOf(f) })))
}

// dragging：是否正有文件悬停在弹窗上（控制那层「松开导入」遮罩）
const dragging = ref(false)

// onDragOver：拖到弹窗范围内时亮起遮罩；preventDefault 由模板上的修饰符负责
function onDragOver() {
  // 导入中不接新数据，避免打乱正在进行的任务
  if (importing.value) return
  // 显示遮罩，告诉用户松手就会读取
  dragging.value = true
}

// onDragLeave：从子元素移出会触发，只有真正离开整个拖拽区才收起遮罩
function onDragLeave(e) {
  // relatedTarget 还在拖拽区里就不收起
  if (e.currentTarget && e.relatedTarget && e.currentTarget.contains(e.relatedTarget)) return
  // 真正离开
  dragging.value = false
}

// readEntry：递归读取拖进来的目录项，把文件连同相对路径收集成 { file, rel }
// stripSelf：true 表示这是用户拖进来的最外层目录——它的名字不能进 rel，
//   否则 rel 会变成「批量上传/HYC45D-100/a.jpg」，后端把「批量上传」当成 SKU，
//   资源全落到 product/批量上传/ 下，导入时对不上任何商品还会被清理掉
async function readEntry(entry, prefix, stripSelf = false) {
  // 空项直接忽略
  if (!entry) return []
  // 文件：取出 File 对象，相对路径 = 上级目录 + 文件名
  if (entry.isFile) {
    try {
      // entry.file 是回调式 API，包成 Promise 好 await
      const file = await new Promise((resolve, reject) => entry.file(resolve, reject))
      return [{ file, rel: prefix + entry.name }]
    } catch (err) {
      // 个别文件读不到（被占用/权限）就跳过，不影响其它文件
      return []
    }
  }
  // 目录：用 reader 分批读出子项，逐层递归
  if (entry.isDirectory) {
    // 最外层目录不并入路径；子目录才保留名字
    const childPrefix = stripSelf ? prefix : prefix + entry.name + '/'
    // 目录读取器
    const reader = entry.createReader()
    // 结果收集
    const out = []
    // readEntries 一次只返回一批，必须循环到返回空数组为止
    while (true) {
      // 读一批子项
      const batch = await new Promise((resolve, reject) => reader.readEntries(resolve, reject))
      // 空了说明目录读完
      if (!batch.length) break
      // 逐个子项递归（子目录名会进路径，文件所在层才是「料号目录」）
      for (const child of batch) {
        out.push(...await readEntry(child, childPrefix, false))
      }
    }
    return out
  }
  // 既不是文件也不是目录（如压缩包内部）忽略
  return []
}

// onDropFiles：松开鼠标后把拖进来的文件夹/文件解析成统一的列表
async function onDropFiles(e) {
  // 先收起遮罩
  dragging.value = false
  // 导入进行中不允许再灌新文件
  if (importing.value) return
  // 取拖拽数据
  const dt = e.dataTransfer
  if (!dt) return
  // 最终的文件列表
  const items = []
  // 目录项（Chromium 系才有 webkitGetAsEntry）
  const entries = []
  for (const it of Array.from(dt.items || [])) {
    // 只处理文件类条目（字符串/图片拖拽跳过）
    if (it.kind !== 'file') continue
    // 拿到 entry 才能知道目录层级
    const entry = it.webkitGetAsEntry ? it.webkitGetAsEntry() : null
    // 有 entry 就收集
    if (entry) entries.push(entry)
  }
  if (entries.length) {
    // 有目录项：逐个递归读取；第三参 true = 最外层目录名不并入相对路径
    for (const entry of entries) {
      items.push(...await readEntry(entry, '', true))
    }
  } else {
    // 老浏览器兜底：只能拿到平铺文件，没有目录信息（会被当成平铺忽略）
    for (const f of Array.from(dt.files || [])) items.push({ file: f, rel: f.name })
  }
  // 什么都没读到就提示
  if (!items.length) {
    ElMessage.warning('没有识别到文件，请把整个文件夹拖进来')
    return
  }
  // 交给公共逻辑解析 Excel + 资源
  await applyPickedFiles(items)
}

/** 爬虫模式选文件：单个 .xlsx，选完自动预检 */
async function onCrawlerFilePicked(e) {
  const file = e.target.files && e.target.files[0]
  if (!file) return
  excelFile.value = file
  excelName.value = file.name
  fileSize.value = file.size
  // 重新选了文件 → 解锁主按钮
  importedOnce.value = false
  log.value = []
  summary.value = null
  precheck.value = null
  wizardStep.value = 0
  // 换文件后盖楼码勾选复位，需运营重新确认新文件的起止号
  addGlm.value = false
  // 换文件后停止下载状态复位
  stopping.value = false
  stopRequested.value = false
  batchId.value = ''
  batchProgress.value = null
  jobStage.value = ''
  jobDetail.value = ''
  jobError.value = ''
  jobDoneHandled.value = false
  stopPolling()
  await runPrecheck()
}

/** 预检：只读解析 + 与商城比对，返回三张缺失清单并初始化向导选项 */
async function runPrecheck() {
  if (!excelFile.value) {
    ElMessage.warning('请先选择 Excel 文件')
    return
  }
  precheckLoading.value = true
  precheckError.value = ''
  try {
    const fd = new FormData()
    fd.append('file', excelFile.value)
    // 预检只读、不动数据；大文件解析可能超过默认 30s，放宽到 10 分钟
    const res = await request.post('/admin/goods/crawlerPrecheck', fd, { timeout: 10 * 60 * 1000 })
    precheck.value = res
    // 初始化向导选项：默认全部勾选自动创建（运营可取消）
    sellerChoices.value = (res.brands?.missing || []).map((m) => ({ ...m, create: true }))
    cateChoices.value = (res.cates?.missing || []).map((m) => ({ ...m, create: !!m.parent_id }))
    const items = []
    const values = []
    for (const g of res.specs || []) {
      for (const it of g.missing_items || []) {
        items.push({ cate_id: g.cate_id, cate_name: g.cate_name, title: it.title, values: it.values, create: true })
      }
      for (const v of g.missing_values || []) {
        for (const val of v.values) {
          values.push({ cate_id: g.cate_id, cate_name: g.cate_name, title: v.title, value: val, create: true })
        }
      }
    }
    specChoices.value = { items, values }
    wizardStep.value = 1
  } catch (e) {
    precheckError.value = e?.message || '预检失败'
  } finally {
    precheckLoading.value = false
  }
}

/** 向导「不新建，下一步」：当前步全部取消勾选再前进 */
function skipCreateAndNext() {
  if (wizardStep.value === 1) {
    sellerChoices.value.forEach((s) => { s.create = false })
  } else if (wizardStep.value === 2) {
    cateChoices.value.forEach((c) => { c.create = false })
  } else if (wizardStep.value === 3) {
    specChoices.value.items.forEach((i) => { i.create = false })
    specChoices.value.values.forEach((v) => { v.create = false })
    doCrawlerImport()
    return
  }
  wizardStep.value++
}

/** 向导「新建勾选项，下一步」：保留勾选直接前进 */
function createAndNext() {
  if (wizardStep.value >= 3) {
    doCrawlerImport()
    return
  }
  wizardStep.value++
}

// gzipFile：用浏览器原生 CompressionStream 把一个文件压成 gzip，返回带 .gz 后缀的新 File
// 目的：.igs/.step 这类文本工程图压缩率约 5 倍，上传时间按体积线性缩短
async function gzipFile(file) {
  // 建立 gzip 压缩流
  const cs = new CompressionStream('gzip')
  // 文件流先穿过压缩流，再拼成 Blob（全程流式，不用把 37MB 整体读进字符串）
  const blob = await new Response(file.stream().pipeThrough(cs)).blob()
  // 名字加 .gz，服务端据此判断「收到的是压缩包，需要解开」
  return new File([blob], file.name + '.gz', { type: 'application/gzip' })
}

/**
 * 先上传资源文件（标准模式专用，分批），返回失败清单
 */
async function uploadResources() {
  // 取当前选中的资源文件列表（每个元素含 file 与相对路径 path）
  const list = resourceFiles.value
  // 没有资源文件就不用传，直接返回空失败清单
  if (!list.length) return []
  // 失败清单：每项是一句可读的错误，最后进导入日志
  const failures = []
  // 已处理的文件数，用来算进度
  let done = 0
  // 成功落盘的文件数（后端 stored_count 累加）
  let stored = 0
  // 清掉上一次的上传状态
  progressStatus.value = ''

  // 先问服务器：哪些文件已经存在（同名且大小一致）→ 这些直接跳过，不再把几十 MB 重传一遍
  const skipPaths = new Set()
  try {
    // 只发轻量清单（相对路径 + 字节数），不发文件本体
    const payload = list.map((it) => ({ path: it.path, size: it.file.size || 0 }))
    // FormData 只是为了复用后端 input('post.manifest') 的取值方式
    const fd = new FormData()
    // manifest 字段名必须与后端 importResourceCheck 一致
    fd.append('manifest', JSON.stringify(payload))
    // 预检只做 is_file/filesize，一般几秒内返回；给 2 分钟兜底
    const res = await request.post('/admin/goods/importResourceCheck', fd, { timeout: 2 * 60 * 1000 })
    // items 与 payload 同序；只有服务端确认「存在 + 有地址」才跳过
    for (const it of (res?.items || [])) {
      // 命中就记进跳过集合
      if (it?.exists && it?.url) {
        // 记录这个相对路径不用再传
        skipPaths.add(it.path)
        // 跳过不代表不存在：仍要算进「本次上传清单」，导入时才会回填这些资源
        uploadedItems.push({ sku: it.sku, name: it.name, url: it.url })
        // 计入成功数
        stored += 1
        // 计入已处理数
        done += 1
      }
    }
  } catch (e) {
    // 预检失败不影响主流程：退化成「全部重新上传」
    skipPaths.clear()
  }
  // 有跳过时先刷新一次进度，让运营看到省掉了多少
  if (done > 0) {
    // 进度条按已跳过数量推进
    progressPercent.value = Math.round((done / list.length) * 50)
    // 文案写明跳过与待传数量
    progressMsg.value = `已跳过 ${done} 个已存在的文件，正在上传其余 ${list.length - done} 个 …`
  }

  // 预处理：文本型 3D 文件先用浏览器 gzip 压一遍再传（37MB 的 .igs 通常能压到 7MB 左右）
  // 服务端收到 .gz 会自动解压成原文件名，导入逻辑完全不变
  const uploadList = []
  // 原始总字节 / 压缩后总字节：用来在界面上明确显示「压缩是否真的发生了、省了多少」
  let rawBytes = 0
  // 实际要发送的总字节
  let sendBytes = 0
  // 实际被压缩的文件个数
  let gzCount = 0
  // 逐个检查待上传文件（已被跳过的不用处理）
  for (const it of list) {
    // 服务器上已有且大小一致 → 跳过
    if (skipPaths.has(it.path)) continue
    // 取原始体积
    const size = it.file.size || 0
    // 原始体积计入对比
    rawBytes += size
    // 只有文本型工程图、体积够大、浏览器支持原生压缩时才压
    if (GZIP_EXT.test(it.file.name) && size > GZIP_MIN_SIZE && typeof CompressionStream === 'function') {
      // 让运营看到正在压缩哪一个大文件
      progressMsg.value = `正在压缩 ${it.file.name} …`
      try {
        // 用原生 CompressionStream 压成 gzip
        const gz = await gzipFile(it.file)
        // 压完反而更大（极小文件/已压缩内容）就按原样传
        if (gz.size < size) {
          // 上传名与路径都加 .gz，服务端据此判断需要解压
          uploadList.push({ file: gz, path: it.path + '.gz' })
          // 记录压缩后体积与个数
          sendBytes += gz.size
          gzCount += 1
          continue
        }
      } catch (e) {
        // 压缩失败不阻断：退回原文件上传
      }
    }
    // 不压缩的文件原样进入待传列表
    uploadList.push(it)
    // 按原始体积计入发送量
    sendBytes += size
  }
  // 有文件被压缩时明确告知体积变化（不压缩就没有这句）
  if (gzCount > 0) {
    // 省掉的百分比，向下取整避免显示 100%
    const saved = rawBytes > 0 ? Math.round((1 - sendBytes / rawBytes) * 100) : 0
    // 例：已压缩 6 个文件：130.22 MB → 24.10 MB（省 81%），正在上传…
    progressMsg.value = `已压缩 ${gzCount} 个文件：${humanSize(rawBytes)} → ${humanSize(sendBytes)}（省 ${saved}%），正在上传 …`
  }

  // 先按体积/个数把文件切成若干批，避免边传边算
  const batches = []
  // 当前正在拼的一批
  let batch = []
  // 当前批已累计的字节数
  let bytes = 0
  // 逐个文件决定放进当前批还是另起一批（用压缩后的列表）
  for (const it of uploadList) {
    // 取文件大小，取不到按 0 算（压缩后取的是 .gz 的体积）
    const size = it.file.size || 0
    // 当前批已有文件，且（数量满了 或 再加这个文件会超体积）就收尾并另起一批
    if (batch.length && (batch.length >= UPLOAD_BATCH || bytes + size > UPLOAD_BATCH_BYTES)) {
      // 把拼好的这一批收进结果
      batches.push(batch)
      // 重新开一批
      batch = []
      // 新批字节数归零
      bytes = 0
    }
    // 把当前文件放进这一批
    batch.push(it)
    // 累加这一批的体积
    bytes += size
  }
  // 循环结束后若还有没提交的批，收尾放进结果
  if (batch.length) batches.push(batch)

  // uploadOneBatch：上传一批资源；自己吞掉异常返回 { ok, fails }，方便并发时各自汇总
  const uploadOneBatch = async (items) => {
    // 组表单
    const fd = new FormData()
    // 多文件字段名必须是 files[]（后端 Request::file('files') 取）
    for (const it of items) fd.append('files[]', it.file, it.file.name)
    // manifest 与 files 同序，后端按它里带的子目录判断文件归属哪个 SKU
    fd.append('manifest', JSON.stringify(items.map((it) => it.path)))
    // 本批失败信息
    const fails = []
    // 本批成功数
    let ok = 0
    try {
      // 上传请求单独放宽到 10 分钟：全局 30 秒对几 MB~几十 MB 的批次太短
      // 外面套 withRetry：网络抖动自动重试 2 次（同批文件按同名覆盖，重传不会产生重复）
      const res = await withRetry(() => request.post('/admin/goods/uploadImportResource', fd, { timeout: 10 * 60 * 1000 }))
      // 后端逐个文件返回的失败原因
      const bad = Array.isArray(res?.failed) ? res.failed : []
      // 收集失败原因
      for (const f of bad) fails.push(`${f.name}：${f.msg}`)
      // 成功落盘的清单要带给后面的 Excel 导入（用于清理没入库商品的文件）
      if (Array.isArray(res?.stored)) uploadedItems.push(...res.stored)
      // 统计本批成功数
      ok += Number(res?.stored_count ?? (Array.isArray(res?.stored) ? res.stored.length : 0)) || 0
    } catch (e) {
      // 整批请求失败时，这一批每个文件都记一条失败
      for (const it of items) fails.push(`${it.path}：上传失败（${e?.message || '请求异常'}）`)
    }
    // 返回本批结果
    return { ok, fails }
  }

  // next 是下一个待领的批下标，所有 worker 共享
  let next = 0
  // worker：反复领批上传，直到没有剩余批次
  const worker = async () => {
    // 还有批没领完就继续
    while (next < batches.length) {
      // 领一批（先取下标再自增，保证每批只被一个 worker 拿到）
      const items = batches[next++]
      // 真正上传这一批
      const r = await uploadOneBatch(items)
      // 汇总失败
      failures.push(...r.fails)
      // 汇总成功数
      stored += r.ok
      // 汇总已处理文件数
      done += items.length
      // 进度条前半段（0~50%）对应资源上传
      progressPercent.value = Math.round((done / list.length) * 50)
      // 文案显示当前处理到第几个文件
      progressMsg.value = `正在上传资源 ${done}/${list.length} …`
    }
  }
  // 起 UPLOAD_CONCURRENCY 个 worker 并发跑，全部结束才算传完
  await Promise.all(Array.from({ length: Math.min(UPLOAD_CONCURRENCY, batches.length) }, worker))
  // 写回汇总状态给界面显示
  uploadStats.value = { stored, failed: failures.length }
  // 把失败清单交给调用方
  return failures
}

/** 底部主按钮：按模式分发 */
function mainAction() {
  if (mode.value === 'standard') {
    confirmImport()
  } else if (wizardStep.value === 0) {
    runPrecheck()
  } else {
    doCrawlerImport()
  }
}

/** 组装 Product_Source 参数（两种模式共用） */
function buildSourceParam() {
  if (isManual.value === true) return 1
  const source = Number(customSource.value)
  if (!customSource.value || !Number.isInteger(source)) {
    ElMessage.warning('请填写有效的 Product_Source 值')
    return null
  }
  return source
}

/** 标准模式导入（原逻辑不动） */
async function confirmImport() {
  if (!excelFile.value) {
    ElMessage.warning('请先选择文件夹')
    return
  }
  const source = buildSourceParam()
  if (source === null) return

  importing.value = true
  log.value = []
  summary.value = null
  progressPercent.value = 0
  progressMsg.value = ''
  progressStatus.value = ''
  try {
    // 1) 资源文件先落盘（后端导入时按目录里的文件回填图片/资料字段）
    const uploadFailures = await uploadResources()
    progressPercent.value = 50

    // 2) Excel
    progressMsg.value = '正在导入商品数据…'
    const fd = new FormData()
    fd.append('file', excelFile.value)
    fd.append('product_source', source)
    fd.append('uploaded', JSON.stringify(uploadedItems))
    fd.append('dup_action', dupAction.value)
    // Excel 导入是同步执行的，行数多时也会超过 30 秒，这里同样放宽到 10 分钟
    const res = await request.post('/admin/goods/importProducts', fd, { timeout: 10 * 60 * 1000 })
    log.value = Array.isArray(res?.log) ? res.log : []
    summary.value = res?.summary || null
    // 本次导入已提交成功：锁住「开始导入」按钮，避免运营以为没导成功又点一次
    importedOnce.value = true
    if (uploadFailures.length) {
      for (const f of uploadFailures.slice(0, 20)) {
        log.value.unshift({ row: '-', sku: '', name: '资源上传', status: 'failed', msg: f })
      }
      if (uploadFailures.length > 20) {
        log.value.unshift({
          row: '-', sku: '', name: '资源上传',
          status: 'failed',
          msg: `另有 ${uploadFailures.length - 20} 个资源文件上传失败，此处不再逐条列出`
        })
      }
    }
    progressPercent.value = 100
    progressStatus.value = uploadFailures.length ? 'warning' : 'success'
    progressMsg.value = uploadFailures.length
      ? `导入完成，但有 ${uploadFailures.length} 个资源文件上传失败`
      : '导入完成'

    const s = summary.value || {}
    const us = uploadStats.value
    let resTip = ''
    if (us) {
      resTip = `，资源成功 ${us.stored} / 失败 ${us.failed}`
      if (us.failed) ElMessage.warning(`有 ${us.failed} 个资源文件上传失败，详见下方日志`)
    }
    ElMessage.success(
      `导入完成：新增 ${s.inserted || 0}，更新 ${s.updated || 0}，跳过 ${s.skipped || 0}，失败 ${s.failed || 0}${resTip}`
    )
    emit('success')
    await nextTickScroll()
  } catch (e) {
    progressStatus.value = 'exception'
    progressMsg.value = e?.message || '导入失败'
  } finally {
    importing.value = false
  }
}

/** 爬虫模式导入：提交后台作业（立即返回），进度由轮询驱动 */
async function doCrawlerImport() {
  if (!excelFile.value || !precheck.value) {
    ElMessage.warning('请先选择文件并完成预检')
    return
  }
  const source = buildSourceParam()
  if (source === null) return

  importing.value = true
  log.value = []
  summary.value = null
  progressPercent.value = 10
  progressMsg.value = '正在提交后台导入作业…'
  progressStatus.value = ''
  try {
    const fd = new FormData()
    fd.append('file', excelFile.value)
    fd.append('product_source', source)
    fd.append('dup_action', dupAction.value)
    fd.append('download_pdf', downloadPdf.value ? '1' : '0')
    // 勾选后由后端在作业启动时按实际写入行顺序分配盖楼码
    fd.append('add_glm', addGlm.value ? '1' : '0')
    fd.append('sellers', JSON.stringify(sellerChoices.value.filter((s) => s.create && s.code).map((s) => ({ brand: s.brand, code: s.code.trim(), create: 1 }))))
    fd.append('cates', JSON.stringify(cateChoices.value.filter((c) => c.create && c.parent_id).map((c) => ({ path: c.path, create: 1 }))))
    fd.append('spec_items', JSON.stringify(specChoices.value.items.filter((i) => i.create).map((i) => ({ cate_id: i.cate_id, title: i.title, values: i.values || [], create: 1 }))))
    fd.append('spec_values', JSON.stringify(specChoices.value.values.filter((v) => v.create).map((v) => ({ cate_id: v.cate_id, title: v.title, value: v.value, create: 1 }))))
    // 新建商户的数据来源：没填就用商品来源（后端空值即回落到 product_source）
    fd.append('seller_product_source', String(sellerProductSource.value).trim())
    // 请求只建批次作业、存 Excel，秒级返回；实际导入由 cron worker 消化
    const res = await request.post('/admin/goods/crawlerImport', fd, { timeout: 120000 })
    batchId.value = res?.batch || ''
    if (!batchId.value) throw new Error('未收到批次号')
    jobStage.value = 'queued'
    jobDoneHandled.value = false
    progressPercent.value = 20
    progressStatus.value = ''
    progressMsg.value = '已提交后台导入（批次 ' + batchId.value + '），worker 每分钟消化，下方可看实时进度'
    importing.value = false
    ElMessage.success('已提交后台导入，可关闭本弹窗，导入继续在服务器执行')
    pollProgress(false)
    startPolling()
  } catch (e) {
    progressStatus.value = 'exception'
    progressMsg.value = e?.message || '提交导入失败'
    importing.value = false
  }
}

/** 拉取爬虫批次的后台进度（导入作业 stage + 资源下载计数 + 完成后的日志尾巴） */
// 分项进度百分比（图片/PDF 各自算，防止 0 除）
function pctOf(done, total) {
  total = Number(total || 0)
  if (!total) return 0
  return Math.min(100, Math.round((Number(done || 0) / total) * 100))
}

// 最近完成的资源列表文案：「型号·图片✓、型号·PDF✓ …」（worker 每轮回传最近 8 条）
const recentText = computed(() => {
  const list = batchProgress.value?.recent || []
  return list
    .map((r) => `${r.sku}·${r.type === 'img' ? '图片' : 'PDF'}${r.ok ? '✓' : '✗'}`)
    .join('、')
})

// stopDownloads：点「停止下载」时给批次写标记，worker 在当前波次内中断并清理半截文件
async function stopDownloads() {
  // 没有批次号就不发请求
  if (!batchId.value) return
  // 已提交过就不再重复请求
  if (stopRequested.value) return
  // 置提交中，防止运营连点
  stopping.value = true
  try {
    // 后端写 stop.json，worker 每 0.5 秒检查一次
    await request.post('/admin/goods/crawlerStopResources', { batch: batchId.value })
    // 前端先标记已提交，按钮立即隐藏，不必等 worker 落定
    stopRequested.value = true
    // 立刻拉一次进度，界面尽快反映停止结果
    await pollProgress(true)
  } finally {
    // 无论成功失败都恢复按钮状态
    stopping.value = false
  }
}

async function pollProgress(showTip = false) {
  if (!batchId.value) return
  try {
    const res = await request.get('/admin/goods/crawlerProgress', { params: { batch: batchId.value } })
    batchProgress.value = res || null
    if (!res) return
    jobStage.value = res.stage || jobStage.value || 'queued'
    jobDetail.value = res.detail || jobDetail.value
    if (res.stage === 'done' && !jobDoneHandled.value) {
      // 作业完成：一次性装载日志与汇总（之后这轮轮询只服务资源下载计数）
      jobDoneHandled.value = true
      log.value = Array.isArray(res.log_tail) ? res.log_tail : []
      summary.value = res.summary || null
      progressPercent.value = 100
      // 行级汇总：真正入库 = 新增 + 更新；失败行数决定这轮到底算不算成功
      const s = res.summary || {}
      const rowOk = Number(s.inserted || 0) + Number(s.updated || 0)
      const rowFail = Number(s.failed || 0)
      // 有失败行就标黄；只有零失败才标成功
      progressStatus.value = rowFail > 0 ? 'warning' : 'success'
      // 文案也不再一律写「完成」：有失败时写「导入结束」
      progressMsg.value = rowFail > 0 ? `后台导入结束：${rowFail} 行未入库` : '后台导入完成'
      // 提示级别跟结果走：一行都没成功 → error；部分失败 → warning；全成功 → success
      const tip = `后台导入：新增 ${s.inserted || 0}，更新 ${s.updated || 0}，跳过 ${s.skipped || 0}，失败 ${rowFail}`
      if (rowFail > 0 && rowOk === 0) ElMessage.error(tip + '（全部未入库，请查看日志）')
      else if (rowFail > 0) ElMessage.warning(tip)
      else ElMessage.success(tip)
      if (showTip && (s.failed || 0) > 0) {
        ElMessage.warning(`有 ${s.failed} 行导入失败，详见下方日志`)
      }
      emit('success')
      await nextTickScroll()
    }
    if (res.stage === 'failed' && jobStage.value !== 'failed') {
      jobError.value = res.error || '未知错误'
      progressStatus.value = 'exception'
      progressMsg.value = '后台导入失败：' + jobError.value
      ElMessage.error('后台导入失败：' + jobError.value)
    }
    // 资源全部消化完：有失败必须明说怎么补齐（重导选「更新」即补），不能只留一个数字
    if (['done', 'failed', 'cancelled'].includes(res.stage) && (res.pending ?? 0) === 0) {
      stopPolling()
      if ((res.done_fail || 0) > 0 && !resFailTipShown.value) {
        resFailTipShown.value = true
        ElMessage.warning(
          `有 ${res.done_fail} 个文件下载失败（已自动重试多次，多为外链临时拦截或失效）——` +
          `把这份 Excel 再导一次、库内已有型号选「更新」，即可自动补齐这些图片/PDF`
        )
      }
    }
  } catch (e) {
    // 单次轮询失败不打断（下一轮再取）
  }
}

/** 有作业/资源待处理时定时轮询，弹窗关闭即停 */
function startPolling() {
  stopPolling()
  pollTimer = setInterval(() => pollProgress(false), 6000)
}
function stopPolling() {
  if (pollTimer) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}
onBeforeUnmount(stopPolling)

async function nextTickScroll() {
  await nextTick()
  if (logBox.value) logBox.value.scrollTop = 0
}

async function copyLog() {
  const text = log.value
    .map((l) => `${l.row}\t${l.sku}\t${l.name}\t${l.msg}`)
    .join('\n')
  try {
    await navigator.clipboard.writeText(text)
    ElMessage.success('日志已复制')
  } catch (e) {
    ElMessage.error('复制失败')
  }
}

defineExpose({ open })
</script>

<style scoped>
/* 拖拽区：整块弹窗内容都能接住文件夹拖放 */
.import-drop { position: relative; }
/* 拖拽悬停遮罩：一眼看出「松开就导入」，pointer-events:none 不挡鼠标事件 */
.drop-mask {
  position: absolute; inset: 0; z-index: 5; display: flex; flex-direction: column;
  align-items: center; justify-content: center; gap: 8px; padding: 20px;
  border: 2px dashed #409eff; border-radius: 6px; background: rgba(236, 245, 255, .94);
  color: #409eff; font-size: 14px; text-align: center; pointer-events: none;
}
/* 遮罩里的文件夹图标放大，视觉焦点更明确 */
.drop-icon { font-size: 34px; }
/* 底部三分布局：重新导入贴最左，关闭/开始导入贴右 */
.dlg-foot { display: flex; align-items: center; width: 100%; }
/* margin-right:auto 把右侧容器推到最右边（不再依赖左侧一定有按钮） */
.foot-left { margin-right: auto; }
/* 右侧按钮组：保持原有间距；margin-left:auto 保证只有关闭/开始导入时也靠右 */
.foot-right { display: flex; align-items: center; gap: 12px; margin-left: auto; }
.mode-row { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
.mode-label { font-size: 13.5px; color: #606266; }
.dlg-head { display: flex; align-items: center; justify-content: space-between; padding-right: 20px; }
.dlg-title { font-size: 16px; font-weight: 600; color: #303133; }
.dlg-head-actions { margin-left: auto; }

/* 最小化悬浮卡：右下角固定，不挡操作；层级高于页面低于新弹窗 */
.mini-widget {
  position: fixed; right: 16px; bottom: 16px; width: 270px;
  background: #fff; border: 1px solid #e4e7ed; border-radius: 8px;
  box-shadow: 0 4px 16px rgba(0,0,0,.12); padding: 10px 12px; cursor: pointer;
  z-index: 2500;
}
.mini-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.mini-title { font-size: 13px; font-weight: 600; color: #303133; }
.mini-batch { font-size: 11px; color: #c0c4cc; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.mini-stage { display: flex; align-items: center; gap: 6px; margin: 6px 0; flex-wrap: wrap; }
.mini-bars { margin-top: 2px; }
.mini-line { display: flex; align-items: center; gap: 8px; padding: 2px 0; }
.mini-lab { width: 34px; font-size: 12px; color: #909399; flex-shrink: 0; }
.mini-bar { flex: 1; }
.mini-num { width: 74px; text-align: right; font-size: 12px; color: #606266; flex-shrink: 0; }
.mini-foot { margin-top: 6px; text-align: center; font-size: 11.5px; color: #a8abb2; }
.tip { font-size: 12.5px; color: #303133; }
.tip p { margin: 0 0 3px; line-height: 1.65; }
.tip code { background: #f5f7fa; padding: 0 4px; border-radius: 3px; color: #c0392b; }
.rules { margin: 6px 0 2px; max-height: 300px; overflow: auto; }
.rule-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
.rule-table th, .rule-table td { border: 1px solid #e4e7ed; padding: 2px 6px; text-align: left; }
.rule-table th { background: #f5f7fa; font-weight: 600; color: #606266; }
.rules-note { margin: 4px 0 0; color: #909399; font-size: 12.5px; }
.tip-note { color: #909399; }
.pick-row { display: flex; align-items: center; gap: 12px; margin: 10px 0 8px; }
.pick-file { font-size: 13.5px; color: #606266; }
.pick-file b { color: #1f6feb; }
.pick-file--empty { color: #a8abb2; }
.pick-file .size { color: #909399; margin-left: 6px; font-size: 12.5px; }

.dup-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 8px 0 0; }
.dup-hint { font-size: 12.5px; color: #909399; }
.res-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; }
.res-label { font-size: 13.5px; color: #606266; }
.res-hint { font-size: 12.5px; color: #909399; }

.precheck-state { display: flex; align-items: center; gap: 8px; margin: 8px 0 0; font-size: 13px; color: #606266; }
.precheck-error { color: #f56c6c; }

.wizard { margin-top: 10px; border: 1px solid #ebeef5; border-radius: 6px; padding: 8px 10px; }
.wizard-steps { margin-bottom: 6px; }
.wiz-body { max-height: 260px; overflow: auto; }
.wiz-tip { font-size: 12.5px; color: #606266; margin: 4px 0; line-height: 1.6; }
.wiz-none { font-size: 12.5px; color: #909399; margin: 4px 0; }
.wiz-line { display: flex; align-items: center; gap: 8px; padding: 2px 0; }
.wiz-brand { font-size: 12.5px; color: #303133; max-width: 340px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.wiz-hint { font-size: 12px; color: #909399; }
.wiz-rows { font-size: 12px; color: #c0c4cc; }
.wiz-code { width: 130px; }
.seller-source { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 8px; padding-top: 8px; border-top: 1px dashed #ebeef5; }
.wiz-source-input { width: 120px; }
.wiz-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 8px; }

/* 包装方式单独高亮块：浅蓝底，与通用规格列表区分，便于运营一眼定位 */
.wiz-pack { margin: 4px 0 10px; padding: 8px 10px; border: 1px solid #b3d8ff; border-radius: 6px; background: #ecf5ff; }
.wiz-pack-head { font-size: 12.5px; font-weight: 600; color: #1f6feb; margin: 0 0 6px; line-height: 1.5; }

.imp-progress { margin: 4px 0 0; }
.progress-msg { margin: 6px 0 0; font-size: 12.5px; color: #606266; }
.pdf-row { display: flex; align-items: center; gap: 10px; margin-top: 8px; }

.glm-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 8px; }
.glm-hint { font-size: 12.5px; color: #606266; }

.source-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 8px; }
.source-label { font-size: 13.5px; color: #606266; }
.source-input { width: 220px; }

.batch-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.batch-panel { margin-top: 10px; border: 1px solid #ebeef5; border-radius: 6px; padding: 8px 10px; }
.res-progress { margin-top: 6px; }
.res-line { display: flex; align-items: center; gap: 10px; padding: 3px 0; }
.res-lab { width: 62px; font-size: 12.5px; color: #606266; flex-shrink: 0; text-align: right; }
.res-bar { flex: 1; }
.res-num { width: 170px; font-size: 12.5px; color: #606266; flex-shrink: 0; }
.res-recent { margin-top: 4px; font-size: 12px; color: #909399; line-height: 1.6; word-break: break-all; }

.summary { display: flex; align-items: center; gap: 8px; margin-top: 14px; }
.summary-total { font-size: 12.5px; color: #909399; }

.log-wrap { margin-top: 12px; border: 1px solid #ebeef5; border-radius: 6px; overflow: hidden; }
.log-head {
  display: flex; align-items: center; justify-content: space-between;
  padding: 6px 10px; background: #f5f7fa; font-size: 13.5px; color: #606266;
}
.log-box { max-height: 260px; overflow: auto; font-family: Consolas, Monaco, monospace; font-size: 12.5px; }
.log-line { display: flex; gap: 8px; padding: 4px 10px; border-top: 1px solid #f2f6fc; }
.log-row { width: 110px; color: #909399; flex-shrink: 0; }
.log-sku { width: 150px; color: #303133; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex-shrink: 0; }
.log-name { flex: 1; color: #606266; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.log-msg { flex-shrink: 0; }
/* 日志行序号后的「查看」链接：不换行、不参与横向挤压 */
.log-link { flex-shrink: 0; font-size: 12.5px; }
.is-inserted .log-msg { color: #67c23a; }
.is-updated .log-msg { color: #e6a23c; }
.is-skipped .log-msg { color: #909399; }
.is-failed .log-msg { color: #f56c6c; }
</style>
