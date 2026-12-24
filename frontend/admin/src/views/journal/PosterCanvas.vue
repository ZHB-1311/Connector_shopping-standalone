<template>
  <div class="poster-canvas">
    <div
      class="top"
      :style="{ background: headerBackground, padding: '40px', color: headerTextColor, height: form.topHeight + 'px' }"
    >
      <div class="header-content" style="max-width: 90%; margin: 0 auto; text-align: center">
        <div class="name" :style="{ fontSize: form.titleFontSize + 'px', marginBottom: '20px', textShadow: headerTextShadow }">
          {{ form.name || '深圳市华宇创精密电子有限公司' }}
        </div>
        <div class="title" :style="{ fontSize: form.subtitleFontSize + 'px', lineHeight: '1.5', marginBottom: '20px' }">
          {{ form.subtitle || '专注电子连接器二十年，用心做好每一款产品' }}
        </div>
        <div class="header-divider" :style="{ height: '2px', width: '100px', background: headerDividerColor, margin: '0 auto 20px' }"></div>
        <div class="contact-info" style="display: flex; justify-content: center; gap: 30px; flex-wrap: wrap">
          <div v-if="form.phone" :style="{ fontSize: form.lianxisize + 'px' }">电话: {{ form.phone }}</div>
          <div v-if="form.email" :style="{ fontSize: form.lianxisize + 'px' }">邮箱: {{ form.email }}</div>
          <div v-if="form.website" :style="{ fontSize: form.lianxisize + 'px' }">网址: {{ form.website }}</div>
        </div>
      </div>
    </div>

    <div
      class="content"
      :style="{
        'grid-template-columns': `repeat(${form.columns}, 1fr)`,
        gap: form.gap + 'px',
        padding: '30px',
        height: form.contentHeight + 'px'
      }"
    >
      <template v-for="group in groups" :key="group.cate_name">
        <div class="cate-header" :style="{ 'grid-column': `1 / span ${form.columns}` }">
          <span class="name">{{ group.cate_name || cuname }}</span>
          <span class="let"></span>
        </div>
        <div
          v-for="(product, index) in group.products"
          :key="product.id + '-' + index"
          class="plist"
          :data-id="product.id"
          :style="{ height: form.productHeight + 'px' }"
        >
          <div class="pimg">
            <span class="tag">{{ getGlmNumber(product.id) }}</span>
            <span v-if="price === 2" class="tag-price">￥{{ product.price }}</span>
            <span v-if="price === 3" class="tag-price3">￥{{ product.price }}</span>
            <img
              :style="{ height: form.imageHeight + 'px' }"
              :src="product.image || ''"
              :alt="product.name"
              crossorigin="anonymous"
            />
            <div v-if="product.bzs" class="pbzd">{{ product.bzs }}个/{{ product.bzdw }}</div>
          </div>
          <span class="psku" :style="{ fontSize: form.skuFontSize + 'px' }">{{ product.sku || 'SKU未设置' }}</span>
          <span class="pname" :style="{ fontSize: form.nameFontSize + 'px' }">{{ product.name || 'SKU未设置' }}</span>
        </div>
      </template>
    </div>

    <div
      class="bom"
      :style="{
        background: footerBackground,
        color: footerTextColor,
        padding: '30px',
        textAlign: 'center',
        height: form.bottomHeight + 'px'
      }"
    >
      <div class="footer-content" style="max-width: 90%; margin: 0 auto">
        <div
          class="footer-logo"
          style="font-size: 40.5px; font-weight: bold; margin-bottom: 15px; text-align: center"
        >
          {{ form.name || '华宇创精密电子' }}
        </div>
        <div class="footer-divider" :style="{ height: '1px', width: '200px', background: footerDividerColor, margin: '0 auto 15px' }"></div>
        <div class="footer-info" :style="{ fontSize: form.footerFontSize + 'px', lineHeight: '1.6' }">
          <div v-if="form.address" style="margin-bottom: 10px">{{ form.address }}</div>
          <div style="display: flex; justify-content: center; gap: 20px; flex-wrap: wrap">
            <div v-if="form.phone">电话: {{ form.phone }}</div>
            <div v-if="form.mobile">手机: {{ form.mobile }}</div>
            <div v-if="form.email">邮箱: {{ form.email }}</div>
          </div>
        </div>
        <div v-if="form.qrCode" class="footer-qrcode" style="margin-top: 20px">
          <div style="display: inline-block; background: #fff; padding: 10px; border-radius: 5px">
            <img :src="form.qrCode" alt="二维码" style="width: 80px; height: 80px" crossorigin="anonymous" />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  form: { type: Object, required: true },
  groups: { type: Array, default: () => [] },
  price: { type: Number, default: 1 },
  cuname: { type: String, default: '' },
  headerBackground: { type: String, default: '' },
  headerTextColor: { type: String, default: '#333' },
  headerTextShadow: { type: String, default: 'none' },
  headerDividerColor: { type: String, default: 'rgba(0,0,0,0.1)' },
  footerBackground: { type: String, default: 'rgba(0,0,0,0.8)' },
  footerTextColor: { type: String, default: '#fff' },
  footerDividerColor: { type: String, default: 'rgba(255,255,255,0.3)' },
  getGlmNumber: { type: Function, default: () => '0-0' }
})
</script>

