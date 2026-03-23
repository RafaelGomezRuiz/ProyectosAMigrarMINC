import { defineStore } from 'pinia'
import { ref } from 'vue'
import apiClient from '../api/axios'

function parseApiError(e, fallback) {
  const data = e?.response?.data
  if (typeof data?.message === 'string') return data.message
  const errors = data?.errors
  if (errors && typeof errors === 'object') {
    const key = Object.keys(errors)[0]
    if (key && Array.isArray(errors[key]) && errors[key][0]) return String(errors[key][0])
  }
  return fallback
}

export const useFeriaLocationsStore = defineStore('feriaLocations', () => {
  const fairs = ref([])
  const pavilions = ref([])
  const stands = ref([])
  const mapZones = ref([])
  const mapEvents = ref([])

  const loadingFairs = ref(false)
  const loadingPavilions = ref(false)
  const loadingStands = ref(false)
  const loadingMapZones = ref(false)
  const loadingMapEvents = ref(false)
  const saving = ref(false)
  const deleting = ref(false)

  const error = ref('')
  const success = ref('')

  function clearMessages() {
    error.value = ''
    success.value = ''
  }

  async function fetchFairs(params = {}) {
    loadingFairs.value = true
    error.value = ''
    try {
      const { data } = await apiClient.get('/admin/fairs', { params })
      fairs.value = Array.isArray(data) ? data : []
      return fairs.value
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo cargar ferias.')
      throw e
    } finally {
      loadingFairs.value = false
    }
  }

  async function createFair(payload) {
    clearMessages(); saving.value = true
    try {
      const { data } = await apiClient.post('/admin/fairs', payload)
      success.value = 'Feria creada.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo crear la feria.')
      throw e
    } finally { saving.value = false }
  }

  async function updateFair(id, payload) {
    clearMessages(); saving.value = true
    try {
      const { data } = await apiClient.patch(`/admin/fairs/${id}`, payload)
      success.value = 'Feria actualizada.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo actualizar la feria.')
      throw e
    } finally { saving.value = false }
  }

  async function deleteFair(id) {
    clearMessages(); deleting.value = true
    try {
      const { data } = await apiClient.delete(`/admin/fairs/${id}`)
      success.value = data?.message || 'Feria eliminada.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo eliminar la feria.')
      throw e
    } finally { deleting.value = false }
  }

  async function fetchPavilions(params = {}) {
    loadingPavilions.value = true
    error.value = ''
    try {
      const { data } = await apiClient.get('/admin/pavilions', { params })
      pavilions.value = Array.isArray(data) ? data : []
      return pavilions.value
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo cargar pabellones.')
      throw e
    } finally { loadingPavilions.value = false }
  }

  async function createPavilion(payload) {
    clearMessages(); saving.value = true
    try {
      const { data } = await apiClient.post('/admin/pavilions', payload)
      success.value = 'Pabellón creado.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo crear el pabellón.')
      throw e
    } finally { saving.value = false }
  }

  async function updatePavilion(id, payload) {
    clearMessages(); saving.value = true
    try {
      const { data } = await apiClient.patch(`/admin/pavilions/${id}`, payload)
      success.value = 'Pabellón actualizado.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo actualizar el pabellón.')
      throw e
    } finally { saving.value = false }
  }

  async function deletePavilion(id) {
    clearMessages(); deleting.value = true
    try {
      const { data } = await apiClient.delete(`/admin/pavilions/${id}`)
      success.value = data?.message || 'Pabellón eliminado.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo eliminar el pabellón.')
      throw e
    } finally { deleting.value = false }
  }

  async function fetchStands(params = {}) {
    loadingStands.value = true
    error.value = ''
    try {
      const { data } = await apiClient.get('/admin/stands', { params })
      stands.value = Array.isArray(data) ? data : []
      return stands.value
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo cargar stands.')
      throw e
    } finally { loadingStands.value = false }
  }

  async function createStand(payload) {
    clearMessages(); saving.value = true
    try {
      const { data } = await apiClient.post('/admin/stands', payload)
      success.value = 'Stand creado.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo crear el stand.')
      throw e
    } finally { saving.value = false }
  }

  async function updateStand(id, payload) {
    clearMessages(); saving.value = true
    try {
      const { data } = await apiClient.patch(`/admin/stands/${id}`, payload)
      success.value = 'Stand actualizado.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo actualizar el stand.')
      throw e
    } finally { saving.value = false }
  }

  async function deleteStand(id) {
    clearMessages(); deleting.value = true
    try {
      const { data } = await apiClient.delete(`/admin/stands/${id}`)
      success.value = data?.message || 'Stand eliminado.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo eliminar el stand.')
      throw e
    } finally { deleting.value = false }
  }

  async function fetchMapZones(params = {}) {
    loadingMapZones.value = true
    error.value = ''
    try {
      const { data } = await apiClient.get('/admin/map-zones', { params })
      mapZones.value = Array.isArray(data) ? data : []
      return mapZones.value
    } catch (e) {
      error.value = parseApiError(e, 'No se pudieron cargar las zonas del mapa.')
      throw e
    } finally {
      loadingMapZones.value = false
    }
  }

  async function createMapZone(payload) {
    clearMessages(); saving.value = true
    try {
      const { data } = await apiClient.post('/admin/map-zones', payload)
      success.value = 'Zona del mapa creada.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo crear la zona del mapa.')
      throw e
    } finally { saving.value = false }
  }

  async function updateMapZone(id, payload) {
    clearMessages(); saving.value = true
    try {
      const { data } = await apiClient.patch(`/admin/map-zones/${id}`, payload)
      success.value = 'Zona del mapa actualizada.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo actualizar la zona del mapa.')
      throw e
    } finally { saving.value = false }
  }

  async function deleteMapZone(id) {
    clearMessages(); deleting.value = true
    try {
      const { data } = await apiClient.delete(`/admin/map-zones/${id}`)
      success.value = data?.message || 'Zona del mapa eliminada.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo eliminar la zona del mapa.')
      throw e
    } finally { deleting.value = false }
  }

  async function fetchMapEvents(params = {}) {
    loadingMapEvents.value = true
    error.value = ''
    try {
      const { data } = await apiClient.get('/admin/map-events', { params })
      mapEvents.value = Array.isArray(data) ? data : []
      return mapEvents.value
    } catch (e) {
      error.value = parseApiError(e, 'No se pudieron cargar los eventos del mapa.')
      throw e
    } finally {
      loadingMapEvents.value = false
    }
  }

  async function createMapEvent(payload) {
    clearMessages(); saving.value = true
    try {
      const { data } = await apiClient.post('/admin/map-events', payload)
      success.value = 'Evento del mapa creado.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo crear el evento del mapa.')
      throw e
    } finally { saving.value = false }
  }

  async function updateMapEvent(id, payload) {
    clearMessages(); saving.value = true
    try {
      const { data } = await apiClient.patch(`/admin/map-events/${id}`, payload)
      success.value = 'Evento del mapa actualizado.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo actualizar el evento del mapa.')
      throw e
    } finally { saving.value = false }
  }

  async function deleteMapEvent(id) {
    clearMessages(); deleting.value = true
    try {
      const { data } = await apiClient.delete(`/admin/map-events/${id}`)
      success.value = data?.message || 'Evento del mapa eliminado.'
      return data
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo eliminar el evento del mapa.')
      throw e
    } finally { deleting.value = false }
  }

  return {
    fairs, pavilions, stands, mapZones, mapEvents,
    loadingFairs, loadingPavilions, loadingStands, loadingMapZones, loadingMapEvents, saving, deleting,
    error, success, clearMessages,
    fetchFairs, createFair, updateFair, deleteFair,
    fetchPavilions, createPavilion, updatePavilion, deletePavilion,
    fetchStands, createStand, updateStand, deleteStand,
    fetchMapZones, createMapZone, updateMapZone, deleteMapZone,
    fetchMapEvents, createMapEvent, updateMapEvent, deleteMapEvent,
  }
})
