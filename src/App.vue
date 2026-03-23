<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from './stores/authStore'
import { routes } from './router'

// PrimeVue
import Button from 'primevue/button'
import Toast from 'primevue/toast'
import ConfirmDialog from 'primevue/confirmdialog'

/* ===============================
   STATE
=============================== */
const drawer = ref(true)
const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const isFeriaMode = computed(() => route.matched.some(r => r.meta?.app === 'feria'))

/* ===============================
   MENÚ AGRUPADO (11 VISTAS)
=============================== */
const SECTION_ORDER_POA = ['Monitoreo', 'Definiciones', 'Planificacion', 'Ejecucion', 'Administracion']
const SECTION_ORDER_FERIA = ['Inicio', 'Usuarios', 'Seguridad', 'Bonos', 'Mapa', 'Ubicaciones']

const groupedMenu = computed(() => {
  const items = routes
    .map(r => ({
      path: r.path,
      name: r.name,
      label: r.meta?.label,
      icon: r.meta?.icon,
      description: r.meta?.description,
      section: r.meta?.section,
      app: r.meta?.app || 'poa',
      requiresGeneralView: r.meta?.requiresGeneralView === true,
      requiresHead: r.meta?.requiresHead === true,
      feriaPermission: r.meta?.feriaPermission || null,
    }))
    .filter(r => r.label && r.section)
    .filter(r => (r.section !== 'Planificacion' ? true : r.name === 'POA'))
    .filter(r => (isFeriaMode.value ? r.app === 'feria' : r.app !== 'feria'))
    .filter(r => {
      if (r.requiresGeneralView && !authStore.canViewGeneralPoa) return false
      if (r.requiresHead && !authStore.canAddUsers) return false
      if (r.app === 'feria' && r.feriaPermission && !authStore.hasFeriaPermission(r.feriaPermission)) return false
      return true
    })

  const map = new Map()
  const activeSectionOrder = isFeriaMode.value ? SECTION_ORDER_FERIA : SECTION_ORDER_POA
  activeSectionOrder.forEach(s => map.set(s, []))

  items.forEach(i => {
    if (!map.has(i.section)) map.set(i.section, [])
    map.get(i.section).push(i)
  })

  return activeSectionOrder
    .map(section => ({ section, items: map.get(section) || [] }))
    .filter(g => g.items.length > 0)
})

/* ===============================
   FLOW TRACKING (POA)
=============================== */
const flowRouteNames = new Set(['POA', 'Products', 'Activities', 'Tasks', 'TaskProgress'])

const flowLevel = computed(() => {
  const name = String(route.name || '')
  if (name === 'POA') return 1
  if (name === 'Products') return 2
  if (name === 'Activities') return 3
  if (name === 'Tasks' || name === 'TaskProgress') return 4
  return 0
})

const flowTrail = computed(() => {
  const poaDepartmentId = route.query.poa_department_id || route.params.poa_department_id
  const productId = route.query.product_id || route.params.product_id
  const activityId = route.query.activity_id || route.params.activity_id

  const steps = [
    { label: 'POA', to: { name: 'POA' }, requiresId: false },
    { label: 'Productos', to: poaDepartmentId ? { name: 'Products', query: { poa_department_id: poaDepartmentId } } : null, requiresId: true },
    { label: 'Actividades', to: productId ? { name: 'Activities', query: { product_id: productId } } : null, requiresId: true },
    { label: 'Tareas', to: activityId ? { name: 'Tasks', query: { activity_id: activityId } } : null, requiresId: true },
  ]

  return steps.slice(0, flowLevel.value).map((s, idx) => ({
    ...s,
    key: idx,
    isActive: idx === flowLevel.value - 1,
  }))
})

const showFlowTrail = computed(() => flowRouteNames.has(String(route.name || '')))

/* ===============================
   DEPARTAMENTO
=============================== */
onMounted(async () => {
  if (authStore.isAuthenticated) {
    authStore.startSessionKeepAlive()
  }
  if (authStore.isAuthenticated && !isFeriaMode.value) {
    try { await authStore.loadDepartmentName() } catch {}
  }
})

watch(
  () => authStore.user?.department_id,
  async () => {
    if (authStore.isAuthenticated && !isFeriaMode.value) {
      try { await authStore.loadDepartmentName() } catch {}
    }
  }
)

/* ===============================
   LOGOUT
=============================== */
const handleLogout = async () => {
  await authStore.logout()
  router.replace({ name: isFeriaMode.value ? 'FeriaLogin' : 'Login' })
}
</script>

