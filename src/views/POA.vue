<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'

import apiClient from '../api/axios'
import { usePoasStore } from '../stores/poasStore'
import { usePoaDepartmentsStore } from '../stores/poaDepartmentsStore'
import { useDepartmentsStore } from '../stores/departmentsStore'
import { useAuthStore } from '../stores/authStore'

import Button from 'primevue/button'
import Card from 'primevue/card'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Dropdown from 'primevue/dropdown'
import ProgressSpinner from 'primevue/progressspinner'
import Toolbar from 'primevue/toolbar'
import InputNumber from 'primevue/inputnumber'
import Tag from 'primevue/tag'

const router = useRouter()
const toast = useToast()
const confirm = useConfirm()

const poasStore = usePoasStore()
const poaDeptStore = usePoaDepartmentsStore()
const deptStore = useDepartmentsStore()
const authStore = useAuthStore()

/* =========================================================
  MODO “MI POA” (cuando can_view_general_poa = false)
  - El usuario ve solo los POA-Departamentos de SU departamento
  - Desde aquí navega a Productos -> Actividades -> Tareas
========================================================= */
const myPoaDepartments = ref([])
const myLoading = ref(false)

function normalizeArray(payload) {
  if (Array.isArray(payload)) return payload
  if (Array.isArray(payload?.data)) return payload.data
  if (Array.isArray(payload?.data?.data)) return payload.data.data
  return []
}

const isRestricted = computed(() => authStore.canViewGeneralPoa === false)

async function fetchMyPoaDepartments() {
  myLoading.value = true
  try {
    // ✅ La idea es que el backend use el JWT para filtrar.
    // Si tu controller soporta params, deja ambos (no estorban):
    const params = {
      scope: 'mine',
      department_id: authStore.user?.department_id || undefined,
    }

    const { data } = await apiClient.get('/admin/poa-departments', { params })
    myPoaDepartments.value = normalizeArray(data)
  } catch (e) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudo cargar el POA de tu departamento.',
      life: 4000,
    })
  } finally {
    myLoading.value = false
  }
}

function goToProducts(poaDept) {
  // Rutas asumidas por el menú: /products, /activities, /tasks
  router.push({
    path: '/products',
    query: { poa_department_id: poaDept.id },
  })
}

/* ============================
   Modal POA (crear/editar)
============================ */
const showPoaModal = ref(false)
const isEditingPoa = ref(false)

const poaForm = ref({
  id: null,
  year: new Date().getFullYear(),
  responsible_user_id: null,
  status: 'activo',
})

/* ============================
   Modal POA Departments
============================ */
const showPoaDeptModal = ref(false)
const currentPoa = ref(null)

const deptForm = ref({
  id: null, // poa_department_id (para editar)
  department_id: null,
  version: 1,
  estimated_budget: 0,
  approved_budget: 0,
  status: 'pendiente', // pendiente|planificado|aprobado|inactivo
})

const isEditingDept = ref(false)

const departmentOptions = computed(() =>
  (deptStore.departments || []).map(d => ({
    label: `${d.name}${d.code ? ` (${d.code})` : ''}`,
    value: d.id,
    raw: d,
  }))
)

const statusOptions = [
  { label: 'Pendiente', value: 'pendiente' },
  { label: 'Planificado', value: 'planificado' },
  { label: 'Aprobado', value: 'aprobado' },
  { label: 'Inactivo', value: 'inactivo' },
]

function statusSeverity(s) {
  if (s === 'aprobado') return 'success'
  if (s === 'planificado') return 'info'
  if (s === 'inactivo') return 'secondary'
  return 'warning' // pendiente
}

/**
 * Reglas UI:
 * - Solo PyD (canViewGeneralPoa) puede poner APROBADO
 * - El área puede poner PLANIFICADO si es su depto, o admin
 */
function canSetApproved() {
  return authStore.canViewGeneralPoa === true
}
function canSetPlanned(row) {
  return authStore.isAdmin || (authStore.user?.department_id && row.department_id === authStore.user.department_id)
}

