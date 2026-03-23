import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/authStore'

import FeriaLoginView from '../views/FeriaLoginView.vue'
import FeriaDashboardView from '../views/FeriaDashboardView.vue'
import FeriaHomeView from '../views/FeriaHomeView.vue'
import FeriaUsuariosView from '../views/FeriaUsuariosView.vue'
import FeriaBonosView from '../views/FeriaBonosView.vue'
import FeriaRolesView from '../views/FeriaRolesView.vue'
import FeriaFeriasView from '../views/FeriaFeriasView.vue'
import FeriaPabellonesView from '../views/FeriaPabellonesView.vue'
import FeriaStandsView from '../views/FeriaStandsView.vue'
import FeriaMapaView from '../views/FeriaMapaView.vue'
import FeriaMapaZonasView from '../views/FeriaMapaZonasView.vue'
import FeriaMapaAgendaView from '../views/FeriaMapaAgendaView.vue'

export const routes = [
  { path: '/', redirect: '/feria', meta: { requiresAuth: false } },
  { path: '/feria/login', name: 'FeriaLogin', component: FeriaLoginView, meta: { requiresAuth: false, app: 'feria' } },
  { path: '/feria/dashboard', name: 'FeriaDashboard', component: FeriaDashboardView, meta: { label: 'Dashboard', icon: 'pi pi-chart-bar', description: 'Panel directivo en vivo de la feria', requiresAuth: true, section: 'Inicio', app: 'feria', loginRouteName: 'FeriaLogin', feriaPermission: 'feria.home.view' } },
  { path: '/feria', name: 'FeriaHome', component: FeriaHomeView, meta: { label: 'Home', icon: 'pi pi-home', description: 'Panel operativo de la feria', requiresAuth: true, section: 'Inicio', app: 'feria', loginRouteName: 'FeriaLogin', feriaPermission: 'feria.home.view' } },
  { path: '/feria/usuarios', name: 'FeriaUsuarios', component: FeriaUsuariosView, meta: { label: 'Usuarios', icon: 'pi pi-users', description: 'Registro y gestión de usuarios', requiresAuth: true, section: 'Usuarios', app: 'feria', loginRouteName: 'FeriaLogin', feriaPermission: 'feria.users.view' } },
  { path: '/feria/bonos', name: 'FeriaBonos', component: FeriaBonosView, meta: { label: 'Bonos', icon: 'pi pi-ticket', description: 'Puntos, escaneos y estado de bonos', requiresAuth: true, section: 'Bonos', app: 'feria', loginRouteName: 'FeriaLogin', feriaPermission: 'feria.bonos.view' } },
  { path: '/feria/roles', name: 'FeriaRoles', component: FeriaRolesView, meta: { label: 'Roles', icon: 'pi pi-shield', description: 'Asignación de roles y permisos de feria', requiresAuth: true, section: 'Seguridad', app: 'feria', loginRouteName: 'FeriaLogin', feriaPermission: 'feria.roles.view' } },
  { path: '/feria/mapa', name: 'FeriaMapa', component: FeriaMapaView, meta: { label: 'Mapa', icon: 'pi pi-map', description: 'Mapa de feria con pabellones, stands y puntos', requiresAuth: true, section: 'Mapa', app: 'feria', loginRouteName: 'FeriaLogin', feriaPermission: 'feria.map.view' } },
  { path: '/feria/mapa/zonas', name: 'FeriaMapaZonas', component: FeriaMapaZonasView, meta: { label: 'Zonas Mapa', icon: 'pi pi-compass', description: 'Zonas, accesos y puntos del plano', requiresAuth: true, section: 'Mapa', app: 'feria', loginRouteName: 'FeriaLogin', feriaPermission: 'feria.locations.view' } },
  { path: '/feria/mapa/agenda', name: 'FeriaMapaAgenda', component: FeriaMapaAgendaView, meta: { label: 'Agenda Mapa', icon: 'pi pi-calendar', description: 'Eventos y agenda visibles en el plano', requiresAuth: true, section: 'Mapa', app: 'feria', loginRouteName: 'FeriaLogin', feriaPermission: 'feria.locations.view' } },
  { path: '/feria/ferias', name: 'FeriaFerias', component: FeriaFeriasView, meta: { label: 'Ferias', icon: 'pi pi-calendar', description: 'Configuración de ferias', requiresAuth: true, section: 'Ubicaciones', app: 'feria', loginRouteName: 'FeriaLogin', feriaPermission: 'feria.locations.view' } },
  { path: '/feria/pabellones', name: 'FeriaPabellones', component: FeriaPabellonesView, meta: { label: 'Pabellones', icon: 'pi pi-th-large', description: 'Zonas y pabellones de la feria', requiresAuth: true, section: 'Ubicaciones', app: 'feria', loginRouteName: 'FeriaLogin', feriaPermission: 'feria.locations.view' } },
  { path: '/feria/stands', name: 'FeriaStands', component: FeriaStandsView, meta: { label: 'Stands', icon: 'pi pi-map-marker', description: 'Stands y expositores', requiresAuth: true, section: 'Ubicaciones', app: 'feria', loginRouteName: 'FeriaLogin', feriaPermission: 'feria.locations.view' } },
  { path: '/feria/registro', redirect: '/feria/usuarios', meta: { requiresAuth: true, app: 'feria', loginRouteName: 'FeriaLogin' } },
  { path: '/:pathMatch(.*)*', redirect: '/feria', meta: { requiresAuth: false } },
]

const router = createRouter({ history: createWebHistory(import.meta.env.BASE_URL), routes })
router.beforeEach((to, from, next) => {
  const auth = useAuthStore()
  const requiresAuth = to.meta.requiresAuth !== false
  if (requiresAuth && !auth.isAuthenticated) return next({ name: to.meta.loginRouteName || 'FeriaLogin', query: { redirect: to.fullPath } })
  if (to.meta?.app === 'feria' && to.meta?.feriaPermission && !auth.hasFeriaPermission(to.meta.feriaPermission)) {
    if (auth.hasFeriaPermission('feria.home.view')) return next({ name: 'FeriaHome' })
    return next({ name: 'FeriaLogin' })
  }
  if (to.name === 'FeriaLogin' && auth.isAuthenticated) return next({ name: 'FeriaHome' })
  next()
})
export default router
