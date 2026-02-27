import { defineStore } from 'pinia';
import { ref } from 'vue';
import apiClient from '../api/axios';

export const useUsersStore = defineStore('users', () => {
  const items = ref([]);
  const totalRecords = ref(0);
  const isLoading = ref(false);

  // ─── Fetch paginado ──────────────────────────────────────────────────────────
  async function fetchUsers({ page = 1, perPage = 10, search = '' } = {}) {
    isLoading.value = true;
    try {
      const { data } = await apiClient.get('/admin/usuarios', {
        params: {
          per_page: perPage,
          page,
          search: search || undefined,
        },
      });

      if (Array.isArray(data)) {
        items.value = data;
        totalRecords.value = data.length;
      } else if (data && Array.isArray(data.data)) {
        items.value = data.data;
        totalRecords.value = Number(data.total ?? data.data.length);
      } else {
        items.value = [];
        totalRecords.value = 0;
      }
    } finally {
      isLoading.value = false;
    }
  }

  // ─── CRUD ────────────────────────────────────────────────────────────────────
  async function createUser(payload) {
    const { data } = await apiClient.post('/admin/usuarios', payload);
    return data;
  }

  async function updateUser(id, payload) {
    const { data } = await apiClient.put(`/admin/usuarios/${id}`, payload);
    return data;
  }

  async function deleteUser(id) {
    await apiClient.delete(`/admin/usuarios/${id}`);
  }

  async function changePassword(id, password, passwordConfirmation) {
    const { data } = await apiClient.post(`/admin/usuarios/${id}/password`, {
      password,
      password_confirmation: passwordConfirmation,
    });
    return data;
  }

  return {
    items,
    totalRecords,
    isLoading,
    fetchUsers,
    createUser,
    updateUser,
    deleteUser,
    changePassword,
  };
});
