// stores/progressStore.js
import { defineStore } from 'pinia'
import apiClient from '@/api/axios'

export const useProgressStore = defineStore('progress', {
  state: () => ({
    progresses: [],
    currentTaskId: null,
    isLoading: false,
    error: null,

    // Para el formulario
    form: {
      period_type: 'monthly',
      period_value: '',
      physical_advance: 0,
      physical_target_this_period: null,
      financial_spent: 0,
      financial_target_this_period: null,
      comments: '',
      status: 'draft',
      evidences: [], // archivos temporales antes de subir
    },
  }),

  getters: {
    sortedProgresses: (state) => {
      return [...state.progresses].sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
    },
    approvedProgresses: (state) => {
      return state.progresses.filter(p => p.status === 'approved')
    },
    accumulatedPhysicalAdvance: (state) => {
      return state.approvedProgresses.reduce((sum, p) => sum + Number(p.physical_advance || 0), 0)
    },
  },

  actions: {
    resetForm() {
      this.form = {
        period_type: 'monthly',
        period_value: '',
        physical_advance: 0,
        physical_target_this_period: null,
        financial_spent: 0,
        financial_target_this_period: null,
        comments: '',
        status: 'draft',
        evidences: [],
      }
    },

    setCurrentTask(taskId) {
      this.currentTaskId = taskId
    },

    async fetchProgressesByTask(taskId) {
      if (!taskId) return

      this.isLoading = true
      this.error = null
      try {
        const { data } = await apiClient.get(`/admin/tasks/${taskId}/progresses`, {
          params: { with: 'evidences,reportedBy' }
        })
        this.progresses = Array.isArray(data) ? data : (data.data || [])
      } catch (err) {
        this.error = err.response?.data?.message || 'Error al cargar progresos'
        console.error(err)
      } finally {
        this.isLoading = false
      }
    },

    async createProgress(taskId, extraData = {}) {
      this.isLoading = true
      try {
        const formData = new FormData()

        // Campos normales
        Object.keys(this.form).forEach(key => {
          if (key !== 'evidences' && this.form[key] !== undefined && this.form[key] !== null) {
            formData.append(key, this.form[key])
          }
        })

        // Evidencias (múltiples)
        this.form.evidences.forEach((file, index) => {
          formData.append(`evidences[${index}]`, file)
        })

        // Merge con datos extra si los hay
        Object.entries(extraData).forEach(([k, v]) => {
          formData.append(k, v)
        })

        const { data } = await apiClient.post(`/admin/tasks/${taskId}/progresses`, formData, {
          headers: { 'Content-Type': 'multipart/form-data' }
        })

        // Refrescar lista
        await this.fetchProgressesByTask(taskId)
        this.resetForm()
        return data
      } catch (err) {
        this.error = err.response?.data?.message || 'Error al crear progreso'
        throw err
      } finally {
        this.isLoading = false
      }
    },

    async approveProgress(progressId) {
      try {
        const { data } = await apiClient.post(`/admin/progresses/${progressId}/approve`)
        // Actualizar lista local
        const idx = this.progresses.findIndex(p => p.id === progressId)
        if (idx !== -1) this.progresses[idx] = { ...this.progresses[idx], ...data }
        return data
      } catch (err) {
        console.error('Error aprobando progreso:', err)
        throw err
      }
    },

    // Puedes agregar rejectProgress, updateProgress, deleteProgress, etc.
  }
})