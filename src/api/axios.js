import axios from 'axios'

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api',
  withCredentials: false,
  headers: { Accept: 'application/json' },
})

const DBG = false

// Endpoints donde aplicamos scoping por departamento cuando NO puede ver POA general
function shouldScopeByDepartment(url) {
  if (typeof url !== 'string') return false

  // Aplica a todo /admin excepto auth + endpoints que no deben filtrarse
  if (!url.startsWith('/admin/')) return false
  if (url.includes('/admin/login')) return false
  if (url.includes('/admin/logout')) return false

  // Puedes EXCLUIR aquí otros endpoints que no deban scoping:
  // if (url.includes('/admin/users')) return false

  return true
}

apiClient.interceptors.request.use((config) => {
  const token = sessionStorage.getItem('token')
  const tokenType = sessionStorage.getItem('token_type') || 'Bearer'
  const userRaw = sessionStorage.getItem('user')

  if (token) {
    config.headers.Authorization = `${tokenType} ${token}`
  }

  // ✅ Auto-scope por departamento si can_view_general_poa = false
  try {
    const user = userRaw ? JSON.parse(userRaw) : null
    const canViewGeneral = !!user?.can_view_general_poa
    const deptId = user?.department_id ?? null

    const method = (config.method || 'get').toLowerCase()
    const url = String(config.url || '')

    const isGet = method === 'get'

    if (isGet && deptId && !canViewGeneral && shouldScopeByDepartment(url)) {
      config.params = config.params || {}
      // no pisar si viene explícito
      if (config.params.department_id == null) {
        config.params.department_id = deptId
      }
    }
  } catch {
    // ignore
  }

  if (DBG) console.debug('[HTTP]', (config.method || 'GET').toUpperCase(), config.url, 'Auth?', !!token, 'params:', config.params)

  return config
})

let isHandling401 = false
const SESSION_EXPIRED_MESSAGE_KEY = 'session_expired_message'
const isAuthEndpoint = (url) =>
  typeof url === 'string' && (url.includes('/login') || url.includes('/logout') || url.includes('/refresh'))

async function redirectToLoginSPA() {
  const inFeria = typeof window !== 'undefined' && window.location.pathname.startsWith('/feria')

  try {
    const { default: router } = await import('../router')
    await router.replace({ name: inFeria ? 'FeriaLogin' : 'FeriaLogin' })
  } catch {
    window.location.assign(inFeria ? '/feria/login' : '/feria/login')
  }
}

apiClient.interceptors.response.use(
  (res) => res,
  async (error) => {
    const status = error?.response?.status
    const url = error?.config?.url || ''

    if (status === 401 && !isAuthEndpoint(url)) {
      const originalRequest = error.config || {}

      if (!originalRequest._retry) {
        originalRequest._retry = true

        try {
          const { useAuthStore } = await import('../stores/authStore')
          const refreshed = await useAuthStore().refreshToken()

          if (refreshed) {
            const token = sessionStorage.getItem('token')
            const tokenType = sessionStorage.getItem('token_type') || 'Bearer'
            if (token) {
              originalRequest.headers = originalRequest.headers || {}
              originalRequest.headers.Authorization = `${tokenType} ${token}`
            }
            return apiClient(originalRequest)
          }
        } catch {
          // fall through to logout
        }
      }
    }

    if (status === 401) {
      if (isAuthEndpoint(url)) {
        try {
          sessionStorage.setItem(SESSION_EXPIRED_MESSAGE_KEY, 'Tu sesión expiró. Inicia sesión nuevamente.')
        } catch {}
        try {
          const { useAuthStore } = await import('../stores/authStore')
          await useAuthStore().logout({ server: false })
        } catch {}
        await redirectToLoginSPA()
        return Promise.reject(error)
      }

      if (isHandling401) return Promise.reject(error)
      isHandling401 = true

      try {
        try {
          sessionStorage.setItem(SESSION_EXPIRED_MESSAGE_KEY, 'Tu sesión expiró. Inicia sesión nuevamente.')
        } catch {}
        const { useAuthStore } = await import('../stores/authStore')
        await useAuthStore().logout({ server: false })
      } catch {} finally {
        isHandling401 = false
      }

      await redirectToLoginSPA()
    }

    return Promise.reject(error)
  }
)

export default apiClient
