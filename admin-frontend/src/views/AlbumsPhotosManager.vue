<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'

import Tree from 'primevue/tree'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Textarea from 'primevue/textarea'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Paginator from 'primevue/paginator'
import ProgressSpinner from 'primevue/progressspinner'
import Dropdown from 'primevue/dropdown'

import { useAlbumsStore } from '../stores/albumsStore'
import { usePhotosStore, type Photo } from '../stores/photosStore'

const toast = useToast()
const confirm = useConfirm()

const albumsStore = useAlbumsStore()
const photosStore = usePhotosStore()

// PrimeVue Tree selectionKeys: object { [key]: true }
const selectedTreeKeys = ref<Record<string, boolean>>({})
const selectedPhotos = ref<Photo[]>([])

const isBusy = computed(() => albumsStore.loading || photosStore.loading)

const selectedAlbumId = computed(() => {
  const keys = Object.keys(selectedTreeKeys.value || {})
  if (!keys.length) return null
  const k = keys[0]
  const n = Number(k)
  return Number.isFinite(n) ? n : null
})

watch(selectedAlbumId, async (id) => {
  albumsStore.selectedAlbumId = id
  selectedPhotos.value = []
  if (id) {
    await photosStore.fetchByAlbum(id, 1, photosStore.perPage).catch(() => {})
  } else {
    photosStore.items = []
    photosStore.total = 0
  }
})

// -----------------------
// Album dialog (create/edit)
// -----------------------
const showAlbumDialog = ref(false)
const albumEditingId = ref<number | null>(null)
const albumForm = ref<{ name: string; parent_id: number | null }>({ name: '', parent_id: null })
const savingAlbum = ref(false)

const parentOptions = computed(() => {
  const opts: { label: string; value: number }[] = []
  const walk = (nodes: any[], prefix = '') => {
    for (const n of nodes) {
      opts.push({ label: `${prefix}${n.label}`, value: Number(n.key) })
      if (n.children?.length) walk(n.children, prefix + '— ')
    }
  }
  walk(albumsStore.treeNodes || [])
  return opts
})

function openCreateAlbum(parentId?: number | null) {
  albumEditingId.value = null
  albumForm.value = { name: '', parent_id: parentId ?? null }
  showAlbumDialog.value = true
}

function openEditAlbum() {
  const id = selectedAlbumId.value
  if (!id) return

  const findNodeData = (nodes: any[]): any | null => {
    for (const n of nodes) {
      if (Number(n.key) === id) return n.data
      const r = n.children?.length ? findNodeData(n.children) : null
      if (r) return r
    }
    return null
  }

  const a = findNodeData(albumsStore.treeNodes || [])
  albumEditingId.value = id
  albumForm.value = { name: a?.name || '', parent_id: a?.parent_id ?? null }
  showAlbumDialog.value = true
}

async function saveAlbum() {
  const name = albumForm.value.name?.trim()
  if (!name) {
    toast.add({ severity: 'warn', summary: 'Validación', detail: 'Nombre es requerido', life: 2500 })
    return
  }

  savingAlbum.value = true
  try {
    if (!albumEditingId.value) {
      await albumsStore.createAlbum({ name, parent_id: albumForm.value.parent_id })
      toast.add({ severity: 'success', summary: 'OK', detail: 'Álbum creado', life: 2000 })
    } else {
      await albumsStore.updateAlbum(albumEditingId.value, {
        name,
        parent_id: albumForm.value.parent_id,
      })
      toast.add({ severity: 'success', summary: 'OK', detail: 'Álbum actualizado', life: 2000 })
    }
    showAlbumDialog.value = false
  } catch (e: any) {
    toast.add({ severity: 'error', summary: 'Error', detail: e?.response?.data?.message || 'Falló', life: 3500 })
  } finally {
    savingAlbum.value = false
  }
}

