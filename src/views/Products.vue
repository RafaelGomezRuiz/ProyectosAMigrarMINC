<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'

import { useProductsStore } from '../stores/productsStore'
import { usePoaDepartmentsStore } from '../stores/poaDepartmentsStore'
import { useAuthStore } from '../stores/authStore'
import apiClient from '../api/axios'

// PrimeVue
import Button from 'primevue/button'
import Card from 'primevue/card'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Dropdown from 'primevue/dropdown'
import Textarea from 'primevue/textarea'
import ProgressSpinner from 'primevue/progressspinner'
import Toolbar from 'primevue/toolbar'
import InputNumber from 'primevue/inputnumber'
import Tag from 'primevue/tag'
import Checkbox from 'primevue/checkbox'

const route = useRoute()
const router = useRouter()

const toast = useToast()
const confirm = useConfirm()

const productsStore = useProductsStore()
const poaDeptStore = usePoaDepartmentsStore()
const authStore = useAuthStore()

/* =========================================================
  NAV CONTEXT:
  - Si vienes desde POA.vue -> /products?poa_department_id=#
========================================================= */
const selectedPoaDepartmentId = ref(route.query.poa_department_id ? Number(route.query.poa_department_id) : null)

watch(
  () => route.query.poa_department_id,
  (v) => {
    selectedPoaDepartmentId.value = v ? Number(v) : null
    // refresca listado si cambió
    doSearch()
  }
)

/* ============================
  UI: Modal CRUD
============================ */
const showModal = ref(false)
const isEditing = ref(false)

const strategicObjectives = ref([])
const unitChoices = [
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
  unit_description: '',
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

function trunc(txt, max = 70) {
  if (!txt) return '—'
  const s = String(txt)
  return s.length > max ? s.slice(0, max) + '…' : s
}

const isPercentUnit = computed(() => form.value.unit === 'porcentual')
const canEditTarget = computed(() => !!form.value.unit && !!form.value.unit_description?.trim())

function onTargetValueInput(e) {
  if (!isPercentUnit.value) return

  const value = Number(e?.value)

  if (!Number.isFinite(value)) return

  if (value > 100) {
    form.value.target_value = 100
  } else if (value < 0) {
    form.value.target_value = 0
  }
}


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
    const year = pd.poa?.year ?? pd.poa_year ?? 'POA'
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

const selectedPoaDepartmentLabel = computed(() => {
  if (!selectedPoaDepartmentId.value) return null
  return poaDepartmentOptions.value.find(o => Number(o.id) === Number(selectedPoaDepartmentId.value))?.label ?? null
})

/** ============================
 *  LOAD Strategic Objectives
 ============================ */
async function fetchStrategicObjectives() {
  try {
    const { data } = await apiClient.get('/admin/strategic-objectives')
    const list = normalizeArray(data)
    strategicObjectives.value = list.map((o) => ({ id: o.id, label: o.name }))
  } catch {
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
    poa_department_id: selectedPoaDepartmentId.value ?? null,
    strategic_objective_id: null,
    name: '',
    description: '',
    impact_description: '',
    unit: '',
    unit_description: '',
    target_value: 0,
    budget_allocated: 0,
  }
  showModal.value = true
}

function openEditModal(item) {
  isEditing.value = true
  form.value = {
    id: item.id,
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
    unit_description: item.unit_description ?? '',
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
    if (!form.value.unit_description?.trim()) {
      toast.add({ severity: 'warn', summary: 'Validación', detail: 'Indique la descripción de la unidad.', life: 3000 })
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
      unit_description: form.value.unit_description || '',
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
    await productsStore.fetchProducts({ poa_department_id: selectedPoaDepartmentId.value || undefined })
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
        await productsStore.fetchProducts({ poa_department_id: selectedPoaDepartmentId.value || undefined })
      } catch {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar.', life: 4000 })
      }
    },
  })
}

/** ============================
 *  LISTADO (cards)
 ============================ */
const localSearch = ref('')
const loading = computed(() => productsStore.isLoading)

const visibleProducts = computed(() => {
  let list = productsStore.products || []

  if (selectedPoaDepartmentId.value) {
    list = list.filter(p => Number(p.poa_department_id ?? p.poaDepartment?.id ?? p.poa_department?.id) === Number(selectedPoaDepartmentId.value))
  }

  const s = localSearch.value.trim().toLowerCase()
  if (s) {
    list = list.filter(p =>
      String(p.name ?? '').toLowerCase().includes(s) ||
      String(p.description ?? '').toLowerCase().includes(s) ||
      String(p.impact_description ?? '').toLowerCase().includes(s)
    )
  }
  return list
})

function goToActivities(product) {
  router.push({
    path: '/activities',
    query: { product_id: product.id },
  })
}

function goBackToPoa() {
  router.push({ path: '/poa' })
}

/** ============================
 *  Search/Init
 ============================ */
async function doSearch() {
  // Si tu store ya soporta params: perfecto.
  // Si no, no rompe: simplemente traerá todo y filtramos localmente.
  await productsStore.fetchProducts({ poa_department_id: selectedPoaDepartmentId.value || undefined }).catch(() => {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los productos.', life: 3000 })
  })
}

