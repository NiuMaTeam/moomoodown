/**
 * useAsyncData 默认会复用 payload/客户端缓存。
 * 导航、首页板块等运营配置需要在路由切换时重新请求。
 */
export function freshAsyncDataOptions(extra = {}) {
  return {
    ...extra,
    getCachedData(key, nuxtApp) {
      // 仅首屏 hydration 用 SSR payload，避免闪烁；之后一律重新请求
      if (nuxtApp.isHydrating) {
        return nuxtApp.payload.data[key]
      }
      return undefined
    }
  }
}