function confirmDeleteAlbum() {
  const id = selectedAlbumId.value
  if (!id) return
  confirm.require({
    message: '¿Eliminar este álbum? (Debe estar vacío: sin subálbumes ni fotos)',
    header: 'Confirmar eliminación',
    icon: 'pi pi-exclamation-triangle',
    rejectLabel: 'Cancelar',
    acceptLabel: 'Eliminar',
    rejectClass: 'p-button-outlined p-button-secondary',
    acceptClass: 'p-button-danger',
    pt: {
      footer: { class: 'flex justify-center gap-3 pt-2 pb-4' },
      message: { class: 'text-sm text-center' },
      icon: { class: 'text-yellow-500 text-3xl' },
      header: { class: 'text-center font-semibold text-base' },
    },
    accept: async () => {
      try {
        await albumsStore.deleteAlbum(id)
        selectedTreeKeys.value = {}
        toast.add({ severity: 'success', summary: 'OK', detail: 'Álbum eliminado', life: 2000 })
      } catch (e: any) {
        toast.add({
          severity: 'warn',
          summary: 'No se pudo eliminar',
          detail: e?.response?.data?.message || 'Error al eliminar el álbum',
          life: 3500,
        })
      }
    },
  })
}

// -----------------------
// Photo dialog (upload/edit)
// -----------------------
const showPhotoDialog = ref(false)
const photoEditing = ref<Photo | null>(null)
const savingPhoto = ref(false)

// edit 1
const photoForm = ref<{ title: string; description: string; album_id: number | null; file: File | null }>({
  title: '',
  description: '',
  album_id: null,
  file: null,
})

// bulk upload
const bulkFiles = ref<File[]>([])
const bulkTitle = ref('')
const bulkDescription = ref('')

const isEditMode = computed(() => !!photoEditing.value)

function clearBulk() {
  bulkFiles.value = []
  bulkTitle.value = ''
  bulkDescription.value = ''
}

function onPickFile(ev: Event) {
  const input = ev.target as HTMLInputElement
  photoForm.value.file = input.files?.[0] || null
}

function onPickManyFiles(ev: Event) {
  const input = ev.target as HTMLInputElement
  bulkFiles.value = input.files ? Array.from(input.files) : []
}

function openUploadPhoto() {
  const id = selectedAlbumId.value
  if (!id) {
    toast.add({ severity: 'info', summary: 'Selecciona un álbum', detail: 'Elige un álbum primero', life: 2000 })
    return
  }
  photoEditing.value = null
  photoForm.value = { title: '', description: '', album_id: id, file: null }
  clearBulk()
  showPhotoDialog.value = true
}

function openEditPhoto(p: Photo) {
  photoEditing.value = p
  photoForm.value = {
    title: p.title,
    description: p.description || '',
    album_id: p.album_id,
    file: null,
  }
  clearBulk()
  showPhotoDialog.value = true
}

async function saveOrUpload() {
  savingPhoto.value = true
  try {
    if (isEditMode.value) {
      // EDIT 1
      const albumId = photoForm.value.album_id
      const title = photoForm.value.title?.trim()

      if (!albumId) {
        toast.add({ severity: 'warn', summary: 'Validación', detail: 'Álbum es requerido', life: 2500 })
        return
      }
      if (!title) {
        toast.add({ severity: 'warn', summary: 'Validación', detail: 'Título es requerido', life: 2500 })
        return
      }

      await photosStore.updatePhoto(photoEditing.value!.id, {
        album_id: albumId !== photoEditing.value!.album_id ? albumId : undefined,
        title: title !== photoEditing.value!.title ? title : undefined,
        description:
          (photoForm.value.description || '') !== (photoEditing.value!.description || '')
            ? (photoForm.value.description || '')
            : undefined,
        file: photoForm.value.file || undefined,
      })

      toast.add({ severity: 'success', summary: 'OK', detail: 'Foto actualizada', life: 2000 })
      showPhotoDialog.value = false
      return
    }

    // UPLOAD (single OR bulk)
    const albumId = photoForm.value.album_id || selectedAlbumId.value
    if (!albumId) {
      toast.add({ severity: 'warn', summary: 'Validación', detail: 'Selecciona un álbum', life: 2500 })
      return
    }

    // Si el usuario seleccionó múltiples, subimos muchas
    if (bulkFiles.value.length) {
      await photosStore.uploadMany({
        album_id: albumId,
        files: bulkFiles.value,
        defaultTitle: bulkTitle.value || undefined,
        defaultDescription: bulkDescription.value || undefined,
      })
      toast.add({ severity: 'success', summary: 'OK', detail: 'Fotos subidas', life: 2000 })
      clearBulk()
      showPhotoDialog.value = false
      return
    }

    // Si no hay múltiples, subimos 1 con el formulario
    const title = photoForm.value.title?.trim()
    if (!title) {
      toast.add({ severity: 'warn', summary: 'Validación', detail: 'Título es requerido', life: 2500 })
      return
    }
    if (!photoForm.value.file) {
      toast.add({ severity: 'warn', summary: 'Validación', detail: 'Selecciona un archivo', life: 2500 })
      return
    }

    await photosStore.uploadPhoto({
      album_id: albumId,
      title,
      description: photoForm.value.description || undefined,
      file: photoForm.value.file,
    })

    toast.add({ severity: 'success', summary: 'OK', detail: 'Foto subida', life: 2000 })
    showPhotoDialog.value = false
  } catch (e: any) {
    toast.add({ severity: 'error', summary: 'Error', detail: e?.response?.data?.message || 'Falló', life: 3500 })
  } finally {
    savingPhoto.value = false
  }
}

