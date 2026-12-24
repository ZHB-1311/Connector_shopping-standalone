import { defineComponent, h, shallowRef } from 'vue'

// 为每条路由生成「唯一命名」的包装组件。
// keep-alive 的 include 按组件名匹配缓存：通用列表页 ListPage.vue 被大量菜单共用，
// 若直接复用同一组件对象，多个标签会命中同一份缓存实例，且关闭标签时无法单独清除。
// 包装后每个标签各自命名、各自缓存，内部组件实例随包装组件被 keep-alive 保留/销毁。
export function namedAsyncComponent(name, loader) {
  return defineComponent({
    name,
    setup() {
      const inner = shallowRef(null)
      Promise.resolve()
        .then(loader)
        .then((mod) => { inner.value = (mod && mod.default) || mod || null })
        .catch(() => { inner.value = null })
      return () => (inner.value ? h(inner.value) : null)
    }
  })
}
