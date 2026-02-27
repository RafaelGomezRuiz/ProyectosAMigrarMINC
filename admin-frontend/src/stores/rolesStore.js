import { defineStore } from 'pinia';
import { ref } from 'vue';
import apiClient from '../api/axios';

export const useRolesStore = defineStore('roles', () => {
  const items = ref([]);
  const isLoading = ref(false);

  async function fetchRoles() {
    isLoading.value = true;
    try {
      const { data } = await apiClient.get('/admin/roles');
      items.value = Array.isArray(data) ? data : (data.data ?? []);
    } finally {
      isLoading.value = false;
    }
  }

  async function createRole(payload) {
    const { data } = await apiClient.post('/admin/roles', payload);
    return data;
  }

  async function updateRole(id, payload) {
    const { data } = await apiClient.put(`/admin/roles/${id}`, payload);
    return data;
  }

  async function deleteRole(id) {
    await apiClient.delete(`/admin/roles/${id}`);
  }

  return {
    items,
    isLoading,
    fetchRoles,
    createRole,
    updateRole,
    deleteRole,
  };
});