function confirmDeletePhoto(p: Photo) {
  confirm.require({
    message: `¿Eliminar la foto "${p.title}"?`,
    header: 'Confirmar',
    icon: 'pi pi-exclamation-triangle',
    accept: async () => {
      try {
        await photosStore.deletePhoto(p.id)
        toast.add({ severity: 'success', summary: 'OK', detail: 'Foto eliminada', life: 2000 })
      } catch (e: any) {
        toast.add({ severity: 'error', summary: 'Error', detail: e?.response?.data?.message || 'Falló', life: 3500 })
      }
    },
  })
}

function confirmDeleteSelected() {
  if (!selectedPhotos.value.length) {
    toast.add({ severity: 'info', summary: 'Nada seleccionado', detail: 'Selecciona fotos primero', life: 2000 })
    return
  }

  confirm.require({
    message: `¿Eliminar ${selectedPhotos.value.length} foto(s) seleccionada(s)?`,
    header: 'Confirmar',
    icon: 'pi pi-exclamation-triangle',
    accept: async () => {
      try {
        await Promise.all(selectedPhotos.value.map((p) => photosStore.deletePhoto(p.id)))
        selectedPhotos.value = []
        toast.add({ severity: 'success', summary: 'OK', detail: 'Eliminadas', life: 2000 })
      } catch (e: any) {
        toast.add({ severity: 'error', summary: 'Error', detail: e?.response?.data?.message || 'Falló', life: 3500 })
      }
    },
  })
}

// paginación
async function onPage(event: any) {
  const id = selectedAlbumId.value
  if (!id) return
  const page = Math.floor(event.first / event.rows) + 1
  await photosStore.fetchByAlbum(id, page, event.rows)
}

