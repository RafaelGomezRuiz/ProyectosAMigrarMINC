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

/* ===============================
   MENÚ AGRUPADO (11 VISTAS)
=============================== */
const SECTION_ORDER = [
  'Monitoreo',
  'Definiciones',
  'Planificacion',
  'Ejecucion',
  'Administracion'
]

const groupedMenu = computed(() => {
  const items = routes
    .map(r => ({
      path: r.path,
      name: r.name,
      label: r.meta?.label,
      icon: r.meta?.icon,
      description: r.meta?.description,
      section: r.meta?.section,
      requiresGeneralView: r.meta?.requiresGeneralView === true,
      requiresHead: r.meta?.requiresHead === true
    }))
    .filter(r => r.label && r.section)
    .filter(r => (r.section !== 'Planificacion' ? true : r.name === 'POA'))
    .filter(r => {
      if (r.requiresGeneralView && !authStore.canViewGeneralPoa) return false
      if (r.requiresHead && !authStore.canAddUsers) return false
      return true
    })

  const map = new Map()
  SECTION_ORDER.forEach(s => map.set(s, []))

  items.forEach(i => {
    if (!map.has(i.section)) map.set(i.section, [])
    map.get(i.section).push(i)
  })

  return SECTION_ORDER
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
    try { await authStore.loadDepartmentName() } catch {}
  }
})

watch(
  () => authStore.user?.department_id,
  async () => {
    if (authStore.isAuthenticated) {
      try { await authStore.loadDepartmentName() } catch {}
    }
  }
)

/* ===============================
   LOGOUT
=============================== */
const handleLogout = async () => {
  await authStore.logout()
  router.replace({ name: 'Login' })
}
</script>

<template>
  <div v-if="authStore.isAuthenticated" class="sic-app">

    <!-- ================= SIDEBAR ================= -->
    <aside class="sic-sidebar">

      <!-- LOGO -->
      <div class="sic-logo">
        <div class="sic-logo-box">POA</div>
        <div>
          <h2>Gestión POA</h2>
          <span>Panel Administrativo</span>
        </div>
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
            <i :class="`pi ${item.icon}`" />
            <div>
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
            Depto: <b>{{ authStore.departmentName || 'Sin departamento' }}</b>
          </div>
        </div>
        <Button
          icon="pi pi-sign-out"
          class="p-button-text p-button-danger"
          @click="handleLogout"
        />
      </div>
    </aside>

    <!-- ================= MAIN ================= -->
    <div class="sic-main">

      <!-- TOPBAR -->
      <header class="sic-topbar">
        <div class="sic-page-info">
          <span class="sic-section">Panel Administrativo</span>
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
  background: #F4F6FA;
}

/* ================= SIDEBAR ================= */
.sic-sidebar {
  width: 280px;
  background: #FFFFFF;
  border-right: 1px solid #E6EAF2;
  padding: 20px;
  position: fixed;
  inset: 0 auto 0 0;
}

.sic-logo {
  display: flex;
  gap: 12px;
  margin-bottom: 24px;
}

.sic-logo-box {
  width: 44px;
  height: 44px;
  background: #1B2C6B;
  color: #fff;
  font-weight: 800;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.sic-logo h2 { font-size: 16px; color: #1B2C6B }
.sic-logo span { font-size: 12px; color: #6B7280 }

/* ================= GROUP ================= */
.sic-group { margin-bottom: 18px }
.sic-group-title {
  font-size: 11px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  color: #9CA3AF;
  margin: 0 0 8px 6px;
}

/* ================= MENU ITEM ================= */
.sic-menu-item {
  display: flex;
  gap: 10px;
  padding: 10px;
  border-radius: 8px;
  color: #374151;
  margin-bottom: 4px;
}

.sic-menu-item:hover { background: #EEF2FF }

.sic-menu-item.active {
  background: #E0E7FF;
  border-left: 4px solid #9E1C00;
  padding-left: 6px;
  font-weight: 700;
  color: #1B2C6B;
}

.label { font-size: 14px }
.desc { font-size: 11px; opacity: .7 }

/* ================= USER ================= */
.sic-user {
  position: absolute;
  bottom: 16px;
  left: 20px;
  right: 20px;
  display: flex;
  gap: 10px;
}

.avatar {
  width: 36px;
  height: 36px;
  background: #1B2C6B;
  color: white;
  border-radius: 50%;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.name { font-size: 13px; font-weight: 600 }
.email { font-size: 11px; color: #6B7280 }
.dept { font-size: 11px }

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
</style>