<template>
  <div v-if="authStore.isAuthenticated" class="sic-app">

    <!-- ================= SIDEBAR ================= -->
    <aside class="sic-sidebar">

      <!-- LOGO -->
      <div class="sic-logo">
        <div class="sic-logo-box">{{ isFeriaMode ? 'FLC' : 'POA' }}</div>
        <div>
          <h2>{{ isFeriaMode ? 'Feria del Libro del Cibao' : 'Gestión POA' }}</h2>
          <span>{{ isFeriaMode ? 'Registro y Escaneo' : 'Panel Administrativo' }}</span>
        </div>
      </div>

      <div class="sic-sidebar-body">
        <div class="sic-sidebar-badge">
          <span>{{ isFeriaMode ? 'Modo Feria' : 'Modo POA' }}</span>
          <strong>{{ groupedMenu.length }} categorías</strong>
        </div>

        <!-- MENU -->
        <nav class="sic-menu">
          <div v-for="group in groupedMenu" :key="group.section" class="sic-group">
            <p class="sic-group-title">{{ group.section }}</p>

            <RouterLink
              v-for="item in group.items"
              :key="item.path"
              :to="item.path"
              class="sic-menu-item"
              :class="{ active: route.path === item.path }"
            >
              <div class="sic-menu-icon">
                <i :class="`pi ${item.icon}`" />
              </div>
              <div class="sic-menu-copy">
                <div class="label">{{ item.label }}</div>
                <div class="desc">{{ item.description }}</div>
              </div>
            </RouterLink>
          </div>
        </nav>

        <!-- USER -->
        <div class="sic-user">
          <div class="avatar">
            {{ authStore.user?.name?.charAt(0) || 'U' }}
          </div>
          <div class="info">
            <div class="name">{{ authStore.user?.name || '—' }}</div>
            <div class="email">{{ authStore.user?.email || '—' }}</div>
            <div class="dept">
              {{ isFeriaMode ? 'Rol feria' : 'Depto:' }}:
              <b>{{ isFeriaMode ? (authStore.feriaRole || 'ejecutor') : (authStore.departmentName || 'Sin departamento') }}</b>
            </div>
          </div>
          <Button
            icon="pi pi-sign-out"
            class="p-button-text p-button-danger"
            @click="handleLogout"
          />
        </div>
      </div>
    </aside>

    <!-- ================= MAIN ================= -->
    <div class="sic-main">

      <!-- TOPBAR -->
      <header class="sic-topbar">
        <div class="sic-page-info">
          <span class="sic-section">{{ isFeriaMode ? 'Sistema Feria del Libro del Cibao' : 'Panel Administrativo' }}</span>
          <h1 class="sic-page-title">
            {{ route.meta?.label || 'Inicio' }}
          </h1>

          <div v-if="showFlowTrail" class="sic-trail">
            <span class="sic-trail-label">Ruta:</span>
            <template v-for="item in flowTrail" :key="item.key">
              <RouterLink v-if="item.to" :to="item.to" class="sic-trail-link" :class="{ active: item.isActive }">
                {{ item.label }}
              </RouterLink>
              <span v-else class="sic-trail-text" :class="{ active: item.isActive }">
                {{ item.label }}
              </span>
              <span v-if="!item.isActive" class="sic-trail-sep">/</span>
            </template>
          </div>

          <div class="sic-badges">
            <span><b>General:</b> {{ authStore.canViewGeneralPoa ? 'Sí' : 'No' }}</span>
            <span><b>Titular:</b> {{ authStore.isHead ? 'Sí' : 'No' }}</span>
          </div>
        </div>

        <div class="actions">
          <Button icon="pi pi-bell" class="p-button-text" />
          <Button icon="pi pi-cog" class="p-button-text" />
        </div>
      </header>

      <!-- CONTENT -->
      <main class="sic-content">
        <router-view />
      </main>
    </div>

    <Toast position="top-center" />
    <ConfirmDialog />
  </div>

  <!-- LOGIN -->
  <router-view v-else />
</template>

<style scoped>
/* ================= APP ================= */
.sic-app {
  display: flex;
  min-height: 100vh;
  background:
    radial-gradient(circle at top left, rgba(255, 255, 255, 0.9), rgba(232, 239, 248, 0.92) 32%, rgba(244, 246, 250, 1)),
    #F4F6FA;
}

/* ================= SIDEBAR ================= */
.sic-sidebar {
  width: 280px;
  background:
    linear-gradient(180deg, rgba(14, 23, 45, 0.98), rgba(16, 42, 67, 0.96) 58%, rgba(10, 22, 37, 0.98)),
    #0f172a;
  border-right: 1px solid rgba(255, 255, 255, 0.08);
  padding: 20px 16px 16px;
  position: fixed;
  inset: 0 auto 0 0;
  display: flex;
  flex-direction: column;
  color: #fff;
  box-shadow: 20px 0 50px rgba(15, 23, 42, 0.16);
}