/* ============================
   POA CRUD
============================ */
function openNewPoa() {
  isEditingPoa.value = false
  poaForm.value = {
    id: null,
    year: new Date().getFullYear(),
    responsible_user_id: null,
    status: 'activo',
  }
  showPoaModal.value = true
}

function openEditPoa(poa) {
  isEditingPoa.value = true
  poaForm.value = {
    id: poa.id,
    year: poa.year,
    responsible_user_id: poa.responsible_user_id ?? poa.responsible_user?.id ?? null,
    status: poa.status ?? 'activo',
  }
  showPoaModal.value = true
}

async function savePoa() {
  try {
    const payload = {
      year: poaForm.value.year,
      responsible_user_id: poaForm.value.responsible_user_id,
      status: poaForm.value.status,
    }

    if (!payload.year) throw new Error('Año requerido')

    if (isEditingPoa.value && poaForm.value.id) {
      await poasStore.updatePOA(poaForm.value.id, payload)
      toast.add({ severity: 'success', summary: 'Actualizado', detail: 'POA actualizado.', life: 2500 })
    } else {
      await poasStore.createPOA(payload)
      toast.add({ severity: 'success', summary: 'Creado', detail: 'POA creado.', life: 2500 })
    }

    showPoaModal.value = false
    await poasStore.fetchPOAs()
  } catch (e) {
    toast.add({ severity: 'error', summary: 'Error', detail: e?.message || 'No se pudo guardar.', life: 4000 })
  }
}

function confirmDeletePoa(poa) {
  confirm.require({
    message: `¿Eliminar el POA del año "${poa.year}"?`,
    header: 'Confirmación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await poasStore.deletePOA(poa.id)
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'POA eliminado.', life: 2500 })
        await poasStore.fetchPOAs()
      } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar.', life: 4000 })
      }
    },
  })
}

/* ============================
   POA Departments CRUD
============================ */
async function openPoaDepartments(poa) {
  currentPoa.value = poa
  showPoaDeptModal.value = true
  isEditingDept.value = false
  deptForm.value = {
    id: null,
    department_id: null,
    version: 1,
    estimated_budget: 0,
    approved_budget: 0,
    status: 'pendiente',
  }

  try {
    if (!deptStore.departments?.length) await deptStore.fetchDepartments()
    await poaDeptStore.fetchByPoa(poa.id)
  } catch (e) {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo cargar POA-Departamentos.', life: 4000 })
  }
}

function openNewPoaDept() {
  isEditingDept.value = false
  deptForm.value = {
    id: null,
    department_id: null,
    version: 1,
    estimated_budget: 0,
    approved_budget: 0,
    status: 'pendiente',
  }
}

function openEditPoaDept(row) {
  isEditingDept.value = true
  deptForm.value = {
    id: row.id,
    department_id: row.department_id,
    version: row.version ?? 1,
    estimated_budget: Number(row.estimated_budget ?? 0),
    approved_budget: Number(row.approved_budget ?? 0),
    status: row.status ?? 'pendiente',
  }
}

async function savePoaDept() {
  try {
    if (!currentPoa.value?.id) throw new Error('POA no seleccionado')
    if (!deptForm.value.department_id) throw new Error('Seleccione un departamento')

    const payload = {
      department_id: deptForm.value.department_id,
      version: deptForm.value.version ?? 1,
      estimated_budget: Number(deptForm.value.estimated_budget ?? 0),
      approved_budget: Number(deptForm.value.approved_budget ?? 0),
      status: deptForm.value.status ?? 'pendiente',
    }

    // reglas UI extra
    if (payload.status === 'aprobado' && !canSetApproved()) {
      toast.add({ severity: 'warn', summary: 'No permitido', detail: 'Solo PyD puede aprobar.', life: 3500 })
      return
    }

    if (payload.status === 'planificado') {
      if (!authStore.isAdmin && authStore.user?.department_id !== payload.department_id) {
        toast.add({ severity: 'warn', summary: 'No permitido', detail: 'Solo tu departamento puede planificar.', life: 3500 })
        return
      }
    }

    if (isEditingDept.value && deptForm.value.id) {
      await poaDeptStore.updatePoaDepartment(deptForm.value.id, payload)
      toast.add({ severity: 'success', summary: 'Actualizado', detail: 'POA-Departamento actualizado.', life: 2500 })
    } else {
      await poaDeptStore.createForPoa(currentPoa.value.id, payload)
      toast.add({ severity: 'success', summary: 'Creado', detail: 'POA-Departamento creado.', life: 2500 })
    }

    await poaDeptStore.fetchByPoa(currentPoa.value.id)
    openNewPoaDept()
  } catch (e) {
    const msg =
      e?.response?.data?.errors
        ? Object.values(e.response.data.errors).flat().join(' ')
        : e?.response?.data?.message || e?.message || 'No se pudo guardar.'
    toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 5000 })
  }
}

