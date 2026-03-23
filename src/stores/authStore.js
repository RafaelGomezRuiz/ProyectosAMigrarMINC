import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import apiClient from '../api/axios'

const storage = sessionStorage
const EXPIRES_AT_KEY = 'auth_expires_at'
let refreshTimer = null

function parseApiError(err, fallback) {
  const data = err?.response?.data
  if (typeof data?.message === 'string' && data.message.trim()) return data.message
  if (typeof data?.error === 'string' && data.error.trim()) return data.error
  if (data?.errors && typeof data.errors === 'object') {
    const firstKey = Object.keys(data.errors)[0]
    const firstValue = firstKey ? data.errors[firstKey] : null
    if (Array.isArray(firstValue) && firstValue.length) return String(firstValue[0])
  }
  return fallback
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(storage.getItem('user') || 'null'))
  const token = ref(storage.getItem('token') || null)
  const tokenType = ref(storage.getItem('token_type') || 'Bearer')
  const department = ref(JSON.parse(storage.getItem('department') || 'null'))
  const authError = ref('')
  const expiresAt = ref(Number(storage.getItem(EXPIRES_AT_KEY) || 0) || 0)

  const isAuthenticated = computed(() => !!token.value)
  const isAdmin = computed(() => user.value?.role === 'admin')
  const isHead = computed(() => !!user.value?.is_head)
  const canViewGeneralPoa = computed(() => !!user.value?.can_view_general_poa)
  const canAddUsers = computed(() => isHead.value === true)
  const departmentId = computed(() => user.value?.department_id ?? null)
  const departmentName = computed(() => department.value?.name || null)
  const feriaRole = computed(() => user.value?.feria_role || user.value?.role || 'ejecutor')

  const feriaPermissions = computed(() => {
    if (Array.isArray(user.value?.feria_permissions)) return user.value.feria_permissions

    const all = [
      'feria.home.view',
      'feria.map.view',
      'feria.users.view',
      'feria.users.create',
      'feria.users.update',
      'feria.users.delete',
      'feria.roles.view',
      'feria.users.roles.manage',
      'feria.bonos.view',
      'feria.bonos.status',
      'feria.bonos.scan',
      'feria.bonos.scans.view',
      'feria.bonos.points.view',
      'feria.bonos.points.manage',
      'feria.locations.view',
      'feria.locations.manage',
    ]

    const matrix = {
      admin: all,
      supervisor: [
        'feria.home.view',
        'feria.map.view',
        'feria.users.view',
        'feria.users.create',
        'feria.users.update',
        'feria.roles.view',
        'feria.bonos.view',
        'feria.bonos.status',
        'feria.bonos.scan',
        'feria.bonos.scans.view',
        'feria.bonos.points.view',
        'feria.locations.view',
      ],
      ejecutor: [
        'feria.home.view',
        'feria.map.view',
        'feria.users.view',
        'feria.users.create',
        'feria.bonos.view',
        'feria.bonos.status',
        'feria.bonos.scan',
        'feria.bonos.points.view',
        'feria.locations.view',
      ],
    }

    return matrix[feriaRole.value] || matrix.ejecutor
  })

  function clearAuthError() {
    authError.value = ''
  }

  function hasFeriaPermission(permission) {
    if (!permission) return true
    return feriaPermissions.value.includes(permission)
  }

  function persistAuthState() {
    if (token.value) storage.setItem('token', token.value)
    else storage.removeItem('token')

    storage.setItem('token_type', tokenType.value || 'Bearer')

    if (user.value) storage.setItem('user', JSON.stringify(user.value))
    else storage.removeItem('user')

    if (expiresAt.value) storage.setItem(EXPIRES_AT_KEY, String(expiresAt.value))
    else storage.removeItem(EXPIRES_AT_KEY)
  }

  function clearAuthState() {
    token.value = null
    tokenType.value = 'Bearer'
    user.value = null
    department.value = null
    expiresAt.value = 0
    stopSessionKeepAlive()
    storage.removeItem('token')
    storage.removeItem('token_type')
    storage.removeItem('user')
    storage.removeItem('department')
    storage.removeItem(EXPIRES_AT_KEY)
  }

  function updateExpiry(expiresInSeconds) {
    const ttl = Number(expiresInSeconds || 0)
    expiresAt.value = ttl > 0 ? Date.now() + ttl * 1000 : 0
  }

  function stopSessionKeepAlive() {
    if (refreshTimer) {
      clearTimeout(refreshTimer)
      refreshTimer = null
    }
  }

  function startSessionKeepAlive() {
    stopSessionKeepAlive()
    if (!token.value || !expiresAt.value || typeof window === 'undefined') return

    const refreshInMs = Math.max(30000, expiresAt.value - Date.now() - 60000)
    refreshTimer = window.setTimeout(async () => {
      const ok = await refreshToken()
      if (!ok) {
        startSessionKeepAlive()
      }
    }, refreshInMs)
  }

  async function loadDepartmentName() {
    if (!departmentId.value) {
      department.value = null
      storage.removeItem('department')
      return
    }

    if (department.value?.id === departmentId.value) return

    try {
      const { data } = await apiClient.get('/admin/departments')
      const list = Array.isArray(data) ? data : (data?.data ?? [])
      const found = list.find(d => Number(d.id) === Number(departmentId.value))
      department.value = found
        ? { id: found.id, name: found.name, code: found.code }
        : { id: departmentId.value, name: `Dept #${departmentId.value}` }
      storage.setItem('department', JSON.stringify(department.value))
    } catch {
      department.value = { id: departmentId.value, name: `Dept #${departmentId.value}` }
      storage.setItem('department', JSON.stringify(department.value))
    }
  }

  async function login(credentials) {
    clearAuthError()

    try {
      const { data } = await apiClient.post('/admin/login', credentials)

      const nextToken = data?.access_token || data?.token || null
      if (!nextToken) {
        clearAuthState()
        authError.value = 'La API no devolvió un token válido.'
        return false
      }

      token.value = nextToken
      tokenType.value = data?.token_type || 'Bearer'
      user.value = data?.user ?? null
      updateExpiry(data?.expires_in)
      persistAuthState()
      startSessionKeepAlive()

      return true
    } catch (err) {
      clearAuthState()
      authError.value = parseApiError(err, 'No se pudo iniciar sesión.')
      console.error('Login error:', err)
      return false
    }
  }

  async function logout(opts = {}) {
    const server = opts.server !== false

    try {
      if (server && token.value) {
        await apiClient.post('/admin/logout')
      }
    } catch (e) {
      console.warn('API logout falló, limpiando local igualmente.', e)
    } finally {
      clearAuthState()
      clearAuthError()
    }
  }

  function setUser(nextUser) {
    user.value = nextUser
    persistAuthState()
  }

  async function refreshToken() {
    if (!token.value) return false

    try {
      const { data } = await apiClient.post('/admin/refresh')
      const nextToken = data?.access_token || data?.token
      if (!nextToken) return false

      token.value = nextToken
      tokenType.value = data?.token_type || 'Bearer'
      if (data?.user) user.value = data.user
      updateExpiry(data?.expires_in)
      persistAuthState()
      startSessionKeepAlive()
      return true
    } catch {
      return false
    }
  }

  if (token.value && expiresAt.value) {
    startSessionKeepAlive()
  }

  return {
    user,
    token,
    tokenType,
    department,
    authError,
    isAuthenticated,
    isAdmin,
    isHead,
    canAddUsers,
    canViewGeneralPoa,
    departmentId,
    departmentName,
    feriaRole,
    feriaPermissions,
    expiresAt,
    hasFeriaPermission,
    login,
    logout,
    setUser,
    loadDepartmentName,
    refreshToken,
    startSessionKeepAlive,
    stopSessionKeepAlive,
    clearAuthError,
    clearAuthState,
  }
})
