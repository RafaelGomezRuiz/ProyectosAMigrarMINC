import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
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

  const departmentOptions = computed(() =>
    departments.value.map(d => ({
      label: `${d.name}${d.code ? ` (${d.code})` : ''}`,
      value: d.id,
      raw: d,
    }))
  )

  return { departments, departmentOptions, isLoading, fetchDepartments }
})
