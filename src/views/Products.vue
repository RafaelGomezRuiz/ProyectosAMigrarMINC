<script setup>
import { ref, onMounted, computed } from 'vue'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'

import { useProductsStore } from '../stores/productsStore'
import { usePoaDepartmentsStore } from '../stores/poaDepartmentsStore'
import { useAuthStore } from '../stores/authStore'

import apiClient from '../api/axios'

// PrimeVue
import Button from 'primevue/button'
import Card from 'primevue/card'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Dropdown from 'primevue/dropdown'
import Textarea from 'primevue/textarea'
import ProgressSpinner from 'primevue/progressspinner'
import Toolbar from 'primevue/toolbar'
import InputNumber from 'primevue/inputnumber'

const toast = useToast()
const confirm = useConfirm()

const productsStore = useProductsStore()
const poaDeptStore = usePoaDepartmentsStore()
const authStore = useAuthStore()

const showModal = ref(false)
const isEditing = ref(false)

const strategicObjectives = ref([])
const unitOptions = [
  { label: 'Porcentual', value: 'porcentual' },
  { label: 'Cuantitativo', value: 'cuantitativo' },
]

const form = ref({
  id: null,
  poa_department_id: null, // ✅ nuevo
  strategic_objective_id: null,
  name: '',
  description: '',
  impact_description: '',
  unit: '',
  target_value: 0,
  budget_allocated: 0,
})

function normalizeArray(payload) {
  if (Array.isArray(payload)) return payload
  if (Array.isArray(payload?.data)) return payload.data
  if (Array.isArray(payload?.data?.data)) return payload.data.data
  return []
}

function safeNumber(val, fallback = 0) {
  const n = Number(val)
  return Number.isFinite(n) ? n : fallback
}

function trunc(txt, max = 60) {
  if (!txt) return '—'
  const s = String(txt)
  return s.length > max ? s.slice(0, max) + '…' : s
}

const isPercentUnit = computed(() => form.value.unit === 'porcentual')

/** ============================
 *  DROPDOWN: POA - Department
 *  (cache global en store: allPoaDepartments)
 ============================ */
const poaDepartmentOptions = computed(() => {
  const all = poaDeptStore.allPoaDepartments || []

  const filtered = authStore.canViewGeneralPoa
    ? all
    : all.filter((x) => Number(x.department_id) === Number(authStore.user?.department_id))

  return filtered.map((pd) => {
    const year = pd.poa?.year ?? pd.poa_year ?? pd.poa?.year ?? 'POA'
    const deptName = pd.department?.name ?? pd.department_name ?? `Depto ${pd.department_id}`
    const ver = pd.version ?? 1
    const status = pd.status ?? 'pendiente'
    return {
      id: pd.id,
      label: `${year} · ${deptName} · v${ver} · ${status}`,
      raw: pd,
    }
  })
})

/** ============================
 *  LOAD Strategic Objectives
 ============================ */
async function fetchStrategicObjectives() {
  try {
    const { data } = await apiClient.get('/admin/strategic-objectives')
    const list = normalizeArray(data)
    strategicObjectives.value = list.map((o) => ({ id: o.id, label: o.name }))
  } catch (e) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudieron cargar los objetivos estratégicos.',
      life: 3000,
    })
  }
}

/** ============================
 *  UI actions
 ============================ */
function openNewModal() {
  isEditing.value = false
  form.value = {
    id: null,
    poa_department_id: null,
    strategic_objective_id: null,
    name: '',
    description: '',
    impact_description: '',
    unit: '',
    target_value: 0,
    budget_allocated: 0,
  }
  showModal.value = true
}

function openEditModal(item) {
  isEditing.value = true
  form.value = {
    id: item.id,
    // soporta varios shapes (según backend)
    poa_department_id:
      item.poa_department_id ??
      item.poaDepartment?.id ??
      item.poa_department?.id ??
      null,
    strategic_objective_id:
      item.strategic_objective_id ??
      item.strategic_objective?.id ??
      item.strategicObjective?.id ??
      null,
    name: item.name ?? '',
    description: item.description ?? '',
    impact_description: item.impact_description ?? '',
    unit: item.unit ?? '',
    target_value: safeNumber(item.target_value, 0),
    budget_allocated: safeNumber(item.budget_allocated, 0),
  }
  showModal.value = true
}

/** ============================
 *  CRUD
 ============================ */