.sic-logo {
  display: flex;
  gap: 12px;
  margin-bottom: 18px;
  padding: 6px 6px 16px;
}

.sic-logo-box {
  width: 44px;
  height: 44px;
  background: linear-gradient(135deg, #f97316, #dc2626);
  color: #fff;
  font-weight: 800;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 14px 30px rgba(249, 115, 22, 0.22);
}

.sic-logo h2 { font-size: 16px; color: #f8fafc; margin: 0 }
.sic-logo span { font-size: 12px; color: rgba(226, 232, 240, 0.7) }

.sic-sidebar-body {
  min-height: 0;
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.sic-sidebar-badge {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.08);
}

.sic-sidebar-badge span {
  font-size: 12px;
  color: rgba(226, 232, 240, 0.76);
}

.sic-sidebar-badge strong {
  font-size: 12px;
  color: #fff;
}

/* ================= GROUP ================= */
.sic-menu {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  padding-right: 4px;
}

.sic-menu::-webkit-scrollbar {
  width: 8px;
}

.sic-menu::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.14);
  border-radius: 999px;
}

.sic-group {
  margin-bottom: 16px;
  padding: 10px;
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.05);
}

.sic-group-title {
  font-size: 11px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  color: rgba(148, 163, 184, 0.76);
  margin: 0 0 10px 8px;
}

/* ================= MENU ITEM ================= */
.sic-menu-item {
  display: flex;
  gap: 12px;
  padding: 11px 12px;
  border-radius: 14px;
  color: rgba(241, 245, 249, 0.92);
  margin-bottom: 6px;
  transition: transform 160ms ease, background 160ms ease, box-shadow 160ms ease;
}

.sic-menu-item:hover {
  background: rgba(255, 255, 255, 0.08);
  transform: translateX(2px);
}

.sic-menu-item.active {
  background: linear-gradient(135deg, rgba(249, 115, 22, 0.28), rgba(220, 38, 38, 0.18));
  box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.08), 0 10px 24px rgba(15, 23, 42, 0.2);
  font-weight: 700;
  color: #fff;
}

.sic-menu-icon {
  width: 36px;
  height: 36px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: rgba(255, 255, 255, 0.08);
  color: #fff;
  flex: 0 0 auto;
}

.sic-menu-item.active .sic-menu-icon {
  background: rgba(255, 255, 255, 0.16);
}

.sic-menu-copy {
  min-width: 0;
}

.label { font-size: 14px }
.desc { font-size: 11px; opacity: .72; line-height: 1.35 }

/* ================= USER ================= */
.sic-user {
  display: flex;
  gap: 10px;
  align-items: center;
  padding: 12px;
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.08);
  backdrop-filter: blur(12px);
}

.avatar {
  width: 36px;
  height: 36px;
  background: linear-gradient(135deg, #f97316, #dc2626);
  color: white;
  border-radius: 50%;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.info {
  min-width: 0;
  flex: 1;
}

.name { font-size: 13px; font-weight: 600; color: #fff }
.email { font-size: 11px; color: rgba(226, 232, 240, 0.72); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.dept { font-size: 11px; color: rgba(226, 232, 240, 0.76) }

/* ================= MAIN ================= */
.sic-main {
  flex: 1;
  margin-left: 280px;
  display: flex;
  flex-direction: column;
}

/* ================= TOPBAR ================= */
.sic-topbar {
  height: 72px;
  background: #FFFFFF;
  border-bottom: 1px solid #E5E7EB;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 18px;
}

.sic-section { font-size: 12px; color: #6B7280 }
.sic-page-title { font-size: 20px; font-weight: 700; color: #1B2C6B }

.sic-trail {
  margin-top: 6px;
  font-size: 12px;
  color: #6B7280;
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.sic-trail-label { font-weight: 600; color: #4B5563 }

.sic-trail-link,
.sic-trail-text {
  color: #1B2C6B;
  text-decoration: none;
}

.sic-trail-link:hover { text-decoration: underline }

.sic-trail-link.active,
.sic-trail-text.active {
  font-weight: 700;
  color: #111827;
}

.sic-trail-sep { color: #9CA3AF }

.sic-badges {
  font-size: 11px;
  color: #6B7280;
  display: flex;
  gap: 12px;
}

/* ================= CONTENT ================= */
.sic-content { padding: 32px }

@media (max-width: 1024px) {
  .sic-sidebar {
    width: 250px;
  }

  .sic-main {
    margin-left: 250px;
  }
}
</style>
