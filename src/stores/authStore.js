import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import apiClient from '../api/axios';

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(localStorage.getItem('user') || 'null'));
  const token = ref(localStorage.getItem('token') || null);
  const tokenType = ref(localStorage.getItem('token_type') || 'Bearer');

  const isAuthenticated = computed(() => !!token.value);

  async function login(credentials) {
    try {
      // ❌ antes: /api/admin/login  → causaba /api/api/admin/login
      // ✔ ahora corregido:
      const { data } = await apiClient.post('/admin/login', credentials);

      token.value = data.access_token || data.token;
      tokenType.value = data.token_type || 'Bearer';
      user.value = data.user ?? null;

      localStorage.setItem('token', token.value);
      localStorage.setItem('token_type', tokenType.value);
      localStorage.setItem('user', JSON.stringify(user.value));

      return true;
    } catch (err) {
      console.error('Login error:', err);
      return false;
    }
  }

  async function logout(opts = {}) {
    const server = opts.server !== false;

    try {
      if (server && token.value) {
        await apiClient.post('/admin/logout');
      }
    } catch (e) {
      console.warn('API logout falló, limpiando local igualmente.', e);
    } finally {
      token.value = null;
      tokenType.value = 'Bearer';
      user.value = null;

      localStorage.removeItem('token');
      localStorage.removeItem('token_type');
      localStorage.removeItem('user');
    }
  }

  return { user, token, tokenType, isAuthenticated, login, logout };
});
