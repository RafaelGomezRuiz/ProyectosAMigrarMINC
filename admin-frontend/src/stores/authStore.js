import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import apiClient from '../api/axios';

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(localStorage.getItem('user') || 'null'));
  const token = ref(localStorage.getItem('token') || null);
  const tokenType = ref(localStorage.getItem('token_type') || 'Bearer');

  const isAuthenticated = computed(() => !!token.value);

  /** Slugs de roles que tiene el usuario actual */
  const userRoles = computed(() =>
    (user.value?.roles ?? []).map(r => r.slug)
  );

  /** ¿Tiene el usuario exactamente este rol (por slug)? */
  function hasRole(slug) {
    return userRoles.value.includes(slug);
  }

  /** ¿Tiene alguno de los roles dados? */
  function hasAnyRole(slugs) {
    return slugs.some(s => userRoles.value.includes(s));
  }

  const isAdmin = computed(() => hasRole('administrador'));

  async function login(credentials) {
    try {
      const { data } = await apiClient.post('/admin/login', credentials);
      token.value = data.access_token || data.token;
      tokenType.value = data.token_type || 'Bearer';
      user.value = data.user ?? null;

      localStorage.setItem('token', token.value);
      localStorage.setItem('token_type', tokenType.value);
      localStorage.setItem('user', JSON.stringify(user.value));

      return !!token.value;
    } catch (err) {
      console.error('Login error:', err);
      return false;
    }
  }

  /** @param {{server?: boolean}} [opts] */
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

  /** Refresca los datos del usuario desde /admin/me (actualiza roles) */
  async function refreshUser() {
    try {
      const { data } = await apiClient.get('/admin/me');
      user.value = data;
      localStorage.setItem('user', JSON.stringify(data));
    } catch (e) {
      console.warn('refreshUser falló:', e);
    }
  }

  return {
    user, token, tokenType,
    isAuthenticated, isAdmin,
    userRoles, hasRole, hasAnyRole,
    login, logout, refreshUser,
  };
});
