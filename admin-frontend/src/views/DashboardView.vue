<script setup lang="ts">
import { onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'

import Button from 'primevue/button'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import ProgressSpinner from 'primevue/progressspinner'
import Tag from 'primevue/tag'

import { useDashboardStore } from '../stores/dashboardStore'
import { useAlbumsStore } from '../stores/albumsStore'
import { usePhotosStore } from '../stores/photosStore'

const router = useRouter()
const toast = useToast()

const dash = useDashboardStore()
const albumsStore = useAlbumsStore()
const photosStore = usePhotosStore()

const busy = computed(() => dash.loading)

function fmtDate(s?: string) {
  if (!s) return '—'
  const d = new Date(s)
  if (Number.isNaN(d.getTime())) return s
  return d.toLocaleString()
}

async function refreshAll() {
  try {
    await dash.refresh()
  } catch (e: any) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: e?.response?.data?.message || 'No se pudo cargar el dashboard',
      life: 3500,
    })
  }
}

function goAlbums() {
  router.push({ name: 'AdminAlbums' })
}

function quickNewAlbumRoot() {
  router.push({ name: 'AdminAlbums' })
  toast.add({ severity: 'info', summary: 'Tip', detail: 'Usa "Nuevo álbum (root)" en la pantalla de álbumes.', life: 3000 })
}

function quickUploadPhoto() {
  router.push({ name: 'AdminAlbums' })
  toast.add({ severity: 'info', summary: 'Tip', detail: 'Selecciona un álbum y luego "Subir foto".', life: 3000 })
}