onMounted(async () => {
  try {
    // listado
    await doSearch()

    // dropdown de POA-Department
    await poaDeptStore.fetchAll()

    // objetivos
    await fetchStrategicObjectives()

    // search inicial
    localSearch.value = productsStore.search || ''
  } catch {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo inicializar Productos.', life: 4000 })
  }
})

watch(localSearch, (v) => {
  // mantenemos compatibilidad con el store si lo usabas en otros lados
  productsStore.search = v
})

watch(
  () => form.value.unit,
  (newUnit, oldUnit) => {
    if (newUnit === 'porcentual') {
      // Si vienes de cuantitativo con un número grande, lo normalizas
      if (Number(form.value.target_value) > 100) {
        form.value.target_value = 100
      }
    }
  }
)

</script>

<template>
  <div class="space-y-6">
    <Card class="bg-white shadow-sm border-0">
      <template #title>
        <div class="flex items-center justify-between gap-3">
          <div>
            <h2 class="text-xl font-bold text-gray-900">Productos</h2>
            <div v-if="selectedPoaDepartmentLabel" class="text-sm text-gray-500 mt-1">
              {{ selectedPoaDepartmentLabel }}
            </div>
          </div>

          <div class="flex items-center gap-2">
            <Button
              v-if="selectedPoaDepartmentId"
              icon="pi pi-arrow-left"
              label="Volver"
              class="p-button-text"
              @click="goBackToPoa"
            />
            <Button label="Nuevo Producto" icon="pi pi-plus" class="p-button-primary" @click="openNewModal" />
          </div>
        </div>
      </template>

      <template #content>
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
          <template #start>
            <div class="flex items-center gap-2">
              <InputText
                v-model="localSearch"
                placeholder="Buscar por nombre o descripción..."
                @keyup.enter="doSearch"
              />
              <Button icon="pi pi-search" label="Buscar" class="p-button-secondary" @click="doSearch" />
              <Button
                icon="pi pi-times"
                label="Limpiar"
                class="p-button-text"
                @click="() => { localSearch = ''; doSearch() }"
              />
            </div>
          </template>
        </Toolbar>

        <div v-if="loading" class="flex justify-center items-center py-10">
          <ProgressSpinner />
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          <Card
            v-for="p in visibleProducts"
            :key="p.id"
            class="border border-gray-200 rounded-2xl shadow-sm hover:shadow-md transition"
          >
            <template #title>
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <div class="text-lg font-semibold truncate">{{ p.name }}</div>
                  <div class="text-sm text-gray-500">
                    {{ p.strategic_objective?.name ?? p.strategicObjective?.name ?? '—' }}
                  </div>
                </div>

                <Tag :value="p.unit ?? '—'" severity="info" />
              </div>
            </template>

            <template #content>
              <div class="space-y-3 text-sm">
                <div>
                  <div class="text-gray-500 font-medium">Descripción</div>
                  <div class="text-gray-800">{{ trunc(p.description, 110) }}</div>
                </div>

                <div>
                  <div class="text-gray-500 font-medium">Impacto</div>
                  <div class="text-gray-800">{{ trunc(p.impact_description, 110) }}</div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                  <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <div class="text-xs text-gray-500">Meta</div>
                    <div class="font-semibold">
                      {{ Number(p.target_value ?? 0).toLocaleString('es-DO') }}<span v-if="p.unit === 'porcentual'">%</span>
                    </div>
                  </div>

                  <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                    <div class="text-xs text-gray-500">Presupuesto</div>
                    <div class="font-semibold">
                      {{ Number(p.budget_allocated ?? 0).toLocaleString('es-DO') }}
                    </div>
                  </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-1">
                  <Button
                    label="Ver actividades"
                    icon="pi pi-list"
                    class="p-button-sm"
                    @click="goToActivities(p)"
                  />
                  <div class="flex items-center gap-1">
                    <Button icon="pi pi-pencil" class="p-button-text p-button-sm" @click="openEditModal(p)" />
                    <Button icon="pi pi-trash" class="p-button-text p-button-sm p-button-danger" @click="confirmDelete(p)" />
                  </div>
                </div>
              </div>
            </template>
          </Card>

          <div v-if="!visibleProducts.length" class="text-gray-500 py-10">
            No hay productos para mostrar.
          </div>
        </div>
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

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium mb-2">Unidad</label>
            <div class="space-y-2">
              <label v-for="opt in unitChoices" :key="opt.value" class="flex items-center gap-2">
                <Checkbox
                  :modelValue="form.unit === opt.value"
                  binary
                  @update:modelValue="(val) => { form.unit = val ? opt.value : '' }"
                />
                <span>{{ opt.label }}</span>
              </label>
            </div>
          </div>

          <div>
            <label class="block text-sm font-medium mb-2">Descripcion de la unidad</label>
            <InputText v-model="form.unit_description" class="w-full" />
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium mb-2">Meta</label>
            <InputNumber
              :key="form.unit"
              v-model="form.target_value"
              class="w-full"
              :minFractionDigits="0"
              :maxFractionDigits="2"
              :suffix="isPercentUnit ? '%' : ''"
              :max="isPercentUnit ? 100 : null"
              :disabled="!canEditTarget"
              :title="!canEditTarget ? 'Primero selecciona la unidad y escribe su descripcion.' : ''"
              @input="onTargetValueInput"
            />
            <small v-if="!canEditTarget" class="text-gray-500">Completa unidad y descripcion para habilitar la meta.</small>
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
