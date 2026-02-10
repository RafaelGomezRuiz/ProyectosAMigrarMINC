import { defineStore } from 'pinia'
import apiClient from '../api/axios'

function parsePayload(data) {
  if (Array.isArray(data)) return { items: data, total: data.length }
  if (data && Array.isArray(data.data)) {
    return { items: data.data, total: Number(data.total ?? data.data.length) }
  }
  return { items: [], total: 0 }
}

export const usePoasStore = defineStore('poas', {
  state: () => ({
    poas: [],
    totalRecords: 0,
    isLoading: false,

    // paging/search
    search: '',
    rows: 10,
    page: 1,
    first: 0,
  }),

  actions: {
    resetPaging() {
      this.page = 1
      this.first = 0
    },

    setPagingFromEvent(evt) {
      this.first = evt.first
      this.rows = evt.rows
      this.page = Math.floor(evt.first / evt.rows) + 1
    },

    async fetchPOAs() {
      this.isLoading = true
      try {
        const { data } = await apiClient.get('/admin/poas', {
          params: {
            per_page: this.rows,
            page: this.page,
            search: this.search || undefined,
          },
        })
        const { items, total } = parsePayload(data)
        this.poas = items
        this.totalRecords = total
      } finally {
        this.isLoading = false
      }
    },

    async createPOA(payload) {
      const { data } = await apiClient.post('/admin/poas', payload)
      return data
    },

    async updatePOA(id, payload) {
      const { data } = await apiClient.put(`/admin/poas/${id}`, payload)
      return data
    },

    async deletePOA(id) {
      await apiClient.delete(`/admin/poas/${id}`)
    },
  },
})
