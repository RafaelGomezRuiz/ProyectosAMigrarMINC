<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import apiClient from '../api/axios'
import { useAuthStore } from '../stores/authStore'

import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'

/* PrimeVue */
import Button from 'primevue/button'
import Card from 'primevue/card'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Dropdown from 'primevue/dropdown'
import Calendar from 'primevue/calendar'
import ProgressSpinner from 'primevue/progressspinner'
import Toolbar from 'primevue/toolbar'
import InputSwitch from 'primevue/inputswitch'
import InputNumber from 'primevue/inputnumber'
import Tag from 'primevue/tag'
import MultiSelect from 'primevue/multiselect'

/* ===============================
    GLOBALS
=============================== */
const toast = useToast()
const confirm = useConfirm()
const auth = useAuthStore()

/* ===============================
    STATE
=============================== */
const tasks = ref([])
const activities = ref([])
const departments = ref([])

const search = ref('')
const isLoading = ref(false)

const showModal = ref(false)
const isEditing = ref(false)

/* ===============================
    FORM (UI)
=============================== */
const form = ref({
  id: null,
  activity_id: null,
  name: '',
  area_responsable: auth.departmentName,

  // UI
  involucrado_tipo_ui: 'interno', // interno | externo | ambos
  involucrados_departments: [],
  involucrados_externos: '',

  start_date: null,
  end_date: null,
  requires_budget: false,
  budget_amount: null
})

/* ===============================
    HELPERS
=============================== */
const normalizeArray = (p) => {
  if (Array.isArray(p)) return p
  if (Array.isArray(p?.data)) return p.data
  if (Array.isArray(p?.data?.data)) return p.data.data
  return []
}

const toYMD = (v) => {
  if (!v) return null
  if (typeof v === 'string') return v
  return v.toISOString().slice(0, 10)
}

const showInternal = computed(() =>
  ['interno', 'ambos'].includes(form.value.involucrado_tipo_ui)
)

const showExternal = computed(() =>
  ['externo', 'ambos'].includes(form.value.involucrado_tipo_ui)
)

const allDepartmentsSelected = computed(() =>
  form.value.involucrados_departments.length === departments.value.length
)

const isFormValid = computed(() => {
  if (!form.value.activity_id) return false
  if (!form.value.name.trim()) return false
  if (!form.value.start_date || !form.value.end_date) return false

  if (showInternal.value && !form.value.involucrados_departments.length) return false
  if (showExternal.value && !form.value.involucrados_externos.trim()) return false

  if (form.value.requires_budget && !form.value.budget_amount) return false
  return true
})

/* ===============================
    LOADERS
=============================== */
const fetchTasks = async () => {
  isLoading.value = true
  try {
    const { data } = await apiClient.get('/admin/tasks', {
      params: { search: search.value || undefined }
    })
    tasks.value = normalizeArray(data)
  } catch {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar las tareas' })
  } finally {
    isLoading.value = false
  }
}

const fetchActivities = async () => {
  const { data } = await apiClient.get('/admin/activities')
  activities.value = normalizeArray(data)
}

const fetchDepartments = async () => {
  const { data } = await apiClient.get('/admin/departments')
  departments.value = normalizeArray(data)
}

/* ===============================
    BUILD PAYLOAD (CRÍTICO)
    Backend espera:
      type: internal | external | both
      involucrados: string
=============================== */
function buildPayload () {
  const internos = form.value.involucrados_departments
    .map(id => departments.value.find(d => d.id === id)?.name)
    .filter(Boolean)

  const externos = form.value.involucrados_externos.trim()

  let type = null
  let involucrados = null

  if (form.value.involucrado_tipo_ui === 'interno') {
    type = 'internal'
    involucrados = internos.join(', ')
  } else if (form.value.involucrado_tipo_ui === 'externo') {
    type = 'external'
    involucrados = externos
  } else {
    type = 'both'
    involucrados = `Internos: ${internos.join(', ')} | Externos: ${externos}`
  }

  return {
    activity_id: form.value.activity_id,
    name: form.value.name.trim(),
    area_responsable: form.value.area_responsable,
    involucrados,
    type,
    start_date: toYMD(form.value.start_date),
    end_date: toYMD(form.value.end_date),
    requires_budget: form.value.requires_budget,
    budget_amount: form.value.requires_budget ? form.value.budget_amount : null
  }
}

/* ===============================
    CRUD
=============================== */
const saveTask = async () => {
  if (!isFormValid.value) {
    toast.add({ severity: 'warn', summary: 'Validación', detail: 'Complete todos los campos obligatorios' })
    return
  }

  const payload = buildPayload()

  try {
    isLoading.value = true
    if (isEditing.value) {
      await apiClient.put(`/admin/tasks/${form.value.id}`, payload)
      toast.add({ severity: 'success', summary: 'Actualizado', detail: 'Tarea actualizada' })
    } else {
      await apiClient.post('/admin/tasks', payload)
      toast.add({ severity: 'success', summary: 'Guardado', detail: 'Tarea creada' })
    }
    showModal.value = false
    await fetchTasks()
  } catch (err) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: err.response?.data?.message || 'Error interno del servidor'
    })
  } finally {
    isLoading.value = false
  }
}

const deleteTask = (task) => {
  confirm.require({
    message: `¿Eliminar la tarea "${task.name}"?`,
    header: 'Confirmación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    accept: async () => {
      await apiClient.delete(`/admin/tasks/${task.id}`)
      fetchTasks()
    }
  })
}

/* ===============================
    UI ACTIONS
=============================== */
const toggleAllDepartments = () => {
  form.value.involucrados_departments =
    allDepartmentsSelected.value ? [] : departments.value.map(d => d.id)
}

