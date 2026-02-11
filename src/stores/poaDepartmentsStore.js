import { defineStore } from 'pinia'
import apiClient from '../api/axios'
import { useAuthStore } from './authStore'

function normalizeList(data) {
  return Array.isArray(data) ? data : (data?.data ?? [])
}

export const usePoaDepartmentsStore = defineStore('poaDepartments', {
  state: () => ({
    poaDepartments: [],
    isLoading: false,

    allPoaDepartments: [],
    loadingAll: false,
  }),

  getters: {
    // ✅ para dropdowns: label amigable
    dropdownOptions(state) {
      return (state.allPoaDepartments || []).map((x) => ({
        id: x.id,
        // ejemplo: "2025 - Dirección TIC (v1)"
        label: `${x?.poa?.year ?? x?.poa_year ?? ''} - ${x?.department?.name ?? 'Depto'}${x?.version ? ` (v${x.version})` : ''}`,
        raw: x,
      }))
    },
  },

  actions: {
    async fetchByPoa(poaId) {
      const auth = useAuthStore()

      if (!poaId) {
        this.poaDepartments = []
        return
      }

      this.isLoading = true
      try {
        const { data } = await apiClient.get(`/admin/poas/${poaId}/departments`)
        let list = normalizeList(data)

        // ✅ Backend ya filtra, pero dejamos fallback front
        if (!auth.canViewGeneralPoa) {
          const deptId = auth.user?.department_id
          list = list.filter((x) => Number(x.department_id) === Number(deptId))
        }

        this.poaDepartments = list
      } finally {
        this.isLoading = false
      }
    },

    async createForPoa(poaId, payload) {
      const { data } = await apiClient.post(`/admin/poas/${poaId}/departments`, payload)
      return data
    },

    async updatePoaDepartment(id, payload) {
      const { data } = await apiClient.put(`/admin/poa-departments/${id}`, payload)
      return data
    },

    async deletePoaDepartment(id) {
      throw new Error(
        'DELETE /admin/poa-departments/{id} no está definido en api.php. Agrega la ruta si necesitas eliminar.'
      )
    },

    /**
     * ✅ fetchAll(): construye allPoaDepartments sin endpoint global
     * - Trae POAs
     * - Trae departments por POA en paralelo
     * - Aplana
     */
    async fetchAll(params = {}) {
      const auth = useAuthStore()

      this.loadingAll = true
      try {
        const { data: poaData } = await apiClient.get('/admin/poas', {
          params: { per_page: 200, ...params },
        })
        const poas = normalizeList(poaData)

        // paralelo (más rápido que for-await)
        const results = await Promise.all(
          poas
            .filter((p) => p?.id)
            .map(async (poa) => {
              const { data } = await apiClient.get(`/admin/poas/${poa.id}/departments`)
              let list = normalizeList(data)

              if (!auth.canViewGeneralPoa) {
                const deptId = auth.user?.department_id
                list = list.filter((x) => Number(x.department_id) === Number(deptId))
              }

              return list.map((x) => ({
                ...x,
                poa: x.poa ?? { id: poa.id, year: poa.year },
                poa_year: x.poa_year ?? poa.year,
              }))
            })
        )

        this.allPoaDepartments = results.flat()
      } finally {
        this.loadingAll = false
      }
    },
  },
})