onMounted(async () => {
  albumsStore.fetchTree().catch(() => {})
  await refreshAll()
})
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 p-6">
    <!-- Header -->
    <div class="mb-8">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-4xl font-bold text-slate-800 mb-2">Dashboard</h1>
          <p class="text-slate-600 flex items-center gap-2">
            <i class="pi pi-chart-line text-sm"></i>
            Resumen general de álbumes y fotografías
          </p>
        </div>

        <div class="flex gap-3">
          <Button 
            icon="pi pi-refresh" 
            label="Refrescar" 
            @click="refreshAll" 
            :disabled="busy"
            class="!bg-white !text-slate-700 !border-slate-300 hover:!bg-slate-50 shadow-sm"
          />
          <Button 
            icon="pi pi-images" 
            label="Gestionar Álbumes" 
            @click="goAlbums"
            class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-700 shadow-md"
          />
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="busy" class="flex justify-center items-center py-32">
      <div class="text-center">
        <ProgressSpinner 
          style="width: 60px; height: 60px" 
          strokeWidth="4"
          fill="transparent"
          animationDuration="1s"
        />
        <p class="text-slate-600 mt-4">Cargando datos...</p>
      </div>
    </div>

    <!-- Main Content -->
    <div v-else>
      <!-- KPI Cards Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Albums Card -->
        <div class="bg-white rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300 p-6 border border-slate-200">
          <div class="flex items-center justify-between mb-4">
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 p-3 rounded-xl shadow-md">
              <i class="pi pi-folder text-white text-2xl"></i>
            </div>
            <Tag value="Total" severity="info" class="!bg-blue-100 !text-blue-700 !border-0" />
          </div>
          <div class="text-3xl font-bold text-slate-800 mb-1">{{ dash.totalAlbums }}</div>
          <div class="text-sm text-slate-500 font-medium">Total Álbumes</div>
          <div class="mt-4 pt-4 border-t border-slate-100">
            <div class="flex justify-between text-xs">
              <span class="text-slate-600">Roots: <strong>{{ dash.totalRootAlbums }}</strong></span>
              <span class="text-slate-600">Sub: <strong>{{ dash.totalSubAlbums }}</strong></span>
            </div>
          </div>
        </div>

        <!-- Total Photos Card -->
        <div class="bg-white rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300 p-6 border border-slate-200">
          <div class="flex items-center justify-between mb-4">
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 p-3 rounded-xl shadow-md">
              <i class="pi pi-images text-white text-2xl"></i>
            </div>
            <Tag value="Global" severity="help" class="!bg-purple-100 !text-purple-700 !border-0" />
          </div>
          <div class="text-3xl font-bold text-slate-800 mb-1">{{ dash.totalPhotos }}</div>
          <div class="text-sm text-slate-500 font-medium">Total Fotografías</div>
          <div class="mt-4 pt-4 border-t border-slate-100">
            <div class="text-xs text-slate-600">
              Todas las fotos disponibles en el sistema
            </div>
          </div>
        </div>

        <!-- Today's Photos Card -->
        <div class="bg-white rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300 p-6 border border-slate-200">
          <div class="flex items-center justify-between mb-4">
            <div class="bg-gradient-to-br from-emerald-500 to-emerald-600 p-3 rounded-xl shadow-md">
              <i class="pi pi-calendar-plus text-white text-2xl"></i>
            </div>
            <Tag value="Hoy" severity="success" class="!bg-emerald-100 !text-emerald-700 !border-0" />
          </div>
          <div class="text-3xl font-bold text-slate-800 mb-1">{{ dash.photosToday }}</div>
          <div class="text-sm text-slate-500 font-medium">Fotos Subidas Hoy</div>
          <div class="mt-4 pt-4 border-t border-slate-100">
            <div class="text-xs text-slate-600">
              Actividad del día {{ new Date().toLocaleDateString() }}
            </div>
          </div>
        </div>

        <!-- Quick Actions Card -->
        <div class="bg-gradient-to-br from-indigo-600 to-indigo-700 rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300 p-6 text-white">
          <div class="flex items-center gap-2 mb-4">
            <i class="pi pi-bolt text-2xl"></i>
            <div class="text-lg font-semibold">Acciones Rápidas</div>
          </div>
          <div class="space-y-2">
            <Button 
              icon="pi pi-folder-plus" 
              label="Nuevo Álbum" 
              @click="quickNewAlbumRoot"
              class="w-full !bg-white/20 hover:!bg-white/30 !border-white/30 !text-white backdrop-blur-sm"
              size="small"
            />
            <Button 
              icon="pi pi-upload" 
              label="Subir Foto" 
              @click="quickUploadPhoto"
              class="w-full !bg-white/20 hover:!bg-white/30 !border-white/30 !text-white backdrop-blur-sm"
              size="small"
            />
            <Button 
              icon="pi pi-cog" 
              label="Administrar" 
              @click="goAlbums"
              class="w-full !bg-white/20 hover:!bg-white/30 !border-white/30 !text-white backdrop-blur-sm"
              size="small"
            />
          </div>
        </div>
      </div>

      <!-- Content Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Latest Photos - 2/3 width -->
        <div class="lg:col-span-2">
          <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
            <div class="bg-gradient-to-r from-slate-50 to-white p-6 border-b border-slate-200">
              <div class="flex items-center justify-between">
                <div>
                  <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                    <i class="pi pi-image text-indigo-600"></i>
                    Últimas Fotos Subidas
                  </h2>
                  <p class="text-sm text-slate-600 mt-1">Actividad reciente en el sistema</p>
                </div>
                <Tag :value="dash.latestPhotos?.length + ' fotos'" severity="info" />
              </div>
            </div>
            
            <div class="p-6">
              <DataTable 
                :value="dash.latestPhotos" 
                dataKey="id" 
                :paginator="false"
                class="modern-table"
              >
                <Column header="Vista Previa" style="width: 120px">
                  <template #body="{ data }">
                    <div class="relative group">
                      <img
                        v-if="data.url"
                        :src="data.url"
                        alt="preview"
                        class="w-24 h-16 object-cover rounded-lg shadow-md group-hover:shadow-lg transition-shadow"
                      />
                      <div v-else class="w-24 h-16 bg-slate-100 rounded-lg flex items-center justify-center">
                        <i class="pi pi-image text-slate-400"></i>
                      </div>
                      <div class="absolute inset-0 bg-black/0 group-hover:bg-black/10 rounded-lg transition-colors"></div>
                    </div>
                  </template>
                </Column>

                <Column field="title" header="Título">
                  <template #body="{ data }">
                    <div class="font-medium text-slate-800">{{ data.title }}</div>
                  </template>
                </Column>

                <Column header="Fecha de Subida" style="width: 200px">
                  <template #body="{ data }">
                    <div class="flex items-center gap-2 text-sm text-slate-600">
                      <i class="pi pi-clock text-xs"></i>
                      {{ fmtDate(data.uploaded_at || data.created_at) }}
                    </div>
                  </template>
                </Column>

                <Column header="Álbum" style="width: 100px">
                  <template #body="{ data }">
                    <Tag 
                      :value="'#' + data.album_id" 
                      class="!bg-slate-100 !text-slate-700 !border-0 font-mono text-xs"
                    />
                  </template>
                </Column>
              </DataTable>
            </div>
          </div>
        </div>

        <!-- Top Albums - 1/3 width -->
        <div class="lg:col-span-1">
          <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
            <div class="bg-gradient-to-r from-amber-50 to-white p-6 border-b border-slate-200">
              <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i class="pi pi-star-fill text-amber-500"></i>
                Top Álbumes
              </h2>
              <p class="text-sm text-slate-600 mt-1">Con más fotografías</p>
            </div>
            
            <div class="p-6">
              <div class="space-y-3">
                <div
                  v-for="(a, idx) in dash.topAlbums"
                  :key="a.id"
                  class="group bg-gradient-to-r from-slate-50 to-white hover:from-indigo-50 hover:to-white border border-slate-200 rounded-xl p-4 transition-all duration-200 hover:shadow-md cursor-pointer"
                >
                  <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 flex-1 min-w-0">
                      <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 w-10 h-10 rounded-lg flex items-center justify-center text-white font-bold shadow-md flex-shrink-0">
                        {{ idx + 1 }}
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="font-semibold text-slate-800 truncate group-hover:text-indigo-600 transition-colors">
                          {{ a.name }}
                        </div>
                        <div class="text-xs text-slate-500 mt-1 flex items-center gap-2">
                          <span class="font-mono">ID: {{ a.id }}</span>
                          <span class="text-slate-300">•</span>
                          <Tag 
                            :value="a.isRoot ? 'Root' : 'Sub'" 
                            :severity="a.isRoot ? 'success' : 'info'"
                            class="!text-xs !py-0"
                          />
                        </div>
                      </div>
                    </div>
                    <div class="flex-shrink-0">
                      <div class="bg-amber-100 text-amber-700 px-3 py-1 rounded-full text-sm font-semibold whitespace-nowrap">
                        {{ a.photos }} fotos
                      </div>
                    </div>
                  </div>
                </div>

                <div v-if="!dash.topAlbums || dash.topAlbums.length === 0" class="text-center py-8 text-slate-400">
                  <i class="pi pi-inbox text-4xl mb-3 block"></i>
                  <p class="text-sm">No hay álbumes disponibles</p>
                </div>
              </div>

              <div class="mt-6 pt-4 border-t border-slate-100">
                <Button 
                  icon="pi pi-arrow-right" 
                  label="Ver Todos los Álbumes" 
                  class="w-full !bg-slate-100 hover:!bg-slate-200 !text-slate-700 !border-0" 
                  @click="goAlbums"
                />
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Estilos personalizados para la tabla moderna */
:deep(.modern-table) {
  border: none;
}

:deep(.modern-table .p-datatable-thead > tr > th) {
  background: linear-gradient(to right, #f8fafc, #ffffff);
  color: #475569;
  font-weight: 600;
  font-size: 0.875rem;
  padding: 1rem;
  border-bottom: 2px solid #e2e8f0;
}

:deep(.modern-table .p-datatable-tbody > tr) {
  transition: all 0.2s;
}

:deep(.modern-table .p-datatable-tbody > tr:hover) {
  background: #f8fafc;
}

:deep(.modern-table .p-datatable-tbody > tr > td) {
  padding: 1rem;
  border-bottom: 1px solid #f1f5f9;
}

/* Mejoras en los tags */
:deep(.p-tag) {
  font-weight: 500;
  padding: 0.25rem 0.75rem;
  border-radius: 0.5rem;
}

/* Animaciones sutiles */
@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.grid > * {
  animation: fadeIn 0.5s ease-out;
}

.grid > *:nth-child(1) { animation-delay: 0.05s; }
.grid > *:nth-child(2) { animation-delay: 0.1s; }
.grid > *:nth-child(3) { animation-delay: 0.15s; }
.grid > *:nth-child(4) { animation-delay: 0.2s; }
</style>