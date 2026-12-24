<template>
  <div v-if="isStaff" class="ct-staff" :class="{ 'ct-staff--col': column }" @click.stop.prevent>
    <button
      type="button"
      class="ct-staff__btn ct-staff__btn--info"
      :disabled="addingInfo"
      title="把商品加入信息单"
      @click.stop.prevent="addInfoSheet($event)"
    >
      {{ addingInfo ? '加入中…' : '加入信息单' }}
    </button>
  </div>
</template>

<script setup lang="ts">
/* 商品卡片上的运营/管理员快捷操作（加入信息单），鼠标悬停卡片时出现。
   只对 管理员(group_id=1) / 运维(group_id=2) 渲染，与商品详情页的同类按钮走同一套接口：
     · 加入信息单 POST /api/cart/add   { type: 2 }
   浮层固定在图片左下角；列表视图同理，容器从整行最左延伸到右侧操作列之前。 */
const props = defineProps<{ goods: any; column?: boolean }>()

const { user, token, fetchUser } = useAuth()
// loadSite(true) 重新拉 /api/webCommon/config —— 右侧浮动栏「海报」「信息单」的角标数字来自它，
// 加入成功后必须刷新，否则角标要等下次整页刷新才变
const { load: loadSite } = useSite()
const isStaff = computed(() => [1, 2].includes(Number(user.value?.group_id || 0)))

// flyToCart：复用通用飞入动画，加入成功后把卡片图飞到对应角标
const { flyToCart } = useFlyToCart()

// 列表页不会主动拉用户信息，这里按需拉一次（未登录直接跳过）
onMounted(() => {
  if (token.value && !user.value) fetchUser()
})

const addingInfo = ref(false)

async function addInfoSheet(e?: Event) {
  // 先留住按钮元素：事件派发结束后 currentTarget 会变 null，动画就取不到起点
  const source = e?.currentTarget
  const g = props.goods || {}
  if (!g.id) return
  addingInfo.value = true
  try {
    await apiPost('/api/cart/add', { goods_id: g.id, num: Number(g.moq) > 0 ? Number(g.moq) : 1, type: 2 })
    await loadSite(true)
    toast('已加入信息单')
    // 成功后把卡片图从按钮飞到右侧「信息单」角标
    flyToCart(source, String(g._img || g.pic || ''), '.ft-item[title="信息单"]')
  } catch (e: any) {
    toast(e?.message || '加入信息单失败', 'error')
  } finally {
    addingInfo.value = false
  }
}
</script>

<style scoped>
.ct-staff {
  position: absolute;
  left: 6px;    /* 左右都贴边，再由 justify-content: space-between 把两个按钮推到两端 */
  right: 6px;
  bottom: 6px;
  z-index: 3;
  display: flex;
  justify-content: flex-end;  /* 单按钮（加入信息单）固定在右侧 */
  gap: 6px;
  visibility: hidden;   /* 隐藏时连同子元素一起不接收点击，避免透明的按钮抢走卡片跳转 */
  opacity: 0;
  pointer-events: none; /* 容器本身永不接收点击，否则横跨卡片的那条透明带会挡住下面的链接 */
  transition: opacity 0.15s ease, visibility 0s linear 0.15s;  /* 淡出结束再隐藏，避免一移开就瞬间消失 */
}
.ct-staff--col {
  flex-direction: column;
  align-items: flex-end;
}
/* 只剩「加入信息单」一个按钮，不再需要把海报按钮吸回右端的外边距规则 */
/* 购物车按钮已移到图片下方型号行，员工浮层直接贴图片底部即可 */
.pt-card .ct-staff {
  bottom: 6px;
}
/* 悬停卡片才出现。最后一个选择器带 scoped 属性，能命中本组件内部元素；
   前面的 .pt-card / .ct-card / .ct-row 是分类页、搜索页、品牌页的卡片容器类名。 */
.pt-card:hover .ct-staff,
.pt-card:focus-within .ct-staff,
.ct-card:hover .ct-staff,
.ct-card:focus-within .ct-staff,
.ct-row:hover .ct-staff,
.ct-row:focus-within .ct-staff {
  visibility: visible;
  opacity: 1;
  transition: opacity 0.15s ease, visibility 0s;  /* 出现时不延迟 */
}
/* 触屏没有 hover：常显 */
@media (hover: none) {
  .ct-staff {
    visibility: visible;
    opacity: 1;
  }
}
.ct-staff__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  pointer-events: auto;  /* 容器不接收点击，按钮单独接收（否则两个按钮都点不动） */
  height: 22px;
  padding: 0 8px;
  border: 1px solid transparent;
  border-radius: var(--r-sm);
  font-size: 12px;
  line-height: 1;
  color: #fff;
  white-space: nowrap;
  cursor: pointer;
  box-shadow: 0 2px 6px rgba(15, 23, 42, 0.18);
  transition: background 0.15s ease;
}
.ct-staff__btn:disabled {
  opacity: 0.7;
  cursor: default;
}
.ct-staff__btn--info {
  background: var(--c-accent);
}
.ct-staff__btn--info:hover:not(:disabled) {
  background: var(--c-accent-dark);
}
.ct-staff__btn--poster {
  background: var(--c-hot);
}
.ct-staff__btn--poster:hover:not(:disabled) {
  background: #b42318;
}
</style>
