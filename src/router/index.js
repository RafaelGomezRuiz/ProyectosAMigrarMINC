import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/authStore'

// Vistas principales
import DashboardView from '../views/DashboardView.vue'
import LoginView from '../views/LoginView.vue'

export const routes = [
  // ────────────────────────────────────────────────
  // AUTENTICACIÓN
  // ────────────────────────────────────────────────
  {
    path: '/login',
    name: 'Login',
    component: LoginView,
    meta: { requiresAuth: false },
  },

  // ────────────────────────────────────────────────
  // DASHBOARD / INICIO
  // ────────────────────────────────────────────────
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

  // ────────────────────────────────────────────────
  // DEFINICIONES (solo “ver todo” en algunos casos)
  // ────────────────────────────────────────────────
  {
    path: '/departamentos',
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
    path: '/ejes-estrategicos',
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
    path: '/objetivos-estrategicos',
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

  // ────────────────────────────────────────────────
  // PLANIFICACIÓN (POA, Productos, Actividades, Tareas)
  // ────────────────────────────────────────────────
  {
    path: '/poa',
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
    path: '/products',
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
    path: '/activities',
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
  {
    path: '/tasks',
    name: 'Tasks',
    component: () => import('../views/TasksView.vue'),
    meta: {
      label: 'Tareas',
      icon: 'pi pi-list-check',
      description: 'Definición y administración de tareas',
      requiresAuth: true,
      section: 'Planificacion',
    },
  },

  // ────────────────────────────────────────────────
  // EJECUCIÓN / MONITOREO DE AVANCES
  // ────────────────────────────────────────────────
  {
    path: '/evidence',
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
    path: '/progress',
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

  // ────────────────────────────────────────────────
  // VISTA DE PROGRESOS POR TAREA (la que faltaba)
  // ────────────────────────────────────────────────
  {
    path: '/activities/:activity_id/tasks/:taskId/progress',
    name: 'TaskProgress',
    component: () => import('../views/TaskProgressView.vue'),
    props: true,  // pasa todos los params como props al componente
    meta: {
      label: 'Progresos de Tarea',
      requiresAuth: true,
      section: 'Ejecucion', // o puedes ocultarlo del menú
      hideInMenu: true,     // opcional: no mostrar en sidebar
    },
  },

  // ────────────────────────────────────────────────
  // MONITOREO / INDICADORES
  // ────────────────────────────────────────────────
  {
    path: '/indicators',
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

  // Ruta catch-all (404) - opcional pero útil
  {
    path: '/:pathMatch(.*)*',
    name: 'NotFound',
    component: () => import('../views/NotFound.vue'), // crea este componente si no existe
    meta: { requiresAuth: false },
  },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
})

router.beforeEach((to, from, next) => {
  const auth = useAuthStore()

  const requiresAuth = to.meta.requiresAuth !== false // por defecto true

  if (requiresAuth && !auth.isAuthenticated) {
    return next({ name: 'Login', query: { redirect: to.fullPath } })
  }

  if (to.name === 'Login' && auth.isAuthenticated) {
    return next({ name: 'Dashboard' })
  }

  // Solo “ver todo” para definiciones marcadas
  if (to.meta.requiresGeneralView === true && !auth.canViewGeneralPoa) {
    return next({ name: 'Dashboard' })
  }

  // Solo titular para usuarios
  if (to.meta.requiresHead === true && !auth.canAddUsers) {
    return next({ name: 'Dashboard' })
  }

  next()
})

export default router