<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from './stores/authStore'
import { routes } from './router'

// PrimeVue
import Button from 'primevue/button'
import Toast from 'primevue/toast'
import ConfirmDialog from 'primevue/confirmdialog'

const sidebarOpen = ref(false)
const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

/**
 * ✅ Menú agrupado por secciones:
 * Definiciones, Planificacion, Ejecucion, Monitoreo
 *
 * Reglas:
 * - Definiciones: solo si canViewGeneralPoa = true (ver todo)
 * - Usuarios: solo si canAddUsers = true (titular)
 */
const SECTION_ORDER = ['Definiciones', 'Planificacion', 'Ejecucion', 'Monitoreo']

const groupedMenu = computed(() => {
  const items = routes
    .map((r) => ({
      path: r.path,
      name: r.name,
      label: r.meta?.label,
      icon: r.meta?.icon,
      description: r.meta?.description,
      section: r.meta?.section || 'Monitoreo',
      requiresGeneralView: r.meta?.requiresGeneralView === true,
      requiresHead: r.meta?.requiresHead === true,
    }))
    .filter((r) => r.label)
    .filter((r) => {
      if (r.requiresGeneralView && !authStore.canViewGeneralPoa) return false
      if (r.requiresHead && !authStore.canAddUsers) return false
      return true
    })

  const map = new Map()
  SECTION_ORDER.forEach((s) => map.set(s, []))

  items.forEach((i) => {
    if (!map.has(i.section)) map.set(i.section, [])
    map.get(i.section).push(i)
  })

  return SECTION_ORDER.map((section) => ({ section, items: map.get(section) || [] })).filter(
    (g) => g.items.length > 0
  )
})

/**
 * ✅ Cargar nombre del departamento cuando:
 * - entra autenticado (por recarga)
 * - cambia el usuario / department_id
 */
onMounted(async () => {
  if (authStore.isAuthenticated) {
    try {
      await authStore.loadDepartmentName()
    } catch {}
  }
})

watch(
  () => authStore.user?.department_id,
  async () => {
    if (authStore.isAuthenticated) {
      try {
        await authStore.loadDepartmentName()
      } catch {}
    }
  }
)

const handleLogout = async () => {
  await authStore.logout()
  await router.replace({ name: 'Login' })
}
</script>

<template>
  <!-- Si el usuario está autenticado, muestra el panel de administración -->
  <div v-if="authStore.isAuthenticated" class="flex min-h-screen bg-gray-50">
    <!-- Sidebar -->
    <div
      class="fixed inset-y-0 left-0 z-50 w-80 bg-slate-900 shadow-xl transform transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-0"
      :class="{ '-translate-x-full': !sidebarOpen, 'translate-x-0': sidebarOpen }"
    >
      <div class="flex items-center justify-between p-6 border-b border-slate-700">
        <div class="flex items-center space-x-3">
          <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center">
            <i class="pi pi-shield text-white text-xl"></i>
          </div>
          <div>
            <h2 class="text-lg font-semibold text-white">Administrador</h2>
            <p class="text-xs text-slate-400">Panel de Control</p>
          </div>
        </div>

        <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white">
          <i class="pi pi-times text-xl"></i>
        </button>
      </div>

      <!-- MENU AGRUPADO -->
      <nav class="p-4 space-y-4">
        <div v-for="group in groupedMenu" :key="group.section">
          <p class="text-[11px] uppercase tracking-[0.18em] text-slate-400 px-2 mb-2">
            {{ group.section }}
          </p>

          <div class="space-y-2">
            <RouterLink
              v-for="item in group.items"
              :key="item.path"
              :to="item.path"
              @click="sidebarOpen = false"
              class="flex items-center p-3 rounded-lg cursor-pointer transition-all duration-200"
              :class="
                route.path === item.path
                  ? 'bg-blue-600 text-white shadow-lg'
                  : 'text-slate-300 hover:bg-slate-800 hover:text-white'
              "
            >
              <i :class="`pi ${item.icon} text-lg`"></i>
              <div class="ml-3 flex-1 min-w-0">
                <div class="font-medium truncate">{{ item.label }}</div>
                <div class="text-xs opacity-75 truncate">{{ item.description }}</div>
              </div>
            </RouterLink>
          </div>
        </div>
      </nav>

      <!-- Usuario / Departamento -->
      <div class="absolute bottom-4 left-4 right-4">
        <div class="p-3 bg-slate-800 rounded-lg">
          <div class="flex items-center space-x-3">
            <div class="w-8 h-8 bg-green-600 rounded-full flex items-center justify-center">
              <i class="pi pi-user text-white text-sm"></i>
            </div>

            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-white truncate">
                {{ authStore.user?.name || '—' }}
              </p>

              <p class="text-xs text-slate-400 truncate">
                {{ authStore.user?.email || '—' }}
              </p>

              <p class="text-[11px] text-slate-300 truncate mt-1">
                <span class="opacity-70">Depto:</span>
                <span class="ml-1 font-semibold">
                  {{ authStore.departmentName || 'Sin departamento' }}
                </span>
              </p>
            </div>

            <Button
              @click="handleLogout"
              icon="pi pi-sign-out"
              class="p-button-text p-button-danger"
              v-tooltip.top="'Cerrar Sesión'"
            />
          </div>
        </div>
      </div>
    </div>

    <Toast position="top-center" />
    <ConfirmDialog />

    <div
      v-if="sidebarOpen"
      @click="sidebarOpen = false"
      class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden"
    ></div>

    <div class="flex-1 lg:ml-0">
      <header class="bg-white shadow-sm border-b border-gray-200 px-6 py-4">
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-4">
            <button
              @click="sidebarOpen = true"
              class="lg:hidden p-2 rounded-lg text-gray-600 hover:bg-gray-100"
            >
              <i class="pi pi-bars text-xl"></i>
            </button>

            <div>
              <h1 class="text-2xl font-bold text-gray-900">
                {{ route.meta.label || 'Inicio' }}
              </h1>
              <p class="text-sm text-gray-600">
                {{ route.meta.description || 'Panel de control' }}
              </p>

              <div class="mt-1 text-xs text-gray-500">
                <span class="mr-3">
                  <b>General:</b> {{ authStore.canViewGeneralPoa ? 'Sí' : 'No (solo mi depto)' }}
                </span>
                <span>
                  <b>Titular:</b> {{ authStore.isHead ? 'Sí' : 'No' }}
                </span>
              </div>
            </div>
          </div>

          <div class="flex items-center space-x-4">
            <Button icon="pi pi-bell" class="p-button-text p-button-rounded" />
            <Button icon="pi pi-cog" class="p-button-text p-button-rounded" />
          </div>
        </div>
      </header>

      <main class="p-6">
        <router-view />
      </main>
    </div>
  </div>

  <!-- Si no está autenticado, el router-view mostrará la página de Login -->
  <div v-else>
    <router-view />
  </div>
</template>

<style scoped>
.transition-all {
  transition: all 0.3s ease;
}
.animate-pulse {
  animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}
@keyframes pulse {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}
</style>
