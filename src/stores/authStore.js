import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import apiClient from '../api/axios'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(localStorage.getItem('user') || 'null'))
  const token = ref(localStorage.getItem('token') || null)
  const tokenType = ref(localStorage.getItem('token_type') || 'Bearer')

  // dept info (para mostrar nombre)
  const department = ref(JSON.parse(localStorage.getItem('department') || 'null'))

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
      localStorage.removeItem('department')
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
      localStorage.setItem('department', JSON.stringify(department.value))
    } catch (e) {
      // fallback sin romper el login
      department.value = { id: departmentId.value, name: `Dept #${departmentId.value}` }
      localStorage.setItem('department', JSON.stringify(department.value))
    }
  }

  async function login(credentials) {
    try {
      const { data } = await apiClient.post('/admin/login', credentials)

      token.value = data.access_token || data.token
      tokenType.value = data.token_type || 'Bearer'
      user.value = data.user ?? null

      localStorage.setItem('token', token.value)
      localStorage.setItem('token_type', tokenType.value)
      localStorage.setItem('user', JSON.stringify(user.value))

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

      localStorage.removeItem('token')
      localStorage.removeItem('token_type')
      localStorage.removeItem('user')
      localStorage.removeItem('department')
    }
  }

  function setUser(nextUser) {
    user.value = nextUser
    localStorage.setItem('user', JSON.stringify(user.value))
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
  }
})