async function saveProduct() {
  try {
    if (!form.value.poa_department_id) {
      toast.add({ severity: 'warn', summary: 'Validación', detail: 'Seleccione un POA-Departamento.', life: 3000 })
      return
    }
    if (!form.value.strategic_objective_id) {
      toast.add({ severity: 'warn', summary: 'Validación', detail: 'Seleccione un objetivo estratégico.', life: 3000 })
      return
    }
    if (!form.value.name?.trim()) {
      toast.add({ severity: 'warn', summary: 'Validación', detail: 'El nombre del producto es obligatorio.', life: 3000 })
      return
    }
    if (!form.value.unit) {
      toast.add({ severity: 'warn', summary: 'Validación', detail: 'Seleccione la unidad de medida.', life: 3000 })
      return
    }
    if (form.value.unit === 'porcentual' && Number(form.value.target_value) > 100) {
      toast.add({ severity: 'warn', summary: 'Validación', detail: 'La meta no puede ser mayor a 100%.', life: 3000 })
      return
    }

    const payload = {
      poa_department_id: form.value.poa_department_id,
      strategic_objective_id: form.value.strategic_objective_id,
      name: form.value.name,
      description: form.value.description || null,
      impact_description: form.value.impact_description || null,
      unit: form.value.unit || '',
      target_value: safeNumber(form.value.target_value, 0),
      budget_allocated: safeNumber(form.value.budget_allocated, 0),
    }

    if (isEditing.value && form.value.id) {
      await productsStore.updateProduct(form.value.id, payload)
      toast.add({ severity: 'success', summary: 'Actualizado', detail: 'Producto actualizado.', life: 2500 })
    } else {
      await productsStore.createProduct(payload)
      toast.add({ severity: 'success', summary: 'Creado', detail: 'Producto creado.', life: 2500 })
    }

    showModal.value = false
    await productsStore.fetchProducts()
  } catch (e) {
    const msg =
      e?.response?.data?.errors
        ? Object.values(e.response.data.errors).flat().join(' ')
        : e?.response?.data?.message || 'Error al guardar el producto.'
    toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 5000 })
  }
}

function confirmDelete(item) {
  confirm.require({
    message: `¿Eliminar el producto "${item.name}"?`,
    header: 'Confirmación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await productsStore.deleteProduct(item.id)
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'Producto eliminado.', life: 2500 })
        await productsStore.fetchProducts()
      } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar.', life: 4000 })
      }
    },
  })
}

/** ============================
 *  DataTable controls (Pinia)
 ============================ */
function onPageChange(evt) {
  productsStore.setPagingFromEvent(evt)
  productsStore.fetchProducts().catch(() => {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los productos.', life: 3000 })
  })
}

function doSearch() {
  productsStore.resetPaging()
  productsStore.fetchProducts().catch(() => {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los productos.', life: 3000 })
  })
}

function clearSearch() {
  productsStore.search = ''
  productsStore.resetPaging()
  productsStore.fetchProducts().catch(() => {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los productos.', life: 3000 })
  })
}

/** ============================
 *  INIT
 ============================ */
onMounted(async () => {
  try {
    await productsStore.fetchProducts()

    // dropdown de POA-Department (usa el método compatible con tus rutas actuales)
    await poaDeptStore.fetchAll()

    await fetchStrategicObjectives()
  } catch (e) {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo inicializar Productos.', life: 4000 })
  }
})
</script>

