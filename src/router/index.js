import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/authStore'

// Vistas principales
import DashboardView from '../views/DashboardView.vue'
import LoginView from '../views/LoginView.vue'

export const routes = [
  // --- Autenticación ---
  {
    path: '/login',
    name: 'Login',
    component: LoginView,
    meta: { requiresAuth: false },
  },

  // --- Dashboard / Monitoreo ---
  {
    path: '/',
    name: 'Dashboard',
    component: DashboardView,
    meta: {
      label: 'Inicio',
      icon: 'pi pi-chart-line',
      description: 'Vista general y resultados en vivo',
      requiresAuth: true,
      section: 'Monitoreo',
    },
  },

  // =========================
  // DEFINICIONES (solo “ver todo”)
  // =========================
  {
    path: '/Departamentos',
    name: 'Departamentos',
    component: () => import('../views/DepartmentPOAView.vue'),
    meta: {
      label: 'Departamentos',
      icon: 'pi pi-sitemap',
      description: 'Gestión de departamentos institucional',
      requiresAuth: true,
      section: 'Definiciones',
      requiresGeneralView: true,
    },
  },
  {
    path: '/StrategicAxis',
    name: 'StrategicAxis',
    component: () => import('../views/StrategicAxis.vue'),
    meta: {
      label: 'Ejes Estratégicos',
      icon: 'pi pi-sitemap',
      description: 'Administración de ejes estratégicos',
      requiresAuth: true,
      section: 'Definiciones',
      requiresGeneralView: true,
    },
  },
  {
    path: '/StrategicObjectives',
    name: 'StrategicObjectives',
    component: () => import('../views/StrategicObjectives.vue'),
    meta: {
      label: 'Objetivos Estratégicos',
      icon: 'pi pi-bullseye',
      description: 'Administración de objetivos estratégicos',
      requiresAuth: true,
      section: 'Definiciones',
      requiresGeneralView: true,
    },
  },
  {
    path: '/usuarios',
    name: 'Usuarios',
    component: () => import('../views/UsuariosView.vue'),
    meta: {
      label: 'Usuarios',
      icon: 'pi pi-users',
      description: 'Administrar usuarios y supervisores',
      requiresAuth: true,
      section: 'Definiciones',
      requiresHead: true, // solo titular
    },
  },

  // =========================
  // PLANIFICACIÓN (productos, actividades, tareas)
  // =========================
  {
    path: '/POA',
    name: 'POA',
    component: () => import('../views/POA.vue'),
    meta: {
      label: 'POA',
      icon: 'pi pi-chart-pie',
      description: 'Gestión de POA institucional',
      requiresAuth: true,
      section: 'Planificacion',
    },
  },
  
  {
    path: '/TasksView',
    name: 'TasksView',
    component: () => import('../views/TasksView.vue'),
    meta: {
      label: 'Tareas',
      icon: 'pi pi-list-check',
      description: 'Definición y administración de tareas',
      requiresAuth: true,
      section: 'Planificacion',
    },
  },
  {
    path: '/Products',
    name: 'Products',
    component: () => import('../views/Products.vue'),
    meta: {
      label: 'Productos',
      icon: 'pi pi-check-square',
      description: 'Definición y administración de productos',
      requiresAuth: true,
      section: 'Planificacion',
    },
  },
   
  {
    path: '/Activities',
    name: 'Activities',
    component: () => import('../views/Activities.vue'),
    meta: {
      label: 'Actividades',
      icon: 'pi pi-calendar',
      description: 'Definición y administración de actividades',
      requiresAuth: true,
      section: 'Planificacion',
    },
  },

  // =========================
  // EJECUCIÓN (evidencias y progresos)
  // =========================
  {
    path: '/Evidence',
    name: 'Evidence',
    component: () => import('../views/Evidence.vue'),
    meta: {
      label: 'Evidencias',
      icon: 'pi pi-folder-open',
      description: 'Carga y revisión de evidencias',
      requiresAuth: true,
      section: 'Ejecucion',
    },
  },
  {
    path: '/Progress',
    name: 'Progress',
    component: () => import('../views/Progress.vue'),
    meta: {
      label: 'Progresos',
      icon: 'pi pi-calendar-plus',
      description: 'Crear, iniciar y cerrar progresos',
      requiresAuth: true,
      section: 'Ejecucion',
    },
  },

  // =========================
  // MONITOREO (avances/indicadores)
  // =========================
  {
    path: '/Indicators',
    name: 'Indicators',
    component: () => import('../views/Indicators.vue'),
    meta: {
      label: 'Indicadores',
      icon: 'pi pi-chart-bar',
      description: 'Seguimiento de indicadores',
      requiresAuth: true,
      section: 'Monitoreo',
    },
  },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
})

router.beforeEach((to, from, next) => {
  const auth = useAuthStore()

  const requiresAuth = to.meta.requiresAuth === true

  if (requiresAuth && !auth.isAuthenticated) {
    return next({ name: 'Login', query: { redirect: to.fullPath } })
  }

  if (to.name === 'Login' && auth.isAuthenticated) {
    return next({ name: 'Dashboard' })
  }

  // ✅ solo “ver todo” para definiciones marcadas
  if (to.meta.requiresGeneralView === true && !auth.canViewGeneralPoa) {
    return next({ name: 'Dashboard' })
  }

  // ✅ solo titular para usuarios
  if (to.meta.requiresHead === true && !auth.canAddUsers) {
    return next({ name: 'Dashboard' })
  }

  return next()
})

export default router
