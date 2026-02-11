<script setup>
import { ref, onMounted, watch, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import apiClient from '../api/axios'
import { useGeographyStore } from '../stores/geographyStore'

import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'

/* PrimeVue Components */
import Button from 'primevue/button'
import Card from 'primevue/card'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Dropdown from 'primevue/dropdown'
import Calendar from 'primevue/calendar'
import ProgressSpinner from 'primevue/progressspinner'
import Toolbar from 'primevue/toolbar'
import Tag from 'primevue/tag'

const route = useRoute()
const router = useRouter()

const toast = useToast()
const confirm = useConfirm()
const geography = useGeographyStore()

/* ===============================
      STATE
=============================== */
const activities = ref([])
const products = ref([])

const selectedRegionId = ref(null)
const selectedProvinceId = ref(null)
const isHydratingLocation = ref(false)

const search = ref('')
const filterProduct = ref(route.query.product_id ? Number(route.query.product_id) : '')

watch(
  () => route.query.product_id,
  (v) => {
    filterProduct.value = v ? Number(v) : ''
    fetchActivities()
  }
)

const isLoading = ref(true)

const showModal = ref(false)
const isEditing = ref(false)

const form = ref({
  id: null,
  product_id: '',
  municipality_id: null,
  name: '',
  responsible_unit: '',
  start_date: '',
  end_date: '',
})

/* ===============================
    HELPERS
=============================== */
const normalizeArray = (payload) => {
  if (Array.isArray(payload)) return payload
  if (Array.isArray(payload?.data)) return payload.data
  if (Array.isArray(payload?.data?.data)) return payload.data.data
  return []
}

function trunc(txt, max = 85) {
  if (!txt) return '—'
  const s = String(txt)
  return s.length > max ? s.slice(0, max) + '…' : s
}

const productName = computed(() => {
  if (!filterProduct.value) return null
  return products.value.find(p => Number(p.id) === Number(filterProduct.value))?.name ?? null
})

/* ===============================
    LOADERS
=============================== */
const fetchActivities = async () => {
  isLoading.value = true
  try {
    const params = {
      search: search.value || undefined,
      product_id: filterProduct.value || undefined,
    }

    const { data } = await apiClient.get('/admin/activities', { params })
    activities.value = normalizeArray(data)
  } catch {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudieron cargar las actividades.',
      life: 3000,
    })
  } finally {
    isLoading.value = false
  }
}

const fetchProducts = async () => {
  try {
    const { data } = await apiClient.get('/admin/products')
    products.value = normalizeArray(data)
  } catch {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudieron cargar los productos.',
      life: 3000,
    })
  }
}

/* ===============================
      CRUD
=============================== */
const saveActivity = async () => {
  if (!form.value.product_id || !form.value.municipality_id || !form.value.name.trim()) {
    toast.add({
      severity: 'warn',
      summary: 'Validación',
      detail: 'Debe completar los campos obligatorios.',
      life: 3000,
    })
    return
  }

  isLoading.value = true
  try {
    if (isEditing.value) {
      await apiClient.put(`/admin/activities/${form.value.id}`, form.value)
      toast.add({ severity: 'success', summary: 'Actualizado', detail: 'Actividad actualizada correctamente.' })
    } else {
      await apiClient.post('/admin/activities', form.value)
      toast.add({ severity: 'success', summary: 'Guardado', detail: 'Actividad creada correctamente.' })
    }

    showModal.value = false
    await fetchActivities()
  } catch {
    toast.add({ severity: 'error', summary: 'Error', detail: 'Ocurrió un problema al guardar.', life: 3000 })
  } finally {
    isLoading.value = false
  }
}

const deleteActivity = (activity) => {
  confirm.require({
    message: `¿Seguro deseas eliminar la actividad "${activity.name}"?`,
    header: 'Confirmación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await apiClient.delete(`/admin/activities/${activity.id}`)
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'Actividad eliminada correctamente.' })
        await fetchActivities()
      } catch {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar la actividad.' })
      }
    },
  })
}