function confirmDeletePoaDept(row) {
  confirm.require({
    message: `¿Eliminar POA-Departamento (${row.department?.name ?? row.department_name ?? row.department_id})?`,
    header: 'Confirmación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await poaDeptStore.deletePoaDepartment(row.id)
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'POA-Departamento eliminado.', life: 2500 })
        await poaDeptStore.fetchByPoa(currentPoa.value.id)
      } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar.', life: 4000 })
      }
    },
  })
}

/* ============================
   Table events
============================ */
function onPageChange(evt) {
  poasStore.setPagingFromEvent(evt)
  poasStore.fetchPOAs().catch(() => {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los POA.', life: 3000 })
  })
}
function doSearch() {
  poasStore.resetPaging()
  poasStore.fetchPOAs().catch(() => {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los POA.', life: 3000 })
  })
}
function clearSearch() {
  poasStore.search = ''
  poasStore.resetPaging()
  poasStore.fetchPOAs().catch(() => {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los POA.', life: 3000 })
  })
}

/* ============================
   Lifecycle
============================ */
onMounted(async () => {
  try {
    if (isRestricted.value) {
      await fetchMyPoaDepartments()
      return
    }

    await poasStore.fetchPOAs()
    // departamentos se cargan solo cuando abres el modal de gestión
  } catch {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo cargar POA.', life: 4000 })
  }
})
</script>

