import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/authStore';

// Vistas principales
import DashboardView from '../views/DashboardView.vue';
import LoginView from '../views/LoginView.vue';

/* ============================================================
   DEFINICIÓN DE RUTAS
   Ordenadas por módulos y con metadatos homogéneos
============================================================ */
export const routes = [
  // --- Autenticación ---
  {
    path: '/login',
    name: 'Login',
    component: LoginView,
    meta: { requiresAuth: false }
  },

  // --- Dashboard ---
  {
    path: '/',
    name: 'Dashboard',
    component: DashboardView,
    meta: {
      label: 'Inicio',
      icon: 'pi pi-chart-line',
      description: 'Vista general y resultados en vivo',
      requiresAuth: true
    }
  },

  // --- Gestión POA / Institucional ---
  {
    path: '/POA',
    name: 'POA',
    component: () => import('../views/POA.vue'),
    meta: {
      label: 'Gestión de POA',
      icon: 'pi pi-chart-pie',
      description: 'Gestión de POA institucional',
      requiresAuth: true
    }
  },
    {
    path: '/Departamentos',
    name: 'Departamentos',
    component: () => import('../views/DepartmentPOAView.vue'),
    meta: {
      label: 'Gestión de Departamentos',
      icon: 'pi pi-chart-pie',
      description: 'Gestión de departamentos institucional',
      requiresAuth: true
    }
  },
  {
    path: '/StrategicAxis',
    name: 'StrategicAxis',
    component: () => import('../views/StrategicAxis.vue'),
    meta: {
      label: 'Gestión de Ejes Estratégicos',
      icon: 'pi pi-sitemap',
      description: 'Administración de ejes estratégicos',
      requiresAuth: true
    }
  },
  {
    path: '/StrategicObjectives',
    name: 'StrategicObjectives',
    component: () => import('../views/StrategicObjectives.vue'),
    meta: {
      label: 'Gestión de Objetivos Estratégicos',
      icon: 'pi pi-bullseye',
      description: 'Administración de objetivos estratégicos',
      requiresAuth: true
    }
  },
  {
    path: '/Products',
    name: 'Products',
    component: () => import('../views/Products.vue'),
    meta: {
      label: 'Gestión de Productos',
      icon: 'pi pi-check-square',
      description: 'Administración de productos',
      requiresAuth: true
    }
  },
  {
    path: '/Activities',
    name: 'Activities',
    component: () => import('../views/Activities.vue'),
    meta: {
      label: 'Gestión de Actividades',
      icon: 'pi pi-calendar',
      description: 'Administración de actividades',
      requiresAuth: true
    }
  },

  // --- Indicadores / Evidencias ---
  {
    path: '/Indicators',
    name: 'Indicators',
    component: () => import('../views/Indicators.vue'),
    meta: {
      label: 'Gestión de Indicadores',
      icon: 'pi pi-chart-bar',
      description: 'Administración de indicadores',
      requiresAuth: true
    }
  },
  {
    path: '/Evidence',
    name: 'Evidence',
    component: () => import('../views/Evidence.vue'),
    meta: {
      label: 'Gestión de Evidencias',
      icon: 'pi pi-folder-open',
      description: 'Carga y revisión de evidencias',
      requiresAuth: true
    }
  },

  // --- Progresos ---
  {
    path: '/Progress',
    name: 'Progress',
    component: () => import('../views/Progress.vue'),
    meta: {
      label: 'Gestión de Progresos',
      icon: 'pi pi-calendar-plus',
      description: 'Crear, iniciar y cerrar progresos',
      requiresAuth: true
    }
  },

  // --- Usuarios ---
  {
    path: '/usuarios',
    name: 'Usuarios',
    component: () => import('../views/UsuariosView.vue'),
    meta: {
      label: 'Gestión de Usuarios',
      icon: 'pi pi-users',
      description: 'Administrar usuarios y supervisores',
      requiresAuth: true
    }
  }
];

/* ============================================================
   INSTANCIA DEL ROUTER
============================================================ */
const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes
});

/* ============================================================
   GUARDIA GLOBAL
   — Protegiendo rutas como un guardaespaldas con diploma —
============================================================ */
router.beforeEach((to, from, next) => {
  const auth = useAuthStore();

  // Hidratar token y usuario desde localStorage si el store está vacío
  if (!auth.token) {
    const t = localStorage.getItem('token');
    const u = localStorage.getItem('user');
    if (t) auth.token = t;
    if (u) auth.user = JSON.parse(u);
  }

  const requiresAuth = to.meta.requiresAuth === true;

  // Si necesita auth y no está autenticado → mandar al login
  if (requiresAuth && !auth.isAuthenticated) {
    return next({ name: 'Login', query: { redirect: to.fullPath } });
  }

  // Si ya está logeado y trata de ir al login → mandarlo al dashboard
  if (to.name === 'Login' && auth.isAuthenticated) {
    return next({ name: 'Dashboard' });
  }

  return next();
});

export default router;
