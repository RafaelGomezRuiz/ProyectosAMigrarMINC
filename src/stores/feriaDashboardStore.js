import { defineStore } from 'pinia'
import { ref } from 'vue'
import apiClient from '../api/axios'

function parseApiError(e, fallback) {
  const data = e?.response?.data
  if (typeof data?.message === 'string' && data.message) return data.message
  return fallback
}

export const useFeriaDashboardStore = defineStore('feriaDashboard', () => {
  const overview = ref(null)
  const hourly = ref([])
  const pavilionFlow = ref([])
  const antiFraud = ref(null)
  const live = ref([])

  const loading = ref(false)
  const error = ref('')
  const lastLoadedAt = ref(null)

  async function load(filters = {}) {
    loading.value = true
    error.value = ''
    const params = {
      date: filters.date || undefined,
      fair_id: filters.fair_id || undefined,
    }

    try {
      const [overviewRes, hourlyRes, pavilionRes, antiFraudRes, liveRes] = await Promise.all([
        apiClient.get('/admin/feria/dashboard/overview', { params }),
        apiClient.get('/admin/feria/dashboard/hourly', { params }),
        apiClient.get('/admin/feria/dashboard/pavilion-flow', { params }),
        apiClient.get('/admin/feria/dashboard/anti-fraud', { params }),
        apiClient.get('/admin/feria/dashboard/live', { params }),
      ])

      overview.value = overviewRes.data || null
      hourly.value = Array.isArray(hourlyRes.data?.series) ? hourlyRes.data.series : []
      pavilionFlow.value = Array.isArray(pavilionRes.data?.rows) ? pavilionRes.data.rows : []
      antiFraud.value = antiFraudRes.data || null
      live.value = Array.isArray(liveRes.data?.rows) ? liveRes.data.rows : []
      lastLoadedAt.value = new Date().toISOString()
      return true
    } catch (e) {
      error.value = parseApiError(e, 'No se pudo cargar el dashboard de feria.')
      throw e
    } finally {
      loading.value = false
    }
  }

  return {
    overview,
    hourly,
    pavilionFlow,
    antiFraud,
    live,
    loading,
    error,
    lastLoadedAt,
    load,
  }
})
