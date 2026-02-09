import { defineStore } from 'pinia'
import { ref } from 'vue'
import apiClient from '../api/axios'

function parseLaravelIndexPayload(data) {
  if (Array.isArray(data)) return { items: data, total: data.length }
  if (data && Array.isArray(data.data)) return { items: data.data, total: Number(data.total ?? data.data.length) }
  return { items: [], total: 0 }
}

export const useUsersStore = defineStore('users', () => {
  const usuarios = ref([])
  const isLoading = ref(false)

  const search = ref('')
  const rows = ref(10)
  const totalRecords = ref(0)
  const page = ref(1)
  const first = ref(0)

  async function fetchUsuarios() {
    isLoading.value = true
    try {
      const { data } = await apiClient.get('/admin/usuarios', {
        params: {
          per_page: rows.value,
          page: page.value,
          search: search.value || undefined,
        },
      })
      const { items, total } = parseLaravelIndexPayload(data)
      usuarios.value = items
      totalRecords.value = total
    } finally {
      isLoading.value = false
    }
  }

  async function createUsuario(payload) {
    const { data } = await apiClient.post('/admin/usuarios', payload)
    return data
  }

  async function updateUsuario(id, payload) {
    const { data } = await apiClient.put(`/admin/usuarios/${id}`, payload)
    return data
  }

  async function deleteUsuario(id) {
    await apiClient.delete(`/admin/usuarios/${id}`)
  }

  async function changePassword(id, payload) {
    await apiClient.post(`/admin/usuarios/${id}/password`, payload)
  }

  function setPagingFromEvent(evt) {
    first.value = evt.first
    rows.value = evt.rows
    page.value = Math.floor(evt.first / evt.rows) + 1
  }

  function resetPaging() {
    page.value = 1
    first.value = 0
  }

  return {
    usuarios,
    isLoading,
    search,
    rows,
    totalRecords,
    page,
    first,
    fetchUsuarios,
    createUsuario,
    updateUsuario,
    deleteUsuario,
    changePassword,
    setPagingFromEvent,
    resetPaging,
  }
})