<template>
  <div class="space-y-6">

    <!-- =======================
      MODO MI POA
    ======================== -->
    <Card v-if="isRestricted" class="bg-white shadow-sm border-0">
      <template #title>
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-xl font-bold text-gray-900">Mi POA</h2>
            <p class="text-sm text-gray-500">
              Estás viendo el POA correspondiente a tu departamento.
            </p>
          </div>
        </div>
      </template>

      <template #content>
        <div v-if="myLoading" class="flex justify-center py-10">
          <ProgressSpinner />
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          <Card
            v-for="pd in myPoaDepartments"
            :key="pd.id"
            class="border border-gray-200 rounded-2xl shadow-sm hover:shadow-md transition cursor-pointer"
            @click="goToProducts(pd)"
          >
            <template #title>
              <div class="flex items-start justify-between gap-3">
                <div>
                  <div class="text-lg font-semibold">
                    POA {{ pd.poa?.year ?? pd.poa_year ?? '—' }}
                  </div>
                  <div class="text-sm text-gray-500">
                    {{ pd.department?.name ?? pd.department_name ?? 'Departamento' }}
                    <span v-if="pd.version"> · v{{ pd.version }}</span>
                  </div>
                </div>
                <Tag :value="pd.status ?? 'pendiente'" :severity="statusSeverity(pd.status)" />
              </div>
            </template>

            <template #content>
              <div class="space-y-2 text-sm">
                <div class="flex items-center justify-between">
                  <span class="text-gray-500">Presupuesto estimado</span>
                  <span class="font-medium">{{ Number(pd.estimated_budget ?? 0).toLocaleString('es-DO') }}</span>
                </div>
                <div class="flex items-center justify-between">
                  <span class="text-gray-500">Presupuesto aprobado</span>
                  <span class="font-medium">{{ Number(pd.approved_budget ?? 0).toLocaleString('es-DO') }}</span>
                </div>

                <div class="pt-2">
                  <Button
                    label="Ver productos"
                    icon="pi pi-arrow-right"
                    class="p-button-sm w-full"
                    @click.stop="goToProducts(pd)"
                  />
                </div>
              </div>
            </template>
          </Card>

          <div v-if="!myPoaDepartments.length" class="text-gray-500 py-10">
            No hay POA asignado a tu departamento.
          </div>
        </div>
      </template>
    </Card>

    <!-- =======================
      MODO GENERAL (PyD / admin)
    ======================== -->
    <Card v-else class="bg-white shadow-sm border-0">
      <template #title>
        <div class="flex items-center justify-between">
          <h2 class="text-xl font-bold text-gray-900">POA - Plan Operativo Anual</h2>
          <Button label="Nuevo POA" icon="pi pi-plus" class="p-button-primary" @click="openNewPoa" />
        </div>
      </template>

      <template #content>
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
          <template #start>
            <div class="flex items-center gap-2">
              <InputText v-model="poasStore.search" placeholder="Buscar por año..." @keyup.enter="doSearch" />
              <Button icon="pi pi-search" label="Buscar" class="p-button-secondary" @click="doSearch" />
              <Button icon="pi pi-times" label="Limpiar" class="p-button-text" @click="clearSearch" />
            </div>
          </template>
        </Toolbar>

        <div v-if="poasStore.isLoading" class="flex justify-center py-8">
          <ProgressSpinner />
        </div>

        <DataTable
          v-else
          :value="poasStore.poas"
          stripedRows
          responsiveLayout="scroll"
          class="p-datatable-sm"
          :paginator="true"
          :rows="poasStore.rows"
          :first="poasStore.first"
          :totalRecords="poasStore.totalRecords"
          lazy
          @page="onPageChange"
        >
          <Column field="year" header="Año" sortable />

          <Column header="Responsable">
            <template #body="{ data }">
              {{ data.responsible_user?.name || data.responsibleUser?.name || '—' }}
            </template>
          </Column>

          <Column header="Estatus">
            <template #body="{ data }">
              <Tag :value="data.status ?? '—'" severity="info" />
            </template>
          </Column>

          <Column header="Acciones" style="width: 240px">
            <template #body="{ data }">
              <div class="flex gap-2">
                <Button icon="pi pi-sitemap" class="p-button-text p-button-sm"
                        v-tooltip.top="'Gestionar POA por departamento'"
                        @click="openPoaDepartments(data)" />
                <Button icon="pi pi-pencil" class="p-button-text p-button-sm" @click="openEditPoa(data)" />
                <Button icon="pi pi-trash" class="p-button-text p-button-sm p-button-danger" @click="confirmDeletePoa(data)" />
              </div>
            </template>
          </Column>

          <template #empty>
            <div class="text-center py-8 text-gray-500">No hay POA registrados.</div>
          </template>
        </DataTable>
      </template>
    </Card>

    <!-- Modal POA -->
    <Dialog v-model:visible="showPoaModal" :header="isEditingPoa ? 'Editar POA' : 'Nuevo POA'" modal class="w-full max-w-xl mx-4">
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium mb-2">Año</label>
          <InputText type="number" v-model="poaForm.year" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Estatus</label>
          <Dropdown
            v-model="poaForm.status"
            :options="[
              { label: 'Activo', value: 'activo' },
              { label: 'Inactivo', value: 'inactivo' },
              { label: 'En Proceso', value: 'en_proceso' },
              { label: 'Finalizado', value: 'finalizado' }
            ]"
            class="w-full"
          />
        </div>
      </div>

      <template #footer>
        <div class="flex justify-end space-x-3 pt-4">
          <Button label="Cancelar" icon="pi pi-times" class="p-button-text" @click="showPoaModal = false" />
          <Button label="Guardar" icon="pi pi-check" class="p-button-primary" @click="savePoa" />
        </div>
      </template>
    </Dialog>

    <!-- Modal POA Departments -->
    <Dialog v-model:visible="showPoaDeptModal" :header="`POA ${currentPoa?.year ?? ''} · Departamentos`" modal class="w-full max-w-5xl mx-4">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Form -->
        <Card class="bg-white border border-gray-200 rounded-2xl shadow-sm lg:col-span-1">
          <template #title>
            <div class="flex items-center justify-between">
              <div class="font-semibold">{{ isEditingDept ? 'Editar' : 'Agregar' }} POA-Departamento</div>
              <Button icon="pi pi-plus" class="p-button-text" v-tooltip.top="'Nuevo'" @click="openNewPoaDept" />
            </div>
          </template>
          <template #content>
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium mb-2">Departamento</label>
                <Dropdown
                  v-model="deptForm.department_id"
                  :options="departmentOptions"
                  optionLabel="label"
                  optionValue="value"
                  class="w-full"
                  placeholder="Seleccione..."
                  :disabled="isEditingDept"
                />
              </div>

              <div>
                <label class="block text-sm font-medium mb-2">Versión</label>
                <InputNumber v-model="deptForm.version" class="w-full" :min="1" />
              </div>

              <div>
                <label class="block text-sm font-medium mb-2">Presupuesto estimado</label>
                <InputNumber v-model="deptForm.estimated_budget" class="w-full" :minFractionDigits="0" :maxFractionDigits="2" />
              </div>

              <div>
                <label class="block text-sm font-medium mb-2">Presupuesto aprobado</label>
                <InputNumber v-model="deptForm.approved_budget" class="w-full" :minFractionDigits="0" :maxFractionDigits="2" />
              </div>

              <div>
                <label class="block text-sm font-medium mb-2">Estado</label>
                <Dropdown
                  v-model="deptForm.status"
                  :options="statusOptions"
                  optionLabel="label"
                  optionValue="value"
                  class="w-full"
                />
                <small class="text-gray-500 block mt-2">
                  * “Aprobado” solo PyD. “Planificado” solo el área dueña (o admin).
                </small>
              </div>

              <Button label="Guardar" icon="pi pi-check" class="p-button-primary w-full" @click="savePoaDept" />
            </div>
          </template>
        </Card>

        <!-- Table -->
        <Card class="bg-white border border-gray-200 rounded-2xl shadow-sm lg:col-span-2">
          <template #content>
            <div v-if="poaDeptStore.isLoading" class="flex justify-center py-10">
              <ProgressSpinner />
            </div>

            <DataTable
              v-else
              :value="poaDeptStore.poaDepartments"
              dataKey="id"
              responsiveLayout="scroll"
              stripedRows
              class="p-datatable-sm"
            >
              <Column header="Departamento">
                <template #body="{ data }">
                  {{ data.department?.name ?? data.department_name ?? data.department_id }}
                </template>
              </Column>

              <Column field="version" header="Versión" style="width:100px" />
              <Column field="estimated_budget" header="Estimado" />
              <Column field="approved_budget" header="Aprobado" />

              <Column header="Estado" style="width:130px">
                <template #body="{ data }">
                  <Tag :value="data.status" :severity="statusSeverity(data.status)" />
                </template>
              </Column>

              <Column header="Acciones" style="width:190px">
                <template #body="{ data }">
                  <div class="flex gap-2">
                    <Button icon="pi pi-pencil" class="p-button-text p-button-sm" @click="openEditPoaDept(data)" />
                    <Button icon="pi pi-trash" class="p-button-text p-button-sm p-button-danger" @click="confirmDeletePoaDept(data)" />
                  </div>

                  <div class="mt-2 flex gap-2">
                    <Button
                      label="Planificado"
                      class="p-button-sm p-button-outlined"
                      :disabled="!canSetPlanned(data)"
                      @click="poaDeptStore.updatePoaDepartment(data.id, { status: 'planificado' }).then(() => poaDeptStore.fetchByPoa(currentPoa.id))"
                    />
                    <Button
                      label="Aprobado"
                      class="p-button-sm"
                      :disabled="!canSetApproved()"
                      @click="poaDeptStore.updatePoaDepartment(data.id, { status: 'aprobado' }).then(() => poaDeptStore.fetchByPoa(currentPoa.id))"
                    />
                  </div>
                </template>
              </Column>

              <template #empty>
                <div class="text-center py-8 text-gray-500">
                  No hay departamentos asociados a este POA.
                </div>
              </template>
            </DataTable>
          </template>
        </Card>
      </div>
    </Dialog>
  </div>
</template>