onMounted(async () => {
  await albumsStore.fetchTree()
})
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 p-6">
    <!-- Header Toolbar -->
    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 mb-6 p-6">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
          <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 p-3 rounded-xl shadow-md">
            <i class="pi pi-images text-white text-2xl"></i>
          </div>
          <div>
            <h1 class="text-2xl font-bold text-slate-800">Administración de Álbumes & Fotos</h1>
            <p class="text-sm text-slate-600 mt-1">Gestiona tu biblioteca de imágenes</p>
          </div>
        </div>

        <div class="flex gap-3">
          <Button 
            icon="pi pi-refresh" 
            label="Refrescar" 
            @click="albumsStore.fetchTree()"
            class="!bg-white !text-slate-700 !border-slate-300 hover:!bg-slate-50 shadow-sm"
          />
          <Button 
            icon="pi pi-folder-plus" 
            label="Nuevo Álbum Root" 
            @click="openCreateAlbum(null)"
            class="!bg-emerald-600 !border-emerald-600 hover:!bg-emerald-700 shadow-md"
          />
          <Button 
            icon="pi pi-upload" 
            label="Subir Foto(s)" 
            @click="openUploadPhoto()" 
            :disabled="!selectedAlbumId"
            class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-700 shadow-md disabled:!bg-slate-300"
          />
        </div>
      </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
      <!-- Left Panel: Albums Tree -->
      <div class="lg:col-span-4">
        <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden h-full">
          <!-- Tree Header -->
          <div class="bg-gradient-to-r from-slate-50 to-white p-5 border-b border-slate-200">
            <div class="flex items-center justify-between mb-3">
              <div class="flex items-center gap-2">
                <i class="pi pi-folder text-indigo-600 text-lg"></i>
                <h2 class="text-lg font-bold text-slate-800">Estructura de Álbumes</h2>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-2">
              <Button 
                icon="pi pi-folder-plus" 
                tooltip="Nuevo subálbum"
                tooltipOptions="{ position: 'bottom' }"
                :disabled="!selectedAlbumId" 
                @click="openCreateAlbum(selectedAlbumId)"
                class="flex-1 !bg-slate-100 hover:!bg-slate-200 !text-slate-700 !border-0 disabled:!bg-slate-50"
                size="small"
              />
              <Button 
                icon="pi pi-pencil" 
                tooltip="Editar álbum"
                tooltipOptions="{ position: 'bottom' }"
                :disabled="!selectedAlbumId" 
                @click="openEditAlbum()"
                class="!bg-blue-100 hover:!bg-blue-200 !text-blue-700 !border-0 disabled:!bg-slate-50"
                rounded
                text
              />
              <Button 
                icon="pi pi-trash" 
                tooltip="Eliminar álbum"
                tooltipOptions="{ position: 'bottom' }"
                :disabled="!selectedAlbumId" 
                @click="confirmDeleteAlbum()"
                class="!bg-red-100 hover:!bg-red-200 !text-red-700 !border-0 disabled:!bg-slate-50"
                rounded
                text
              />
            </div>
          </div>

          <!-- Tree Content -->
          <div class="p-5">
            <div v-if="albumsStore.loading" class="flex justify-center items-center py-16">
              <div class="text-center">
                <ProgressSpinner style="width: 50px; height: 50px" strokeWidth="4" />
                <p class="text-slate-600 text-sm mt-3">Cargando álbumes...</p>
              </div>
            </div>

            <div v-else-if="!albumsStore.treeNodes?.length" class="text-center py-16 text-slate-400">
              <i class="pi pi-folder-open text-5xl mb-4 block opacity-30"></i>
              <p class="font-medium">No hay álbumes</p>
              <p class="text-sm mt-1">Crea tu primer álbum para comenzar</p>
            </div>

            <Tree
              v-else
              :value="albumsStore.treeNodes"
              selectionMode="single"
              v-model:selectionKeys="selectedTreeKeys"
              class="w-full albums-tree"
            />
          </div>
        </div>
      </div>

      <!-- Right Panel: Photos List -->
      <div class="lg:col-span-8">
        <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
          <!-- Photos Header -->
          <div class="bg-gradient-to-r from-slate-50 to-white p-5 border-b border-slate-200">
            <div class="flex items-center justify-between">
              <div>
                <div class="flex items-center gap-2">
                  <i class="pi pi-image text-indigo-600 text-lg"></i>
                  <h2 class="text-lg font-bold text-slate-800">Fotografías</h2>
                </div>
                <div class="mt-1">
                  <span v-if="selectedAlbumId" class="text-sm text-slate-600">
                    <span class="font-mono bg-slate-100 px-2 py-0.5 rounded text-xs">Álbum #{{ selectedAlbumId }}</span>
                    <span class="mx-2 text-slate-300">•</span>
                    <span class="font-semibold text-indigo-600">{{ photosStore.total }}</span> fotos totales
                  </span>
                  <span v-else class="text-sm text-amber-600 flex items-center gap-1">
                    <i class="pi pi-info-circle text-xs"></i>
                    Selecciona un álbum para ver sus fotos
                  </span>
                </div>
              </div>

              <Button
                v-if="selectedPhotos.length"
                icon="pi pi-trash"
                :label="`Eliminar (${selectedPhotos.length})`"
                @click="confirmDeleteSelected"
                class="!bg-red-100 hover:!bg-red-200 !text-red-700 !border-red-200"
              />
            </div>
          </div>

          <!-- Photos Content -->
          <div class="p-6">
            <div v-if="isBusy && selectedAlbumId" class="flex justify-center items-center py-16">
              <div class="text-center">
                <ProgressSpinner style="width: 50px; height: 50px" strokeWidth="4" />
                <p class="text-slate-600 text-sm mt-3">Cargando fotos...</p>
              </div>
            </div>

            <div v-else-if="!selectedAlbumId" class="text-center py-16 text-slate-400">
              <i class="pi pi-images text-6xl mb-4 block opacity-20"></i>
              <p class="font-medium text-lg">Selecciona un álbum</p>
              <p class="text-sm mt-2">Elige un álbum del panel izquierdo para ver sus fotografías</p>
            </div>

            <div v-else-if="!photosStore.items?.length" class="text-center py-16 text-slate-400">
              <i class="pi pi-image text-6xl mb-4 block opacity-20"></i>
              <p class="font-medium text-lg">Este álbum está vacío</p>
              <p class="text-sm mt-2">Sube tu primera foto para comenzar</p>
              <Button 
                icon="pi pi-upload" 
                label="Subir Fotos" 
                @click="openUploadPhoto()"
                class="mt-4 !bg-indigo-600 !border-indigo-600"
              />
            </div>

            <DataTable
              v-else
              :value="photosStore.items"
              dataKey="id"
              responsiveLayout="scroll"
              class="photos-table"
              v-model:selection="selectedPhotos"
              selectionMode="multiple"
            >
              <Column selectionMode="multiple" headerStyle="width: 50px" />

              <Column header="Vista Previa" style="width: 140px">
                <template #body="{ data }">
                  <div class="relative group">
                    <img
                      v-if="data.url"
                      :src="data.url"
                      alt="preview"
                      class="w-28 h-20 object-cover rounded-lg shadow-md group-hover:shadow-xl transition-all duration-200"
                    />
                    <div v-else class="w-28 h-20 bg-slate-100 rounded-lg flex items-center justify-center">
                      <i class="pi pi-image text-slate-300 text-2xl"></i>
                    </div>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent opacity-0 group-hover:opacity-100 transition-opacity rounded-lg flex items-end justify-center pb-2">
                      <span class="text-white text-xs font-medium">Ver</span>
                    </div>
                  </div>
                </template>
              </Column>

              <Column field="title" header="Título">
                <template #body="{ data }">
                  <div class="font-semibold text-slate-800">{{ data.title }}</div>
                </template>
              </Column>

              <Column field="description" header="Descripción">
                <template #body="{ data }">
                  <span class="text-sm text-slate-600">{{ data.description || '—' }}</span>
                </template>
              </Column>

              <Column header="Acciones" style="width: 120px">
                <template #body="{ data }">
                  <div class="flex gap-2">
                    <Button 
                      icon="pi pi-pencil" 
                      @click="openEditPhoto(data)"
                      class="!bg-blue-100 hover:!bg-blue-200 !text-blue-700 !border-0"
                      rounded
                      text
                      size="small"
                    />
                    <Button 
                      icon="pi pi-trash" 
                      @click="confirmDeletePhoto(data)"
                      class="!bg-red-100 hover:!bg-red-200 !text-red-700 !border-0"
                      rounded
                      text
                      size="small"
                    />
                  </div>
                </template>
              </Column>
            </DataTable>

            <!-- Pagination -->
            <div class="mt-4" v-if="selectedAlbumId && photosStore.items?.length">
              <Paginator
                :rows="photosStore.perPage"
                :totalRecords="photosStore.total"
                :first="(photosStore.page - 1) * photosStore.perPage"
                :rowsPerPageOptions="[12, 24, 48, 96]"
                @page="onPage"
                class="!border-0 !bg-slate-50 rounded-lg"
              />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Album Dialog -->
    <Dialog 
      v-model:visible="showAlbumDialog" 
      modal 
      :header="albumEditingId ? 'Editar Álbum' : 'Nuevo Álbum'" 
      :style="{ width: '540px' }"
      class="album-dialog"
    >
      <div class="space-y-4 py-2">
        <div>
          <label class="block mb-2 font-semibold text-slate-700 flex items-center gap-2">
            <i class="pi pi-tag text-sm"></i>
            Nombre del Álbum
          </label>
          <InputText 
            v-model="albumForm.name" 
            class="w-full" 
            placeholder="Ej: Carnaval 2026"
            :disabled="savingAlbum"
          />
        </div>

        <div>
          <label class="block mb-2 font-semibold text-slate-700 flex items-center gap-2">
            <i class="pi pi-folder text-sm"></i>
            Álbum Padre (opcional)
          </label>
          <Dropdown
            v-model="albumForm.parent_id"
            :options="parentOptions"
            optionLabel="label"
            optionValue="value"
            showClear
            placeholder="Sin padre (será un álbum root)"
            class="w-full"
            :disabled="savingAlbum"
          />
          <small class="text-slate-500 mt-1 block">
            Si eliges un álbum padre, este será un subálbum de ese álbum
          </small>
        </div>
      </div>

      <template #footer>
        <Button 
          label="Cancelar" 
          @click="showAlbumDialog = false"
          :disabled="savingAlbum"
          class="!bg-slate-100 hover:!bg-slate-200 !text-slate-700 !border-0"
        />
        <Button 
          :label="savingAlbum ? 'Guardando...' : 'Guardar'" 
          :loading="savingAlbum"
          :disabled="savingAlbum"
          @click="saveAlbum()"
          class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-700"
        />
      </template>
    </Dialog>

    <!-- Photo Dialog -->
    <Dialog
      v-model:visible="showPhotoDialog"
      modal
      :header="isEditMode ? 'Editar Fotografía' : 'Subir Fotografía(s)'"
      :style="{ width: '800px' }"
      class="photo-dialog"
    >
      <!-- EDIT MODE -->
      <div v-if="isEditMode" class="grid grid-cols-1 md:grid-cols-3 gap-6 py-2">
        <div class="md:col-span-2 space-y-4">
          <div>
            <label class="block mb-2 font-semibold text-slate-700">Álbum</label>
            <Dropdown
              v-model="photoForm.album_id"
              :options="parentOptions"
              optionLabel="label"
              optionValue="value"
              class="w-full"
              placeholder="Selecciona álbum"
              :disabled="savingPhoto"
            />
          </div>

          <div>
            <label class="block mb-2 font-semibold text-slate-700">Título</label>
            <InputText v-model="photoForm.title" class="w-full" :disabled="savingPhoto" />
          </div>

          <div>
            <label class="block mb-2 font-semibold text-slate-700">Descripción</label>
            <Textarea v-model="photoForm.description" rows="4" class="w-full" :disabled="savingPhoto" />
          </div>

          <div>
            <label class="block mb-2 font-semibold text-slate-700">Reemplazar Archivo (opcional)</label>
            <input 
              type="file" 
              accept="image/*" 
              class="w-full p-2 border border-slate-300 rounded-lg hover:border-indigo-400 transition-colors file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-medium hover:file:bg-indigo-100" 
              @change="onPickFile"
              :disabled="savingPhoto"
            />
          </div>
        </div>

        <div class="md:col-span-1">
          <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
            <div class="font-semibold mb-3 text-slate-700">Vista Previa</div>

            <img
              v-if="photoEditing?.url && !photoForm.file"
              :src="photoEditing.url"
              alt="preview"
              class="w-full rounded-lg shadow-md"
            />

            <img
              v-else-if="photoForm.file"
              :src="URL.createObjectURL(photoForm.file)"
              alt="preview"
              class="w-full rounded-lg shadow-md"
            />

            <div v-else class="text-sm text-slate-400 text-center py-8">
              <i class="pi pi-image text-4xl block mb-2 opacity-30"></i>
              Sin imagen
            </div>
          </div>
        </div>
      </div>

      <!-- UPLOAD MODE -->
      <div v-else class="space-y-4 py-2">
        <div>
          <label class="block mb-2 font-semibold text-slate-700">Álbum Destino</label>
          <Dropdown
            v-model="photoForm.album_id"
            :options="parentOptions"
            optionLabel="label"
            optionValue="value"
            class="w-full"
            placeholder="Selecciona álbum"
            :disabled="savingPhoto"
          />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block mb-2 font-semibold text-slate-700">Título por Defecto (opcional)</label>
            <InputText 
              v-model="bulkTitle" 
              class="w-full" 
              placeholder="Vacío = nombre del archivo"
              :disabled="savingPhoto"
            />
          </div>

          <div>
            <label class="block mb-2 font-semibold text-slate-700">Descripción por Defecto (opcional)</label>
            <InputText 
              v-model="bulkDescription" 
              class="w-full" 
              placeholder="Aplicará a todas las fotos"
              :disabled="savingPhoto"
            />
          </div>
        </div>

        <div>
          <label class="block mb-2 font-semibold text-slate-700">Seleccionar Archivos</label>
          <input 
            type="file" 
            accept="image/*" 
            multiple 
            class="w-full p-2 border border-slate-300 rounded-lg hover:border-indigo-400 transition-colors file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-medium hover:file:bg-indigo-100" 
            @change="onPickManyFiles"
            :disabled="savingPhoto"
          />
          <small class="text-slate-500 mt-1 block">Puedes seleccionar una o varias imágenes</small>
        </div>

        <div class="bg-slate-50 rounded-xl p-4 border border-slate-200" v-if="bulkFiles.length">
          <div class="font-semibold mb-3 text-slate-700 flex items-center gap-2">
            <i class="pi pi-images text-indigo-600"></i>
            Archivos Seleccionados ({{ bulkFiles.length }})
          </div>
          <div class="space-y-2 max-h-48 overflow-y-auto">
            <div 
              v-for="f in bulkFiles" 
              :key="f.name" 
              class="flex items-center justify-between bg-white p-2 rounded-lg text-sm"
            >
              <div class="flex items-center gap-2 flex-1 min-w-0">
                <i class="pi pi-file-image text-indigo-500"></i>
                <span class="truncate font-medium text-slate-700">{{ f.name }}</span>
              </div>
              <span class="text-xs text-slate-500 ml-2">{{ Math.round(f.size / 1024) }} KB</span>
            </div>
          </div>
        </div>

        <div class="bg-blue-50 rounded-xl p-4 border border-blue-200" v-if="!bulkFiles.length">
          <div class="flex items-start gap-3">
            <i class="pi pi-info-circle text-blue-600 mt-0.5"></i>
            <div class="text-sm text-blue-800">
              <p class="font-medium mb-1">Tip: Carga Múltiple</p>
              <p class="text-blue-700">Selecciona varios archivos a la vez para subirlos de forma masiva con los mismos metadatos</p>
            </div>
          </div>
        </div>
      </div>

      <template #footer>
        <Button 
          label="Cancelar" 
          @click="showPhotoDialog = false"
          :disabled="savingPhoto"
          class="!bg-slate-100 hover:!bg-slate-200 !text-slate-700 !border-0"
        />

        <Button 
          v-if="!isEditMode"
          label="Limpiar" 
          @click="clearBulk()"
          :disabled="savingPhoto"
          class="!bg-slate-100 hover:!bg-slate-200 !text-slate-700 !border-0"
        />

        <Button 
          :label="savingPhoto ? 'Cargando...' : (isEditMode ? 'Guardar Cambios' : 'Subir')"
          :loading="savingPhoto"
          :disabled="savingPhoto"
          @click="saveOrUpload()"
          class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-700"
        />
      </template>
    </Dialog>
  </div>
