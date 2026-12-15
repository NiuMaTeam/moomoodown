import { useApiClient } from '~/composables/useApiClient'

export function useAuthApi() {
  const { request } = useApiClient()

  const sendEmailCode = (email, purpose) => request('/auth/email-code', {
    method: 'POST',
    body: { email, purpose }
  })

  const register = payload => request('/auth/register', {
    method: 'POST',
    body: payload
  })

  const loginByPassword = (account, password, captcha) => request('/auth/login', {
    method: 'POST',
    body: {
      scene: 'password',
      account,
      password,
      ...(captcha?.token ? { captcha_token: captcha.token, captcha_code: captcha.code || '' } : {})
    }
  })

  const loginByEmailCode = (email, code) => request('/auth/login', {
    method: 'POST',
    body: { scene: 'email_code', email, code }
  })

  const fetchCaptcha = () => request('/auth/captcha')

  return { sendEmailCode, register, loginByPassword, loginByEmailCode, fetchCaptcha }
}
