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

    // UI state
    search: '',
    rows: 10,
    page: 1,
    first: 0,

    // ✅ filtros “contextuales” (opcionales pero útiles)
    poaId: null,
    poaDepartmentId: null,
    departmentId: null,
    year: null,
    strategicObjectiveId: null,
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

    // ✅ Setter rápido: cuando vienes de /products?poa_department_id=xx
    setContextFilters({
      poa_id,
      poa_department_id,
      department_id,
      year,
      strategic_objective_id,
    } = {}) {
      this.poaId = poa_id ?? this.poaId
      this.poaDepartmentId = poa_department_id ?? this.poaDepartmentId
      this.departmentId = department_id ?? this.departmentId
      this.year = year ?? this.year
      this.strategicObjectiveId = strategic_objective_id ?? this.strategicObjectiveId
    },

    /**
     * ✅ fetchProducts(extraParams)
     * - Mantiene paginación/search del store
     * - Permite pasar filtros extra: poa_department_id, poa_id, year, etc.
     */
    async fetchProducts(extraParams = {}) {
      this.isLoading = true
      try {
        const params = {
          per_page: this.rows,
          page: this.page,
          search: this.search || undefined,

          // ✅ filtros desde state (si están seteados)
          poa_id: this.poaId ?? undefined,
          poa_department_id: this.poaDepartmentId ?? undefined,
          department_id: this.departmentId ?? undefined,
          year: this.year ?? undefined,
          strategic_objective_id: this.strategicObjectiveId ?? undefined,

          // ✅ filtros directos (tienen prioridad)
          ...extraParams,
        }

        // Limpieza (evita mandar null)
        Object.keys(params).forEach((k) => {
          if (params[k] === null || params[k] === '') delete params[k]
        })

        const { data } = await apiClient.get('/admin/products', { params })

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
