// retry：给上传这类「网络一抖就整批失败」的请求加自动重试
// 只重试真正的网络层失败（超时 / 断网 / 5xx），业务错误（后缀不支持、未登录等）
// 直接抛给调用方，避免把同样的错误再打两遍服务器。

/**
 * withRetry：执行异步函数 fn，失败后按 delays 依次等待再重试
 * @param {Function} fn 真正发请求的函数（返回 Promise）
 * @param {Number[]} delays 每次重试前的等待毫秒数，长度即重试次数
 */
export async function withRetry(fn, delays = [2000, 5000]) {
  // 复制一份等待队列，避免修改调用方传进来的数组
  const waits = delays.slice()
  // 无限循环里靠 return / throw 退出，写法比递归更直白
  while (true) {
    try {
      // 执行请求；成功就直接返回，不再往下走
      return await fn()
    } catch (e) {
      // 取 HTTP 状态码；纯网络错误/超时没有 response，这里是 undefined
      const status = e?.response?.status
      // 只有 axios 的网络错误、且（无响应 或 5xx）才值得重试
      const retriable = e?.isAxiosError && (!status || status >= 500)
      // 不可重试（业务错误）或已用完重试次数，把错误抛给调用方
      if (!retriable || !waits.length) throw e
      // 取下这一次要等的毫秒数
      const ms = waits.shift()
      // 等一会儿再重试，避免立刻又把服务器打一遍
      await new Promise((resolve) => setTimeout(resolve, ms))
    }
  }
}
