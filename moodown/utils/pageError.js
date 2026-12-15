/**
 * 将接口/请求错误转为 Nuxt 页面错误（客户端导航必须 fatal，否则会卡在 loading）
 */
export function toPageError(error, fallbackMessage = '请求失败') {
  const businessCode = Number(error?.code || error?.data?.code || 0)
  const httpStatus = Number(error?.statusCode || error?.status || 0)

  let statusCode = httpStatus || 500
  if (businessCode === 40401 || httpStatus === 404) statusCode = 404
  else if (businessCode === 40301 || businessCode === 401 || httpStatus === 401) statusCode = 401
  else if ([40302, 40303, 40304].includes(businessCode) || httpStatus === 403) statusCode = 403
  else if (businessCode > 0 && !httpStatus) statusCode = businessCode >= 50000 ? 500 : 400

  return createError({
    statusCode,
    statusMessage: error?.message || error?.statusMessage || fallbackMessage,
    fatal: true,
    data: {
      businessCode: businessCode || undefined
    }
  })
}

export function throwPageError(error, fallbackMessage = '请求失败') {
  throw toPageError(error, fallbackMessage)
}
