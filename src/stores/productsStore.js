import { defineStore } from 'pinia'
import apiClient from '../api/axios'

function parsePayload(data) {
  if (Array.isArray(data)) return { items: data, total: data.length }
  if (data && Array.isArray(data.data)) {
    return { items: data.data, total: Number(data.total ?? data.data.length) }
  }
  return { items: [], total: 0 }
}

export const useProductsStore = defineStore('products', {
  state: () => ({
    products: [],
    totalRecords: 0,
    isLoading: false,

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

    async fetchProducts() {
      this.isLoading = true
      try {
        const { data } = await apiClient.get('/admin/products', {
          params: {
            per_page: this.rows,
            page: this.page,
            search: this.search || undefined,
          },
        })
        const { items, total } = parsePayload(data)
        this.products = items
        this.totalRecords = total
      } finally {
        this.isLoading = false
      }
    },

    async createProduct(payload) {
      const { data } = await apiClient.post('/admin/products', payload)
      return data
    },

    async updateProduct(id, payload) {
      const { data } = await apiClient.put(`/admin/products/${id}`, payload)
      return data
    },

    async deleteProduct(id) {
      await apiClient.delete(`/admin/products/${id}`)
    },
  },
})
