<template>
  <div class="replace">
    <div class="rep-ban">
      <div class="container rep">
        <span class="txt1">电子元器件短缺？如何快速寻找替代料</span>
        <span class="txt2"></span>
      </div>
    </div>
    <div class="container rep">
      <div class="rep-box">
        <div class="rep-form">
          <img alt="Image" :src="img('logo.png')">
          <span class="rep-name">替代型号</span>
          <form class="layui-form" @submit.prevent="search">
            <input v-model.trim="word" class="layui-input inp" name="word" placeholder="查找型号" type="text">
            <span class="ser" @click="search">查找</span>
          </form>
          <div id="list" class="rlist">
            <ul>
              <li v-for="g in list" :key="g.id">
                <NuxtLink :to="`/goods/${g.id}`" target="_blank">{{ g.sku }}</NuxtLink>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
usePageCss('replace')
const img = (n: string) => `/statics/home/default/image/${n}`

const word = ref('')
const list = ref<any[]>([])

async function search() {
  if (!word.value) {
    if (import.meta.client) alert('不能为空！')
    return
  }
  try {
    const d = await apiPost<any>('/api/webReplace/find', { word: word.value })
    list.value = d?.list || []
  } catch (e: any) {
    list.value = []
    if (import.meta.client) alert(e?.message || '暂未找到该型号替代料')
  }
}

useHead({ title: '替代型号 - 电子元器件之家' })
</script>

<style scoped>
/* 平板：横幅标题与表单内边距收小 */
@media (max-width: 980px) {
  .rep-ban .txt1 {
    font-size: 22.5px;
  }
  .rep-form {
    padding-left: 16px;
    padding-right: 16px;
  }
}
/* 窄屏：横幅标题换行居中，搜索输入框随宽度伸缩，图片自适应 */
@media (max-width: 760px) {
  .rep-ban .txt1 {
    display: block;
    font-size: 18.5px;
    line-height: 1.5;
  }
  .rep-form {
    padding: 20px 16px;
  }
  .rep-form > img {
    max-width: 120px;
    height: auto;
  }
  .rep-name {
    font-size: 18.5px;
  }
  .rep-form .layui-form {
    display: flex;
  }
  .rep-form .layui-form .inp {
    flex: 1;
    min-width: 0;
    width: auto;
  }
}
/* 手机：搜索框与结果列表占满宽度 */
@media (max-width: 480px) {
  .rep-ban .txt1 {
    font-size: 16.5px;
  }
  .rep-form .layui-form .inp {
    width: 100%;
  }
  .rlist {
    padding-left: 0;
    padding-right: 0;
  }
}
</style>