<template>
  <div class="space-y-6">
    <Card class="bg-white shadow-sm border-0">
      <template #title>
        <div class="flex items-center justify-between">
          <h2 class="text-xl font-bold text-gray-900">Gestión de Productos</h2>
          <Button label="Nuevo Producto" icon="pi pi-plus" class="p-button-primary" @click="openNewModal" />
        </div>
      </template>

      <template #content>
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
          <template #start>
            <div class="flex items-center gap-2">
              <InputText
                v-model="productsStore.search"
                placeholder="Buscar por nombre..."
                @keyup.enter="doSearch"
              />
              <Button icon="pi pi-search" label="Buscar" class="p-button-secondary" @click="doSearch" />
              <Button icon="pi pi-times" label="Limpiar" class="p-button-text" @click="clearSearch" />
            </div>
          </template>
        </Toolbar>

        <div v-if="productsStore.isLoading" class="flex justify-center items-center py-8">
          <ProgressSpinner />
        </div>

        <DataTable
          v-else
          :value="productsStore.products"
          responsiveLayout="scroll"
          class="p-datatable-sm"
          stripedRows
          :paginator="true"
          :rows="productsStore.rows"
          :first="productsStore.first"
          :totalRecords="productsStore.totalRecords"
          lazy
          @page="onPageChange"
        >
          <Column header="POA / Depto">
            <template #body="{ data }">
              <div class="text-sm">
                <div class="font-medium">
                  {{ data.poaDepartment?.poa?.year ?? data.poa_department?.poa_year ?? data.poa_year ?? '—' }}
                </div>
                <div class="text-xs text-gray-500">
                  {{ data.poaDepartment?.department?.name ?? data.department?.name ?? data.poa_department?.department_name ?? '—' }}
                </div>
              </div>
            </template>
          </Column>

          <Column header="Objetivo Estratégico">
            <template #body="{ data }">
              {{ data.strategic_objective?.name ?? data.strategicObjective?.name ?? '—' }}
            </template>
          </Column>

          <Column field="name" header="Producto" sortable />

          <Column header="Descripción">
            <template #body="{ data }">
              {{ trunc(data.description, 70) }}
            </template>
          </Column>

          <Column header="Impacto">
            <template #body="{ data }">
              {{ trunc(data.impact_description, 70) }}
            </template>
          </Column>

          <Column field="unit" header="Unidad" sortable />
          <Column field="target_value" header="Meta" sortable />
          <Column field="budget_allocated" header="Presupuesto" sortable />

          <Column header="Acciones" style="width: 140px">
            <template #body="{ data }">
              <div class="flex space-x-2">
                <Button icon="pi pi-pencil" class="p-button-text p-button-sm" @click="openEditModal(data)" />
                <Button icon="pi pi-trash" class="p-button-text p-button-sm p-button-danger" @click="confirmDelete(data)" />
              </div>
            </template>
          </Column>

          <template #empty>
            <div class="text-center py-8">
              <i class="pi pi-box text-4xl text-gray-300 mb-2"></i>
              <p class="text-gray-500">No hay productos registrados.</p>
            </div>
          </template>
        </DataTable>
      </template>
    </Card>

    <!-- Modal -->
    <Dialog
      v-model:visible="showModal"
      :header="isEditing ? 'Editar Producto' : 'Nuevo Producto'"
      :modal="true"
      class="w-full max-w-2xl mx-4"
    >
      <div class="space-y-4 p-2">
        <div>
          <label class="block text-sm font-medium mb-2">POA - Departamento</label>
          <Dropdown
            v-model="form.poa_department_id"
            :options="poaDepartmentOptions"
            optionLabel="label"
            optionValue="id"
            placeholder="Seleccione..."
            class="w-full"
            filter
            showClear
          />
          <small v-if="!authStore.canViewGeneralPoa" class="text-gray-500">
            Estás viendo solo opciones de tu departamento.
          </small>
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Objetivo Estratégico</label>
          <Dropdown
            v-model="form.strategic_objective_id"
            :options="strategicObjectives"
            optionLabel="label"
            optionValue="id"
            placeholder="Seleccione..."
            class="w-full"
            filter
            showClear
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Nombre</label>
          <InputText v-model="form.name" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Descripción</label>
          <Textarea v-model="form.description" class="w-full" autoResize rows="3" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Descripción de Impacto</label>
          <Textarea v-model="form.impact_description" class="w-full" autoResize rows="3" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Unidad</label>
          <Dropdown
            v-model="form.unit"
            :options="unitOptions"
            optionLabel="label"
            optionValue="value"
            placeholder="Seleccione..."
            class="w-full"
          />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium mb-2">Meta</label>
            <InputNumber
              v-model="form.target_value"
              class="w-full"
              :minFractionDigits="0"
              :maxFractionDigits="2"
              :suffix="isPercentUnit ? '%' : ''"
              :max="isPercentUnit ? 100 : null"
            />
          </div>
          <div>
            <label class="block text-sm font-medium mb-2">Presupuesto Asignado</label>
            <InputNumber v-model="form.budget_allocated" class="w-full" :minFractionDigits="0" :maxFractionDigits="2" />
          </div>
        </div>
      </div>

      <template #footer>
        <div class="flex justify-end space-x-3 pt-4">
          <Button label="Cancelar" icon="pi pi-times" class="p-button-text" @click="showModal = false" />
          <Button label="Guardar" icon="pi pi-check" class="p-button-primary" @click="saveProduct" />
        </div>
      </template>
    </Dialog>
  </div>
</template>
