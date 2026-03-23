import { defineStore } from 'pinia'
import { ref } from 'vue'
import apiClient from '../api/axios'

function firstValidationMessage(e, fallback) {
  const apiMessage = e?.response?.data?.message
  const validation = e?.response?.data?.errors
  const firstField = validation && typeof validation === 'object' ? Object.keys(validation)[0] : null
  const firstMsg = firstField && Array.isArray(validation[firstField]) ? validation[firstField][0] : null
  return apiMessage || firstMsg || fallback
}

export const useFeriaBonusStore = defineStore('feriaBonus', () => {
  const points = ref([])
  const participants = ref([])
  const scans = ref([])
  const statusResponse = ref(null)
  const lastScanResponse = ref(null)
  const selectedUserId = ref(null)

  const loadingPoints = ref(false)
  const loadingParticipants = ref(false)
  const loadingScans = ref(false)
  const loadingStatus = ref(false)
  const submittingScan = ref(false)
  const creatingParticipant = ref(false)
  const savingParticipant = ref(false)
  const deletingParticipant = ref(false)
  const savingPoint = ref(false)
  const deletingPoint = ref(false)
  const loadingRolePermissions = ref(false)
  const savingRolePermissions = ref(false)
  const rolePermissions = ref({})
  const availablePermissions = ref([])

  const error = ref('')
  const success = ref('')

  function clearMessages() {
    error.value = ''
    success.value = ''
  }

  function setSelectedUserId(userId) {
    selectedUserId.value = userId ? Number(userId) : null
  }

  async function fetchPoints(filters = {}) {
    loadingPoints.value = true
    error.value = ''
    try {
      const params = { active_only: (filters.active_only ?? true) ? 1 : 0 }
      if (filters.fair_id !== undefined && filters.fair_id !== null && filters.fair_id !== '') {
        params.fair_id = Number(filters.fair_id)
      }
      if (filters.pavilion_id !== undefined && filters.pavilion_id !== null && filters.pavilion_id !== '') {
        params.pavilion_id = Number(filters.pavilion_id)
      }
      if (filters.stand_id !== undefined && filters.stand_id !== null && filters.stand_id !== '') {
        params.stand_id = Number(filters.stand_id)
      }
      if (filters.type !== undefined) params.type = filters.type
      else params.type = 'BONUS'
      const { data } = await apiClient.get('/admin/scan-points', { params })
      points.value = Array.isArray(data) ? data : []
      return points.value
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudieron cargar los puntos de escaneo.')
      throw e
    } finally {
      loadingPoints.value = false
    }
  }

  async function createScanPoint(payload) {
    clearMessages(); savingPoint.value = true
    try {
      const { data } = await apiClient.post('/admin/scan-points', payload)
      success.value = 'Punto de escaneo creado.'
      return data
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudo crear el punto de escaneo.')
      throw e
    } finally { savingPoint.value = false }
  }

  async function updateScanPoint(id, payload) {
    clearMessages(); savingPoint.value = true
    try {
      const { data } = await apiClient.patch(`/admin/scan-points/${id}`, payload)
      success.value = 'Punto de escaneo actualizado.'
      return data
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudo actualizar el punto de escaneo.')
      throw e
    } finally { savingPoint.value = false }
  }

  async function deleteScanPoint(id) {
    clearMessages(); deletingPoint.value = true
    try {
      const { data } = await apiClient.delete(`/admin/scan-points/${id}`)
      success.value = data?.message || 'Punto de escaneo eliminado.'
      return data
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudo eliminar el punto de escaneo.')
      throw e
    } finally { deletingPoint.value = false }
  }

  async function fetchParticipants(search = '') {
    loadingParticipants.value = true
    error.value = ''
    try {
      const { data } = await apiClient.get('/admin/bonus/users', {
        params: { search: search || undefined, limit: 50 },
      })
      participants.value = Array.isArray(data) ? data : []
      return participants.value
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudo cargar la lista de usuarios.')
      throw e
    } finally {
      loadingParticipants.value = false
    }
  }

  async function createParticipant(payload) {
    clearMessages(); creatingParticipant.value = true
    try {
      const { data } = await apiClient.post('/admin/bonus/users', {
        first_name: payload.first_name || null,
        last_name: payload.last_name || null,
        name: payload.name || null,
        email: payload.email,
        phone: payload.phone || null,
        avatar_url: payload.avatar_url || null,
        password: payload.password,
        password_confirmation: payload.password_confirmation,
        bonus_status: payload.bonus_status || 'PENDING',
      })
      success.value = 'Usuario registrado correctamente.'
      selectedUserId.value = data?.id ? Number(data.id) : selectedUserId.value
      return data
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudo registrar el usuario.')
      throw e
    } finally { creatingParticipant.value = false }
  }

  async function updateParticipant(id, payload) {
    clearMessages(); savingParticipant.value = true
    try {
      const { data } = await apiClient.patch(`/admin/bonus/users/${id}`, payload)
      success.value = 'Usuario actualizado correctamente.'
      if (selectedUserId.value === Number(id)) {
        selectedUserId.value = Number(id)
      }
      return data
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudo actualizar el usuario.')
      throw e
    } finally { savingParticipant.value = false }
  }

  async function updateParticipantRole(id, role) {
    clearMessages(); savingParticipant.value = true
    try {
      const { data } = await apiClient.patch(`/admin/bonus/users/${id}`, { role })
      success.value = 'Rol del usuario actualizado.'
      return data
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudo actualizar el rol del usuario.')
      throw e
    } finally { savingParticipant.value = false }
  }

  async function fetchRolePermissions() {
    loadingRolePermissions.value = true
    error.value = ''
    try {
      const { data } = await apiClient.get('/admin/feria/role-permissions')
      rolePermissions.value = data?.roles && typeof data.roles === 'object' ? data.roles : {}
      availablePermissions.value = Array.isArray(data?.permissions) ? data.permissions : []
      return data
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudieron cargar los permisos por rol.')
      throw e
    } finally {
      loadingRolePermissions.value = false
    }
  }

  async function updateRolePermissions(role, permissions) {
    clearMessages(); savingRolePermissions.value = true
    try {
      const { data } = await apiClient.put(`/admin/feria/role-permissions/${role}`, { permissions })
      rolePermissions.value = data?.roles && typeof data.roles === 'object' ? data.roles : rolePermissions.value
      if (Array.isArray(data?.permissions)) {
        rolePermissions.value = { ...rolePermissions.value, [role]: data.permissions }
      }
      success.value = data?.message || 'Permisos actualizados.'
      return data
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudieron actualizar los permisos del rol.')
      throw e
    } finally {
      savingRolePermissions.value = false
    }
  }

  async function deleteParticipant(id) {
    clearMessages(); deletingParticipant.value = true
    try {
      const { data } = await apiClient.delete(`/admin/bonus/users/${id}`)
      success.value = data?.message || 'Usuario eliminado.'
      if (selectedUserId.value === Number(id)) {
        selectedUserId.value = null
        statusResponse.value = null
      }
      return data
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudo eliminar el usuario.')
      throw e
    } finally { deletingParticipant.value = false }
  }

  async function fetchScans(filters = {}) {
    loadingScans.value = true
    error.value = ''
    try {
      const { data } = await apiClient.get('/admin/bonus/scans', {
        params: {
          user_id: filters.user_id || undefined,
          result: filters.result || undefined,
          limit: filters.limit || 50,
        },
      })
      scans.value = Array.isArray(data) ? data : []
      return scans.value
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudo cargar el historial de escaneos.')
      throw e
    } finally { loadingScans.value = false }
  }

  async function fetchStatus(userId = selectedUserId.value) {
    error.value = ''
    if (!userId) {
      error.value = 'Debes seleccionar un usuario.'
      return null
    }
    loadingStatus.value = true
    try {
      const { data } = await apiClient.get('/admin/bonus/status', { params: { user_id: userId } })
      statusResponse.value = data
      selectedUserId.value = Number(userId)
      return data
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudo consultar el estado del usuario.')
      throw e
    } finally { loadingStatus.value = false }
  }

  async function submitScan(payload) {
    clearMessages(); submittingScan.value = true
    try {
      const { data } = await apiClient.post('/admin/bonus/scan', {
        user_id: Number(payload.user_id),
        code: String(payload.code || '').trim(),
        device_hash: payload.device_hash || null,
      })
      lastScanResponse.value = data
      success.value = data?.message || 'Escaneo procesado.'
      if (payload.user_id) await fetchStatus(payload.user_id)
      return data
    } catch (e) {
      error.value = firstValidationMessage(e, 'No se pudo registrar el escaneo.')
      throw e
    } finally { submittingScan.value = false }
  }

  return {
    points, participants, scans, statusResponse, lastScanResponse, selectedUserId,
    loadingPoints, loadingParticipants, loadingScans, loadingStatus, submittingScan,
    creatingParticipant, savingParticipant, deletingParticipant, savingPoint, deletingPoint,
    loadingRolePermissions, savingRolePermissions, rolePermissions, availablePermissions,
    error, success,
    clearMessages, setSelectedUserId,
    fetchPoints, createScanPoint, updateScanPoint, deleteScanPoint,
    fetchParticipants, createParticipant, updateParticipant, deleteParticipant,
    updateParticipantRole,
    fetchRolePermissions, updateRolePermissions,
    fetchScans, fetchStatus, submitScan,
  }
})
