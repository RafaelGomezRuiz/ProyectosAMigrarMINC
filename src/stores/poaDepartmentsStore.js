import { defineStore } from 'pinia'
import apiClient from '../api/axios'
import { useAuthStore } from './authStore'

function normalizeList(data) {
  return Array.isArray(data) ? data : (data?.data ?? [])
}

export const usePoaDepartmentsStore = defineStore('poaDepartments', {
  state: () => ({
    // lista de poa_department para un POA específico (modal)
    poaDepartments: [],
    isLoading: false,

    // cache global para dropdown en Products (opcional)
    allPoaDepartments: [],
    loadingAll: false,
  }),

  actions: {
    /**
     * GET /admin/poas/{poa}/departments  ✅ existe
     * Fallback: si can_view_general_poa=false, filtra por department_id del usuario
     */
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

        // ✅ Fallback front (seguridad): solo mi depto si no puede ver general
        if (!auth.canViewGeneralPoa) {
          const deptId = auth.user?.department_id
          list = list.filter((x) => Number(x.department_id) === Number(deptId))
        }

        this.poaDepartments = list
      } finally {
        this.isLoading = false
      }
    },

    /**
     * POST /admin/poas/{poa}/departments ✅ existe
     * payload: { department_id, version?, estimated_budget?, approved_budget?, status? }
     */
    async createForPoa(poaId, payload) {
      const { data } = await apiClient.post(`/admin/poas/${poaId}/departments`, payload)
      return data
    },

    /**
     * PUT /admin/poa-departments/{poaDepartment} ✅ existe
     */
    async updatePoaDepartment(id, payload) {
      const { data } = await apiClient.put(`/admin/poa-departments/${id}`, payload)
      return data
    },

    /**
     * DELETE NO existe en tus rutas.
     * Para no “romper funcionalidad”, lo dejamos pero lanzamos error claro.
     * (Si luego agregas Route::delete('/poa-departments/{poaDepartment}', ...),
     *  este método ya funcionará.)
     */
    async deletePoaDepartment(id) {
      throw new Error(
        'DELETE /admin/poa-departments/{id} no está definido en api.php. Agrega la ruta si necesitas eliminar.'
      )
      // await apiClient.delete(`/admin/poa-departments/${id}`)
    },

    /**
     * ❗GET /admin/poa-departments NO existe.
     * Para conservar "fetchAll" sin perder funcionalidad:
     * - Carga POAs
     * - Por cada POA, carga sus departments
     * - Aplana y guarda en allPoaDepartments
     *
     * Esto es más pesado, pero es compatible con tu backend actual.
     * (Si luego creas GET /admin/poa-departments, puedes volver a la versión simple.)
     */
    async fetchAll(params = {}) {
      const auth = useAuthStore()

      this.loadingAll = true
      try {
        // 1) Traer POAs (usa paginación grande si quieres)
        const { data: poaData } = await apiClient.get('/admin/poas', {
          params: { per_page: 200, ...params },
        })
        const poas = normalizeList(poaData)

        // 2) Traer poaDepartments por POA
        const all = []
        for (const poa of poas) {
          const poaId = poa.id
          if (!poaId) continue

          const { data } = await apiClient.get(`/admin/poas/${poaId}/departments`)
          let list = normalizeList(data)

          // fallback permisos
          if (!auth.canViewGeneralPoa) {
            const deptId = auth.user?.department_id
            list = list.filter((x) => Number(x.department_id) === Number(deptId))
          }

          // (opcional) agrega campos del POA para labels
          list = list.map((x) => ({
            ...x,
            poa: x.poa ?? { id: poaId, year: poa.year },
            poa_year: x.poa_year ?? poa.year,
          }))

          all.push(...list)
        }

        this.allPoaDepartments = all
      } finally {
        this.loadingAll = false
      }
    },
  },
})