</template>

<style scoped>
/* Custom Tree Styling */
:deep(.albums-tree .p-tree-node) {
  padding: 0.25rem 0;
}

:deep(.albums-tree .p-tree-node-content) {
  border-radius: 0.5rem;
  padding: 0.5rem;
  transition: all 0.2s;
}

:deep(.albums-tree .p-tree-node-content:hover) {
  background: #f1f5f9;
}

:deep(.albums-tree .p-tree-node-content.p-tree-node-selectable.p-tree-node-selected) {
  background: linear-gradient(to right, #eef2ff, #e0e7ff);
  color: #4f46e5;
  font-weight: 600;
}

/* Custom Table Styling */
:deep(.photos-table) {
  border: none;
}

:deep(.photos-table .p-datatable-thead > tr > th) {
  background: linear-gradient(to right, #f8fafc, #ffffff);
  color: #475569;
  font-weight: 600;
  font-size: 0.875rem;
  padding: 1rem;
  border-bottom: 2px solid #e2e8f0;
}

:deep(.photos-table .p-datatable-tbody > tr) {
  transition: all 0.2s;
}

:deep(.photos-table .p-datatable-tbody > tr:hover) {
  background: #f8fafc;
}

:deep(.photos-table .p-datatable-tbody > tr > td) {
  padding: 1rem;
  border-bottom: 1px solid #f1f5f9;
}

:deep(.photos-table .p-datatable-tbody > tr.p-datatable-row-selected) {
  background: #eef2ff;
}

/* Dialog Enhancements */
:deep(.album-dialog .p-dialog-header),
:deep(.photo-dialog .p-dialog-header) {
  background: linear-gradient(to right, #f8fafc, #ffffff);
  border-bottom: 2px solid #e2e8f0;
}

:deep(.album-dialog .p-dialog-content),
:deep(.photo-dialog .p-dialog-content) {
  padding: 1.5rem;
}

/* Input Focus States */
:deep(.p-inputtext:focus),
:deep(.p-dropdown:focus) {
  border-color: #6366f1;
  box-shadow: 0 0 0 1px #6366f1;
}

/* Smooth Animations */
@keyframes slideIn {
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
  animation: slideIn 0.3s ease-out;
}
</style>