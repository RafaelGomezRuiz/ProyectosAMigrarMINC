import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/authStore';

// Vistas
import DashboardView from '../views/DashboardView.vue';
import LoginView     from '../views/LoginView.vue';

export const routes = [
  {
    path: '/login',
    name: 'Login',
    component: LoginView,
    meta: { requiresAuth: false }
  },
  {
    path: '/',
    name: 'Dashboard',
    component: DashboardView,
    meta: {
      label: 'Inicio',
      icon: 'pi pi-chart-line',
      description: 'Vista general y resultados en vivo',
      requiresAuth: true,
      // sin `roles` → cualquier usuario autenticado puede ver esta ruta
    }
  },
  {
    path: '/admin/albums',
    name: 'AdminAlbums',
    component: () => import('../views/AlbumsPhotosManager.vue'),
    meta: {
      label: 'Gestión de Fotos',
      icon: 'pi pi-images',
      description: 'Administrar álbumes y fotos',
      requiresAuth: true,
      // Sin roles → accesible para cualquier rol autenticado
    }
  },
  {
    path: '/usuarios',
    name: 'Usuarios',
    component: () => import('../views/UsuariosView.vue'),
    meta: {
      label: 'Gestión de Usuarios',
      icon: 'pi pi-users',
      description: 'Administrar usuarios del sistema',
      requiresAuth: true,
      roles: ['administrador'],   // sólo administradores
    }
  },
  {
    path: '/roles',
    name: 'Roles',
    component: () => import('../views/RolesView.vue'),
    meta: {
      label: 'Roles',
      icon: 'pi pi-shield',
      description: 'Administrar roles y permisos',
      requiresAuth: true,
      roles: ['administrador'],   // sólo administradores
    }
  },
];

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
});

// ─── Guardia global ────────────────────────────────────────────────────────
router.beforeEach((to, from, next) => {
  const auth = useAuthStore();

  // Hidrata token/usuario si el store arranca vacío
  if (!auth.token) {
    const t = localStorage.getItem('token');
    const u = localStorage.getItem('user');
    if (t) auth.token = t;
    if (u) auth.user = JSON.parse(u);
  }

  const needsAuth = to.meta.requiresAuth === true;

  if (needsAuth && !auth.isAuthenticated) {
    return next({ name: 'Login', query: { redirect: to.fullPath } });
  }

  if (to.name === 'Login' && auth.isAuthenticated) {
    return next({ name: 'Dashboard' });
  }

  // Verificar roles requeridos
  const requiredRoles = to.meta.roles;
  if (requiredRoles && requiredRoles.length > 0) {
    if (!auth.hasAnyRole(requiredRoles)) {
      // Sin permiso: redirigir al dashboard con mensaje
      return next({ name: 'Dashboard' });
    }
  }

  next();
});

export default router;

