// useFlyToCart：加入购物车/信息单/海报成功后，把红色小角标从按钮飞到对应角标
// 只负责动画，不碰接口和提示；接口失败或没有目标角标时静默退出，不影响主流程
export function useFlyToCart() {
  // flyToCart：触发一次飞入动画
  // fromEl 是触发按钮的事件对象，imgUrl 保留兼容调用签名，target 是落点角标的选择器
  function flyToCart(fromEl: EventTarget | null, imgUrl: string, target: string) {
    // 服务端渲染阶段没有 window，直接退出，避免 SSR 报错
    if (!import.meta.client) return
    // 用户开启「减少动态效果」时不播动画，照顾晕动与无障碍设置
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
    // 飞行体是红色角标，图片参数这里用不上，显式标记避免编译期未使用告警
    void imgUrl
    // 事件源可能是按钮里的 svg 或文字节点，只接受 HTMLElement 作为起点
    const btn = fromEl instanceof HTMLElement ? fromEl : null
    // 起点取按钮在视口中的位置，fixed 定位要用视口坐标而不是文档坐标
    const from = btn?.getBoundingClientRect()
    // 终点取目标角标，找不到时静默退出，不让动画阻断加购成功提示
    const toEl = document.querySelector(target)
    // 角标可能 display:none，宽高为 0 时同样退出
    const to = toEl?.getBoundingClientRect()
    if (!from || !to || !to.width) return
    // 创建一个红色小角标作为飞行体
    const flyer = document.createElement('span')
    // 挂上 class，红色胶囊外观写在 main.css
    flyer.className = 'fly-to-cart-badge'
    // 角标里放数字 1，和右侧栏的数量角标看起来一致
    flyer.textContent = '1'
    // 固定定位在视口层，不跟随页面滚动
    flyer.style.position = 'fixed'
    // 左上角归零，实际位置全靠 transform 平移
    flyer.style.left = '0'
    flyer.style.top = '0'
    // 层级压在页面内容之上，保证飞行过程可见
    flyer.style.zIndex = '9999'
    // 飞行体不接收点击，避免挡住底下的按钮
    flyer.style.pointerEvents = 'none'
    // 插入 body 后浏览器才能对它执行动画
    document.body.appendChild(flyer)
    // 起点中心横坐标
    const sx = from.left + from.width / 2
    // 起点中心纵坐标
    const sy = from.top + from.height / 2
    // 终点中心横坐标：夹在视口内，避免横向飞出屏幕
    const tx = Math.min(Math.max(to.left + to.width / 2, 24), window.innerWidth - 24)
    // 终点中心纵坐标：页头购物车滚出视口时夹到顶部，否则角标会直接飞出屏幕看似没动画
    const ty = Math.min(Math.max(to.top + to.height / 2, 24), window.innerHeight - 24)
    // 抛物线控制点横向取中点，让弧线左右对称
    const cx = (sx + tx) / 2
    // 控制点纵向抬高 140px，形成先上后下的抛物线
    const cy = Math.min(sy, ty) - 140
    // 采样 20 段、共 21 帧，逐帧走二次贝塞尔曲线，避免三段折线的生硬拐角
    const frames: any[] = []
    // 循环 0 到 20，生成每一帧
    for (let i = 0; i <= 20; i++) {
      // 时间进度 0→1
      const t = i / 20
      // 缓入缓出：起步慢、中段快、落地慢
      const e = t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2
      // 二次贝塞尔横坐标
      const x = (1 - e) * (1 - e) * sx + 2 * (1 - e) * e * cx + e * e * tx
      // 二次贝塞尔纵坐标
      const y = (1 - e) * (1 - e) * sy + 2 * (1 - e) * e * cy + e * e * ty
      // 从原尺寸缩到 0.6，保留角标可读性
      const scale = 1 - 0.4 * e
      // 轻微旋转让轨迹更自然
      const rotate = e * 10
      // 收集这一帧，offset 用缓动后的时间让关键帧分布贴合速度
      frames.push({ transform: `translate(${x}px, ${y}px) translate(-50%, -50%) scale(${scale}) rotate(${rotate}deg)`, opacity: 1 - 0.15 * e, offset: e })
    }
    // 用采样帧播放动画，帧间线性插值即可呈现平滑曲线
    const anim = flyer.animate(frames, {
      // 总时长 720ms，看得清又不拖沓
      duration: 720,
      // 各帧已按缓动分布，这里用线性避免二次缓动
      easing: 'linear'
    })
    // 动画正常结束：移除飞行体并在落点画一圈扩散光环
    anim.onfinish = () => {
      // 飞行体任务完成，从 DOM 清掉
      flyer.remove()
      // 给落点加一次反馈动画，用夹回视口后的坐标
      pulse(tx, ty)
    }
    // 动画被打断也要清理，避免残留 DOM
    anim.oncancel = () => flyer.remove()
  }

  // pulse：在落点画一圈扩散光环，不缩放原来的角标，避免视觉混淆
  function pulse(x: number, y: number) {
    // 创建一个临时光环元素
    const ring = document.createElement('span')
    // 挂上 class，固定定位与蓝色描边写在 main.css
    ring.className = 'fly-to-cart-ring'
    // 光环中心对准传入的落点横坐标
    ring.style.left = `${x}px`
    // 光环中心对准传入的落点纵坐标
    ring.style.top = `${y}px`
    // 插入 body 后才能执行动画
    document.body.appendChild(ring)
    // 光环从小放大并淡出，给明确的落点反馈
    const anim = ring.animate([
      // 起始：小圈、不透明
      { transform: 'translate(-50%, -50%) scale(0.4)', opacity: 0.9 },
      // 结束：大圈、完全透明
      { transform: 'translate(-50%, -50%) scale(1.4)', opacity: 0 }
    ], {
      // 总时长 360ms
      duration: 360,
      // ease-out 让扩散先快后慢
      easing: 'ease-out'
    })
    // 动画结束移除光环，保持 DOM 干净
    anim.onfinish = () => ring.remove()
    // 动画被打断也要清理
    anim.oncancel = () => ring.remove()
  }

  return { flyToCart }
}