<style scoped>
.top {
  position: relative;
  overflow: hidden;
}
.top::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect fill="rgba(255,255,255,0.1)" width="50" height="50" x="0" y="0"></rect><rect fill="rgba(255,255,255,0.1)" width="50" height="50" x="50" y="50"></rect></svg>');
  background-size: 40px 40px;
  opacity: 0.3;
}
.top .name {
  font-size: 24.5px;
  margin-bottom: 10px;
}
.top .title {
  font-size: 16.5px;
  opacity: 0.8;
}
.content {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 15px;
  padding-left: 57px;
  overflow: hidden;
  box-sizing: border-box;
}
.plist {
  background: rgba(255, 255, 255, 0.1);
  border-radius: 4px;
  padding-bottom: 10px;
  text-align: center;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  box-sizing: border-box;
}
.pimg {
  position: relative;
  flex: 1;
  background: none;
  border-radius: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}
.pimg img {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  object-fit: contain;
  border-radius: 4px 4px 0 0;
}
.tag {
  position: absolute;
  top: 5px;
  left: 5px;
  background: rgba(0, 0, 0, 0.5);
  color: #fff;
  font-size: 12.5px;
  width: 40px;
  border-radius: 30px;
  height: 15px;
  line-height: 15px;
}
.tag-price {
  position: absolute;
  top: 5px;
  right: 5px;
  background: url('/statics/home/default/image/price.png') no-repeat;
  color: #ff0000;
  font-size: 14.5px;
  width: 80px;
  border-radius: 30px;
  height: 85px;
  line-height: 60px;
  padding: 0 5px;
  background-size: contain;
  font-weight: 600;
}
.tag-price3 {
  position: absolute;
  top: 5px;
  right: 5px;
  color: #000;
  line-height: 15px;
}
.psku {
  font-size: 14.5px;
  display: block;
  margin-top: -5px;
}
.pname {
  font-size: 14.5px;
  display: block;
  margin-top: auto;
  height: 22px;
}
.pbzd {
  position: absolute;
  right: 10px;
  bottom: 5px;
}
.bom {
  position: relative;
  overflow: hidden;
  bottom: 0;
  left: 0;
  width: 100%;
  position: absolute;
  box-sizing: border-box;
}
.bom::after {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><circle fill="rgba(255,255,255,0.1)" cx="25" cy="25" r="5"></circle><circle fill="rgba(255,255,255,0.1)" cx="75" cy="75" r="5"></circle><circle fill="rgba(255,255,255,0.1)" cx="25" cy="75" r="5"></circle><circle fill="rgba(255,255,255,0.1)" cx="75" cy="25" r="5"></circle></svg>');
  background-size: 30px 30px;
  opacity: 0.2;
}
.cate-header {
  text-align: left;
  font-size: 32.5px;
  font-weight: bold;
  height: 50px;
  line-height: 50px;
  position: relative;
}
.cate-header:after {
  content: '';
  height: 2px;
  position: absolute;
  width: 100%;
  background: #000;
  top: 29px;
}
.cate-header .name {
  float: left;
  margin-right: 10px;
  margin-top: -9px;
}
.cate-header .let {
  float: left;
  background: url('/statics/home/default/image/cate-icon.gif') no-repeat;
  height: 60px;
  width: 60px;
  background-size: contain;
  margin-right: -1px;
}
/* 模板一（style9）：头部/底部为整图模板 */
.style9 .top {
  background: url('/statics/home/default/image/top1.jpg') no-repeat !important;
  height: 426px !important;
  padding: 0 !important;
  background-size: 100% 100% !important;
}
.style9 .top .header-content {
  display: none;
}
.style9 .top::before {
  display: none;
}
.style9 .content {
  padding-top: 0 !important;
}
.style9 .bom {
  background: url('/statics/home/default/image/bom1.jpg') no-repeat !important;
  height: 302px !important;
  background-size: 100% 100% !important;
}
.style9 .footer-content {
  display: none;
}
.style9 .cate-header .let {
  display: none;
}
.style9 .plist {
  border: 1px solid #ccc;
  border-radius: 16px;
}
.style9 .psku,
.style9 .pname {
  color: #000;
}
/* 模板二（style0）：头部/底部为整图模板 */
.style0 .top {
  background: url('/statics/home/default/image/top0.jpg') no-repeat !important;
  height: 426px !important;
  padding: 0 !important;
  background-size: 100% 100% !important;
}
.style0 .top .header-content {
  display: none;
}
.style0 .top::before {
  display: none;
}
.style0 .content {
  padding-top: 0 !important;
}
.style0 .bom {
  background: url('/statics/home/default/image/bom0.jpg') no-repeat !important;
  height: 302px !important;
  background-size: 100% 100% !important;
}
.style0 .footer-content {
  display: none;
}
/* 供应商模板（style2）：白底、隐藏装饰 */
.style2 .content {
  padding-top: 0 !important;
}
.style2 .cate-header .let {
  display: none;
}
</style>
