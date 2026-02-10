import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import apiClient from '../api/axios'

const storage = sessionStorage

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(storage.getItem('user') || 'null'))
  const token = ref(storage.getItem('token') || null)
  const tokenType = ref(storage.getItem('token_type') || 'Bearer')

  // dept info (para mostrar nombre)
  const department = ref(JSON.parse(storage.getItem('department') || 'null'))

  const isAuthenticated = computed(() => !!token.value)

  const isAdmin = computed(() => user.value?.role === 'admin')
  const isHead = computed(() => !!user.value?.is_head)

  // ✅ reglas que pediste:
  const canViewGeneralPoa = computed(() => !!user.value?.can_view_general_poa)
  const canAddUsers = computed(() => isHead.value === true)

  const departmentId = computed(() => user.value?.department_id ?? null)
  const departmentName = computed(() => department.value?.name || null)

  async function loadDepartmentName() {
    if (!departmentId.value) {
      department.value = null
      storage.removeItem('department')
      return
    }

    // Si ya lo tenemos cacheado y coincide el ID, no recargar
    if (department.value?.id === departmentId.value) return

    try {
      // Requiere endpoint: GET /admin/departments (lista)
      const { data } = await apiClient.get('/admin/departments')
      const list = Array.isArray(data) ? data : (data?.data ?? [])
      const found = list.find(d => Number(d.id) === Number(departmentId.value))
      department.value = found ? { id: found.id, name: found.name, code: found.code } : { id: departmentId.value, name: `Dept #${departmentId.value}` }
      storage.setItem('department', JSON.stringify(department.value))
    } catch (e) {
      // fallback sin romper el login
      department.value = { id: departmentId.value, name: `Dept #${departmentId.value}` }
      storage.setItem('department', JSON.stringify(department.value))
    }
  }

  async function login(credentials) {
    try {
      const { data } = await apiClient.post('/admin/login', credentials)

      token.value = data.access_token || data.token
      tokenType.value = data.token_type || 'Bearer'
      user.value = data.user ?? null

      storage.setItem('token', token.value)
      storage.setItem('token_type', tokenType.value)
      storage.setItem('user', JSON.stringify(user.value))

      // ✅ cargar dept name para UI
      await loadDepartmentName()

      return true
    } catch (err) {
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
      token.value = null
      tokenType.value = 'Bearer'
      user.value = null
      department.value = null

      storage.removeItem('token')
      storage.removeItem('token_type')
      storage.removeItem('user')
      storage.removeItem('department')
    }
  }

  function setUser(nextUser) {
    user.value = nextUser
    storage.setItem('user', JSON.stringify(user.value))
  }

  async function refreshToken() {
    if (!token.value) return false

    try {
      const { data } = await apiClient.post('/admin/refresh')

      const nextToken = data.access_token || data.token
      if (!nextToken) return false

      token.value = nextToken
      tokenType.value = data.token_type || 'Bearer'
      storage.setItem('token', token.value)
      storage.setItem('token_type', tokenType.value)
      return true
    } catch {
      return false
    }
  }

  return {
    user,
    token,
    tokenType,
    department,
    isAuthenticated,

    isAdmin,
    isHead,
    canAddUsers,
    canViewGeneralPoa,

    departmentId,
    departmentName,

    login,
    logout,
    setUser,
    loadDepartmentName,
    refreshToken,
  }
})