/* ===============================
    UI ACTIONS
=============================== */
const openNewModal = () => {
  isEditing.value = false
  form.value = {
    id: null,
    product_id: filterProduct.value || '',
    municipality_id: null,
    name: '',
    responsible_unit: '',
    start_date: '',
    end_date: '',
  }
  selectedRegionId.value = null
  selectedProvinceId.value = null
  showModal.value = true
}

const openEditModal = async (a) => {
  isEditing.value = true

  isHydratingLocation.value = true
  const regionId = a.municipality?.province?.region_id ?? a.municipality?.province?.region?.id ?? null
  const provinceId = a.municipality?.province_id ?? a.municipality?.province?.id ?? null

  selectedRegionId.value = regionId
  await geography.fetchProvinces(regionId)
  selectedProvinceId.value = provinceId
  await geography.fetchMunicipalities(provinceId)

  form.value = { ...a }
  showModal.value = true
  isHydratingLocation.value = false
}

function doSearch() {
  fetchActivities()
}

function clearSearch() {
  search.value = ''
  // si vienes desde producto, respetamos ese filtro
  if (!route.query.product_id) filterProduct.value = ''
  fetchActivities()
}

function goToTasks(activity) {
  router.push({
    path: '/tasks',
    query: { activity_id: activity.id },
  })
}

function goBackToProducts() {
  // si viniste desde un POA-Depto, ese contexto va en /products
  router.push({
    path: '/products',
    query: route.query.poa_department_id ? { poa_department_id: route.query.poa_department_id } : undefined,
  })
}

onMounted(() => {
  geography.fetchRegions()
  fetchProducts().then(() => fetchActivities())
})

watch(selectedRegionId, async (newVal) => {
  if (isHydratingLocation.value) return
  selectedProvinceId.value = null
  form.value.municipality_id = null
  await geography.fetchProvinces(newVal)
})

watch(selectedProvinceId, async (newVal) => {
  if (isHydratingLocation.value) return
  form.value.municipality_id = null
  await geography.fetchMunicipalities(newVal)
})
</script>

