import { defineStore } from 'pinia'
import { ref } from 'vue'
import apiClient from '../api/axios'

export const useDepartmentsStore = defineStore('departments', () => {
  const departments = ref([])
  const isLoading = ref(false)

  async function fetchDepartments() {
    isLoading.value = true
    try {
      const { data } = await apiClient.get('/admin/departments')
      departments.value = Array.isArray(data) ? data : (data?.data ?? [])
    } finally {
      isLoading.value = false
    }
  }

  return { departments, isLoading, fetchDepartments }
})
