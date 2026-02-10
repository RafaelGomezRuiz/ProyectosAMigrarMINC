import { defineStore } from 'pinia'
import apiClient from '../api/axios'

function parsePayload(data) {
  if (Array.isArray(data)) return { items: data, total: data.length }
  if (data && Array.isArray(data.data)) {
    return { items: data.data, total: Number(data.total ?? data.data.length) }
  }
  return { items: [], total: 0 }
}

export const useTasksStore = defineStore('tasks', {
  state: () => ({
    tasks: [],
    totalRecords: 0,
    isLoading: false,

    search: '',
    activityId: null,
    type: null,
  }),

  actions: {
    setActivity(activityId) {
      this.activityId = activityId ?? null
    },

    setSearch(value) {
      this.search = value ?? ''
    },

    setType(value) {
      this.type = value ?? null
    },

    async fetchTasks() {
      this.isLoading = true
      try {
        const { data } = await apiClient.get('/admin/tasks', {
          params: {
            search: this.search || undefined,
            activity_id: this.activityId || undefined,
            type: this.type || undefined,
          },
        })
        const { items, total } = parsePayload(data)
        this.tasks = items
        this.totalRecords = total
      } finally {
        this.isLoading = false
      }
    },

    async createTask(payload) {
      const { data } = await apiClient.post('/admin/tasks', payload)
      return data
    },

    async updateTask(id, payload) {
      const { data } = await apiClient.put(`/admin/tasks/${id}`, payload)
      return data
    },

    async deleteTask(id) {
      await apiClient.delete(`/admin/tasks/${id}`)
    },
  },
})