<template>
  <div class="space-y-6">

    <Card class="bg-white shadow-sm border-0">
      <template #title>
        <div class="flex items-center justify-between gap-3">
          <div>
            <h2 class="text-xl font-bold text-gray-900">Actividades</h2>
            <div v-if="productName" class="text-sm text-gray-500 mt-1">
              Producto: <span class="font-medium text-gray-700">{{ productName }}</span>
            </div>
          </div>

          <div class="flex items-center gap-2">
            <Button
              v-if="route.query.product_id"
              icon="pi pi-arrow-left"
              label="Volver"
              class="p-button-text"
              @click="goBackToProducts"
            />
            <Button icon="pi pi-plus" label="Nueva Actividad" class="p-button-primary" @click="openNewModal" />
          </div>
        </div>
      </template>

      <template #content>

        <!-- TOOLBAR -->
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
          <template #start>
            <div class="flex items-center gap-2">
              <InputText v-model="search" placeholder="Buscar actividad..." @keyup.enter="doSearch" />

              <Dropdown
                v-model="filterProduct"
                :options="products"
                optionLabel="name"
                optionValue="id"
                placeholder="Filtrar por producto"
                class="w-64"
                @change="doSearch"
                showClear
              />

              <Button icon="pi pi-search" label="Buscar" class="p-button-secondary" @click="doSearch" />
              <Button icon="pi pi-times" label="Limpiar" class="p-button-text" @click="clearSearch" />
            </div>
          </template>
        </Toolbar>

        <!-- LOADING -->
        <div v-if="isLoading" class="flex justify-center py-10">
          <ProgressSpinner />
        </div>

        <!-- CARDS -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          <Card
            v-for="a in activities"
            :key="a.id"
            class="border border-gray-200 rounded-2xl shadow-sm hover:shadow-md transition"
          >
            <template #title>
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <div class="text-lg font-semibold truncate">{{ a.name }}</div>
                  <div class="text-sm text-gray-500 truncate">
                    {{ a.product?.name ?? '—' }}
                  </div>
                </div>
                <Tag :value="a.responsible_unit ?? '—'" severity="info" />
              </div>
            </template>

            <template #content>
              <div class="space-y-3 text-sm">
                <div class="grid grid-cols-2 gap-3">
                  <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <div class="text-xs text-gray-500">Inicio</div>
                    <div class="font-semibold">{{ a.start_date ?? '—' }}</div>
                  </div>
                  <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <div class="text-xs text-gray-500">Fin</div>
                    <div class="font-semibold">{{ a.end_date ?? '—' }}</div>
                  </div>
                </div>

                <div class="text-gray-500 text-xs">
                  Municipio:
                  <span class="text-gray-800">
                    {{ a.municipality?.nombre ?? a.municipality?.name ?? '—' }}
                  </span>
                </div>

                <div class="flex items-center justify-between gap-2 pt-1">
                  <Button label="Ver tareas" icon="pi pi-arrow-right" class="p-button-sm" @click="goToTasks(a)" />
                  <div class="flex items-center gap-1">
                    <Button icon="pi pi-pencil" class="p-button-text p-button-sm" @click="openEditModal(a)" />
                    <Button icon="pi pi-trash" class="p-button-text p-button-sm p-button-danger" @click="deleteActivity(a)" />
                  </div>
                </div>
              </div>
            </template>
          </Card>

          <div v-if="!activities.length" class="text-gray-500 py-10">
            No hay actividades registradas.
          </div>
        </div>
      </template>
    </Card>

    <!-- MODAL -->
    <Dialog v-model:visible="showModal" :header="isEditing ? 'Editar Actividad' : 'Nueva Actividad'" :modal="true" class="w-full max-w-2xl mx-4">

      <div class="space-y-4">

        <!-- PRODUCT -->
        <div>
          <label class="block text-sm font-medium mb-2">Producto</label>
          <Dropdown
            v-model="form.product_id"
            :options="products"
            optionValue="id"
            optionLabel="name"
            placeholder="Seleccione un producto"
            class="w-full"
            filter
            showClear
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Región</label>
          <Dropdown
            v-model="selectedRegionId"
            :options="geography.regions"
            optionValue="id"
            optionLabel="label"
            placeholder="Seleccione una región"
            class="w-full"
            filter
            showClear
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Provincia</label>
          <Dropdown
            v-model="selectedProvinceId"
            :options="geography.provincesByRegion[selectedRegionId] || []"
            optionValue="id"
            optionLabel="label"
            :disabled="!selectedRegionId"
            placeholder="Seleccione una provincia"
            class="w-full"
            filter
            showClear
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Municipio</label>
          <Dropdown
            v-model="form.municipality_id"
            :options="geography.municipalitiesByProvince[selectedProvinceId] || []"
            optionValue="id"
            optionLabel="label"
            :disabled="!selectedProvinceId"
            placeholder="Seleccione un municipio"
            class="w-full"
            filter
            showClear
          />
        </div>

        <!-- NAME -->
        <div>
          <label class="block text-sm font-medium mb-2">Nombre de la Actividad</label>
          <InputText v-model="form.name" class="w-full" />
        </div>

        <!-- RESPONSIBLE -->
        <div>
          <label class="block text-sm font-medium mb-2">Unidad Responsable</label>
          <InputText v-model="form.responsible_unit" class="w-full" />
        </div>

        <!-- START DATE -->
        <div>
          <label class="block text-sm font-medium mb-2">Fecha Inicio</label>
          <Calendar v-model="form.start_date" dateFormat="yy-mm-dd" class="w-full" />
        </div>

        <!-- END DATE -->
        <div>
          <label class="block text-sm font-medium mb-2">Fecha Fin</label>
          <Calendar v-model="form.end_date" dateFormat="yy-mm-dd" class="w-full" />
        </div>

      </div>

      <template #footer>
        <div class="flex justify-end space-x-3 pt-4">
          <Button label="Cancelar" icon="pi pi-times" class="p-button-text" @click="showModal = false" />
          <Button label="Guardar" icon="pi pi-check" class="p-button-primary" @click="saveActivity" />
        </div>
      </template>

    </Dialog>
  </div>
</template>
