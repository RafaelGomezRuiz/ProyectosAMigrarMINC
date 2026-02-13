<script setup lang="ts">
import { onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'

import Card from 'primevue/card'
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
  // abre tu dialog desde manager o navega; aquí navegamos
  router.push({ name: 'AdminAlbums' })
  toast.add({ severity: 'info', summary: 'Tip', detail: 'Usa “Nuevo álbum (root)” en la pantalla de álbumes.', life: 3000 })
}

function quickUploadPhoto() {
  router.push({ name: 'AdminAlbums' })
  toast.add({ severity: 'info', summary: 'Tip', detail: 'Selecciona un álbum y luego “Subir foto”.', life: 3000 })
}

onMounted(async () => {
  // opcional: precargar tree para navegación rápida
  albumsStore.fetchTree().catch(() => {})
  await refreshAll()
})
</script>

<template>
  <div class="p-3">
    <div class="flex align-items-center justify-content-between mb-3">
      <div>
        <div class="text-2xl font-semibold">Dashboard</div>
        <div class="text-sm opacity-70">Resumen de álbumes y fotos (MinIO)</div>
      </div>

      <div class="flex gap-2">
        <Button icon="pi pi-refresh" label="Refrescar" @click="refreshAll" :disabled="busy" />
        <Button icon="pi pi-images" label="Gestionar" @click="goAlbums" />
      </div>
    </div>

    <div v-if="busy" class="flex justify-content-center py-6">
      <ProgressSpinner />
    </div>

    <div v-else class="grid">
      <!-- KPI cards -->
      <div class="col-12 md:col-3">
        <Card>
          <template #title>Total Álbumes</template>
          <template #content>
            <div class="text-3xl font-semibold">{{ dash.totalAlbums }}</div>
            <div class="text-sm opacity-70">
              Roots: {{ dash.totalRootAlbums }} · Subálbumes: {{ dash.totalSubAlbums }}
            </div>
          </template>
        </Card>
      </div>

      <div class="col-12 md:col-3">
        <Card>
          <template #title>Total Fotos</template>
          <template #content>
            <div class="text-3xl font-semibold">{{ dash.totalPhotos }}</div>
            <div class="text-sm opacity-70">Incluye todas las fotos disponibles</div>
          </template>
        </Card>
      </div>

      <div class="col-12 md:col-3">
        <Card>
          <template #title>Fotos Hoy</template>
          <template #content>
            <div class="text-3xl font-semibold">{{ dash.photosToday }}</div>
            <div class="text-sm opacity-70">Subidas en el día de hoy</div>
          </template>
        </Card>
      </div>

      <div class="col-12 md:col-3">
        <Card>
          <template #title>Acciones Rápidas</template>
          <template #content>
            <div class="flex flex-column gap-2">
              <Button icon="pi pi-folder-plus" label="Nuevo álbum (root)" severity="secondary" @click="quickNewAlbumRoot" />
              <Button icon="pi pi-upload" label="Subir foto" @click="quickUploadPhoto" />
              <Button icon="pi pi-images" label="Administrar álbumes/fotos" @click="goAlbums" />
            </div>
          </template>
        </Card>
      </div>

      <!-- Latest photos -->
      <div class="col-12 md:col-8">
        <Card>
          <template #title>Últimas fotos subidas</template>
          <template #content>
            <DataTable :value="dash.latestPhotos" dataKey="id" responsiveLayout="scroll">
              <Column header="Preview" style="width: 110px">
                <template #body="{ data }">
                  <img
                    v-if="data.url"
                    :src="data.url"
                    alt="preview"
                    style="width: 90px; height: 60px; object-fit: cover; border-radius: 10px;"
                  />
                  <div v-else class="text-xs opacity-60">Sin URL</div>
                </template>
              </Column>

              <Column field="title" header="Título" />

              <Column header="Fecha" style="width: 220px">
                <template #body="{ data }">
                  <span class="text-sm">{{ fmtDate(data.uploaded_at || data.created_at) }}</span>
                </template>
              </Column>

              <Column header="Álbum" style="width: 110px">
                <template #body="{ data }">
                  <Tag :value="'#' + data.album_id" />
                </template>
              </Column>
            </DataTable>
          </template>
        </Card>
      </div>

      <!-- Top albums -->
      <div class="col-12 md:col-4">
        <Card>
          <template #title>Álbumes con más fotos</template>
          <template #content>
            <div class="flex flex-column gap-2">
              <div
                v-for="a in dash.topAlbums"
                :key="a.id"
                class="flex align-items-center justify-content-between p-2 border-round surface-ground"
              >
                <div class="flex flex-column">
                  <span class="font-medium">{{ a.name }}</span>
                  <small class="opacity-70">
                    ID: {{ a.id }} · {{ a.isRoot ? 'Root' : 'Subálbum' }}
                  </small>
                </div>
                <Tag :value="a.photos + ' fotos'" />
              </div>
            </div>

            <div class="mt-3">
              <Button icon="pi pi-arrow-right" label="Ver todo" class="w-full" @click="goAlbums" />
            </div>
          </template>
        </Card>
      </div>
    </div>
  </div>
</template>