const openNewModal = () => {
  isEditing.value = false
  form.value = {
    id: null,
    activity_id: null,
    name: '',
    area_responsable: auth.departmentName,
    involucrado_tipo_ui: 'interno',
    involucrados_departments: [],
    involucrados_externos: '',
    start_date: null,
    end_date: null,
    requires_budget: false,
    budget_amount: null
  }
  showModal.value = true
}

const openEditModal = (t) => {
  isEditing.value = true

  let involucrado_tipo_ui = 'interno'
  if (t.type === 'external') involucrado_tipo_ui = 'externo'
  if (t.type === 'both') involucrado_tipo_ui = 'ambos'

  form.value = {
    id: t.id,
    activity_id: t.activity_id,
    name: t.name,
    area_responsable: t.area_responsable,
    involucrado_tipo_ui,
    involucrados_departments: [],
    involucrados_externos: t.involucrados || '',
    start_date: t.start_date,
    end_date: t.end_date,
    requires_budget: t.requires_budget,
    budget_amount: t.budget_amount
  }

  showModal.value = true
}

watch(showModal, (v) => {
  if (!v) {
    form.value.involucrados_departments = []
    form.value.involucrados_externos = ''
  }
})

onMounted(() => {
  fetchActivities()
  fetchDepartments()
  fetchTasks()
})
</script>

<template>
  <div class="space-y-6">

    <Card>
      <template #title>
        <h2 class="text-xl font-bold">Tareas</h2>
      </template>

      <template #content>

        <!-- TOOLBAR -->
        <Toolbar class="mb-4">
          <template #start>
            <div class="flex gap-2">
              <InputText v-model="search" placeholder="Buscar tarea..." @keyup.enter="fetchTasks" />
              <Button icon="pi pi-search" label="Buscar" @click="fetchTasks" />
            </div>
          </template>
          <template #end>
            <Button icon="pi pi-plus" label="Nueva Tarea" @click="openNewModal" />
          </template>
        </Toolbar>

        <ProgressSpinner v-if="isLoading" />

        <DataTable v-else :value="tasks" stripedRows responsiveLayout="scroll">
          <Column field="activity.name" header="Actividad" />
          <Column field="name" header="Tarea" />
          <Column field="area_responsable" header="Área Responsable" />

          <Column header="Tipo">
            <template #body="{ data }">
              <Tag :severity="data.type === 'internal' ? 'info' : (data.type === 'external' ? 'warning' : 'success')">
                {{ data.type === 'internal' ? 'Interno' : (data.type === 'external' ? 'Externo' : 'Ambos') }}
              </Tag>
            </template>
          </Column>

          <Column header="Involucrados">
            <template #body="{ data }">
              <span class="text-sm">{{ data.involucrados || '-' }}</span>
            </template>
          </Column>

          <Column field="start_date" header="Fecha Inicio" />
          <Column field="end_date" header="Fecha Final" />

          <Column header="Presupuesto">
            <template #body="{ data }">
              <Tag :severity="data.requires_budget ? 'success' : 'secondary'">
                {{ data.requires_budget ? 'Sí' : 'No' }}
              </Tag>
            </template>
          </Column>

          <Column header="Acciones">
            <template #body="{ data }">
              <Button icon="pi pi-pencil" text @click="openEditModal(data)" />
              <Button icon="pi pi-trash" text severity="danger" @click="deleteTask(data)" />
            </template>
          </Column>
        </DataTable>

      </template>
    </Card>

    <!-- MODAL -->
    <Dialog v-model:visible="showModal" :header="isEditing ? 'Editar Tarea' : 'Nueva Tarea'" modal class="w-full max-w-2xl">
      <div class="space-y-4">

        <div>
          <label class="block text-sm font-medium mb-1">Actividad</label>
          <Dropdown v-model="form.activity_id" :options="activities" optionLabel="name" optionValue="id" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Tarea</label>
          <InputText v-model="form.name" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Área Responsable</label>
          <InputText v-model="form.area_responsable" class="w-full" disabled />
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Involucrados</label>
          <Dropdown
            v-model="form.involucrado_tipo_ui"
            :options="[
              { label: 'Interno', value: 'interno' },
              { label: 'Externo', value: 'externo' },
              { label: 'Interno + Externo', value: 'ambos' }
            ]"
            optionLabel="label"
            optionValue="value"
            class="w-full"
          />
        </div>

        <div v-if="showInternal">
          <label class="block text-sm font-medium mb-1">Departamentos Internos</label>
          <Button text size="small" label="Seleccionar todos" @click="toggleAllDepartments" />
          <MultiSelect
            v-model="form.involucrados_departments"
            :options="departments"
            optionLabel="name"
            optionValue="id"
            display="chip"
            class="w-full"
          />
        </div>

        <div v-if="showExternal">
          <label class="block text-sm font-medium mb-1">Departamento(s) Externo(s)</label>
          <InputText v-model="form.involucrados_externos" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Fecha Inicio</label>
          <Calendar v-model="form.start_date" dateFormat="yy-mm-dd" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Fecha Final</label>
          <Calendar v-model="form.end_date" dateFormat="yy-mm-dd" class="w-full" />
        </div>

        <div class="flex items-center gap-3">
          <InputSwitch v-model="form.requires_budget" />
          <span>¿Necesita presupuesto?</span>
        </div>

        <div v-if="form.requires_budget">
          <label class="block text-sm font-medium mb-1">Monto</label>
          <InputNumber v-model="form.budget_amount" mode="currency" currency="DOP" locale="es-DO" class="w-full" />
        </div>

      </div>

      <template #footer>
        <Button label="Cancelar" text @click="showModal = false" />
        <Button label="Guardar" :disabled="!isFormValid" @click="saveTask" />
      </template>
    </Dialog>

  </div>
</template>
