<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'

import Tree from 'primevue/tree'
import Toolbar from 'primevue/toolbar'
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
  }
}

function confirmDeleteAlbum() {
  const id = selectedAlbumId.value
  if (!id) return
  confirm.require({
    message: '¿Eliminar este álbum? (Debe estar vacío: sin subálbumes ni fotos)',
    header: 'Confirmar',
    icon: 'pi pi-exclamation-triangle',
    accept: async () => {
      try {
        await albumsStore.deleteAlbum(id)
        selectedTreeKeys.value = {}
        toast.add({ severity: 'success', summary: 'OK', detail: 'Álbum eliminado', life: 2000 })
      } catch (e: any) {
        toast.add({
          severity: 'warn',
          summary: 'No se pudo',
          detail: e?.response?.data?.message || 'No se pudo eliminar',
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
  <div class="p-3">
    <Toolbar class="mb-3">
      <template #start>
        <div class="flex align-items-center gap-2">
          <Button icon="pi pi-refresh" label="Refrescar" @click="albumsStore.fetchTree()" />
          <span class="text-lg font-semibold">Administración de Álbumes & Fotos</span>
        </div>
      </template>

      <template #end>
        <div class="flex gap-2">
          <Button icon="pi pi-folder-plus" label="Nuevo álbum (root)" severity="secondary" @click="openCreateAlbum(null)" />
          <Button icon="pi pi-image" label="Subir foto(s)" @click="openUploadPhoto()" :disabled="!selectedAlbumId" />
        </div>
      </template>
    </Toolbar>

    <div class="grid">
      <!-- Left: Albums tree -->
      <div class="col-12 md:col-4">
        <div class="p-3 border-round surface-card">
          <div class="flex align-items-center justify-content-between mb-2">
            <div class="font-semibold">Álbumes</div>

            <div class="flex gap-2">
              <Button icon="pi pi-folder-plus" severity="secondary" rounded text :disabled="!selectedAlbumId" @click="openCreateAlbum(selectedAlbumId)" />
              <Button icon="pi pi-pencil" severity="secondary" rounded text :disabled="!selectedAlbumId" @click="openEditAlbum()" />
              <Button icon="pi pi-trash" severity="danger" rounded text :disabled="!selectedAlbumId" @click="confirmDeleteAlbum()" />
            </div>
          </div>

          <div v-if="albumsStore.loading" class="flex justify-content-center py-6">
            <ProgressSpinner />
          </div>

          <Tree
            v-else
            :value="albumsStore.treeNodes"
            selectionMode="single"
            v-model:selectionKeys="selectedTreeKeys"
            class="w-full"
          />
        </div>
      </div>

      <!-- Right: Photos list -->
      <div class="col-12 md:col-8">
        <div class="p-3 border-round surface-card">
          <div class="flex align-items-center justify-content-between mb-2">
            <div class="font-semibold">
              Fotos
              <span v-if="selectedAlbumId" class="text-sm opacity-70">
                (Álbum ID: {{ selectedAlbumId }}) — Total: {{ photosStore.total }}
              </span>
              <span v-else class="text-sm opacity-70">Selecciona un álbum</span>
            </div>

            <div class="flex gap-2">
              <Button
                icon="pi pi-trash"
                label="Eliminar seleccionadas"
                severity="danger"
                :disabled="!selectedPhotos.length"
                @click="confirmDeleteSelected"
              />
            </div>
          </div>

          <div v-if="isBusy && selectedAlbumId" class="flex justify-content-center py-6">
            <ProgressSpinner />
          </div>

          <DataTable
            v-else
            :value="photosStore.items"
            dataKey="id"
            responsiveLayout="scroll"
            class="w-full"
            v-model:selection="selectedPhotos"
            selectionMode="multiple"
          >
            <Column selectionMode="multiple" headerStyle="width: 3rem" />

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

            <Column field="description" header="Descripción">
              <template #body="{ data }">
                <span class="text-sm">{{ data.description || '—' }}</span>
              </template>
            </Column>

            <Column header="Acciones" style="width: 170px">
              <template #body="{ data }">
                <div class="flex gap-2">
                  <Button icon="pi pi-pencil" severity="secondary" rounded text @click="openEditPhoto(data)" />
                  <Button icon="pi pi-trash" severity="danger" rounded text @click="confirmDeletePhoto(data)" />
                </div>
              </template>
            </Column>
          </DataTable>

          <div class="mt-3" v-if="selectedAlbumId">
            <Paginator
              :rows="photosStore.perPage"
              :totalRecords="photosStore.total"
              :first="(photosStore.page - 1) * photosStore.perPage"
              :rowsPerPageOptions="[12, 24, 48, 96]"
              @page="onPage"
            />
          </div>
        </div>
      </div>
    </div>

    <!-- Album Dialog -->
    <Dialog v-model:visible="showAlbumDialog" modal :header="albumEditingId ? 'Editar álbum' : 'Nuevo álbum'" :style="{ width: '520px' }">
      <div class="flex flex-column gap-3">
        <div>
          <label class="block mb-1 font-medium">Nombre</label>
          <InputText v-model="albumForm.name" class="w-full" placeholder="Ej: Carnaval 2026" />
        </div>

        <div>
          <label class="block mb-1 font-medium">Parent (opcional)</label>
          <Dropdown
            v-model="albumForm.parent_id"
            :options="parentOptions"
            optionLabel="label"
            optionValue="value"
            showClear
            placeholder="Sin parent (root)"
            class="w-full"
          />
          <small class="opacity-70">Si eliges un parent, este álbum será un sub-álbum.</small>
        </div>
      </div>

      <template #footer>
        <Button label="Cancelar" severity="secondary" @click="showAlbumDialog = false" />
        <Button label="Guardar" @click="saveAlbum()" />
      </template>
    </Dialog>

    <!-- Photo Dialog (FIXED STRUCTURE: one footer only) -->
    <Dialog
      v-model:visible="showPhotoDialog"
      modal
      :header="isEditMode ? 'Editar foto' : 'Subir foto(s)'"
      :style="{ width: '720px' }"
    >
      <!-- BODY -->
      <div v-if="isEditMode" class="grid">
        <div class="col-12 md:col-7">
          <div class="flex flex-column gap-3">
            <div>
              <label class="block mb-1 font-medium">Álbum</label>
              <Dropdown
                v-model="photoForm.album_id"
                :options="parentOptions"
                optionLabel="label"
                optionValue="value"
                class="w-full"
                placeholder="Selecciona álbum"
              />
            </div>

            <div>
              <label class="block mb-1 font-medium">Título</label>
              <InputText v-model="photoForm.title" class="w-full" />
            </div>

            <div>
              <label class="block mb-1 font-medium">Descripción</label>
              <Textarea v-model="photoForm.description" rows="4" class="w-full" />
            </div>

            <div>
              <label class="block mb-1 font-medium">Reemplazar archivo (opcional)</label>
              <input type="file" accept="image/*" class="w-full" @change="onPickFile" />
            </div>
          </div>
        </div>

        <div class="col-12 md:col-5">
          <div class="p-3 border-round surface-ground">
            <div class="font-semibold mb-2">Preview</div>

            <img
              v-if="photoEditing?.url && !photoForm.file"
              :src="photoEditing.url"
              alt="preview"
              style="width: 100%; max-height: 240px; object-fit: cover; border-radius: 12px;"
            />

            <img
              v-else-if="photoForm.file"
              :src="URL.createObjectURL(photoForm.file)"
              alt="preview"
              style="width: 100%; max-height: 240px; object-fit: cover; border-radius: 12px;"
            />

            <div v-else class="text-sm opacity-70">Selecciona una imagen para ver el preview.</div>
          </div>
        </div>
      </div>

      <div v-else class="flex flex-column gap-3">
        <div>
          <label class="block mb-1 font-medium">Álbum destino</label>
          <Dropdown
            v-model="photoForm.album_id"
            :options="parentOptions"
            optionLabel="label"
            optionValue="value"
            class="w-full"
            placeholder="Selecciona álbum"
          />
        </div>

        <div class="grid">
          <div class="col-12 md:col-6">
            <label class="block mb-1 font-medium">Título por defecto (opcional)</label>
            <InputText v-model="bulkTitle" class="w-full" placeholder="Vacío = usa nombre del archivo" />
          </div>

          <div class="col-12 md:col-6">
            <label class="block mb-1 font-medium">Descripción por defecto (opcional)</label>
            <InputText v-model="bulkDescription" class="w-full" placeholder="Se aplicará a todas" />
          </div>
        </div>

        <div>
          <label class="block mb-1 font-medium">Seleccionar fotos</label>
          <input type="file" accept="image/*" multiple class="w-full" @change="onPickManyFiles" />
          <small class="opacity-70">Selecciona una o varias.</small>
        </div>

        <div class="p-2 border-round surface-ground" v-if="bulkFiles.length">
          <div class="font-semibold mb-2">Archivos seleccionados ({{ bulkFiles.length }})</div>
          <ul class="m-0 pl-3">
            <li v-for="f in bulkFiles" :key="f.name" class="text-sm">
              {{ f.name }} ({{ Math.round(f.size / 1024) }} KB)
            </li>
          </ul>
        </div>

        <div class="p-2 border-round surface-ground" v-if="!bulkFiles.length">
          <div class="font-semibold mb-2">Subir 1 foto (opcional)</div>
          <small class="opacity-70">Si prefieres subir 1 con título/descripcion manual, usa el modo “editar” no aplica aquí. Selecciona múltiples arriba.</small>
        </div>
      </div>

      <!-- FOOTER (single slot) -->
      <template #footer>
        <Button label="Cancelar" severity="secondary" @click="showPhotoDialog = false" />

        <template v-if="!isEditMode">
          <Button label="Limpiar" severity="secondary" @click="clearBulk()" />
        </template>

        <Button :label="isEditMode ? 'Guardar cambios' : 'Subir'" @click="saveOrUpload()" />
      </template>
    </Dialog>
  </div>
</template>
